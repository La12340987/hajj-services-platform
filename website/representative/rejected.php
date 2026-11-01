<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Campaign Representative Rejected State Screen
 * Shown when an authenticated representative account has been rejected by an administrator.
 */

require_once dirname(__DIR__, 2) . '/backend/bootstrap.php';
require_once dirname(__DIR__) . '/includes/icons.php';

use HajjPlatform\Lang\I18n;

$locale = I18n::getLocale();
$isRtl = I18n::isRtl();

// Ensure authenticated user
$user = require_auth();

// If user is not campaign representative, route safely
if (($user['role_code'] ?? '') !== 'campaign_representative') {
    if (($user['role_code'] ?? '') === 'admin') {
        redirect(base_url('website/admin/index.php'));
    }
    redirect(base_url('website/index.php'));
}

// If account is approved or pending, direct appropriately
$status = (string)($user['approval_status'] ?? 'pending_approval');
if ($status === 'approved' && (int)($user['is_active'] ?? 1) === 1) {
    redirect(base_url('website/representative/index.php'));
} elseif ($status === 'pending_approval') {
    redirect(base_url('website/representative/pending.php'));
}

$pageTitle = $isRtl ? 'تم رفض طلب الحساب | منصة حجك' : 'Account Application Rejected | Hajjk';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="container section-py" style="max-width: 680px;">
    <!-- Main Rejected Status Card -->
    <div class="card" style="padding: 3rem 2.25rem; text-align: center; border-radius: var(--radius-xl); background: var(--color-surface); box-shadow: 0 10px 30px rgba(0, 0, 0, 0.04); border: 1px solid rgba(220, 38, 38, 0.25);">
        <!-- Icon Badge -->
        <div style="display: inline-flex; align-items: center; justify-content: center; width: 76px; height: 76px; border-radius: 50%; background: rgba(220, 38, 38, 0.1); color: #DC2626; margin-bottom: 1.5rem;">
            <?= icon('x', 'icon-lg') ?>
        </div>

        <!-- Status Badges -->
        <div style="display: flex; gap: 0.5rem; justify-content: center; margin-bottom: 1rem;">
            <span class="badge" style="background: rgba(220, 38, 38, 0.12); color: #b91c1c; border: 1px solid rgba(220, 38, 38, 0.25); font-size: 0.82rem; padding: 0.35rem 0.85rem;">
                <?= $isRtl ? 'مرفوض' : 'Application Rejected' ?>
            </span>
            <span class="badge badge-emerald" style="font-size: 0.82rem; padding: 0.35rem 0.85rem;">
                <?= $isRtl ? 'حساب ممثل حملة' : 'Representative Role' ?>
            </span>
        </div>

        <!-- Primary Heading (Exact required text) -->
        <h1 style="font-size: clamp(1.65rem, 3vw, 2.1rem); color: #991b1b; margin: 0 0 0.85rem; font-weight: 800;">
            <?= $isRtl ? 'تم رفض طلب حساب ممثل الحملة.' : 'Campaign Representative Account Application Rejected.' ?>
        </h1>

        <!-- Supporting Text -->
        <p style="max-width: 540px; margin: 0 auto 1.75rem; color: var(--text-muted); font-size: 0.98rem; line-height: 1.65;">
            <?= $isRtl 
                ? 'نأسف لإبلاغك بأنه تعذر قبول طلب اعتماد حساب ممثل الحملة بعد مراجعة البيانات من قِبل إدارة المنظومة.' 
                : 'We regret to inform you that your campaign representative account application could not be approved following administrative review.' ?>
        </p>

        <!-- Sanitized Representative-Visible Reason (if provided by admin; NEVER exposes internal admin notes) -->
        <?php if (!empty($user['rejection_reason'])): ?>
            <div style="background: rgba(220, 38, 38, 0.05); border: 1px solid rgba(220, 38, 38, 0.2); border-radius: var(--radius-md); padding: 1.25rem 1.5rem; margin-bottom: 2rem; text-align: start;">
                <strong style="color: #991b1b; font-size: 0.92rem; display: flex; align-items: center; gap: 0.4rem; margin-bottom: 0.5rem;">
                    <?= icon('info', 'icon-xs') ?>
                    <span><?= $isRtl ? 'سبب الرفض المعتمد من الإدارة:' : 'Stated Reason for Rejection:' ?></span>
                </strong>
                <p style="color: #7f1d1d; font-size: 0.92rem; margin: 0; line-height: 1.6;">
                    <?= nl2br(e($user['rejection_reason'])) ?>
                </p>
            </div>
        <?php endif; ?>

        <!-- Summary Details Box -->
        <div style="background: var(--color-background); border: 1px solid var(--color-border); border-radius: var(--radius-md); padding: 1.25rem 1.5rem; margin-bottom: 2.25rem; text-align: start;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                <div>
                    <span style="display: block; font-size: 0.76rem; color: var(--text-muted); margin-bottom: 0.2rem;">
                        <?= $isRtl ? 'اسم مقدم الطلب' : 'Applicant Name' ?>
                    </span>
                    <strong style="color: var(--text-primary); font-size: 0.92rem;">
                        <?= e($user['full_name']) ?>
                    </strong>
                </div>
                <div>
                    <span style="display: block; font-size: 0.76rem; color: var(--text-muted); margin-bottom: 0.2rem;">
                        <?= $isRtl ? 'البريد الإلكتروني' : 'Email Address' ?>
                    </span>
                    <strong style="color: var(--text-primary); font-size: 0.92rem;">
                        <?= e($user['email']) ?>
                    </strong>
                </div>
                <div>
                    <span style="display: block; font-size: 0.76rem; color: var(--text-muted); margin-bottom: 0.2rem;">
                        <?= $isRtl ? 'تاريخ المراجعة' : 'Decision Date' ?>
                    </span>
                    <strong style="color: var(--text-primary); font-size: 0.92rem;">
                        <?= !empty($user['reviewed_at']) ? date('Y-m-d H:i', strtotime($user['reviewed_at'])) : (!empty($user['updated_at']) ? date('Y-m-d H:i', strtotime($user['updated_at'])) : '-') ?>
                    </strong>
                </div>
            </div>
        </div>

        <!-- Action Controls -->
        <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
            <a href="<?= base_url('website/index.php') ?>" class="btn btn-outline" style="padding: 0.75rem 1.5rem;">
                <?= icon('home', 'icon-sm') ?>
                <span><?= $isRtl ? 'العودة للمنصة العامة' : 'Return Home' ?></span>
            </a>
            <a href="<?= base_url('website/auth/logout.php') ?>" class="btn btn-primary" style="padding: 0.75rem 1.5rem;">
                <?= icon('log-out', 'icon-sm') ?>
                <span><?= e(__('nav.logout')) ?></span>
            </a>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
