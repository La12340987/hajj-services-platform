<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin Company Approval Request Review Details
 * Detailed review, license auditing, and action controls (Approve, Request Changes, Reject).
 */

require_once dirname(__DIR__) . '/bootstrap.php';
require_once $projectRoot . '/backend/repositories/AdminCompanyRepository.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Repositories\AdminCompanyRepository;

$activeAdminPage = 'companies';
$siteTitle = $isRtl ? 'تفاصيل طلب المنشأة | لوحة تحكم حجك' : 'Company Request Details | Hajjk Admin';

$companyId = (int)($_GET['id'] ?? 0);
if ($companyId <= 0) {
    redirect(base_url('website/admin/companies/index.php'));
}

$adminCompanyRepo = new AdminCompanyRepository();
$company = $adminCompanyRepo->getCompanyDetailsForAdmin($companyId);

if (!$company) {
    redirect(base_url('website/admin/companies/index.php'));
}

$adminId = (int)($user['id'] ?? 0);

// Auto-transition from 'submitted' to 'under_review' upon opening by admin
if (($company['approval_status'] ?? '') === 'submitted') {
    $adminCompanyRepo->startCompanyReview($companyId, $adminId);
    $company = $adminCompanyRepo->getCompanyDetailsForAdmin($companyId);

    // Real Event-Driven Notification for Representative
    if (!empty($company['representative_id'])) {
        try {
            require_once $projectRoot . '/backend/repositories/NotificationRepository.php';
            $notifRepo = new \HajjPlatform\Repositories\NotificationRepository();
            $notifRepo->notifyUser(
                (int)$company['representative_id'],
                'company_review_started',
                'بدء مراجعة بيانات المنشأة',
                'بدأت إدارة المنصة مراجعة ملف المنشأة (' . ($company['name_ar'] ?? '') . ').',
                'website/representative/company/index.php',
                'companies',
                $companyId,
                $adminId
            );
        } catch (\Throwable $ne) {
            error_log('Notification error: ' . $ne->getMessage());
        }
    }
}

// Handle Action POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['_csrf_token'] ?? null)) {
        Session::set('company_flash', [
            'type'       => 'error',
            'message_ar' => 'انتهت صلاحية جلسة الأمان، يرجى إعادة المحاولة.',
            'message_en' => 'Security token expired. Please try again.',
        ]);
        redirect(base_url('website/admin/companies/view.php?id=' . $companyId));
    }

    $action = trim((string)($_POST['review_action'] ?? ''));
    $feedbackNotes = trim((string)($_POST['feedback_notes'] ?? ''));
    $rejectionReason = trim((string)($_POST['rejection_reason'] ?? ''));
    $adminNotes = trim((string)($_POST['admin_notes'] ?? ''));

    if ($action === 'approve') {
        $result = $adminCompanyRepo->approveCompany($companyId, $adminId, $adminNotes ?: null);
        if ($result['success'] && !empty($company['representative_id'])) {
            try {
                require_once $projectRoot . '/backend/repositories/NotificationRepository.php';
                $notifRepo = new \HajjPlatform\Repositories\NotificationRepository();
                $notifRepo->notifyUser(
                    (int)$company['representative_id'],
                    'company_approved',
                    'تم اعتماد بيانات المنشأة بنجاح',
                    'تهانينا! تم اعتماد ملف المنشأة (' . ($company['name_ar'] ?? '') . ') رسمياً.',
                    'website/representative/company/index.php',
                    'companies',
                    $companyId,
                    $adminId
                );
            } catch (\Throwable $ne) {
                error_log('Notification error: ' . $ne->getMessage());
            }
        }
        Session::set('company_flash', [
            'type'       => $result['success'] ? 'success' : 'error',
            'message_ar' => $result['message'],
            'message_en' => $result['message'],
        ]);
    } elseif ($action === 'request_changes') {
        if ($feedbackNotes === '') {
            Session::set('company_flash', [
                'type'       => 'error',
                'message_ar' => 'يرجى كتابة الملاحظات والتعديلات المطلوبة لإرسالها لممثل المنشأة.',
                'message_en' => 'Please provide the feedback and changes required for the representative.',
            ]);
        } else {
            $result = $adminCompanyRepo->requestCompanyChanges($companyId, $adminId, $feedbackNotes, $adminNotes ?: null);
            if ($result['success'] && !empty($company['representative_id'])) {
                try {
                    require_once $projectRoot . '/backend/repositories/NotificationRepository.php';
                    $notifRepo = new \HajjPlatform\Repositories\NotificationRepository();
                    $notifRepo->notifyUser(
                        (int)$company['representative_id'],
                        'company_changes_requested',
                        'مطلوب تعديلات على بيانات المنشأة',
                        'طلبت إدارة المنصة تعديلات على ملف المنشأة: ' . mb_substr($feedbackNotes, 0, 100),
                        'website/representative/company/index.php',
                        'companies',
                        $companyId,
                        $adminId
                    );
                } catch (\Throwable $ne) {
                    error_log('Notification error: ' . $ne->getMessage());
                }
            }
            Session::set('company_flash', [
                'type'       => $result['success'] ? 'success' : 'error',
                'message_ar' => $result['message'],
                'message_en' => $result['message'],
            ]);
        }
    } elseif ($action === 'reject') {
        if ($rejectionReason === '') {
            Session::set('company_flash', [
                'type'       => 'error',
                'message_ar' => 'يرجى كتابة سبب رفض اعتماد المنشأة لتوضيحه للممثل.',
                'message_en' => 'Please provide a clear reason for rejecting the company approval.',
            ]);
        } else {
            $result = $adminCompanyRepo->rejectCompany($companyId, $adminId, $rejectionReason, $adminNotes ?: null);
            if ($result['success'] && !empty($company['representative_id'])) {
                try {
                    require_once $projectRoot . '/backend/repositories/NotificationRepository.php';
                    $notifRepo = new \HajjPlatform\Repositories\NotificationRepository();
                    $notifRepo->notifyUser(
                        (int)$company['representative_id'],
                        'company_rejected',
                        'تم رفض اعتماد المنشأة',
                        'نأسف لإبلاغكم برفض اعتماد المنشأة. السبب: ' . mb_substr($rejectionReason, 0, 100),
                        'website/representative/company/index.php',
                        'companies',
                        $companyId,
                        $adminId
                    );
                } catch (\Throwable $ne) {
                    error_log('Notification error: ' . $ne->getMessage());
                }
            }
            Session::set('company_flash', [
                'type'       => $result['success'] ? 'success' : 'error',
                'message_ar' => $result['message'],
                'message_en' => $result['message'],
            ]);
        }
    } elseif ($action === 'add_participation') {
        require_once $projectRoot . '/backend/repositories/CompanySeasonParticipationRepository.php';
        $partRepo = new \HajjPlatform\Repositories\CompanySeasonParticipationRepository();
        $sYear = (int)($_POST['season_year'] ?? 0);
        $catId = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
        $campId = !empty($_POST['campaign_id']) ? (int)$_POST['campaign_id'] : null;
        $notesAr = trim((string)($_POST['historical_notes_ar'] ?? ''));
        $notesEn = trim((string)($_POST['historical_notes_en'] ?? ''));
        $suppRef = trim((string)($_POST['supporting_reference'] ?? $_POST['source_provenance'] ?? ''));
        $vStatus = in_array($_POST['verification_status'] ?? '', ['verified', 'unverified'], true) ? $_POST['verification_status'] : 'unverified';

        if ($sYear < 1950 || $sYear > 2100) {
            Session::set('company_flash', ['type' => 'error', 'message_ar' => 'سنة موسم الحج غير صالحة.', 'message_en' => 'Invalid season year.']);
        } else {
            $pRes = $partRepo->create([
                'company_id'           => $companyId,
                'season_year'          => $sYear,
                'campaign_id'          => $campId,
                'category_id'          => $catId,
                'description_ar'       => $notesAr ?: null,
                'description_en'       => $notesEn ?: null,
                'supporting_reference' => $suppRef ?: null,
                'verification_status'  => $vStatus,
                'review_status'        => ($vStatus === 'verified') ? 'approved' : 'draft',
            ], $adminId);
            Session::set('company_flash', [
                'type'       => $pRes['success'] ? 'success' : 'error',
                'message_ar' => $pRes['message'],
                'message_en' => $pRes['message'],
            ]);
        }
    } elseif ($action === 'verify_participation') {
        require_once $projectRoot . '/backend/repositories/CompanySeasonParticipationRepository.php';
        $partRepo = new \HajjPlatform\Repositories\CompanySeasonParticipationRepository();
        $partId = (int)($_POST['participation_id'] ?? 0);
        $vRes = $partRepo->verify($partId, $adminId, $feedbackNotes ?: null);
        Session::set('company_flash', [
            'type'       => $vRes['success'] ? 'success' : 'error',
            'message_ar' => $vRes['message'],
            'message_en' => $vRes['message'],
        ]);
    } elseif ($action === 'request_changes_participation') {
        require_once $projectRoot . '/backend/repositories/CompanySeasonParticipationRepository.php';
        $partRepo = new \HajjPlatform\Repositories\CompanySeasonParticipationRepository();
        $partId = (int)($_POST['participation_id'] ?? 0);
        $rRes = $partRepo->requestChanges($partId, $adminId, $feedbackNotes);
        Session::set('company_flash', [
            'type'       => $rRes['success'] ? 'success' : 'error',
            'message_ar' => $rRes['message'],
            'message_en' => $rRes['message'],
        ]);
    } elseif ($action === 'reject_participation') {
        require_once $projectRoot . '/backend/repositories/CompanySeasonParticipationRepository.php';
        $partRepo = new \HajjPlatform\Repositories\CompanySeasonParticipationRepository();
        $partId = (int)($_POST['participation_id'] ?? 0);
        $rRes = $partRepo->reject($partId, $adminId, $rejectionReason ?: $feedbackNotes);
        Session::set('company_flash', [
            'type'       => $rRes['success'] ? 'success' : 'error',
            'message_ar' => $rRes['message'],
            'message_en' => $rRes['message'],
        ]);
    } elseif ($action === 'delete_participation') {
        require_once $projectRoot . '/backend/repositories/CompanySeasonParticipationRepository.php';
        $partRepo = new \HajjPlatform\Repositories\CompanySeasonParticipationRepository();
        $partId = (int)($_POST['participation_id'] ?? 0);
        $dRes = $partRepo->delete($partId, $adminId);
        Session::set('company_flash', [
            'type'       => $dRes['success'] ? 'success' : 'error',
            'message_ar' => $dRes['message'],
            'message_en' => $dRes['message'],
        ]);
    } elseif ($action === 'update_company_profile') {
        $upData = [
            'name_ar'                        => trim((string)($_POST['name_ar'] ?? '')),
            'name_en'                        => trim((string)($_POST['name_en'] ?? '')),
            'commercial_registration_number' => trim((string)($_POST['commercial_registration_number'] ?? '')),
            'license_number'                 => trim((string)($_POST['license_number'] ?? '')),
            'license_status'                 => in_array($_POST['license_status'] ?? '', ['verified', 'unverified', 'expired', 'suspended'], true) ? $_POST['license_status'] : 'unverified',
            'license_issuing_authority'      => trim((string)($_POST['license_issuing_authority'] ?? '')),
            'license_issue_date'             => !empty($_POST['license_issue_date']) ? trim((string)$_POST['license_issue_date']) : null,
            'license_expiry_date'            => !empty($_POST['license_expiry_date']) ? trim((string)$_POST['license_expiry_date']) : null,
            'establishment_date'             => !empty($_POST['establishment_date']) ? trim((string)$_POST['establishment_date']) : null,
            'establishment_year'             => !empty($_POST['establishment_year']) ? (int)$_POST['establishment_year'] : null,
            'headquarters_city'              => trim((string)($_POST['headquarters_city'] ?? '')),
            'address'                        => trim((string)($_POST['address'] ?? '')),
            'official_phone'                 => trim((string)($_POST['official_phone'] ?? '')),
            'secondary_phone'                => trim((string)($_POST['secondary_phone'] ?? '')),
            'official_email'                 => trim((string)($_POST['official_email'] ?? '')),
            'official_website_url'           => trim((string)($_POST['official_website_url'] ?? '')),
            'app_store_android_url'          => trim((string)($_POST['app_store_android_url'] ?? '')),
            'app_store_ios_url'              => trim((string)($_POST['app_store_ios_url'] ?? '')),
            'description_ar'                 => trim((string)($_POST['description_ar'] ?? '')),
            'description_en'                 => trim((string)($_POST['description_en'] ?? '')),
            'history_ar'                     => trim((string)($_POST['history_ar'] ?? '')),
            'history_en'                     => trim((string)($_POST['history_en'] ?? '')),
        ];
        $upRes = $adminCompanyRepo->updateCompanyByAdmin($companyId, $upData, $adminId);
        Session::set('company_flash', [
            'type'       => $upRes['success'] ? 'success' : 'error',
            'message_ar' => $upRes['message'],
            'message_en' => $upRes['message'],
        ]);
    }

    redirect(base_url('website/admin/companies/view.php?id=' . $companyId));
}

