<?php
declare(strict_types=1);

namespace HajjPlatform\Controllers;

use HajjPlatform\Core\Request;
use HajjPlatform\Core\Response;
use HajjPlatform\Repositories\ServiceRepository;
use HajjPlatform\Core\Database;

class ServiceApiController
{
    private ServiceRepository $serviceRepo;

    public function __construct(?ServiceRepository $serviceRepo = null)
    {
        $this->serviceRepo = $serviceRepo ?? new ServiceRepository();
    }

    /**
     * GET /api/v1/services
     */
    public function index(Request $request): Response
    {
        $services = $this->serviceRepo->getAllServices();
        return json_success([
            'count'    => count($services),
            'services' => $services,
        ], 'Services catalog retrieved successfully');
    }

    /**
     * GET /api/v1/campaigns/{id}/services
     */
    public function byCampaign(Request $request, array $params): Response
    {
        $campaignId = (int)($params['id'] ?? 0);
        if ($campaignId <= 0) {
            return json_error('Invalid campaign ID', 400);
        }

        // Verify campaign exists and is published
        $db = Database::getConnection();
        $checkStmt = $db->prepare("
            SELECT id FROM campaigns 
            WHERE id = :id AND visibility_status = 'published' 
            LIMIT 1
        ");
        $checkStmt->execute([':id' => $campaignId]);
        if (!$checkStmt->fetchColumn()) {
            return json_error('Campaign not found or not published', 404);
        }

        $services = $this->serviceRepo->getByCampaignId($campaignId);

        return json_success([
            'campaign_id' => $campaignId,
            'count'       => count($services),
            'services'    => $services,
        ], 'Campaign services retrieved successfully');
    }
}

