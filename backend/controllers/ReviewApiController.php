<?php
declare(strict_types=1);

namespace HajjPlatform\Controllers;

use HajjPlatform\Core\Request;
use HajjPlatform\Core\Response;
use HajjPlatform\Services\ReviewService;

class ReviewApiController
{
    private ReviewService $reviewService;

    public function __construct(?ReviewService $reviewService = null)
    {
        $this->reviewService = $reviewService ?? new ReviewService();
    }

    /**
     * GET /api/v1/campaigns/{id}/reviews
     */
    public function index(Request $request, array $params): Response
    {
        $campaignId = (int)($params['id'] ?? 0);
        if ($campaignId <= 0) {
            return json_error(__('reviews.err_campaign_not_found'), 404);
        }

        $page = max(1, (int)($request->get('page') ?? 1));
        $perPage = max(1, min(50, (int)($request->get('per_page') ?? 10)));

        $result = $this->reviewService->getPublicCampaignReviews(
            $campaignId,
            $request->getUser(),
            $page,
            $perPage
        );

        if (!$result['success']) {
            return json_error((string)$result['error'], (int)$result['code']);
        }

        return json_success($result['data'], 'Campaign reviews retrieved successfully');
    }

    /**
     * POST /api/v1/campaigns/{id}/reviews
     */
    public function store(Request $request, array $params): Response
    {
        $user = $request->getUser();
        if (!$user) {
            return json_error(__('auth.err_login_required') ?: 'Unauthenticated', 401);
        }

        $campaignId = (int)($params['id'] ?? 0);
        if ($campaignId <= 0) {
            return json_error(__('reviews.err_campaign_not_found'), 404);
        }

        $input = [
            'rating'       => $request->get('rating'),
            'review_title' => $request->get('review_title') ?? $request->get('title'),
            'review_text'  => $request->get('review_text') ?? $request->get('comment'),
        ];

        $result = $this->reviewService->submitReview(
            $user,
            $campaignId,
            $input,
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null
        );

        if (!$result['success']) {
            return json_error(
                (string)$result['error'],
                (int)$result['code'],
                $result['errors'] ?? []
            );
        }

        return json_success(
            ['review' => $result['review']],
            (string)$result['message'],
            201
        );
    }

    /**
     * PUT /api/v1/reviews/{id}
     */
    public function update(Request $request, array $params): Response
    {
        $user = $request->getUser();
        if (!$user) {
            return json_error(__('auth.err_login_required') ?: 'Unauthenticated', 401);
        }

        $reviewId = (int)($params['id'] ?? 0);
        if ($reviewId <= 0) {
            return json_error(__('reviews.err_not_found'), 404);
        }

        $input = [
            'rating'       => $request->get('rating'),
            'review_title' => $request->get('review_title') ?? $request->get('title'),
            'review_text'  => $request->get('review_text') ?? $request->get('comment'),
        ];

        $result = $this->reviewService->updateReview(
            $user,
            $reviewId,
            $input,
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null
        );

        if (!$result['success']) {
            return json_error(
                (string)$result['error'],
                (int)$result['code'],
                $result['errors'] ?? []
            );
        }

        return json_success(
            [
                'review'       => $result['review'],
                'remoderation' => !empty($result['remoderation']),
            ],
            (string)$result['message'],
            200
        );
    }

    /**
     * DELETE /api/v1/reviews/{id}
     */
    public function destroy(Request $request, array $params): Response
    {
        $user = $request->getUser();
        if (!$user) {
            return json_error(__('auth.err_login_required') ?: 'Unauthenticated', 401);
        }

        $reviewId = (int)($params['id'] ?? 0);
        if ($reviewId <= 0) {
            return json_error(__('reviews.err_not_found'), 404);
        }

        $result = $this->reviewService->deleteReview(
            $user,
            $reviewId,
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null
        );

        if (!$result['success']) {
            return json_error((string)$result['error'], (int)$result['code']);
        }

        return json_success(null, (string)$result['message'], 200);
    }
}
