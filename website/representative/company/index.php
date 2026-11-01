<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Campaign Representative: Company / Organization Profile
 * 
 * Strict Multi-State Company Profile & Review Lifecycle:
 * - No Company (Create Draft)
 * - Draft (Edit & Submit for Review)
 * - Submitted / Under Review (Read-only waiting state)
 * - Changes Requested (Feedback display & Resubmit)
 * - Approved (Read-only summary + Unlocks Campaign Creation)
 * - Rejected (Rejection notice display)
 * 
 * Invariants:
 * - Strictly guarded by require_approved_representative()
 * - representative_id derived server-side from session (no spoofing)
 * - CSRF protected with POST-Redirect-Get
 * - Field-level validation preserving safe submitted values
 */

require_once dirname(__DIR__, 3) . '/backend/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/icons.php';

use HajjPlatform\Lang\I18n;
use HajjPlatform\Repositories\CompanyRepository;

$user = require_approved_representative();
$repUserId = (int)$user['id'];

$locale = I18n::getLocale();
$isRtl = I18n::isRtl();

$activeRepPage = 'company_profile';
$siteTitle = $isRtl ? 'بيانات المنشأة | بوابة ممثل الحملة' : 'Company Profile | Representative Portal';

$companyRepo = new CompanyRepository();
$company = $companyRepo->getCompanyByRepresentativeId($repUserId);

$status = $company ? ($company['approval_status'] ?? 'draft') : 'no_company';
$canEdit = in_array($status, ['no_company', 'draft', 'changes_requested'], true);

$message = null;
$messageType = 'success';
$errors = [];

