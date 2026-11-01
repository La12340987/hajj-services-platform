<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Campaign Representative: View Transportation Details
 * 
 * View-only inspection of representative-owned transportation records.
 * Accessible across all campaign lifecycle states (draft, submitted, under_review, approved, published).
 */

require_once dirname(__DIR__, 3) . '/backend/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/icons.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Lang\I18n;
use HajjPlatform\Repositories\RepresentativeTransportRepository;

$user = require_approved_representative();
$repUserId = (int)$user['id'];

$transportId = (int)($_GET['id'] ?? 0);
if ($transportId <= 0) {
    header('Location: ' . base_url('website/representative/transportation/index.php'));
    exit;
}

$transRepo = new RepresentativeTransportRepository();
$transport = $transRepo->getTransportByIdAndRep($transportId, $repUserId);

if (!$transport) {
    Session::set('trans_flash', [
        'type'       => 'error',
        'message_ar' => 'سجل النقل غير موجود أو لا تملك صلاحية الوصول إليه.',
        'message_en' => 'Transportation record not found or access denied.',
    ]);
    header('Location: ' . base_url('website/representative/transportation/index.php'));
    exit;
}

$locale = I18n::getLocale();
$isRtl = I18n::isRtl();

$activeRepPage = 'transportation';
$siteTitle = $isRtl ? 'تفاصيل خدمة النقل | بوابة ممثل الحملة' : 'Transportation Details | Representative Portal';

$campName = $isRtl 
    ? ($transport['campaign_name_ar'] ?: $transport['campaign_name_en']) 
    : ($transport['campaign_name_en'] ?: $transport['campaign_name_ar']);

$modeName = $isRtl ? ($transport['mode_name_ar'] ?? '-') : ($transport['mode_name_en'] ?? '-');

$status = $transport['submission_status'] ?? $transport['visibility_status'] ?? 'draft';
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

$routeTypeLabel = match($transport['route_type']) {
    'city_to_makkah'       => ($isRtl ? 'من مدينة الانطلاق إلى مكة المكرمة' : 'From Departure City to Makkah'),
    'holy_sites_corridor'  => ($isRtl ? 'بين المشاعر المقدسة' : 'Holy Sites Corridor'),
    'internal_shuttle'     => ($isRtl ? 'ترددي داخلي' : 'Internal Shuttle'),
    default                => ($isRtl ? 'مسار آخر' : 'Other Route'),
};

$createdAt = !empty($transport['created_at']) ? date('Y-m-d H:i', strtotime($transport['created_at'])) : '-';
$updatedAt = !empty($transport['updated_at']) ? date('Y-m-d H:i', strtotime($transport['updated_at'])) : '-';

