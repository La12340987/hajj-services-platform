<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin Users Management
 * Approved Visual Direction: Enterprise dashboard shell, No-Hero, 6 Real KPI Cards, 
 * Real Search/Filters, Users Table / Truthful Empty State, Server Pagination, Self-Lockout Protection.
 */

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Services\AdminUserService;

// Protected: Admin role strictly enforced by shared bootstrap
$activeAdminPage = 'users';
$siteTitle = $isRtl ? 'إدارة المستخدمين | لوحة تحكم حجك' : 'Users Management | Hajjk Admin';

// Sanitize query filter parameters
$search = trim((string)($_GET['search'] ?? ''));
$role = trim((string)($_GET['role'] ?? 'all'));
$status = trim((string)($_GET['status'] ?? 'all'));
$dateRange = trim((string)($_GET['date_range'] ?? 'all'));
$companyId = trim((string)($_GET['company_id'] ?? 'all'));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;

$filters = [
    'search'     => $search,
    'role'       => $role,
    'status'     => $status,
    'date_range' => $dateRange,
    'company_id' => $companyId,
];

// Fetch authentic dataset through dedicated service
$userService = new AdminUserService();
$data = $userService->getUsersManagementData($filters, $page, $perPage);

$counts = $data['counts'] ?? [];
$companiesList = $data['companies'] ?? [];
$userRecords = $data['users'] ?? [];
$total = $data['total'] ?? 0;
$totalPages = $data['totalPages'] ?? 0;

$hasActiveFilters = ($search !== '' || $role !== 'all' || $status !== 'all' || $dateRange !== 'all' || $companyId !== 'all');

// Helper to build preserved pagination URLs with active filters
function userPaginationUrl(int $pageNum, array $currentFilters): string {
    $params = ['page' => $pageNum];
    if (!empty($currentFilters['search'])) $params['search'] = $currentFilters['search'];
    if (!empty($currentFilters['role']) && $currentFilters['role'] !== 'all') $params['role'] = $currentFilters['role'];
    if (!empty($currentFilters['status']) && $currentFilters['status'] !== 'all') $params['status'] = $currentFilters['status'];
    if (!empty($currentFilters['date_range']) && $currentFilters['date_range'] !== 'all') $params['date_range'] = $currentFilters['date_range'];
    if (!empty($currentFilters['company_id']) && $currentFilters['company_id'] !== 'all') $params['company_id'] = $currentFilters['company_id'];
    return base_url('website/admin/users/index.php?' . http_build_query($params));
}

// Canonical role definitions
$roleMetadata = AdminUserService::getRoleMetadata();

// Date range filter options
$dateRangeLabels = [
    'all'    => ['ar' => 'كافة الفترات', 'en' => 'All Time'],
    'today'  => ['ar' => 'اليوم', 'en' => 'Today'],
    '7days'  => ['ar' => 'آخر 7 أيام', 'en' => 'Last 7 Days'],
    '30days' => ['ar' => 'آخر 30 يومًا', 'en' => 'Last 30 Days'],
    'season' => ['ar' => 'موسم 1447هـ / 2026', 'en' => 'Season 2026'],
];

// Check and consume flash messages
$flashMessage = Session::get('user_flash');
if ($flashMessage) {
    Session::remove('user_flash');
}

// Pass total user count to sidebar context
$counts['total_users'] = (int)($counts['total'] ?? 0);