// Form values initialization
$formData = [
    'name_ar'                        => $company['name_ar'] ?? '',
    'name_en'                        => $company['name_en'] ?? '',
    'commercial_registration_number' => $company['commercial_registration_number'] ?? '',
    'license_number'                 => $company['license_number'] ?? '',
    'establishment_year'             => $company['establishment_year'] ?? '',
    'official_website_url'           => $company['official_website_url'] ?? '',
    'official_email'                 => $company['official_email'] ?? '',
    'official_phone'                 => $company['official_phone'] ?? '',
    'headquarters_city'              => $company['headquarters_city'] ?? '',
    'address'                        => $company['address'] ?? '',
];

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canEdit) {
    if (!verify_csrf($_POST['_csrf_token'] ?? null)) {
        $message = $isRtl ? 'انتهت صلاحية جلسة الأمان، يرجى إعادة المحاولة.' : 'Security token expired. Please try again.';
        $messageType = 'error';
    } else {
        $action = trim((string)($_POST['action'] ?? 'save_draft'));

        // Collect inputs
        $formData['name_ar'] = trim((string)($_POST['name_ar'] ?? ''));
        $formData['name_en'] = trim((string)($_POST['name_en'] ?? ''));
        $formData['commercial_registration_number'] = trim((string)($_POST['commercial_registration_number'] ?? ''));
        $formData['license_number'] = trim((string)($_POST['license_number'] ?? ''));
        $formData['establishment_year'] = trim((string)($_POST['establishment_year'] ?? ''));
        $formData['official_website_url'] = trim((string)($_POST['official_website_url'] ?? ''));
        $formData['official_email'] = trim((string)($_POST['official_email'] ?? ''));
        $formData['official_phone'] = trim((string)($_POST['official_phone'] ?? ''));
        $formData['headquarters_city'] = trim((string)($_POST['headquarters_city'] ?? ''));
        $formData['address'] = trim((string)($_POST['address'] ?? ''));

        // Validation
        if ($formData['name_ar'] === '') {
            $errors['name_ar'] = $isRtl ? 'اسم المنشأة باللغة العربية مطلوب.' : 'Company name in Arabic is required.';
        } elseif (mb_strlen($formData['name_ar']) > 200) {
            $errors['name_ar'] = $isRtl ? 'اسم المنشأة يجب ألا يتجاوز 200 حرف.' : 'Company name must not exceed 200 characters.';
        }

        if ($formData['name_en'] === '') {
            $errors['name_en'] = $isRtl ? 'اسم المنشأة باللغة الإنجليزية مطلوب.' : 'Company name in English is required.';
        } elseif (mb_strlen($formData['name_en']) > 200) {
            $errors['name_en'] = $isRtl ? 'اسم المنشأة يجب ألا يتجاوز 200 حرف.' : 'Company name must not exceed 200 characters.';
        }

        if ($formData['official_email'] !== '' && !filter_var($formData['official_email'], FILTER_VALIDATE_EMAIL)) {
            $errors['official_email'] = $isRtl ? 'يرجى إدخال بريد إلكتروني رسمي صحيح.' : 'Please enter a valid email address.';
        }

        if ($formData['official_website_url'] !== '') {
            if (!filter_var($formData['official_website_url'], FILTER_VALIDATE_URL) || !preg_match('#^https://#i', $formData['official_website_url'])) {
                $errors['official_website_url'] = $isRtl ? 'يرجى إدخال رابط آمن وصحيح يبدأ بـ https://' : 'Please enter a valid secure URL starting with https://';
            }
        }

        if ($formData['establishment_year'] !== '') {
            $yearVal = (int)$formData['establishment_year'];
            if ($yearVal < 1300 || $yearVal > (int)date('Y')) {
                $errors['establishment_year'] = $isRtl ? 'يرجى إدخال سنة تأسيس صحيحة.' : 'Please enter a valid establishment year.';
            }
        }

        if (empty($errors)) {
            if (!$company) {
                // Create draft company
                $res = $companyRepo->createDraftCompany($repUserId, $formData);
                if ($res['success'] && !empty($res['company_id'])) {
                    $companyId = (int)$res['company_id'];
                    if ($action === 'submit_for_review') {
                        $subRes = $companyRepo->submitCompanyForReview($companyId, $repUserId);
                        header('Location: ' . base_url('website/representative/company/index.php?submitted=1'));
                        exit;
                    } else {
                        header('Location: ' . base_url('website/representative/company/index.php?saved=1'));
                        exit;
                    }
                } else {
                    $message = $res['message'];
                    $messageType = 'error';
                }
            } else {
                // Update existing company
                $companyId = (int)$company['id'];
                $res = $companyRepo->updateCompany($companyId, $repUserId, $formData);
                if ($res['success']) {
                    if ($action === 'submit_for_review') {
                        $subRes = $companyRepo->submitCompanyForReview($companyId, $repUserId);
                        header('Location: ' . base_url('website/representative/company/index.php?submitted=1'));
                        exit;
                    } else {
                        header('Location: ' . base_url('website/representative/company/index.php?updated=1'));
                        exit;
                    }
                } else {
                    $message = $res['message'];
                    $messageType = 'error';
                }
            }
        }
    }
}

