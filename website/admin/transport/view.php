<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin Transportation Details View
 * Safe read-only details workspace for campaign transportation record provenance and verification inspection.
 */

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\Repositories\AdminTransportRepository;
use HajjPlatform\Services\AdminTransportService;

$activeAdminPage = 'transport';

$id = max(0, (int)($_GET['id'] ?? 0));
$transportService = new AdminTransportService();
$item = $id > 0 ? $transportService->getTransportById($id) : null;

$routeTitle = $item ? ($item['origin'] . ' → ' . $item['destination']) : '';
$siteTitle = $item 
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
                <span class="admin-breadcrumb-current"><?= $item ? e($routeTitle) : ($isRtl ? 'السجل غير موجود' : 'Not Found') ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('bus', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title">
                    <?= $item ? e($routeTitle) : ($isRtl ? 'سجل النقل غير موجود' : 'Record Not Found') ?>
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

    <?php if (!$item): ?>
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
            $campName = $isRtl ? ($item['campaign_name_ar'] ?: $item['campaign_name_en']) : ($item['campaign_name_en'] ?: $item['campaign_name_ar']);
            $compName = $isRtl ? ($item['company_name_ar'] ?: $item['company_name_en']) : ($item['company_name_en'] ?: $item['company_name_ar']);
            $modeName = $isRtl ? ($item['mode_name_ar'] ?: $item['mode_name_en']) : ($item['mode_name_en'] ?: $item['mode_name_ar']);
            
            $rtKey = $item['route_type'] ?? 'other';
            $rtTitle = $routeTypeLabels[$rtKey][$isRtl ? 'ar' : 'en'] ?? $rtKey;

            $verifKey = $item['verification_status'] ?? 'unverified';
            $verifMeta = $verificationLabels[$verifKey] ?? [
                'ar' => $verifKey, 
                'en' => ucfirst(str_replace('_', ' ', $verifKey)), 
                'class' => 'status-draft'
            ];
            
            $included = ((int)($item['included_in_price'] ?? 1) === 1)
                ? ($isRtl ? 'نعم (مشمول في السعر)' : 'Yes (Included in price)')
                : (!empty($item['extra_cost']) ? number_format((float)$item['extra_cost'], 2) . ' SAR' : ($isRtl ? 'برسوم إضافية' : 'Extra fee'));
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
                        <dd style="margin: 0; color: var(--admin-text-main); font-weight: 600;"><?= e($item['origin']) ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'الوجهة' : 'Destination' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main); font-weight: 600;"><?= e($item['destination']) ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'وسيلة النقل' : 'Mode' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= e($modeName ?: $na) ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'نوع المسار' : 'Route Type' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= e($rtTitle) ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'نوع المركبة' : 'Vehicle Type' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= e($item['vehicle_type'] ?: $na) ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'مزود الخدمة' : 'Provider' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= e($item['provider_name'] ?: $na) ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'جدول المواعيد' : 'Schedule' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= e($item['schedule_text'] ?: $na) ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'وقت المغادرة' : 'Departure Time' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= !empty($item['departure_time']) ? date('H:i', strtotime((string)$item['departure_time'])) : $na ?></dd>

                        <dt style="color: var(--admin-text-muted); font-weight: 600;"><?= $isRtl ? 'وقت الوصول' : 'Arrival Time' ?>:</dt>
                        <dd style="margin: 0; color: var(--admin-text-main);"><?= !empty($item['arrival_time']) ? date('H:i', strtotime((string)$item['arrival_time'])) : $na ?></dd>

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

                    <?php if (!empty($item['route_notes'])): ?>
                        <div style="margin-top: 1.25rem; padding-top: 1rem; border-top: 1px solid var(--admin-border-subtle);">
                            <span style="font-weight: 600; font-size: 0.85rem; color: var(--admin-text-muted); display: block; margin-bottom: 0.35rem;"><?= $isRtl ? 'ملاحظات المسار:' : 'Route Notes:' ?></span>
                            <p style="margin: 0; font-size: 0.88rem; color: var(--admin-text-main); line-height: 1.5;">
                                <?= e($item['route_notes']) ?>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    <?php endif; ?>
</div>

<?php require_once dirname(__DIR__) . '/includes/layout-end.php'; ?>
