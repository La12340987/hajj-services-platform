<?php
declare(strict_types=1);

namespace HajjPlatform\Services;

use HajjPlatform\Repositories\AdminCampaignRepository;

class AdminCampaignService extends BaseService
{
    private AdminCampaignRepository $repository;

    public function __construct(?AdminCampaignRepository $repository = null)
    {
        $this->repository = $repository ?? new AdminCampaignRepository();
    }

    /**
     * Get complete dataset for the Admin Campaign Management page.
     *
     * @param array<string, mixed> $filters
     * @param int $page
     * @param int $perPage
     * @return array<string, mixed>
     */
    public function getCampaignManagementData(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $counts = $this->repository->getCounts();
        $categories = $this->repository->getCategories();
        $pagination = $this->repository->paginate($filters, $page, $perPage);

        return [
            'counts'     => $counts,
            'categories' => $categories,
            'campaigns'  => $pagination['items'],
            'total'      => $pagination['total'],
            'page'       => $pagination['page'],
            'perPage'    => $pagination['perPage'],
            'totalPages' => $pagination['totalPages'],
            'filters'    => $filters,
        ];
    }
}