// Check flash query parameters
if (isset($_GET['saved'])) {
    $message = $isRtl ? 'تم حفظ بيانات المنشأة كمسودة بنجاح.' : 'Company profile saved as draft successfully.';
    $messageType = 'success';
} elseif (isset($_GET['updated'])) {
    $message = $isRtl ? 'تم تحديث بيانات المنشأة بنجاح.' : 'Company profile updated successfully.';
    $messageType = 'success';
} elseif (isset($_GET['submitted'])) {
    $message = $isRtl ? 'تم إرسال بيانات المنشأة إلى الإدارة للمراجعة والاعتماد بنجاح.' : 'Company profile submitted for review successfully.';
    $messageType = 'success';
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
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'بيانات المنشأة' : 'Company Profile' ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('building', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'بيانات المنشأة' : 'Company Profile' ?></h1>

                <!-- State Badge -->
                <?php if ($status === 'approved'): ?>
                    <span class="admin-status-badge status-approved" style="margin-inline-start: 0.75rem;">
                        <?= icon('check-circle', 'icon-xs') ?>
                        <span><?= $isRtl ? 'منشأة معتمدة' : 'Approved Company' ?></span>
                    </span>
                <?php elseif ($status === 'submitted' || $status === 'under_review'): ?>
                    <span class="admin-status-badge status-under-review" style="margin-inline-start: 0.75rem;">
                        <?= icon('clock', 'icon-xs') ?>
                        <span><?= $isRtl ? 'قيد المراجعة الإدارية' : 'Under Review' ?></span>
                    </span>
                <?php elseif ($status === 'changes_requested'): ?>
                    <span class="admin-status-badge status-changes-requested" style="margin-inline-start: 0.75rem; background: rgba(197, 160, 89, 0.15); color: var(--admin-gold-dark); border: 1px solid var(--admin-gold);">
                        <?= icon('alert-triangle', 'icon-xs') ?>
                        <span><?= $isRtl ? 'مطلوب تعديلات' : 'Changes Requested' ?></span>
                    </span>
                <?php elseif ($status === 'rejected'): ?>
                    <span class="admin-status-badge status-rejected" style="margin-inline-start: 0.75rem;">
                        <?= icon('x', 'icon-xs') ?>
                        <span><?= $isRtl ? 'مرفوضة' : 'Rejected' ?></span>
                    </span>
                <?php elseif ($status === 'draft'): ?>
                    <span class="admin-status-badge status-draft" style="margin-inline-start: 0.75rem;">
                        <?= icon('file-text', 'icon-xs') ?>
                        <span><?= $isRtl ? 'مسودة غير مرسلة' : 'Draft' ?></span>
                    </span>
                <?php else: ?>
                    <span class="admin-status-badge status-draft" style="margin-inline-start: 0.75rem;">
                        <?= icon('info', 'icon-xs') ?>
                        <span><?= $isRtl ? 'غير مسجلة' : 'Not Registered' ?></span>
                    </span>
                <?php endif; ?>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl 
                    ? 'أدخل بيانات المنشأة التي تمثلها وأرسلها للإدارة للمراجعة والاعتماد.' 
                    : 'Enter the organization you represent and submit its information for administrative review and approval.' ?>
            </p>
        </div>
    </header>

    <!-- Trust Notice Panel -->
    <aside class="wizard-trust-notice" role="note" style="margin-bottom: 1.5rem;">
        <div class="wizard-trust-icon">
            <?= icon('info', 'icon-sm') ?>
        </div>
        <p class="wizard-trust-text">
            <strong><?= $isRtl ? 'تنويه تنظيمي هـام:' : 'Important Regulatory Notice:' ?></strong>
            <?= $isRtl 
                ? 'إدخال بيانات المنشأة أو أرقام التراخيص لا يعني اعتمادها أو التحقق منها. ستراجع إدارة حجك البيانات والمصادر قبل اعتماد المنشأة.' 
                : 'Entering company or license information does not mean it is approved or verified. Hajjk administration will review the information and sources before approving the organization.' ?>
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

    <!-- State-Specific Informational Banners -->
    <?php if ($status === 'submitted' || $status === 'under_review'): ?>
        <div class="admin-card" style="padding: 1.5rem; border-radius: 12px; background: rgba(197, 160, 89, 0.08); border: 1px solid var(--admin-border-gold); margin-bottom: 1.5rem; display: flex; align-items: center; gap: 1rem;">
            <div style="width: 48px; height: 48px; border-radius: 50%; background: var(--admin-gold-subtle); color: var(--admin-gold-dark); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <?= icon('clock', 'icon-md') ?>
            </div>
            <div>
                <strong style="display: block; font-size: 1rem; color: var(--admin-text-title); margin-bottom: 0.25rem;">
                    <?= $isRtl ? 'بيانات المنشأة قيد المراجعة الإدارية' : 'Company Profile Under Administrative Review' ?>
                </strong>
                <p style="margin: 0; font-size: 0.88rem; color: var(--admin-text-main); line-height: 1.5;">
                    <?= $isRtl 
                        ? 'تم إرسال بيانات المنشأة إلى الإدارة، وسيتم إشعارك بنتيجة المراجعة فور تدقيق المستندات والسجلات الرسمية. الحقول معروضة للقراءة فقط.' 
                        : 'Your company profile has been submitted to administration. You will be notified once audited. Fields are currently read-only.' ?>
                </p>
            </div>
        </div>
    <?php elseif ($status === 'changes_requested'): ?>
        <div class="admin-card" style="padding: 1.5rem; border-radius: 12px; background: rgba(197, 160, 89, 0.12); border: 1.5px solid var(--admin-gold); margin-bottom: 1.5rem;">
            <div style="display: flex; align-items: flex-start; gap: 1rem;">
                <div style="color: var(--admin-gold-dark); flex-shrink: 0; margin-top: 2px;">
                    <?= icon('alert-triangle', 'icon-md') ?>
                </div>
                <div>
                    <strong style="display: block; font-size: 1rem; color: var(--admin-text-title); margin-bottom: 0.35rem;">
                        <?= $isRtl ? 'ملاحظات وتعديلات مطلوبة من إدارة المنصة:' : 'Requested Modifications from Platform Administration:' ?>
                    </strong>
                    <div style="background: var(--admin-bg-surface); padding: 0.85rem 1rem; border-radius: 8px; border: 1px solid var(--admin-border-subtle); margin-bottom: 0.5rem; font-size: 0.9rem; color: var(--admin-text-main); line-height: 1.6;">
                        <?= nl2br(htmlspecialchars($company['rejection_reason'] ?? '', ENT_QUOTES, 'UTF-8')) ?>
                    </div>
                    <span style="font-size: 0.8rem; color: var(--admin-text-muted);">
                        <?= $isRtl ? 'يرجى تصحيح الملاحظات الواردة أعلاه ثم الضغط على "حفظ وإعادة الإرسال للمراجعة".' : 'Please update the fields according to notes above, then click "Save & Resubmit".' ?>
                    </span>
                </div>
            </div>
        </div>
    <?php elseif ($status === 'rejected'): ?>
        <div class="admin-card" style="padding: 1.5rem; border-radius: 12px; background: rgba(220, 38, 38, 0.08); border: 1.5px solid rgba(220, 38, 38, 0.3); margin-bottom: 1.5rem;">
            <div style="display: flex; align-items: flex-start; gap: 1rem;">
                <div style="color: #dc2626; flex-shrink: 0; margin-top: 2px;">
                    <?= icon('x', 'icon-md') ?>
                </div>
                <div>
                    <strong style="display: block; font-size: 1rem; color: #dc2626; margin-bottom: 0.35rem;">
                        <?= $isRtl ? 'تم رفض طلب اعتماد المنشأة' : 'Company Approval Request Rejected' ?>
                    </strong>
                    <p style="margin: 0 0 0.5rem; font-size: 0.88rem; color: var(--admin-text-main); line-height: 1.5;">
                        <strong><?= $isRtl ? 'السبب المعلن من الإدارة:' : 'Stated Reason:' ?></strong>
                        <?= htmlspecialchars($company['rejection_reason'] ?? ($isRtl ? 'تعذر التحقق من بيانات المنشأة.' : 'Unable to verify company credentials.'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <span style="font-size: 0.8rem; color: var(--admin-text-muted);">
                        <?= $isRtl ? 'للاستفسار أو الاعتراض، يرجى التواصل مع إدارة منصة حجك.' : 'To appeal or inquire, please contact Hajjk platform administration.' ?>
                    </span>
                </div>
            </div>
        </div>
    <?php elseif ($status === 'approved'): ?>
        <div class="admin-card" style="padding: 1.5rem; border-radius: 12px; background: rgba(24, 71, 52, 0.08); border: 1.5px solid var(--admin-emerald); margin-bottom: 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div style="display: flex; align-items: center; gap: 1rem;">
                <div style="width: 48px; height: 48px; border-radius: 50%; background: var(--admin-emerald); color: #FFFFFF; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <?= icon('check', 'icon-md') ?>
                </div>
                <div>
                    <strong style="display: block; font-size: 1.05rem; color: var(--admin-emerald-dark); margin-bottom: 0.25rem;">
                        <?= $isRtl ? 'المنشأة معتمدة ومؤهلة لإنشاء الحملات' : 'Company Approved & Eligible to Create Campaigns' ?>
                    </strong>
                    <p style="margin: 0; font-size: 0.88rem; color: var(--admin-text-muted); line-height: 1.5;">
                        <?= $isRtl 
                            ? 'تم اعتماد منشأتك بنجاح. أصبحت بوابة إنشاء الحملات مفتوحة لحسابك الآن.' 
                            : 'Your company is approved. You can now create and manage campaign drafts.' ?>
                    </p>
                </div>
            </div>
            <a href="<?= base_url('website/representative/campaigns/create.php') ?>" class="admin-btn admin-btn-primary">
                <?= icon('plus', 'icon-xs') ?>
                <span><?= $isRtl ? 'إنشاء حملة جديدة' : 'Create New Campaign' ?></span>
            </a>
        </div>
    <?php endif; ?>

    <!-- Main Company Form / Summary Card -->
    <section class="admin-card" style="padding: 2rem 1.75rem; border-radius: 14px;">
        <div style="border-bottom: 1px solid var(--admin-border-subtle); padding-bottom: 1.25rem; margin-bottom: 1.75rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem;">
            <div>
                <h2 style="font-size: 1.15rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 0.25rem;">
                    <?= $isRtl ? 'بيانات المنشأة الرسمية' : 'Official Organization Information' ?>
                </h2>
                <p style="color: var(--admin-text-muted); font-size: 0.85rem; margin: 0;">
                    <?= $isRtl 
                        ? 'تُستخدم هذه البيانات للتحقق النظامي من الشركة التابعة قبل نشر أي حملات حج.' 
                        : 'This information is used for regulatory validation prior to publishing any campaigns.' ?>
                </p>
            </div>
            <?php if ($company && !empty($company['submitted_at'])): ?>
                <div style="font-size: 0.82rem; color: var(--admin-text-muted);" dir="ltr">
                    <?= $isRtl ? 'تاريخ التقديم:' : 'Submitted:' ?> <?= date('Y-m-d H:i', strtotime((string)$company['submitted_at'])) ?>
                </div>
            <?php endif; ?>
        </div>

        <form method="POST" action="<?= base_url('website/representative/company/index.php') ?>" novalidate>
            <?= csrf_field() ?>

            <!-- 1. Basic Information -->
            <h3 style="font-size: 0.98rem; font-weight: 700; color: var(--admin-text-title); margin: 0 0 1rem; border-bottom: 1px dashed var(--admin-border-subtle); padding-bottom: 0.5rem;">
                <?= $isRtl ? '1. البيانات الأساسية' : '1. Basic Information' ?>
            </h3>

            <div class="wizard-form-grid" style="margin-bottom: 1.75rem;">
                <!-- Company Name Arabic -->
                <div>
                    <label for="name_ar" class="wizard-label">
                        <?= $isRtl ? 'اسم المنشأة أو الشركة (بالعربية)' : 'Company Name (Arabic)' ?>
                        <span class="required-mark">*</span>
                    </label>
                    <input 
                        type="text" 
                        id="name_ar" 
                        name="name_ar" 
                        class="wizard-input <?= !empty($errors['name_ar']) ? 'is-invalid' : '' ?>" 
                        value="<?= htmlspecialchars($formData['name_ar'], ENT_QUOTES, 'UTF-8') ?>" 
                        maxlength="200" 
                        required 
                        <?= !$canEdit ? 'readonly style="background: var(--admin-bg-muted); cursor: not-allowed;"' : '' ?>
                        placeholder="<?= $isRtl ? 'مثال: شركة الهدى لخدمات حجاج الداخل' : 'e.g. Al-Huda Pilgrims Services Co' ?>"
                    >
                    <?php if (!empty($errors['name_ar'])): ?>
                        <div class="wizard-error-text"><?= htmlspecialchars($errors['name_ar'], ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endif; ?>
                </div>

                <!-- Company Name English -->
                <div>
                    <label for="name_en" class="wizard-label">
                        <?= $isRtl ? 'اسم المنشأة أو الشركة (بالإنجليزية)' : 'Company Name (English)' ?>
                        <span class="required-mark">*</span>
                    </label>
                    <input 
                        type="text" 
                        id="name_en" 
                        name="name_en" 
                        class="wizard-input <?= !empty($errors['name_en']) ? 'is-invalid' : '' ?>" 
                        value="<?= htmlspecialchars($formData['name_en'], ENT_QUOTES, 'UTF-8') ?>" 
                        maxlength="200" 
                        required 
                        <?= !$canEdit ? 'readonly style="background: var(--admin-bg-muted); cursor: not-allowed;"' : '' ?>
                        placeholder="<?= $isRtl ? 'مثال: Al-Huda Domestic Pilgrims Co' : 'e.g. Al-Huda Domestic Pilgrims Co' ?>"
                    >
                    <?php if (!empty($errors['name_en'])): ?>
                        <div class="wizard-error-text"><?= htmlspecialchars($errors['name_en'], ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endif; ?>
                </div>

                <!-- Establishment Year -->
                <div>
                    <label for="establishment_year" class="wizard-label">
                        <?= $isRtl ? 'سنة التأسيس' : 'Establishment Year' ?>
                    </label>
                    <input 
                        type="number" 
                        id="establishment_year" 
                        name="establishment_year" 
                        class="wizard-input <?= !empty($errors['establishment_year']) ? 'is-invalid' : '' ?>" 
                        value="<?= htmlspecialchars((string)$formData['establishment_year'], ENT_QUOTES, 'UTF-8') ?>" 
                        min="1300" 
                        max="<?= (int)date('Y') ?>" 
                        <?= !$canEdit ? 'readonly style="background: var(--admin-bg-muted); cursor: not-allowed;"' : '' ?>
                        placeholder="<?= $isRtl ? 'مثال: 2015' : 'e.g. 2015' ?>"
                    >
                    <?php if (!empty($errors['establishment_year'])): ?>
                        <div class="wizard-error-text"><?= htmlspecialchars($errors['establishment_year'], ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endif; ?>
                </div>

                <!-- Headquarters City -->
                <div>
                    <label for="headquarters_city" class="wizard-label">
                        <?= $isRtl ? 'المدينة (المقر الرئيسي)' : 'Headquarters City' ?>
                    </label>
                    <input 
                        type="text" 
                        id="headquarters_city" 
                        name="headquarters_city" 
                        class="wizard-input" 
                        value="<?= htmlspecialchars($formData['headquarters_city'], ENT_QUOTES, 'UTF-8') ?>" 
                        maxlength="100" 
                        <?= !$canEdit ? 'readonly style="background: var(--admin-bg-muted); cursor: not-allowed;"' : '' ?>
                        placeholder="<?= $isRtl ? 'مثال: مكة المكرمة أو الرياض أو جدة' : 'e.g. Makkah or Riyadh' ?>"
                    >
                </div>
            </div>

            <!-- 2. Registration & Licensing -->
            <h3 style="font-size: 0.98rem; font-weight: 700; color: var(--admin-text-title); margin: 0 0 1rem; border-bottom: 1px dashed var(--admin-border-subtle); padding-bottom: 0.5rem;">
                <?= $isRtl ? '2. السجل التجاري والتراخيص' : '2. Registration & Licensing' ?>
            </h3>

            <div class="wizard-form-grid" style="margin-bottom: 1.75rem;">
                <!-- Commercial Registration Number -->
                <div>
                    <label for="commercial_registration_number" class="wizard-label">
                        <?= $isRtl ? 'رقم السجل التجاري' : 'Commercial Registration No.' ?>
                    </label>
                    <input 
                        type="text" 
                        id="commercial_registration_number" 
                        name="commercial_registration_number" 
                        class="wizard-input" 
                        value="<?= htmlspecialchars($formData['commercial_registration_number'], ENT_QUOTES, 'UTF-8') ?>" 
                        maxlength="100" 
                        <?= !$canEdit ? 'readonly style="background: var(--admin-bg-muted); cursor: not-allowed;"' : '' ?>
                        placeholder="<?= $isRtl ? 'مثال: 1010XXXXXX' : 'e.g. 1010XXXXXX' ?>"
                    >
                    <div class="wizard-helper-text">
                        <?= $isRtl ? 'بيانات مقدمة من الممثل تخضع للتدقيق والتحقق من السجلات الرسمية.' : 'Submitted data subject to official audit.' ?>
                    </div>
                </div>

                <!-- Hajj Ministry License Number -->
                <div>
                    <label for="license_number" class="wizard-label">
                        <?= $isRtl ? 'رقم ترخيص وزارة الحج والعمرة' : 'Hajj Ministry License No.' ?>
                    </label>
                    <input 
                        type="text" 
                        id="license_number" 
                        name="license_number" 
                        class="wizard-input" 
                        value="<?= htmlspecialchars($formData['license_number'], ENT_QUOTES, 'UTF-8') ?>" 
                        maxlength="100" 
                        <?= !$canEdit ? 'readonly style="background: var(--admin-bg-muted); cursor: not-allowed;"' : '' ?>
                        placeholder="<?= $isRtl ? 'مثال: LIC-HAJJ-XXXX' : 'e.g. LIC-HAJJ-XXXX' ?>"
                    >
                    <div class="wizard-helper-text is-warning">
                        <?= $isRtl ? 'لا يتم وسم الترخيص بالموثق تلقائياً إلا بعد اكتمال التدقيق الإداري.' : 'License is not marked verified until administrative verification is complete.' ?>
                    </div>
                </div>
            </div>

            <!-- 3. Contact & Address -->
            <h3 style="font-size: 0.98rem; font-weight: 700; color: var(--admin-text-title); margin: 0 0 1rem; border-bottom: 1px dashed var(--admin-border-subtle); padding-bottom: 0.5rem;">
                <?= $isRtl ? '3. بيانات التواصل والعنوان' : '3. Contact & Address' ?>
            </h3>

            <div class="wizard-form-grid" style="margin-bottom: 1.75rem;">
                <!-- Official Email -->
                <div>
                    <label for="official_email" class="wizard-label">
                        <?= $isRtl ? 'البريد الإلكتروني الرسمي للمنشأة' : 'Official Company Email' ?>
                    </label>
                    <input 
                        type="email" 
                        id="official_email" 
                        name="official_email" 
                        class="wizard-input <?= !empty($errors['official_email']) ? 'is-invalid' : '' ?>" 
                        value="<?= htmlspecialchars($formData['official_email'], ENT_QUOTES, 'UTF-8') ?>" 
                        maxlength="150" 
                        <?= !$canEdit ? 'readonly style="background: var(--admin-bg-muted); cursor: not-allowed;"' : '' ?>
                        placeholder="info@example-hajj.com"
                    >
                    <?php if (!empty($errors['official_email'])): ?>
                        <div class="wizard-error-text"><?= htmlspecialchars($errors['official_email'], ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endif; ?>
                </div>

                <!-- Official Phone -->
                <div>
                    <label for="official_phone" class="wizard-label">
                        <?= $isRtl ? 'رقم الهاتف الرسمي' : 'Official Phone' ?>
                    </label>
                    <input 
                        type="tel" 
                        id="official_phone" 
                        name="official_phone" 
                        class="wizard-input" 
                        value="<?= htmlspecialchars($formData['official_phone'], ENT_QUOTES, 'UTF-8') ?>" 
                        maxlength="30" 
                        <?= !$canEdit ? 'readonly style="background: var(--admin-bg-muted); cursor: not-allowed;"' : '' ?>
                        placeholder="<?= $isRtl ? 'مثال: 012XXXXXXX أو 05XXXXXXXX' : 'e.g. +966 12 XXXXXXX' ?>"
                    >
                </div>

                <!-- Official Website URL -->
                <div class="wizard-form-full">
                    <label for="official_website_url" class="wizard-label">
                        <?= $isRtl ? 'رابط الموقع الرسمي للمنشأة' : 'Official Website URL' ?>
                    </label>
                    <input 
                        type="url" 
                        id="official_website_url" 
                        name="official_website_url" 
                        class="wizard-input <?= !empty($errors['official_website_url']) ? 'is-invalid' : '' ?>" 
                        value="<?= htmlspecialchars($formData['official_website_url'], ENT_QUOTES, 'UTF-8') ?>" 
                        maxlength="255" 
                        <?= !$canEdit ? 'readonly style="background: var(--admin-bg-muted); cursor: not-allowed;"' : '' ?>
                        placeholder="https://example-hajj.com"
                    >
                    <?php if (!empty($errors['official_website_url'])): ?>
                        <div class="wizard-error-text"><?= htmlspecialchars($errors['official_website_url'], ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endif; ?>
                </div>

                <!-- Detailed Address -->
                <div class="wizard-form-full">
                    <label for="address" class="wizard-label">
                        <?= $isRtl ? 'العنوان الوطني / التفصيلي للمقر' : 'Detailed Headquarters Address' ?>
                    </label>
                    <input 
                        type="text" 
                        id="address" 
                        name="address" 
                        class="wizard-input" 
                        value="<?= htmlspecialchars($formData['address'], ENT_QUOTES, 'UTF-8') ?>" 
                        maxlength="255" 
                        <?= !$canEdit ? 'readonly style="background: var(--admin-bg-muted); cursor: not-allowed;"' : '' ?>
                        placeholder="<?= $isRtl ? 'مثال: مكة المكرمة - حي العزيزية - طريق المسجد الحرام' : 'e.g. Makkah - Al-Aziziyah District' ?>"
                    >
                </div>
            </div>

            <!-- Actions Bar -->
            <?php if ($canEdit): ?>
                <div class="wizard-actions">
                    <button type="submit" name="action" value="save_draft" class="admin-btn admin-btn-outline">
                        <?= icon('file-text', 'icon-xs') ?>
                        <span><?= $status === 'no_company' ? ($isRtl ? 'حفظ كمسودة' : 'Save as Draft') : ($isRtl ? 'حفظ التغييرات' : 'Save Changes') ?></span>
                    </button>
                    <button type="submit" name="action" value="submit_for_review" class="admin-btn admin-btn-primary">
                        <?= icon('send', 'icon-xs') ?>
                        <span><?= $status === 'changes_requested' ? ($isRtl ? 'حفظ وإعادة الإرسال للمراجعة' : 'Save & Resubmit for Review') : ($isRtl ? 'إرسال للمراجعة والاعتماد' : 'Submit for Review') ?></span>
                    </button>
                </div>
            <?php elseif ($status === 'approved'): ?>
                <div style="background: var(--admin-bg-muted); padding: 1rem 1.25rem; border-radius: 8px; font-size: 0.85rem; color: var(--admin-text-muted); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem;">
                    <span>
                        <?= $isRtl ? 'المنشأة معتمدة رسمياً. لإجراء أي تعديلات جوهرية على السجل أو الاسم، يرجى التواصل مع إدارة منصة حجك.' : 'Organization is officially approved. For material changes, please contact platform administration.' ?>
                    </span>
                    <a href="<?= base_url('website/representative/campaigns/index.php') ?>" class="admin-btn admin-btn-outline">
                        <?= icon('campaigns', 'icon-xs') ?>
                        <span><?= $isRtl ? 'عرض حملاتي' : 'View My Campaigns' ?></span>
                    </a>
                </div>
            <?php endif; ?>
        </form>
    </section>
</div>

<?php
require_once dirname(__DIR__) . '/includes/layout-end.php';
?>
