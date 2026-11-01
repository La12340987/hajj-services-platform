<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Campaign Representative: Transportation Management
 * 
 * Secure management of representative-owned campaign transportation records:
 * - Strictly guarded by require_approved_representative()
 * - Server-side representative ownership enforcement across all queries & mutations (IDOR prevention)
 * - 4 real KPI cards derived dynamically from campaign_transportation (Total, From Departure City, Holy Sites Corridor, Campaigns with Transport)
 * - Search, Campaign, Transport Mode, and Route Type server-side filters
 * - Real transportation catalog with lifecycle-aware View, Edit, and Delete actions
 * - Single source of truth with Campaign Wizard Step 3
 * - Light/Dark theme and RTL/LTR support matching Representative Portal shell
 */

require_once dirname(__DIR__, 3) . '/backend/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/icons.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Lang\I18n;
use HajjPlatform\Repositories\RepresentativeTransportRepository;

// Strictly Guarded: Only Approved Campaign Representatives
$user = require_approved_representative();
$repUserId = (int)$user['id'];

$locale = I18n::getLocale();
$isRtl = I18n::isRtl();

$activeRepPage = 'transportation';
$siteTitle = $isRtl ? 'النقل والتنقل | بوابة ممثل الحملة' : 'Transportation | Representative Portal';

$transRepo = new RepresentativeTransportRepository();

// Handle Delete POST Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    if (!verify_csrf($_POST['_csrf_token'] ?? null)) {
        Session::set('trans_flash', [
            'type'       => 'error',
            'message_ar' => 'انتهت صلاحية جلسة الأمان، يرجى إعادة المحاولة.',
            'message_en' => 'Security token expired. Please try again.',
        ]);
    } else {
        $transId = (int)($_POST['transport_id'] ?? 0);
        $delResult = $transRepo->deleteTransport($transId, $repUserId);
        Session::set('trans_flash', [
            'type'       => $delResult['success'] ? 'success' : 'error',
            'message_ar' => $delResult['message'],
            'message_en' => $delResult['message'],
        ]);
    }
    header('Location: ' . base_url('website/representative/transportation/index.php'));
    exit;
}

// Flash feedback message
$flash = Session::get('trans_flash');
if ($flash) {
    Session::remove('trans_flash');
}

// 1. Load Representative Campaigns & Modes for Filters
$allRepCampaigns = $transRepo->getRepresentativeCampaigns($repUserId, false);
$editableCampaigns = $transRepo->getRepresentativeCampaigns($repUserId, true);
$transportModes = $transRepo->getTransportModes();

$hasCampaigns = !empty($allRepCampaigns);
$canAddTransportation = !empty($editableCampaigns);

// 2. Resolve Filters & Pagination
$search = trim((string)($_GET['search'] ?? ''));
$filterCampId = !empty($_GET['campaign_id']) ? (int)$_GET['campaign_id'] : null;
$filterModeId = !empty($_GET['transport_mode_id']) ? (int)$_GET['transport_mode_id'] : null;
$filterRouteType = !empty($_GET['route_type']) && in_array($_GET['route_type'], ['city_to_makkah', 'holy_sites_corridor', 'internal_shuttle', 'other'], true)
    ? (string)$_GET['route_type'] 
    : null;
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;

$filters = [
    'search'            => $search,
    'campaign_id'       => $filterCampId,
    'transport_mode_id' => $filterModeId,
    'route_type'        => $filterRouteType,
];

$hasActiveFilters = ($search !== '' || !empty($filterCampId) || !empty($filterModeId) || !empty($filterRouteType));

// 3. Retrieve Authentic Real Data
$kpis = $transRepo->getRepresentativeTransportKpis($repUserId);
$pagination = $transRepo->getPaginatedTransport($repUserId, $filters, $page, $perPage);

$transportRecords = $pagination['items'];
$totalRecords = $pagination['total'];
$totalPages = $pagination['total_pages'];

