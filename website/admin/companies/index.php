<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin Company Approval Requests Management
 * Complete workflow for reviewing, approving, requesting changes, and rejecting Hajj Company profiles.
 */

require_once dirname(__DIR__) . '/bootstrap.php';
require_once $projectRoot . '/backend/repositories/AdminCompanyRepository.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Repositories\AdminCompanyRepository;

$activeAdminPage = 'companies';
$siteTitle = $isRtl ? 'طلبات المنشآت | لوحة تحكم حجك' : 'Company Approval Requests | Hajjk Admin';

$companyRepo = new AdminCompanyRepository();

// Filters & pagination
$search = trim((string)($_GET['search'] ?? ''));
$status = trim((string)($_GET['status'] ?? 'all'));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;

$filters = [
    'search' => $search,
    'status' => $status,
];

$counts = $companyRepo->getCompanyCounts();
$pagination = $companyRepo->getPaginatedCompanies($filters, $page, $perPage);

$companies = $pagination['items'];
$total = $pagination['total'];
$totalPages = $pagination['total_pages'];

$hasActiveFilters = ($search !== '' || $status !== 'all');

// Helper to preserve filters in pagination URLs
function companyPaginationUrl(int $pageNum, array $filters): string {
    $params = ['page' => $pageNum];
    if (!empty($filters['search'])) $params['search'] = $filters['search'];
    if (!empty($filters['status']) && $filters['status'] !== 'all') $params['status'] = $filters['status'];
    return base_url('website/admin/companies/index.php?' . http_build_query($params));
}

