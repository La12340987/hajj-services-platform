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
?>

<div class="container container-wide compare-page-container">
    <?php if ($hasEnoughToCompare): ?>
        <!-- Selected Campaign Summary Bar -->
        <div class="comparison-summary-bar">
            <div class="comparison-summary-header">
                <div class="summary-header-info">
                    <span class="compare-counter-badge">
                        <?= icon('scale', 'icon-xs') ?>
                        <span><?= $isRtl ? 'مقارنة ' . $campaignCount . ' حملات مختارة' : 'Comparing ' . $campaignCount . ' Selected Campaigns' ?></span>
                    </span>
                    <span class="summary-header-hint">
                        <?= $isRtl ? 'بيانات حقيقية موثقة جنباً إلى جنب' : 'Verified real data side by side' ?>
                    </span>
                </div>
                <div class="summary-header-actions">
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

            <div class="comparison-summary-cards" style="grid-template-columns: repeat(<?= $campaignCount ?>, minmax(0, 1fr));">
                <?php foreach ($comparedCampaigns as $c): ?>
                    <?php 
                        $remainingForC = array_values(array_filter($idArray, fn($id) => $id !== $c['id']));
                        $removeUrl = empty($remainingForC) 
                            ? base_url('website/compare/index.php') 
                            : base_url('website/compare/index.php?ids=' . implode(',', $remainingForC));
                    ?>
                    <div class="comparison-summary-card">
                        <div class="summary-card-top">
                            <span class="summary-card-company"><?= e($c['company']['name']) ?></span>
                            <a href="<?= $removeUrl ?>" onclick="handleCompareRemove(<?= $c['id'] ?>);" class="summary-card-remove" title="<?= $isRtl ? 'إزالة من المقارنة' : 'Remove from comparison' ?>" aria-label="<?= $isRtl ? 'إزالة' : 'Remove' ?>">
                                <?= icon('x', 'icon-xs') ?>
                            </a>
                        </div>
                        <div class="summary-card-name"><?= e($c['name']) ?></div>
                        <div class="summary-card-trust">
                            <?= renderTrustBadge($c['verification']['summary_status'], null, true) ?>
                        </div>
                        <div class="summary-card-footer">
                            <?php if ($c['pricing']['amount'] !== null): ?>
                                <div class="summary-card-price">
                                    <strong><?= e($c['pricing']['formatted']) ?></strong> <small><?= e(__('common.sar')) ?></small>
                                </div>
                            <?php else: ?>
                                <span class="matrix-na"><?= e(__('common.not_available')) ?></span>
                            <?php endif; ?>
                            <a href="<?= base_url('website/campaigns/details.php?id=' . $c['id']) ?>" class="btn btn-outline btn-xs">
                                <span><?= e(__('catalog.view_details')) ?></span>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Comparison Matrix Table -->
        <div class="comparison-matrix-wrapper">
            <table class="comparison-matrix">
                <thead>
                    <tr>
                        <th class="sticky-attr"><?= $isRtl ? 'الخصائص والمواصفات' : 'Attributes & Specifications' ?></th>
                        <?php foreach ($comparedCampaigns as $c): ?>
                            <?php 
                                $remainingForC = array_values(array_filter($idArray, fn($id) => $id !== $c['id']));
                                $removeUrl = empty($remainingForC) 
                                    ? base_url('website/compare/index.php') 
                                    : base_url('website/compare/index.php?ids=' . implode(',', $remainingForC));
                            ?>
                            <th class="campaign-col-header">
                                <div class="matrix-header-name"><?= e($c['name']) ?></div>
                                <div class="matrix-header-company"><?= e($c['company']['name']) ?></div>
                                <div class="matrix-header-trust"><?= renderTrustBadge($c['verification']['summary_status'], null, true) ?></div>
                                <div class="matrix-header-actions">
                                    <a href="<?= base_url('website/campaigns/details.php?id=' . $c['id']) ?>" class="btn btn-outline btn-xs">
                                        <?= e(__('catalog.view_details')) ?>
                                    </a>
                                    <a href="<?= $removeUrl ?>" onclick="handleCompareRemove(<?= $c['id'] ?>);" class="matrix-header-remove" title="<?= $isRtl ? 'إزالة' : 'Remove' ?>">
                                        <?= icon('x', 'icon-xs') ?>
                                        <span><?= $isRtl ? 'إزالة' : 'Remove' ?></span>
                                    </a>
                                </div>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <!-- Group 1: Basic Information -->
                    <tr class="matrix-section-row">
                        <th colspan="<?= $campaignCount + 1 ?>">
                            <span class="section-title-wrap">
                                <?= icon('clipboard', 'icon-xs') ?>
                                <span><?= $isRtl ? 'المعلومات الأساسية' : 'Basic Information' ?></span>
                            </span>
                        </th>
                    </tr>
                    <tr>
                        <td class="sticky-attr"><?= $isRtl ? 'اسم الحملة' : 'Campaign' ?></td>
                        <?php foreach ($comparedCampaigns as $c): ?>
                            <td class="matrix-cell">
                                <strong><?= e($c['name']) ?></strong>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <td class="sticky-attr"><?= $isRtl ? 'الشركة المنظمة' : 'Company' ?></td>
                        <?php foreach ($comparedCampaigns as $c): ?>
                            <td class="matrix-cell">
                                <div><?= e($c['company']['name']) ?></div>
                                <?php if (!empty($c['company']['city'])): ?>
                                    <div class="text-muted" style="font-size: 0.8rem; margin-top: 0.15rem;"><?= e($c['company']['city']) ?></div>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <td class="sticky-attr"><?= e(__('compare.category')) ?></td>
                        <?php foreach ($comparedCampaigns as $c): ?>
                            <td class="matrix-cell">
                                <?= !empty($c['category']['name']) ? e($c['category']['name']) : '<span class="matrix-na">' . e(__('common.not_available')) . '</span>' ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <td class="sticky-attr"><?= $isRtl ? 'مدينة المغادرة' : 'Departure City' ?></td>
                        <?php foreach ($comparedCampaigns as $c): ?>
                            <td class="matrix-cell">
                                <?= !empty($c['location']['city']) ? e($c['location']['city']) : '<span class="matrix-na">' . e(__('common.not_available')) . '</span>' ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <td class="sticky-attr"><?= e(__('compare.price')) ?></td>
                        <?php foreach ($comparedCampaigns as $c): ?>
                            <td class="matrix-cell">
                                <?php if ($c['pricing']['amount'] !== null): ?>
                                    <div class="matrix-price">
                                        <strong><?= e($c['pricing']['formatted']) ?></strong>
                                        <small><?= e(__('common.sar')) ?></small>
                                    </div>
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
                                        <span class="badge badge-emerald-sm" style="margin-inline-start: 0.35rem;"><?= $isRtl ? 'موثق' : 'Verified' ?></span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="matrix-na"><?= e(__('common.not_available')) ?></span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>

                    <!-- Group 2: Accommodation -->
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
                                    <div class="matrix-sublist">
                                        <?php foreach ($c['housing'] as $h): ?>
                                            <div class="matrix-subitem">
                                                <div class="subitem-head">
                                                    <span class="badge-gold-sm"><?= e($h['location_name']) ?></span>
                                                    <span class="subitem-name"><?= e($h['accommodation_name']) ?></span>
                                                </div>
                                                <?php if (!empty($h['type'])): ?>
                                                    <div class="subitem-meta text-muted"><?= e($h['type']) ?></div>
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

                    <!-- Group 3: Transportation -->
                    <tr class="matrix-section-row">
                        <th colspan="<?= $campaignCount + 1 ?>">
                            <span class="section-title-wrap">
                                <?= icon('bus', 'icon-xs') ?>
                                <span><?= e(__('details.transport_tab')) ?></span>
                            </span>
                        </th>
                    </tr>
                    <tr>
                        <td class="sticky-attr"><?= $isRtl ? 'وسيلة النقل' : 'Transport Mode' ?></td>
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
                                    <div class="matrix-sublist">
                                        <?php foreach ($c['transportation'] as $t): ?>
                                            <div class="matrix-subitem">
                                                <div class="subitem-route">
                                                    <strong><?= e($t['origin']) ?></strong>
                                                    <span class="route-arrow"><?= $isRtl ? '←' : '→' ?></span>
                                                    <strong><?= e($t['destination']) ?></strong>
                                                </div>
                                                <div class="subitem-meta text-muted">
                                                    <?= e($t['mode_name']) ?>
                                                    <?php if (!empty($t['vehicle_type'])): ?> • <?= e($t['vehicle_type']) ?><?php endif; ?>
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

                    <!-- Group 4: Meals & Services -->
                    <tr class="matrix-section-row">
                        <th colspan="<?= $campaignCount + 1 ?>">
                            <span class="section-title-wrap">
                                <?= icon('tag', 'icon-xs') ?>
                                <span><?= e(__('details.meals_tab')) ?> & <?= $isRtl ? 'الخدمات' : 'Services' ?></span>
                            </span>
                        </th>
                    </tr>
                    <tr>
                        <td class="sticky-attr"><?= $isRtl ? 'وجبات الإعاشة' : 'Catering / Meals' ?></td>
                        <?php foreach ($comparedCampaigns as $c): ?>
                            <td class="matrix-cell">
                                <?php if (!empty($c['meals'])): ?>
                                    <ul class="matrix-simple-list">
                                        <?php foreach ($c['meals'] as $m): ?>
                                            <li>
                                                <strong><?= e($m['name']) ?></strong>
                                                <?php if (!empty($m['type_name'])): ?><span class="text-muted">(<?= e($m['type_name']) ?>)</span><?php endif; ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else: ?>
                                    <span class="matrix-na"><?= e(__('common.not_available')) ?></span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <td class="sticky-attr"><?= $isRtl ? 'الخدمات الإضافية المشمولة' : 'Included Services' ?></td>
                        <?php foreach ($comparedCampaigns as $c): ?>
                            <td class="matrix-cell">
                                <?php 
                                    $includedServices = array_filter($c['services'] ?? [], fn($s) => !empty($s['is_included']));
                                ?>
                                <?php if (!empty($includedServices)): ?>
                                    <div class="matrix-chips-wrap">
                                        <?php foreach ($includedServices as $s): ?>
                                            <span class="service-chip"><?= e($s['name']) ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="matrix-na"><?= e(__('common.not_available')) ?></span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>

                    <!-- Group 5: Trust & Registration -->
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
                    <tr>
                        <td class="sticky-attr"><?= $isRtl ? 'صفحة الحملة الكاملة' : 'Full Campaign Page' ?></td>
                        <?php foreach ($comparedCampaigns as $c): ?>
                            <td class="matrix-cell">
                                <a href="<?= base_url('website/campaigns/details.php?id=' . $c['id']) ?>" class="btn btn-outline btn-sm matrix-action-btn">
                                    <span><?= e(__('catalog.view_details')) ?></span>
                                    <?= icon($isRtl ? 'arrow-left' : 'arrow-right', 'icon-xs') ?>
                                </a>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                </tbody>
            </table>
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