<?php
declare(strict_types=1);

namespace HajjPlatform\Controllers;

use HajjPlatform\Core\Request;
use HajjPlatform\Core\Response;
use HajjPlatform\Repositories\HousingRepository;
use HajjPlatform\Lang\I18n;

class AccommodationApiController
{
    private HousingRepository $housingRepo;

    public function __construct()
    {
        $this->housingRepo = new HousingRepository();
    }

    public function index(Request $request): Response
    {
        $filters = [
            'campaign_id' => $request->getQuery('campaign_id'),
            'housing_location_id' => $request->getQuery('location_id'),
            'accommodation_type' => $request->getQuery('type'),
            'room_type' => $request->getQuery('room_type'),
            'q' => $request->getQuery('q') ?? $request->getQuery('search'),
        ];
        $filters = array_filter($filters, fn($v) => $v !== null && $v !== '');

        $page = max(1, (int)($request->getQuery('page') ?? 1));
        $perPage = max(1, min(50, (int)($request->getQuery('per_page') ?? 12)));

        $result = $this->housingRepo->getAllPublished($filters, $page, $perPage);

        $response = new Response();
        return $response->json([
            'success' => true,
            'data' => $result['items'],
            'pagination' => $result['pagination'],
            'meta' => [
                'locale' => I18n::getLocale(),
                'timestamp' => date('c'),
                'locations' => $this->housingRepo->getLocations(),
            ]
        ]);
    }
}