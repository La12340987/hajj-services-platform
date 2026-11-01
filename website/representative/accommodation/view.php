<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Campaign Representative: View Accommodation Details
 * 
 * View-only inspection of representative-owned accommodation records.
 * Accessible across all campaign lifecycle states (draft, submitted, under_review, approved, published).
 */

require_once dirname(__DIR__, 3) . '/backend/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/icons.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Lang\I18n;
use HajjPlatform\Repositories\RepresentativeAccommodationRepository;

$user = require_approved_representative();
$repUserId = (int)$user['id'];

$housingId = (int)($_GET['id'] ?? 0);
if ($housingId <= 0) {
    header('Location: ' . base_url('website/representative/accommodation/index.php'));
    exit;
}

$accomRepo = new RepresentativeAccommodationRepository();
$housing = $accomRepo->getHousingByIdAndRep($housingId, $repUserId);

if (!$housing) {
    Session::set('accom_flash', [
        'type'       => 'error',
        'message_ar' => 'سجل السكن غير موجود أو لا تملك صلاحية الوصول إليه.',
        'message_en' => 'Accommodation record not found or access denied.',
    ]);
    header('Location: ' . base_url('website/representative/accommodation/index.php'));
    exit;
}

$locale = I18n::getLocale();
$isRtl = I18n::isRtl();

$activeRepPage = 'accommodation';
$siteTitle = $isRtl ? 'تفاصيل السكن | بوابة ممثل الحملة' : 'Accommodation Details | Representative Portal';

$campName = $isRtl 
    ? ($housing['campaign_name_ar'] ?: $housing['campaign_name_en']) 
    : ($housing['campaign_name_en'] ?: $housing['campaign_name_ar']);

$locName = $isRtl ? ($housing['location_name_ar'] ?? '-') : ($housing['location_name_en'] ?? '-');

$status = $housing['submission_status'] ?? $housing['campaign_visibility'] ?? 'draft';
$badgeClass = match($status) {
    'published'         => 'status-published',
    'approved'          => 'status-published',
    'under_review'      => 'status-under-review',
    'submitted'         => 'status-submitted',
    'changes_requested' => 'status-changes-requested',
    'rejected'          => 'status-rejected',
    default             => 'status-draft',
};

$badgeLabel = match($status) {
    'published'         => ($isRtl ? 'منشورة' : 'Published'),
    'approved'          => ($isRtl ? 'معتمدة' : 'Approved'),
    'under_review'      => ($isRtl ? 'قيد المراجعة' : 'Under Review'),
    'submitted'         => ($isRtl ? 'مرسلة للمراجعة' : 'Submitted'),
    'changes_requested' => ($isRtl ? 'مطلوب تعديلها' : 'Changes Requested'),
    'rejected'          => ($isRtl ? 'مرفوضة' : 'Rejected'),
    default             => ($isRtl ? 'مسودة' : 'Draft'),
};

$typeLabel = match($housing['accommodation_type'] ?? 'hotel') {
    'hotel'             => ($isRtl ? 'فندق' : 'Hotel'),
    'building'          => ($isRtl ? 'عمارة سكنية' : 'Residential Building'),
    'tent_camp'         => ($isRtl ? 'مخيم مشاعر' : 'Camp Tent'),
    'hospitality_tower' => ($isRtl ? 'أبراج ضيافة' : 'Hospitality Tower'),
    default             => ($isRtl ? 'أخرى' : 'Other'),
};

$createdAt = !empty($housing['created_at']) ? date('Y-m-d H:i', strtotime($housing['created_at'])) : '-';
$updatedAt = !empty($housing['updated_at']) ? date('Y-m-d H:i', strtotime($housing['updated_at'])) : '-';

