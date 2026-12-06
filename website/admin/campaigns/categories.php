<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';
require_once $projectRoot . '/backend/repositories/AdminCampaignCategoryRepository.php';
require_once $projectRoot . '/backend/services/AdminCampaignCategoryService.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Services\AdminCampaignCategoryService;

$activeAdminPage = 'campaign_categories';
$siteTitle = $isRtl ? 'تصنيفات الحملات | لوحة تحكم حجك' : 'Campaign Categories | Hajjk Admin';

$categoryService = new AdminCampaignCategoryService();

// Handle POST actions (Create, Update, Toggle Active, Safe Delete)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $csrfToken = (string)($_POST['_csrf_token'] ?? '');
    if (!verify_csrf($csrfToken)) {
        Session::set('category_flash', [
            'type'    => 'error',
            'message' => $isRtl ? 'انتهت صلاحية جلسة الأمان، يرجى إعادة المحاولة.' : 'Security session expired. Please try again.',
        ]);
        redirect(base_url('website/admin/campaigns/categories.php'));
    }

    $action = trim((string)($_POST['action'] ?? ''));

    // 1. Create Category
    if ($action === 'create') {
        $input = [
            'name_ar'        => trim((string)($_POST['name_ar'] ?? '')),
            'name_en'        => trim((string)($_POST['name_en'] ?? '')),
            'code'           => trim((string)($_POST['code'] ?? '')),
            'description_ar' => trim((string)($_POST['description_ar'] ?? '')),
            'description_en' => trim((string)($_POST['description_en'] ?? '')),
            'sort_order'     => (int)($_POST['sort_order'] ?? 0),
            'is_active'      => isset($_POST['is_active']) ? 1 : 0,
        ];
        $result = $categoryService->createCategory($input);
        if ($result['success']) {
            Session::set('category_flash', [
                'type'    => 'success',
                'message' => $result['message'],
            ]);
        } else {
            $errMsg = !empty($result['errors']) ? implode(' ', $result['errors']) : $result['message'];
            Session::set('category_flash', [
                'type'    => 'error',
                'message' => $errMsg,
            ]);
        }
    }

    // 2. Update Category
    elseif ($action === 'update') {
        $id = (int)($_POST['category_id'] ?? 0);
        $input = [
            'name_ar'        => trim((string)($_POST['name_ar'] ?? '')),
            'name_en'        => trim((string)($_POST['name_en'] ?? '')),
            'code'           => trim((string)($_POST['code'] ?? '')),
            'description_ar' => trim((string)($_POST['description_ar'] ?? '')),
            'description_en' => trim((string)($_POST['description_en'] ?? '')),
            'sort_order'     => (int)($_POST['sort_order'] ?? 0),
            'is_active'      => isset($_POST['is_active']) ? 1 : 0,
        ];
        $result = $categoryService->updateCategory($id, $input);
        if ($result['success']) {
            Session::set('category_flash', [
                'type'    => 'success',
                'message' => $result['message'],
            ]);
        } else {
            $errMsg = !empty($result['errors']) ? implode(' ', $result['errors']) : $result['message'];
            Session::set('category_flash', [
                'type'    => 'error',
                'message' => $errMsg,
            ]);
        }
    }

    // 3. Toggle Status (Activate / Deactivate)
    elseif ($action === 'toggle_status') {
        $id = (int)($_POST['category_id'] ?? 0);
        $newStatus = (bool)((int)($_POST['status'] ?? 0));
        $result = $categoryService->toggleStatus($id, $newStatus);
        Session::set('category_flash', [
            'type'    => $result['success'] ? 'success' : 'error',
            'message' => $result['message'],
        ]);
    }

    // 4. Safe Delete
    elseif ($action === 'delete') {
        $id = (int)($_POST['category_id'] ?? 0);
        $result = $categoryService->deleteCategory($id);
        Session::set('category_flash', [
            'type'    => $result['success'] ? 'success' : 'error',
            'message' => $result['message'],
        ]);
    }

    redirect(base_url('website/admin/campaigns/categories.php'));
}

// Fetch all categories with real campaign usage count
$categories = $categoryService->getAllCategories();

// Calculate summary KPI metrics
$totalCategories = count($categories);
$activeCategories = count(array_filter($categories, fn($c) => (int)$c['is_active'] === 1));
$inactiveCategories = $totalCategories - $activeCategories;
$totalAssignedCampaigns = array_sum(array_map(fn($c) => (int)$c['campaigns_count'], $categories));

// Flash message
$flash = Session::get('category_flash');
Session::remove('category_flash');

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<style>
/* Scoped Styles for Campaign Categories Directory */
.cat-table-wrap {
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}

.cat-compact-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.875rem;
}

.cat-compact-table th {
    padding: 0.75rem 0.85rem;
    font-size: 0.8rem;
    font-weight: 700;
    color: var(--admin-text-muted);
    background: var(--admin-card-header-bg, rgba(0, 0, 0, 0.02));
    border-bottom: 1px solid var(--admin-border);
    white-space: nowrap;
    text-align: inherit;
}

.cat-compact-table td {
    padding: 0.65rem 0.85rem;
    vertical-align: middle;
    border-bottom: 1px solid var(--admin-border);
    height: 60px;
    box-sizing: border-box;
}

.cat-compact-table tbody tr:hover {
    background: rgba(16, 185, 129, 0.03);
}

