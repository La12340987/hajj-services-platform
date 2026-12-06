<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin Users Details View
 * Inspect account profile, roles, linked company/campaign relations, status management, and audit trail.
 */

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Services\AdminUserService;

$activeAdminPage = 'users';

$id = max(0, (int)($_GET['id'] ?? 0));
$userService = new AdminUserService();
$item = $id > 0 ? $userService->getUserById($id) : null;
$auditHistory = $id > 0 ? $userService->getAuditHistory($id) : [];

$userName = $item ? trim((string)($item['full_name'] ?? '')) : '';
$siteTitle = $item 
    ? ($isRtl ? 'تفاصيل المستخدم: ' . e($userName) . ' | لوحة تحكم حجك' : 'User Details: ' . e($userName) . ' | Hajjk Admin')
    : ($isRtl ? 'المستخدم غير موجود | لوحة تحكم حجك' : 'User Not Found | Hajjk Admin');

$roleMetadata = AdminUserService::getRoleMetadata();

// Check and consume flash messages
$flashMessage = Session::get('user_flash');
if ($flashMessage) {
    Session::remove('user_flash');
}

$currentUri = current_admin_uri();

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <!-- Header Bar: Breadcrumb + Action Navigation -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/admin/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Dashboard' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <a href="<?= base_url('website/admin/users/index.php') ?>"><?= $isRtl ? 'إدارة المستخدمين' : 'Users Management' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $item ? e($userName) : ($isRtl ? 'غير موجود' : 'Not Found') ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('user', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title">
                    <?= $item ? ($isRtl ? 'تفاصيل المستخدم: ' . e($userName) : 'User Details: ' . e($userName)) : ($isRtl ? 'المستخدم غير موجود' : 'User Not Found') ?>
                </h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl 
                    ? 'معاينة بيانات الحساب، الدور، الارتباط بالحملات، وسجل العمليات الإدارية.' 
                    : 'Inspect account profile, role, campaign associations, and administrative audit trail.' 
                ?>
            </p>
        </div>

        <div class="admin-header-actions">
            <a href="<?= base_url('website/admin/users/index.php') ?>" class="admin-btn admin-btn-outline">
                <?= icon($isRtl ? 'arrow-right' : 'arrow-left', 'icon-xs') ?>
                <span><?= $isRtl ? 'العودة للمستخدمين' : 'Back to Users' ?></span>
            </a>
        </div>
    </header>

    <!-- Flash Message Notification -->
    <?php if (!empty($flashMessage)): ?>
        <div class="admin-flash-banner <?= ($flashMessage['type'] ?? '') === 'error' ? 'flash-error' : 'flash-success' ?>" role="status" aria-live="polite">
            <div class="flash-icon">
                <?= icon(($flashMessage['type'] ?? '') === 'error' ? 'alert-triangle' : 'check-circle', 'icon-sm') ?>
            </div>
            <div class="flash-text">
                <?= e($isRtl ? ($flashMessage['message_ar'] ?? '') : ($flashMessage['message_en'] ?? '')) ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!$item): ?>
        <section class="admin-card">
            <div class="admin-empty-state" style="padding: 3rem 1.5rem;">
                <div class="empty-icon-wrap">
                    <?= icon('alert-triangle', 'icon-md') ?>
                </div>
                <h3 class="empty-title"><?= $isRtl ? 'لم يتم العثور على حساب المستخدم المطلوب.' : 'The requested user account was not found.' ?></h3>
                <p class="empty-desc"><?= $isRtl ? 'قد يكون المعرف غير صحيح أو تم نقل الحساب.' : 'The account ID may be invalid or does not exist.' ?></p>
                <div style="margin-top: 1rem;">
                    <a href="<?= base_url('website/admin/users/index.php') ?>" class="admin-btn admin-btn-emerald">
                        <?= icon($isRtl ? 'arrow-right' : 'arrow-left', 'icon-xs') ?>
                        <span><?= $isRtl ? 'العودة لقائمة المستخدمين' : 'Return to Users' ?></span>
                    </a>
                </div>
            </div>
        </section>
    <?php else: ?>
        <?php
            $userId = (int)($item['id'] ?? 0);
            $userInitial = mb_substr($userName !== '' ? $userName : 'م', 0, 1, 'UTF-8');
            $userAvatarSrc = !empty($item['avatar_url'])
                ? ((str_starts_with($item['avatar_url'], 'http') || str_starts_with($item['avatar_url'], '/')) 
                    ? $item['avatar_url'] 
                    : base_url($item['avatar_url']))
                : null;
            
            $roleCode = (string)($item['role_code'] ?? 'pilgrim');
            $roleMeta = $roleMetadata[$roleCode] ?? [
                'ar'    => $item['role_name_ar'] ?? $roleCode,
                'en'    => $item['role_name_en'] ?? $roleCode,
                'class' => 'role-badge-pilgrim',
            ];

            $isActive = (int)($item['is_active'] ?? 1) === 1;
            $isCurrentLoggedInUser = ($userId === (int)($user['id'] ?? 0));

            $compName = $isRtl 
                ? (!empty($item['company_name_ar']) ? $item['company_name_ar'] : (!empty($item['company_name_en']) ? $item['company_name_en'] : '')) 
                : (!empty($item['company_name_en']) ? $item['company_name_en'] : (!empty($item['company_name_ar']) ? $item['company_name_ar'] : ''));
            $campName = $isRtl 
                ? (!empty($item['campaign_name_ar']) ? $item['campaign_name_ar'] : (!empty($item['campaign_name_en']) ? $item['campaign_name_en'] : '')) 
                : (!empty($item['campaign_name_en']) ? $item['campaign_name_en'] : (!empty($item['campaign_name_ar']) ? $item['campaign_name_ar'] : ''));

            $createdDate = !empty($item['created_at']) ? date('Y-m-d H:i', strtotime((string)$item['created_at'])) : '—';
            $updatedDate = !empty($item['updated_at']) ? date('Y-m-d H:i', strtotime((string)$item['updated_at'])) : '—';
            $emailVerifiedDate = !empty($item['email_verified_at']) ? date('Y-m-d H:i', strtotime((string)$item['email_verified_at'])) : null;
        ?>

        <!-- Primary Overview Grid -->
        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
            <!-- Left Column: User Identity & Account Actions -->
            <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                <!-- Profile Overview Card -->
                <section class="admin-card">
                    <div class="admin-card-header">
                        <div class="card-title-wrap">
                            <div class="card-title-icon">
                                <?= icon('user', 'icon-sm') ?>
                            </div>
                            <h2 class="card-heading"><?= $isRtl ? 'بيانات الحساب الشخصية' : 'Personal Account Profile' ?></h2>
                        </div>
                        <?php if ($isActive): ?>
                            <span class="status-pill status-published"><?= $isRtl ? 'نشط' : 'Active' ?></span>
                        <?php else: ?>
                            <span class="status-pill status-rejected"><?= $isRtl ? 'موقوف' : 'Suspended' ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="admin-card-body" style="padding: 1.5rem;">
                        <div style="display: flex; align-items: center; gap: 1.25rem; padding-bottom: 1.25rem; border-bottom: 1px solid var(--admin-border-subtle); margin-bottom: 1.25rem;">
                            <div class="review-avatar-box user-avatar-circle" style="width: 56px; height: 56px; font-size: 1.4rem;" aria-hidden="true">
                                <?php if ($userAvatarSrc): ?>
                                    <img src="<?= e($userAvatarSrc) ?>" alt="" class="user-avatar-img" onerror="this.onerror=null; this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='flex';">
                                    <span class="user-avatar-fallback" style="display: none;"><?= e($userInitial) ?></span>
                                <?php else: ?>
                                    <span class="user-avatar-fallback"><?= e($userInitial) ?></span>
                                <?php endif; ?>
                            </div>
                            <div>
                                <h3 style="font-size: 1.2rem; font-weight: 700; color: var(--admin-text-title); margin: 0 0 0.35rem 0;">
                                    <?= e($userName) ?>
                                    <?php if ($isCurrentLoggedInUser): ?>
                                        <span class="self-tag"><?= $isRtl ? '(حسابك الحالي)' : '(Your Account)' ?></span>
                                    <?php endif; ?>
                                </h3>
                                <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                                    <span class="status-pill <?= e($roleMeta['class']) ?>">
                                        <?= e($isRtl ? $roleMeta['ar'] : $roleMeta['en']) ?>
                                    </span>
                                    <span style="font-family: monospace; font-size: 0.82rem; color: var(--admin-text-muted);">
                                        ID #<?= $userId ?>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Account Specification Grid -->
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem; font-size: 0.88rem;">
                            <div>
                                <span style="display: block; color: var(--admin-text-muted); margin-bottom: 0.25rem;"><?= $isRtl ? 'البريد الإلكتروني' : 'Email Address' ?></span>
                                <span style="font-weight: 600; color: var(--admin-text-main);"><?= e(!empty($item['email']) ? (string)$item['email'] : ($isRtl ? 'غير متوفر' : 'Not available')) ?></span>
                                <?php if ($emailVerifiedDate): ?>
                                    <span style="display: block; font-size: 0.75rem; color: var(--admin-emerald); margin-top: 0.2rem;">
                                        <?= icon('check', 'icon-xs') ?> <?= $isRtl ? 'تم التحقق من البريد' : 'Email Verified' ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <div>
                                <span style="display: block; color: var(--admin-text-muted); margin-bottom: 0.25rem;"><?= $isRtl ? 'رقم الجوال' : 'Phone Number' ?></span>
                                <span style="font-weight: 600; color: var(--admin-text-main); direction: ltr; display: inline-block; font-family: monospace;">
                                    <?= e(!empty($item['phone']) ? (string)$item['phone'] : ($isRtl ? 'غير متوفر' : 'Not available')) ?>
                                </span>
                            </div>

                            <div>
                                <span style="display: block; color: var(--admin-text-muted); margin-bottom: 0.25rem;"><?= $isRtl ? 'الجنسية' : 'Nationality' ?></span>
                                <span style="font-weight: 500; color: var(--admin-text-main);">
                                    <?= e(!empty($item['nationality']) ? (string)$item['nationality'] : ($isRtl ? 'غير محددة' : 'Not specified')) ?>
                                </span>
                            </div>

                            <div>
                                <span style="display: block; color: var(--admin-text-muted); margin-bottom: 0.25rem;"><?= $isRtl ? 'الهوية الوطنية / الإقامة' : 'National ID / Iqama' ?></span>
                                <span style="font-weight: 500; color: var(--admin-text-main); font-family: monospace;">
                                    <?= e(!empty($item['national_id']) ? (string)$item['national_id'] : ($isRtl ? 'غير مسجلة' : 'Not registered')) ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Status Management Controls (Strict POST + CSRF + Self-Suspension Safeguard) -->
                <section class="admin-card">
                    <div class="admin-card-header">
                        <div class="card-title-wrap">
                            <div class="card-title-icon">
                                <?= icon('shield-check', 'icon-sm') ?>
                            </div>
                            <h2 class="card-heading"><?= $isRtl ? 'إدارة حالة الحساب والصلاحيات' : 'Account Status Management' ?></h2>
                        </div>
                    </div>

                    <div class="admin-card-body" style="padding: 1.25rem 1.5rem;">
                        <p style="font-size: 0.85rem; color: var(--admin-text-muted); margin: 0 0 1.25rem 0; line-height: 1.6;">
                            <?= $isRtl 
                                ? 'يمكن تعليق الحساب لمنع تسجيل الدخول أو إعادة تفعيله. تُسجل كافة القرارات الإدارية في سجلات التدقيق (Audit Logs). الحذف النهائي للحسابات معطل حفاظًا على السجلات التاريخية.' 
                                : 'Accounts can be suspended to prohibit login or reactivated at any time. Hard deletion is disabled to preserve auditable platform history.' 
                            ?>
                        </p>

                        <?php if ($isCurrentLoggedInUser): ?>
                            <div class="admin-system-notice-card" style="margin-bottom: 0;">
                                <div class="system-notice-icon">
                                    <?= icon('lock', 'icon-md') ?>
                                </div>
                                <div class="system-notice-content">
                                    <span class="system-notice-title"><?= $isRtl ? 'إجراءات التعليق معطلة لحسابك الحالي' : 'Self-Suspension Protection Active' ?></span>
                                    <p class="system-notice-desc">
                                        <?= $isRtl 
                                            ? 'لا يمكن تعليق الحساب المسجل به حاليًا كإجراء أمان لمنع فقدان الوصول الإداري إلى المنظومة.' 
                                            : 'You cannot suspend your own active administrator account to prevent accidental platform lockout.' 
                                        ?>
                                    </p>
                                </div>
                            </div>
                        <?php else: ?>
                            <form method="POST" action="<?= base_url('website/admin/users/action.php') ?>" onsubmit="return confirm('<?= $isActive ? ($isRtl ? 'هل أنت متأكد من رغبتك في تعليق هذا الحساب؟' : 'Are you sure you want to suspend this account?') : ($isRtl ? 'هل أنت متأكد من رغبتك في إعادة تفعيل هذا الحساب؟' : 'Are you sure you want to reactivate this account?') ?>');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="user_id" value="<?= $userId ?>">
                                <input type="hidden" name="return_url" value="<?= e($currentUri) ?>">
                                
                                <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
                                    <?php if ($isActive): ?>
                                        <button type="submit" class="admin-btn admin-btn-danger">
                                            <?= icon('x', 'icon-xs') ?>
                                            <span><?= $isRtl ? 'تعليق الحساب (إيقاف الدخول)' : 'Suspend Account' ?></span>
                                        </button>
                                    <?php else: ?>
                                        <button type="submit" class="admin-btn admin-btn-emerald">
                                            <?= icon('check', 'icon-xs') ?>
                                            <span><?= $isRtl ? 'إعادة تفعيل الحساب' : 'Reactivate Account' ?></span>
                                        </button>
                                    <?php endif; ?>

                                    <span style="font-size: 0.8rem; color: var(--admin-text-muted);">
                                        <?= $isRtl ? 'الحالة الحالية: ' : 'Current State: ' ?><strong><?= $isActive ? ($isRtl ? 'نشط' : 'Active') : ($isRtl ? 'موقوف' : 'Suspended') ?></strong>
                                    </span>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </section>
            </div>

            <!-- Right Column: Campaign / Company Linkage & Timestamps -->
            <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                <!-- Linked Company / Campaign Relationship -->
                <section class="admin-card">
                    <div class="admin-card-header">
                        <div class="card-title-wrap">
                            <div class="card-title-icon">
                                <?= icon('briefcase', 'icon-sm') ?>
                            </div>
                            <h3 class="card-heading"><?= $isRtl ? 'الارتباط المهني والحملات' : 'Affiliation & Campaigns' ?></h3>
                        </div>
                    </div>
                    <div class="admin-card-body" style="padding: 1.25rem;">
                        <?php if ($roleCode === 'campaign_representative'): ?>
                            <?php if (!empty($compName)): ?>
                                <div style="display: flex; flex-direction: column; gap: 0.65rem; font-size: 0.85rem;">
                                    <div>
                                        <span style="color: var(--admin-text-muted); display: block; margin-bottom: 0.2rem;"><?= $isRtl ? 'الشركة الممثلة' : 'Represented Company' ?></span>
                                        <span style="font-weight: 700; color: var(--admin-text-title); font-size: 0.95rem;"><?= e($compName) ?></span>
                                    </div>
                                    <?php if (!empty($item['commercial_registration_number'])): ?>
                                        <div style="display: flex; justify-content: space-between;">
                                            <span style="color: var(--admin-text-muted);"><?= $isRtl ? 'السجل التجاري' : 'CR Number' ?></span>
                                            <span style="font-family: monospace;"><?= e($item['commercial_registration_number']) ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($item['license_number'])): ?>
                                        <div style="display: flex; justify-content: space-between;">
                                            <span style="color: var(--admin-text-muted);"><?= $isRtl ? 'رقم الترخيص' : 'License Number' ?></span>
                                            <span style="font-family: monospace;"><?= e($item['license_number']) ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($campName)): ?>
                                        <div style="border-top: 1px solid var(--admin-border-subtle); padding-top: 0.65rem;">
                                            <span style="color: var(--admin-text-muted); display: block; margin-bottom: 0.2rem;"><?= $isRtl ? 'الحملة المرتبطة' : 'Linked Campaign' ?></span>
                                            <span style="font-weight: 600; color: var(--admin-text-main);"><?= e($campName) ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($item['submissions_count'])): ?>
                                        <div style="display: flex; justify-content: space-between; border-top: 1px solid var(--admin-border-subtle); padding-top: 0.65rem;">
                                            <span style="color: var(--admin-text-muted);"><?= $isRtl ? 'طلبات التقديم' : 'Submissions' ?></span>
                                            <span style="font-weight: 600;"><?= (int)$item['submissions_count'] ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <p style="font-size: 0.85rem; color: var(--admin-text-muted); font-style: italic; margin: 0;">
                                    <?= $isRtl ? 'هذا الممثل غير مرتبط بشركة أو حملة مسجلة حاليًا.' : 'This representative is not assigned to any registered company yet.' ?>
                                </p>
                            <?php endif; ?>
                        <?php elseif ($roleCode === 'admin'): ?>
                            <div style="font-size: 0.85rem; color: var(--admin-emerald); font-weight: 600; line-height: 1.5;">
                                <?= icon('shield-check', 'icon-xs') ?>
                                <?= $isRtl ? 'حساب مدير نظام يتمتع بصلاحيات كاملة للتدقيق والتحقق.' : 'System Administrator with full auditing and platform verification privileges.' ?>
                            </div>
                        <?php else: ?>
                            <p style="font-size: 0.85rem; color: var(--admin-text-muted); margin: 0;">
                                <?= $isRtl ? 'حساب مستخدم / حاج عادي. لا يرتبط بتمثيل شركات أو حملات.' : 'Standard pilgrim / visitor account. Not affiliated with campaigns.' ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </section>

                <!-- Timestamps Card -->
                <section class="admin-card">
                    <div class="admin-card-header">
                        <div class="card-title-wrap">
                            <div class="card-title-icon">
                                <?= icon('clock', 'icon-sm') ?>
                            </div>
                            <h3 class="card-heading"><?= $isRtl ? 'سجل التواريخ' : 'Timestamps' ?></h3>
                        </div>
                    </div>
                    <div class="admin-card-body" style="padding: 1.25rem; font-size: 0.85rem;">
                        <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: var(--admin-text-muted);"><?= $isRtl ? 'تاريخ التسجيل' : 'Registered At' ?></span>
                                <span style="font-weight: 500;"><?= e($createdDate) ?></span>
                            </div>
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: var(--admin-text-muted);"><?= $isRtl ? 'آخر تحديث' : 'Updated At' ?></span>
                                <span style="font-weight: 500;"><?= e($updatedDate) ?></span>
                            </div>
                            <?php if ($emailVerifiedDate): ?>
                                <div style="display: flex; justify-content: space-between; border-top: 1px solid var(--admin-border-subtle); padding-top: 0.65rem;">
                                    <span style="color: var(--admin-text-muted);"><?= $isRtl ? 'توثيق البريد' : 'Email Verified' ?></span>
                                    <span style="font-weight: 600; color: var(--admin-emerald);"><?= e($emailVerifiedDate) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        <!-- Immutable Audit Trail History Section -->
        <section class="admin-card" style="margin-bottom: 2rem;">
            <div class="admin-card-header">
                <div class="card-title-wrap">
                    <div class="card-title-icon">
                        <?= icon('clipboard', 'icon-sm') ?>
                    </div>
                    <h3 class="card-heading"><?= $isRtl ? 'سجل التدقيق الإداري لهذا الحساب (Audit Trail)' : 'User Audit Trail' ?></h3>
                </div>
                <span class="status-pill status-archived">
                    <?= count($auditHistory) ?> <?= $isRtl ? 'إجراء مسجل' : 'events logged' ?>
                </span>
            </div>

            <div class="admin-card-body" style="padding: 0;">
                <?php if (!empty($auditHistory)): ?>
                    <div class="admin-table-container">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th><?= $isRtl ? 'الإجراء' : 'Action' ?></th>
                                    <th><?= $isRtl ? 'المسؤول' : 'Actor' ?></th>
                                    <th><?= $isRtl ? 'الحالة السابقة' : 'Old Value' ?></th>
                                    <th><?= $isRtl ? 'الحالة الجديدة' : 'New Value' ?></th>
                                    <th><?= $isRtl ? 'عنوان IP' : 'IP Address' ?></th>
                                    <th><?= $isRtl ? 'الوقت والتاريخ' : 'Timestamp' ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($auditHistory as $log): ?>
                                    <?php
                                        $oldVals = json_decode((string)($log['old_values'] ?? '{}'), true) ?: [];
                                        $newVals = json_decode((string)($log['new_values'] ?? '{}'), true) ?: [];
                                        $logTime = !empty($log['created_at']) ? date('Y-m-d H:i:s', strtotime((string)$log['created_at'])) : '—';
                                        
                                        $oldStatusLabel = isset($oldVals['is_active']) 
                                            ? ((int)$oldVals['is_active'] === 1 ? ($isRtl ? 'نشط (1)' : 'Active (1)') : ($isRtl ? 'موقوف (0)' : 'Suspended (0)')) 
                                            : '—';
                                        $newStatusLabel = isset($newVals['is_active']) 
                                            ? ((int)$newVals['is_active'] === 1 ? ($isRtl ? 'نشط (1)' : 'Active (1)') : ($isRtl ? 'موقوف (0)' : 'Suspended (0)')) 
                                            : '—';
                                    ?>
                                    <tr>
                                        <td>
                                            <span class="status-pill status-submitted" style="font-family: monospace; font-size: 0.75rem;">
                                                <?= e($log['action']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span style="font-weight: 600; font-size: 0.85rem;">
                                                <?= e($log['actor_name'] ?? ('ID #' . (int)($log['actor_user_id'] ?? 0))) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span style="font-size: 0.8rem; color: var(--admin-text-muted);">
                                                <?= e($oldStatusLabel) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span style="font-size: 0.8rem; font-weight: 600; color: var(--admin-emerald);">
                                                <?= e($newStatusLabel) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span style="font-family: monospace; font-size: 0.75rem; color: var(--admin-text-muted);">
                                                <?= e($log['ip_address'] ?? '—') ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span style="font-size: 0.8rem; color: var(--admin-text-muted); white-space: nowrap;">
                                                <?= e($logTime) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div style="padding: 2rem; text-align: center; color: var(--admin-text-muted); font-size: 0.9rem;">
                        <?= $isRtl ? 'لا توجد إجراءات تدقيق إدارية مسجلة لهذا الحساب حتى الآن.' : 'No audit events recorded for this user yet.' ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>
</div>

<?php require_once dirname(__DIR__) . '/includes/layout-end.php'; ?>
