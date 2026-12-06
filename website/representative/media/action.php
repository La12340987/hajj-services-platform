<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Representative Media Action Handler
 *
 * Handles Upload, Preview, Replace, Reorder, Set Primary, Delete, and Metadata Edit
 * with strict CSRF verification, representative ownership enforcement, and campaign editability check.
 */

require_once dirname(__DIR__, 2) . '/includes/icons.php';
require_once dirname(__DIR__, 3) . '/backend/bootstrap.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Services\MediaService;
use HajjPlatform\Lang\I18n;

// Ensure authenticated representative
$user = require_approved_representative();
$repUserId = (int)$user['id'];
$isRtl = I18n::isRtl();

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
    || (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'));

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    } else {
        redirect(base_url('website/representative/campaigns/index.php'));
    }
    exit;
}

// CSRF Verification
$csrfToken = $_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
if (!verify_csrf($csrfToken)) {
    $msg = $isRtl ? 'انتهت صلاحية جلسة الأمان، يرجى إعادة المحاولة.' : 'Security session expired. Please try again.';
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => $msg]);
    } else {
        Session::set('rep_flash', ['type' => 'error', 'message' => $msg]);
        $returnUrl = (string)($_POST['return_url'] ?? 'website/representative/campaigns/index.php');
        redirect(base_url($returnUrl));
    }
    exit;
}

$action = trim((string)($_POST['action'] ?? ''));
$campaignId = (int)($_POST['campaign_id'] ?? 0);
$returnUrl = (string)($_POST['return_url'] ?? ('website/representative/campaigns/edit.php?id=' . $campaignId));

$mediaService = new MediaService();

// Verify representative ownership and editable status
if ($campaignId <= 0 || !$mediaService->canRepresentativeEditCampaign($campaignId, $repUserId)) {
    $msg = $isRtl 
        ? 'لا تملك صلاحية تعديل وسائط هذه الحملة أو أن الحملة لم تعد في حالة مسودة/تعديل مطلوب.' 
        : 'You do not have permission to modify media for this campaign or campaign is not in draft/changes_requested status.';
    
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => $msg]);
    } else {
        Session::set('rep_flash', ['type' => 'error', 'message' => $msg]);
        redirect(base_url($returnUrl));
    }
    exit;
}

$response = ['success' => false, 'message' => 'Unknown action.'];

switch ($action) {
    case 'upload':
        $entityType = trim((string)($_POST['entity_type'] ?? 'campaign'));
        $entityId = (int)($_POST['entity_id'] ?? $campaignId);
        $mediaRole = trim((string)($_POST['media_role'] ?? 'gallery'));
        $isPrimary = !empty($_POST['is_primary']);

        $metadata = [
            'alt_ar'     => trim((string)($_POST['alt_ar'] ?? '')),
            'alt_en'     => trim((string)($_POST['alt_en'] ?? '')),
            'caption_ar' => trim((string)($_POST['caption_ar'] ?? '')),
            'caption_en' => trim((string)($_POST['caption_en'] ?? '')),
        ];

        if (!isset($_FILES['image'])) {
            $response = ['success' => false, 'message' => $isRtl ? 'لم يتم تحديد أي ملف للرفع.' : 'No file was selected for upload.'];
            break;
        }

        $res = $mediaService->handleUpload(
            $campaignId,
            $entityType,
            $entityId,
            $mediaRole,
            $_FILES['image'],
            $metadata,
            $repUserId,
            $isPrimary
        );

        $response = $res;
        break;

    case 'delete':
        $entityMediaId = (int)($_POST['entity_media_id'] ?? 0);
        if ($entityMediaId <= 0) {
            $response = ['success' => false, 'message' => $isRtl ? 'معرف الوسائط غير صالح.' : 'Invalid media ID.'];
            break;
        }

        $response = $mediaService->deleteEntityMedia($entityMediaId, $campaignId);
        break;

    case 'replace':
        $entityMediaId = (int)($_POST['entity_media_id'] ?? 0);
        if ($entityMediaId <= 0 || !isset($_FILES['image'])) {
            $response = ['success' => false, 'message' => $isRtl ? 'بيانات الاستبدال غير مكتملة.' : 'Incomplete replace parameters.'];
            break;
        }

        $response = $mediaService->replaceEntityMedia($entityMediaId, $campaignId, $_FILES['image'], $repUserId);
        break;

    case 'set_primary':
        $entityMediaId = (int)($_POST['entity_media_id'] ?? 0);
        if ($entityMediaId <= 0) {
            $response = ['success' => false, 'message' => $isRtl ? 'معرف الوسائط غير صالح.' : 'Invalid media ID.'];
            break;
        }

        $response = $mediaService->setPrimaryMedia($entityMediaId, $campaignId);
        break;

    case 'reorder':
        $entityType = trim((string)($_POST['entity_type'] ?? 'campaign'));
        $entityId = (int)($_POST['entity_id'] ?? $campaignId);
        $mediaRole = trim((string)($_POST['media_role'] ?? 'gallery'));
        
        $rawOrder = $_POST['ordered_ids'] ?? [];
        if (is_string($rawOrder)) {
            $rawOrder = array_filter(explode(',', $rawOrder), fn($v) => is_numeric(trim($v)));
        }
        $orderedIds = array_map('intval', (array)$rawOrder);

        if (empty($orderedIds)) {
            $response = ['success' => false, 'message' => $isRtl ? 'قائمة الترتيب فارغة.' : 'Empty reorder list.'];
            break;
        }

        $response = $mediaService->reorderMedia($campaignId, $entityType, $entityId, $mediaRole, $orderedIds);
        break;

    case 'update_metadata':
        $entityMediaId = (int)($_POST['entity_media_id'] ?? 0);
        if ($entityMediaId <= 0) {
            $response = ['success' => false, 'message' => $isRtl ? 'معرف الوسائط غير صالح.' : 'Invalid media ID.'];
            break;
        }

        $metadata = [
            'alt_ar'     => trim((string)($_POST['alt_ar'] ?? '')),
            'alt_en'     => trim((string)($_POST['alt_en'] ?? '')),
            'caption_ar' => trim((string)($_POST['caption_ar'] ?? '')),
            'caption_en' => trim((string)($_POST['caption_en'] ?? '')),
        ];

        $response = $mediaService->updateMetadata($entityMediaId, $campaignId, $metadata);
        break;
}

if ($isAjax) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($response);
    exit;
}

Session::set('rep_flash', [
    'type'    => $response['success'] ? 'success' : 'error',
    'message' => $response['message'],
]);

redirect(base_url($returnUrl));

