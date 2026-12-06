<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/bootstrap.php';

$pageTitle = __('compare.title');
require_once dirname(__DIR__) . '/includes/header.php';

use HajjPlatform\Services\CampaignService;

$rawIds = $_GET['ids'] ?? '';
$idArray = array_filter(explode(',', (string)$rawIds), fn($id) => is_numeric($id) && (int)$id > 0);
$idArray = array_map('intval', array_slice($idArray, 0, 3)); // Max 3 campaigns (Rule #20)

$campaignService = new CampaignService();
$comparedCampaigns = [];

foreach ($idArray as $cId) {
    $detail = $campaignService->getPublicDetails($cId);
    if ($detail) {
        $comparedCampaigns[] = $detail;
    }
}

$hasEnoughToCompare = count($comparedCampaigns) >= 2;
$campaignCount = count($comparedCampaigns);

$seasons = array_unique(array_filter(array_map(fn($c) => $c['season_year'] ?? null, $comparedCampaigns)));
$isCrossSeason = count($seasons) > 1;

// Helper for neutral difference detection
function checkAttrDiff(array $campaigns, callable $extractor): bool {
    $vals = [];
    foreach ($campaigns as $c) {
        $v = $extractor($c);
        $vals[] = is_scalar($v) ? (string)$v : serialize($v);
    }
    return count(array_unique($vals)) > 1;
}
?>

