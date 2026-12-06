<?php
declare(strict_types=1);

namespace HajjPlatform\Services;

use HajjPlatform\Repositories\AdminMealRepository;

class AdminMealService extends BaseService
{
    private AdminMealRepository $repository;

    public function __construct(?AdminMealRepository $repository = null)
    {
        $this->repository = $repository ?? new AdminMealRepository();
    }

    /**
     * Get complete dataset for the Admin Meals & Catering Management page.
     *
     * @param array<string, mixed> $filters
     * @param int $page
     * @param int $perPage
     * @return array<string, mixed>
     */
    public function getMealManagementData(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $counts = $this->repository->getCounts();
        $mealTypes = $this->repository->getMealTypes();
        $campaigns = $this->repository->getCampaignsList();
        $pagination = $this->repository->paginate($filters, $page, $perPage);

        return [
            'counts'     => $counts,
            'meal_types' => $mealTypes,
            'campaigns'  => $campaigns,
            'meals'      => $pagination['items'],
            'total'      => $pagination['total'],
            'page'       => $pagination['page'],
            'perPage'    => $pagination['perPage'],
            'totalPages' => $pagination['totalPages'],
            'filters'    => $filters,
        ];
    }

    /**
     * Get single meal record details.
     *
     * @param int $id
     * @return array<string, mixed>|null
     */
    public function getMealById(int $id): ?array
    {
        return $this->repository->findById($id);
    }

    /**
     * Create meal record with optional image upload.
     *
     * @param array<string, mixed> $input
     * @param array<string, mixed> $files
     * @param int $adminUserId
     * @param string|null $ipAddress
     * @param string|null $userAgent
     * @return array{success: bool, message?: string, id?: int}
     */
    public function createMeal(
        array $input,
        array $files,
        int $adminUserId,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): array {
        $result = $this->repository->createMeal($input, $adminUserId, $ipAddress, $userAgent);
        if (!$result['success'] || empty($result['id'])) {
            return $result;
        }

        $mealId = (int)$result['id'];
        $campaignId = (int)$result['campaign_id'];

        if (isset($files['meal_image']) && is_array($files['meal_image']) && ($files['meal_image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            require_once dirname(__DIR__) . '/services/MediaService.php';
            $mediaService = new MediaService();
            // Note canonical entity spelling: campaign_meal
            $mediaService->handleUpload(
                $campaignId,
                'campaign_meal',
                $mealId,
                'meal',
                $files['meal_image'],
                ['alt_ar' => 'صورة الوجبة - ' . ($input['meal_name_ar'] ?? '')],
                $adminUserId,
                false
            );
        }

        return $result;
    }
}
