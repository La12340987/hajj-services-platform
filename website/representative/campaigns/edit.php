<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Campaign Representative: Campaign Wizard / Edit Route
 * 
 * Supports full canonical 7-step wizard lifecycle with integrated media in ONE user action:
 * 1. basic (Basic Information + Campaign Primary Cover + Campaign Images)
 * 2. accommodation (Accommodation Details + Accommodation Images in same create form)
 * 3. transportation (Transportation Details + Transportation Images in same create form)
 * 4. meals (Meal Details + Meal Images in same create form)
 * 5. services (Service Association + Service Images in same create form)
 * 6. documents (Secure Document Uploads - documents only)
 * 7. review (Structured Summary & Submit for Admin Review - with integrated media audit)
 * 
 * Invariants:
 * - Strictly guarded by require_approved_representative()
 * - Server-side representative ownership check on all actions
 * - CANNOT publish directly or set visibility_status = 'published'
 * - Representative data is unverified until Admin review
 * - Legacy ?step=media automatically and safely redirects to Step 1 (?step=basic)
 * - Single-submit create flows for new logistics: business row created first, then media attached to new ID
 */

require_once dirname(__DIR__, 3) . '/backend/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/icons.php';
require_once dirname(__DIR__, 2) . '/includes/media_manager.php';

use HajjPlatform\Lang\I18n;
use HajjPlatform\Repositories\CampaignSubmissionRepository;
use HajjPlatform\Repositories\HousingRepository;
use HajjPlatform\Repositories\TransportationRepository;
use HajjPlatform\Repositories\MealRepository;
use HajjPlatform\Repositories\MediaRepository;
use HajjPlatform\Services\MediaService;
use HajjPlatform\Core\Database;

$user = require_approved_representative();
$repUserId = (int)$user['id'];

$locale = I18n::getLocale();
$isRtl = I18n::isRtl();

$subRepo = new CampaignSubmissionRepository();
$housingRepo = new HousingRepository();
$transRepo = new TransportationRepository();
$mealRepo = new MealRepository();
$mediaRepo = new MediaRepository();
$mediaService = new MediaService();

// Resolve Campaign ID
$campaignId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($campaignId <= 0 && isset($_POST['campaign_id'])) {
    $campaignId = (int)$_POST['campaign_id'];
}

if ($campaignId <= 0) {
    header('Location: ' . base_url('website/representative/campaigns/index.php'));
    exit;
}