.cat-sort-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 26px;
    height: 26px;
    padding: 0 0.25rem;
    border-radius: 6px;
    font-weight: 700;
    font-size: 0.84rem;
    color: var(--admin-text-muted);
    background: rgba(100, 116, 139, 0.08);
}

.cat-name-ar {
    font-weight: 700;
    color: var(--admin-text-main);
    font-size: 0.92rem;
    white-space: nowrap;
}

.cat-name-en {
    font-weight: 600;
    color: var(--admin-text-main);
    font-size: 0.875rem;
    white-space: nowrap;
}

.cat-code-chip {
    display: inline-flex;
    align-items: center;
    padding: 0.2rem 0.55rem;
    border-radius: 4px;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
    font-size: 0.78rem;
    font-weight: 600;
    color: var(--admin-text-main);
    background: rgba(100, 116, 139, 0.1);
    border: 1px solid rgba(100, 116, 139, 0.2);
    letter-spacing: 0.02em;
    direction: ltr;
}

[data-theme="dark"] .cat-code-chip {
    background: rgba(148, 163, 184, 0.15);
    border-color: rgba(148, 163, 184, 0.25);
    color: #e2e8f0;
}

.cat-status-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.22rem 0.6rem;
    border-radius: 9999px;
    font-size: 0.76rem;
    font-weight: 700;
    white-space: nowrap;
}

.cat-status-pill.is-active {
    background: rgba(16, 185, 129, 0.12);
    color: #059669;
    border: 1px solid rgba(16, 185, 129, 0.28);
}

[data-theme="dark"] .cat-status-pill.is-active {
    background: rgba(16, 185, 129, 0.2);
    color: #34d399;
    border-color: rgba(52, 211, 153, 0.35);
}

.cat-status-pill.is-inactive {
    background: rgba(148, 163, 184, 0.12);
    color: #64748b;
    border: 1px solid rgba(148, 163, 184, 0.28);
}

[data-theme="dark"] .cat-status-pill.is-inactive {
    background: rgba(148, 163, 184, 0.2);
    color: #94a3b8;
    border-color: rgba(148, 163, 184, 0.35);
}

