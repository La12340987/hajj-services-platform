<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin Representative Account Request Review Details
 * Detailed review and approval/rejection actions for a campaign representative application.
 */

require_once dirname(__DIR__) . '/bootstrap.php';
require_once $projectRoot . '/backend/repositories/AdminUserRepository.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Repositories\AdminUserRepository;

$activeAdminPage = 'representatives';
$siteTitle = $isRtl ? 'تفاصيل طلب ممثل الحملة | لوحة تحكم حجك' : 'Representative Request Details | Hajjk Admin';

$userId = (int)($_GET['id'] ?? 0);
if ($userId <= 0) {
    redirect(base_url('website/admin/representatives/index.php'));
}

$adminUserRepo = new AdminUserRepository();
$rep = $adminUserRepo->findRepresentativeById($userId);

if (!$rep) {
    redirect(base_url('website/admin/representatives/index.php'));
}

$auditLogs = $adminUserRepo->getAuditLogsForUser($userId);

// Flash feedback message
$flash = Session::get('rep_flash');
if ($flash) {
    Session::remove('rep_flash');
}

$repStatus = $rep['approval_status'] ?? 'pending_approval';
$regDate = !empty($rep['created_at']) ? date('Y-m-d H:i', strtotime($rep['created_at'])) : '-';
$reviewDate = !empty($rep['reviewed_at']) ? date('Y-m-d H:i', strtotime($rep['reviewed_at'])) : '-';

$badgeClass = match($repStatus) {
    'approved' => 'status-published',
    'rejected' => 'status-rejected',
    default    => 'status-submitted'
};

