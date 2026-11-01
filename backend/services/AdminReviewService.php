<?php
declare(strict_types=1);

namespace HajjPlatform\Services;

use HajjPlatform\Repositories\AdminReviewRepository;

class AdminReviewService extends BaseService
{
    private AdminReviewRepository $repository;

    public function __construct(?AdminReviewRepository $repository = null)
    {
        $this->repository = $repository ?? new AdminReviewRepository();
    }

    /**
     * Check if reviews feature is enabled in system settings.
     */
    public function isReviewsEnabled(): bool
    {
        return $this->repository->isReviewsEnabled();
    }

    /**
     * Get complete dataset for the Admin Reviews & Ratings Management page.
     *
     * @param array<string, mixed> $filters
     * @param int $page
     * @param int $perPage
     * @return array<string, mixed>
     */
    public function getManagementData(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $isReviewsEnabled = $this->repository->isReviewsEnabled();
        $counts = $this->repository->getCounts();
        $campaigns = $this->repository->getCampaignsList();
        $pagination = $this->repository->paginate($filters, $page, $perPage);

        return [
            'reviews_enabled' => $isReviewsEnabled,
            'counts'          => $counts,
            'campaigns'       => $campaigns,
            'reviews'         => $pagination['items'],
            'total'           => $pagination['total'],
            'page'            => $pagination['page'],
            'perPage'         => $pagination['perPage'],
            'totalPages'      => $pagination['totalPages'],
            'filters'         => $filters,
        ];
    }

    /**
     * Get single review record details.
     *
     * @param int $id
     * @return array<string, mixed>|null
     */
    public function getReviewById(int $id): ?array
    {
        return $this->repository->findById($id);
    }

    /**
     * Retrieve audit log entries for a review.
     *
     * @param int $reviewId
     * @return array<int, array<string, mixed>>
     */
    public function getAuditHistory(int $reviewId): array
    {
        return $this->repository->getAuditLogsForReview($reviewId);
    }

    /**
     * Perform moderation state transition on a review with CSRF and audit orchestration.
     *
     * @param int $reviewId
     * @param string $targetStatus
     * @param int $adminUserId
     * @param string|null $ipAddress
     * @param string|null $userAgent
     * @return array{success: bool, message: string}
     */
    public function moderateReview(
        int $reviewId,
        string $targetStatus,
        int $adminUserId,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): array {
        if ($reviewId <= 0) {
            return [
                'success' => false,
                'message' => 'معرف المراجعة غير صالح / Invalid review ID',
            ];
        }

        $allowedStatuses = ['pending_moderation', 'approved', 'rejected', 'archived'];
        if (!in_array($targetStatus, $allowedStatuses, true)) {
            return [
                'success' => false,
                'message' => 'حالة المراجعة المستهدفة غير مسموح بها / Invalid target review status',
            ];
        }

        $review = $this->repository->findById($reviewId);
        if (!$review) {
            return [
                'success' => false,
                'message' => 'سجل المراجعة غير موجود في النظام / Review record not found',
            ];
        }

        $success = $this->repository->updateStatus(
            $reviewId,
            $targetStatus,
            $adminUserId,
            $ipAddress,
            $userAgent
        );

        if ($success) {
            $messages = [
                'approved'           => 'تم اعتماد ونشر المراجعة بنجاح / Review approved successfully',
                'rejected'           => 'تم رفض المراجعة بنجاح / Review rejected successfully',
                'archived'           => 'تم أرشفة المراجعة وإخفاؤها بنجاح / Review archived successfully',
                'pending_moderation' => 'تم إعادة المراجعة إلى قائمة الانتظار بنجاح / Review reset to pending successfully',
            ];

            return [
                'success' => true,
                'message' => $messages[$targetStatus] ?? 'تم تحديث حالة المراجعة بنجاح / Review updated successfully',
            ];
        }

        return [
            'success' => false,
            'message' => 'حدث خطأ أثناء حفظ حالة المراجعة / Failed to update review status',
        ];
    }

    /**
     * Canonical metadata for review statuses (Arabic, English, CSS badge class).
     *
     * @return array<string, array{ar: string, en: string, class: string}>
     */
    public static function getStatusMetadata(): array
    {
        return [
            'pending_moderation' => [
                'ar'    => 'بانتظار المراجعة',
                'en'    => 'Pending Moderation',
                'class' => 'status-submitted',
            ],
            'approved' => [
                'ar'    => 'معتمدة',
                'en'    => 'Approved',
                'class' => 'status-published',
            ],
            'rejected' => [
                'ar'    => 'مرفوضة',
                'en'    => 'Rejected',
                'class' => 'status-rejected',
            ],
            'archived' => [
                'ar'    => 'مؤرشفة / معلقة',
                'en'    => 'Archived / Hidden',
                'class' => 'status-archived',
            ],
        ];
    }
}
