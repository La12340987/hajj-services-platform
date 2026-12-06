<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin Content & Branding Action Handler
 * Strict POST-only endpoint with CSRF verification and immutable audit logging.
 */

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Services\AdminContentService;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirect(base_url('website/admin/content/index.php'));
}

$returnUrl = (string)($_POST['return_url'] ?? 'website/admin/content/index.php');
$isAjax = !empty($_POST['ajax']) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string)$_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

// Strictly verify CSRF token
$csrfToken = $_POST['_csrf_token'] ?? '';
if (!verify_csrf($csrfToken)) {
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'انتهت صلاحية الجلسة أو رمز الأمان غير صحيح. يرجى إعادة المحاولة.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    Session::set('content_flash', [
        'type' => 'error',
        'message_ar' => 'انتهت صلاحية الجلسة أو رمز الأمان غير صحيح. يرجى إعادة المحاولة.',
        'message_en' => 'Session expired or invalid security token. Please try again.',
    ]);
    redirect(getSafeRedirectUrl($returnUrl, 'website/admin/content/index.php'));
}

$action = trim((string)($_POST['action'] ?? ''));
$adminUserId = (int)($user['id'] ?? 0);
$ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;

$contentService = new AdminContentService();

switch ($action) {
    case 'save_branding':
        $result = $contentService->saveBranding($_POST, $_FILES, $adminUserId, $ipAddress, $userAgent);
        Session::set('content_flash', [
            'type' => $result['success'] ? 'success' : 'error',
            'message_ar' => $result['success'] ? 'تم حفظ وتحديث إعدادات الهوية البصرية وموسم الحج بنجاح.' : $result['message'],
            'message_en' => $result['success'] ? 'Global branding and Hajj season settings updated successfully.' : $result['message'],
        ]);
        break;

    case 'delete_branding_asset':
        $assetKey = trim((string)($_POST['asset_key'] ?? ''));
        $result = $contentService->removeBrandingAsset($assetKey, $adminUserId, $ipAddress, $userAgent);
        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code($result['success'] ? 200 : 422);
            echo json_encode($result, JSON_UNESCAPED_UNICODE);
            exit;
        }
        Session::set('content_flash', [
            'type' => $result['success'] ? 'success' : 'error',
            'message_ar' => $result['success'] ? 'تم حذف أصل الهوية بنجاح.' : $result['message'],
            'message_en' => $result['success'] ? 'Branding asset removed successfully.' : $result['message'],
        ]);
        break;

    case 'save_slide':
        $result = $contentService->saveHeroSlide($_POST, $_FILES, $adminUserId, $ipAddress, $userAgent);
        Session::set('content_flash', [
            'type' => $result['success'] ? 'success' : 'error',
            'message_ar' => $result['success'] ? 'تم حفظ شريحة الواجهة الرئيسية بنجاح.' : $result['message'],
            'message_en' => $result['success'] ? 'Homepage hero slide saved successfully.' : $result['message'],
        ]);
        break;

    case 'archive_slide':
        $slideId = (int)($_POST['slide_id'] ?? 0);
        $result = $contentService->archiveHeroSlide($slideId, $adminUserId, $ipAddress, $userAgent);
        Session::set('content_flash', [
            'type' => $result['success'] ? 'success' : 'error',
            'message_ar' => $result['success'] ? 'تمت أرشفة الشريحة بنجاح.' : $result['message'],
            'message_en' => $result['success'] ? 'Hero slide archived successfully.' : $result['message'],
        ]);
        break;

    case 'toggle_section':
        $sectionKey = trim((string)($_POST['section_key'] ?? ''));
        $result = $contentService->toggleContentSection($sectionKey, $adminUserId, $ipAddress, $userAgent);
        Session::set('content_flash', [
            'type' => $result['success'] ? 'success' : 'error',
            'message_ar' => $result['success'] ? 'تم تحديث حالة تفعيل القسم بنجاح.' : $result['message'],
            'message_en' => $result['success'] ? 'Homepage section visibility updated successfully.' : $result['message'],
        ]);
        break;

    default:
        Session::set('content_flash', [
            'type' => 'error',
            'message_ar' => 'إجراء غير معروف / Unknown action requested',
            'message_en' => 'Unknown action requested',
        ]);
        break;
}

redirect(getSafeRedirectUrl($returnUrl, 'website/admin/content/index.php'));
