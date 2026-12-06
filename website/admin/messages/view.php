<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Repositories\AdminMessageRepository;

$activeAdminPage = 'messages';

$id = max(0, (int)($_GET['id'] ?? 0));
$msgRepo = new AdminMessageRepository();
$message = $id > 0 ? $msgRepo->getById($id) : null;

$siteTitle = $message
    ? ($isRtl ? 'تفاصيل الرسالة: ' . e($message['subject']) . ' | لوحة تحكم حجك' : 'Message Details: ' . e($message['subject']) . ' | Hajjk Admin')
    : ($isRtl ? 'الرسالة غير موجودة | لوحة تحكم حجك' : 'Message Not Found | Hajjk Admin');

// Handle Mutations: status updates, note saves, archive
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $message) {
    if (!verify_csrf((string)($_POST['_csrf_token'] ?? $_POST['csrf_token'] ?? ''))) {
        Session::set('msg_detail_flash_error', __('contact.err_csrf'));
        redirect(current_url());
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'update_status') {
        $newStatus = (string)($_POST['status'] ?? '');
        if ($msgRepo->updateStatus($id, $newStatus)) {
            Session::set('msg_detail_flash_success', __('admin_messages.msg_status_updated'));
        } else {
            Session::set('msg_detail_flash_error', __('common.operation_failed'));
        }
        redirect(current_url());
    }

    if ($action === 'save_note') {
        $adminNote = trim((string)($_POST['admin_note'] ?? ''));
        if ($msgRepo->saveAdminNote($id, $adminNote !== '' ? $adminNote : null)) {
            Session::set('msg_detail_flash_success', __('admin_messages.msg_note_saved'));
        } else {
            Session::set('msg_detail_flash_error', __('common.operation_failed'));
        }
        redirect(current_url());
    }

    if ($action === 'archive') {
        if ($msgRepo->archive($id)) {
            Session::set('message_flash_success', __('admin_messages.msg_archived'));
            redirect(base_url('website/admin/messages/index.php'));
        } else {
            Session::set('msg_detail_flash_error', __('common.operation_failed'));
            redirect(current_url());
        }
    }
}

// Automatic Mark As Read on open (if newly arrived)
if ($message && $message['status'] === 'new') {
    $msgRepo->markAsRead($id);
    // Reload state for fresh timestamps
    $message = $msgRepo->getById($id);
}

// Flash feedback
$flashSuccess = Session::get('msg_detail_flash_success');
if ($flashSuccess) Session::remove('msg_detail_flash_success');

$flashError = Session::get('msg_detail_flash_error');
if ($flashError) Session::remove('msg_detail_flash_error');

$typeLabels = [
    'general' => __('contact.type_general'),
    'campaign' => __('contact.type_campaign'),
    'technical' => __('contact.type_technical'),
    'suggestion' => __('contact.type_suggestion'),
    'complaint' => __('contact.type_complaint'),
    'other' => __('contact.type_other'),
];

