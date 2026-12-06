<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/bootstrap.php';
require_once dirname(__DIR__, 2) . '/backend/repositories/NotificationRepository.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Repositories\NotificationRepository;

$user = require_auth();
$userId = (int)$user['id'];
$userRole = auth_role() ?? (string)($user['role_code'] ?? $user['role'] ?? '');

$notifId = (int)($_GET['id'] ?? 0);
$notifRepo = new NotificationRepository();

$defaultRedirect = match($userRole) {
    'admin' => 'website/admin/index.php',
    'campaign_representative' => 'website/representative/index.php',
    default => 'website/notifications/index.php',
};

if ($notifId <= 0) {
    redirect(base_url($defaultRedirect));
}

// Enforce strict recipient ownership
$notification = $notifRepo->getById($notifId, $userId);

if (!$notification) {
    // IDOR protection: notification not found or does not belong to this user
    redirect(base_url($defaultRedirect));
}

// Mark as read
$notifRepo->markAsRead($notifId, $userId);

// Determine safe destination URL
$targetUrl = trim((string)($notification['action_url'] ?? ''));

if ($targetUrl === '') {
    redirect(base_url($defaultRedirect));
}

// Safe URL normalization
if (str_starts_with($targetUrl, 'http://') || str_starts_with($targetUrl, 'https://')) {
    // Only allow if within same application base
    $appBase = base_url();
    if (str_starts_with($targetUrl, $appBase)) {
        redirect($targetUrl);
    }
    redirect(base_url($defaultRedirect));
}

// Relative internal path
$safePath = ltrim($targetUrl, '/');
redirect(base_url($safePath));

