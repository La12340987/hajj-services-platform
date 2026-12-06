<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/backend/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/icons.php';
require_once dirname(__DIR__, 3) . '/backend/repositories/NotificationRepository.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Lang\I18n;
use HajjPlatform\Repositories\NotificationRepository;

$user = require_approved_representative();
$repUserId = (int)$user['id'];

$locale = I18n::getLocale();
$isRtl = I18n::isRtl();

$activeRepPage = 'notifications';
$siteTitle = $isRtl ? 'مركز الإشعارات | لوحة ممثل الحملات' : 'Notifications Center | Representative Portal';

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

// Strictly enforce repUserId (IDOR protection)
$data = $notifRepo->getPaginated($repUserId, $filters, $page, $perPage);
$items = $data['items'];
$total = $data['total'];
$totalPages = $data['total_pages'];
$unreadCount = $notifRepo->getUnreadCount($repUserId);

// Flash feedback
$flashSuccess = Session::get('notif_flash_success');
if ($flashSuccess) Session::remove('notif_flash_success');

$flashError = Session::get('notif_flash_error');
if ($flashError) Session::remove('notif_flash_error');

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<style>
/* Scoped Styles for Representative Notifications Page */
.notif-container {
    max-width: 900px;
    margin: 0 auto;
}

.notif-toolbar-card {
    background: var(--admin-card-bg, #ffffff);
    border: 1px solid var(--admin-border, #e2e8f0);
    border-radius: var(--radius-md, 10px);
    padding: 0.85rem 1.25rem;
    margin-bottom: 1.25rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.75rem;
}

[data-theme="dark"] .notif-toolbar-card {
    background: #1e293b;
    border-color: rgba(255, 255, 255, 0.08);
}

.notif-filter-pills {
    display: flex;
    gap: 0.4rem;
    align-items: center;
}

.notif-filter-pill {
    padding: 0.35rem 0.85rem;
    border-radius: 9999px;
    font-size: 0.84rem;
    font-weight: 600;
    text-decoration: none;
    color: var(--admin-text-muted, #64748b);
    border: 1px solid var(--admin-border, #cbd5e1);
    background: transparent;
    transition: all 0.15s ease;
}

.notif-filter-pill:hover {
    border-color: var(--color-primary, #184734);
    color: var(--color-primary, #184734);
}

.notif-filter-pill.is-active {
    background: var(--color-primary, #184734);
    color: #ffffff;
    border-color: var(--color-primary, #184734);
}

[data-theme="dark"] .notif-filter-pill.is-active {
    background: var(--color-primary, #348E67);
    border-color: var(--color-primary, #348E67);
}

.notif-list {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.notif-item-card {
    background: var(--admin-card-bg, #ffffff);
    border: 1px solid var(--admin-border, #e2e8f0);
    border-radius: var(--radius-md, 10px);
    padding: 1rem 1.25rem;
    display: flex;
    gap: 1rem;
    align-items: flex-start;
    text-decoration: none;
    color: inherit;
    transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
}

[data-theme="dark"] .notif-item-card {
    background: #1e293b;
    border-color: rgba(255, 255, 255, 0.08);
}

.notif-item-card:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.05);
    border-color: var(--color-primary, #184734);
}

.notif-item-card.is-unread {
    background: rgba(24, 71, 52, 0.03);
    border-inline-start: 4px solid var(--color-primary, #184734);
}

[data-theme="dark"] .notif-item-card.is-unread {
    background: rgba(52, 142, 103, 0.08);
    border-inline-start-color: var(--color-primary-light, #348E67);
}

.notif-icon-wrap {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    background: rgba(24, 71, 52, 0.1);
    color: var(--color-primary, #184734);
}

[data-theme="dark"] .notif-icon-wrap {
    background: rgba(52, 142, 103, 0.15);
    color: var(--color-primary-light, #4CA880);
}

.notif-content {
    flex: 1;
    min-width: 0;
}

.notif-header-line {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 0.25rem;
}

.notif-title {
    font-weight: 700;
    font-size: 0.95rem;
    color: var(--admin-text-main, #0f172a);
    display: flex;
    align-items: center;
    gap: 0.4rem;
}

[data-theme="dark"] .notif-title {
    color: #f8fafc;
}

.notif-unread-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: var(--color-primary, #184734);
    display: inline-block;
    flex-shrink: 0;
}

[data-theme="dark"] .notif-unread-dot {
    background: #348E67;
}

.notif-time {
    font-size: 0.76rem;
    color: var(--admin-text-muted, #64748b);
    white-space: nowrap;
}

.notif-body {
    font-size: 0.88rem;
    color: var(--admin-text-muted, #475569);
    line-height: 1.5;
    margin: 0 0 0.5rem;
}

[data-theme="dark"] .notif-body {
    color: #cbd5e1;
}

.notif-footer-action {
    display: flex;
    align-items: center;
    gap: 0.35rem;
    font-size: 0.8rem;
    font-weight: 700;
    color: var(--color-primary, #184734);
}

[data-theme="dark"] .notif-footer-action {
    color: var(--color-primary-light, #4CA880);
}
</style>

<div class="admin-content-container">
    <div class="notif-container">
        <!-- Header & Breadcrumbs -->
        <header class="admin-page-header">
            <div class="admin-header-main">
                <nav class="admin-breadcrumb" aria-label="Breadcrumb">
                    <a href="<?= base_url('website/representative/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Dashboard' ?></a>
                    <span class="admin-breadcrumb-sep">/</span>
                    <span class="admin-breadcrumb-current"><?= $isRtl ? 'الإشعارات' : 'Notifications' ?></span>
                </nav>

                <div class="admin-page-title-row">
                    <div class="admin-page-title-icon">
                        <?= icon('bell', 'icon-sm') ?>
                    </div>
                    <h1 class="admin-page-title"><?= $isRtl ? 'مركز الإشعارات' : 'Notifications Center' ?></h1>
                    <?php if ($unreadCount > 0): ?>
                        <span class="status-pill status-published" style="margin-inline-start: 0.5rem;">
                            <?= $unreadCount ?> <?= $isRtl ? 'غير مقروء' : 'unread' ?>
                        </span>
                    <?php endif; ?>
                </div>
                <p class="admin-page-desc"><?= $isRtl ? 'متابعة مستجدات مراجعة حملاتك وملاحظات الإدارة وقرارات الاعتماد.' : 'Follow campaign review updates, administrative feedback, and approval decisions.' ?></p>
            </div>
        </header>

        <!-- Flash feedback -->
        <?php if ($flashSuccess): ?>
            <div class="alert alert-success" style="margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.5rem;">
                <?= icon('check', 'icon-xs') ?>
                <span><?= e($flashSuccess) ?></span>
            </div>
        <?php endif; ?>
        <?php if ($flashError): ?>
            <div class="alert alert-danger" style="margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.5rem;">
                <?= icon('x', 'icon-xs') ?>
                <span><?= e($flashError) ?></span>
            </div>
        <?php endif; ?>

        <!-- Toolbar: Filters + Mark All Read -->
        <div class="notif-toolbar-card">
            <div class="notif-filter-pills">
                <a href="<?= current_url_with(['status' => 'all', 'page' => 1]) ?>" class="notif-filter-pill <?= $statusFilter === 'all' ? 'is-active' : '' ?>">
                    <?= $isRtl ? 'الكل' : 'All' ?>
                </a>
                <a href="<?= current_url_with(['status' => 'unread', 'page' => 1]) ?>" class="notif-filter-pill <?= $statusFilter === 'unread' ? 'is-active' : '' ?>">
                    <?= $isRtl ? 'غير مقروءة' : 'Unread' ?> (<?= $unreadCount ?>)
                </a>
                <a href="<?= current_url_with(['status' => 'read', 'page' => 1]) ?>" class="notif-filter-pill <?= $statusFilter === 'read' ? 'is-active' : '' ?>">
                    <?= $isRtl ? 'المقروءة' : 'Read' ?>
                </a>
            </div>

            <?php if ($unreadCount > 0): ?>
                <form action="<?= base_url('website/notifications/mark_all_read.php') ?>" method="POST" style="margin: 0;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="return_url" value="<?= e(current_url()) ?>">
                    <button type="submit" class="btn btn-outline btn-sm">
                        <?= icon('check', 'icon-xs') ?>
                        <span><?= $isRtl ? 'تحديد الكل كمقروء' : 'Mark all as read' ?></span>
                    </button>
                </form>
            <?php endif; ?>
        </div>

        <!-- Notifications List -->
        <?php if (empty($items)): ?>
            <div class="admin-card" style="padding: 3.5rem 1.5rem; text-align: center;">
                <div style="width: 56px; height: 56px; border-radius: 50%; background: var(--admin-border-subtle); display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; color: var(--admin-text-muted);">
                    <?= icon('bell', 'icon-md') ?>
                </div>
                <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--admin-text-main); margin-bottom: 0.4rem;">
                    <?= $isRtl ? 'لا توجد إشعارات' : 'No Notifications Found' ?>
                </h3>
                <p style="font-size: 0.88rem; color: var(--admin-text-muted); max-width: 420px; margin: 0 auto;">
                    <?= $isRtl ? 'سيتم إشعارك فور تدقيق بيانات حملاتك أو طلب تعديلات أو صدور الموافقة والنشر.' : 'You will be notified once campaign reviews begin, changes are requested, or approval is granted.' ?>
                </p>
            </div>
        <?php else: ?>
            <div class="notif-list">
                <?php foreach ($items as $notif): ?>
                    <?php
                        $isUnread = empty($notif['read_at']);
                        $notifType = (string)$notif['type'];
                        
                        $iconName = match(true) {
                            str_contains($notifType, 'approved') || str_contains($notifType, 'publish') => 'check-circle',
                            str_contains($notifType, 'changes') || str_contains($notifType, 'rejected') => 'alert-circle',
                            str_contains($notifType, 'review') => 'clock',
                            str_contains($notifType, 'campaign') => 'clipboard',
                            str_contains($notifType, 'company') => 'building',
                            default => 'bell'
                        };
                    ?>
                    <a href="<?= base_url('website/notifications/read.php?id=' . $notif['id']) ?>" class="notif-item-card <?= $isUnread ? 'is-unread' : '' ?>">
                        <div class="notif-icon-wrap">
                            <?= icon($iconName, 'icon-sm') ?>
                        </div>
                        <div class="notif-content">
                            <div class="notif-header-line">
                                <span class="notif-title">
                                    <?php if ($isUnread): ?>
                                        <span class="notif-unread-dot" title="<?= $isRtl ? 'إشعار غير مقروء' : 'Unread' ?>"></span>
                                    <?php endif; ?>
                                    <span><?= e($notif['title']) ?></span>
                                </span>
                                <span class="notif-time">
                                    <?= date('Y-m-d H:i', strtotime($notif['created_at'])) ?>
                                </span>
                            </div>
                            <p class="notif-body">
                                <?= e($notif['message']) ?>
                            </p>
                            <span class="notif-footer-action">
                                <span><?= $isRtl ? 'الانتقال إلى الإجراء المطلوب' : 'Go to Action' ?></span>
                                <?= icon($isRtl ? 'arrow-left' : 'arrow-right', 'icon-xs') ?>
                            </span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div style="margin-top: 1.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
                    <span style="font-size: 0.86rem; color: var(--admin-text-muted);">
                        <?= $isRtl ? "صفحة {$page} من {$totalPages} (إجمالي {$total})" : "Page {$page} of {$totalPages} (Total {$total})" ?>
                    </span>
                    <div style="display: flex; gap: 0.4rem;">
                        <?php if ($page > 1): ?>
                            <a href="<?= current_url_with(['page' => $page - 1]) ?>" class="btn btn-outline btn-sm">
                                <?= $isRtl ? 'السابق' : 'Previous' ?>
                            </a>
                        <?php endif; ?>
                        <?php if ($page < $totalPages): ?>
                            <a href="<?= current_url_with(['page' => $page + 1]) ?>" class="btn btn-outline btn-sm">
                                <?= $isRtl ? 'التالي' : 'Next' ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/layout-end.php'; ?>

