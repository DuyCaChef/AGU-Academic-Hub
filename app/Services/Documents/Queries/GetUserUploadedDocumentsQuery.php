<?php

namespace App\Services\Documents\Queries;

use App\Models\NguoiDung;
use App\Models\TaiLieu;
use App\Services\Documents\DocumentAuthorRemovalEvaluator;

class GetUserUploadedDocumentsQuery
{
    public function __construct(
        protected DocumentAuthorRemovalEvaluator $removalEvaluator
    ) {}

    public function execute(NguoiDung $user, array $filters = [], int $perPage = 10): array
    {
        $userId = (int) $user->getKey();
        $threshold = (int) config('documents.community_ownership_download_threshold', 10);
        $trashRetentionDays = (int) config('documents.trash_admin_delete_after_days', 60);

        $status = strtoupper(trim((string) ($filters['status'] ?? 'ALL')));
        $search = trim((string) ($filters['search'] ?? ''));
        $category = strtoupper(trim((string) ($filters['category'] ?? 'ALL')));
        $sort = trim((string) ($filters['sort'] ?? 'latest'));

        // Đếm số lượng theo từng trạng thái cho thanh Tabs
        $baseActive = TaiLieu::query()->where('ma_nguoi_dang', $userId);
        $counts = [
            'ALL'             => (clone $baseActive)->count(),
            'DA_DUYET'        => (clone $baseActive)->where('trang_thai', 'DA_DUYET')->count(),
            'CHO_DUYET'       => (clone $baseActive)->whereIn('trang_thai', ['CHO_DUYET', 'CHO_KIEM_TRA'])->count(),
            'TAM_AN_KIEM_TRA' => (clone $baseActive)->where('trang_thai', 'TAM_AN_KIEM_TRA')->count(),
            'TU_CHOI'         => (clone $baseActive)->where('trang_thai', 'TU_CHOI')->count(),
            'TRASHED'         => TaiLieu::onlyTrashed()->where('ma_nguoi_dang', $userId)->count(),
        ];

        // Chỉ số tổng hợp đóng góp của tác giả
        $summary = [
            'total_active'          => $counts['ALL'],
            'total_downloads'       => (int) (clone $baseActive)->sum('luot_tai'),
            'total_likes'           => (int) (clone $baseActive)->sum('luot_thich'),
            'community_owned_count' => (clone $baseActive)->where('luot_tai', '>=', $threshold)->count(),
        ];

        // Khởi tạo truy vấn danh sách theo tab
        $query = ($status === 'TRASHED')
            ? TaiLieu::onlyTrashed()->where('ma_nguoi_dang', $userId)
            : TaiLieu::query()->where('ma_nguoi_dang', $userId);

        $query->with([
            'monHoc:ma_mon_hoc,ma_hoc_phan,ten_mon_hoc',
            'yeuCauGoBos' => fn ($q) => $q->latest('ma_yeu_cau_go_bo'),
        ]);

        if ($status !== 'ALL' && $status !== 'TRASHED') {
            if ($status === 'CHO_DUYET') {
                $query->whereIn('trang_thai', ['CHO_DUYET', 'CHO_KIEM_TRA']);
            } else {
                $query->where('trang_thai', $status);
            }
        }

        if ($category !== '' && $category !== 'ALL') {
            $query->where('phan_loai', $category);
        }

        if ($search !== '') {
            $query->where(function ($sub) use ($search) {
                $sub->where('tieu_de', 'like', "%{$search}%")
                    ->orWhere('mo_ta', 'like', "%{$search}%")
                    ->orWhereHas('monHoc', function ($courseQuery) use ($search) {
                        $courseQuery->where('ma_hoc_phan', 'like', "%{$search}%")
                            ->orWhere('ten_mon_hoc', 'like', "%{$search}%");
                    });
            });
        }

        if ($sort === 'downloads') {
            $query->orderByDesc('luot_tai')->latest('ma_tai_lieu');
        } elseif ($sort === 'likes') {
            $query->orderByDesc('luot_thich')->latest('ma_tai_lieu');
        } elseif ($status === 'TRASHED') {
            $query->orderByDesc('ngay_xoa_tam');
        } else {
            $query->latest('created_at')->latest('ma_tai_lieu');
        }

        $paginator = $query->paginate($perPage)->withQueryString();

        $paginator->through(function (TaiLieu $doc) use ($user, $threshold) {
            $isTrashed = $doc->trashed();
            $latestRemoval = $doc->yeuCauGoBos->first();
            $hasPendingRemoval = $latestRemoval && $latestRemoval->trang_thai === 'CHO_XU_LY';

            $deleteCheck = $isTrashed
                ? ['allowed' => false, 'message' => 'Tài liệu hiện đang nằm trong thùng rác.']
                : $this->removalEvaluator->canAuthorSoftDelete($doc, $user);

            $removalCheck = $isTrashed
                ? ['allowed' => false, 'message' => 'Tài liệu hiện đang nằm trong thùng rác.']
                : $this->removalEvaluator->canRequestRemoval($doc, $user);

            $remainingMinutes = null;
            if (!$isTrashed && $deleteCheck['allowed'] && $doc->created_at) {
                $expiresAt = $doc->created_at->copy()->addDay();
                $remainingMinutes = max(0, (int) now()->diffInMinutes($expiresAt, false));
            }

            $isCommunityOwned = ((int) $doc->luot_tai) >= $threshold;
            $isPast24h = (bool) $doc->created_at?->lt(now()->subDay());
            $hasDownloads = ((int) $doc->luot_tai) > 0;

            $communityAdvisory = null;
            if (!$isCommunityOwned && $removalCheck['allowed']) {
                if (!$isPast24h && $hasDownloads) {
                    $communityAdvisory = "Tài liệu vẫn còn trong 24 giờ đầu nhưng đã phát sinh {$doc->luot_tai} lượt tải (chưa đạt ngưỡng sở hữu cộng đồng {$threshold} lượt tải) nên không thể tự xóa trực tiếp. Đơn xin gỡ sẽ được chuyển tới Kiểm duyệt viên xem xét.";
                } elseif ($isPast24h && !$hasDownloads) {
                    $communityAdvisory = "Tài liệu chưa phát sinh lượt tải nhưng đã quá thời hạn tự xóa 24 giờ đầu nên không thể tự xóa trực tiếp. Đơn xin gỡ sẽ được chuyển tới Kiểm duyệt viên xem xét.";
                } else {
                    $communityAdvisory = "Tài liệu đã quá thời hạn 24 giờ đầu và có {$doc->luot_tai}/{$threshold} lượt tải (chưa đạt ngưỡng sở hữu cộng đồng) nên đơn xin gỡ sẽ được chuyển tới Kiểm duyệt viên xem xét.";
                }
            }

            return [
                'ma_tai_lieu'       => $doc->ma_tai_lieu,
                'ma_tai_lieu_goc'   => $doc->ma_tai_lieu_goc,
                'tieu_de'           => $doc->tieu_de,
                'mo_ta'             => $doc->mo_ta,
                'dinh_dang_tep'     => $doc->dinh_dang_tep,
                'dung_luong_kb'     => (int) $doc->dung_luong_kb,
                'phan_loai'         => $doc->phan_loai,
                'phien_ban'         => $doc->phien_ban,
                'luot_tai'          => (int) $doc->luot_tai,
                'luot_thich'        => (int) $doc->luot_thich,
                'so_bao_cao_hop_le' => (int) $doc->so_bao_cao_hop_le,
                'trang_thai'        => $doc->trang_thai,
                'ly_do_trang_thai'  => $doc->ly_do_trang_thai,
                'ma_bam_file'       => $doc->ma_bam_file,
                'created_at'        => $doc->created_at?->toIso8601String(),
                'ngay_xoa_tam'      => $doc->ngay_xoa_tam?->toIso8601String(),
                'ly_do_xoa'         => $doc->ly_do_xoa,
                'han_luu_thung_rac' => $doc->han_luu_thung_rac?->toIso8601String(),
                'is_trashed'        => $isTrashed,
                'mon_hoc'           => $doc->monHoc ? [
                    'ma_mon_hoc'  => $doc->monHoc->ma_mon_hoc,
                    'ma_hoc_phan' => $doc->monHoc->ma_hoc_phan,
                    'ten_mon_hoc' => $doc->monHoc->ten_mon_hoc,
                ] : null,
                'latest_removal_request' => $latestRemoval ? [
                    'ma_yeu_cau_go_bo' => $latestRemoval->ma_yeu_cau_go_bo,
                    'trang_thai'       => $latestRemoval->trang_thai,
                    'ly_do'            => $latestRemoval->ly_do,
                    'ly_do_tu_choi'    => $latestRemoval->ly_do_tu_choi,
                    'created_at'       => $latestRemoval->created_at?->toIso8601String(),
                    'xu_ly_luc'        => $latestRemoval->xu_ly_luc?->toIso8601String(),
                ] : null,
                'policy' => [
                    'can_self_delete'                => (bool) $deleteCheck['allowed'],
                    'self_delete_block_reason'       => $deleteCheck['allowed'] ? null : $deleteCheck['message'],
                    'self_delete_remaining_minutes'  => $remainingMinutes,
                    'can_request_removal'            => (bool) ($removalCheck['allowed'] && !$hasPendingRemoval),
                    'has_pending_removal'            => (bool) $hasPendingRemoval,
                    'is_community_owned'             => $isCommunityOwned,
                    'community_advisory'             => $communityAdvisory,
                    'request_removal_block_reason'   => $hasPendingRemoval
                        ? 'Tài liệu đang có một yêu cầu gỡ bỏ chờ Ban kiểm duyệt xử lý.'
                        : ($removalCheck['allowed'] ? null : $removalCheck['message']),
                ],
            ];
        });

        return [
            'documents'    => $paginator,
            'counts'       => $counts,
            'summary'      => $summary,
            'filters'      => [
                'status'   => $status,
                'search'   => $search,
                'category' => $category,
                'sort'     => $sort,
            ],
            'policyConfig' => [
                'community_threshold'  => $threshold,
                'self_delete_hours'    => 24,
                'trash_retention_days' => $trashRetentionDays,
            ],
        ];
    }
}
