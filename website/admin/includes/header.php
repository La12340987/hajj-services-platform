<?php
declare(strict_types=1);

/**
 * Reusable Admin Top Header Component
 * Contains search bar, Hajj season pill, notifications, language switcher, theme toggle, and profile block.
 */

$userInitials = mb_substr($user['full_name'] ?? 'م', 0, 1, 'UTF-8');
$isRtl = $isRtl ?? \HajjPlatform\Lang\I18n::isRtl();
$otherLang = $isRtl ? 'en' : 'ar';
$season = $season ?? '2026';
$counts = $counts ?? [];
$currentAdminUri = $currentAdminUri ?? current_admin_uri();
?>

<header class="admin-top-header" role="banner">
    <!-- Left Cluster: Mobile Toggle & Global Search -->
    <div class="header-left-cluster">
        <button type="button" class="sidebar-toggle-btn" aria-label="<?= $isRtl ? 'فتح القائمة الجانبية' : 'Open Sidebar' ?>">
            <?= icon('menu', 'icon-sm') ?>
        </button>

        <form action="<?= base_url('website/admin/index.php') ?>" method="GET" class="header-search-form" role="search">
            <span class="header-search-icon">
                <?= icon('search', 'icon-sm') ?>
            </span>
            <input 
                type="search" 
                name="q" 
                class="header-search-input" 
                placeholder="<?= $isRtl ? 'البحث السريع في الحملات، المستخدمين، الخدمات...' : 'Search campaigns, users, services...' ?>"
                aria-label="<?= $isRtl ? 'البحث في لوحة الإدارة' : 'Search Admin' ?>"
                autocomplete="off"
            >
        </form>
    </div>

    <!-- Right Cluster: Season Badge, Controls & Profile -->
    <div class="header-right-cluster">
        <!-- Hajj Season Pill -->
        <div class="hajj-season-pill" title="<?= $isRtl ? 'الموسم التشغيلي المعتمد' : 'Operational Hajj Season' ?>">
            <?= icon('kaaba', 'icon-xs') ?>
            <span><?= $isRtl ? 'موسم حج ' . e($season) . 'م' : 'Hajj Season ' . e($season) ?></span>
        </div>

        <!-- Language Switcher -->
        <a href="<?= base_url('website/switch_lang.php?lang=' . $otherLang . '&redirect=' . urlencode($currentAdminUri) . '&admin=1') ?>" class="header-action-btn" title="<?= $isRtl ? 'Switch to English' : 'التحويل إلى العربية' ?>" aria-label="<?= $isRtl ? 'Switch to English' : 'التحويل إلى العربية' ?>">
            <?= icon('globe', 'icon-sm') ?>
        </a>

        <!-- Light / Dark Mode Toggle -->
        <button type="button" id="theme-toggle-btn" class="header-action-btn" title="<?= $isRtl ? 'تفعيل الوضع الداكن' : 'Switch to Dark Mode' ?>" aria-label="<?= $isRtl ? 'تبديل المظهر' : 'Toggle Theme' ?>">
            <span class="theme-icon-light"><?= icon('sun', 'icon-sm') ?></span>
            <span class="theme-icon-dark"><?= icon('moon', 'icon-sm') ?></span>
        </button>

        <?php
            // Operational Notifications Provider for Admin Header
            if (!isset($adminNotifications)) {
                require_once dirname(__DIR__, 3) . '/backend/services/AdminDashboardService.php';
                try {
                    $dashboardService = new \HajjPlatform\Services\AdminDashboardService();
                    $adminNotifications = $dashboardService->getOperationalNotifications(6);
                } catch (\Throwable $e) {
                    $adminNotifications = ['count' => 0, 'rep_count' => 0, 'camp_count' => 0, 'items' => []];
                }
            }
            $notifCount = (int)($adminNotifications['count'] ?? 0);
            $notifItems = $adminNotifications['items'] ?? [];
        ?>

        <!-- Operational Notifications Dropdown Trigger & Panel -->
        <div class="header-notifications-wrapper">
            <button 
                type="button" 
                class="header-action-btn" 
                id="admin-notifications-toggle" 
                title="<?= $isRtl ? 'الإشعارات التشغيلية' : 'Operational Notifications' ?>" 
                aria-label="<?= $isRtl ? 'الإشعارات' : 'Notifications' ?>"
                aria-haspopup="menu"
                aria-expanded="false"
                aria-controls="admin-notifications-dropdown"
            >
                <?= icon('bell', 'icon-sm') ?>
                <?php if ($notifCount > 0): ?>
                    <span class="header-badge-count" aria-label="<?= $isRtl ? $notifCount . ' إجراء معلق' : $notifCount . ' pending actions' ?>">
                        <?= $notifCount > 99 ? '99+' : $notifCount ?>
                    </span>
                <?php endif; ?>
            </button>

            <!-- Notifications Dropdown Menu -->
            <div class="header-notifications-dropdown" id="admin-notifications-dropdown" role="menu" aria-hidden="true" aria-labelledby="admin-notifications-toggle">
                <!-- Dropdown Header -->
                <div class="header-notifications-dropdown-header">
                    <div class="header-notifications-title-wrap">
                        <span class="header-notifications-title"><?= $isRtl ? 'الإشعارات التشغيلية' : 'Notifications' ?></span>
                        <?php if ($notifCount > 0): ?>
                            <span class="header-notifications-badge">
                                <?= $isRtl ? $notifCount . ' إجراء معلق' : $notifCount . ' pending' ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Notifications List / Empty State -->
                <div class="header-notifications-list">
                    <?php if (empty($notifItems)): ?>
                        <div class="header-notifications-empty">
                            <div class="header-notifications-empty-icon">
                                <?= icon('check-circle', 'icon-md') ?>
                            </div>
                            <p class="header-notifications-empty-text">
                                <?= $isRtl ? 'لا توجد إشعارات جديدة' : 'No new notifications' ?>
                            </p>
                            <span class="header-notifications-empty-sub">
                                <?= $isRtl ? 'كافة المهام التشغيلية ومراجعات الحسابات مكتملة حالياً.' : 'All operational reviews and accounts are up to date.' ?>
                            </span>
                        </div>
                    <?php else: ?>
                        <?php foreach ($notifItems as $item): ?>
                            <?php 
                                $isRepReq = ($item['queue_type'] ?? '') === 'representative_account';
                                $itemUrl = base_url($item['action_url'] ?? 'website/admin/index.php');
                                $itemTitle = $isRtl 
                                    ? ($isRepReq ? 'طلب حساب ممثل حملة جديد' : 'حملة بانتظار المراجعة')
                                    : ($isRepReq ? 'New Representative Account Request' : 'Campaign Pending Review');
                                
                                $itemSub = $isRtl
                                    ? ($isRepReq ? ($item['representative_name'] ?: 'طلب جديد بانتظار مراجعة الإدارة.') : ($item['campaign_name_ar'] ?: $item['company_name_ar'] ?: 'حملة جديدة بانتظار مراجعة النشر.'))
                                    : ($isRepReq ? ($item['representative_name'] ?: 'New request awaiting admin review.') : ($item['campaign_name_en'] ?: $item['company_name_en'] ?: 'New campaign awaiting review.'));
                                
                                $timeStr = '';
                                if (!empty($item['submitted_at'])) {
                                    $timeStr = date('Y-m-d H:i', strtotime($item['submitted_at']));
                                }
                            ?>
                            <a href="<?= e($itemUrl) ?>" class="header-notification-item" role="menuitem">
                                <div class="header-notification-icon <?= $isRepReq ? 'is-rep' : 'is-camp' ?>">
                                    <?= icon($isRepReq ? 'user' : 'clipboard', 'icon-sm') ?>
                                </div>
                                <div class="header-notification-content">
                                    <div class="header-notification-item-title"><?= e($itemTitle) ?></div>
                                    <div class="header-notification-item-sub"><?= e($itemSub) ?></div>
                                    <?php if ($timeStr): ?>
                                        <div class="header-notification-item-time">
                                            <?= icon('clock', 'icon-xs') ?>
                                            <span><?= e($timeStr) ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Footer Action to Operational Queue -->
                <div class="header-notifications-dropdown-footer">
                    <a href="<?= base_url('website/admin/index.php#review-queue') ?>" class="header-notifications-view-all">
                        <span><?= $isRtl ? 'عرض جميع المهام المعلقة' : 'View all pending tasks' ?></span>
                        <?= icon($isRtl ? 'arrow-left' : 'arrow-right', 'icon-xs') ?>
                    </a>
                </div>
            </div>
        </div>

        <!-- Admin Profile (Avatar Trigger & Dropdown Menu) -->
        <div class="header-profile-wrapper">
            <button 
                type="button" 
                class="header-profile-box" 
                id="admin-profile-toggle" 
                aria-expanded="false" 
                aria-haspopup="menu" 
                aria-controls="admin-profile-dropdown"
                title="<?= $isRtl ? 'قائمة الحساب' : 'Account Menu' ?>" 
                aria-label="<?= $isRtl ? 'قائمة الحساب' : 'Account Menu' ?>"
            >
                <div class="header-user-avatar">
                    <?php if (!empty($user['avatar_url'])): ?>
                        <?php $hdrAvatarSrc = (str_starts_with($user['avatar_url'], 'http') || str_starts_with($user['avatar_url'], '/')) ? $user['avatar_url'] : base_url($user['avatar_url']); ?>
                        <img src="<?= e($hdrAvatarSrc) ?>" alt="<?= e($user['full_name']) ?>">
                    <?php else: ?>
                        <span><?= e($userInitials) ?></span>
                    <?php endif; ?>
                </div>
            </button>

            <!-- Profile Dropdown Menu (Strictly: Large Avatar, Profile, Sign Out) -->
            <div class="header-profile-dropdown" id="admin-profile-dropdown" role="menu" aria-hidden="true" aria-labelledby="admin-profile-toggle">
                <!-- Large Profile Avatar Centered -->
                <div class="header-profile-dropdown-hero">
                    <div class="header-profile-dropdown-avatar">
                        <?php if (!empty($user['avatar_url'])): ?>
                            <?php $dropAvatarSrc = (str_starts_with($user['avatar_url'], 'http') || str_starts_with($user['avatar_url'], '/')) ? $user['avatar_url'] : base_url($user['avatar_url']); ?>
                            <img src="<?= e($dropAvatarSrc) ?>" alt="<?= e($user['full_name']) ?>">
                        <?php else: ?>
                            <span><?= e($userInitials) ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="header-profile-dropdown-divider" role="separator"></div>

                <!-- Menu Actions -->
                <div class="header-profile-dropdown-menu">
                    <!-- Profile Action -->
                    <a href="<?= base_url('website/account.php') ?>" class="header-profile-dropdown-item" role="menuitem">
                        <span class="header-profile-dropdown-icon">
                            <?= icon('user', 'icon-sm') ?>
                        </span>
                        <span><?= $isRtl ? 'الملف الشخصي' : 'Profile' ?></span>
                    </a>

                    <!-- Sign Out Action -->
                    <a href="<?= base_url('website/auth/logout.php') ?>" class="header-profile-dropdown-item is-destructive" role="menuitem">
                        <span class="header-profile-dropdown-icon">
                            <?= icon('log-out', 'icon-sm') ?>
                        </span>
                        <span><?= $isRtl ? 'تسجيل الخروج' : 'Sign Out' ?></span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</header>
