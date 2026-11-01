<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/bootstrap.php';
require_once dirname(__DIR__) . '/includes/icons.php';

use HajjPlatform\Services\AuthService;
use HajjPlatform\Lang\I18n;

require_guest();

$authService = new AuthService();
$error = null;
$token = (string)($_GET['token'] ?? ($_POST['token'] ?? ''));
$email = (string)($_GET['email'] ?? ($_POST['email'] ?? ''));

if ($token === '' || $email === '') {
    $error = __('auth.err_token_invalid_or_expired');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {
    $csrfToken = (string)($_POST['_csrf_token'] ?? '');
    if (!verify_csrf($csrfToken)) {
        $error = __('auth.err_csrf');
    } else {
        $newPassword = (string)($_POST['password'] ?? '');
        $newPasswordConfirmation = (string)($_POST['password_confirmation'] ?? '');

        $res = $authService->resetPassword($email, $token, $newPassword, $newPasswordConfirmation);
        if ($res['success']) {
            redirect(base_url('website/auth/login.php?reset=success'));
        } else {
            $error = $res['error'];
        }
    }
}

$pageTitle = __('auth.new_password_title');
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="container section-py" style="max-width: 480px;">
    <div class="card" style="padding: 2.25rem 2rem;">
        <div style="text-align: center; margin-bottom: 2rem;">
            <div style="display: inline-flex; align-items: center; justify-content: center; width: 56px; height: 56px; border-radius: 50%; background: var(--color-primary-subtle); color: var(--color-primary); margin-bottom: 1rem;">
                <?= icon('shield-check', 'icon-lg') ?>
            </div>
            <h1 style="font-size: 1.65rem; color: var(--color-primary); margin: 0 0 0.4rem; font-weight: 800;">
                <?= e(__('auth.new_password_title')) ?>
            </h1>
            <p style="color: var(--text-muted); font-size: 0.92rem; margin: 0;">
                <?= e($email) ?>
            </p>
        </div>

        <?php if ($error): ?>
            <div style="background: rgba(220, 38, 38, 0.1); border: 1px solid rgba(220, 38, 38, 0.25); color: #DC2626; padding: 0.85rem 1rem; border-radius: var(--radius-md); font-size: 0.88rem; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.6rem;">
                <?= icon('info', 'icon-sm') ?>
                <span><?= e($error) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($token !== '' && $email !== ''): ?>
            <form method="POST" action="<?= current_url() ?>" style="display: flex; flex-direction: column; gap: 1.25rem;">
                <?= csrf_field() ?>
                <input type="hidden" name="token" value="<?= e($token) ?>">
                <input type="hidden" name="email" value="<?= e($email) ?>">

                <div>
                    <label for="password" style="display: block; font-size: 0.88rem; font-weight: 700; margin-bottom: 0.4rem; color: var(--text-primary);">
                        <?= e(__('auth.password')) ?>
                    </label>
                    <input type="password" 
                           id="password" 
                           name="password" 
                           required 
                           class="form-input" 
                           placeholder="•••••••• (8+ <?= $isRtl ? 'حروف وأرقام' : 'letters & numbers' ?>)"
                           style="width: 100%; padding: 0.75rem 1rem; border-radius: var(--radius-md); border: 1px solid var(--color-border); font-family: inherit; background: var(--color-background); color: var(--text-primary);">
                </div>

                <div>
                    <label for="password_confirmation" style="display: block; font-size: 0.88rem; font-weight: 700; margin-bottom: 0.4rem; color: var(--text-primary);">
                        <?= e(__('auth.password_confirm')) ?>
                    </label>
                    <input type="password" 
                           id="password_confirmation" 
                           name="password_confirmation" 
                           required 
                           class="form-input" 
                           placeholder="••••••••"
                           style="width: 100%; padding: 0.75rem 1rem; border-radius: var(--radius-md); border: 1px solid var(--color-border); font-family: inherit; background: var(--color-background); color: var(--text-primary);">
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.85rem; font-size: 1rem; font-weight: 700; justify-content: center; margin-top: 0.5rem;">
                    <?= icon('check', 'icon-sm') ?>
                    <span><?= e(__('auth.btn_update_password')) ?></span>
                </button>
            </form>
        <?php endif; ?>

        <div style="text-align: center; margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid var(--color-border-light); font-size: 0.9rem;">
            <a href="<?= base_url('website/auth/login.php') ?>" style="color: var(--color-primary); font-weight: 700; text-decoration: none;">
                &larr; <?= e(__('auth.back_to_login')) ?>
            </a>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>