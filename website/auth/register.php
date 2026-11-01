<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/bootstrap.php';
require_once dirname(__DIR__) . '/includes/icons.php';

use HajjPlatform\Services\AuthService;
use HajjPlatform\Lang\I18n;

// Ensure guests only on registration page
require_guest();

$authService = new AuthService();
$errors = [];
$accountType = $_POST['account_type'] ?? ($_GET['type'] ?? 'pilgrim');
if (!in_array($accountType, ['pilgrim', 'campaign_representative'], true)) {
    $accountType = 'pilgrim';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = (string)($_POST['_csrf_token'] ?? '');
    if (!verify_csrf($csrfToken)) {
        $errors['general'] = __('auth.err_csrf');
    } else {
        $res = $authService->register([
            'full_name'             => (string)($_POST['full_name'] ?? ''),
            'email'                 => (string)($_POST['email'] ?? ''),
            'phone'                 => (string)($_POST['phone'] ?? ''),
            'password'              => (string)($_POST['password'] ?? ''),
            'password_confirmation' => (string)($_POST['password_confirmation'] ?? ''),
            'account_type'          => (string)($_POST['account_type'] ?? 'pilgrim'),
        ]);

        if ($res['success']) {
            $user = $res['user'];
            $role = (string)$user['role_code'];

            if ($role === 'campaign_representative') {
                redirect(base_url('website/representative/pending.php?registered=1'));
            } else {
                redirect(base_url('website/index.php'));
            }
        } else {
            $errors = $res['errors'];
        }
    }
}

