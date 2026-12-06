<?php
declare(strict_types=1);

namespace HajjPlatform\Services;

use HajjPlatform\Repositories\ReviewRepository;

class ReviewService extends BaseService
{
    private ReviewRepository $reviewRepo;

    public function __construct(?ReviewRepository $reviewRepo = null)
    {
        $this->reviewRepo = $reviewRepo ?? new ReviewRepository();
    }

    public function isReviewsEnabled(): bool
    {
        return $this->reviewRepo->isReviewsEnabled();
    }

    /**
     * Retrieve public reviews data for a publicly visible (Published + Verified) campaign.
     */
    public function getPublicCampaignReviews(
        int $campaignId,
        ?array $currentUser = null,
        int $page = 1,
        int $perPage = 10
    ): array {
        if (!$this->reviewRepo->isCampaignPubliclyVisible($campaignId)) {
            return [
                'success' => false,
                'error'   => __('reviews.err_campaign_not_found'),
                'code'    => 404,
            ];
        }

        $enabled = $this->reviewRepo->isReviewsEnabled();
        $summary = $this->reviewRepo->getApprovedSummary($campaignId);
        $list = $this->reviewRepo->getApprovedByCampaign($campaignId, $page, $perPage);

        $myReview = null;
        $canSubmit = false;
        $eligibilityReason = null;

        if (!$enabled) {
            $eligibilityReason = 'reviews_disabled';
        } elseif (!$currentUser) {
            $eligibilityReason = 'login_required';
        } else {
            $userId = (int)$currentUser['id'];
            $role = (string)($currentUser['role_code'] ?? $currentUser['role'] ?? '');
            $myReview = $this->reviewRepo->findUserReviewForCampaign($userId, $campaignId);

            if ($role !== 'pilgrim') {
                $eligibilityReason = 'pilgrim_only';
            } elseif ($this->reviewRepo->isRepresentativeForCampaign($userId, $campaignId)) {
                $eligibilityReason = 'own_campaign_forbidden';
            } elseif ($myReview !== null) {
                $eligibilityReason = 'already_reviewed';
            } else {
                $canSubmit = true;
            }
        }

        return [
            'success' => true,
            'code'    => 200,
            'data'    => [
                'campaign_id'        => $campaignId,
                'reviews_enabled'    => $enabled,
                'summary'            => $summary,
                'items'              => $list['items'],
                'pagination'         => $list['pagination'],
                'my_review'          => $myReview,
                'can_submit'         => $canSubmit,
                'eligibility_reason' => $eligibilityReason,
            ],
        ];
    }

    /**
     * Submit a new pilgrim review for a publicly visible campaign.
     */
    public function submitReview(
        array $user,
        int $campaignId,
        array $input,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): array {
        if (!$this->reviewRepo->isReviewsEnabled()) {
            return ['success' => false, 'error' => __('reviews.err_disabled'), 'code' => 403];
        }

        if (!$this->reviewRepo->isCampaignPubliclyVisible($campaignId)) {
            return ['success' => false, 'error' => __('reviews.err_campaign_not_found'), 'code' => 404];
        }

        $userId = (int)($user['id'] ?? 0);
        $role = (string)($user['role_code'] ?? $user['role'] ?? '');

        // Strictly prevent representatives from reviewing their own campaigns (and restrict submission to pilgrims)
        if ($this->reviewRepo->isRepresentativeForCampaign($userId, $campaignId)) {
            return ['success' => false, 'error' => __('reviews.err_own_campaign'), 'code' => 403];
        }
        if ($role !== 'pilgrim') {
            return ['success' => false, 'error' => __('reviews.err_pilgrim_only'), 'code' => 403];
        }

        $validation = $this->validateInput($input);
        if (!$validation['valid']) {
            return [
                'success' => false,
                'error'   => reset($validation['errors']) ?: __('reviews.err_validation'),
                'errors'  => $validation['errors'],
                'code'    => 422,
            ];
        }

        // Duplicate check before insert (backed by UNIQUE KEY uq_reviews_user_campaign)
        if ($this->reviewRepo->findUserReviewForCampaign($userId, $campaignId) !== null) {
            return ['success' => false, 'error' => __('reviews.err_duplicate'), 'code' => 409];
        }

        $res = $this->reviewRepo->create(
            $userId,
            $campaignId,
            $validation['rating'],
            $validation['title'],
            $validation['text'],
            $ipAddress,
            $userAgent
        );

        if ($res['success']) {
            $res['message'] = __('reviews.submitted_pending');
        }
        return $res;
    }

    /**
     * Update an authenticated user's own review. Material edits return it to pending_moderation.
     */
    public function updateReview(
        array $user,
        int $reviewId,
        array $input,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): array {
        if (!$this->reviewRepo->isReviewsEnabled()) {
            return ['success' => false, 'error' => __('reviews.err_disabled'), 'code' => 403];
        }

        $validation = $this->validateInput($input);
        if (!$validation['valid']) {
            return [
                'success' => false,
                'error'   => reset($validation['errors']) ?: __('reviews.err_validation'),
                'errors'  => $validation['errors'],
                'code'    => 422,
            ];
        }

        $res = $this->reviewRepo->updateOwn(
            $reviewId,
            (int)($user['id'] ?? 0),
            $validation['rating'],
            $validation['title'],
            $validation['text'],
            $ipAddress,
            $userAgent
        );

        if ($res['success']) {
            $res['message'] = !empty($res['remoderation'])
                ? __('reviews.updated_pending')
                : __('reviews.updated_ok');
        }
        return $res;
    }

    /**
     * Delete an authenticated user's own review.
     */
    public function deleteReview(
        array $user,
        int $reviewId,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): array {
        $res = $this->reviewRepo->deleteOwn(
            $reviewId,
            (int)($user['id'] ?? 0),
            $ipAddress,
            $userAgent
        );
        if ($res['success']) {
            $res['message'] = __('reviews.deleted_ok');
        }
        return $res;
    }

    private function validateInput(array $input): array
    {
        $errors = [];

        $rawRating = $input['rating'] ?? null;
        $rating = is_numeric($rawRating) ? (int)$rawRating : 0;
        if (!is_numeric($rawRating) || (float)$rawRating != (float)$rating || $rating < 1 || $rating > 5) {
            $errors['rating'] = __('reviews.err_rating_range');
        }

        $title = isset($input['review_title']) ? trim((string)$input['review_title']) : '';
        if ($title !== '' && mb_strlen($title) > 150) {
            $errors['review_title'] = __('reviews.err_title_length');
        }

        $text = trim((string)($input['review_text'] ?? $input['comment'] ?? ''));
        $textLen = mb_strlen($text);
        if ($text === '') {
            $errors['review_text'] = __('reviews.err_text_required');
        } elseif ($textLen < 10 || $textLen > 2000) {
            $errors['review_text'] = __('reviews.err_text_length');
        }

        return [
            'valid'  => empty($errors),
            'errors' => $errors,
            'rating' => $rating,
            'title'  => $title !== '' ? $title : null,
            'text'   => $text,
        ];
    }
}