$isEditable = !empty($transport['is_editable']);

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <!-- Breadcrumb & Header -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/representative/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Home' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <a href="<?= base_url('website/representative/transportation/index.php') ?>"><?= $isRtl ? 'النقل والتنقل' : 'Transportation' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= e($transport['origin']) ?> ← <?= e($transport['destination']) ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('bus', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= e($modeName) ?>: <?= e($transport['origin']) ?> ← <?= e($transport['destination']) ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl ? 'تفاصيل وبيانات مسار النقل المعتمد للحملة.' : 'Full specifications and route itinerary for campaign transportation.' ?>
            </p>
        </div>

        <div class="admin-header-actions">
            <?php if ($isEditable): ?>
                <a href="<?= base_url('website/representative/transportation/edit.php?id=' . $transportId) ?>" class="admin-btn admin-btn-primary">
                    <?= icon('edit-3', 'icon-xs') ?>
                    <span><?= $isRtl ? 'تعديل خدمة النقل' : 'Edit Transportation' ?></span>
                </a>
            <?php endif; ?>
            <a href="<?= base_url('website/representative/transportation/index.php') ?>" class="admin-btn admin-btn-outline">
                <?= icon('arrow-left', 'icon-xs') ?>
                <span><?= $isRtl ? 'العودة للقائمة' : 'Back to Transportation' ?></span>
            </a>
        </div>
    </header>

    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem; align-items: start;">
        <!-- Left / Main Column -->
        <div style="display: flex; flex-direction: column; gap: 1.5rem;">
            <!-- Card 1: Route & Waypoints -->
            <section class="admin-card" style="padding: 1.75rem;">
                <h2 style="font-size: 1.1rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 1.25rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--admin-border-subtle); display: flex; align-items: center; gap: 0.5rem;">
                    <?= icon('map-pin', 'icon-xs') ?>
                    <span><?= $isRtl ? 'تفاصيل المسار والانطلاق' : 'Route & Waypoint Details' ?></span>
                </h2>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
                    <div style="padding: 1.25rem; border-radius: var(--radius-md); background: var(--admin-bg-alt); border: 1px solid var(--admin-border-subtle);">
                        <div style="font-size: 0.8rem; font-weight: 700; color: var(--admin-text-muted); text-transform: uppercase; margin-bottom: 0.4rem;">
                            <?= $isRtl ? 'نقطة الانطلاق / المغادرة' : 'Origin / Departure' ?>
                        </div>
                        <div style="font-size: 1.15rem; font-weight: 800; color: var(--admin-text-title);">
                            <?= e($transport['origin']) ?>
                        </div>
                        <?php if (!empty($transport['departure_time'])): ?>
                            <div style="margin-top: 0.5rem; font-size: 0.88rem; color: var(--admin-text-muted); display: flex; align-items: center; gap: 0.35rem;">
                                <?= icon('clock', 'icon-xs') ?>
                                <span><?= $isRtl ? 'وقت التحرك:' : 'Departure:' ?> <?= e(substr($transport['departure_time'], 0, 5)) ?></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div style="padding: 1.25rem; border-radius: var(--radius-md); background: var(--admin-bg-alt); border: 1px solid var(--admin-border-subtle);">
                        <div style="font-size: 0.8rem; font-weight: 700; color: var(--admin-text-muted); text-transform: uppercase; margin-bottom: 0.4rem;">
                            <?= $isRtl ? 'وجهة الوصول' : 'Destination' ?>
                        </div>
                        <div style="font-size: 1.15rem; font-weight: 800; color: var(--admin-text-title);">
                            <?= e($transport['destination']) ?>
                        </div>
                        <?php if (!empty($transport['arrival_time'])): ?>
                            <div style="margin-top: 0.5rem; font-size: 0.88rem; color: var(--admin-text-muted); display: flex; align-items: center; gap: 0.35rem;">
                                <?= icon('clock', 'icon-xs') ?>
                                <span><?= $isRtl ? 'وقت الوصول:' : 'Arrival:' ?> <?= e(substr($transport['arrival_time'], 0, 5)) ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.25rem;">
                    <div>
                        <div style="font-size: 0.82rem; font-weight: 700; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                            <?= $isRtl ? 'تصنيف المسار' : 'Route Type' ?>
                        </div>
                        <span class="badge" style="background: rgba(16, 185, 129, 0.12); color: #047857; font-weight: 700; padding: 0.3rem 0.75rem; border-radius: 9999px; font-size: 0.85rem;">
                            <?= e($routeTypeLabel) ?>
                        </span>
                    </div>

                    <?php if (!empty($transport['schedule_text'])): ?>
                        <div>
                            <div style="font-size: 0.82rem; font-weight: 700; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                                <?= $isRtl ? 'جدول المواعيد' : 'Schedule Description' ?>
                            </div>
                            <div style="font-weight: 600; color: var(--admin-text-title); font-size: 0.92rem;">
                                <?= e($transport['schedule_text']) ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Card 2: Vehicle & Operator Details -->
            <section class="admin-card" style="padding: 1.75rem;">
                <h2 style="font-size: 1.1rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 1.25rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--admin-border-subtle); display: flex; align-items: center; gap: 0.5rem;">
                    <?= icon('bus', 'icon-xs') ?>
                    <span><?= $isRtl ? 'وسيلة النقل والمشغل' : 'Vehicle & Operator Details' ?></span>
                </h2>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem;">
                    <div>
                        <div style="font-size: 0.82rem; font-weight: 700; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                            <?= $isRtl ? 'وسيلة النقل' : 'Transport Mode' ?>
                        </div>
                        <div style="font-size: 1rem; font-weight: 800; color: var(--admin-text-title); display: flex; align-items: center; gap: 0.5rem;">
                            <?= icon('bus', 'icon-xs') ?>
                            <span><?= e($modeName) ?></span>
                        </div>
                    </div>

                    <div>
                        <div style="font-size: 0.82rem; font-weight: 700; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                            <?= $isRtl ? 'الناقل / الشركة المشغلة' : 'Provider / Operator' ?>
                        </div>
                        <div style="font-size: 1rem; font-weight: 700; color: var(--admin-text-title);">
                            <?= !empty($transport['provider_name']) ? e($transport['provider_name']) : ($isRtl ? 'غير محدد' : 'Unspecified') ?>
                        </div>
                    </div>

                    <div>
                        <div style="font-size: 0.82rem; font-weight: 700; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                            <?= $isRtl ? 'نوع وطراز المركبة' : 'Vehicle Type / Model' ?>
                        </div>
                        <div style="font-size: 1rem; font-weight: 700; color: var(--admin-text-title);">
                            <?= !empty($transport['vehicle_type']) ? e($transport['vehicle_type']) : ($isRtl ? 'غير محدد' : 'Unspecified') ?>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Card 3: Notes & Onboard Services -->
            <?php if (!empty($transport['route_notes'])): ?>
                <section class="admin-card" style="padding: 1.75rem;">
                    <h2 style="font-size: 1.1rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 1rem; display: flex; align-items: center; gap: 0.5rem;">
                        <?= icon('file-text', 'icon-xs') ?>
                        <span><?= $isRtl ? 'ملاحظات وتفاصيل إضافية' : 'Additional Route Notes' ?></span>
                    </h2>
                    <div style="font-size: 0.95rem; line-height: 1.7; color: var(--admin-text-main); white-space: pre-line; background: var(--admin-bg-alt); padding: 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--admin-border-subtle);">
                        <?= e($transport['route_notes']) ?>
                    </div>
                </section>
            <?php endif; ?>
        </div>

        <!-- Right / Sidebar Column -->
        <div style="display: flex; flex-direction: column; gap: 1.5rem;">
            <!-- Linked Campaign Card -->
            <section class="admin-card" style="padding: 1.5rem;">
                <h3 style="font-size: 1rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 1rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--admin-border-subtle); display: flex; align-items: center; gap: 0.5rem;">
                    <?= icon('campaigns', 'icon-xs') ?>
                    <span><?= $isRtl ? 'الحملة المرتبطة' : 'Linked Campaign' ?></span>
                </h3>

                <div style="margin-bottom: 1rem;">
                    <div style="font-size: 0.8rem; font-weight: 700; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                        <?= $isRtl ? 'اسم الحملة' : 'Campaign Name' ?>
                    </div>
                    <div style="font-size: 1.05rem; font-weight: 800; color: var(--admin-text-title);">
                        <?= e($campName) ?>
                    </div>
                    <div style="font-size: 0.85rem; color: var(--admin-text-muted); margin-top: 0.2rem;">
                        <?= $isRtl ? 'موسم حج:' : 'Season:' ?> <?= e((string)$transport['season_year']) ?>
                    </div>
                </div>

                <div style="margin-bottom: 1rem;">
                    <div style="font-size: 0.8rem; font-weight: 700; color: var(--admin-text-muted); margin-bottom: 0.25rem;">
                        <?= $isRtl ? 'حالة الحملة' : 'Campaign Status' ?>
                    </div>
                    <span class="status-badge <?= $badgeClass ?>">
                        <?= $badgeLabel ?>
                    </span>
                </div>

                <div style="padding-top: 0.75rem; border-top: 1px solid var(--admin-border-subtle);">
                    <a href="<?= base_url('website/representative/campaigns/index.php') ?>" class="admin-btn admin-btn-outline" style="width: 100%; justify-content: center; font-size: 0.85rem;">
                        <?= icon('external-link', 'icon-xs') ?>
                        <span><?= $isRtl ? 'عرض ملف الحملة' : 'View Campaign' ?></span>
                    </a>
                </div>
            </section>

            <!-- Pricing & Inclusions Card -->
            <section class="admin-card" style="padding: 1.5rem;">
                <h3 style="font-size: 1rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 1rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--admin-border-subtle); display: flex; align-items: center; gap: 0.5rem;">
                    <?= icon('tag', 'icon-xs') ?>
                    <span><?= $isRtl ? 'التكلفة والشمول' : 'Pricing & Inclusion' ?></span>
                </h3>

                <div style="margin-bottom: 1rem;">
                    <div style="font-size: 0.8rem; font-weight: 700; color: var(--admin-text-muted); margin-bottom: 0.4rem;">
                        <?= $isRtl ? 'الشمول في الباقة' : 'Package Inclusion' ?>
                    </div>
                    <?php if (!empty($transport['included_in_price'])): ?>
                        <span class="badge" style="background: rgba(16, 185, 129, 0.12); color: #047857; font-weight: 700; padding: 0.35rem 0.75rem; border-radius: 9999px; font-size: 0.85rem; display: inline-flex; align-items: center; gap: 0.35rem;">
                            <?= icon('check', 'icon-xs') ?>
                            <span><?= $isRtl ? 'مشمول في سعر الباقة' : 'Included in Package' ?></span>
                        </span>
                    <?php else: ?>
                        <span class="badge" style="background: rgba(245, 158, 11, 0.12); color: #b45309; font-weight: 700; padding: 0.35rem 0.75rem; border-radius: 9999px; font-size: 0.85rem; display: inline-flex; align-items: center; gap: 0.35rem;">
                            <?= icon('tag', 'icon-xs') ?>
                            <span><?= $isRtl ? 'تكلفة إضافية اختيارية' : 'Optional Extra Cost' ?></span>
                        </span>
                        <?php if ($transport['extra_cost'] !== null): ?>
                            <div style="font-size: 1.25rem; font-weight: 800; color: var(--admin-text-title); margin-top: 0.5rem;">
                                <?= number_format((float)$transport['extra_cost'], 2) ?> <span style="font-size: 0.85rem; font-weight: 600; color: var(--admin-text-muted);"><?= $isRtl ? 'ر.س' : 'SAR' ?></span>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Metadata Card -->
            <section class="admin-card" style="padding: 1.5rem;">
                <h3 style="font-size: 1rem; font-weight: 800; color: var(--admin-text-title); margin: 0 0 1rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--admin-border-subtle); display: flex; align-items: center; gap: 0.5rem;">
                    <?= icon('info', 'icon-xs') ?>
                    <span><?= $isRtl ? 'بيانات السجل' : 'Record Metadata' ?></span>
                </h3>

                <div style="display: flex; flex-direction: column; gap: 0.75rem; font-size: 0.85rem;">
                    <div style="display: flex; justify-content: space-between; color: var(--admin-text-muted);">
                        <span><?= $isRtl ? 'تاريخ الإنشاء:' : 'Created At:' ?></span>
                        <span style="font-weight: 600; color: var(--admin-text-main);"><?= e($createdAt) ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; color: var(--admin-text-muted);">
                        <span><?= $isRtl ? 'آخر تحديث:' : 'Updated At:' ?></span>
                        <span style="font-weight: 600; color: var(--admin-text-main);"><?= e($updatedAt) ?></span>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>

<?php
require_once dirname(__DIR__) . '/includes/layout-end.php';
