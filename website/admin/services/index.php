<?php
declare(strict_types=1);

/**
 * Hajjk Platform — Admin Additional Services Catalog Management
 * Manages canonical `services` reference table with usage counts, safe deactivation,
 * duplicate prevention, and referenced-campaign deletion protection.
 */

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\Services\AdminServiceCatalogService;

$activeAdminPage = 'services';
$siteTitle = $isRtl ? 'إدارة الخدمات الإضافية | لوحة تحكم حجك' : 'Additional Services Management | Hajjk Admin';

$search = trim((string)($_GET['search'] ?? ''));
$category = trim((string)($_GET['category'] ?? 'all'));
$status = trim((string)($_GET['status'] ?? 'all'));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;

$filters = [
    'search'   => $search,
    'category' => $category,
    'status'   => $status,
];

$serviceCatalog = new AdminServiceCatalogService();
$data = $serviceCatalog->getListingData($filters, $page, $perPage);

$counts = $data['counts'] ?? [];
$servicesList = $data['services'] ?? [];
$total = (int)($data['total'] ?? 0);
$totalPages = (int)($data['totalPages'] ?? 0);
$hasActiveFilters = ($search !== '' || $category !== 'all' || $status !== 'all');

$categoryLabels = [
    'guidance'      => ['ar' => 'الإرشاد والتوعية', 'en' => 'Guidance & Awareness'],
    'medical'       => ['ar' => 'الرعاية الطبية', 'en' => 'Medical Care'],
    'amenities'     => ['ar' => 'المرافق والضيافة', 'en' => 'Amenities & Hospitality'],
    'baggage'       => ['ar' => 'الأمتعة واللوجستيات', 'en' => 'Baggage & Logistics'],
    'accessibility' => ['ar' => 'دعم كبار السن وذوي الإعاقة', 'en' => 'Accessibility & Seniors'],
    'general'       => ['ar' => 'خدمات عامة', 'en' => 'General Services'],
];

$msg = trim((string)($_GET['msg'] ?? ''));
$errMsg = trim((string)($_GET['error'] ?? ''));

