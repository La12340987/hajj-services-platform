<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin Representative Account Requests Management
 * Complete workflow for reviewing, approving, and rejecting Campaign Representative accounts.
 */

require_once dirname(__DIR__) . '/bootstrap.php';
require_once $projectRoot . '/backend/repositories/AdminUserRepository.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Repositories\AdminUserRepository;

$activeAdminPage = 'representatives';
$siteTitle = $isRtl ? 'طلبات ممثلي الحملات | لوحة تحكم حجك' : 'Representative Account Requests | Hajjk Admin';

$adminUserRepo = new AdminUserRepository();

// Filters & pagination
$search = trim((string)($_GET['search'] ?? ''));
$status = trim((string)($_GET['status'] ?? 'all'));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;

$filters = [
    'search' => $search,
    'status' => $status,
];

$counts = $adminUserRepo->getRepresentativeCounts();
$pagination = $adminUserRepo->paginateRepresentatives($filters, $page, $perPage);

$representatives = $pagination['items'];
$total = $pagination['total'];
$totalPages = $pagination['totalPages'];

$hasActiveFilters = ($search !== '' || $status !== 'all');

// Helper to preserve filters in pagination URLs
function repPaginationUrl(int $pageNum, array $filters): string {
    $params = ['page' => $pageNum];
    if (!empty($filters['search'])) $params['search'] = $filters['search'];
    if (!empty($filters['status']) && $filters['status'] !== 'all') $params['status'] = $filters['status'];
    return base_url('website/admin/representatives/index.php?' . http_build_query($params));
}

