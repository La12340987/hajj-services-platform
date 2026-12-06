<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/bootstrap.php';
require_once dirname(__DIR__, 2) . '/backend/repositories/NotificationRepository.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Lang\I18n;
use HajjPlatform\Repositories\NotificationRepository;

// Strict authentication guard
$user = require_auth();
$userId = (int)$user['id'];

$locale = I18n::getLocale();
$isRtl = I18n::isRtl();

$pageTitle = $isRtl ? 'مركز الإشعارات' : 'Notifications Center';
require_once dirname(__DIR__) . '/includes/header.php';

$notifRepo = new NotificationRepository();

// Filter params
$statusFilter = trim((string)($_GET['status'] ?? 'all'));
if (!in_array($statusFilter, ['all', 'unread', 'read'], true)) {
    $statusFilter = 'all';
}
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;

$filters = [
    'status' => $statusFilter,
];

// Strict recipient isolation (IDOR protection)
$data = $notifRepo->getPaginated($userId, $filters, $page, $perPage);
$items = $data['items'];
$total = $data['total'];
$totalPages = $data['total_pages'];
$unreadCount = $notifRepo->getUnreadCount($userId);

// Flash messages
$flashSuccess = Session::get('notif_flash_success');
if ($flashSuccess) {
    Session::remove('notif_flash_success');
}
$flashError = Session::get('notif_flash_error');
if ($flashError) {
    Session::remove('notif_flash_error');
}
?>