.cat-num-pill {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 28px;
    height: 24px;
    padding: 0 0.45rem;
    border-radius: 9999px;
    font-size: 0.82rem;
    font-weight: 700;
    background: rgba(16, 185, 129, 0.1);
    color: var(--admin-emerald, #059669);
    border: 1px solid rgba(16, 185, 129, 0.25);
}

.cat-num-pill.is-zero {
    background: rgba(148, 163, 184, 0.08);
    color: var(--admin-text-muted);
    border-color: rgba(148, 163, 184, 0.2);
}

.cat-time-layout {
    display: flex;
    flex-direction: column;
    gap: 0.15rem;
    font-size: 0.78rem;
    line-height: 1.25;
    direction: ltr;
}

.cat-time-date {
    font-weight: 600;
    color: var(--admin-text-main);
}

.cat-time-hour {
    font-size: 0.72rem;
    color: var(--admin-text-muted);
}

/* Action Icon Buttons */
.cat-actions-row {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.4rem;
    flex-wrap: nowrap;
}

.cat-act-btn {
    width: 32px;
    height: 32px;
    min-width: 32px;
    min-height: 32px;
    padding: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 6px;
    cursor: pointer;
    border: 1px solid transparent;
    transition: all 0.15s ease-in-out;
    background: transparent;
    flex-shrink: 0;
    box-sizing: border-box;
}

.cat-act-btn:focus-visible {
    outline: 2px solid var(--admin-emerald);
    outline-offset: 2px;
}

.cat-act-edit {
    color: var(--admin-emerald, #059669);
    background: rgba(16, 185, 129, 0.08);
    border-color: rgba(16, 185, 129, 0.25);
}
.cat-act-edit:hover {
    background: var(--admin-emerald, #059669);
    color: #ffffff;
    border-color: var(--admin-emerald, #059669);
    transform: translateY(-1px);
}
[data-theme="dark"] .cat-act-edit {
    color: #34d399;
    background: rgba(16, 185, 129, 0.2);
    border-color: rgba(52, 211, 153, 0.35);
}
[data-theme="dark"] .cat-act-edit:hover {
    background: #10b981;
    color: #ffffff;
}

.cat-act-deactivate {
    color: #b45309;
    background: rgba(245, 158, 11, 0.08);
    border-color: rgba(245, 158, 11, 0.25);
}
.cat-act-deactivate:hover {
    background: #d97706;
    color: #ffffff;
    border-color: #d97706;
    transform: translateY(-1px);
}
[data-theme="dark"] .cat-act-deactivate {
    color: #fbbf24;
    background: rgba(245, 158, 11, 0.2);
    border-color: rgba(251, 191, 36, 0.35);
}
[data-theme="dark"] .cat-act-deactivate:hover {
    background: #f59e0b;
    color: #ffffff;
}

.cat-act-activate {
    color: #059669;
    background: rgba(16, 185, 129, 0.08);
    border-color: rgba(16, 185, 129, 0.25);
}
.cat-act-activate:hover {
    background: #10b981;
    color: #ffffff;
    border-color: #10b981;
    transform: translateY(-1px);
}
[data-theme="dark"] .cat-act-activate {
    color: #34d399;
    background: rgba(16, 185, 129, 0.2);
    border-color: rgba(52, 211, 153, 0.35);
}
[data-theme="dark"] .cat-act-activate:hover {
    background: #10b981;
    color: #ffffff;
}

.cat-act-delete {
    color: #dc2626;
    background: rgba(220, 38, 38, 0.08);
    border-color: rgba(220, 38, 38, 0.25);
}
.cat-act-delete:hover {
    background: #dc2626;
    color: #ffffff;
    border-color: #dc2626;
    transform: translateY(-1px);
}
[data-theme="dark"] .cat-act-delete {
    color: #f87171;
    background: rgba(220, 38, 38, 0.2);
    border-color: rgba(248, 113, 113, 0.35);
}
[data-theme="dark"] .cat-act-delete:hover {
    background: #dc2626;
    color: #ffffff;
}

.cat-act-locked {
    opacity: 0.45;
    cursor: not-allowed;
    background: rgba(148, 163, 184, 0.1);
    color: #64748b;
    border-color: rgba(148, 163, 184, 0.2);
}
[data-theme="dark"] .cat-act-locked {
    background: rgba(148, 163, 184, 0.15);
    color: #94a3b8;
    border-color: rgba(148, 163, 184, 0.25);
}

/* Mobile Category Cards */
.cat-cards-container {
    display: none;
    padding: 0.85rem;
    gap: 0.75rem;
    flex-direction: column;
}

.cat-card-item {
    background: var(--admin-card-bg, #ffffff);
    border: 1px solid var(--admin-border);
    border-radius: var(--radius-md, 8px);
    padding: 0.85rem;
    display: flex;
    flex-direction: column;
    gap: 0.65rem;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
}

.cat-card-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 0.75rem;
}

.cat-card-titles {
    display: flex;
    flex-direction: column;
    gap: 0.15rem;
    flex: 1;
    min-width: 0;
}

.cat-card-titles .cat-name-ar {
    font-size: 0.95rem;
    white-space: normal;
    word-break: break-word;
}

.cat-card-titles .cat-name-en {
    font-size: 0.84rem;
    color: var(--admin-text-muted);
    white-space: normal;
    word-break: break-word;
}

.cat-card-meta {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 0.5rem;
    padding: 0.55rem 0;
    border-top: 1px solid var(--admin-border);
    border-bottom: 1px solid var(--admin-border);
}

.cat-card-meta-cell {
    display: flex;
    flex-direction: column;
    gap: 0.2rem;
}

.cat-card-meta-label {
    font-size: 0.72rem;
    font-weight: 600;
    color: var(--admin-text-muted);
}

.cat-card-bottom {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
}

@media (max-width: 768px) {
    .cat-table-wrap {
        display: none !important;
    }
    .cat-cards-container {
        display: flex !important;
    }
}
</style>

<div class="admin-content-container">
    <!-- 1. Breadcrumb & Page Header -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/admin/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Dashboard' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <a href="<?= base_url('website/admin/campaigns/index.php') ?>"><?= $isRtl ? 'إدارة الحملات' : 'Campaign Management' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'تصنيفات الحملات' : 'Campaign Categories' ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('tag', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'تصنيفات الحملات' : 'Campaign Categories' ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl 
                    ? 'إدارة التصنيفات المعتمدة لحملات الحج في المنظومة، وتحديد ترتيب ظهورها وحالات تفعيلها.' 
                    : 'Manage official Hajj campaign classifications, display ordering, and availability status.' ?>
            </p>
        </div>

        <div class="admin-header-actions">
            <button type="button" class="admin-btn admin-btn-emerald" onclick="openAddCategoryModal();">
                <?= icon('plus', 'icon-xs') ?>
                <span><?= $isRtl ? 'إضافة تصنيف جديد' : 'Add Category' ?></span>
            </button>
        </div>
    </header>

    <!-- Flash Message Notification -->
    <?php if ($flash): ?>
        <div class="alert <?= $flash['type'] === 'success' ? 'alert-success' : 'alert-error' ?>" style="margin-bottom: 1.5rem; display: flex; align-items: center; justify-content: space-between; padding: 1rem 1.25rem; border-radius: var(--radius-md); border: 1px solid <?= $flash['type'] === 'success' ? 'rgba(16, 185, 129, 0.4)' : 'rgba(239, 68, 68, 0.4)' ?>; background: <?= $flash['type'] === 'success' ? 'rgba(16, 185, 129, 0.1)' : 'rgba(239, 68, 68, 0.1)' ?>; color: <?= $flash['type'] === 'success' ? '#059669' : '#dc2626' ?>;">
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <?= icon($flash['type'] === 'success' ? 'check-circle' : 'alert-triangle', 'icon-sm') ?>
                <span><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <button type="button" onclick="this.parentElement.remove();" style="background: transparent; border: none; cursor: pointer; color: inherit; padding: 0.25rem;">
                <?= icon('x', 'icon-xs') ?>
            </button>
        </div>
    <?php endif; ?>

    <!-- 2. KPI Metrics -->
    <section class="admin-metrics-grid" aria-label="<?= $isRtl ? 'مؤشرات تصنيفات الحملات' : 'Category Key Indicators' ?>" style="margin-bottom: 2rem;">
        <!-- Metric 1: Total Categories -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-emerald">
                <?= icon('tag', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($totalCategories) ?></span>
                <span class="metric-label"><?= $isRtl ? 'إجمالي التصنيفات' : 'Total Categories' ?></span>
            </div>
        </div>

        <!-- Metric 2: Active Categories -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-emerald">
                <?= icon('check-circle', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($activeCategories) ?></span>
                <span class="metric-label"><?= $isRtl ? 'التصنيفات النشطة' : 'Active Categories' ?></span>
            </div>
        </div>

        <!-- Metric 3: Inactive Categories -->
        <div class="admin-metric-card">
            <div class="metric-icon-box" style="background: rgba(148, 163, 184, 0.15); color: #64748b;">
                <?= icon('minus', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($inactiveCategories) ?></span>
                <span class="metric-label"><?= $isRtl ? 'التصنيفات المعطلة' : 'Inactive Categories' ?></span>
            </div>
        </div>

        <!-- Metric 4: Assigned Campaigns -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-gold">
                <?= icon('campaigns', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($totalAssignedCampaigns) ?></span>
                <span class="metric-label"><?= $isRtl ? 'الحملات المرتبطة بتصنيف' : 'Assigned Campaigns' ?></span>
            </div>
        </div>
    </section>

    <!-- 3. Categories Management Table Card -->
    <section class="admin-card" aria-label="<?= $isRtl ? 'جدول تصنيفات الحملات' : 'Categories Table' ?>">
        <div class="admin-card-header" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div class="card-title-wrap">
                <div class="card-title-icon">
                    <?= icon('tag', 'icon-sm') ?>
                </div>
                <h2 class="card-heading"><?= $isRtl ? 'قائمة تصنيفات الحملات' : 'Campaign Categories Directory' ?></h2>
            </div>
            <span class="status-pill status-submitted">
                <?= number_format($totalCategories) ?> <?= $isRtl ? 'تصنيف معرّف' : 'categories' ?>
            </span>
        </div>

        <div class="admin-card-body" style="padding: 0;">
            <?php if (!empty($categories)): ?>
                <!-- Desktop Compact Table (visible > 768px) -->
                <div class="cat-table-wrap">
                    <table class="cat-compact-table">
                        <thead>
                            <tr>
                                <th style="width: 50px; text-align: center;"><?= $isRtl ? 'الترتيب' : 'Sort' ?></th>
                                <th><?= $isRtl ? 'اسم التصنيف (عربي)' : 'Category Name (AR)' ?></th>
                                <th><?= $isRtl ? 'اسم التصنيف (إنجليزي)' : 'Category Name (EN)' ?></th>
                                <th style="width: 140px;"><?= $isRtl ? 'الرمز التعريفي' : 'Code' ?></th>
                                <th style="width: 110px;"><?= $isRtl ? 'الحالة' : 'Status' ?></th>
                                <th style="width: 110px; text-align: center;"><?= $isRtl ? 'الحملات المرتبطة' : 'Linked Campaigns' ?></th>
                                <th style="width: 120px;"><?= $isRtl ? 'آخر تحديث' : 'Last Updated' ?></th>
                                <th style="width: 120px; text-align: center;"><?= $isRtl ? 'الإجراءات' : 'Actions' ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categories as $cat): ?>
                                <?php 
                                    $catId = (int)$cat['id'];
                                    $isActive = (int)$cat['is_active'] === 1;
                                    $usageCount = (int)$cat['campaigns_count'];
                                    $dateStr = '—';
                                    $timeStr = '';
                                    if (!empty($cat['updated_at'])) {
                                        $ts = strtotime((string)$cat['updated_at']);
                                        if ($ts) {
                                            $dateStr = date('Y-m-d', $ts);
                                            $timeStr = date('H:i', $ts);
                                        }
                                    }
                                ?>
                                <tr>
                                    <td style="text-align: center;">
                                        <span class="cat-sort-badge">
                                            <?= (int)$cat['sort_order'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="cat-name-ar">
                                            <?= htmlspecialchars($cat['name_ar'], ENT_QUOTES, 'UTF-8') ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="cat-name-en">
                                            <?= !empty($cat['name_en']) ? htmlspecialchars($cat['name_en'], ENT_QUOTES, 'UTF-8') : '<span style="color: var(--admin-text-muted);">—</span>' ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="cat-code-chip">
                                            <?= htmlspecialchars($cat['code'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($isActive): ?>
                                            <span class="cat-status-pill is-active">
                                                <?= icon('check-circle', 'icon-xs') ?>
                                                <span><?= $isRtl ? 'نشط' : 'Active' ?></span>
                                            </span>
                                        <?php else: ?>
                                            <span class="cat-status-pill is-inactive">
                                                <?= icon('minus', 'icon-xs') ?>
                                                <span><?= $isRtl ? 'معطل' : 'Inactive' ?></span>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align: center;">
                                        <span class="cat-num-pill <?= $usageCount === 0 ? 'is-zero' : '' ?>">
                                            <?= $usageCount ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="cat-time-layout" style="text-align: <?= $isRtl ? 'right' : 'left' ?>;">
                                            <span class="cat-time-date"><?= $dateStr ?></span>
                                            <?php if ($timeStr !== ''): ?>
                                                <span class="cat-time-hour"><?= $timeStr ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td style="text-align: center;">
                                        <div class="cat-actions-row">
                                            <!-- Edit Icon Button -->
                                            <button 
                                                type="button" 
                                                class="cat-act-btn cat-act-edit" 
                                                title="<?= $isRtl ? 'تعديل التصنيف' : 'Edit Category' ?>"
                                                aria-label="<?= $isRtl ? 'تعديل التصنيف' : 'Edit Category' ?>"
                                                onclick="openEditCategoryModal(<?= htmlspecialchars(json_encode($cat, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8') ?>);"
                                            >
                                                <?= icon('edit', 'icon-xs') ?>
                                            </button>

                                            <!-- Toggle Status Icon Button -->
                                            <form method="POST" action="<?= base_url('website/admin/campaigns/categories.php') ?>" style="display: inline; margin: 0;">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="toggle_status">
                                                <input type="hidden" name="category_id" value="<?= $catId ?>">
                                                <input type="hidden" name="status" value="<?= $isActive ? '0' : '1' ?>">
                                                <button 
                                                    type="submit" 
                                                    class="cat-act-btn <?= $isActive ? 'cat-act-deactivate' : 'cat-act-activate' ?>" 
                                                    title="<?= $isActive ? ($isRtl ? 'تعطيل التصنيف' : 'Deactivate Category') : ($isRtl ? 'تفعيل التصنيف' : 'Activate Category') ?>"
                                                    aria-label="<?= $isActive ? ($isRtl ? 'تعطيل التصنيف' : 'Deactivate Category') : ($isRtl ? 'تفعيل التصنيف' : 'Activate Category') ?>"
                                                >
                                                    <?= icon($isActive ? 'minus' : 'check-circle', 'icon-xs') ?>
                                                </button>
                                            </form>

                                            <!-- Safe Delete Icon Button -->
                                            <?php if ($usageCount === 0): ?>
                                                <form method="POST" action="<?= base_url('website/admin/campaigns/categories.php') ?>" style="display: inline; margin: 0;" onsubmit="return confirm('<?= $isRtl ? 'هل أنت متأكد من رغبتك في حذف هذا التصنيف نهائياً؟' : 'Are you sure you want to permanently delete this category?' ?>');">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="category_id" value="<?= $catId ?>">
                                                    <button 
                                                        type="submit" 
                                                        class="cat-act-btn cat-act-delete" 
                                                        title="<?= $isRtl ? 'حذف التصنيف غير المستخدم' : 'Delete unused category' ?>"
                                                        aria-label="<?= $isRtl ? 'حذف التصنيف غير المستخدم' : 'Delete unused category' ?>"
                                                    >
                                                        <?= icon('trash', 'icon-xs') ?>
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <button 
                                                    type="button" 
                                                    class="cat-act-btn cat-act-locked" 
                                                    disabled 
                                                    title="<?= $isRtl ? 'لا يمكن حذف التصنيف لوجود حملات مرتبطة به. يمكنك تعطيله بدلاً من ذلك.' : 'Cannot delete category with linked campaigns. Deactivate it instead.' ?>"
                                                    aria-label="<?= $isRtl ? 'لا يمكن حذف التصنيف لوجود حملات مرتبطة به. يمكنك تعطيله بدلاً من ذلك.' : 'Cannot delete category with linked campaigns. Deactivate it instead.' ?>"
                                                >
                                                    <?= icon('lock', 'icon-xs') ?>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Mobile Compact Cards (visible <= 768px) -->
                <div class="cat-cards-container">
                    <?php foreach ($categories as $cat): ?>
                        <?php 
                            $catId = (int)$cat['id'];
                            $isActive = (int)$cat['is_active'] === 1;
                            $usageCount = (int)$cat['campaigns_count'];
                            $dateStr = '—';
                            $timeStr = '';
                            if (!empty($cat['updated_at'])) {
                                $ts = strtotime((string)$cat['updated_at']);
                                if ($ts) {
                                    $dateStr = date('Y-m-d', $ts);
                                    $timeStr = date('H:i', $ts);
                                }
                            }
                        ?>
                        <article class="cat-card-item">
                            <!-- Top: Names & Status -->
                            <div class="cat-card-top">
                                <div class="cat-card-titles">
                                    <div class="cat-name-ar">
                                        <?= htmlspecialchars($cat['name_ar'], ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                    <div class="cat-name-en">
                                        <?= !empty($cat['name_en']) ? htmlspecialchars($cat['name_en'], ENT_QUOTES, 'UTF-8') : '—' ?>
                                    </div>
                                </div>
                                <div>
                                    <?php if ($isActive): ?>
                                        <span class="cat-status-pill is-active">
                                            <?= icon('check-circle', 'icon-xs') ?>
                                            <span><?= $isRtl ? 'نشط' : 'Active' ?></span>
                                        </span>
                                    <?php else: ?>
                                        <span class="cat-status-pill is-inactive">
                                            <?= icon('minus', 'icon-xs') ?>
                                            <span><?= $isRtl ? 'معطل' : 'Inactive' ?></span>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Middle: Code, Linked Campaigns, Sort, Updated -->
                            <div class="cat-card-meta">
                                <div class="cat-card-meta-cell">
                                    <span class="cat-card-meta-label"><?= $isRtl ? 'الرمز التعريفي' : 'Code' ?></span>
                                    <div>
                                        <span class="cat-code-chip">
                                            <?= htmlspecialchars($cat['code'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="cat-card-meta-cell">
                                    <span class="cat-card-meta-label"><?= $isRtl ? 'الحملات المرتبطة' : 'Linked Campaigns' ?></span>
                                    <div>
                                        <span class="cat-num-pill <?= $usageCount === 0 ? 'is-zero' : '' ?>">
                                            <?= $usageCount ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="cat-card-meta-cell">
                                    <span class="cat-card-meta-label"><?= $isRtl ? 'الترتيب' : 'Sort Order' ?></span>
                                    <div>
                                        <span class="cat-sort-badge">
                                            <?= (int)$cat['sort_order'] ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="cat-card-meta-cell">
                                    <span class="cat-card-meta-label"><?= $isRtl ? 'آخر تحديث' : 'Last Updated' ?></span>
                                    <div class="cat-time-layout">
                                        <span class="cat-time-date"><?= $dateStr ?></span>
                                        <?php if ($timeStr !== ''): ?>
                                            <span class="cat-time-hour"><?= $timeStr ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Bottom: Actions Only (Horizontal Icons) -->
                            <div class="cat-card-bottom">
                                <span style="font-size: 0.76rem; color: var(--admin-text-muted); font-weight: 600;">
                                    <?= $isRtl ? 'الإجراءات' : 'Actions' ?>
                                </span>
                                <div class="cat-actions-row">
                                    <!-- Edit Icon Button -->
                                    <button 
                                        type="button" 
                                        class="cat-act-btn cat-act-edit" 
                                        title="<?= $isRtl ? 'تعديل التصنيف' : 'Edit Category' ?>"
                                        aria-label="<?= $isRtl ? 'تعديل التصنيف' : 'Edit Category' ?>"
                                        onclick="openEditCategoryModal(<?= htmlspecialchars(json_encode($cat, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8') ?>);"
                                    >
                                        <?= icon('edit', 'icon-xs') ?>
                                    </button>

                                    <!-- Toggle Status Icon Button -->
                                    <form method="POST" action="<?= base_url('website/admin/campaigns/categories.php') ?>" style="display: inline; margin: 0;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="category_id" value="<?= $catId ?>">
                                        <input type="hidden" name="status" value="<?= $isActive ? '0' : '1' ?>">
                                        <button 
                                            type="submit" 
                                            class="cat-act-btn <?= $isActive ? 'cat-act-deactivate' : 'cat-act-activate' ?>" 
                                            title="<?= $isActive ? ($isRtl ? 'تعطيل التصنيف' : 'Deactivate Category') : ($isRtl ? 'تفعيل التصنيف' : 'Activate Category') ?>"
                                            aria-label="<?= $isActive ? ($isRtl ? 'تعطيل التصنيف' : 'Deactivate Category') : ($isRtl ? 'تفعيل التصنيف' : 'Activate Category') ?>"
                                        >
                                            <?= icon($isActive ? 'minus' : 'check-circle', 'icon-xs') ?>
                                        </button>
                                    </form>

                                    <!-- Safe Delete Icon Button -->
                                    <?php if ($usageCount === 0): ?>
                                        <form method="POST" action="<?= base_url('website/admin/campaigns/categories.php') ?>" style="display: inline; margin: 0;" onsubmit="return confirm('<?= $isRtl ? 'هل أنت متأكد من رغبتك في حذف هذا التصنيف نهائياً؟' : 'Are you sure you want to permanently delete this category?' ?>');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="category_id" value="<?= $catId ?>">
                                            <button 
                                                type="submit" 
                                                class="cat-act-btn cat-act-delete" 
                                                title="<?= $isRtl ? 'حذف التصنيف غير المستخدم' : 'Delete unused category' ?>"
                                                aria-label="<?= $isRtl ? 'حذف التصنيف غير المستخدم' : 'Delete unused category' ?>"
                                            >
                                                <?= icon('trash', 'icon-xs') ?>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <button 
                                            type="button" 
                                            class="cat-act-btn cat-act-locked" 
                                            disabled 
                                            title="<?= $isRtl ? 'لا يمكن حذف التصنيف لوجود حملات مرتبطة به. يمكنك تعطيله بدلاً من ذلك.' : 'Cannot delete category with linked campaigns. Deactivate it instead.' ?>"
                                            aria-label="<?= $isRtl ? 'لا يمكن حذف التصنيف لوجود حملات مرتبطة به. يمكنك تعطيله بدلاً من ذلك.' : 'Cannot delete category with linked campaigns. Deactivate it instead.' ?>"
                                        >
                                            <?= icon('lock', 'icon-xs') ?>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <!-- Clean Empty State when no categories exist -->
                <div style="padding: 4.5rem 2rem; text-align: center;">
                    <div style="width: 72px; height: 72px; margin: 0 auto 1.5rem; border-radius: 50%; background: rgba(16, 185, 129, 0.1); color: var(--admin-emerald); display: flex; align-items: center; justify-content: center;">
                        <?= icon('tag', 'icon-lg') ?>
                    </div>
                    <h3 style="margin: 0 0 0.5rem; font-size: 1.25rem; font-weight: 800; color: var(--admin-text-main);">
                        <?= $isRtl ? 'لا توجد تصنيفات معرّفة حالياً في النظام' : 'No campaign categories currently defined in the system' ?>
                    </h3>
                    <p style="margin: 0 auto 1.75rem; max-width: 520px; font-size: 0.92rem; color: var(--admin-text-muted); line-height: 1.6;">
                        <?= $isRtl 
                            ? 'لم يتم إضافة أي تصنيفات لحملات الحج حتى الآن. تتولى إدارة المنصة تحديد التصنيفات المعتمدة ليتمكن ممثلو الحملات من اختيارها لاحقاً.' 
                            : 'No Hajj campaign categories have been added yet. Platform administration is the authority responsible for defining official categories for representatives to select.' ?>
                    </p>
                    <button type="button" class="admin-btn admin-btn-emerald" onclick="openAddCategoryModal();">
                        <?= icon('plus', 'icon-xs') ?>
                        <span><?= $isRtl ? 'إضافة أول تصنيف الآن' : 'Add First Category Now' ?></span>
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<!-- Modal: Add / Edit Campaign Category -->
<div id="categoryModal" class="admin-modal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.65); backdrop-filter: blur(4px); z-index: 1000; align-items: center; justify-content: center; padding: 1rem;">
    <div class="admin-modal-dialog" style="background: var(--admin-bg-surface, #ffffff); border: 1px solid var(--admin-border-subtle, #e2e8f0); border-radius: var(--radius-lg, 12px); width: 100%; max-width: 580px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.15), 0 10px 10px -5px rgba(0, 0, 0, 0.08); overflow: hidden;">
        <form method="POST" action="<?= base_url('website/admin/campaigns/categories.php') ?>" id="categoryForm">
            <?= csrf_field() ?>
            <input type="hidden" name="action" id="modalAction" value="create">
            <input type="hidden" name="category_id" id="modalCategoryId" value="0">

            <div class="admin-modal-header" style="padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--admin-border-subtle, #e2e8f0); display: flex; align-items: center; justify-content: space-between;">
                <div style="display: flex; align-items: center; gap: 0.75rem;">
                    <div style="width: 36px; height: 36px; border-radius: 8px; background: rgba(16, 185, 129, 0.1); color: var(--admin-emerald); display: flex; align-items: center; justify-content: center;">
                        <?= icon('tag', 'icon-sm') ?>
                    </div>
                    <h3 id="modalHeading" style="margin: 0; font-size: 1.15rem; font-weight: 800; color: var(--admin-text-main);">
                        <?= $isRtl ? 'إضافة تصنيف حملة جديد' : 'Add New Campaign Category' ?>
                    </h3>
                </div>
                <button type="button" onclick="closeCategoryModal();" style="background: transparent; border: none; cursor: pointer; color: var(--admin-text-muted); padding: 0.35rem; border-radius: 6px;">
                    <?= icon('x', 'icon-sm') ?>
                </button>
            </div>

            <div class="admin-modal-body" style="padding: 1.5rem; max-height: calc(85vh - 140px); overflow-y: auto;">
                <!-- Name AR (Required) -->
                <div style="margin-bottom: 1.25rem;">
                    <label for="cat_name_ar" style="display: block; font-weight: 700; font-size: 0.88rem; margin-bottom: 0.5rem; color: var(--admin-text-main);">
                        <?= $isRtl ? 'اسم التصنيف (باللغة العربية) *' : 'Category Name (Arabic) *' ?>
                    </label>
                    <input 
                        type="text" 
                        id="cat_name_ar" 
                        name="name_ar" 
                        required 
                        maxlength="150" 
                        placeholder="<?= $isRtl ? 'مثال: باقة ضيافة مميزة' : 'e.g. Premium Hospitality' ?>" 
                        class="admin-input" 
                        style="width: 100%; padding: 0.75rem 1rem; border-radius: var(--radius-md); border: 1px solid var(--admin-border-subtle, #cbd5e1); font-size: 0.92rem;"
                    >
                </div>

                <!-- Name EN (Required) -->
                <div style="margin-bottom: 1.25rem;">
                    <label for="cat_name_en" style="display: block; font-weight: 700; font-size: 0.88rem; margin-bottom: 0.5rem; color: var(--admin-text-main);">
                        <?= $isRtl ? 'اسم التصنيف (باللغة الإنجليزية) *' : 'Category Name (English) *' ?>
                    </label>
                    <input 
                        type="text" 
                        id="cat_name_en" 
                        name="name_en" 
                        required 
                        maxlength="150" 
                        placeholder="e.g. Premium Hospitality Package" 
                        class="admin-input" 
                        style="width: 100%; padding: 0.75rem 1rem; border-radius: var(--radius-md); border: 1px solid var(--admin-border-subtle, #cbd5e1); font-size: 0.92rem;"
                    >
                </div>

                <!-- Code (Optional / Auto-generated) -->
                <div style="margin-bottom: 1.25rem;">
                    <label for="cat_code" style="display: block; font-weight: 700; font-size: 0.88rem; margin-bottom: 0.5rem; color: var(--admin-text-main);">
                        <?= $isRtl ? 'الرمز التعريفي (Code - اختياري)' : 'Category Code (Optional)' ?>
                    </label>
                    <input 
                        type="text" 
                        id="cat_code" 
                        name="code" 
                        maxlength="50" 
                        placeholder="e.g. premium-hospitality" 
                        class="admin-input" 
                        style="width: 100%; padding: 0.75rem 1rem; border-radius: var(--radius-md); border: 1px solid var(--admin-border-subtle, #cbd5e1); font-size: 0.92rem;"
                    >
                    <div style="font-size: 0.8rem; color: var(--admin-text-muted); margin-top: 0.35rem;">
                        <?= $isRtl ? 'إذا ترك فارغاً سيتم إنشاؤه تلقائياً من الاسم.' : 'Leave blank to auto-generate from category name.' ?>
                    </div>
                </div>

                <!-- Description AR (Optional) -->
                <div style="margin-bottom: 1.25rem;">
                    <label for="cat_desc_ar" style="display: block; font-weight: 700; font-size: 0.88rem; margin-bottom: 0.5rem; color: var(--admin-text-main);">
                        <?= $isRtl ? 'الوصف بالعربية (اختياري)' : 'Description (Arabic - Optional)' ?>
                    </label>
                    <textarea 
                        id="cat_desc_ar" 
                        name="description_ar" 
                        rows="3" 
                        placeholder="<?= $isRtl ? 'وصف مختصر لمعايير وخصائص هذا التصنيف...' : 'Brief summary of category characteristics...' ?>"
                        class="admin-textarea" 
                        style="width: 100%; padding: 0.75rem 1rem; border-radius: var(--radius-md); border: 1px solid var(--admin-border-subtle, #cbd5e1); font-size: 0.92rem; resize: vertical;"
                    ></textarea>
                </div>

                <!-- Description EN (Optional) -->
                <div style="margin-bottom: 1.25rem;">
                    <label for="cat_desc_en" style="display: block; font-weight: 700; font-size: 0.88rem; margin-bottom: 0.5rem; color: var(--admin-text-main);">
                        <?= $isRtl ? 'الوصف بالإنجليزية (اختياري)' : 'Description (English - Optional)' ?>
                    </label>
                    <textarea 
                        id="cat_desc_en" 
                        name="description_en" 
                        rows="3" 
                        placeholder="Brief English summary of category..."
                        class="admin-textarea" 
                        style="width: 100%; padding: 0.75rem 1rem; border-radius: var(--radius-md); border: 1px solid var(--admin-border-subtle, #cbd5e1); font-size: 0.92rem; resize: vertical;"
                    ></textarea>
                </div>

                <!-- Sort Order & Active Status Grid -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; align-items: center;">
                    <div>
                        <label for="cat_sort_order" style="display: block; font-weight: 700; font-size: 0.88rem; margin-bottom: 0.5rem; color: var(--admin-text-main);">
                            <?= $isRtl ? 'الترتيب (Sort Order)' : 'Sort Order' ?>
                        </label>
                        <input 
                            type="number" 
                            id="cat_sort_order" 
                            name="sort_order" 
                            value="0" 
                            min="0" 
                            max="9999" 
                            class="admin-input" 
                            style="width: 100%; padding: 0.75rem 1rem; border-radius: var(--radius-md); border: 1px solid var(--admin-border-subtle, #cbd5e1); font-size: 0.92rem;"
                        >
                    </div>

                    <div style="padding-top: 1.5rem;">
                        <label style="display: inline-flex; align-items: center; gap: 0.6rem; cursor: pointer; font-weight: 700; font-size: 0.9rem; color: var(--admin-text-main);">
                            <input type="checkbox" id="cat_is_active" name="is_active" value="1" checked style="width: 18px; height: 18px; accent-color: var(--admin-emerald);">
                            <span><?= $isRtl ? 'تصنيف نشط ومتاح للاختيار' : 'Active for selection' ?></span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="admin-modal-footer" style="padding: 1.25rem 1.5rem; border-top: 1px solid var(--admin-border-subtle, #e2e8f0); display: flex; align-items: center; justify-content: flex-end; gap: 0.75rem; background: rgba(0, 0, 0, 0.02);">
                <button type="button" class="admin-btn admin-btn-outline" onclick="closeCategoryModal();">
                    <?= $isRtl ? 'إلغاء' : 'Cancel' ?>
                </button>
                <button type="submit" class="admin-btn admin-btn-emerald" id="modalSubmitBtn">
                    <?= icon('check-circle', 'icon-xs') ?>
                    <span id="modalSubmitText"><?= $isRtl ? 'حفظ التصنيف' : 'Save Category' ?></span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openAddCategoryModal() {
    document.getElementById('modalAction').value = 'create';
    document.getElementById('modalCategoryId').value = '0';
    document.getElementById('modalHeading').textContent = '<?= $isRtl ? 'إضافة تصنيف حملة جديد' : 'Add New Campaign Category' ?>';
    document.getElementById('modalSubmitText').textContent = '<?= $isRtl ? 'إضافة التصنيف' : 'Add Category' ?>';

    document.getElementById('cat_name_ar').value = '';
    document.getElementById('cat_name_en').value = '';
    document.getElementById('cat_code').value = '';
    document.getElementById('cat_desc_ar').value = '';
    document.getElementById('cat_desc_en').value = '';
    document.getElementById('cat_sort_order').value = '0';
    document.getElementById('cat_is_active').checked = true;

    const modal = document.getElementById('categoryModal');
    modal.style.display = 'flex';
}

function openEditCategoryModal(cat) {
    document.getElementById('modalAction').value = 'update';
    document.getElementById('modalCategoryId').value = cat.id;
    document.getElementById('modalHeading').textContent = '<?= $isRtl ? 'تعديل تصنيف الحملة' : 'Edit Campaign Category' ?>';
    document.getElementById('modalSubmitText').textContent = '<?= $isRtl ? 'حفظ التعديلات' : 'Save Changes' ?>';

    document.getElementById('cat_name_ar').value = cat.name_ar || '';
    document.getElementById('cat_name_en').value = cat.name_en || '';
    document.getElementById('cat_code').value = cat.code || '';
    document.getElementById('cat_desc_ar').value = cat.description_ar || '';
    document.getElementById('cat_desc_en').value = cat.description_en || '';
    document.getElementById('cat_sort_order').value = cat.sort_order || '0';
    document.getElementById('cat_is_active').checked = parseInt(cat.is_active, 10) === 1;

    const modal = document.getElementById('categoryModal');
    modal.style.display = 'flex';
}

function closeCategoryModal() {
    const modal = document.getElementById('categoryModal');
    modal.style.display = 'none';
}

// Close on backdrop click
document.getElementById('categoryModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeCategoryModal();
    }
});
</script>

<?php
require_once dirname(__DIR__) . '/includes/layout-end.php';

