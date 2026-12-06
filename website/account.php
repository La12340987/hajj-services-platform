<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/backend/bootstrap.php';
require_once __DIR__ . '/includes/icons.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Services\AccountService;
use HajjPlatform\Lang\I18n;

// Strict authentication guard: Personal self-service for currently authenticated user ONLY
$user = require_auth();
$userId = (int)$user['id'];
$isRtl = I18n::isRtl();

$accountService = new AccountService();

// Retrieve flash feedback
$feedback = Session::get('account_feedback');
Session::remove('account_feedback');

// Handle self-service actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['_csrf_token'] ?? null)) {
        Session::set('account_feedback', [
            'type' => 'danger',
            'message' => $isRtl ? 'انتهت صلاحية الجلسة أو رمز الأمان غير صحيح. يرجى إعادة المحاولة.' : 'Session expired or invalid security token. Please try again.'
        ]);
        redirect(base_url('website/account.php'));
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'update_profile') {
        $res = $accountService->updatePersonalInfo($userId, [
            'full_name'   => $_POST['full_name'] ?? '',
            'email'       => $_POST['email'] ?? '',
            'phone'       => $_POST['phone'] ?? '',
            'nationality' => $_POST['nationality'] ?? '',
            'national_id' => $_POST['national_id'] ?? '',
        ]);

        if ($res['success']) {
            Session::set('account_feedback', ['type' => 'success', 'message' => $res['message']]);
        } else {
            $errMsg = $res['error'] ?? (isset($res['errors']) ? reset($res['errors']) : ($isRtl ? 'حدث خطأ أثناء حفظ المعلومات.' : 'Error saving information.'));
            Session::set('account_feedback', ['type' => 'danger', 'message' => $errMsg]);
        }
        redirect(base_url('website/account.php'));
    }

    if ($action === 'update_photo') {
        $file = $_FILES['avatar'] ?? [];
        $res = $accountService->updateProfilePhoto($userId, $file);

        if ($res['success']) {
            Session::set('account_feedback', ['type' => 'success', 'message' => $res['message']]);
        } else {
            Session::set('account_feedback', ['type' => 'danger', 'message' => $res['error'] ?? ($isRtl ? 'فشل في تحديث صورة الملف الشخصي.' : 'Failed to update profile photo.')]);
        }
        redirect(base_url('website/account.php'));
    }

    if ($action === 'change_password') {
        $res = $accountService->changePassword(
            $userId,
            (string)($_POST['current_password'] ?? ''),
            (string)($_POST['new_password'] ?? ''),
            (string)($_POST['confirm_password'] ?? '')
        );

        if ($res['success']) {
            Session::set('account_feedback', ['type' => 'success', 'message' => $res['message']]);
        } else {
            Session::set('account_feedback', ['type' => 'danger', 'message' => $res['error'] ?? ($isRtl ? 'فشل في تغيير كلمة المرور.' : 'Failed to change password.')]);
        }
        redirect(base_url('website/account.php'));
    }

    redirect(base_url('website/account.php'));
}

// Fetch fresh user record
$freshUser = $accountService->getUser($userId) ?: $user;
$userInitials = mb_substr((string)($freshUser['full_name'] ?? 'م'), 0, 1, 'UTF-8');

// Resolve canonical avatar URL
$avatarSrc = !empty($freshUser['avatar_url'])
    ? ((str_starts_with($freshUser['avatar_url'], 'http') || str_starts_with($freshUser['avatar_url'], '/')) ? $freshUser['avatar_url'] : base_url($freshUser['avatar_url']))
    : null;

// Determine shell: Role-aware integration (Admin / Representative / Public fallback)
$isAdmin = (($freshUser['role_code'] ?? '') === 'admin');
$isRep = (($freshUser['role_code'] ?? '') === 'campaign_representative');
$isApprovedRep = $isRep && (($freshUser['approval_status'] ?? '') === 'approved') && ((int)($freshUser['is_active'] ?? 1) === 1);

// Route Pilgrim to the dedicated Public Pilgrim Account Experience
if (!$isAdmin && !$isApprovedRep) {
    redirect(base_url('website/account/index.php'));
}

// Active page state: Strict - NO sidebar module active for Profile
$activeAdminPage = '';
$activeRepPage = '';
$siteTitle = $isRtl 
    ? ($isRep ? 'الملف الشخصي | بوابة ممثل الحملة' : 'الملف الشخصي | لوحة تحكم حجك')
    : ($isRep ? 'Profile | Campaign Representative Portal' : 'Profile | Hajjk Admin');

