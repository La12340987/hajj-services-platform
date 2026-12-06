<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/bootstrap.php';

$pageTitle = __('catalog.title');
require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/campaign_card.php';

use HajjPlatform\Services\CampaignService;
use HajjPlatform\Repositories\HousingRepository;
use HajjPlatform\Repositories\TransportationRepository;
use HajjPlatform\Repositories\MealRepository;
use HajjPlatform\Core\Database;

$campaignService = new CampaignService();
$housingRepo = new HousingRepository();
$transportRepo = new TransportationRepository();
$mealRepo = new MealRepository();

// Extract query parameters
$search = trim((string)($_GET['search'] ?? ''));
$departureCity = trim((string)($_GET['departure_city'] ?? ''));
$categoryId = !empty($_GET['category_id']) ? (int)$_GET['category_id'] : null;
$transportModeId = !empty($_GET['transport_mode_id']) ? (int)$_GET['transport_mode_id'] : null;
$housingLocationId = !empty($_GET['housing_location_id']) ? (int)$_GET['housing_location_id'] : null;
$mealTypeId = !empty($_GET['meal_type_id']) ? (int)$_GET['meal_type_id'] : null;
$minPrice = isset($_GET['min_price']) && is_numeric($_GET['min_price']) ? (float)$_GET['min_price'] : null;
$maxPrice = isset($_GET['max_price']) && is_numeric($_GET['max_price']) ? (float)$_GET['max_price'] : null;
$sort = trim((string)($_GET['sort'] ?? 'updated'));
$page = max(1, (int)($_GET['page'] ?? 1));
$seasonFilter = trim((string)($_GET['season'] ?? $_GET['season_year'] ?? 'current'));

