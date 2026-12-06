<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Repositories\AdminMessageRepository;

$activeAdminPage = 'messages';
$siteTitle = $isRtl ? 'صندوق الرسائل والوارد | لوحة تحكم حجك' : 'Messages Inbox | Hajjk Admin';

$msgRepo = new AdminMessageRepository();

// Filters & Pagination
$status = trim((string)($_GET['status'] ?? ''));
$type = trim((string)($_GET['type'] ?? ''));
$date = trim((string)($_GET['date'] ?? ''));
$search = trim((string)($_GET['search'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;

$filters = [
    'status' => $status,
    'type' => $type,
    'date' => $date,
    'search' => $search
];

$counts = $msgRepo->getCounts();
$data = $msgRepo->getMessages($filters, $page, $perPage);

$items = $data['items'];
$total = $data['total'];
$totalPages = $data['total_pages'];

// Flash messages
$flashSuccess = Session::get('message_flash_success');
if ($flashSuccess) Session::remove('message_flash_success');

$flashError = Session::get('message_flash_error');
if ($flashError) Session::remove('message_flash_error');

// Handle Archive POST action from list
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'archive') {
    if (!verify_csrf((string)($_POST['_csrf_token'] ?? $_POST['csrf_token'] ?? ''))) {
        Session::set('message_flash_error', __('contact.err_csrf'));
        redirect(current_url());
    }
    $targetId = (int)($_POST['message_id'] ?? 0);
    if ($targetId > 0 && $msgRepo->archive($targetId)) {
        Session::set('message_flash_success', __('admin_messages.msg_archived'));
    } else {
        Session::set('message_flash_error', __('common.operation_failed'));
    }
    redirect(current_url());
}

$hasActiveFilters = ($status !== '' || $type !== '' || $date !== '' || $search !== '');

function msgPaginationUrl(int $p): string {
    return current_url_with(['page' => $p]);
}

$typeLabels = [
    'general' => __('contact.type_general'),
    'campaign' => __('contact.type_campaign'),
    'technical' => __('contact.type_technical'),
    'suggestion' => __('contact.type_suggestion'),
    'complaint' => __('contact.type_complaint'),
    'other' => __('contact.type_other'),
];

$statusBadges = [
    'new' => ['class' => 'status-badge-new', 'label' => __('admin_messages.status_new')],
    'read' => ['class' => 'status-badge-read', 'label' => __('admin_messages.status_read')],
    'in_progress' => ['class' => 'status-badge-in-progress', 'label' => __('admin_messages.status_in_progress')],
    'resolved' => ['class' => 'status-badge-resolved', 'label' => __('admin_messages.status_resolved')],
    'archived' => ['class' => 'status-badge-archived', 'label' => __('admin_messages.status_archived')],
];

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<style>
/* Scoped Styles for Admin Messages Management */
.msg-kpi-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 0.85rem;
    margin-bottom: 1.5rem;
}

@media (max-width: 1024px) {
    .msg-kpi-grid {
        grid-template-columns: repeat(3, 1fr);
    }
}

@media (max-width: 768px) {
    .msg-kpi-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

.msg-kpi-card {
    background: var(--admin-card-bg, #ffffff);
    border: 1px solid var(--admin-border, #e2e8f0);
    border-radius: var(--radius-md, 10px);
    padding: 0.85rem 1rem;
    display: flex;
    align-items: center;
    gap: 0.85rem;
    text-decoration: none;
    color: inherit;
    transition: border-color 0.2s ease, box-shadow 0.2s ease, transform 0.1s ease;
    box-sizing: border-box;
    min-height: 74px;
}

.msg-kpi-card:hover {
    border-color: var(--color-primary, #184734);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
    transform: translateY(-1px);
}

.msg-kpi-card.is-active {
    border-color: var(--color-primary, #184734);
    background: rgba(24, 71, 52, 0.04);
    box-shadow: 0 0 0 1px var(--color-primary, #184734);
}

[data-theme="dark"] .msg-kpi-card {
    background: #1e293b;
    border-color: rgba(255, 255, 255, 0.08);
}

[data-theme="dark"] .msg-kpi-card:hover {
    border-color: var(--color-primary-light, #348E67);
}

[data-theme="dark"] .msg-kpi-card.is-active {
    background: rgba(52, 142, 103, 0.15);
    border-color: var(--color-primary-light, #348E67);
}

.msg-kpi-icon-wrap {
    width: 42px;
    height: 42px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.msg-kpi-info {
    display: flex;
    flex-direction: column;
    min-width: 0;
}

.msg-kpi-count {
    font-size: 1.35rem;
    font-weight: 800;
    line-height: 1.1;
    color: var(--admin-text-main, #0f172a);
}

[data-theme="dark"] .msg-kpi-count {
    color: #f8fafc;
}

.msg-kpi-label {
    font-size: 0.8rem;
    font-weight: 600;
    color: var(--admin-text-muted, #64748b);
    margin-top: 0.2rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Filter Card */
.msg-filter-card {
    background: var(--admin-card-bg, #ffffff);
    border: 1px solid var(--admin-border, #e2e8f0);
    border-radius: var(--radius-md, 10px);
    padding: 1rem 1.25rem;
    margin-bottom: 1.5rem;
}

[data-theme="dark"] .msg-filter-card {
    background: #1e293b;
    border-color: rgba(255, 255, 255, 0.08);
}

.msg-filter-form {
    display: grid;
    grid-template-columns: minmax(180px, 1.8fr) minmax(140px, 1.1fr) minmax(140px, 1.1fr) minmax(130px, 1fr) auto;
    gap: 0.75rem;
    align-items: center;
}

@media (max-width: 1100px) {
    .msg-filter-form {
        grid-template-columns: 1fr 1fr;
    }
    .msg-filter-actions {
        grid-column: 1 / -1;
        display: flex;
        justify-content: flex-end;
    }
}

@media (max-width: 768px) {
    .msg-filter-form {
        grid-template-columns: 1fr;
    }
    .msg-filter-actions {
        display: flex;
        flex-direction: column;
    }
}

.msg-filter-control {
    width: 100%;
    height: 40px;
    box-sizing: border-box;
    font-family: inherit;
    font-size: 0.88rem;
    padding: 0 0.85rem;
    border-radius: 8px;
    border: 1px solid var(--admin-border, #cbd5e1);
    background-color: var(--admin-input-bg, #ffffff);
    color: var(--admin-text-main, #0f172a);
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

[data-theme="dark"] .msg-filter-control {
    background: rgba(255, 255, 255, 0.05);
    border-color: rgba(255, 255, 255, 0.12);
    color: #f1f5f9;
}

.msg-filter-control:focus {
    outline: none;
    border-color: var(--color-primary, #184734);
    box-shadow: 0 0 0 3px rgba(24, 71, 52, 0.12);
}

.msg-filter-actions {
    display: flex;
    gap: 0.5rem;
    align-items: center;
}

.msg-btn-filter {
    height: 40px;
    padding: 0 1.25rem;
    border-radius: 8px;
    font-size: 0.88rem;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.45rem;
    cursor: pointer;
    border: none;
    background: var(--color-primary, #184734);
    color: #ffffff;
    transition: background-color 0.2s ease;
}

.msg-btn-filter:hover {
    background: var(--color-primary-dark, #0F3124);
}

[data-theme="dark"] .msg-btn-filter {
    background: var(--color-primary, #348E67);
}

.msg-btn-reset {
    height: 40px;
    padding: 0 1rem;
    border-radius: 8px;
    font-size: 0.88rem;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.45rem;
    text-decoration: none;
    border: 1px solid var(--admin-border, #cbd5e1);
    background: transparent;
    color: var(--admin-text-muted, #64748b);
    transition: all 0.2s ease;
}

.msg-btn-reset:hover {
    background: rgba(0, 0, 0, 0.04);
    color: var(--admin-text-main, #0f172a);
}

[data-theme="dark"] .msg-btn-reset {
    border-color: rgba(255, 255, 255, 0.12);
    color: #cbd5e1;
}

/* Compact Table */
.msg-table-wrap {
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}

.msg-compact-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.875rem;
    text-align: inherit;
}

.msg-compact-table th {
    padding: 0.75rem 0.85rem;
    font-size: 0.8rem;
    font-weight: 700;
    color: var(--admin-text-muted, #64748b);
    background: var(--admin-card-header-bg, rgba(0, 0, 0, 0.02));
    border-bottom: 1px solid var(--admin-border, #e2e8f0);
    white-space: nowrap;
    text-align: inherit;
}

[data-theme="dark"] .msg-compact-table th {
    background: rgba(255, 255, 255, 0.03);
    border-bottom-color: rgba(255, 255, 255, 0.08);
    color: #94a3b8;
}

.msg-compact-table td {
    padding: 0.65rem 0.85rem;
    vertical-align: middle;
    border-bottom: 1px solid var(--admin-border, #e2e8f0);
    box-sizing: border-box;
}

[data-theme="dark"] .msg-compact-table td {
    border-bottom-color: rgba(255, 255, 255, 0.08);
}

.msg-compact-table tbody tr {
    transition: background-color 0.15s ease;
}

.msg-compact-table tbody tr:hover {
    background: rgba(24, 71, 52, 0.03);
}

.msg-compact-table tbody tr.is-unread {
    background: rgba(24, 71, 52, 0.04);
}

[data-theme="dark"] .msg-compact-table tbody tr:hover {
    background: rgba(52, 142, 103, 0.08);
}

[data-theme="dark"] .msg-compact-table tbody tr.is-unread {
    background: rgba(52, 142, 103, 0.12);
}

/* Sender & Content Meta */
.msg-sender-block {
    display: flex;
    flex-direction: column;
    gap: 0.15rem;
}

.msg-sender-header {
    display: flex;
    align-items: center;
    gap: 0.4rem;
}

.msg-unread-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: var(--color-primary, #184734);
    flex-shrink: 0;
}

[data-theme="dark"] .msg-unread-dot {
    background: #348E67;
}

.msg-sender-name {
    font-weight: 700;
    color: var(--admin-text-main, #0f172a);
    font-size: 0.9rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 200px;
}

[data-theme="dark"] .msg-sender-name {
    color: #f1f5f9;
}

.msg-sender-subtext {
    font-size: 0.77rem;
    color: var(--admin-text-muted, #64748b);
    line-height: 1.3;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 200px;
}

.msg-type-chip {
    display: inline-flex;
    align-items: center;
    padding: 0.2rem 0.55rem;
    border-radius: 6px;
    font-size: 0.75rem;
    font-weight: 600;
    background: rgba(100, 116, 139, 0.08);
    color: var(--admin-text-muted, #64748b);
    white-space: nowrap;
}

[data-theme="dark"] .msg-type-chip {
    background: rgba(255, 255, 255, 0.06);
    color: #cbd5e1;
}

.msg-subject-link {
    font-weight: 700;
    color: var(--color-primary, #184734);
    text-decoration: none;
    display: block;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    max-width: 280px;
    font-size: 0.88rem;
    line-height: 1.35;
}

.msg-subject-link:hover {
    text-decoration: underline;
}

[data-theme="dark"] .msg-subject-link {
    color: var(--color-primary-light, #4CA880);
}

.msg-subject-preview {
    font-size: 0.78rem;
    color: var(--admin-text-muted, #64748b);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    max-width: 280px;
    margin-top: 0.15rem;
}

.msg-note-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    font-size: 0.72rem;
    font-weight: 600;
    color: var(--color-gold-dark, #9E7B35);
    margin-top: 0.25rem;
}

/* Status Badges */
.msg-status-pill {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.3rem;
    padding: 0.22rem 0.65rem;
    border-radius: 9999px;
    font-size: 0.76rem;
    font-weight: 700;
    white-space: nowrap;
}

.status-badge-new {
    background: rgba(24, 71, 52, 0.1);
    color: var(--color-primary, #184734);
    border: 1px solid rgba(24, 71, 52, 0.2);
}

.status-badge-read {
    background: rgba(197, 160, 89, 0.15);
    color: var(--color-gold-dark, #9E7B35);
    border: 1px solid rgba(197, 160, 89, 0.3);
}

.status-badge-in-progress {
    background: rgba(59, 130, 246, 0.1);
    color: #2563eb;
    border: 1px solid rgba(59, 130, 246, 0.25);
}

.status-badge-resolved {
    background: rgba(16, 185, 129, 0.1);
    color: #059669;
    border: 1px solid rgba(16, 185, 129, 0.25);
}

.status-badge-archived {
    background: rgba(100, 116, 139, 0.1);
    color: #64748b;
    border: 1px solid rgba(100, 116, 139, 0.25);
}

/* Date 2-line styling */
.msg-date-col {
    display: flex;
    flex-direction: column;
    gap: 0.1rem;
    line-height: 1.25;
}

.msg-date-main {
    font-size: 0.82rem;
    font-weight: 600;
    color: var(--admin-text-main, #0f172a);
    white-space: nowrap;
}

[data-theme="dark"] .msg-date-main {
    color: #e2e8f0;
}

.msg-date-sub {
    font-size: 0.74rem;
    color: var(--admin-text-muted, #64748b);
    white-space: nowrap;
}

/* Actions Row & Icon Buttons */
.msg-actions-row {
    display: inline-flex;
    gap: 0.4rem;
    align-items: center;
    justify-content: center;
}

.msg-action-btn {
    width: 32px;
    height: 32px;
    border-radius: 6px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid var(--admin-border, #cbd5e1);
    background: var(--admin-card-bg, #ffffff);
    color: var(--admin-text-muted, #64748b);
    cursor: pointer;
    transition: all 0.15s ease;
    text-decoration: none;
    padding: 0;
}

.msg-action-btn:hover {
    border-color: var(--color-primary, #184734);
    color: var(--color-primary, #184734);
    background: rgba(24, 71, 52, 0.05);
}

.msg-action-btn.archive-btn:hover {
    border-color: #ef4444;
    color: #ef4444;
    background: rgba(239, 68, 68, 0.05);
}

.msg-action-btn:focus-visible {
    outline: 2px solid var(--color-primary, #184734);
    outline-offset: 1px;
}

[data-theme="dark"] .msg-action-btn {
    background: rgba(255, 255, 255, 0.05);
    border-color: rgba(255, 255, 255, 0.12);
    color: #cbd5e1;
}

[data-theme="dark"] .msg-action-btn:hover {
    border-color: var(--color-primary-light, #348E67);
    color: var(--color-primary-light, #348E67);
    background: rgba(52, 142, 103, 0.15);
}

/* Mobile Compact Cards */
.msg-cards-container {
    display: none;
    flex-direction: column;
    gap: 0.85rem;
}

@media (max-width: 768px) {
    .msg-table-wrap {
        display: none !important;
    }
    .msg-cards-container {
        display: flex !important;
    }
}

.msg-card-item {
    background: var(--admin-card-bg, #ffffff);
    border: 1px solid var(--admin-border, #e2e8f0);
    border-radius: var(--radius-md, 10px);
    padding: 1rem 1.1rem;
    display: flex;
    flex-direction: column;
    gap: 0.65rem;
    box-sizing: border-box;
}

[data-theme="dark"] .msg-card-item {
    background: #1e293b;
    border-color: rgba(255, 255, 255, 0.08);
}

.msg-card-item.is-unread {
    border-inline-start: 3px solid var(--color-primary, #184734);
    background: rgba(24, 71, 52, 0.02);
}

[data-theme="dark"] .msg-card-item.is-unread {
    border-inline-start-color: var(--color-primary-light, #348E67);
    background: rgba(52, 142, 103, 0.06);
}

.msg-card-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 0.5rem;
}

.msg-card-sender {
    display: flex;
    align-items: center;
    gap: 0.4rem;
}

.msg-card-contacts {
    font-size: 0.78rem;
    color: var(--admin-text-muted, #64748b);
    line-height: 1.4;
}

.msg-card-subject-block {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.msg-card-subject-link {
    font-weight: 700;
    color: var(--color-primary, #184734);
    text-decoration: none;
    font-size: 0.92rem;
}

[data-theme="dark"] .msg-card-subject-link {
    color: var(--color-primary-light, #4CA880);
}

.msg-card-preview {
    font-size: 0.82rem;
    color: var(--admin-text-muted, #64748b);
    line-height: 1.5;
}

.msg-card-bottom {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 0.5rem;
    padding-top: 0.65rem;
    border-top: 1px solid var(--admin-border, #f1f5f9);
}

[data-theme="dark"] .msg-card-bottom {
    border-top-color: rgba(255, 255, 255, 0.06);
}

.msg-card-date {
    display: flex;
    align-items: center;
    gap: 0.35rem;
    font-size: 0.77rem;
    color: var(--admin-text-muted, #64748b);
}
</style>

<div class="admin-content-container">
    <!-- Breadcrumb & Page Header -->
    <header class="admin-page-header">
        <div class="admin-header-main">
            <nav class="admin-breadcrumb" aria-label="Breadcrumb">
                <a href="<?= base_url('website/admin/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Dashboard' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= e(__('admin_messages.breadcrumb')) ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-icon">
                    <?= icon('mail', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= e(__('admin_messages.title')) ?></h1>
                <?php if ($counts['new'] > 0): ?>
                    <span class="status-pill status-published" style="margin-inline-start: 0.5rem;">
                        <?= $counts['new'] ?> <?= e(__('admin_messages.status_new')) ?>
                    </span>
                <?php endif; ?>
            </div>
            <p class="admin-page-desc"><?= e(__('admin_messages.subtitle')) ?></p>
        </div>
    </header>

    <!-- Flash Feedback -->
    <?php if ($flashSuccess): ?>
        <div class="alert alert-success" style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
            <?= icon('check', 'icon-xs') ?>
            <span><?= e($flashSuccess) ?></span>
        </div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-danger" style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
            <?= icon('x', 'icon-xs') ?>
            <span><?= e($flashError) ?></span>
        </div>
    <?php endif; ?>

    <!-- 5 Equal Compact KPI Cards -->
    <section class="msg-kpi-grid">
        <!-- 1. New -->
        <a href="<?= current_url_with(['status' => 'new', 'page' => 1]) ?>" class="msg-kpi-card <?= $status === 'new' ? 'is-active' : '' ?>" title="<?= e(__('admin_messages.status_new')) ?>">
            <div class="msg-kpi-icon-wrap" style="background: rgba(24, 71, 52, 0.1); color: var(--color-primary, #184734);">
                <?= icon('mail', 'icon-sm') ?>
            </div>
            <div class="msg-kpi-info">
                <span class="msg-kpi-count" style="color: var(--color-primary, #184734);"><?= $counts['new'] ?></span>
                <span class="msg-kpi-label"><?= e(__('admin_messages.status_new')) ?></span>
            </div>
        </a>

        <!-- 2. Read -->
        <a href="<?= current_url_with(['status' => 'read', 'page' => 1]) ?>" class="msg-kpi-card <?= $status === 'read' ? 'is-active' : '' ?>" title="<?= e(__('admin_messages.status_read')) ?>">
            <div class="msg-kpi-icon-wrap" style="background: rgba(197, 160, 89, 0.15); color: var(--color-gold-dark, #9E7B35);">
                <?= icon('check', 'icon-sm') ?>
            </div>
            <div class="msg-kpi-info">
                <span class="msg-kpi-count"><?= $counts['read'] ?></span>
                <span class="msg-kpi-label"><?= e(__('admin_messages.status_read')) ?></span>
            </div>
        </a>

        <!-- 3. In Progress -->
        <a href="<?= current_url_with(['status' => 'in_progress', 'page' => 1]) ?>" class="msg-kpi-card <?= $status === 'in_progress' ? 'is-active' : '' ?>" title="<?= e(__('admin_messages.status_in_progress')) ?>">
            <div class="msg-kpi-icon-wrap" style="background: rgba(59, 130, 246, 0.12); color: #2563eb;">
                <?= icon('clock', 'icon-sm') ?>
            </div>
            <div class="msg-kpi-info">
                <span class="msg-kpi-count"><?= $counts['in_progress'] ?></span>
                <span class="msg-kpi-label"><?= e(__('admin_messages.status_in_progress')) ?></span>
            </div>
        </a>

        <!-- 4. Resolved -->
        <a href="<?= current_url_with(['status' => 'resolved', 'page' => 1]) ?>" class="msg-kpi-card <?= $status === 'resolved' ? 'is-active' : '' ?>" title="<?= e(__('admin_messages.status_resolved')) ?>">
            <div class="msg-kpi-icon-wrap" style="background: rgba(16, 185, 129, 0.12); color: #059669;">
                <?= icon('shield-check', 'icon-sm') ?>
            </div>
            <div class="msg-kpi-info">
                <span class="msg-kpi-count"><?= $counts['resolved'] ?></span>
                <span class="msg-kpi-label"><?= e(__('admin_messages.status_resolved')) ?></span>
            </div>
        </a>

        <!-- 5. Archived -->
        <a href="<?= current_url_with(['status' => 'archived', 'page' => 1]) ?>" class="msg-kpi-card <?= $status === 'archived' ? 'is-active' : '' ?>" title="<?= e(__('admin_messages.status_archived')) ?>">
            <div class="msg-kpi-icon-wrap" style="background: rgba(100, 116, 139, 0.12); color: #64748b;">
                <?= icon('archive', 'icon-sm') ?>
            </div>
            <div class="msg-kpi-info">
                <span class="msg-kpi-count" style="color: var(--admin-text-muted, #64748b);"><?= $counts['archived'] ?></span>
                <span class="msg-kpi-label"><?= e(__('admin_messages.status_archived')) ?></span>
            </div>
        </a>
    </section>

    <!-- Redesigned Single Professional Filter Card -->
    <section class="msg-filter-card">
        <form action="<?= base_url('website/admin/messages/index.php') ?>" method="GET" class="msg-filter-form">
            <!-- Search Input -->
            <div>
                <input type="text" name="search" value="<?= e($search) ?>" class="msg-filter-control" placeholder="<?= e(__('admin_messages.search_placeholder')) ?>">
            </div>

            <!-- Status Select -->
            <div>
                <select name="status" class="msg-filter-control">
                    <option value=""><?= e(__('admin_messages.filter_all_statuses')) ?></option>
                    <option value="all" <?= $status === 'all' ? 'selected' : '' ?>><?= $isRtl ? 'كافة الحالات (بما فيها الأرشيف)' : 'All (Including Archived)' ?></option>
                    <option value="new" <?= $status === 'new' ? 'selected' : '' ?>><?= e(__('admin_messages.status_new')) ?></option>
                    <option value="read" <?= $status === 'read' ? 'selected' : '' ?>><?= e(__('admin_messages.status_read')) ?></option>
                    <option value="in_progress" <?= $status === 'in_progress' ? 'selected' : '' ?>><?= e(__('admin_messages.status_in_progress')) ?></option>
                    <option value="resolved" <?= $status === 'resolved' ? 'selected' : '' ?>><?= e(__('admin_messages.status_resolved')) ?></option>
                    <option value="archived" <?= $status === 'archived' ? 'selected' : '' ?>><?= e(__('admin_messages.status_archived')) ?></option>
                </select>
            </div>

            <!-- Message Type Select -->
            <div>
                <select name="type" class="msg-filter-control">
                    <option value=""><?= e(__('admin_messages.filter_all_types')) ?></option>
                    <option value="general" <?= $type === 'general' ? 'selected' : '' ?>><?= e(__('contact.type_general')) ?></option>
                    <option value="campaign" <?= $type === 'campaign' ? 'selected' : '' ?>><?= e(__('contact.type_campaign')) ?></option>
                    <option value="technical" <?= $type === 'technical' ? 'selected' : '' ?>><?= e(__('contact.type_technical')) ?></option>
                    <option value="suggestion" <?= $type === 'suggestion' ? 'selected' : '' ?>><?= e(__('contact.type_suggestion')) ?></option>
                    <option value="complaint" <?= $type === 'complaint' ? 'selected' : '' ?>><?= e(__('contact.type_complaint')) ?></option>
                    <option value="other" <?= $type === 'other' ? 'selected' : '' ?>><?= e(__('contact.type_other')) ?></option>
                </select>
            </div>

            <!-- Date Input -->
            <div>
                <input type="date" name="date" value="<?= e($date) ?>" class="msg-filter-control" title="<?= $isRtl ? 'فلترة حسب تاريخ الإرسال' : 'Filter by date' ?>">
            </div>

            <!-- Filter & Reset Actions -->
            <div class="msg-filter-actions">
                <button type="submit" class="msg-btn-filter">
                    <?= icon('search', 'icon-xs') ?>
                    <span><?= e(__('admin_messages.btn_filter')) ?></span>
                </button>
                <?php if ($hasActiveFilters): ?>
                    <a href="<?= base_url('website/admin/messages/index.php') ?>" class="msg-btn-reset">
                        <?= icon('refresh', 'icon-xs') ?>
                        <span><?= e(__('admin_messages.btn_reset')) ?></span>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <!-- Messages Data Card -->
    <section class="admin-card">
        <?php if (empty($items)): ?>
            <div class="admin-empty-state" style="padding: 3.5rem 1.5rem; text-align: center;">
                <div class="empty-icon-wrap" style="width: 56px; height: 56px; margin: 0 auto 1rem; border-radius: 50%; background: var(--admin-border-subtle); display: flex; align-items: center; justify-content: center; color: var(--admin-text-muted);">
                    <?= icon('mail', 'icon-md') ?>
                </div>
                <h3 style="font-size: 1.2rem; font-weight: 700; color: var(--admin-text-main); margin-bottom: 0.4rem;">
                    <?= e(__('admin_messages.empty_title')) ?>
                </h3>
                <p style="font-size: 0.9rem; color: var(--admin-text-muted); max-width: 440px; margin: 0 auto 1.5rem;">
                    <?= e(__('admin_messages.empty_desc')) ?>
                </p>
                <?php if ($hasActiveFilters): ?>
                    <a href="<?= base_url('website/admin/messages/index.php') ?>" class="btn btn-outline btn-sm">
                        <?= e(__('admin_messages.btn_reset')) ?>
                    </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <!-- Desktop Compact Table (visible > 768px) -->
            <div class="msg-table-wrap">
                <table class="msg-compact-table">
                    <thead>
                        <tr>
                            <th style="width: 22%;"><?= e(__('admin_messages.col_sender')) ?></th>
                            <th style="width: 14%;"><?= e(__('admin_messages.col_type')) ?></th>
                            <th style="width: 28%;"><?= e(__('admin_messages.col_subject')) ?></th>
                            <th style="width: 12%; text-align: center;"><?= e(__('admin_messages.col_status')) ?></th>
                            <th style="width: 12%;"><?= e(__('admin_messages.col_date')) ?></th>
                            <th style="width: 12%; text-align: center;"><?= e(__('admin_messages.col_actions')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $m): ?>
                            <?php
                                $badgeInfo = $statusBadges[$m['status']] ?? ['class' => 'status-badge-archived', 'label' => $m['status']];
                                $typeLabel = $typeLabels[$m['message_type']] ?? $m['message_type'];
                                $isUnread = ($m['status'] === 'new');
                            ?>
                            <tr class="<?= $isUnread ? 'is-unread' : '' ?>">
                                <!-- Sender -->
                                <td>
                                    <div class="msg-sender-block">
                                        <div class="msg-sender-header">
                                            <?php if ($isUnread): ?>
                                                <span class="msg-unread-dot" title="<?= e(__('admin_messages.status_new')) ?>"></span>
                                            <?php endif; ?>
                                            <span class="msg-sender-name"><?= e($m['name']) ?></span>
                                        </div>
                                        <span class="msg-sender-subtext" dir="ltr"><?= e($m['email']) ?></span>
                                        <?php if (!empty($m['phone'])): ?>
                                            <span class="msg-sender-subtext" dir="ltr"><?= e($m['phone']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <!-- Message Type -->
                                <td>
                                    <span class="msg-type-chip">
                                        <?= e($typeLabel) ?>
                                    </span>
                                </td>

                                <!-- Subject & Preview -->
                                <td>
                                    <a href="<?= base_url('website/admin/messages/view.php?id=' . $m['id']) ?>" class="msg-subject-link" title="<?= e($m['subject']) ?>">
                                        <?= e($m['subject']) ?>
                                    </a>
                                    <div class="msg-subject-preview">
                                        <?= e(mb_substr($m['message'], 0, 75)) ?>...
                                    </div>
                                    <?php if (!empty($m['admin_note'])): ?>
                                        <div class="msg-note-pill">
                                            <?= icon('clipboard', 'icon-xs') ?>
                                            <span><?= $isRtl ? 'ملاحظة إدارية مسجلة' : 'Internal note attached' ?></span>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- Status -->
                                <td style="text-align: center;">
                                    <span class="msg-status-pill <?= $badgeInfo['class'] ?>">
                                        <?= e($badgeInfo['label']) ?>
                                    </span>
                                </td>

                                <!-- Sent Date (max 2 lines) -->
                                <td>
                                    <div class="msg-date-col">
                                        <span class="msg-date-main"><?= date('Y-m-d', strtotime($m['created_at'])) ?></span>
                                        <span class="msg-date-sub"><?= date('H:i', strtotime($m['created_at'])) ?></span>
                                    </div>
                                </td>

                                <!-- Icon-Only Actions -->
                                <td style="text-align: center;">
                                    <div class="msg-actions-row">
                                        <a href="<?= base_url('website/admin/messages/view.php?id=' . $m['id']) ?>" class="msg-action-btn view-btn" title="<?= e(__('admin_messages.btn_view')) ?>" aria-label="<?= e(__('admin_messages.btn_view')) ?>">
                                            <?= icon('eye', 'icon-xs') ?>
                                        </a>
                                        <?php if ($m['status'] !== 'archived'): ?>
                                            <form action="<?= base_url('website/admin/messages/index.php') ?>" method="POST" onsubmit="return confirm('<?= e(__('admin_messages.confirm_archive')) ?>');" style="display: inline; margin: 0;">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="archive">
                                                <input type="hidden" name="message_id" value="<?= (int)$m['id'] ?>">
                                                <button type="submit" class="msg-action-btn archive-btn" title="<?= e(__('admin_messages.btn_archive')) ?>" aria-label="<?= e(__('admin_messages.btn_archive')) ?>">
                                                    <?= icon('archive', 'icon-xs') ?>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Mobile Compact Cards (visible <= 768px) -->
            <div class="msg-cards-container">
                <?php foreach ($items as $m): ?>
                    <?php
                        $badgeInfo = $statusBadges[$m['status']] ?? ['class' => 'status-badge-archived', 'label' => $m['status']];
                        $typeLabel = $typeLabels[$m['message_type']] ?? $m['message_type'];
                        $isUnread = ($m['status'] === 'new');
                    ?>
                    <article class="msg-card-item <?= $isUnread ? 'is-unread' : '' ?>">
                        <div class="msg-card-top">
                            <div class="msg-card-sender">
                                <?php if ($isUnread): ?>
                                    <span class="msg-unread-dot" title="<?= e(__('admin_messages.status_new')) ?>"></span>
                                <?php endif; ?>
                                <span class="msg-sender-name"><?= e($m['name']) ?></span>
                            </div>
                            <span class="msg-status-pill <?= $badgeInfo['class'] ?>">
                                <?= e($badgeInfo['label']) ?>
                            </span>
                        </div>

                        <div class="msg-card-contacts" dir="ltr">
                            <span><?= e($m['email']) ?></span>
                            <?php if (!empty($m['phone'])): ?>
                                <span> &bull; <?= e($m['phone']) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="msg-card-subject-block">
                            <span class="msg-type-chip"><?= e($typeLabel) ?></span>
                            <a href="<?= base_url('website/admin/messages/view.php?id=' . $m['id']) ?>" class="msg-card-subject-link">
                                <?= e($m['subject']) ?>
                            </a>
                        </div>

                        <div class="msg-card-preview">
                            <?= e(mb_substr($m['message'], 0, 95)) ?>...
                        </div>

                        <?php if (!empty($m['admin_note'])): ?>
                            <div class="msg-note-pill">
                                <?= icon('clipboard', 'icon-xs') ?>
                                <span><?= $isRtl ? 'ملاحظة إدارية مسجلة' : 'Internal note attached' ?></span>
                            </div>
                        <?php endif; ?>

                        <div class="msg-card-bottom">
                            <div class="msg-card-date">
                                <?= icon('clock', 'icon-xs') ?>
                                <span><?= date('Y-m-d', strtotime($m['created_at'])) ?> &bull; <?= date('H:i', strtotime($m['created_at'])) ?></span>
                            </div>
                            <div class="msg-actions-row">
                                <a href="<?= base_url('website/admin/messages/view.php?id=' . $m['id']) ?>" class="msg-action-btn view-btn" title="<?= e(__('admin_messages.btn_view')) ?>" aria-label="<?= e(__('admin_messages.btn_view')) ?>">
                                    <?= icon('eye', 'icon-xs') ?>
                                </a>
                                <?php if ($m['status'] !== 'archived'): ?>
                                    <form action="<?= base_url('website/admin/messages/index.php') ?>" method="POST" onsubmit="return confirm('<?= e(__('admin_messages.confirm_archive')) ?>');" style="display: inline; margin: 0;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="archive">
                                        <input type="hidden" name="message_id" value="<?= (int)$m['id'] ?>">
                                        <button type="submit" class="msg-action-btn archive-btn" title="<?= e(__('admin_messages.btn_archive')) ?>" aria-label="<?= e(__('admin_messages.btn_archive')) ?>">
                                            <?= icon('archive', 'icon-xs') ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <!-- Server Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="admin-table-footer" style="padding: 1rem 1.25rem; display: flex; justify-content: space-between; align-items: center; border-top: 1px solid var(--admin-border-subtle); flex-wrap: wrap; gap: 0.75rem;">
                    <div style="font-size: 0.86rem; color: var(--admin-text-muted);">
                        <?= $isRtl ? "عرض صفحة {$page} من أصل {$totalPages} (إجمالي {$total} رسالة)" : "Showing page {$page} of {$totalPages} (Total {$total} messages)" ?>
                    </div>
                    <div style="display: flex; gap: 0.4rem; align-items: center;">
                        <?php if ($page > 1): ?>
                            <a href="<?= msgPaginationUrl($page - 1) ?>" class="btn btn-outline btn-sm">
                                <?= icon($isRtl ? 'arrow-right' : 'arrow-left', 'icon-xs') ?>
                                <span><?= e(__('common.back')) ?></span>
                            </a>
                        <?php endif; ?>

                        <span class="pagination-indicator" style="font-size: 0.88rem; font-weight: 700; padding: 0.25rem 0.65rem;">
                            <?= $page ?> / <?= $totalPages ?>
                        </span>

                        <?php if ($page < $totalPages): ?>
                            <a href="<?= msgPaginationUrl($page + 1) ?>" class="btn btn-outline btn-sm">
                                <span><?= e(__('common.continue_btn') ?? 'التالي') ?></span>
                                <?= icon($isRtl ? 'arrow-left' : 'arrow-right', 'icon-xs') ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</div>

<?php require_once dirname(__DIR__) . '/includes/layout-end.php'; ?>