$isEditable = !empty($housing['is_editable']);

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <!-- Breadcrumb & Header -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/representative/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Home' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <a href="<?= base_url('website/representative/accommodation/index.php') ?>"><?= $isRtl ? 'السكن والإقامة' : 'Accommodation' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= e($housing['accommodation_name']) ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('building', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= e($housing['accommodation_name']) ?></h1>
                <span class="nav-badge-pill" style="margin-inline-start: 0.5rem; font-size: 0.8rem;">
                    <?= e($locName) ?>
                </span>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl 
                    ? 'عرض المواصفات التفصيلية لمقر الإقامة، وتجهيزات الغرف والمرافق المسجلة للحملة.' 
                    : 'View detailed accommodation specifications, room setups, and facilities recorded for this campaign.' ?>
            </p>
        </div>

        <div class="admin-header-actions">
            <?php if ($isEditable): ?>
                <a href="<?= base_url('website/representative/accommodation/edit.php?id=' . $housingId) ?>" class="admin-btn admin-btn-primary">
                    <?= icon('edit', 'icon-xs') ?>
                    <span><?= $isRtl ? 'تعديل السكن' : 'Edit Accommodation' ?></span>
                </a>
            <?php endif; ?>
            <a href="<?= base_url('website/representative/accommodation/index.php') ?>" class="admin-btn admin-btn-outline">
                <?= icon('arrow-left', 'icon-xs') ?>
                <span><?= $isRtl ? 'العودة للقائمة' : 'Back to Accommodation' ?></span>
            </a>
        </div>
    </header>

    <?php if (!$isEditable): ?>
        <!-- Lifecycle Notice: View-only -->
        <div style="background: var(--admin-bg-muted); border: 1px solid var(--admin-border-subtle); border-radius: var(--radius-md); padding: 1rem 1.25rem; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.75rem;">
            <div style="color: var(--admin-gold-dark); flex-shrink: 0;">
                <?= icon('shield-alert', 'icon-sm') ?>
            </div>
            <div style="font-size: 0.88rem; color: var(--admin-text-main);">
                <strong><?= $isRtl ? 'وضع العرض فقط:' : 'View-Only Mode:' ?> </strong>
                <?= $isRtl 
                    ? 'بيانات السكن هذه للقراءة فقط لأن الحملة المرتبطة بها ليست في حالة مسودة قابلة للتعديل.' 
                    : 'These accommodation details are view-only because the associated campaign is not in an editable draft state.' ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Two-column Layout -->
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem; align-items: start;">
        <!-- Left / Specifications Column -->
        <div style="display: flex; flex-direction: column; gap: 1.5rem;">
            <!-- 1. Basic Specifications Card -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <div class="card-title-wrap">
                        <div class="card-title-icon">
                            <?= icon('building', 'icon-sm') ?>
                        </div>
                        <h2 class="card-heading"><?= $isRtl ? 'بيانات مقر الإقامة والموقع' : 'Accommodation & Location Overview' ?></h2>
                    </div>
                </div>

                <div class="admin-card-body">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem;">
                        <div>
                            <span style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'اسم مقر الإقامة' : 'Accommodation Name' ?>
                            </span>
                            <span style="font-size: 0.95rem; font-weight: 700; color: var(--admin-text-title);">
                                <?= e($housing['accommodation_name']) ?>
                            </span>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'الموقع الجغرافي / المشعر' : 'Location' ?>
                            </span>
                            <span style="font-size: 0.95rem; font-weight: 600; color: var(--admin-text-title);">
                                <?= e($locName) ?>
                            </span>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'نوع مقر الإقامة' : 'Accommodation Type' ?>
                            </span>
                            <span style="font-size: 0.92rem; color: var(--admin-text-title);">
                                <?= e($typeLabel) ?>
                            </span>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'المسافة عن الحرم / الجمرات' : 'Distance from Relevant Site' ?>
                            </span>
                            <span style="font-size: 0.92rem; color: var(--admin-text-title);">
                                <?= e($housing['distance_from_relevant_site'] ?: ($isRtl ? 'غير متوفر' : 'Not available')) ?>
                            </span>
                        </div>

                        <div style="grid-column: 1 / -1;">
                            <span style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'العنوان التفصيلي' : 'Address / District' ?>
                            </span>
                            <span style="font-size: 0.92rem; color: var(--admin-text-title);">
                                <?= e($housing['address'] ?: ($isRtl ? 'غير متوفر' : 'Not available')) ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. Room & Facilities Card -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <div class="card-title-wrap">
                        <div class="card-title-icon">
                            <?= icon('layers', 'icon-sm') ?>
                        </div>
                        <h2 class="card-heading"><?= $isRtl ? 'تفاصيل الغرف والمرافق' : 'Rooms & Facilities' ?></h2>
                    </div>
                </div>

                <div class="admin-card-body">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem;">
                        <div>
                            <span style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'نوع الغرفة' : 'Room Type' ?>
                            </span>
                            <span style="font-size: 0.92rem; color: var(--admin-text-title);">
                                <?= e($housing['room_type'] ?: ($isRtl ? 'غير متوفر' : 'Not available')) ?>
                            </span>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'سعة الغرفة (النزلاء)' : 'Room Capacity' ?>
                            </span>
                            <span style="font-size: 0.92rem; font-variant-numeric: tabular-nums; color: var(--admin-text-title);">
                                <?= !empty($housing['room_capacity']) ? ((int)$housing['room_capacity'] . ($isRtl ? ' أفراد' : ' guests')) : ($isRtl ? 'غير متوفر' : 'Not available') ?>
                            </span>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'نوع دورة المياه' : 'Bathroom Type' ?>
                            </span>
                            <span style="font-size: 0.92rem; color: var(--admin-text-title);">
                                <?= e($housing['bathroom_type'] ?: ($isRtl ? 'غير متوفر' : 'Not available')) ?>
                            </span>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'عدد دورات المياه' : 'Bathroom Count' ?>
                            </span>
                            <span style="font-size: 0.92rem; font-variant-numeric: tabular-nums; color: var(--admin-text-title);">
                                <?= !empty($housing['bathroom_count']) ? (string)(int)$housing['bathroom_count'] : ($isRtl ? 'غير متوفر' : 'Not available') ?>
                            </span>
                        </div>

                        <div>
                            <span style="display: block; font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'نظام التكييف' : 'Air Conditioning' ?>
                            </span>
                            <span style="font-size: 0.92rem; color: var(--admin-text-title);">
                                <?= e($housing['air_conditioning'] ?: ($isRtl ? 'غير متوفر' : 'Not available')) ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. Accessibility & Notes Card -->
            <?php if (!empty($housing['accessibility_features']) || !empty($housing['notes_ar'])): ?>
                <div class="admin-card">
                    <div class="admin-card-header">
                        <div class="card-title-wrap">
                            <div class="card-title-icon">
                                <?= icon('file-text', 'icon-sm') ?>
                            </div>
                            <h2 class="card-heading"><?= $isRtl ? 'الملاحظات والخدمات الإضافية' : 'Accessibility & Notes' ?></h2>
                        </div>
                    </div>

                    <div class="admin-card-body">
                        <?php if (!empty($housing['accessibility_features'])): ?>
                            <div style="margin-bottom: 1.25rem;">
                                <strong style="display: block; font-size: 0.82rem; color: var(--admin-text-muted); margin-bottom: 0.35rem;">
                                    <?= $isRtl ? 'خدمات وتجهيزات ذوي الاحتياجات الخاصة:' : 'Accessibility & Special Needs Features:' ?>
                                </strong>
                                <p style="font-size: 0.92rem; color: var(--admin-text-title); margin: 0; line-height: 1.6;">
                                    <?= nl2br(e($housing['accessibility_features'])) ?>
                                </p>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($housing['notes_ar'])): ?>
                            <div>
                                <strong style="display: block; font-size: 0.82rem; color: var(--admin-text-muted); margin-bottom: 0.35rem;">
                                    <?= $isRtl ? 'ملاحظات إضافية حول السكن:' : 'Additional Notes:' ?>
                                </strong>
                                <p style="font-size: 0.92rem; color: var(--admin-text-title); margin: 0; line-height: 1.6;">
                                    <?= nl2br(e($housing['notes_ar'])) ?>
                                </p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Right / Linked Campaign Card -->
        <div style="display: flex; flex-direction: column; gap: 1.5rem;">
            <div class="admin-card" style="border-top: 3px solid var(--admin-emerald);">
                <div class="admin-card-header">
                    <h3 class="card-heading" style="font-size: 1.05rem;">
                        <?= $isRtl ? 'الحملة المرتبطة' : 'Linked Campaign' ?>
                    </h3>
                </div>

                <div class="admin-card-body">
                    <div style="margin-bottom: 1.25rem; padding-bottom: 1.25rem; border-bottom: 1px solid var(--admin-border-subtle);">
                        <strong style="display: block; font-size: 1rem; color: var(--admin-text-title); margin-bottom: 0.4rem;">
                            <?= e($campName) ?>
                        </strong>
                        <div style="display: flex; align-items: center; gap: 0.5rem; margin-top: 0.35rem;">
                            <span class="status-pill <?= $badgeClass ?>">
                                <?= e($badgeLabel) ?>
                            </span>
                            <span style="font-size: 0.8rem; color: var(--admin-text-muted);">
                                <?= $isRtl ? 'موسم ' . e((string)$housing['season_year']) : 'Season ' . e((string)$housing['season_year']) ?>
                            </span>
                        </div>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 0.75rem; font-size: 0.85rem; margin-bottom: 1.5rem;">
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--admin-text-muted);"><?= $isRtl ? 'تاريخ الإضافة:' : 'Created:' ?></span>
                            <span style="font-variant-numeric: tabular-nums;"><?= e($createdAt) ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--admin-text-muted);"><?= $isRtl ? 'آخر تعديل:' : 'Updated:' ?></span>
                            <span style="font-variant-numeric: tabular-nums;"><?= e($updatedAt) ?></span>
                        </div>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                        <?php if ($isEditable): ?>
                            <a href="<?= base_url('website/representative/accommodation/edit.php?id=' . $housingId) ?>" class="admin-btn admin-btn-primary" style="justify-content: center; height: 42px;">
                                <?= icon('edit', 'icon-xs') ?>
                                <span><?= $isRtl ? 'تعديل بيانات السكن' : 'Edit Accommodation' ?></span>
                            </a>
                        <?php endif; ?>
                        <a href="<?= base_url('website/representative/campaigns/edit.php?id=' . (int)$housing['real_campaign_id'] . '&step=accommodation') ?>" class="admin-btn admin-btn-outline" style="justify-content: center; height: 42px;">
                            <?= icon('campaigns', 'icon-xs') ?>
                            <span><?= $isRtl ? 'الانتقال لمعالج الحملة (خطوة 2)' : 'Go to Campaign Wizard (Step 2)' ?></span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once dirname(__DIR__) . '/includes/layout-end.php';