// Legacy redirect: ?step=media redirects safely to Step 1 (?step=basic)
if (isset($_GET['step']) && $_GET['step'] === 'media') {
    header('Location: ' . base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=basic'));
    exit;
}

// Fetch wizard data with strict ownership verification
$wizard = $subRepo->getCampaignSubmissionForWizard($campaignId, $repUserId);
if (!$wizard) {
    // IDOR protection or invalid ID
    header('Location: ' . base_url('website/representative/campaigns/index.php'));
    exit;
}

$submissionId = (int)($wizard['submission_id'] ?? 0);
$visibilityStatus = $wizard['visibility_status'] ?? 'draft';
$submissionStatus = $wizard['submission_status'] ?? 'draft';
$canEdit = in_array($submissionStatus, ['draft', 'changes_requested'], true);

// Canonical 7-step wizard list
$allowedSteps = ['basic', 'accommodation', 'transportation', 'meals', 'services', 'documents', 'review'];
$currentStepKey = isset($_GET['step']) && in_array($_GET['step'], $allowedSteps, true) 
    ? $_GET['step'] 
    : 'basic';

$message = null;
$messageType = 'success';
$errors = [];

// Lookups
$housingLocations = $housingRepo->getLocations();
$transportModes = $transRepo->getModes();
$mealTypes = $mealRepo->getTypes();
$currentCatId = !empty($wizard['category_id']) ? (int)$wizard['category_id'] : null;
$categories = $subRepo->getAvailableCategories($currentCatId);

$db = Database::getConnection();
$srvStmt = $db->query("SELECT * FROM services ORDER BY id ASC");
$allServices = $srvStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

$actionUrl = base_url('website/representative/media/action.php');

if (!function_exists('processMultipleMediaUploads')) {
/**
 * Process multiple file upload attachments cleanly and safely to an entity ID.
 * Preserves the valid business row, reports errors on failed images, and avoids orphan media.
 */
function processMultipleMediaUploads(
    MediaService $mediaService,
    int $campaignId,
    string $entityType,
    int $entityId,
    string $mediaRole,
    array $fileInput,
    int $repUserId,
    bool $isRtl
): array {
    $uploadedCount = 0;
    $warnings = [];

    if (!isset($fileInput['name'])) {
        return ['uploaded_count' => 0, 'warnings' => []];
    }

    $names = is_array($fileInput['name']) ? $fileInput['name'] : [$fileInput['name']];
    $types = is_array($fileInput['type']) ? $fileInput['type'] : [$fileInput['type']];
    $tmpNames = is_array($fileInput['tmp_name']) ? $fileInput['tmp_name'] : [$fileInput['tmp_name']];
    $errors = is_array($fileInput['error']) ? $fileInput['error'] : [$fileInput['error']];
    $sizes = is_array($fileInput['size']) ? $fileInput['size'] : [$fileInput['size']];

    $total = count($names);
    for ($i = 0; $i < $total; $i++) {
        $err = $errors[$i] ?? UPLOAD_ERR_NO_FILE;
        if ($err === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        $singleFile = [
            'name'     => $names[$i] ?? '',
            'type'     => $types[$i] ?? '',
            'tmp_name' => $tmpNames[$i] ?? '',
            'error'    => $err,
            'size'     => $sizes[$i] ?? 0,
        ];

        $uploadRes = $mediaService->handleUpload(
            $campaignId,
            $entityType,
            $entityId,
            $mediaRole,
            $singleFile,
            [],
            $repUserId,
            false
        );

        if ($uploadRes['success']) {
            $uploadedCount++;
        } else {
            $warnings[] = ($isRtl ? 'تعذر رفع الصورة (' : 'Failed to upload image (') . htmlspecialchars($names[$i] ?? '') . '): ' . $uploadRes['message'];
        }
    }

    return [
        'uploaded_count' => $uploadedCount,
        'warnings'       => $warnings,
    ];
}
}

// Handle POST actions for each step
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canEdit) {
    if (!verify_csrf($_POST['_csrf_token'] ?? null)) {
        $message = $isRtl ? 'انتهت صلاحية جلسة الأمان، يرجى إعادة المحاولة.' : 'Security token expired. Please try again.';
        $messageType = 'error';
    } else {
        $action = trim((string)($_POST['action'] ?? ''));

        // Step 1: Update Basic Info
        if ($action === 'update_basic') {
            $bData = [
                'campaign_name_ar'                   => trim((string)($_POST['campaign_name_ar'] ?? '')),
                'campaign_name_en'                   => trim((string)($_POST['campaign_name_en'] ?? '')),
                'category_id'                        => !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null,
                'price'                              => !empty($_POST['price']) ? (float)$_POST['price'] : null,
                'permit_number'                      => trim((string)($_POST['permit_number'] ?? '')),
                'permit_issue_date'                  => !empty($_POST['permit_issue_date']) ? trim((string)$_POST['permit_issue_date']) : null,
                'permit_expiry_date'                 => !empty($_POST['permit_expiry_date']) ? trim((string)$_POST['permit_expiry_date']) : null,
                'permit_issuing_authority'           => trim((string)($_POST['permit_issuing_authority'] ?? '')),
                'establishment_date'                 => !empty($_POST['establishment_date']) ? trim((string)$_POST['establishment_date']) : null,
                'official_external_registration_url' => trim((string)($_POST['official_external_registration_url'] ?? '')),
                'app_store_android_url'              => trim((string)($_POST['app_store_android_url'] ?? '')),
                'app_store_ios_url'                  => trim((string)($_POST['app_store_ios_url'] ?? '')),
                'description_ar'                     => trim((string)($_POST['description_ar'] ?? '')),
                'description_en'                     => trim((string)($_POST['description_en'] ?? '')),
                'history_ar'                         => trim((string)($_POST['history_ar'] ?? '')),
                'history_en'                         => trim((string)($_POST['history_en'] ?? '')),
            ];
            $res = $subRepo->updateDraftCampaign($campaignId, $repUserId, $bData);
            $message = $res['message'];
            $messageType = $res['success'] ? 'success' : 'error';
        }

        // Step 2: Add Housing + In-place Accommodation Images (Single Submit)
        elseif ($action === 'add_housing') {
            $hData = [
                'housing_location_id'         => (int)($_POST['housing_location_id'] ?? 0),
                'accommodation_name'          => trim((string)($_POST['accommodation_name'] ?? '')),
                'accommodation_type'          => trim((string)($_POST['accommodation_type'] ?? 'hotel')),
                'address'                     => trim((string)($_POST['address'] ?? '')),
                'room_type'                   => trim((string)($_POST['room_type'] ?? '')),
                'room_capacity'               => !empty($_POST['room_capacity']) ? (int)$_POST['room_capacity'] : null,
                'distance_from_relevant_site' => trim((string)($_POST['distance_from_relevant_site'] ?? '')),
                'notes_ar'                    => trim((string)($_POST['notes_ar'] ?? '')),
            ];
            $res = $subRepo->addHousing($campaignId, $repUserId, $hData);
            $message = $res['message'];
            $messageType = $res['success'] ? 'success' : 'error';

            if ($res['success'] && !empty($res['housing_id']) && !empty($_FILES['accommodation_images'])) {
                $newHousingId = (int)$res['housing_id'];
                $uploadBatch = processMultipleMediaUploads(
                    $mediaService,
                    $campaignId,
                    'campaign_housing',
                    $newHousingId,
                    'housing',
                    $_FILES['accommodation_images'],
                    $repUserId,
                    $isRtl
                );
                if (!empty($uploadBatch['warnings'])) {
                    $message .= ' ' . implode(' | ', $uploadBatch['warnings']);
                    $messageType = 'warning';
                }
            }
        }

        // Delete Housing
        elseif ($action === 'delete_housing') {
            $housingId = (int)($_POST['housing_id'] ?? 0);
            $res = $subRepo->deleteHousing($campaignId, $housingId, $repUserId);
            $message = $res['message'];
            $messageType = $res['success'] ? 'success' : 'error';
        }

        // Step 3: Add Transportation + In-place Transportation Images (Single Submit)
        elseif ($action === 'add_transportation') {
            $tData = [
                'transport_mode_id' => (int)($_POST['transport_mode_id'] ?? 0),
                'route_type'        => trim((string)($_POST['route_type'] ?? 'city_to_makkah')),
                'origin'            => trim((string)($_POST['origin'] ?? '')),
                'destination'       => trim((string)($_POST['destination'] ?? '')),
                'provider_name'     => trim((string)($_POST['provider_name'] ?? '')),
                'vehicle_type'      => trim((string)($_POST['vehicle_type'] ?? '')),
                'route_notes'       => trim((string)($_POST['route_notes'] ?? '')),
                'included_in_price' => isset($_POST['included_in_price']) ? 1 : 0,
            ];
            $res = $subRepo->addTransportation($campaignId, $repUserId, $tData);
            $message = $res['message'];
            $messageType = $res['success'] ? 'success' : 'error';

            if ($res['success'] && !empty($res['transport_id']) && !empty($_FILES['transportation_images'])) {
                $newTransId = (int)$res['transport_id'];
                $uploadBatch = processMultipleMediaUploads(
                    $mediaService,
                    $campaignId,
                    'campaign_transportation',
                    $newTransId,
                    'transportation',
                    $_FILES['transportation_images'],
                    $repUserId,
                    $isRtl
                );
                if (!empty($uploadBatch['warnings'])) {
                    $message .= ' ' . implode(' | ', $uploadBatch['warnings']);
                    $messageType = 'warning';
                }
            }
        }

        // Delete Transportation
        elseif ($action === 'delete_transportation') {
            $transId = (int)($_POST['transportation_id'] ?? 0);
            $res = $subRepo->deleteTransportation($campaignId, $transId, $repUserId);
            $message = $res['message'];
            $messageType = $res['success'] ? 'success' : 'error';
        }

        // Step 4: Add Meal + In-place Meal Images (Single Submit)
        elseif ($action === 'add_meal') {
            $mData = [
                'meal_type_id'      => (int)($_POST['meal_type_id'] ?? 0),
                'meal_category'     => trim((string)($_POST['meal_category'] ?? 'fresh_buffet')),
                'meal_name_ar'      => trim((string)($_POST['meal_name_ar'] ?? '')),
                'meal_name_en'      => trim((string)($_POST['meal_name_en'] ?? '')),
                'serving_time'      => trim((string)($_POST['serving_time'] ?? '')),
                'dietary_notes'     => trim((string)($_POST['dietary_notes'] ?? '')),
                'notes_ar'          => trim((string)($_POST['notes_ar'] ?? '')),
                'included_in_price' => isset($_POST['included_in_price']) ? 1 : 0,
            ];
            $res = $subRepo->addMeal($campaignId, $repUserId, $mData);
            $message = $res['message'];
            $messageType = $res['success'] ? 'success' : 'error';

            if ($res['success'] && !empty($res['meal_id']) && !empty($_FILES['meal_images'])) {
                $newMealId = (int)$res['meal_id'];
                $uploadBatch = processMultipleMediaUploads(
                    $mediaService,
                    $campaignId,
                    'campaign_meal',
                    $newMealId,
                    'meal',
                    $_FILES['meal_images'],
                    $repUserId,
                    $isRtl
                );
                if (!empty($uploadBatch['warnings'])) {
                    $message .= ' ' . implode(' | ', $uploadBatch['warnings']);
                    $messageType = 'warning';
                }
            }
        }

        // Delete Meal
        elseif ($action === 'delete_meal') {
            $mealId = (int)($_POST['meal_id'] ?? 0);
            $res = $subRepo->deleteMeal($campaignId, $mealId, $repUserId);
            $message = $res['message'];
            $messageType = $res['success'] ? 'success' : 'error';
        }

        // Step 5: Add Service + In-place Service Images (Single Submit)
        elseif ($action === 'add_service') {
            $serviceId = (int)($_POST['service_id'] ?? 0);
            $detailsAr = trim((string)($_POST['details_ar'] ?? ''));

            $res = $subRepo->addCampaignService($campaignId, $repUserId, $serviceId, $detailsAr !== '' ? $detailsAr : null);
            $message = $res['message'];
            $messageType = $res['success'] ? 'success' : 'error';

            if ($res['success'] && !empty($res['service_link_id']) && !empty($_FILES['service_images'])) {
                $newServiceLinkId = (int)$res['service_link_id'];
                $uploadBatch = processMultipleMediaUploads(
                    $mediaService,
                    $campaignId,
                    'campaign_service',
                    $newServiceLinkId,
                    'service',
                    $_FILES['service_images'],
                    $repUserId,
                    $isRtl
                );
                if (!empty($uploadBatch['warnings'])) {
                    $message .= ' ' . implode(' | ', $uploadBatch['warnings']);
                    $messageType = 'warning';
                }
            }
        }

        // Delete Service Link
        elseif ($action === 'delete_service') {
            $serviceLinkId = (int)($_POST['service_link_id'] ?? 0);
            $res = $subRepo->deleteServiceLink($campaignId, $serviceLinkId, $repUserId);
            $message = $res['message'];
            $messageType = $res['success'] ? 'success' : 'error';
        }

        // Step 5: Save Services Bulk Selection
        elseif ($action === 'save_services') {
            $selectedServiceIds = isset($_POST['services']) && is_array($_POST['services']) 
                ? array_map('intval', $_POST['services']) 
                : [];
            $res = $subRepo->saveServices($campaignId, $repUserId, $selectedServiceIds);
            $message = $res['message'];
            $messageType = $res['success'] ? 'success' : 'error';
        }

        // Step 6: Upload Document
        elseif ($action === 'upload_document') {
            $docType = trim((string)($_POST['document_type'] ?? ''));
            $file = $_FILES['document_file'] ?? null;
            $res = $subRepo->uploadDocument($submissionId, $repUserId, $docType, $file);
            $message = $res['message'];
            $messageType = $res['success'] ? 'success' : 'error';
        }

        // Delete Document
        elseif ($action === 'delete_document') {
            $docId = (int)($_POST['document_id'] ?? 0);
            $res = $subRepo->deleteDocument($submissionId, $docId, $repUserId);
            $message = $res['message'];
            $messageType = $res['success'] ? 'success' : 'error';
        }

        // Step 7: Submit for Admin Review
        elseif ($action === 'submit_for_review') {
            $res = $subRepo->submitForReview(
                $submissionId,
                $repUserId,
                $_SERVER['REMOTE_ADDR'] ?? null,
                $_SERVER['HTTP_USER_AGENT'] ?? null
            );
            if ($res['success']) {
                header('Location: ' . base_url('website/representative/campaigns/index.php?submitted=1'));
                exit;
            } else {
                $message = $res['message'];
                $messageType = 'error';
            }
        }

        // Refresh wizard data after state changes
        $wizard = $subRepo->getCampaignSubmissionForWizard($campaignId, $repUserId);
    }
}

// Canonical 7-Step Definitions
$stepDefinitions = [
    'basic'          => ['num' => 1, 'ar' => 'المعلومات الأساسية',        'en' => 'Basic Information'],
    'accommodation'  => ['num' => 2, 'ar' => 'السكن والإقامة',             'en' => 'Accommodation'],
    'transportation' => ['num' => 3, 'ar' => 'النقل والتنقل',              'en' => 'Transportation'],
    'meals'          => ['num' => 4, 'ar' => 'الوجبات والإعاشة',           'en' => 'Meals'],
    'services'       => ['num' => 5, 'ar' => 'الخدمات الإضافية',            'en' => 'Services'],
    'documents'      => ['num' => 6, 'ar' => 'المستندات',                  'en' => 'Documents'],
    'review'         => ['num' => 7, 'ar' => 'المراجعة والإرسال',           'en' => 'Review & Submit'],
];

$currentStepNum = $stepDefinitions[$currentStepKey]['num'] ?? 1;

// Step completions
$hasCover = $mediaRepo->hasCoverImage($campaignId);
$hasHousing = !empty($wizard['housing']);
$hasTransport = !empty($wizard['transportation']);
$hasMeals = !empty($wizard['meals']);
$hasServices = !empty($wizard['services']);
$hasDocs = !empty($wizard['documents']);

$activeRepPage = 'my_campaigns';
$siteTitle = ($isRtl ? 'إكمال بيانات الحملة | ' : 'Complete Campaign Wizard | ') . htmlspecialchars($wizard['campaign_name_ar'] ?? '');

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <!-- Header -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/representative/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Home' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <a href="<?= base_url('website/representative/campaigns/index.php') ?>"><?= $isRtl ? 'حملاتي' : 'My Campaigns' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= htmlspecialchars($isRtl ? $wizard['campaign_name_ar'] : ($wizard['campaign_name_en'] ?: $wizard['campaign_name_ar'])) ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('edit', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title">
                    <?= htmlspecialchars($isRtl ? $wizard['campaign_name_ar'] : ($wizard['campaign_name_en'] ?: $wizard['campaign_name_ar'])) ?>
                </h1>
                <!-- Lifecycle Badge -->
                <span class="admin-status-badge status-draft" style="margin-inline-start: 0.75rem;">
                    <?= $isRtl ? 'مسودة غير منشورة' : 'Unpublished Draft' ?>
                </span>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl 
                    ? 'أكمل إدخال بيانات الحملة ووسائطها خطوة بخطوة، ثم قم بمراجعتها وإرسالها لإدارة المنصة للاعتماد.' 
                    : 'Complete campaign information and media step-by-step, then review and submit to administration for review.' ?>
            </p>
        </div>
    </header>

    <!-- Canonical 7-Step Stepper -->
    <nav class="wizard-stepper-card" aria-label="<?= $isRtl ? 'مراحل الحملة' : 'Wizard Steps' ?>">
        <ol class="wizard-stepper">
            <?php foreach ($stepDefinitions as $sKey => $sDef): ?>
                <?php
                $sNum = $sDef['num'];
                $isStepActive = ($sKey === $currentStepKey);
                $isStepCompleted = ($sNum < $currentStepNum) || 
                    ($sNum === 1 && $hasCover) || 
                    ($sNum === 2 && $hasHousing) || 
                    ($sNum === 3 && $hasTransport) || 
                    ($sNum === 4 && $hasMeals) || 
                    ($sNum === 5 && $hasServices) || 
                    ($sNum === 6 && $hasDocs);
                ?>
                <li class="wizard-step-node <?= $isStepActive ? 'is-active' : ($isStepCompleted ? 'is-completed' : '') ?>">
                    <a href="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=' . $sKey) ?>" style="display: flex; align-items: center; gap: 0.65rem; text-decoration: none; color: inherit;">
                        <span class="wizard-step-indicator">
                            <?php if ($isStepCompleted && !$isStepActive): ?>
                                <?= icon('check', 'icon-xs') ?>
                            <?php else: ?>
                                <?= $sNum ?>
                            <?php endif; ?>
                        </span>
                        <div class="wizard-step-content">
                            <span class="wizard-step-title"><?= $isRtl ? $sDef['ar'] : $sDef['en'] ?></span>
                            <span class="wizard-step-sub">
                                <?= $isStepActive ? ($isRtl ? 'الخطوة الحالية' : 'Current') : ($isStepCompleted ? ($isRtl ? 'مكتمل' : 'Completed') : ($isRtl ? 'متاح' : 'Available')) ?>
                            </span>
                        </div>
                    </a>
                </li>
                <?php if ($sNum < 7): ?>
                    <li class="wizard-step-connector <?= ($sNum < $currentStepNum) ? 'is-completed' : '' ?>" aria-hidden="true"></li>
                <?php endif; ?>
            <?php endforeach; ?>
        </ol>
    </nav>

    <!-- Trust Notice -->
    <aside class="wizard-trust-notice" role="note">
        <div class="wizard-trust-icon">
            <?= icon('info', 'icon-sm') ?>
        </div>
        <p class="wizard-trust-text">
            <strong><?= $isRtl ? 'تنويه تنظيمي هـام:' : 'Important Regulatory Notice:' ?></strong>
            <?= $isRtl 
                ? 'إدخال البيانات لا يعني اعتمادها أو التحقق منها. ستراجع إدارة حجك بيانات الحملة ومصادرها قبل النشر.' 
                : 'Submitting information does not mean it is approved or verified. Hajjk administration will review the campaign data and its sources before publication.' ?>
        </p>
    </aside>

    <!-- Feedback Message (if any) -->
    <?php if ($message): ?>
        <div class="admin-card" style="padding: 1rem 1.25rem; margin-bottom: 1.5rem; border-radius: 8px; <?= $messageType === 'success' ? 'background: rgba(24, 71, 52, 0.08); border: 1px solid var(--admin-emerald); color: var(--admin-emerald);' : ($messageType === 'warning' ? 'background: rgba(180, 142, 63, 0.1); border: 1px solid rgba(180, 142, 63, 0.3); color: #8a6822;' : 'background: rgba(220, 38, 38, 0.08); border: 1px solid rgba(220, 38, 38, 0.3); color: #dc2626;') ?>">
            <p style="margin: 0; font-weight: 700; font-size: 0.9rem;">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </p>
        </div>
    <?php endif; ?>

    <!-- STEP 1: BASIC INFO & CAMPAIGN MEDIA -->
    <?php if ($currentStepKey === 'basic'): ?>
        <!-- 1A: Basic Campaign Information Edit Form -->
        <section class="admin-card" style="padding: 1.75rem; border-radius: 14px; margin-bottom: 2rem;">
            <div style="border-bottom: 1px solid var(--admin-border-subtle); padding-bottom: 1rem; margin-bottom: 1.5rem;">
                <h2 style="font-size: 1.15rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 0.25rem;">
                    <?= $isRtl ? 'الخطوة 1: المعلومات الأساسية للحملة' : 'Step 1: Campaign Basic Information' ?>
                </h2>
                <p style="color: var(--admin-text-muted); font-size: 0.85rem; margin: 0;">
                    <?= $isRtl ? 'بيانات الحملة العامة وتصنيفها المعتمد.' : 'General campaign profile and approved classification.' ?>
                </p>
            </div>

            <?php if ($canEdit): ?>
                <form method="POST" action="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=basic') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_basic">

                    <div class="wizard-form-grid" style="margin-bottom: 1.25rem;">
                        <div>
                            <label for="campaign_name_ar" class="wizard-label">
                                <?= $isRtl ? 'اسم الحملة (عربي)' : 'Campaign Name (AR)' ?> <span class="required-mark">*</span>
                            </label>
                            <input type="text" id="campaign_name_ar" name="campaign_name_ar" class="wizard-input" required value="<?= htmlspecialchars($wizard['campaign_name_ar'] ?? '') ?>">
                        </div>

                        <div>
                            <label for="campaign_name_en" class="wizard-label">
                                <?= $isRtl ? 'اسم الحملة (إنجليزي)' : 'Campaign Name (EN)' ?>
                            </label>
                            <input type="text" id="campaign_name_en" name="campaign_name_en" class="wizard-input" value="<?= htmlspecialchars($wizard['campaign_name_en'] ?? '') ?>">
                        </div>

                        <div>
                            <label for="category_id" class="wizard-label">
                                <?= $isRtl ? 'تصنيف الحملة' : 'Campaign Category' ?>
                            </label>
                            <select id="category_id" name="category_id" class="wizard-select" <?= empty($categories) ? 'disabled' : '' ?>>
                                <?php if (empty($categories)): ?>
                                    <option value="" disabled selected><?= $isRtl ? 'لا توجد تصنيفات حملات متاحة حالياً' : 'No campaign categories are currently available' ?></option>
                                <?php else: ?>
                                    <option value=""><?= $isRtl ? '-- اختر تصنيف الحملة --' : '-- Select Campaign Category --' ?></option>
                                    <?php foreach ($categories as $cat): ?>
                                        <?php 
                                            $isCatActive = (int)($cat['is_active'] ?? 1) === 1;
                                            $isCatSelected = ((int)($wizard['category_id'] ?? 0) === (int)$cat['id']);
                                            $catLabel = $isRtl ? $cat['name_ar'] : (!empty($cat['name_en']) ? $cat['name_en'] : $cat['name_ar']);
                                            if (!$isCatActive) {
                                                $catLabel .= $isRtl ? ' (غير نشط حالياً)' : ' (Currently Inactive)';
                                            }
                                        ?>
                                        <option value="<?= (int)$cat['id'] ?>" <?= $isCatSelected ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($catLabel, ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                            <div class="wizard-helper-text" style="font-size: 0.8rem; color: var(--admin-text-muted, #64748b); margin-top: 0.35rem;">
                                <?= $isRtl 
                                    ? 'يتم تحديد تصنيفات الحملات من قبل إدارة المنصة.' 
                                    : 'Campaign categories are managed by the platform administration.' ?>
                            </div>
                        </div>

                        <div>
                            <label for="price" class="wizard-label">
                                <?= $isRtl ? 'السعر التقديري (ر.س)' : 'Declared Price (SAR)' ?>
                            </label>
                            <input type="number" step="0.01" min="0" id="price" name="price" class="wizard-input" value="<?= htmlspecialchars((string)($wizard['price'] ?? '')) ?>" placeholder="12500.00">
                        </div>

                        <div>
                            <label for="permit_number" class="wizard-label">
                                <?= $isRtl ? 'رقم تصريح الحج' : 'Hajj Permit Number' ?>
                            </label>
                            <input type="text" id="permit_number" name="permit_number" class="wizard-input" value="<?= htmlspecialchars($wizard['permit_number'] ?? '') ?>" placeholder="H-1448-XXXX">
                        </div>

                        <div>
                            <label for="permit_issuing_authority" class="wizard-label">
                                <?= $isRtl ? 'جهة إصدار التصريح' : 'Permit Issuing Authority' ?>
                            </label>
                            <input type="text" id="permit_issuing_authority" name="permit_issuing_authority" class="wizard-input" value="<?= htmlspecialchars($wizard['permit_issuing_authority'] ?? '') ?>" placeholder="<?= $isRtl ? 'وزارة الحج والعمرة' : 'Ministry of Hajj' ?>">
                        </div>

                        <div>
                            <label for="permit_issue_date" class="wizard-label">
                                <?= $isRtl ? 'تاريخ إصدار التصريح' : 'Permit Issue Date' ?>
                            </label>
                            <input type="date" id="permit_issue_date" name="permit_issue_date" class="wizard-input" value="<?= htmlspecialchars($wizard['permit_issue_date'] ?? '') ?>">
                        </div>

                        <div>
                            <label for="permit_expiry_date" class="wizard-label">
                                <?= $isRtl ? 'تاريخ انتهاء التصريح' : 'Permit Expiry Date' ?>
                            </label>
                            <input type="date" id="permit_expiry_date" name="permit_expiry_date" class="wizard-input" value="<?= htmlspecialchars($wizard['permit_expiry_date'] ?? '') ?>">
                        </div>

                        <div>
                            <label for="establishment_date" class="wizard-label">
                                <?= $isRtl ? 'تاريخ إطلاق الحملة / الباقة (اختياري)' : 'Package Launch Date (Optional)' ?>
                            </label>
                            <input type="date" id="establishment_date" name="establishment_date" class="wizard-input" value="<?= htmlspecialchars($wizard['establishment_date'] ?? '') ?>">
                        </div>

                        <div>
                            <label for="app_store_android_url" class="wizard-label">
                                <?= $isRtl ? 'رابط تطبيق أندرويد (Google Play)' : 'Android App URL' ?>
                            </label>
                            <input type="url" id="app_store_android_url" name="app_store_android_url" class="wizard-input" value="<?= htmlspecialchars($wizard['app_store_android_url'] ?? '') ?>" placeholder="https://play.google.com/...">
                        </div>

                        <div>
                            <label for="app_store_ios_url" class="wizard-label">
                                <?= $isRtl ? 'رابط تطبيق آيفون (App Store)' : 'iOS App URL' ?>
                            </label>
                            <input type="url" id="app_store_ios_url" name="app_store_ios_url" class="wizard-input" value="<?= htmlspecialchars($wizard['app_store_ios_url'] ?? '') ?>" placeholder="https://apps.apple.com/...">
                        </div>

                        <div>
                            <label for="official_external_registration_url" class="wizard-label">
                                <?= $isRtl ? 'رابط التسجيل الخارجي الرسمي (نسك / المسار)' : 'Official External URL' ?>
                            </label>
                            <input type="url" id="official_external_registration_url" name="official_external_registration_url" class="wizard-input" value="<?= htmlspecialchars($wizard['official_external_registration_url'] ?? '') ?>" placeholder="https://...">
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
                        <div>
                            <label for="description_ar" class="wizard-label"><?= $isRtl ? 'الوصف التعريفي (عربي)' : 'Description (AR)' ?></label>
                            <textarea id="description_ar" name="description_ar" rows="3" class="wizard-input"><?= htmlspecialchars($wizard['description_ar'] ?? '') ?></textarea>
                        </div>
                        <div>
                            <label for="description_en" class="wizard-label"><?= $isRtl ? 'الوصف التعريفي (إنجليزي)' : 'Description (EN)' ?></label>
                            <textarea id="description_en" name="description_en" rows="3" class="wizard-input"><?= htmlspecialchars($wizard['description_en'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
                        <div>
                            <label for="history_ar" class="wizard-label"><?= $isRtl ? 'السجل التاريخي للباقة ومحطات التطوير (عربي)' : 'Historical Heritage & Evolution (AR)' ?></label>
                            <textarea id="history_ar" name="history_ar" rows="3" class="wizard-input" placeholder="<?= $isRtl ? 'محطات تطور هذه الباقة ومشاركتها في المواسم السابقة...' : 'Historical evolution across seasons...' ?>"><?= htmlspecialchars($wizard['history_ar'] ?? '') ?></textarea>
                        </div>
                        <div>
                            <label for="history_en" class="wizard-label"><?= $isRtl ? 'السجل التاريخي للباقة (إنجليزي - اختياري)' : 'Historical Heritage (EN)' ?></label>
                            <textarea id="history_en" name="history_en" rows="3" class="wizard-input"><?= htmlspecialchars($wizard['history_en'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <div style="display: flex; justify-content: flex-end;">
                        <button type="submit" class="admin-btn admin-btn-primary">
                            <?= icon('save', 'icon-xs') ?>
                            <span><?= $isRtl ? 'حفظ المعلومات الأساسية' : 'Save Basic Info' ?></span>
                        </button>
                    </div>
                </form>
            <?php else: ?>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem;">
                    <div style="background: var(--admin-bg-alt, #f8fafc); padding: 1rem; border-radius: 8px;">
                        <div style="font-size: 0.8rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;"><?= $isRtl ? 'اسم الحملة (عربي)' : 'Campaign Name (AR)' ?></div>
                        <div style="font-weight: 700; color: var(--admin-text-title);"><?= htmlspecialchars($wizard['campaign_name_ar'] ?? '—') ?></div>
                    </div>
                    <div style="background: var(--admin-bg-alt, #f8fafc); padding: 1rem; border-radius: 8px;">
                        <div style="font-size: 0.8rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;"><?= $isRtl ? 'اسم الحملة (إنجليزي)' : 'Campaign Name (EN)' ?></div>
                        <div style="font-weight: 700; color: var(--admin-text-title);"><?= htmlspecialchars($wizard['campaign_name_en'] ?? '—') ?></div>
                    </div>
                    <div style="background: var(--admin-bg-alt, #f8fafc); padding: 1rem; border-radius: 8px;">
                        <div style="font-size: 0.8rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;"><?= $isRtl ? 'موسم الحج' : 'Hajj Season' ?></div>
                        <div style="font-weight: 700; color: var(--admin-text-title);"><?= htmlspecialchars((string)($wizard['season_year'] ?? '—')) ?></div>
                    </div>
                    <div style="background: var(--admin-bg-alt, #f8fafc); padding: 1rem; border-radius: 8px;">
                        <div style="font-size: 0.8rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;"><?= $isRtl ? 'رقم تصريح الحج' : 'Permit Number' ?></div>
                        <div style="font-weight: 700; color: var(--admin-text-title);"><?= htmlspecialchars($wizard['permit_number'] ?? '—') ?></div>
                    </div>
                </div>
            <?php endif; ?>
        </section>

        <!-- 1B: Integrated Campaign Cover Image Manager -->
        <?php
        $coverItems = $mediaRepo->getEntityMedia('campaign', $campaignId, 'cover');
        $galleryItems = $mediaRepo->getEntityMedia('campaign', $campaignId, 'gallery');
        $stepBasicReturnUrl = 'website/representative/campaigns/edit.php?id=' . $campaignId . '&step=basic';
        ?>

        <?= renderMediaManager(
            'campaign',
            $campaignId,
            $campaignId,
            'cover',
            $coverItems,
            $canEdit,
            $actionUrl,
            $stepBasicReturnUrl,
            $isRtl ? 'صورة الغلاف الرئيسية للحملة (متطلب إلزامي)' : 'Campaign Primary Cover Image (Mandatory)',
            $isRtl ? 'صورة الغلاف هي الهوية البصرية الرئيسية للحملة في دليل الحج وبطاقات البحث والصفحة التعريفية. يلزم وجود صورة غلاف رئيسية واحدة قبل إرسال الحملة للاعتماد.' : 'The cover image serves as the main visual identity in the directory, search cards, and campaign profile. Exactly one primary cover is strictly required before submission.',
            true
        ) ?>

        <!-- 1C: Integrated Campaign Photo Gallery Manager -->
        <?= renderMediaManager(
            'campaign',
            $campaignId,
            $campaignId,
            'gallery',
            $galleryItems,
            $canEdit,
            $actionUrl,
            $stepBasicReturnUrl,
            $isRtl ? 'معرض صور الحملة العام' : 'Campaign Gallery Images',
            $isRtl ? 'أضف صورًا عامة للحملة لإبراز مميزاتها وأنشطتها.' : 'Add images for the campaign gallery to showcase features and activities.',
            false
        ) ?>

        <!-- Step Navigation Controls -->
        <div class="wizard-actions" style="margin-top: 2rem;">
            <div></div>
            <a href="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=accommodation') ?>" class="admin-btn admin-btn-primary">
                <span><?= $isRtl ? 'التالي: السكن والإقامة' : 'Next: Accommodation' ?></span>
                <?= icon('arrow-right', 'icon-xs') ?>
            </a>
        </div>
    <?php endif; ?>

    <!-- STEP 2: ACCOMMODATION & ACCOMMODATION MEDIA -->
    <?php if ($currentStepKey === 'accommodation'): ?>
        <section class="admin-card" style="padding: 1.75rem; border-radius: 14px; margin-bottom: 1.5rem;">
            <div style="border-bottom: 1px solid var(--admin-border-subtle); padding-bottom: 1rem; margin-bottom: 1.5rem;">
                <h2 style="font-size: 1.15rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 0.25rem;">
                    <?= $isRtl ? 'الخطوة 2: السكن والإقامة بمكة المكرمة والمشاعر المقدسة' : 'Step 2: Accommodation in Makkah & Holy Sites' ?>
                </h2>
                <p style="color: var(--admin-text-muted); font-size: 0.85rem; margin: 0;">
                    <?= $isRtl 
                        ? 'أضف مواقع السكن المعتمدة لحملتك وصور كل موقع مباشرة في خطوة واحدة.' 
                        : 'Add approved accommodation locations and select photos directly in one step.' ?>
                </p>
            </div>

            <!-- Existing Accommodation List with Preserved Embedded Media Managers -->
            <?php if (!empty($wizard['housing'])): ?>
                <div style="display: flex; flex-direction: column; gap: 1.5rem; margin-bottom: 2rem;">
                    <?php foreach ($wizard['housing'] as $h): ?>
                        <div class="admin-card" style="padding: 1.5rem; border: 1px solid var(--admin-border-subtle); border-radius: 12px; background: var(--admin-bg-surface-elevated, #fff);">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem; flex-wrap: wrap; gap: 0.75rem;">
                                <div>
                                    <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                                        <span class="admin-badge" style="background: var(--admin-gold-subtle); color: var(--admin-gold-dark); font-weight: 700;">
                                            <?= htmlspecialchars($isRtl ? ($h['location_name_ar'] ?? $h['location_code']) : ($h['location_name_en'] ?? $h['location_code'])) ?>
                                        </span>
                                        <h3 style="font-size: 1.1rem; font-weight: 800; margin: 0; color: var(--admin-text-title);">
                                            <?= htmlspecialchars($h['accommodation_name']) ?>
                                        </h3>
                                    </div>
                                    <div style="font-size: 0.85rem; color: var(--admin-text-muted); display: flex; gap: 1rem; flex-wrap: wrap;">
                                        <span><?= $isRtl ? 'النوع:' : 'Type:' ?> <strong><?= htmlspecialchars($h['accommodation_type']) ?></strong></span>
                                        <?php if (!empty($h['room_type'])): ?>
                                            <span><?= $isRtl ? 'الغرفة:' : 'Room:' ?> <strong><?= htmlspecialchars($h['room_type']) ?></strong></span>
                                        <?php endif; ?>
                                        <?php if (!empty($h['room_capacity'])): ?>
                                            <span><?= $isRtl ? 'السعة:' : 'Capacity:' ?> <strong><?= (int)$h['room_capacity'] ?> <?= $isRtl ? 'حجاج' : 'pilgrims' ?></strong></span>
                                        <?php endif; ?>
                                        <?php if (!empty($h['distance_from_relevant_site'])): ?>
                                            <span><?= $isRtl ? 'المسافة:' : 'Distance:' ?> <strong><?= htmlspecialchars($h['distance_from_relevant_site']) ?></strong></span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <?php if ($canEdit): ?>
                                    <form method="POST" action="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=accommodation') ?>" onsubmit="return confirm('<?= $isRtl ? 'هل أنت متأكد من رغبتك في حذف هذا السكن وكافة صوره؟' : 'Are you sure you want to delete this housing item and all its photos?' ?>');" style="display: inline;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_housing">
                                        <input type="hidden" name="housing_id" value="<?= (int)$h['id'] ?>">
                                        <button type="submit" class="admin-btn admin-btn-xs" style="background: rgba(220, 38, 38, 0.1); color: #dc2626; border: 1px solid rgba(220, 38, 38, 0.3);">
                                            <?= icon('trash', 'icon-xs') ?>
                                            <span><?= $isRtl ? 'حذف المقر' : 'Delete Housing' ?></span>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>

                            <!-- Preserved Media Manager for Saved Record -->
                            <?php
                            $hMedia = $mediaRepo->getEntityMedia('campaign_housing', (int)$h['id'], 'housing');
                            $stepHousingReturnUrl = 'website/representative/campaigns/edit.php?id=' . $campaignId . '&step=accommodation';
                            ?>
                            <?= renderMediaManager(
                                'campaign_housing',
                                (int)$h['id'],
                                $campaignId,
                                'housing',
                                $hMedia,
                                $canEdit,
                                $actionUrl,
                                $stepHousingReturnUrl,
                                ($isRtl ? 'صور السكن: ' : 'Accommodation Images: ') . $h['accommodation_name'],
                                $isRtl ? 'صور هذا المقر (الغرف، المرافق، الإطلالة).' : 'Images for this accommodation facility.',
                                false
                            ) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div style="background: var(--admin-bg-muted); padding: 1.5rem; text-align: center; border-radius: 8px; margin-bottom: 2rem;">
                    <p style="margin: 0; color: var(--admin-text-muted); font-size: 0.9rem;">
                        <?= $isRtl ? 'لم يتم إضافة أي مقر سكن لهذه الحملة حتى الآن.' : 'No accommodation has been added to this campaign yet.' ?>
                    </p>
                </div>
            <?php endif; ?>

            <!-- Add Housing Form (Fields + Accommodation Images in ONE action) -->
            <?php if ($canEdit): ?>
                <div style="background: var(--admin-bg-surface-elevated); padding: 1.5rem; border-radius: 10px; border: 1px solid var(--admin-border-subtle);">
                    <h3 style="font-size: 1rem; font-weight: 700; color: var(--admin-text-title); margin: 0 0 1rem;">
                        <?= $isRtl ? 'إضافة مقر سكن جديد مع الصور' : 'Add New Accommodation with Images' ?>
                    </h3>
                    <form method="POST" action="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=accommodation') ?>" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add_housing">

                        <div class="wizard-form-grid">
                            <div>
                                <label for="housing_location_id" class="wizard-label">
                                    <?= $isRtl ? 'الموقع' : 'Location' ?> <span class="required-mark">*</span>
                                </label>
                                <select id="housing_location_id" name="housing_location_id" class="wizard-select" required>
                                    <option value=""><?= $isRtl ? '-- اختر الموقع --' : '-- Select Location --' ?></option>
                                    <?php foreach ($housingLocations as $loc): ?>
                                        <option value="<?= (int)$loc['id'] ?>">
                                            <?= htmlspecialchars($isRtl ? $loc['name_ar'] : $loc['name_en']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div>
                                <label for="accommodation_name" class="wizard-label">
                                    <?= $isRtl ? 'اسم الفندق أو المخيم' : 'Accommodation Name' ?> <span class="required-mark">*</span>
                                </label>
                                <input type="text" id="accommodation_name" name="accommodation_name" class="wizard-input" required placeholder="<?= $isRtl ? 'مثال: فندق أبراج الساعة أو مخيم منى المطور' : 'e.g. Clock Towers Hotel' ?>">
                            </div>

                            <div>
                                <label for="accommodation_type" class="wizard-label">
                                    <?= $isRtl ? 'نوع السكن' : 'Accommodation Type' ?>
                                </label>
                                <select id="accommodation_type" name="accommodation_type" class="wizard-select">
                                    <option value="hotel"><?= $isRtl ? 'فندق' : 'Hotel' ?></option>
                                    <option value="building"><?= $isRtl ? 'عمارة سكنية مرخصة' : 'Licensed Residential Building' ?></option>
                                    <option value="tent_camp"><?= $isRtl ? 'مخيم مشاعر مطور' : 'Holy Sites Developed Tent' ?></option>
                                    <option value="hospitality_tower"><?= $isRtl ? 'أبراج ضيافة' : 'Hospitality Towers' ?></option>
                                    <option value="other"><?= $isRtl ? 'أخرى' : 'Other' ?></option>
                                </select>
                            </div>

                            <div>
                                <label for="room_type" class="wizard-label">
                                    <?= $isRtl ? 'نوع الغرفة' : 'Room Type' ?>
                                </label>
                                <input type="text" id="room_type" name="room_type" class="wizard-input" placeholder="<?= $isRtl ? 'مثال: ثنائية، ثلاثية، رباعية' : 'e.g. Double, Triple, Quad' ?>">
                            </div>

                            <div>
                                <label for="room_capacity" class="wizard-label">
                                    <?= $isRtl ? 'السعة الاستيعابية (حجاج)' : 'Capacity (Pilgrims)' ?>
                                </label>
                                <input type="number" id="room_capacity" name="room_capacity" min="1" class="wizard-input" placeholder="4">
                            </div>

                            <div>
                                <label for="distance_from_relevant_site" class="wizard-label">
                                    <?= $isRtl ? 'المسافة عن الحرم / الجمرات' : 'Distance from Haram / Jamarat' ?>
                                </label>
                                <input type="text" id="distance_from_relevant_site" name="distance_from_relevant_site" class="wizard-input" placeholder="<?= $isRtl ? 'مثال: 500 متر' : 'e.g. 500m' ?>">
                            </div>

                            <!-- In-Place Multi-Image Selector -->
                            <div style="grid-column: 1 / -1; margin-top: 0.5rem; padding-top: 1rem; border-top: 1px dashed var(--admin-border-subtle);">
                                <label for="accommodation_images" class="wizard-label">
                                    <?= $isRtl ? 'صور السكن (يمكن اختيار عدة صور)' : 'Accommodation Images (Multiple files allowed)' ?>
                                </label>
                                <input type="file" id="accommodation_images" name="accommodation_images[]" multiple accept=".jpg,.jpeg,.png,.webp" class="wizard-input" style="padding-top: 0.65rem;">
                                <span style="font-size: 0.78rem; color: var(--admin-text-muted); display: block; margin-top: 0.25rem;">
                                    <?= $isRtl ? 'الامتدادات المسموحة: JPG, PNG, WEBP (الحد الأقصى لكل صورة: 5 ميجابايت)' : 'Allowed formats: JPG, PNG, WEBP (Max 5MB each)' ?>
                                </span>
                            </div>
                        </div>

                        <div style="margin-top: 1.25rem; display: flex; justify-content: flex-end;">
                            <button type="submit" class="admin-btn admin-btn-primary">
                                <?= icon('plus', 'icon-xs') ?>
                                <span><?= $isRtl ? 'إضافة السكن' : 'Add Accommodation' ?></span>
                            </button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>

            <!-- Navigation Controls -->
            <div class="wizard-actions">
                <a href="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=basic') ?>" class="admin-btn admin-btn-outline">
                    <?= icon('arrow-left', 'icon-xs') ?>
                    <span><?= $isRtl ? 'السابق: المعلومات الأساسية' : 'Previous: Basic Information' ?></span>
                </a>
                <a href="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=transportation') ?>" class="admin-btn admin-btn-primary">
                    <span><?= $isRtl ? 'التالي: النقل والتنقل' : 'Next: Transportation' ?></span>
                    <?= icon('arrow-right', 'icon-xs') ?>
                </a>
            </div>
        </section>
    <?php endif; ?>

    <!-- STEP 3: TRANSPORTATION & TRANSPORTATION MEDIA -->
    <?php if ($currentStepKey === 'transportation'): ?>
        <section class="admin-card" style="padding: 1.75rem; border-radius: 14px; margin-bottom: 1.5rem;">
            <div style="border-bottom: 1px solid var(--admin-border-subtle); padding-bottom: 1rem; margin-bottom: 1.5rem;">
                <h2 style="font-size: 1.15rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 0.25rem;">
                    <?= $isRtl ? 'الخطوة 3: النقل والتنقل' : 'Step 3: Transportation' ?>
                </h2>
                <p style="color: var(--admin-text-muted); font-size: 0.85rem; margin: 0;">
                    <?= $isRtl 
                        ? 'حدد وسائل النقل وخطوط السير المعتمدة وأرفق صورها مباشرة في خطوة واحدة.' 
                        : 'Specify transportation modes and routes, and select images directly in one step.' ?>
                </p>
            </div>

            <!-- Existing Transportation List with Preserved Embedded Media Managers -->
            <?php if (!empty($wizard['transportation'])): ?>
                <div style="display: flex; flex-direction: column; gap: 1.5rem; margin-bottom: 2rem;">
                    <?php foreach ($wizard['transportation'] as $t): ?>
                        <div class="admin-card" style="padding: 1.5rem; border: 1px solid var(--admin-border-subtle); border-radius: 12px; background: var(--admin-bg-surface-elevated, #fff);">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem; flex-wrap: wrap; gap: 0.75rem;">
                                <div>
                                    <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                                        <span class="admin-badge" style="background: var(--admin-bg-badge); color: var(--admin-text-main); font-weight: 700;">
                                            <?= htmlspecialchars($isRtl ? ($t['mode_name_ar'] ?? $t['mode_code']) : ($t['mode_name_en'] ?? $t['mode_code'])) ?>
                                        </span>
                                        <h3 style="font-size: 1.05rem; font-weight: 800; margin: 0; color: var(--admin-text-title);">
                                            <?= htmlspecialchars($t['origin']) ?> ← <?= htmlspecialchars($t['destination']) ?>
                                        </h3>
                                    </div>
                                    <div style="font-size: 0.85rem; color: var(--admin-text-muted); display: flex; gap: 1rem; flex-wrap: wrap;">
                                        <span><?= $isRtl ? 'نوع المسار:' : 'Route:' ?> <strong><?= htmlspecialchars($t['route_type']) ?></strong></span>
                                        <?php if (!empty($t['provider_name'])): ?>
                                            <span><?= $isRtl ? 'الناقل:' : 'Operator:' ?> <strong><?= htmlspecialchars($t['provider_name']) ?></strong></span>
                                        <?php endif; ?>
                                        <span class="admin-badge <?= $t['included_in_price'] ? 'status-approved' : 'status-draft' ?>">
                                            <?= $t['included_in_price'] ? ($isRtl ? 'مشمول بالسعر' : 'Included') : ($isRtl ? 'برسوم إضافية' : 'Extra Cost') ?>
                                        </span>
                                    </div>
                                </div>

                                <?php if ($canEdit): ?>
                                    <form method="POST" action="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=transportation') ?>" onsubmit="return confirm('<?= $isRtl ? 'هل أنت متأكد من رغبتك في حذف هذا المسار وكافة صوره؟' : 'Are you sure you want to delete this route and all its photos?' ?>');" style="display: inline;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_transportation">
                                        <input type="hidden" name="transportation_id" value="<?= (int)$t['id'] ?>">
                                        <button type="submit" class="admin-btn admin-btn-xs" style="background: rgba(220, 38, 38, 0.1); color: #dc2626; border: 1px solid rgba(220, 38, 38, 0.3);">
                                            <?= icon('trash', 'icon-xs') ?>
                                            <span><?= $isRtl ? 'حذف المسار' : 'Delete Route' ?></span>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>

                            <!-- Preserved Media Manager for Saved Transportation -->
                            <?php
                            $tMedia = $mediaRepo->getEntityMedia('campaign_transportation', (int)$t['id'], 'transportation');
                            $stepTransReturnUrl = 'website/representative/campaigns/edit.php?id=' . $campaignId . '&step=transportation';
                            ?>
                            <?= renderMediaManager(
                                'campaign_transportation',
                                (int)$t['id'],
                                $campaignId,
                                'transportation',
                                $tMedia,
                                $canEdit,
                                $actionUrl,
                                $stepTransReturnUrl,
                                ($isRtl ? 'صور وسيلة النقل: ' : 'Transportation Images: ') . ($t['mode_name_ar'] ?? $t['mode_code']) . ' (' . $t['origin'] . ' - ' . $t['destination'] . ')',
                                $isRtl ? 'صور وسيلة النقل وخط السير.' : 'Images of vehicles and transport amenities.',
                                false
                            ) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div style="background: var(--admin-bg-muted); padding: 1.5rem; text-align: center; border-radius: 8px; margin-bottom: 2rem;">
                    <p style="margin: 0; color: var(--admin-text-muted); font-size: 0.9rem;">
                        <?= $isRtl ? 'لم يتم إضافة أي وسائل نقل لهذه الحملة حتى الآن.' : 'No transportation modes added yet.' ?>
                    </p>
                </div>
            <?php endif; ?>

            <!-- Add Transportation Form (Fields + Transportation Images in ONE action) -->
            <?php if ($canEdit): ?>
                <div style="background: var(--admin-bg-surface-elevated); padding: 1.5rem; border-radius: 10px; border: 1px solid var(--admin-border-subtle);">
                    <h3 style="font-size: 1rem; font-weight: 700; color: var(--admin-text-title); margin: 0 0 1rem;">
                        <?= $isRtl ? 'إضافة وسيلة نقل أو مسار جديد مع الصور' : 'Add Transportation Route with Images' ?>
                    </h3>
                    <form method="POST" action="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=transportation') ?>" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add_transportation">

                        <div class="wizard-form-grid">
                            <div>
                                <label for="transport_mode_id" class="wizard-label">
                                    <?= $isRtl ? 'وسيلة النقل' : 'Transport Mode' ?> <span class="required-mark">*</span>
                                </label>
                                <select id="transport_mode_id" name="transport_mode_id" class="wizard-select" required>
                                    <option value=""><?= $isRtl ? '-- اختر وسيلة النقل --' : '-- Select Mode --' ?></option>
                                    <?php foreach ($transportModes as $m): ?>
                                        <option value="<?= (int)$m['id'] ?>">
                                            <?= htmlspecialchars($isRtl ? $m['name_ar'] : $m['name_en']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div>
                                <label for="route_type" class="wizard-label">
                                    <?= $isRtl ? 'نوع المسار' : 'Route Type' ?>
                                </label>
                                <select id="route_type" name="route_type" class="wizard-select">
                                    <option value="city_to_makkah"><?= $isRtl ? 'من مدينة الانطلاق إلى مكة المكرمة' : 'City to Makkah' ?></option>
                                    <option value="holy_sites_corridor"><?= $isRtl ? 'تنقلات المشاعر المقدسة (منى / عرفات / مزدلفة)' : 'Holy Sites Corridor' ?></option>
                                    <option value="internal_shuttle"><?= $isRtl ? 'ترددي داخلي (فندق إلى الحرم)' : 'Internal Shuttle (Hotel to Haram)' ?></option>
                                    <option value="other"><?= $isRtl ? 'أخرى' : 'Other' ?></option>
                                </select>
                            </div>

                            <div>
                                <label for="origin" class="wizard-label">
                                    <?= $isRtl ? 'نقطة الانطلاق (المدينة / الموقع)' : 'Origin' ?> <span class="required-mark">*</span>
                                </label>
                                <input type="text" id="origin" name="origin" class="wizard-input" required placeholder="<?= $isRtl ? 'مثال: الرياض أو جدة أو فندق مكة' : 'e.g. Riyadh or Jeddah' ?>">
                            </div>

                            <div>
                                <label for="destination" class="wizard-label">
                                    <?= $isRtl ? 'نقطة الوصول' : 'Destination' ?> <span class="required-mark">*</span>
                                </label>
                                <input type="text" id="destination" name="destination" class="wizard-input" required placeholder="<?= $isRtl ? 'مثال: مكة المكرمة أو مخيم منى' : 'e.g. Makkah or Mina Camp' ?>">
                            </div>

                            <div>
                                <label for="provider_name" class="wizard-label">
                                    <?= $isRtl ? 'الجهة الناقلة / الشركة المشغلة' : 'Transport Operator' ?>
                                </label>
                                <input type="text" id="provider_name" name="provider_name" class="wizard-input" placeholder="<?= $isRtl ? 'مثال: قطار الحرمين أو شركة حافلات' : 'e.g. Haramain Railway' ?>">
                            </div>

                            <div style="display: flex; align-items: center; gap: 0.5rem; margin-top: 1.75rem;">
                                <input type="checkbox" id="included_in_price" name="included_in_price" value="1" checked style="width: 18px; height: 18px; accent-color: var(--admin-emerald);">
                                <label for="included_in_price" style="font-size: 0.9rem; font-weight: 700; color: var(--admin-text-title); cursor: pointer;">
                                    <?= $isRtl ? 'مشمول في سعر الحملة المعلن' : 'Included in declared campaign price' ?>
                                </label>
                            </div>

                            <!-- In-Place Multi-Image Selector -->
                            <div style="grid-column: 1 / -1; margin-top: 0.5rem; padding-top: 1rem; border-top: 1px dashed var(--admin-border-subtle);">
                                <label for="transportation_images" class="wizard-label">
                                    <?= $isRtl ? 'صور وسيلة النقل (يمكن اختيار عدة صور)' : 'Transportation Images (Multiple files allowed)' ?>
                                </label>
                                <input type="file" id="transportation_images" name="transportation_images[]" multiple accept=".jpg,.jpeg,.png,.webp" class="wizard-input" style="padding-top: 0.65rem;">
                                <span style="font-size: 0.78rem; color: var(--admin-text-muted); display: block; margin-top: 0.25rem;">
                                    <?= $isRtl ? 'الامتدادات المسموحة: JPG, PNG, WEBP (الحد الأقصى لكل صورة: 5 ميجابايت)' : 'Allowed formats: JPG, PNG, WEBP (Max 5MB each)' ?>
                                </span>
                            </div>
                        </div>

                        <div style="margin-top: 1.25rem; display: flex; justify-content: flex-end;">
                            <button type="submit" class="admin-btn admin-btn-primary">
                                <?= icon('plus', 'icon-xs') ?>
                                <span><?= $isRtl ? 'إضافة وسيلة النقل' : 'Add Transportation' ?></span>
                            </button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>

            <div class="wizard-actions">
                <a href="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=accommodation') ?>" class="admin-btn admin-btn-outline">
                    <?= icon('arrow-left', 'icon-xs') ?>
                    <span><?= $isRtl ? 'السابق: السكن' : 'Previous: Accommodation' ?></span>
                </a>
                <a href="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=meals') ?>" class="admin-btn admin-btn-primary">
                    <span><?= $isRtl ? 'التالي: الوجبات والإعاشة' : 'Next: Meals' ?></span>
                    <?= icon('arrow-right', 'icon-xs') ?>
                </a>
            </div>
        </section>
    <?php endif; ?>

    <!-- STEP 4: MEALS & MEAL MEDIA -->
    <?php if ($currentStepKey === 'meals'): ?>
        <section class="admin-card" style="padding: 1.75rem; border-radius: 14px; margin-bottom: 1.5rem;">
            <div style="border-bottom: 1px solid var(--admin-border-subtle); padding-bottom: 1rem; margin-bottom: 1.5rem;">
                <h2 style="font-size: 1.15rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 0.25rem;">
                    <?= $isRtl ? 'الخطوة 4: الوجبات والإعاشة' : 'Step 4: Meals & Catering' ?>
                </h2>
                <p style="color: var(--admin-text-muted); font-size: 0.85rem; margin: 0;">
                    <?= $isRtl 
                        ? 'وضح خدمات التغذية والإعاشة وأرفق صورها مباشرة في خطوة واحدة.' 
                        : 'Specify catering services and select images directly in one step.' ?>
                </p>
            </div>

            <!-- Existing Meals List with Preserved Embedded Media Managers -->
            <?php if (!empty($wizard['meals'])): ?>
                <div style="display: flex; flex-direction: column; gap: 1.5rem; margin-bottom: 2rem;">
                    <?php foreach ($wizard['meals'] as $m): ?>
                        <div class="admin-card" style="padding: 1.5rem; border: 1px solid var(--admin-border-subtle); border-radius: 12px; background: var(--admin-bg-surface-elevated, #fff);">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem; flex-wrap: wrap; gap: 0.75rem;">
                                <div>
                                    <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                                        <span class="admin-badge" style="background: var(--admin-bg-badge); color: var(--admin-text-main); font-weight: 700;">
                                            <?= htmlspecialchars($isRtl ? ($m['type_name_ar'] ?? $m['type_code']) : ($m['type_name_en'] ?? $m['type_code'])) ?>
                                        </span>
                                        <h3 style="font-size: 1.05rem; font-weight: 800; margin: 0; color: var(--admin-text-title);">
                                            <?= htmlspecialchars($m['meal_name_ar']) ?>
                                        </h3>
                                    </div>
                                    <div style="font-size: 0.85rem; color: var(--admin-text-muted); display: flex; gap: 1rem; flex-wrap: wrap;">
                                        <span><?= $isRtl ? 'طريقة التقديم:' : 'Category:' ?> <strong><?= htmlspecialchars($m['meal_category']) ?></strong></span>
                                        <?php if (!empty($m['serving_time'])): ?>
                                            <span><?= $isRtl ? 'الوقت:' : 'Time:' ?> <strong><?= htmlspecialchars($m['serving_time']) ?></strong></span>
                                        <?php endif; ?>
                                        <span class="admin-badge <?= $m['included_in_price'] ? 'status-approved' : 'status-draft' ?>">
                                            <?= $m['included_in_price'] ? ($isRtl ? 'مشمول' : 'Included') : ($isRtl ? 'إضافي' : 'Extra') ?>
                                        </span>
                                    </div>
                                </div>

                                <?php if ($canEdit): ?>
                                    <form method="POST" action="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=meals') ?>" onsubmit="return confirm('<?= $isRtl ? 'هل أنت متأكد من رغبتك في حذف هذه الوجبة وكافة صورها؟' : 'Are you sure you want to delete this meal and all its photos?' ?>');" style="display: inline;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_meal">
                                        <input type="hidden" name="meal_id" value="<?= (int)$m['id'] ?>">
                                        <button type="submit" class="admin-btn admin-btn-xs" style="background: rgba(220, 38, 38, 0.1); color: #dc2626; border: 1px solid rgba(220, 38, 38, 0.3);">
                                            <?= icon('trash', 'icon-xs') ?>
                                            <span><?= $isRtl ? 'حذف الوجبة' : 'Delete Meal' ?></span>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>

                            <!-- Preserved Media Manager for Saved Meal -->
                            <?php
                            $mMedia = $mediaRepo->getEntityMedia('campaign_meal', (int)$m['id'], 'meal');
                            $stepMealReturnUrl = 'website/representative/campaigns/edit.php?id=' . $campaignId . '&step=meals';
                            ?>
                            <?= renderMediaManager(
                                'campaign_meal',
                                (int)$m['id'],
                                $campaignId,
                                'meal',
                                $mMedia,
                                $canEdit,
                                $actionUrl,
                                $stepMealReturnUrl,
                                ($isRtl ? 'صور الوجبة: ' : 'Meal Images: ') . $m['meal_name_ar'],
                                $isRtl ? 'صور وجبات وإعاشة الحملة.' : 'Images of catering and meals.',
                                false
                            ) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div style="background: var(--admin-bg-muted); padding: 1.5rem; text-align: center; border-radius: 8px; margin-bottom: 2rem;">
                    <p style="margin: 0; color: var(--admin-text-muted); font-size: 0.9rem;">
                        <?= $isRtl ? 'لم يتم إضافة أي وجبات لهذه الحملة حتى الآن.' : 'No meals added yet.' ?>
                    </p>
                </div>
            <?php endif; ?>

            <!-- Add Meal Form (Fields + Meal Images in ONE action) -->
            <?php if ($canEdit): ?>
                <div style="background: var(--admin-bg-surface-elevated); padding: 1.5rem; border-radius: 10px; border: 1px solid var(--admin-border-subtle);">
                    <h3 style="font-size: 1rem; font-weight: 700; color: var(--admin-text-title); margin: 0 0 1rem;">
                        <?= $isRtl ? 'إضافة وجبة أو خدمة إعاشة مع الصور' : 'Add Meal / Catering with Images' ?>
                    </h3>
                    <form method="POST" action="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=meals') ?>" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add_meal">

                        <div class="wizard-form-grid">
                            <div>
                                <label for="meal_type_id" class="wizard-label">
                                    <?= $isRtl ? 'نوع الوجبة' : 'Meal Type' ?> <span class="required-mark">*</span>
                                </label>
                                <select id="meal_type_id" name="meal_type_id" class="wizard-select" required>
                                    <option value=""><?= $isRtl ? '-- اختر نوع الوجبة --' : '-- Select Meal Type --' ?></option>
                                    <?php foreach ($mealTypes as $mt): ?>
                                        <option value="<?= (int)$mt['id'] ?>">
                                            <?= htmlspecialchars($isRtl ? $mt['name_ar'] : $mt['name_en']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div>
                                <label for="meal_name_ar" class="wizard-label">
                                    <?= $isRtl ? 'مسمى الوجبة / الباقة' : 'Meal Name / Package' ?> <span class="required-mark">*</span>
                                </label>
                                <input type="text" id="meal_name_ar" name="meal_name_ar" class="wizard-input" required placeholder="<?= $isRtl ? 'مثال: بوفيه مفتوح ساخن يوم عرفة وأيام التشريق' : 'e.g. Hot buffet during Tashreeq' ?>">
                            </div>

                            <div>
                                <label for="meal_category" class="wizard-label">
                                    <?= $isRtl ? 'طريقة التقديم' : 'Presentation Category' ?>
                                </label>
                                <select id="meal_category" name="meal_category" class="wizard-select">
                                    <option value="fresh_buffet"><?= $isRtl ? 'بوفيه مفتوح طازج' : 'Fresh Buffet' ?></option>
                                    <option value="packaged"><?= $isRtl ? 'وجبة مغلفة ومعقمة' : 'Packaged Meal' ?></option>
                                    <option value="snack_box"><?= $isRtl ? 'صندوق وجبات خفيفة ومشروبات' : 'Snack Box' ?></option>
                                    <option value="other"><?= $isRtl ? 'أخرى' : 'Other' ?></option>
                                </select>
                            </div>

                            <div>
                                <label for="serving_time" class="wizard-label">
                                    <?= $isRtl ? 'وقت ومكان التقديم' : 'Serving Time & Location' ?>
                                </label>
                                <input type="text" id="serving_time" name="serving_time" class="wizard-input" placeholder="<?= $isRtl ? 'مثال: مخيم منى - الساعة 1:00 ظهراً' : 'e.g. Mina Camp - 1:00 PM' ?>">
                            </div>

                            <!-- In-Place Multi-Image Selector -->
                            <div style="grid-column: 1 / -1; margin-top: 0.5rem; padding-top: 1rem; border-top: 1px dashed var(--admin-border-subtle);">
                                <label for="meal_images" class="wizard-label">
                                    <?= $isRtl ? 'صور الوجبة (يمكن اختيار عدة صور)' : 'Meal Images (Multiple files allowed)' ?>
                                </label>
                                <input type="file" id="meal_images" name="meal_images[]" multiple accept=".jpg,.jpeg,.png,.webp" class="wizard-input" style="padding-top: 0.65rem;">
                                <span style="font-size: 0.78rem; color: var(--admin-text-muted); display: block; margin-top: 0.25rem;">
                                    <?= $isRtl ? 'الامتدادات المسموحة: JPG, PNG, WEBP (الحد الأقصى لكل صورة: 5 ميجابايت)' : 'Allowed formats: JPG, PNG, WEBP (Max 5MB each)' ?>
                                </span>
                            </div>
                        </div>

                        <div style="margin-top: 1.25rem; display: flex; justify-content: flex-end;">
                            <button type="submit" class="admin-btn admin-btn-primary">
                                <?= icon('plus', 'icon-xs') ?>
                                <span><?= $isRtl ? 'إضافة الوجبة' : 'Add Meal' ?></span>
                            </button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>

            <div class="wizard-actions">
                <a href="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=transportation') ?>" class="admin-btn admin-btn-outline">
                    <?= icon('arrow-left', 'icon-xs') ?>
                    <span><?= $isRtl ? 'السابق: النقل' : 'Previous: Transportation' ?></span>
                </a>
                <a href="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=services') ?>" class="admin-btn admin-btn-primary">
                    <span><?= $isRtl ? 'التالي: الخدمات الإضافية' : 'Next: Additional Services' ?></span>
                    <?= icon('arrow-right', 'icon-xs') ?>
                </a>
            </div>
        </section>
    <?php endif; ?>

    <!-- STEP 5: ADDITIONAL SERVICES & SERVICE MEDIA -->
    <?php if ($currentStepKey === 'services'): ?>
        <section class="admin-card" style="padding: 1.75rem; border-radius: 14px; margin-bottom: 1.5rem;">
            <div style="border-bottom: 1px solid var(--admin-border-subtle); padding-bottom: 1rem; margin-bottom: 1.5rem;">
                <h2 style="font-size: 1.15rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 0.25rem;">
                    <?= $isRtl ? 'الخطوة 5: الخدمات الإضافية والمميزات' : 'Step 5: Additional Services & Amenities' ?>
                </h2>
                <p style="color: var(--admin-text-muted); font-size: 0.85rem; margin: 0;">
                    <?= $isRtl 
                        ? 'أضف الخدمات المتاحة لحملتك مع صورها مباشرة في خطوة واحدة، أو حددها من القائمة.' 
                        : 'Add services with images directly in one step, or select them from the catalog.' ?>
                </p>
            </div>

            <!-- Existing Attached Services with Preserved Embedded Media Managers -->
            <?php if (!empty($wizard['services'])): ?>
                <div style="margin-bottom: 2rem;">
                    <h3 style="font-size: 1rem; font-weight: 700; color: var(--admin-text-title); margin: 0 0 1rem;">
                        <?= $isRtl ? 'الخدمات المرتبطة بالحملة وصورها' : 'Attached Campaign Services & Images' ?>
                    </h3>
                    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                        <?php foreach ($wizard['services'] as $srvItem): ?>
                            <?php
                            $srvMedia = $mediaRepo->getEntityMedia('campaign_service', (int)$srvItem['id'], 'service');
                            $stepServiceReturnUrl = 'website/representative/campaigns/edit.php?id=' . $campaignId . '&step=services';
                            $srvName = $isRtl ? ($srvItem['service_name_ar'] ?? 'خدمة') : ($srvItem['service_name_en'] ?? 'Service');
                            ?>
                            <div class="admin-card" style="padding: 1.5rem; border: 1px solid var(--admin-border-subtle); border-radius: 12px; background: var(--admin-bg-surface-elevated, #fff);">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem; flex-wrap: wrap; gap: 0.75rem;">
                                    <div>
                                        <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                                            <span class="admin-badge" style="background: var(--admin-emerald-subtle, rgba(24, 71, 52, 0.1)); color: var(--admin-emerald); font-weight: 700;">
                                                <?= htmlspecialchars($srvItem['category'] ?? '') ?>
                                            </span>
                                            <h3 style="font-size: 1.05rem; font-weight: 800; margin: 0; color: var(--admin-text-title);">
                                                <?= htmlspecialchars($srvName) ?>
                                            </h3>
                                        </div>
                                        <?php if (!empty($srvItem['details_ar'])): ?>
                                            <p style="font-size: 0.85rem; color: var(--admin-text-muted); margin: 0.25rem 0 0;">
                                                <?= htmlspecialchars($srvItem['details_ar']) ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>

                                    <?php if ($canEdit): ?>
                                        <form method="POST" action="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=services') ?>" onsubmit="return confirm('<?= $isRtl ? 'هل أنت متأكد من حذف هذه الخدمة وكافة صورها؟' : 'Are you sure you want to delete this service and all its images?' ?>');" style="display: inline;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete_service">
                                            <input type="hidden" name="service_link_id" value="<?= (int)$srvItem['id'] ?>">
                                            <button type="submit" class="admin-btn admin-btn-xs" style="background: rgba(220, 38, 38, 0.1); color: #dc2626; border: 1px solid rgba(220, 38, 38, 0.3);">
                                                <?= icon('trash', 'icon-xs') ?>
                                                <span><?= $isRtl ? 'حذف الخدمة' : 'Delete Service' ?></span>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>

                                <!-- Preserved Media Manager for Attached Campaign Service -->
                                <?= renderMediaManager(
                                    'campaign_service',
                                    (int)$srvItem['id'],
                                    $campaignId,
                                    'service',
                                    $srvMedia,
                                    $canEdit,
                                    $actionUrl,
                                    $stepServiceReturnUrl,
                                    ($isRtl ? 'صور الخدمة: ' : 'Service Images: ') . $srvName,
                                    $isRtl ? 'صور توضيحية لهذه الخدمة الإضافية.' : 'Images illustrating this additional service.',
                                    false
                                ) ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php else: ?>
                <div style="background: var(--admin-bg-muted); padding: 1.5rem; text-align: center; border-radius: 8px; margin-bottom: 2rem;">
                    <p style="margin: 0; color: var(--admin-text-muted); font-size: 0.9rem;">
                        <?= $isRtl ? 'لم يتم إضافة أي خدمات إضافية لهذه الحملة حتى الآن.' : 'No additional services linked to this campaign yet.' ?>
                    </p>
                </div>
            <?php endif; ?>

            <!-- Add Service Form (Single Submit: Select Service + Details + Service Images) -->
            <?php if ($canEdit): ?>
                <div style="background: var(--admin-bg-surface-elevated); padding: 1.5rem; border-radius: 10px; border: 1px solid var(--admin-border-subtle); margin-bottom: 2rem;">
                    <h3 style="font-size: 1rem; font-weight: 700; color: var(--admin-text-title); margin: 0 0 1rem;">
                        <?= $isRtl ? 'إضافة خدمة إضافية مع الصور' : 'Add Service with Images' ?>
                    </h3>
                    <form method="POST" action="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=services') ?>" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add_service">

                        <div class="wizard-form-grid">
                            <div>
                                <label for="service_id" class="wizard-label">
                                    <?= $isRtl ? 'الخدمة الإضافية' : 'Platform Service' ?> <span class="required-mark">*</span>
                                </label>
                                <select id="service_id" name="service_id" class="wizard-select" required>
                                    <option value=""><?= $isRtl ? '-- اختر الخدمة --' : '-- Select Service --' ?></option>
                                    <?php foreach ($allServices as $srv): ?>
                                        <option value="<?= (int)$srv['id'] ?>">
                                            <?= htmlspecialchars($isRtl ? $srv['name_ar'] : $srv['name_en']) ?> (<?= htmlspecialchars($srv['category'] ?? '') ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div>
                                <label for="details_ar" class="wizard-label">
                                    <?= $isRtl ? 'ملاحظات وتفاصيل الخدمة الخاصة بالحملة' : 'Service Details / Notes' ?>
                                </label>
                                <input type="text" id="details_ar" name="details_ar" class="wizard-input" placeholder="<?= $isRtl ? 'مثال: متوفر على مدار الساعة بكافة المخيمات' : 'e.g. Available 24/7 across all camps' ?>">
                            </div>

                            <!-- In-Place Multi-Image Selector -->
                            <div style="grid-column: 1 / -1; margin-top: 0.5rem; padding-top: 1rem; border-top: 1px dashed var(--admin-border-subtle);">
                                <label for="service_images" class="wizard-label">
                                    <?= $isRtl ? 'صور الخدمة (يمكن اختيار عدة صور)' : 'Service Images (Multiple files allowed)' ?>
                                </label>
                                <input type="file" id="service_images" name="service_images[]" multiple accept=".jpg,.jpeg,.png,.webp" class="wizard-input" style="padding-top: 0.65rem;">
                                <span style="font-size: 0.78rem; color: var(--admin-text-muted); display: block; margin-top: 0.25rem;">
                                    <?= $isRtl ? 'الامتدادات المسموحة: JPG, PNG, WEBP (الحد الأقصى لكل صورة: 5 ميجابايت)' : 'Allowed formats: JPG, PNG, WEBP (Max 5MB each)' ?>
                                </span>
                            </div>
                        </div>

                        <div style="margin-top: 1.25rem; display: flex; justify-content: flex-end;">
                            <button type="submit" class="admin-btn admin-btn-primary">
                                <?= icon('plus', 'icon-xs') ?>
                                <span><?= $isRtl ? 'إضافة الخدمة' : 'Add Service' ?></span>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Bulk Services Selection Accordion/Section -->
                <div style="background: var(--admin-bg-alt, #f8fafc); padding: 1.25rem; border-radius: 10px; border: 1px solid var(--admin-border-subtle); margin-bottom: 1.5rem;">
                    <div style="margin-bottom: 1rem;">
                        <h4 style="font-size: 0.95rem; font-weight: 700; color: var(--admin-text-title); margin: 0 0 0.25rem;">
                            <?= $isRtl ? 'تحديد الخدمات المتعددة من القائمة العامة' : 'Select Multiple Services from Catalog' ?>
                        </h4>
                        <p style="font-size: 0.8rem; color: var(--admin-text-muted); margin: 0;">
                            <?= $isRtl ? 'يمكنك تفعيل أو إلغاء تفعيل الخدمات المتعددة وحفظها دفعة واحدة.' : 'You can quickly check/uncheck multiple services and save at once.' ?>
                        </p>
                    </div>

                    <?php
                    $selectedServiceIds = array_column($wizard['services'], 'service_id');
                    ?>

                    <form method="POST" action="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=services') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="save_services">

                        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 0.75rem; margin-bottom: 1.25rem;">
                            <?php foreach ($allServices as $srv): ?>
                                <?php $isChecked = in_array((int)$srv['id'], $selectedServiceIds, true); ?>
                                <label class="admin-card" style="padding: 0.75rem 1rem; display: flex; align-items: flex-start; gap: 0.75rem; border: 1.5px solid <?= $isChecked ? 'var(--admin-emerald)' : 'var(--admin-border-subtle)' ?>; cursor: pointer; background: #fff;">
                                    <input 
                                        type="checkbox" 
                                        name="services[]" 
                                        value="<?= (int)$srv['id'] ?>" 
                                        <?= $isChecked ? 'checked' : '' ?>
                                        style="width: 17px; height: 17px; margin-top: 3px; accent-color: var(--admin-emerald);"
                                    >
                                    <div>
                                        <strong style="display: block; font-size: 0.88rem; color: var(--admin-text-title); margin-bottom: 0.15rem;">
                                            <?= htmlspecialchars($isRtl ? $srv['name_ar'] : $srv['name_en']) ?>
                                        </strong>
                                        <span style="font-size: 0.75rem; color: var(--admin-text-muted);">
                                            <?= htmlspecialchars($srv['category'] ?? '') ?>
                                        </span>
                                    </div>
                                </label>
                            <?php endforeach; ?>
                        </div>

                        <div style="display: flex; justify-content: flex-end;">
                            <button type="submit" class="admin-btn admin-btn-sm admin-btn-outline">
                                <?= icon('check', 'icon-xs') ?>
                                <span><?= $isRtl ? 'تحديث الخدمات المحددة' : 'Update Selected Services' ?></span>
                            </button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>

            <div class="wizard-actions">
                <a href="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=meals') ?>" class="admin-btn admin-btn-outline">
                    <?= icon('arrow-left', 'icon-xs') ?>
                    <span><?= $isRtl ? 'السابق: الوجبات' : 'Previous: Meals' ?></span>
                </a>
                <a href="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=documents') ?>" class="admin-btn admin-btn-primary">
                    <span><?= $isRtl ? 'التالي: المستندات' : 'Next: Documents' ?></span>
                    <?= icon('arrow-right', 'icon-xs') ?>
                </a>
            </div>
        </section>
    <?php endif; ?>

    <!-- STEP 6: DOCUMENTS (Documents Only) -->
    <?php if ($currentStepKey === 'documents'): ?>
        <section class="admin-card" style="padding: 1.75rem; border-radius: 14px; margin-bottom: 1.5rem;">
            <div style="border-bottom: 1px solid var(--admin-border-subtle); padding-bottom: 1rem; margin-bottom: 1.5rem;">
                <h2 style="font-size: 1.15rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 0.25rem;">
                    <?= $isRtl ? 'الخطوة 6: المستندات والتراخيص الثبوتية' : 'Step 6: Documents & Licenses' ?>
                </h2>
                <p style="color: var(--admin-text-muted); font-size: 0.85rem; margin: 0;">
                    <?= $isRtl 
                        ? 'ارفع الوثائق الرسمية والتراخيص الصادرة من وزارة الحج والعمرة. رفع الوثائق يخضع للتحقق والتدقيق الإداري.' 
                        : 'Upload official licensing documents. Uploaded documents are subject to administrative verification.' ?>
                </p>
            </div>

            <!-- Existing Documents Table -->
            <?php if (!empty($wizard['documents'])): ?>
                <div class="admin-table-container" style="margin-bottom: 2rem;">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th><?= $isRtl ? 'نوع المستند' : 'Document Type' ?></th>
                                <th><?= $isRtl ? 'اسم الملف الأصلي' : 'Original Filename' ?></th>
                                <th><?= $isRtl ? 'الحجم' : 'Size' ?></th>
                                <th><?= $isRtl ? 'تاريخ الرفع' : 'Uploaded At' ?></th>
                                <th><?= $isRtl ? 'إجراءات' : 'Actions' ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($wizard['documents'] as $doc): ?>
                                <tr>
                                    <td>
                                        <span class="admin-badge" style="background: var(--admin-bg-badge); color: var(--admin-text-main); font-weight: 700;">
                                            <?= htmlspecialchars($doc['document_type']) ?>
                                        </span>
                                    </td>
                                    <td><strong><?= htmlspecialchars($doc['original_filename']) ?></strong></td>
                                    <td><?= number_format(((int)$doc['file_size_bytes']) / 1024, 1) ?> KB</td>
                                    <td><?= htmlspecialchars($doc['uploaded_at'] ?? '—') ?></td>
                                    <td style="text-align: center;">
                                        <div class="admin-table-actions">
                                            <?php if ($canEdit): ?>
                                                <form method="POST" action="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=documents') ?>" onsubmit="return confirm('<?= $isRtl ? 'هل أنت متأكد من رغبتك في حذف هذا المستند؟' : 'Are you sure you want to delete this document?' ?>');" style="display: inline; margin: 0;">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="delete_document">
                                                    <input type="hidden" name="document_id" value="<?= (int)$doc['id'] ?>">
                                                    <button type="submit" class="admin-action-icon-btn admin-action-trash" title="<?= $isRtl ? 'حذف' : 'Delete' ?>" aria-label="<?= $isRtl ? 'حذف' : 'Delete' ?>">
                                                        <?= icon('trash', 'icon-xs') ?>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div style="background: var(--admin-bg-muted); padding: 1.5rem; text-align: center; border-radius: 8px; margin-bottom: 2rem;">
                    <p style="margin: 0; color: var(--admin-text-muted); font-size: 0.9rem;">
                        <?= $isRtl ? 'لم يتم إرفاق أي مستندات حتى الآن. يوصى بإرفاق صورة ترخيص الحج والسجل التجاري.' : 'No documents attached yet. It is recommended to attach the Hajj permit and commercial registration.' ?>
                    </p>
                </div>
            <?php endif; ?>

            <!-- Secure Upload Form -->
            <?php if ($canEdit): ?>
                <div style="background: var(--admin-bg-surface-elevated); padding: 1.5rem; border-radius: 10px; border: 1px solid var(--admin-border-subtle);">
                    <h3 style="font-size: 1rem; font-weight: 700; color: var(--admin-text-title); margin: 0 0 1rem;">
                        <?= $isRtl ? 'رفع مستند جديد' : 'Upload New Document' ?>
                    </h3>
                    <form method="POST" action="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=documents') ?>" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="upload_document">

                        <div class="wizard-form-grid">
                            <div>
                                <label for="document_type" class="wizard-label">
                                    <?= $isRtl ? 'نوع المستند' : 'Document Type' ?> <span class="required-mark">*</span>
                                </label>
                                <select id="document_type" name="document_type" class="wizard-select" required>
                                    <option value="hajj_permit_copy"><?= $isRtl ? 'صورة تصريح الحج الرسمي' : 'Official Hajj Permit Copy' ?></option>
                                    <option value="commercial_registration"><?= $isRtl ? 'السجل التجاري للشركة' : 'Commercial Registration' ?></option>
                                    <option value="housing_contract"><?= $isRtl ? 'عقد إسكان معتمد' : 'Approved Housing Contract' ?></option>
                                    <option value="transport_contract"><?= $isRtl ? 'عقد النقل المعتمد' : 'Transport Contract' ?></option>
                                    <option value="catering_contract"><?= $isRtl ? 'عقد الإعاشة' : 'Catering Contract' ?></option>
                                    <option value="other"><?= $isRtl ? 'مستند ثبوتي آخر' : 'Other Document' ?></option>
                                </select>
                            </div>

                            <div>
                                <label for="document_file" class="wizard-label">
                                    <?= $isRtl ? 'الملف (PDF, PNG, JPG بحد أقصى 5 ميجابايت)' : 'File (PDF, PNG, JPG max 5MB)' ?> <span class="required-mark">*</span>
                                </label>
                                <input type="file" id="document_file" name="document_file" class="wizard-input" accept=".pdf,.png,.jpg,.jpeg" required style="padding-top: 0.65rem;">
                            </div>
                        </div>

                        <div style="margin-top: 1.25rem; display: flex; justify-content: flex-end;">
                            <button type="submit" class="admin-btn admin-btn-primary">
                                <?= icon('upload', 'icon-xs') ?>
                                <span><?= $isRtl ? 'رفع المستند' : 'Upload Document' ?></span>
                            </button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>

            <div class="wizard-actions">
                <a href="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=services') ?>" class="admin-btn admin-btn-outline">
                    <?= icon('arrow-left', 'icon-xs') ?>
                    <span><?= $isRtl ? 'السابق: الخدمات' : 'Previous: Services' ?></span>
                </a>
                <a href="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=review') ?>" class="admin-btn admin-btn-primary">
                    <span><?= $isRtl ? 'التالي: المراجعة والإرسال' : 'Next: Review & Submit' ?></span>
                    <?= icon('arrow-right', 'icon-xs') ?>
                </a>
            </div>
        </section>
    <?php endif; ?>

    <!-- STEP 7: REVIEW & SUBMIT (With Integrated Media Audit) -->
    <?php if ($currentStepKey === 'review'): ?>
        <?php
        $coverRev = $mediaRepo->getPrimaryForEntity('campaign', $campaignId, 'cover');
        $galleryRev = $mediaRepo->getEntityMedia('campaign', $campaignId, 'gallery');
        ?>
        <section class="admin-card" style="padding: 1.75rem; border-radius: 14px; margin-bottom: 1.5rem;">
            <div style="border-bottom: 1px solid var(--admin-border-subtle); padding-bottom: 1rem; margin-bottom: 1.5rem;">
                <h2 style="font-size: 1.15rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 0.25rem;">
                    <?= $isRtl ? 'الخطوة 7: مراجعة بيانات الحملة والوسائط والإرسال للاعتماد' : 'Step 7: Campaign Review & Submit for Review' ?>
                </h2>
                <p style="color: var(--admin-text-muted); font-size: 0.85rem; margin: 0;">
                    <?= $isRtl 
                        ? 'تأكد من اكتمال كافة أقسام الحملة ووسائطها قبل إرسالها إلى إدارة حجك للتدقيق والاعتماد.' 
                        : 'Review all campaign sections and integrated media before submitting for official review.' ?>
                </p>
            </div>

            <!-- Regulatory Pre-submission Notice -->
            <div style="background: var(--admin-gold-subtle); border: 1.5px solid var(--admin-gold); padding: 1.25rem; border-radius: 10px; margin-bottom: 2rem; display: flex; align-items: flex-start; gap: 0.85rem;">
                <div style="color: var(--admin-gold-dark); margin-top: 2px;">
                    <?= icon('shield-alert', 'icon-md') ?>
                </div>
                <div>
                    <strong style="display: block; font-size: 0.95rem; color: var(--admin-text-title); margin-bottom: 0.35rem;">
                        <?= $isRtl ? 'تنبيه نظامي قبل الإرسال:' : 'Regulatory Notice Before Submission:' ?>
                    </strong>
                    <p style="margin: 0; font-size: 0.88rem; line-height: 1.6; color: var(--admin-text-main);">
                        <?= $isRtl 
                            ? 'سيتم إرسال الحملة إلى إدارة حجك للمراجعة، ولن تظهر في الموقع العام حتى تتم الموافقة عليها.' 
                            : 'The campaign will be submitted to Hajjk administration for review, and will not appear on the public site until approved.' ?>
                    </p>
                </div>
            </div>

            <!-- Structured Review Summary Cards -->
            <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.25rem; margin-bottom: 2rem;">
                <!-- 1. Basic Info & Media Summary -->
                <div class="admin-card" style="padding: 1.25rem; border-radius: 10px;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem;">
                        <h4 style="margin: 0; font-size: 0.95rem; font-weight: 700; color: var(--admin-text-title);">
                            <?= $isRtl ? '1. المعلومات الأساسية وصورة الغلاف' : '1. Basic Info & Cover' ?>
                        </h4>
                        <span class="admin-badge <?= $hasCover ? 'status-approved' : 'status-rejected' ?>">
                            <?= $hasCover ? ($isRtl ? 'الغلاف مكتمل' : 'Cover Complete') : ($isRtl ? 'الغلاف مفقود' : 'Cover Missing') ?>
                        </span>
                    </div>

                    <?php if ($coverRev): ?>
                        <div style="display: flex; gap: 0.75rem; align-items: center; margin-bottom: 0.75rem; background: var(--admin-bg-alt, #f8fafc); padding: 0.5rem; border-radius: 6px;">
                            <img src="<?= asset_url($coverRev['file_path']) ?>" alt="" style="width: 75px; height: 50px; object-fit: cover; border-radius: 4px;">
                            <div style="font-size: 0.8rem; line-height: 1.4;">
                                <strong><?= $isRtl ? 'صورة الغلاف الرئيسية' : 'Primary Cover Image' ?></strong>
                                <div style="color: var(--admin-text-muted); font-size: 0.75rem;"><?= htmlspecialchars($coverRev['original_name']) ?></div>
                            </div>
                        </div>
                    <?php else: ?>
                        <p style="color: #dc2626; font-size: 0.85rem; margin: 0 0 0.75rem; font-weight: 700;">
                            <?= $isRtl ? '⚠️ لم يتم رفع صورة غلاف رئيسية بعد (مطلوبة للإرسال في الخطوة 1).' : '⚠️ No primary cover uploaded yet (required for submission in Step 1).' ?>
                        </p>
                    <?php endif; ?>

                    <ul style="list-style: none; padding: 0; margin: 0 0 0.75rem; font-size: 0.85rem; line-height: 1.8; color: var(--admin-text-main);">
                        <li><strong><?= $isRtl ? 'اسم الحملة:' : 'Campaign:' ?></strong> <?= htmlspecialchars($wizard['campaign_name_ar']) ?></li>
                        <li><strong><?= $isRtl ? 'تصنيف الحملة:' : 'Category:' ?></strong> 
                            <?php 
                                $catRevDisplay = $isRtl 
                                    ? (!empty($wizard['category_name_ar']) ? $wizard['category_name_ar'] : (!empty($wizard['category_name_en']) ? $wizard['category_name_en'] : null)) 
                                    : (!empty($wizard['category_name_en']) ? $wizard['category_name_en'] : (!empty($wizard['category_name_ar']) ? $wizard['category_name_ar'] : null));
                            ?>
                            <?php if ($catRevDisplay): ?>
                                <span style="font-weight: 700; color: var(--admin-emerald);"><?= htmlspecialchars($catRevDisplay) ?></span>
                            <?php else: ?>
                                <span style="color: #dc2626; font-weight: 700;"><?= $isRtl ? 'غير محدد (مطلوب قبل الإرسال)' : 'Not specified (Required before submission)' ?></span>
                            <?php endif; ?>
                        </li>
                        <li><strong><?= $isRtl ? 'الموسم:' : 'Season:' ?></strong> <?= htmlspecialchars((string)($wizard['season_year'] ?? '—')) ?></li>
                        <li><strong><?= $isRtl ? 'السعر المعلن:' : 'Declared Price:' ?></strong> <?= $wizard['price'] !== null ? number_format((float)$wizard['price'], 2) . ' SAR' : ($isRtl ? 'غير محدد' : 'Not specified') ?></li>
                        <li><strong><?= $isRtl ? 'معرض صور الحملة:' : 'Campaign Gallery Images:' ?></strong> <?= count($galleryRev) ?> <?= $isRtl ? 'صور' : 'images' ?></li>
                    </ul>

                    <div style="text-align: inset-inline-end;">
                        <a href="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=basic') ?>" class="admin-link" style="font-size: 0.8rem;">
                            <?= $isRtl ? 'تعديل المعلومات الأساسية والغلاف ←' : 'Edit Basic Info & Cover →' ?>
                        </a>
                    </div>
                </div>

                <!-- 2. Accommodation Summary -->
                <div class="admin-card" style="padding: 1.25rem; border-radius: 10px;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem;">
                        <h4 style="margin: 0; font-size: 0.95rem; font-weight: 700; color: var(--admin-text-title);">
                            <?= $isRtl ? '2. السكن والإقامة' : '2. Accommodation' ?>
                        </h4>
                        <span class="admin-badge <?= $hasHousing ? 'status-approved' : 'status-draft' ?>">
                            <?= count($wizard['housing']) ?> <?= $isRtl ? 'مواقع' : 'Locations' ?>
                        </span>
                    </div>
                    <?php if ($hasHousing): ?>
                        <ul style="list-style: disc; padding-inline-start: 1.25rem; margin: 0 0 0.75rem; font-size: 0.85rem; line-height: 1.7;">
                            <?php foreach ($wizard['housing'] as $h): ?>
                                <?php
                                $hCount = count($mediaRepo->getEntityMedia('campaign_housing', (int)$h['id'], 'housing'));
                                ?>
                                <li>
                                    <?= htmlspecialchars($h['accommodation_name']) ?> (<?= htmlspecialchars($isRtl ? ($h['location_name_ar'] ?? '') : ($h['location_name_en'] ?? '')) ?>)
                                    <span style="color: var(--admin-text-muted); font-size: 0.78rem;">— <?= $hCount ?> <?= $isRtl ? 'صور' : 'images' ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p style="margin: 0 0 0.75rem; color: var(--admin-text-muted); font-size: 0.85rem;">
                            <?= $isRtl ? 'لم يتم إضافة مقر سكن بعد.' : 'No accommodation added.' ?>
                        </p>
                    <?php endif; ?>

                    <div style="text-align: inset-inline-end;">
                        <a href="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=accommodation') ?>" class="admin-link" style="font-size: 0.8rem;">
                            <?= $isRtl ? 'إدارة السكن وصوره ←' : 'Manage Accommodation & Images →' ?>
                        </a>
                    </div>
                </div>

                <!-- 3. Transportation Summary -->
                <div class="admin-card" style="padding: 1.25rem; border-radius: 10px;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem;">
                        <h4 style="margin: 0; font-size: 0.95rem; font-weight: 700; color: var(--admin-text-title);">
                            <?= $isRtl ? '3. النقل والتنقل' : '3. Transportation' ?>
                        </h4>
                        <span class="admin-badge <?= $hasTransport ? 'status-approved' : 'status-draft' ?>">
                            <?= count($wizard['transportation']) ?> <?= $isRtl ? 'مسارات' : 'Routes' ?>
                        </span>
                    </div>
                    <?php if ($hasTransport): ?>
                        <ul style="list-style: disc; padding-inline-start: 1.25rem; margin: 0 0 0.75rem; font-size: 0.85rem; line-height: 1.7;">
                            <?php foreach ($wizard['transportation'] as $t): ?>
                                <?php
                                $tCount = count($mediaRepo->getEntityMedia('campaign_transportation', (int)$t['id'], 'transportation'));
                                ?>
                                <li>
                                    <?= htmlspecialchars($t['origin']) ?> ← <?= htmlspecialchars($t['destination']) ?> (<?= htmlspecialchars($isRtl ? ($t['mode_name_ar'] ?? '') : ($t['mode_name_en'] ?? '')) ?>)
                                    <span style="color: var(--admin-text-muted); font-size: 0.78rem;">— <?= $tCount ?> <?= $isRtl ? 'صور' : 'images' ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p style="margin: 0 0 0.75rem; color: var(--admin-text-muted); font-size: 0.85rem;">
                            <?= $isRtl ? 'لم يتم إضافة وسائل نقل بعد.' : 'No transportation added.' ?>
                        </p>
                    <?php endif; ?>

                    <div style="text-align: inset-inline-end;">
                        <a href="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=transportation') ?>" class="admin-link" style="font-size: 0.8rem;">
                            <?= $isRtl ? 'إدارة النقل وصوره ←' : 'Manage Transportation & Images →' ?>
                        </a>
                    </div>
                </div>

                <!-- 4. Meals Summary -->
                <div class="admin-card" style="padding: 1.25rem; border-radius: 10px;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem;">
                        <h4 style="margin: 0; font-size: 0.95rem; font-weight: 700; color: var(--admin-text-title);">
                            <?= $isRtl ? '4. الوجبات والإعاشة' : '4. Meals & Catering' ?>
                        </h4>
                        <span class="admin-badge <?= $hasMeals ? 'status-approved' : 'status-draft' ?>">
                            <?= count($wizard['meals']) ?> <?= $isRtl ? 'وجبات' : 'Meals' ?>
                        </span>
                    </div>
                    <?php if ($hasMeals): ?>
                        <ul style="list-style: disc; padding-inline-start: 1.25rem; margin: 0 0 0.75rem; font-size: 0.85rem; line-height: 1.7;">
                            <?php foreach ($wizard['meals'] as $m): ?>
                                <?php
                                $mCount = count($mediaRepo->getEntityMedia('campaign_meal', (int)$m['id'], 'meal'));
                                ?>
                                <li>
                                    <?= htmlspecialchars($m['meal_name_ar']) ?> (<?= htmlspecialchars($isRtl ? ($m['type_name_ar'] ?? '') : ($m['type_name_en'] ?? '')) ?>)
                                    <span style="color: var(--admin-text-muted); font-size: 0.78rem;">— <?= $mCount ?> <?= $isRtl ? 'صور' : 'images' ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p style="margin: 0 0 0.75rem; color: var(--admin-text-muted); font-size: 0.85rem;">
                            <?= $isRtl ? 'لم يتم إضافة وجبات بعد.' : 'No meals added.' ?>
                        </p>
                    <?php endif; ?>

                    <div style="text-align: inset-inline-end;">
                        <a href="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=meals') ?>" class="admin-link" style="font-size: 0.8rem;">
                            <?= $isRtl ? 'إدارة الوجبات وصورها ←' : 'Manage Meals & Images →' ?>
                        </a>
                    </div>
                </div>

                <!-- 5. Additional Services Summary -->
                <div class="admin-card" style="padding: 1.25rem; border-radius: 10px;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem;">
                        <h4 style="margin: 0; font-size: 0.95rem; font-weight: 700; color: var(--admin-text-title);">
                            <?= $isRtl ? '5. الخدمات الإضافية' : '5. Additional Services' ?>
                        </h4>
                        <span class="admin-badge <?= $hasServices ? 'status-approved' : 'status-draft' ?>">
                            <?= count($wizard['services']) ?> <?= $isRtl ? 'خدمات' : 'Services' ?>
                        </span>
                    </div>
                    <?php if ($hasServices): ?>
                        <ul style="list-style: disc; padding-inline-start: 1.25rem; margin: 0 0 0.75rem; font-size: 0.85rem; line-height: 1.7;">
                            <?php foreach ($wizard['services'] as $s): ?>
                                <?php
                                $sCount = count($mediaRepo->getEntityMedia('campaign_service', (int)$s['id'], 'service'));
                                ?>
                                <li>
                                    <?= htmlspecialchars($isRtl ? ($s['service_name_ar'] ?? '') : ($s['service_name_en'] ?? '')) ?>
                                    <span style="color: var(--admin-text-muted); font-size: 0.78rem;">— <?= $sCount ?> <?= $isRtl ? 'صور' : 'images' ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p style="margin: 0 0 0.75rem; color: var(--admin-text-muted); font-size: 0.85rem;">
                            <?= $isRtl ? 'لم يتم تحديد خدمات إضافية.' : 'No services selected.' ?>
                        </p>
                    <?php endif; ?>

                    <div style="text-align: inset-inline-end;">
                        <a href="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=services') ?>" class="admin-link" style="font-size: 0.8rem;">
                            <?= $isRtl ? 'إدارة الخدمات وصورها ←' : 'Manage Services & Images →' ?>
                        </a>
                    </div>
                </div>

                <!-- 6. Documents Summary -->
                <div class="admin-card" style="padding: 1.25rem; border-radius: 10px;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem;">
                        <h4 style="margin: 0; font-size: 0.95rem; font-weight: 700; color: var(--admin-text-title);">
                            <?= $isRtl ? '6. المستندات والتراخيص' : '6. Documents & Licenses' ?>
                        </h4>
                        <span class="admin-badge <?= $hasDocs ? 'status-approved' : 'status-draft' ?>">
                            <?= count($wizard['documents']) ?> <?= $isRtl ? 'ملفات' : 'Files' ?>
                        </span>
                    </div>
                    <?php if ($hasDocs): ?>
                        <ul style="list-style: disc; padding-inline-start: 1.25rem; margin: 0 0 0.75rem; font-size: 0.85rem; line-height: 1.7;">
                            <?php foreach ($wizard['documents'] as $d): ?>
                                <li><?= htmlspecialchars($d['original_filename']) ?> (<?= htmlspecialchars($d['document_type']) ?>)</li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p style="margin: 0 0 0.75rem; color: var(--admin-text-muted); font-size: 0.85rem;">
                            <?= $isRtl ? 'لم يتم رفع مستندات بعد.' : 'No documents uploaded.' ?>
                        </p>
                    <?php endif; ?>

                    <div style="text-align: inset-inline-end;">
                        <a href="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=documents') ?>" class="admin-link" style="font-size: 0.8rem;">
                            <?= $isRtl ? 'إدارة المستندات ←' : 'Manage Documents →' ?>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Review Actions -->
            <div class="wizard-actions">
                <a href="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=documents') ?>" class="admin-btn admin-btn-outline">
                    <?= icon('arrow-left', 'icon-xs') ?>
                    <span><?= $isRtl ? 'السابق: المستندات' : 'Previous: Documents' ?></span>
                </a>

                <?php if ($canEdit): ?>
                    <?php if (!$hasCover): ?>
                        <div style="background: rgba(220, 38, 38, 0.08); border: 1px solid rgba(220, 38, 38, 0.3); border-radius: 8px; padding: 0.85rem 1.25rem; margin-inline-end: 1rem; color: #dc2626; font-size: 0.88rem; font-weight: 700; display: inline-flex; align-items: center; gap: 0.5rem;">
                            <?= icon('alert-triangle', 'icon-xs') ?>
                            <span><?= $isRtl ? 'صورة الغلاف مطلوبة لإرسال الحملة' : 'Cover image required to submit' ?></span>
                            <a href="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=basic') ?>" class="admin-btn admin-btn-xs admin-btn-outline" style="margin-inline-start: 0.5rem;">
                                <?= $isRtl ? 'رفع الغلاف في الخطوة 1' : 'Upload Cover in Step 1' ?>
                            </a>
                        </div>
                        <button type="button" disabled class="admin-btn admin-btn-primary" style="opacity: 0.5; cursor: not-allowed; padding: 0.75rem 1.75rem; font-size: 1rem; font-weight: 800;">
                            <?= icon('send', 'icon-xs') ?>
                            <span><?= $isRtl ? 'إرسال للمراجعة والنشر' : 'Submit for Review & Publication' ?></span>
                        </button>
                    <?php elseif (empty($wizard['category_id'])): ?>
                        <div style="background: rgba(220, 38, 38, 0.08); border: 1px solid rgba(220, 38, 38, 0.3); border-radius: 8px; padding: 0.85rem 1.25rem; margin-inline-end: 1rem; color: #dc2626; font-size: 0.88rem; font-weight: 700; display: inline-flex; align-items: center; gap: 0.5rem;">
                            <?= icon('alert-triangle', 'icon-xs') ?>
                            <span><?= $isRtl ? 'تصنيف الحملة مطلوب لإرسالها للمراجعة' : 'Campaign category is required to submit' ?></span>
                            <a href="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=basic') ?>" class="admin-btn admin-btn-xs admin-btn-outline" style="margin-inline-start: 0.5rem;">
                                <?= $isRtl ? 'تحديد التصنيف في الخطوة 1' : 'Select Category in Step 1' ?>
                            </a>
                        </div>
                        <button type="button" disabled class="admin-btn admin-btn-primary" style="opacity: 0.5; cursor: not-allowed; padding: 0.75rem 1.75rem; font-size: 1rem; font-weight: 800;">
                            <?= icon('send', 'icon-xs') ?>
                            <span><?= $isRtl ? 'إرسال للمراجعة والنشر' : 'Submit for Review & Publication' ?></span>
                        </button>
                    <?php else: ?>
                        <form method="POST" action="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=review') ?>" style="display: inline;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="submit_for_review">
                            <button type="submit" class="admin-btn admin-btn-primary" style="background: var(--admin-emerald); padding: 0.75rem 1.75rem; font-size: 1rem; font-weight: 800;">
                                <?= icon('send', 'icon-xs') ?>
                                <span><?= $isRtl ? 'إرسال للمراجعة والنشر' : 'Submit for Review & Publication' ?></span>
                            </button>
                        </form>
                    <?php endif; ?>
                <?php else: ?>
                    <span class="admin-badge status-under-review" style="padding: 0.65rem 1.25rem; font-size: 0.9rem;">
                        <?= $isRtl ? 'الحملة قيد المراجعة الإدارية حالياً ولا يمكن تعديلها' : 'Campaign is currently under administrative review' ?>
                    </span>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>
</div>

<?php
require_once dirname(__DIR__) . '/includes/layout-end.php';