$statusBadges = [
    'new' => ['class' => 'badge-emerald', 'label' => __('admin_messages.status_new')],
    'read' => ['class' => 'badge-gold', 'label' => __('admin_messages.status_read')],
    'in_progress' => ['class' => 'badge-info', 'label' => __('admin_messages.status_in_progress')],
    'resolved' => ['class' => 'badge-success', 'label' => __('admin_messages.status_resolved')],
    'archived' => ['class' => 'badge-muted', 'label' => __('admin_messages.status_archived')],
];

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <!-- Breadcrumb & Header -->
    <header class="admin-page-header">
        <div class="admin-header-main">
            <nav class="admin-breadcrumb" aria-label="Breadcrumb">
                <a href="<?= base_url('website/admin/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Dashboard' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <a href="<?= base_url('website/admin/messages/index.php') ?>"><?= e(__('admin_messages.breadcrumb')) ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $message ? '#' . $message['id'] : ($isRtl ? 'غير موجودة' : 'Not Found') ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-icon">
                    <?= icon('mail', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title">
                    <?= $message ? e($message['subject']) : ($isRtl ? 'الرسالة غير موجودة' : 'Message Not Found') ?>
                </h1>
                <?php if ($message): ?>
                    <?php $badge = $statusBadges[$message['status']] ?? ['class' => 'badge-muted', 'label' => $message['status']]; ?>
                    <span class="badge <?= $badge['class'] ?>" style="margin-inline-start: 0.5rem; font-size: 0.82rem; padding: 0.35rem 0.65rem;">
                        <?= e($badge['label']) ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <div class="admin-header-actions">
            <a href="<?= base_url('website/admin/messages/index.php') ?>" class="btn btn-outline btn-sm">
                <?= icon($isRtl ? 'arrow-right' : 'arrow-left', 'icon-xs') ?>
                <span><?= e(__('admin_messages.back_to_inbox')) ?></span>
            </a>
        </div>
    </header>

    <!-- Flash Notifications -->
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

    <?php if (!$message): ?>
        <section class="admin-card">
            <div class="admin-empty-state" style="padding: 3.5rem 1.5rem; text-align: center;">
                <div class="empty-icon-wrap" style="width: 56px; height: 56px; margin: 0 auto 1rem; border-radius: 50%; background: var(--admin-border-subtle); display: flex; align-items: center; justify-content: center; color: var(--admin-text-muted);">
                    <?= icon('x', 'icon-md') ?>
                </div>
                <h3 style="font-size: 1.2rem; font-weight: 700; color: var(--admin-text-main); margin-bottom: 0.4rem;">
                    <?= $isRtl ? 'سجل الرسالة غير متوفر' : 'Message Record Not Found' ?>
                </h3>
                <p style="font-size: 0.9rem; color: var(--admin-text-muted); margin-bottom: 1.5rem;">
                    <?= $isRtl ? 'قد تكون الرسالة حذفت أو أن المعرف المطلوب غير صحيح.' : 'The requested message could not be located.' ?>
                </p>
                <a href="<?= base_url('website/admin/messages/index.php') ?>" class="btn btn-primary btn-sm">
                    <?= e(__('admin_messages.back_to_inbox')) ?>
                </a>
            </div>
        </section>
    <?php else: ?>
        <div class="admin-detail-layout" style="display: grid; grid-template-columns: 1fr 340px; gap: 1.5rem; align-items: start;">
            <!-- Left: Message Body & Internal Notes -->
            <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                <!-- Message Body Card -->
                <section class="admin-card" style="padding: 1.75rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; border-bottom: 1px solid var(--admin-border-subtle); padding-bottom: 0.85rem; flex-wrap: wrap; gap: 0.5rem;">
                        <div style="display: flex; align-items: center; gap: 0.65rem;">
                            <span class="badge badge-secondary" style="font-size: 0.84rem;">
                                <?= e($typeLabels[$message['message_type']] ?? $message['message_type']) ?>
                            </span>
                            <span style="font-size: 0.84rem; color: var(--admin-text-muted);">
                                #<?= $message['id'] ?>
                            </span>
                        </div>
                        <span style="font-size: 0.86rem; color: var(--admin-text-muted);">
                            <?= date('Y-m-d H:i', strtotime($message['created_at'])) ?>
                        </span>
                    </div>

                    <h3 style="font-size: 1.25rem; font-weight: 800; color: var(--admin-text-main); margin-bottom: 1rem;">
                        <?= e($message['subject']) ?>
                    </h3>

                    <div style="font-size: 0.96rem; line-height: 1.8; color: var(--admin-text-main); background: var(--admin-surface-bg, rgba(24, 71, 52, 0.02)); padding: 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--admin-border-subtle); white-space: pre-wrap; word-break: break-word;">
                        <?= e($message['message']) ?>
                    </div>
                </section>

                <!-- Internal Admin Notes Card -->
                <section class="admin-card" style="padding: 1.75rem;">
                    <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem;">
                        <?= icon('clipboard', 'icon-sm') ?>
                        <h3 style="font-size: 1.15rem; font-weight: 800; color: var(--admin-text-main); margin: 0;">
                            <?= e(__('admin_messages.admin_notes_title')) ?>
                        </h3>
                    </div>
                    <p style="font-size: 0.82rem; color: var(--admin-text-muted); margin-bottom: 1rem;">
                        <?= e(__('admin_messages.admin_notes_hint')) ?>
                    </p>

                    <form action="<?= current_url() ?>" method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="save_note">
                        <textarea name="admin_note" rows="4" class="form-control" style="width: 100%; margin-bottom: 1rem;" placeholder="<?= $isRtl ? 'أدخل ملاحظات داخلية حول متابعة وحل هذا الطلب...' : 'Enter internal operational notes regarding this message...' ?>"><?= e($message['admin_note'] ?? '') ?></textarea>
                        <button type="submit" class="btn btn-primary btn-sm">
                            <?= icon('check', 'icon-xs') ?>
                            <span><?= e(__('admin_messages.save_note')) ?></span>
                        </button>
                    </form>
                </section>
            </div>

            <!-- Right: Sender Details & Status Management Sidebar -->
            <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                <!-- Status Management Card -->
                <section class="admin-card" style="padding: 1.5rem;">
                    <h4 style="font-size: 1rem; font-weight: 800; color: var(--admin-text-main); margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--admin-border-subtle);">
                        <?= e(__('admin_messages.status_management')) ?>
                    </h4>

                    <form action="<?= current_url() ?>" method="POST" style="margin-bottom: 1rem;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update_status">
                        
                        <div style="margin-bottom: 1rem;">
                            <label for="status-select" style="display: block; font-size: 0.84rem; font-weight: 700; margin-bottom: 0.35rem; color: var(--admin-text-muted);">
                                <?= $isRtl ? 'الحالة الحالية:' : 'Current Status:' ?>
                            </label>
                            <select name="status" id="status-select" class="form-control" style="width: 100%;">
                                <option value="new" <?= $message['status'] === 'new' ? 'selected' : '' ?>><?= e(__('admin_messages.status_new')) ?></option>
                                <option value="read" <?= $message['status'] === 'read' ? 'selected' : '' ?>><?= e(__('admin_messages.status_read')) ?></option>
                                <option value="in_progress" <?= $message['status'] === 'in_progress' ? 'selected' : '' ?>><?= e(__('admin_messages.status_in_progress')) ?></option>
                                <option value="resolved" <?= $message['status'] === 'resolved' ? 'selected' : '' ?>><?= e(__('admin_messages.status_resolved')) ?></option>
                                <option value="archived" <?= $message['status'] === 'archived' ? 'selected' : '' ?>><?= e(__('admin_messages.status_archived')) ?></option>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-primary btn-sm" style="width: 100%; justify-content: center;">
                            <?= icon('check', 'icon-xs') ?>
                            <span><?= $isRtl ? 'تحديث الحالة' : 'Update Status' ?></span>
                        </button>
                    </form>

                    <!-- Direct Archive Button -->
                    <?php if ($message['status'] !== 'archived'): ?>
                        <form action="<?= current_url() ?>" method="POST" onsubmit="return confirm('<?= e(__('admin_messages.confirm_archive')) ?>');" style="border-top: 1px solid var(--admin-border-subtle); padding-top: 1rem;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="archive">
                            <button type="submit" class="btn btn-outline btn-sm" style="width: 100%; justify-content: center; color: var(--admin-text-muted);">
                                <?= icon('archive', 'icon-xs') ?>
                                <span><?= e(__('admin_messages.action_archive')) ?></span>
                            </button>
                        </form>
                    <?php endif; ?>
                </section>

                <!-- Sender Information Card -->
                <section class="admin-card" style="padding: 1.5rem;">
                    <h4 style="font-size: 1rem; font-weight: 800; color: var(--admin-text-main); margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--admin-border-subtle);">
                        <?= e(__('admin_messages.sender_info')) ?>
                    </h4>

                    <div style="display: flex; flex-direction: column; gap: 0.85rem; font-size: 0.88rem;">
                        <div>
                            <span style="font-size: 0.78rem; font-weight: 700; color: var(--admin-text-muted); display: block; margin-bottom: 0.2rem;">
                                <?= $isRtl ? 'الاسم:' : 'Name:' ?>
                            </span>
                            <strong style="color: var(--admin-text-main);"><?= e($message['name']) ?></strong>
                        </div>

                        <div>
                            <span style="font-size: 0.78rem; font-weight: 700; color: var(--admin-text-muted); display: block; margin-bottom: 0.2rem;">
                                <?= e(__('admin_messages.email')) ?>
                            </span>
                            <a href="mailto:<?= e($message['email']) ?>" style="color: var(--color-primary); font-weight: 600; text-decoration: none;" dir="ltr">
                                <?= e($message['email']) ?>
                            </a>
                        </div>

                        <div>
                            <span style="font-size: 0.78rem; font-weight: 700; color: var(--admin-text-muted); display: block; margin-bottom: 0.2rem;">
                                <?= e(__('admin_messages.phone')) ?>
                            </span>
                            <?php if (!empty($message['phone'])): ?>
                                <a href="tel:<?= e($message['phone']) ?>" style="color: var(--color-primary); font-weight: 600; text-decoration: none;" dir="ltr">
                                    <?= e($message['phone']) ?>
                                </a>
                            <?php else: ?>
                                <span style="color: var(--admin-text-muted);">—</span>
                            <?php endif; ?>
                        </div>

                        <div>
                            <span style="font-size: 0.78rem; font-weight: 700; color: var(--admin-text-muted); display: block; margin-bottom: 0.2rem;">
                                <?= e(__('admin_messages.submitted_at')) ?>
                            </span>
                            <span style="color: var(--admin-text-main);">
                                <?= date('Y-m-d H:i:s', strtotime($message['created_at'])) ?>
                            </span>
                        </div>

                        <?php if (!empty($message['read_at'])): ?>
                            <div>
                                <span style="font-size: 0.78rem; font-weight: 700; color: var(--admin-text-muted); display: block; margin-bottom: 0.2rem;">
                                    <?= e(__('admin_messages.read_at')) ?>
                                </span>
                                <span style="color: var(--admin-text-main);">
                                    <?= date('Y-m-d H:i:s', strtotime($message['read_at'])) ?>
                                </span>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($message['resolved_at'])): ?>
                            <div>
                                <span style="font-size: 0.78rem; font-weight: 700; color: var(--admin-text-muted); display: block; margin-bottom: 0.2rem;">
                                    <?= e(__('admin_messages.resolved_at')) ?>
                                </span>
                                <span style="color: var(--admin-text-main);">
                                    <?= date('Y-m-d H:i:s', strtotime($message['resolved_at'])) ?>
                                </span>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($message['ip_address'])): ?>
                            <div style="border-top: 1px solid var(--admin-border-subtle); padding-top: 0.65rem; margin-top: 0.25rem;">
                                <span style="font-size: 0.74rem; color: var(--admin-text-muted);">
                                    IP: <?= e($message['ip_address']) ?>
                                </span>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
@media (max-width: 860px) {
    .admin-detail-layout {
        grid-template-columns: 1fr !important;
    }
}
</style>

<?php require_once dirname(__DIR__) . '/includes/layout-end.php'; ?>
