<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin Data Sources Management
 * Approved Visual Identity: No-Hero, 6 Real Schema-Derived KPI Cards, Full Filter Toolbar,
 * Data Sources Provenance Table, Lightweight Analytics, and Truthful Empty State.
 */

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\Services\AdminSourceService;

// Protected: Admin role strictly enforced by shared bootstrap
$activeAdminPage = 'sources';
$siteTitle = $isRtl ? 'إدارة مصادر التوثيق | لوحة تحكم حجك' : 'Data Sources Management | Hajjk Admin';

// Sanitize query filter parameters
$search = trim((string)($_GET['search'] ?? ''));
$sourceType = trim((string)($_GET['source_type'] ?? 'all'));
$official = trim((string)($_GET['official'] ?? 'all'));
$urlFilter = trim((string)($_GET['url'] ?? 'all'));
$referencesFilter = trim((string)($_GET['references'] ?? 'all'));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;

$filters = [
    'search'      => $search,
    'source_type' => $sourceType,
    'official'    => $official,
    'url'         => $urlFilter,
    'references'  => $referencesFilter,
];

// Fetch authentic dataset through dedicated Service
$sourceService = new AdminSourceService();
$data = $sourceService->getSourceManagementData($filters, $page, $perPage, $currentLang);

$counts = $data['counts'] ?? [];
$kpiCards = $data['kpis'] ?? [];
$items = $data['items'] ?? [];
$total = $data['total'] ?? 0;
$totalPages = $data['totalPages'] ?? 1;
$typeDistribution = $data['type_distribution'] ?? [];

$hasActiveFilters = ($search !== '' || $sourceType !== 'all' || $official !== 'all' || $urlFilter !== 'all' || $referencesFilter !== 'all');
$msg = trim((string)($_GET['msg'] ?? ''));

