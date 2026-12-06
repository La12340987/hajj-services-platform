<?php
declare(strict_types=1);

/**
 * Hajjk Platform — Public Additional Services Discovery Page
 * Reuses canonical ServiceRepository, `services`, and `campaign_services`.
 * Strictly enforces Published + Verified = Publicly Visible.
 */

require_once dirname(__DIR__, 2) . '/backend/bootstrap.php';
require_once dirname(__DIR__) . '/includes/icons.php';
require_once dirname(__DIR__) . '/includes/empty_state.php';

use HajjPlatform\Repositories\ServiceRepository;

$pageTitle = __('public_services.page_title');
require_once dirname(__DIR__) . '/includes/header.php';

$serviceRepo = new ServiceRepository();

$allowedCategories = ['guidance', 'medical', 'amenities', 'baggage', 'accessibility', 'general'];
$category = trim((string)($_GET['category'] ?? ''));
if ($category !== '' && !in_array($category, $allowedCategories, true)) {
    $category = '';
}

$serviceId = isset($_GET['service_id']) && is_numeric($_GET['service_id']) ? (int)$_GET['service_id'] : 0;
$pricing = trim((string)($_GET['is_included'] ?? ''));
if (!in_array($pricing, ['0', '1'], true)) {
    $pricing = '';
}
$search = trim((string)($_GET['q'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));

$filters = [];
if ($category !== '') {
    $filters['category'] = $category;
}
if ($serviceId > 0) {
    $filters['service_id'] = $serviceId;
}
if ($pricing !== '') {
    $filters['is_included'] = $pricing;
}
if ($search !== '') {
    $filters['q'] = $search;
}

$activeCatalog = $serviceRepo->getAllServices();
$result = $serviceRepo->paginatePublishedCampaignServices($filters, $page, 12);
$items = $result['items'] ?? [];
$pagination = $result['pagination'] ?? ['current_page' => 1, 'total_items' => 0, 'total_pages' => 0];
$hasFilters = !empty($filters);

$categoryLabels = [
    'guidance'      => __('public_services.cat_guidance'),
    'medical'       => __('public_services.cat_medical'),
    'amenities'     => __('public_services.cat_amenities'),
    'baggage'       => __('public_services.cat_baggage'),
    'accessibility' => __('public_services.cat_accessibility'),
    'general'       => __('public_services.cat_general'),
];

$buildServicesPageUrl = static function (int $targetPage) use ($category, $serviceId, $pricing, $search): string {
    $params = ['page' => $targetPage];
    if ($category !== '') $params['category'] = $category;
    if ($serviceId > 0) $params['service_id'] = $serviceId;
    if ($pricing !== '') $params['is_included'] = $pricing;
    if ($search !== '') $params['q'] = $search;
    return base_url('website/services/index.php?' . http_build_query($params));
};
?>

<div class="meals-page-container container section-py">
    <!-- Page Header -->
    <div style="margin-bottom: 1.5rem;">
        <h1 style="font-size: clamp(1.5rem, 2.8vw, 2.1rem); font-weight: 800; color: var(--color-primary); margin: 0 0 0.45rem;">
            <?= e(__('public_services.page_title')) ?>
        </h1>
        <p style="margin: 0; color: var(--text-muted); font-size: 0.95rem; max-width: 720px; line-height: 1.6;">
            <?= e(__('public_services.page_subtitle')) ?>
        </p>
    </div>

    <!-- Discovery Console: Category Chips + Search & Pricing Filter -->
    <div class="meals-discovery-console">
        <div class="meal-type-tabs" role="tablist" aria-label="<?= e(__('public_services.all_categories')) ?>">
            <a href="<?= base_url('website/services/index.php') ?>" class="meal-type-chip <?= $category === '' && $serviceId === 0 ? 'active' : '' ?>">
                <?= icon('sparkles', 'chip-icon') ?>
                <span><?= e(__('public_services.all_categories')) ?></span>
            </a>
            <?php foreach ($categoryLabels as $catKey => $catLabel): ?>
                <a href="<?= base_url('website/services/index.php?category=' . urlencode($catKey)) ?>"
                   class="meal-type-chip <?= $category === $catKey ? 'active' : '' ?>">
                    <?= icon('check', 'chip-icon') ?>
                    <span><?= e($catLabel) ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="meals-controls-bar">
            <form method="GET" action="<?= base_url('website/services/index.php') ?>" class="meals-filter-form" style="flex-wrap: wrap; gap: 0.75rem;">
                <?php if ($category !== ''): ?>
                    <input type="hidden" name="category" value="<?= e($category) ?>">
                <?php endif; ?>

                <div style="flex: 1; min-width: 220px;">
                    <input type="search"
                           name="q"
                           value="<?= e($search) ?>"
                           placeholder="<?= e(__('public_services.search_placeholder')) ?>"
                           aria-label="<?= e(__('public_services.search_placeholder')) ?>"
                           class="form-input"
                           style="width: 100%; padding: 0.6rem 0.9rem; border-radius: var(--radius-md); border: 1px solid var(--color-border); background: var(--color-background); color: var(--text-primary); font-family: inherit;">
                </div>

                <?php if (!empty($activeCatalog)): ?>
                    <div class="console-input-wrap">
                        <select name="service_id" class="console-select" onchange="this.form.submit()" aria-label="<?= e(__('public_services.page_title')) ?>">
                            <option value=""><?= e(__('catalog.filter_all')) ?></option>
                            <?php foreach ($activeCatalog as $srv): ?>
                                <option value="<?= (int)$srv['id'] ?>" <?= $serviceId === (int)$srv['id'] ? 'selected' : '' ?>>
                                    <?= e($locale === 'ar' ? $srv['name_ar'] : $srv['name_en']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <div class="console-input-wrap">
                    <select name="is_included" class="console-select" onchange="this.form.submit()" aria-label="<?= e(__('public_services.all_pricing')) ?>">
                        <option value=""><?= e(__('public_services.all_pricing')) ?></option>
                        <option value="1" <?= $pricing === '1' ? 'selected' : '' ?>><?= e(__('public_services.included_only')) ?></option>
                        <option value="0" <?= $pricing === '0' ? 'selected' : '' ?>><?= e(__('public_services.additional_only')) ?></option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary" style="padding: 0.58rem 1.1rem; font-size: 0.88rem;">
                    <?= e(__('catalog.search_btn') ?: ($locale === 'ar' ? 'بحث' : 'Search')) ?>
                </button>

                <?php if ($hasFilters): ?>
                    <a href="<?= base_url('website/services/index.php') ?>" class="console-btn-reset">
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

    <!-- Results Grid or Truthful Empty State -->
    <?php if (!empty($items)): ?>
        <div class="catalog-results-header">
            <div class="results-meta-left">
                <span class="results-count-badge">
                    <?= icon('check', 'icon-xs') ?>
                    <span><?= $locale === 'ar' ? "الخدمات المتاحة: {$pagination['total_items']}" : "Available Services: {$pagination['total_items']}" ?></span>
                </span>
            </div>
        </div>

        <div class="meals-grid">
            <?php foreach ($items as $item): ?>
                <?php
                    $srvName = $locale === 'ar' ? ($item['name_ar'] ?? '') : ($item['name_en'] ?? $item['name_ar'] ?? '');
                    $srvDetails = $locale === 'ar'
                        ? ($item['details_ar'] ?: ($item['description_ar'] ?? ''))
                        : ($item['details_en'] ?: ($item['description_en'] ?? $item['details_ar'] ?? ''));
                    $campName = $locale === 'ar' ? ($item['campaign_name_ar'] ?? '') : ($item['campaign_name_en'] ?? $item['campaign_name_ar'] ?? '');
                    $compName = $locale === 'ar' ? ($item['company_name_ar'] ?? '') : ($item['company_name_en'] ?? $item['company_name_ar'] ?? '');
                    $catText = $categoryLabels[$item['category'] ?? 'general'] ?? ($item['category'] ?? '');
                    $isIncluded = (int)($item['is_included'] ?? 1) === 1;
                    $addCost = isset($item['additional_cost']) && $item['additional_cost'] !== null && (float)$item['additional_cost'] > 0
                        ? (float)$item['additional_cost']
                        : null;
                ?>
                <article class="card meal-card" style="display: flex; flex-direction: column; justify-content: space-between; padding: 1.35rem; gap: 0.9rem;">
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 0.65rem;">
                            <span class="badge badge-gold" style="font-size: 0.76rem;"><?= e($catText) ?></span>
                            <?php if ($isIncluded): ?>
                                <span class="badge badge-emerald" style="font-size: 0.76rem;"><?= e(__('public_services.included_badge')) ?></span>
                            <?php else: ?>
                                <span class="badge" style="font-size: 0.76rem; background: rgba(217, 119, 6, 0.14); color: #b45309; border: 1px solid rgba(217, 119, 6, 0.35);">
                                    <?= e(__('public_services.additional_badge')) ?>
                                    <?php if ($addCost !== null): ?>
                                        — <?= number_format($addCost, 0) ?> <?= $locale === 'ar' ? 'ر.س' : 'SAR' ?>
                                    <?php endif; ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <h2 style="margin: 0 0 0.45rem; font-size: 1.1rem; font-weight: 800; color: var(--color-primary);">
                            <?= e($srvName) ?>
                        </h2>

                        <?php if ($srvDetails !== ''): ?>
                            <p style="margin: 0 0 0.75rem; font-size: 0.88rem; color: var(--text-muted); line-height: 1.6;">
                                <?= e($srvDetails) ?>
                            </p>
                        <?php endif; ?>

                        <div style="padding-top: 0.65rem; border-top: 1px solid var(--color-border-light, var(--color-border)); font-size: 0.84rem; color: var(--text-muted);">
                            <div><strong style="color: var(--text-primary);"><?= e($campName) ?></strong></div>
                            <?php if ($compName !== ''): ?>
                                <div><?= e($compName) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div>
                        <a href="<?= base_url('website/campaigns/details.php?id=' . (int)$item['campaign_id']) ?>"
                           class="btn btn-primary"
                           style="width: 100%; justify-content: center; padding: 0.6rem 1rem; font-size: 0.88rem; text-decoration: none;">
                            <?= e(__('public_services.view_campaign')) ?>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <?php if ((int)$pagination['total_pages'] > 1): ?>
            <nav style="display: flex; justify-content: center; gap: 0.5rem; margin-top: 2rem; flex-wrap: wrap;" aria-label="Pagination">
                <?php for ($p = 1; $p <= (int)$pagination['total_pages']; $p++): ?>
                    <a href="<?= e($buildServicesPageUrl($p)) ?>"
                       style="padding: 0.45rem 0.85rem; border-radius: var(--radius-sm); border: 1px solid var(--color-border); text-decoration: none; font-weight: 700; font-size: 0.88rem; <?= $p === (int)$pagination['current_page'] ? 'background: var(--color-primary); color: #fff;' : 'color: var(--text-primary);' ?>">
                        <?= $p ?>
                    </a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    <?php else: ?>
        <?= renderEmptyState(
            __('public_services.empty_title'),
            __('public_services.empty_desc'),
            $hasFilters ? __('catalog.clear_filters') : __('nav.campaigns'),
            $hasFilters ? base_url('website/services/index.php') : base_url('website/campaigns/index.php'),
            'no_results'
        ) ?>
    <?php endif; ?>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
