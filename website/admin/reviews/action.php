<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin Reviews Moderation Action Handler
 * Strict POST-only endpoint with CSRF protection and immutable audit logging.
 */

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Services\AdminReviewService;

// Ensure POST request only
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirect(base_url('website/admin/reviews/index.php'));
}

// Strictly verify CSRF token
$csrfToken = $_POST['_csrf_token'] ?? '';
if (!verify_csrf($csrfToken)) {
    Session::set('review_flash', [
        'type' => 'error',
        'message_ar' => 'انتهت صلاحية الجلسة أو رمز الأمان غير صحيح. يرجى إعادة المحاولة.',
        'message_en' => 'Session expired or invalid security token. Please try again.',
    ]);
    $returnUrl = $_POST['return_url'] ?? 'website/admin/reviews/index.php';
    redirect(getSafeRedirectUrl($returnUrl, 'website/admin/reviews/index.php'));
}

$reviewId = (int)($_POST['review_id'] ?? 0);
$targetStatus = trim((string)($_POST['target_status'] ?? ''));
$returnUrl = (string)($_POST['return_url'] ?? 'website/admin/reviews/index.php');
$adminUserId = (int)($user['id'] ?? 0);
$ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;

$reviewService = new AdminReviewService();
$result = $reviewService->moderateReview(
    $reviewId,
    $targetStatus,
    $adminUserId,
    $ipAddress,
    $userAgent
);

if ($result['success']) {
    $statusMessages = [
        'approved' => [
            'ar' => 'تم اعتماد ونشر المراجعة بنجاح في سجلات المنظومة.',
            'en' => 'Review approved and marked active in system records.',
        ],
        'rejected' => [
            'ar' => 'تم رفض المراجعة بنجاح واستبعادها من العرض.',
            'en' => 'Review rejected and excluded from active records.',
        ],
        'archived' => [
            'ar' => 'تم أرشفة المراجعة وتعليقها بنجاح.',
            'en' => 'Review archived and suspended successfully.',
        ],
        'pending_moderation' => [
            'ar' => 'تمت إعادة المراجعة إلى قائمة انتظار التدقيق بنجاح.',
            'en' => 'Review reset to pending moderation queue successfully.',
        ],
    ];

    Session::set('review_flash', [
        'type' => 'success',
        'message_ar' => $statusMessages[$targetStatus]['ar'] ?? $result['message'],
        'message_en' => $statusMessages[$targetStatus]['en'] ?? $result['message'],
    ]);
} else {
    Session::set('review_flash', [
        'type' => 'error',
        'message_ar' => 'تعذر تحديث حالة المراجعة: ' . $result['message'],
        'message_en' => 'Could not update review status: ' . $result['message'],
    ]);
}

redirect(getSafeRedirectUrl($returnUrl, 'website/admin/reviews/index.php'));
