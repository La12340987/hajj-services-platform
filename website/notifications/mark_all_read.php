<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/bootstrap.php';
require_once dirname(__DIR__, 2) . '/backend/repositories/NotificationRepository.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Repositories\NotificationRepository;

$user = require_auth();
$userId = (int)$user['id'];
$userRole = auth_role() ?? (string)($user['role_code'] ?? $user['role'] ?? '');

$defaultRedirect = match($userRole) {
    'admin' => 'website/admin/index.php',
    'campaign_representative' => 'website/representative/index.php',
    default => 'website/notifications/index.php',
};

$returnUrl = (string)($_POST['return_url'] ?? $_GET['return_url'] ?? '');
$safeReturn = getSafeRedirectUrl($returnUrl, $defaultRedirect);

// Strictly POST request for state mutations
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirect($safeReturn);
}

// Strictly verify CSRF token
$csrfToken = (string)($_POST['_csrf_token'] ?? $_POST['csrf_token'] ?? '');
if (!verify_csrf($csrfToken)) {
    Session::set('notif_flash_error', __('contact.err_csrf') ?: 'Session expired. Please try again.');
    redirect($safeReturn);
}

$notifRepo = new NotificationRepository();
$notifRepo->markAllAsRead($userId);

Session::set('notif_flash_success', $userRole === 'admin' 
    ? 'تم تحديد كافة الإشعارات كمقروءة.' 
    : 'All notifications marked as read.');

redirect($safeReturn);

