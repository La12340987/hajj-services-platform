<?php
declare(strict_types=1);

namespace HajjPlatform\Controllers;

use HajjPlatform\Core\Request;
use HajjPlatform\Core\Response;
use HajjPlatform\Repositories\FavoriteRepository;
use HajjPlatform\Lang\I18n;

class FavoriteApiController
{
    private FavoriteRepository $favoriteRepo;

    public function __construct(?FavoriteRepository $favoriteRepo = null)
    {
        $this->favoriteRepo = $favoriteRepo ?? new FavoriteRepository();
    }

    /**
     * GET /api/v1/favorites
     */
    public function index(Request $request): Response
    {
        if (function_exists('is_favorites_enabled') && !is_favorites_enabled()) {
            return json_error('Favorites feature is currently disabled', 403);
        }

        $userId = $request->getUserId();
        if (!$userId) {
            return json_error('Unauthenticated', 401);
        }

        $favorites = $this->favoriteRepo->listFavorites($userId);

        return json_success([
            'count'     => count($favorites),
            'favorites' => $favorites,
        ], 'Favorites retrieved successfully');
    }

    /**
     * POST /api/v1/favorites/{campaignId}
     */
    public function store(Request $request, array $params): Response
    {
        if (function_exists('is_favorites_enabled') && !is_favorites_enabled()) {
            return json_error('Favorites feature is currently disabled', 403);
        }

        $userId = $request->getUserId();
        if (!$userId) {
            return json_error('Unauthenticated', 401);
        }

        $campaignId = (int)($params['campaignId'] ?? 0);
        if ($campaignId <= 0) {
            return json_error('Invalid campaign ID', 400);
        }

        $added = $this->favoriteRepo->addFavorite($userId, $campaignId);
        if (!$added) {
            return json_error('Campaign not found or not currently published', 404);
        }

        return json_success([
            'campaign_id' => $campaignId,
            'is_favorite' => true,
        ], 'Campaign added to favorites successfully', 201);
    }

    /**
     * DELETE /api/v1/favorites/{campaignId}
     */
    public function destroy(Request $request, array $params): Response
    {
        if (function_exists('is_favorites_enabled') && !is_favorites_enabled()) {
            return json_error('Favorites feature is currently disabled', 403);
        }

        $userId = $request->getUserId();
        if (!$userId) {
            return json_error('Unauthenticated', 401);
        }

        $campaignId = (int)($params['campaignId'] ?? 0);
        if ($campaignId <= 0) {
            return json_error('Invalid campaign ID', 400);
        }

        $this->favoriteRepo->removeFavorite($userId, $campaignId);

        return json_success([
            'campaign_id' => $campaignId,
            'is_favorite' => false,
        ], 'Campaign removed from favorites successfully');
    }
}

