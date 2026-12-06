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

    /**
     * Create transport record with optional image upload.
     *
     * @param array<string, mixed> $input
     * @param array<string, mixed> $files
     * @param int $adminUserId
     * @param string|null $ipAddress
     * @param string|null $userAgent
     * @return array{success: bool, message?: string, id?: int}
     */
    public function createTransport(
        array $input,
        array $files,
        int $adminUserId,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): array {
        $result = $this->repository->createTransport($input, $adminUserId, $ipAddress, $userAgent);
        if (!$result['success'] || empty($result['id'])) {
            return $result;
        }

        $transportId = (int)$result['id'];
        $campaignId = (int)$result['campaign_id'];

        if (isset($files['transport_image']) && is_array($files['transport_image']) && ($files['transport_image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            require_once dirname(__DIR__) . '/services/MediaService.php';
            $mediaService = new MediaService();
            $mediaService->handleUpload(
                $campaignId,
                'campaign_transportation',
                $transportId,
                'transportation',
                $files['transport_image'],
                ['alt_ar' => 'صورة النقل - ' . ($input['origin'] ?? '') . ' إلى ' . ($input['destination'] ?? '')],
                $adminUserId,
                false
            );
        }

        return $result;
    }
}
