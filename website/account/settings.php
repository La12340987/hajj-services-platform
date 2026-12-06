<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/bootstrap.php';
require_once dirname(__DIR__, 2) . '/backend/services/AccountService.php';
require_once dirname(__DIR__, 2) . '/backend/repositories/NotificationRepository.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Lang\I18n;
use HajjPlatform\Services\AccountService;
use HajjPlatform\Repositories\NotificationRepository;

// Ensure authenticated user
$user = require_auth();
$userId = (int)$user['id'];

$locale = I18n::getLocale();
$isRtl = I18n::isRtl();

$accountService = new AccountService();
$notifRepo = new NotificationRepository();

$feedback = Session::get('settings_feedback');
if ($feedback) {
    Session::remove('settings_feedback');
}

// Handle Change Password POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['_csrf_token'] ?? null)) {
        Session::set('settings_feedback', [
            'type' => 'danger',
            'message' => $isRtl ? 'انتهت صلاحية جلسة الأمان، يرجى إعادة المحاولة.' : 'Session expired or invalid security token. Please try again.'
        ]);
        redirect(base_url('website/account/settings.php'));
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'change_password') {
        $currentPassword = (string)($_POST['current_password'] ?? '');
        $newPassword = (string)($_POST['new_password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');

        $res = $accountService->changePassword($userId, $currentPassword, $newPassword, $confirmPassword);

        if ($res['success']) {
            // Real Personal Security Event Notification for Pilgrim
            try {
                $notifRepo->notifyUser(
                    $userId,
                    'security_password_changed',
                    $isRtl ? 'تم تغيير كلمة المرور بنجاح' : 'Password changed successfully',
                    $isRtl ? 'تم تحديث كلمة المرور الخاصة بحسابك بنجاح. إذا لم تكن أنت من قام بهذا التغيير، يرجى التواصل مع إدارة المنصة فوراً.' : 'Your account password has been successfully updated. If you did not make this change, please contact support immediately.',
                    'website/account/settings.php',
                    'users',
                    $userId,
                    $userId
                );
            } catch (\Throwable $ne) {
                error_log('Notification error: ' . $ne->getMessage());
            }

            Session::set('settings_feedback', [
                'type' => 'success',
                'message' => $isRtl ? 'تم تغيير كلمة المرور بنجاح.' : 'Password updated successfully.'
            ]);
        } else {
            Session::set('settings_feedback', [
                'type' => 'danger',
                'message' => $res['error'] ?? ($isRtl ? 'فشل في تغيير كلمة المرور.' : 'Failed to change password.')
            ]);
        }
        redirect(base_url('website/account/settings.php'));
    }
}

