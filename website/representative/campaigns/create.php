<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Campaign Representative: Create New Campaign (Step 1: Basic Information)
 * 
 * Secure multi-step wizard for approved Campaign Representatives.
 * Strictly enforces:
 * - require_approved_representative()
 * - Representative ID derived exclusively server-side from session
 * - Company derived server-side (truthful blocking if missing)
 * - Atomic draft creation (visibility_status = 'draft', submission_status = 'draft')
 * - No direct publication or automatic verification
 * - Canonical current Hajj season
 * - Real campaign categories from database
 * - CSRF protection & PRG redirect pattern
 */

require_once dirname(__DIR__, 3) . '/backend/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/icons.php';

use HajjPlatform\Lang\I18n;
use HajjPlatform\Repositories\CampaignSubmissionRepository;

// Strictly Protected Guard: Only Approved Campaign Representatives
$user = require_approved_representative();
$repUserId = (int)$user['id'];

// If an ID is provided to create.php, redirect to canonical edit/wizard route
if (!empty($_GET['id'])) {
    $paramId = (int)$_GET['id'];
    $subRepo = new CampaignSubmissionRepository();
    $sub = $subRepo->getSubmissionByIdAndRep($paramId, $repUserId);
    $resolvedCampaignId = $sub ? (int)($sub['real_campaign_id'] ?? $sub['campaign_id'] ?? $paramId) : $paramId;
    header('Location: ' . base_url('website/representative/campaigns/edit.php?id=' . $resolvedCampaignId . '&step=basic'));
    exit;
}

$locale = I18n::getLocale();
$isRtl = I18n::isRtl();

$activeRepPage = 'new_campaign';
$siteTitle = $isRtl ? 'إنشاء حملة جديدة | بوابة ممثل الحملة' : 'Create New Campaign | Representative Portal';

$subRepo = new CampaignSubmissionRepository();

// Check if representative has an active registered company and its approval status
$company = $subRepo->getCompanyByRepresentativeId($repUserId);
$companyApprovalStatus = $company ? ($company['approval_status'] ?? 'draft') : 'no_company';
$isCompanyApproved = $company && $companyApprovalStatus === 'approved';

// Load real categories from campaign_categories table
$categories = $subRepo->getAvailableCategories();

// Canonical current Hajj season (no hardcoding)
$canonicalSeason = function_exists('get_current_hajj_season') ? get_current_hajj_season() : 2027;
$canonicalHijri = function_exists('get_current_hajj_season_hijri') ? get_current_hajj_season_hijri() : '1448';

$errors = [];
$formData = [
    'campaign_name_ar'                  => '',
    'campaign_name_en'                  => '',
    'category_id'                       => '',
    'season_year'                       => $canonicalSeason,
    'price'                             => '',
    'permit_number'                     => '',
    'official_external_registration_url'=> '',
    'description_ar'                    => '',
    'description_en'                    => '',
];

