<?php
declare(strict_types=1);

namespace HajjPlatform\Controllers;

use HajjPlatform\Core\Request;
use HajjPlatform\Core\Response;
use HajjPlatform\Repositories\MealRepository;
use HajjPlatform\Lang\I18n;

class MealApiController
{
    private MealRepository $mealRepo;

    public function __construct()
    {
        $this->mealRepo = new MealRepository();
    }

    public function index(Request $request): Response
    {
        $filters = [
            'campaign_id' => $request->getQuery('campaign_id'),
            'meal_type_id' => $request->getQuery('type_id'),
            'meal_category' => $request->getQuery('category')
        ];
        $filters = array_filter($filters, fn($v) => $v !== null && $v !== '');

        $page = max(1, (int)($request->getQuery('page') ?? 1));
        $perPage = max(1, min(50, (int)($request->getQuery('per_page') ?? 12)));

        $result = $this->mealRepo->getAllPublished($filters, $page, $perPage);

        $response = new Response();
        return $response->json([
            'success' => true,
            'data' => $result['items'],
            'pagination' => $result['pagination'],
            'meta' => [
                'locale' => I18n::getLocale(),
                'timestamp' => date('c')
            ]
        ]);
    }
}