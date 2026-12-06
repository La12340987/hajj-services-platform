<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Reusable Representative Top Header Component
 * Identical visual structure, height, borders, and controls as Admin Header.
 * Strictly excludes profile photo/name/greeting per enterprise specification.
 */

$isRtl = $isRtl ?? \HajjPlatform\Lang\I18n::isRtl();
$otherLang = $isRtl ? 'en' : 'ar';
$season = $season ?? (function_exists('get_current_hajj_season') ? (string)get_current_hajj_season() : '2026');
$currentUri = current_url();

$user = $user ?? auth();
$userInitials = mb_substr($user['full_name'] ?? 'م', 0, 1, 'UTF-8');

// Operational Alerts & Event-driven Notifications for Representative Bell
require_once dirname(__DIR__, 3) . '/backend/repositories/NotificationRepository.php';
try {
    $notifRepo = new \HajjPlatform\Repositories\NotificationRepository();
    $repUserId = (int)($user['id'] ?? 0);
    $alertCount = $notifRepo->getUnreadCount($repUserId);
    $alertItems = $notifRepo->getLatest($repUserId, 8);
} catch (\Throwable) {
    $alertCount = 0;
    $alertItems = [];
}
?>

<header class="admin-top-header" role="banner">
    <!-- Left Cluster: Mobile Toggle & Global Search -->
    <div class="header-left-cluster">
        <button type="button" class="sidebar-toggle-btn" aria-label="<?= $isRtl ? 'فتح القائمة الجانبية' : 'Open Sidebar' ?>">
            <?= icon('menu', 'icon-sm') ?>
        </button>

        <form action="<?= base_url('website/representative/index.php') ?>" method="GET" class="header-search-form" role="search">
            <span class="header-search-icon">
                <?= icon('search', 'icon-sm') ?>
            </span>
            <input 
                type="search" 
                name="search" 
                class="header-search-input" 
                value="<?= e($_GET['search'] ?? '') ?>"
                placeholder="<?= $isRtl ? 'البحث في حملاتي والخدمات...' : 'Search my campaigns and services...' ?>"
                aria-label="<?= $isRtl ? 'البحث في حملاتي والخدمات' : 'Search my campaigns and services' ?>"
                autocomplete="off"
            >
        </form>
    </div>

    <!-- Right Cluster: Season Badge, Controls & Alerts (Zero Profile Photo/Name in Header) -->
    <div class="header-right-cluster">
        <!-- Hajj Season Pill -->
        <div class="hajj-season-pill" title="<?= $isRtl ? 'الموسم التشغيلي المعتمد' : 'Operational Hajj Season' ?>">
            <?= icon('kaaba', 'icon-xs') ?>
            <span><?= $isRtl ? 'موسم حج ' . e($season) . 'م' : 'Hajj Season ' . e($season) ?></span>
        </div>

        <!-- Language Switcher -->
        <a href="<?= base_url('website/switch_lang.php?lang=' . $otherLang . '&redirect=' . urlencode($currentUri)) ?>" class="header-action-btn" title="<?= $isRtl ? 'Switch to English' : 'التحويل إلى العربية' ?>" aria-label="<?= $isRtl ? 'Switch to English' : 'التحويل إلى العربية' ?>">
            <?= icon('globe', 'icon-sm') ?>
        </a>

        <!-- Light / Dark Mode Toggle -->
        <button type="button" id="theme-toggle-btn" class="header-action-btn" title="<?= $isRtl ? 'تفعيل الوضع الداكن' : 'Switch to Dark Mode' ?>" aria-label="<?= $isRtl ? 'تبديل المظهر' : 'Toggle Theme' ?>">
            <span class="theme-icon-light"><?= icon('sun', 'icon-sm') ?></span>
            <span class="theme-icon-dark"><?= icon('moon', 'icon-sm') ?></span>
        </button>

        <!-- Operational Alerts Notifications Dropdown Trigger & Panel -->
        <div class="header-notifications-wrapper">
            <button 
                type="button" 
                class="header-action-btn" 
                id="admin-notifications-toggle" 
                title="<?= $isRtl ? 'الإشعارات' : 'Notifications' ?>" 
                aria-label="<?= $isRtl ? 'الإشعارات' : 'Notifications' ?>"
                aria-haspopup="menu"
                aria-expanded="false"
                aria-controls="admin-notifications-dropdown"
            >
                <?= icon('bell', 'icon-sm') ?>
                <?php if ($alertCount > 0): ?>
                    <span class="header-badge-count" aria-label="<?= $isRtl ? $alertCount . ' إشعارات نشطة' : $alertCount . ' active notifications' ?>">
                        <?= $alertCount > 99 ? '99+' : $alertCount ?>
                    </span>
                <?php endif; ?>
            </button>

            <!-- Notifications Dropdown Menu -->
            <div class="header-notifications-dropdown" id="admin-notifications-dropdown" role="menu" aria-hidden="true" aria-labelledby="admin-notifications-toggle">
                <!-- Dropdown Header -->
                <div class="header-notifications-dropdown-header">
                    <div class="header-notifications-title-wrap">
                        <span class="header-notifications-title"><?= $isRtl ? 'الإشعارات' : 'Notifications' ?></span>
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <?php if ($alertCount > 0): ?>
                                <span class="header-notifications-badge">
                                    <?= $isRtl ? $alertCount . ' غير مقروء' : $alertCount . ' unread' ?>
                                </span>
                                <form action="<?= base_url('website/notifications/mark_all_read.php') ?>" method="POST" style="margin: 0;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="return_url" value="<?= e(current_url()) ?>">
                                    <button type="submit" class="header-notifications-mark-read-btn" title="<?= $isRtl ? 'تحديد الكل كمقروء' : 'Mark all as read' ?>">
                                        <?= $isRtl ? 'تحديد الكل كمقروء' : 'Mark all as read' ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Notifications List / Empty State -->
                <div class="header-notifications-list">
                    <?php if (empty($alertItems)): ?>
                        <div class="header-notifications-empty">
                            <div class="header-notifications-empty-icon">
                                <?= icon('check-circle', 'icon-md') ?>
                            </div>
                            <p class="header-notifications-empty-text">
                                <?= $isRtl ? 'لا توجد إشعارات جديدة' : 'No new notifications' ?>
                            </p>
                            <span class="header-notifications-empty-sub">
                                <?= $isRtl ? 'كافة حملاتك وبيانات المنشأة محدثة حالياً.' : 'All your campaigns and company records are up to date.' ?>
                            </span>
                        </div>
                    <?php else: ?>
                        <?php foreach ($alertItems as $item): ?>
                            <?php 
                                $isUnread = empty($item['read_at']);
                                $itemUrl = base_url('website/notifications/read.php?id=' . (int)$item['id']);
                                $nType = (string)$item['type'];
                                
                                $iconName = match(true) {
                                    str_contains($nType, 'approved') || str_contains($nType, 'publish') => 'check-circle',
                                    str_contains($nType, 'changes') || str_contains($nType, 'rejected') => 'alert-circle',
                                    str_contains($nType, 'review') => 'clock',
                                    str_contains($nType, 'campaign') => 'clipboard',
                                    str_contains($nType, 'company') => 'building',
                                    default => 'bell'
                                };
                                
                                $timeStr = !empty($item['created_at']) ? date('Y-m-d H:i', strtotime($item['created_at'])) : '';
                            ?>
                            <a href="<?= e($itemUrl) ?>" class="header-notification-item <?= $isUnread ? 'is-unread' : '' ?>" role="menuitem">
                                <div class="header-notification-icon">
                                    <?= icon($iconName, 'icon-sm') ?>
                                </div>
                                <div class="header-notification-content">
                                    <div class="header-notification-item-title" style="display: flex; align-items: center; gap: 0.35rem;">
                                        <?php if ($isUnread): ?>
                                            <span style="width: 6px; height: 6px; border-radius: 50%; background: var(--color-primary, #184734); flex-shrink: 0;"></span>
                                        <?php endif; ?>
                                        <span><?= e($item['title']) ?></span>
                                    </div>
                                    <div class="header-notification-item-sub"><?= e(mb_substr($item['message'], 0, 85)) ?><?= mb_strlen($item['message']) > 85 ? '...' : '' ?></div>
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

                <!-- Footer Action to View All Notifications -->
                <div class="header-notifications-dropdown-footer">
                    <a href="<?= base_url('website/representative/notifications/index.php') ?>" class="header-notifications-view-all">
                        <span><?= $isRtl ? 'عرض جميع الإشعارات' : 'View all notifications' ?></span>
                        <?= icon($isRtl ? 'arrow-left' : 'arrow-right', 'icon-xs') ?>
                    </a>
                </div>
            </div>
        </div>

        <!-- Profile Avatar Trigger & Compact Dropdown (Avatar only, no name/role, circular container) -->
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
                        <img src="<?= e($hdrAvatarSrc) ?>" alt="<?= e($user['full_name'] ?? '') ?>">
                    <?php else: ?>
                        <span><?= e($userInitials) ?></span>
                    <?php endif; ?>
                </div>
            </button>

            <!-- Compact Profile Dropdown Menu -->
            <div class="header-profile-dropdown" id="admin-profile-dropdown" role="menu" aria-hidden="true" aria-labelledby="admin-profile-toggle">
                <div class="header-profile-dropdown-menu" style="padding: 0.5rem 0;">
                    <!-- Profile -->
                    <a href="<?= base_url('website/account.php') ?>" class="header-profile-dropdown-item" role="menuitem">
                        <span class="header-profile-dropdown-icon">
                            <?= icon('user', 'icon-sm') ?>
                        </span>
                        <span><?= $isRtl ? 'الملف الشخصي' : 'Profile' ?></span>
                    </a>

                    <div class="header-profile-dropdown-divider" role="separator" style="margin: 0.4rem 0;"></div>

                    <!-- Logout -->
                    <a href="<?= base_url('website/auth/logout.php') ?>" class="header-profile-dropdown-item is-destructive" role="menuitem">
                        <span class="header-profile-dropdown-icon">
                            <?= icon('log-out', 'icon-sm') ?>
                        </span>
                        <span><?= $isRtl ? 'تسجيل الخروج' : 'Logout' ?></span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</header>
