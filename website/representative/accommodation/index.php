<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Campaign Representative: Accommodation Management
 * 
 * Secure management of representative-owned campaign accommodation records:
 * - Strictly guarded by require_approved_representative()
 * - Server-side representative ownership enforcement across all queries & mutations (IDOR prevention)
 * - 4 real KPI cards derived dynamically from campaign_housing & housing_locations
 * - Search, Campaign, and Location server-side filters
 * - Real accommodation catalog with lifecycle-aware View, Edit, and Delete actions
 * - Single source of truth with Campaign Wizard Step 2
 * - Light/Dark theme and RTL/LTR support matching Representative Portal shell
 */

require_once dirname(__DIR__, 3) . '/backend/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/icons.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Lang\I18n;
use HajjPlatform\Repositories\RepresentativeAccommodationRepository;

// Strictly Guarded: Only Approved Campaign Representatives
$user = require_approved_representative();
$repUserId = (int)$user['id'];

$locale = I18n::getLocale();
$isRtl = I18n::isRtl();

$activeRepPage = 'accommodation';
$siteTitle = $isRtl ? 'السكن والإقامة | بوابة ممثل الحملة' : 'Accommodation | Representative Portal';

$accomRepo = new RepresentativeAccommodationRepository();

// Handle Delete POST Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    if (!verify_csrf($_POST['_csrf_token'] ?? null)) {
        Session::set('accom_flash', [
            'type'       => 'error',
            'message_ar' => 'انتهت صلاحية جلسة الأمان، يرجى إعادة المحاولة.',
            'message_en' => 'Security token expired. Please try again.',
        ]);
    } else {
        $housingId = (int)($_POST['housing_id'] ?? 0);
        $delResult = $accomRepo->deleteHousing($housingId, $repUserId);
        Session::set('accom_flash', [
            'type'       => $delResult['success'] ? 'success' : 'error',
            'message_ar' => $delResult['message'],
            'message_en' => $delResult['message'],
        ]);
    }
    header('Location: ' . base_url('website/representative/accommodation/index.php'));
    exit;
}

// Flash feedback message
$flash = Session::get('accom_flash');
if ($flash) {
    Session::remove('accom_flash');
}

// 1. Load Representative Campaigns & Locations for Filters
$allRepCampaigns = $accomRepo->getRepresentativeCampaigns($repUserId, false);
$editableCampaigns = $accomRepo->getRepresentativeCampaigns($repUserId, true);
$locations = $accomRepo->getHousingLocations();

$hasCampaigns = !empty($allRepCampaigns);
$canAddAccommodation = !empty($editableCampaigns);

// 2. Resolve Filters & Pagination
$search = trim((string)($_GET['search'] ?? ''));
$filterCampId = !empty($_GET['campaign_id']) ? (int)$_GET['campaign_id'] : null;
$filterLocId = !empty($_GET['location_id']) ? (int)$_GET['location_id'] : null;
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;

$filters = [
    'search'              => $search,
    'campaign_id'         => $filterCampId,
    'housing_location_id' => $filterLocId,
];

$hasActiveFilters = ($search !== '' || !empty($filterCampId) || !empty($filterLocId));

// 3. Retrieve Authentic Real Data
$kpis = $accomRepo->getRepresentativeHousingKpis($repUserId);
$pagination = $accomRepo->getPaginatedHousing($repUserId, $filters, $page, $perPage);

$housingRecords = $pagination['items'];
$totalRecords = $pagination['total'];
$totalPages = $pagination['total_pages'];

