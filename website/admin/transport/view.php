<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin Transportation Details View
 * Safe read-only details workspace for campaign transportation record provenance and verification inspection.
 */

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\Repositories\AdminTransportRepository;
use HajjPlatform\Services\AdminTransportService;
use HajjPlatform\Repositories\MediaRepository;

$activeAdminPage = 'transport';

$id = max(0, (int)($_GET['id'] ?? 0));
$transportService = new AdminTransportService();
$transport = $id > 0 ? $transportService->getTransportById($id) : null;
$item = $transport; // backward compatibility

// Resolve media assets attached to this transportation
$mediaRepo = new MediaRepository();
$attachedMedia = $transport ? $mediaRepo->getEntityMedia('campaign_transportation', (int)$transport['id']) : [];

$origin = $transport ? (!empty($transport['origin']) ? $transport['origin'] : ($isRtl ? 'نقطة الانطلاق غير محددة' : 'Origin unspecified')) : '';
$destination = $transport ? (!empty($transport['destination']) ? $transport['destination'] : ($isRtl ? 'الوجهة غير محددة' : 'Destination unspecified')) : '';
$routeTitle = $transport ? ($origin . ' → ' . $destination) : '';

$siteTitle = $transport 
    ? ($isRtl ? 'تفاصيل النقل: ' . e($routeTitle) . ' | لوحة تحكم حجك' : 'Transport Details: ' . e($routeTitle) . ' | Hajjk Admin')
    : ($isRtl ? 'السجل غير موجود | لوحة تحكم حجك' : 'Record Not Found | Hajjk Admin');

