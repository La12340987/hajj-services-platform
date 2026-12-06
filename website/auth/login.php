<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/bootstrap.php';
require_once dirname(__DIR__) . '/includes/icons.php';

use HajjPlatform\Services\AuthService;
use HajjPlatform\Lang\I18n;

// Ensure guests only on login page
require_guest();

$authService = new AuthService();
$error = null;
$success = null;

if (isset($_GET['reset']) && $_GET['reset'] === 'success') {
    $success = __('auth.password_updated_success');
}
if (isset($_GET['logged_out']) && $_GET['logged_out'] === '1') {
    $success = __('auth.logout_success');
}

$redirectTarget = isset($_GET['redirect']) ? getSafeRedirectUrl((string)$_GET['redirect']) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = (string)($_POST['_csrf_token'] ?? '');
    if (!verify_csrf($csrfToken)) {
        $error = __('auth.err_csrf');
    } else {
        $loginId = (string)($_POST['login_id'] ?? '');
        $password = (string)($_POST['password'] ?? '');

        $res = $authService->login($loginId, $password);
        if ($res['success']) {
            $user = $res['user'];
            $role = (string)$user['role_code'];

            // Priority 1: User specified a safe redirect target
            if (!empty($redirectTarget) && !str_contains($redirectTarget, 'auth/')) {
                if ($role === 'pilgrim' && (str_contains($redirectTarget, '/admin/') || str_contains($redirectTarget, '/representative/'))) {
                    redirect(base_url('website/index.php'));
                }
                redirect($redirectTarget);
            }

            // Priority 2: Role-based landing destination
            if ($role === 'admin') {
                redirect(base_url('website/admin/index.php'));
            } elseif ($role === 'campaign_representative') {
                $status = (string)($user['approval_status'] ?? 'pending_approval');
                if ($status === 'pending_approval') {
                    redirect(base_url('website/representative/pending.php'));
                } elseif ($status === 'rejected') {
                    redirect(base_url('website/representative/rejected.php'));
                } else {
                    redirect(base_url('website/representative/index.php'));
                }
            } else {
                redirect(base_url('website/index.php'));
            }
        } else {
            $error = $res['error'];
        }
    }
}

$pageTitle = __('auth.login_title');
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="auth-page-wrapper">
    <div class="auth-card" id="loginCard">
        <!-- Hajjk Brand Area -->
        <div class="auth-brand-unit">
            <?php $platformLogo = get_platform_logo_url(); ?>
            <?php if ($platformLogo): ?>
                <div style="margin-bottom: 0.75rem;">
                    <img src="<?= e($platformLogo) ?>" alt="<?= e(get_platform_name($locale)) ?>" style="max-height: 48px; max-width: 180px; object-fit: contain;">
                </div>
            <?php else: ?>
                <div class="auth-brand-badge" aria-hidden="true">
                    <?php $platformIcon = get_platform_icon_url(); ?>
                    <?php if ($platformIcon): ?>
                        <img src="<?= e($platformIcon) ?>" alt="" style="width: 28px; height: 28px; object-fit: contain;">
                    <?php else: ?>
                        <?= icon('kaaba', 'icon-lg') ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <h2 class="auth-brand-title"><?= e(get_platform_name($locale)) ?></h2>
            <p class="auth-brand-desc"><?= e(get_platform_descriptor($locale)) ?></p>
        </div>

        <!-- Heading & Supporting Descriptor -->
        <div class="auth-heading-unit">
            <h1 class="auth-heading"><?= e(__('auth.login_heading')) ?></h1>
            <p class="auth-description"><?= e(__('auth.login_description')) ?></p>
        </div>

        <!-- Status & Error Alerts -->
        <?php if ($error): ?>
            <div class="auth-alert auth-alert-error" role="alert">
                <?= icon('info', 'icon-sm') ?>
                <span><?= e($error) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="auth-alert auth-alert-success" role="status">
                <?= icon('check', 'icon-sm') ?>
                <span><?= e($success) ?></span>
            </div>
        <?php endif; ?>

        <!-- Login Form -->
        <form method="POST" action="<?= current_url() ?>" class="auth-form" novalidate>
            <?= csrf_field() ?>
            <?php if (!empty($redirectTarget)): ?>
                <input type="hidden" name="redirect" value="<?= e($redirectTarget) ?>">
            <?php endif; ?>

            <!-- Credential Field (Email or Phone) -->
            <div class="auth-field-group">
                <label for="login_id" class="auth-label">
                    <?= e(__('auth.credential_label')) ?>
                </label>
                <div class="auth-input-wrap">
                    <span class="auth-input-icon"><?= icon('mail', 'icon-sm') ?></span>
                    <input type="text" 
                           id="login_id" 
                           name="login_id" 
                           value="<?= e($_POST['login_id'] ?? '') ?>" 
                           required 
                           autocomplete="username"
                           class="auth-input" 
                           placeholder="<?= e(__('auth.credential_placeholder')) ?>">
                </div>
            </div>

            <!-- Password Field -->
            <div class="auth-field-group">
                <div class="auth-label-row">
                    <label for="password" class="auth-label">
                        <?= e(__('auth.password')) ?>
                    </label>
                    <a href="<?= base_url('website/auth/forgot-password.php') ?>" class="auth-forgot-link">
                        <?= e(__('auth.forgot_password')) ?>
                    </a>
                </div>
                <div class="auth-input-wrap">
                    <span class="auth-input-icon"><?= icon('lock', 'icon-sm') ?></span>
                    <input type="password" 
                           id="password" 
                           name="password" 
                           required 
                           autocomplete="current-password"
                           class="auth-input has-toggle" 
                           placeholder="<?= e(__('auth.password_placeholder')) ?>">
                    <button type="button" 
                            class="auth-password-toggle" 
                            id="password-toggle-btn" 
                            aria-label="<?= e(__('auth.show_password')) ?>" 
                            data-label-show="<?= e(__('auth.show_password')) ?>"
                            data-label-hide="<?= e(__('auth.hide_password')) ?>"
                            aria-controls="password">
                        <span class="toggle-icon-show"><?= icon('eye', 'icon-sm') ?></span>
                        <span class="toggle-icon-hide" style="display:none;"><?= icon('eye-off', 'icon-sm') ?></span>
                    </button>
                </div>
            </div>

            <!-- Primary Login Action -->
            <button type="submit" class="auth-btn-primary" id="btn-login-submit">
                <?= icon('shield-check', 'icon-sm') ?>
                <span><?= e(__('auth.btn_login')) ?></span>
            </button>

            <!-- Divider -->
            <div class="auth-divider"></div>

            <!-- Secondary Action: Create Account -->
            <a href="<?= base_url('website/auth/register.php' . (!empty($redirectTarget) ? '?redirect=' . urlencode($redirectTarget) : '')) ?>" 
               class="auth-btn-secondary" 
               id="btn-create-account">
                <?= icon('user', 'icon-sm') ?>
                <span><?= e(__('auth.create_account_btn')) ?></span>
            </a>

            <!-- Security & Privacy Note -->
            <div class="auth-security-note">
                <?= icon('shield-check', 'icon-xs') ?>
                <span><?= e(__('auth.security_note')) ?></span>
            </div>
        </form>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>