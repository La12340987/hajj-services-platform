<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Campaign Representative Pending Approval State Screen
 * Shown when an authenticated representative account is in 'pending_approval' state.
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

// If account is already approved, direct into representative portal
$status = (string)($user['approval_status'] ?? 'pending_approval');
if ($status === 'approved' && (int)($user['is_active'] ?? 1) === 1) {
    redirect(base_url('website/representative/index.php'));
} elseif ($status === 'rejected') {
    redirect(base_url('website/representative/rejected.php'));
}

$justRegistered = (isset($_GET['registered']) && $_GET['registered'] === '1');
$pageTitle = $isRtl ? 'طلب الحساب قيد المراجعة | منصة حجك' : 'Account Application Pending Review | Hajjk';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="container section-py" style="max-width: 680px;">
    <!-- Just Registered Alert Notice if coming from registration -->
    <?php if ($justRegistered): ?>
        <div style="background: rgba(16, 185, 129, 0.08); border: 1px solid rgba(16, 185, 129, 0.3); border-radius: var(--radius-lg); padding: 1.15rem 1.4rem; margin-bottom: 2rem; display: flex; align-items: flex-start; gap: 0.85rem;">
            <div style="color: #059669; flex-shrink: 0; margin-top: 2px;">
                <?= icon('check-circle', 'icon-md') ?>
            </div>
            <div>
                <strong style="color: #065f46; font-size: 0.98rem; display: block; margin-bottom: 0.25rem;">
                    <?= $isRtl ? 'تم إرسال طلب إنشاء حساب ممثل الحملة' : 'Representative Account Application Submitted' ?>
                </strong>
                <p style="color: #047857; font-size: 0.88rem; margin: 0; line-height: 1.55;">
                    <?= $isRtl ? 'سيتم إشعارك بحالة الطلب بعد مراجعته من إدارة حجك. يمكنك تسجيل الدخول في أي وقت لاحقاً لمتابعة حالة اعتماد حسابك.' : 'Your application has been received and queued for administrative review. You can log in at any time to monitor the verification status.' ?>
                </p>
            </div>
        </div>
    <?php endif; ?>

    <!-- Main Pending Status Card -->
    <div class="card" style="padding: 3rem 2.25rem; text-align: center; border-radius: var(--radius-xl); background: var(--color-surface); box-shadow: 0 10px 30px rgba(0, 0, 0, 0.04); border: 1px solid var(--color-border-light);">
        <!-- Icon Badge -->
        <div style="display: inline-flex; align-items: center; justify-content: center; width: 76px; height: 76px; border-radius: 50%; background: rgba(217, 119, 6, 0.1); color: #d97706; margin-bottom: 1.5rem;">
            <?= icon('clock', 'icon-lg') ?>
        </div>

        <!-- Status Badges -->
        <div style="display: flex; gap: 0.5rem; justify-content: center; margin-bottom: 1rem;">
            <span class="badge badge-gold" style="font-size: 0.82rem; padding: 0.35rem 0.85rem;">
                <?= $isRtl ? 'بانتظار الموافقة' : 'Pending Review' ?>
            </span>
            <span class="badge badge-emerald" style="font-size: 0.82rem; padding: 0.35rem 0.85rem;">
                <?= $isRtl ? 'حساب ممثل حملة' : 'Representative Role' ?>
            </span>
        </div>

        <!-- Primary Heading (Exact required text) -->
        <h1 style="font-size: clamp(1.65rem, 3vw, 2.1rem); color: var(--color-primary); margin: 0 0 0.85rem; font-weight: 800;">
            <?= $isRtl ? 'طلب حسابك قيد المراجعة' : 'Your Account Application is Under Review' ?>
        </h1>

        <!-- Supporting Text (Exact required text) -->
        <p style="max-width: 540px; margin: 0 auto 2rem; color: var(--text-muted); font-size: 1rem; line-height: 1.7;">
            <?= $isRtl 
                ? 'تم استلام طلب إنشاء حساب ممثل الحملة، وسيتم السماح لك بالدخول إلى لوحة ممثل الحملة بعد مراجعة الطلب واعتماده من إدارة حجك.' 
                : 'Your campaign representative account application has been received. Access to the Representative Workspace will be granted once reviewed and approved by Hajjk administration.' ?>
        </p>

        <!-- Summary Details Box (Authentic logged-in user data) -->
        <div style="background: var(--color-background); border: 1px solid var(--color-border); border-radius: var(--radius-md); padding: 1.25rem 1.5rem; margin-bottom: 2.25rem; text-align: start;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                <div>
                    <span style="display: block; font-size: 0.76rem; color: var(--text-muted); margin-bottom: 0.2rem;">
                        <?= $isRtl ? 'اسم الممثل' : 'Representative Name' ?>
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
                        <?= $isRtl ? 'رقم الجوال' : 'Phone Number' ?>
                    </span>
                    <strong style="color: var(--text-primary); font-size: 0.92rem;" dir="ltr">
                        <?= e($user['phone']) ?>
                    </strong>
                </div>
                <div>
                    <span style="display: block; font-size: 0.76rem; color: var(--text-muted); margin-bottom: 0.2rem;">
                        <?= $isRtl ? 'تاريخ التقديم' : 'Submission Date' ?>
                    </span>
                    <strong style="color: var(--text-primary); font-size: 0.92rem;">
                        <?= !empty($user['created_at']) ? date('Y-m-d H:i', strtotime($user['created_at'])) : date('Y-m-d') ?>
                    </strong>
                </div>
            </div>
        </div>

        <!-- Action Controls -->
        <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
            <a href="<?= base_url('website/index.php') ?>" class="btn btn-primary" style="padding: 0.75rem 1.5rem;">
                <?= icon('home', 'icon-sm') ?>
                <span><?= $isRtl ? 'تصفح المنصة العامة' : 'Explore Public Catalog' ?></span>
            </a>
            <a href="<?= base_url('website/auth/logout.php') ?>" class="btn btn-outline" style="padding: 0.75rem 1.5rem; color: #DC2626; border-color: rgba(220, 38, 38, 0.3);">
                <?= icon('log-out', 'icon-sm') ?>
                <span><?= e(__('nav.logout')) ?></span>
            </a>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
