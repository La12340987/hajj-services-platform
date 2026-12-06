<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin Hajj Guide & Rituals CMS Management
 * Approved Visual Identity: No-Hero, 6 Database KPI Cards, Real Search/Filters, Content Matrix Table, Sections Grid, FAQ Review, Truthful Empty State
 */

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\Repositories\AdminGuideRepository;
use HajjPlatform\Services\AdminGuideService;

// Protected: Admin role strictly enforced by shared bootstrap
$activeAdminPage = 'guide';
$siteTitle = $isRtl ? 'إدارة دليل الحج والمناسك | لوحة تحكم حجك' : 'Hajj Guide & Rituals Management | Hajjk Admin';

// Sanitize query filter parameters
$search = trim((string)($_GET['search'] ?? ''));
$section = trim((string)($_GET['section'] ?? 'all'));
$type = trim((string)($_GET['type'] ?? 'all'));
$status = trim((string)($_GET['status'] ?? 'all'));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;

$filters = [
    'search'  => $search,
    'section' => $section,
    'type'    => $type,
    'status'  => $status,
];

// Fetch authentic guide content dataset through dedicated CMS service
$guideService = new AdminGuideService();

// Handle safe archive / soft delete action (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_action'] ?? '') === 'archive') {
    if (verify_csrf($_POST['_csrf_token'] ?? null)) {
        $archiveId = (int)($_POST['content_id'] ?? 0);
        if ($archiveId > 0) {
            $adminUserId = (int)($user['id'] ?? 1);
            $guideService->archiveContent($archiveId, $adminUserId);
            header('Location: ' . base_url('website/admin/guide/index.php?msg=archived'));
            exit;
        }
    }
}

$msg = trim((string)($_GET['msg'] ?? ''));

$data = $guideService->getGuideManagementData($filters, $page, $perPage, $currentLang);

$counts = $data['counts'] ?? [];
$kpiCards = $data['kpis'] ?? [];
$sections = $data['sections'] ?? [];
$items = $data['items'] ?? [];
$total = $data['total'] ?? 0;
$totalPages = $data['totalPages'] ?? 1;
$faqs = $data['faqs'] ?? [];
$isMigrated = $data['is_migrated'] ?? false;

$hasActiveFilters = ($search !== '' || $section !== 'all' || $type !== 'all' || $status !== 'all');

