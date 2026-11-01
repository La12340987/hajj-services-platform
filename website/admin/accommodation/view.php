<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin Accommodation Details View
 * Safe read-only details workspace for campaign housing record provenance and verification inspection.
 */

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\Repositories\AdminAccommodationRepository;
use HajjPlatform\Services\AdminAccommodationService;

$activeAdminPage = 'accommodation';

$id = max(0, (int)($_GET['id'] ?? 0));
$accommodationService = new AdminAccommodationService();
$item = $id > 0 ? $accommodationService->getAccommodationById($id) : null;

$siteTitle = $item 
    ? ($isRtl ? 'تفاصيل السكن: ' . e($item['accommodation_name']) . ' | لوحة تحكم حجك' : 'Accommodation Details: ' . e($item['accommodation_name']) . ' | Hajjk Admin')
    : ($isRtl ? 'السجل غير موجود | لوحة تحكم حجك' : 'Record Not Found | Hajjk Admin');

// Localized accommodation type mapping
$typeLabels = [
    'hotel'             => ['ar' => 'فندق', 'en' => 'Hotel'],
    'building'          => ['ar' => 'عمارة سكنية', 'en' => 'Building'],
    'tent_camp'         => ['ar' => 'مخيم', 'en' => 'Tent Camp'],
    'hospitality_tower' => ['ar' => 'أبراج ضيافة', 'en' => 'Hospitality Tower'],
    'other'             => ['ar' => 'أخرى', 'en' => 'Other'],
];

