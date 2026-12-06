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
        $category = $request->getQuery('category');
        $q = $request->getQuery('q') ?? $request->getQuery('search');
        $serviceId = $request->getQuery('service_id');
        $campaignId = $request->getQuery('campaign_id');
        $isIncluded = $request->getQuery('is_included');

        $filters = array_filter([
            'category'    => $category,
            'q'           => $q,
            'service_id'  => $serviceId,
            'campaign_id' => $campaignId,
            'is_included' => $isIncluded,
        ], fn($v) => $v !== null && $v !== '');

        $services = $this->serviceRepo->getAllServices($filters);
        $campaignServices = $this->serviceRepo->getPublishedCampaignServices($filters);
        $categories = $this->serviceRepo->getCategories();

        return json_success([
            'count'             => count($services),
            'services'          => $services,
            'campaign_services' => $campaignServices,
        ], 'Services catalog retrieved successfully', 200, [
            'categories'               => $categories,
            'total_services'           => count($services),
            'total_campaign_offerings' => count($campaignServices),
        ]);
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

