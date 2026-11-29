import { useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import ApplicationLogo from '@/Components/ApplicationLogo';
import {
    GraduationCap,
    BookOpen,
    Award,
    Star,
    ShieldCheck,
    Search,
    ArrowRight,
    Coins,
    Users,
    FileText,
    CheckCircle,
    Info,
    X,
    Lock,
    Bookmark,
    Sparkles,
    Layers,
    Compass,
} from 'lucide-react';

export default function Welcome({ auth, laravelVersion, phpVersion }) {
    const [showWalletModal, setShowWalletModal] = useState(false);

    const quickFaculties = [
        { code: 'CNTT', name: 'Công nghệ thông tin', style: 'bg-blue-50 text-[#005baa] border-blue-200 hover:bg-[#005baa] hover:text-white' },
        { code: 'KT', name: 'Kinh tế - QTKD', style: 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-500 hover:text-white' },
        { code: 'SP', name: 'Sư phạm', style: 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-600 hover:text-white' },
        { code: 'NN', name: 'Nông nghiệp & TNTN', style: 'bg-teal-50 text-teal-700 border-teal-200 hover:bg-teal-600 hover:text-white' },
        { code: 'KHXH', name: 'KHXH & Nhân văn', style: 'bg-violet-50 text-violet-700 border-violet-200 hover:bg-violet-600 hover:text-white' },
        { code: 'Ngoại ngữ', name: 'Ngoại ngữ', style: 'bg-sky-50 text-sky-700 border-sky-200 hover:bg-sky-600 hover:text-white' },
    ];

    return (
        <>
            <Head title="AGU Academic Hub — Cổng Tri thức & Học thuật Đại học An Giang" />

            <div className="min-h-screen bg-slate-50 text-slate-800 flex flex-col antialiased selection:bg-[#005baa] selection:text-white">
                {/* Thanh nhấn nhận diện thương hiệu AGU */}
                <div className="h-1 w-full bg-gradient-to-r from-[#005baa] via-[#00a896] to-[#FFC72C]" />

                {/* Top Navigation */}
                <header className="sticky top-0 z-40 border-b border-slate-200/80 bg-white/95 backdrop-blur-md shadow-2xs">
                    <div className="mx-auto flex max-w-7xl items-center justify-between px-4 py-3 sm:px-6 lg:px-8">
                        <Link
                            href={auth?.user ? route('dashboard') : route('home')}
                            className="flex items-center gap-3 group focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#005baa] rounded-lg p-0.5"
                        >
                            <div className="w-9 h-9 sm:w-10 sm:h-10 flex items-center justify-center shrink-0">
                                <ApplicationLogo className="w-full h-full group-hover:scale-105 transition-transform" />
                            </div>
                            <div>
                                <span className="block text-base font-extrabold tracking-tight text-slate-900 leading-tight group-hover:text-[#005baa] transition-colors">
                                    AGU Academic Hub
                                </span>
                                <span className="block text-xs font-medium text-slate-500">
                                    Đại học An Giang — ĐHQG-HCM
                                </span>
                            </div>
                        </Link>

                        <nav className="flex items-center gap-2 sm:gap-3">
                            <Link
                                href={route('faculties.index')}
                                className="hidden md:inline-flex items-center gap-1.5 px-3 py-2 text-sm font-semibold text-slate-600 hover:text-[#005baa] transition-colors rounded-xl hover:bg-blue-50/70"
                            >
                                <BookOpen className="h-4 w-4 text-[#005baa]" />
                                Khoa & Môn học
                            </Link>
                            <Link
                                href={route('document-requests.index')}
                                className="hidden md:inline-flex items-center gap-1.5 px-3 py-2 text-sm font-semibold text-slate-600 hover:text-amber-700 transition-colors rounded-xl hover:bg-amber-50/80"
                            >
                                <Coins className="h-4 w-4 text-amber-500" />
                                Săn thưởng Bounty
                            </Link>

                            {auth?.user ? (
                                <Link
                                    href={route('dashboard')}
                                    className="inline-flex items-center gap-2 rounded-xl bg-[#005baa] px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-blue-700 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#005baa] focus-visible:ring-offset-2"
                                >
                                    <span>Bảng điều khiển</span>
                                    <ArrowRight className="h-4 w-4" />
                                </Link>
                            ) : (
                                <div className="flex items-center gap-2">
                                    <Link
                                        href={route('login')}
                                        className="rounded-xl px-4 py-2 text-sm font-semibold text-[#005baa] hover:bg-blue-50 transition-colors"
                                    >
                                        Đăng nhập
                                    </Link>
                                    <Link
                                        href={route('alumni.register')}
                                        className="inline-flex items-center gap-1.5 rounded-xl bg-[#005baa] px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-blue-700 transition-all active:scale-[0.98]"
                                    >
                                        <Users className="h-4 w-4 text-[#FFC72C]" />
                                        <span>Cựu sinh viên</span>
                                    </Link>
                                </div>
                            )}
                        </nav>
                    </div>
                </header>

                <main className="flex-1">
                    {/* Hero Section: Tông màu AGU Gradient Đậm Nét & Thu Hút */}
                    <section className="relative overflow-hidden bg-gradient-to-br from-[#003a70] via-[#005baa] to-[#0077b6] py-14 text-white sm:py-20">
                        {/* Họa tiết nền chấm bi + ánh sáng vàng/ngọc */}
                        <div className="pointer-events-none absolute inset-0 opacity-10 bg-[radial-gradient(#ffffff_1px,transparent_1px)] [background-size:20px_20px]" />
                        <div className="pointer-events-none absolute -right-24 -top-24 h-80 w-80 rounded-full bg-[#00a896]/25 blur-3xl" />
                        <div className="pointer-events-none absolute -left-24 -bottom-24 h-80 w-80 rounded-full bg-[#FFC72C]/20 blur-3xl" />

                        <div className="relative z-10 mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                            <div className="grid grid-cols-1 items-center gap-12 lg:grid-cols-12">
                                {/* Left Content */}
                                <div className="text-left lg:col-span-7">
                                    {/* Context Pill */}
                                    <div className="mb-6 inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/15 px-3.5 py-1.5 text-xs font-semibold text-blue-50 backdrop-blur-xs">
                                        <span className="h-2 w-2 rounded-full bg-[#FFC72C] animate-pulse" />
                                        <span>Cổng thông tin học liệu chính thức · ĐHQG-HCM - AGU</span>
                                    </div>

                                    <h1 className="text-3xl font-extrabold leading-tight tracking-tight text-white sm:text-4xl lg:text-5xl">
                                        Chia sẻ tài liệu, kết nối học thuật &{' '}
                                        <span className="text-[#FFC72C]">nâng tầm tri thức</span>
                                    </h1>

                                    <p className="mt-5 max-w-2xl text-base leading-relaxed text-blue-100/95 sm:text-lg">
                                        Hệ thống số hóa đề cương, bài giảng, slide và đề thi có thẩm định của Trường Đại học An Giang. Hỗ trợ sinh viên tra cứu minh bạch, đánh giá môn học và săn thưởng tài liệu hiệu quả.
                                    </p>

                                    {/* CTAs */}
                                    <div className="mt-8 flex flex-wrap items-center gap-3.5">
                                        <Link
                                            href={route('faculties.index')}
                                            className="group inline-flex items-center justify-center gap-2 rounded-xl bg-[#FFC72C] px-6 py-3.5 text-sm font-bold text-slate-950 shadow-lg shadow-slate-950/20 transition-all hover:bg-amber-300 active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FFC72C]"
                                        >
                                            <Search className="h-4 w-4" />
                                            <span>Tra cứu kho môn học</span>
                                            <ArrowRight className="h-4 w-4 transition-transform group-hover:translate-x-0.5" />
                                        </Link>

                                        {auth?.user ? (
                                            <Link
                                                href={route('dashboard')}
                                                className="inline-flex items-center justify-center gap-2 rounded-xl border border-white/25 bg-white/12 px-5 py-3.5 text-sm font-semibold text-white backdrop-blur-xs transition-all hover:bg-white/20"
                                            >
                                                <span>Bảng điều khiển cá nhân</span>
                                                <ArrowRight className="h-4 w-4" />
                                            </Link>
                                        ) : (
                                            <Link
                                                href={route('login')}
                                                className="inline-flex items-center justify-center gap-2 rounded-xl border border-white/25 bg-white/12 px-5 py-3.5 text-sm font-semibold text-white backdrop-blur-xs transition-all hover:bg-white/20"
                                            >
                                                <GraduationCap className="h-4 w-4 text-[#FFC72C]" />
                                                <span>Đăng nhập sinh viên AGU</span>
                                            </Link>
                                        )}
                                    </div>

                                    {/* Trust Bar */}
                                    <div className="mt-10 flex flex-wrap items-center gap-x-6 gap-y-2.5 border-t border-white/15 pt-6 text-xs font-medium text-blue-100">
                                        <span className="flex items-center gap-1.5">
                                            <CheckCircle className="h-4 w-4 text-[#FFC72C]" />
                                            Kiểm duyệt liêm chính học thuật
                                        </span>
                                        <span className="flex items-center gap-1.5">
                                            <CheckCircle className="h-4 w-4 text-emerald-300" />
                                            Theo chuẩn khung chương trình AGU
                                        </span>
                                        <span className="flex items-center gap-1.5">
                                            <CheckCircle className="h-4 w-4 text-sky-300" />
                                            Mã băm SHA-256 chống trùng lặp
                                        </span>
                                    </div>
                                </div>

                                {/* Right: Glassmorphic Academic Preview Showcase */}
                                <div className="lg:col-span-5">
                                    <div className="rounded-2xl border border-white/20 bg-white/10 p-5 shadow-2xl backdrop-blur-md">
                                        <div className="flex items-center justify-between border-b border-white/15 pb-3 text-xs">
                                            <div className="flex items-center gap-2 font-semibold text-white">
                                                <FileText className="h-4 w-4 text-[#FFC72C]" />
                                                <span>Tài liệu mẫu đã kiểm duyệt</span>
                                            </div>
                                            <span className="inline-flex items-center gap-1 rounded-full border border-emerald-300/40 bg-emerald-400/20 px-2.5 py-0.5 text-[11px] font-bold text-emerald-200">
                                                <ShieldCheck className="h-3 w-3" />
                                                Chính thức
                                            </span>
                                        </div>

                                        {/* Main Document Specimen */}
                                        <div className="mt-4 overflow-hidden rounded-xl border border-white/20 bg-white text-slate-900 shadow-lg">
                                            <div className="h-1 w-full bg-gradient-to-r from-[#005baa] via-[#00a896] to-[#FFC72C]" />
                                            <div className="p-4">
                                                <div className="flex items-start justify-between gap-2">
                                                    <div>
                                                        <span className="inline-block rounded-md bg-blue-50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-[#005baa]">
                                                            KHOA CÔNG NGHỆ THÔNG TIN
                                                        </span>
                                                        <h4 className="mt-2 text-sm font-bold leading-snug text-slate-900">
                                                            Đề cương chi tiết & Ngân hàng câu hỏi Lập trình hướng đối tượng
                                                        </h4>
                                                        <p className="mt-1 text-xs text-slate-500">
                                                            Mã học phần: <span className="font-mono font-bold text-[#005baa]">COS201</span> · 3 Tín chỉ
                                                        </p>
                                                    </div>
                                                    <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-[#005baa]">
                                                        <Bookmark className="h-4 w-4" />
                                                    </div>
                                                </div>

                                                <div className="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-xs text-slate-500">
                                                    <span className="rounded bg-slate-100 px-2 py-0.5 font-mono text-[11px] text-slate-500">
                                                        sha256:8b4e...9f12
                                                    </span>
                                                    <span className="font-semibold text-slate-700">Học kỳ 1 · 2026-2027</span>
                                                </div>
                                            </div>
                                        </div>

                                        {/* Mini Highlight Cards */}
                                        <div className="mt-3 grid grid-cols-2 gap-3">
                                            <div className="rounded-xl border border-white/15 bg-white/10 p-3 backdrop-blur-xs">
                                                <div className="flex items-center gap-1.5 text-[11px] font-bold text-[#FFC72C]">
                                                    <Coins className="h-3.5 w-3.5" />
                                                    <span>+50 pts Bounty</span>
                                                </div>
                                                <p className="mt-1 truncate text-xs font-medium text-white">
                                                    Đề thi giữa kỳ Cơ sở dữ liệu
                                                </p>
                                            </div>
                                            <div className="rounded-xl border border-white/15 bg-white/10 p-3 backdrop-blur-xs">
                                                <div className="flex items-center gap-1.5 text-[11px] font-bold text-emerald-300">
                                                    <Star className="h-3.5 w-3.5 fill-amber-300 text-amber-300" />
                                                    <span>4.8 / 5.0 Đánh giá</span>
                                                </div>
                                                <p className="mt-1 truncate text-xs font-medium text-white">
                                                    Nhận xét ẩn danh 2 lớp
                                                </p>
                                            </div>
                                        </div>

                                        <div className="mt-4 flex items-center justify-between px-1 text-xs text-blue-100">
                                            <span>Xác thực bởi Ban Thư viện AGU</span>
                                            <Link
                                                href={route('faculties.index')}
                                                className="inline-flex items-center gap-1 font-bold text-[#FFC72C] hover:underline"
                                            >
                                                <span>Xem 240+ tài liệu khác</span>
                                                <ArrowRight className="h-3.5 w-3.5" />
                                            </Link>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    {/* Quick Faculty Discovery Strip */}
                    <section className="border-b border-slate-200/80 bg-white py-5">
                        <div className="mx-auto flex max-w-7xl flex-col items-start justify-between gap-3 px-4 sm:px-6 lg:flex-row lg:items-center lg:px-8">
                            <div className="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-slate-500 shrink-0">
                                <Compass className="h-4 w-4 text-[#005baa]" />
                                <span>Khám phá nhanh theo Khoa:</span>
                            </div>
                            <div className="flex flex-wrap items-center gap-2">
                                {quickFaculties.map((f) => (
                                    <Link
                                        key={f.code}
                                        href={route('faculties.index')}
                                        className={`inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-semibold transition-all ${f.style}`}
                                    >
                                        <span className="font-mono font-bold">{f.code}</span>
                                        <span className="opacity-85">· {f.name}</span>
                                    </Link>
                                ))}
                            </div>
                        </div>
                    </section>

                    {/* Features & Cards Section */}
                    <section className="bg-slate-50 py-14 sm:py-18">
                        <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                            <div className="mb-10 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                                <div className="max-w-2xl">
                                    <span className="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-3 py-1 text-xs font-bold uppercase tracking-wider text-[#005baa] border border-blue-100">
                                        <Layers className="h-3.5 w-3.5" />
                                        Phân hệ học thuật
                                    </span>
                                    <h2 className="mt-3 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
                                        Các cổng dịch vụ trọng tâm cho sinh viên
                                    </h2>
                                    <p className="mt-2 text-sm text-slate-600">
                                        Chọn phân hệ để bắt đầu tra cứu đề cương, đặt hàng tài liệu hoặc tham khảo đánh giá môn học.
                                    </p>
                                </div>
                                <Link
                                    href={route('courses.index')}
                                    className="inline-flex items-center gap-1.5 text-xs font-bold text-[#005baa] hover:underline shrink-0"
                                >
                                    <span>Khám phá toàn bộ kho môn học</span>
                                    <ArrowRight className="h-3.5 w-3.5" />
                                </Link>
                            </div>

                            {/* 4 Color-Coded Clickable Functional Cards */}
                            <div className="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-4">
                                {/* Card 1: Kho Học Liệu Số */}
                                <Link
                                    href={route('faculties.index')}
                                    className="group relative flex flex-col justify-between overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-xs transition-all duration-200 hover:-translate-y-1 hover:border-blue-300 hover:shadow-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#005baa]"
                                >
                                    <div className="h-1.5 w-full bg-gradient-to-r from-[#005baa] to-sky-500" />
                                    <div className="flex flex-1 flex-col justify-between p-6">
                                        <div>
                                            <div className="mb-4 flex h-11 w-11 items-center justify-center rounded-xl border border-blue-100 bg-blue-50 text-[#005baa] transition-colors group-hover:bg-[#005baa] group-hover:text-white">
                                                <FileText className="h-5 w-5" />
                                            </div>
                                            <h4 className="text-base font-bold text-slate-900 transition-colors group-hover:text-[#005baa]">
                                                Kho Học Liệu Số
                                            </h4>
                                            <p className="mt-2 text-xs leading-relaxed text-slate-600">
                                                Đầy đủ đề cương, slide bài giảng và đề thi các học kỳ trước được tổ chức khoa học theo 8+ Khoa và Chuyên ngành.
                                            </p>
                                        </div>
                                        <div className="mt-6 flex items-center justify-between border-t border-slate-100 pt-4 text-xs font-bold text-[#005baa]">
                                            <span>Tra cứu theo Khoa & Môn</span>
                                            <ArrowRight className="h-3.5 w-3.5 transition-transform group-hover:translate-x-1" />
                                        </div>
                                    </div>
                                </Link>

                                {/* Card 2: Săn Thưởng Bounty */}
                                <Link
                                    href={route('document-requests.index')}
                                    className="group relative flex flex-col justify-between overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-xs transition-all duration-200 hover:-translate-y-1 hover:border-amber-300 hover:shadow-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500"
                                >
                                    <div className="h-1.5 w-full bg-gradient-to-r from-amber-400 to-orange-500" />
                                    <div className="flex flex-1 flex-col justify-between p-6">
                                        <div>
                                            <div className="mb-4 flex h-11 w-11 items-center justify-center rounded-xl border border-amber-200/80 bg-amber-50 text-amber-600 transition-colors group-hover:bg-amber-500 group-hover:text-white">
                                                <Award className="h-5 w-5" />
                                            </div>
                                            <h4 className="text-base font-bold text-slate-900 transition-colors group-hover:text-amber-700">
                                                Săn Thưởng Bounty
                                            </h4>
                                            <p className="mt-2 text-xs leading-relaxed text-slate-600">
                                                Đặt hàng tài liệu hiếm bằng điểm cọc học thuật. Sinh viên khóa trên và cựu sinh viên đóng góp để nhận giải ngân điểm thưởng.
                                            </p>
                                        </div>
                                        <div className="mt-6 flex items-center justify-between border-t border-slate-100 pt-4 text-xs font-bold text-amber-700">
                                            <span>Xem danh sách yêu cầu</span>
                                            <ArrowRight className="h-3.5 w-3.5 transition-transform group-hover:translate-x-1" />
                                        </div>
                                    </div>
                                </Link>

                                {/* Card 3: Đánh Giá Môn Học */}
                                <Link
                                    href={route('courses.index')}
                                    className="group relative flex flex-col justify-between overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-xs transition-all duration-200 hover:-translate-y-1 hover:border-teal-300 hover:shadow-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#00a896]"
                                >
                                    <div className="h-1.5 w-full bg-gradient-to-r from-[#00a896] to-emerald-500" />
                                    <div className="flex flex-1 flex-col justify-between p-6">
                                        <div>
                                            <div className="mb-4 flex h-11 w-11 items-center justify-center rounded-xl border border-teal-200/80 bg-teal-50 text-[#00a896] transition-colors group-hover:bg-[#00a896] group-hover:text-white">
                                                <Star className="h-5 w-5" />
                                            </div>
                                            <h4 className="text-base font-bold text-slate-900 transition-colors group-hover:text-[#00a896]">
                                                Đánh Giá Môn Học
                                            </h4>
                                            <p className="mt-2 text-xs leading-relaxed text-slate-600">
                                                Kinh nghiệm thực tiễn về độ khó, phương pháp ôn tập và khối lượng bài tập. Bộ lọc từ ngữ tự động bảo đảm văn hóa học đường.
                                            </p>
                                        </div>
                                        <div className="mt-6 flex items-center justify-between border-t border-slate-100 pt-4 text-xs font-bold text-[#00a896]">
                                            <span>Xem nhận xét theo môn</span>
                                            <ArrowRight className="h-3.5 w-3.5 transition-transform group-hover:translate-x-1" />
                                        </div>
                                    </div>
                                </Link>

                                {/* Card 4: Ví Điểm Học Thuật */}
                                {auth?.user ? (
                                    <Link
                                        href={route('wallet.index')}
                                        className="group relative flex flex-col justify-between overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-xs transition-all duration-200 hover:-translate-y-1 hover:border-indigo-300 hover:shadow-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                                    >
                                        <div className="h-1.5 w-full bg-gradient-to-r from-indigo-500 to-violet-500" />
                                        <div className="flex flex-1 flex-col justify-between p-6">
                                            <div>
                                                <div className="mb-4 flex h-11 w-11 items-center justify-center rounded-xl border border-indigo-200/80 bg-indigo-50 text-indigo-600 transition-colors group-hover:bg-indigo-600 group-hover:text-white">
                                                    <Coins className="h-5 w-5" />
                                                </div>
                                                <h4 className="text-base font-bold text-slate-900 transition-colors group-hover:text-indigo-700">
                                                    Ví Điểm Học Thuật
                                                </h4>
                                                <p className="mt-2 text-xs leading-relaxed text-slate-600">
                                                    Theo dõi điểm cọc, thưởng đóng góp và lịch sử biến động số dư điểm học thuật cá nhân.
                                                </p>
                                            </div>
                                            <div className="mt-6 flex items-center justify-between border-t border-slate-100 pt-4 text-xs font-bold text-indigo-700">
                                                <span>Xem ví cá nhân</span>
                                                <ArrowRight className="h-3.5 w-3.5 transition-transform group-hover:translate-x-1" />
                                            </div>
                                        </div>
                                    </Link>
                                ) : (
                                    <button
                                        type="button"
                                        onClick={() => setShowWalletModal(true)}
                                        className="group relative flex cursor-pointer flex-col justify-between overflow-hidden rounded-2xl border border-slate-200/90 bg-white text-left shadow-xs transition-all duration-200 hover:-translate-y-1 hover:border-indigo-300 hover:shadow-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                                    >
                                        <div className="h-1.5 w-full bg-gradient-to-r from-indigo-500 to-violet-500" />
                                        <div className="flex flex-1 flex-col justify-between p-6">
                                            <div>
                                                <div className="mb-4 flex h-11 w-11 items-center justify-center rounded-xl border border-indigo-200/80 bg-indigo-50 text-indigo-600 transition-colors group-hover:bg-indigo-600 group-hover:text-white">
                                                    <Coins className="h-5 w-5" />
                                                </div>
                                                <h4 className="text-base font-bold text-slate-900 transition-colors group-hover:text-indigo-700">
                                                    Ví Điểm Học Thuật
                                                </h4>
                                                <p className="mt-2 text-xs leading-relaxed text-slate-600">
                                                    Cơ chế ghi nhận đóng góp tài liệu, lượt thích và chia sẻ giá trị trong cộng đồng sinh viên AGU.
                                                </p>
                                            </div>
                                            <div className="mt-6 flex items-center justify-between border-t border-slate-100 pt-4 text-xs font-bold text-indigo-700">
                                                <span>Xem quy chế tính điểm</span>
                                                <Info className="h-3.5 w-3.5 transition-transform group-hover:scale-110" />
                                            </div>
                                        </div>
                                    </button>
                                )}
                            </div>
                        </div>
                    </section>

                    {/* Stats, How It Works & Integrity Banner */}
                    <section className="border-y border-slate-200 bg-white py-14 sm:py-16">
                        <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-12">
                            {/* 3 Highlight Stats Cards */}
                            <div className="grid grid-cols-1 gap-6 md:grid-cols-3">
                                <div className="rounded-2xl border border-blue-100 bg-gradient-to-br from-blue-50/80 via-white to-white p-6 text-center shadow-2xs">
                                    <div className="mx-auto mb-3 flex h-11 w-11 items-center justify-center rounded-xl bg-[#005baa] text-white shadow-xs">
                                        <GraduationCap className="h-5 w-5" />
                                    </div>
                                    <div className="font-mono text-3xl font-extrabold tracking-tight text-[#005baa] tabular-nums">8+</div>
                                    <div className="mt-1.5 text-sm font-bold text-slate-900">Khoa Đào tạo Chuyên ngành</div>
                                    <p className="mt-1 text-xs text-slate-500">CNTT, Kinh tế, Sư phạm, Nông nghiệp, KHXH&NV, Ngoại ngữ</p>
                                </div>

                                <div className="rounded-2xl border border-emerald-100 bg-gradient-to-br from-emerald-50/80 via-white to-white p-6 text-center shadow-2xs">
                                    <div className="mx-auto mb-3 flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-600 text-white shadow-xs">
                                        <ShieldCheck className="h-5 w-5" />
                                    </div>
                                    <div className="font-mono text-3xl font-extrabold tracking-tight text-emerald-700 tabular-nums">100%</div>
                                    <div className="mt-1.5 text-sm font-bold text-slate-900">Kiểm duyệt Liêm chính</div>
                                    <p className="mt-1 text-xs text-slate-500">Chống trùng lặp mã băm SHA-256 và quy trình hậu kiểm nghiêm ngặt</p>
                                </div>

                                <div className="rounded-2xl border border-amber-100 bg-gradient-to-br from-amber-50/80 via-white to-white p-6 text-center shadow-2xs">
                                    <div className="mx-auto mb-3 flex h-11 w-11 items-center justify-center rounded-xl bg-amber-500 text-white shadow-xs">
                                        <Users className="h-5 w-5" />
                                    </div>
                                    <div className="font-mono text-3xl font-extrabold tracking-tight text-amber-700 tabular-nums">2-Chiều</div>
                                    <div className="mt-1.5 text-sm font-bold text-slate-900">Kết nối Sinh viên & Cựu sinh viên</div>
                                    <p className="mt-1 text-xs text-slate-500">Hỗ trợ truyền trao kinh nghiệm môn học và nguồn tài liệu hiếm</p>
                                </div>
                            </div>

                            {/* Quy trình tham gia 3 bước */}
                            <div className="rounded-2xl border border-slate-200/80 bg-slate-50/80 p-6 sm:p-8">
                                <div className="mb-6 flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                                    <div>
                                        <span className="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-[#00a896]">
                                            <Sparkles className="h-3.5 w-3.5" />
                                            Hướng dẫn bắt đầu
                                        </span>
                                        <h3 className="mt-1 text-lg font-extrabold text-slate-900">
                                            Tham gia cộng đồng học thuật AGU chỉ với 3 bước
                                        </h3>
                                    </div>
                                </div>

                                <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
                                    <div className="rounded-xl border border-slate-200/80 bg-white p-4 shadow-2xs">
                                        <span className="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-[#005baa] font-mono text-xs font-bold text-white">
                                            01
                                        </span>
                                        <h4 className="mt-3 text-sm font-bold text-slate-900">Xác thực tài khoản AGU</h4>
                                        <p className="mt-1 text-xs leading-relaxed text-slate-500">
                                            Sinh viên đăng nhập bằng MSSV / email trường; Cựu sinh viên gửi hồ sơ KYC để được kích hoạt.
                                        </p>
                                    </div>
                                    <div className="rounded-xl border border-slate-200/80 bg-white p-4 shadow-2xs">
                                        <span className="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-[#00a896] font-mono text-xs font-bold text-white">
                                            02
                                        </span>
                                        <h4 className="mt-3 text-sm font-bold text-slate-900">Tra cứu & Đánh giá môn học</h4>
                                        <p className="mt-1 text-xs leading-relaxed text-slate-500">
                                            Tìm tài liệu theo mã học phần, xem trước PDF trực tuyến và tham khảo nhận xét ẩn danh 3 tiêu chí.
                                        </p>
                                    </div>
                                    <div className="rounded-xl border border-slate-200/80 bg-white p-4 shadow-2xs">
                                        <span className="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-amber-500 font-mono text-xs font-bold text-white">
                                            03
                                        </span>
                                        <h4 className="mt-3 text-sm font-bold text-slate-900">Đóng góp & Săn thưởng</h4>
                                        <p className="mt-1 text-xs leading-relaxed text-slate-500">
                                            Chia sẻ học liệu hoặc giải quyết yêu cầu Bounty để tích lũy điểm thưởng và uy tín học thuật.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            {/* Integrity Notice Banner (Dark Navy Authority Style) */}
                            <div className="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#0f172a] via-[#003a70] to-[#005baa] p-6 text-white shadow-md sm:p-8">
                                <div className="pointer-events-none absolute -right-10 -bottom-10 h-44 w-44 rounded-full bg-[#FFC72C]/15 blur-2xl" />
                                <div className="relative z-10 flex flex-col items-center gap-5 sm:flex-row">
                                    <div className="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-[#FFC72C]/40 bg-[#FFC72C]/20 text-[#FFC72C]">
                                        <ShieldCheck className="h-6 w-6" />
                                    </div>
                                    <div className="flex-1 text-center sm:text-left">
                                        <h4 className="text-base font-bold text-white">
                                            Cam kết Liêm chính Học thuật AGU
                                        </h4>
                                        <p className="mt-1 text-xs leading-relaxed text-blue-100/90 sm:text-sm">
                                            Nghiêm cấm phát tán đề thi bí mật chưa công bố hoặc vi phạm bản quyền tác giả. Mọi tài liệu trước khi hiển thị đều qua khâu thẩm duyệt của Ban Thư ký Học thuật.
                                        </p>
                                    </div>
                                    <div className="shrink-0">
                                        <Link
                                            href={route('faculties.index')}
                                            className="inline-flex items-center gap-1.5 rounded-xl bg-[#FFC72C] px-5 py-2.5 text-xs font-bold text-slate-950 shadow-sm transition-all hover:bg-amber-300 active:scale-[0.98]"
                                        >
                                            <span>Bắt đầu tra cứu</span>
                                            <ArrowRight className="h-3.5 w-3.5" />
                                        </Link>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>
                </main>

                {/* Footer tông tối đồng bộ Admin/AGU */}
                <footer className="border-t border-slate-800 bg-[#0f172a] py-12 text-xs text-slate-400">
                    <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                        <div className="mb-8 grid grid-cols-1 gap-8 md:grid-cols-4">
                            <div className="md:col-span-2">
                                <div className="mb-3 flex items-center gap-2.5">
                                    <div className="flex h-8 w-8 shrink-0 items-center justify-center">
                                        <ApplicationLogo className="h-full w-full" />
                                    </div>
                                    <span className="text-sm font-bold text-white">
                                        Trường Đại học An Giang — ĐHQG-HCM
                                    </span>
                                </div>
                                <p className="max-w-md text-xs leading-relaxed text-slate-400">
                                    Cổng thông tin và chia sẻ tài liệu học tập có kiểm duyệt dành riêng cho cộng đồng sinh viên và giảng viên AGU.
                                </p>
                                <p className="mt-2.5 text-xs text-slate-500">
                                    Số 18 Ung Văn Khiêm, Phường Đông Xuyên, TP. Long Xuyên, Tỉnh An Giang.
                                </p>
                            </div>

                            <div>
                                <h5 className="mb-3 text-xs font-bold uppercase tracking-wider text-white">
                                    Liên kết nhanh
                                </h5>
                                <ul className="space-y-2">
                                    <li>
                                        <Link href={route('faculties.index')} className="transition-colors hover:text-[#FFC72C]">
                                            Danh mục Khoa đào tạo
                                        </Link>
                                    </li>
                                    <li>
                                        <Link href={route('document-requests.index')} className="transition-colors hover:text-[#FFC72C]">
                                            Yêu cầu & Săn thưởng Bounty
                                        </Link>
                                    </li>
                                    <li>
                                        <Link href={route('courses.index')} className="transition-colors hover:text-[#FFC72C]">
                                            Tra cứu & Đánh giá môn học
                                        </Link>
                                    </li>
                                    <li>
                                        <Link href={route('alumni.register')} className="transition-colors hover:text-[#FFC72C]">
                                            Đăng ký Cựu sinh viên AGU
                                        </Link>
                                    </li>
                                </ul>
                            </div>

                            <div>
                                <h5 className="mb-3 text-xs font-bold uppercase tracking-wider text-white">
                                    Quy định & Hỗ trợ
                                </h5>
                                <ul className="space-y-2 text-slate-400">
                                    <li>Quy chuẩn Liêm chính Học thuật</li>
                                    <li>Chính sách Bảo mật & Dữ liệu cá nhân</li>
                                    <li>Cơ chế Ví điểm & Giải ngân thưởng</li>
                                    <li>Liên hệ Ban Thư viện & Hỗ trợ sinh viên</li>
                                </ul>
                            </div>
                        </div>

                        <div className="flex flex-col items-center justify-between gap-3 border-t border-slate-800 pt-6 text-slate-500 sm:flex-row">
                            <div>
                                © {new Date().getFullYear()} AGU Academic Hub. Bản quyền thuộc Trường Đại học An Giang.
                            </div>
                            <div>
                                Nền tảng phát triển trên Laravel v{laravelVersion} (PHP v{phpVersion})
                            </div>
                        </div>
                    </div>
                </footer>

                {/* Modal: Giới thiệu Cơ Chế Ví Điểm Học Thuật (Dành cho Khách chưa đăng nhập) */}
                {showWalletModal && (
                    <div
                        className="fixed inset-0 z-[110] flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
                        onMouseDown={(event) => {
                            if (event.target === event.currentTarget) {
                                setShowWalletModal(false);
                            }
                        }}
                    >
                        <div
                            className="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-2xl"
                            role="dialog"
                            aria-modal="true"
                        >
                            <div className="flex items-center justify-between bg-gradient-to-br from-[#005baa] via-[#004e95] to-blue-900 px-6 py-4 text-white">
                                <div className="flex items-center gap-2.5 text-sm font-bold">
                                    <span className="flex h-8 w-8 items-center justify-center rounded-xl bg-white/15 text-[#FFC72C]">
                                        <Coins className="h-4 w-4" />
                                    </span>
                                    <span>Cơ Chế Ví Điểm Học Thuật AGU</span>
                                </div>
                                <button
                                    type="button"
                                    onClick={() => setShowWalletModal(false)}
                                    className="rounded-xl p-1.5 text-white/80 transition-colors hover:bg-white/15 hover:text-white"
                                >
                                    <X className="h-4 w-4" />
                                </button>
                            </div>

                            <div className="space-y-3 p-6 text-xs leading-relaxed text-slate-600">
                                <div className="rounded-xl border border-emerald-200/70 bg-emerald-50/70 p-3.5">
                                    <div className="mb-1.5 font-bold text-emerald-900">Cách thức nhận điểm:</div>
                                    <ul className="list-inside list-disc space-y-1 text-emerald-800">
                                        <li>Tải lên tài liệu hữu ích (+ điểm khi tài liệu được duyệt).</li>
                                        <li>Phản hồi tài liệu cho các yêu cầu Bounty đang mở.</li>
                                        <li>Nhận thưởng điểm cọc sau khi người yêu cầu xác nhận.</li>
                                    </ul>
                                </div>

                                <div className="rounded-xl border border-blue-200/70 bg-blue-50/70 p-3.5">
                                    <div className="mb-1.5 font-bold text-[#005baa]">Quyền lợi điểm thưởng:</div>
                                    <p className="text-slate-700">
                                        Điểm học thuật dùng để đặt hàng tài liệu hiếm, nâng cao chỉ số uy tín cộng đồng và đổi các quyền lợi học tập được công nhận.
                                    </p>
                                </div>
                            </div>

                            <div className="flex items-center justify-end gap-2.5 border-t border-slate-200/80 bg-slate-50/70 px-6 py-4">
                                <button
                                    type="button"
                                    onClick={() => setShowWalletModal(false)}
                                    className="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-700 transition-colors hover:bg-slate-100"
                                >
                                    Đóng
                                </button>
                                <Link
                                    href={route('login')}
                                    className="inline-flex items-center gap-1.5 rounded-xl bg-[#005baa] px-4 py-2 text-xs font-semibold text-white shadow-xs transition-colors hover:bg-blue-700"
                                >
                                    <Lock className="h-3.5 w-3.5" />
                                    <span>Đăng nhập để xem ví</span>
                                </Link>
                            </div>
                        </div>
                    </div>
                )}
            </div>
        </>
    );
}