<div class="container section-py" style="max-width: 900px;">
    <!-- Breadcrumb -->
    <nav class="breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumbs' ?>" style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.88rem; color: var(--color-muted); margin-bottom: 0.75rem;">
        <a href="<?= base_url('website/index.php') ?>" style="color: var(--color-muted); text-decoration: none;"><?= $isRtl ? 'الرئيسية' : 'Home' ?></a>
        <span>/</span>
        <a href="<?= base_url('website/account/index.php') ?>" style="color: var(--color-muted); text-decoration: none;"><?= $isRtl ? 'حسابي' : 'My Account' ?></a>
        <span>/</span>
        <span style="color: var(--color-primary); font-weight: 600;"><?= $isRtl ? 'الإشعارات' : 'Notifications' ?></span>
    </nav>

    <!-- Header Block -->
    <div style="display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 1rem; border-bottom: 1px solid var(--color-border); padding-bottom: 1.25rem; margin-bottom: 1.5rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.65rem; margin-bottom: 0.35rem;">
                <div style="display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 50%; background: rgba(24, 71, 52, 0.1); color: var(--color-primary);">
                    <?= icon('bell', 'icon-sm') ?>
                </div>
                <h1 style="font-size: clamp(1.5rem, 3vw, 1.85rem); font-weight: 800; margin: 0; color: var(--color-text);">
                    <?= $isRtl ? 'مركز الإشعارات' : 'Notifications Center' ?>
                </h1>
            </div>
            <p style="margin: 0; color: var(--color-muted); font-size: 0.92rem;">
                <?= $isRtl ? 'تنبيهات وأحداث الحساب وتحديثات الحملات المحفوظة الخاصة بك.' : 'Personal alerts, account updates, and saved campaign notifications.' ?>
            </p>
        </div>

        <?php if ($unreadCount > 0): ?>
            <form action="<?= base_url('website/notifications/mark_all_read.php') ?>" method="POST" style="margin: 0;">
                <?= csrf_field() ?>
                <input type="hidden" name="return_url" value="<?= e(current_url()) ?>">
                <button type="submit" class="btn btn-outline btn-sm" style="display: inline-flex; align-items: center; gap: 0.4rem;">
                    <?= icon('check', 'icon-xs') ?>
                    <span><?= $isRtl ? 'تحديد الكل كمقروء' : 'Mark all as read' ?></span>
                </button>
            </form>
        <?php endif; ?>
    </div>

    <!-- Feedback Alerts -->
    <?php if ($flashSuccess): ?>
        <div class="alert alert-success" style="margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.5rem;">
            <?= icon('check-circle', 'icon-sm') ?>
            <span><?= e($flashSuccess) ?></span>
        </div>
    <?php endif; ?>

    <?php if ($flashError): ?>
        <div class="alert alert-danger" style="margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.5rem;">
            <?= icon('alert-circle', 'icon-sm') ?>
            <span><?= e($flashError) ?></span>
        </div>
    <?php endif; ?>

    <!-- Filter Pills Toolbar -->
    <div style="background: var(--color-surface); border: 1px solid var(--color-border); border-radius: var(--radius-md); padding: 0.65rem 1rem; margin-bottom: 1.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
        <div style="display: flex; gap: 0.4rem; flex-wrap: wrap;">
            <a href="<?= current_url_with(['status' => 'all', 'page' => 1]) ?>" 
               class="btn btn-sm <?= $statusFilter === 'all' ? 'btn-primary' : 'btn-outline' ?>" 
               style="border-radius: 999px; padding: 0.25rem 0.85rem; font-size: 0.82rem;">
                <?= $isRtl ? 'الكل' : 'All' ?>
            </a>
            <a href="<?= current_url_with(['status' => 'unread', 'page' => 1]) ?>" 
               class="btn btn-sm <?= $statusFilter === 'unread' ? 'btn-primary' : 'btn-outline' ?>" 
               style="border-radius: 999px; padding: 0.25rem 0.85rem; font-size: 0.82rem;">
                <?= $isRtl ? 'غير المقروءة' : 'Unread' ?>
                <?php if ($unreadCount > 0): ?>
                    <span style="display: inline-block; padding: 0.1rem 0.4rem; font-size: 0.72rem; border-radius: 999px; background: rgba(220, 38, 38, 0.15); color: #dc2626; margin-inline-start: 0.35rem; font-weight: 700;">
                        <?= $unreadCount ?>
                    </span>
                <?php endif; ?>
            </a>
            <a href="<?= current_url_with(['status' => 'read', 'page' => 1]) ?>" 
               class="btn btn-sm <?= $statusFilter === 'read' ? 'btn-primary' : 'btn-outline' ?>" 
               style="border-radius: 999px; padding: 0.25rem 0.85rem; font-size: 0.82rem;">
                <?= $isRtl ? 'المقروءة' : 'Read' ?>
            </a>
        </div>
        <div style="font-size: 0.82rem; color: var(--color-muted);">
            <?= $isRtl ? "إجمالي النتائج: $total" : "Total: $total" ?>
        </div>
    </div>

    <!-- Notifications List -->
    <?php if (empty($items)): ?>
        <div class="card" style="padding: 3.5rem 1.5rem; text-align: center; border-radius: var(--radius-lg); background: var(--color-surface); margin: 1.5rem 0; border: 1px dashed var(--color-border);">
            <div style="display: inline-flex; align-items: center; justify-content: center; width: 64px; height: 64px; border-radius: 50%; background: rgba(24, 71, 52, 0.08); color: var(--color-primary); margin-bottom: 1rem;">
                <?= icon('check-circle', 'icon-lg') ?>
            </div>
            <h2 style="font-size: 1.25rem; font-weight: 700; margin: 0 0 0.4rem; color: var(--color-text);">
                <?= $isRtl ? 'لا توجد إشعارات حتى الآن' : 'No Notifications Yet' ?>
            </h2>
            <p style="color: var(--color-muted); max-width: 440px; margin: 0 auto; font-size: 0.9rem; line-height: 1.5;">
                <?= $isRtl ? 'ستظهر هنا التنبيهات والأحداث الجديدة المتعلقة بحسابك وتحديثات الحملات التي تتابعها.' : 'Updates regarding your account and saved campaigns will appear here.' ?>
            </p>
        </div>
    <?php else: ?>
        <div style="display: flex; flex-direction: column; gap: 0.75rem; margin-bottom: 2rem;">
            <?php foreach ($items as $item): ?>
                <?php
                    $isUnread = empty($item['read_at']);
                    $itemUrl = base_url('website/notifications/read.php?id=' . (int)$item['id']);
                    $nType = (string)$item['type'];
                    $iconName = match(true) {
                        str_contains($nType, 'security') || str_contains($nType, 'password') => 'lock',
                        str_contains($nType, 'campaign') => 'clipboard',
                        str_contains($nType, 'favorite') => 'heart',
                        default => 'bell'
                    };
                    $timeFormatted = !empty($item['created_at']) ? date('Y-m-d H:i', strtotime($item['created_at'])) : '';
                ?>
                <a href="<?= e($itemUrl) ?>" 
                   class="card notif-card-item" 
                   style="display: flex; align-items: flex-start; gap: 1rem; padding: 1.15rem 1.25rem; border-radius: var(--radius-md); text-decoration: none; color: inherit; transition: all 0.15s ease; border: 1px solid <?= $isUnread ? 'rgba(24, 71, 52, 0.35)' : 'var(--color-border)' ?>; background: <?= $isUnread ? 'rgba(24, 71, 52, 0.03)' : 'var(--color-surface)' ?>;">
                    <div style="display: inline-flex; align-items: center; justify-content: center; width: 42px; height: 42px; border-radius: 50%; background: <?= $isUnread ? 'rgba(24, 71, 52, 0.12)' : 'var(--color-bg)' ?>; color: var(--color-primary); flex-shrink: 0;">
                        <?= icon($iconName, 'icon-sm') ?>
                    </div>
                    <div style="flex: 1; min-width: 0;">
                        <div style="display: flex; justify-content: space-between; align-items: baseline; gap: 0.75rem; margin-bottom: 0.35rem;">
                            <div style="display: flex; align-items: center; gap: 0.45rem;">
                                <?php if ($isUnread): ?>
                                    <span style="width: 7px; height: 7px; border-radius: 50%; background: var(--color-primary); flex-shrink: 0;"></span>
                                <?php endif; ?>
                                <h3 style="margin: 0; font-size: 1rem; font-weight: <?= $isUnread ? '700' : '600' ?>; color: var(--color-text);">
                                    <?= e($item['title']) ?>
                                </h3>
                            </div>
                            <span style="font-size: 0.78rem; color: var(--color-muted); white-space: nowrap; direction: ltr;">
                                <?= e($timeFormatted) ?>
                            </span>
                        </div>
                        <p style="margin: 0; font-size: 0.9rem; color: var(--color-muted); line-height: 1.5;">
                            <?= e($item['message']) ?>
                        </p>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div style="display: flex; justify-content: center; gap: 0.5rem; margin-top: 1.5rem;">
                <?php if ($page > 1): ?>
                    <a href="<?= current_url_with(['page' => $page - 1]) ?>" class="btn btn-outline btn-sm">
                        <?= $isRtl ? 'السابق' : 'Previous' ?>
                    </a>
                <?php endif; ?>
                <span class="btn btn-sm btn-outline disabled" style="opacity: 0.8;">
                    <?= $page ?> / <?= $totalPages ?>
                </span>
                <?php if ($page < $totalPages): ?>
                    <a href="<?= current_url_with(['page' => $page + 1]) ?>" class="btn btn-outline btn-sm">
                        <?= $isRtl ? 'التالي' : 'Next' ?>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>