<div class="container container-wide compare-page-container">
    <?php if ($hasEnoughToCompare): ?>
        <!-- A. Compact Comparison Toolbar -->
        <div class="compare-toolbar">
            <div class="compare-toolbar-info">
                <span class="compare-count-badge">
                    <?= icon('scale', 'icon-xs') ?>
                    <span><?= $isRtl ? 'مقارنة ' . $campaignCount . ' حملات مختارة' : 'Comparing ' . $campaignCount . ' Selected Campaigns' ?></span>
                </span>
                <span class="compare-toolbar-hint">
                    <?= $isRtl ? 'بيانات حقيقية موثقة ومحايدة جنباً إلى جنب' : 'Verified, neutral data side-by-side' ?>
                </span>
            </div>
            <div class="compare-toolbar-actions">
                <a href="<?= base_url('website/campaigns/index.php') ?>" class="btn btn-outline btn-sm">
                    <?= icon('plus', 'icon-xs') ?>
                    <span><?= $isRtl ? 'اختيار حملات أخرى' : 'Choose Other Campaigns' ?></span>
                </a>
                <a href="<?= base_url('website/compare/index.php') ?>" class="btn btn-ghost btn-sm text-muted" onclick="clearAllCompare();">
                    <?= icon('refresh', 'icon-xs') ?>
                    <span><?= $isRtl ? 'إعادة ضبط' : 'Reset All' ?></span>
                </a>
            </div>
        </div>

        <?php if ($isCrossSeason): ?>
            <!-- Cross-Season Informational Notice -->
            <div class="cross-season-notice" style="background: rgba(180, 83, 9, 0.08); border: 1px solid rgba(180, 83, 9, 0.3); border-radius: var(--radius-md); padding: 0.9rem 1.25rem; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.75rem;">
                <div style="color: #b45309; flex-shrink: 0;">
                    <?= icon('clock', 'icon-md') ?>
                </div>
                <div style="font-size: 0.92rem; color: #92400e; line-height: 1.5; font-weight: 600;">
                    <?= e(__('historical.cross_season_notice')) ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- B & C. Desktop Comparison Matrix Table -->
        <div class="comparison-matrix-wrapper">
            <table class="comparison-matrix" style="--campaign-count: <?= $campaignCount ?>; --criteria-width: 200px;">
                <colgroup>
                    <col class="col-criteria" style="width: 200px;">
                    <?php foreach ($comparedCampaigns as $c): ?>
                        <col class="col-campaign" style="width: <?= $campaignCount === 2 ? 'calc((100% - 200px) / 2)' : 'calc((100% - 200px) / 3)' ?>;">
                    <?php endforeach; ?>
                </colgroup>
                <thead>
                    <tr>
                        <th class="sticky-attr">
                            <div class="criteria-header-inner">
                                <span class="criteria-header-title"><?= $isRtl ? 'المعايير والمواصفات' : 'Criteria & Specs' ?></span>
                                <span class="criteria-header-subtitle"><?= $isRtl ? 'مقارنة دقيقة ومحايدة' : 'Accurate & Neutral' ?></span>
                            </div>
                        </th>
                        <?php foreach ($comparedCampaigns as $c): ?>
                            <?php 
                                $remainingForC = array_values(array_filter($idArray, fn($id) => $id !== $c['id']));
                                $removeUrl = empty($remainingForC) 
                                    ? base_url('website/compare/index.php') 
                                    : base_url('website/compare/index.php?ids=' . implode(',', $remainingForC));
                                
                                $coverUrl = null;
                                if (!empty($c['cover_image']['url'])) {
                                    $coverUrl = $c['cover_image']['url'];
                                } elseif (!empty($c['featured_image_url'])) {
                                    $coverUrl = (str_starts_with($c['featured_image_url'], 'http') || str_starts_with($c['featured_image_url'], '/'))
                                        ? $c['featured_image_url']
                                        : base_url($c['featured_image_url']);
                                }
                            ?>
                            <th class="campaign-col-header">
                                <div class="col-header-inner">
                                    <div class="col-header-top">
                                        <span class="col-header-company"><?= e($c['company']['name']) ?></span>
                                        <a href="<?= $removeUrl ?>" onclick="handleCompareRemove(<?= $c['id'] ?>);" class="col-header-remove" title="<?= $isRtl ? 'إزالة' : 'Remove' ?>" aria-label="<?= $isRtl ? 'إزالة من المقارنة' : 'Remove from comparison' ?>">
                                            <?= icon('x', 'icon-xs') ?>
                                        </a>
                                    </div>
                                    <div class="col-header-media">
                                        <div class="col-header-fallback">
                                            <?= icon('kaaba', 'icon-lg') ?>
                                        </div>
                                        <?php if ($coverUrl): ?>
                                            <img src="<?= e($coverUrl) ?>" alt="<?= e($c['name']) ?>" onerror="this.style.display='none';">
                                        <?php endif; ?>
                                    </div>
                                    <h3 class="col-header-title" title="<?= e($c['name']) ?>">
                                        <?= e($c['name']) ?>
                                    </h3>
                                    <div style="font-size: 0.78rem; color: var(--color-gold); font-weight: 700; margin-top: -0.2rem;">
                                        <?= !empty($c['category']['name']) ? e($c['category']['name']) : '' ?>
                                    </div>
                                    <div style="display: flex; align-items: center; justify-content: center; gap: 0.35rem; margin-top: 0.35rem; flex-wrap: wrap;">
                                        <span class="badge badge-emerald" style="font-size: 0.72rem; padding: 0.15rem 0.45rem;">
                                            <?= icon('calendar', 'icon-xs') ?>
                                            <?= e(__('season.badge', ['year' => $c['season_year']])) ?>
                                        </span>
                                        <?php if (!empty($c['is_historical'])): ?>
                                            <span class="badge" style="font-size: 0.7rem; padding: 0.15rem 0.45rem; background: rgba(180, 83, 9, 0.12); color: #b45309; border: 1px solid rgba(180, 83, 9, 0.3);">
                                                <?= $isRtl ? 'موسم سابق' : 'Previous' ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-header-trust">
                                        <?= renderTrustBadge($c['verification']['summary_status'], null, true) ?>
                                    </div>
                                    <div class="col-header-pricing">
                                        <?php if ($c['pricing']['amount'] !== null): ?>
                                            <span class="col-price-value"><?= e($c['pricing']['formatted']) ?></span>
                                            <span class="col-price-currency"><?= e(__('common.sar')) ?></span>
                                            <?php if (!empty($c['is_historical'])): ?>
                                                <div style="font-size: 0.68rem; color: #b45309; font-weight: 700; margin-top: 2px;">
                                                    <?= e(__('historical.price_historical_label')) ?>
                                                </div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="matrix-na"><?= e(__('common.not_available')) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-header-actions">
                                        <a href="<?= base_url('website/campaigns/details.php?id=' . $c['id']) ?>" class="btn btn-primary col-cta-btn">
                                            <span><?= e(__('catalog.view_details')) ?></span>
                                            <?= icon($isRtl ? 'arrow-left' : 'arrow-right', 'icon-xs') ?>
                                        </a>
                                    </div>
                                </div>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <!-- Section 1: Basic Information -->
                    <tr class="matrix-section-row">
                        <th colspan="<?= $campaignCount + 1 ?>">
                            <span class="section-title-wrap">
                                <?= icon('clipboard', 'icon-xs') ?>
                                <span><?= $isRtl ? 'المعلومات الأساسية' : 'Basic Information' ?></span>
                            </span>
                        </th>
                    </tr>
                    <?php $diffCat = checkAttrDiff($comparedCampaigns, fn($x) => $x['category']['name'] ?? ''); ?>
                    <tr class="<?= $diffCat ? 'has-diff' : '' ?>">
                        <td class="sticky-attr">
                            <?= e(__('compare.category')) ?>
                            <?php if ($diffCat): ?><span class="diff-badge"><?= $isRtl ? 'اختلاف' : 'Diff' ?></span><?php endif; ?>
                        </td>
                        <?php foreach ($comparedCampaigns as $c): ?>
                            <td class="matrix-cell">
                                <?= !empty($c['category']['name']) ? '<span class="badge-gold-sm">' . e($c['category']['name']) . '</span>' : '<span class="matrix-na">' . e(__('common.not_available')) . '</span>' ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    <?php $diffSeason = checkAttrDiff($comparedCampaigns, fn($x) => (string)($x['season_year'] ?? '')); ?>
                    <tr class="<?= $diffSeason ? 'has-diff' : '' ?>">
                        <td class="sticky-attr">
                            <?= $isRtl ? 'موسم الحج' : 'Hajj Season' ?>
                            <?php if ($diffSeason): ?><span class="diff-badge"><?= $isRtl ? 'اختلاف مواسم' : 'Diff Seasons' ?></span><?php endif; ?>
                        </td>
                        <?php foreach ($comparedCampaigns as $c): ?>
                            <td class="matrix-cell">
                                <span style="font-weight: 700; color: var(--color-primary); font-variant-numeric: tabular-nums;">
                                    <?= (int)$c['season_year'] ?>م
                                </span>
                                <?php if (!empty($c['is_historical'])): ?>
                                    <span class="badge" style="font-size: 0.7rem; background: rgba(180, 83, 9, 0.1); color: #b45309; padding: 0.1rem 0.35rem; margin-inline-start: 0.3rem;">
                                        <?= $isRtl ? 'موسم سابق' : 'Previous' ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    <?php $diffCity = checkAttrDiff($comparedCampaigns, fn($x) => $x['location']['city'] ?? ''); ?>
                    <tr class="<?= $diffCity ? 'has-diff' : '' ?>">
                        <td class="sticky-attr">
                            <?= $isRtl ? 'مدينة المغادرة' : 'Departure City' ?>
                            <?php if ($diffCity): ?><span class="diff-badge"><?= $isRtl ? 'اختلاف' : 'Diff' ?></span><?php endif; ?>
                        </td>
                        <?php foreach ($comparedCampaigns as $c): ?>
                            <td class="matrix-cell">
                                <?= !empty($c['location']['city']) ? e($c['location']['city']) : '<span class="matrix-na">' . e(__('common.not_available')) . '</span>' ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    <?php $diffPrice = checkAttrDiff($comparedCampaigns, fn($x) => $x['pricing']['amount'] ?? ''); ?>
                    <tr class="<?= $diffPrice ? 'has-diff' : '' ?>">
                        <td class="sticky-attr">
                            <?= e(__('compare.price')) ?>
                            <?php if ($diffPrice): ?><span class="diff-badge"><?= $isRtl ? 'اختلاف' : 'Diff' ?></span><?php endif; ?>
                        </td>
                        <?php foreach ($comparedCampaigns as $c): ?>
                            <td class="matrix-cell">
                                <?php if ($c['pricing']['amount'] !== null): ?>
                                    <div class="matrix-price">
                                        <strong><?= e($c['pricing']['formatted']) ?></strong>
                                        <small><?= e(__('common.sar')) ?></small>
                                    </div>
                                    <?php if (!empty($c['is_historical'])): ?>
                                        <div style="font-size: 0.7rem; color: #b45309; font-weight: 700; margin-top: 0.25rem;">
                                            <?= e(__('historical.price_historical_label')) ?>
                                        </div>
                                    <?php endif; ?>
                                    <div style="margin-top: 0.35rem;">
                                        <?= renderTrustBadge($c['pricing']['status'], null, true) ?>
                                    </div>
                                <?php else: ?>
                                    <span class="matrix-na"><?= e(__('common.not_available')) ?></span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <td class="sticky-attr"><?= e(__('compare.permit')) ?></td>
                        <?php foreach ($comparedCampaigns as $c): ?>
                            <td class="matrix-cell">
                                <?php if (!empty($c['permit']['number'])): ?>
                                    <span class="matrix-permit-num"><?= e($c['permit']['number']) ?></span>
                                    <?php if ($c['permit']['is_verified']): ?>
                                        <span class="badge-emerald-sm" style="margin-inline-start: 0.35rem;"><?= $isRtl ? 'موثق' : 'Verified' ?></span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="matrix-na"><?= e(__('common.not_available')) ?></span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>

                    <!-- Section 2: Accommodation -->
                    <tr class="matrix-section-row">
                        <th colspan="<?= $campaignCount + 1 ?>">
                            <span class="section-title-wrap">
                                <?= icon('building', 'icon-xs') ?>
                                <span><?= e(__('details.housing_tab')) ?></span>
                            </span>
                        </th>
                    </tr>
                    <tr>
                        <td class="sticky-attr"><?= $isRtl ? 'مواقع السكن والمنشآت' : 'Housing & Locations' ?></td>
                        <?php foreach ($comparedCampaigns as $c): ?>
                            <td class="matrix-cell">
                                <?php if (!empty($c['housing'])): ?>
                                    <div class="housing-mini-cards">
                                        <?php foreach ($c['housing'] as $h): ?>
                                            <div class="housing-mini-card">
                                                <div class="housing-card-header">
                                                    <span class="housing-loc-pill"><?= e($h['location_name']) ?></span>
                                                    <?php if (!empty($h['type'])): ?>
                                                        <span class="housing-type-label"><?= e($h['type']) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="housing-card-name"><?= e($h['accommodation_name']) ?></div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="matrix-na"><?= e(__('common.not_available')) ?></span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <td class="sticky-attr"><?= $isRtl ? 'نوع الغرفة والسعة' : 'Room Type & Capacity' ?></td>
                        <?php foreach ($comparedCampaigns as $c): ?>
                            <td class="matrix-cell">
                                <?php 
                                    $roomDetails = [];
                                    foreach ($c['housing'] ?? [] as $h) {
                                        $parts = [];
                                        if (!empty($h['room_type'])) $parts[] = $h['room_type'];
                                        if (!empty($h['room_capacity'])) $parts[] = $h['room_capacity'] . ' ' . ($isRtl ? 'أفراد' : 'persons');
                                        if (!empty($parts)) {
                                            $roomDetails[] = $h['location_name'] . ': ' . implode(' - ', $parts);
                                        }
                                    }
                                ?>
                                <?php if (!empty($roomDetails)): ?>
                                    <ul class="matrix-simple-list">
                                        <?php foreach ($roomDetails as $rd): ?>
                                            <li><?= e($rd) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else: ?>
                                    <span class="matrix-na"><?= e(__('common.not_available')) ?></span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <td class="sticky-attr"><?= $isRtl ? 'المسافة والمرافق' : 'Distance & Facilities' ?></td>
                        <?php foreach ($comparedCampaigns as $c): ?>
                            <td class="matrix-cell">
                                <?php 
                                    $distDetails = [];
                                    foreach ($c['housing'] ?? [] as $h) {
                                        $parts = [];
                                        if (!empty($h['distance'])) $parts[] = $h['distance'];
                                        if (!empty($h['air_conditioning'])) $parts[] = $h['air_conditioning'];
                                        if (!empty($parts)) {
                                            $distDetails[] = $h['location_name'] . ': ' . implode(' • ', $parts);
                                        }
                                    }
                                ?>
                                <?php if (!empty($distDetails)): ?>
                                    <ul class="matrix-simple-list">
                                        <?php foreach ($distDetails as $dd): ?>
                                            <li><?= e($dd) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else: ?>
                                    <span class="matrix-na"><?= e(__('common.not_available')) ?></span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>

                    <!-- Section 3: Transportation -->
                    <tr class="matrix-section-row">
                        <th colspan="<?= $campaignCount + 1 ?>">
                            <span class="section-title-wrap">
                                <?= icon('bus', 'icon-xs') ?>
                                <span><?= e(__('details.transport_tab')) ?></span>
                            </span>
                        </th>
                    </tr>
                    <?php $diffMode = checkAttrDiff($comparedCampaigns, fn($x) => implode(',', array_unique(array_filter(array_map(fn($t) => $t['mode_name'], $x['transportation'] ?? []))))); ?>
                    <tr class="<?= $diffMode ? 'has-diff' : '' ?>">
                        <td class="sticky-attr">
                            <?= $isRtl ? 'وسيلة النقل' : 'Transport Mode' ?>
                            <?php if ($diffMode): ?><span class="diff-badge"><?= $isRtl ? 'اختلاف' : 'Diff' ?></span><?php endif; ?>
                        </td>
                        <?php foreach ($comparedCampaigns as $c): ?>
                            <td class="matrix-cell">
                                <?php 
                                    $modes = array_unique(array_filter(array_map(fn($t) => $t['mode_name'], $c['transportation'] ?? [])));
                                ?>
                                <?php if (!empty($modes)): ?>
                                    <div class="matrix-chips-wrap">
                                        <?php foreach ($modes as $m): ?>
                                            <span class="badge-emerald-sm"><?= e($m) ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="matrix-na"><?= e(__('common.not_available')) ?></span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <td class="sticky-attr"><?= $isRtl ? 'المسارات ومحطات التنقل' : 'Routes & Travel' ?></td>
                        <?php foreach ($comparedCampaigns as $c): ?>
                            <td class="matrix-cell">
                                <?php if (!empty($c['transportation'])): ?>
                                    <div class="transport-mini-cards">
                                        <?php foreach ($c['transportation'] as $t): ?>
                                            <div class="transport-mini-card">
                                                <div class="transport-route">
                                                    <strong><?= e($t['origin']) ?></strong>
                                                    <span class="route-arrow"><?= $isRtl ? '←' : '→' ?></span>
                                                    <strong><?= e($t['destination']) ?></strong>
                                                </div>
                                                <div class="transport-meta text-muted">
                                                    <span><?= e($t['mode_name']) ?></span>
                                                    <?php if (!empty($t['vehicle_type'])): ?> • <span><?= e($t['vehicle_type']) ?></span><?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="matrix-na"><?= e(__('common.not_available')) ?></span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>

                    <!-- Section 4: Meals -->
                    <tr class="matrix-section-row">
                        <th colspan="<?= $campaignCount + 1 ?>">
                            <span class="section-title-wrap">
                                <?= icon('coffee', 'icon-xs') ?>
                                <span><?= e(__('details.meals_tab')) ?></span>
                            </span>
                        </th>
                    </tr>
                    <tr>
                        <td class="sticky-attr"><?= $isRtl ? 'وجبات الإعاشة' : 'Catering / Meals' ?></td>
                        <?php foreach ($comparedCampaigns as $c): ?>
                            <td class="matrix-cell">
                                <?php if (!empty($c['meals'])): ?>
                                    <div class="meals-mini-list">
                                        <?php foreach ($c['meals'] as $m): ?>
                                            <div class="meal-mini-card">
                                                <span class="meal-name"><?= e($m['name']) ?></span>
                                                <?php if (!empty($m['type_name'])): ?>
                                                    <span class="meal-type-pill"><?= e($m['type_name']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="matrix-na"><?= e(__('common.not_available')) ?></span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>

                    <!-- Section 5: Additional Services -->
                    <tr class="matrix-section-row">
                        <th colspan="<?= $campaignCount + 1 ?>">
                            <span class="section-title-wrap">
                                <?= icon('star', 'icon-xs') ?>
                                <span><?= $isRtl ? 'الخدمات الإضافية المشمولة' : 'Included Services' ?></span>
                            </span>
                        </th>
                    </tr>
                    <tr>
                        <td class="sticky-attr"><?= $isRtl ? 'الخدمات المشمولة' : 'Included Services' ?></td>
                        <?php foreach ($comparedCampaigns as $c): ?>
                            <td class="matrix-cell">
                                <?php 
                                    $includedServices = array_filter($c['services'] ?? [], fn($s) => !empty($s['is_included']));
                                ?>
                                <?php if (!empty($includedServices)): ?>
                                    <div class="service-chips-grid">
                                        <?php foreach ($includedServices as $s): ?>
                                            <span class="service-chip">
                                                <?= icon('check', 'icon-xs') ?>
                                                <span><?= e($s['name']) ?></span>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="matrix-na"><?= e(__('common.not_available')) ?></span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>

                    <!-- Section 6: Verification & Registration -->
                    <tr class="matrix-section-row">
                        <th colspan="<?= $campaignCount + 1 ?>">
                            <span class="section-title-wrap">
                                <?= icon('shield-check', 'icon-xs') ?>
                                <span><?= $isRtl ? 'التوثيق والتسجيل الرسمي' : 'Trust & Registration' ?></span>
                            </span>
                        </th>
                    </tr>
                    <tr>
                        <td class="sticky-attr"><?= e(__('compare.verification')) ?></td>
                        <?php foreach ($comparedCampaigns as $c): ?>
                            <td class="matrix-cell">
                                <?= renderTrustBadge($c['verification']['summary_status'], null, false) ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <td class="sticky-attr"><?= e(__('compare.registration')) ?></td>
                        <?php foreach ($comparedCampaigns as $c): ?>
                            <td class="matrix-cell">
                                <?php if ($c['external_registration']['is_available']): ?>
                                    <a href="<?= e($c['external_registration']['url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm" style="width: 100%;">
                                        <span><?= e(__('details.official_registration_cta')) ?></span>
                                        <?= icon('external-link', 'icon-xs') ?>
                                    </a>
                                <?php else: ?>
                                    <span class="matrix-na"><?= e(__('details.official_registration_unavailable')) ?></span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <td class="sticky-attr"><?= $isRtl ? 'التواصل الرسمي' : 'Official Contact' ?></td>
                        <?php foreach ($comparedCampaigns as $c): ?>
                            <td class="matrix-cell">
                                <?php 
                                    $hasPhone = !empty($c['official_contact']['phone']);
                                    $hasEmail = !empty($c['official_contact']['email']);
                                ?>
                                <?php if ($hasPhone || $hasEmail): ?>
                                    <div style="font-size: 0.85rem; line-height: 1.6;">
                                        <?php if ($hasPhone): ?>
                                            <div><span class="text-muted"><?= $isRtl ? 'الهاتف:' : 'Phone:' ?></span> <span dir="ltr"><?= e($c['official_contact']['phone']) ?></span></div>
                                        <?php endif; ?>
                                        <?php if ($hasEmail): ?>
                                            <div><span class="text-muted"><?= $isRtl ? 'البريد:' : 'Email:' ?></span> <?= e($c['official_contact']['email']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="matrix-na"><?= e(__('common.not_available')) ?></span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <td class="sticky-attr"><?= $isRtl ? 'آخر تحديث للبيانات' : 'Last Updated' ?></td>
                        <?php foreach ($comparedCampaigns as $c): ?>
                            <td class="matrix-cell">
                                <?php if (!empty($c['last_updated'])): ?>
                                    <span class="text-muted" style="font-size: 0.85rem;"><?= date('Y-m-d', strtotime($c['last_updated'])) ?></span>
                                <?php else: ?>
                                    <span class="matrix-na"><?= e(__('common.not_available')) ?></span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- D. Dedicated Mobile Attribute Blocks (< 768px) -->
        <div class="compare-mobile-view">
            <!-- Mobile Selected Campaigns Strip Cards -->
            <div class="mobile-campaigns-strip">
                <div class="mobile-strip-header">
                    <span><?= $isRtl ? 'الحملات المختارة للمقارنة' : 'Selected Campaigns' ?></span>
                    <span class="badge-emerald-sm"><?= $campaignCount ?> <?= $isRtl ? 'حملات' : 'campaigns' ?></span>
                </div>
                <div class="mobile-strip-cards" style="grid-template-columns: repeat(<?= $campaignCount ?>, minmax(0, 1fr));">
                    <?php foreach ($comparedCampaigns as $c): ?>
                        <?php 
                            $remainingForC = array_values(array_filter($idArray, fn($id) => $id !== $c['id']));
                            $removeUrl = empty($remainingForC) 
                                ? base_url('website/compare/index.php') 
                                : base_url('website/compare/index.php?ids=' . implode(',', $remainingForC));
                            
                            $coverUrl = null;
                            if (!empty($c['cover_image']['url'])) {
                                $coverUrl = $c['cover_image']['url'];
                            } elseif (!empty($c['featured_image_url'])) {
                                $coverUrl = (str_starts_with($c['featured_image_url'], 'http') || str_starts_with($c['featured_image_url'], '/'))
                                    ? $c['featured_image_url']
                                    : base_url($c['featured_image_url']);
                            }
                        ?>
                        <div class="mobile-strip-card">
                            <a href="<?= $removeUrl ?>" onclick="handleCompareRemove(<?= $c['id'] ?>);" class="mobile-strip-remove" title="<?= $isRtl ? 'إزالة' : 'Remove' ?>" aria-label="<?= $isRtl ? 'إزالة' : 'Remove' ?>">
                                <?= icon('x', 'icon-xs') ?>
                            </a>
                            <div class="mobile-strip-media">
                                <div class="col-header-fallback">
                                    <?= icon('kaaba', 'icon-md') ?>
                                </div>
                                <?php if ($coverUrl): ?>
                                    <img src="<?= e($coverUrl) ?>" alt="<?= e($c['name']) ?>" onerror="this.style.display='none';">
                                <?php endif; ?>
                            </div>
                            <div class="mobile-strip-name" title="<?= e($c['name']) ?>"><?= e($c['name']) ?></div>
                            <div style="font-size: 0.72rem; color: var(--text-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                <?= e($c['company']['name']) ?>
                            </div>
                            <div style="display: flex; align-items: center; gap: 0.25rem; margin-top: 0.15rem; flex-wrap: wrap;">
                                <span class="badge badge-emerald" style="font-size: 0.65rem; padding: 0.1rem 0.35rem;">
                                    <?= (int)$c['season_year'] ?>م
                                </span>
                                <?php if (!empty($c['is_historical'])): ?>
                                    <span class="badge" style="font-size: 0.62rem; padding: 0.05rem 0.25rem; background: rgba(180, 83, 9, 0.12); color: #b45309;">
                                        <?= $isRtl ? 'سابق' : 'Prev' ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="mobile-strip-price">
                                <?php if ($c['pricing']['amount'] !== null): ?>
                                    <strong><?= e($c['pricing']['formatted']) ?></strong> <small style="font-size: 0.7rem; color: var(--text-muted);"><?= e(__('common.sar')) ?></small>
                                <?php else: ?>
                                    <span class="matrix-na"><?= e(__('common.not_available')) ?></span>
                                <?php endif; ?>
                            </div>
                            <a href="<?= base_url('website/campaigns/details.php?id=' . $c['id']) ?>" class="btn btn-outline btn-xs" style="margin-top: auto; padding: 0.25rem 0.4rem; font-size: 0.72rem; width: 100%; text-align: center;">
                                <?= e(__('catalog.view_details')) ?>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Mobile Attribute Blocks Section 1: Basic Information -->
            <div class="mobile-section-block">
                <div class="mobile-section-header">
                    <?= icon('clipboard', 'icon-xs') ?>
                    <span><?= $isRtl ? 'المعلومات الأساسية' : 'Basic Information' ?></span>
                </div>

                <!-- Season Attribute Card -->
                <?php $mDiffSeason = checkAttrDiff($comparedCampaigns, fn($x) => (string)($x['season_year'] ?? '')); ?>
                <div class="mobile-attr-card <?= $mDiffSeason ? 'has-diff' : '' ?>">
                    <div class="mobile-attr-header">
                        <span><?= $isRtl ? 'موسم الحج' : 'Hajj Season' ?></span>
                        <?php if ($mDiffSeason): ?><span class="diff-badge"><?= $isRtl ? 'اختلاف مواسم' : 'Diff Seasons' ?></span><?php endif; ?>
                    </div>
                    <div class="mobile-attr-entries">
                        <?php foreach ($comparedCampaigns as $c): ?>
                            <div class="mobile-attr-entry">
                                <span class="mobile-entry-camp-pill">
                                    <?= icon('kaaba', 'icon-xs') ?>
                                    <span><?= e($c['name']) ?></span>
                                </span>
                                <div class="mobile-entry-value">
                                    <strong style="color: var(--color-primary); font-size: 0.95rem; font-variant-numeric: tabular-nums;">
                                        <?= (int)$c['season_year'] ?>م
                                    </strong>
                                    <?php if (!empty($c['is_historical'])): ?>
                                        <span class="badge" style="font-size: 0.7rem; background: rgba(180, 83, 9, 0.1); color: #b45309; padding: 0.1rem 0.35rem; margin-inline-start: 0.3rem;">
                                            <?= $isRtl ? 'موسم سابق' : 'Previous' ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Price Attribute Card -->
                <?php $mDiffPrice = checkAttrDiff($comparedCampaigns, fn($x) => $x['pricing']['amount'] ?? ''); ?>
                <div class="mobile-attr-card <?= $mDiffPrice ? 'has-diff' : '' ?>">
                    <div class="mobile-attr-header">
                        <span><?= e(__('compare.price')) ?></span>
                        <?php if ($mDiffPrice): ?><span class="diff-badge"><?= $isRtl ? 'اختلاف' : 'Diff' ?></span><?php endif; ?>
                    </div>
                    <div class="mobile-attr-entries">
                        <?php foreach ($comparedCampaigns as $c): ?>
                            <div class="mobile-attr-entry">
                                <span class="mobile-entry-camp-pill">
                                    <?= icon('kaaba', 'icon-xs') ?>
                                    <span><?= e($c['name']) ?></span>
                                </span>
                                <div class="mobile-entry-value">
                                    <?php if ($c['pricing']['amount'] !== null): ?>
                                        <strong style="color: var(--color-primary); font-size: 1rem;"><?= e($c['pricing']['formatted']) ?></strong>
                                        <small><?= e(__('common.sar')) ?></small>
                                    <?php else: ?>
                                        <span class="matrix-na"><?= e(__('common.not_available')) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Category Attribute Card -->
                <?php $mDiffCat = checkAttrDiff($comparedCampaigns, fn($x) => $x['category']['name'] ?? ''); ?>
                <div class="mobile-attr-card <?= $mDiffCat ? 'has-diff' : '' ?>">
                    <div class="mobile-attr-header">
                        <span><?= e(__('compare.category')) ?></span>
                        <?php if ($mDiffCat): ?><span class="diff-badge"><?= $isRtl ? 'اختلاف' : 'Diff' ?></span><?php endif; ?>
                    </div>
                    <div class="mobile-attr-entries">
                        <?php foreach ($comparedCampaigns as $c): ?>
                            <div class="mobile-attr-entry">
                                <span class="mobile-entry-camp-pill">
                                    <?= icon('kaaba', 'icon-xs') ?>
                                    <span><?= e($c['name']) ?></span>
                                </span>
                                <div class="mobile-entry-value">
                                    <?= !empty($c['category']['name']) ? '<span class="badge-gold-sm">' . e($c['category']['name']) . '</span>' : '<span class="matrix-na">' . e(__('common.not_available')) . '</span>' ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Departure City Card -->
                <?php $mDiffCity = checkAttrDiff($comparedCampaigns, fn($x) => $x['location']['city'] ?? ''); ?>
                <div class="mobile-attr-card <?= $mDiffCity ? 'has-diff' : '' ?>">
                    <div class="mobile-attr-header">
                        <span><?= $isRtl ? 'مدينة المغادرة' : 'Departure City' ?></span>
                        <?php if ($mDiffCity): ?><span class="diff-badge"><?= $isRtl ? 'اختلاف' : 'Diff' ?></span><?php endif; ?>
                    </div>
                    <div class="mobile-attr-entries">
                        <?php foreach ($comparedCampaigns as $c): ?>
                            <div class="mobile-attr-entry">
                                <span class="mobile-entry-camp-pill">
                                    <?= icon('kaaba', 'icon-xs') ?>
                                    <span><?= e($c['name']) ?></span>
                                </span>
                                <div class="mobile-entry-value">
                                    <?= !empty($c['location']['city']) ? e($c['location']['city']) : '<span class="matrix-na">' . e(__('common.not_available')) . '</span>' ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Mobile Section 2: Accommodation -->
            <div class="mobile-section-block">
                <div class="mobile-section-header">
                    <?= icon('building', 'icon-xs') ?>
                    <span><?= e(__('details.housing_tab')) ?></span>
                </div>

                <div class="mobile-attr-card">
                    <div class="mobile-attr-header">
                        <span><?= $isRtl ? 'السكن والمشاعر' : 'Housing & Sites' ?></span>
                    </div>
                    <div class="mobile-attr-entries">
                        <?php foreach ($comparedCampaigns as $c): ?>
                            <div class="mobile-attr-entry">
                                <span class="mobile-entry-camp-pill">
                                    <?= icon('kaaba', 'icon-xs') ?>
                                    <span><?= e($c['name']) ?></span>
                                </span>
                                <div class="mobile-entry-value">
                                    <?php if (!empty($c['housing'])): ?>
                                        <div style="display: flex; flex-direction: column; gap: 0.35rem;">
                                            <?php foreach ($c['housing'] as $h): ?>
                                                <div style="font-size: 0.8rem; background: var(--surface-bg); padding: 0.35rem 0.5rem; border-radius: var(--radius-sm); border: 1px solid var(--border-light);">
                                                    <span class="housing-loc-pill"><?= e($h['location_name']) ?></span>
                                                    <strong style="margin-inline-start: 0.3rem;"><?= e($h['accommodation_name']) ?></strong>
                                                    <?php if (!empty($h['room_capacity'])): ?>
                                                        <span class="text-muted" style="font-size: 0.74rem;">(<?= e((string)$h['room_capacity']) ?> <?= $isRtl ? 'أفراد' : 'persons' ?>)</span>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="matrix-na"><?= e(__('common.not_available')) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Mobile Section 3: Transportation -->
            <div class="mobile-section-block">
                <div class="mobile-section-header">
                    <?= icon('bus', 'icon-xs') ?>
                    <span><?= e(__('details.transport_tab')) ?></span>
                </div>

                <div class="mobile-attr-card">
                    <div class="mobile-attr-header">
                        <span><?= $isRtl ? 'وسائل النقل والمسارات' : 'Transport & Routes' ?></span>
                    </div>
                    <div class="mobile-attr-entries">
                        <?php foreach ($comparedCampaigns as $c): ?>
                            <div class="mobile-attr-entry">
                                <span class="mobile-entry-camp-pill">
                                    <?= icon('kaaba', 'icon-xs') ?>
                                    <span><?= e($c['name']) ?></span>
                                </span>
                                <div class="mobile-entry-value">
                                    <?php if (!empty($c['transportation'])): ?>
                                        <div style="display: flex; flex-direction: column; gap: 0.35rem;">
                                            <?php foreach ($c['transportation'] as $t): ?>
                                                <div style="font-size: 0.8rem; background: var(--surface-bg); padding: 0.35rem 0.5rem; border-radius: var(--radius-sm); border: 1px solid var(--border-light);">
                                                    <span class="badge-emerald-sm"><?= e($t['mode_name']) ?></span>
                                                    <span style="font-weight: 700; margin-inline-start: 0.3rem;"><?= e($t['origin']) ?> <?= $isRtl ? '←' : '→' ?> <?= e($t['destination']) ?></span>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="matrix-na"><?= e(__('common.not_available')) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Mobile Section 4: Meals & Services -->
            <div class="mobile-section-block">
                <div class="mobile-section-header">
                    <?= icon('coffee', 'icon-xs') ?>
                    <span><?= e(__('details.meals_tab')) ?> & <?= $isRtl ? 'الخدمات' : 'Services' ?></span>
                </div>

                <!-- Meals Card -->
                <div class="mobile-attr-card">
                    <div class="mobile-attr-header">
                        <span><?= $isRtl ? 'وجبات الإعاشة' : 'Catering / Meals' ?></span>
                    </div>
                    <div class="mobile-attr-entries">
                        <?php foreach ($comparedCampaigns as $c): ?>
                            <div class="mobile-attr-entry">
                                <span class="mobile-entry-camp-pill">
                                    <?= icon('kaaba', 'icon-xs') ?>
                                    <span><?= e($c['name']) ?></span>
                                </span>
                                <div class="mobile-entry-value">
                                    <?php if (!empty($c['meals'])): ?>
                                        <div style="font-size: 0.82rem; line-height: 1.5;">
                                            <?= implode(' • ', array_map(fn($m) => e($m['name']), $c['meals'])) ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="matrix-na"><?= e(__('common.not_available')) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Included Services Card -->
                <div class="mobile-attr-card">
                    <div class="mobile-attr-header">
                        <span><?= $isRtl ? 'الخدمات المشمولة' : 'Included Services' ?></span>
                    </div>
                    <div class="mobile-attr-entries">
                        <?php foreach ($comparedCampaigns as $c): ?>
                            <div class="mobile-attr-entry">
                                <span class="mobile-entry-camp-pill">
                                    <?= icon('kaaba', 'icon-xs') ?>
                                    <span><?= e($c['name']) ?></span>
                                </span>
                                <div class="mobile-entry-value">
                                    <?php 
                                        $includedServices = array_filter($c['services'] ?? [], fn($s) => !empty($s['is_included']));
                                    ?>
                                    <?php if (!empty($includedServices)): ?>
                                        <div class="service-chips-grid">
                                            <?php foreach ($includedServices as $s): ?>
                                                <span class="service-chip">
                                                    <?= icon('check', 'icon-xs') ?>
                                                    <span><?= e($s['name']) ?></span>
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="matrix-na"><?= e(__('common.not_available')) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Mobile Section 5: Trust & Registration -->
            <div class="mobile-section-block">
                <div class="mobile-section-header">
                    <?= icon('shield-check', 'icon-xs') ?>
                    <span><?= $isRtl ? 'التوثيق والتسجيل الرسمي' : 'Trust & Registration' ?></span>
                </div>

                <div class="mobile-attr-card">
                    <div class="mobile-attr-header">
                        <span><?= e(__('compare.verification')) ?></span>
                    </div>
                    <div class="mobile-attr-entries">
                        <?php foreach ($comparedCampaigns as $c): ?>
                            <div class="mobile-attr-entry">
                                <span class="mobile-entry-camp-pill">
                                    <?= icon('kaaba', 'icon-xs') ?>
                                    <span><?= e($c['name']) ?></span>
                                </span>
                                <div class="mobile-entry-value">
                                    <?= renderTrustBadge($c['verification']['summary_status'], null, false) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="mobile-attr-card">
                    <div class="mobile-attr-header">
                        <span><?= e(__('compare.registration')) ?></span>
                    </div>
                    <div class="mobile-attr-entries">
                        <?php foreach ($comparedCampaigns as $c): ?>
                            <div class="mobile-attr-entry">
                                <span class="mobile-entry-camp-pill">
                                    <?= icon('kaaba', 'icon-xs') ?>
                                    <span><?= e($c['name']) ?></span>
                                </span>
                                <div class="mobile-entry-value">
                                    <?php if ($c['external_registration']['is_available']): ?>
                                        <a href="<?= e($c['external_registration']['url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-xs" style="width: 100%; display: inline-flex; align-items: center; justify-content: center; gap: 0.35rem;">
                                            <span><?= e(__('details.official_registration_cta')) ?></span>
                                            <?= icon('external-link', 'icon-xs') ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="matrix-na"><?= e(__('details.official_registration_unavailable')) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof saveCompareIds === 'function') {
                const activeIds = <?= json_encode(array_values($idArray)) ?>;
                saveCompareIds(activeIds);
            }
        });
        </script>
    <?php else: ?>
        <!-- Compact Insufficient Selection State -->
        <div class="compare-empty-wrapper">
            <div class="card empty-state-card compare-empty-card">
                <div class="empty-state-icon-box compare-empty-icon-box">
                    <?= icon('scale', 'compare-empty-svg') ?>
                </div>
                <h2 class="empty-state-title">
                    <?= $isRtl ? 'لم يتم تحديد حملات كافية للمقارنة.' : 'Not enough campaigns have been selected for comparison.' ?>
                </h2>
                <p class="empty-state-desc">
                    <?= $isRtl ? 'يرجى اختيار حملتين على الأقل من دليل الحملات لإجراء المقارنة.' : 'Please select at least two campaigns from the Campaign Directory to begin comparing.' ?>
                </p>

                <!-- Compact 3-Step Inline Guide -->
                <div class="compare-guide-steps">
                    <div class="compare-guide-step">
                        <span class="step-num">1</span>
                        <span class="step-text"><?= $isRtl ? 'تصفح دليل الحملات' : 'Browse Campaign Directory' ?></span>
                    </div>
                    <div class="compare-guide-step">
                        <span class="step-num">2</span>
                        <span class="step-text"><?= $isRtl ? 'حدد خيار المقارنة لـ 2–3 حملات' : 'Select Compare on 2–3 campaigns' ?></span>
                    </div>
                    <div class="compare-guide-step">
                        <span class="step-num">3</span>
                        <span class="step-text"><?= $isRtl ? 'راجع البيانات الموثقة جنباً إلى جنب' : 'Review verified information side by side' ?></span>
                    </div>
                </div>

                <div class="empty-state-actions">
                    <a href="<?= base_url('website/campaigns/index.php') ?>" class="btn btn-primary">
                        <?= icon('search', 'icon-sm') ?>
                        <span><?= $isRtl ? 'دليل حملات الحج' : 'Campaign Directory' ?></span>
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
