<?php
declare(strict_types=1);

require_once __DIR__ . '/icons.php';
require_once __DIR__ . '/trust_badge.php';

/**
 * Reusable Campaign Card Component (Phase 3.5)
 * Renders ONLY real DTO/database values. Missing data renders honest 'غير متوفر' / 'Not available'.
 *
 * @param array $camp Normalized campaign DTO
 * @param string $locale 'ar' | 'en'
 */
function renderCampaignCard(array $camp, string $locale = 'ar'): string
{
    $id = (int)($camp['id'] ?? 0);
    $name = e($camp['name'] ?? '');
    $company = e($camp['company_name'] ?? '');
    $category = !empty($camp['category_name']) ? e($camp['category_name']) : e(__('common.not_available'));
    
    // city / region
    $locationParts = array_filter([$camp['region'] ?? null, $camp['city'] ?? null]);
    $location = !empty($locationParts) ? e(implode(' — ', $locationParts)) : null;

    $season = e((string)($camp['season_year'] ?? ''));
    $detailUrl = base_url('website/campaigns/details.php?id=' . $id);

    // Featured image if available
    $imageHtml = '';
    if (!empty($camp['featured_image_url'])) {
        $imgUrl = e($camp['featured_image_url']);
        $imageHtml = "<div class=\"campaign-card-media\" style=\"max-height: 180px; overflow: hidden; border-top-left-radius: var(--radius-lg); border-top-right-radius: var(--radius-lg);\"><img src=\"{$imgUrl}\" alt=\"{$name}\" style=\"width: 100%; height: 180px; object-fit: cover; display: block;\" loading=\"lazy\"></div>";
    }

    $priceHtml = '';
    if (!empty($camp['price']['amount'])) {
        $formattedPrice = e($camp['price']['formatted'] ?? number_format((float)$camp['price']['amount'], 2));
        $currencyCode = $camp['price']['currency'] ?? 'SAR';
        $curr = ($currencyCode === 'SAR') ? e(__('common.sar')) : e($currencyCode);
        $priceTrust = renderTrustBadge($camp['price']['status'] ?? 'unverified', null, true);
        $priceHtml = "<div class=\"camp-card-price\"><span class=\"price-val\">{$formattedPrice}</span> <span class=\"price-unit\">{$curr}</span></div><div class=\"camp-price-badge\">{$priceTrust}</div>";
    } else {
        $notAvail = e(__('common.not_available'));
        $priceHtml = "<div class=\"camp-card-price\"><span class=\"price-val-muted\">{$notAvail}</span></div>";
    }

    $summaryBadge = renderTrustBadge($camp['verification_summary'] ?? 'unverified', null, true);

    $permitChip = '';
    if (!empty($camp['permit_number_status'])) {
        $permitBadge = renderTrustBadge($camp['permit_number_status'], null, true);
        $permitChip = "<span class=\"meta-pill\" title=\"" . e(__('details.permit')) . "\">" . icon('shield-check', 'meta-icon') . " " . e(__('details.permit')) . ": {$permitBadge}</span>";
    }

    $locChip = $location ? "<span class=\"meta-pill\">" . icon('map-pin', 'meta-icon') . " {$location}</span>" : '';
    $seasonChip = $season ? "<span class=\"meta-pill\">" . icon('calendar', 'meta-icon') . " " . e(__('season.badge', ['year' => $season])) . "</span>" : '';

    $compareLabel = e(__('catalog.add_to_compare'));
    $detailsLabel = e(__('catalog.view_details'));
    $escapedName = e(addslashes($camp['name'] ?? ''));

    return <<<HTML
<article class="card campaign-card" id="camp-card-{$id}">
    {$imageHtml}
    <div class="campaign-card-header">
        <div class="campaign-header-top">
            <span class="badge badge-gold">{$category}</span>
            <div class="campaign-trust-badge">{$summaryBadge}</div>
        </div>
        <h3 class="campaign-card-title">
            <a href="{$detailUrl}">{$name}</a>
        </h3>
        <div class="campaign-card-company">{$company}</div>
    </div>

    <div class="campaign-card-body">
        <div class="campaign-price-panel">
            {$priceHtml}
        </div>
        <div class="campaign-meta-pills">
            {$locChip}
            {$seasonChip}
            {$permitChip}
        </div>
    </div>

    <div class="campaign-card-footer">
        <label class="compare-toggle-label" for="compare-chk-{$id}">
            <input type="checkbox" 
                   id="compare-chk-{$id}" 
                   class="compare-checkbox" 
                   onchange="handleCompareToggle({$id}, '{$escapedName}')"
                   aria-label="{$compareLabel}">
            <span>{$compareLabel}</span>
        </label>
        <a href="{$detailUrl}" class="btn btn-primary btn-sm">
            {$detailsLabel}
        </a>
    </div>
</article>
HTML;
}
