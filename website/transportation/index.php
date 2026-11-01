<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/bootstrap.php';
require_once dirname(__DIR__) . '/includes/icons.php';
require_once dirname(__DIR__) . '/includes/empty_state.php';

use HajjPlatform\Repositories\TransportationRepository;

$pageTitle = __('nav.transportation');
require_once dirname(__DIR__) . '/includes/header.php';

$transportRepo = new TransportationRepository();
$modeId = !empty($_GET['mode_id']) ? (int)$_GET['mode_id'] : null;
$modes = $transportRepo->getModes();

// Validate modeId against real modes
$activeMode = null;
if ($modeId !== null) {
    foreach ($modes as $m) {
        if ((int)$m['id'] === $modeId) {
            $activeMode = $m;
            break;
        }
    }
    if ($activeMode === null) {
        $modeId = null;
    }
}

// Two distinct logistical queries for the two required domains
$cityFilters = ['route_type' => 'city_to_makkah'];
if ($modeId !== null) {
    $cityFilters['transport_mode_id'] = $modeId;
}

$holySitesFilters = ['route_type' => 'holy_sites_corridor'];
if ($modeId !== null) {
    $holySitesFilters['transport_mode_id'] = $modeId;
}

$cityRoutes = $transportRepo->getAllPublished($cityFilters, 1, 50);
$holySitesRoutes = $transportRepo->getAllPublished($holySitesFilters, 1, 50);
?>

