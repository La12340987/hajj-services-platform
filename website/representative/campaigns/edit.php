<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Campaign Representative: Campaign Wizard / Edit Route
 * 
 * Supports full 7-step wizard lifecycle:
 * 1. basic (Basic Information)
 * 2. accommodation (Housing & Accommodation - Makkah, Mina, Arafat, Muzdalifah)
 * 3. transportation (Modes, Routes & Details)
 * 4. meals (Catering & Meal Types)
 * 5. services (Real Platform Services Selection)
 * 6. documents (Secure Document Uploads)
 * 7. review (Structured Summary & Submit for Admin Review)
 * 
 * Invariants:
 * - Strictly guarded by require_approved_representative()
 * - Server-side representative ownership check on all actions
 * - CANNOT publish directly or set visibility_status = 'published'
 * - Representative data is unverified until Admin review
 */

require_once dirname(__DIR__, 3) . '/backend/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/icons.php';

use HajjPlatform\Lang\I18n;
use HajjPlatform\Repositories\CampaignSubmissionRepository;
use HajjPlatform\Repositories\HousingRepository;
use HajjPlatform\Repositories\TransportationRepository;
use HajjPlatform\Repositories\MealRepository;
use HajjPlatform\Core\Database;

$user = require_approved_representative();
$repUserId = (int)$user['id'];

$locale = I18n::getLocale();
$isRtl = I18n::isRtl();

$subRepo = new CampaignSubmissionRepository();
$housingRepo = new HousingRepository();
$transRepo = new TransportationRepository();
$mealRepo = new MealRepository();

// Resolve Campaign ID
$campaignId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($campaignId <= 0 && isset($_POST['campaign_id'])) {
    $campaignId = (int)$_POST['campaign_id'];
}

if ($campaignId <= 0) {
    header('Location: ' . base_url('website/representative/campaigns/index.php'));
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

// Resolve current wizard step
$allowedSteps = ['basic', 'accommodation', 'transportation', 'meals', 'services', 'documents', 'review'];
$currentStepKey = isset($_GET['step']) && in_array($_GET['step'], $allowedSteps, true) 
    ? $_GET['step'] 
    : 'accommodation';

$message = null;
$messageType = 'success';
$errors = [];

// Lookups
$housingLocations = $housingRepo->getLocations();
$transportModes = $transRepo->getModes();
$mealTypes = $mealRepo->getTypes();

$db = Database::getConnection();
$srvStmt = $db->query("SELECT * FROM services ORDER BY id ASC");
$allServices = $srvStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

// Handle POST actions for each step
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canEdit) {
    if (!verify_csrf($_POST['_csrf_token'] ?? null)) {
        $message = $isRtl ? 'انتهت صلاحية جلسة الأمان، يرجى إعادة المحاولة.' : 'Security token expired. Please try again.';
        $messageType = 'error';
    } else {
        $action = trim((string)($_POST['action'] ?? ''));

        // Step 2: Add Housing
        if ($action === 'add_housing') {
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
        }

        // Delete Housing
        elseif ($action === 'delete_housing') {
            $housingId = (int)($_POST['housing_id'] ?? 0);
            $res = $subRepo->deleteHousing($campaignId, $housingId, $repUserId);
            $message = $res['message'];
            $messageType = $res['success'] ? 'success' : 'error';
        }

        // Step 3: Add Transportation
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
        }

        // Delete Transportation
        elseif ($action === 'delete_transportation') {
            $transId = (int)($_POST['transportation_id'] ?? 0);
            $res = $subRepo->deleteTransportation($campaignId, $transId, $repUserId);
            $message = $res['message'];
            $messageType = $res['success'] ? 'success' : 'error';
        }

        // Step 4: Add Meal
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
        }

        // Delete Meal
        elseif ($action === 'delete_meal') {
            $mealId = (int)($_POST['meal_id'] ?? 0);
            $res = $subRepo->deleteMeal($campaignId, $mealId, $repUserId);
            $message = $res['message'];
            $messageType = $res['success'] ? 'success' : 'error';
        }

        // Step 5: Save Services
        elseif ($action === 'save_services') {
            $selectedServices = isset($_POST['services']) && is_array($_POST['services']) ? $_POST['services'] : [];
            $serviceDetails = isset($_POST['service_details']) && is_array($_POST['service_details']) ? $_POST['service_details'] : [];
            $res = $subRepo->saveServices($campaignId, $repUserId, $selectedServices, $serviceDetails);
            $message = $res['message'];
            $messageType = $res['success'] ? 'success' : 'error';
        }

        // Step 6: Upload Document
        elseif ($action === 'upload_document' && isset($_FILES['document_file'])) {
            $file = $_FILES['document_file'];
            $docType = trim((string)($_POST['document_type'] ?? 'license_copy'));

            if ($file['error'] !== UPLOAD_ERR_OK) {
                $message = $isRtl ? 'فشل رفع الملف، يرجى التأكد من سلامة الملف والمحاولة ثانية.' : 'File upload failed. Please try again.';
                $messageType = 'error';
            } else {
                $maxBytes = 5 * 1024 * 1024; // 5MB
                $allowedMimes = ['application/pdf', 'image/jpeg', 'image/png'];
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $mime = mime_content_type($file['tmp_name']);

                if ($file['size'] > $maxBytes) {
                    $message = $isRtl ? 'حجم الملف يتجاوز الحد الأقصى المسموح به (5 ميجابايت).' : 'File size exceeds 5MB limit.';
                    $messageType = 'error';
                } elseif (!in_array($mime, $allowedMimes, true) || !in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
                    $message = $isRtl ? 'نوع الملف غير مدعوم. الصيغ المسموح بها هي PDF, PNG, JPG فقط.' : 'Unsupported file format. Allowed formats: PDF, PNG, JPG.';
                    $messageType = 'error';
                } else {
                    $uploadDir = dirname(__DIR__, 2) . '/uploads/campaign_documents/';
                    if (!is_dir($uploadDir)) {
                        @mkdir($uploadDir, 0755, true);
                    }
                    $safeFileName = 'doc_' . $campaignId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                    $targetPath = $uploadDir . $safeFileName;

                    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                        $fileInfo = [
                            'original_filename' => substr(basename($file['name']), 0, 255),
                            'stored_path'       => 'uploads/campaign_documents/' . $safeFileName,
                            'mime_type'         => $mime,
                            'file_size_bytes'   => (int)$file['size'],
                            'checksum_sha256'   => hash_file('sha256', $targetPath),
                        ];
                        $res = $subRepo->addDocument($submissionId, $repUserId, $docType, $fileInfo);
                        $message = $res['message'];
                        $messageType = $res['success'] ? 'success' : 'error';
                    } else {
                        $message = $isRtl ? 'تعذر تخزين الملف في الخادم.' : 'Could not store file on server.';
                        $messageType = 'error';
                    }
                }
            }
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

