<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/bootstrap.php';
require_once dirname(__DIR__) . '/includes/icons.php';
require_once dirname(__DIR__) . '/includes/empty_state.php';

use HajjPlatform\Repositories\HousingRepository;

$pageTitle = __('nav.accommodation');
require_once dirname(__DIR__) . '/includes/header.php';

$housingRepo = new HousingRepository();
$locationId = !empty($_GET['location_id']) ? (int)$_GET['location_id'] : null;
$type = !empty($_GET['type']) ? trim($_GET['type']) : null;
$page = max(1, (int)($_GET['page'] ?? 1));

// Supported accommodation types matching the database enum
$validTypes = ['hotel', 'building', 'tent_camp', 'hospitality_tower', 'other'];
if ($type !== null && !in_array($type, $validTypes, true)) {
    $type = null;
}

$hasFiltersApplied = ($locationId !== null || $type !== null);

$locations = $housingRepo->getLocations();

$filterCriteria = [];
if ($locationId !== null) {
    $filterCriteria['housing_location_id'] = $locationId;
}
if ($type !== null) {
    $filterCriteria['accommodation_type'] = $type;
}

$result = $housingRepo->getAllPublished($filterCriteria, $page, 12);
$items = $result['items'];
$pagination = $result['pagination'];

// Determine active location name if selected
$selectedLocationName = '';
if ($locationId !== null) {
    foreach ($locations as $loc) {
        if ((int)$loc['id'] === $locationId) {
            $selectedLocationName = $locale === 'ar' ? $loc['name_ar'] : $loc['name_en'];
            break;
        }
    }
}

// Accommodation type labels
$typeLabels = [
    'hotel' => $locale === 'ar' ? 'فندق' : 'Hotel',
    'tent_camp' => $locale === 'ar' ? 'مخيم' : 'Tent Camp',
    'hospitality_tower' => $locale === 'ar' ? 'أبراج ضيافة' : 'Hospitality Tower',
    'building' => $locale === 'ar' ? 'مبنى سكني' : 'Building',
    'other' => $locale === 'ar' ? 'أخرى' : 'Other',
];
?>