// Helper to build preserved pagination URLs with active filters
function sourcesPaginationUrl(int $pageNum, array $currentFilters): string {
    $params = ['page' => $pageNum];
    if (!empty($currentFilters['search'])) $params['search'] = $currentFilters['search'];
    if (!empty($currentFilters['source_type']) && $currentFilters['source_type'] !== 'all') $params['source_type'] = $currentFilters['source_type'];
    if (!empty($currentFilters['official']) && $currentFilters['official'] !== 'all') $params['official'] = $currentFilters['official'];
    if (!empty($currentFilters['url']) && $currentFilters['url'] !== 'all') $params['url'] = $currentFilters['url'];
    if (!empty($currentFilters['references']) && $currentFilters['references'] !== 'all') $params['references'] = $currentFilters['references'];
    return base_url('website/admin/sources/index.php?' . http_build_query($params));
}

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <!-- Flash Status Notifications -->
    <?php if ($msg === 'created'): ?>
        <div class="admin-alert admin-alert-success" style="margin-bottom: 1.25rem; background: rgba(35, 101, 74, 0.1); border: 1px solid rgba(35, 101, 74, 0.25); color: var(--admin-emerald); padding: 0.85rem 1.25rem; border-radius: 10px; display: flex; align-items: center; gap: 0.5rem; font-size: 0.9rem;">
            <?= icon('check', 'icon-sm') ?>
            <span><?= $isRtl ? 'تمت إضافة مصدر التوثيق بنجاح.' : 'Data source created successfully.' ?></span>
        </div>
    <?php elseif ($msg === 'updated'): ?>
        <div class="admin-alert admin-alert-success" style="margin-bottom: 1.25rem; background: rgba(35, 101, 74, 0.1); border: 1px solid rgba(35, 101, 74, 0.25); color: var(--admin-emerald); padding: 0.85rem 1.25rem; border-radius: 10px; display: flex; align-items: center; gap: 0.5rem; font-size: 0.9rem;">
            <?= icon('check', 'icon-sm') ?>
            <span><?= $isRtl ? 'تم تحديث بيانات مصدر التوثيق بنجاح.' : 'Data source updated successfully.' ?></span>
        </div>
    <?php elseif ($msg === 'not_found'): ?>
        <div class="admin-alert admin-alert-warning" style="margin-bottom: 1.25rem; background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.25); color: #D97706; padding: 0.85rem 1.25rem; border-radius: 10px; display: flex; align-items: center; gap: 0.5rem; font-size: 0.9rem;">
            <?= icon('alert-triangle', 'icon-sm') ?>
            <span><?= $isRtl ? 'مصدر التوثيق المطلوب غير موجود.' : 'Requested data source not found.' ?></span>
        </div>
    <?php endif; ?>

    <!-- 1. Header Bar: Breadcrumb + Compact Title + Add Source Primary Action -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/admin/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Dashboard' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'مصادر التوثيق' : 'Data Sources' ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('database', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'إدارة مصادر التوثيق' : 'Data Sources Management' ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl 
                    ? 'إدارة المصادر والمراجع المستخدمة لإسناد معلومات الحملات والخدمات والتحقق من مصدرها.' 
                    : 'Manage sources and references used to attribute campaign and service information.' 
                ?>
            </p>
        </div>

        <div class="admin-header-actions">
            <a href="<?= base_url('website/admin/sources/create.php') ?>" class="admin-btn admin-btn-emerald">
                <?= icon('plus', 'icon-xs') ?>
                <span><?= $isRtl ? 'إضافة مصدر توثيق' : 'Add Data Source' ?></span>
            </a>
        </div>
    </header>

    <!-- 2. Six Real Database-Derived KPI Cards -->
    <section class="admin-metrics-grid" aria-label="<?= $isRtl ? 'مؤشرات مصادر التوثيق' : 'Data Sources Key Indicators' ?>">
        <?php foreach ($kpiCards as $kpi): ?>
            <div class="admin-metric-card">
                <div class="metric-icon-box metric-icon-<?= htmlspecialchars($kpi['color']) ?>">
                    <?= icon($kpi['icon'], 'icon-md') ?>
                </div>
                <div class="metric-info">
                    <span class="metric-count"><?= number_format((int)$kpi['value']) ?></span>
                    <span class="metric-label"><?= htmlspecialchars($isRtl ? $kpi['label_ar'] : $kpi['label_en']) ?></span>
                </div>
            </div>
        <?php endforeach; ?>
    </section>

    <!-- 3. Search & Filter Toolbar -->
    <section class="admin-filter-panel admin-toolbar-card" aria-label="<?= $isRtl ? 'شريط البحث والتصفية' : 'Search and Filters' ?>">
        <form method="GET" action="<?= base_url('website/admin/sources/index.php') ?>" class="admin-filter-form toolbar-form" role="search">
            <div class="admin-filter-grid toolbar-main-row">
                <!-- Search Input -->
                <div class="admin-filter-search toolbar-search-box">
                    <span class="admin-filter-search-icon toolbar-search-icon">
                        <?= icon('search', 'icon-sm') ?>
                    </span>
                    <input 
                        type="search" 
                        name="search" 
                        class="admin-filter-search-input toolbar-search-input" 
                        value="<?= htmlspecialchars($search) ?>" 
                        placeholder="<?= $isRtl ? 'البحث باسم المصدر أو الجهة...' : 'Search by source or organization...' ?>" 
                        aria-label="<?= $isRtl ? 'البحث في مصادر التوثيق' : 'Search data sources' ?>"
                        autocomplete="off"
                    >
                </div>

                <!-- Filter Dropdowns Cluster -->
                <div class="toolbar-filter-cluster">
                    <!-- Source Type Filter -->
                    <select name="source_type" class="admin-filter-select admin-select" aria-label="<?= $isRtl ? 'نوع المصدر' : 'Source Type' ?>">
                        <option value="all"><?= $isRtl ? 'كافة أنواع المصادر' : 'All Source Types' ?></option>
                        <?php foreach (AdminSourceService::ALLOWED_SOURCE_TYPES as $tKey => $tMeta): ?>
                            <option value="<?= $tKey ?>" <?= $sourceType === $tKey ? 'selected' : '' ?>>
                                <?= htmlspecialchars($isRtl ? $tMeta['ar'] : $tMeta['en']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <!-- Official Classification Filter -->
                    <select name="official" class="admin-filter-select admin-select" aria-label="<?= $isRtl ? 'الاعتماد الرسمي' : 'Official Status' ?>">
                        <option value="all"><?= $isRtl ? 'كافة التصنيفات' : 'All Classifications' ?></option>
                        <option value="official" <?= $official === 'official' ? 'selected' : '' ?>><?= $isRtl ? 'مصدر رسمي' : 'Official' ?></option>
                        <option value="non_official" <?= $official === 'non_official' ? 'selected' : '' ?>><?= $isRtl ? 'غير رسمي' : 'Non-official' ?></option>
                    </select>

                    <!-- Canonical URL Presence Filter -->
                    <select name="url" class="admin-filter-select admin-select" aria-label="<?= $isRtl ? 'حالة الرابط' : 'URL Status' ?>">
                        <option value="all"><?= $isRtl ? 'كافة حالات الرابط' : 'All URL States' ?></option>
                        <option value="has_url" <?= $urlFilter === 'has_url' ? 'selected' : '' ?>><?= $isRtl ? 'يحتوي على رابط' : 'With Canonical URL' ?></option>
                        <option value="no_url" <?= $urlFilter === 'no_url' ? 'selected' : '' ?>><?= $isRtl ? 'بدون رابط' : 'Without URL' ?></option>
                    </select>

                    <!-- Linked References Filter -->
                    <select name="references" class="admin-filter-select admin-select" aria-label="<?= $isRtl ? 'المراجع المرتبطة' : 'Linked References' ?>">
                        <option value="all"><?= $isRtl ? 'كافة المراجع' : 'All Reference States' ?></option>
                        <option value="has_refs" <?= $referencesFilter === 'has_refs' ? 'selected' : '' ?>><?= $isRtl ? 'مرتبط بإسناد' : 'Has References' ?></option>
                        <option value="no_refs" <?= $referencesFilter === 'no_refs' ? 'selected' : '' ?>><?= $isRtl ? 'غير مرتبط بإسناد' : 'No References' ?></option>
                    </select>

                    <!-- Action Buttons -->
                    <div class="admin-filter-actions">
                        <button type="submit" class="admin-btn admin-btn-emerald admin-filter-submit">
                            <?= icon('filter', 'icon-xs') ?>
                            <span><?= $isRtl ? 'تصفية' : 'Filter' ?></span>
                        </button>

                        <?php if ($hasActiveFilters): ?>
                            <a href="<?= base_url('website/admin/sources/index.php') ?>" class="admin-btn admin-btn-outline admin-filter-reset" title="<?= $isRtl ? 'إلغاء التصفية' : 'Reset Filters' ?>">
                                <?= icon('refresh', 'icon-xs') ?>
                                <span><?= $isRtl ? 'إلغاء' : 'Reset' ?></span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </form>
    </section>

    <!-- 4. Data Sources Table Card -->
    <section class="admin-card" aria-label="<?= $isRtl ? 'قائمة مصادر التوثيق' : 'Data Sources List' ?>">
        <div class="admin-card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
            <div class="card-title-wrap">
                <div class="card-title-icon">
                    <?= icon('database', 'icon-sm') ?>
                </div>
                <h2 class="card-heading"><?= $isRtl ? 'قائمة مصادر التوثيق' : 'Data Sources' ?></h2>
            </div>

            <span class="status-pill status-submitted">
                <?= number_format($total) ?> <?= $isRtl ? 'مصدر مسجل' : 'sources registered' ?>
            </span>
        </div>

        <div class="admin-card-body" style="padding: 0;">
            <?php if (!empty($items)): ?>
                <div class="admin-table-container">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th style="min-width: 240px;"><?= $isRtl ? 'المصدر والجهة' : 'Source & Organization' ?></th>
                                <th style="white-space: nowrap; min-width: 150px;"><?= $isRtl ? 'النوع' : 'Type' ?></th>
                                <th style="white-space: nowrap; min-width: 110px; text-align: center;"><?= $isRtl ? 'الاعتماد' : 'Classification' ?></th>
                                <th style="min-width: 200px;"><?= $isRtl ? 'الرابط الأساسي' : 'Canonical URL' ?></th>
                                <th style="white-space: nowrap; min-width: 110px; text-align: center;"><?= $isRtl ? 'المراجع المرتبطة' : 'References' ?></th>
                                <th style="white-space: nowrap; min-width: 130px; text-align: center;"><?= $isRtl ? 'آخر فحص مرجعي' : 'Latest Check' ?></th>
                                <th style="white-space: nowrap; min-width: 110px; text-align: center;"><?= $isRtl ? 'الإجراءات' : 'Actions' ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                                <tr>
                                    <!-- 1. Source Name & Organization -->
                                    <td>
                                        <div style="display: flex; align-items: flex-start; gap: 0.75rem;">
                                            <div style="width: 36px; height: 36px; border-radius: 8px; background: var(--admin-bg-muted); display: flex; align-items: center; justify-content: center; flex-shrink: 0; color: var(--admin-emerald); margin-top: 2px;">
                                                <?= icon($item['type_icon'], 'icon-xs') ?>
                                            </div>
                                            <div style="min-width: 0;">
                                                <div style="font-weight: 700; color: var(--admin-text-title); font-size: 0.95rem; line-height: 1.35; margin-bottom: 0.2rem;">
                                                    <a href="<?= base_url('website/admin/sources/view.php?id=' . (int)$item['id']) ?>" style="color: inherit; text-decoration: none;">
                                                        <?= htmlspecialchars($item['name']) ?>
                                                    </a>
                                                </div>
                                                <div style="font-size: 0.8rem; color: var(--admin-text-muted); display: flex; align-items: center; gap: 0.35rem;">
                                                    <?= icon('building', 'icon-xs') ?>
                                                    <span><?= htmlspecialchars($item['organization']) ?></span>
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- 2. Source Type Badge -->
                                    <td style="white-space: nowrap;">
                                        <span class="source-type-pill type-<?= htmlspecialchars($item['type_color']) ?>">
                                            <?= icon($item['type_icon'], 'icon-xs') ?>
                                            <span><?= htmlspecialchars($item['type_label']) ?></span>
                                        </span>
                                    </td>

                                    <!-- 3. Official Status Badge (Derived strictly from is_official) -->
                                    <td style="white-space: nowrap; text-align: center;">
                                        <span class="status-badge <?= $item['official_cls'] ?>" style="font-size: 0.75rem; padding: 0.25rem 0.65rem; border-radius: 6px; display: inline-block;">
                                            <?= htmlspecialchars($item['official_lbl']) ?>
                                        </span>
                                    </td>

                                    <!-- 4. Canonical URL -->
                                    <td>
                                        <?php if (!empty($item['canonical_url'])): ?>
                                            <a href="<?= htmlspecialchars($item['canonical_url']) ?>" target="_blank" rel="noopener noreferrer" style="display: inline-flex; align-items: center; gap: 0.35rem; color: var(--admin-emerald); font-size: 0.82rem; text-decoration: none; word-break: break-all;" title="<?= htmlspecialchars($item['canonical_url']) ?>">
                                                <?= icon('external-link', 'icon-xs') ?>
                                                <span style="direction: ltr; text-align: left;"><?= htmlspecialchars($item['display_url']) ?></span>
                                            </a>
                                        <?php else: ?>
                                            <span style="font-size: 0.8rem; color: var(--admin-text-muted); font-style: italic;">
                                                <?= $isRtl ? 'غير متوفر' : 'Not specified' ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- 5. Linked References Count -->
                                    <td style="white-space: nowrap; text-align: center;">
                                        <?php if ((int)$item['references_count'] > 0): ?>
                                            <a href="<?= base_url('website/admin/sources/view.php?id=' . (int)$item['id']) ?>#references" style="font-weight: 700; font-size: 0.85rem; color: var(--admin-emerald); text-decoration: none; background: rgba(24, 71, 52, 0.08); padding: 0.2rem 0.55rem; border-radius: 6px;">
                                                <?= number_format((int)$item['references_count']) ?> <?= $isRtl ? 'مرجع' : 'refs' ?>
                                            </a>
                                        <?php else: ?>
                                            <span style="font-size: 0.82rem; color: var(--admin-text-muted);">
                                                0
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- 6. Latest Reference Check Date -->
                                    <td style="white-space: nowrap; text-align: center;">
                                        <?php if (!empty($item['latest_checked_at'])): ?>
                                            <div style="font-size: 0.8rem; font-weight: 600; color: var(--admin-text-body); line-height: 1.35;">
                                                <?= htmlspecialchars(substr((string)$item['latest_checked_at'], 0, 10)) ?>
                                            </div>
                                            <div style="font-size: 0.7rem; color: var(--admin-text-muted);">
                                                <?= $isRtl ? 'فحص دوري' : 'Verified' ?>
                                            </div>
                                        <?php elseif (!empty($item['latest_retrieved_at'])): ?>
                                            <div style="font-size: 0.8rem; font-weight: 600; color: var(--admin-text-body); line-height: 1.35;">
                                                <?= htmlspecialchars(substr((string)$item['latest_retrieved_at'], 0, 10)) ?>
                                            </div>
                                            <div style="font-size: 0.7rem; color: var(--admin-text-muted);">
                                                <?= $isRtl ? 'تاريخ الجلب' : 'Retrieved' ?>
                                            </div>
                                        <?php else: ?>
                                            <span style="font-size: 0.8rem; color: var(--admin-text-muted);">
                                                <?= $isRtl ? 'غير متوفر' : 'Not available' ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- 7. Actions: Neutral Eye View + Green Pencil Edit -->
                                    <td style="white-space: nowrap; text-align: center;">
                                        <div style="display: inline-flex; gap: 0.5rem; justify-content: center; align-items: center;">
                                            <!-- View Details -->
                                            <a href="<?= base_url('website/admin/sources/view.php?id=' . (int)$item['id']) ?>" 
                                               class="admin-action-icon-btn admin-action-view" 
                                               title="<?= $isRtl ? 'عرض تفاصيل المصدر' : 'View Source Details' ?>" 
                                               aria-label="<?= $isRtl ? 'عرض تفاصيل المصدر' : 'View Source Details' ?>">
                                                <?= icon('eye', 'icon-sm') ?>
                                            </a>

                                            <!-- Edit Source -->
                                            <a href="<?= base_url('website/admin/sources/edit.php?id=' . (int)$item['id']) ?>" 
                                               class="admin-action-icon-btn admin-action-edit" 
                                               title="<?= $isRtl ? 'تعديل بيانات المصدر' : 'Edit Source' ?>" 
                                               aria-label="<?= $isRtl ? 'تعديل بيانات المصدر' : 'Edit Source' ?>">
                                                <?= icon('edit', 'icon-sm') ?>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Server-Side Pagination Bar -->
                <?php if ($totalPages > 1): ?>
                    <div class="admin-pagination-container">
                        <div class="pagination-counter">
                            <?= $isRtl 
                                ? 'عرض ' . ((($page - 1) * $perPage) + 1) . ' إلى ' . min($total, $page * $perPage) . ' من إجمالي ' . number_format($total) . ' مصدر'
                                : 'Showing ' . ((($page - 1) * $perPage) + 1) . ' to ' . min($total, $page * $perPage) . ' of ' . number_format($total) . ' sources'
                            ?>
                        </div>

                        <nav class="pagination-controls" aria-label="<?= $isRtl ? 'صفحات النتائج' : 'Pagination' ?>">
                            <a href="<?= sourcesPaginationUrl(max(1, $page - 1), $filters) ?>" class="pagination-btn <?= $page <= 1 ? 'is-disabled' : '' ?>" aria-label="<?= $isRtl ? 'الصفحة السابقة' : 'Previous Page' ?>">
                                <?= icon($isRtl ? 'chevron-right' : 'chevron-left', 'icon-xs') ?>
                            </a>

                            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                <?php if ($p === 1 || $p === $totalPages || ($p >= $page - 1 && $p <= $page + 1)): ?>
                                    <a href="<?= sourcesPaginationUrl($p, $filters) ?>" class="pagination-btn <?= $p === $page ? 'is-active' : '' ?>">
                                        <?= $p ?>
                                    </a>
                                <?php elseif ($p === $page - 2 || $p === $page + 2): ?>
                                    <span class="pagination-btn" style="border: none; background: transparent;">...</span>
                                <?php endif; ?>
                            <?php endfor; ?>

                            <a href="<?= sourcesPaginationUrl(min($totalPages, $page + 1), $filters) ?>" class="pagination-btn <?= $page >= $totalPages ? 'is-disabled' : '' ?>" aria-label="<?= $isRtl ? 'الصفحة التالية' : 'Next Page' ?>">
                                <?= icon($isRtl ? 'chevron-left' : 'chevron-right', 'icon-xs') ?>
                            </a>
                        </nav>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <!-- Truthful Empty State when Zero Sources Found -->
                <div class="admin-empty-state">
                    <div class="empty-icon-wrap">
                        <?= icon('database', 'icon-md') ?>
                    </div>
                    <h3 class="empty-title">
                        <?= $isRtl ? 'لا توجد مصادر توثيق حتى الآن.' : 'No data sources recorded yet.' ?>
                    </h3>
                    <p class="empty-desc">
                        <?= $isRtl 
                            ? 'أضف مصادر موثوقة لربط معلومات الحملات والخدمات بمراجع واضحة وقابلة للمراجعة.' 
                            : 'Add authoritative sources to attribute campaign and service information with verifiable references.' 
                        ?>
                    </p>
                    <div style="margin-top: 1rem;">
                        <a href="<?= base_url('website/admin/sources/create.php') ?>" class="admin-btn admin-btn-emerald">
                            <?= icon('plus', 'icon-xs') ?>
                            <span><?= $isRtl ? 'إضافة مصدر توثيق' : 'Add Data Source' ?></span>
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- 5. Source Analytics & Distribution Summary (Real Data Derived) -->
    <?php if (!empty($items) && $counts['total_sources'] > 0): ?>
        <section class="source-analytics-grid" aria-label="<?= $isRtl ? 'تحليلات مصادر التوثيق' : 'Sources Analytics' ?>">
            <!-- Official vs Non-Official Distribution -->
            <div class="admin-card" style="margin: 0; padding: 1.25rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                    <span style="font-weight: 700; font-size: 0.92rem; color: var(--admin-text-title);">
                        <?= $isRtl ? 'نسبة الاعتماد الرسمي' : 'Official Classification Ratio' ?>
                    </span>
                    <span style="font-size: 0.8rem; color: var(--admin-text-muted);">
                        <?= $counts['official_sources'] ?> / <?= $counts['total_sources'] ?>
                    </span>
                </div>
                <?php 
                    $officialPct = $counts['total_sources'] > 0 ? round(($counts['official_sources'] / $counts['total_sources']) * 100, 1) : 0;
                    $nonOfficialPct = 100 - $officialPct;
                ?>
                <div class="source-stat-bar-track">
                    <div class="source-stat-bar-fill" style="width: <?= $officialPct ?>%; background: var(--admin-emerald);"></div>
                </div>
                <div style="display: flex; justify-content: space-between; margin-top: 0.5rem; font-size: 0.75rem; color: var(--admin-text-muted);">
                    <span><?= $isRtl ? 'رسمي' : 'Official' ?>: <strong><?= $officialPct ?>%</strong></span>
                    <span><?= $isRtl ? 'غير رسمي' : 'Non-official' ?>: <strong><?= $nonOfficialPct ?>%</strong></span>
                </div>
            </div>

            <!-- Source Types Breakdown -->
            <div class="admin-card" style="margin: 0; padding: 1.25rem;">
                <div style="font-weight: 700; font-size: 0.92rem; color: var(--admin-text-title); margin-bottom: 0.75rem;">
                    <?= $isRtl ? 'توزيع أنواع المصادر' : 'Source Types Breakdown' ?>
                </div>
                <div style="display: flex; flex-direction: column; gap: 0.45rem;">
                    <?php foreach (array_slice($typeDistribution, 0, 4) as $td): ?>
                        <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.8rem;">
                            <span style="display: inline-flex; align-items: center; gap: 0.35rem; color: var(--admin-text-body);">
                                <?= icon($td['icon'], 'icon-xs') ?>
                                <span><?= htmlspecialchars($td['label']) ?></span>
                            </span>
                            <span style="font-weight: 700; color: var(--admin-text-title); font-variant-numeric: tabular-nums;">
                                <?= $td['count'] ?> (<?= $td['percentage'] ?>%)
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Provenance & Reference Coverage -->
            <div class="admin-card" style="margin: 0; padding: 1.25rem;">
                <div style="font-weight: 700; font-size: 0.92rem; color: var(--admin-text-title); margin-bottom: 0.75rem;">
                    <?= $isRtl ? 'تغطية إسناد البيانات' : 'Data Attribution Coverage' ?>
                </div>
                <div style="font-size: 0.82rem; color: var(--admin-text-body); line-height: 1.55;">
                    <?= $isRtl
                        ? 'تم ربط <strong>' . number_format($counts['linked_references']) . '</strong> مرجع إسناد عبر <strong>' . number_format($counts['sources_referenced']) . '</strong> مصدر نشط مسجل في النظام.'
                        : '<strong>' . number_format($counts['linked_references']) . '</strong> references linked across <strong>' . number_format($counts['sources_referenced']) . '</strong> active sources.'
                    ?>
                </div>
                <div style="margin-top: 0.75rem; font-size: 0.78rem; color: var(--admin-text-muted);">
                    <?= $isRtl ? 'المصادر ذات الروابط الأساسية: ' . $counts['sources_with_url'] : 'Sources with Canonical URLs: ' . $counts['sources_with_url'] ?>
                </div>
            </div>
        </section>
    <?php endif; ?>
</div>

<?php require_once dirname(__DIR__) . '/includes/layout-end.php'; ?>
