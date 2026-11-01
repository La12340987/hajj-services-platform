<?php
declare(strict_types=1);

namespace HajjPlatform\Services;

use HajjPlatform\Repositories\AdminAccommodationRepository;

class AdminAccommodationService extends BaseService
{
    private AdminAccommodationRepository $repository;

    public function __construct(?AdminAccommodationRepository $repository = null)
    {
        $this->repository = $repository ?? new AdminAccommodationRepository();
    }

    /**
     * Get complete dataset for the Admin Accommodation Management page.
     *
     * @param array<string, mixed> $filters
     * @param int $page
     * @param int $perPage
     * @return array<string, mixed>
     */
    public function getAccommodationManagementData(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $counts = $this->repository->getCounts();
        $locations = $this->repository->getLocations();
        $campaigns = $this->repository->getCampaignsList();
        $pagination = $this->repository->paginate($filters, $page, $perPage);

        return [
            'counts'        => $counts,
            'locations'     => $locations,
            'campaigns'     => $campaigns,
            'accommodation' => $pagination['items'],
            'total'         => $pagination['total'],
            'page'          => $pagination['page'],
            'perPage'       => $pagination['perPage'],
            'totalPages'    => $pagination['totalPages'],
            'filters'       => $filters,
        ];
    }

    /**
     * Get single accommodation record details.
     *
     * @param int $id
     * @return array<string, mixed>|null
     */
    public function getAccommodationById(int $id): ?array
    {
        return $this->repository->findById($id);
    }
}
