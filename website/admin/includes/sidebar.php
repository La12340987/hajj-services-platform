<?php
declare(strict_types=1);

/**
 * Reusable Admin Sidebar Navigation Component
 * Approved Visual Identity: Deep Emerald, Warm Gold highlights, grouped enterprise navigation
 */

$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
$activePage = $activeAdminPage ?? 'dashboard';
$userInitials = mb_substr($user['full_name'] ?? 'م', 0, 1, 'UTF-8');
?>

<aside class="admin-sidebar" aria-label="<?= $isRtl ? 'القائمة الجانبية للإدارة' : 'Admin Sidebar' ?>">
    <!-- Sidebar Brand -->
    <div class="admin-sidebar-brand">
        <a href="<?= base_url('website/admin/index.php') ?>" class="brand-link">
            <div class="brand-icon-box">
                <?php $sideBrandIcon = get_platform_icon_url(); ?>
                <?php if (!empty($sideBrandIcon)): ?>
                    <img src="<?= base_url($sideBrandIcon) ?>" alt="" style="width: 24px; height: 24px; object-fit: contain;">
                <?php else: ?>
                    <?= icon('kaaba', 'icon-sm') ?>
                <?php endif; ?>
            </div>
            <div class="brand-titles">
                <span class="brand-name"><?= e(get_platform_name($isRtl ? 'ar' : 'en')) ?></span>
                <span class="brand-badge"><?= $isRtl ? 'لوحة الإدارة' : 'Admin Portal' ?></span>
            </div>
        </a>
        <button type="button" class="sidebar-close-btn" aria-label="<?= $isRtl ? 'إغلاق القائمة' : 'Close Sidebar' ?>">
            <?= icon('x', 'icon-sm') ?>
        </button>
    </div>

    <!-- Navigation Groups -->
    <nav class="admin-sidebar-nav">
        <!-- Group 1: Main -->
        <div class="nav-section-group">
            <div class="nav-section-title"><?= $isRtl ? 'الرئيسية' : 'Main' ?></div>
            <ul class="nav-group-list">
                <li>
                    <a href="<?= base_url('website/admin/index.php') ?>" class="nav-link-item <?= $activePage === 'dashboard' ? 'is-active' : '' ?>">
                        <span class="nav-link-content">
                            <?= icon('home', 'icon-sm') ?>
                            <span><?= $isRtl ? 'لوحة التحكم' : 'Dashboard' ?></span>
                        </span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Group 2: Hajj & Services Management -->
        <div class="nav-section-group">
            <div class="nav-section-title"><?= $isRtl ? 'إدارة الحج والخدمات' : 'Hajj & Services' ?></div>
            <ul class="nav-group-list">
                <li>
                    <a href="<?= base_url('website/admin/campaigns/index.php') ?>" class="nav-link-item <?= $activePage === 'campaigns' ? 'is-active' : '' ?>">
                        <span class="nav-link-content">
                            <?= icon('campaigns', 'icon-sm') ?>
                            <span><?= $isRtl ? 'الحملات' : 'Campaigns' ?></span>
                        </span>
                    </a>
                </li>
                <li>
                    <a href="<?= base_url('website/admin/campaigns/categories.php') ?>" class="nav-link-item <?= $activePage === 'campaign_categories' ? 'is-active' : '' ?>">
                        <span class="nav-link-content">
                            <?= icon('tag', 'icon-sm') ?>
                            <span><?= $isRtl ? 'تصنيفات الحملات' : 'Campaign Categories' ?></span>
                        </span>
                    </a>
                </li>
                <li>
                    <a href="<?= base_url('website/admin/accommodation/index.php') ?>" class="nav-link-item <?= $activePage === 'accommodation' ? 'is-active' : '' ?>">
                        <span class="nav-link-content">
                            <?= icon('building', 'icon-sm') ?>
                            <span><?= $isRtl ? 'السكن والإقامة' : 'Accommodation' ?></span>
                        </span>
                    </a>
                </li>
                <li>
                    <a href="<?= base_url('website/admin/transport/index.php') ?>" class="nav-link-item <?= $activePage === 'transport' ? 'is-active' : '' ?>">
                        <span class="nav-link-content">
                            <?= icon('bus', 'icon-sm') ?>
                            <span><?= $isRtl ? 'النقل والتنقل' : 'Transportation' ?></span>
                        </span>
                    </a>
                </li>
                <li>
                    <a href="<?= base_url('website/admin/meals/index.php') ?>" class="nav-link-item <?= $activePage === 'meals' ? 'is-active' : '' ?>">
                        <span class="nav-link-content">
                            <?= icon('utensils', 'icon-sm') ?>
                            <span><?= $isRtl ? 'الوجبات والإعاشة' : 'Meals & Catering' ?></span>
                        </span>
                    </a>
                </li>
                <li>
                    <a href="<?= base_url('website/admin/services/index.php') ?>" class="nav-link-item <?= $activePage === 'services' ? 'is-active' : '' ?>">
                        <span class="nav-link-content">
                            <?= icon('sparkles', 'icon-sm') ?>
                            <span><?= $isRtl ? 'الخدمات الإضافية' : 'Additional Services' ?></span>
                        </span>
                    </a>
                </li>
                <li>
                    <a href="<?= base_url('website/admin/compare/index.php') ?>" class="nav-link-item <?= $activePage === 'compare' ? 'is-active' : '' ?>">
                        <span class="nav-link-content">
                            <?= icon('scale', 'icon-sm') ?>
                            <span><?= $isRtl ? 'مقارنة الحملات' : 'Compare' ?></span>
                        </span>
                    </a>
                </li>
                <li>
                    <a href="<?= base_url('website/admin/guide/index.php') ?>" class="nav-link-item <?= $activePage === 'guide' ? 'is-active' : '' ?>">
                        <span class="nav-link-content">
                            <?= icon('book', 'icon-sm') ?>
                            <span><?= $isRtl ? 'دليل الحج والمناسك' : 'Hajj Guide' ?></span>
                        </span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Group 3: Users & Reviews -->
        <div class="nav-section-group">
            <div class="nav-section-title"><?= $isRtl ? 'المستخدمون والمراجعات' : 'Users & Reviews' ?></div>
            <ul class="nav-group-list">
                <?php
                    $repPendingCount = $counts['pending_representatives'] ?? null;
                    if ($repPendingCount === null) {
                        try {
                            $repPendingCount = (new \HajjPlatform\Repositories\AdminUserRepository())->getRepresentativeCounts()['pending'] ?? 0;
                        } catch (\Throwable) {
                            $repPendingCount = 0;
                        }
                    }
                ?>
                <li>
                    <a href="<?= base_url('website/admin/representatives/index.php') ?>" class="nav-link-item <?= $activePage === 'representatives' ? 'is-active' : '' ?>">
                        <span class="nav-link-content">
                            <?= icon('briefcase', 'icon-sm') ?>
                            <span><?= $isRtl ? 'طلبات ممثلي الحملات' : 'Representative Requests' ?></span>
                        </span>
                        <?php if ((int)$repPendingCount > 0): ?>
                            <span class="nav-badge-pill"><?= (int)$repPendingCount ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <?php
                    $companyPendingCount = $counts['pending_companies'] ?? null;
                    if ($companyPendingCount === null) {
                        try {
                            $companyPendingCount = (new \HajjPlatform\Repositories\AdminCompanyRepository())->getCompanyCounts()['pending'] ?? 0;
                        } catch (\Throwable) {
                            $companyPendingCount = 0;
                        }
                    }
                ?>
                <li>
                    <a href="<?= base_url('website/admin/companies/index.php') ?>" class="nav-link-item <?= $activePage === 'companies' ? 'is-active' : '' ?>">
                        <span class="nav-link-content">
                            <?= icon('building', 'icon-sm') ?>
                            <span><?= $isRtl ? 'طلبات المنشآت' : 'Company Requests' ?></span>
                        </span>
                        <?php if ((int)$companyPendingCount > 0): ?>
                            <span class="nav-badge-pill"><?= (int)$companyPendingCount ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="<?= base_url('website/admin/reviews/index.php') ?>" class="nav-link-item <?= $activePage === 'reviews' ? 'is-active' : '' ?>">
                        <span class="nav-link-content">
                            <?= icon('message-square', 'icon-sm') ?>
                            <span><?= $isRtl ? 'المراجعات والتقييمات' : 'Reviews' ?></span>
                        </span>
                        <?php if (!empty($counts['pending_reviews']) && (int)$counts['pending_reviews'] > 0): ?>
                            <span class="nav-badge-pill"><?= (int)$counts['pending_reviews'] ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <?php
                    $newMessagesCount = $counts['new_messages'] ?? null;
                    if ($newMessagesCount === null) {
                        try {
                            $newMessagesCount = (new \HajjPlatform\Repositories\AdminMessageRepository())->getNewCount();
                        } catch (\Throwable) {
                            $newMessagesCount = 0;
                        }
                    }
                ?>
                <li>
                    <a href="<?= base_url('website/admin/messages/index.php') ?>" class="nav-link-item <?= $activePage === 'messages' ? 'is-active' : '' ?>">
                        <span class="nav-link-content">
                            <?= icon('mail', 'icon-sm') ?>
                            <span><?= $isRtl ? 'الرسائل' : 'Messages' ?></span>
                        </span>
                        <?php if ((int)$newMessagesCount > 0): ?>
                            <span class="nav-badge-pill"><?= (int)$newMessagesCount ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="<?= base_url('website/admin/users/index.php') ?>" class="nav-link-item <?= $activePage === 'users' ? 'is-active' : '' ?>">
                        <span class="nav-link-content">
                            <?= icon('users', 'icon-sm') ?>
                            <span><?= $isRtl ? 'إدارة المستخدمين' : 'Users' ?></span>
                        </span>
                        <?php if (!empty($counts['total_users']) && (int)$counts['total_users'] > 0): ?>
                            <span class="nav-badge-pill"><?= (int)$counts['total_users'] ?></span>
                        <?php endif; ?>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Group 4: Content & Verification -->
        <div class="nav-section-group">
            <div class="nav-section-title"><?= $isRtl ? 'المحتوى والتوثيق' : 'Content & Verification' ?></div>
            <ul class="nav-group-list">
                <li>
                    <a href="<?= base_url('website/admin/content/index.php') ?>" class="nav-link-item <?= $activePage === 'content' ? 'is-active' : '' ?>">
                        <span class="nav-link-content">
                            <?= icon('layers', 'icon-sm') ?>
                            <span><?= $isRtl ? 'إدارة المحتوى' : 'Content CMS' ?></span>
                        </span>
                    </a>
                </li>
                <li>
                    <a href="<?= base_url('website/admin/sources/index.php') ?>" class="nav-link-item <?= $activePage === 'sources' ? 'is-active' : '' ?>">
                        <span class="nav-link-content">
                            <?= icon('database', 'icon-sm') ?>
                            <span><?= $isRtl ? 'مصادر التوثيق' : 'Data Sources' ?></span>
                        </span>
                        <span class="nav-badge-pill"><?= (int)($counts['data_sources'] ?? 0) ?></span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Group 5: System & Settings -->
        <div class="nav-section-group">
            <div class="nav-section-title"><?= $isRtl ? 'الإعدادات والنظام' : 'System & Settings' ?></div>
            <ul class="nav-group-list">
                <li>
                    <a href="<?= base_url('website/admin/audit-logs/index.php') ?>" class="nav-link-item <?= $activePage === 'audit_logs' ? 'is-active' : '' ?>">
                        <span class="nav-link-content">
                            <?= icon('shield-check', 'icon-sm') ?>
                            <span><?= $isRtl ? 'سجل التدقيق الإداري' : 'Audit Logs' ?></span>
                        </span>
                    </a>
                </li>
                <li>
                    <a href="<?= base_url('website/admin/settings/index.php') ?>" class="nav-link-item <?= $activePage === 'settings' ? 'is-active' : '' ?>">
                        <span class="nav-link-content">
                            <?= icon('settings', 'icon-sm') ?>
                            <span><?= $isRtl ? 'إعدادات المنظومة' : 'Settings' ?></span>
                        </span>
                    </a>
                </li>
                <li>
                    <a href="<?= base_url('website/index.php') ?>" class="nav-link-item" target="_blank">
                        <span class="nav-link-content">
                            <?= icon('external-link', 'icon-sm') ?>
                            <span><?= $isRtl ? 'عرض الموقع العام' : 'Public Website' ?></span>
                        </span>
                    </a>
                </li>
            </ul>
        </div>
    </nav>

    <!-- Sidebar Bottom Admin Snippet -->
    <div class="admin-sidebar-footer">
        <div class="sidebar-user-info">
            <div class="user-avatar-circle">
                <?php if (!empty($user['avatar_url'])): ?>
                    <?php $sideAvatarSrc = (str_starts_with($user['avatar_url'], 'http') || str_starts_with($user['avatar_url'], '/')) ? $user['avatar_url'] : base_url($user['avatar_url']); ?>
                    <img src="<?= e($sideAvatarSrc) ?>" alt="<?= e($user['full_name']) ?>">
                <?php else: ?>
                    <span><?= e($userInitials) ?></span>
                <?php endif; ?>
            </div>
            <div class="user-meta-lines">
                <span class="user-name-line"><?= e($user['full_name']) ?></span>
                <span class="user-role-line"><?= e($isRtl ? ($user['role_name_ar'] ?? 'مدير النظام') : ($user['role_name_en'] ?? 'Administrator')) ?></span>
            </div>
        </div>
        <a href="<?= base_url('website/auth/logout.php') ?>" class="sidebar-logout-link" title="<?= $isRtl ? 'تسجيل الخروج' : 'Logout' ?>" aria-label="<?= $isRtl ? 'تسجيل الخروج' : 'Logout' ?>">
            <?= icon('log-out', 'icon-xs') ?>
        </a>
    </div>
</aside>
