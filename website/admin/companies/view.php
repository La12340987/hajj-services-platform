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
            Session::set('company_flash', [
                'type'       => $result['success'] ? 'success' : 'error',
                'message_ar' => $result['message'],
                'message_en' => $result['message'],
            ]);
        }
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
                                <?= $isRtl ? 'العنوان والمقر' : 'Address' ?>
                            </span>
                            <span style="font-size: 0.92rem; color: var(--admin-text-title);">
                                <?= e($company['address'] ?: '-') ?>
                            </span>
                        </div>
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
        </div>
    </div>
</div>

<?php
require_once dirname(__DIR__) . '/includes/layout-end.php';