// Localized route type mapping
$routeTypeLabels = [
    'city_to_makkah'      => ['ar' => 'من المدينة إلى مكة', 'en' => 'City to Makkah'],
    'holy_sites_corridor' => ['ar' => 'مسار المشاعر المقدسة', 'en' => 'Holy Sites Corridor'],
    'internal_shuttle'    => ['ar' => 'نقل ترددي داخلي', 'en' => 'Internal Shuttle'],
    'other'               => ['ar' => 'مسار آخر', 'en' => 'Other Route'],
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
$item = $transport;
?>

<div class="admin-content-container">
    <!-- Header Bar: Breadcrumb + Action Navigation -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/admin/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Dashboard' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <a href="<?= base_url('website/admin/transport/index.php') ?>"><?= $isRtl ? 'النقل والتنقل' : 'Transportation' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $transport ? e($routeTitle) : ($isRtl ? 'السجل غير موجود' : 'Not Found') ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('bus', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title">
                    <?= $transport ? e($routeTitle) : ($isRtl ? 'سجل النقل غير موجود' : 'Record Not Found') ?>
                </h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl ? 'معاينة تفاصيل مسار النقل وبيانات الربط مع الحملة والتحقق المعتمد.' : 'Inspect transport specifications, campaign linkages, and factual verification records.' ?>
            </p>
        </div>

        <div class="admin-header-actions">
            <a href="<?= base_url('website/admin/transport/index.php') ?>" class="admin-btn admin-btn-outline">
                <?= icon($isRtl ? 'arrow-right' : 'arrow-left', 'icon-xs') ?>
                <span><?= $isRtl ? 'العودة للقائمة' : 'Back to List' ?></span>
            </a>
        </div>
    </header>

    <?php if (!$transport): ?>
        <section class="admin-card">
            <div class="admin-empty-state" style="padding: 3rem 1.5rem;">
                <div class="empty-icon-wrap">
                    <?= icon('alert-triangle', 'icon-md') ?>
                </div>
                <h3 class="empty-title"><?= $isRtl ? 'لم يتم العثور على سجل النقل المطلوب.' : 'The requested transportation record was not found.' ?></h3>
                <p class="empty-desc"><?= $isRtl ? 'قد يكون السجل قد تم حذفه أو أن المعرف غير صالح.' : 'The record may have been moved or the requested ID is invalid.' ?></p>
                <div style="margin-top: 1rem;">
                    <a href="<?= base_url('website/admin/transport/index.php') ?>" class="admin-btn admin-btn-emerald">
                        <?= icon($isRtl ? 'arrow-right' : 'arrow-left', 'icon-xs') ?>
                        <span><?= $isRtl ? 'العودة لقائمة النقل' : 'Return to Transportation' ?></span>
                    </a>
                </div>
            </div>
        </section>
    <?php else: ?>
        <?php
            $na = $isRtl ? 'غير متوفر' : 'Not available';
            $campName = $isRtl ? (($transport['campaign_name_ar'] ?? null) ?: ($transport['campaign_name_en'] ?? null)) : (($transport['campaign_name_en'] ?? null) ?: ($transport['campaign_name_ar'] ?? null));
            $compName = $isRtl ? (($transport['company_name_ar'] ?? null) ?: ($transport['company_name_en'] ?? null)) : (($transport['company_name_en'] ?? null) ?: ($transport['company_name_ar'] ?? null));
            $modeName = $isRtl ? (($transport['mode_name_ar'] ?? null) ?: ($transport['mode_name_en'] ?? null)) : (($transport['mode_name_en'] ?? null) ?: ($transport['mode_name_ar'] ?? null));
            
            $rtKey = $transport['route_type'] ?? 'other';
            $rtTitle = $routeTypeLabels[$rtKey][$isRtl ? 'ar' : 'en'] ?? $rtKey;

            $verifKey = $transport['verification_status'] ?? 'unverified';
            $verifMeta = $verificationLabels[$verifKey] ?? [
                'ar' => $verifKey, 
                'en' => ucfirst(str_replace('_', ' ', $verifKey)), 
                'class' => 'status-draft'
            ];
            
            $included = ((int)($transport['included_in_price'] ?? 1) === 1)
                ? ($isRtl ? 'نعم (مشمول في السعر)' : 'Yes (Included in price)')
                : (!empty($transport['extra_cost']) ? number_format((float)$transport['extra_cost'], 2) . ' SAR' : ($isRtl ? 'برسوم إضافية' : 'Extra fee'));
        ?>

        <!-- Primary Overview Cards Grid -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 1.25rem; margin-bottom: 1.5rem;">
            <!-- Card 1: Route Specifications -->
            <section class="admin-card">
                <div class="admin-card-header">
                    <div class="card-title-wrap">
                        <div class="card-title-icon">
                            <?= icon('bus', 'icon-sm') ?>
                        </div>
                        <h2 class="card-heading"><?= $isRtl ? 'بيانات المسار والوسيلة' : 'Route & Vehicle Details' ?></h2>
                    </div>
                    <span class="status-pill <?= e($verifMeta['class']) ?>">
                        <?= e($isRtl ? $verifMeta['ar'] : $verifMeta['en']) ?>
                    </span>
                </div>
                <div class="admin-card-body">
                    <dl style="display: grid; grid-template-columns: 140px 1fr; gap: 0.85rem; margin: 0; font-size: 0.88rem;">
                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'نقطة الانطلاق' : 'Origin' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main); font-weight: 600;"><?= e(($transport['origin'] ?? '') ?: $na) ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'الوجهة' : 'Destination' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main); font-weight: 600;"><?= e(($transport['destination'] ?? '') ?: $na) ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'وسيلة النقل' : 'Mode' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= e($modeName ?: $na) ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'نوع المسار' : 'Route Type' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= e($rtTitle) ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'نوع المركبة' : 'Vehicle Type' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= e(($transport['vehicle_type'] ?? '') ?: $na) ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'مزود الخدمة' : 'Provider' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= e(($transport['provider_name'] ?? '') ?: $na) ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'جدول المواعيد' : 'Schedule' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= e(($transport['schedule_text'] ?? '') ?: $na) ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'وقت المغادرة' : 'Departure Time' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= !empty($transport['departure_time']) ? date('H:i', strtotime((string)$transport['departure_time'])) : $na ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'وقت الوصول' : 'Arrival Time' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= !empty($transport['arrival_time']) ? date('H:i', strtotime((string)$transport['arrival_time'])) : $na ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'التكلفة' : 'Cost' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= e($included) ?></dd>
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
                        <dd style="margin: 0; color: var(--admin-text-main); font-family: monospace;"><?= e(($transport['campaign_permit_number'] ?? '') ?: $na) ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'تاريخ التوثيق' : 'Verified At' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= !empty($transport['verified_at']) ? date('Y-m-d H:i', strtotime((string)$transport['verified_at'])) : $na ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'ملاحظات التحقق' : 'Review Notes' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= e(($transport['verification_notes'] ?? '') ?: $na) ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'تاريخ الإضافة' : 'Created At' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-muted);"><?= !empty($transport['created_at']) ? date('Y-m-d H:i', strtotime((string)$transport['created_at'])) : $na ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'آخر تحديث' : 'Updated At' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-muted);"><?= !empty($transport['updated_at']) ? date('Y-m-d H:i', strtotime((string)$transport['updated_at'])) : $na ?></dd>
                    </dl>

                    <?php if (!empty($transport['route_notes'])): ?>
                        <div style="margin-top: 1.25rem; padding-top: 1rem; border-top: 1px solid var(--admin-border-subtle);">
                            <span style="font-weight: 600; font-size: 0.85rem; color: var(--admin-text-muted); display: block; margin-bottom: 0.35rem;"><?= $isRtl ? 'ملاحظات المسار:' : 'Route Notes:' ?></span>
                            <p style="margin: 0; font-size: 0.88rem; color: var(--admin-text-main); line-height: 1.5;">
                                <?= e($transport['route_notes']) ?>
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
                        <h2 class="card-heading"><?= $isRtl ? 'الوسائط والصور المرفقة بالنقل' : 'Attached Transportation Media & Photos' ?></h2>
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
