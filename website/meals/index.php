<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/bootstrap.php';
require_once dirname(__DIR__) . '/includes/icons.php';
require_once dirname(__DIR__) . '/includes/empty_state.php';

use HajjPlatform\Repositories\MealRepository;

$pageTitle = __('nav.meals');
require_once dirname(__DIR__) . '/includes/header.php';

$mealRepo = new MealRepository();
$typeId = !empty($_GET['type_id']) ? (int)$_GET['type_id'] : null;
$category = !empty($_GET['category']) ? trim($_GET['category']) : null;
$page = max(1, (int)($_GET['page'] ?? 1));

// Supported meal category enum values
$validCategories = ['packaged', 'fresh_buffet', 'snack_box', 'other'];
if ($category !== null && !in_array($category, $validCategories, true)) {
    $category = null;
}

$types = $mealRepo->getTypes();

// Validate typeId
$activeType = null;
if ($typeId !== null) {
    foreach ($types as $t) {
        if ((int)$t['id'] === $typeId) {
            $activeType = $t;
            break;
        }
    }
    if ($activeType === null) {
        $typeId = null;
    }
}

$hasFiltersApplied = ($typeId !== null || $category !== null);

$filterCriteria = [];
if ($typeId !== null) {
    $filterCriteria['meal_type_id'] = $typeId;
}
if ($category !== null) {
    $filterCriteria['meal_category'] = $category;
}

$result = $mealRepo->getAllPublished($filterCriteria, $page, 12);
$items = $result['items'];
$pagination = $result['pagination'];

// Presentation labels
$presentationLabels = [
    'fresh_buffet' => $locale === 'ar' ? 'بوفيه طازج' : 'Fresh Buffet',
    'packaged' => $locale === 'ar' ? 'وجبة مغلفة' : 'Packaged Meal',
    'snack_box' => $locale === 'ar' ? 'صندوق خفيف' : 'Snack Box',
    'other' => $locale === 'ar' ? 'أخرى' : 'Other',
];

$selectedTypeName = $activeType ? ($locale === 'ar' ? $activeType['name_ar'] : $activeType['name_en']) : '';
?>

