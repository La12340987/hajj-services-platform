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
function renderCampaignCard(array $camp, string $locale = 'ar', ?bool $isFavorited = null): string
{
    $id = (int)($camp['id'] ?? 0);
    $name = e($camp['name'] ?? '');
    $company = e($camp['company_name'] ?? '');
    $category = !empty($camp['category_name']) ? e($camp['category_name']) : e(__('common.not_available'));
    
    // city / region / departure city
    $departureCity = $camp['departure_city'] ?? null;
    $city = $camp['city'] ?? $departureCity;
    $locationParts = array_filter([$camp['region'] ?? null, $city]);
    $location = !empty($locationParts) ? e(implode(' — ', $locationParts)) : null;

    $season = e((string)($camp['season_year'] ?? ''));
    $detailUrl = base_url('website/campaigns/details.php?id=' . $id);

    // Favorite state resolution
    if ($isFavorited === null) {
        $isFavorited = !empty($camp['is_favorite']);
    }

    $favLabel = $isFavorited 
        ? ($locale === 'ar' ? 'إزالة من المفضلة' : 'Remove from favorites')
        : ($locale === 'ar' ? 'إضافة إلى المفضلة' : 'Add to favorites');
    $favClass = $isFavorited ? 'is-favorited' : '';
    $favIcon = icon('heart', 'icon-xs');
    $csrf = function_exists('csrf_token') ? csrf_token() : '';

    $favBtnHtml = <<<HTML
<button type="button" 
        class="card-favorite-btn {$favClass}" 
        data-campaign-id="{$id}"
        data-csrf="{$csrf}"
        aria-label="{$favLabel}" 
        title="{$favLabel}">
    {$favIcon}
</button>
HTML;

    // Featured / Cover image resolution
    $coverUrl = null;
    $coverAlt = $name;
    if (!empty($camp['cover_image']['card_url'])) {
        $coverUrl = $camp['cover_image']['card_url'];
        $coverAlt = !empty($camp['cover_image']['alt_ar']) && $locale === 'ar' ? $camp['cover_image']['alt_ar'] : ($camp['cover_image']['alt_en'] ?? $name);
    } elseif (!empty($camp['cover_image']['thumbnail_url'])) {
        $coverUrl = $camp['cover_image']['thumbnail_url'];
    } elseif (!empty($camp['cover_image']['url'])) {
        $coverUrl = $camp['cover_image']['url'];
    } elseif (!empty($camp['cover_image']['original_url'])) {
        $coverUrl = $camp['cover_image']['original_url'];
    } elseif (!empty($camp['featured_image_url'])) {
        $coverUrl = str_starts_with($camp['featured_image_url'], 'http') ? $camp['featured_image_url'] : asset_url($camp['featured_image_url']);
    }

    $imageHtml = '';
    if ($coverUrl) {
        $imgUrl = e($coverUrl);
        $escapedAlt = e($coverAlt);
        $imageHtml = "<div class=\"campaign-card-media\"><img src=\"{$imgUrl}\" alt=\"{$escapedAlt}\" loading=\"lazy\">{$favBtnHtml}</div>";
    } else {
        $placeholderIcon = icon('image', 'icon-md');
        $imageHtml = "<div class=\"campaign-card-media-placeholder\">{$placeholderIcon}{$favBtnHtml}</div>";
    }

    $priceHtml = '';
    if (!empty($camp['price']['amount'])) {
        $formattedPrice = e($camp['price']['formatted'] ?? number_format((float)$camp['price']['amount'], 2));
        $currencyCode = $camp['price']['currency'] ?? 'SAR';
        $curr = ($currencyCode === 'SAR') ? e(__('common.sar')) : e($currencyCode);
        $priceTrust = renderTrustBadge($camp['price']['status'] ?? 'unverified', null, true);
        $histPriceNote = !empty($camp['is_historical'])
            ? '<div style="font-size: 0.7rem; color: #b45309; font-weight: 700; margin-top: 2px;">' . e(__('historical.price_historical_label')) . '</div>'
            : '';
        $priceHtml = "<div class=\"camp-card-price\"><span class=\"price-val\">{$formattedPrice}</span> <span class=\"price-unit\">{$curr}</span></div>{$histPriceNote}<div class=\"camp-price-badge\">{$priceTrust}</div>";
    } else {
        $notAvail = e(__('common.not_available'));
        $priceHtml = "<div class=\"camp-card-price\"><span class=\"price-val-muted\">{$notAvail}</span></div>";
    }

    $summaryBadge = renderTrustBadge($camp['verification_summary'] ?? 'unverified', null, true);

    $permitChip = '';
    if (!empty($camp['permit_number_status'])) {
        $permitBadge = !empty($camp['is_historical'])
            ? '<span class="badge" style="background: rgba(180,83,9,0.12); color: #92400e; font-size: 0.7rem; padding: 0.1rem 0.35rem;">' . e(__('historical.permit_past_badge')) . '</span>'
            : renderTrustBadge($camp['permit_number_status'], null, true);
        $permitChip = "<span class=\"meta-pill\" title=\"" . e(__('details.permit')) . "\">" . icon('shield-check', 'meta-icon') . " " . e(__('details.permit')) . ": {$permitBadge}</span>";
    }

    $locChip = $location ? "<span class=\"meta-pill\">" . icon('map-pin', 'meta-icon') . " {$location}</span>" : '';
    $seasonChip = $season ? "<span class=\"meta-pill\">" . icon('calendar', 'meta-icon') . " " . e(__('season.badge', ['year' => $season])) . "</span>" : '';

    $historicalBadge = '';
    if (!empty($camp['is_historical'])) {
        $histText = e(__('historical.previous_season_card_badge'));
        $historicalBadge = "<span class=\"badge badge-historical\" style=\"background: rgba(180, 83, 9, 0.12); color: #b45309; border: 1px solid rgba(180, 83, 9, 0.3); font-size: 0.72rem; padding: 0.2rem 0.5rem; border-radius: 4px; font-weight: 600;\">" . icon('clock', 'icon-xs') . " {$histText}</span>";
    }

    $compareLabel = e(__('catalog.add_to_compare'));
    $detailsLabel = e(__('catalog.view_details'));
    $escapedName = e(addslashes($camp['name'] ?? ''));

    return <<<HTML
<article class="card campaign-card" id="camp-card-{$id}">
    {$imageHtml}
    <div class="campaign-card-header">
        <div class="campaign-header-top">
            <div style="display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">
                <span class="badge badge-gold">{$category}</span>
                {$historicalBadge}
            </div>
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
                   value="{$id}"
                   data-campaign-id="{$id}"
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
