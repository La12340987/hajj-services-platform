<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin Reviews & Ratings Details View
 * Inspect full review content, ratings, campaign association, moderation state, and audit logs trail.
 */

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Services\AdminReviewService;

$activeAdminPage = 'reviews';

$id = max(0, (int)($_GET['id'] ?? 0));
$reviewService = new AdminReviewService();
$item = $id > 0 ? $reviewService->getReviewById($id) : null;
$auditHistory = $id > 0 ? $reviewService->getAuditHistory($id) : [];

$siteTitle = $item 
    ? ($isRtl ? 'تفاصيل المراجعة #' . $id . ' | لوحة تحكم حجك' : 'Review Details #' . $id . ' | Hajjk Admin')
    : ($isRtl ? 'السجل غير موجود | لوحة تحكم حجك' : 'Review Not Found | Hajjk Admin');

$statusMetadata = AdminReviewService::getStatusMetadata();

// Check and consume flash messages
$flashMessage = Session::get('review_flash');
if ($flashMessage) {
    Session::remove('review_flash');
}

$currentUri = current_admin_uri();

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <!-- Header Bar: Breadcrumb + Action Navigation -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/admin/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Dashboard' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <a href="<?= base_url('website/admin/reviews/index.php') ?>"><?= $isRtl ? 'المراجعات والتقييمات' : 'Reviews & Ratings' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $item ? ($isRtl ? 'مراجعة #' . $id : 'Review #' . $id) : ($isRtl ? 'السجل غير موجود' : 'Not Found') ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('message-square', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title">
                    <?= $item ? ($isRtl ? 'تفاصيل المراجعة #' . $id : 'Review Details #' . $id) : ($isRtl ? 'المراجعة غير موجودة' : 'Review Not Found') ?>
                </h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl ? 'معاينة نص المراجعة الكامل، والتقييم، وبيانات الربط مع الحملة وسجل التدقيق الإداري.' : 'Inspect full review text, rating, campaign relations, and moderation audit trail.' ?>
            </p>
        </div>

        <div class="admin-header-actions">
            <a href="<?= base_url('website/admin/reviews/index.php') ?>" class="admin-btn admin-btn-outline">
                <?= icon($isRtl ? 'arrow-right' : 'arrow-left', 'icon-xs') ?>
                <span><?= $isRtl ? 'العودة للقائمة' : 'Back to Reviews' ?></span>
            </a>
        </div>
    </header>

    <!-- Flash Message Notification -->
    <?php if (!empty($flashMessage)): ?>
        <div class="admin-flash-banner <?= ($flashMessage['type'] ?? '') === 'error' ? 'flash-error' : 'flash-success' ?>" role="status" aria-live="polite">
            <div class="flash-icon">
                <?= icon(($flashMessage['type'] ?? '') === 'error' ? 'alert-triangle' : 'check-circle', 'icon-sm') ?>
            </div>
            <div class="flash-text">
                <?= e($isRtl ? ($flashMessage['message_ar'] ?? '') : ($flashMessage['message_en'] ?? '')) ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!$item): ?>
        <section class="admin-card">
            <div class="admin-empty-state" style="padding: 3rem 1.5rem;">
                <div class="empty-icon-wrap">
                    <?= icon('alert-triangle', 'icon-md') ?>
                </div>
                <h3 class="empty-title"><?= $isRtl ? 'لم يتم العثور على سجل المراجعة المطلوب.' : 'The requested review record was not found.' ?></h3>
                <p class="empty-desc"><?= $isRtl ? 'قد يكون السجل غير صالح أو لم يتم إنشاؤه بعد في قاعدة البيانات.' : 'The record ID may be invalid or does not exist in the database.' ?></p>
                <div style="margin-top: 1rem;">
                    <a href="<?= base_url('website/admin/reviews/index.php') ?>" class="admin-btn admin-btn-emerald">
                        <?= icon($isRtl ? 'arrow-right' : 'arrow-left', 'icon-xs') ?>
                        <span><?= $isRtl ? 'العودة لقائمة المراجعات' : 'Return to Reviews' ?></span>
                    </a>
                </div>
            </div>
        </section>
    <?php else: ?>
        <?php
            $userName = $item['user_name'] ?? ($isRtl ? 'مستخدم المنظومة' : 'Platform User');
            $userRole = $isRtl ? ($item['user_role_name_ar'] ?? 'حاج / زائر') : ($item['user_role_name_en'] ?? 'Pilgrim / Visitor');
            $userInitial = mb_substr($userName, 0, 1, 'UTF-8');

            $campName = $isRtl ? ($item['campaign_name_ar'] ?: $item['campaign_name_en']) : ($item['campaign_name_en'] ?: $item['campaign_name_ar']);
            $compName = $isRtl ? ($item['company_name_ar'] ?: $item['company_name_en']) : ($item['company_name_en'] ?: $item['company_name_ar']);

            $ratingVal = (int)($item['rating'] ?? 0);

            $revStatus = $item['status'] ?? 'pending_moderation';
            $statusMeta = $statusMetadata[$revStatus] ?? [
                'ar' => $revStatus,
                'en' => ucfirst(str_replace('_', ' ', $revStatus)),
                'class' => 'status-draft',
            ];

            $reviewTitle = trim((string)($item['review_title'] ?? ''));
            $reviewText = trim((string)($item['review_text'] ?? ''));

            $createdDate = !empty($item['created_at']) ? date('Y-m-d H:i', strtotime((string)$item['created_at'])) : '—';
            $updatedDate = !empty($item['updated_at']) ? date('Y-m-d H:i', strtotime((string)$item['updated_at'])) : '—';
            $moderatedDate = !empty($item['moderated_at']) ? date('Y-m-d H:i', strtotime((string)$item['moderated_at'])) : null;
        ?>

        <!-- Primary Overview Grid -->
        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
            <!-- Left Column: Review Content & Moderation Actions -->
            <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                <!-- Full Review Content Card -->
                <section class="admin-card">
                    <div class="admin-card-header">
                        <div class="card-title-wrap">
                            <div class="card-title-icon">
                                <?= icon('message-square', 'icon-sm') ?>
                            </div>
                            <h2 class="card-heading"><?= $isRtl ? 'محتوى المراجعة والتقييم' : 'Review Content & Rating' ?></h2>
                        </div>
                        <span class="status-pill <?= e($statusMeta['class']) ?>">
                            <?= e($isRtl ? $statusMeta['ar'] : $statusMeta['en']) ?>
                        </span>
                    </div>

                    <div class="admin-card-body" style="padding: 1.5rem;">
                        <!-- Rating Display Header -->
                        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; padding-bottom: 1.25rem; border-bottom: 1px solid var(--admin-border-subtle); margin-bottom: 1.25rem;">
                            <div style="display: flex; align-items: center; gap: 0.75rem;">
                                <div class="review-stars-group" style="font-size: 1.25rem;">
                                    <?php for ($s = 1; $s <= 5; $s++): ?>
                                        <span class="star-icon <?= $s <= $ratingVal ? 'is-filled' : 'is-empty' ?>" style="width: 20px; height: 20px;">
                                            <?= icon('star', 'icon-sm') ?>
                                        </span>
                                    <?php endfor; ?>
                                </div>
                                <span style="font-size: 1.15rem; font-weight: 700; color: var(--admin-text-title);">
                                    <?= $ratingVal ?> / 5
                                </span>
                            </div>

                            <span style="font-size: 0.85rem; color: var(--admin-text-muted);">
                                <?= $isRtl ? 'تاريخ التقديم: ' : 'Submitted: ' ?><?= e($createdDate) ?>
                            </span>
                        </div>

                        <!-- Review Title (if exists) -->
                        <?php if ($reviewTitle !== ''): ?>
                            <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--admin-text-title); margin: 0 0 1rem 0;">
                                <?= e($reviewTitle) ?>
                            </h3>
                        <?php endif; ?>

                        <!-- Review Text -->
                        <div style="font-size: 0.95rem; line-height: 1.7; color: var(--admin-text-main); white-space: pre-wrap; background: var(--admin-bg-base); padding: 1.25rem; border-radius: 10px; border: 1px solid var(--admin-border-subtle);">
                            <?= nl2br(e($reviewText)) ?>
                        </div>
                    </div>
                </section>

                <!-- Moderation Controls Toolbar (Strict POST + CSRF) -->
                <section class="admin-card">
                    <div class="admin-card-header">
                        <div class="card-title-wrap">
                            <div class="card-title-icon">
                                <?= icon('shield-check', 'icon-sm') ?>
                            </div>
                            <h2 class="card-heading"><?= $isRtl ? 'إجراءات التدقيق والاعتماد الإداري' : 'Administrative Moderation Actions' ?></h2>
                        </div>
                    </div>

                    <div class="admin-card-body" style="padding: 1.25rem 1.5rem;">
                        <p style="font-size: 0.85rem; color: var(--admin-text-muted); margin: 0 0 1rem 0;">
                            <?= $isRtl 
                                ? 'كل إجراء إداري يُسجل بشكل فوري وغير قابل للتعديل في سجلات التدقيق (Audit Logs) للحفاظ على الموثوقية.' 
                                : 'Every moderation action is recorded immutably in the system Audit Logs for full compliance and accountability.' 
                            ?>
                        </p>

                        <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                            <!-- Approve Action -->
                            <?php if ($revStatus !== 'approved'): ?>
                                <form method="POST" action="<?= base_url('website/admin/reviews/action.php') ?>" style="display: inline;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="review_id" value="<?= (int)$item['id'] ?>">
                                    <input type="hidden" name="target_status" value="approved">
                                    <input type="hidden" name="return_url" value="<?= e($currentUri) ?>">
                                    <button type="submit" class="admin-btn admin-btn-emerald">
                                        <?= icon('check-circle', 'icon-xs') ?>
                                        <span><?= $isRtl ? 'اعتماد ونشر المراجعة' : 'Approve Review' ?></span>
                                    </button>
                                </form>
                            <?php endif; ?>

                            <!-- Reject Action -->
                            <?php if ($revStatus !== 'rejected'): ?>
                                <form method="POST" action="<?= base_url('website/admin/reviews/action.php') ?>" style="display: inline;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="review_id" value="<?= (int)$item['id'] ?>">
                                    <input type="hidden" name="target_status" value="rejected">
                                    <input type="hidden" name="return_url" value="<?= e($currentUri) ?>">
                                    <button type="submit" class="admin-btn admin-btn-danger">
                                        <?= icon('x', 'icon-xs') ?>
                                        <span><?= $isRtl ? 'رفض المراجعة' : 'Reject Review' ?></span>
                                    </button>
                                </form>
                            <?php endif; ?>

                            <!-- Archive / Hide Action -->
                            <?php if ($revStatus !== 'archived'): ?>
                                <form method="POST" action="<?= base_url('website/admin/reviews/action.php') ?>" style="display: inline;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="review_id" value="<?= (int)$item['id'] ?>">
                                    <input type="hidden" name="target_status" value="archived">
                                    <input type="hidden" name="return_url" value="<?= e($currentUri) ?>">
                                    <button type="submit" class="admin-btn admin-btn-outline">
                                        <?= icon('layers', 'icon-xs') ?>
                                        <span><?= $isRtl ? 'أرشفة وتعليق المراجعة' : 'Archive / Suspend' ?></span>
                                    </button>
                                </form>
                            <?php endif; ?>

                            <!-- Reset to Pending -->
                            <?php if ($revStatus !== 'pending_moderation'): ?>
                                <form method="POST" action="<?= base_url('website/admin/reviews/action.php') ?>" style="display: inline;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="review_id" value="<?= (int)$item['id'] ?>">
                                    <input type="hidden" name="target_status" value="pending_moderation">
                                    <input type="hidden" name="return_url" value="<?= e($currentUri) ?>">
                                    <button type="submit" class="admin-btn admin-btn-outline">
                                        <?= icon('refresh', 'icon-xs') ?>
                                        <span><?= $isRtl ? 'إعادة لقائمة التدقيق (معلقة)' : 'Reset to Pending' ?></span>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </section>
            </div>

            <!-- Right Column: Metadata, User, Campaign, Timestamps -->
            <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                <!-- User Account Info Card (Safe: No passwords/tokens/national IDs) -->
                <section class="admin-card">
                    <div class="admin-card-header">
                        <div class="card-title-wrap">
                            <div class="card-title-icon">
                                <?= icon('user', 'icon-sm') ?>
                            </div>
                            <h3 class="card-heading"><?= $isRtl ? 'صاحب المراجعة' : 'Review Author' ?></h3>
                        </div>
                    </div>
                    <div class="admin-card-body" style="padding: 1.25rem;">
                        <div class="review-user-cell" style="margin-bottom: 1rem;">
                            <div class="review-avatar-box" style="width: 48px; height: 48px; font-size: 1.2rem;">
                                <?= e($userInitial) ?>
                            </div>
                            <div class="review-user-info">
                                <span class="review-user-name" style="font-size: 1rem;"><?= e($userName) ?></span>
                                <span class="review-user-role"><?= e($userRole) ?></span>
                            </div>
                        </div>

                        <div style="display: flex; flex-direction: column; gap: 0.65rem; font-size: 0.85rem;">
                            <div style="display: flex; justify-content: space-between; border-top: 1px solid var(--admin-border-subtle); padding-top: 0.65rem;">
                                <span style="color: var(--admin-text-muted);"><?= $isRtl ? 'معرف المستخدم' : 'User ID' ?></span>
                                <span style="font-family: monospace; font-weight: 600;">#<?= (int)$item['user_id'] ?></span>
                            </div>
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: var(--admin-text-muted);"><?= $isRtl ? 'البريد الإلكتروني' : 'Email' ?></span>
                                <span style="color: var(--admin-text-main); font-weight: 500;"><?= e($item['user_email'] ?? '—') ?></span>
                            </div>
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: var(--admin-text-muted);"><?= $isRtl ? 'حالة توثيق الحاج' : 'Pilgrim Verification' ?></span>
                                <span style="color: var(--admin-text-muted); font-style: italic;"><?= $isRtl ? 'غير موثق بحجز فعلي' : 'No booking link' ?></span>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Linked Campaign Card -->
                <section class="admin-card">
                    <div class="admin-card-header">
                        <div class="card-title-wrap">
                            <div class="card-title-icon">
                                <?= icon('campaigns', 'icon-sm') ?>
                            </div>
                            <h3 class="card-heading"><?= $isRtl ? 'الحملة المرتبطة' : 'Linked Campaign' ?></h3>
                        </div>
                    </div>
                    <div class="admin-card-body" style="padding: 1.25rem;">
                        <h4 style="font-size: 0.95rem; font-weight: 700; color: var(--admin-text-title); margin: 0 0 0.4rem 0;">
                            <?= e($campName ?: '—') ?>
                        </h4>
                        <?php if (!empty($compName)): ?>
                            <p style="font-size: 0.82rem; color: var(--admin-text-muted); margin: 0 0 0.75rem 0;">
                                <?= $isRtl ? 'الشركة المنظمة: ' : 'Organizer: ' ?><?= e($compName) ?>
                            </p>
                        <?php endif; ?>

                        <div style="display: flex; flex-direction: column; gap: 0.65rem; font-size: 0.85rem; border-top: 1px solid var(--admin-border-subtle); padding-top: 0.75rem;">
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: var(--admin-text-muted);"><?= $isRtl ? 'معرف الحملة' : 'Campaign ID' ?></span>
                                <span style="font-family: monospace; font-weight: 600;">#<?= (int)$item['campaign_id'] ?></span>
                            </div>
                            <?php if (!empty($item['campaign_permit_number'])): ?>
                                <div style="display: flex; justify-content: space-between;">
                                    <span style="color: var(--admin-text-muted);"><?= $isRtl ? 'رقم التصريح' : 'Permit Number' ?></span>
                                    <span style="font-family: monospace; font-weight: 600;">#<?= e($item['campaign_permit_number']) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </section>

                <!-- Moderation & Timestamps Card -->
                <section class="admin-card">
                    <div class="admin-card-header">
                        <div class="card-title-wrap">
                            <div class="card-title-icon">
                                <?= icon('clock', 'icon-sm') ?>
                            </div>
                            <h3 class="card-heading"><?= $isRtl ? 'سجل التواريخ والتدقيق' : 'Timestamps & Review' ?></h3>
                        </div>
                    </div>
                    <div class="admin-card-body" style="padding: 1.25rem; font-size: 0.85rem;">
                        <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: var(--admin-text-muted);"><?= $isRtl ? 'تاريخ الإنشاء' : 'Created At' ?></span>
                                <span style="font-weight: 500;"><?= e($createdDate) ?></span>
                            </div>
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: var(--admin-text-muted);"><?= $isRtl ? 'آخر تحديث' : 'Updated At' ?></span>
                                <span style="font-weight: 500;"><?= e($updatedDate) ?></span>
                            </div>
                            <?php if ($moderatedDate): ?>
                                <div style="display: flex; justify-content: space-between; border-top: 1px solid var(--admin-border-subtle); padding-top: 0.65rem;">
                                    <span style="color: var(--admin-text-muted);"><?= $isRtl ? 'تاريخ التدقيق' : 'Moderated At' ?></span>
                                    <span style="font-weight: 600; color: var(--admin-emerald);"><?= e($moderatedDate) ?></span>
                                </div>
                                <?php if (!empty($item['moderator_name'])): ?>
                                    <div style="display: flex; justify-content: space-between;">
                                        <span style="color: var(--admin-text-muted);"><?= $isRtl ? 'المشرف المسؤول' : 'Moderator' ?></span>
                                        <span style="font-weight: 600;"><?= e($item['moderator_name']) ?></span>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        <!-- Immutable Audit Trail History Section -->
        <section class="admin-card" style="margin-bottom: 2rem;">
            <div class="admin-card-header">
                <div class="card-title-wrap">
                    <div class="card-title-icon">
                        <?= icon('clipboard', 'icon-sm') ?>
                    </div>
                    <h3 class="card-heading"><?= $isRtl ? 'سجل التدقيق الإداري غير القابل للتعديل (Audit Trail)' : 'Immutable Audit Trail' ?></h3>
                </div>
                <span class="status-pill status-archived">
                    <?= count($auditHistory) ?> <?= $isRtl ? 'إجراء مسجل' : 'events logged' ?>
                </span>
            </div>

            <div class="admin-card-body" style="padding: 0;">
                <?php if (!empty($auditHistory)): ?>
                    <div class="admin-table-container">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th><?= $isRtl ? 'الإجراء' : 'Action' ?></th>
                                    <th><?= $isRtl ? 'المسؤول' : 'Actor' ?></th>
                                    <th><?= $isRtl ? 'الحالة السابقة' : 'Old Value' ?></th>
                                    <th><?= $isRtl ? 'الحالة الجديدة' : 'New Value' ?></th>
                                    <th><?= $isRtl ? 'عنوان IP' : 'IP Address' ?></th>
                                    <th><?= $isRtl ? 'الوقت والتاريخ' : 'Timestamp' ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($auditHistory as $log): ?>
                                    <?php
                                        $oldVals = json_decode((string)($log['old_values'] ?? '{}'), true) ?: [];
                                        $newVals = json_decode((string)($log['new_values'] ?? '{}'), true) ?: [];
                                        $logTime = !empty($log['created_at']) ? date('Y-m-d H:i:s', strtotime((string)$log['created_at'])) : '—';
                                    ?>
                                    <tr>
                                        <td>
                                            <span class="status-pill status-submitted" style="font-family: monospace; font-size: 0.75rem;">
                                                <?= e($log['action']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span style="font-weight: 600; font-size: 0.85rem;">
                                                <?= e($log['actor_name'] ?? ('ID #' . (int)($log['actor_user_id'] ?? 0))) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span style="font-size: 0.8rem; color: var(--admin-text-muted);">
                                                <?= !empty($oldVals['status']) ? e($oldVals['status']) : '—' ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span style="font-size: 0.8rem; font-weight: 600; color: var(--admin-emerald);">
                                                <?= !empty($newVals['status']) ? e($newVals['status']) : '—' ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span style="font-family: monospace; font-size: 0.75rem; color: var(--admin-text-muted);">
                                                <?= e($log['ip_address'] ?? '—') ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span style="font-size: 0.8rem; color: var(--admin-text-muted); white-space: nowrap;">
                                                <?= e($logTime) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div style="padding: 2rem; text-align: center; color: var(--admin-text-muted); font-size: 0.9rem;">
                        <?= $isRtl ? 'لا توجد إجراءات تدقيق مسجلة لهذه المراجعة حتى الآن.' : 'No audit events recorded for this review yet.' ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>
</div>

<?php require_once dirname(__DIR__) . '/includes/layout-end.php'; ?>
