<?php
declare(strict_types=1);

namespace HajjPlatform\Controllers;

use HajjPlatform\Core\Request;
use HajjPlatform\Core\Response;
use HajjPlatform\Services\CampaignService;
use HajjPlatform\Lang\I18n;

class CampaignApiController
{
    private CampaignService $campaignService;

    public function __construct()
    {
        $this->campaignService = new CampaignService();
    }

    public function index(Request $request): Response
    {
        $filters = [
            'search' => $request->getQuery('search') ?? $request->getQuery('q'),
            'season_year' => $request->getQuery('season') ?? $request->getQuery('year'),
            'category_id' => $request->getQuery('category_id') ?? $request->getQuery('cat'),
            'city' => $request->getQuery('city'),
            'region' => $request->getQuery('region'),
            'departure_city' => $request->getQuery('departure_city'),
            'min_price' => $request->getQuery('min_price'),
            'max_price' => $request->getQuery('max_price'),
            'transport_mode_id' => $request->getQuery('transport_mode_id'),
            'housing_location_id' => $request->getQuery('housing_location_id'),
            'meal_type_id' => $request->getQuery('meal_type_id'),
            'verification_summary' => $request->getQuery('verification')
        ];

        // Clean nulls/empties
        $filters = array_filter($filters, fn($v) => $v !== null && $v !== '');

        $sort = (string)($request->getQuery('sort') ?? 'updated');
        $page = max(1, (int)($request->getQuery('page') ?? 1));
        $perPage = max(1, min(50, (int)($request->getQuery('per_page') ?? 12)));

        $catalog = $this->campaignService->getPublicCatalog($filters, $sort, $page, $perPage);

        $response = new Response();
        return $response->json([
            'success' => true,
            'data' => $catalog['campaigns'],
            'pagination' => $catalog['pagination'],
            'meta' => [
                'locale' => I18n::getLocale(),
                'timestamp' => date('c'),
                'sort' => $sort
            ]
        ]);
    }

    public function show(Request $request, array $params): Response
    {
        $id = (int)($params['id'] ?? 0);
        if ($id <= 0) {
            $response = new Response();
            return $response->json([
                'success' => false,
                'message' => I18n::trans('catalog.not_found')
            ], 404);
        }

        $campaign = $this->campaignService->getPublicDetails($id);
        $response = new Response();

        if (!$campaign) {
            return $response->json([
                'success' => false,
                'message' => I18n::trans('catalog.not_found')
            ], 404);
        }

        return $response->json([
            'success' => true,
            'data' => $campaign,
            'meta' => [
                'locale' => I18n::getLocale(),
                'timestamp' => date('c')
            ]
        ]);
    }

    /**
     * GET /api/v1/campaigns/compare?ids=1,2,3
     */
    public function compare(Request $request): Response
    {
        $rawIds = $request->getQuery('ids');
        if (!$rawIds) {
            return json_error('Campaign IDs parameter [ids] is required (e.g. ?ids=1,2)', 400);
        }

        $idArray = array_filter(explode(',', (string)$rawIds), fn($id) => is_numeric(trim($id)) && (int)$id > 0);
        $idArray = array_values(array_unique(array_map('intval', $idArray)));

        if (count($idArray) < 2) {
            return json_error('At least 2 campaigns are required for comparison', 400);
        }

        if (count($idArray) > 3) {
            return json_error('A maximum of 3 campaigns can be compared simultaneously', 400);
        }

        $compared = [];
        foreach ($idArray as $cId) {
            $detail = $this->campaignService->getPublicDetails($cId);
            if ($detail) {
                $compared[] = $detail;
            }
        }

        if (count($compared) < 2) {
            return json_error('At least 2 valid published campaigns are required for comparison', 404);
        }

        return json_success([
            'count'     => count($compared),
            'campaigns' => $compared,
        ], 'Campaign comparison retrieved successfully');
    }

    /**
     * GET /api/v1/campaigns/filters
     * Returns canonical lookup options for campaign filtering
     */
    public function filters(Request $request): Response
    {
        $pdo = \HajjPlatform\Core\Database::getConnection();
        $categories = $pdo->query("SELECT id, code, name_ar, name_en FROM campaign_categories ORDER BY id ASC")->fetchAll(\PDO::FETCH_ASSOC);
        $housingRepo = new \HajjPlatform\Repositories\HousingRepository();
        $transportRepo = new \HajjPlatform\Repositories\TransportationRepository();
        $mealRepo = new \HajjPlatform\Repositories\MealRepository();

        $departureCities = $this->campaignService->getDepartureCities();
        $housingLocations = $housingRepo->getLocations();
        $transportModes = $transportRepo->getModes();
        $mealTypes = $mealRepo->getTypes();

        $response = new Response();
        return $response->json([
            'success' => true,
            'data' => [
                'categories' => $categories,
                'departure_cities' => $departureCities,
                'housing_locations' => $housingLocations,
                'transport_modes' => $transportModes,
                'meal_types' => $mealTypes,
            ],
            'meta' => [
                'locale' => I18n::getLocale(),
                'timestamp' => date('c'),
            ]
        ]);
    }
}