<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin Users Status Action Handler
 * Strict POST-only endpoint with CSRF protection, self-lockout safeguards, and immutable audit logging.
 */

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Services\AdminUserService;

// Ensure POST request only
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirect(base_url('website/admin/users/index.php'));
}

$returnUrl = (string)($_POST['return_url'] ?? 'website/admin/users/index.php');

// Strictly verify CSRF token
$csrfToken = $_POST['_csrf_token'] ?? '';
if (!verify_csrf($csrfToken)) {
    Session::set('user_flash', [
        'type' => 'error',
        'message_ar' => 'انتهت صلاحية الجلسة أو رمز الأمان غير صحيح. يرجى إعادة المحاولة.',
        'message_en' => 'Session expired or invalid security token. Please try again.',
    ]);
    redirect(getSafeRedirectUrl($returnUrl, 'website/admin/users/index.php'));
}

$targetUserId = (int)($_POST['user_id'] ?? 0);
$adminUserId = (int)($user['id'] ?? 0);
$ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;

$userService = new AdminUserService();
$result = $userService->toggleUserStatus(
    $targetUserId,
    $adminUserId,
    $ipAddress,
    $userAgent
);

if ($result['success']) {
    $newStatus = $result['new_status'] ?? 1;
    Session::set('user_flash', [
        'type' => 'success',
        'message_ar' => ($newStatus === 1) 
            ? 'تمت إعادة تفعيل حساب المستخدم بنجاح.' 
            : 'تم تعليق حساب المستخدم بنجاح.',
        'message_en' => ($newStatus === 1) 
            ? 'User account reactivated successfully.' 
            : 'User account suspended successfully.',
    ]);
} else {
    Session::set('user_flash', [
        'type' => 'error',
        'message_ar' => 'تعذر تحديث حالة الحساب: ' . $result['message'],
        'message_en' => 'Could not update account status: ' . $result['message'],
    ]);
}

redirect(getSafeRedirectUrl($returnUrl, 'website/admin/users/index.php'));