// Flash feedback message
$flash = Session::get('company_flash');
if ($flash) {
    Session::remove('company_flash');
}

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <!-- Breadcrumb & Header -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/admin/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Dashboard' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'طلبات المنشآت' : 'Company Requests' ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('building', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'طلبات اعتماد المنشآت' : 'Company Approval Requests' ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl 
                    ? 'مراجعة وتدقيق ملفات شركات ومؤسسات الحج، والتحقق من التراخيص والسجل التجاري قبل منح صلاحية تقديم الحملات للممثل.' 
                    : 'Review and audit Hajj company and enterprise profiles, verifying licenses and commercial registration prior to unlocking campaign submissions for representatives.' ?>
            </p>
        </div>
    </header>

    <!-- Flash message -->
    <?php if (!empty($flash)): ?>
        <div class="alert <?= ($flash['type'] ?? 'info') === 'success' ? 'alert-success' : 'alert-error' ?>" style="margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.75rem; padding: 0.9rem 1.2rem; border-radius: 12px; background: <?= ($flash['type'] ?? 'info') === 'success' ? 'rgba(16, 185, 129, 0.1)' : 'rgba(220, 38, 38, 0.1)' ?>; border: 1px solid <?= ($flash['type'] ?? 'info') === 'success' ? 'rgba(16, 185, 129, 0.3)' : 'rgba(220, 38, 38, 0.3)' ?>; color: <?= ($flash['type'] ?? 'info') === 'success' ? '#065f46' : '#991b1b' ?>;">
            <?= icon(($flash['type'] ?? 'info') === 'success' ? 'check-circle' : 'alert-circle', 'icon-sm') ?>
            <span><?= e($isRtl ? ($flash['message_ar'] ?? $flash['message'] ?? '') : ($flash['message_en'] ?? $flash['message'] ?? '')) ?></span>
        </div>
    <?php endif; ?>

    <!-- KPI Metrics Grid -->
    <section class="admin-metrics-grid-4" aria-label="<?= $isRtl ? 'مؤشرات المنشآت' : 'Company Indicators' ?>" style="grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));">
        <!-- Card 1: Total Companies -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-emerald">
                <?= icon('building', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($counts['total'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'إجمالي المنشآت' : 'Total Companies' ?></span>
            </div>
        </div>

        <!-- Card 2: Pending Approval -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-gold">
                <?= icon('clock', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($counts['pending'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'بانتظار المراجعة' : 'Pending Review' ?></span>
            </div>
        </div>

        <!-- Card 3: Approved Companies -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-emerald">
                <?= icon('check-circle', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($counts['approved'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'المنشآت المعتمدة' : 'Approved Companies' ?></span>
            </div>
        </div>

        <!-- Card 4: Changes Requested -->
        <div class="admin-metric-card">
            <div class="metric-icon-box" style="background: rgba(245, 158, 11, 0.12); color: #b45309;">
                <?= icon('shield-alert', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($counts['changes_requested'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'مطلوب تعديلها' : 'Changes Requested' ?></span>
            </div>
        </div>

        <!-- Card 5: Rejected Companies -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-red">
                <?= icon('x-circle', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($counts['rejected'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'المنشآت المرفوضة' : 'Rejected Companies' ?></span>
            </div>
        </div>
    </section>

    <!-- Filter & Search Toolbar -->
    <section class="admin-card" style="margin-top: 1.5rem; padding: 1.25rem 1.5rem;">
        <form method="GET" action="<?= base_url('website/admin/companies/index.php') ?>" class="admin-filters-form" style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: center; justify-content: space-between;">
            <div style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: center; flex: 1; min-width: 280px;">
                <!-- Search Input -->
                <div class="admin-search-box" style="flex: 1; min-width: 240px; position: relative;">
                    <span style="position: absolute; top: 50%; transform: translateY(-50%); inset-inline-start: 0.85rem; color: var(--admin-text-muted); pointer-events: none; display: flex; align-items: center;">
                        <?= icon('search', 'icon-xs') ?>
                    </span>
                    <input 
                        type="text" 
                        name="search" 
                        value="<?= e($search) ?>" 
                        placeholder="<?= $isRtl ? 'بحث بالاسم، السجل التجاري، الترخيص، أو الممثل...' : 'Search by name, CR, license, or representative...' ?>" 
                        class="admin-form-input" 
                        style="padding-inline-start: 2.5rem; height: 42px; width: 100%; border-radius: var(--radius-md);"
                    >
                </div>

                <!-- Status Filter -->
                <div style="min-width: 170px;">
                    <select name="status" class="admin-form-select" style="height: 42px; width: 100%; border-radius: var(--radius-md);" onchange="this.form.submit()">
                        <option value="all" <?= $status === 'all' ? 'selected' : '' ?>><?= $isRtl ? 'جميع الحالات' : 'All Statuses' ?></option>
                        <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>><?= $isRtl ? 'بانتظار المراجعة' : 'Pending Review' ?> (<?= $counts['pending'] ?? 0 ?>)</option>
                        <option value="approved" <?= $status === 'approved' ? 'selected' : '' ?>><?= $isRtl ? 'معتمدة' : 'Approved' ?> (<?= $counts['approved'] ?? 0 ?>)</option>
                        <option value="changes_requested" <?= $status === 'changes_requested' ? 'selected' : '' ?>><?= $isRtl ? 'مطلوب تعديلات' : 'Changes Requested' ?> (<?= $counts['changes_requested'] ?? 0 ?>)</option>
                        <option value="rejected" <?= $status === 'rejected' ? 'selected' : '' ?>><?= $isRtl ? 'مرفوضة' : 'Rejected' ?> (<?= $counts['rejected'] ?? 0 ?>)</option>
                    </select>
                </div>
            </div>

            <div style="display: flex; gap: 0.5rem; align-items: center;">
                <button type="submit" class="admin-btn admin-btn-primary" style="height: 42px;">
                    <?= icon('filter', 'icon-xs') ?>
                    <span><?= $isRtl ? 'تصفية' : 'Filter' ?></span>
                </button>
                <?php if ($hasActiveFilters): ?>
                    <a href="<?= base_url('website/admin/companies/index.php') ?>" class="admin-btn admin-btn-outline" style="height: 42px;" title="<?= $isRtl ? 'إعادة ضبط' : 'Reset' ?>">
                        <?= icon('refresh-cw', 'icon-xs') ?>
                        <span><?= $isRtl ? 'إلغاء التصفية' : 'Reset' ?></span>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <!-- Companies Table Card -->
    <section class="admin-card" style="margin-top: 1.5rem; padding: 0; overflow: hidden;">
        <div class="admin-table-container">
            <table class="admin-table" aria-label="<?= $isRtl ? 'قائمة طلبات المنشآت' : 'Company requests table' ?>">
                <thead>
                    <tr>
                        <th><?= $isRtl ? 'المنشأة' : 'Company' ?></th>
                        <th><?= $isRtl ? 'السجل والترخيص' : 'CR & License' ?></th>
                        <th><?= $isRtl ? 'ممثل المنشأة' : 'Representative' ?></th>
                        <th><?= $isRtl ? 'المقر الرئيسي' : 'Headquarters' ?></th>
                        <th><?= $isRtl ? 'تاريخ التقديم' : 'Submission Date' ?></th>
                        <th><?= $isRtl ? 'حالة الاعتماد' : 'Approval Status' ?></th>
                        <th style="text-align: center;"><?= $isRtl ? 'الإجراءات' : 'Actions' ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($companies)): ?>
                        <tr>
                            <td colspan="7">
                                <div class="admin-empty-state" style="padding: 3rem 1.5rem; text-align: center;">
                                    <div class="empty-icon-wrap" style="width: 56px; height: 56px; border-radius: 50%; background: var(--admin-bg-muted); color: var(--admin-text-muted); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 1rem;">
                                        <?= icon('building', 'icon-md') ?>
                                    </div>
                                    <h3 class="empty-title" style="font-size: 1.1rem; font-weight: 700; color: var(--admin-text-title); margin: 0 0 0.5rem;">
                                        <?= $isRtl ? 'لا توجد طلبات منشآت مطابقة' : 'No matching company requests found' ?>
                                    </h3>
                                    <p class="empty-desc" style="color: var(--admin-text-muted); font-size: 0.9rem; margin: 0;">
                                        <?= $hasActiveFilters 
                                            ? ($isRtl ? 'لم يتم العثور على أي منشأة تطابق معايير التصفية المحددة.' : 'No company profiles matched the specified filter criteria.') 
                                            : ($isRtl ? 'لم يقم أي ممثل بتقديم ملف منشأة حتى الآن.' : 'No company profiles have been submitted yet.') ?>
                                    </p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($companies as $comp): ?>
                            <?php 
                                $compStatus = $comp['approval_status'] ?? 'draft';
                                $badgeClass = match($compStatus) {
                                    'approved'          => 'status-published',
                                    'rejected'          => 'status-rejected',
                                    'changes_requested' => 'status-changes-requested',
                                    'under_review'      => 'status-under-review',
                                    'submitted'         => 'status-submitted',
                                    default             => 'status-draft',
                                };

                                $badgeLabel = match($compStatus) {
                                    'approved'          => ($isRtl ? 'معتمدة' : 'Approved'),
                                    'rejected'          => ($isRtl ? 'مرفوضة' : 'Rejected'),
                                    'changes_requested' => ($isRtl ? 'مطلوب تعديلات' : 'Changes Requested'),
                                    'under_review'      => ($isRtl ? 'قيد المراجعة' : 'Under Review'),
                                    'submitted'         => ($isRtl ? 'جديدة بانتظار التدقيق' : 'New Submission'),
                                    default             => ($isRtl ? 'مسودة' : 'Draft'),
                                };

                                $subDate = !empty($comp['submitted_at']) ? date('Y-m-d H:i', strtotime($comp['submitted_at'])) : (!empty($comp['created_at']) ? date('Y-m-d H:i', strtotime($comp['created_at'])) : '-');
                            ?>
                            <tr>
                                <!-- Company Name -->
                                <td>
                                    <div style="display: flex; align-items: center; gap: 0.75rem;">
                                        <div style="width: 38px; height: 38px; border-radius: 8px; background: var(--admin-gold-subtle); color: var(--admin-gold-dark); display: flex; align-items: center; justify-content: center; font-weight: 700; flex-shrink: 0;">
                                            <?= icon('building', 'icon-xs') ?>
                                        </div>
                                        <div>
                                            <div style="font-weight: 700; color: var(--admin-text-title); font-size: 0.95rem;">
                                                <?= e($comp['name_ar']) ?>
                                            </div>
                                            <?php if (!empty($comp['name_en'])): ?>
                                                <div style="font-size: 0.8rem; color: var(--admin-text-muted);">
                                                    <?= e($comp['name_en']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>

                                <!-- CR & License -->
                                <td>
                                    <div style="font-size: 0.88rem; font-variant-numeric: tabular-nums;">
                                        <span style="color: var(--admin-text-muted); font-size: 0.75rem;"><?= $isRtl ? 'س.ت:' : 'CR:' ?></span>
                                        <strong style="color: var(--admin-text-title);"><?= e($comp['commercial_registration_number'] ?: '-') ?></strong>
                                    </div>
                                    <div style="font-size: 0.82rem; font-variant-numeric: tabular-nums; color: var(--admin-text-muted); margin-top: 0.2rem;">
                                        <span><?= $isRtl ? 'ترخيص:' : 'Lic:' ?></span>
                                        <span><?= e($comp['license_number'] ?: '-') ?></span>
                                    </div>
                                </td>

                                <!-- Representative -->
                                <td>
                                    <div style="font-weight: 600; color: var(--admin-text-title); font-size: 0.9rem;">
                                        <?= e($comp['representative_name'] ?: '-') ?>
                                    </div>
                                    <div style="font-size: 0.8rem; color: var(--admin-text-muted);">
                                        <?= e($comp['representative_email'] ?: '-') ?>
                                    </div>
                                </td>

                                <!-- Headquarters City -->
                                <td>
                                    <span style="font-size: 0.88rem; color: var(--admin-text-title);">
                                        <?= e($comp['headquarters_city'] ?: '-') ?>
                                    </span>
                                    <?php if (!empty($comp['establishment_year'])): ?>
                                        <div style="font-size: 0.78rem; color: var(--admin-text-muted);">
                                            <?= $isRtl ? 'تأسست ' . e((string)$comp['establishment_year']) : 'Est. ' . e((string)$comp['establishment_year']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- Submission Date -->
                                <td>
                                    <span style="font-size: 0.85rem; font-variant-numeric: tabular-nums; color: var(--admin-text-muted);">
                                        <?= e($subDate) ?>
                                    </span>
                                </td>

                                <!-- Approval Status Pill -->
                                <td>
                                    <span class="status-pill <?= $badgeClass ?>">
                                        <?= e($badgeLabel) ?>
                                    </span>
                                </td>

                                <!-- Actions -->
                                <td style="text-align: center;">
                                    <div class="admin-table-actions">
                                        <a 
                                            href="<?= base_url('website/admin/companies/view.php?id=' . (int)$comp['id']) ?>" 
                                            class="admin-action-icon-btn admin-action-view" 
                                            title="<?= $isRtl ? 'مراجعة وتدقيق المنشأة' : 'Review & Audit Company' ?>"
                                            aria-label="<?= $isRtl ? 'مراجعة وتدقيق المنشأة' : 'Review & Audit Company' ?>"
                                        >
                                            <?= icon('eye', 'icon-xs') ?>
                                        </a>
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
                        ? "عرض الصفحة {$page} من أصل {$totalPages} (إجمالي {$total} منشأة)" 
                        : "Showing page {$page} of {$totalPages} ({$total} total companies)" ?>
                </span>
                <div class="pagination-links" style="display: flex; gap: 0.35rem;">
                    <?php if ($page > 1): ?>
                        <a href="<?= companyPaginationUrl($page - 1, $filters) ?>" class="admin-btn admin-btn-outline" style="height: 34px; padding: 0 0.75rem;">
                            <?= icon('arrow-left', 'icon-xs') ?>
                            <span><?= $isRtl ? 'السابق' : 'Prev' ?></span>
                        </a>
                    <?php endif; ?>

                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <?php if ($p === 1 || $p === $totalPages || ($p >= $page - 2 && $p <= $page + 2)): ?>
                            <a href="<?= companyPaginationUrl($p, $filters) ?>" class="admin-btn <?= $p === $page ? 'admin-btn-primary' : 'admin-btn-outline' ?>" style="height: 34px; min-width: 34px; padding: 0 0.6rem; justify-content: center;">
                                <?= $p ?>
                            </a>
                        <?php elseif ($p === $page - 3 || $p === $page + 3): ?>
                            <span style="display: inline-flex; align-items: center; padding: 0 0.5rem; color: var(--admin-text-muted);">...</span>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="<?= companyPaginationUrl($page + 1, $filters) ?>" class="admin-btn admin-btn-outline" style="height: 34px; padding: 0 0.75rem;">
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
