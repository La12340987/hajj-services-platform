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
            'season_year' => $request->getQuery('season') ?? $request->getQuery('year') ?? $request->getQuery('season_year') ?? $request->getQuery('season_filter'),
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
            'available_seasons' => $catalog['available_seasons'] ?? [],
            'current_season' => $catalog['current_season'] ?? 2027,
            'meta' => [
                'locale' => I18n::getLocale(),
                'timestamp' => date('c'),
                'sort' => $sort,
                'available_seasons' => $catalog['available_seasons'] ?? [],
                'current_season' => $catalog['current_season'] ?? 2027,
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

        $user = $request->getUser() ?? (function_exists('auth') ? auth() : null);
        $campaign = $this->campaignService->getDetailsForViewer($id, $user);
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

        $seasons = array_unique(array_filter(array_map(fn($c) => $c['season_year'] ?? null, $compared)));
        $isCrossSeason = count($seasons) > 1;

        return json_success([
            'count'            => count($compared),
            'campaigns'        => $compared,
            'is_cross_season'  => $isCrossSeason,
            'seasons'          => array_values($seasons),
            'cross_season_notice' => $isCrossSeason ? [
                'ar' => 'المقارنة الحالية تتضمن حملات من مواسم مختلفة. يرجى مراعاة اختلاف الأسعار والخدمات بين المواسم.',
                'en' => 'The current comparison includes campaigns from different seasons. Please note potential differences in pricing and services between seasons.',
                'localized' => I18n::trans('historical.cross_season_notice'),
            ] : null,
        ], 'Campaign comparison retrieved successfully');
    }

    /**
     * GET /api/v1/campaigns/filters
     * Returns canonical lookup options for campaign filtering
     */
    public function filters(Request $request): Response
    {
        $pdo = \HajjPlatform\Core\Database::getConnection();
        $categories = $pdo->query("SELECT id, code, name_ar, name_en FROM campaign_categories WHERE is_active = 1 ORDER BY sort_order ASC, name_ar ASC, id ASC")->fetchAll(\PDO::FETCH_ASSOC);
        $housingRepo = new \HajjPlatform\Repositories\HousingRepository();
        $transportRepo = new \HajjPlatform\Repositories\TransportationRepository();
        $mealRepo = new \HajjPlatform\Repositories\MealRepository();
        $campaignRepo = new \HajjPlatform\Repositories\CampaignRepository();

        $departureCities = $this->campaignService->getDepartureCities();
        $housingLocations = $housingRepo->getLocations();
        $transportModes = $transportRepo->getModes();
        $mealTypes = $mealRepo->getTypes();
        $availableSeasons = $campaignRepo->getAvailableSeasons();
        $currentSeason = $campaignRepo->getCurrentSeasonYear();

        $response = new Response();
        return $response->json([
            'success' => true,
            'data' => [
                'categories' => $categories,
                'departure_cities' => $departureCities,
                'housing_locations' => $housingLocations,
                'transport_modes' => $transportModes,
                'meal_types' => $mealTypes,
                'available_seasons' => $availableSeasons,
                'current_season' => $currentSeason,
            ],
            'meta' => [
                'locale' => I18n::getLocale(),
                'timestamp' => date('c'),
                'available_seasons' => $availableSeasons,
                'current_season' => $currentSeason,
            ]
        ]);
    }
}