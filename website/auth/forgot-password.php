<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/bootstrap.php';
require_once dirname(__DIR__) . '/includes/icons.php';

use HajjPlatform\Services\AuthService;
use HajjPlatform\Lang\I18n;

require_guest();

$authService = new AuthService();
$error = null;
$notice = null;
$resetLink = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = (string)($_POST['_csrf_token'] ?? '');
    if (!verify_csrf($csrfToken)) {
        $error = __('auth.err_csrf');
    } else {
        $email = (string)($_POST['email'] ?? '');
        $res = $authService->requestPasswordReset(
            $email,
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null
        );
        if ($res['success']) {
            $notice = $res['message'];
            // Strict guard: NEVER expose reset link/token in production UI
            $appConfig = require dirname(__DIR__, 2) . '/backend/config/app.php';
            if (empty($appConfig['is_production']) && !empty($res['raw_token'])) {
                $resetLink = base_url('website/auth/reset-password.php?token=' . urlencode($res['raw_token']) . '&email=' . urlencode($res['email']));
            }
        } else {
            $error = $res['error'];
        }
    }
}

$pageTitle = __('auth.reset_title');
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="container section-py" style="max-width: 480px;">
    <div class="card" style="padding: 2.25rem 2rem;">
        <div style="text-align: center; margin-bottom: 2rem;">
            <div style="display: inline-flex; align-items: center; justify-content: center; width: 56px; height: 56px; border-radius: 50%; background: var(--color-primary-subtle); color: var(--color-primary); margin-bottom: 1rem;">
                <?= icon('clock', 'icon-lg') ?>
            </div>
            <h1 style="font-size: 1.65rem; color: var(--color-primary); margin: 0 0 0.4rem; font-weight: 800;">
                <?= e(__('auth.reset_title')) ?>
            </h1>
            <p style="color: var(--text-muted); font-size: 0.92rem; margin: 0;">
                <?= e(__('auth.reset_subtitle')) ?>
            </p>
        </div>

        <?php if ($error): ?>
            <div style="background: rgba(220, 38, 38, 0.1); border: 1px solid rgba(220, 38, 38, 0.25); color: #DC2626; padding: 0.85rem 1rem; border-radius: var(--radius-md); font-size: 0.88rem; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.6rem;">
                <?= icon('info', 'icon-sm') ?>
                <span><?= e($error) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($notice): ?>
            <div style="background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.25); color: #059669; padding: 0.85rem 1rem; border-radius: var(--radius-md); font-size: 0.88rem; margin-bottom: 1.5rem;">
                <p style="margin: 0 0 0.5rem; font-weight: 600;"><?= e($notice) ?></p>

                <?php if ($resetLink): ?>
                    <div style="margin-top: 1rem; padding: 1rem; background: var(--color-background); border: 1px dashed var(--color-border); border-radius: var(--radius-sm); font-size: 0.82rem; word-break: break-all;">
                        <span class="badge badge-emerald" style="margin-bottom: 0.5rem; display: inline-block;">
                            <?= $isRtl ? 'بيئة التطوير المحلي (رابط التعيين المباشر)' : 'Development Mode (Direct Reset Link)' ?>
                        </span>
                        <p style="color: var(--text-muted); margin: 0.35rem 0;">
                            <?= $isRtl ? 'نظراً لعدم ربط خادم بريد SMTP خارجي حالياً، يمكنك استخدام هذا الرابط لإكمال التعيين:' : 'Since outgoing SMTP email is not configured in local environment, use this direct link:' ?>
                        </p>
                        <a href="<?= e($resetLink) ?>" style="color: var(--color-primary); font-weight: 700;">
                            <?= e($resetLink) ?>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if (!$notice || !$resetLink): ?>
            <form method="POST" action="<?= current_url() ?>" style="display: flex; flex-direction: column; gap: 1.25rem;">
                <?= csrf_field() ?>

                <div>
                    <label for="email" style="display: block; font-size: 0.88rem; font-weight: 700; margin-bottom: 0.4rem; color: var(--text-primary);">
                        <?= e(__('auth.email')) ?>
                    </label>
                    <input type="email" 
                           id="email" 
                           name="email" 
                           value="<?= e($_POST['email'] ?? '') ?>" 
                           required 
                           class="form-input" 
                           placeholder="name@example.com"
                           style="width: 100%; padding: 0.75rem 1rem; border-radius: var(--radius-md); border: 1px solid var(--color-border); font-family: inherit; background: var(--color-background); color: var(--text-primary);">
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.85rem; font-size: 1rem; font-weight: 700; justify-content: center;">
                    <?= icon('arrow-left', 'icon-sm') ?>
                    <span><?= e(__('auth.btn_send_reset')) ?></span>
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