$pageTitle = $isRtl ? 'إعدادات الحساب والأمان' : 'Account & Security Settings';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="container section-py" style="max-width: 860px;">
    <!-- Breadcrumb -->
    <nav class="breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumbs' ?>" style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.88rem; color: var(--color-muted); margin-bottom: 1rem;">
        <a href="<?= base_url('website/index.php') ?>" style="color: var(--color-muted); text-decoration: none;"><?= $isRtl ? 'الرئيسية' : 'Home' ?></a>
        <span>/</span>
        <a href="<?= base_url('website/account/index.php') ?>" style="color: var(--color-muted); text-decoration: none;"><?= $isRtl ? 'حسابي' : 'My Account' ?></a>
        <span>/</span>
        <span style="color: var(--color-primary); font-weight: 600;"><?= $isRtl ? 'الإعدادات والأمان' : 'Settings & Security' ?></span>
    </nav>

    <!-- Header Block -->
    <div style="border-bottom: 1px solid var(--color-border); padding-bottom: 1.25rem; margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.65rem; margin-bottom: 0.35rem;">
                <div style="display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 50%; background: rgba(146, 100, 31, 0.1); color: var(--color-gold);">
                    <?= icon('lock', 'icon-sm') ?>
                </div>
                <h1 style="font-size: clamp(1.5rem, 3vw, 1.85rem); font-weight: 800; margin: 0; color: var(--color-text);">
                    <?= $isRtl ? 'إعدادات الحساب والأمان' : 'Account & Security Settings' ?>
                </h1>
            </div>
            <p style="margin: 0; color: var(--color-muted); font-size: 0.92rem;">
                <?= $isRtl ? 'إدارة كلمة المرور وتفضيلات الواجهة والمظهر لحسابك.' : 'Manage your password, interface preferences, and theme.' ?>
            </p>
        </div>

        <a href="<?= base_url('website/account/index.php') ?>" class="btn btn-outline btn-sm">
            <?= icon($isRtl ? 'arrow-right' : 'arrow-left', 'icon-xs') ?>
            <span><?= $isRtl ? 'العودة إلى الملف الشخصي' : 'Back to Profile' ?></span>
        </a>
    </div>

    <!-- Feedback Message -->
    <?php if ($feedback): ?>
        <div class="alert alert-<?= e($feedback['type'] === 'danger' ? 'danger' : 'success') ?>" style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
            <?= icon($feedback['type'] === 'danger' ? 'alert-circle' : 'check-circle', 'icon-sm') ?>
            <span><?= e($feedback['message'] ?? '') ?></span>
        </div>
    <?php endif; ?>

    <div style="display: flex; flex-direction: column; gap: 2rem;">
        <!-- Card 1: Change Password -->
        <div class="card" style="padding: 2rem; border-radius: var(--radius-lg); background: var(--color-surface); border: 1px solid var(--color-border);">
            <div style="border-bottom: 1px solid var(--color-border); padding-bottom: 1rem; margin-bottom: 1.5rem;">
                <h2 style="font-size: 1.2rem; font-weight: 800; margin: 0 0 0.35rem; color: var(--color-text); display: flex; align-items: center; gap: 0.5rem;">
                    <?= icon('shield-check', 'icon-sm') ?>
                    <span><?= $isRtl ? 'تغيير كلمة المرور' : 'Change Password' ?></span>
                </h2>
                <p style="margin: 0; font-size: 0.88rem; color: var(--color-muted);">
                    <?= $isRtl ? 'يجب أن تتكون كلمة المرور الجديدة من 8 خانات على الأقل وتحتوي على أحرف وأرقام.' : 'Your new password must be at least 8 characters long and contain letters and numbers.' ?>
                </p>
            </div>

            <form action="<?= base_url('website/account/settings.php') ?>" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="change_password">

                <div style="display: grid; grid-template-columns: 1fr; gap: 1.25rem; max-width: 520px; margin-bottom: 1.5rem;">
                    <div class="form-group">
                        <label class="form-label" for="current_password" style="font-weight: 600; font-size: 0.9rem; margin-bottom: 0.4rem; display: block;">
                            <?= $isRtl ? 'كلمة المرور الحالية *' : 'Current Password *' ?>
                        </label>
                        <input type="password" 
                               id="current_password" 
                               name="current_password" 
                               class="form-control" 
                               required 
                               style="width: 100%; height: 42px; border-radius: var(--radius-md); border: 1px solid var(--color-border); padding: 0 0.75rem; background: var(--color-bg); color: var(--color-text);">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="new_password" style="font-weight: 600; font-size: 0.9rem; margin-bottom: 0.4rem; display: block;">
                            <?= $isRtl ? 'كلمة المرور الجديدة *' : 'New Password *' ?>
                        </label>
                        <input type="password" 
                               id="new_password" 
                               name="new_password" 
                               class="form-control" 
                               required 
                               minlength="8" 
                               style="width: 100%; height: 42px; border-radius: var(--radius-md); border: 1px solid var(--color-border); padding: 0 0.75rem; background: var(--color-bg); color: var(--color-text);">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="confirm_password" style="font-weight: 600; font-size: 0.9rem; margin-bottom: 0.4rem; display: block;">
                            <?= $isRtl ? 'تأكيد كلمة المرور الجديدة *' : 'Confirm New Password *' ?>
                        </label>
                        <input type="password" 
                               id="confirm_password" 
                               name="confirm_password" 
                               class="form-control" 
                               required 
                               minlength="8" 
                               style="width: 100%; height: 42px; border-radius: var(--radius-md); border: 1px solid var(--color-border); padding: 0 0.75rem; background: var(--color-bg); color: var(--color-text);">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" style="padding: 0.6rem 1.75rem;">
                    <?= icon('lock', 'icon-xs') ?>
                    <span><?= $isRtl ? 'تحديث كلمة المرور' : 'Update Password' ?></span>
                </button>
            </form>
        </div>

        <!-- Card 2: Interface Preferences -->
        <div class="card" style="padding: 2rem; border-radius: var(--radius-lg); background: var(--color-surface); border: 1px solid var(--color-border);">
            <div style="border-bottom: 1px solid var(--color-border); padding-bottom: 1rem; margin-bottom: 1.5rem;">
                <h2 style="font-size: 1.2rem; font-weight: 800; margin: 0 0 0.35rem; color: var(--color-text); display: flex; align-items: center; gap: 0.5rem;">
                    <?= icon('sliders', 'icon-sm') ?>
                    <span><?= $isRtl ? 'تفضيلات العرض والواجهة' : 'Display & Interface Preferences' ?></span>
                </h2>
                <p style="margin: 0; font-size: 0.88rem; color: var(--color-muted);">
                    <?= $isRtl ? 'تخصيص لغة المنصة ومظهر العرض (الوضع الفاتح أو الداكن).' : 'Customize language and visual theme (light or dark mode).' ?>
                </p>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.5rem;">
                <!-- Language Preference -->
                <div style="background: var(--color-bg); border: 1px solid var(--color-border); border-radius: var(--radius-md); padding: 1.25rem;">
                    <span style="font-size: 0.85rem; font-weight: 700; color: var(--color-text); display: block; margin-bottom: 0.35rem;">
                        <?= $isRtl ? 'لغة الواجهة الحالية' : 'Interface Language' ?>
                    </span>
                    <p style="font-size: 0.82rem; color: var(--color-muted); margin: 0 0 1rem;">
                        <?= $locale === 'ar' ? 'العربية (من اليمين لليسار RTL)' : 'English (Left-to-Right LTR)' ?>
                    </p>
                    <?php
                        $otherLang = $locale === 'ar' ? 'en' : 'ar';
                        $switchLangUrl = base_url('website/switch_lang.php?lang=' . $otherLang . '&redirect=' . urlencode(current_url()));
                    ?>
                    <a href="<?= e($switchLangUrl) ?>" class="btn btn-outline btn-sm" style="display: inline-flex; align-items: center; gap: 0.4rem;">
                        <?= icon('globe', 'icon-xs') ?>
                        <span><?= $locale === 'ar' ? 'التحويل إلى English' : 'Switch to العربية' ?></span>
                    </a>
                </div>

                <!-- Theme Preference -->
                <div style="background: var(--color-bg); border: 1px solid var(--color-border); border-radius: var(--radius-md); padding: 1.25rem;">
                    <span style="font-size: 0.85rem; font-weight: 700; color: var(--color-text); display: block; margin-bottom: 0.35rem;">
                        <?= $isRtl ? 'المظهر (الوضع الداكن / الفاتح)' : 'Theme Mode' ?>
                    </span>
                    <p style="font-size: 0.82rem; color: var(--color-muted); margin: 0 0 1rem;">
                        <?= $isRtl ? 'يمكنك التبديل فوراً باستخدام زر المظهر في أعلى الصفحة.' : 'Toggle light or dark mode anytime using the header toggle.' ?>
                    </p>
                    <button type="button" class="btn btn-outline btn-sm theme-toggle-btn" id="settings-theme-toggle" style="display: inline-flex; align-items: center; gap: 0.4rem;">
                        <span class="theme-icon-light"><?= icon('sun', 'icon-xs') ?></span>
                        <span class="theme-icon-dark"><?= icon('moon', 'icon-xs') ?></span>
                        <span><?= $isRtl ? 'تبديل المظهر' : 'Toggle Theme' ?></span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var settingsBtn = document.getElementById('settings-theme-toggle');
    if (settingsBtn) {
        settingsBtn.addEventListener('click', function() {
            var mainToggle = document.getElementById('theme-toggle-btn');
            if (mainToggle) {
                mainToggle.click();
            } else {
                var current = document.documentElement.getAttribute('data-theme') || 'light';
                var next = current === 'dark' ? 'light' : 'dark';
                document.documentElement.setAttribute('data-theme', next);
                localStorage.setItem('hajjk_theme', next);
                localStorage.setItem('hajj_theme_preference', next);
            }
        });
    }
});
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>