<div class="transportation-page-container container">
    <!-- Premium Transportation Discovery Area -->
    <div class="transport-discovery-console">
        <!-- Transport Mode Filter Chips -->
        <div class="transport-mode-tabs" role="tablist" aria-label="<?= $locale === 'ar' ? 'تصفية حسب وسيلة النقل' : 'Filter by transport mode' ?>">
            <a href="<?= base_url('website/transportation/index.php') ?>" 
               class="transport-mode-chip <?= empty($modeId) ? 'active' : '' ?>">
                <?= icon('bus', 'chip-icon') ?>
                <span><?= e(__('catalog.filter_all')) ?></span>
            </a>
            <?php foreach ($modes as $m): ?>
                <?php
                    $mCode = $m['code'] ?? '';
                    $mIcon = match($mCode) {
                        'train' => 'train',
                        'shuttle_bus' => 'bus',
                        'coach' => 'bus',
                        'other' => 'map-pin',
                        default => 'bus'
                    };
                ?>
                <a href="<?= base_url('website/transportation/index.php?mode_id=' . (int)$m['id']) ?>" 
                   class="transport-mode-chip <?= $modeId === (int)$m['id'] ? 'active' : '' ?>">
                    <?= icon($mIcon, 'chip-icon') ?>
                    <span><?= e($locale === 'ar' ? $m['name_ar'] : $m['name_en']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Controls Bar with Reset and Season indicator -->
        <div class="transport-controls-bar">
            <div>
                <?php if ($modeId !== null): ?>
                    <a href="<?= base_url('website/transportation/index.php') ?>" class="console-btn-reset">
                        <?= icon('refresh', 'icon-xs') ?>
                        <span><?= e(__('catalog.clear_filters')) ?></span>
                    </a>
                <?php endif; ?>
            </div>
            <div class="transport-season-pill">
                <?= icon('kaaba', 'icon-xs') ?>
                <span><?= e(__('season.badge', ['year' => $currentSeason])) ?></span>
            </div>
        </div>
    </div>

    <!-- DOMAIN A: From Departure City to Makkah -->
    <section class="transport-section">
        <div class="transport-section-header">
            <div class="transport-section-title-wrap">
                <span class="transport-section-tag">
                    <?= icon('bus', 'icon-xs') ?>
                    <span><?= $locale === 'ar' ? 'المسار الأول' : 'Corridor 1' ?></span>
                </span>
                <h2 class="transport-section-title">
                    <?= $locale === 'ar' ? 'من مدينة المغادرة إلى مكة المكرمة' : 'From Departure City to Makkah' ?>
                </h2>
                <p class="transport-section-desc">
                    <?= $locale === 'ar' ? 'مسارات النقل المباشر من مدن ومناطق الانطلاق إلى مكة المكرمة المرتبطة بالحملات المعتمدة.' : 'Direct travel corridors from domestic departure cities to Makkah linked to verified campaigns.' ?>
                </p>
            </div>
            <?php if (!empty($cityRoutes['items'])): ?>
                <span class="results-count-badge">
                    <?= icon('check', 'icon-xs') ?>
                    <span><?= $locale === 'ar' ? "المسارات المتوفرة: {$cityRoutes['pagination']['total_items']}" : "Available Routes: {$cityRoutes['pagination']['total_items']}" ?></span>
                </span>
            <?php endif; ?>
        </div>

        <?php if (!empty($cityRoutes['items'])): ?>
            <div class="transports-grid">
                <?php foreach ($cityRoutes['items'] as $item): ?>
                    <?php
                        $itemModeCode = $item['mode_code'] ?? '';
                        $cardModeIcon = match($itemModeCode) {
                            'train' => 'train',
                            'shuttle_bus', 'coach' => 'bus',
                            default => 'bus'
                        };
                        $companyName = $locale === 'ar' ? ($item['company_name_ar'] ?? '') : ($item['company_name_en'] ?? '');
                    ?>
                    <div class="card transport-card">
                        <div class="transport-card-header">
                            <div class="transport-header-top">
                                <span class="badge badge-emerald">
                                    <?= icon($cardModeIcon, 'icon-xs') ?>
                                    <span><?= e($locale === 'ar' ? $item['mode_name_ar'] : $item['mode_name_en']) ?></span>
                                </span>
                                <span class="transport-route-type-badge">
                                    <?= $locale === 'ar' ? 'مسار مدينة' : 'City Corridor' ?>
                                </span>
                            </div>

                            <div class="transport-route-flow">
                                <div class="route-point route-origin">
                                    <span class="route-dot"></span>
                                    <span class="route-city-name"><?= !empty($item['origin']) ? e($item['origin']) : e(__('common.not_available')) ?></span>
                                </div>
                                <div class="route-flow-line" aria-hidden="true">
                                    <?= icon($isRtl ? 'arrow-left' : 'arrow-right', 'route-arrow-icon') ?>
                                </div>
                                <div class="route-point route-dest">
                                    <span class="route-dot dest-dot"></span>
                                    <span class="route-city-name"><?= !empty($item['destination']) ? e($item['destination']) : e(__('common.not_available')) ?></span>
                                </div>
                            </div>

                            <div class="transport-card-campaign">
                                <span class="camp-title"><?= e($locale === 'ar' ? $item['campaign_name_ar'] : $item['campaign_name_en']) ?></span>
                                <?php if (!empty($companyName)): ?>
                                    <span class="comp-sep">•</span>
                                    <span class="comp-name"><?= e($companyName) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="transport-card-body">
                            <div class="transport-specs-grid">
                                <div class="spec-row">
                                    <span class="spec-label">
                                        <?= icon('bus', 'spec-icon') ?>
                                        <span><?= $locale === 'ar' ? 'الناقل' : 'Operator' ?></span>
                                    </span>
                                    <span class="spec-val"><?= !empty($item['provider_name']) ? e($item['provider_name']) : e(__('common.not_available')) ?></span>
                                </div>

                                <div class="spec-row">
                                    <span class="spec-label">
                                        <?= icon('document', 'spec-icon') ?>
                                        <span><?= $locale === 'ar' ? 'نوع المركبة' : 'Vehicle Type' ?></span>
                                    </span>
                                    <span class="spec-val"><?= !empty($item['vehicle_type']) ? e($item['vehicle_type']) : e(__('common.not_available')) ?></span>
                                </div>

                                <div class="spec-row">
                                    <span class="spec-label">
                                        <?= icon('clock', 'spec-icon') ?>
                                        <span><?= $locale === 'ar' ? 'الجدول الزمني' : 'Schedule' ?></span>
                                    </span>
                                    <span class="spec-val"><?= !empty($item['schedule_text']) ? e($item['schedule_text']) : e(__('common.not_available')) ?></span>
                                </div>

                                <?php if (!empty($item['departure_time']) || !empty($item['arrival_time'])): ?>
                                    <div class="spec-row">
                                        <span class="spec-label">
                                            <?= icon('clock', 'spec-icon') ?>
                                            <span><?= $locale === 'ar' ? 'التوقيت' : 'Timing' ?></span>
                                        </span>
                                        <span class="spec-val">
                                            <?= !empty($item['departure_time']) ? e((string)$item['departure_time']) : '' ?>
                                            <?= (!empty($item['departure_time']) && !empty($item['arrival_time'])) ? ' &rarr; ' : '' ?>
                                            <?= !empty($item['arrival_time']) ? e((string)$item['arrival_time']) : '' ?>
                                        </span>
                                    </div>
                                <?php endif; ?>

                                <div class="spec-row">
                                    <span class="spec-label">
                                        <?= icon('shield-check', 'spec-icon') ?>
                                        <span><?= $locale === 'ar' ? 'التكلفة' : 'Inclusion' ?></span>
                                    </span>
                                    <span class="spec-val">
                                        <?= !empty($item['included_in_price']) ? ($locale === 'ar' ? 'مشمول في الحملة' : 'Included in campaign') : ($locale === 'ar' ? 'تكلفة إضافية' : 'Extra cost') ?>
                                    </span>
                                </div>

                                <?php if (!empty($item['route_notes'])): ?>
                                    <div class="spec-row">
                                        <span class="spec-label">
                                            <?= icon('info', 'spec-icon') ?>
                                            <span><?= $locale === 'ar' ? 'ملاحظات' : 'Notes' ?></span>
                                        </span>
                                        <span class="spec-val"><?= e($item['route_notes']) ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="transport-card-footer">
                            <a href="<?= base_url('website/campaigns/details.php?id=' . (int)$item['campaign_id']) ?>" class="btn btn-outline btn-sm transport-cta-btn">
                                <span><?= $locale === 'ar' ? 'تفاصيل الحملة' : 'Campaign Details' ?></span>
                                <?= icon($isRtl ? 'arrow-left' : 'arrow-right', 'icon-xs') ?>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <?= renderEmptyState(
                $locale === 'ar' ? 'لا تتوفر مسارات نقل من مدن المغادرة إلى مكة المكرمة لهذا الموسم حتى الآن.' : 'No transportation routes from departure cities to Makkah are available for this season yet.',
                $locale === 'ar' ? 'سيتم عرض مسارات النقل المرتبطة بالحملات فور اكتمال جمع البيانات ومراجعتها للنشر.' : 'Transportation routes linked to campaigns will be displayed once data collection and publication review are completed.',
                null,
                null,
                'no_transport'
            ) ?>
        <?php endif; ?>
    </section>

    <!-- DOMAIN B: Transportation Between the Holy Sites -->
    <section class="transport-section">
        <div class="transport-section-header">
            <div class="transport-section-title-wrap">
                <span class="transport-section-tag">
                    <?= icon('kaaba', 'icon-xs') ?>
                    <span><?= $locale === 'ar' ? 'المسار الثاني' : 'Corridor 2' ?></span>
                </span>
                <h2 class="transport-section-title">
                    <?= $locale === 'ar' ? 'التنقل بين المشاعر المقدسة' : 'Transportation Between the Holy Sites' ?>
                </h2>
                <p class="transport-section-desc">
                    <?= $locale === 'ar' ? 'مسارات التفويج والربط الترددي بين المشاعر المقدسة: مكة المكرمة، منى، عرفات، ومزدلفة.' : 'Transit corridors and shuttle services between ritual sites: Makkah, Mina, Arafat, and Muzdalifah.' ?>
                </p>
            </div>
            <?php if (!empty($holySitesRoutes['items'])): ?>
                <span class="results-count-badge">
                    <?= icon('check', 'icon-xs') ?>
                    <span><?= $locale === 'ar' ? "المسارات المتوفرة: {$holySitesRoutes['pagination']['total_items']}" : "Available Routes: {$holySitesRoutes['pagination']['total_items']}" ?></span>
                </span>
            <?php endif; ?>
        </div>

        <?php if (!empty($holySitesRoutes['items'])): ?>
            <div class="transports-grid">
                <?php foreach ($holySitesRoutes['items'] as $item): ?>
                    <?php
                        $itemModeCode = $item['mode_code'] ?? '';
                        $cardModeIcon = match($itemModeCode) {
                            'train' => 'train',
                            'shuttle_bus', 'coach' => 'bus',
                            default => 'bus'
                        };
                        $companyName = $locale === 'ar' ? ($item['company_name_ar'] ?? '') : ($item['company_name_en'] ?? '');
                    ?>
                    <div class="card transport-card">
                        <div class="transport-card-header">
                            <div class="transport-header-top">
                                <span class="badge badge-emerald">
                                    <?= icon($cardModeIcon, 'icon-xs') ?>
                                    <span><?= e($locale === 'ar' ? $item['mode_name_ar'] : $item['mode_name_en']) ?></span>
                                </span>
                                <span class="transport-route-type-badge">
                                    <?= $locale === 'ar' ? 'مسار المشاعر' : 'Holy Sites Corridor' ?>
                                </span>
                            </div>

                            <div class="transport-route-flow">
                                <div class="route-point route-origin">
                                    <span class="route-dot"></span>
                                    <span class="route-city-name"><?= !empty($item['origin']) ? e($item['origin']) : e(__('common.not_available')) ?></span>
                                </div>
                                <div class="route-flow-line" aria-hidden="true">
                                    <?= icon($isRtl ? 'arrow-left' : 'arrow-right', 'route-arrow-icon') ?>
                                </div>
                                <div class="route-point route-dest">
                                    <span class="route-dot dest-dot"></span>
                                    <span class="route-city-name"><?= !empty($item['destination']) ? e($item['destination']) : e(__('common.not_available')) ?></span>
                                </div>
                            </div>

                            <div class="transport-card-campaign">
                                <span class="camp-title"><?= e($locale === 'ar' ? $item['campaign_name_ar'] : $item['campaign_name_en']) ?></span>
                                <?php if (!empty($companyName)): ?>
                                    <span class="comp-sep">•</span>
                                    <span class="comp-name"><?= e($companyName) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="transport-card-body">
                            <div class="transport-specs-grid">
                                <div class="spec-row">
                                    <span class="spec-label">
                                        <?= icon('bus', 'spec-icon') ?>
                                        <span><?= $locale === 'ar' ? 'الناقل' : 'Operator' ?></span>
                                    </span>
                                    <span class="spec-val"><?= !empty($item['provider_name']) ? e($item['provider_name']) : e(__('common.not_available')) ?></span>
                                </div>

                                <div class="spec-row">
                                    <span class="spec-label">
                                        <?= icon('document', 'spec-icon') ?>
                                        <span><?= $locale === 'ar' ? 'نوع المركبة' : 'Vehicle Type' ?></span>
                                    </span>
                                    <span class="spec-val"><?= !empty($item['vehicle_type']) ? e($item['vehicle_type']) : e(__('common.not_available')) ?></span>
                                </div>

                                <div class="spec-row">
                                    <span class="spec-label">
                                        <?= icon('clock', 'spec-icon') ?>
                                        <span><?= $locale === 'ar' ? 'الجدول الزمني' : 'Schedule' ?></span>
                                    </span>
                                    <span class="spec-val"><?= !empty($item['schedule_text']) ? e($item['schedule_text']) : e(__('common.not_available')) ?></span>
                                </div>

                                <?php if (!empty($item['departure_time']) || !empty($item['arrival_time'])): ?>
                                    <div class="spec-row">
                                        <span class="spec-label">
                                            <?= icon('clock', 'spec-icon') ?>
                                            <span><?= $locale === 'ar' ? 'التوقيت' : 'Timing' ?></span>
                                        </span>
                                        <span class="spec-val">
                                            <?= !empty($item['departure_time']) ? e((string)$item['departure_time']) : '' ?>
                                            <?= (!empty($item['departure_time']) && !empty($item['arrival_time'])) ? ' &rarr; ' : '' ?>
                                            <?= !empty($item['arrival_time']) ? e((string)$item['arrival_time']) : '' ?>
                                        </span>
                                    </div>
                                <?php endif; ?>

                                <div class="spec-row">
                                    <span class="spec-label">
                                        <?= icon('shield-check', 'spec-icon') ?>
                                        <span><?= $locale === 'ar' ? 'التكلفة' : 'Inclusion' ?></span>
                                    </span>
                                    <span class="spec-val">
                                        <?= !empty($item['included_in_price']) ? ($locale === 'ar' ? 'مشمول في الحملة' : 'Included in campaign') : ($locale === 'ar' ? 'تكلفة إضافية' : 'Extra cost') ?>
                                    </span>
                                </div>

                                <?php if (!empty($item['route_notes'])): ?>
                                    <div class="spec-row">
                                        <span class="spec-label">
                                            <?= icon('info', 'spec-icon') ?>
                                            <span><?= $locale === 'ar' ? 'ملاحظات' : 'Notes' ?></span>
                                        </span>
                                        <span class="spec-val"><?= e($item['route_notes']) ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="transport-card-footer">
                            <a href="<?= base_url('website/campaigns/details.php?id=' . (int)$item['campaign_id']) ?>" class="btn btn-outline btn-sm transport-cta-btn">
                                <span><?= $locale === 'ar' ? 'تفاصيل الحملة' : 'Campaign Details' ?></span>
                                <?= icon($isRtl ? 'arrow-left' : 'arrow-right', 'icon-xs') ?>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <?= renderEmptyState(
                $locale === 'ar' ? 'لا تتوفر مسارات تنقل بين المشاعر المقدسة منشورة لهذا الموسم حتى الآن.' : 'No transportation routes between holy sites are published for this season yet.',
                $locale === 'ar' ? 'يجري جمع ومراجعة بيانات التنقل بين المشاعر وستظهر فور اكتمال التحقق والمراجعة.' : 'Transit and transfer route details between holy sites are currently being reviewed and will be displayed once verified.',
                $locale === 'ar' ? 'استكشف الحملات' : 'Explore Campaigns',
                base_url('website/campaigns/index.php'),
                'no_transport'
            ) ?>
        <?php endif; ?>
    </section>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>