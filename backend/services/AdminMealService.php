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
}
