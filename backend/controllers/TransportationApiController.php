<?php
declare(strict_types=1);

namespace HajjPlatform\Controllers;

use HajjPlatform\Core\Request;
use HajjPlatform\Core\Response;
use HajjPlatform\Repositories\TransportationRepository;
use HajjPlatform\Lang\I18n;

class TransportationApiController
{
    private TransportationRepository $transportRepo;

    public function __construct()
    {
        $this->transportRepo = new TransportationRepository();
    }

    public function index(Request $request): Response
    {
        $filters = [
            'campaign_id' => $request->getQuery('campaign_id'),
            'transport_mode_id' => $request->getQuery('mode_id') ?? $request->getQuery('transport_mode_id'),
            'route_type' => $request->getQuery('route_type'),
            'q' => $request->getQuery('q') ?? $request->getQuery('search'),
        ];
        $filters = array_filter($filters, fn($v) => $v !== null && $v !== '');

        $page = max(1, (int)($request->getQuery('page') ?? 1));
        $perPage = max(1, min(50, (int)($request->getQuery('per_page') ?? 12)));

        $result = $this->transportRepo->getAllPublished($filters, $page, $perPage);

        $response = new Response();
        return $response->json([
            'success' => true,
            'data' => $result['items'],
            'pagination' => $result['pagination'],
            'meta' => [
                'locale' => I18n::getLocale(),
                'timestamp' => date('c'),
                'modes' => $this->transportRepo->getModes(),
                'route_types' => $this->transportRepo->getRouteTypes(),
            ]
        ]);
    }
}