// Flash feedback message
$flash = Session::get('rep_flash');
if ($flash) {
    Session::remove('rep_flash');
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
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'طلبات ممثلي الحملات' : 'Representative Requests' ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('briefcase', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'طلبات ممثلي الحملات' : 'Campaign Representative Requests' ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl ? 'مراجعة وتدقيق طلبات تسجيل ممثلي الحملات، والتحقق من الهوية والصلاحيات قبل السماح بالدخول إلى بوابة ممثلي الحملات.' : 'Review and audit campaign representative account applications, ensuring proper identity and role verification prior to workspace access.' ?>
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

    <!-- 4 KPI Metrics in ONE Balanced Desktop Row -->
    <section class="admin-metrics-grid-4" aria-label="<?= $isRtl ? 'مؤشرات طلبات الممثلين' : 'Representative Key Indicators' ?>">
        <!-- Card 1: Total Representatives -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-emerald">
                <?= icon('users', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($counts['total'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'إجمالي الممثلين' : 'Total Representatives' ?></span>
            </div>
        </div>

        <!-- Card 2: Approved Accounts -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-emerald">
                <?= icon('check-circle', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($counts['approved'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'حسابات معتمدة' : 'Approved Accounts' ?></span>
            </div>
        </div>

        <!-- Card 3: Pending Approval -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-gold">
                <?= icon('clock', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($counts['pending'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'بانتظار الموافقة' : 'Pending Approval' ?></span>
            </div>
        </div>

        <!-- Card 4: Rejected Requests -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-red">
                <?= icon('x-circle', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format($counts['rejected'] ?? 0) ?></span>
                <span class="metric-label"><?= $isRtl ? 'طلبات مرفوضة' : 'Rejected Requests' ?></span>
            </div>
        </div>
    </section>

    <!-- Compact Horizontal Search & Filter Toolbar -->
    <section class="admin-toolbar-card" style="margin-bottom: 1.25rem;" aria-label="<?= $isRtl ? 'شريط تصفية وبحث طلبات الممثلين' : 'Search and Filters' ?>">
        <form method="GET" action="<?= base_url('website/admin/representatives/index.php') ?>" class="rep-toolbar-form" role="search">
            <!-- Wide Search Box -->
            <div class="rep-search-box">
                <span class="rep-search-icon">
                    <?= icon('search', 'icon-sm') ?>
                </span>
                <input 
                    type="search" 
                    id="search"
                    name="search" 
                    class="rep-search-input" 
                    value="<?= e($search) ?>" 
                    placeholder="<?= $isRtl ? 'البحث بالاسم أو البريد الإلكتروني أو رقم الجوال...' : 'Search by name, email, or phone...' ?>"
                    aria-label="<?= $isRtl ? 'البحث بالاسم أو البريد الإلكتروني أو رقم الجوال' : 'Search by name, email, or phone' ?>"
                    autocomplete="off"
                >
            </div>

            <!-- Approval Status Filter -->
            <div class="rep-filter-control">
                <select id="status" name="status" class="rep-select" aria-label="<?= $isRtl ? 'حالة الاعتماد' : 'Approval Status' ?>">
                    <option value="all" <?= $status === 'all' ? 'selected' : '' ?>><?= $isRtl ? 'جميع الحالات' : 'All Statuses' ?></option>
                    <option value="pending_approval" <?= $status === 'pending_approval' ? 'selected' : '' ?>><?= $isRtl ? 'بانتظار الموافقة' : 'Pending Approval' ?></option>
                    <option value="approved" <?= $status === 'approved' ? 'selected' : '' ?>><?= $isRtl ? 'معتمد' : 'Approved' ?></option>
                    <option value="rejected" <?= $status === 'rejected' ? 'selected' : '' ?>><?= $isRtl ? 'مرفوض' : 'Rejected' ?></option>
                </select>
            </div>

            <!-- Actions: Filter Button + Reset -->
            <div class="rep-filter-actions">
                <button type="submit" class="admin-btn admin-btn-emerald rep-btn-filter">
                    <?= icon('filter', 'icon-xs') ?>
                    <span><?= $isRtl ? 'تصفية' : 'Filter' ?></span>
                </button>
                <?php if ($hasActiveFilters): ?>
                    <a href="<?= base_url('website/admin/representatives/index.php') ?>" class="admin-btn admin-btn-outline rep-btn-reset" title="<?= $isRtl ? 'إعادة ضبط' : 'Reset' ?>" aria-label="<?= $isRtl ? 'إعادة ضبط' : 'Reset' ?>">
                        <?= icon('rotate-ccw', 'icon-xs') ?>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <!-- Representatives Table Panel -->
    <div class="admin-card">
        <div class="admin-card-header">
            <div class="card-title-wrap">
                <div class="card-title-icon">
                    <?= icon('users', 'icon-sm') ?>
                </div>
                <h2 class="card-heading"><?= $isRtl ? 'سجل طلبات ممثلي الحملات' : 'Campaign Representative Requests Directory' ?></h2>
            </div>
            <span class="status-pill status-submitted">
                <?= number_format($total) ?> <?= $isRtl ? 'طلب' : 'requests' ?>
            </span>
        </div>

        <div class="admin-card-body" style="padding: 0;">
            <?php if (!empty($representatives)): ?>
                <div class="admin-table-container">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th style="min-width: 220px;"><?= $isRtl ? 'ممثل الحملة' : 'Representative' ?></th>
                                <th class="rep-cell-center" style="min-width: 190px;"><?= $isRtl ? 'البريد الإلكتروني' : 'Email' ?></th>
                                <th class="rep-cell-center" style="min-width: 140px;"><?= $isRtl ? 'الجوال' : 'Phone' ?></th>
                                <th class="rep-cell-center" style="min-width: 170px;"><?= $isRtl ? 'المنشأة / الشركة' : 'Company' ?></th>
                                <th class="rep-cell-center" style="min-width: 140px;"><?= $isRtl ? 'تاريخ التسجيل' : 'Registered Date' ?></th>
                                <th class="rep-cell-center" style="min-width: 130px;"><?= $isRtl ? 'حالة الاعتماد' : 'Approval Status' ?></th>
                                <th class="rep-cell-actions"><?= $isRtl ? 'الإجراءات' : 'Actions' ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($representatives as $rep): ?>
                                <?php
                                    $repStatus = (string)($rep['approval_status'] ?? 'pending_approval');
                                    $regDate = !empty($rep['created_at']) ? date('Y-m-d H:i', strtotime($rep['created_at'])) : '-';
                                    
                                    $rawCompany = $isRtl 
                                        ? ($rep['company_name_ar'] ?: $rep['company_name_en'] ?: '') 
                                        : ($rep['company_name_en'] ?: $rep['company_name_ar'] ?: '');
                                    $hasCompany = !empty($rawCompany);
                                    $companyDisplay = $hasCompany ? $rawCompany : ($isRtl ? 'غير متوفر' : 'Not Available');

                                    $badgeClass = match($repStatus) {
                                        'approved' => 'status-published',
                                        'rejected' => 'status-rejected',
                                        default    => 'status-submitted'
                                    };

                                    $badgeLabel = match($repStatus) {
                                        'approved' => ($isRtl ? 'معتمد' : 'Approved'),
                                        'rejected' => ($isRtl ? 'مرفوض' : 'Rejected'),
                                        default    => ($isRtl ? 'بانتظار الموافقة' : 'Pending Approval')
                                    };
                                ?>
                                <tr>
                                    <!-- Representative Name & Avatar -->
                                    <td>
                                        <div class="rep-identity-cell">
                                            <div class="rep-avatar-box">
                                                <?php if (!empty($rep['avatar_url'])): ?>
                                                    <img src="<?= e(base_url($rep['avatar_url'])) ?>" alt="<?= e($rep['full_name']) ?>" class="rep-avatar-img">
                                                <?php else: ?>
                                                    <span><?= e(mb_substr($rep['full_name'] ?? 'M', 0, 1, 'UTF-8')) ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="rep-name-group">
                                                <strong class="rep-name-primary"><?= e($rep['full_name']) ?></strong>
                                                <span class="rep-id-sub">#<?= (int)$rep['id'] ?></span>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Email -->
                                    <td class="rep-cell-center">
                                        <span class="rep-table-ltr-cell" dir="ltr"><?= e($rep['email']) ?></span>
                                    </td>

                                    <!-- Phone -->
                                    <td class="rep-cell-center">
                                        <span class="rep-table-ltr-cell" dir="ltr"><?= e($rep['phone']) ?></span>
                                    </td>

                                    <!-- Company -->
                                    <td class="rep-cell-center">
                                        <?php if ($hasCompany): ?>
                                            <span class="rep-company-title"><?= e($companyDisplay) ?></span>
                                            <?php if (!empty($rep['license_number'])): ?>
                                                <span class="rep-license-sub"><?= $isRtl ? 'ترخيص: ' : 'Lic: ' ?><?= e($rep['license_number']) ?></span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="rep-text-muted-fallback"><?= e($companyDisplay) ?></span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Registration Date -->
                                    <td class="rep-cell-center">
                                        <span class="rep-table-date"><?= e($regDate) ?></span>
                                    </td>

                                    <!-- Approval Status Badge -->
                                    <td class="rep-cell-center">
                                        <span class="status-pill <?= $badgeClass ?>">
                                            <?= e($badgeLabel) ?>
                                        </span>
                                    </td>

                                    <!-- Actions: Square Eye Icon-Only Action Button -->
                                    <td class="rep-cell-actions">
                                        <div class="rep-actions-wrap">
                                            <a href="<?= base_url('website/admin/representatives/view.php?id=' . (int)$rep['id']) ?>" 
                                               class="rep-action-icon-btn" 
                                               title="<?= $isRtl ? 'معاينة الطلب' : 'View Request' ?>" 
                                               aria-label="<?= $isRtl ? 'معاينة الطلب' : 'View Request' ?>">
                                                <?= icon('eye', 'icon-sm') ?>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Server-Side Pagination -->
                <?php if ($totalPages > 1): ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 1.1rem 1.4rem; border-top: 1px solid var(--admin-border-subtle); flex-wrap: wrap; gap: 1rem;">
                        <span style="font-size: 0.85rem; color: var(--admin-text-muted); font-variant-numeric: tabular-nums;">
                            <?= $isRtl ? 'الصفحة ' . $page . ' من ' . $totalPages : 'Page ' . $page . ' of ' . $totalPages ?>
                        </span>
                        <div style="display: flex; gap: 0.4rem;">
                            <?php if ($page > 1): ?>
                                <a href="<?= repPaginationUrl($page - 1, $filters) ?>" class="admin-btn admin-btn-outline" style="padding: 0.4rem 0.85rem; font-size: 0.82rem;">
                                    <?= $isRtl ? 'السابق' : 'Previous' ?>
                                </a>
                            <?php endif; ?>
                            <?php if ($page < $totalPages): ?>
                                <a href="<?= repPaginationUrl($page + 1, $filters) ?>" class="admin-btn admin-btn-outline" style="padding: 0.4rem 0.85rem; font-size: 0.82rem;">
                                    <?= $isRtl ? 'التالي' : 'Next' ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <!-- Truthful Centered Empty State -->
                <div class="admin-empty-state" style="padding: 3.5rem 1.5rem; text-align: center;">
                    <div class="empty-icon-wrap" style="width: 56px; height: 56px; margin: 0 auto 1.1rem; border-radius: 50%; background: var(--admin-bg-muted); display: flex; align-items: center; justify-content: center; color: var(--admin-text-muted);">
                        <?= icon('briefcase', 'icon-md') ?>
                    </div>
                    <h3 class="empty-title" style="margin-bottom: 0.5rem; color: var(--admin-text-title); font-size: 1.1rem; font-weight: 700;"><?= $isRtl ? 'لا توجد طلبات ممثلي حملات مطابقة.' : 'No Matching Representative Requests Found' ?></h3>
                    <p class="empty-desc" style="color: var(--admin-text-muted); font-size: 0.9rem; max-width: 480px; margin: 0 auto; line-height: 1.6;">
                        <?= $isRtl ? 'لم نتمكن من العثور على أي طلبات مطابقة لمعايير البحث والتصفية المحددة. يمكنك تعديل خيارات التصفية أو إعادة الضبط.' : 'No representative registration requests match your active search or filter criteria. You can adjust your filters or reset them to view all records.' ?>
                    </p>
                    <?php if ($hasActiveFilters): ?>
                        <div style="margin-top: 1.25rem;">
                            <a href="<?= base_url('website/admin/representatives/index.php') ?>" class="admin-btn admin-btn-outline" style="display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.45rem 1.15rem; font-size: 0.86rem;">
                                <?= icon('rotate-ccw', 'icon-xs') ?>
                                <span><?= $isRtl ? 'إعادة ضبط التصفية' : 'Reset Filters' ?></span>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/layout-end.php'; ?>