// Flash feedback message
$flash = Session::get('company_flash');
if ($flash) {
    Session::remove('company_flash');
}

$compStatus = $company['approval_status'] ?? 'draft';
$regDate = !empty($company['created_at']) ? date('Y-m-d H:i', strtotime($company['created_at'])) : '-';
$subDate = !empty($company['submitted_at']) ? date('Y-m-d H:i', strtotime($company['submitted_at'])) : '-';
$reviewDate = !empty($company['reviewed_at']) ? date('Y-m-d H:i', strtotime($company['reviewed_at'])) : '-';

$badgeClass = match($compStatus) {
    'approved'          => 'status-published',
    'rejected'          => 'status-rejected',
    'changes_requested' => 'status-changes-requested',
    'under_review'      => 'status-under-review',
    'submitted'         => 'status-submitted',
    default             => 'status-draft',
};

$badgeLabel = match($compStatus) {
    'approved'          => ($isRtl ? 'معتمدة' : 'Approved'),
    'rejected'          => ($isRtl ? 'مرفوضة' : 'Rejected'),
    'changes_requested' => ($isRtl ? 'مطلوب تعديلات' : 'Changes Requested'),
    'under_review'      => ($isRtl ? 'قيد المراجعة' : 'Under Review'),
    'submitted'         => ($isRtl ? 'جديدة بانتظار المراجعة' : 'New Submission'),
    default             => ($isRtl ? 'مسودة' : 'Draft'),
};

$canTakeAction = in_array($compStatus, ['submitted', 'under_review', 'changes_requested'], true);