// Handle POST: Create Campaign Draft (strictly requires approved company)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isCompanyApproved) {
    if (!verify_csrf($_POST['_csrf_token'] ?? null)) {
        $errors['csrf'] = $isRtl 
            ? 'انتهت صلاحية جلسة الأمان، يرجى إعادة المحاولة.' 
            : 'Security token expired. Please try again.';
    } else {
        // Collect and normalize safe input
        $formData['campaign_name_ar'] = trim((string)($_POST['campaign_name_ar'] ?? ''));
        $formData['campaign_name_en'] = trim((string)($_POST['campaign_name_en'] ?? ''));
        $formData['category_id'] = trim((string)($_POST['category_id'] ?? ''));
        $formData['price'] = trim((string)($_POST['price'] ?? ''));
        $formData['permit_number'] = trim((string)($_POST['permit_number'] ?? ''));
        $formData['official_external_registration_url'] = trim((string)($_POST['official_external_registration_url'] ?? ''));
        $formData['description_ar'] = trim((string)($_POST['description_ar'] ?? ''));
        $formData['description_en'] = trim((string)($_POST['description_en'] ?? ''));

        // Validation: Campaign Name (Arabic)
        if ($formData['campaign_name_ar'] === '') {
            $errors['campaign_name_ar'] = $isRtl 
                ? 'اسم الحملة باللغة العربية مطلوب.' 
                : 'Campaign name in Arabic is required.';
        } elseif (mb_strlen($formData['campaign_name_ar']) > 255) {
            $errors['campaign_name_ar'] = $isRtl 
                ? 'اسم الحملة يجب ألا يتجاوز 255 حرفاً.' 
                : 'Campaign name must not exceed 255 characters.';
        }

        // Validation: Campaign Name (English)
        if ($formData['campaign_name_en'] !== '' && mb_strlen($formData['campaign_name_en']) > 255) {
            $errors['campaign_name_en'] = $isRtl 
                ? 'اسم الحملة بالإنجليزية يجب ألا يتجاوز 255 حرفاً.' 
                : 'Campaign name in English must not exceed 255 characters.';
        }

        // Validation: Category ID (must be active if assigned)
        if ($formData['category_id'] !== '') {
            $catIdVal = (int)$formData['category_id'];
            $matchingCat = array_filter($categories, fn($c) => (int)$c['id'] === $catIdVal && (int)($c['is_active'] ?? 1) === 1);
            if (empty($matchingCat)) {
                $errors['category_id'] = $isRtl 
                    ? 'التصنيف المختار غير صالح أو غير متاح حالياً.' 
                    : 'The selected category is invalid or currently unavailable.';
            }
        }

        // Validation: Price
        if ($formData['price'] !== '') {
            if (!is_numeric($formData['price']) || (float)$formData['price'] < 0) {
                $errors['price'] = $isRtl 
                    ? 'يرجى إدخال مبلغ صحيح وموجب للسعر.' 
                    : 'Please enter a valid positive numeric amount for price.';
            }
        }

        // Validation: Permit Number
        if ($formData['permit_number'] !== '' && mb_strlen($formData['permit_number']) > 100) {
            $errors['permit_number'] = $isRtl 
                ? 'رقم التصريح يجب ألا يتجاوز 100 حرف.' 
                : 'Permit number must not exceed 100 characters.';
        }

        // Validation: Official URL
        if ($formData['official_external_registration_url'] !== '') {
            $url = $formData['official_external_registration_url'];
            if (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('#^https://#i', $url)) {
                $errors['official_external_registration_url'] = $isRtl 
                    ? 'يرجى إدخال رابط آمن وصحيح يبدأ بـ https://' 
                    : 'Please enter a valid secure URL starting with https://';
            } elseif (strlen($url) > 500) {
                $errors['official_external_registration_url'] = $isRtl 
                    ? 'الرابط يجب ألا يتجاوز 500 حرف.' 
                    : 'URL must not exceed 500 characters.';
            }
        }

        // If no validation errors, create campaign draft atomically
        if (empty($errors)) {
            $createData = [
                'campaign_name_ar'                  => $formData['campaign_name_ar'],
                'campaign_name_en'                  => $formData['campaign_name_en'] !== '' ? $formData['campaign_name_en'] : null,
                'category_id'                       => !empty($formData['category_id']) ? (int)$formData['category_id'] : null,
                'season_year'                       => $canonicalSeason,
                'price'                             => $formData['price'] !== '' ? (float)$formData['price'] : null,
                'permit_number'                     => $formData['permit_number'] !== '' ? $formData['permit_number'] : null,
                'official_external_registration_url'=> $formData['official_external_registration_url'] !== '' ? $formData['official_external_registration_url'] : null,
                'description_ar'                    => $formData['description_ar'] !== '' ? $formData['description_ar'] : null,
                'description_en'                    => $formData['description_en'] !== '' ? $formData['description_en'] : null,
            ];

            $result = $subRepo->createDraftCampaign($repUserId, $createData);

            if ($result['success'] && !empty($result['campaign_id'])) {
                $newCampaignId = (int)$result['campaign_id'];
                $mediaService = new \HajjPlatform\Services\MediaService();
                $mediaWarnings = [];

                // 1. Attach Cover Image if uploaded
                if (isset($_FILES['cover_image']) && is_array($_FILES['cover_image']) && ($_FILES['cover_image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                    $coverRes = $mediaService->handleUpload(
                        $newCampaignId,
                        'campaign',
                        $newCampaignId,
                        'cover',
                        $_FILES['cover_image'],
                        ['alt_ar' => $formData['campaign_name_ar'], 'alt_en' => $formData['campaign_name_en']],
                        $repUserId,
                        true
                    );
                    if (!$coverRes['success']) {
                        $mediaWarnings[] = ($isRtl ? 'تعذر رفع صورة الغلاف: ' : 'Failed to upload cover: ') . $coverRes['message'];
                    }
                }

                // 2. Attach Gallery Images if uploaded
                if (isset($_FILES['gallery_images']) && is_array($_FILES['gallery_images']['name'])) {
                    $galNames = $_FILES['gallery_images']['name'];
                    $count = count($galNames);
                    for ($i = 0; $i < $count; $i++) {
                        if (($_FILES['gallery_images']['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                            $singleGal = [
                                'name'     => $_FILES['gallery_images']['name'][$i],
                                'type'     => $_FILES['gallery_images']['type'][$i] ?? '',
                                'tmp_name' => $_FILES['gallery_images']['tmp_name'][$i],
                                'error'    => $_FILES['gallery_images']['error'][$i],
                                'size'     => $_FILES['gallery_images']['size'][$i],
                            ];
                            $galRes = $mediaService->handleUpload(
                                $newCampaignId,
                                'campaign',
                                $newCampaignId,
                                'gallery',
                                $singleGal,
                                [],
                                $repUserId,
                                false
                            );
                            if (!$galRes['success']) {
                                $mediaWarnings[] = ($isRtl ? 'تعذر رفع إحدى صور المعرض: ' : 'Failed to upload gallery image: ') . $galRes['message'];
                            }
                        }
                    }
                }

                if (!empty($mediaWarnings)) {
                    \HajjPlatform\Core\Session::set('rep_flash', [
                        'type' => 'warning',
                        'message' => implode(' | ', $mediaWarnings),
                    ]);
                    $redirectUrl = base_url('website/representative/campaigns/edit.php?id=' . $newCampaignId . '&step=basic&created=1');
                } else {
                    $redirectUrl = base_url('website/representative/campaigns/edit.php?id=' . $newCampaignId . '&step=accommodation&created=1');
                }
                header('Location: ' . $redirectUrl);
                exit;
            } else {
                $errors['general'] = $result['message'] ?? ($isRtl ? 'حدث خطأ أثناء حفظ المسودة.' : 'Failed to save draft.');
            }
        }
    }
}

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
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'إنشاء حملة جديدة' : 'Create New Campaign' ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('plus', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'إنشاء حملة جديدة' : 'Create New Campaign' ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl 
                    ? 'أدخل بيانات الحملة واحفظها كمسودة، ثم أكمل الخدمات والمستندات قبل إرسالها للمراجعة.' 
                    : 'Enter the campaign information and save it as a draft, then complete its services and documents before submitting it for review.' ?>
            </p>
        </div>
    </header>

    <?php if (!$isCompanyApproved): ?>
        <?php
        // Resolve state details for blocking notice
        $blockIcon = 'building';
        $blockTitle = $isRtl ? 'يلزم إضافة بيانات المنشأة أولاً' : 'Company Profile Required';
        $blockDesc = $isRtl ? 'أضف بيانات منشأتك أولاً قبل إنشاء حملة.' : 'Please add your company profile before creating a campaign.';
        $blockCtaText = $isRtl ? 'إضافة بيانات المنشأة' : 'Add Company Profile';
        $badgeClass = 'status-pending';

        if ($companyApprovalStatus === 'draft') {
            $blockIcon = 'edit';
            $blockTitle = $isRtl ? 'بيانات المنشأة مسودة' : 'Company Profile Draft';
            $blockDesc = $isRtl ? 'بيانات منشأتك محفوظة كمسودة ولم تُرسل للمراجعة بعد.' : 'Your company profile is saved as a draft and has not been submitted for review yet.';
            $blockCtaText = $isRtl ? 'استكمال بيانات المنشأة' : 'Complete Company Profile';
        } elseif (in_array($companyApprovalStatus, ['submitted', 'under_review'], true)) {
            $blockIcon = 'clock';
            $blockTitle = $isRtl ? 'بيانات المنشأة قيد المراجعة' : 'Company Profile Under Review';
            $blockDesc = $isRtl ? 'بيانات منشأتك قيد مراجعة الإدارة.' : 'Your company profile is currently being reviewed by administration.';
            $blockCtaText = $isRtl ? 'عرض بيانات المنشأة' : 'View Company Profile';
        } elseif ($companyApprovalStatus === 'changes_requested') {
            $blockIcon = 'shield-alert';
            $blockTitle = $isRtl ? 'مطلوب تعديلات على المنشأة' : 'Changes Requested';
            $blockDesc = $isRtl ? 'طلبت الإدارة تعديلات على بيانات المنشأة.' : 'The administration has requested updates to your company profile.';
            $blockCtaText = $isRtl ? 'مراجعة التعديلات المطلوبة' : 'Review Requested Changes';
        } elseif ($companyApprovalStatus === 'rejected') {
            $blockIcon = 'x-circle';
            $blockTitle = $isRtl ? 'تم رفض اعتماد المنشأة' : 'Company Profile Rejected';
            $blockDesc = $isRtl ? 'تم رفض طلب اعتماد المنشأة.' : 'Your company profile approval request was rejected.';
            $blockCtaText = $isRtl ? 'عرض سبب الرفض' : 'View Rejection Reason';
        }
        ?>
        <!-- Truthful Blocking State: Company approval required -->
        <section class="admin-card" style="padding: 2.5rem 1.5rem; text-align: center; max-width: 680px; margin: 1.5rem auto;">
            <div style="width: 64px; height: 64px; border-radius: 50%; background: var(--admin-gold-subtle); color: var(--admin-gold-dark); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 1.25rem;">
                <?= icon($blockIcon, 'icon-lg') ?>
            </div>
            <h2 style="font-size: 1.25rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 0.75rem;">
                <?= htmlspecialchars($blockTitle, ENT_QUOTES, 'UTF-8') ?>
            </h2>
            <p style="color: var(--admin-text-muted); font-size: 0.95rem; line-height: 1.6; margin: 0 0 1.75rem;">
                <?= htmlspecialchars($blockDesc, ENT_QUOTES, 'UTF-8') ?>
            </p>
            <div style="display: flex; gap: 0.75rem; justify-content: center; flex-wrap: wrap;">
                <a href="<?= base_url('website/representative/company/index.php') ?>" class="admin-btn admin-btn-primary">
                    <?= icon('building', 'icon-xs') ?>
                    <span><?= htmlspecialchars($blockCtaText, ENT_QUOTES, 'UTF-8') ?></span>
                </a>
                <a href="<?= base_url('website/representative/campaigns/index.php') ?>" class="admin-btn admin-btn-outline">
                    <?= icon('campaigns', 'icon-xs') ?>
                    <span><?= $isRtl ? 'العودة إلى حملاتي' : 'Return to My Campaigns' ?></span>
                </a>
            </div>
        </section>
    <?php else: ?>
        <!-- 7-Step Horizontal Stepper -->
        <nav class="wizard-stepper-card" aria-label="<?= $isRtl ? 'مراحل إنشاء الحملة' : 'Campaign Creation Steps' ?>">
            <ol class="wizard-stepper">
                <!-- Step 1: Active -->
                <li class="wizard-step-node is-active" aria-current="step">
                    <span class="wizard-step-indicator">1</span>
                    <div class="wizard-step-content">
                        <span class="wizard-step-title"><?= $isRtl ? 'المعلومات الأساسية' : 'Basic Information' ?></span>
                        <span class="wizard-step-sub"><?= $isRtl ? 'الخطوة الحالية' : 'Current Step' ?></span>
                    </div>
                </li>
                <li class="wizard-step-connector" aria-hidden="true"></li>

                <!-- Step 2: Future -->
                <li class="wizard-step-node">
                    <span class="wizard-step-indicator">2</span>
                    <div class="wizard-step-content">
                        <span class="wizard-step-title"><?= $isRtl ? 'السكن والإقامة' : 'Accommodation' ?></span>
                        <span class="wizard-step-sub"><?= $isRtl ? 'قيد الانتظار' : 'Pending' ?></span>
                    </div>
                </li>
                <li class="wizard-step-connector" aria-hidden="true"></li>

                <!-- Step 3: Future -->
                <li class="wizard-step-node">
                    <span class="wizard-step-indicator">3</span>
                    <div class="wizard-step-content">
                        <span class="wizard-step-title"><?= $isRtl ? 'النقل والتنقل' : 'Transportation' ?></span>
                        <span class="wizard-step-sub"><?= $isRtl ? 'قيد الانتظار' : 'Pending' ?></span>
                    </div>
                </li>
                <li class="wizard-step-connector" aria-hidden="true"></li>

                <!-- Step 4: Future -->
                <li class="wizard-step-node">
                    <span class="wizard-step-indicator">4</span>
                    <div class="wizard-step-content">
                        <span class="wizard-step-title"><?= $isRtl ? 'الوجبات والإعاشة' : 'Meals' ?></span>
                        <span class="wizard-step-sub"><?= $isRtl ? 'قيد الانتظار' : 'Pending' ?></span>
                    </div>
                </li>
                <li class="wizard-step-connector" aria-hidden="true"></li>

                <!-- Step 5: Future -->
                <li class="wizard-step-node">
                    <span class="wizard-step-indicator">5</span>
                    <div class="wizard-step-content">
                        <span class="wizard-step-title"><?= $isRtl ? 'الخدمات الإضافية' : 'Additional Services' ?></span>
                        <span class="wizard-step-sub"><?= $isRtl ? 'قيد الانتظار' : 'Pending' ?></span>
                    </div>
                </li>
                <li class="wizard-step-connector" aria-hidden="true"></li>

                <!-- Step 6: Future -->
                <li class="wizard-step-node">
                    <span class="wizard-step-indicator">6</span>
                    <div class="wizard-step-content">
                        <span class="wizard-step-title"><?= $isRtl ? 'المستندات' : 'Documents' ?></span>
                        <span class="wizard-step-sub"><?= $isRtl ? 'قيد الانتظار' : 'Pending' ?></span>
                    </div>
                </li>
                <li class="wizard-step-connector" aria-hidden="true"></li>

                <!-- Step 7: Future -->
                <li class="wizard-step-node">
                    <span class="wizard-step-indicator">7</span>
                    <div class="wizard-step-content">
                        <span class="wizard-step-title"><?= $isRtl ? 'المراجعة والإرسال' : 'Review & Submit' ?></span>
                        <span class="wizard-step-sub"><?= $isRtl ? 'قيد الانتظار' : 'Pending' ?></span>
                    </div>
                </li>
            </ol>
        </nav>

        <!-- Trust & Verification Notice -->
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

        <!-- General Form Errors (if any) -->
        <?php if (!empty($errors['general']) || !empty($errors['csrf'])): ?>
            <div class="admin-card" style="padding: 1rem 1.25rem; background: rgba(220, 38, 38, 0.08); border: 1px solid rgba(220, 38, 38, 0.3); margin-bottom: 1.5rem; color: #dc2626; border-radius: 8px;">
                <p style="margin: 0; font-size: 0.9rem; font-weight: 600;">
                    <?= htmlspecialchars($errors['general'] ?? $errors['csrf'], ENT_QUOTES, 'UTF-8') ?>
                </p>
            </div>
        <?php endif; ?>

        <!-- Step 1 Form Card -->
        <section class="admin-card" style="padding: 2rem 1.75rem; border-radius: 14px;">
            <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid var(--admin-border-subtle); padding-bottom: 1.25rem; margin-bottom: 1.75rem; flex-wrap: wrap; gap: 0.75rem;">
                <div>
                    <h2 style="font-size: 1.15rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 0.25rem;">
                        <?= $isRtl ? 'الخطوة 1: المعلومات الأساسية للحملة' : 'Step 1: Basic Campaign Information' ?>
                    </h2>
                    <p style="color: var(--admin-text-muted); font-size: 0.85rem; margin: 0;">
                        <?= $isRtl 
                            ? 'أدخل بيانات الحملة وسعرها وتصنيفها ليتم إنشاء مسودة الحملة والطلب المعتمد.' 
                            : 'Enter basic campaign details, price, and category to initialize the draft campaign and submission.' ?>
                    </p>
                </div>
                <!-- Linked Company Badge (Derived Server-side) -->
                <div style="display: inline-flex; align-items: center; gap: 0.5rem; background: var(--admin-bg-badge); padding: 0.4rem 0.85rem; border-radius: 20px; border: 1px solid var(--admin-border-subtle); font-size: 0.82rem; color: var(--admin-text-main);">
                    <?= icon('building', 'icon-xs') ?>
                    <span><?= $isRtl ? 'الشركة التابعة:' : 'Affiliated Company:' ?></span>
                    <strong style="color: var(--admin-emerald);"><?= htmlspecialchars($isRtl ? $company['name_ar'] : ($company['name_en'] ?: $company['name_ar']), ENT_QUOTES, 'UTF-8') ?></strong>
                </div>
            </div>

            <form method="POST" action="<?= base_url('website/representative/campaigns/create.php') ?>" enctype="multipart/form-data" novalidate>
                <?= csrf_field() ?>

                <div class="wizard-form-grid">
                    <!-- Campaign Name (Arabic) -->
                    <div>
                        <label for="campaign_name_ar" class="wizard-label">
                            <?= $isRtl ? 'اسم الحملة (بالعربية)' : 'Campaign Name (Arabic)' ?>
                            <span class="required-mark">*</span>
                        </label>
                        <input 
                            type="text" 
                            id="campaign_name_ar" 
                            name="campaign_name_ar" 
                            class="wizard-input <?= !empty($errors['campaign_name_ar']) ? 'is-invalid' : '' ?>" 
                            value="<?= htmlspecialchars($formData['campaign_name_ar'], ENT_QUOTES, 'UTF-8') ?>" 
                            maxlength="255" 
                            required 
                            placeholder="<?= $isRtl ? 'مثال: حملة الهدى لحجاج الداخل' : 'e.g. Al-Huda Domestic Pilgrims Campaign' ?>"
                        >
                        <?php if (!empty($errors['campaign_name_ar'])): ?>
                            <div class="wizard-error-text"><?= htmlspecialchars($errors['campaign_name_ar'], ENT_QUOTES, 'UTF-8') ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Campaign Name (English) -->
                    <div>
                        <label for="campaign_name_en" class="wizard-label">
                            <?= $isRtl ? 'اسم الحملة (بالإنجليزية)' : 'Campaign Name (English)' ?>
                        </label>
                        <input 
                            type="text" 
                            id="campaign_name_en" 
                            name="campaign_name_en" 
                            class="wizard-input <?= !empty($errors['campaign_name_en']) ? 'is-invalid' : '' ?>" 
                            value="<?= htmlspecialchars($formData['campaign_name_en'], ENT_QUOTES, 'UTF-8') ?>" 
                            maxlength="255" 
                            placeholder="<?= $isRtl ? 'مثال: Al-Huda Hajj Campaign' : 'e.g. Al-Huda Hajj Campaign' ?>"
                        >
                        <?php if (!empty($errors['campaign_name_en'])): ?>
                            <div class="wizard-error-text"><?= htmlspecialchars($errors['campaign_name_en'], ENT_QUOTES, 'UTF-8') ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Hajj Season (Canonical Platform Value) -->
                    <div>
                        <label for="season_year" class="wizard-label">
                            <?= $isRtl ? 'موسم الحج' : 'Hajj Season' ?>
                        </label>
                        <input 
                            type="text" 
                            id="season_year" 
                            name="season_year" 
                            class="wizard-input" 
                            value="<?= htmlspecialchars((string)$canonicalSeason . ' م (' . $canonicalHijri . ' هـ)', ENT_QUOTES, 'UTF-8') ?>" 
                            readonly 
                            style="background: var(--admin-bg-muted); cursor: not-allowed; font-weight: 700; color: var(--admin-emerald);"
                        >
                        <div class="wizard-helper-text">
                            <?= $isRtl ? 'يتم تعيين الموسم الحالي تلقائياً وفق الإعدادات النظامية للمنصة.' : 'Automatically assigned to current season based on platform settings.' ?>
                        </div>
                    </div>

                    <!-- Campaign Category (Loaded from campaign_categories) -->
                    <div>
                        <label for="category_id" class="wizard-label">
                            <?= $isRtl ? 'تصنيف الحملة' : 'Campaign Category' ?>
                        </label>
                        <select 
                            id="category_id" 
                            name="category_id" 
                            class="wizard-select <?= !empty($errors['category_id']) ? 'is-invalid' : '' ?>"
                            <?= empty($categories) ? 'disabled' : '' ?>
                        >
                            <?php if (empty($categories)): ?>
                                <option value="" disabled selected><?= $isRtl ? 'لا توجد تصنيفات حملات متاحة حالياً' : 'No campaign categories are currently available' ?></option>
                            <?php else: ?>
                                <option value=""><?= $isRtl ? '-- اختر تصنيف الحملة --' : '-- Select Campaign Category --' ?></option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= (int)$cat['id'] ?>" <?= (string)$formData['category_id'] === (string)$cat['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($isRtl ? $cat['name_ar'] : (!empty($cat['name_en']) ? $cat['name_en'] : $cat['name_ar']), ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                        <div class="wizard-helper-text" style="font-size: 0.8rem; color: var(--admin-text-muted, #64748b); margin-top: 0.35rem;">
                            <?= $isRtl 
                                ? 'يتم تحديد تصنيفات الحملات من قبل إدارة المنصة.' 
                                : 'Campaign categories are managed by the platform administration.' ?>
                        </div>
                        <?php if (!empty($errors['category_id'])): ?>
                            <div class="wizard-error-text"><?= htmlspecialchars($errors['category_id'], ENT_QUOTES, 'UTF-8') ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Declared Price with Trust Rule Helper -->
                    <div>
                        <label for="price" class="wizard-label">
                            <?= $isRtl ? 'السعر المعلن (ر.س)' : 'Declared Price (SAR)' ?>
                        </label>
                        <input 
                            type="number" 
                            step="0.01" 
                            min="0" 
                            id="price" 
                            name="price" 
                            class="wizard-input <?= !empty($errors['price']) ? 'is-invalid' : '' ?>" 
                            value="<?= htmlspecialchars($formData['price'], ENT_QUOTES, 'UTF-8') ?>" 
                            placeholder="<?= $isRtl ? 'مثال: 12500' : 'e.g. 12500' ?>"
                        >
                        <!-- Mandatory Trust Rule Helper Text -->
                        <div class="wizard-helper-text is-warning">
                            <?= $isRtl 
                                ? 'سيتم عرض السعر للعامة فقط وفق حالة التحقق المعتمدة من الإدارة.' 
                                : 'The price will be displayed publicly only according to the verification status approved by administration.' ?>
                        </div>
                        <?php if (!empty($errors['price'])): ?>
                            <div class="wizard-error-text"><?= htmlspecialchars($errors['price'], ENT_QUOTES, 'UTF-8') ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Permit Number (Unverified) -->
                    <div>
                        <label for="permit_number" class="wizard-label">
                            <?= $isRtl ? 'رقم التصريح' : 'Permit Number' ?>
                        </label>
                        <input 
                            type="text" 
                            id="permit_number" 
                            name="permit_number" 
                            class="wizard-input <?= !empty($errors['permit_number']) ? 'is-invalid' : '' ?>" 
                            value="<?= htmlspecialchars($formData['permit_number'], ENT_QUOTES, 'UTF-8') ?>" 
                            maxlength="100" 
                            placeholder="<?= $isRtl ? 'مثال: HAJJ-1448-XXXX' : 'e.g. HAJJ-1448-XXXX' ?>"
                        >
                        <div class="wizard-helper-text">
                            <?= $isRtl ? 'بيانات غير معتمدة مبدئياً وتخضع لمراجعة الإدارة للتحقق من السجلات الرسمية.' : 'Initially unverified data subject to administrative audit against official records.' ?>
                        </div>
                        <?php if (!empty($errors['permit_number'])): ?>
                            <div class="wizard-error-text"><?= htmlspecialchars($errors['permit_number'], ENT_QUOTES, 'UTF-8') ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Official Website / Registration URL -->
                    <div class="wizard-form-full">
                        <label for="official_external_registration_url" class="wizard-label">
                            <?= $isRtl ? 'رابط التسجيل أو الموقع الرسمي' : 'Official Registration or Website URL' ?>
                        </label>
                        <input 
                            type="url" 
                            id="official_external_registration_url" 
                            name="official_external_registration_url" 
                            class="wizard-input <?= !empty($errors['official_external_registration_url']) ? 'is-invalid' : '' ?>" 
                            value="<?= htmlspecialchars($formData['official_external_registration_url'], ENT_QUOTES, 'UTF-8') ?>" 
                            maxlength="500" 
                            placeholder="https://example.com/hajj-registration"
                        >
                        <div class="wizard-helper-text">
                            <?= $isRtl ? 'يجب أن يبدأ الرابط بـ https:// وسيتم التحقق منه قبل اعتماده كرابط رسمي.' : 'Must start with https:// and will be checked prior to being labeled as official.' ?>
                        </div>
                        <?php if (!empty($errors['official_external_registration_url'])): ?>
                            <div class="wizard-error-text"><?= htmlspecialchars($errors['official_external_registration_url'], ENT_QUOTES, 'UTF-8') ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Description (Arabic) -->
                    <div class="wizard-form-full">
                        <label for="description_ar" class="wizard-label">
                            <?= $isRtl ? 'وصف الحملة (بالعربية)' : 'Campaign Description (Arabic)' ?>
                        </label>
                        <textarea 
                            id="description_ar" 
                            name="description_ar" 
                            class="wizard-textarea" 
                            rows="4" 
                            placeholder="<?= $isRtl ? 'اكتب نبذة توضيحية عن خدمات ومميزات الحملة...' : 'Write an overview of campaign features and services...' ?>"
                        ><?= htmlspecialchars($formData['description_ar'], ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>

                    <!-- Description (English) -->
                    <div class="wizard-form-full">
                        <label for="description_en" class="wizard-label">
                            <?= $isRtl ? 'وصف الحملة (بالإنجليزية)' : 'Campaign Description (English)' ?>
                        </label>
                        <textarea 
                            id="description_en" 
                            name="description_en" 
                            class="wizard-textarea" 
                            rows="3" 
                            placeholder="<?= $isRtl ? 'Write a brief description in English...' : 'Write a brief description in English...' ?>"
                        ><?= htmlspecialchars($formData['description_en'], ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>

                    <!-- Primary Campaign Cover Image -->
                    <div class="wizard-form-full" style="border-top: 1px solid var(--admin-border-subtle); padding-top: 1.5rem; margin-top: 1rem;">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.5rem; flex-wrap: wrap; gap: 0.5rem;">
                            <label for="cover_image" class="wizard-label" style="margin-bottom: 0; font-size: 1rem; font-weight: 800; display: flex; align-items: center; gap: 0.5rem;">
                                <?= icon('image', 'icon-sm') ?>
                                <span><?= $isRtl ? 'صورة الغلاف الرئيسية' : 'Primary Cover Image' ?></span>
                                <span class="admin-badge" style="background: rgba(180, 142, 63, 0.15); color: #8a6822; font-size: 0.75rem; font-weight: 700; padding: 0.15rem 0.55rem; border-radius: 4px;">
                                    <?= $isRtl ? 'إلزامي للاعتماد' : 'Required for Approval' ?>
                                </span>
                            </label>
                        </div>
                        <p style="color: var(--admin-text-muted); font-size: 0.85rem; margin: 0 0 0.75rem;">
                            <?= $isRtl 
                                ? 'صورة الغلاف هي الهوية البصرية الرئيسية للحملة في دليل الحج، بطاقات البحث، والصفحة التعريفية.' 
                                : 'The cover image serves as the main visual banner in the directory, search cards, and campaign profile.' ?>
                        </p>
                        <input 
                            type="file" 
                            id="cover_image" 
                            name="cover_image" 
                            accept="image/jpeg,image/png,image/webp" 
                            class="wizard-input"
                        >
                        <div class="wizard-helper-text">
                            <?= $isRtl ? 'الصيغ المدعومة: JPG, PNG, WEBP (الحد الأقصى 5 ميجابايت). يمكن رفعها الآن أو تعديلها لاحقاً.' : 'Supported formats: JPG, PNG, WEBP (Max 5MB). Can be uploaded now or updated later.' ?>
                        </div>
                    </div>

                    <!-- Campaign Images (General Gallery) -->
                    <div class="wizard-form-full" style="border-top: 1px solid var(--admin-border-subtle); padding-top: 1.5rem; margin-top: 1rem;">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.5rem; flex-wrap: wrap; gap: 0.5rem;">
                            <label for="gallery_images" class="wizard-label" style="margin-bottom: 0; font-size: 1rem; font-weight: 800; display: flex; align-items: center; gap: 0.5rem;">
                                <?= icon('image', 'icon-sm') ?>
                                <span><?= $isRtl ? 'صور الحملة' : 'Campaign Images' ?></span>
                                <span class="admin-badge" style="background: var(--admin-bg-badge); color: var(--admin-text-muted); font-size: 0.75rem; font-weight: 700; padding: 0.15rem 0.55rem; border-radius: 4px;">
                                    <?= $isRtl ? 'اختياري' : 'Optional' ?>
                                </span>
                            </label>
                        </div>
                        <p style="color: var(--admin-text-muted); font-size: 0.85rem; margin: 0 0 0.75rem;">
                            <?= $isRtl 
                                ? 'أضف صوراً إضافية لمعرض الحملة العام.' 
                                : 'Add additional photos for the general campaign gallery.' ?>
                        </p>
                        <input 
                            type="file" 
                            id="gallery_images" 
                            name="gallery_images[]" 
                            multiple 
                            accept="image/jpeg,image/png,image/webp" 
                            class="wizard-input"
                        >
                        <div class="wizard-helper-text">
                            <?= $isRtl ? 'يمكنك تحديد عدة صور معاً (الحد الأقصى لكل صورة 5 ميجابايت).' : 'You can select multiple photos at once (Max 5MB per photo).' ?>
                        </div>
                    </div>
                </div>

                <!-- Wizard Actions -->
                <div class="wizard-actions">
                    <a href="<?= base_url('website/representative/campaigns/index.php') ?>" class="admin-btn admin-btn-outline">
                        <?= icon('x', 'icon-xs') ?>
                        <span><?= $isRtl ? 'إلغاء' : 'Cancel' ?></span>
                    </a>
                    <button type="submit" class="admin-btn admin-btn-primary">
                        <?= icon('arrow-right', 'icon-xs') ?>
                        <span><?= $isRtl ? 'حفظ المسودة والمتابعة' : 'Save Draft & Continue' ?></span>
                    </button>
                </div>
            </form>
        </section>
    <?php endif; ?>
</div>

<?php
require_once dirname(__DIR__) . '/includes/layout-end.php';
?>