if ($isAdmin) {
    require_once __DIR__ . '/admin/includes/layout-start.php';
} elseif ($isApprovedRep) {
    require_once __DIR__ . '/representative/includes/layout-start.php';
} else {
    $pageTitle = $isRtl ? 'الملف الشخصي' : 'Profile';
    require_once __DIR__ . '/includes/header.php';
}

$dashboardUrl = $isApprovedRep 
    ? base_url('website/representative/index.php') 
    : ($isAdmin ? base_url('website/admin/index.php') : base_url('website/index.php'));
?>

<div class="admin-content-container">
    <!-- Breadcrumb & Top Page Header (NO HERO BANNER) -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumbs' ?>">
                <a href="<?= $dashboardUrl ?>"><?= $isRtl ? 'الرئيسية' : 'Home' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'الملف الشخصي' : 'Profile' ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('user', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'الملف الشخصي' : 'Profile' ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl ? 'إدارة بيانات حسابك ومعلومات التواصل والصورة الشخصية.' : 'Manage your account information, contact details, and profile image.' ?>
            </p>
        </div>
    </header>

    <!-- Feedback Alerts -->
    <?php if ($feedback): ?>
        <div class="alert alert-<?= $feedback['type'] === 'success' ? 'success' : 'danger' ?>" role="alert" style="margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.75rem; padding: 1rem 1.25rem; border-radius: 10px; background: <?= $feedback['type'] === 'success' ? 'rgba(16, 185, 129, 0.1)' : 'rgba(220, 38, 38, 0.1)' ?>; border: 1px solid <?= $feedback['type'] === 'success' ? 'rgba(16, 185, 129, 0.25)' : 'rgba(220, 38, 38, 0.25)' ?>; color: <?= $feedback['type'] === 'success' ? '#065F46' : '#991B1B' ?>;">
            <?= icon($feedback['type'] === 'success' ? 'check' : 'alert-triangle', 'icon-sm') ?>
            <span style="font-size: 0.92rem; font-weight: 600;"><?= e($feedback['message']) ?></span>
        </div>
    <?php endif; ?>

    <!-- 1. Top Row: Personal Information (Main/Right in RTL) + Profile Summary (Secondary/Left in RTL) -->
    <div class="profile-grid-top">
        <!-- Main: Personal Information Card -->
        <section class="profile-card profile-main-col" aria-labelledby="personal-info-heading">
            <div class="profile-card-header">
                <h2 id="personal-info-heading" class="profile-card-title">
                    <?= icon('user', 'icon-sm') ?>
                    <span><?= $isRtl ? 'المعلومات الشخصية' : 'Personal Information' ?></span>
                </h2>
            </div>
            <div class="profile-card-body">
                <form method="POST" action="<?= base_url('website/account.php') ?>" class="profile-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_profile">

                    <!-- Row 1: Full Name (Full width on desktop) -->
                    <div class="profile-field-group">
                        <label for="field-full-name" class="profile-label">
                            <?= $isRtl ? 'الاسم الكامل' : 'Full Name' ?><span class="required-indicator">*</span>
                        </label>
                        <input 
                            type="text" 
                            id="field-full-name" 
                            name="full_name" 
                            value="<?= e($freshUser['full_name']) ?>" 
                            required 
                            maxlength="100" 
                            class="profile-input"
                        >
                    </div>

                    <!-- Row 2: Email 50% + Phone 50% (Desktop), Stacked (Mobile) -->
                    <div class="profile-form-row">
                        <!-- Email -->
                        <div class="profile-field-group">
                            <label for="field-email" class="profile-label">
                                <?= $isRtl ? 'البريد الإلكتروني' : 'Email Address' ?><span class="required-indicator">*</span>
                            </label>
                            <input 
                                type="email" 
                                id="field-email" 
                                name="email" 
                                value="<?= e($freshUser['email']) ?>" 
                                required 
                                class="profile-input" 
                                dir="ltr"
                            >
                        </div>

                        <!-- Phone -->
                        <div class="profile-field-group">
                            <label for="field-phone" class="profile-label">
                                <?= $isRtl ? 'رقم الجوال' : 'Phone Number' ?><span class="required-indicator">*</span>
                            </label>
                            <input 
                                type="text" 
                                id="field-phone" 
                                name="phone" 
                                value="<?= e($freshUser['phone']) ?>" 
                                required 
                                class="profile-input" 
                                dir="ltr"
                            >
                        </div>
                    </div>

                    <!-- Row 3: Nationality & National ID / Iqama -->
                    <div class="profile-form-row">
                        <!-- Nationality -->
                        <div class="profile-field-group">
                            <label for="field-nationality" class="profile-label">
                                <?= $isRtl ? 'الجنسية' : 'Nationality' ?>
                            </label>
                            <input 
                                type="text" 
                                id="field-nationality" 
                                name="nationality" 
                                value="<?= e($freshUser['nationality'] ?? '') ?>" 
                                maxlength="80"
                                class="profile-input" 
                                placeholder="<?= $isRtl ? 'مثال: سعودي' : 'e.g. Saudi' ?>"
                            >
                        </div>

                        <!-- National ID / Iqama -->
                        <div class="profile-field-group">
                            <label for="field-national-id" class="profile-label">
                                <?= $isRtl ? 'رقم الهوية / الإقامة' : 'National ID / Iqama Number' ?>
                            </label>
                            <input 
                                type="text" 
                                id="field-national-id" 
                                name="national_id" 
                                value="<?= e($freshUser['national_id'] ?? '') ?>" 
                                maxlength="50"
                                class="profile-input" 
                                dir="ltr"
                                placeholder="<?= $isRtl ? 'أدخل رقم الهوية أو الإقامة' : 'Enter National ID or Iqama' ?>"
                            >
                        </div>
                    </div>

                    <div style="margin-top: 0.25rem;">
                        <button type="submit" class="profile-btn-primary">
                            <?= icon('check', 'icon-xs') ?>
                            <span><?= $isRtl ? 'حفظ التغييرات' : 'Save Changes' ?></span>
                        </button>
                    </div>
                </form>
            </div>
        </section>

        <!-- Secondary: Profile Summary Card -->
        <section class="profile-card profile-side-col" aria-label="<?= $isRtl ? 'ملخص الحساب' : 'Profile Summary' ?>" style="text-align: center;">
            <div class="profile-card-body" style="padding: 1.75rem 1.5rem; display: flex; flex-direction: column; align-items: center;">
                <!-- Circular Avatar (96-120px) with Emerald/Gold Border -->
                <div style="width: 104px; height: 104px; border-radius: 50%; border: 3px solid var(--admin-border-gold); background: var(--admin-emerald); color: #FFFFFF; display: flex; align-items: center; justify-content: center; font-size: 2.2rem; font-weight: 800; overflow: hidden; margin-bottom: 0.85rem; box-shadow: 0 4px 14px rgba(15, 62, 50, 0.15);">
                    <?php if ($avatarSrc): ?>
                        <img src="<?= e($avatarSrc) ?>" alt="<?= e($freshUser['full_name']) ?>" style="width: 100%; height: 100%; object-fit: cover;">
                    <?php else: ?>
                        <span><?= e($userInitials) ?></span>
                    <?php endif; ?>
                </div>

                <!-- Representative Name -->
                <h3 style="font-size: 1.15rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 0.35rem;">
                    <?= e($freshUser['full_name']) ?>
                </h3>

                <!-- Email -->
                <p style="font-size: 0.88rem; color: var(--admin-text-muted); margin: 0 0 0.85rem; word-break: break-all;" dir="ltr">
                    <?= e($freshUser['email']) ?>
                </p>

                <!-- Account Approval / Role Badge -->
                <div style="margin-bottom: 1.15rem;">
                    <?php if ($isRep): ?>
                        <span class="badge badge-emerald" style="display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.35rem 0.85rem; border-radius: 999px; font-size: 0.82rem; font-weight: 700; background: rgba(16, 185, 129, 0.12); color: #047857; border: 1px solid rgba(16, 185, 129, 0.25);">
                            <?= icon('shield-check', 'icon-xs') ?>
                            <span><?= $isRtl ? 'معتمد' : 'Approved' ?></span>
                        </span>
                    <?php elseif ($isAdmin): ?>
                        <span class="badge badge-emerald" style="display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.35rem 0.85rem; border-radius: 999px; font-size: 0.82rem; font-weight: 700; background: rgba(16, 185, 129, 0.12); color: #047857; border: 1px solid rgba(16, 185, 129, 0.25);">
                            <?= icon('shield-check', 'icon-xs') ?>
                            <span><?= $isRtl ? 'مدير النظام' : 'Administrator' ?></span>
                        </span>
                    <?php else: ?>
                        <span class="badge badge-emerald" style="display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.35rem 0.85rem; border-radius: 999px; font-size: 0.82rem; font-weight: 700; background: rgba(16, 185, 129, 0.12); color: #047857; border: 1px solid rgba(16, 185, 129, 0.25);">
                            <?= icon('check', 'icon-xs') ?>
                            <span><?= $isRtl ? 'نشط' : 'Active' ?></span>
                        </span>
                    <?php endif; ?>
                </div>

                <div style="width: 100%; border-top: 1px solid var(--admin-border-subtle); padding-top: 1.15rem;">
                    <!-- Upload Photo Form -->
                    <form id="avatar-upload-form" method="POST" action="<?= base_url('website/account.php') ?>" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update_photo">
                        <input type="file" id="avatar-file-input" name="avatar" accept="image/jpeg,image/png,image/webp" style="display: none;" aria-hidden="true">
                        
                        <button type="button" id="avatar-trigger-btn" class="profile-btn-outline" style="min-height: 42px; width: 100%; justify-content: center; font-size: 0.88rem;">
                            <?= icon('camera', 'icon-sm') ?>
                            <span><?= $isRtl ? 'تغيير الصورة' : 'Change Photo' ?></span>
                        </button>
                    </form>
                    <span style="display: block; font-size: 0.74rem; color: var(--admin-text-muted); margin-top: 0.45rem;">
                        <?= $isRtl ? 'JPG, PNG أو WebP (الحد الأقصى 2 ميجابايت)' : 'JPG, PNG or WebP (Max 2MB)' ?>
                    </span>
                </div>
            </div>
        </section>
    </div>

    <!-- 2. Bottom Row: Security & Password Card + Account Information Card -->
    <div class="profile-grid-two">
        <!-- Security & Password Card -->
        <section class="profile-card" aria-labelledby="account-security-heading">
            <div class="profile-card-header">
                <h2 id="account-security-heading" class="profile-card-title">
                    <?= icon('lock', 'icon-sm') ?>
                    <span><?= $isRtl ? 'الأمان وكلمة المرور' : 'Security & Password' ?></span>
                </h2>
            </div>
            <div class="profile-card-body">
                <form method="POST" action="<?= base_url('website/account.php') ?>" class="profile-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="change_password">

                    <!-- Current Password -->
                    <div class="profile-field-group">
                        <label for="field-current-password" class="profile-label">
                            <?= $isRtl ? 'كلمة المرور الحالية' : 'Current Password' ?><span class="required-indicator">*</span>
                        </label>
                        <div class="password-input-wrap">
                            <input 
                                type="password" 
                                id="field-current-password" 
                                name="current_password" 
                                required 
                                autocomplete="current-password"
                                class="profile-input" 
                                dir="ltr"
                            >
                            <button type="button" class="password-toggle-btn" aria-label="<?= $isRtl ? 'إظهار كلمة المرور' : 'Show password' ?>">
                                <?= icon('eye', 'icon-sm') ?>
                            </button>
                        </div>
                    </div>

                    <!-- New Password -->
                    <div class="profile-field-group">
                        <label for="field-new-password" class="profile-label">
                            <?= $isRtl ? 'كلمة المرور الجديدة' : 'New Password' ?><span class="required-indicator">*</span>
                        </label>
                        <div class="password-input-wrap">
                            <input 
                                type="password" 
                                id="field-new-password" 
                                name="new_password" 
                                required 
                                minlength="8" 
                                autocomplete="new-password"
                                class="profile-input" 
                                dir="ltr"
                            >
                            <button type="button" class="password-toggle-btn" aria-label="<?= $isRtl ? 'إظهار كلمة المرور' : 'Show password' ?>">
                                <?= icon('eye', 'icon-sm') ?>
                            </button>
                        </div>
                    </div>

                    <!-- Confirm New Password -->
                    <div class="profile-field-group">
                        <label for="field-confirm-password" class="profile-label">
                            <?= $isRtl ? 'تأكيد كلمة المرور الجديدة' : 'Confirm New Password' ?><span class="required-indicator">*</span>
                        </label>
                        <div class="password-input-wrap">
                            <input 
                                type="password" 
                                id="field-confirm-password" 
                                name="confirm_password" 
                                required 
                                minlength="8" 
                                autocomplete="new-password"
                                class="profile-input" 
                                dir="ltr"
                            >
                            <button type="button" class="password-toggle-btn" aria-label="<?= $isRtl ? 'إظهار كلمة المرور' : 'Show password' ?>">
                                <?= icon('eye', 'icon-sm') ?>
                            </button>
                        </div>
                    </div>

                    <p style="margin: 0; font-size: 0.8rem; color: var(--admin-text-muted); line-height: 1.4;">
                        <?= $isRtl ? 'يجب أن لا تقل كلمة المرور عن 8 أحرف وتحتوي على أحرف وأرقام معاً.' : 'Password must be at least 8 characters and contain both letters and numbers.' ?>
                    </p>

                    <div style="margin-top: 0.25rem;">
                        <button type="submit" class="profile-btn-primary">
                            <?= icon('lock', 'icon-xs') ?>
                            <span><?= $isRtl ? 'تغيير كلمة المرور' : 'Change Password' ?></span>
                        </button>
                    </div>
                </form>
            </div>
        </section>

        <!-- Account Information Card (Read-Only) -->
        <section class="profile-card" aria-labelledby="account-info-heading">
            <div class="profile-card-header">
                <h2 id="account-info-heading" class="profile-card-title">
                    <?= icon('shield-check', 'icon-sm') ?>
                    <span><?= $isRtl ? 'معلومات الحساب' : 'Account Information' ?></span>
                </h2>
            </div>
            <div class="profile-card-body">
                <div class="profile-info-list">
                    <!-- Account Type -->
                    <div class="profile-info-row">
                        <span class="profile-info-label"><?= $isRtl ? 'نوع الحساب' : 'Account Type' ?></span>
                        <span class="profile-info-value">
                            <?= $isRep ? ($isRtl ? 'ممثل حملة' : 'Campaign Representative') : ($isAdmin ? ($isRtl ? 'مدير النظام' : 'System Administrator') : ($isRtl ? 'مستخدم المنصة' : 'Platform User')) ?>
                        </span>
                    </div>

                    <!-- Account Status -->
                    <div class="profile-info-row">
                        <span class="profile-info-label"><?= $isRtl ? 'حالة الحساب' : 'Account Status' ?></span>
                        <?php if ($isRep): ?>
                            <span class="badge badge-emerald" style="display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.25rem 0.65rem; border-radius: 999px; font-size: 0.8rem; font-weight: 700; background: rgba(16, 185, 129, 0.12); color: #047857; border: 1px solid rgba(16, 185, 129, 0.25);">
                                <?= icon('shield-check', 'icon-xs') ?>
                                <span><?= $isRtl ? 'معتمد' : 'Approved' ?></span>
                            </span>
                        <?php elseif ((int)$freshUser['is_active'] === 1): ?>
                            <span class="badge badge-emerald" style="display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.25rem 0.65rem; border-radius: 999px; font-size: 0.8rem; font-weight: 700; background: rgba(16, 185, 129, 0.12); color: #047857; border: 1px solid rgba(16, 185, 129, 0.25);">
                                <?= icon('check', 'icon-xs') ?>
                                <span><?= $isRtl ? 'نشط' : 'Active' ?></span>
                            </span>
                        <?php else: ?>
                            <span class="badge" style="display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.25rem 0.65rem; border-radius: 999px; font-size: 0.8rem; font-weight: 700; background: rgba(220, 38, 38, 0.12); color: #DC2626; border: 1px solid rgba(220, 38, 38, 0.25);">
                                <?= icon('x', 'icon-xs') ?>
                                <span><?= $isRtl ? 'موقوف' : 'Suspended' ?></span>
                            </span>
                        <?php endif; ?>
                    </div>

                    <!-- Registration Date -->
                    <div class="profile-info-row">
                        <span class="profile-info-label"><?= $isRtl ? 'تاريخ إنشاء الحساب' : 'Registration Date' ?></span>
                        <span class="profile-info-value" dir="ltr"><?= date('Y-m-d H:i', strtotime((string)$freshUser['created_at'])) ?></span>
                    </div>

                    <!-- Last Updated -->
                    <div class="profile-info-row">
                        <span class="profile-info-label"><?= $isRtl ? 'آخر تحديث' : 'Last Updated' ?></span>
                        <span class="profile-info-value" dir="ltr"><?= !empty($freshUser['updated_at']) ? date('Y-m-d H:i', strtotime((string)$freshUser['updated_at'])) : '-' ?></span>
                    </div>

                    <!-- Account ID -->
                    <div class="profile-info-row">
                        <span class="profile-info-label"><?= $isRtl ? 'معرّف الحساب الداخلي' : 'Account ID' ?></span>
                        <span class="profile-info-value" style="font-family: monospace;">#<?= (int)$freshUser['id'] ?></span>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>

<?php
if ($isAdmin) {
    require_once __DIR__ . '/admin/includes/layout-end.php';
} elseif ($isApprovedRep) {
    require_once __DIR__ . '/representative/includes/layout-end.php';
} else {
    require_once __DIR__ . '/includes/footer.php';
}
?>