$currentUri = current_admin_uri();

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <!-- 1. Header Bar: Compact Breadcrumb + Page Title -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <!-- Breadcrumb Navigation -->
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/admin/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Dashboard' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'إدارة المستخدمين' : 'Users Management' ?></span>
            </nav>

            <!-- Page Title Row -->
            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('users', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'إدارة المستخدمين' : 'Users Management' ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl 
                    ? 'إدارة حسابات مستخدمي المنصة وممثلي الحملات والصلاحيات وحالة الحسابات.' 
                    : 'Manage platform users, campaign representatives, roles, and account status.' 
                ?>
            </p>
        </div>
    </header>

    <!-- Flash Message Notification -->
    <?php if (!empty($flashMessage)): ?>
        <div class="admin-flash-banner <?= ($flashMessage['type'] ?? '') === 'error' ? 'flash-error' : 'flash-success' ?>" role="status" aria-live="polite">
            <div class="flash-icon">
                <?= icon(($flashMessage['type'] ?? '') === 'error' ? 'alert-triangle' : 'check-circle', 'icon-sm') ?>
            </div>
            <div class="flash-text">
                <?= e($isRtl ? ($flashMessage['message_ar'] ?? '') : ($flashMessage['message_en'] ?? '')) ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- 2. Six Real KPI Cards (One Row on Large Desktop) -->
    <section class="admin-metrics-grid" aria-label="<?= $isRtl ? 'مؤشرات المستخدمين' : 'Users Key Indicators' ?>">
        <!-- Card 1: Total Users -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-emerald">
                <?= icon('users', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format((int)($counts['total'] ?? 0)) ?></span>
                <span class="metric-label"><?= $isRtl ? 'إجمالي المستخدمين' : 'Total Users' ?></span>
            </div>
        </div>

        <!-- Card 2: Active Users -->
        <div class="admin-metric-card">
            <div class="metric-icon-box" style="background: rgba(16, 185, 129, 0.08); color: #10B981; border: 1px solid rgba(16, 185, 129, 0.2);">
                <?= icon('check-circle', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format((int)($counts['active'] ?? 0)) ?></span>
                <span class="metric-label"><?= $isRtl ? 'المستخدمون النشطون' : 'Active Users' ?></span>
            </div>
        </div>

        <!-- Card 3: Suspended Accounts -->
        <div class="admin-metric-card">
            <div class="metric-icon-box" style="background: rgba(220, 38, 38, 0.08); color: #DC2626; border: 1px solid rgba(220, 38, 38, 0.2);">
                <?= icon('x', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format((int)($counts['suspended'] ?? 0)) ?></span>
                <span class="metric-label"><?= $isRtl ? 'الحسابات الموقوفة' : 'Suspended' ?></span>
            </div>
        </div>

        <!-- Card 4: Pilgrims / General Users -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-blue">
                <?= icon('user', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format((int)($counts['pilgrims'] ?? 0)) ?></span>
                <span class="metric-label"><?= $isRtl ? 'الحجاج / المستخدمون' : 'Pilgrims / Visitors' ?></span>
            </div>
        </div>

        <!-- Card 5: Campaign Representatives -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-gold">
                <?= icon('briefcase', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format((int)($counts['representatives'] ?? 0)) ?></span>
                <span class="metric-label"><?= $isRtl ? 'ممثلو الحملات' : 'Representatives' ?></span>
            </div>
        </div>

        <!-- Card 6: Administrators -->
        <div class="admin-metric-card">
            <div class="metric-icon-box" style="background: rgba(99, 102, 241, 0.08); color: #6366F1; border: 1px solid rgba(99, 102, 241, 0.2);">
                <?= icon('shield-check', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format((int)($counts['admins'] ?? 0)) ?></span>
                <span class="metric-label"><?= $isRtl ? 'المديرون' : 'Administrators' ?></span>
            </div>
        </div>
    </section>

    <!-- 3. Search & Filter Toolbar -->
    <section class="admin-filter-panel admin-toolbar-card" aria-label="<?= $isRtl ? 'شريط البحث والتصفية' : 'Search and Filters' ?>">
        <form method="GET" action="<?= base_url('website/admin/users/index.php') ?>" class="admin-filter-form toolbar-form" role="search">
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
                        value="<?= e($search) ?>" 
                        placeholder="<?= $isRtl ? 'البحث بالاسم أو البريد الإلكتروني أو رقم الجوال...' : 'Search by name, email, or phone...' ?>"
                        aria-label="<?= $isRtl ? 'البحث في المستخدمين' : 'Search users' ?>"
                        autocomplete="off"
                    >
                </div>

                <!-- Filter Dropdowns Cluster -->
                <div class="toolbar-filter-cluster">
                    <!-- Role Filter -->
                    <select name="role" class="admin-filter-select admin-select" aria-label="<?= $isRtl ? 'الدور' : 'Role' ?>">
                        <option value="all" <?= $role === 'all' ? 'selected' : '' ?>><?= $isRtl ? 'كافة الأدوار' : 'All Roles' ?></option>
                        <option value="pilgrim" <?= $role === 'pilgrim' ? 'selected' : '' ?>><?= $isRtl ? 'حاج / مستخدم' : 'Pilgrim / Visitor' ?></option>
                        <option value="campaign_representative" <?= $role === 'campaign_representative' ? 'selected' : '' ?>><?= $isRtl ? 'ممثل حملة' : 'Campaign Representative' ?></option>
                        <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>><?= $isRtl ? 'مدير' : 'Administrator' ?></option>
                    </select>

                    <!-- Status Filter -->
                    <select name="status" class="admin-filter-select admin-select" aria-label="<?= $isRtl ? 'الحالة' : 'Status' ?>">
                        <option value="all" <?= $status === 'all' ? 'selected' : '' ?>><?= $isRtl ? 'كافة الحالات' : 'All Statuses' ?></option>
                        <option value="active" <?= $status === 'active' ? 'selected' : '' ?>><?= $isRtl ? 'نشط' : 'Active' ?></option>
                        <option value="suspended" <?= $status === 'suspended' ? 'selected' : '' ?>><?= $isRtl ? 'موقوف' : 'Suspended' ?></option>
                    </select>

                    <!-- Registration Date Filter -->
                    <select name="date_range" class="admin-filter-select admin-select" aria-label="<?= $isRtl ? 'تاريخ التسجيل' : 'Registration Date' ?>">
                        <?php foreach ($dateRangeLabels as $drKey => $drLbl): ?>
                            <option value="<?= e($drKey) ?>" <?= $dateRange === $drKey ? 'selected' : '' ?>>
                                <?= e($isRtl ? $drLbl['ar'] : $drLbl['en']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <!-- Company Filter (for representatives) -->
                    <?php if (!empty($companiesList)): ?>
                        <select name="company_id" class="admin-filter-select admin-select" aria-label="<?= $isRtl ? 'الشركة المرتبطة' : 'Linked Company' ?>">
                            <option value="all" <?= $companyId === 'all' ? 'selected' : '' ?>><?= $isRtl ? 'كافة الشركات' : 'All Companies' ?></option>
                            <?php foreach ($companiesList as $comp): ?>
                                <option value="<?= (int)$comp['id'] ?>" <?= (string)$companyId === (string)$comp['id'] ? 'selected' : '' ?>>
                                    <?= e($isRtl ? ($comp['name_ar'] ?: $comp['name_en']) : ($comp['name_en'] ?: $comp['name_ar'])) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>

                    <!-- Action Buttons -->
                    <div class="admin-filter-actions">
                        <button type="submit" class="admin-btn admin-btn-gold admin-filter-submit">
                            <?= icon('filter', 'icon-xs') ?>
                            <span><?= $isRtl ? 'تصفية' : 'Filter' ?></span>
                        </button>

                        <?php if ($hasActiveFilters): ?>
                            <a href="<?= base_url('website/admin/users/index.php') ?>" class="admin-btn admin-btn-outline admin-filter-reset" title="<?= $isRtl ? 'إلغاء التصفية' : 'Reset filters' ?>">
                                <?= icon('refresh', 'icon-xs') ?>
                                <span><?= $isRtl ? 'إعادة ضبط' : 'Reset' ?></span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </form>
    </section>

    <!-- 4. Users Table / Truthful Empty State Card -->
    <section class="admin-card" aria-label="<?= $isRtl ? 'جدول إدارة المستخدمين' : 'Users Table' ?>">
        <div class="admin-card-header">
            <div class="card-title-wrap">
                <div class="card-title-icon">
                    <?= icon('users', 'icon-sm') ?>
                </div>
                <h2 class="card-heading"><?= $isRtl ? 'قائمة المستخدمين' : 'Users List' ?></h2>
            </div>
            <span class="status-pill status-submitted">
                <?= number_format($total) ?> <?= $isRtl ? 'مستخدم' : 'users' ?>
            </span>
        </div>

        <div class="admin-card-body" style="padding: 0;">
            <?php if (!empty($userRecords)): ?>
                <div class="admin-table-container">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th><?= $isRtl ? 'المستخدم' : 'User' ?></th>
                                <th><?= $isRtl ? 'التواصل' : 'Contact' ?></th>
                                <th><?= $isRtl ? 'الدور' : 'Role' ?></th>
                                <th><?= $isRtl ? 'الحملة / الشركة' : 'Linked Company / Campaign' ?></th>
                                <th><?= $isRtl ? 'الحالة' : 'Status' ?></th>
                                <th><?= $isRtl ? 'تاريخ التسجيل' : 'Registered At' ?></th>
                                <th><?= $isRtl ? 'الإجراءات' : 'Actions' ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($userRecords as $item): ?>
                                <?php
                                    $userId = (int)$item['id'];
                                    $userName = trim((string)($item['full_name'] ?? ''));
                                    $userInitial = mb_substr($userName !== '' ? $userName : 'م', 0, 1, 'UTF-8');
                                    
                                    $userEmail = trim((string)($item['email'] ?? ''));
                                    $userPhone = trim((string)($item['phone'] ?? ''));

                                    $userAvatarSrc = !empty($item['avatar_url'])
                                        ? ((str_starts_with($item['avatar_url'], 'http') || str_starts_with($item['avatar_url'], '/')) 
                                            ? $item['avatar_url'] 
                                            : base_url($item['avatar_url']))
                                        : null;
                                    
                                    $roleCode = $item['role_code'] ?? 'pilgrim';
                                    $roleMeta = $roleMetadata[$roleCode] ?? [
                                        'ar'    => $item['role_name_ar'] ?? $roleCode,
                                        'en'    => $item['role_name_en'] ?? $roleCode,
                                        'class' => 'role-badge-pilgrim',
                                    ];

                                    // Linked company / campaign for representative
                                    $compName = $isRtl 
                                        ? ($item['company_name_ar'] ?: $item['company_name_en']) 
                                        : ($item['company_name_en'] ?: $item['company_name_ar']);
                                    $campName = $isRtl 
                                        ? ($item['campaign_name_ar'] ?: $item['campaign_name_en']) 
                                        : ($item['campaign_name_en'] ?: $item['campaign_name_ar']);

                                    $isActive = (int)($item['is_active'] ?? 1) === 1;
                                    $isCurrentLoggedInUser = ($userId === (int)($user['id'] ?? 0));

                                    $regDate = !empty($item['created_at']) 
                                        ? date('Y-m-d', strtotime((string)$item['created_at'])) 
                                        : '—';
                                ?>
                                <tr>
                                    <!-- User Column (Display Name + Avatar/Initial + ID) -->
                                    <td>
                                        <div class="review-user-cell">
                                            <div class="review-avatar-box user-avatar-circle" aria-hidden="true">
                                                <?php if ($userAvatarSrc): ?>
                                                    <img src="<?= e($userAvatarSrc) ?>" alt="" class="user-avatar-img" onerror="this.onerror=null; this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='flex';">
                                                    <span class="user-avatar-fallback" style="display: none;"><?= e($userInitial) ?></span>
                                                <?php else: ?>
                                                    <span class="user-avatar-fallback"><?= e($userInitial) ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="review-user-info">
                                                <span class="review-user-name">
                                                    <?= e($userName) ?>
                                                    <?php if ($isCurrentLoggedInUser): ?>
                                                        <span class="self-tag"><?= $isRtl ? '(أنت)' : '(You)' ?></span>
                                                    <?php endif; ?>
                                                </span>
                                                <span style="font-family: monospace; font-size: 0.75rem; color: var(--admin-text-muted);">
                                                    #<?= $userId ?>
                                                </span>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Contact Column -->
                                    <td>
                                        <div style="display: flex; flex-direction: column; gap: 0.2rem;">
                                            <span style="font-size: 0.85rem; color: var(--admin-text-main); font-weight: 500;">
                                                <?= e($userEmail) ?>
                                            </span>
                                            <?php if ($userPhone !== ''): ?>
                                                <span style="font-size: 0.78rem; color: var(--admin-text-muted); font-family: monospace; direction: ltr; text-align: <?= $isRtl ? 'right' : 'left' ?>;">
                                                    <?= e($userPhone) ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </td>

                                    <!-- Role Column -->
                                    <td>
                                        <span class="status-pill <?= e($roleMeta['class']) ?>">
                                            <?= e($isRtl ? $roleMeta['ar'] : $roleMeta['en']) ?>
                                        </span>
                                    </td>

                                    <!-- Linked Company / Campaign Column -->
                                    <td>
                                        <?php if ($roleCode === 'campaign_representative'): ?>
                                            <?php if (!empty($compName)): ?>
                                                <div class="campaign-title-wrap">
                                                    <span style="font-weight: 600; font-size: 0.85rem; color: var(--admin-text-main);"><?= e($compName) ?></span>
                                                    <?php if (!empty($campName)): ?>
                                                        <span style="font-size: 0.76rem; color: var(--admin-text-muted);"><?= e($campName) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            <?php else: ?>
                                                <span style="font-size: 0.82rem; color: var(--admin-text-muted); font-style: italic;">
                                                    <?= $isRtl ? 'غير مرتبط بشركة' : 'Unassigned' ?>
                                                </span>
                                            <?php endif; ?>
                                        <?php elseif ($roleCode === 'admin'): ?>
                                            <span style="font-size: 0.82rem; color: var(--admin-emerald); font-weight: 600;">
                                                <?= $isRtl ? 'إدارة المنظومة' : 'Platform Admin' ?>
                                            </span>
                                        <?php else: ?>
                                            <span style="font-size: 0.85rem; color: var(--admin-text-muted);">—</span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Status Column -->
                                    <td>
                                        <?php if ($isActive): ?>
                                            <span class="status-pill status-published">
                                                <?= $isRtl ? 'نشط' : 'Active' ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="status-pill status-rejected">
                                                <?= $isRtl ? 'موقوف' : 'Suspended' ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Registered At -->
                                    <td>
                                        <span style="font-size: 0.82rem; color: var(--admin-text-muted); white-space: nowrap;">
                                            <?= e($regDate) ?>
                                        </span>
                                    </td>

                                    <!-- Actions Column -->
                                    <td>
                                        <div class="review-actions-cluster">
                                            <!-- View Details (Icon Only) -->
                                            <a href="<?= base_url('website/admin/users/view.php?id=' . $userId) ?>" class="admin-btn admin-btn-outline" style="padding: 0.35rem 0.55rem; font-size: 0.8rem;" title="<?= $isRtl ? 'عرض تفاصيل الحساب' : 'View account details' ?>" aria-label="<?= $isRtl ? 'عرض تفاصيل الحساب' : 'View account details' ?>">
                                                <?= icon('eye', 'icon-xs') ?>
                                            </a>

                                            <!-- Status Toggle Action (Strict POST + CSRF + Self-Suspension Safeguard) -->
                                            <?php if ($isCurrentLoggedInUser): ?>
                                                <!-- Self-Protection Disabled State (Icon Only) -->
                                                <button type="button" class="admin-btn admin-btn-outline" style="padding: 0.35rem 0.55rem; font-size: 0.8rem; opacity: 0.5; cursor: not-allowed;" title="<?= $isRtl ? 'لا يمكن تعليق حسابك الحالي المسجل به' : 'You cannot suspend your own active account' ?>" aria-label="<?= $isRtl ? 'لا يمكن تعليق حسابك الحالي المسجل به' : 'You cannot suspend your own active account' ?>" disabled>
                                                    <?= icon('lock', 'icon-xs') ?>
                                                </button>
                                            <?php else: ?>
                                                <form method="POST" action="<?= base_url('website/admin/users/action.php') ?>" style="display: inline;" onsubmit="return confirm('<?= $isActive ? ($isRtl ? 'هل أنت متأكد من رغبتك في تعليق هذا الحساب؟' : 'Are you sure you want to suspend this account?') : ($isRtl ? 'هل أنت متأكد من رغبتك في إعادة تفعيل هذا الحساب؟' : 'Are you sure you want to reactivate this account?') ?>');">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="user_id" value="<?= $userId ?>">
                                                    <input type="hidden" name="return_url" value="<?= e($currentUri) ?>">
                                                    <?php if ($isActive): ?>
                                                        <button type="submit" class="admin-btn admin-btn-danger" style="padding: 0.35rem 0.55rem; font-size: 0.8rem;" title="<?= $isRtl ? 'تعليق حساب المستخدم' : 'Suspend user account' ?>" aria-label="<?= $isRtl ? 'تعليق حساب المستخدم' : 'Suspend user account' ?>">
                                                            <?= icon('x', 'icon-xs') ?>
                                                        </button>
                                                    <?php else: ?>
                                                        <button type="submit" class="admin-btn admin-btn-emerald" style="padding: 0.35rem 0.55rem; font-size: 0.8rem;" title="<?= $isRtl ? 'إعادة تفعيل الحساب' : 'Reactivate account' ?>" aria-label="<?= $isRtl ? 'إعادة تفعيل الحساب' : 'Reactivate account' ?>">
                                                            <?= icon('check', 'icon-xs') ?>
                                                        </button>
                                                    <?php endif; ?>
                                                </form>
                                            <?php endif; ?>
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
                                ? 'عرض ' . ((($page - 1) * $perPage) + 1) . ' إلى ' . min($total, $page * $perPage) . ' من إجمالي ' . number_format($total) . ' مستخدم'
                                : 'Showing ' . ((($page - 1) * $perPage) + 1) . ' to ' . min($total, $page * $perPage) . ' of ' . number_format($total) . ' users'
                            ?>
                        </div>

                        <nav class="pagination-controls" aria-label="<?= $isRtl ? 'صفحات النتائج' : 'Pagination' ?>">
                            <!-- Previous Page -->
                            <a href="<?= userPaginationUrl(max(1, $page - 1), $filters) ?>" class="pagination-btn <?= $page <= 1 ? 'is-disabled' : '' ?>" aria-label="<?= $isRtl ? 'الصفحة السابقة' : 'Previous Page' ?>">
                                <?= icon($isRtl ? 'chevron-right' : 'chevron-left', 'icon-xs') ?>
                            </a>

                            <!-- Page Numbers -->
                            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                <?php if ($p === 1 || $p === $totalPages || ($p >= $page - 1 && $p <= $page + 1)): ?>
                                    <a href="<?= userPaginationUrl($p, $filters) ?>" class="pagination-btn <?= $p === $page ? 'is-active' : '' ?>">
                                        <?= $p ?>
                                    </a>
                                <?php elseif ($p === $page - 2 || $p === $page + 2): ?>
                                    <span class="pagination-btn" style="border: none; background: transparent;">...</span>
                                <?php endif; ?>
                            <?php endfor; ?>

                            <!-- Next Page -->
                            <a href="<?= userPaginationUrl(min($totalPages, $page + 1), $filters) ?>" class="pagination-btn <?= $page >= $totalPages ? 'is-disabled' : '' ?>" aria-label="<?= $isRtl ? 'الصفحة التالية' : 'Next Page' ?>">
                                <?= icon($isRtl ? 'chevron-left' : 'chevron-right', 'icon-xs') ?>
                            </a>
                        </nav>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <!-- Truthful Empty State -->
                <div class="admin-empty-state">
                    <div class="empty-icon-wrap">
                        <?= icon('users', 'icon-md') ?>
                    </div>
                    <h3 class="empty-title"><?= $isRtl ? 'لا يوجد مستخدمون مطابقون لمعايير البحث.' : 'No users match the selected criteria.' ?></h3>
                    <p class="empty-desc">
                        <?= $hasActiveFilters
                            ? ($isRtl ? 'لم يتم العثور على أية حسابات تطابق خيارات التصفية والبحث المحددة.' : 'No accounts matched the active search and filter criteria.')
                            : ($isRtl ? 'ستظهر هنا حسابات المستخدمين عند تسجيلها في المنظومة.' : 'User accounts will appear here once registered in the system.')
                        ?>
                    </p>
                    <?php if ($hasActiveFilters): ?>
                        <div style="margin-top: 1rem;">
                            <a href="<?= base_url('website/admin/users/index.php') ?>" class="admin-btn admin-btn-outline">
                                <?= icon('refresh', 'icon-xs') ?>
                                <span><?= $isRtl ? 'إعادة ضبط البحث' : 'Clear Filters' ?></span>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<?php require_once dirname(__DIR__) . '/includes/layout-end.php'; ?>