// Map step indices for stepper display
$stepDefinitions = [
    'basic'          => ['num' => 1, 'ar' => 'المعلومات الأساسية', 'en' => 'Basic Info'],
    'accommodation'  => ['num' => 2, 'ar' => 'السكن والإقامة',     'en' => 'Accommodation'],
    'transportation' => ['num' => 3, 'ar' => 'النقل والتنقل',      'en' => 'Transportation'],
    'meals'          => ['num' => 4, 'ar' => 'الوجبات والإعاشة',   'en' => 'Meals'],
    'services'       => ['num' => 5, 'ar' => 'الخدمات الإضافية',    'en' => 'Services'],
    'documents'      => ['num' => 6, 'ar' => 'المستندات',          'en' => 'Documents'],
    'review'         => ['num' => 7, 'ar' => 'المراجعة والإرسال',   'en' => 'Review & Submit'],
];

$currentStepNum = $stepDefinitions[$currentStepKey]['num'] ?? 2;

// Check step completions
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
                    ? 'أكمل إدخال خدمات الحملة ومستنداتها خطوة بخطوة، ثم قم بمراجعتها وإرسالها لإدارة المنصة للاعتماد.' 
                    : 'Complete campaign services and documents step-by-step, then review and submit to administration for review.' ?>
            </p>
        </div>
    </header>

    <!-- 7-Step Stepper -->
    <nav class="wizard-stepper-card" aria-label="<?= $isRtl ? 'مراحل الحملة' : 'Wizard Steps' ?>">
        <ol class="wizard-stepper">
            <?php foreach ($stepDefinitions as $sKey => $sDef): ?>
                <?php
                $sNum = $sDef['num'];
                $isStepActive = ($sKey === $currentStepKey);
                $isStepCompleted = ($sNum < $currentStepNum) || 
                    ($sNum === 1) || 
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
        <div class="admin-card" style="padding: 1rem 1.25rem; margin-bottom: 1.5rem; border-radius: 8px; <?= $messageType === 'success' ? 'background: rgba(24, 71, 52, 0.08); border: 1px solid var(--admin-emerald); color: var(--admin-emerald);' : 'background: rgba(220, 38, 38, 0.08); border: 1px solid rgba(220, 38, 38, 0.3); color: #dc2626;' ?>">
            <p style="margin: 0; font-weight: 700; font-size: 0.9rem;">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </p>
        </div>
    <?php endif; ?>

    <!-- STEP 2: ACCOMMODATION -->
    <?php if ($currentStepKey === 'accommodation'): ?>
        <section class="admin-card" style="padding: 1.75rem; border-radius: 14px; margin-bottom: 1.5rem;">
            <div style="border-bottom: 1px solid var(--admin-border-subtle); padding-bottom: 1rem; margin-bottom: 1.5rem;">
                <h2 style="font-size: 1.15rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 0.25rem;">
                    <?= $isRtl ? 'الخطوة 2: السكن والإقامة بمكة المكرمة والمشاعر المقدسة' : 'Step 2: Accommodation in Makkah & Holy Sites' ?>
                </h2>
                <p style="color: var(--admin-text-muted); font-size: 0.85rem; margin: 0;">
                    <?= $isRtl 
                        ? 'أضف مواقع السكن المعتمدة لحملتك في مكة المكرمة ومنى وعرفات ومزدلفة.' 
                        : 'Add approved accommodation locations for your campaign in Makkah, Mina, Arafat, and Muzdalifah.' ?>
                </p>
            </div>

            <!-- Existing Accommodation Table -->
            <?php if (!empty($wizard['housing'])): ?>
                <div class="admin-table-container" style="margin-bottom: 2rem;">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th><?= $isRtl ? 'الموقع' : 'Location' ?></th>
                                <th><?= $isRtl ? 'اسم السكن' : 'Accommodation Name' ?></th>
                                <th><?= $isRtl ? 'نوع السكن' : 'Type' ?></th>
                                <th><?= $isRtl ? 'نوع الغرفة' : 'Room Type' ?></th>
                                <th><?= $isRtl ? 'السعة' : 'Capacity' ?></th>
                                <th><?= $isRtl ? 'إجراءات' : 'Actions' ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($wizard['housing'] as $h): ?>
                                <tr>
                                    <td>
                                        <span class="admin-badge" style="background: var(--admin-bg-badge); color: var(--admin-text-main); font-weight: 700;">
                                            <?= htmlspecialchars($isRtl ? ($h['location_name_ar'] ?? $h['location_code']) : ($h['location_name_en'] ?? $h['location_code'])) ?>
                                        </span>
                                    </td>
                                    <td><strong><?= htmlspecialchars($h['accommodation_name']) ?></strong></td>
                                    <td><?= htmlspecialchars($h['accommodation_type']) ?></td>
                                    <td><?= htmlspecialchars($h['room_type'] ?? '—') ?></td>
                                    <td><?= $h['room_capacity'] ? (int)$h['room_capacity'] : '—' ?></td>
                                    <td>
                                        <?php if ($canEdit): ?>
                                            <form method="POST" action="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=accommodation') ?>" onsubmit="return confirm('<?= $isRtl ? 'هل أنت متأكد من رغبتك في حذف هذا السكن؟' : 'Are you sure you want to delete this housing item?' ?>');" style="display: inline;">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete_housing">
                                                <input type="hidden" name="housing_id" value="<?= (int)$h['id'] ?>">
                                                <button type="submit" class="admin-icon-btn" style="color: #dc2626;" title="<?= $isRtl ? 'حذف' : 'Delete' ?>">
                                                    <?= icon('trash', 'icon-xs') ?>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div style="background: var(--admin-bg-muted); padding: 1.5rem; text-align: center; border-radius: 8px; margin-bottom: 2rem;">
                    <p style="margin: 0; color: var(--admin-text-muted); font-size: 0.9rem;">
                        <?= $isRtl ? 'لم يتم إضافة أي مقر سكن لهذه الحملة حتى الآن.' : 'No accommodation has been added to this campaign yet.' ?>
                    </p>
                </div>
            <?php endif; ?>

            <!-- Add Housing Form -->
            <?php if ($canEdit): ?>
                <div style="background: var(--admin-bg-surface-elevated); padding: 1.5rem; border-radius: 10px; border: 1px solid var(--admin-border-subtle);">
                    <h3 style="font-size: 1rem; font-weight: 700; color: var(--admin-text-title); margin: 0 0 1rem;">
                        <?= $isRtl ? 'إضافة مقر سكن جديد' : 'Add New Accommodation' ?>
                    </h3>
                    <form method="POST" action="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=accommodation') ?>">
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
                <a href="<?= base_url('website/representative/campaigns/create.php') ?>" class="admin-btn admin-btn-outline">
                    <?= icon('arrow-left', 'icon-xs') ?>
                    <span><?= $isRtl ? 'السابق: المعلومات الأساسية' : 'Previous: Basic Info' ?></span>
                </a>
                <a href="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=transportation') ?>" class="admin-btn admin-btn-primary">
                    <span><?= $isRtl ? 'التالي: النقل والتنقل' : 'Next: Transportation' ?></span>
                    <?= icon('arrow-right', 'icon-xs') ?>
                </a>
            </div>
        </section>

    <!-- STEP 3: TRANSPORTATION -->
    <?php elseif ($currentStepKey === 'transportation'): ?>
        <section class="admin-card" style="padding: 1.75rem; border-radius: 14px; margin-bottom: 1.5rem;">
            <div style="border-bottom: 1px solid var(--admin-border-subtle); padding-bottom: 1rem; margin-bottom: 1.5rem;">
                <h2 style="font-size: 1.15rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 0.25rem;">
                    <?= $isRtl ? 'الخطوة 3: النقل والتنقل' : 'Step 3: Transportation' ?>
                </h2>
                <p style="color: var(--admin-text-muted); font-size: 0.85rem; margin: 0;">
                    <?= $isRtl 
                        ? 'حدد وسائل النقل وخطوط السير المعتمدة لرحلة الحجاج بين المدن والمشاعر المقدسة.' 
                        : 'Specify transportation modes and routes between cities and holy sites.' ?>
                </p>
            </div>

            <!-- Existing Transportation List -->
            <?php if (!empty($wizard['transportation'])): ?>
                <div class="admin-table-container" style="margin-bottom: 2rem;">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th><?= $isRtl ? 'وسيلة النقل' : 'Mode' ?></th>
                                <th><?= $isRtl ? 'نوع المسار' : 'Route Type' ?></th>
                                <th><?= $isRtl ? 'نقطة الانطلاق' : 'Origin' ?></th>
                                <th><?= $isRtl ? 'نقطة الوصول' : 'Destination' ?></th>
                                <th><?= $isRtl ? 'الناقل' : 'Provider' ?></th>
                                <th><?= $isRtl ? 'مشمول بالسعر' : 'Included' ?></th>
                                <th><?= $isRtl ? 'إجراءات' : 'Actions' ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($wizard['transportation'] as $t): ?>
                                <tr>
                                    <td>
                                        <span class="admin-badge" style="background: var(--admin-bg-badge); color: var(--admin-text-main); font-weight: 700;">
                                            <?= htmlspecialchars($isRtl ? ($t['mode_name_ar'] ?? $t['mode_code']) : ($t['mode_name_en'] ?? $t['mode_code'])) ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($t['route_type']) ?></td>
                                    <td><?= htmlspecialchars($t['origin']) ?></td>
                                    <td><?= htmlspecialchars($t['destination']) ?></td>
                                    <td><?= htmlspecialchars($t['provider_name'] ?? '—') ?></td>
                                    <td>
                                        <span class="admin-badge <?= $t['included_in_price'] ? 'status-approved' : 'status-draft' ?>">
                                            <?= $t['included_in_price'] ? ($isRtl ? 'نعم' : 'Yes') : ($isRtl ? 'برسوم إضافية' : 'Extra Cost') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($canEdit): ?>
                                            <form method="POST" action="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=transportation') ?>" onsubmit="return confirm('<?= $isRtl ? 'هل أنت متأكد من رغبتك في حذف هذا المسار؟' : 'Are you sure you want to delete this route?' ?>');" style="display: inline;">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete_transportation">
                                                <input type="hidden" name="transportation_id" value="<?= (int)$t['id'] ?>">
                                                <button type="submit" class="admin-icon-btn" style="color: #dc2626;" title="<?= $isRtl ? 'حذف' : 'Delete' ?>">
                                                    <?= icon('trash', 'icon-xs') ?>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div style="background: var(--admin-bg-muted); padding: 1.5rem; text-align: center; border-radius: 8px; margin-bottom: 2rem;">
                    <p style="margin: 0; color: var(--admin-text-muted); font-size: 0.9rem;">
                        <?= $isRtl ? 'لم يتم إضافة أي وسائل نقل لهذه الحملة حتى الآن.' : 'No transportation modes added yet.' ?>
                    </p>
                </div>
            <?php endif; ?>

            <!-- Add Transportation Form -->
            <?php if ($canEdit): ?>
                <div style="background: var(--admin-bg-surface-elevated); padding: 1.5rem; border-radius: 10px; border: 1px solid var(--admin-border-subtle);">
                    <h3 style="font-size: 1rem; font-weight: 700; color: var(--admin-text-title); margin: 0 0 1rem;">
                        <?= $isRtl ? 'إضافة وسيلة نقل أو مسار جديد' : 'Add Transportation Route' ?>
                    </h3>
                    <form method="POST" action="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=transportation') ?>">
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

    <!-- STEP 4: MEALS -->
    <?php elseif ($currentStepKey === 'meals'): ?>
        <section class="admin-card" style="padding: 1.75rem; border-radius: 14px; margin-bottom: 1.5rem;">
            <div style="border-bottom: 1px solid var(--admin-border-subtle); padding-bottom: 1rem; margin-bottom: 1.5rem;">
                <h2 style="font-size: 1.15rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 0.25rem;">
                    <?= $isRtl ? 'الخطوة 4: الوجبات والإعاشة' : 'Step 4: Meals & Catering' ?>
                </h2>
                <p style="color: var(--admin-text-muted); font-size: 0.85rem; margin: 0;">
                    <?= $isRtl 
                        ? 'وضح خدمات التغذية والإعاشة المعتمدة للحجاج طوال أيام المناسك.' 
                        : 'Specify catering and meal services provided to pilgrims during Hajj days.' ?>
                </p>
            </div>

            <!-- Existing Meals List -->
            <?php if (!empty($wizard['meals'])): ?>
                <div class="admin-table-container" style="margin-bottom: 2rem;">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th><?= $isRtl ? 'نوع الوجبة' : 'Meal Type' ?></th>
                                <th><?= $isRtl ? 'اسم الوجبة / الوصف' : 'Meal Name' ?></th>
                                <th><?= $isRtl ? 'طريقة التقديم' : 'Category' ?></th>
                                <th><?= $isRtl ? 'وقت التقديم' : 'Serving Time' ?></th>
                                <th><?= $isRtl ? 'مشمول' : 'Included' ?></th>
                                <th><?= $isRtl ? 'إجراءات' : 'Actions' ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($wizard['meals'] as $m): ?>
                                <tr>
                                    <td>
                                        <span class="admin-badge" style="background: var(--admin-bg-badge); color: var(--admin-text-main); font-weight: 700;">
                                            <?= htmlspecialchars($isRtl ? ($m['type_name_ar'] ?? $m['type_code']) : ($m['type_name_en'] ?? $m['type_code'])) ?>
                                        </span>
                                    </td>
                                    <td><strong><?= htmlspecialchars($m['meal_name_ar']) ?></strong></td>
                                    <td><?= htmlspecialchars($m['meal_category']) ?></td>
                                    <td><?= htmlspecialchars($m['serving_time'] ?? '—') ?></td>
                                    <td>
                                        <span class="admin-badge <?= $m['included_in_price'] ? 'status-approved' : 'status-draft' ?>">
                                            <?= $m['included_in_price'] ? ($isRtl ? 'نعم' : 'Yes') : ($isRtl ? 'إضافي' : 'Extra') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($canEdit): ?>
                                            <form method="POST" action="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=meals') ?>" onsubmit="return confirm('<?= $isRtl ? 'هل أنت متأكد من رغبتك في حذف هذه الوجبة؟' : 'Are you sure you want to delete this meal?' ?>');" style="display: inline;">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete_meal">
                                                <input type="hidden" name="meal_id" value="<?= (int)$m['id'] ?>">
                                                <button type="submit" class="admin-icon-btn" style="color: #dc2626;" title="<?= $isRtl ? 'حذف' : 'Delete' ?>">
                                                    <?= icon('trash', 'icon-xs') ?>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div style="background: var(--admin-bg-muted); padding: 1.5rem; text-align: center; border-radius: 8px; margin-bottom: 2rem;">
                    <p style="margin: 0; color: var(--admin-text-muted); font-size: 0.9rem;">
                        <?= $isRtl ? 'لم يتم إضافة أي وجبات لهذه الحملة حتى الآن.' : 'No meals added yet.' ?>
                    </p>
                </div>
            <?php endif; ?>

            <!-- Add Meal Form -->
            <?php if ($canEdit): ?>
                <div style="background: var(--admin-bg-surface-elevated); padding: 1.5rem; border-radius: 10px; border: 1px solid var(--admin-border-subtle);">
                    <h3 style="font-size: 1rem; font-weight: 700; color: var(--admin-text-title); margin: 0 0 1rem;">
                        <?= $isRtl ? 'إضافة وجبة أو خدمة إعاشة' : 'Add Meal / Catering Service' ?>
                    </h3>
                    <form method="POST" action="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=meals') ?>">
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

    <!-- STEP 5: ADDITIONAL SERVICES -->
    <?php elseif ($currentStepKey === 'services'): ?>
        <section class="admin-card" style="padding: 1.75rem; border-radius: 14px; margin-bottom: 1.5rem;">
            <div style="border-bottom: 1px solid var(--admin-border-subtle); padding-bottom: 1rem; margin-bottom: 1.5rem;">
                <h2 style="font-size: 1.15rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 0.25rem;">
                    <?= $isRtl ? 'الخطوة 5: الخدمات الإضافية والمميزات' : 'Step 5: Additional Services & Amenities' ?>
                </h2>
                <p style="color: var(--admin-text-muted); font-size: 0.85rem; margin: 0;">
                    <?= $isRtl 
                        ? 'اختر الخدمات المتاحة لحملتك من قائمة الخدمات المعتمدة على منصة حجك.' 
                        : 'Select available services for your campaign from the real approved services catalog.' ?>
                </p>
            </div>

            <?php
            $selectedServiceIds = array_column($wizard['services'], 'service_id');
            ?>

            <form method="POST" action="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=services') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save_services">

                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 1rem; margin-bottom: 2rem;">
                    <?php foreach ($allServices as $srv): ?>
                        <?php $isChecked = in_array((int)$srv['id'], $selectedServiceIds, true); ?>
                        <label class="admin-card" style="padding: 1rem; display: flex; align-items: flex-start; gap: 0.85rem; border: 1.5px solid <?= $isChecked ? 'var(--admin-emerald)' : 'var(--admin-border-subtle)' ?>; cursor: pointer; transition: all var(--admin-transition);">
                            <input 
                                type="checkbox" 
                                name="services[]" 
                                value="<?= (int)$srv['id'] ?>" 
                                <?= $isChecked ? 'checked' : '' ?>
                                <?= !$canEdit ? 'disabled' : '' ?>
                                style="width: 18px; height: 18px; margin-top: 3px; accent-color: var(--admin-emerald);"
                            >
                            <div>
                                <strong style="display: block; font-size: 0.92rem; color: var(--admin-text-title); margin-bottom: 0.25rem;">
                                    <?= htmlspecialchars($isRtl ? $srv['name_ar'] : $srv['name_en']) ?>
                                </strong>
                                <span style="font-size: 0.78rem; color: var(--admin-text-muted);">
                                    <?= htmlspecialchars($srv['category'] ?? '') ?>
                                </span>
                            </div>
                        </label>
                    <?php endforeach; ?>
                </div>

                <?php if ($canEdit): ?>
                    <div style="display: flex; justify-content: flex-end; margin-bottom: 1.5rem;">
                        <button type="submit" class="admin-btn admin-btn-primary">
                            <?= icon('check', 'icon-xs') ?>
                            <span><?= $isRtl ? 'حفظ الخدمات المحددة' : 'Save Selected Services' ?></span>
                        </button>
                    </div>
                <?php endif; ?>
            </form>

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

    <!-- STEP 6: DOCUMENTS -->
    <?php elseif ($currentStepKey === 'documents'): ?>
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
                                    <td>
                                        <?php if ($canEdit): ?>
                                            <form method="POST" action="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=documents') ?>" onsubmit="return confirm('<?= $isRtl ? 'هل أنت متأكد من رغبتك في حذف هذا المستند؟' : 'Are you sure you want to delete this document?' ?>');" style="display: inline;">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete_document">
                                                <input type="hidden" name="document_id" value="<?= (int)$doc['id'] ?>">
                                                <button type="submit" class="admin-icon-btn" style="color: #dc2626;" title="<?= $isRtl ? 'حذف' : 'Delete' ?>">
                                                    <?= icon('trash', 'icon-xs') ?>
                                                </button>
                                            </form>
                                        <?php endif; ?>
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

    <!-- STEP 7: REVIEW & SUBMIT -->
    <?php elseif ($currentStepKey === 'review'): ?>
        <section class="admin-card" style="padding: 1.75rem; border-radius: 14px; margin-bottom: 1.5rem;">
            <div style="border-bottom: 1px solid var(--admin-border-subtle); padding-bottom: 1rem; margin-bottom: 1.5rem;">
                <h2 style="font-size: 1.15rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 0.25rem;">
                    <?= $isRtl ? 'الخطوة 7: مراجعة بيانات الحملة والإرسال للمراجعة والنشر' : 'Step 7: Campaign Review & Submit for Review' ?>
                </h2>
                <p style="color: var(--admin-text-muted); font-size: 0.85rem; margin: 0;">
                    <?= $isRtl 
                        ? 'تأكد من اكتمال كافة متطلبات الحملة قبل إرسالها إلى إدارة حجك للتدقيق والاعتماد.' 
                        : 'Review all campaign sections and details before submitting for official review.' ?>
                </p>
            </div>

            <!-- Mandatory Trust Pre-submission Notice -->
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

            <!-- Structured Review Summary -->
            <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.25rem; margin-bottom: 2rem;">
                <!-- 1. Basic Info Summary -->
                <div class="admin-card" style="padding: 1.25rem; border-radius: 10px;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem;">
                        <h4 style="margin: 0; font-size: 0.95rem; font-weight: 700; color: var(--admin-text-title);">
                            <?= $isRtl ? 'المعلومات الأساسية' : 'Basic Information' ?>
                        </h4>
                        <span class="admin-badge status-approved"><?= $isRtl ? 'مكتمل' : 'Complete' ?></span>
                    </div>
                    <ul style="list-style: none; padding: 0; margin: 0; font-size: 0.85rem; line-height: 1.8; color: var(--admin-text-main);">
                        <li><strong><?= $isRtl ? 'اسم الحملة:' : 'Campaign:' ?></strong> <?= htmlspecialchars($wizard['campaign_name_ar']) ?></li>
                        <li><strong><?= $isRtl ? 'الموسم:' : 'Season:' ?></strong> <?= htmlspecialchars((string)($wizard['season_year'] ?? '—')) ?></li>
                        <li><strong><?= $isRtl ? 'الشركة:' : 'Company:' ?></strong> <?= htmlspecialchars($wizard['company_name_ar'] ?? '—') ?></li>
                        <li>
                            <strong><?= $isRtl ? 'السعر المعلن:' : 'Declared Price:' ?></strong> 
                            <?= $wizard['price'] !== null ? number_format((float)$wizard['price'], 2) . ' SAR' : ($isRtl ? 'غير محدد' : 'Not specified') ?>
                            <em style="color: var(--admin-gold-dark); font-size: 0.78rem;"> (<?= $isRtl ? 'قيد المراجعة' : 'Pending review' ?>)</em>
                        </li>
                        <li>
                            <strong><?= $isRtl ? 'رقم التصريح:' : 'Permit Number:' ?></strong> 
                            <?= htmlspecialchars($wizard['permit_number'] ?? ($isRtl ? 'لم يدخل' : 'None')) ?>
                            <em style="color: var(--admin-gold-dark); font-size: 0.78rem;"> (<?= $isRtl ? 'غير معتمد' : 'Unverified' ?>)</em>
                        </li>
                    </ul>
                </div>

                <!-- 2. Accommodation Summary -->
                <div class="admin-card" style="padding: 1.25rem; border-radius: 10px;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem;">
                        <h4 style="margin: 0; font-size: 0.95rem; font-weight: 700; color: var(--admin-text-title);">
                            <?= $isRtl ? 'السكن والإقامة' : 'Accommodation' ?>
                        </h4>
                        <span class="admin-badge <?= $hasHousing ? 'status-approved' : 'status-draft' ?>">
                            <?= count($wizard['housing']) ?> <?= $isRtl ? 'مواقع' : 'Locations' ?>
                        </span>
                    </div>
                    <?php if ($hasHousing): ?>
                        <ul style="list-style: disc; padding-inline-start: 1.25rem; margin: 0; font-size: 0.85rem; line-height: 1.7;">
                            <?php foreach ($wizard['housing'] as $h): ?>
                                <li><?= htmlspecialchars($h['accommodation_name']) ?> (<?= htmlspecialchars($isRtl ? ($h['location_name_ar'] ?? '') : ($h['location_name_en'] ?? '')) ?>)</li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p style="margin: 0; color: var(--admin-text-muted); font-size: 0.85rem;">
                            <?= $isRtl ? 'لم يتم إضافة مقر سكن بعد.' : 'No accommodation added.' ?>
                        </p>
                    <?php endif; ?>
                </div>

                <!-- 3. Transportation Summary -->
                <div class="admin-card" style="padding: 1.25rem; border-radius: 10px;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem;">
                        <h4 style="margin: 0; font-size: 0.95rem; font-weight: 700; color: var(--admin-text-title);">
                            <?= $isRtl ? 'النقل والتنقل' : 'Transportation' ?>
                        </h4>
                        <span class="admin-badge <?= $hasTransport ? 'status-approved' : 'status-draft' ?>">
                            <?= count($wizard['transportation']) ?> <?= $isRtl ? 'مسارات' : 'Routes' ?>
                        </span>
                    </div>
                    <?php if ($hasTransport): ?>
                        <ul style="list-style: disc; padding-inline-start: 1.25rem; margin: 0; font-size: 0.85rem; line-height: 1.7;">
                            <?php foreach ($wizard['transportation'] as $t): ?>
                                <li><?= htmlspecialchars($t['origin']) ?> ← <?= htmlspecialchars($t['destination']) ?> (<?= htmlspecialchars($isRtl ? ($t['mode_name_ar'] ?? '') : ($t['mode_name_en'] ?? '')) ?>)</li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p style="margin: 0; color: var(--admin-text-muted); font-size: 0.85rem;">
                            <?= $isRtl ? 'لم يتم إضافة وسائل نقل بعد.' : 'No transportation added.' ?>
                        </p>
                    <?php endif; ?>
                </div>

                <!-- 4. Meals Summary -->
                <div class="admin-card" style="padding: 1.25rem; border-radius: 10px;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem;">
                        <h4 style="margin: 0; font-size: 0.95rem; font-weight: 700; color: var(--admin-text-title);">
                            <?= $isRtl ? 'الوجبات والإعاشة' : 'Meals' ?>
                        </h4>
                        <span class="admin-badge <?= $hasMeals ? 'status-approved' : 'status-draft' ?>">
                            <?= count($wizard['meals']) ?> <?= $isRtl ? 'وجبات' : 'Meals' ?>
                        </span>
                    </div>
                    <?php if ($hasMeals): ?>
                        <ul style="list-style: disc; padding-inline-start: 1.25rem; margin: 0; font-size: 0.85rem; line-height: 1.7;">
                            <?php foreach ($wizard['meals'] as $m): ?>
                                <li><?= htmlspecialchars($m['meal_name_ar']) ?> (<?= htmlspecialchars($isRtl ? ($m['type_name_ar'] ?? '') : ($m['type_name_en'] ?? '')) ?>)</li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p style="margin: 0; color: var(--admin-text-muted); font-size: 0.85rem;">
                            <?= $isRtl ? 'لم يتم إضافة وجبات بعد.' : 'No meals added.' ?>
                        </p>
                    <?php endif; ?>
                </div>

                <!-- 5. Additional Services -->
                <div class="admin-card" style="padding: 1.25rem; border-radius: 10px;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem;">
                        <h4 style="margin: 0; font-size: 0.95rem; font-weight: 700; color: var(--admin-text-title);">
                            <?= $isRtl ? 'الخدمات الإضافية' : 'Services' ?>
                        </h4>
                        <span class="admin-badge <?= $hasServices ? 'status-approved' : 'status-draft' ?>">
                            <?= count($wizard['services']) ?> <?= $isRtl ? 'خدمات' : 'Services' ?>
                        </span>
                    </div>
                    <?php if ($hasServices): ?>
                        <ul style="list-style: disc; padding-inline-start: 1.25rem; margin: 0; font-size: 0.85rem; line-height: 1.7;">
                            <?php foreach ($wizard['services'] as $s): ?>
                                <li><?= htmlspecialchars($isRtl ? ($s['service_name_ar'] ?? '') : ($s['service_name_en'] ?? '')) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p style="margin: 0; color: var(--admin-text-muted); font-size: 0.85rem;">
                            <?= $isRtl ? 'لم يتم تحديد خدمات إضافية.' : 'No services selected.' ?>
                        </p>
                    <?php endif; ?>
                </div>

                <!-- 6. Documents -->
                <div class="admin-card" style="padding: 1.25rem; border-radius: 10px;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem;">
                        <h4 style="margin: 0; font-size: 0.95rem; font-weight: 700; color: var(--admin-text-title);">
                            <?= $isRtl ? 'المستندات والتراخيص' : 'Documents' ?>
                        </h4>
                        <span class="admin-badge <?= $hasDocs ? 'status-approved' : 'status-draft' ?>">
                            <?= count($wizard['documents']) ?> <?= $isRtl ? 'ملفات' : 'Files' ?>
                        </span>
                    </div>
                    <?php if ($hasDocs): ?>
                        <ul style="list-style: disc; padding-inline-start: 1.25rem; margin: 0; font-size: 0.85rem; line-height: 1.7;">
                            <?php foreach ($wizard['documents'] as $d): ?>
                                <li><?= htmlspecialchars($d['original_filename']) ?> (<?= htmlspecialchars($d['document_type']) ?>)</li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p style="margin: 0; color: var(--admin-text-muted); font-size: 0.85rem;">
                            <?= $isRtl ? 'لم يتم رفع مستندات بعد.' : 'No documents uploaded.' ?>
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Review Actions -->
            <div class="wizard-actions">
                <a href="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=documents') ?>" class="admin-btn admin-btn-outline">
                    <?= icon('arrow-left', 'icon-xs') ?>
                    <span><?= $isRtl ? 'السابق: المستندات' : 'Previous: Documents' ?></span>
                </a>

                <?php if ($canEdit): ?>
                    <form method="POST" action="<?= base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=review') ?>" style="display: inline;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="submit_for_review">
                        <button type="submit" class="admin-btn admin-btn-primary" style="background: var(--admin-emerald); padding: 0.75rem 1.75rem; font-size: 1rem; font-weight: 800;">
                            <?= icon('send', 'icon-xs') ?>
                            <span><?= $isRtl ? 'إرسال للمراجعة والنشر' : 'Submit for Review & Publication' ?></span>
                        </button>
                    </form>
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
?>
