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
        $typeId = $request->getQuery('type_id') ?? $request->getQuery('meal_type_id');
        $category = $request->getQuery('category') ?? $request->getQuery('meal_category');
        $search = $request->getQuery('q') ?? $request->getQuery('search');

        $filters = [
            'campaign_id' => $request->getQuery('campaign_id'),
            'meal_type_id' => $typeId,
            'meal_category' => $category,
            'q' => $search,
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
                'types' => $this->mealRepo->getTypes(),
                'categories' => $this->mealRepo->getCategories(),
                'timestamp' => date('c')
            ]
        ]);
    }
}