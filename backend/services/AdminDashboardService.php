<?php
declare(strict_types=1);

namespace HajjPlatform\Services;

use HajjPlatform\Repositories\AdminDashboardRepository;

class AdminDashboardService extends BaseService
{
    private AdminDashboardRepository $repository;

    public function __construct(?AdminDashboardRepository $repository = null)
    {
        $this->repository = $repository ?? new AdminDashboardRepository();
    }

    /**
     * Get complete dashboard payload for the Admin Homepage.
     *
     * @return array<string, mixed>
     */
    public function getDashboardData(): array
    {
        $counts = $this->repository->getCounts();
        $reviewQueue = $this->repository->getReviewQueue(6);
        $recentActivity = $this->repository->getRecentActivity(6);
        $campaignBreakdown = $this->repository->getCampaignStatusBreakdown();
        $verificationBreakdown = $this->repository->getVerificationBreakdown();
        $userRoleBreakdown = $this->repository->getUserRoleDistribution();
        $season = $this->repository->getHajjSeason();

        return [
            'counts' => $counts,
            'review_queue' => $reviewQueue,
            'recent_activity' => $recentActivity,
            'campaign_breakdown' => $campaignBreakdown,
            'verification_breakdown' => $verificationBreakdown,
            'user_role_breakdown' => $userRoleBreakdown,
            'season' => $season,
        ];
    }

    /**
     * Retrieve real actionable notifications for Admin Header.
     *
     * @param int $limit
     * @return array{count: int, rep_count: int, camp_count: int, items: array<int, array<string, mixed>>}
     */
    public function getOperationalNotifications(int $limit = 6): array
    {
        return $this->repository->getActionableNotifications($limit);
    }
}