// Helper to build preserved pagination URLs with active filters
function guidePaginationUrl(int $pageNum, array $currentFilters): string {
    $params = ['page' => $pageNum];
    if (!empty($currentFilters['search'])) $params['search'] = $currentFilters['search'];
    if (!empty($currentFilters['section']) && $currentFilters['section'] !== 'all') $params['section'] = $currentFilters['section'];
    if (!empty($currentFilters['type']) && $currentFilters['type'] !== 'all') $params['type'] = $currentFilters['type'];
    if (!empty($currentFilters['status']) && $currentFilters['status'] !== 'all') $params['status'] = $currentFilters['status'];
    return base_url('website/admin/guide/index.php?' . http_build_query($params));
}

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <?php if ($msg === 'archived'): ?>
        <div class="admin-alert admin-alert-success" style="margin-bottom: 1.25rem; background: rgba(35, 101, 74, 0.1); border: 1px solid rgba(35, 101, 74, 0.25); color: var(--admin-emerald); padding: 0.85rem 1.25rem; border-radius: 10px; display: flex; align-items: center; gap: 0.5rem; font-size: 0.9rem;">
            <?= icon('check', 'icon-sm') ?>
            <span><?= $isRtl ? 'تم نقل المحتوى إلى الأرشيف بنجاح.' : 'Content has been archived successfully.' ?></span>
        </div>
    <?php elseif ($msg === 'updated'): ?>
        <div class="admin-alert admin-alert-success" style="margin-bottom: 1.25rem; background: rgba(35, 101, 74, 0.1); border: 1px solid rgba(35, 101, 74, 0.25); color: var(--admin-emerald); padding: 0.85rem 1.25rem; border-radius: 10px; display: flex; align-items: center; gap: 0.5rem; font-size: 0.9rem;">
            <?= icon('check', 'icon-sm') ?>
            <span><?= $isRtl ? 'تم حفظ وتحديث المحتوى بنجاح.' : 'Content updated successfully.' ?></span>
        </div>
    <?php elseif ($msg === 'created'): ?>
        <div class="admin-alert admin-alert-success" style="margin-bottom: 1.25rem; background: rgba(35, 101, 74, 0.1); border: 1px solid rgba(35, 101, 74, 0.25); color: var(--admin-emerald); padding: 0.85rem 1.25rem; border-radius: 10px; display: flex; align-items: center; gap: 0.5rem; font-size: 0.9rem;">
            <?= icon('check', 'icon-sm') ?>
            <span><?= $isRtl ? 'تم إنشاء ونشر المحتوى بنجاح.' : 'Content created successfully.' ?></span>
        </div>
    <?php endif; ?>

    <!-- 1. Header Bar: Compact Breadcrumb + Page Title + Real CMS Utility Actions -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <!-- Breadcrumb Navigation -->
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/admin/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Dashboard' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'دليل الحج والمناسك' : 'Hajj Guide & Rituals' ?></span>
            </nav>

            <!-- Page Title Row -->
            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('book', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'إدارة دليل الحج والمناسك' : 'Hajj Guide & Rituals Management' ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl 
                    ? 'إدارة وتنظيم المحتوى الإرشادي للحاج ومراحل المناسك والإرشادات الصحية والتوعوية عبر نظام إدارة المحتوى (CMS).' 
                    : 'Manage and publish pilgrim guidance, ritual stages, health directives, and FAQ content via the database CMS.' 
                ?>
            </p>
        </div>

        <!-- Utility Actions -->
        <div class="admin-header-actions" style="display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap;">
            <!-- Real Public Guide Preview Action -->
            <a href="<?= base_url('website/guide/index.php') ?>" class="admin-btn admin-btn-outline" target="_blank" rel="noopener noreferrer" title="<?= $isRtl ? 'معاينة دليل الحج العام في تبويب جديد' : 'Preview public Hajj guide in new tab' ?>">
                <?= icon('external-link', 'icon-xs') ?>
                <span><?= $isRtl ? 'معاينة دليل الحج العام' : 'Preview Public Hajj Guide' ?></span>
            </a>

            <!-- Functional Add Content Action (Enabled) -->
            <a href="<?= base_url('website/admin/guide/create.php') ?>" class="admin-btn admin-btn-emerald">
                <?= icon('plus', 'icon-xs') ?>
                <span><?= $isRtl ? 'إضافة محتوى جديد' : 'Add Content' ?></span>
            </a>
        </div>
    </header>

    <!-- 2. Six Real Database-Driven KPI Cards -->
    <section class="admin-metrics-grid" aria-label="<?= $isRtl ? 'مؤشرات محتوى دليل الحج' : 'Hajj Guide Key Indicators' ?>">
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
        <form method="GET" action="<?= base_url('website/admin/guide/index.php') ?>" class="admin-filter-form toolbar-form" role="search">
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
                        placeholder="<?= $isRtl ? 'البحث في العناوين، الأقسام، الأسئلة الشائعة...' : 'Search titles, sections, FAQs...' ?>" 
                        aria-label="<?= $isRtl ? 'البحث في محتوى الدليل' : 'Search guide content' ?>"
                        autocomplete="off"
                    >
                </div>

                <!-- Filter Dropdowns Cluster -->
                <div class="toolbar-filter-cluster">
                    <!-- Section / Category Filter -->
                    <select name="section" class="admin-filter-select admin-select" aria-label="<?= $isRtl ? 'القسم' : 'Section' ?>">
                        <option value="all"><?= $isRtl ? 'كافة الأقسام' : 'All Sections' ?></option>
                        <?php foreach ($sections as $sec): ?>
                            <?php $secVal = $sec['slug'] ?? $sec['id']; ?>
                            <option value="<?= htmlspecialchars((string)$secVal) ?>" <?= (string)$section === (string)$secVal ? 'selected' : '' ?>>
                                <?= htmlspecialchars($isRtl ? $sec['title_ar'] : $sec['title_en']) ?> (<?= $sec['items_count'] ?? 0 ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <!-- Content Type Filter -->
                    <select name="type" class="admin-filter-select admin-select" aria-label="<?= $isRtl ? 'نوع المحتوى' : 'Content Type' ?>">
                        <option value="all"><?= $isRtl ? 'كافة أنواع المحتوى' : 'All Content Types' ?></option>
                        <?php foreach (AdminGuideService::ALLOWED_TYPES as $tKey => $tMeta): ?>
                            <option value="<?= $tKey ?>" <?= $type === $tKey ? 'selected' : '' ?>>
                                <?= htmlspecialchars($isRtl ? $tMeta['ar'] : $tMeta['en']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <!-- Publication Status Filter -->
                    <select name="status" class="admin-filter-select admin-select" aria-label="<?= $isRtl ? 'حالة النشر' : 'Publication Status' ?>">
                        <option value="all"><?= $isRtl ? 'كافة الحالات' : 'All Statuses' ?></option>
                        <option value="published" <?= $status === 'published' ? 'selected' : '' ?>><?= $isRtl ? 'منشور معتمد' : 'Published' ?></option>
                        <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>><?= $isRtl ? 'مسودة' : 'Draft' ?></option>
                        <option value="archived" <?= $status === 'archived' ? 'selected' : '' ?>><?= $isRtl ? 'مؤرشف' : 'Archived' ?></option>
                    </select>

                    <!-- Action Buttons -->
                    <div class="admin-filter-actions">
                        <button type="submit" class="admin-btn admin-btn-emerald admin-filter-submit">
                            <?= icon('filter', 'icon-xs') ?>
                            <span><?= $isRtl ? 'تصفية' : 'Filter' ?></span>
                        </button>

                        <?php if ($hasActiveFilters): ?>
                            <a href="<?= base_url('website/admin/guide/index.php') ?>" class="admin-btn admin-btn-outline admin-filter-reset" title="<?= $isRtl ? 'إلغاء التصفية' : 'Reset Filters' ?>">
                                <?= icon('refresh', 'icon-xs') ?>
                                <span><?= $isRtl ? 'إلغاء' : 'Reset' ?></span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </form>
    </section>

    <!-- 4. Main Guide Content Management Table -->
    <section class="admin-card" aria-label="<?= $isRtl ? 'قائمة محتوى دليل الحج' : 'Hajj Guide Content List' ?>">
        <div class="admin-card-header">
            <div class="card-title-wrap">
                <div class="card-title-icon">
                    <?= icon('book', 'icon-sm') ?>
                </div>
                <h2 class="card-heading"><?= $isRtl ? 'قائمة محتوى دليل الحج' : 'Hajj Guide Content' ?></h2>
            </div>
            <div style="display: flex; gap: 0.5rem; align-items: center;">
                <span class="status-pill status-submitted">
                    <?= number_format($total) ?> <?= $isRtl ? 'عنصر معروض' : 'items displayed' ?>
                </span>
                <?php if ($isMigrated): ?>
                    <span class="status-badge status-published" style="font-size: 0.75rem; padding: 0.25rem 0.5rem; border-radius: 6px;">
                        <?= icon('database', 'icon-xs') ?>
                        <span><?= $isRtl ? 'قاعدة البيانات (CMS)' : 'Database CMS' ?></span>
                    </span>
                <?php else: ?>
                    <span class="status-badge status-draft" style="font-size: 0.75rem; padding: 0.25rem 0.5rem; border-radius: 6px;" title="<?= $isRtl ? 'سيتم الانتقال لقاعدة البيانات بعد تشغيل أمر الترحيل' : 'Database migration pending' ?>">
                        <?= icon('info', 'icon-xs') ?>
                        <span><?= $isRtl ? 'تكوين هيكلي احتياطي' : 'Config Fallback' ?></span>
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <div class="admin-card-body" style="padding: 0;">
            <?php if (!empty($items)): ?>
                <div class="admin-table-container">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th style="min-width: 250px;"><?= $isRtl ? 'المحتوى والعنوان' : 'Title & Summary' ?></th>
                                <th style="white-space: nowrap; min-width: 170px;"><?= $isRtl ? 'القسم' : 'Section' ?></th>
                                <th style="white-space: nowrap; min-width: 110px;"><?= $isRtl ? 'نوع المحتوى' : 'Type' ?></th>
                                <th style="white-space: nowrap; min-width: 70px; text-align: center;"><?= $isRtl ? 'الترتيب' : 'Order' ?></th>
                                <th style="white-space: nowrap; min-width: 110px; text-align: center;"><?= $isRtl ? 'حالة النشر' : 'Status' ?></th>
                                <th style="white-space: nowrap; min-width: 130px; text-align: center;"><?= $isRtl ? 'آخر تحديث' : 'Updated' ?></th>
                                <th style="white-space: nowrap; min-width: 110px; text-align: center;"><?= $isRtl ? 'الإجراءات' : 'Actions' ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                                <tr>
                                    <!-- 1. Title & Excerpt -->
                                    <td>
                                        <div style="display: flex; align-items: flex-start; gap: 0.75rem;">
                                            <div style="width: 34px; height: 34px; border-radius: 8px; background: var(--admin-bg-muted); display: flex; align-items: center; justify-content: center; flex-shrink: 0; color: var(--admin-emerald); margin-top: 2px;">
                                                <?= icon($item['section_icon'] ?? 'book', 'icon-xs') ?>
                                            </div>
                                            <div style="min-width: 0;">
                                                <div style="font-weight: 700; color: var(--admin-text-title); font-size: 0.95rem; line-height: 1.35; margin-bottom: 0.2rem;">
                                                    <?= htmlspecialchars($item['title']) ?>
                                                </div>
                                                <p style="margin: 0; font-size: 0.8rem; color: var(--admin-text-muted); line-height: 1.45; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                                    <?= htmlspecialchars($item['summary'] ?? '') ?>
                                                </p>
                                                <div style="margin-top: 0.25rem; font-family: monospace; font-size: 0.7rem; color: var(--admin-text-muted); opacity: 0.85;">
                                                    Slug: <?= htmlspecialchars($item['slug'] ?? ('item-' . $item['id'])) ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- 2. Section (Forced Single Line) -->
                                    <td style="white-space: nowrap;">
                                        <span style="font-size: 0.85rem; font-weight: 600; color: var(--admin-text-body); white-space: nowrap; display: inline-flex; align-items: center; gap: 0.35rem;">
                                            <?= htmlspecialchars($item['section_lbl'] ?? '') ?>
                                        </span>
                                    </td>

                                    <!-- 3. Content Type Badge -->
                                    <td style="white-space: nowrap;">
                                        <span class="status-badge" style="background: rgba(24, 71, 52, 0.08); color: var(--admin-emerald); border: 1px solid rgba(24, 71, 52, 0.2); font-size: 0.75rem; padding: 0.25rem 0.55rem; border-radius: 6px; white-space: nowrap;">
                                            <?= htmlspecialchars($item['type_lbl'] ?? '') ?>
                                        </span>
                                    </td>

                                    <!-- 4. Sort Order -->
                                    <td style="white-space: nowrap; text-align: center;">
                                        <span style="font-weight: 700; font-size: 0.85rem; color: var(--admin-text-muted); font-variant-numeric: tabular-nums;">
                                            #<?= $item['sort_order'] ?? 0 ?>
                                        </span>
                                    </td>

                                    <!-- 5. Publication Status Badge (Forced Single Line) -->
                                    <td style="white-space: nowrap; text-align: center;">
                                        <span class="status-badge <?= htmlspecialchars($item['status_cls'] ?? 'status-published') ?>" style="white-space: nowrap; font-size: 0.75rem; padding: 0.25rem 0.65rem; border-radius: 6px; display: inline-block;">
                                            <?= htmlspecialchars($item['status_lbl'] ?? 'Published') ?>
                                        </span>
                                    </td>

                                    <!-- 6. Last Updated Date (Centered) -->
                                    <td style="white-space: nowrap; text-align: center;">
                                        <div style="font-size: 0.8rem; font-weight: 600; color: var(--admin-text-body); text-align: center; line-height: 1.35;">
                                            <?= !empty($item['updated_at']) ? htmlspecialchars(substr((string)$item['updated_at'], 0, 10)) : '2026-02-15' ?>
                                        </div>
                                        <div style="font-size: 0.7rem; color: var(--admin-text-muted); text-align: center; margin-top: 2px;">
                                            <?= !empty($item['published_at']) ? ($isRtl ? 'منشور رسمياً' : 'Live') : ($isRtl ? 'قيد الإعداد' : 'Draft') ?>
                                        </div>
                                    </td>

                                    <!-- 7. Actions (Icon-only: Green Edit Pencil + Red Archive Trash) -->
                                    <td style="white-space: nowrap; text-align: center;">
                                        <div style="display: inline-flex; gap: 0.5rem; justify-content: center; align-items: center;">
                                            <!-- Green Pencil: Real Edit Route -->
                                            <a href="<?= base_url('website/admin/guide/edit.php?id=' . (int)$item['id']) ?>" 
                                               class="admin-action-icon-btn admin-action-edit" 
                                               title="<?= $isRtl ? 'تحرير' : 'Edit' ?>" 
                                               aria-label="<?= $isRtl ? 'تحرير' : 'Edit' ?>">
                                                <?= icon('edit', 'icon-sm') ?>
                                            </a>

                                            <!-- Red Trash: Safe Archive / Soft Delete -->
                                            <button type="button" 
                                                    class="admin-action-icon-btn admin-action-trash" 
                                                    onclick="openArchiveModal(<?= (int)$item['id'] ?>, '<?= htmlspecialchars(addslashes($item['title']), ENT_QUOTES, 'UTF-8') ?>')" 
                                                    title="<?= $isRtl ? 'حذف' : 'Delete' ?>" 
                                                    aria-label="<?= $isRtl ? 'حذف' : 'Delete' ?>">
                                                <?= icon('trash', 'icon-sm') ?>
                                            </button>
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
                                ? 'عرض ' . ((($page - 1) * $perPage) + 1) . ' إلى ' . min($total, $page * $perPage) . ' من إجمالي ' . number_format($total) . ' عنصر'
                                : 'Showing ' . ((($page - 1) * $perPage) + 1) . ' to ' . min($total, $page * $perPage) . ' of ' . number_format($total) . ' items'
                            ?>
                        </div>

                        <nav class="pagination-controls" aria-label="<?= $isRtl ? 'صفحات النتائج' : 'Pagination' ?>">
                            <a href="<?= guidePaginationUrl(max(1, $page - 1), $filters) ?>" class="pagination-btn <?= $page <= 1 ? 'is-disabled' : '' ?>" aria-label="<?= $isRtl ? 'الصفحة السابقة' : 'Previous Page' ?>">
                                <?= icon($isRtl ? 'chevron-right' : 'chevron-left', 'icon-xs') ?>
                            </a>

                            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                <?php if ($p === 1 || $p === $totalPages || ($p >= $page - 1 && $p <= $page + 1)): ?>
                                    <a href="<?= guidePaginationUrl($p, $filters) ?>" class="pagination-btn <?= $p === $page ? 'is-active' : '' ?>">
                                        <?= $p ?>
                                    </a>
                                <?php elseif ($p === $page - 2 || $p === $page + 2): ?>
                                    <span class="pagination-btn" style="border: none; background: transparent;">...</span>
                                <?php endif; ?>
                            <?php endfor; ?>

                            <a href="<?= guidePaginationUrl(min($totalPages, $page + 1), $filters) ?>" class="pagination-btn <?= $page >= $totalPages ? 'is-disabled' : '' ?>" aria-label="<?= $isRtl ? 'الصفحة التالية' : 'Next Page' ?>">
                                <?= icon($isRtl ? 'chevron-left' : 'chevron-right', 'icon-xs') ?>
                            </a>
                        </nav>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <!-- Table Area Truthful Empty State -->
                <div class="admin-empty-state">
                    <div class="empty-icon-wrap">
                        <?= icon('book', 'icon-md') ?>
                    </div>
                    <h3 class="empty-title">
                        <?= $isRtl ? 'لا توجد عناصر محتوى مطابقة للبحث حاليًا.' : 'No matching guide content items found.' ?>
                    </h3>
                    <p class="empty-desc">
                        <?= $hasActiveFilters
                            ? ($isRtl ? 'جرب تعديل كلمات البحث أو تصفير الفلاتر لاستعراض محتويات دليل الحج والمناسك.' : 'Try adjusting your search query or reset filters to browse all guide content.')
                            : ($isRtl ? 'لا توجد عناصر مضافة بعد. يمكنك إضافة محتوى جديد بالنقر على زر إضافة محتوى أعلاه.' : 'No guide content records found. Click Add Content to create one.')
                        ?>
                    </p>
                    <?php if ($hasActiveFilters): ?>
                        <div style="margin-top: 1.25rem;">
                            <a href="<?= base_url('website/admin/guide/index.php') ?>" class="admin-btn admin-btn-outline">
                                <?= icon('refresh', 'icon-xs') ?>
                                <span><?= $isRtl ? 'إعادة ضبط البحث' : 'Clear Filters' ?></span>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- 5. Main Guide Sections Grid (الأقسام الأساسية) -->
    <section class="admin-card" style="margin-top: 1.5rem;" aria-label="<?= $isRtl ? 'الأقسام الأساسية لدليل الحج' : 'Main Hajj Guide Sections' ?>">
        <div class="admin-card-header">
            <div class="card-title-wrap">
                <div class="card-title-icon">
                    <?= icon('grid', 'icon-sm') ?>
                </div>
                <h2 class="card-heading"><?= $isRtl ? 'الأقسام الأساسية لدليل الحج' : 'Main Hajj Guide Sections' ?></h2>
            </div>
            <span style="font-size: 0.8rem; color: var(--admin-text-muted);">
                <?= count($sections) ?> <?= $isRtl ? 'أقسام هيكلية' : 'Structural Sections' ?>
            </span>
        </div>

        <div class="admin-card-body" style="padding: 1.25rem;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem;">
                <?php foreach ($sections as $sec): ?>
                    <div style="background: var(--admin-bg-muted); border: 1px solid var(--admin-border-subtle); border-radius: 12px; padding: 1.25rem; display: flex; flex-direction: column; justify-content: space-between; transition: var(--admin-transition);">
                        <div>
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.75rem;">
                                <div style="width: 40px; height: 40px; border-radius: 10px; background: rgba(24, 71, 52, 0.08); display: flex; align-items: center; justify-content: center; color: var(--admin-emerald);">
                                    <?= icon($sec['icon'] ?? 'book', 'icon-sm') ?>
                                </div>
                                <span class="status-badge" style="background: rgba(24, 71, 52, 0.08); color: var(--admin-emerald); font-size: 0.75rem; padding: 0.25rem 0.5rem; border-radius: 6px;">
                                    <?= $sec['items_count'] ?? 0 ?> <?= $isRtl ? 'عناصر' : 'items' ?>
                                </span>
                            </div>
                            <h3 style="margin: 0 0 0.35rem 0; font-size: 1rem; font-weight: 700; color: var(--admin-text-title);">
                                <?= htmlspecialchars($isRtl ? $sec['title_ar'] : $sec['title_en']) ?>
                            </h3>
                            <div style="font-size: 0.8rem; color: var(--admin-text-muted);">
                                <?= htmlspecialchars(($isRtl ? ($sec['description_ar'] ?? '') : ($sec['description_en'] ?? '')) ?: '') ?>
                            </div>
                        </div>

                        <div style="margin-top: 1rem; padding-top: 0.75rem; border-top: 1px solid var(--admin-border-subtle); display: flex; justify-content: space-between; align-items: center;">
                            <span style="font-family: monospace; font-size: 0.7rem; color: var(--admin-text-muted);">
                                #<?= htmlspecialchars((string)($sec['slug'] ?? $sec['id'])) ?>
                            </span>
                            <a href="<?= base_url('website/guide/index.php#' . ($sec['slug'] ?? '')) ?>" target="_blank" rel="noopener noreferrer" class="admin-btn admin-btn-outline" style="padding: 0.3rem 0.6rem; font-size: 0.75rem;">
                                <?= icon('external-link', 'icon-xs') ?>
                                <span><?= $isRtl ? 'استعراض القسم' : 'Browse Section' ?></span>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- 6. FAQ Readiness & Preview Section (الأسئلة الشائعة) -->
    <section class="admin-card" style="margin-top: 1.5rem;" aria-label="<?= $isRtl ? 'إدارة وجاهزية الأسئلة الشائعة' : 'FAQ Readiness & Management' ?>">
        <div class="admin-card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
            <div class="card-title-wrap">
                <div class="card-title-icon">
                    <?= icon('help-circle', 'icon-sm') ?>
                </div>
                <h2 class="card-heading"><?= $isRtl ? 'الأسئلة الشائعة وإيضاحات النسك' : 'Common Questions & Clarifications' ?></h2>
            </div>

            <div style="display: flex; gap: 0.5rem; align-items: center;">
                <a href="<?= base_url('website/guide/index.php#faq') ?>" target="_blank" rel="noopener noreferrer" class="admin-btn admin-btn-outline" style="padding: 0.35rem 0.75rem; font-size: 0.8rem;">
                    <?= icon('external-link', 'icon-xs') ?>
                    <span><?= $isRtl ? 'معاينة قسم الأسئلة العام' : 'Preview Public FAQ' ?></span>
                </a>
                <a href="<?= base_url('website/admin/guide/faqs/index.php') ?>" class="admin-btn admin-btn-emerald" style="padding: 0.35rem 0.75rem; font-size: 0.8rem;">
                    <?= icon('settings', 'icon-xs') ?>
                    <span><?= $isRtl ? 'إدارة الأسئلة الشائعة' : 'Manage FAQs' ?></span>
                </a>
            </div>
        </div>

        <div class="admin-card-body" style="padding: 1.25rem;">
            <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                <?php foreach ($faqs as $fIndex => $faq): ?>
                    <div style="background: var(--admin-bg-muted); border: 1px solid var(--admin-border-subtle); border-radius: 10px; padding: 1rem 1.25rem;">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 0.75rem; margin-bottom: 0.35rem;">
                            <div style="font-weight: 700; color: var(--admin-emerald); font-size: 0.95rem;">
                                <?= ($fIndex + 1) ?>. <?= htmlspecialchars($isRtl ? $faq['question_ar'] : $faq['question_en']) ?>
                            </div>
                            <span class="status-badge status-published" style="font-size: 0.7rem; padding: 0.2rem 0.5rem; border-radius: 4px; white-space: nowrap;">
                                <?= htmlspecialchars(($faq['publication_status'] ?? 'published') === 'published' ? ($isRtl ? 'منشور' : 'Published') : ($isRtl ? 'مسودة' : 'Draft')) ?>
                            </span>
                        </div>
                        <p style="margin: 0; font-size: 0.85rem; color: var(--admin-text-body); line-height: 1.55;">
                            <?= htmlspecialchars($isRtl ? $faq['answer_ar'] : $faq['answer_en']) ?>
                        </p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
</div>

<!-- Safe Archive Confirmation Modal -->
<div id="archiveConfirmModal" class="admin-modal-backdrop" style="display: none;" role="dialog" aria-modal="true" aria-labelledby="archiveModalTitle">
    <div class="admin-modal-dialog">
        <div style="display: flex; align-items: center; gap: 0.85rem; margin-bottom: 1rem;">
            <div style="width: 44px; height: 44px; border-radius: 12px; background: rgba(220, 38, 38, 0.12); color: #DC2626; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <?= icon('trash', 'icon-md') ?>
            </div>
            <div>
                <h3 id="archiveModalTitle" style="margin: 0; font-size: 1.1rem; font-weight: 700; color: var(--admin-text-title);">
                    <?= $isRtl ? 'هل تريد حذف هذا المحتوى؟' : 'Do you want to delete this content?' ?>
                </h3>
                <span id="archiveTargetTitle" style="font-size: 0.85rem; color: var(--admin-text-muted); font-weight: 600; display: block; margin-top: 0.2rem;"></span>
            </div>
        </div>
        <div style="margin-bottom: 1.5rem;">
            <p style="margin: 0; font-size: 0.9rem; color: var(--admin-text-body); line-height: 1.6;">
                <?= $isRtl 
                    ? 'سيتم نقل المحتوى إلى حالة مؤرشف ولن يظهر في دليل الحج العام.' 
                    : 'The content will be moved to archived status and will no longer appear in the public Hajj guide.' 
                ?>
            </p>
        </div>
        <form method="POST" action="<?= base_url('website/admin/guide/index.php') ?>" id="archiveForm">
            <?= csrf_field() ?>
            <input type="hidden" name="_action" value="archive">
            <input type="hidden" name="content_id" id="archiveContentId" value="">
            <div style="display: flex; gap: 0.75rem; justify-content: flex-end; align-items: center;">
                <button type="button" class="admin-btn admin-btn-outline" onclick="closeArchiveModal()" style="min-width: 90px; justify-content: center;">
                    <?= $isRtl ? 'إلغاء' : 'Cancel' ?>
                </button>
                <button type="submit" class="admin-btn admin-btn-danger" style="min-width: 90px; justify-content: center; background: #DC2626; color: #FFFFFF; border: 1px solid #B91C1C;">
                    <?= $isRtl ? 'حذف' : 'Delete' ?>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openArchiveModal(id, title) {
    var idInput = document.getElementById('archiveContentId');
    var titleElem = document.getElementById('archiveTargetTitle');
    var modal = document.getElementById('archiveConfirmModal');
    if (idInput) idInput.value = id;
    if (titleElem) titleElem.textContent = title ? '«' + title + '»' : '';
    if (modal) modal.style.display = 'flex';
}
function closeArchiveModal() {
    var modal = document.getElementById('archiveConfirmModal');
    if (modal) modal.style.display = 'none';
}
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeArchiveModal();
});
</script>

<?php require_once dirname(__DIR__) . '/includes/layout-end.php'; ?>

