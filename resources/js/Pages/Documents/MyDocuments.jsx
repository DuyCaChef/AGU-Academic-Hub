import React, { useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import StudentLayout from '@/Layouts/StudentLayout';
import Pagination from '@/Components/Common/Pagination';
import {
    FolderOpen,
    Upload,
    Search,
    Trash2,
    FileWarning,
    CheckCircle2,
    Clock,
    AlertTriangle,
    XCircle,
    Shield,
    Download,
    ThumbsUp,
    Calendar,
    ExternalLink,
    Send,
    X,
    RotateCcw,
    FileText,
    Info,
    Archive,
} from 'lucide-react';

export default function MyDocuments({
    documents = { data: [], links: [] },
    counts = {},
    summary = {},
    filters = {},
    policyConfig = { community_threshold: 10, self_delete_hours: 24, trash_retention_days: 60 },
}) {
    const { flash, errors } = usePage().props;

    const [filterState, setFilterState] = useState({
        status: filters.status || 'ALL',
        search: filters.search || '',
        category: filters.category || 'ALL',
        sort: filters.sort || 'latest',
    });

    // Modal tự xóa mềm (trong 24h đầu & 0 lượt tải)
    const [deleteModal, setDeleteModal] = useState({
        isOpen: false,
        doc: null,
        reason: '',
        submitting: false,
        localError: '',
    });

    // Modal gửi yêu cầu gỡ bỏ (khi hết quyền tự xóa mềm)
    const [removalModal, setRemovalModal] = useState({
        isOpen: false,
        doc: null,
        reason: '',
        submitting: false,
        localError: '',
    });

    const applyFilters = (nextState) => {
        setFilterState(nextState);
        router.get(route('documents.my-documents'), nextState, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const handleTabChange = (newStatus) => {
        applyFilters({ ...filterState, status: newStatus });
    };

    const handleSearchSubmit = (e) => {
        e.preventDefault();
        applyFilters(filterState);
    };

    const handleResetFilters = () => {
        const defaults = { status: 'ALL', search: '', category: 'ALL', sort: 'latest' };
        applyFilters(defaults);
    };

    const openSelfDeleteModal = (doc) => {
        if (!doc?.policy?.can_self_delete) return;
        setDeleteModal({
            isOpen: true,
            doc,
            reason: '',
            submitting: false,
            localError: '',
        });
    };

    const handleSelfDeleteSubmit = (e) => {
        e.preventDefault();
        const trimmed = deleteModal.reason.trim();
        if (!trimmed) {
            setDeleteModal((prev) => ({ ...prev, localError: 'Vui lòng nhập lý do xóa tài liệu.' }));
            return;
        }

        setDeleteModal((prev) => ({ ...prev, submitting: true, localError: '' }));
        router.delete(route('documents.destroy', deleteModal.doc.ma_tai_lieu), {
            data: { reason: trimmed },
            preserveScroll: true,
            onSuccess: () => {
                setDeleteModal({ isOpen: false, doc: null, reason: '', submitting: false, localError: '' });
            },
            onError: (errs) => {
                setDeleteModal((prev) => ({
                    ...prev,
                    submitting: false,
                    localError: errs?.reason || errs?.document || 'Không thể xóa tài liệu này.',
                }));
            },
        });
    };

    const openRemovalRequestModal = (doc) => {
        if (!doc?.policy?.can_request_removal) return;
        setRemovalModal({
            isOpen: true,
            doc,
            reason: '',
            submitting: false,
            localError: '',
        });
    };

    const handleRemovalRequestSubmit = (e) => {
        e.preventDefault();
        const trimmed = removalModal.reason.trim();
        if (!trimmed) {
            setRemovalModal((prev) => ({ ...prev, localError: 'Vui lòng trình bày lý do xin gỡ tài liệu.' }));
            return;
        }

        setRemovalModal((prev) => ({ ...prev, submitting: true, localError: '' }));
        router.post(
            route('documents.request-removal', removalModal.doc.ma_tai_lieu),
            { reason: trimmed },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setRemovalModal({ isOpen: false, doc: null, reason: '', submitting: false, localError: '' });
                },
                onError: (errs) => {
                    setRemovalModal((prev) => ({
                        ...prev,
                        submitting: false,
                        localError: errs?.reason || errs?.document || 'Không thể gửi yêu cầu gỡ tài liệu.',
                    }));
                },
            }
        );
    };

    const formatFileSize = (kb) => {
        if (!kb) return '0 KB';
        return kb >= 1024 ? `${(kb / 1024).toFixed(1)} MB` : `${kb} KB`;
    };

    const formatDateTime = (iso) => {
        if (!iso) return '---';
        return new Date(iso).toLocaleString('vi-VN', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        });
    };

    const formatRemainingTime = (minutes) => {
        if (minutes === null || minutes === undefined) return null;
        if (minutes >= 60) {
            const hrs = Math.floor(minutes / 60);
            const mins = minutes % 60;
            return mins > 0 ? `Còn ${hrs}h ${mins}p tự xóa` : `Còn ${hrs} giờ tự xóa`;
        }
        return `Còn ${minutes} phút tự xóa`;
    };

    const getCategoryMeta = (cat) => {
        const map = {
            BAI_GIANG: { label: 'Bài giảng', cls: 'bg-blue-50 text-[#005BAA] border-blue-200/80' },
            DE_THI: { label: 'Đề thi', cls: 'bg-amber-50 text-amber-800 border-amber-200/80' },
            BAI_TAP: { label: 'Bài tập', cls: 'bg-emerald-50 text-emerald-700 border-emerald-200/80' },
            DO_AN: { label: 'Đồ án', cls: 'bg-violet-50 text-violet-700 border-violet-200/80' },
            GIAO_TRINH: { label: 'Giáo trình', cls: 'bg-cyan-50 text-cyan-700 border-cyan-200/80' },
            KHAC: { label: 'Khác', cls: 'bg-slate-100 text-slate-700 border-slate-200' },
        };
        return map[cat] || map.KHAC;
    };

    const getStatusBadge = (doc) => {
        if (doc.is_trashed) {
            return (
                <span className="inline-flex items-center gap-1 rounded-full border border-slate-300 bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-700">
                    <Archive size={12} /> Trong thùng rác
                </span>
            );
        }
        switch (doc.trang_thai) {
            case 'DA_DUYET':
                return (
                    <span className="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">
                        <CheckCircle2 size={12} /> Đã duyệt công khai
                    </span>
                );
            case 'CHO_DUYET':
            case 'CHO_KIEM_TRA':
                return (
                    <span className="inline-flex items-center gap-1 rounded-full border border-sky-200 bg-sky-50 px-2.5 py-0.5 text-[11px] font-semibold text-sky-700">
                        <Clock size={12} /> Chờ kiểm duyệt
                    </span>
                );
            case 'TAM_AN_KIEM_TRA':
                return (
                    <span className="inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800">
                        <AlertTriangle size={12} /> Tạm ẩn kiểm tra
                    </span>
                );
            case 'TU_CHOI':
                return (
                    <span className="inline-flex items-center gap-1 rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-[11px] font-semibold text-rose-700">
                        <XCircle size={12} /> Bị từ chối
                    </span>
                );
            default:
                return (
                    <span className="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-700">
                        {doc.trang_thai}
                    </span>
                );
        }
    };

    const tabs = [
        { id: 'ALL', label: 'Đang lưu hành', count: counts.ALL ?? 0 },
        { id: 'DA_DUYET', label: 'Đã duyệt', count: counts.DA_DUYET ?? 0 },
        { id: 'CHO_DUYET', label: 'Chờ duyệt', count: counts.CHO_DUYET ?? 0 },
        { id: 'TAM_AN_KIEM_TRA', label: 'Tạm ẩn', count: counts.TAM_AN_KIEM_TRA ?? 0 },
        { id: 'TU_CHOI', label: 'Từ chối', count: counts.TU_CHOI ?? 0 },
        { id: 'TRASHED', label: 'Thùng rác', count: counts.TRASHED ?? 0 },
    ];

    const list = documents?.data || [];
    const paginationLinks = documents?.links || [];

    return (
        <StudentLayout title="Tài Liệu Của Tôi">
            <Head title="Tài Liệu Đã Đóng Góp - AGU Academic Hub" />

            <div className="space-y-6">
                {/* Thông báo Flash */}
                {flash?.success && (
                    <div className="flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-xs font-semibold text-emerald-800 shadow-2xs">
                        <CheckCircle2 size={16} className="shrink-0 text-emerald-600" />
                        <span>{flash.success}</span>
                    </div>
                )}
                {(flash?.error || errors?.document) && (
                    <div className="flex items-center gap-3 rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs font-semibold text-rose-800 shadow-2xs">
                        <AlertTriangle size={16} className="shrink-0 text-rose-600" />
                        <span>{flash?.error || errors?.document}</span>
                    </div>
                )}

                {/* 1. Banner Tổng quan đóng góp cá nhân */}
                <section className="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#005BAA] via-[#004e95] to-blue-900 p-6 text-white shadow-sm sm:p-7">
                    <div className="pointer-events-none absolute inset-0 opacity-10 bg-[radial-gradient(#ffffff_1px,transparent_1px)] [background-size:16px_16px]" />
                    <div className="relative flex flex-col justify-between gap-6 lg:flex-row lg:items-center">
                        <div className="max-w-2xl space-y-2">
                            <div className="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/15 px-3 py-1 text-xs font-semibold text-blue-100">
                                <FolderOpen size={14} className="text-[#FFC72C]" />
                                <span>Quản lý học liệu cá nhân</span>
                            </div>
                            <h1 className="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                                Tài Liệu Đã Đóng Góp
                            </h1>
                            <p className="text-xs leading-relaxed text-blue-100/90 sm:text-sm">
                                Theo dõi trạng thái kiểm duyệt, lượt tải cộng đồng, tự xóa bản nháp mới đăng hoặc gửi đơn xin gỡ học liệu tới Ban kiểm duyệt.
                            </p>
                        </div>

                        <div className="flex flex-col gap-3 sm:flex-row sm:items-center shrink-0">
                            <div className="grid grid-cols-3 gap-3 rounded-xl border border-white/20 bg-white/10 px-4 py-3 text-center backdrop-blur-xs">
                                <div>
                                    <span className="block text-[11px] text-blue-200">Đang có</span>
                                    <span className="font-mono text-lg font-bold tabular-nums text-white">
                                        {summary.total_active ?? 0}
                                    </span>
                                </div>
                                <div className="border-x border-white/15 px-3">
                                    <span className="block text-[11px] text-blue-200">Lượt tải</span>
                                    <span className="font-mono text-lg font-bold tabular-nums text-[#FFC72C]">
                                        {summary.total_downloads ?? 0}
                                    </span>
                                </div>
                                <div>
                                    <span className="block text-[11px] text-blue-200">Cộng đồng</span>
                                    <span className="font-mono text-lg font-bold tabular-nums text-emerald-300">
                                        {summary.community_owned_count ?? 0}
                                    </span>
                                </div>
                            </div>

                            <Link
                                href={route('documents.create')}
                                className="inline-flex items-center justify-center gap-2 rounded-xl bg-[#FFC72C] px-5 py-3.5 text-xs font-bold text-slate-950 shadow-sm transition-all hover:bg-amber-300 active:scale-[0.98]"
                            >
                                <Upload size={16} />
                                <span>Đăng tài liệu mới</span>
                            </Link>
                        </div>
                    </div>
                </section>

                {/* 2. Khung quy định tự xóa & gửi yêu cầu gỡ bỏ (theo config hệ thống) */}
                <section className="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <div className="flex items-start gap-3 rounded-xl border border-slate-200/90 bg-white p-4 shadow-2xs">
                        <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-rose-50 text-rose-600 border border-rose-100">
                            <Trash2 size={17} />
                        </div>
                        <div className="space-y-0.5 text-xs">
                            <p className="font-bold text-slate-800">
                                Quyền tự xóa mềm ({policyConfig.self_delete_hours} giờ đầu • 0 lượt tải)
                            </p>
                            <p className="leading-relaxed text-slate-500">
                                Bạn được tự xóa tài liệu trong vòng <strong>{policyConfig.self_delete_hours} giờ đầu</strong> kể từ lúc tải lên nếu chưa phát sinh lượt tải. Tệp được lưu tạm trong thùng rác {policyConfig.trash_retention_days} ngày.
                            </p>
                        </div>
                    </div>

                    <div className="flex items-start gap-3 rounded-xl border border-slate-200/90 bg-white p-4 shadow-2xs">
                        <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-700 border border-amber-200/70">
                            <Shield size={17} />
                        </div>
                        <div className="space-y-0.5 text-xs">
                            <p className="font-bold text-slate-800">
                                Yêu cầu gỡ bỏ & Sở hữu cộng đồng (&ge; {policyConfig.community_threshold} lượt tải)
                            </p>
                            <p className="leading-relaxed text-slate-500">
                                Khi đã quá {policyConfig.self_delete_hours} giờ hoặc đã có người tải về, nút tự xóa sẽ khóa để bảo vệ tri thức chung. Bạn có thể bấm <strong>Gửi yêu cầu gỡ</strong> kèm lý do để Kiểm duyệt viên xét duyệt.
                            </p>
                        </div>
                    </div>
                </section>

                {/* 3. Thanh Tabs Trạng thái & Bộ lọc */}
                <section className="space-y-3">
                    <div className="flex items-center gap-1 overflow-x-auto rounded-xl border border-slate-200/80 bg-white p-1.5 shadow-2xs">
                        {tabs.map((tab) => {
                            const active = filterState.status === tab.id;
                            return (
                                <button
                                    key={tab.id}
                                    type="button"
                                    onClick={() => handleTabChange(tab.id)}
                                    className={`inline-flex shrink-0 items-center gap-2 rounded-lg px-3.5 py-2 text-xs font-semibold transition-colors cursor-pointer ${
                                        active
                                            ? 'bg-[#005BAA] text-white shadow-xs'
                                            : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
                                    }`}
                                >
                                    <span>{tab.label}</span>
                                    <span
                                        className={`rounded-full px-1.5 py-0.5 font-mono text-[10px] font-bold tabular-nums ${
                                            active ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'
                                        }`}
                                    >
                                        {tab.count}
                                    </span>
                                </button>
                            );
                        })}
                    </div>

                    <div className="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs">
                        <div className="grid grid-cols-1 gap-2.5 lg:grid-cols-12">
                            <form onSubmit={handleSearchSubmit} className="relative flex items-center lg:col-span-6">
                                <Search size={15} className="pointer-events-none absolute left-3.5 text-slate-400" />
                                <input
                                    type="text"
                                    value={filterState.search}
                                    onChange={(e) => setFilterState({ ...filterState, search: e.target.value })}
                                    placeholder="Tìm theo tiêu đề tài liệu, mã môn hoặc tên học phần..."
                                    className="h-9 w-full rounded-xl border border-slate-200 bg-slate-50/60 pl-9 pr-20 text-xs font-medium text-slate-800 placeholder:text-slate-400 focus:border-[#005BAA] focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#005BAA]"
                                />
                                <button
                                    type="submit"
                                    className="absolute right-1.5 rounded-lg bg-[#005BAA] px-3 py-1 text-[11px] font-semibold text-white hover:bg-blue-700 cursor-pointer"
                                >
                                    Lọc
                                </button>
                            </form>

                            <div className="lg:col-span-3">
                                <select
                                    value={filterState.category}
                                    onChange={(e) => applyFilters({ ...filterState, category: e.target.value })}
                                    className="h-9 w-full rounded-xl border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 focus:border-[#005BAA] focus:outline-none focus:ring-1 focus:ring-[#005BAA] cursor-pointer"
                                >
                                    <option value="ALL">Tất cả phân loại</option>
                                    <option value="BAI_GIANG">Bài giảng / Slide</option>
                                    <option value="DE_THI">Đề thi</option>
                                    <option value="BAI_TAP">Bài tập</option>
                                    <option value="DO_AN">Đồ án</option>
                                    <option value="GIAO_TRINH">Giáo trình</option>
                                    <option value="KHAC">Khác</option>
                                </select>
                            </div>

                            <div className="lg:col-span-3">
                                <select
                                    value={filterState.sort}
                                    onChange={(e) => applyFilters({ ...filterState, sort: e.target.value })}
                                    className="h-9 w-full rounded-xl border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 focus:border-[#005BAA] focus:outline-none focus:ring-1 focus:ring-[#005BAA] cursor-pointer"
                                >
                                    <option value="latest">Mới đăng gần đây</option>
                                    <option value="downloads">Lượt tải cao nhất</option>
                                    <option value="likes">Lượt thích cao nhất</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </section>

                {/* 4. Danh sách tài liệu của tôi */}
                {list.length > 0 ? (
                    <section className="space-y-3">
                        {list.map((doc) => {
                            const cat = getCategoryMeta(doc.phan_loai);
                            const policy = doc.policy || {};
                            const removalReq = doc.latest_removal_request;
                            const remainingLabel = formatRemainingTime(policy.self_delete_remaining_minutes);
                            const ext = (doc.dinh_dang_tep || 'FILE').toUpperCase();

                            return (
                                <article
                                    key={doc.ma_tai_lieu}
                                    className="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-2xs transition-all hover:border-slate-300"
                                >
                                    <div className="flex flex-col justify-between gap-4 lg:flex-row lg:items-start">
                                        {/* Cột trái: Thông tin học liệu */}
                                        <div className="min-w-0 flex-1 space-y-2.5">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <span className="rounded-md bg-slate-900 px-2 py-0.5 font-mono text-[10px] font-bold text-white">
                                                    {ext}
                                                </span>
                                                <span className={`rounded-full border px-2.5 py-0.5 text-[11px] font-semibold ${cat.cls}`}>
                                                    {cat.label}
                                                </span>
                                                {getStatusBadge(doc)}
                                                <span className="rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 font-mono text-[11px] font-semibold text-slate-600">
                                                    v{doc.phien_ban || '1.0'}
                                                </span>
                                                {policy.is_community_owned && !doc.is_trashed && (
                                                    <span
                                                        className="inline-flex items-center gap-1 rounded-full border border-amber-300 bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800"
                                                        title={`Đạt tối thiểu ${policyConfig.community_threshold} lượt tải — thuộc quyền sở hữu cộng đồng`}
                                                    >
                                                        <Shield size={11} /> Sở hữu cộng đồng
                                                    </span>
                                                )}
                                            </div>

                                            {/* Tiêu đề & Học phần */}
                                            <div>
                                                {!doc.is_trashed ? (
                                                    <Link
                                                        href={route('documents.show', doc.ma_tai_lieu)}
                                                        className="text-base font-bold text-slate-900 transition-colors hover:text-[#005BAA]"
                                                    >
                                                        {doc.tieu_de}
                                                    </Link>
                                                ) : (
                                                    <h3 className="text-base font-bold text-slate-600 line-through">
                                                        {doc.tieu_de}
                                                    </h3>
                                                )}

                                                {doc.mon_hoc && (
                                                    <div className="mt-1 flex items-center gap-1.5 text-xs text-slate-600">
                                                        <span className="rounded bg-blue-50 px-1.5 py-0.5 font-mono text-[11px] font-bold text-[#005BAA] border border-blue-100">
                                                            {doc.mon_hoc.ma_hoc_phan}
                                                        </span>
                                                        <span className="truncate font-medium">
                                                            {doc.mon_hoc.ten_mon_hoc}
                                                        </span>
                                                    </div>
                                                )}
                                            </div>

                                            {doc.mo_ta && (
                                                <p className="line-clamp-2 text-xs leading-relaxed text-slate-500">
                                                    {doc.mo_ta}
                                                </p>
                                            )}

                                            {/* Chỉ số tệp */}
                                            <div className="flex flex-wrap items-center gap-x-4 gap-y-1 pt-1 text-xs text-slate-500">
                                                <span className="inline-flex items-center gap-1 font-medium text-slate-700">
                                                    <Download size={13} className="text-[#005BAA]" />
                                                    <strong className="font-mono tabular-nums">{doc.luot_tai}</strong> lượt tải
                                                </span>
                                                <span className="inline-flex items-center gap-1 font-medium text-slate-700">
                                                    <ThumbsUp size={13} className="text-amber-600" />
                                                    <strong className="font-mono tabular-nums">{doc.luot_thich}</strong> thích
                                                </span>
                                                <span className="font-mono text-[11px] text-slate-400">
                                                    {formatFileSize(doc.dung_luong_kb)}
                                                </span>
                                                <span className="inline-flex items-center gap-1 text-[11px] text-slate-400">
                                                    <Calendar size={12} />
                                                    Đăng lúc: {formatDateTime(doc.created_at)}
                                                </span>
                                            </div>

                                            {/* Cảnh báo Lớp 2 SimHash hoặc Lý do kiểm duyệt */}
                                            {doc.ly_do_trang_thai && !doc.is_trashed && (
                                                <div className="flex items-start gap-2 rounded-xl border border-amber-200/90 bg-amber-50/70 px-3 py-2 text-xs text-amber-900">
                                                    <FileWarning size={14} className="mt-0.5 shrink-0 text-amber-600" />
                                                    <span>{doc.ly_do_trang_thai}</span>
                                                </div>
                                            )}

                                            {/* Thông tin xóa mềm nếu ở trong thùng rác */}
                                            {doc.is_trashed && (
                                                <div className="rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs text-slate-600 space-y-1">
                                                    <div>
                                                        <strong>Đã chuyển thùng rác lúc:</strong> {formatDateTime(doc.ngay_xoa_tam)}
                                                        {doc.han_luu_thung_rac && (
                                                            <span className="ml-2 text-slate-500">
                                                                (Hạn lưu trữ đến: {formatDateTime(doc.han_luu_thung_rac)})
                                                            </span>
                                                        )}
                                                    </div>
                                                    {doc.ly_do_xoa && (
                                                        <div>
                                                            <strong>Lý do xóa:</strong> <em>"{doc.ly_do_xoa}"</em>
                                                        </div>
                                                    )}
                                                </div>
                                            )}

                                            {/* Trạng thái đơn yêu cầu gỡ bỏ gần nhất */}
                                            {removalReq && !doc.is_trashed && (
                                                <div
                                                    className={`rounded-xl border px-3.5 py-2.5 text-xs space-y-1 ${
                                                        removalReq.trang_thai === 'CHO_XU_LY'
                                                            ? 'border-indigo-200 bg-indigo-50/60 text-indigo-900'
                                                            : removalReq.trang_thai === 'TU_CHOI'
                                                            ? 'border-rose-200 bg-rose-50/60 text-rose-900'
                                                            : 'border-emerald-200 bg-emerald-50/60 text-emerald-900'
                                                    }`}
                                                >
                                                    <div className="flex flex-wrap items-center justify-between gap-2 font-bold">
                                                        <span>
                                                            {removalReq.trang_thai === 'CHO_XU_LY' && 'Đơn xin gỡ đang chờ Ban kiểm duyệt xử lý'}
                                                            {removalReq.trang_thai === 'TU_CHOI' && 'Đơn xin gỡ gần nhất đã bị từ chối'}
                                                            {removalReq.trang_thai === 'DA_DUYET' && 'Đơn xin gỡ đã được chấp thuận'}
                                                        </span>
                                                        <span className="font-mono text-[11px] font-normal opacity-80">
                                                            #{removalReq.ma_yeu_cau_go_bo} • {formatDateTime(removalReq.created_at)}
                                                        </span>
                                                    </div>
                                                    <p className="italic opacity-90">Lý do đã gửi: "{removalReq.ly_do}"</p>
                                                    {removalReq.trang_thai === 'TU_CHOI' && removalReq.ly_do_tu_choi && (
                                                        <p className="font-semibold text-rose-700">
                                                            Phản hồi từ Kiểm duyệt viên: "{removalReq.ly_do_tu_choi}"
                                                        </p>
                                                    )}
                                                </div>
                                            )}
                                        </div>

                                        {/* Cột phải: Cụm nút thao tác kiểm tra theo điều kiện cài đặt */}
                                        {!doc.is_trashed && (
                                            <div className="flex shrink-0 flex-col items-stretch gap-2 border-t border-slate-100 pt-3 lg:w-60 lg:border-t-0 lg:border-l lg:pl-4 lg:pt-0">
                                                <Link
                                                    href={route('documents.show', doc.ma_tai_lieu)}
                                                    className="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-700 transition-colors hover:border-[#005BAA] hover:bg-blue-50 hover:text-[#005BAA]"
                                                >
                                                    <ExternalLink size={13} />
                                                    <span>Xem chi tiết tài liệu</span>
                                                </Link>

                                                {/* NÚT 1: TỰ XÓA TÀI LIỆU (Kiểm tra theo cấu hình 24h & 0 lượt tải) */}
                                                <button
                                                    type="button"
                                                    disabled={!policy.can_self_delete}
                                                    onClick={() => openSelfDeleteModal(doc)}
                                                    title={policy.self_delete_block_reason || 'Tự xóa mềm tài liệu vào thùng rác'}
                                                    className={`inline-flex items-center justify-center gap-1.5 rounded-xl border px-3.5 py-2 text-xs font-bold transition-colors ${
                                                        policy.can_self_delete
                                                            ? 'border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-600 hover:text-white cursor-pointer'
                                                            : 'border-slate-200 bg-slate-100 text-slate-400 cursor-not-allowed'
                                                    }`}
                                                >
                                                    <Trash2 size={13} />
                                                    <span>Xóa tài liệu</span>
                                                </button>

                                                {policy.can_self_delete && remainingLabel && (
                                                    <p className="text-center text-[11px] font-medium text-emerald-700">
                                                        {remainingLabel} (0 lượt tải)
                                                    </p>
                                                )}

                                                {!policy.can_self_delete && policy.self_delete_block_reason && (
                                                    <p className="text-[11px] leading-snug text-slate-500">
                                                        Khóa tự xóa: {policy.self_delete_block_reason}
                                                    </p>
                                                )}

                                                {/* NÚT 2: GỬI YÊU CẦU GỠ BỎ (Mở khi không còn quyền tự xóa mềm) */}
                                                {policy.has_pending_removal ? (
                                                    <button
                                                        type="button"
                                                        disabled
                                                        className="inline-flex items-center justify-center gap-1.5 rounded-xl border border-indigo-200 bg-indigo-50 px-3.5 py-2 text-xs font-bold text-indigo-700 cursor-not-allowed"
                                                    >
                                                        <Clock size={13} />
                                                        <span>Đang chờ xét duyệt gỡ</span>
                                                    </button>
                                                ) : (
                                                    policy.can_request_removal && (
                                                        <button
                                                            type="button"
                                                            onClick={() => openRemovalRequestModal(doc)}
                                                            className="inline-flex items-center justify-center gap-1.5 rounded-xl border border-amber-300 bg-amber-50 px-3.5 py-2 text-xs font-bold text-amber-900 transition-colors hover:bg-amber-500 hover:text-white hover:border-amber-500 cursor-pointer"
                                                        >
                                                            <Send size={13} />
                                                            <span>Gửi yêu cầu gỡ bỏ</span>
                                                        </button>
                                                    )
                                                )}
                                            </div>
                                        )}
                                    </div>
                                </article>
                            );
                        })}

                        {paginationLinks.length > 3 && (
                            <Pagination links={paginationLinks} className="border-t border-slate-100 pt-4" />
                        )}
                    </section>
                ) : (
                    <section className="rounded-2xl border border-dashed border-slate-200 bg-white p-12 text-center space-y-3">
                        <FileText size={38} className="mx-auto text-slate-300" />
                        <div>
                            <h3 className="text-sm font-bold text-slate-800">
                                Không tìm thấy tài liệu nào trong mục này
                            </h3>
                            <p className="mx-auto mt-1 max-w-md text-xs text-slate-500">
                                Bạn có thể đặt lại bộ lọc tìm kiếm hoặc tải lên tài liệu học tập mới để nhận điểm đóng góp từ hệ thống.
                            </p>
                        </div>
                        <div className="flex items-center justify-center gap-2 pt-1">
                            <button
                                type="button"
                                onClick={handleResetFilters}
                                className="inline-flex items-center gap-1.5 rounded-xl bg-slate-100 px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-200 cursor-pointer"
                            >
                                <RotateCcw size={13} />
                                <span>Đặt lại bộ lọc</span>
                            </button>
                            <Link
                                href={route('documents.create')}
                                className="inline-flex items-center gap-1.5 rounded-xl bg-[#005BAA] px-4 py-2 text-xs font-bold text-white hover:bg-blue-700"
                            >
                                <Upload size={13} />
                                <span>Đăng tài liệu ngay</span>
                            </Link>
                        </div>
                    </section>
                )}
            </div>

            {/* MODAL 1: XÁC NHẬN TỰ XÓA MỀM (TRONG 24 GIỜ ĐẦU & 0 LƯỢT TẢI) */}
            {deleteModal.isOpen && deleteModal.doc && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
                    <div className="w-full max-w-lg overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl">
                        <div className="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                            <div className="flex items-center gap-2.5">
                                <div className="flex h-9 w-9 items-center justify-center rounded-xl bg-rose-50 text-rose-600">
                                    <Trash2 size={18} />
                                </div>
                                <div>
                                    <h3 className="text-sm font-bold text-slate-900">Tự xóa tài liệu mới đăng</h3>
                                    <p className="text-[11px] text-slate-500">
                                        Đủ điều kiện xóa mềm trong {policyConfig.self_delete_hours}h đầu (0 lượt tải)
                                    </p>
                                </div>
                            </div>
                            <button
                                type="button"
                                onClick={() => setDeleteModal({ isOpen: false, doc: null, reason: '', submitting: false, localError: '' })}
                                className="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 cursor-pointer"
                            >
                                <X size={18} />
                            </button>
                        </div>

                        <form onSubmit={handleSelfDeleteSubmit} className="space-y-4 p-6">
                            <div className="rounded-xl border border-slate-200/80 bg-slate-50 p-3.5 text-xs">
                                <p className="font-bold text-slate-800">{deleteModal.doc.tieu_de}</p>
                                {deleteModal.doc.mon_hoc && (
                                    <p className="mt-0.5 text-slate-500">
                                        Học phần: {deleteModal.doc.mon_hoc.ma_hoc_phan} — {deleteModal.doc.mon_hoc.ten_mon_hoc}
                                    </p>
                                )}
                            </div>

                            <div>
                                <label className="mb-1.5 block text-xs font-bold text-slate-700">
                                    Lý do xóa tài liệu <span className="text-rose-600">*</span>
                                </label>
                                <textarea
                                    rows={3}
                                    maxLength={2000}
                                    value={deleteModal.reason}
                                    onChange={(e) => setDeleteModal({ ...deleteModal, reason: e.target.value })}
                                    placeholder="Ví dụ: Em tải nhầm tệp bản nháp, muốn xóa để đăng lại bản hoàn chỉnh..."
                                    className="w-full rounded-xl border border-slate-200 p-3 text-xs text-slate-800 focus:border-rose-500 focus:outline-none focus:ring-1 focus:ring-rose-500"
                                />
                                {deleteModal.localError && (
                                    <p className="mt-1.5 text-xs font-semibold text-rose-600">{deleteModal.localError}</p>
                                )}
                            </div>

                            <div className="flex items-center justify-end gap-2 border-t border-slate-100 pt-3">
                                <button
                                    type="button"
                                    disabled={deleteModal.submitting}
                                    onClick={() => setDeleteModal({ isOpen: false, doc: null, reason: '', submitting: false, localError: '' })}
                                    className="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer"
                                >
                                    Hủy bỏ
                                </button>
                                <button
                                    type="submit"
                                    disabled={deleteModal.submitting}
                                    className="inline-flex items-center gap-1.5 rounded-xl bg-rose-600 px-4 py-2 text-xs font-bold text-white shadow-xs hover:bg-rose-700 disabled:opacity-60 cursor-pointer"
                                >
                                    <Trash2 size={14} />
                                    <span>{deleteModal.submitting ? 'Đang chuyển thùng rác...' : 'Xác nhận xóa mềm'}</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* MODAL 2: GỬI YÊU CẦU GỠ BỎ TÀI LIỆU TỚI BAN KIỂM DUYỆT */}
            {removalModal.isOpen && removalModal.doc && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
                    <div className="w-full max-w-lg overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl">
                        <div className="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                            <div className="flex items-center gap-2.5">
                                <div className="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-amber-700">
                                    <Send size={17} />
                                </div>
                                <div>
                                    <h3 className="text-sm font-bold text-slate-900">Gửi yêu cầu gỡ bỏ tài liệu</h3>
                                    <p className="text-[11px] text-slate-500">
                                        Đơn sẽ được chuyển tới Kiểm duyệt viên / Quản trị viên xét duyệt
                                    </p>
                                </div>
                            </div>
                            <button
                                type="button"
                                onClick={() => setRemovalModal({ isOpen: false, doc: null, reason: '', submitting: false, localError: '' })}
                                className="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 cursor-pointer"
                            >
                                <X size={18} />
                            </button>
                        </div>

                        <form onSubmit={handleRemovalRequestSubmit} className="space-y-4 p-6">
                            <div className="rounded-xl border border-slate-200/80 bg-slate-50 p-3.5 text-xs space-y-1">
                                <p className="font-bold text-slate-800">{removalModal.doc.tieu_de}</p>
                                <div className="flex flex-wrap items-center gap-3 text-slate-500">
                                    {removalModal.doc.mon_hoc && (
                                        <span>Môn: {removalModal.doc.mon_hoc.ma_hoc_phan}</span>
                                    )}
                                    <span>
                                        Lượt tải hiện tại: <strong>{removalModal.doc.luot_tai}</strong> / ngưỡng cộng đồng{' '}
                                        <strong>{policyConfig.community_threshold}</strong>
                                    </span>
                                </div>
                            </div>

                            {removalModal.doc.policy?.is_community_owned ? (
                                <div className="flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50/80 p-3 text-xs text-amber-900">
                                    <Shield size={15} className="mt-0.5 shrink-0 text-amber-700" />
                                    <span>
                                        Tài liệu đã đạt ngưỡng <strong>Sở hữu cộng đồng (&ge; {policyConfig.community_threshold} lượt tải)</strong>. Ban kiểm duyệt sẽ đối chiếu lý do trước khi quyết định gỡ bỏ.
                                    </span>
                                </div>
                            ) : (
                                removalModal.doc.policy?.community_advisory && (
                                    <div className="flex items-start gap-2 rounded-xl border border-blue-200 bg-blue-50/70 p-3 text-xs text-blue-900">
                                        <Info size={15} className="mt-0.5 shrink-0 text-[#005BAA]" />
                                        <span>{removalModal.doc.policy.community_advisory}</span>
                                    </div>
                                )
                            )}

                            <div>
                                <label className="mb-1.5 block text-xs font-bold text-slate-700">
                                    Lý do xin gỡ bỏ tài liệu <span className="text-rose-600">*</span>
                                </label>
                                <textarea
                                    rows={4}
                                    maxLength={2000}
                                    value={removalModal.reason}
                                    onChange={(e) => setRemovalModal({ ...removalModal, reason: e.target.value })}
                                    placeholder="Trình bày rõ lý do bạn muốn gỡ tài liệu này (ví dụ: nội dung đề cương đã thay đổi, phát hiện sai sót công thức cần biên soạn lại...)"
                                    className="w-full rounded-xl border border-slate-200 p-3 text-xs text-slate-800 focus:border-[#005BAA] focus:outline-none focus:ring-1 focus:ring-[#005BAA]"
                                />
                                {removalModal.localError && (
                                    <p className="mt-1.5 text-xs font-semibold text-rose-600">{removalModal.localError}</p>
                                )}
                            </div>

                            <div className="flex items-center justify-end gap-2 border-t border-slate-100 pt-3">
                                <button
                                    type="button"
                                    disabled={removalModal.submitting}
                                    onClick={() => setRemovalModal({ isOpen: false, doc: null, reason: '', submitting: false, localError: '' })}
                                    className="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer"
                                >
                                    Hủy bỏ
                                </button>
                                <button
                                    type="submit"
                                    disabled={removalModal.submitting}
                                    className="inline-flex items-center gap-1.5 rounded-xl bg-[#005BAA] px-4 py-2 text-xs font-bold text-white shadow-xs hover:bg-blue-800 disabled:opacity-60 cursor-pointer"
                                >
                                    <Send size={14} />
                                    <span>{removalModal.submitting ? 'Đang gửi đơn...' : 'Gửi yêu cầu xét duyệt'}</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}
        </StudentLayout>
    );
}
