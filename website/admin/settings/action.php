<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\Services\AdminSettingsService;

// Strictly require Admin role
$adminUser = require_role('admin');
$adminId = (int)($adminUser['id'] ?? 0);

// Only POST requests allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(base_url('website/admin/settings/index.php'));
}

// CSRF Verification
$csrfToken = (string)($_POST['_csrf_token'] ?? '');
if (!verify_csrf($csrfToken)) {
    $_SESSION['admin_settings_errors'] = ['csrf' => 'انتهت صلاحية جلسة الحماية (CSRF). يرجى إعادة المحاولة.'];
    redirect(base_url('website/admin/settings/index.php?msg=csrf_error'));
}

$action = trim((string)($_POST['action'] ?? ''));
$settingsService = new AdminSettingsService();

switch ($action) {
    case 'save_general':
        $res = $settingsService->saveGeneralSettings($_POST, $adminId);
        if ($res['success']) {
            redirect(base_url('website/admin/settings/index.php?msg=general_saved'));
        } else {
            $_SESSION['admin_settings_errors'] = $res['errors'] ?? ['general' => 'تعذر حفظ الإعدادات العامة.'];
            redirect(base_url('website/admin/settings/index.php?msg=error'));
        }
        break;

    case 'save_features':
        $res = $settingsService->saveFeatureSettings($_POST, $adminId);
        if ($res['success']) {
            redirect(base_url('website/admin/settings/index.php?msg=features_saved'));
        } else {
            $_SESSION['admin_settings_errors'] = $res['errors'] ?? ['features' => 'تعذر حفظ إعدادات الميزات.'];
            redirect(base_url('website/admin/settings/index.php?msg=error'));
        }
        break;

    case 'save_maintenance':
        $res = $settingsService->saveMaintenanceSettings($_POST, $adminId);
        if ($res['success']) {
            redirect(base_url('website/admin/settings/index.php?msg=maintenance_saved'));
        } else {
            $_SESSION['admin_settings_errors'] = $res['errors'] ?? ['maintenance' => 'تعذر حفظ إعدادات الصيانة.'];
            redirect(base_url('website/admin/settings/index.php?msg=error'));
        }
        break;

    default:
        $_SESSION['admin_settings_errors'] = ['action' => 'إجراء غير معروف أو غير مصرح به.'];
        redirect(base_url('website/admin/settings/index.php?msg=error'));
        break;
}