$db = \HajjPlatform\Core\Database::getConnection();
$categoriesList = $db->query("SELECT id, name_ar, name_en FROM campaign_categories WHERE is_active = 1 ORDER BY sort_order ASC, name_ar ASC")->fetchAll(PDO::FETCH_ASSOC);
$compCampsStmt = $db->prepare("SELECT id, campaign_name_ar, season_year FROM campaigns WHERE company_id = :cid ORDER BY season_year DESC, id DESC");
$compCampsStmt->execute([':cid' => $companyId]);
$companyCampaignsList = $compCampsStmt->fetchAll(PDO::FETCH_ASSOC);
$seasonParticipations = $company['season_participations'] ?? [];

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <!-- Breadcrumb & Header -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/admin/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Dashboard' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <a href="<?= base_url('website/admin/companies/index.php') ?>"><?= $isRtl ? 'طلبات المنشآت' : 'Company Requests' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= e($company['name_ar']) ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('building', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= e($company['name_ar']) ?></h1>
                <span class="status-pill <?= $badgeClass ?>" style="margin-inline-start: 0.5rem;">
                    <?= e($badgeLabel) ?>
                </span>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl 
                    ? 'تدقيق ومراجعة بيانات منشأة الحج، والتأكد من مطابقة السجل التجاري والترخيص الحكومي مع الممثل المسجل.' 
                    : 'Audit and review Hajj company details, ensuring valid commercial registration and governmental license matching the registered representative.' ?>
            </p>
        </div>

        <div class="admin-header-actions">
            <a href="<?= base_url('website/admin/companies/index.php') ?>" class="admin-btn admin-btn-outline">
                <?= icon('arrow-left', 'icon-xs') ?>
                <span><?= $isRtl ? 'العودة للقائمة' : 'Back to List' ?></span>
            </a>
        </div>
    </header>

    <!-- Flash message -->
    <?php if (!empty($flash)): ?>
        <div class="alert <?= ($flash['type'] ?? 'info') === 'success' ? 'alert-success' : 'alert-error' ?>" style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.75rem; padding: 1rem 1.25rem; border-radius: var(--radius-md); background: <?= ($flash['type'] ?? 'info') === 'success' ? 'rgba(16, 185, 129, 0.1)' : 'rgba(220, 38, 38, 0.1)' ?>; border: 1px solid <?= ($flash['type'] ?? 'info') === 'success' ? 'rgba(16, 185, 129, 0.3)' : 'rgba(220, 38, 38, 0.3)' ?>; color: <?= ($flash['type'] ?? 'info') === 'success' ? '#065f46' : '#991b1b' ?>;">
            <?= icon(($flash['type'] ?? 'info') === 'success' ? 'check-circle' : 'alert-circle', 'icon-sm') ?>
            <span><?= e($isRtl ? ($flash['message_ar'] ?? $flash['message'] ?? '') : ($flash['message_en'] ?? $flash['message'] ?? '')) ?></span>
        </div>
    <?php endif; ?>

    <!-- Trust Advisory Alert -->
    <div style="background: var(--admin-gold-subtle); border: 1px solid var(--admin-gold-border); border-radius: var(--radius-md); padding: 1rem 1.25rem; margin-bottom: 1.5rem; display: flex; align-items: flex-start; gap: 0.75rem;">
        <div style="color: var(--admin-gold-dark); flex-shrink: 0; margin-top: 0.15rem;">
            <?= icon('shield-alert', 'icon-sm') ?>
        </div>
        <div style="font-size: 0.88rem; line-height: 1.6; color: var(--admin-text-main);">
            <strong style="display: block; font-weight: 700; color: var(--admin-text-title); margin-bottom: 0.25rem;">
                <?= $isRtl ? 'تنبيه التدقيق الإداري ومحددات الموثوقية:' : 'Administrative Audit & Trust Advisory:' ?>
            </strong>
            <?= $isRtl 
                ? 'اعتماد ملف المنشأة يمنح ممثل الحملة الصلاحية النظامية لإنشاء مسودات الحملات وإرسالها للمراجعة، ولكنه لا يعد توثيقاً آلياً لمستوى الثقة أو نشر الحملات للعامة. يتم التحقق من بيانات الحملة ومصادر التوثيق بشكل مستقل لكل حملة.' 
                : 'Approving this company profile authorizes the representative to create and draft campaigns for submission. It does NOT automatically verify trust metrics or publish campaigns. Campaign publication and provenance verification remain strictly separate.' ?>
        </div>
    </div>

    <!-- Two-column Layout -->
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem; align-items: start;">
        <!-- Left / Details Column -->
        <div style="display: flex; flex-direction: column; gap: 1.5rem;">
            <!-- 1. Company Information Card -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <div class="card-title-wrap">
                        <div class="card-title-icon">
                            <?= icon('building', 'icon-sm') ?>
                        </div>
                        <h2 class="card-heading"><?= $isRtl ? 'البيانات الأساسية للمنشأة' : 'Company Information' ?></h2>
                    </div>
                </div>

                <div class="admin-card-body">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1.25rem;">
                        <div>
                            <span style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'اسم المنشأة (باللغة العربية)' : 'Company Name (Arabic)' ?>
                            </span>
                            <span style="font-size: 0.95rem; font-weight: 700; color: var(--admin-text-title);">
                                <?= e($company['name_ar']) ?>
                            </span>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'اسم المنشأة (باللغة الإنجليزية)' : 'Company Name (English)' ?>
                            </span>
                            <span style="font-size: 0.95rem; color: var(--admin-text-title);">
                                <?= e($company['name_en'] ?: '-') ?>
                            </span>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'رقم السجل التجاري' : 'Commercial Registration No.' ?>
                            </span>
                            <strong style="font-size: 0.95rem; font-variant-numeric: tabular-nums; color: var(--admin-text-title);">
                                <?= e($company['commercial_registration_number'] ?: '-') ?>
                            </strong>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'رقم ترخيص وزارة الحج والعمرة' : 'Ministry License No.' ?>
                            </span>
                            <strong style="font-size: 0.95rem; font-variant-numeric: tabular-nums; color: var(--admin-text-title);">
                                <?= e($company['license_number'] ?: '-') ?>
                            </strong>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'المقر الرئيسي (المدينة)' : 'Headquarters City' ?>
                            </span>
                            <span style="font-size: 0.92rem; color: var(--admin-text-title);">
                                <?= e($company['headquarters_city'] ?: '-') ?>
                            </span>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'سنة التأسيس' : 'Establishment Year' ?>
                            </span>
                            <span style="font-size: 0.92rem; font-variant-numeric: tabular-nums; color: var(--admin-text-title);">
                                <?= e((string)($company['establishment_year'] ?: '-')) ?>
                            </span>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'البريد الإلكتروني الرسمي للمنشأة' : 'Official Email' ?>
                            </span>
                            <span style="font-size: 0.92rem; color: var(--admin-text-title);">
                                <?= e($company['official_email'] ?: '-') ?>
                            </span>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'الهاتف الرسمي' : 'Official Phone' ?>
                            </span>
                            <span style="font-size: 0.92rem; font-variant-numeric: tabular-nums; color: var(--admin-text-title); direction: ltr; text-align: right;">
                                <?= e($company['official_phone'] ?: '-') ?>
                            </span>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'الموقع الإلكتروني الرسمي' : 'Official Website' ?>
                            </span>
                            <?php if (!empty($company['official_website_url'])): ?>
                                <a href="<?= e($company['official_website_url']) ?>" target="_blank" rel="noopener noreferrer" style="color: var(--admin-emerald); font-size: 0.92rem; text-decoration: underline; word-break: break-all;">
                                    <?= e($company['official_website_url']) ?>
                                </a>
                            <?php else: ?>
                                <span style="font-size: 0.92rem; color: var(--admin-text-muted);">-</span>
                            <?php endif; ?>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'الهاتف الثانوي' : 'Secondary Phone' ?>
                            </span>
                            <span style="font-size: 0.92rem; font-variant-numeric: tabular-nums; color: var(--admin-text-title); direction: ltr; text-align: right;">
                                <?= e($company['secondary_phone'] ?: '-') ?>
                            </span>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'تاريخ التأسيس المحدد' : 'Exact Establishment Date' ?>
                            </span>
                            <span style="font-size: 0.92rem; font-variant-numeric: tabular-nums; color: var(--admin-text-title);">
                                <?= e($company['establishment_date'] ?: '-') ?>
                            </span>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'جهة إصدار الترخيص' : 'License Issuing Authority' ?>
                            </span>
                            <span style="font-size: 0.92rem; color: var(--admin-text-title);">
                                <?= e($company['license_issuing_authority'] ?: ($isRtl ? 'وزارة الحج والعمرة' : 'Ministry of Hajj and Umrah')) ?>
                            </span>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'تاريخ إصدار الترخيص' : 'License Issue Date' ?>
                            </span>
                            <span style="font-size: 0.92rem; font-variant-numeric: tabular-nums; color: var(--admin-text-title);">
                                <?= e($company['license_issue_date'] ?: '-') ?>
                            </span>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'تاريخ انتهاء الترخيص' : 'License Expiry Date' ?>
                            </span>
                            <span style="font-size: 0.92rem; font-variant-numeric: tabular-nums; color: var(--admin-text-title);">
                                <?= e($company['license_expiry_date'] ?: '-') ?>
                            </span>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'تطبيق أندرويد الرسمي' : 'Official Android App' ?>
                            </span>
                            <?php if (!empty($company['app_store_android_url'])): ?>
                                <a href="<?= e($company['app_store_android_url']) ?>" target="_blank" rel="noopener noreferrer" style="color: var(--admin-emerald); font-size: 0.92rem; text-decoration: underline; word-break: break-all;">
                                    Google Play
                                </a>
                            <?php else: ?>
                                <span style="font-size: 0.92rem; color: var(--admin-text-muted);">-</span>
                            <?php endif; ?>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'تطبيق آيفون الرسمي' : 'Official iOS App' ?>
                            </span>
                            <?php if (!empty($company['app_store_ios_url'])): ?>
                                <a href="<?= e($company['app_store_ios_url']) ?>" target="_blank" rel="noopener noreferrer" style="color: var(--admin-emerald); font-size: 0.92rem; text-decoration: underline; word-break: break-all;">
                                    App Store
                                </a>
                            <?php else: ?>
                                <span style="font-size: 0.92rem; color: var(--admin-text-muted);">-</span>
                            <?php endif; ?>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'العنوان والمقر' : 'Address' ?>
                            </span>
                            <span style="font-size: 0.92rem; color: var(--admin-text-title);">
                                <?= e($company['address'] ?: '-') ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 1.1 Company Overview & History Card -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <div class="card-title-wrap">
                        <div class="card-title-icon">
                            <?= icon('file-text', 'icon-sm') ?>
                        </div>
                        <h2 class="card-heading"><?= $isRtl ? 'النبذة التعريفية وتاريخ المنشأة' : 'Company Overview & History' ?></h2>
                    </div>
                </div>
                <div class="admin-card-body">
                    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
                        <div>
                            <span style="display: block; font-size: 0.8rem; font-weight: 700; color: var(--admin-text-title); margin-bottom: 0.35rem;">
                                <?= $isRtl ? 'النبذة التعريفية (باللغة العربية):' : 'Company Overview (Arabic):' ?>
                            </span>
                            <div style="font-size: 0.92rem; color: var(--admin-text-body); line-height: 1.6; background: var(--admin-bg-muted); padding: 0.85rem; border-radius: var(--radius-sm);">
                                <?= !empty($company['description_ar']) ? nl2br(e($company['description_ar'])) : '<span style="color: var(--admin-text-muted);">' . ($isRtl ? 'لا توجد نبذة مدخلة حالياً.' : 'No overview provided.') . '</span>' ?>
                            </div>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.8rem; font-weight: 700; color: var(--admin-text-title); margin-bottom: 0.35rem;">
                                <?= $isRtl ? 'النبذة التعريفية (باللغة الإنجليزية):' : 'Company Overview (English):' ?>
                            </span>
                            <div style="font-size: 0.92rem; color: var(--admin-text-body); line-height: 1.6; background: var(--admin-bg-muted); padding: 0.85rem; border-radius: var(--radius-sm);">
                                <?= !empty($company['description_en']) ? nl2br(e($company['description_en'])) : '<span style="color: var(--admin-text-muted);">-</span>' ?>
                            </div>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.8rem; font-weight: 700; color: var(--admin-text-title); margin-bottom: 0.35rem;">
                                <?= $isRtl ? 'تاريخ المنشأة والمسيرة في خدمة الحجاج (باللغة العربية):' : 'Company History & Heritage (Arabic):' ?>
                            </span>
                            <div style="font-size: 0.92rem; color: var(--admin-text-body); line-height: 1.6; background: var(--admin-bg-muted); padding: 0.85rem; border-radius: var(--radius-sm);">
                                <?= !empty($company['history_ar']) ? nl2br(e($company['history_ar'])) : '<span style="color: var(--admin-text-muted);">' . ($isRtl ? 'لا يوجد سجل تاريخي مدخل حالياً.' : 'No history provided.') . '</span>' ?>
                            </div>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.8rem; font-weight: 700; color: var(--admin-text-title); margin-bottom: 0.35rem;">
                                <?= $isRtl ? 'تاريخ المنشأة والمسيرة (باللغة الإنجليزية):' : 'Company History & Heritage (English):' ?>
                            </span>
                            <div style="font-size: 0.92rem; color: var(--admin-text-body); line-height: 1.6; background: var(--admin-bg-muted); padding: 0.85rem; border-radius: var(--radius-sm);">
                                <?= !empty($company['history_en']) ? nl2br(e($company['history_en'])) : '<span style="color: var(--admin-text-muted);">-</span>' ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 1.2 Historical Season Participations Card -->
            <div class="admin-card">
                <div class="admin-card-header" style="justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
                    <div class="card-title-wrap">
                        <div class="card-title-icon">
                            <?= icon('calendar', 'icon-sm') ?>
                        </div>
                        <h2 class="card-heading"><?= $isRtl ? 'سجل مشاركات مواسم الحج السابقة الموثقة' : 'Documented Season Participations' ?></h2>
                    </div>
                    <span style="font-size: 0.82rem; background: rgba(16,185,129,0.1); color: var(--admin-emerald); padding: 0.25rem 0.65rem; border-radius: 999px; font-weight: 600;">
                        <?= count($seasonParticipations) ?> <?= $isRtl ? 'موسم مسجل' : 'Seasons' ?>
                    </span>
                </div>
                <div class="admin-card-body" style="padding: 0;">
                    <?php if (!empty($seasonParticipations)): ?>
                        <div class="admin-table-container">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th><?= $isRtl ? 'الموسم' : 'Season' ?></th>
                                        <th><?= $isRtl ? 'التصنيف' : 'Category' ?></th>
                                        <th><?= $isRtl ? 'الحملة المرتبطة' : 'Campaign' ?></th>
                                        <th><?= $isRtl ? 'الملاحظات التاريخية' : 'Notes' ?></th>
                                        <th><?= $isRtl ? 'المصدر' : 'Source' ?></th>
                                        <th><?= $isRtl ? 'حالة التوثيق' : 'Verification' ?></th>
                                        <th style="text-align: center;"><?= $isRtl ? 'الإجراءات' : 'Actions' ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($seasonParticipations as $sp): ?>
                                        <tr>
                                            <td>
                                                <strong style="font-size: 0.92rem; font-variant-numeric: tabular-nums; color: var(--admin-emerald);">
                                                    <?= e((string)$sp['season_year']) ?>م
                                                </strong>
                                                <span style="display: block; font-size: 0.75rem; color: var(--admin-text-muted);">
                                                    <?= (int)$sp['season_year'] - 579 ?>هـ
                                                </span>
                                            </td>
                                            <td>
                                                <span style="font-size: 0.85rem; font-weight: 600;">
                                                    <?= e($sp['category_name_ar'] ?: ($isRtl ? 'غير محدد' : 'General')) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if (!empty($sp['campaign_name_ar'])): ?>
                                                    <span style="font-size: 0.85rem; color: var(--admin-text-title);">
                                                        <?= e($sp['campaign_name_ar']) ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span style="font-size: 0.82rem; color: var(--admin-text-muted);">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span style="font-size: 0.84rem; color: var(--admin-text-muted);">
                                                    <?= e($sp['historical_notes_ar'] ?: ($sp['historical_notes_en'] ?: '-')) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span style="font-size: 0.8rem; color: var(--admin-text-muted);">
                                                    <?= e($sp['supporting_reference'] ?: ($sp['document_reference'] ?: '-')) ?>
                                                    <?php if (!empty($sp['has_document'])): ?>
                                                        <div style="display: flex; gap: 0.35rem; flex-wrap: wrap; margin-top: 4px;">
                                                            <a href="<?= base_url('website/admin/companies/participation-document.php?id=' . (int)$sp['id']) ?>" target="_blank" rel="noopener" class="admin-btn admin-btn-xs" style="background: rgba(24,71,52,0.1); color: var(--admin-emerald); text-decoration: none; font-size: 0.72rem;" title="<?= $isRtl ? 'معاينة المستند الداعم' : 'Preview Supporting Document' ?>">
                                                                <?= icon('eye', 'icon-xs') ?>
                                                                <span><?= $isRtl ? 'معاينة' : 'Preview' ?></span>
                                                            </a>
                                                            <a href="<?= base_url('website/admin/companies/participation-document.php?id=' . (int)$sp['id'] . '&download=1') ?>" class="admin-btn admin-btn-xs" style="background: rgba(201,162,75,0.16); color: #854d0e; text-decoration: none; font-size: 0.72rem;" title="<?= $isRtl ? 'تنزيل المستند الداعم' : 'Download Supporting Document' ?>">
                                                                <?= icon('download', 'icon-xs') ?>
                                                                <span><?= $isRtl ? 'تنزيل' : 'Download' ?></span>
                                                            </a>
                                                        </div>
                                                    <?php endif; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if (($sp['verification_status'] ?? '') === 'verified'): ?>
                                                    <span class="status-pill status-published" style="font-size: 0.75rem;">
                                                        <?= $isRtl ? 'موثق رسمياً' : 'Verified' ?>
                                                    </span>
                                                <?php elseif (($sp['review_status'] ?? '') === 'rejected'): ?>
                                                    <span class="status-pill status-rejected" style="font-size: 0.75rem;">
                                                        <?= $isRtl ? 'مرفوض' : 'Rejected' ?>
                                                    </span>
                                                <?php elseif (($sp['review_status'] ?? '') === 'changes_requested'): ?>
                                                    <span class="status-pill status-changes-requested" style="font-size: 0.75rem;">
                                                        <?= $isRtl ? 'مطلوب تعديلات' : 'Changes Requested' ?>
                                                    </span>
                                                <?php elseif (($sp['review_status'] ?? '') === 'submitted'): ?>
                                                    <span class="status-pill status-submitted" style="font-size: 0.75rem;">
                                                        <?= $isRtl ? 'بانتظار المراجعة' : 'Pending Review' ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="status-pill status-draft" style="font-size: 0.75rem;">
                                                        <?= $isRtl ? 'غير موثق' : 'Unverified' ?>
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="text-align: center;">
                                                <div style="display: inline-flex; gap: 0.35rem; flex-wrap: wrap; justify-content: center;">
                                                    <?php if (($sp['verification_status'] ?? '') !== 'verified'): ?>
                                                        <form method="POST" action="<?= base_url('website/admin/companies/view.php?id=' . $companyId) ?>" style="margin: 0;">
                                                            <input type="hidden" name="_csrf_token" value="<?= csrf_token() ?>">
                                                            <input type="hidden" name="review_action" value="verify_participation">
                                                            <input type="hidden" name="participation_id" value="<?= (int)$sp['id'] ?>">
                                                            <button type="submit" class="admin-btn admin-btn-xs" style="background: rgba(16,185,129,0.15); color: #047857;" title="<?= $isRtl ? 'توثيق المشاركة' : 'Verify' ?>">
                                                                <?= icon('check', 'icon-xs') ?>
                                                            </button>
                                                        </form>
                                                        <form method="POST" action="<?= base_url('website/admin/companies/view.php?id=' . $companyId) ?>" style="margin: 0;" onsubmit="var r = prompt('<?= $isRtl ? 'اكتب سبب الرفض ليظهر للممثل:' : 'Enter rejection reason for representative:' ?>'); if (!r || !r.trim()) return false; this.querySelector('[name=rejection_reason]').value = r.trim(); return true;">
                                                            <input type="hidden" name="_csrf_token" value="<?= csrf_token() ?>">
                                                            <input type="hidden" name="review_action" value="reject_participation">
                                                            <input type="hidden" name="participation_id" value="<?= (int)$sp['id'] ?>">
                                                            <input type="hidden" name="rejection_reason" value="">
                                                            <button type="submit" class="admin-btn admin-btn-xs" style="background: rgba(245,158,11,0.15); color: #b45309;" title="<?= $isRtl ? 'رفض السجل' : 'Reject' ?>">
                                                                <?= icon('x', 'icon-xs') ?>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                    <form method="POST" action="<?= base_url('website/admin/companies/view.php?id=' . $companyId) ?>" style="margin: 0;" onsubmit="return confirm('<?= $isRtl ? 'هل أنت متأكد من حذف هذا السجل التاريخي؟' : 'Are you sure you want to delete this participation record?' ?>');">
                                                        <input type="hidden" name="_csrf_token" value="<?= csrf_token() ?>">
                                                        <input type="hidden" name="review_action" value="delete_participation">
                                                        <input type="hidden" name="participation_id" value="<?= (int)$sp['id'] ?>">
                                                        <button type="submit" class="admin-btn admin-btn-xs" style="background: rgba(220,38,38,0.1); color: #dc2626;" title="<?= $isRtl ? 'حذف' : 'Delete' ?>">
                                                            <?= icon('trash-2', 'icon-xs') ?>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="admin-empty-state" style="padding: 1.5rem; text-align: center;">
                            <p class="empty-desc" style="font-size: 0.85rem; margin: 0; color: var(--admin-text-muted);">
                                <?= $isRtl ? 'لا توجد مشاركات مواسم سابقة مسجلة لهذه المنشأة حتى الآن.' : 'No historical season participations recorded for this company.' ?>
                            </p>
                        </div>
                    <?php endif; ?>

                    <!-- Add Participation Collapsible -->
                    <div style="border-top: 1px solid var(--admin-border-subtle); padding: 1rem 1.25rem;">
                        <details>
                            <summary style="font-size: 0.88rem; font-weight: 700; color: var(--admin-emerald); cursor: pointer; display: flex; align-items: center; gap: 0.4rem;">
                                <?= icon('plus-circle', 'icon-xs') ?>
                                <span><?= $isRtl ? '+ إضافة سجل مشاركة موسم سابق جديد' : '+ Add Historical Season Participation' ?></span>
                            </summary>
                            <form method="POST" action="<?= base_url('website/admin/companies/view.php?id=' . $companyId) ?>" style="margin-top: 1rem; display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                                <input type="hidden" name="_csrf_token" value="<?= csrf_token() ?>">
                                <input type="hidden" name="review_action" value="add_participation">

                                <div>
                                    <label class="admin-form-label" style="font-size: 0.8rem; margin-bottom: 0.25rem;"><?= $isRtl ? 'سنة الموسم (ميلادي) *:' : 'Season Year (AD) *:' ?></label>
                                    <input type="number" name="season_year" required min="2000" max="2050" class="admin-form-input" style="font-size: 0.85rem; height: 38px;" placeholder="2024">
                                </div>

                                <div>
                                    <label class="admin-form-label" style="font-size: 0.8rem; margin-bottom: 0.25rem;"><?= $isRtl ? 'تصنيف الخدمة للموسم:' : 'Category:' ?></label>
                                    <select name="category_id" class="admin-form-select" style="font-size: 0.85rem; height: 38px;">
                                        <option value=""><?= $isRtl ? '-- اختياري / غير محدد --' : '-- Optional --' ?></option>
                                        <?php foreach ($categoriesList as $cat): ?>
                                            <option value="<?= (int)$cat['id'] ?>"><?= e($cat['name_ar']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div>
                                    <label class="admin-form-label" style="font-size: 0.8rem; margin-bottom: 0.25rem;"><?= $isRtl ? 'ربط بحملة مسجلة بالمنصة:' : 'Linked Platform Campaign:' ?></label>
                                    <select name="campaign_id" class="admin-form-select" style="font-size: 0.85rem; height: 38px;">
                                        <option value=""><?= $isRtl ? '-- اختياري / غير مربوط بحملة --' : '-- Optional / None --' ?></option>
                                        <?php foreach ($companyCampaignsList as $cc): ?>
                                            <option value="<?= (int)$cc['id'] ?>"><?= e($cc['campaign_name_ar']) ?> (<?= (int)$cc['season_year'] ?>)</option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div>
                                    <label class="admin-form-label" style="font-size: 0.8rem; margin-bottom: 0.25rem;"><?= $isRtl ? 'حالة التوثيق:' : 'Verification Status:' ?></label>
                                    <select name="verification_status" class="admin-form-select" style="font-size: 0.85rem; height: 38px;">
                                        <option value="verified"><?= $isRtl ? 'موثق معتمد' : 'Verified' ?></option>
                                        <option value="unverified"><?= $isRtl ? 'غير موثق (مسودة)' : 'Unverified' ?></option>
                                    </select>
                                </div>

                                <div style="grid-column: 1 / -1;">
                                    <label class="admin-form-label" style="font-size: 0.8rem; margin-bottom: 0.25rem;"><?= $isRtl ? 'الملاحظات والخدمات المقدمة في ذلك الموسم (باللغة العربية):' : 'Historical Notes (Arabic):' ?></label>
                                    <textarea name="historical_notes_ar" rows="2" class="admin-form-textarea" style="font-size: 0.85rem;" placeholder="<?= $isRtl ? 'مثال: تقديم خدمات مخيمات فئة (أ) بمشعر منى ونقل بقطار المشاعر...' : 'Historical season notes...' ?>"></textarea>
                                </div>

                                <div>
                                    <label class="admin-form-label" style="font-size: 0.8rem; margin-bottom: 0.25rem;"><?= $isRtl ? 'مصدر البيانات / السند:' : 'Source Provenance:' ?></label>
                                    <input type="text" name="source_provenance" class="admin-form-input" style="font-size: 0.85rem; height: 38px;" value="admin_entry" placeholder="admin_entry / ministry_records">
                                </div>

                                <div style="display: flex; align-items: flex-end;">
                                    <button type="submit" class="admin-btn admin-btn-primary" style="height: 38px; width: 100%; justify-content: center;">
                                        <?= icon('save', 'icon-xs') ?>
                                        <span><?= $isRtl ? 'حفظ وتوثيق المشاركة' : 'Save Participation' ?></span>
                                    </button>
                                </div>
                            </form>
                        </details>
                    </div>
                </div>
            </div>

            <!-- 2. Linked Representative Profile Card -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <div class="card-title-wrap">
                        <div class="card-title-icon">
                            <?= icon('user-check', 'icon-sm') ?>
                        </div>
                        <h2 class="card-heading"><?= $isRtl ? 'ممثل المنشأة المعتمد' : 'Linked Campaign Representative' ?></h2>
                    </div>
                </div>

                <div class="admin-card-body">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem;">
                        <div>
                            <span style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'اسم الممثل' : 'Representative Name' ?>
                            </span>
                            <span style="font-size: 0.95rem; font-weight: 700; color: var(--admin-text-title);">
                                <?= e($company['representative_name'] ?: '-') ?>
                            </span>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'البريد الإلكتروني' : 'Representative Email' ?>
                            </span>
                            <span style="font-size: 0.92rem; color: var(--admin-text-title);">
                                <?= e($company['representative_email'] ?: '-') ?>
                            </span>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'رقم الجوال' : 'Phone' ?>
                            </span>
                            <span style="font-size: 0.92rem; font-variant-numeric: tabular-nums; color: var(--admin-text-title);">
                                <?= e($company['representative_phone'] ?: '-') ?>
                            </span>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'حالة حساب الممثل' : 'Account Approval Status' ?>
                            </span>
                            <span class="status-pill status-published" style="font-size: 0.8rem;">
                                <?= $company['representative_approval_status'] === 'approved' ? ($isRtl ? 'حساب ممثل معتمد' : 'Approved Representative') : e($company['representative_approval_status'] ?: 'N/A') ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. Previous Feedback / Rejection Notice (if exists) -->
            <?php if (!empty($company['rejection_reason']) || !empty($company['admin_notes'])): ?>
                <div class="admin-card">
                    <div class="admin-card-header">
                        <div class="card-title-wrap">
                            <div class="card-title-icon">
                                <?= icon('shield-alert', 'icon-sm') ?>
                            </div>
                            <h2 class="card-heading"><?= $isRtl ? 'ملاحظات وقرار المراجعة السابقة' : 'Review Decision & Notes' ?></h2>
                        </div>
                    </div>

                    <div class="admin-card-body">
                        <?php if (!empty($company['rejection_reason'])): ?>
                            <div style="background: rgba(220, 38, 38, 0.05); border: 1px solid rgba(220, 38, 38, 0.2); border-radius: var(--radius-md); padding: 1.15rem; margin-bottom: 1rem;">
                                <strong style="color: #991b1b; font-size: 0.88rem; display: block; margin-bottom: 0.35rem;">
                                    <?= $isRtl ? 'الملاحظات / سبب الرفض الظاهر للممثل:' : 'Representative-Visible Rejection Reason / Changes Note:' ?>
                                </strong>
                                <p style="color: #7f1d1d; font-size: 0.92rem; margin: 0; line-height: 1.55;">
                                    <?= nl2br(e($company['rejection_reason'])) ?>
                                </p>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($company['admin_notes'])): ?>
                            <div style="background: var(--admin-bg-muted); border: 1px solid var(--admin-border-subtle); border-radius: var(--radius-md); padding: 1.15rem;">
                                <strong style="color: var(--admin-text-title); font-size: 0.88rem; display: block; margin-bottom: 0.35rem;">
                                    <?= $isRtl ? 'ملاحظات إدارية داخلية (غير ظاهرة للممثل):' : 'Internal Admin Notes (Private):' ?>
                                </strong>
                                <p style="color: var(--admin-text-muted); font-size: 0.9rem; margin: 0; line-height: 1.55;">
                                    <?= nl2br(e($company['admin_notes'])) ?>
                                </p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- 4. Review History Timeline -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <div class="card-title-wrap">
                        <div class="card-title-icon">
                            <?= icon('activity', 'icon-sm') ?>
                        </div>
                        <h2 class="card-heading"><?= $isRtl ? 'سجل إجراءات المراجعة' : 'Review Actions Trail' ?></h2>
                    </div>
                </div>

                <div class="admin-card-body" style="padding: 0;">
                    <?php if (!empty($company['review_history'])): ?>
                        <div class="admin-table-container">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th><?= $isRtl ? 'الإجراء' : 'Action' ?></th>
                                        <th><?= $isRtl ? 'المسؤول' : 'Admin' ?></th>
                                        <th><?= $isRtl ? 'الملاحظات' : 'Notes' ?></th>
                                        <th><?= $isRtl ? 'التاريخ والوقت' : 'Timestamp' ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($company['review_history'] as $rev): ?>
                                        <tr>
                                            <td>
                                                <code style="font-size: 0.82rem; background: var(--admin-bg-muted); padding: 0.2rem 0.45rem; border-radius: 4px;"><?= e($rev['action']) ?></code>
                                            </td>
                                            <td>
                                                <span style="font-size: 0.85rem; font-weight: 600;"><?= e($rev['admin_name'] ?? 'System') ?></span>
                                            </td>
                                            <td>
                                                <span style="font-size: 0.85rem; color: var(--admin-text-muted);"><?= e($rev['notes'] ?: '-') ?></span>
                                            </td>
                                            <td>
                                                <span style="font-size: 0.8rem; font-variant-numeric: tabular-nums; color: var(--admin-text-muted);">
                                                    <?= e(date('Y-m-d H:i:s', strtotime($rev['created_at']))) ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="admin-empty-state" style="padding: 1.5rem; text-align: center;">
                            <p class="empty-desc" style="font-size: 0.85rem; margin: 0; color: var(--admin-text-muted);">
                                <?= $isRtl ? 'لا توجد إجراءات سابقة مسجلة على هذه المنشأة.' : 'No previous review actions recorded.' ?>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Right / Action Column -->
        <div style="display: flex; flex-direction: column; gap: 1.5rem;">
            <!-- Review Decision Card -->
            <div class="admin-card" style="border-top: 3px solid var(--admin-emerald);">
                <div class="admin-card-header">
                    <h3 class="card-heading" style="font-size: 1.05rem;">
                        <?= $isRtl ? 'إجراء المراجعة والاعتماد' : 'Administrative Decision' ?>
                    </h3>
                </div>

                <div class="admin-card-body">
                    <div style="margin-bottom: 1.25rem; padding-bottom: 1.25rem; border-bottom: 1px solid var(--admin-border-subtle);">
                        <span style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.35rem;">
                            <?= $isRtl ? 'الحالة الحالية للمنشأة:' : 'Current Status:' ?>
                        </span>
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <span class="status-pill <?= $badgeClass ?>" style="font-size: 0.88rem; padding: 0.35rem 0.85rem;">
                                <?= e($badgeLabel) ?>
                            </span>
                        </div>
                        <?php if (!empty($company['reviewer_name'])): ?>
                            <div style="font-size: 0.78rem; color: var(--admin-text-muted); margin-top: 0.5rem;">
                                <span><?= $isRtl ? 'المراجع:' : 'Reviewed by:' ?> </span>
                                <strong><?= e($company['reviewer_name']) ?></strong>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Meta details -->
                    <div style="display: flex; flex-direction: column; gap: 0.75rem; margin-bottom: 1.5rem; font-size: 0.84rem;">
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--admin-text-muted);"><?= $isRtl ? 'تاريخ التقديم:' : 'Submitted:' ?></span>
                            <span style="font-variant-numeric: tabular-nums;"><?= e($subDate) ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--admin-text-muted);"><?= $isRtl ? 'تاريخ المراجعة:' : 'Reviewed:' ?></span>
                            <span style="font-variant-numeric: tabular-nums;"><?= e($reviewDate) ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--admin-text-muted);"><?= $isRtl ? 'إجمالي الحملات:' : 'Campaigns:' ?></span>
                            <strong style="font-variant-numeric: tabular-nums;"><?= (int)($company['total_campaigns'] ?? 0) ?></strong>
                        </div>
                    </div>

                    <?php if ($compStatus === 'approved'): ?>
                        <div style="background: rgba(16, 185, 129, 0.08); border: 1px solid rgba(16, 185, 129, 0.2); border-radius: var(--radius-md); padding: 1rem; text-align: center;">
                            <div style="color: #065f46; font-weight: 700; font-size: 0.92rem; margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'المنشأة معتمدة نظامياً' : 'Company is Approved' ?>
                            </div>
                            <p style="color: #047857; font-size: 0.82rem; margin: 0; line-height: 1.5;">
                                <?= $isRtl 
                                    ? 'تم اعتماد المنشأة بنجاح وممثلها مؤهل لإنشاء وتقديم مسودات الحملات للمراجعة.' 
                                    : 'Company is verified. The representative is authorized to draft and submit campaigns.' ?>
                            </p>
                        </div>
                    <?php else: ?>
                        <!-- Action Forms Container -->
                        <div style="display: flex; flex-direction: column; gap: 1rem;">
                            <!-- 1. Approve Form -->
                            <form method="POST" action="<?= base_url('website/admin/companies/view.php?id=' . $companyId) ?>" onsubmit="return confirm('<?= $isRtl ? 'هل أنت متأكد من اعتماد ملف هذه المنشأة؟ سيتمكن الممثل من إنشاء الحملات.' : 'Are you sure you want to approve this company profile?' ?>');">
                                <input type="hidden" name="_csrf_token" value="<?= csrf_token() ?>">
                                <input type="hidden" name="review_action" value="approve">

                                <div style="margin-bottom: 0.75rem;">
                                    <label class="admin-form-label" style="font-size: 0.8rem; margin-bottom: 0.25rem;">
                                        <?= $isRtl ? 'ملاحظات إدارية (اختياري - سرية):' : 'Admin Notes (Optional - Private):' ?>
                                    </label>
                                    <textarea name="admin_notes" rows="2" class="admin-form-textarea" style="font-size: 0.85rem;" placeholder="<?= $isRtl ? 'ملاحظات تدقيق داخلية...' : 'Internal audit notes...' ?>"></textarea>
                                </div>

                                <button type="submit" class="admin-btn admin-btn-primary" style="width: 100%; justify-content: center; height: 42px;">
                                    <?= icon('check-circle', 'icon-xs') ?>
                                    <span><?= $isRtl ? 'اعتماد المنشأة' : 'Approve Company' ?></span>
                                </button>
                            </form>

                            <hr style="border: 0; border-top: 1px solid var(--admin-border-subtle); margin: 0.25rem 0;">

                            <!-- 2. Request Changes Form -->
                            <details style="border: 1px solid var(--admin-border-subtle); border-radius: var(--radius-md); padding: 0.75rem;">
                                <summary style="font-size: 0.88rem; font-weight: 600; color: #b45309; cursor: pointer; display: flex; align-items: center; gap: 0.4rem;">
                                    <?= icon('shield-alert', 'icon-xs') ?>
                                    <span><?= $isRtl ? 'طلب تعديل بيانات المنشأة' : 'Request Changes' ?></span>
                                </summary>
                                <form method="POST" action="<?= base_url('website/admin/companies/view.php?id=' . $companyId) ?>" style="margin-top: 0.75rem;">
                                    <input type="hidden" name="_csrf_token" value="<?= csrf_token() ?>">
                                    <input type="hidden" name="review_action" value="request_changes">

                                    <div style="margin-bottom: 0.75rem;">
                                        <label class="admin-form-label" style="font-size: 0.8rem; margin-bottom: 0.25rem;">
                                            <?= $isRtl ? 'الملاحظات المطلوبة (تظهر للممثل) *:' : 'Feedback for Representative *:' ?>
                                        </label>
                                        <textarea name="feedback_notes" rows="3" required class="admin-form-textarea" style="font-size: 0.85rem;" placeholder="<?= $isRtl ? 'حدد الحقول أو المستندات المطلوب تعديلها أو تصحيحها...' : 'Specify what needs to be updated or corrected...' ?>"></textarea>
                                    </div>

                                    <div style="margin-bottom: 0.75rem;">
                                        <label class="admin-form-label" style="font-size: 0.8rem; margin-bottom: 0.25rem;">
                                            <?= $isRtl ? 'ملاحظات إدارية داخلية (اختياري):' : 'Internal Notes (Optional):' ?>
                                        </label>
                                        <textarea name="admin_notes" rows="2" class="admin-form-textarea" style="font-size: 0.85rem;" placeholder="<?= $isRtl ? 'ملاحظات داخلية...' : 'Internal notes...' ?>"></textarea>
                                    </div>

                                    <button type="submit" class="admin-btn admin-btn-outline" style="width: 100%; justify-content: center; height: 38px; color: #b45309; border-color: rgba(245, 158, 11, 0.4);">
                                        <?= icon('arrow-right', 'icon-xs') ?>
                                        <span><?= $isRtl ? 'إرسال طلب التعديل' : 'Submit Change Request' ?></span>
                                    </button>
                                </form>
                            </details>

                            <!-- 3. Reject Form -->
                            <details style="border: 1px solid var(--admin-border-subtle); border-radius: var(--radius-md); padding: 0.75rem;">
                                <summary style="font-size: 0.88rem; font-weight: 600; color: #dc2626; cursor: pointer; display: flex; align-items: center; gap: 0.4rem;">
                                    <?= icon('x-circle', 'icon-xs') ?>
                                    <span><?= $isRtl ? 'رفض اعتماد المنشأة' : 'Reject Company' ?></span>
                                </summary>
                                <form method="POST" action="<?= base_url('website/admin/companies/view.php?id=' . $companyId) ?>" style="margin-top: 0.75rem;" onsubmit="return confirm('<?= $isRtl ? 'هل أنت متأكد من رفض اعتماد المنشأة؟' : 'Are you sure you want to reject this company approval?' ?>');">
                                    <input type="hidden" name="_csrf_token" value="<?= csrf_token() ?>">
                                    <input type="hidden" name="review_action" value="reject">

                                    <div style="margin-bottom: 0.75rem;">
                                        <label class="admin-form-label" style="font-size: 0.8rem; margin-bottom: 0.25rem;">
                                            <?= $isRtl ? 'سبب الرفض (يظهر للممثل) *:' : 'Rejection Reason (Visible) *:' ?>
                                        </label>
                                        <textarea name="rejection_reason" rows="3" required class="admin-form-textarea" style="font-size: 0.85rem;" placeholder="<?= $isRtl ? 'اكتب أسباب عدم مطابقة المنشأة للشروط...' : 'State reasons for rejection...' ?>"></textarea>
                                    </div>

                                    <div style="margin-bottom: 0.75rem;">
                                        <label class="admin-form-label" style="font-size: 0.8rem; margin-bottom: 0.25rem;">
                                            <?= $isRtl ? 'ملاحظات إدارية داخلية (اختياري):' : 'Internal Notes (Optional):' ?>
                                        </label>
                                        <textarea name="admin_notes" rows="2" class="admin-form-textarea" style="font-size: 0.85rem;" placeholder="<?= $isRtl ? 'ملاحظات سرية للإدارة...' : 'Private admin notes...' ?>"></textarea>
                                    </div>

                                    <button type="submit" class="admin-btn admin-btn-outline" style="width: 100%; justify-content: center; height: 38px; color: #dc2626; border-color: rgba(220, 38, 38, 0.4);">
                                        <?= icon('x', 'icon-xs') ?>
                                        <span><?= $isRtl ? 'تأكيد الرفض' : 'Confirm Rejection' ?></span>
                                    </button>
                                </form>
                            </details>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <!-- Quick Edit Company Profile Card -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <h3 class="card-heading" style="font-size: 1.05rem;">
                        <?= $isRtl ? 'تعديل بيانات المنشأة' : 'Edit Company Profile' ?>
                    </h3>
                </div>
                <div class="admin-card-body">
                    <details>
                        <summary style="font-size: 0.88rem; font-weight: 600; color: var(--admin-emerald); cursor: pointer; display: flex; align-items: center; gap: 0.4rem;">
                            <?= icon('edit-3', 'icon-xs') ?>
                            <span><?= $isRtl ? 'فتح نموذج تحديث البيانات والترخيص' : 'Open Edit Form' ?></span>
                        </summary>
                        <form method="POST" action="<?= base_url('website/admin/companies/view.php?id=' . $companyId) ?>" style="margin-top: 1rem; display: flex; flex-direction: column; gap: 0.75rem;">
                            <input type="hidden" name="_csrf_token" value="<?= csrf_token() ?>">
                            <input type="hidden" name="review_action" value="update_company_profile">

                            <div>
                                <label class="admin-form-label" style="font-size: 0.8rem; margin-bottom: 0.2rem;"><?= $isRtl ? 'اسم المنشأة (بالعربية) *:' : 'Name (Arabic) *:' ?></label>
                                <input type="text" name="name_ar" required value="<?= e($company['name_ar']) ?>" class="admin-form-input" style="font-size: 0.85rem; height: 36px;">
                            </div>

                            <div>
                                <label class="admin-form-label" style="font-size: 0.8rem; margin-bottom: 0.2rem;"><?= $isRtl ? 'اسم المنشأة (بالإنجليزية):' : 'Name (English):' ?></label>
                                <input type="text" name="name_en" value="<?= e($company['name_en'] ?? '') ?>" class="admin-form-input" style="font-size: 0.85rem; height: 36px;">
                            </div>

                            <div>
                                <label class="admin-form-label" style="font-size: 0.8rem; margin-bottom: 0.2rem;"><?= $isRtl ? 'رقم السجل التجاري:' : 'CR Number:' ?></label>
                                <input type="text" name="commercial_registration_number" value="<?= e($company['commercial_registration_number'] ?? '') ?>" class="admin-form-input" style="font-size: 0.85rem; height: 36px;">
                            </div>

                            <div>
                                <label class="admin-form-label" style="font-size: 0.8rem; margin-bottom: 0.2rem;"><?= $isRtl ? 'رقم ترخيص وزارة الحج:' : 'Ministry License No:' ?></label>
                                <input type="text" name="license_number" value="<?= e($company['license_number'] ?? '') ?>" class="admin-form-input" style="font-size: 0.85rem; height: 36px;">
                            </div>

                            <div>
                                <label class="admin-form-label" style="font-size: 0.8rem; margin-bottom: 0.2rem;"><?= $isRtl ? 'حالة الترخيص:' : 'License Status:' ?></label>
                                <select name="license_status" class="admin-form-select" style="font-size: 0.85rem; height: 36px;">
                                    <option value="verified" <?= ($company['license_status'] ?? '') === 'verified' ? 'selected' : '' ?>><?= $isRtl ? 'موثق ومعتمد' : 'Verified' ?></option>
                                    <option value="unverified" <?= ($company['license_status'] ?? '') === 'unverified' ? 'selected' : '' ?>><?= $isRtl ? 'غير موثق' : 'Unverified' ?></option>
                                    <option value="expired" <?= ($company['license_status'] ?? '') === 'expired' ? 'selected' : '' ?>><?= $isRtl ? 'منتهي الصلاحية' : 'Expired' ?></option>
                                    <option value="suspended" <?= ($company['license_status'] ?? '') === 'suspended' ? 'selected' : '' ?>><?= $isRtl ? 'موقوف' : 'Suspended' ?></option>
                                </select>
                            </div>

                            <div>
                                <label class="admin-form-label" style="font-size: 0.8rem; margin-bottom: 0.2rem;"><?= $isRtl ? 'جهة إصدار الترخيص:' : 'Issuing Authority:' ?></label>
                                <input type="text" name="license_issuing_authority" value="<?= e($company['license_issuing_authority'] ?? '') ?>" class="admin-form-input" style="font-size: 0.85rem; height: 36px;">
                            </div>

                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
                                <div>
                                    <label class="admin-form-label" style="font-size: 0.78rem; margin-bottom: 0.2rem;"><?= $isRtl ? 'إصدار الترخيص:' : 'Issue Date:' ?></label>
                                    <input type="date" name="license_issue_date" value="<?= e($company['license_issue_date'] ?? '') ?>" class="admin-form-input" style="font-size: 0.85rem; height: 36px;">
                                </div>
                                <div>
                                    <label class="admin-form-label" style="font-size: 0.78rem; margin-bottom: 0.2rem;"><?= $isRtl ? 'انتهاء الترخيص:' : 'Expiry Date:' ?></label>
                                    <input type="date" name="license_expiry_date" value="<?= e($company['license_expiry_date'] ?? '') ?>" class="admin-form-input" style="font-size: 0.85rem; height: 36px;">
                                </div>
                            </div>

                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
                                <div>
                                    <label class="admin-form-label" style="font-size: 0.78rem; margin-bottom: 0.2rem;"><?= $isRtl ? 'سنة التأسيس:' : 'Year:' ?></label>
                                    <input type="number" name="establishment_year" value="<?= e((string)($company['establishment_year'] ?? '')) ?>" class="admin-form-input" style="font-size: 0.85rem; height: 36px;">
                                </div>
                                <div>
                                    <label class="admin-form-label" style="font-size: 0.78rem; margin-bottom: 0.2rem;"><?= $isRtl ? 'تاريخ التأسيس:' : 'Est. Date:' ?></label>
                                    <input type="date" name="establishment_date" value="<?= e($company['establishment_date'] ?? '') ?>" class="admin-form-input" style="font-size: 0.85rem; height: 36px;">
                                </div>
                            </div>

                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
                                <div>
                                    <label class="admin-form-label" style="font-size: 0.78rem; margin-bottom: 0.2rem;"><?= $isRtl ? 'المدينة:' : 'City:' ?></label>
                                    <input type="text" name="headquarters_city" value="<?= e($company['headquarters_city'] ?? '') ?>" class="admin-form-input" style="font-size: 0.85rem; height: 36px;">
                                </div>
                                <div>
                                    <label class="admin-form-label" style="font-size: 0.78rem; margin-bottom: 0.2rem;"><?= $isRtl ? 'الهاتف الثانوي:' : 'Sec. Phone:' ?></label>
                                    <input type="text" name="secondary_phone" value="<?= e($company['secondary_phone'] ?? '') ?>" class="admin-form-input" style="font-size: 0.85rem; height: 36px;">
                                </div>
                            </div>

                            <div>
                                <label class="admin-form-label" style="font-size: 0.8rem; margin-bottom: 0.2rem;"><?= $isRtl ? 'الهاتف الرسمي:' : 'Official Phone:' ?></label>
                                <input type="text" name="official_phone" value="<?= e($company['official_phone'] ?? '') ?>" class="admin-form-input" style="font-size: 0.85rem; height: 36px;">
                            </div>

                            <div>
                                <label class="admin-form-label" style="font-size: 0.8rem; margin-bottom: 0.2rem;"><?= $isRtl ? 'البريد الرسمي:' : 'Official Email:' ?></label>
                                <input type="email" name="official_email" value="<?= e($company['official_email'] ?? '') ?>" class="admin-form-input" style="font-size: 0.85rem; height: 36px;">
                            </div>

                            <div>
                                <label class="admin-form-label" style="font-size: 0.8rem; margin-bottom: 0.2rem;"><?= $isRtl ? 'الموقع الرسمي:' : 'Website:' ?></label>
                                <input type="url" name="official_website_url" value="<?= e($company['official_website_url'] ?? '') ?>" class="admin-form-input" style="font-size: 0.85rem; height: 36px;">
                            </div>

                            <div>
                                <label class="admin-form-label" style="font-size: 0.8rem; margin-bottom: 0.2rem;"><?= $isRtl ? 'رابط تطبيق أندرويد:' : 'Android App URL:' ?></label>
                                <input type="url" name="app_store_android_url" value="<?= e($company['app_store_android_url'] ?? '') ?>" class="admin-form-input" style="font-size: 0.85rem; height: 36px;">
                            </div>

                            <div>
                                <label class="admin-form-label" style="font-size: 0.8rem; margin-bottom: 0.2rem;"><?= $isRtl ? 'رابط تطبيق آيفون:' : 'iOS App URL:' ?></label>
                                <input type="url" name="app_store_ios_url" value="<?= e($company['app_store_ios_url'] ?? '') ?>" class="admin-form-input" style="font-size: 0.85rem; height: 36px;">
                            </div>

                            <div>
                                <label class="admin-form-label" style="font-size: 0.8rem; margin-bottom: 0.2rem;"><?= $isRtl ? 'العنوان والمقر:' : 'Address:' ?></label>
                                <input type="text" name="address" value="<?= e($company['address'] ?? '') ?>" class="admin-form-input" style="font-size: 0.85rem; height: 36px;">
                            </div>

                            <div>
                                <label class="admin-form-label" style="font-size: 0.8rem; margin-bottom: 0.2rem;"><?= $isRtl ? 'نبذة عن المنشأة (عربي):' : 'Overview (AR):' ?></label>
                                <textarea name="description_ar" rows="3" class="admin-form-textarea" style="font-size: 0.85rem;"><?= e($company['description_ar'] ?? '') ?></textarea>
                            </div>

                            <div>
                                <label class="admin-form-label" style="font-size: 0.8rem; margin-bottom: 0.2rem;"><?= $isRtl ? 'تاريخ المنشأة ومسيرتها (عربي):' : 'History (AR):' ?></label>
                                <textarea name="history_ar" rows="3" class="admin-form-textarea" style="font-size: 0.85rem;"><?= e($company['history_ar'] ?? '') ?></textarea>
                            </div>

                            <button type="submit" class="admin-btn admin-btn-primary" style="width: 100%; justify-content: center; height: 38px; margin-top: 0.5rem;">
                                <?= icon('save', 'icon-xs') ?>
                                <span><?= $isRtl ? 'حفظ التحديثات' : 'Save Changes' ?></span>
                            </button>
                        </form>
                    </details>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once dirname(__DIR__) . '/includes/layout-end.php';
