<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin Accommodation Details View
 * Safe read-only details workspace for campaign housing record provenance and verification inspection.
 */

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\Repositories\AdminAccommodationRepository;
use HajjPlatform\Services\AdminAccommodationService;
use HajjPlatform\Repositories\MediaRepository;

$activeAdminPage = 'accommodation';

$id = max(0, (int)($_GET['id'] ?? 0));
$accommodationService = new AdminAccommodationService();
$accommodation = $id > 0 ? $accommodationService->getAccommodationById($id) : null;
$item = $accommodation; // backward compatibility

// Resolve media assets attached to this accommodation
$mediaRepo = new MediaRepository();
$attachedMedia = $accommodation ? $mediaRepo->getEntityMedia('campaign_housing', (int)$accommodation['id']) : [];

$accomName = $accommodation ? (!empty($accommodation['accommodation_name']) ? $accommodation['accommodation_name'] : ($isRtl ? 'سكن غير مسمى' : 'Unnamed Accommodation')) : null;

$siteTitle = $accommodation 
    ? ($isRtl ? 'تفاصيل السكن: ' . e($accomName) . ' | لوحة تحكم حجك' : 'Accommodation Details: ' . e($accomName) . ' | Hajjk Admin')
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

// Guarantee view variables remain intact after layout inclusion
$item = $accommodation;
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
                <span class="admin-breadcrumb-current"><?= $accommodation ? e($accomName) : ($isRtl ? 'السجل غير موجود' : 'Not Found') ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('building', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title">
                    <?= $accommodation ? e($accomName) : ($isRtl ? 'سجل السكن غير موجود' : 'Record Not Found') ?>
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

    <?php if (!$accommodation): ?>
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
            $campName = $isRtl ? (($accommodation['campaign_name_ar'] ?? null) ?: ($accommodation['campaign_name_en'] ?? null)) : (($accommodation['campaign_name_en'] ?? null) ?: ($accommodation['campaign_name_ar'] ?? null));
            $compName = $isRtl ? (($accommodation['company_name_ar'] ?? null) ?: ($accommodation['company_name_en'] ?? null)) : (($accommodation['company_name_en'] ?? null) ?: ($accommodation['company_name_ar'] ?? null));
            $locName = $isRtl ? (($accommodation['location_name_ar'] ?? null) ?: ($accommodation['location_name_en'] ?? null)) : (($accommodation['location_name_en'] ?? null) ?: ($accommodation['location_name_ar'] ?? null));
            
            $typeKey = $accommodation['accommodation_type'] ?? 'other';
            $typeTitle = $typeLabels[$typeKey][$isRtl ? 'ar' : 'en'] ?? $typeKey;
            
            $verifKey = $accommodation['verification_status'] ?? 'unverified';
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
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= e(($accommodation['address'] ?? '') ?: $na) ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'المسافة' : 'Distance' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= e(($accommodation['distance_from_relevant_site'] ?? '') ?: $na) ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'نوع الغرفة' : 'Room Type' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= e(($accommodation['room_type'] ?? '') ?: $na) ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'سعة الغرفة' : 'Capacity' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= !empty($accommodation['room_capacity']) ? number_format((int)$accommodation['room_capacity']) . ($isRtl ? ' أسرة' : ' beds') : $na ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'دورات المياه' : 'Bathrooms' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= !empty($accommodation['bathroom_count']) ? number_format((int)$accommodation['bathroom_count']) . (!empty($accommodation['bathroom_type']) ? ' (' . e($accommodation['bathroom_type']) . ')' : '') : (!empty($accommodation['bathroom_type']) ? e($accommodation['bathroom_type']) : $na) ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'التكييف' : 'A/C' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= e(($accommodation['air_conditioning'] ?? '') ?: $na) ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'إمكانية الوصول' : 'Accessibility' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= e(($accommodation['accessibility_features'] ?? '') ?: $na) ?></dd>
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
                        <dd style="margin: 0; color: var(--admin-text-main); font-family: monospace;"><?= e(($accommodation['campaign_permit_number'] ?? '') ?: $na) ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'تاريخ التوثيق' : 'Verified At' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= !empty($accommodation['verified_at']) ? date('Y-m-d H:i', strtotime((string)$accommodation['verified_at'])) : $na ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'ملاحظات التحقق' : 'Review Notes' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= e(($accommodation['verification_notes'] ?? '') ?: $na) ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'تاريخ الإضافة' : 'Created At' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-muted);"><?= !empty($accommodation['created_at']) ? date('Y-m-d H:i', strtotime((string)$accommodation['created_at'])) : $na ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'آخر تحديث' : 'Updated At' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-muted);"><?= !empty($accommodation['updated_at']) ? date('Y-m-d H:i', strtotime((string)$accommodation['updated_at'])) : $na ?></dd>
                    </dl>

                    <?php if (!empty($accommodation['notes_ar']) || !empty($accommodation['notes_en'])): ?>
                        <div style="margin-top: 1.25rem; padding-top: 1rem; border-top: 1px solid var(--admin-border-subtle);">
                            <span style="font-weight: 600; font-size: 0.85rem; color: var(--admin-text-muted); display: block; margin-bottom: 0.35rem;"><?= $isRtl ? 'ملاحظات تشغيلية:' : 'Operational Notes:' ?></span>
                            <p style="margin: 0; font-size: 0.88rem; color: var(--admin-text-main); line-height: 1.5;">
                                <?= e($isRtl ? (($accommodation['notes_ar'] ?? '') ?: ($accommodation['notes_en'] ?? '')) : (($accommodation['notes_en'] ?? '') ?: ($accommodation['notes_ar'] ?? ''))) ?>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>

        <!-- Attached Media Section -->
        <?php if (!empty($attachedMedia)): ?>
            <section class="admin-card" style="margin-bottom: 1.5rem;">
                <div class="admin-card-header">
                    <div class="card-title-wrap">
                        <div class="card-title-icon">
                            <?= icon('camera', 'icon-sm') ?>
                        </div>
                        <h2 class="card-heading"><?= $isRtl ? 'الوسائط والصور المرفقة بالسكن' : 'Attached Accommodation Media & Photos' ?></h2>
                    </div>
                    <span class="status-pill status-published"><?= count($attachedMedia) ?> <?= $isRtl ? 'صور' : 'photos' ?></span>
                </div>
                <div class="admin-card-body">
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 1rem;">
                        <?php foreach ($attachedMedia as $mediaItem): ?>
                            <div style="border: 1px solid var(--admin-border-subtle); border-radius: 8px; overflow: hidden; background: var(--admin-card-bg);">
                                <a href="<?= base_url($mediaItem['file_path']) ?>" target="_blank" rel="noopener noreferrer" style="display: block; aspect-ratio: 4/3; overflow: hidden; background: #0f172a;">
                                    <img src="<?= base_url($mediaItem['file_path']) ?>" alt="<?= e($isRtl ? (($mediaItem['alt_ar'] ?? '') ?: ($mediaItem['alt_en'] ?? '')) : (($mediaItem['alt_en'] ?? '') ?: ($mediaItem['alt_ar'] ?? ''))) ?>" style="width: 100%; height: 100%; object-fit: cover; display: block;" loading="lazy">
                                </a>
                                <div style="padding: 0.65rem 0.75rem; font-size: 0.82rem;">
                                    <div style="font-weight: 600; color: var(--admin-text-main); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                        <?= e($isRtl ? (($mediaItem['alt_ar'] ?? '') ?: ($mediaItem['alt_en'] ?? '') ?: $mediaItem['original_name']) : (($mediaItem['alt_en'] ?? '') ?: ($mediaItem['alt_ar'] ?? '') ?: $mediaItem['original_name'])) ?>
                                    </div>
                                    <div style="color: var(--admin-text-muted); font-size: 0.75rem; margin-top: 0.25rem;">
                                        <?= !empty($mediaItem['width']) ? "{$mediaItem['width']}×{$mediaItem['height']}" : '' ?>
                                        <?= !empty($mediaItem['file_size']) ? ' • ' . round($mediaItem['file_size'] / 1024) . ' KB' : '' ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
        <?php endif; ?>

    <?php endif; ?>
</div>

<?php require_once dirname(__DIR__) . '/includes/layout-end.php'; ?>