// Helper to preserve filters in pagination URLs
function transPaginationUrl(int $pageNum, array $filters): string {
    $params = ['page' => $pageNum];
    if (!empty($filters['search'])) $params['search'] = $filters['search'];
    if (!empty($filters['campaign_id'])) $params['campaign_id'] = $filters['campaign_id'];
    if (!empty($filters['transport_mode_id'])) $params['transport_mode_id'] = $filters['transport_mode_id'];
    if (!empty($filters['route_type'])) $params['route_type'] = $filters['route_type'];
    return base_url('website/representative/transportation/index.php?' . http_build_query($params));
}

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <!-- 1. Breadcrumb & Header Bar -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/representative/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Main' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'النقل والتنقل' : 'Transportation' ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('bus', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'النقل والتنقل' : 'Transportation' ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl 
                    ? 'إدارة خدمات النقل المرتبطة بحملاتك من مدن الانطلاق وبين مكة والمشاعر المقدسة.' 
                    : 'Manage transportation services linked to your campaigns from departure cities and between Makkah and the Holy Sites.' ?>
            </p>
        </div>

        <div class="admin-header-actions-block">
            <?php if ($canAddTransportation): ?>
                <a href="<?= base_url('website/representative/transportation/create.php') ?>" class="admin-btn admin-btn-primary">
                    <?= icon('plus', 'icon-xs') ?>
                    <span><?= $isRtl ? 'إضافة خدمة نقل' : 'Add Transportation' ?></span>
                </a>
            <?php else: ?>
                <button type="button" class="admin-btn admin-btn-primary" disabled style="opacity: 0.6; cursor: not-allowed;" title="<?= $isRtl ? 'لا توجد حملة قابلة للتعديل حالياً لإضافة خدمات النقل.' : 'No editable campaigns currently available to add transportation.' ?>">
                    <?= icon('plus', 'icon-xs') ?>
                    <span><?= $isRtl ? 'إضافة خدمة نقل' : 'Add Transportation' ?></span>
                </button>
            <?php endif; ?>
        </div>
    </header>

    <!-- Helper Notice when representative has campaigns but none are currently editable -->
    <?php if ($hasCampaigns && !$canAddTransportation): ?>
        <div class="wizard-trust-notice" style="margin-bottom: 1.25rem;">
            <div class="wizard-trust-icon">
                <?= icon('info', 'icon-sm') ?>
            </div>
            <p class="wizard-trust-text">
                <strong><?= $isRtl ? 'تنبيه بشأن الصلاحيات:' : 'Lifecycle Notice:' ?></strong>
                <?= $isRtl 
                    ? 'لا توجد حملة قابلة للتعديل حالياً لإضافة خدمات النقل. التعديل والإضافة متاحان فقط للحملات في حالة (مسودة) أو (مطلوب تعديلات).' 
                    : 'No editable campaigns currently available to add transportation. Modifications are restricted to drafts or campaigns with requested changes.' ?>
            </p>
        </div>
    <?php endif; ?>

    <!-- Flash feedback message -->
    <?php if (!empty($flash)): ?>
        <div class="alert <?= ($flash['type'] ?? 'info') === 'success' ? 'alert-success' : 'alert-error' ?>" style="margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.75rem; padding: 0.9rem 1.2rem; border-radius: 12px; background: <?= ($flash['type'] ?? 'info') === 'success' ? 'rgba(16, 185, 129, 0.1)' : 'rgba(220, 38, 38, 0.1)' ?>; border: 1px solid <?= ($flash['type'] ?? 'info') === 'success' ? 'rgba(16, 185, 129, 0.3)' : 'rgba(220, 38, 38, 0.3)' ?>; color: <?= ($flash['type'] ?? 'info') === 'success' ? '#065f46' : '#991b1b' ?>;">
            <?= icon(($flash['type'] ?? 'info') === 'success' ? 'check-circle' : 'alert-circle', 'icon-sm') ?>
            <span><?= e($isRtl ? ($flash['message_ar'] ?? $flash['message'] ?? '') : ($flash['message_en'] ?? $flash['message'] ?? '')) ?></span>
        </div>
    <?php endif; ?>

    <!-- 2. Four Balanced Real KPI Cards (One Row on Desktop) -->
    <section class="admin-metrics-grid-4" aria-label="<?= $isRtl ? 'مؤشرات النقل' : 'Transportation Metrics' ?>">
        <!-- Card 1: Total Transportation Services -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-emerald">
                <?= icon('bus', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($kpis['total'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'إجمالي خدمات النقل' : 'Total Transportation Services' ?></span>
            </div>
        </div>

        <!-- Card 2: From Departure City (city_to_makkah) -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-blue">
                <?= icon('map-pin', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($kpis['city_to_makkah'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'من مدينة الانطلاق' : 'From Departure City' ?></span>
            </div>
        </div>

        <!-- Card 3: Holy Sites Transportation (holy_sites_corridor) -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-gold">
                <?= icon('layers', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($kpis['holy_sites'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'بين المشاعر المقدسة' : 'Holy Sites Transportation' ?></span>
            </div>
        </div>

        <!-- Card 4: Campaigns with Transportation -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-emerald">
                <?= icon('campaigns', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($kpis['campaigns_count'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'حملات تتضمن نقل' : 'Campaigns with Transport' ?></span>
            </div>
        </div>
    </section>

    <!-- 3. Primary Table Card & Filters -->
    <div class="admin-card" style="margin-top: 1.25rem;">
        <!-- Compact Toolbar (Filters Form) -->
        <div class="admin-card-header" style="flex-direction: column; align-items: stretch; gap: 1rem; padding: 1.25rem;">
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem;">
                <div class="card-title-wrap">
                    <div class="card-title-icon">
                        <?= icon('clipboard', 'icon-sm') ?>
                    </div>
                    <h2 class="card-heading"><?= $isRtl ? 'سجل خدمات النقل' : 'Transportation Records' ?></h2>
                </div>
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <span class="status-pill status-submitted">
                        <?= number_format($totalRecords) ?> <?= $isRtl ? 'خدمة نقل مسجلة' : 'records' ?>
                    </span>
                    <?php if ($hasActiveFilters): ?>
                        <a href="<?= base_url('website/representative/transportation/index.php') ?>" class="admin-btn admin-btn-outline" style="padding: 0.35rem 0.65rem; font-size: 0.8rem;" title="<?= $isRtl ? 'مسح التصفية' : 'Clear Filters' ?>">
                            <?= icon('x', 'icon-xs') ?>
                            <span><?= $isRtl ? 'مسح التصفية' : 'Clear Filters' ?></span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Filter Controls Grid -->
            <form method="GET" action="<?= base_url('website/representative/transportation/index.php') ?>" class="rep-filters-bar" style="display: grid; grid-template-columns: 2fr 1.2fr 1fr 1fr auto; gap: 0.75rem; align-items: center;">
                <!-- 1. Search Query -->
                <div style="position: relative;">
                    <input 
                        type="search" 
                        name="search" 
                        value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" 
                        class="admin-input" 
                        placeholder="<?= $isRtl ? 'البحث باسم الحملة أو تفاصيل النقل...' : 'Search by campaign or transportation details...' ?>"
                        style="height: 42px; font-size: 0.88rem;"
                    >
                </div>

                <!-- 2. Campaign Filter -->
                <div>
                    <select name="campaign_id" class="admin-input" style="height: 42px; font-size: 0.88rem; cursor: pointer;">
                        <option value=""><?= $isRtl ? 'جميع الحملات' : 'All Campaigns' ?></option>
                        <?php foreach ($allRepCampaigns as $c): ?>
                            <?php 
                                $cName = $isRtl 
                                    ? ($c['campaign_name_ar'] ?: $c['campaign_name_en']) 
                                    : ($c['campaign_name_en'] ?: $c['campaign_name_ar']);
                            ?>
                            <option value="<?= (int)$c['id'] ?>" <?= $filterCampId === (int)$c['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cName, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- 3. Transport Mode Filter -->
                <div>
                    <select name="transport_mode_id" class="admin-input" style="height: 42px; font-size: 0.88rem; cursor: pointer;">
                        <option value=""><?= $isRtl ? 'جميع الوسائل' : 'All Modes' ?></option>
                        <?php foreach ($transportModes as $m): ?>
                            <?php 
                                $mName = $isRtl 
                                    ? ($m['name_ar'] ?: $m['name_en']) 
                                    : ($m['name_en'] ?: $m['name_ar']);
                            ?>
                            <option value="<?= (int)$m['id'] ?>" <?= $filterModeId === (int)$m['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($mName, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- 4. Route Type Filter -->
                <div>
                    <select name="route_type" class="admin-input" style="height: 42px; font-size: 0.88rem; cursor: pointer;">
                        <option value=""><?= $isRtl ? 'جميع المسارات' : 'All Routes' ?></option>
                        <option value="city_to_makkah" <?= $filterRouteType === 'city_to_makkah' ? 'selected' : '' ?>>
                            <?= $isRtl ? 'من مدينة الانطلاق' : 'City to Makkah' ?>
                        </option>
                        <option value="holy_sites_corridor" <?= $filterRouteType === 'holy_sites_corridor' ? 'selected' : '' ?>>
                            <?= $isRtl ? 'بين المشاعر' : 'Holy Sites Corridor' ?>
                        </option>
                        <option value="internal_shuttle" <?= $filterRouteType === 'internal_shuttle' ? 'selected' : '' ?>>
                            <?= $isRtl ? 'ترددية داخلية' : 'Internal Shuttle' ?>
                        </option>
                        <option value="other" <?= $filterRouteType === 'other' ? 'selected' : '' ?>>
                            <?= $isRtl ? 'مسارات أخرى' : 'Other' ?>
                        </option>
                    </select>
                </div>

                <!-- Submit Button -->
                <div>
                    <button type="submit" class="admin-btn admin-btn-primary" style="height: 42px; padding: 0 1rem; font-size: 0.85rem;">
                        <?= icon('search', 'icon-xs') ?>
                        <span><?= $isRtl ? 'تصفية' : 'Filter' ?></span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Table Body -->
        <div class="admin-card-body" style="padding: 0;">
            <?php if (!empty($transportRecords)): ?>
                <div class="admin-table-container">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th style="min-width: 220px;"><?= $isRtl ? 'الحملة' : 'Campaign' ?></th>
                                <th class="rep-cell-center" style="min-width: 140px;"><?= $isRtl ? 'وسيلة النقل' : 'Transport Mode' ?></th>
                                <th style="min-width: 130px;"><?= $isRtl ? 'مدينة الانطلاق' : 'Departure City' ?></th>
                                <th style="min-width: 160px;"><?= $isRtl ? 'المسار / الوجهة' : 'Route / Destination' ?></th>
                                <th style="min-width: 180px;"><?= $isRtl ? 'تفاصيل الخدمة' : 'Service Details' ?></th>
                                <th class="rep-cell-center" style="min-width: 120px;"><?= $isRtl ? 'آخر تحديث' : 'Last Updated' ?></th>
                                <th class="rep-cell-actions" style="min-width: 120px;"><?= $isRtl ? 'الإجراءات' : 'Actions' ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transportRecords as $item): ?>
                                <?php
                                    $campName = $isRtl 
                                        ? ($item['campaign_name_ar'] ?: $item['campaign_name_en']) 
                                        : ($item['campaign_name_en'] ?: $item['campaign_name_ar']);
                                    
                                    $modeName = $isRtl 
                                        ? ($item['mode_name_ar'] ?: $item['mode_name_en']) 
                                        : ($item['mode_name_en'] ?: $item['mode_name_ar']);
                                    
                                    $subStatus = (string)($item['submission_status'] ?? $item['visibility_status'] ?? 'draft');
                                    $badgeClass = match($subStatus) {
                                        'approved', 'published' => 'status-published',
                                        'rejected'              => 'status-rejected',
                                        'changes_requested'     => 'status-changes_requested',
                                        'under_review'          => 'status-under_review',
                                        'submitted'             => 'status-submitted',
                                        default                 => 'status-draft',
                                    };
                                    $badgeLabel = match($subStatus) {
                                        'approved'          => ($isRtl ? 'معتمدة' : 'Approved'),
                                        'published'         => ($isRtl ? 'منشورة' : 'Published'),
                                        'rejected'          => ($isRtl ? 'مرفوضة' : 'Rejected'),
                                        'changes_requested' => ($isRtl ? 'مطلوب تعديلات' : 'Changes Requested'),
                                        'under_review'      => ($isRtl ? 'قيد المراجعة' : 'Under Review'),
                                        'submitted'         => ($isRtl ? 'مقدمة للمراجعة' : 'Submitted'),
                                        default             => ($isRtl ? 'مسودة' : 'Draft'),
                                    };

                                    $routeTypeLabel = match($item['route_type']) {
                                        'city_to_makkah'       => ($isRtl ? 'من مدينة الانطلاق' : 'City to Makkah'),
                                        'holy_sites_corridor'  => ($isRtl ? 'بين المشاعر المقدسة' : 'Holy Sites Corridor'),
                                        'internal_shuttle'     => ($isRtl ? 'حافلات ترددية داخلية' : 'Internal Shuttle'),
                                        default                => ($isRtl ? 'مسار نقل آخر' : 'Other Route'),
                                    };

                                    $updatedDate = !empty($item['updated_at']) 
                                        ? date('Y-m-d', strtotime($item['updated_at'])) 
                                        : date('Y-m-d', strtotime($item['created_at']));
                                ?>
                                <tr id="transport-row-<?= (int)$item['id'] ?>">
                                    <!-- 1. Campaign Name & Lifecycle -->
                                    <td>
                                        <div style="display: flex; flex-direction: column; gap: 0.25rem;">
                                            <strong style="color: var(--admin-text-title); font-size: 0.92rem; line-height: 1.35;">
                                                <?= htmlspecialchars($campName, ENT_QUOTES, 'UTF-8') ?>
                                            </strong>
                                            <div style="display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap;">
                                                <span class="status-pill <?= $badgeClass ?>" style="font-size: 0.7rem; padding: 0.15rem 0.45rem;">
                                                    <?= e($badgeLabel) ?>
                                                </span>
                                                <span style="font-size: 0.74rem; color: var(--admin-text-muted);">
                                                    <?= e((string)$item['season_year']) ?>م
                                                </span>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- 2. Transport Mode -->
                                    <td class="rep-cell-center">
                                        <div style="display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.35rem 0.75rem; border-radius: 8px; background: var(--admin-bg-muted); border: 1px solid var(--admin-border-subtle);">
                                            <?= icon('bus', 'icon-xs') ?>
                                            <span style="font-weight: 700; font-size: 0.85rem; color: var(--admin-text-main);">
                                                <?= htmlspecialchars($modeName, ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        </div>
                                    </td>

                                    <!-- 3. Departure City -->
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 0.35rem; font-weight: 600; color: var(--admin-text-main); font-size: 0.88rem;">
                                            <?= icon('map-pin', 'icon-xs') ?>
                                            <span><?= htmlspecialchars($item['origin'], ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                    </td>

                                    <!-- 4. Route / Destination -->
                                    <td>
                                        <div style="display: flex; flex-direction: column; gap: 0.2rem;">
                                            <div style="font-size: 0.86rem; font-weight: 700; color: var(--admin-text-title);">
                                                <?= htmlspecialchars($item['origin'] . ' ← ' . $item['destination'], ENT_QUOTES, 'UTF-8') ?>
                                            </div>
                                            <span style="font-size: 0.74rem; color: var(--admin-gold); font-weight: 600;">
                                                <?= e($routeTypeLabel) ?>
                                            </span>
                                        </div>
                                    </td>

                                    <!-- 5. Service Details -->
                                    <td>
                                        <div style="display: flex; flex-direction: column; gap: 0.2rem; font-size: 0.82rem; color: var(--admin-text-muted); line-height: 1.4;">
                                            <?php if (!empty($item['provider_name'])): ?>
                                                <div>
                                                    <span style="color: var(--admin-text-title); font-weight: 600;"><?= $isRtl ? 'الناقل: ' : 'Provider: ' ?></span>
                                                    <?= htmlspecialchars($item['provider_name'], ENT_QUOTES, 'UTF-8') ?>
                                                </div>
                                            <?php endif; ?>

                                            <?php if (!empty($item['vehicle_type'])): ?>
                                                <div>
                                                    <span style="color: var(--admin-text-title); font-weight: 600;"><?= $isRtl ? 'نوع المركبة: ' : 'Vehicle: ' ?></span>
                                                    <?= htmlspecialchars($item['vehicle_type'], ENT_QUOTES, 'UTF-8') ?>
                                                </div>
                                            <?php endif; ?>

                                            <div>
                                                <span class="admin-badge <?= $item['included_in_price'] ? 'status-approved' : 'status-draft' ?>" style="font-size: 0.7rem; padding: 0.15rem 0.45rem;">
                                                    <?= $item['included_in_price'] 
                                                        ? ($isRtl ? 'مشمول بالسعر' : 'Included in Price') 
                                                        : ($isRtl ? 'برسوم إضافية (' . number_format((float)$item['extra_cost'], 2) . ' ر.س)' : 'Extra Cost (' . number_format((float)$item['extra_cost'], 2) . ' SAR)') ?>
                                                </span>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- 6. Last Updated -->
                                    <td class="rep-cell-center">
                                        <span class="rep-table-date" style="font-variant-numeric: tabular-nums; font-size: 0.82rem;">
                                            <?= e($updatedDate) ?>
                                        </span>
                                    </td>

                                    <!-- 7. Compact Actions (View, Edit, Delete) -->
                                    <td class="rep-cell-actions">
                                        <div style="display: inline-flex; align-items: center; gap: 0.35rem; justify-content: center;">
                                            <!-- View Action -->
                                            <a href="<?= base_url('website/representative/transportation/view.php?id=' . (int)$item['id']) ?>" 
                                               class="rep-action-icon-btn" 
                                               title="<?= $isRtl ? 'عرض خدمة النقل' : 'View Transportation' ?>" 
                                               aria-label="<?= $isRtl ? 'عرض خدمة النقل' : 'View Transportation' ?>">
                                                <?= icon('eye', 'icon-sm') ?>
                                            </a>

                                            <?php if (!empty($item['is_editable'])): ?>
                                                <!-- Edit Action -->
                                                <a href="<?= base_url('website/representative/transportation/edit.php?id=' . (int)$item['id']) ?>" 
                                                   class="rep-action-icon-btn" 
                                                   title="<?= $isRtl ? 'تعديل خدمة النقل' : 'Edit Transportation' ?>" 
                                                   aria-label="<?= $isRtl ? 'تعديل خدمة النقل' : 'Edit Transportation' ?>">
                                                    <?= icon('edit', 'icon-sm') ?>
                                                </a>

                                                <!-- Delete Action with Safe POST and Confirmation -->
                                                <form method="POST" action="<?= base_url('website/representative/transportation/index.php') ?>" style="display: inline-block; margin: 0;" onsubmit="return confirm('<?= $isRtl ? 'هل أنت متأكد من رغبتك في حذف خدمة النقل هذه؟ لا يمكن التراجع عن هذا الإجراء.' : 'Are you sure you want to delete this transportation service? This cannot be undone.' ?>');">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="transport_id" value="<?= (int)$item['id'] ?>">
                                                    <button type="submit" 
                                                            class="rep-action-icon-btn is-danger" 
                                                            style="color: #dc2626; cursor: pointer; border-color: rgba(220, 38, 38, 0.2);" 
                                                            title="<?= $isRtl ? 'حذف خدمة النقل' : 'Delete Transportation' ?>" 
                                                            aria-label="<?= $isRtl ? 'حذف خدمة النقل' : 'Delete Transportation' ?>">
                                                        <?= icon('trash', 'icon-sm') ?>
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <button type="button" class="rep-action-icon-btn" disabled style="opacity: 0.4; cursor: not-allowed;" title="<?= $isRtl ? 'لا يمكن التعديل لأن الحملة قيد المراجعة أو معتمدة.' : 'Editing disabled while campaign is under review or approved.' ?>">
                                                    <?= icon('edit', 'icon-sm') ?>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination Footer -->
                <?php if ($totalPages > 1): ?>
                    <div style="padding: 1.25rem 1.5rem; display: flex; align-items: center; justify-content: space-between; border-top: 1px solid var(--admin-border-subtle); flex-wrap: wrap; gap: 1rem;">
                        <span style="font-size: 0.85rem; color: var(--admin-text-muted);">
                            <?= $isRtl 
                                ? "الصفحة {$page} من {$totalPages} (إجمالي {$totalRecords} خدمة نقل)" 
                                : "Page {$page} of {$totalPages} ({$totalRecords} total records)" ?>
                        </span>
                        <div style="display: inline-flex; align-items: center; gap: 0.5rem;">
                            <?php if ($page > 1): ?>
                                <a href="<?= transPaginationUrl($page - 1, $filters) ?>" class="admin-btn admin-btn-outline" style="height: 36px; padding: 0 0.85rem; font-size: 0.82rem;">
                                    <?= icon($isRtl ? 'chevron-right' : 'chevron-left', 'icon-xs') ?>
                                    <span><?= $isRtl ? 'السابق' : 'Previous' ?></span>
                                </a>
                            <?php endif; ?>

                            <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
                                <a href="<?= transPaginationUrl($p, $filters) ?>" class="admin-btn <?= $p === $page ? 'admin-btn-primary' : 'admin-btn-outline' ?>" style="height: 36px; min-width: 36px; padding: 0; display: inline-flex; align-items: center; justify-content: center; font-size: 0.82rem;">
                                    <?= $p ?>
                                </a>
                            <?php endfor; ?>

                            <?php if ($page < $totalPages): ?>
                                <a href="<?= transPaginationUrl($page + 1, $filters) ?>" class="admin-btn admin-btn-outline" style="height: 36px; padding: 0 0.85rem; font-size: 0.82rem;">
                                    <span><?= $isRtl ? 'التالي' : 'Next' ?></span>
                                    <?= icon($isRtl ? 'chevron-left' : 'chevron-right', 'icon-xs') ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <!-- Truthful Empty States -->
                <div class="admin-empty-state" style="padding: 4rem 1.5rem; text-align: center;">
                    <div class="empty-icon-wrap" style="width: 58px; height: 58px; margin: 0 auto 1.25rem; border-radius: 50%; background: var(--admin-bg-muted); display: flex; align-items: center; justify-content: center; color: var(--admin-text-muted);">
                        <?= icon('bus', 'icon-md') ?>
                    </div>

                    <?php if (!$hasCampaigns): ?>
                        <h3 class="empty-title" style="margin-bottom: 0.5rem; color: var(--admin-text-title); font-size: 1.15rem; font-weight: 800;">
                            <?= $isRtl ? 'لا توجد حملات متاحة لإضافة خدمات النقل.' : 'No Campaigns Available for Transportation' ?>
                        </h3>
                        <p class="empty-desc" style="color: var(--admin-text-muted); font-size: 0.9rem; max-width: 480px; margin: 0 auto 1.5rem; line-height: 1.6;">
                            <?= $isRtl ? 'أنشئ حملة أولاً ثم أضف خدمات النقل المرتبطة بها.' : 'Create a campaign first, then attach the required transportation services.' ?>
                        </p>
                        <a href="<?= base_url('website/representative/campaigns/create.php') ?>" class="admin-btn admin-btn-primary">
                            <?= icon('plus', 'icon-xs') ?>
                            <span><?= $isRtl ? 'إنشاء حملة جديدة' : 'Create New Campaign' ?></span>
                        </a>

                    <?php elseif ($hasActiveFilters): ?>
                        <h3 class="empty-title" style="margin-bottom: 0.5rem; color: var(--admin-text-title); font-size: 1.15rem; font-weight: 800;">
                            <?= $isRtl ? 'لا توجد خدمات نقل مطابقة لمعايير البحث.' : 'No Transportation Matches Your Criteria' ?>
                        </h3>
                        <p class="empty-desc" style="color: var(--admin-text-muted); font-size: 0.9rem; max-width: 480px; margin: 0 auto 1.5rem; line-height: 1.6;">
                            <?= $isRtl ? 'جرب تغيير مصطلحات البحث أو إزالة معايير التصفية لعرض خيارات أكثر.' : 'Try adjusting your search query or clearing the filter options.' ?>
                        </p>
                        <a href="<?= base_url('website/representative/transportation/index.php') ?>" class="admin-btn admin-btn-outline">
                            <?= icon('rotate-ccw', 'icon-xs') ?>
                            <span><?= $isRtl ? 'مسح التصفية' : 'Clear Filters' ?></span>
                        </a>

                    <?php else: ?>
                        <h3 class="empty-title" style="margin-bottom: 0.5rem; color: var(--admin-text-title); font-size: 1.15rem; font-weight: 800;">
                            <?= $isRtl ? 'لم تتم إضافة خدمات نقل لحملاتك حتى الآن.' : 'No Transportation Services Added Yet' ?>
                        </h3>
                        <p class="empty-desc" style="color: var(--admin-text-muted); font-size: 0.9rem; max-width: 480px; margin: 0 auto 1.5rem; line-height: 1.6;">
                            <?= $isRtl 
                                ? 'يمكنك ربط خدمات النقل من مدن الانطلاق أو بين المشاعر المقدسة بحملاتك المعتمدة أو المسودات.' 
                                : 'You can attach departure and holy-site corridor transit services to your campaigns.' ?>
                        </p>
                        <?php if ($canAddTransportation): ?>
                            <a href="<?= base_url('website/representative/transportation/create.php') ?>" class="admin-btn admin-btn-primary">
                                <?= icon('plus', 'icon-xs') ?>
                                <span><?= $isRtl ? 'إضافة خدمة نقل' : 'Add Transportation' ?></span>
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
require_once dirname(__DIR__) . '/includes/layout-end.php';