$pageTitle = __('auth.register_title');
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="container section-py" style="max-width: 540px;">
    <div class="card" style="padding: 2.25rem 2rem;">
        <div style="text-align: center; margin-bottom: 2rem;">
            <div style="display: inline-flex; align-items: center; justify-content: center; width: 56px; height: 56px; border-radius: 50%; background: var(--color-primary-subtle); color: var(--color-primary); margin-bottom: 1rem;">
                <?= icon('users', 'icon-lg') ?>
            </div>
            <h1 style="font-size: 1.65rem; color: var(--color-primary); margin: 0 0 0.4rem; font-weight: 800;">
                <?= e(__('auth.register_title')) ?>
            </h1>
            <p style="color: var(--text-muted); font-size: 0.92rem; margin: 0;">
                <?= e(__('auth.register_subtitle')) ?>
            </p>
        </div>

        <?php if (!empty($errors['general'])): ?>
            <div style="background: rgba(220, 38, 38, 0.1); border: 1px solid rgba(220, 38, 38, 0.25); color: #DC2626; padding: 0.85rem 1rem; border-radius: var(--radius-md); font-size: 0.88rem; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.6rem;">
                <?= icon('info', 'icon-sm') ?>
                <span><?= e($errors['general']) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= current_url() ?>" style="display: flex; flex-direction: column; gap: 1.25rem;">
            <?= csrf_field() ?>

            <!-- Role Selection Segmented Cards (Strictly Pilgrim or Campaign Representative) -->
            <div>
                <label style="display: block; font-size: 0.88rem; font-weight: 700; margin-bottom: 0.6rem; color: var(--text-primary);">
                    <?= e(__('auth.account_type')) ?>
                </label>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                    <label style="display: flex; flex-direction: column; padding: 1rem; border-radius: var(--radius-md); border: 2px solid <?= $accountType === 'pilgrim' ? 'var(--color-primary)' : 'var(--color-border)' ?>; background: <?= $accountType === 'pilgrim' ? 'var(--color-primary-subtle)' : 'var(--color-background)' ?>; cursor: pointer; transition: all 0.2s ease;">
                        <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.35rem;">
                            <input type="radio" name="account_type" value="pilgrim" <?= $accountType === 'pilgrim' ? 'checked' : '' ?> onchange="this.form.submit()">
                            <strong style="color: var(--color-primary); font-size: 0.95rem;"><?= e(__('auth.type_pilgrim')) ?></strong>
                        </div>
                        <span style="font-size: 0.78rem; color: var(--text-muted); line-height: 1.35;">
                            <?= e(__('auth.type_pilgrim_desc')) ?>
                        </span>
                    </label>

                    <label style="display: flex; flex-direction: column; padding: 1rem; border-radius: var(--radius-md); border: 2px solid <?= $accountType === 'campaign_representative' ? 'var(--color-primary)' : 'var(--color-border)' ?>; background: <?= $accountType === 'campaign_representative' ? 'var(--color-primary-subtle)' : 'var(--color-background)' ?>; cursor: pointer; transition: all 0.2s ease;">
                        <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.35rem;">
                            <input type="radio" name="account_type" value="campaign_representative" <?= $accountType === 'campaign_representative' ? 'checked' : '' ?> onchange="this.form.submit()">
                            <strong style="color: var(--color-primary); font-size: 0.95rem;"><?= e(__('auth.type_representative')) ?></strong>
                        </div>
                        <span style="font-size: 0.78rem; color: var(--text-muted); line-height: 1.35;">
                            <?= e(__('auth.type_representative_desc')) ?>
                        </span>
                    </label>
                </div>
                <?php if (!empty($errors['account_type'])): ?>
                    <span style="color: #DC2626; font-size: 0.8rem; display: block; margin-top: 0.35rem;"><?= e($errors['account_type']) ?></span>
                <?php endif; ?>
            </div>

            <!-- Full Name -->
            <div>
                <label for="full_name" style="display: block; font-size: 0.88rem; font-weight: 700; margin-bottom: 0.4rem; color: var(--text-primary);">
                    <?= e(__('auth.full_name')) ?>
                </label>
                <input type="text" 
                       id="full_name" 
                       name="full_name" 
                       value="<?= e($_POST['full_name'] ?? '') ?>" 
                       required 
                       class="form-input" 
                       placeholder="<?= $isRtl ? 'محمد عبد الله' : 'Mohammed Abdullah' ?>"
                       style="width: 100%; padding: 0.75rem 1rem; border-radius: var(--radius-md); border: 1px solid <?= !empty($errors['full_name']) ? '#DC2626' : 'var(--color-border)' ?>; font-family: inherit; background: var(--color-background); color: var(--text-primary);">
                <?php if (!empty($errors['full_name'])): ?>
                    <span style="color: #DC2626; font-size: 0.8rem; display: block; margin-top: 0.35rem;"><?= e($errors['full_name']) ?></span>
                <?php endif; ?>
            </div>

            <!-- Email -->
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
                       style="width: 100%; padding: 0.75rem 1rem; border-radius: var(--radius-md); border: 1px solid <?= !empty($errors['email']) ? '#DC2626' : 'var(--color-border)' ?>; font-family: inherit; background: var(--color-background); color: var(--text-primary);">
                <?php if (!empty($errors['email'])): ?>
                    <span style="color: #DC2626; font-size: 0.8rem; display: block; margin-top: 0.35rem;"><?= e($errors['email']) ?></span>
                <?php endif; ?>
            </div>

            <!-- Phone -->
            <div>
                <label for="phone" style="display: block; font-size: 0.88rem; font-weight: 700; margin-bottom: 0.4rem; color: var(--text-primary);">
                    <?= e(__('auth.phone')) ?>
                </label>
                <input type="tel" 
                       id="phone" 
                       name="phone" 
                       value="<?= e($_POST['phone'] ?? '') ?>" 
                       required 
                       class="form-input" 
                       placeholder="05XXXXXXXX / +9665XXXXXXXX"
                       style="width: 100%; padding: 0.75rem 1rem; border-radius: var(--radius-md); border: 1px solid <?= !empty($errors['phone']) ? '#DC2626' : 'var(--color-border)' ?>; font-family: inherit; background: var(--color-background); color: var(--text-primary);">
                <?php if (!empty($errors['phone'])): ?>
                    <span style="color: #DC2626; font-size: 0.8rem; display: block; margin-top: 0.35rem;"><?= e($errors['phone']) ?></span>
                <?php endif; ?>
            </div>

            <!-- Password -->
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
                       style="width: 100%; padding: 0.75rem 1rem; border-radius: var(--radius-md); border: 1px solid <?= !empty($errors['password']) ? '#DC2626' : 'var(--color-border)' ?>; font-family: inherit; background: var(--color-background); color: var(--text-primary);">
                <?php if (!empty($errors['password'])): ?>
                    <span style="color: #DC2626; font-size: 0.8rem; display: block; margin-top: 0.35rem;"><?= e($errors['password']) ?></span>
                <?php endif; ?>
            </div>

            <!-- Password Confirmation -->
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
                       style="width: 100%; padding: 0.75rem 1rem; border-radius: var(--radius-md); border: 1px solid <?= !empty($errors['password_confirmation']) ? '#DC2626' : 'var(--color-border)' ?>; font-family: inherit; background: var(--color-background); color: var(--text-primary);">
                <?php if (!empty($errors['password_confirmation'])): ?>
                    <span style="color: #DC2626; font-size: 0.8rem; display: block; margin-top: 0.35rem;"><?= e($errors['password_confirmation']) ?></span>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.85rem; font-size: 1rem; font-weight: 700; justify-content: center; margin-top: 0.5rem;">
                <?= icon('check', 'icon-sm') ?>
                <span><?= e(__('auth.btn_register')) ?></span>
            </button>
        </form>

        <div style="text-align: center; margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid var(--color-border-light); font-size: 0.9rem; color: var(--text-muted);">
            <?= e(__('auth.have_account')) ?>
            <a href="<?= base_url('website/auth/login.php') ?>" style="color: var(--color-primary); font-weight: 700; text-decoration: none; margin-inline-start: 0.35rem;">
                <?= e(__('auth.btn_login')) ?> &rarr;
            </a>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>