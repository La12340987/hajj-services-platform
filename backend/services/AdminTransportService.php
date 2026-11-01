<?php
declare(strict_types=1);

namespace HajjPlatform\Services;

use HajjPlatform\Repositories\AdminTransportRepository;

class AdminTransportService extends BaseService
{
    private AdminTransportRepository $repository;

    public function __construct(?AdminTransportRepository $repository = null)
    {
        $this->repository = $repository ?? new AdminTransportRepository();
    }

    /**
     * Get complete dataset for the Admin Transportation Management page.
     *
     * @param array<string, mixed> $filters
     * @param int $page
     * @param int $perPage
     * @return array<string, mixed>
     */
    public function getTransportManagementData(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $counts = $this->repository->getCounts();
        $modes = $this->repository->getTransportModes();
        $campaigns = $this->repository->getCampaignsList();
        $pagination = $this->repository->paginate($filters, $page, $perPage);

        return [
            'counts'     => $counts,
            'modes'      => $modes,
            'campaigns'  => $campaigns,
            'transport'  => $pagination['items'],
            'total'      => $pagination['total'],
            'page'       => $pagination['page'],
            'perPage'    => $pagination['perPage'],
            'totalPages' => $pagination['totalPages'],
            'filters'    => $filters,
        ];
    }

    /**
     * Get single transportation record details.
     *
     * @param int $id
     * @return array<string, mixed>|null
     */
    public function getTransportById(int $id): ?array
    {
        return $this->repository->findById($id);
    }
}