$badgeLabel = match($repStatus) {
    'approved' => ($isRtl ? 'معتمد' : 'Approved'),
    'rejected' => ($isRtl ? 'مرفوض' : 'Rejected'),
    default    => ($isRtl ? 'بانتظار الموافقة' : 'Pending Approval')
};

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <!-- Breadcrumb & Header -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/admin/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Dashboard' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <a href="<?= base_url('website/admin/representatives/index.php') ?>"><?= $isRtl ? 'طلبات ممثلي الحملات' : 'Representative Requests' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= e($rep['full_name']) ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('user-check', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= e($rep['full_name']) ?></h1>
                <span class="status-pill <?= $badgeClass ?>" style="margin-inline-start: 0.5rem;">
                    <?= e($badgeLabel) ?>
                </span>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl ? 'مراجعة وتدقيق بيانات ممثل الحملة والمنشأة المرتبطة وسجل التدقيق الإداري.' : 'Review and audit representative profile, associated enterprise information, and administrative trail.' ?>
            </p>
        </div>

        <div class="admin-header-actions">
            <a href="<?= base_url('website/admin/representatives/index.php') ?>" class="admin-btn admin-btn-outline">
                <?= icon('arrow-left', 'icon-xs') ?>
                <span><?= $isRtl ? 'العودة للقائمة' : 'Back to Requests' ?></span>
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

    <!-- Two-column Review Layout -->
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem; align-items: start;">
        <!-- Left / Primary Details Column -->
        <div style="display: flex; flex-direction: column; gap: 1.5rem;">
            <!-- 1. Representative Profile Card -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <div class="card-title-wrap">
                        <div class="card-title-icon">
                            <?= icon('user', 'icon-sm') ?>
                        </div>
                        <h2 class="card-heading"><?= $isRtl ? 'بيانات ممثل الحملة الشخصية' : 'Representative Personal Information' ?></h2>
                    </div>
                </div>

                <div class="admin-card-body">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem;">
                        <div>
                            <span style="display: block; font-size: 0.76rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'الاسم الكامل' : 'Full Name' ?>
                            </span>
                            <strong style="color: var(--admin-text-title); font-size: 0.95rem;">
                                <?= e($rep['full_name']) ?>
                            </strong>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.76rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'البريد الإلكتروني' : 'Email Address' ?>
                            </span>
                            <strong style="color: var(--admin-text-title); font-size: 0.95rem; font-variant-numeric: tabular-nums;">
                                <?= e($rep['email']) ?>
                            </strong>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.76rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'رقم الجوال' : 'Phone Number' ?>
                            </span>
                            <strong style="color: var(--admin-text-title); font-size: 0.95rem; font-variant-numeric: tabular-nums;" dir="ltr">
                                <?= e($rep['phone']) ?>
                            </strong>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.76rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'رقم الهوية الوطنية / الإقامة' : 'National ID / Iqama' ?>
                            </span>
                            <strong style="color: var(--admin-text-title); font-size: 0.95rem; font-variant-numeric: tabular-nums;">
                                <?= e($rep['national_id'] ?: '-') ?>
                            </strong>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.76rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'الجنسية' : 'Nationality' ?>
                            </span>
                            <strong style="color: var(--admin-text-title); font-size: 0.95rem;">
                                <?= e($rep['nationality'] ?: '-') ?>
                            </strong>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.76rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'تاريخ التسجيل' : 'Registration Date' ?>
                            </span>
                            <strong style="color: var(--admin-text-title); font-size: 0.95rem; font-variant-numeric: tabular-nums;">
                                <?= e($regDate) ?>
                            </strong>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. Associated Company / Organization Card (Authentic data only) -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <div class="card-title-wrap">
                        <div class="card-title-icon">
                            <?= icon('building', 'icon-sm') ?>
                        </div>
                        <h2 class="card-heading"><?= $isRtl ? 'المنشأة المرتبطة بالطلب' : 'Associated Organization Information' ?></h2>
                    </div>
                </div>

                <div class="admin-card-body">
                    <?php if (!empty($rep['company_id'])): ?>
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem;">
                            <div>
                                <span style="display: block; font-size: 0.76rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                    <?= $isRtl ? 'اسم المنشأة' : 'Company Name' ?>
                                </span>
                                <strong style="color: var(--admin-text-title); font-size: 0.95rem;">
                                    <?= e($isRtl ? ($rep['company_name_ar'] ?: $rep['company_name_en']) : ($rep['company_name_en'] ?: $rep['company_name_ar'])) ?>
                                </strong>
                            </div>

                            <div>
                                <span style="display: block; font-size: 0.76rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                    <?= $isRtl ? 'رقم السجل التجاري' : 'Commercial Registration' ?>
                                </span>
                                <strong style="color: var(--admin-text-title); font-size: 0.95rem; font-variant-numeric: tabular-nums;">
                                    <?= e($rep['commercial_registration_number'] ?: '-') ?>
                                </strong>
                            </div>

                            <div>
                                <span style="display: block; font-size: 0.76rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                    <?= $isRtl ? 'رقم ترخيص الحج' : 'Hajj License Number' ?>
                                </span>
                                <strong style="color: var(--admin-text-title); font-size: 0.95rem; font-variant-numeric: tabular-nums;">
                                    <?= e($rep['license_number'] ?: '-') ?>
                                </strong>
                            </div>

                            <div>
                                <span style="display: block; font-size: 0.76rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                    <?= $isRtl ? 'حالة الترخيص' : 'License Status' ?>
                                </span>
                                <span class="status-pill status-<?= e($rep['license_status'] ?? 'unverified') ?>">
                                    <?= e($rep['license_status'] ?? 'unverified') ?>
                                </span>
                            </div>

                            <div>
                                <span style="display: block; font-size: 0.76rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                    <?= $isRtl ? 'المدينة / المقر' : 'Headquarters City' ?>
                                </span>
                                <strong style="color: var(--admin-text-title); font-size: 0.95rem;">
                                    <?= e($rep['headquarters_city'] ?: '-') ?>
                                </strong>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="admin-empty-state" style="padding: 1.5rem; text-align: start;">
                            <p class="empty-desc" style="font-size: 0.88rem; margin: 0;">
                                <?= $isRtl ? 'لا توجد منشأة رسمية مرتبطة بهذا الحساب في مرحلة التسجيل الأولية. يتم ربط المنشأة وبيانات الترخيص والوثائق الداعمة تفصيلياً مع إطلاق معالج تقديم الحملة.' : 'No company record is formally linked in the initial registration phase. Enterprise linking and license documents are managed during campaign submission.' ?>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 3. Decision & Notes Box (If already reviewed) -->
            <?php if ($repStatus === 'rejected' || !empty($rep['rejection_reason']) || !empty($rep['admin_notes'])): ?>
                <div class="admin-card">
                    <div class="admin-card-header">
                        <div class="card-title-wrap">
                            <div class="card-title-icon">
                                <?= icon('clipboard', 'icon-sm') ?>
                            </div>
                            <h2 class="card-heading"><?= $isRtl ? 'ملاحظات وقرار المراجعة السابقة' : 'Review Decision & Notes' ?></h2>
                        </div>
                    </div>

                    <div class="admin-card-body">
                        <?php if (!empty($rep['rejection_reason'])): ?>
                            <div style="background: rgba(220, 38, 38, 0.05); border: 1px solid rgba(220, 38, 38, 0.2); border-radius: var(--radius-md); padding: 1.15rem; margin-bottom: 1rem;">
                                <strong style="color: #991b1b; font-size: 0.88rem; display: block; margin-bottom: 0.35rem;">
                                    <?= $isRtl ? 'سبب الرفض الظاهر للممثل:' : 'Representative-Visible Rejection Reason:' ?>
                                </strong>
                                <p style="color: #7f1d1d; font-size: 0.92rem; margin: 0; line-height: 1.55;">
                                    <?= nl2br(e($rep['rejection_reason'])) ?>
                                </p>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($rep['admin_notes'])): ?>
                            <div style="background: var(--admin-bg-muted); border: 1px solid var(--admin-border-subtle); border-radius: var(--radius-md); padding: 1.15rem;">
                                <strong style="color: var(--admin-text-title); font-size: 0.88rem; display: block; margin-bottom: 0.35rem;">
                                    <?= $isRtl ? 'ملاحظات إدارية داخلية (غير ظاهرة للممثل):' : 'Internal Admin Notes (Private):' ?>
                                </strong>
                                <p style="color: var(--admin-text-muted); font-size: 0.9rem; margin: 0; line-height: 1.55;">
                                    <?= nl2br(e($rep['admin_notes'])) ?>
                                </p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- 4. Immutable Audit Logs Trail -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <div class="card-title-wrap">
                        <div class="card-title-icon">
                            <?= icon('activity', 'icon-sm') ?>
                        </div>
                        <h2 class="card-heading"><?= $isRtl ? 'سجل التدقيق الإداري' : 'Administrative Audit Trail' ?></h2>
                    </div>
                </div>

                <div class="admin-card-body" style="padding: 0;">
                    <?php if (!empty($auditLogs)): ?>
                        <div class="admin-table-container">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th><?= $isRtl ? 'الإجراء' : 'Action' ?></th>
                                        <th><?= $isRtl ? 'المسؤول' : 'Actor' ?></th>
                                        <th><?= $isRtl ? 'التاريخ والوقت' : 'Timestamp' ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($auditLogs as $log): ?>
                                        <tr>
                                            <td>
                                                <code style="font-size: 0.82rem; background: var(--admin-bg-muted); padding: 0.2rem 0.45rem; border-radius: 4px;"><?= e($log['action']) ?></code>
                                            </td>
                                            <td>
                                                <span style="font-size: 0.85rem;"><?= e($log['actor_name'] ?? 'System') ?></span>
                                            </td>
                                            <td>
                                                <span style="font-size: 0.8rem; font-variant-numeric: tabular-nums; color: var(--admin-text-muted);">
                                                    <?= e(date('Y-m-d H:i:s', strtotime($log['created_at']))) ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="admin-empty-state" style="padding: 1.5rem;">
                            <p class="empty-desc" style="font-size: 0.85rem; margin: 0;"><?= $isRtl ? 'لا توجد سجلات تدقيق سابقة لهذا الحساب.' : 'No previous audit logs for this user.' ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Right / Action Column -->
        <div style="display: flex; flex-direction: column; gap: 1.5rem;">
            <!-- Review Actions Card -->
            <div class="admin-card" style="border-top: 3px solid var(--admin-emerald);">
                <div class="admin-card-header">
                    <h3 class="card-heading" style="font-size: 1.05rem;">
                        <?= $isRtl ? 'إجراء المراجعة الإدارية' : 'Administrative Actions' ?>
                    </h3>
                </div>

                <div class="admin-card-body">
                    <div style="margin-bottom: 1.5rem; padding-bottom: 1.25rem; border-bottom: 1px solid var(--admin-border-subtle);">
                        <span style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.35rem;">
                            <?= $isRtl ? 'الحالة الحالية للاعتماد:' : 'Current Status:' ?>
                        </span>
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <span class="status-pill <?= $badgeClass ?>" style="font-size: 0.88rem; padding: 0.35rem 0.85rem;">
                                <?= e($badgeLabel) ?>
                            </span>
                        </div>
                        <?php if (!empty($rep['reviewer_name'])): ?>
                            <span style="display: block; font-size: 0.74rem; color: var(--admin-text-muted); margin-top: 0.4rem;">
                                <?= $isRtl ? 'تمت المراجعة بواسطة: ' . e($rep['reviewer_name']) . ' (' . e($reviewDate) . ')' : 'Reviewed by: ' . e($rep['reviewer_name']) ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <!-- Action A: Approve Representative -->
                    <?php if ($repStatus !== 'approved'): ?>
                        <form method="POST" action="<?= base_url('website/admin/representatives/action.php') ?>" style="margin-bottom: 1rem;" onsubmit="return confirm('<?= $isRtl ? 'هل أنت متأكد من اعتماد حساب ممثل الحملة ومنحه صلاحية دخول لوحة الممثلين؟' : 'Are you sure you want to approve this representative account?' ?>');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="user_id" value="<?= (int)$rep['id'] ?>">
                            <input type="hidden" name="action_type" value="approve">
                            <input type="hidden" name="return_url" value="website/admin/representatives/view.php?id=<?= (int)$rep['id'] ?>">

                            <div style="margin-bottom: 0.75rem;">
                                <label style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                    <?= $isRtl ? 'ملاحظة إدارية اختيارية (داخلية):' : 'Optional internal admin note:' ?>
                                </label>
                                <textarea name="admin_notes" rows="2" class="filter-input" style="width: 100%; resize: vertical; font-size: 0.85rem;" placeholder="<?= $isRtl ? 'أدخل أي ملاحظة خاصة بالأرشفة...' : 'Admin note...' ?>"></textarea>
                            </div>

                            <button type="submit" class="admin-btn admin-btn-emerald" style="width: 100%; justify-content: center; padding: 0.75rem; font-size: 0.95rem; font-weight: 700;">
                                <?= icon('check-circle', 'icon-sm') ?>
                                <span><?= $isRtl ? 'موافقة واعتماد الحساب' : 'Approve Account' ?></span>
                            </button>
                        </form>
                    <?php endif; ?>

                    <!-- Action B: Reject Representative -->
                    <?php if ($repStatus !== 'rejected'): ?>
                        <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px dashed var(--admin-border-subtle);">
                            <button type="button" class="admin-btn" style="width: 100%; justify-content: center; padding: 0.65rem; background: rgba(220, 38, 38, 0.1); color: #dc2626; border: 1px solid rgba(220, 38, 38, 0.3); font-weight: 700;" onclick="document.getElementById('reject-form-box').style.display = document.getElementById('reject-form-box').style.display === 'none' ? 'block' : 'none';">
                                <?= icon('x-circle', 'icon-sm') ?>
                                <span><?= $isRtl ? 'رفض طلب الحساب...' : 'Reject Application...' ?></span>
                            </button>

                            <div id="reject-form-box" style="display: none; margin-top: 1rem; background: var(--admin-bg-muted); padding: 1rem; border-radius: var(--radius-md); border: 1px solid var(--admin-border-subtle);">
                                <form method="POST" action="<?= base_url('website/admin/representatives/action.php') ?>" onsubmit="return confirm('<?= $isRtl ? 'هل أنت متأكد من رفض هذا الطلب؟' : 'Are you sure you want to reject this application?' ?>');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="user_id" value="<?= (int)$rep['id'] ?>">
                                    <input type="hidden" name="action_type" value="reject">
                                    <input type="hidden" name="return_url" value="website/admin/representatives/view.php?id=<?= (int)$rep['id'] ?>">

                                    <div style="margin-bottom: 0.75rem;">
                                        <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #991b1b; margin-bottom: 0.3rem;">
                                            <?= $isRtl ? 'سبب الرفض (ظاهر لممثل الحملة) *' : 'Rejection Reason (Visible to Rep) *' ?>
                                        </label>
                                        <textarea name="rejection_reason" required rows="3" class="filter-input" style="width: 100%; resize: vertical; font-size: 0.85rem;" placeholder="<?= $isRtl ? 'أدخل سبباً واضحاً لرفض الطلب...' : 'Enter clear reason for rejection...' ?>"></textarea>
                                    </div>

                                    <div style="margin-bottom: 1rem;">
                                        <label style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                            <?= $isRtl ? 'ملاحظة إدارية داخلية (غير ظاهرة للممثل):' : 'Internal Admin Notes (Private):' ?>
                                        </label>
                                        <textarea name="admin_notes" rows="2" class="filter-input" style="width: 100%; resize: vertical; font-size: 0.85rem;" placeholder="<?= $isRtl ? 'ملاحظات سرية للإدارة...' : 'Private notes...' ?>"></textarea>
                                    </div>

                                    <button type="submit" class="admin-btn" style="width: 100%; justify-content: center; background: #dc2626; color: #fff; padding: 0.65rem; font-weight: 700;">
                                        <?= icon('x', 'icon-sm') ?>
                                        <span><?= $isRtl ? 'تأكيد الرفض' : 'Confirm Rejection' ?></span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Security Policy Info Note -->
            <div class="admin-card" style="background: var(--admin-bg-muted);">
                <div class="admin-card-body" style="font-size: 0.82rem; color: var(--admin-text-muted); line-height: 1.6;">
                    <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem; color: var(--admin-emerald); font-weight: 700;">
                        <?= icon('shield', 'icon-xs') ?>
                        <span><?= $isRtl ? 'قواعد الأمان والفصل' : 'Security Policy' ?></span>
                    </div>
                    <p style="margin: 0 0 0.5rem;">
                        <?= $isRtl ? '• اعتماد حساب ممثل الحملة يمنحه فقط إمكانية الدخول إلى بوابة الممثل لإنشاء وإدارة مسودات الحملات الخاصة به.' : '• Approving an account grants portal access to create and manage own drafts only.' ?>
                    </p>
                    <p style="margin: 0; color: #b45309;">
                        <?= $isRtl ? '• اعتماد الممثل لا يعني نشر أي حملة تلقائياً، فنشر الحملات يتطلب مراجعة واعتماداً منفصلاً تماماً.' : '• Representative approval NEVER publishes campaigns automatically.' ?>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/layout-end.php'; ?>