// Helper to preserve filters in pagination URLs
function accomPaginationUrl(int $pageNum, array $filters): string {
    $params = ['page' => $pageNum];
    if (!empty($filters['search'])) $params['search'] = $filters['search'];
    if (!empty($filters['campaign_id'])) $params['campaign_id'] = $filters['campaign_id'];
    if (!empty($filters['housing_location_id'])) $params['location_id'] = $filters['housing_location_id'];
    return base_url('website/representative/accommodation/index.php?' . http_build_query($params));
}

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <!-- Breadcrumb & Header -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/representative/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Home' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'السكن والإقامة' : 'Accommodation' ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('building', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'السكن والإقامة' : 'Accommodation' ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl 
                    ? 'إدارة بيانات السكن المرتبطة بحملاتك في مكة والمشاعر المقدسة.' 
                    : 'Manage accommodation information linked to your campaigns in Makkah and the Holy Sites.' ?>
            </p>
        </div>

        <div class="admin-header-actions">
            <?php if ($canAddAccommodation): ?>
                <a href="<?= base_url('website/representative/accommodation/create.php') ?>" class="admin-btn admin-btn-primary">
                    <?= icon('plus', 'icon-xs') ?>
                    <span><?= $isRtl ? 'إضافة سكن' : 'Add Accommodation' ?></span>
                </a>
            <?php else: ?>
                <button type="button" class="admin-btn admin-btn-disabled" disabled title="<?= $isRtl ? 'لا توجد حملة قابلة للتعديل حالياً لإضافة بيانات سكن.' : 'No editable campaign currently available to add accommodation.' ?>">
                    <?= icon('plus', 'icon-xs') ?>
                    <span><?= $isRtl ? 'إضافة سكن' : 'Add Accommodation' ?></span>
                </button>
            <?php endif; ?>
        </div>
    </header>

    <!-- Flash message -->
    <?php if (!empty($flash)): ?>
        <div class="alert <?= ($flash['type'] ?? 'info') === 'success' ? 'alert-success' : 'alert-error' ?>" style="margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.75rem; padding: 0.9rem 1.2rem; border-radius: 12px; background: <?= ($flash['type'] ?? 'info') === 'success' ? 'rgba(16, 185, 129, 0.1)' : 'rgba(220, 38, 38, 0.1)' ?>; border: 1px solid <?= ($flash['type'] ?? 'info') === 'success' ? 'rgba(16, 185, 129, 0.3)' : 'rgba(220, 38, 38, 0.3)' ?>; color: <?= ($flash['type'] ?? 'info') === 'success' ? '#065f46' : '#991b1b' ?>;">
            <?= icon(($flash['type'] ?? 'info') === 'success' ? 'check-circle' : 'alert-circle', 'icon-sm') ?>
            <span><?= e($isRtl ? ($flash['message_ar'] ?? $flash['message'] ?? '') : ($flash['message_en'] ?? $flash['message'] ?? '')) ?></span>
        </div>
    <?php endif; ?>

    <!-- 4 KPI Metrics in ONE Balanced Desktop Row -->
    <section class="admin-metrics-grid-4" aria-label="<?= $isRtl ? 'مؤشرات السكن' : 'Accommodation Key Indicators' ?>">
        <!-- Card 1: Total Accommodation Records -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-emerald">
                <?= icon('building', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($kpis['total']) ?></span>
                <span class="metric-label"><?= $isRtl ? 'إجمالي مواقع السكن' : 'Total Accommodation' ?></span>
            </div>
        </div>

        <!-- Card 2: Makkah Accommodation -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-gold">
                <?= icon('kaaba', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($kpis['makkah']) ?></span>
                <span class="metric-label"><?= $isRtl ? 'مكة المكرمة' : 'Makkah' ?></span>
            </div>
        </div>

        <!-- Card 3: Mina Accommodation -->
        <div class="admin-metric-card">
            <div class="metric-icon-box" style="background: rgba(16, 185, 129, 0.12); color: #059669;">
                <?= icon('tent', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($kpis['mina']) ?></span>
                <span class="metric-label"><?= $isRtl ? 'منى' : 'Mina' ?></span>
            </div>
        </div>

        <!-- Card 4: Arafat & Muzdalifah Accommodation -->
        <div class="admin-metric-card">
            <div class="metric-icon-box" style="background: rgba(245, 158, 11, 0.12); color: #b45309;">
                <?= icon('map-pin', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($kpis['arafat_muzdalifah']) ?></span>
                <span class="metric-label"><?= $isRtl ? 'عرفات ومزدلفة' : 'Arafat & Muzdalifah' ?></span>
            </div>
        </div>
    </section>

    <!-- Compact Professional Filter Toolbar -->
    <section class="admin-card" style="margin-top: 1.5rem; padding: 1.25rem 1.5rem;">
        <form method="GET" action="<?= base_url('website/representative/accommodation/index.php') ?>" class="admin-filters-form" style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: center; justify-content: space-between;">
            <div style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: center; flex: 1; min-width: 280px;">
                <!-- Wide Search Input -->
                <div class="admin-search-box" style="flex: 2; min-width: 240px; position: relative;">
                    <span style="position: absolute; top: 50%; transform: translateY(-50%); inset-inline-start: 0.85rem; color: var(--admin-text-muted); pointer-events: none; display: flex; align-items: center;">
                        <?= icon('search', 'icon-xs') ?>
                    </span>
                    <input 
                        type="text" 
                        name="search" 
                        value="<?= e($search) ?>" 
                        placeholder="<?= $isRtl ? 'البحث باسم الحملة أو السكن...' : 'Search by campaign or accommodation name...' ?>" 
                        class="admin-form-input" 
                        style="padding-inline-start: 2.5rem; height: 42px; width: 100%; border-radius: var(--radius-md);"
                    >
                </div>

                <!-- Campaign Filter -->
                <div style="flex: 1; min-width: 180px;">
                    <select name="campaign_id" class="admin-form-select" style="height: 42px; width: 100%; border-radius: var(--radius-md);" onchange="this.form.submit()">
                        <option value=""><?= $isRtl ? 'جميع الحملات' : 'All Campaigns' ?></option>
                        <?php foreach ($allRepCampaigns as $camp): ?>
                            <?php 
                                $cName = $isRtl 
                                    ? ($camp['campaign_name_ar'] ?: $camp['campaign_name_en']) 
                                    : ($camp['campaign_name_en'] ?: $camp['campaign_name_ar']);
                            ?>
                            <option value="<?= (int)$camp['id'] ?>" <?= $filterCampId === (int)$camp['id'] ? 'selected' : '' ?>>
                                <?= e($cName) ?> (<?= e((string)$camp['season_year']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Location Filter -->
                <div style="flex: 1; min-width: 160px;">
                    <select name="location_id" class="admin-form-select" style="height: 42px; width: 100%; border-radius: var(--radius-md);" onchange="this.form.submit()">
                        <option value=""><?= $isRtl ? 'جميع المواقع' : 'All Locations' ?></option>
                        <?php foreach ($locations as $loc): ?>
                            <option value="<?= (int)$loc['id'] ?>" <?= $filterLocId === (int)$loc['id'] ? 'selected' : '' ?>>
                                <?= e($isRtl ? $loc['name_ar'] : $loc['name_en']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div style="display: flex; gap: 0.5rem; align-items: center;">
                <button type="submit" class="admin-btn admin-btn-primary" style="height: 42px;">
                    <?= icon('filter', 'icon-xs') ?>
                    <span><?= $isRtl ? 'تصفية' : 'Filter' ?></span>
                </button>
                <?php if ($hasActiveFilters): ?>
                    <a href="<?= base_url('website/representative/accommodation/index.php') ?>" class="admin-btn admin-btn-outline" style="height: 42px;" title="<?= $isRtl ? 'إعادة ضبط' : 'Reset' ?>">
                        <?= icon('refresh-cw', 'icon-xs') ?>
                        <span><?= $isRtl ? 'إلغاء التصفية' : 'Reset' ?></span>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <!-- Accommodation Records Table Card -->
    <section class="admin-card" style="margin-top: 1.5rem; padding: 0; overflow: hidden;">
        <div class="admin-card-header" style="padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--admin-border-subtle); display: flex; justify-content: space-between; align-items: center;">
            <div class="card-title-wrap">
                <div class="card-title-icon">
                    <?= icon('building', 'icon-sm') ?>
                </div>
                <h2 class="card-heading" style="font-size: 1.1rem; font-weight: 700;"><?= $isRtl ? 'سجل السكن والإقامة' : 'Accommodation Records' ?></h2>
            </div>
            <span class="nav-badge-pill" style="font-size: 0.85rem; padding: 0.25rem 0.65rem;">
                <?= $totalRecords ?> <?= $isRtl ? 'سجل' : 'records' ?>
            </span>
        </div>

        <div class="admin-table-container">
            <table class="admin-table" aria-label="<?= $isRtl ? 'جدول بيانات السكن والإقامة' : 'Accommodation table' ?>">
                <thead>
                    <tr>
                        <th><?= $isRtl ? 'الحملة' : 'Campaign' ?></th>
                        <th><?= $isRtl ? 'الموقع' : 'Location' ?></th>
                        <th><?= $isRtl ? 'اسم ومقر السكن' : 'Accommodation Name' ?></th>
                        <th><?= $isRtl ? 'الغرف والسعة' : 'Room & Capacity' ?></th>
                        <th><?= $isRtl ? 'المسافة' : 'Distance' ?></th>
                        <th><?= $isRtl ? 'المرافق والتكييف' : 'Facilities & AC' ?></th>
                        <th><?= $isRtl ? 'آخر تحديث' : 'Last Updated' ?></th>
                        <th style="text-align: center;"><?= $isRtl ? 'الإجراءات' : 'Actions' ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($housingRecords)): ?>
                        <tr>
                            <td colspan="8">
                                <div class="admin-empty-state" style="padding: 3.5rem 1.5rem; text-align: center;">
                                    <?php if (!$hasCampaigns): ?>
                                        <!-- State A: Representative has NO campaigns -->
                                        <div class="empty-icon-wrap" style="width: 56px; height: 56px; border-radius: 50%; background: var(--admin-gold-subtle); color: var(--admin-gold-dark); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 1rem;">
                                            <?= icon('campaigns', 'icon-md') ?>
                                        </div>
                                        <h3 class="empty-title" style="font-size: 1.15rem; font-weight: 700; color: var(--admin-text-title); margin: 0 0 0.5rem;">
                                            <?= $isRtl ? 'لا توجد حملات متاحة لإضافة بيانات السكن.' : 'No campaigns available to add accommodation.' ?>
                                        </h3>
                                        <p class="empty-desc" style="color: var(--admin-text-muted); font-size: 0.92rem; margin: 0 0 1.5rem; max-width: 480px; margin-inline: auto;">
                                            <?= $isRtl ? 'أنشئ حملة أولاً ثم أضف بيانات السكن والإقامة المرتبطة بها.' : 'Create a campaign first, then add its linked accommodation details.' ?>
                                        </p>
                                        <a href="<?= base_url('website/representative/campaigns/create.php') ?>" class="admin-btn admin-btn-primary">
                                            <?= icon('plus', 'icon-xs') ?>
                                            <span><?= $isRtl ? 'إنشاء حملة جديدة' : 'Create New Campaign' ?></span>
                                        </a>
                                    <?php elseif ($hasActiveFilters): ?>
                                        <!-- State B: Records exist but filters returned 0 results -->
                                        <div class="empty-icon-wrap" style="width: 56px; height: 56px; border-radius: 50%; background: var(--admin-bg-muted); color: var(--admin-text-muted); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 1rem;">
                                            <?= icon('search', 'icon-md') ?>
                                        </div>
                                        <h3 class="empty-title" style="font-size: 1.15rem; font-weight: 700; color: var(--admin-text-title); margin: 0 0 0.5rem;">
                                            <?= $isRtl ? 'لا توجد بيانات سكن مطابقة لمعايير البحث.' : 'No accommodation records matched your search.' ?>
                                        </h3>
                                        <p class="empty-desc" style="color: var(--admin-text-muted); font-size: 0.92rem; margin: 0 0 1.5rem;">
                                            <?= $isRtl ? 'جرب البحث بكلمات أخرى أو قم بإلغاء التصفية لعرض جميع السجلات.' : 'Try adjusting your search terms or clear filters to view all records.' ?>
                                        </p>
                                        <a href="<?= base_url('website/representative/accommodation/index.php') ?>" class="admin-btn admin-btn-outline">
                                            <?= icon('refresh-cw', 'icon-xs') ?>
                                            <span><?= $isRtl ? 'إلغاء التصفية' : 'Clear Filters' ?></span>
                                        </a>
                                    <?php else: ?>
                                        <!-- State C: Campaigns exist but zero accommodation records added yet -->
                                        <div class="empty-icon-wrap" style="width: 56px; height: 56px; border-radius: 50%; background: var(--admin-gold-subtle); color: var(--admin-gold-dark); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 1rem;">
                                            <?= icon('building', 'icon-md') ?>
                                        </div>
                                        <h3 class="empty-title" style="font-size: 1.15rem; font-weight: 700; color: var(--admin-text-title); margin: 0 0 0.5rem;">
                                            <?= $isRtl ? 'لم تتم إضافة بيانات سكن لحملاتك حتى الآن.' : 'No accommodation records added to your campaigns yet.' ?>
                                        </h3>
                                        <p class="empty-desc" style="color: var(--admin-text-muted); font-size: 0.92rem; margin: 0 0 1.5rem; max-width: 480px; margin-inline: auto;">
                                            <?= $isRtl ? 'أضف بيانات الفنادق ومخيمات الإقامة في مكة والمشاعر المقدسة المرتبطة بحملاتك لتوثيق خدمات الحجاج.' : 'Add hotels and holy sites camps linked to your campaigns to document pilgrim services.' ?>
                                        </p>
                                        <?php if ($canAddAccommodation): ?>
                                            <a href="<?= base_url('website/representative/accommodation/create.php') ?>" class="admin-btn admin-btn-primary">
                                                <?= icon('plus', 'icon-xs') ?>
                                                <span><?= $isRtl ? 'إضافة سكن' : 'Add Accommodation' ?></span>
                                            </a>
                                        <?php else: ?>
                                            <span style="font-size: 0.88rem; color: var(--admin-text-muted);">
                                                <?= $isRtl ? 'لا توجد حملة قابلة للتعديل حالياً لإضافة بيانات سكن.' : 'No editable campaign currently available to add accommodation.' ?>
                                            </span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($housingRecords as $record): ?>
                            <?php 
                                $campName = $isRtl 
                                    ? ($record['campaign_name_ar'] ?: $record['campaign_name_en']) 
                                    : ($record['campaign_name_en'] ?: $record['campaign_name_ar']);
                                $status = $record['submission_status'] ?? $record['campaign_visibility'] ?? 'draft';

                                $badgeClass = match($status) {
                                    'published'         => 'status-published',
                                    'approved'          => 'status-published',
                                    'under_review'      => 'status-under-review',
                                    'submitted'         => 'status-submitted',
                                    'changes_requested' => 'status-changes-requested',
                                    'rejected'          => 'status-rejected',
                                    default             => 'status-draft',
                                };

                                $badgeLabel = match($status) {
                                    'published'         => ($isRtl ? 'منشورة' : 'Published'),
                                    'approved'          => ($isRtl ? 'معتمدة' : 'Approved'),
                                    'under_review'      => ($isRtl ? 'قيد المراجعة' : 'Under Review'),
                                    'submitted'         => ($isRtl ? 'مرسلة للمراجعة' : 'Submitted'),
                                    'changes_requested' => ($isRtl ? 'مطلوب تعديلها' : 'Changes Requested'),
                                    'rejected'          => ($isRtl ? 'مرفوضة' : 'Rejected'),
                                    default             => ($isRtl ? 'مسودة' : 'Draft'),
                                };

                                $typeLabel = match($record['accommodation_type'] ?? 'hotel') {
                                    'hotel'             => ($isRtl ? 'فندق' : 'Hotel'),
                                    'building'          => ($isRtl ? 'عمارة سكنية' : 'Residential Building'),
                                    'tent_camp'         => ($isRtl ? 'مخيم مشاعر' : 'Camp Tent'),
                                    'hospitality_tower' => ($isRtl ? 'أبراج ضيافة' : 'Hospitality Tower'),
                                    default             => ($isRtl ? 'أخرى' : 'Other'),
                                };

                                $locName = $isRtl ? ($record['location_name_ar'] ?? '-') : ($record['location_name_en'] ?? '-');
                                $updatedAt = !empty($record['updated_at']) ? date('Y-m-d H:i', strtotime($record['updated_at'])) : (!empty($record['created_at']) ? date('Y-m-d H:i', strtotime($record['created_at'])) : '-');
                                $isEditable = !empty($record['is_editable']);
                            ?>
                            <tr>
                                <!-- Campaign -->
                                <td>
                                    <div style="font-weight: 700; color: var(--admin-text-title); font-size: 0.92rem;">
                                        <?= e($campName) ?>
                                    </div>
                                    <div style="margin-top: 0.25rem;">
                                        <span class="status-pill <?= $badgeClass ?>" style="font-size: 0.72rem; padding: 0.15rem 0.55rem;">
                                            <?= e($badgeLabel) ?>
                                        </span>
                                    </div>
                                </td>

                                <!-- Location -->
                                <td>
                                    <div style="display: flex; align-items: center; gap: 0.4rem;">
                                        <?= icon('map-pin', 'icon-xs') ?>
                                        <span style="font-weight: 600; font-size: 0.9rem; color: var(--admin-text-title);">
                                            <?= e($locName) ?>
                                        </span>
                                    </div>
                                </td>

                                <!-- Accommodation Name & Type -->
                                <td>
                                    <div style="font-weight: 700; color: var(--admin-text-title); font-size: 0.92rem;">
                                        <?= e($record['accommodation_name']) ?>
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 0.5rem; margin-top: 0.2rem;">
                                        <span style="font-size: 0.78rem; background: var(--admin-bg-muted); color: var(--admin-text-muted); padding: 0.15rem 0.45rem; border-radius: 4px;">
                                            <?= e($typeLabel) ?>
                                        </span>
                                        <?php if (!empty($record['address'])): ?>
                                            <span style="font-size: 0.78rem; color: var(--admin-text-muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 180px;">
                                                <?= e($record['address']) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <!-- Room & Capacity -->
                                <td>
                                    <?php if (!empty($record['room_type']) || !empty($record['room_capacity'])): ?>
                                        <div style="font-size: 0.88rem; color: var(--admin-text-title);">
                                            <?= e($record['room_type'] ?: '-') ?>
                                        </div>
                                        <?php if (!empty($record['room_capacity'])): ?>
                                            <div style="font-size: 0.78rem; color: var(--admin-text-muted); font-variant-numeric: tabular-nums;">
                                                <?= $isRtl ? 'السعة: ' . (int)$record['room_capacity'] . ' أفراد' : 'Capacity: ' . (int)$record['room_capacity'] . ' guests' ?>
                                            </div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span style="font-size: 0.85rem; color: var(--admin-text-muted);"><?= $isRtl ? 'غير متوفر' : 'Not available' ?></span>
                                    <?php endif; ?>
                                </td>

                                <!-- Distance -->
                                <td>
                                    <?php if (!empty($record['distance_from_relevant_site'])): ?>
                                        <span style="font-size: 0.88rem; color: var(--admin-text-title);">
                                            <?= e($record['distance_from_relevant_site']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="font-size: 0.85rem; color: var(--admin-text-muted);"><?= $isRtl ? 'غير متوفر' : 'Not available' ?></span>
                                    <?php endif; ?>
                                </td>

                                <!-- Facilities & AC -->
                                <td>
                                    <?php if (!empty($record['air_conditioning']) || !empty($record['accessibility_features'])): ?>
                                        <?php if (!empty($record['air_conditioning'])): ?>
                                            <div style="font-size: 0.84rem; color: var(--admin-text-title);">
                                                <?= $isRtl ? 'تكييف: ' : 'AC: ' ?><?= e($record['air_conditioning']) ?>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($record['accessibility_features'])): ?>
                                            <div style="font-size: 0.78rem; color: var(--admin-text-muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 160px;" title="<?= e($record['accessibility_features']) ?>">
                                                <?= e($record['accessibility_features']) ?>
                                            </div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span style="font-size: 0.85rem; color: var(--admin-text-muted);"><?= $isRtl ? 'غير متوفر' : 'Not available' ?></span>
                                    <?php endif; ?>
                                </td>

                                <!-- Last Updated -->
                                <td>
                                    <span style="font-size: 0.84rem; font-variant-numeric: tabular-nums; color: var(--admin-text-muted);">
                                        <?= e($updatedAt) ?>
                                    </span>
                                </td>

                                <!-- Actions -->
                                <td style="text-align: center;">
                                    <div style="display: inline-flex; align-items: center; gap: 0.35rem; justify-content: center;">
                                        <!-- View Action (Always Available) -->
                                        <a 
                                            href="<?= base_url('website/representative/accommodation/view.php?id=' . (int)$record['id']) ?>" 
                                            class="admin-btn admin-btn-outline" 
                                            style="height: 32px; width: 32px; padding: 0; justify-content: center;"
                                            title="<?= $isRtl ? 'عرض بيانات السكن' : 'View Accommodation' ?>"
                                            aria-label="<?= $isRtl ? 'عرض بيانات السكن' : 'View Accommodation' ?>"
                                        >
                                            <?= icon('eye', 'icon-xs') ?>
                                        </a>

                                        <!-- Edit Action (Available when campaign is editable) -->
                                        <?php if ($isEditable): ?>
                                            <a 
                                                href="<?= base_url('website/representative/accommodation/edit.php?id=' . (int)$record['id']) ?>" 
                                                class="admin-btn admin-btn-outline" 
                                                style="height: 32px; width: 32px; padding: 0; justify-content: center;"
                                                title="<?= $isRtl ? 'تعديل بيانات السكن' : 'Edit Accommodation' ?>"
                                                aria-label="<?= $isRtl ? 'تعديل بيانات السكن' : 'Edit Accommodation' ?>"
                                            >
                                                <?= icon('edit', 'icon-xs') ?>
                                            </a>
                                        <?php else: ?>
                                            <button 
                                                type="button" 
                                                class="admin-btn admin-btn-disabled" 
                                                disabled 
                                                style="height: 32px; width: 32px; padding: 0; justify-content: center; opacity: 0.45; cursor: not-allowed;" 
                                                title="<?= $isRtl ? 'لا يمكن تعديل السكن لأن الحملة ليست في حالة مسودة.' : 'Cannot edit accommodation: campaign is not in draft state.' ?>"
                                                aria-label="<?= $isRtl ? 'تعديل غير متاح' : 'Edit disabled' ?>"
                                            >
                                                <?= icon('edit', 'icon-xs') ?>
                                            </button>
                                        <?php endif; ?>

                                        <!-- Delete Action (Available when campaign is editable) -->
                                        <?php if ($isEditable): ?>
                                            <form method="POST" action="<?= base_url('website/representative/accommodation/index.php') ?>" style="display: inline;" onsubmit="return confirm('<?= $isRtl ? 'هل أنت متأكد من حذف هذا السكن من الحملة؟' : 'Are you sure you want to delete this accommodation?' ?>');">
                                                <input type="hidden" name="_csrf_token" value="<?= csrf_token() ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="housing_id" value="<?= (int)$record['id'] ?>">
                                                <button 
                                                    type="submit" 
                                                    class="admin-btn admin-btn-outline" 
                                                    style="height: 32px; width: 32px; padding: 0; justify-content: center; color: #dc2626; border-color: rgba(220, 38, 38, 0.3);"
                                                    title="<?= $isRtl ? 'حذف السكن' : 'Delete Accommodation' ?>"
                                                    aria-label="<?= $isRtl ? 'حذف السكن' : 'Delete Accommodation' ?>"
                                                >
                                                    <?= icon('trash-2', 'icon-xs') ?>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div class="admin-pagination-container" style="padding: 1.25rem 1.5rem; display: flex; align-items: center; justify-content: space-between; border-top: 1px solid var(--admin-border-subtle); flex-wrap: wrap; gap: 1rem;">
                <span class="pagination-info" style="font-size: 0.88rem; color: var(--admin-text-muted);">
                    <?= $isRtl 
                        ? "عرض الصفحة {$page} من أصل {$totalPages} (إجمالي {$totalRecords} موقع سكن)" 
                        : "Showing page {$page} of {$totalPages} ({$totalRecords} total accommodation records)" ?>
                </span>
                <div class="pagination-links" style="display: flex; gap: 0.35rem;">
                    <?php if ($page > 1): ?>
                        <a href="<?= accomPaginationUrl($page - 1, $filters) ?>" class="admin-btn admin-btn-outline" style="height: 34px; padding: 0 0.75rem;">
                            <?= icon('arrow-left', 'icon-xs') ?>
                            <span><?= $isRtl ? 'السابق' : 'Prev' ?></span>
                        </a>
                    <?php endif; ?>

                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <?php if ($p === 1 || $p === $totalPages || ($p >= $page - 2 && $p <= $page + 2)): ?>
                            <a href="<?= accomPaginationUrl($p, $filters) ?>" class="admin-btn <?= $p === $page ? 'admin-btn-primary' : 'admin-btn-outline' ?>" style="height: 34px; min-width: 34px; padding: 0 0.6rem; justify-content: center;">
                                <?= $p ?>
                            </a>
                        <?php elseif ($p === $page - 3 || $p === $page + 3): ?>
                            <span style="display: inline-flex; align-items: center; padding: 0 0.5rem; color: var(--admin-text-muted);">...</span>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="<?= accomPaginationUrl($page + 1, $filters) ?>" class="admin-btn admin-btn-outline" style="height: 34px; padding: 0 0.75rem;">
                            <span><?= $isRtl ? 'التالي' : 'Next' ?></span>
                            <?= icon('arrow-right', 'icon-xs') ?>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php
require_once dirname(__DIR__) . '/includes/layout-end.php';