// Localized verification status mapping
$verificationLabels = [
    'verified'    => ['ar' => 'موثق', 'en' => 'Verified', 'class' => 'status-published'],
    'submitted'   => ['ar' => 'قيد المراجعة', 'en' => 'Under Review', 'class' => 'status-submitted'],
    'unverified'  => ['ar' => 'غير موثق', 'en' => 'Unverified', 'class' => 'status-draft'],
    'conflicting' => ['ar' => 'محل تعارض', 'en' => 'Conflicting', 'class' => 'status-disputed'],
    'expired'     => ['ar' => 'منتهي الصلاحية', 'en' => 'Expired', 'class' => 'status-archived'],
    'rejected'    => ['ar' => 'مرفوض', 'en' => 'Rejected', 'class' => 'status-rejected'],
];

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <!-- Header Bar: Breadcrumb + Action Navigation -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/admin/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Dashboard' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <a href="<?= base_url('website/admin/accommodation/index.php') ?>"><?= $isRtl ? 'السكن والإقامة' : 'Accommodation' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $item ? e($item['accommodation_name']) : ($isRtl ? 'السجل غير موجود' : 'Not Found') ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('building', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title">
                    <?= $item ? e($item['accommodation_name']) : ($isRtl ? 'سجل السكن غير موجود' : 'Record Not Found') ?>
                </h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl ? 'معاينة تفاصيل المنشأة وبيانات الربط مع الحملة والتحقق المعتمد.' : 'Inspect accommodation specifications, campaign linkages, and factual verification records.' ?>
            </p>
        </div>

        <div class="admin-header-actions">
            <a href="<?= base_url('website/admin/accommodation/index.php') ?>" class="admin-btn admin-btn-outline">
                <?= icon($isRtl ? 'arrow-right' : 'arrow-left', 'icon-xs') ?>
                <span><?= $isRtl ? 'العودة للقائمة' : 'Back to List' ?></span>
            </a>
        </div>
    </header>

    <?php if (!$item): ?>
        <section class="admin-card">
            <div class="admin-empty-state" style="padding: 3rem 1.5rem;">
                <div class="empty-icon-wrap">
                    <?= icon('alert-triangle', 'icon-md') ?>
                </div>
                <h3 class="empty-title"><?= $isRtl ? 'لم يتم العثور على سجل السكن المطلوب.' : 'The requested accommodation record was not found.' ?></h3>
                <p class="empty-desc"><?= $isRtl ? 'قد يكون السجل قد تم حذفه أو أن المعرف غير صالح.' : 'The record may have been moved or the requested ID is invalid.' ?></p>
                <div style="margin-top: 1rem;">
                    <a href="<?= base_url('website/admin/accommodation/index.php') ?>" class="admin-btn admin-btn-emerald">
                        <?= icon($isRtl ? 'arrow-right' : 'arrow-left', 'icon-xs') ?>
                        <span><?= $isRtl ? 'العودة لقائمة السكن' : 'Return to Accommodation' ?></span>
                    </a>
                </div>
            </div>
        </section>
    <?php else: ?>
        <?php
            $na = $isRtl ? 'غير متوفر' : 'Not available';
            $campName = $isRtl ? ($item['campaign_name_ar'] ?: $item['campaign_name_en']) : ($item['campaign_name_en'] ?: $item['campaign_name_ar']);
            $compName = $isRtl ? ($item['company_name_ar'] ?: $item['company_name_en']) : ($item['company_name_en'] ?: $item['company_name_ar']);
            $locName = $isRtl ? ($item['location_name_ar'] ?: $item['location_name_en']) : ($item['location_name_en'] ?: $item['location_name_ar']);
            
            $typeKey = $item['accommodation_type'] ?? 'other';
            $typeTitle = $typeLabels[$typeKey][$isRtl ? 'ar' : 'en'] ?? $typeKey;
            
            $verifKey = $item['verification_status'] ?? 'unverified';
            $verifMeta = $verificationLabels[$verifKey] ?? [
                'ar' => $verifKey, 
                'en' => ucfirst(str_replace('_', ' ', $verifKey)), 
                'class' => 'status-draft'
            ];
        ?>

        <!-- Primary Overview Cards Grid -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 1.25rem; margin-bottom: 1.5rem;">
            <!-- Card 1: Core Specifications -->
            <section class="admin-card">
                <div class="admin-card-header">
                    <div class="card-title-wrap">
                        <div class="card-title-icon">
                            <?= icon('building', 'icon-sm') ?>
                        </div>
                        <h2 class="card-heading"><?= $isRtl ? 'بيانات المنشأة' : 'Facility Specifications' ?></h2>
                    </div>
                    <span class="status-pill <?= e($verifMeta['class']) ?>">
                        <?= e($isRtl ? $verifMeta['ar'] : $verifMeta['en']) ?>
                    </span>
                </div>
                <div class="admin-card-body">
                    <dl style="display: grid; grid-template-columns: 140px 1fr; gap: 0.85rem; margin: 0; font-size: 0.88rem;">
                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'نوع السكن' : 'Type' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main); font-weight: 600;"><?= e($typeTitle) ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'الموقع الجغرافي' : 'Location' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= e($locName ?: $na) ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'العنوان' : 'Address' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= e($item['address'] ?: $na) ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'المسافة' : 'Distance' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= e($item['distance_from_relevant_site'] ?: $na) ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'نوع الغرفة' : 'Room Type' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= e($item['room_type'] ?: $na) ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'سعة الغرفة' : 'Capacity' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= !empty($item['room_capacity']) ? number_format((int)$item['room_capacity']) . ($isRtl ? ' أسرة' : ' beds') : $na ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'دورات المياه' : 'Bathrooms' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= !empty($item['bathroom_count']) ? number_format((int)$item['bathroom_count']) . ($item['bathroom_type'] ? ' (' . e($item['bathroom_type']) . ')' : '') : (!empty($item['bathroom_type']) ? e($item['bathroom_type']) : $na) ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'التكييف' : 'A/C' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= e($item['air_conditioning'] ?: $na) ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'إمكانية الوصول' : 'Accessibility' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= e($item['accessibility_features'] ?: $na) ?></dd>
                    </dl>
                </div>
            </section>

            <!-- Card 2: Campaign & Provenance -->
            <section class="admin-card">
                <div class="admin-card-header">
                    <div class="card-title-wrap">
                        <div class="card-title-icon">
                            <?= icon('campaigns', 'icon-sm') ?>
                        </div>
                        <h2 class="card-heading"><?= $isRtl ? 'الارتباط بالحملة والمصدر' : 'Campaign & Source Provenance' ?></h2>
                    </div>
                </div>
                <div class="admin-card-body">
                    <dl style="display: grid; grid-template-columns: 140px 1fr; gap: 0.85rem; margin: 0; font-size: 0.88rem;">
                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'الحملة' : 'Campaign' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main); font-weight: 600;"><?= e($campName ?: $na) ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'الشركة المنظمة' : 'Company' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= e($compName ?: $na) ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'رقم التصريح' : 'Permit #' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main); font-family: monospace;"><?= e($item['campaign_permit_number'] ?: $na) ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'تاريخ التوثيق' : 'Verified At' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= !empty($item['verified_at']) ? date('Y-m-d H:i', strtotime((string)$item['verified_at'])) : $na ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'ملاحظات التحقق' : 'Review Notes' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= e($item['verification_notes'] ?: $na) ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'تاريخ الإضافة' : 'Created At' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-muted);"><?= !empty($item['created_at']) ? date('Y-m-d H:i', strtotime((string)$item['created_at'])) : $na ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'آخر تحديث' : 'Updated At' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-muted);"><?= !empty($item['updated_at']) ? date('Y-m-d H:i', strtotime((string)$item['updated_at'])) : $na ?></dd>
                    </dl>

                    <?php if (!empty($item['notes_ar']) || !empty($item['notes_en'])): ?>
                        <div style="margin-top: 1.25rem; padding-top: 1rem; border-top: 1px solid var(--admin-border-subtle);">
                            <span style="font-weight: 600; font-size: 0.85rem; color: var(--admin-text-muted); display: block; margin-bottom: 0.35rem;"><?= $isRtl ? 'ملاحظات تشغيلية:' : 'Operational Notes:' ?></span>
                            <p style="margin: 0; font-size: 0.88rem; color: var(--admin-text-main); line-height: 1.5;">
                                <?= e($isRtl ? ($item['notes_ar'] ?: $item['notes_en']) : ($item['notes_en'] ?: $item['notes_ar'])) ?>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    <?php endif; ?>
</div>

<?php require_once dirname(__DIR__) . '/includes/layout-end.php'; ?>