<div class="accommodation-page-container container">
    <!-- Premium Accommodation Discovery Area -->
    <div class="accommodation-discovery-console">
        <!-- Primary Location Tabs / Chips -->
        <div class="accommodation-location-tabs" role="tablist" aria-label="<?= $locale === 'ar' ? 'تصفية حسب الموقع' : 'Filter by location' ?>">
            <a href="<?= base_url('website/accommodation/index.php') . ($type ? '?type=' . urlencode($type) : '') ?>" 
               class="location-chip <?= empty($locationId) ? 'active' : '' ?>">
                <?= icon('building', 'chip-icon') ?>
                <span><?= e(__('catalog.filter_all')) ?></span>
            </a>
            <?php foreach ($locations as $loc): ?>
                <?php
                    $locIcon = match($loc['code']) {
                        'makkah' => 'kaaba',
                        'mina', 'arafat', 'muzdalifah' => 'tent',
                        default => 'building'
                    };
                    $locUrl = base_url('website/accommodation/index.php?location_id=' . (int)$loc['id'] . ($type ? '&type=' . urlencode($type) : ''));
                ?>
                <a href="<?= $locUrl ?>" class="location-chip <?= $locationId === (int)$loc['id'] ? 'active' : '' ?>">
                    <?= icon($locIcon, 'chip-icon') ?>
                    <span><?= e($locale === 'ar' ? $loc['name_ar'] : $loc['name_en']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Optional Real Filters & Meta Bar -->
        <div class="accommodation-controls-bar">
            <form method="GET" action="<?= base_url('website/accommodation/index.php') ?>" class="accommodation-filter-form" id="accommodation-filter-form">
                <?php if ($locationId): ?>
                    <input type="hidden" name="location_id" value="<?= (int)$locationId ?>">
                <?php endif; ?>
                <div class="accommodation-type-field">
                    <label for="accommodation-type-select" class="accommodation-filter-label">
                        <?= icon('filter', 'icon-xs') ?>
                        <span><?= $locale === 'ar' ? 'نوع السكن' : 'Accommodation Type' ?></span>
                    </label>
                    <div class="console-input-wrap">
                        <select id="accommodation-type-select" name="type" class="console-select" onchange="this.form.submit()" aria-label="<?= $locale === 'ar' ? 'نوع السكن' : 'Accommodation Type' ?>">
                            <option value=""><?= e(__('catalog.filter_all')) ?></option>
                            <?php foreach ($typeLabels as $tKey => $tName): ?>
                                <option value="<?= e($tKey) ?>" <?= $type === $tKey ? 'selected' : '' ?>><?= e($tName) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <?php if ($hasFiltersApplied): ?>
                    <a href="<?= base_url('website/accommodation/index.php') ?>" class="console-btn-reset">
                        <?= icon('refresh', 'icon-xs') ?>
                        <span><?= e(__('catalog.clear_filters')) ?></span>
                    </a>
                <?php endif; ?>
            </form>

            <div class="accommodation-season-pill">
                <?= icon('kaaba', 'icon-xs') ?>
                <span><?= e(__('season.badge', ['year' => $currentSeason])) ?></span>
            </div>
        </div>
    </div>

    <!-- Results Area or Truthful Empty State -->
    <?php if (!empty($items)): ?>
        <div class="catalog-results-header">
            <div class="results-meta-left">
                <span class="results-count-badge">
                    <?= icon('check', 'icon-xs') ?>
                    <span><?= $locale === 'ar' ? "خيارات السكن المتوفرة: {$pagination['total_items']}" : "Available Accommodations: {$pagination['total_items']}" ?></span>
                </span>
                <?php if ($selectedLocationName): ?>
                    <span class="results-season-badge">
                        <?= icon('map-pin', 'icon-xs') ?>
                        <span><?= e($selectedLocationName) ?></span>
                    </span>
                <?php endif; ?>
                <?php if ($type && isset($typeLabels[$type])): ?>
                    <span class="results-season-badge">
                        <?= icon('building', 'icon-xs') ?>
                        <span><?= e($typeLabels[$type]) ?></span>
                    </span>
                <?php endif; ?>
            </div>
            <?php if ($hasFiltersApplied): ?>
                <div class="results-meta-right">
                    <a href="<?= base_url('website/accommodation/index.php') ?>" class="clear-all-link">
                        <?= icon('refresh', 'icon-xs') ?>
                        <span><?= e(__('catalog.clear_filters')) ?></span>
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <div class="accommodations-grid">
            <?php foreach ($items as $item): ?>
                <?php
                    $locCode = $item['location_code'] ?? '';
                    $itemLocIcon = match($locCode) {
                        'makkah' => 'kaaba',
                        'mina', 'arafat', 'muzdalifah' => 'tent',
                        default => 'building'
                    };
                    $itemTypeName = $typeLabels[$item['accommodation_type'] ?? ''] ?? ($locale === 'ar' ? 'فندق' : 'Hotel');
                    $companyName = $locale === 'ar' ? ($item['company_name_ar'] ?? '') : ($item['company_name_en'] ?? '');
                ?>
                <div class="card accommodation-card">
                    <div class="accommodation-card-header">
                        <div class="accommodation-header-meta">
                            <span class="badge badge-emerald">
                                <?= icon($itemLocIcon, 'icon-xs') ?>
                                <span><?= e($locale === 'ar' ? $item['location_name_ar'] : $item['location_name_en']) ?></span>
                            </span>
                            <span class="accommodation-type-badge">
                                <?= e($itemTypeName) ?>
                            </span>
                        </div>
                        <h3 class="accommodation-card-title">
                            <?= !empty($item['accommodation_name']) ? e($item['accommodation_name']) : e(__('common.not_available')) ?>
                        </h3>
                        <div class="accommodation-card-campaign">
                            <span class="camp-title"><?= e($locale === 'ar' ? $item['campaign_name_ar'] : $item['campaign_name_en']) ?></span>
                            <?php if (!empty($companyName)): ?>
                                <span class="comp-sep">•</span>
                                <span class="comp-name"><?= e($companyName) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="accommodation-card-body">
                        <div class="accommodation-specs-grid">
                            <div class="spec-row">
                                <span class="spec-label">
                                    <?= icon('building', 'spec-icon') ?>
                                    <span><?= $locale === 'ar' ? 'نوع الغرفة' : 'Room Type' ?></span>
                                </span>
                                <span class="spec-val"><?= !empty($item['room_type']) ? e($item['room_type']) : e(__('common.not_available')) ?></span>
                            </div>

                            <div class="spec-row">
                                <span class="spec-label">
                                    <?= icon('users', 'spec-icon') ?>
                                    <span><?= $locale === 'ar' ? 'سعة الغرفة' : 'Capacity' ?></span>
                                </span>
                                <span class="spec-val">
                                    <?= !empty($item['room_capacity']) ? e((string)$item['room_capacity']) . ' ' . ($locale === 'ar' ? 'أشخاص' : 'persons') : e(__('common.not_available')) ?>
                                </span>
                            </div>

                            <div class="spec-row">
                                <span class="spec-label">
                                    <?= icon('clipboard', 'spec-icon') ?>
                                    <span><?= $locale === 'ar' ? 'دورة المياه' : 'Bathroom' ?></span>
                                </span>
                                <span class="spec-val"><?= !empty($item['bathroom_type']) ? e($item['bathroom_type']) : e(__('common.not_available')) ?></span>
                            </div>

                            <div class="spec-row">
                                <span class="spec-label">
                                    <?= icon('sparkles', 'spec-icon') ?>
                                    <span><?= $locale === 'ar' ? 'التكييف' : 'Air Conditioning' ?></span>
                                </span>
                                <span class="spec-val"><?= !empty($item['air_conditioning']) ? e($item['air_conditioning']) : e(__('common.not_available')) ?></span>
                            </div>

                            <div class="spec-row">
                                <span class="spec-label">
                                    <?= icon('map-pin', 'spec-icon') ?>
                                    <span><?= $locale === 'ar' ? 'المسافة' : 'Distance' ?></span>
                                </span>
                                <span class="spec-val"><?= !empty($item['distance_from_relevant_site']) ? e($item['distance_from_relevant_site']) : e(__('common.not_available')) ?></span>
                            </div>

                            <?php if (!empty($item['accessibility_features'])): ?>
                                <div class="spec-row">
                                    <span class="spec-label">
                                        <?= icon('check', 'spec-icon') ?>
                                        <span><?= $locale === 'ar' ? 'تسهيلات الوصول' : 'Accessibility' ?></span>
                                    </span>
                                    <span class="spec-val"><?= e($item['accessibility_features']) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="accommodation-card-footer">
                        <a href="<?= base_url('website/campaigns/details.php?id=' . (int)$item['campaign_id']) ?>" class="btn btn-outline btn-sm accommodation-cta-btn">
                            <span><?= $locale === 'ar' ? 'تفاصيل الحملة' : 'Campaign Details' ?></span>
                            <?= icon($isRtl ? 'arrow-left' : 'arrow-right', 'icon-xs') ?>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($pagination['total_pages'] > 1): ?>
            <div class="catalog-pagination-wrap">
                <?php if ($page > 1): ?>
                    <a href="<?= current_url_with(['page' => $page - 1]) ?>" class="btn btn-outline btn-sm">
                        <?= icon($isRtl ? 'arrow-right' : 'arrow-left', 'icon-sm') ?>
                        <span><?= e(__('common.back')) ?></span>
                    </a>
                <?php endif; ?>

                <span class="pagination-indicator">
                    <?= $page ?> / <?= $pagination['total_pages'] ?>
                </span>

                <?php if ($page < $pagination['total_pages']): ?>
                    <a href="<?= current_url_with(['page' => $page + 1]) ?>" class="btn btn-outline btn-sm">
                        <span><?= e(__('common.continue_btn') ?? ($locale === 'ar' ? 'التالي' : 'Next')) ?></span>
                        <?= icon($isRtl ? 'arrow-left' : 'arrow-right', 'icon-sm') ?>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    <?php else: ?>
        <!-- Context-Specific Compact Truthful Empty State -->
        <?php if ($hasFiltersApplied): ?>
            <?= renderEmptyState(
                __('empty_state.no_results'),
                __('empty_state.no_results_desc'),
                __('catalog.clear_filters'),
                base_url('website/accommodation/index.php'),
                'no_search_results',
                $locale === 'ar' ? 'استكشف الحملات' : 'Explore Campaigns',
                base_url('website/campaigns/index.php')
            ) ?>
        <?php else: ?>
            <?= renderEmptyState(
                $locale === 'ar' ? 'لا تتوفر بيانات سكن منشورة لهذا الموسم حتى الآن.' : 'No published accommodation information is available for this season yet.',
                __('empty_state.housing_desc'),
                $locale === 'ar' ? 'استكشف الحملات' : 'Explore Campaigns',
                base_url('website/campaigns/index.php'),
                'no_housing'
            ) ?>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>