// Reference dropdown options
$pdo = Database::getConnection();
$categories = $pdo->query("SELECT id, name_ar, name_en FROM campaign_categories WHERE is_active = 1 ORDER BY sort_order ASC, name_ar ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
$housingLocations = $housingRepo->getLocations();
$transportModes = $transportRepo->getModes();
$mealTypes = $mealRepo->getTypes();
$departureCities = $campaignService->getDepartureCities();
$availableSeasons = (new \HajjPlatform\Repositories\CampaignRepository())->getAvailableSeasons();

$filters = [
    'search' => $search,
    'departure_city' => $departureCity,
    'category_id' => $categoryId,
    'transport_mode_id' => $transportModeId,
    'housing_location_id' => $housingLocationId,
    'meal_type_id' => $mealTypeId,
    'min_price' => $minPrice,
    'max_price' => $maxPrice,
    'season_year' => $seasonFilter,
];
$activeFilters = array_filter($filters, fn($v) => $v !== null && $v !== '');
$hasFiltersApplied = count($activeFilters) > 1 || !empty($search) || !empty($departureCity) || ($seasonFilter !== 'current' && $seasonFilter !== (string)$currentSeason);

$secondaryFilterCount = 0;
if (!empty($housingLocationId)) {
    $secondaryFilterCount++;
}
if (!empty($transportModeId)) {
    $secondaryFilterCount++;
}
if (!empty($mealTypeId)) {
    $secondaryFilterCount++;
}
if ($minPrice !== null || $maxPrice !== null) {
    $secondaryFilterCount++;
}
$hasSecondaryFilters = $secondaryFilterCount > 0;

$catalog = $campaignService->getPublicCatalog($activeFilters, $sort, $page, 12);
$campaigns = $catalog['campaigns'];
$pagination = $catalog['pagination'];
?>

<div class="container campaigns-page-container">
    <!-- Premium Unified Campaign Discovery Console -->
    <div class="campaign-discovery-console">
        <form method="GET" action="<?= base_url('website/campaigns/index.php') ?>" id="catalog-filter-form" role="search" aria-label="<?= e(__('catalog.title')) ?>">
            <!-- Main Search & Primary Filters Row -->
            <div class="discovery-console-main">
                <!-- 1. Search Field (Strongest Width) -->
                <div class="console-field console-field-search">
                    <label for="campaign-search-input" class="console-label">
                        <?= icon('search', 'icon-xs') ?>
                        <span><?= $locale === 'ar' ? 'اسم الحملة أو الشركة' : 'Campaign or Company' ?></span>
                    </label>
                    <div class="console-input-wrap">
                        <input type="text" 
                               id="campaign-search-input"
                               name="search" 
                               value="<?= e($search) ?>" 
                               placeholder="<?= $locale === 'ar' ? 'ابحث باسم الحملة أو الشركة...' : 'Search by campaign or company...' ?>" 
                               class="console-input" 
                               aria-label="<?= $locale === 'ar' ? 'ابحث باسم الحملة أو الشركة' : 'Search by campaign or company' ?>">
                    </div>
                </div>

                <!-- 2. Departure City -->
                <div class="console-field console-field-city">
                    <label for="departure-city-select" class="console-label">
                        <?= icon('map-pin', 'icon-xs') ?>
                        <span><?= e(__('catalog.filter_departure_city')) ?></span>
                    </label>
                    <div class="console-input-wrap">
                        <select id="departure-city-select" name="departure_city" class="console-select" aria-label="<?= e(__('catalog.filter_departure_city')) ?>">
                            <option value=""><?= e(__('catalog.filter_all')) ?></option>
                            <?php foreach ($departureCities as $dCity): ?>
                                <option value="<?= e($dCity) ?>" <?= $departureCity === $dCity ? 'selected' : '' ?>><?= e($dCity) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- 3. Campaign Category -->
                <div class="console-field console-field-category">
                    <label for="category-select" class="console-label">
                        <?= icon('clipboard', 'icon-xs') ?>
                        <span><?= e(__('catalog.filter_category')) ?></span>
                    </label>
                    <div class="console-input-wrap">
                        <select id="category-select" name="category_id" class="console-select" aria-label="<?= e(__('catalog.filter_category')) ?>">
                            <option value=""><?= e(__('catalog.filter_all')) ?></option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int)$cat['id'] ?>" <?= $categoryId === (int)$cat['id'] ? 'selected' : '' ?>>
                                    <?= e($locale === 'ar' ? $cat['name_ar'] : $cat['name_en']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- 3.1 Season Filter -->
                <div class="console-field console-field-season">
                    <label for="season-select" class="console-label">
                        <?= icon('calendar', 'icon-xs') ?>
                        <span><?= $locale === 'ar' ? 'موسم الحج' : 'Hajj Season' ?></span>
                    </label>
                    <div class="console-input-wrap">
                        <select id="season-select" name="season" class="console-select" onchange="this.form.submit()" aria-label="<?= $locale === 'ar' ? 'موسم الحج' : 'Hajj Season' ?>">
                            <option value="current" <?= ($seasonFilter === 'current' || $seasonFilter === (string)$currentSeason) ? 'selected' : '' ?>>
                                <?= $locale === 'ar' ? 'الموسم الحالي (' . $currentSeason . 'م)' : 'Current Season (' . $currentSeason . ')' ?>
                            </option>
                            <option value="previous" <?= $seasonFilter === 'previous' ? 'selected' : '' ?>>
                                <?= $locale === 'ar' ? 'المواسم السابقة (للاطلاع والمقارنة)' : 'Previous Seasons (Informational)' ?>
                            </option>
                            <option value="all" <?= $seasonFilter === 'all' ? 'selected' : '' ?>>
                                <?= $locale === 'ar' ? 'جميع المواسم المتاحة' : 'All Available Seasons' ?>
                            </option>
                            <?php foreach ($availableSeasons as $s): ?>
                                <?php $seasonYearVal = is_array($s) ? (int)($s['season_year'] ?? 0) : (int)$s; ?>
                                <?php if ($seasonYearVal > 0 && $seasonYearVal !== (int)$currentSeason): ?>
                                    <option value="<?= $seasonYearVal ?>" <?= $seasonFilter === (string)$seasonYearVal ? 'selected' : '' ?>>
                                        <?= $locale === 'ar' ? 'موسم ' . $seasonYearVal . 'م (' . ($seasonYearVal - 579) . 'هـ)' : 'Season ' . $seasonYearVal ?>
                                    </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- 4. Sorting -->
                <div class="console-field console-field-sort">
                    <label for="sort-select" class="console-label">
                        <?= icon('sliders', 'icon-xs') ?>
                        <span><?= e(__('catalog.sort_label')) ?></span>
                    </label>
                    <div class="console-input-wrap">
                        <select id="sort-select" name="sort" class="console-select" onchange="this.form.submit()" aria-label="<?= e(__('catalog.sort_label')) ?>">
                            <option value="updated" <?= $sort === 'updated' ? 'selected' : '' ?>><?= e(__('catalog.sort_updated')) ?></option>
                            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>><?= e(__('catalog.sort_newest')) ?></option>
                            <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>><?= e(__('catalog.sort_price_asc')) ?></option>
                            <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>><?= e(__('catalog.sort_price_desc')) ?></option>
                            <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>><?= e(__('catalog.sort_name')) ?></option>
                        </select>
                    </div>
                </div>

                <!-- 5. Actions (Buttons) -->
                <div class="console-actions">
                    <!-- Advanced Filters Toggle -->
                    <button type="button" 
                            class="console-btn-filter <?= $hasSecondaryFilters ? 'active' : '' ?>" 
                            id="filter-drawer-toggle-btn" 
                            aria-expanded="<?= $hasSecondaryFilters ? 'true' : 'false' ?>"
                            aria-controls="collapsible-filters-panel"
                            title="<?= e(__('catalog.filters_title')) ?>">
                        <?= icon('filter', 'icon-sm') ?>
                        <span><?= e(__('catalog.filters_title')) ?></span>
                        <?php if ($secondaryFilterCount > 0): ?>
                            <span class="filter-count-badge"><?= $secondaryFilterCount ?></span>
                        <?php endif; ?>
                    </button>

                    <!-- Primary Search CTA Button -->
                    <button type="submit" class="console-btn-primary">
                        <?= icon('search', 'icon-sm') ?>
                        <span><?= $locale === 'ar' ? 'استكشف الحملات' : 'Explore Campaigns' ?></span>
                    </button>

                    <!-- Reset Button (Shown only when filters are active) -->
                    <?php if ($hasFiltersApplied): ?>
                        <a href="<?= base_url('website/campaigns/index.php') ?>" class="console-btn-reset" title="<?= $locale === 'ar' ? 'إعادة تعيين' : 'Reset filters' ?>">
                            <?= icon('refresh', 'icon-xs') ?>
                            <span><?= $locale === 'ar' ? 'إعادة تعيين' : 'Reset filters' ?></span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Collapsible Secondary Filters -->
            <div class="catalog-collapsible-filters <?= $hasSecondaryFilters ? 'open' : '' ?>" id="collapsible-filters-panel">
                <div class="console-secondary-grid">
                    <!-- Housing Location -->
                    <div class="console-field">
                        <label for="housing-location-select" class="console-label">
                            <?= icon('building', 'icon-xs') ?>
                            <span><?= e(__('catalog.filter_housing_location')) ?></span>
                        </label>
                        <div class="console-input-wrap">
                            <select id="housing-location-select" name="housing_location_id" class="console-select" aria-label="<?= e(__('catalog.filter_housing_location')) ?>">
                                <option value=""><?= e(__('catalog.filter_all')) ?></option>
                                <?php foreach ($housingLocations as $hl): ?>
                                    <option value="<?= (int)$hl['id'] ?>" <?= $housingLocationId === (int)$hl['id'] ? 'selected' : '' ?>>
                                        <?= e($locale === 'ar' ? $hl['name_ar'] : $hl['name_en']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Transport Mode -->
                    <div class="console-field">
                        <label for="transport-mode-select" class="console-label">
                            <?= icon('bus', 'icon-xs') ?>
                            <span><?= e(__('catalog.filter_transport_mode')) ?></span>
                        </label>
                        <div class="console-input-wrap">
                            <select id="transport-mode-select" name="transport_mode_id" class="console-select" aria-label="<?= e(__('catalog.filter_transport_mode')) ?>">
                                <option value=""><?= e(__('catalog.filter_all')) ?></option>
                                <?php foreach ($transportModes as $tm): ?>
                                    <option value="<?= (int)$tm['id'] ?>" <?= $transportModeId === (int)$tm['id'] ? 'selected' : '' ?>>
                                        <?= e($locale === 'ar' ? $tm['name_ar'] : $tm['name_en']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Meal Type -->
                    <div class="console-field">
                        <label for="meal-type-select" class="console-label">
                            <?= icon('utensils', 'icon-xs') ?>
                            <span><?= e(__('catalog.filter_meal_type')) ?></span>
                        </label>
                        <div class="console-input-wrap">
                            <select id="meal-type-select" name="meal_type_id" class="console-select" aria-label="<?= e(__('catalog.filter_meal_type')) ?>">
                                <option value=""><?= e(__('catalog.filter_all')) ?></option>
                                <?php foreach ($mealTypes as $mt): ?>
                                    <option value="<?= (int)$mt['id'] ?>" <?= $mealTypeId === (int)$mt['id'] ? 'selected' : '' ?>>
                                        <?= e($locale === 'ar' ? $mt['name_ar'] : $mt['name_en']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Price Range -->
                    <div class="console-field">
                        <label class="console-label">
                            <?= icon('tag', 'icon-xs') ?>
                            <span><?= e(__('catalog.filter_price_range')) ?></span>
                        </label>
                        <div class="console-price-range">
                            <input type="number" 
                                   name="min_price" 
                                   value="<?= $minPrice !== null ? e((string)$minPrice) : '' ?>" 
                                   placeholder="<?= e(__('catalog.filter_min_price')) ?>" 
                                   class="console-input console-input-price" 
                                   min="0"
                                   aria-label="<?= e(__('catalog.filter_min_price')) ?>">
                            <span class="price-separator">—</span>
                            <input type="number" 
                                   name="max_price" 
                                   value="<?= $maxPrice !== null ? e((string)$maxPrice) : '' ?>" 
                                   placeholder="<?= e(__('catalog.filter_max_price')) ?>" 
                                   class="console-input console-input-price" 
                                   min="0"
                                   aria-label="<?= e(__('catalog.filter_max_price')) ?>">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Active Filter Chips Bar -->
            <?php if ($hasFiltersApplied): ?>
                <div class="console-active-chips-bar">
                    <span class="chips-label"><?= e(__('catalog.filters_title')) ?>:</span>
                    <?php if ($search): ?>
                        <span class="filter-chip">
                            <?= icon('search', 'meta-icon') ?>
                            <span>"<?= e($search) ?>"</span>
                        </span>
                    <?php endif; ?>
                    <?php if ($departureCity): ?>
                        <span class="filter-chip">
                            <?= icon('map-pin', 'meta-icon') ?>
                            <span><?= e($departureCity) ?></span>
                        </span>
                    <?php endif; ?>
                    <?php if ($categoryId): ?>
                        <?php 
                            $matchedCat = array_filter($categories, fn($c) => (int)$c['id'] === $categoryId);
                            $catName = !empty($matchedCat) ? ($locale === 'ar' ? reset($matchedCat)['name_ar'] : reset($matchedCat)['name_en']) : '';
                        ?>
                        <?php if ($catName): ?>
                            <span class="filter-chip">
                                <?= icon('clipboard', 'meta-icon') ?>
                                <span><?= e($catName) ?></span>
                            </span>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php if ($housingLocationId): ?>
                        <?php 
                            $matchedHl = array_filter($housingLocations, fn($h) => (int)$h['id'] === $housingLocationId);
                            $hlName = !empty($matchedHl) ? ($locale === 'ar' ? reset($matchedHl)['name_ar'] : reset($matchedHl)['name_en']) : '';
                        ?>
                        <?php if ($hlName): ?>
                            <span class="filter-chip">
                                <?= icon('building', 'meta-icon') ?>
                                <span><?= e($hlName) ?></span>
                            </span>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php if ($transportModeId): ?>
                        <?php 
                            $matchedTm = array_filter($transportModes, fn($t) => (int)$t['id'] === $transportModeId);
                            $tmName = !empty($matchedTm) ? ($locale === 'ar' ? reset($matchedTm)['name_ar'] : reset($matchedTm)['name_en']) : '';
                        ?>
                        <?php if ($tmName): ?>
                            <span class="filter-chip">
                                <?= icon('bus', 'meta-icon') ?>
                                <span><?= e($tmName) ?></span>
                            </span>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php if ($minPrice !== null || $maxPrice !== null): ?>
                        <span class="filter-chip">
                            <?= icon('tag', 'meta-icon') ?>
                            <span><?= ($minPrice !== null ? $minPrice : '0') . ' - ' . ($maxPrice !== null ? $maxPrice : '∞') . ' ' . e(__('common.sar')) ?></span>
                        </span>
                    <?php endif; ?>

                    <a href="<?= base_url('website/campaigns/index.php') ?>" class="clear-all-link">
                        <?= icon('refresh', 'meta-icon') ?>
                        <span><?= e(__('catalog.clear_filters')) ?></span>
                    </a>
                </div>
            <?php endif; ?>
        </form>
    </div>

    <!-- Campaign Catalog Results Area -->
    <?php if (!empty($campaigns)): ?>
        <div class="catalog-results-header">
            <div class="results-meta-left">
                <span class="results-count-badge">
                    <?= icon('check', 'icon-xs') ?>
                    <span><?= e(__('catalog.results_count', ['count' => $pagination['total_items']])) ?></span>
                </span>
                <span class="results-season-badge">
                    <?= icon('kaaba', 'icon-xs') ?>
                    <span>
                        <?php
                            if ($seasonFilter === 'all') {
                                echo $locale === 'ar' ? 'جميع المواسم المتاحة' : 'All Available Seasons';
                            } elseif ($seasonFilter === 'previous') {
                                echo $locale === 'ar' ? 'المواسم السابقة (للاطلاع والمقارنة)' : 'Previous Seasons (Informational)';
                            } elseif (is_numeric($seasonFilter) && (int)$seasonFilter !== (int)$currentSeason) {
                                echo $locale === 'ar' ? 'موسم ' . (int)$seasonFilter . 'م' : 'Season ' . (int)$seasonFilter;
                            } else {
                                echo e(__('season.badge', ['year' => $currentSeason]));
                            }
                        ?>
                    </span>
                </span>
            </div>
            <div class="results-meta-right">
                <span class="results-sort-indicator">
                    <?= icon('sliders', 'icon-xs') ?>
                    <span><?= e(__('catalog.sort_label')) ?>: <?= e(__('catalog.sort_' . $sort)) ?></span>
                </span>
            </div>
        </div>

        <?php
            $userFavIds = [];
            if (auth_check()) {
                require_once dirname(__DIR__, 2) . '/backend/repositories/FavoriteRepository.php';
                $favRepo = new \HajjPlatform\Repositories\FavoriteRepository();
                $userFavIds = $favRepo->getFavoriteCampaignIds((int)auth_id());
            }
        ?>
        <div class="campaigns-grid">
            <?php foreach ($campaigns as $camp): ?>
                <?= renderCampaignCard($camp, $locale, in_array((int)$camp['id'], $userFavIds, true)) ?>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($pagination['total_pages'] > 1): ?>
            <div class="catalog-pagination-wrap">
                <?php if ($pagination['has_prev']): ?>
                    <a href="<?= current_url_with(['page' => $page - 1]) ?>" class="btn btn-outline btn-sm">
                        <?= icon($isRtl ? 'arrow-right' : 'arrow-left', 'icon-sm') ?>
                        <span><?= e(__('common.back')) ?></span>
                    </a>
                <?php endif; ?>

                <span class="pagination-indicator">
                    <?= $page ?> / <?= $pagination['total_pages'] ?>
                </span>

                <?php if ($pagination['has_next']): ?>
                    <a href="<?= current_url_with(['page' => $page + 1]) ?>" class="btn btn-outline btn-sm">
                        <span><?= e(__('common.continue_btn') ?? 'التالي') ?></span>
                        <?= icon($isRtl ? 'arrow-left' : 'arrow-right', 'icon-sm') ?>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    <?php else: ?>
        <!-- Context-Specific Truthful Empty State (Compact & Upgraded) -->
        <?php if ($hasFiltersApplied): ?>
            <?= renderEmptyState(
                __('empty_state.no_results'),
                __('empty_state.no_results_desc'),
                __('catalog.clear_filters'),
                base_url('website/campaigns/index.php'),
                'no_search_results'
            ) ?>
        <?php else: ?>
            <?= renderEmptyState(
                $locale === 'ar' ? 'لم يتم نشر حملات موثقة لهذا الموسم حتى الآن.' : 'No verified campaigns have been published for this season yet.',
                __('empty_state.campaigns_desc'),
                $locale === 'ar' ? 'الرئيسية' : 'Home',
                base_url('website/index.php'),
                'no_campaigns',
                $locale === 'ar' ? 'هل تمثل حملة حج؟' : 'Are you a campaign representative?',
                base_url('website/index.php#rep-cta')
            ) ?>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>