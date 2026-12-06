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

    /**
     * Create accommodation record with optional image upload.
     *
     * @param array<string, mixed> $input
     * @param array<string, mixed> $files
     * @param int $adminUserId
     * @param string|null $ipAddress
     * @param string|null $userAgent
     * @return array{success: bool, message?: string, id?: int}
     */
    public function createAccommodation(
        array $input,
        array $files,
        int $adminUserId,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): array {
        $result = $this->repository->createAccommodation($input, $adminUserId, $ipAddress, $userAgent);
        if (!$result['success'] || empty($result['id'])) {
            return $result;
        }

        $housingId = (int)$result['id'];
        $campaignId = (int)$result['campaign_id'];

        if (isset($files['housing_image']) && is_array($files['housing_image']) && ($files['housing_image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            require_once dirname(__DIR__) . '/services/MediaService.php';
            $mediaService = new MediaService();
            $mediaService->handleUpload(
                $campaignId,
                'campaign_housing',
                $housingId,
                'housing',
                $files['housing_image'],
                ['alt_ar' => 'صورة السكن - ' . ($input['accommodation_name'] ?? '')],
                $adminUserId,
                false
            );
        }

        return $result;
    }
}