<div class="meals-page-container container">
    <!-- Premium Meals Discovery Area -->
    <div class="meals-discovery-console">
        <!-- Meal Category / Type Filter Chips -->
        <div class="meal-type-tabs" role="tablist" aria-label="<?= $locale === 'ar' ? 'تصفية حسب نوع الوجبة' : 'Filter by meal type' ?>">
            <a href="<?= base_url('website/meals/index.php') . ($category ? '?category=' . urlencode($category) : '') ?>" 
               class="meal-type-chip <?= empty($typeId) ? 'active' : '' ?>">
                <?= icon('utensils', 'chip-icon') ?>
                <span><?= e(__('catalog.filter_all')) ?></span>
            </a>
            <?php foreach ($types as $t): ?>
                <?php
                    $tUrl = base_url('website/meals/index.php?type_id=' . (int)$t['id'] . ($category ? '&category=' . urlencode($category) : ''));
                ?>
                <a href="<?= $tUrl ?>" 
                   class="meal-type-chip <?= $typeId === (int)$t['id'] ? 'active' : '' ?>">
                    <?= icon('utensils', 'chip-icon') ?>
                    <span><?= e($locale === 'ar' ? $t['name_ar'] : $t['name_en']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Optional Real Filters & Meta Bar -->
        <div class="meals-controls-bar">
            <form method="GET" action="<?= base_url('website/meals/index.php') ?>" class="meals-filter-form" id="meals-filter-form">
                <?php if ($typeId): ?>
                    <input type="hidden" name="type_id" value="<?= (int)$typeId ?>">
                <?php endif; ?>
                <div class="meals-category-field">
                    <label for="meal-category-select" class="meals-filter-label">
                        <?= icon('filter', 'icon-xs') ?>
                        <span><?= $locale === 'ar' ? 'نمط التقديم' : 'Presentation Style' ?></span>
                    </label>
                    <div class="console-input-wrap">
                        <select id="meal-category-select" name="category" class="console-select" onchange="this.form.submit()" aria-label="<?= $locale === 'ar' ? 'نمط التقديم' : 'Presentation Style' ?>">
                            <option value=""><?= e(__('catalog.filter_all')) ?></option>
                            <?php foreach ($presentationLabels as $catKey => $catLabel): ?>
                                <option value="<?= e($catKey) ?>" <?= $category === $catKey ? 'selected' : '' ?>><?= e($catLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <?php if ($hasFiltersApplied): ?>
                    <a href="<?= base_url('website/meals/index.php') ?>" class="console-btn-reset">
                        <?= icon('refresh', 'icon-xs') ?>
                        <span><?= e(__('catalog.clear_filters')) ?></span>
                    </a>
                <?php endif; ?>
            </form>

            <div class="meals-season-pill">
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
                    <span><?= $locale === 'ar' ? "قوائم الإعاشة المتوفرة: {$pagination['total_items']}" : "Available Meal Plans: {$pagination['total_items']}" ?></span>
                </span>
                <?php if ($selectedTypeName): ?>
                    <span class="results-season-badge">
                        <?= icon('utensils', 'icon-xs') ?>
                        <span><?= e($selectedTypeName) ?></span>
                    </span>
                <?php endif; ?>
                <?php if ($category && isset($presentationLabels[$category])): ?>
                    <span class="results-season-badge">
                        <?= icon('clipboard', 'icon-xs') ?>
                        <span><?= e($presentationLabels[$category]) ?></span>
                    </span>
                <?php endif; ?>
            </div>
            <?php if ($hasFiltersApplied): ?>
                <div class="results-meta-right">
                    <a href="<?= base_url('website/meals/index.php') ?>" class="clear-all-link">
                        <?= icon('refresh', 'icon-xs') ?>
                        <span><?= e(__('catalog.clear_filters')) ?></span>
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <div class="meals-grid">
            <?php foreach ($items as $item): ?>
                <?php
                    $companyName = $locale === 'ar' ? ($item['company_name_ar'] ?? '') : ($item['company_name_en'] ?? '');
                    $catDisplay = $presentationLabels[$item['meal_category'] ?? ''] ?? e($item['meal_category']);
                ?>
                <div class="card meal-card">
                    <div class="meal-card-header">
                        <div class="meal-header-top">
                            <span class="badge badge-emerald">
                                <?= icon('utensils', 'icon-xs') ?>
                                <span><?= e($locale === 'ar' ? $item['type_name_ar'] : $item['type_name_en']) ?></span>
                            </span>
                            <span class="meal-presentation-badge">
                                <?= $catDisplay ?>
                            </span>
                        </div>
                        <h3 class="meal-card-title">
                            <?= !empty($item['meal_name_ar']) ? e($locale === 'ar' ? $item['meal_name_ar'] : $item['meal_name_en']) : e(__('common.not_available')) ?>
                        </h3>
                        <div class="meal-card-campaign">
                            <span class="camp-title"><?= e($locale === 'ar' ? $item['campaign_name_ar'] : $item['campaign_name_en']) ?></span>
                            <?php if (!empty($companyName)): ?>
                                <span class="comp-sep">•</span>
                                <span class="comp-name"><?= e($companyName) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="meal-card-body">
                        <div class="meal-specs-grid">
                            <div class="spec-row">
                                <span class="spec-label">
                                    <?= icon('utensils', 'spec-icon') ?>
                                    <span><?= $locale === 'ar' ? 'نوع التقديم' : 'Service Type' ?></span>
                                </span>
                                <span class="spec-val"><?= $catDisplay ?></span>
                            </div>

                            <div class="spec-row">
                                <span class="spec-label">
                                    <?= icon('clock', 'spec-icon') ?>
                                    <span><?= $locale === 'ar' ? 'وقت التقديم' : 'Serving Time' ?></span>
                                </span>
                                <span class="spec-val"><?= !empty($item['serving_time']) ? e($item['serving_time']) : e(__('common.not_available')) ?></span>
                            </div>

                            <div class="spec-row">
                                <span class="spec-label">
                                    <?= icon('clipboard', 'spec-icon') ?>
                                    <span><?= $locale === 'ar' ? 'الأيام المتاحة' : 'Available Days' ?></span>
                                </span>
                                <span class="spec-val"><?= !empty($item['days_available']) ? e($item['days_available']) : e(__('common.not_available')) ?></span>
                            </div>

                            <div class="spec-row">
                                <span class="spec-label">
                                    <?= icon('shield-check', 'spec-icon') ?>
                                    <span><?= $locale === 'ar' ? 'التكلفة' : 'Inclusion' ?></span>
                                </span>
                                <span class="spec-val">
                                    <?= !empty($item['included_in_price']) ? ($locale === 'ar' ? 'مشمول في الحملة' : 'Included in campaign') : ($locale === 'ar' ? 'تكلفة إضافية' : 'Extra cost') ?>
                                </span>
                            </div>

                            <?php if (!empty($item['dietary_notes'])): ?>
                                <div class="spec-row">
                                    <span class="spec-label">
                                        <?= icon('info', 'spec-icon') ?>
                                        <span><?= $locale === 'ar' ? 'ملاحظات غذائية' : 'Dietary Notes' ?></span>
                                    </span>
                                    <span class="spec-val"><?= e($item['dietary_notes']) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="meal-card-footer">
                        <a href="<?= base_url('website/campaigns/details.php?id=' . (int)$item['campaign_id']) ?>" class="btn btn-outline btn-sm meal-cta-btn">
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
                e(__('catalog.clear_filters')),
                base_url('website/meals/index.php'),
                'no_search_results',
                $locale === 'ar' ? 'استكشف الحملات' : 'Explore Campaigns',
                base_url('website/campaigns/index.php')
            ) ?>
        <?php else: ?>
            <?= renderEmptyState(
                $locale === 'ar' ? 'لا تتوفر تفاصيل إعاشة منشورة لهذا الموسم حتى الآن.' : 'No published meal information is available for this season yet.',
                $locale === 'ar' ? 'نعمل على جمع ومراجعة بيانات الوجبات والإعاشة من المصادر المتاحة، وستظهر فور اكتمال مراجعة البيانات اللازمة للنشر.' : 'We are gathering and reviewing meal and catering details from available sources, and records will be displayed once verified for publication.',
                $locale === 'ar' ? 'استكشف الحملات' : 'Explore Campaigns',
                base_url('website/campaigns/index.php'),
                'no_meals'
            ) ?>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>