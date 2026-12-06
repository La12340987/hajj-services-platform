<?php
declare(strict_types=1);

/**
 * Hajjk Platform — Admin Additional Services State & Delete POST Action Handler
 * Strictly enforces Admin auth, POST method, CSRF verification, and referenced-service protection.
 */

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\Services\AdminServiceCatalogService;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(base_url('website/admin/services/index.php'));
}

if (!verify_csrf((string)($_POST['_csrf_token'] ?? ''))) {
    redirect(base_url('website/admin/services/index.php?error=' . urlencode(__('auth.err_csrf'))));
}

$id = isset($_POST['id']) && is_numeric($_POST['id']) ? (int)$_POST['id'] : 0;
$action = trim((string)($_POST['action'] ?? ''));

if ($id <= 0) {
    redirect(base_url('website/admin/services/index.php?error=' . urlencode('معرّف الخدمة غير صالح.')));
}

$serviceCatalog = new AdminServiceCatalogService();
$ip = $_SERVER['REMOTE_ADDR'] ?? null;
$ua = $_SERVER['HTTP_USER_AGENT'] ?? null;

if ($action === 'activate') {
    $res = $serviceCatalog->toggleActive($id, true, (int)$user['id'], $ip, $ua);
    $qs = $res['success'] ? 'msg=activated' : 'error=' . urlencode((string)($res['error'] ?? 'Failed'));
    redirect(base_url('website/admin/services/index.php?' . $qs));
}

if ($action === 'deactivate') {
    $res = $serviceCatalog->toggleActive($id, false, (int)$user['id'], $ip, $ua);
    $qs = $res['success'] ? 'msg=deactivated' : 'error=' . urlencode((string)($res['error'] ?? 'Failed'));
    redirect(base_url('website/admin/services/index.php?' . $qs));
}

if ($action === 'delete') {
    $res = $serviceCatalog->deleteService($id, (int)$user['id'], $ip, $ua);
    $qs = $res['success'] ? 'msg=deleted' : 'error=' . urlencode((string)($res['error'] ?? 'Cannot delete service.'));
    redirect(base_url('website/admin/services/index.php?' . $qs));
}

redirect(base_url('website/admin/services/index.php'));