$buildUrl = static function (int $pageNum) use ($search, $category, $status): string {
    $params = ['page' => $pageNum];
    if ($search !== '') $params['search'] = $search;
    if ($category !== 'all') $params['category'] = $category;
    if ($status !== 'all') $params['status'] = $status;
    return base_url('website/admin/services/index.php?' . http_build_query($params));
};

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/admin/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Dashboard' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'الخدمات الإضافية' : 'Additional Services' ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('sparkles', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'إدارة الخدمات الإضافية' : 'Additional Services Management' ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl ? 'إدارة الكتالوج المرجعي الموحّد للخدمات الإضافية المتاحة لربطها بحملات الحج على الموقع وتطبيق الجوال.' : 'Manage the canonical reference catalog of additional services available across website and mobile campaign workflows.' ?>
            </p>
        </div>

        <div class="admin-header-actions">
            <a href="<?= base_url('website/admin/services/create.php') ?>" class="admin-btn admin-btn-emerald">
                <?= icon('plus', 'icon-xs') ?>
                <span><?= $isRtl ? 'إضافة خدمة جديدة' : 'Add Service' ?></span>
            </a>
        </div>
    </header>

    <?php if ($msg !== ''): ?>
        <?php
            $msgMap = [
                'created'     => $isRtl ? 'تم إنشاء الخدمة الإضافية بنجاح وأصبحت متاحة في مسارات إنشاء الحملات.' : 'Service created successfully and is now available in campaign creation workflows.',
                'updated'     => $isRtl ? 'تم تحديث بيانات الخدمة بنجاح.' : 'Service updated successfully.',
                'activated'   => $isRtl ? 'تم تفعيل الخدمة بنجاح.' : 'Service activated successfully.',
                'deactivated' => $isRtl ? 'تم تعطيل الخدمة بأمان مع الحفاظ على ارتباطات الحملات السابقة.' : 'Service deactivated safely while preserving existing campaign links.',
                'deleted'     => $isRtl ? 'تم حذف الخدمة غير المستخدمة بنجاح.' : 'Unreferenced service deleted successfully.',
            ];
            $displayMsg = $msgMap[$msg] ?? $msg;
        ?>
        <div class="alert alert-success" style="margin-bottom: 1.25rem; padding: 0.95rem 1.2rem; border-radius: var(--radius-md); background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.3); color: #065f46; font-weight: 600;">
            <?= e($displayMsg) ?>
        </div>
    <?php endif; ?>

    <?php if ($errMsg !== ''): ?>
        <div class="alert alert-danger" style="margin-bottom: 1.25rem; padding: 0.95rem 1.2rem; border-radius: var(--radius-md); background: rgba(220, 38, 38, 0.1); border: 1px solid rgba(220, 38, 38, 0.3); color: #991b1b; font-weight: 600;">
            <?= e($errMsg) ?>
        </div>
    <?php endif; ?>

    <!-- KPI Cards -->
    <section class="admin-metrics-grid" aria-label="<?= $isRtl ? 'مؤشرات الخدمات الإضافية' : 'Services KPIs' ?>">
        <div class="admin-metric-card">
            <div class="metric-label"><?= $isRtl ? 'إجمالي الخدمات' : 'Total Services' ?></div>
            <div class="metric-value"><?= (int)($counts['total'] ?? 0) ?></div>
        </div>
        <div class="admin-metric-card">
            <div class="metric-label"><?= $isRtl ? 'خدمات نشطة' : 'Active Services' ?></div>
            <div class="metric-value" style="color: #059669;"><?= (int)($counts['active'] ?? 0) ?></div>
        </div>
        <div class="admin-metric-card">
            <div class="metric-label"><?= $isRtl ? 'خدمات معطلة' : 'Inactive Services' ?></div>
            <div class="metric-value" style="color: #64748b;"><?= (int)($counts['inactive'] ?? 0) ?></div>
        </div>
        <div class="admin-metric-card">
            <div class="metric-label"><?= $isRtl ? 'مرتبطة بحملات' : 'Referenced Services' ?></div>
            <div class="metric-value" style="color: var(--admin-gold-dark, #b45309);"><?= (int)($counts['used'] ?? 0) ?></div>
        </div>
        <div class="admin-metric-card">
            <div class="metric-label"><?= $isRtl ? 'إجمالي الارتباطات' : 'Campaign Links' ?></div>
            <div class="metric-value"><?= (int)($counts['total_refs'] ?? 0) ?></div>
        </div>
    </section>

    <!-- Shared Admin Filter Bar -->
    <section class="admin-filter-card">
        <form method="GET" action="<?= base_url('website/admin/services/index.php') ?>" class="admin-filter-form">
            <div class="admin-filter-row">
                <div class="admin-filter-field admin-filter-search">
                    <label for="srv-search" class="admin-filter-label"><?= $isRtl ? 'بحث' : 'Search' ?></label>
                    <input type="search" id="srv-search" name="search" class="admin-filter-input" value="<?= e($search) ?>" placeholder="<?= $isRtl ? 'اسم الخدمة، الرمز، أو الوصف...' : 'Service name, code, or description...' ?>">
                </div>

                <div class="admin-filter-field">
                    <label for="srv-cat" class="admin-filter-label"><?= $isRtl ? 'التصنيف' : 'Category' ?></label>
                    <select id="srv-cat" name="category" class="admin-filter-select">
                        <option value="all"><?= $isRtl ? 'جميع التصنيفات' : 'All Categories' ?></option>
                        <?php foreach ($categoryLabels as $ck => $cl): ?>
                            <option value="<?= e($ck) ?>" <?= $category === $ck ? 'selected' : '' ?>>
                                <?= e($isRtl ? $cl['ar'] : $cl['en']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="admin-filter-field">
                    <label for="srv-status" class="admin-filter-label"><?= $isRtl ? 'الحالة' : 'Status' ?></label>
                    <select id="srv-status" name="status" class="admin-filter-select">
                        <option value="all"><?= $isRtl ? 'الكل' : 'All' ?></option>
                        <option value="active" <?= $status === 'active' ? 'selected' : '' ?>><?= $isRtl ? 'نشطة' : 'Active' ?></option>
                        <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>><?= $isRtl ? 'معطلة' : 'Inactive' ?></option>
                    </select>
                </div>

                <div class="admin-filter-actions">
                    <button type="submit" class="admin-btn admin-btn-emerald"><?= $isRtl ? 'تطبيق' : 'Filter' ?></button>
                    <?php if ($hasActiveFilters): ?>
                        <a href="<?= base_url('website/admin/services/index.php') ?>" class="admin-btn admin-btn-outline"><?= $isRtl ? 'إعادة ضبط' : 'Reset' ?></a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </section>

    <!-- Services Table -->
    <section class="admin-card">
        <div class="admin-card-header" style="justify-content: space-between;">
            <h2 class="card-heading"><?= $isRtl ? 'سجل الخدمات المرجعية' : 'Canonical Services Catalog' ?></h2>
            <span class="status-pill status-published"><?= $total ?> <?= $isRtl ? 'خدمة' : 'Services' ?></span>
        </div>

        <div class="admin-card-body" style="padding: 0;">
            <?php if (empty($servicesList)): ?>
                <div style="padding: 2.5rem 1.5rem; text-align: center; color: var(--admin-text-muted);">
                    <?= $isRtl ? 'لا توجد خدمات مطابقة لمعايير البحث الحالية.' : 'No services match the current filter criteria.' ?>
                </div>
            <?php else: ?>
                <div class="admin-table-container">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th><?= $isRtl ? 'الرمز' : 'Code' ?></th>
                                <th><?= $isRtl ? 'اسم الخدمة' : 'Service Name' ?></th>
                                <th><?= $isRtl ? 'التصنيف' : 'Category' ?></th>
                                <th style="text-align: center;"><?= $isRtl ? 'الاستخدام في الحملات' : 'Campaign Usage' ?></th>
                                <th><?= $isRtl ? 'الحالة' : 'Status' ?></th>
                                <th style="text-align: center;"><?= $isRtl ? 'الإجراءات' : 'Actions' ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($servicesList as $srv): ?>
                                <?php
                                    $srvId = (int)$srv['id'];
                                    $isActive = (int)($srv['is_active'] ?? 1) === 1;
                                    $usageCount = (int)($srv['usage_count'] ?? 0);
                                    $catLabel = $categoryLabels[$srv['category'] ?? 'general'][$isRtl ? 'ar' : 'en'] ?? $srv['category'];
                                ?>
                                <tr>
                                    <td><code style="font-size: 0.82rem;"><?= e($srv['code']) ?></code></td>
                                    <td>
                                        <div style="font-weight: 700; color: var(--admin-text-title);"><?= e($srv['name_ar']) ?></div>
                                        <div style="font-size: 0.8rem; color: var(--admin-text-muted);"><?= e($srv['name_en']) ?></div>
                                    </td>
                                    <td><span class="status-pill status-submitted"><?= e($catLabel) ?></span></td>
                                    <td style="text-align: center; font-weight: 700;"><?= $usageCount ?></td>
                                    <td>
                                        <span class="status-pill <?= $isActive ? 'status-published' : 'status-draft' ?>">
                                            <?= $isActive ? ($isRtl ? 'نشطة' : 'Active') : ($isRtl ? 'معطلة' : 'Inactive') ?>
                                        </span>
                                    </td>
                                    <td style="text-align: center;">
                                        <div style="display: inline-flex; gap: 0.35rem; flex-wrap: wrap; justify-content: center;">
                                            <a href="<?= base_url('website/admin/services/view.php?id=' . $srvId) ?>" class="admin-btn admin-btn-xs admin-btn-outline" title="<?= $isRtl ? 'تفاصيل' : 'View' ?>">
                                                <?= icon('eye', 'icon-xs') ?>
                                            </a>
                                            <a href="<?= base_url('website/admin/services/edit.php?id=' . $srvId) ?>" class="admin-btn admin-btn-xs admin-btn-outline" title="<?= $isRtl ? 'تعديل' : 'Edit' ?>">
                                                <?= icon('edit', 'icon-xs') ?>
                                            </a>
                                            <form method="POST" action="<?= base_url('website/admin/services/action.php') ?>" style="margin: 0;">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="id" value="<?= $srvId ?>">
                                                <input type="hidden" name="action" value="<?= $isActive ? 'deactivate' : 'activate' ?>">
                                                <button type="submit" class="admin-btn admin-btn-xs" style="background: <?= $isActive ? 'rgba(217,119,6,0.14); color:#b45309;' : 'rgba(16,185,129,0.15); color:#047857;' ?>" title="<?= $isActive ? ($isRtl ? 'تعطيل' : 'Deactivate') : ($isRtl ? 'تفعيل' : 'Activate') ?>">
                                                    <?= $isActive ? ($isRtl ? 'تعطيل' : 'Disable') : ($isRtl ? 'تفعيل' : 'Enable') ?>
                                                </button>
                                            </form>
                                            <?php if ($usageCount === 0): ?>
                                                <form method="POST" action="<?= base_url('website/admin/services/action.php') ?>" style="margin: 0;" onsubmit="return confirm('<?= $isRtl ? 'هل أنت متأكد من حذف هذه الخدمة غير المستخدمة؟' : 'Are you sure you want to delete this unreferenced service?' ?>');">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="id" value="<?= $srvId ?>">
                                                    <input type="hidden" name="action" value="delete">
                                                    <button type="submit" class="admin-btn admin-btn-xs" style="background: rgba(220,38,38,0.12); color: #dc2626;" title="<?= $isRtl ? 'حذف' : 'Delete' ?>">
                                                        <?= icon('trash-2', 'icon-xs') ?>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($totalPages > 1): ?>
                    <div style="display: flex; justify-content: center; gap: 0.45rem; padding: 1.25rem; flex-wrap: wrap;">
                        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                            <a href="<?= e($buildUrl($p)) ?>" class="admin-btn admin-btn-xs <?= $p === $page ? 'admin-btn-emerald' : 'admin-btn-outline' ?>">
                                <?= $p ?>
                            </a>
                        <?php endfor; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>
</div>

<?php require_once dirname(__DIR__) . '/includes/layout-end.php'; ?>
