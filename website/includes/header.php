<?php
declare(strict_types=1);

require_once __DIR__ . '/icons.php';
require_once __DIR__ . '/empty_state.php';
require_once __DIR__ . '/trust_badge.php';
require_once __DIR__ . '/campaign_card.php';

use HajjPlatform\Lang\I18n;

$locale = I18n::getLocale();
$isRtl = I18n::isRtl();
$currentSeason = get_current_hajj_season();
$platformBrandName = get_platform_name($locale);
$platformDescriptor = get_platform_descriptor($locale);
$platformFavicon = get_platform_favicon_url();
$platformLogo = get_platform_logo_url();
$platformIcon = get_platform_icon_url();
$pageTitle = isset($pageTitle) ? "{$pageTitle} - " . $platformBrandName : $platformBrandName . ' - ' . $platformDescriptor;

// Centralized Maintenance Mode Enforcement (Admin routes & Admins bypass)
if (function_exists('is_maintenance_mode_enabled') && is_maintenance_mode_enabled()) {
    $isAdmin = (function_exists('has_role') && has_role('admin')) || (function_exists('auth_role') && auth_role() === 'admin');
    if (!$isAdmin) {
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $uri = str_replace('\\', '/', $_SERVER['REQUEST_URI'] ?? '');
        $isExempt = str_contains($script, 'login.php') || str_contains($uri, 'login.php') ||
                    str_contains($script, 'logout.php') || str_contains($uri, 'logout.php') ||
                    str_contains($script, 'lang.php') || str_contains($uri, 'lang.php') ||
                    str_contains($script, 'switch_lang.php') || str_contains($uri, 'switch_lang.php') ||
                    str_contains($script, '/admin/') || str_contains($uri, '/admin/');
        if (!$isExempt) {
            require __DIR__ . '/../maintenance.php';
            exit;
        }
    }
}

// Check authentication state
// Language Selection Guard (Rule #21: Strict exemptions, no loop)
if (function_exists('shouldRequireLanguageSelection') && shouldRequireLanguageSelection()) {
    $targetUrl = current_url();
    redirect(base_url('website/lang.php?redirect=' . urlencode($targetUrl)));
}

$currentUser = auth();
$authRole = auth_role();

// Pilgrim Account & Notifications state resolution
$isPilgrim = ($currentUser && $authRole !== 'admin' && $authRole !== 'campaign_representative');
$pilgrimFavCount = 0;
$pilgrimNotifCount = 0;
$pilgrimNotifItems = [];

if ($isPilgrim) {
    try {
        require_once dirname(__DIR__, 2) . '/backend/repositories/FavoriteRepository.php';
        require_once dirname(__DIR__, 2) . '/backend/repositories/NotificationRepository.php';
        
        $favRepo = new \HajjPlatform\Repositories\FavoriteRepository();
        $notifRepo = new \HajjPlatform\Repositories\NotificationRepository();
        
        $pilgrimFavCount = $favRepo->getFavoriteCount((int)$currentUser['id']);
        $pilgrimNotifCount = $notifRepo->getUnreadCount((int)$currentUser['id']);
        $pilgrimNotifItems = $notifRepo->getLatest((int)$currentUser['id'], 6);
    } catch (\Throwable $e) {
        error_log('Header Pilgrim state error: ' . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="<?= e($locale) ?>" dir="<?= e($isRtl ? 'rtl' : 'ltr') ?>" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($platformDescriptor) ?>">
    <?php if (!empty($platformFavicon)): ?>
        <link rel="icon" href="<?= base_url($platformFavicon) ?>">
    <?php endif; ?>

    <!-- Google Fonts: Cairo (Arabic) & Inter (English) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Stylesheets: Native Design System -->
    <link rel="stylesheet" href="<?= base_url('website/css/main.css?v=' . filemtime(dirname(__DIR__) . '/css/main.css')) ?>">
    <link rel="stylesheet" href="<?= base_url('website/css/' . ($isRtl ? 'rtl.css' : 'ltr.css') . '?v=' . filemtime(dirname(__DIR__) . '/css/' . ($isRtl ? 'rtl.css' : 'ltr.css'))) ?>">

    <!-- Synchronous Theme Script to prevent flash of wrong theme -->
    <script>
        (function() {
            var saved = localStorage.getItem('hajjk_theme') || localStorage.getItem('hajj_theme_preference') || 'light';
            document.documentElement.setAttribute('data-theme', saved);
            window.HajjkConfig = window.HajjkConfig || {};
            window.HajjkConfig.baseUrl = <?= json_encode(base_url()) ?>;
            window.HajjkConfig.compareUrl = <?= json_encode(base_url('website/compare/index.php')) ?>;
        })();
    </script>
    <!-- Scripts -->
    <script src="<?= base_url('website/js/theme.js') ?>" defer></script>
</head>
<body<?= !empty($bodyClass) ? ' class="' . e($bodyClass) . '"' : '' ?>>


    <!-- Main Navigation Header -->
    <header class="main-header">
        <div class="container header-inner">
            <!-- Brand Logo Unit (Brand mark + Wordmark only) -->
            <a href="<?= base_url('website/index.php') ?>" class="brand-logo" aria-label="<?= e($platformBrandName) ?>">
                <?php if (!empty($platformLogo)): ?>
                    <img src="<?= base_url($platformLogo) ?>" alt="<?= e($platformBrandName) ?>" style="max-height: 42px; width: auto; object-fit: contain;">
                <?php else: ?>
                    <span class="brand-icon-box">
                        <?php if (!empty($platformIcon)): ?>
                            <img src="<?= base_url($platformIcon) ?>" alt="" style="width: 26px; height: 26px; object-fit: contain;">
                        <?php else: ?>
                            <?= icon('kaaba', 'icon-md') ?>
                        <?php endif; ?>
                    </span>
                    <span class="brand-text">
                        <span class="brand-title"><?= e($platformBrandName) ?></span>
                    </span>
                <?php endif; ?>
            </a>

            <!-- Desktop Navigation Links (Exact: الرئيسية، الحملات، السكن، النقل، الوجبات، المقارنة) -->
            <nav class="nav-links" aria-label="<?= e(__('nav.main')) ?>">
                <?php
                    $reqUri = $_SERVER['REQUEST_URI'] ?? '';
                    $isHomeActive = (str_ends_with($reqUri, 'website/') || str_ends_with($reqUri, 'website/index.php') || str_ends_with($reqUri, 'hajj-services-platform/') || $reqUri === '/' || $reqUri === '');
                ?>
                <a href="<?= base_url('website/index.php') ?>" class="nav-link <?= $isHomeActive ? 'active' : '' ?>">
                    <span><?= e(__('nav.home')) ?></span>
                </a>
                <a href="<?= base_url('website/campaigns/index.php') ?>" class="nav-link <?= str_contains($reqUri, '/campaigns/') ? 'active' : '' ?>">
                    <span><?= e(__('nav.campaigns')) ?></span>
                </a>
                <a href="<?= base_url('website/accommodation/index.php') ?>" class="nav-link <?= str_contains($reqUri, '/accommodation/') ? 'active' : '' ?>">
                    <span><?= e(__('nav.accommodation')) ?></span>
                </a>
                <a href="<?= base_url('website/transportation/index.php') ?>" class="nav-link <?= str_contains($reqUri, '/transportation/') ? 'active' : '' ?>">
                    <span><?= e(__('nav.transportation')) ?></span>
                </a>
                <a href="<?= base_url('website/meals/index.php') ?>" class="nav-link <?= str_contains($reqUri, '/meals/') ? 'active' : '' ?>">
                    <span><?= e(__('nav.meals')) ?></span>
                </a>
                <a href="<?= base_url('website/services/index.php') ?>" class="nav-link <?= str_contains($reqUri, '/services/') ? 'active' : '' ?>">
                    <span><?= e(__('public_services.nav_label')) ?></span>
                </a>
                <a href="<?= base_url('website/compare/index.php') ?>" class="nav-link <?= str_contains($reqUri, '/compare/') ? 'active' : '' ?>">
                    <span><?= e(__('nav.compare')) ?></span>
                </a>
                <a href="<?= base_url('website/guide/index.php') ?>" class="nav-link <?= str_contains($reqUri, '/guide/') ? 'active' : '' ?>">
                    <span><?= e(__('nav.guide') ?: ($locale === 'ar' ? 'دليل الحج' : 'Hajj Guide')) ?></span>
                </a>
            </nav>

            <!-- Utility Controls: Dark/Light Mode, Language Change, Auth State (Hidden on Mobile) -->
            <div class="nav-actions">
                <?php
                    $otherLang = $locale === 'ar' ? 'en' : 'ar';
                    $currentFullUri = $_SERVER['REQUEST_URI'] ?? '/website/index.php';
                    $directSwitchUrl = base_url('website/switch_lang.php?lang=' . $otherLang . '&redirect=' . urlencode($currentFullUri));
                    $dashboardUrl = null;
                    $dashboardTitle = '';
                    $dashboardIcon = 'sliders';
                    if ($currentUser) {
                        if ($authRole === 'admin') {
                            $dashboardUrl = base_url('website/admin/index.php');
                            $dashboardTitle = $locale === 'ar' ? 'لوحة الإدارة' : 'Admin Dashboard';
                            $dashboardIcon = 'sliders';
                        } elseif ($authRole === 'campaign_representative') {
                            $dashboardUrl = base_url('website/representative/index.php');
                            $dashboardTitle = $locale === 'ar' ? 'بوابة ممثل الحملة' : 'Representative Portal';
                            $dashboardIcon = 'sliders';
                        } else {
                            $dashboardUrl = base_url('website/account/index.php');
                            $dashboardTitle = $locale === 'ar' ? 'حسابي' : 'My Account';
                            $dashboardIcon = 'user';
                        }
                    }
                ?>

                <?php if ($currentUser && $isPilgrim): ?>
                    <!-- Authenticated Pilgrim Controls -->
                    <div class="header-pilgrim-controls" role="group" aria-label="<?= $locale === 'ar' ? 'إجراءات المستخدم' : 'User Controls' ?>">
                        <!-- Theme Toggle Button (Utility) -->
                        <button type="button" class="theme-toggle-btn header-utility-item" id="theme-toggle-btn" aria-label="<?= e(__('theme.toggle')) ?>" title="<?= e(__('theme.toggle')) ?>">
                            <span class="theme-icon-light"><?= icon('sun', 'icon-sm') ?></span>
                            <span class="theme-icon-dark"><?= icon('moon', 'icon-sm') ?></span>
                        </button>

                        <!-- Direct Language Change Icon Chip (Utility) -->
                        <a href="<?= e($directSwitchUrl) ?>" class="lang-chip header-utility-item" id="header-lang-chip" aria-label="<?= $locale === 'ar' ? 'Switch to English' : 'التبديل إلى العربية' ?>" title="<?= $locale === 'ar' ? 'Switch to English' : 'التبديل إلى العربية' ?>">
                            <?= icon('globe', 'icon-sm') ?>
                        </a>

                        <!-- Favorites Icon with Count Badge (Always visible authenticated control) -->
                        <div class="header-action-icon-wrap" style="position: relative;">
                            <a href="<?= base_url('website/favorites/index.php') ?>" 
                               class="header-action-btn <?= str_contains($reqUri, '/favorites/') ? 'active' : '' ?>" 
                               title="<?= $locale === 'ar' ? 'حملاتي المفضلة' : 'My Saved Campaigns' ?>" 
                               aria-label="<?= $locale === 'ar' ? 'المفضلة' : 'Favorites' ?>">
                                <?= icon('heart', 'icon-sm') ?>
                                <?php if ($pilgrimFavCount > 0): ?>
                                    <span class="header-badge-count" id="header-fav-badge"><?= $pilgrimFavCount > 99 ? '99+' : $pilgrimFavCount ?></span>
                                <?php endif; ?>
                            </a>
                        </div>

                        <!-- Notifications Bell Dropdown (Always visible authenticated control) -->
                        <div class="header-action-icon-wrap" style="position: relative;">
                            <button type="button" 
                                    class="header-action-btn" 
                                    id="public-notifications-toggle" 
                                    title="<?= $locale === 'ar' ? 'الإشعارات' : 'Notifications' ?>" 
                                    aria-label="<?= $locale === 'ar' ? 'الإشعارات' : 'Notifications' ?>"
                                    aria-haspopup="true"
                                    aria-expanded="false">
                                <?= icon('bell', 'icon-sm') ?>
                                <?php if ($pilgrimNotifCount > 0): ?>
                                    <span class="header-badge-count" id="header-notif-badge"><?= $pilgrimNotifCount > 99 ? '99+' : $pilgrimNotifCount ?></span>
                                <?php endif; ?>
                            </button>

                            <div class="header-dropdown-menu" id="public-notifications-dropdown" role="menu" aria-labelledby="public-notifications-toggle" style="display: none; position: absolute; top: calc(100% + 8px); inset-inline-end: 0; min-width: 280px; max-width: min(340px, 92vw); background: var(--bg-surface, #ffffff); border: 1px solid var(--border-color, #e6dece); border-radius: var(--radius-md, 10px); box-shadow: 0 10px 28px rgba(15, 49, 36, 0.12); z-index: 1050; overflow: hidden;">
                                <div class="header-dropdown-header" style="padding: 0.75rem 1rem; border-bottom: 1px solid var(--border-color, #e6dece); display: flex; justify-content: space-between; align-items: center; background: var(--surface-bg, #f6f0e4);">
                                    <div style="font-weight: 700; font-size: 0.9rem; color: var(--text-main, #14231e);">
                                        <?= $locale === 'ar' ? 'الإشعارات' : 'Notifications' ?>
                                        <?php if ($pilgrimNotifCount > 0): ?>
                                            <span style="font-size: 0.72rem; padding: 0.1rem 0.45rem; border-radius: 999px; background: rgba(220, 38, 38, 0.12); color: #dc2626; margin-inline-start: 0.25rem;">
                                                <?= $pilgrimNotifCount ?> <?= $locale === 'ar' ? 'جديد' : 'new' ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($pilgrimNotifCount > 0): ?>
                                        <form action="<?= base_url('website/notifications/mark_all_read.php') ?>" method="POST" style="margin: 0;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="return_url" value="<?= e(current_url()) ?>">
                                            <button type="submit" style="background: none; border: none; font-size: 0.76rem; color: var(--color-primary); cursor: pointer; text-decoration: underline; padding: 0;">
                                                <?= $locale === 'ar' ? 'تحديد الكل كمقروء' : 'Mark all read' ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>

                                <div style="max-height: 280px; overflow-y: auto;">
                                    <?php if (empty($pilgrimNotifItems)): ?>
                                        <div class="header-notifications-empty" style="padding: 2rem 1rem; text-align: center; color: var(--text-muted, #5e726a); font-size: 0.86rem;">
                                            <?= icon('check-circle', 'icon-md') ?>
                                            <p style="margin: 0.5rem 0 0; color: var(--text-muted, #5e726a);"><?= $locale === 'ar' ? 'لا توجد إشعارات جديدة' : 'No new notifications' ?></p>
                                        </div>
                                    <?php else: ?>
                                        <?php foreach ($pilgrimNotifItems as $pNotif): ?>
                                            <?php 
                                                $isItemUnread = empty($pNotif['read_at']);
                                                $readLink = base_url('website/notifications/read.php?id=' . (int)$pNotif['id']);
                                            ?>
                                            <a href="<?= e($readLink) ?>" class="header-dropdown-item" style="border-bottom: 1px solid var(--border-color, #e6dece); padding: 0.65rem 1rem; <?= $isItemUnread ? 'background: rgba(24, 71, 52, 0.04);' : '' ?>">
                                                <div style="flex: 1; min-width: 0;">
                                                    <div style="display: flex; align-items: center; gap: 0.35rem; font-size: 0.85rem; font-weight: <?= $isItemUnread ? '700' : '500' ?>; color: var(--text-main, #14231e);">
                                                        <?php if ($isItemUnread): ?>
                                                            <span style="width: 6px; height: 6px; border-radius: 50%; background: var(--color-primary); flex-shrink: 0;"></span>
                                                        <?php endif; ?>
                                                        <span style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?= e($pNotif['title']) ?></span>
                                                    </div>
                                                    <div style="font-size: 0.78rem; color: var(--text-muted, #5e726a); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 0.15rem;">
                                                        <?= e($pNotif['message']) ?>
                                                    </div>
                                                </div>
                                            </a>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>

                                <div class="header-notifications-footer" style="padding: 0.55rem 0.75rem; text-align: center; border-top: 1px solid var(--border-color, #e6dece); background: var(--surface-bg, #f6f0e4);">
                                    <a href="<?= base_url('website/notifications/index.php') ?>" style="font-size: 0.82rem; font-weight: 600; color: var(--color-primary); text-decoration: none; display: flex; align-items: center; justify-content: center; gap: 0.35rem;">
                                        <span><?= $locale === 'ar' ? 'عرض جميع الإشعارات' : 'View all notifications' ?></span>
                                        <?= icon($isRtl ? 'arrow-left' : 'arrow-right', 'icon-xs') ?>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- User Trigger & Dropdown (Avatar Only) -->
                        <div class="header-action-icon-wrap" style="position: relative;">
                            <button type="button" 
                                    class="header-account-btn" 
                                    id="public-account-toggle" 
                                    aria-haspopup="true" 
                                    aria-expanded="false" 
                                    title="<?= e($currentUser['full_name']) ?>"
                                    aria-label="<?= $locale === 'ar' ? 'حسابي - ' . e($currentUser['full_name']) : 'My Account - ' . e($currentUser['full_name']) ?>">
                                <div class="header-account-avatar">
                                    <?php if (!empty($currentUser['avatar_url'])): ?>
                                        <img src="<?= e((str_starts_with($currentUser['avatar_url'], 'http') || str_starts_with($currentUser['avatar_url'], '/')) ? $currentUser['avatar_url'] : base_url($currentUser['avatar_url'])) ?>" alt="<?= e($currentUser['full_name']) ?>">
                                    <?php else: ?>
                                        <span><?= e(mb_substr((string)$currentUser['full_name'], 0, 1, 'UTF-8')) ?></span>
                                    <?php endif; ?>
                                </div>
                            </button>

                            <div class="header-dropdown-menu" id="public-account-dropdown" role="menu" aria-labelledby="public-account-toggle" style="display: none; position: absolute; top: calc(100% + 8px); inset-inline-end: 0; min-width: 240px; max-width: min(280px, 90vw); background: var(--bg-surface, #ffffff); border: 1px solid var(--border-color, #e6dece); border-radius: var(--radius-md, 10px); box-shadow: 0 10px 28px rgba(15, 49, 36, 0.12); z-index: 1050; overflow: hidden;">
                                <div class="header-dropdown-user-info">
                                    <div class="header-dropdown-user-name">
                                        <span><?= e($currentUser['full_name']) ?></span>
                                        <span class="header-dropdown-user-role"><?= $locale === 'ar' ? 'حاج' : 'Pilgrim' ?></span>
                                    </div>
                                    <div class="header-dropdown-user-email">
                                        <?= e($currentUser['email']) ?>
                                    </div>
                                </div>

                                <a href="<?= base_url('website/account/index.php') ?>" class="header-dropdown-item" role="menuitem">
                                    <?= icon('user', 'icon-sm') ?>
                                    <span><?= $locale === 'ar' ? 'حسابي' : 'My Account' ?></span>
                                </a>
                                <a href="<?= base_url('website/favorites/index.php') ?>" class="header-dropdown-item" role="menuitem">
                                    <?= icon('heart', 'icon-sm') ?>
                                    <span><?= $locale === 'ar' ? 'حملاتي المفضلة' : 'Saved Campaigns' ?></span>
                                    <?php if ($pilgrimFavCount > 0): ?>
                                        <span style="font-size: 0.72rem; padding: 0.1rem 0.45rem; border-radius: 999px; background: rgba(220, 38, 38, 0.1); color: #dc2626; margin-inline-start: auto; font-weight: 700;">
                                            <?= $pilgrimFavCount ?>
                                        </span>
                                    <?php endif; ?>
                                </a>
                                <a href="<?= base_url('website/notifications/index.php') ?>" class="header-dropdown-item" role="menuitem">
                                    <?= icon('bell', 'icon-sm') ?>
                                    <span><?= $locale === 'ar' ? 'مركز الإشعارات' : 'Notifications' ?></span>
                                    <?php if ($pilgrimNotifCount > 0): ?>
                                        <span style="font-size: 0.72rem; padding: 0.1rem 0.45rem; border-radius: 999px; background: rgba(24, 71, 52, 0.12); color: var(--color-primary); margin-inline-start: auto; font-weight: 700;">
                                            <?= $pilgrimNotifCount ?>
                                        </span>
                                    <?php endif; ?>
                                </a>
                                <a href="<?= base_url('website/account/settings.php') ?>" class="header-dropdown-item" role="menuitem">
                                    <?= icon('sliders', 'icon-sm') ?>
                                    <span><?= $locale === 'ar' ? 'إعدادات الحساب' : 'Account Settings' ?></span>
                                </a>

                                <div class="header-dropdown-divider"></div>

                                <a href="<?= base_url('website/auth/logout.php') ?>" class="header-dropdown-item is-logout" role="menuitem">
                                    <?= icon('log-out', 'icon-sm') ?>
                                    <span><?= $locale === 'ar' ? 'تسجيل الخروج' : 'Sign Out' ?></span>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php elseif ($currentUser): ?>
                    <!-- Authenticated Compact Icon-Only Controls Group: [ Logout ] [ Theme ] [ Language ] [ Dashboard ] -->
                    <div class="header-auth-controls-group" role="group" aria-label="<?= $locale === 'ar' ? 'إجراءات المستخدم والنظام' : 'User and System Actions' ?>">
                        <!-- Logout Control (Far-Left) -->
                        <a href="<?= base_url('website/auth/logout.php') ?>" class="header-action-btn is-logout header-utility-item" title="<?= $locale === 'ar' ? 'تسجيل الخروج' : 'Sign Out' ?>" aria-label="<?= $locale === 'ar' ? 'تسجيل الخروج' : 'Sign Out' ?>">
                            <?= icon('log-out', 'icon-sm') ?>
                        </a>

                        <!-- Theme Toggle Button -->
                        <button type="button" class="theme-toggle-btn header-utility-item" id="theme-toggle-btn" aria-label="<?= e(__('theme.toggle')) ?>" title="<?= e(__('theme.toggle')) ?>">
                            <span class="theme-icon-light"><?= icon('sun', 'icon-sm') ?></span>
                            <span class="theme-icon-dark"><?= icon('moon', 'icon-sm') ?></span>
                        </button>

                        <!-- Direct Language Change Icon Chip -->
                        <a href="<?= e($directSwitchUrl) ?>" class="lang-chip header-utility-item" id="header-lang-chip" aria-label="<?= $locale === 'ar' ? 'Switch to English' : 'التبديل إلى العربية' ?>" title="<?= $locale === 'ar' ? 'Switch to English' : 'التبديل إلى العربية' ?>">
                            <?= icon('globe', 'icon-sm') ?>
                        </a>

                        <!-- Role-Aware Dashboard Control -->
                        <?php if ($dashboardUrl): ?>
                            <a href="<?= e($dashboardUrl) ?>" class="header-action-btn header-utility-item" title="<?= e($dashboardTitle) ?>" aria-label="<?= $locale === 'ar' ? 'لوحة التحكم' : 'Dashboard' ?>">
                                <?= icon($dashboardIcon, 'icon-sm') ?>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <!-- Guest Controls: Theme, Language, Login Button (Preserved) -->
                    <button type="button" class="theme-toggle-btn header-utility-item" id="theme-toggle-btn" aria-label="<?= e(__('theme.toggle')) ?>">
                        <span class="theme-icon-light"><?= icon('sun', 'icon-sm') ?></span>
                        <span class="theme-icon-dark"><?= icon('moon', 'icon-sm') ?></span>
                    </button>

                    <!-- Direct Language Change Icon Chip (Task 2) -->
                    <a href="<?= e($directSwitchUrl) ?>" class="lang-chip header-utility-item" id="header-lang-chip" aria-label="<?= $locale === 'ar' ? 'Switch to English' : 'التبديل إلى العربية' ?>" title="<?= $locale === 'ar' ? 'Switch to English' : 'التبديل إلى العربية' ?>">
                        <?= icon('globe', 'icon-sm') ?>
                    </a>

                    <a href="<?= base_url('website/auth/login.php') ?>" class="btn btn-sm btn-login-header header-utility-item <?= str_contains($reqUri, '/auth/login.php') ? 'active' : '' ?>">
                        <?= icon('shield-check', 'icon-xs') ?>
                        <span><?= e(__('nav.login')) ?></span>
                    </a>
                <?php endif; ?>

                <!-- Mobile Hamburger Navigation Toggle (Visible on Tablet/Mobile) -->
                <button type="button" class="mobile-toggle" id="mobile-menu-toggle" aria-label="<?= $locale === 'ar' ? 'القائمة' : 'Menu' ?>" aria-expanded="false" aria-controls="mobile-drawer">
                    <?= icon('menu', 'icon-md') ?>
                </button>
            </div>
        </div>
    </header>

    <!-- Mobile Navigation Drawer (Responsive Web Navigation) -->
    <div id="mobile-drawer" class="mobile-drawer-overlay" style="display: none;" role="dialog" aria-modal="true" aria-label="<?= $locale === 'ar' ? 'قائمة الموقع' : 'Navigation Menu' ?>">
        <div class="mobile-drawer-content">
            <div class="mobile-drawer-header">
                <div class="mobile-drawer-brand">
                    <span class="brand-icon-box" style="width: 34px; height: 34px;">
                        <?= icon('kaaba', 'icon-sm') ?>
                    </span>
                    <span style="font-weight: 800; font-size: 1.15rem; color: var(--color-primary);"><?= e(__('brand.name')) ?></span>
                </div>
                <button type="button" id="close-drawer-btn" class="icon-btn" aria-label="<?= $locale === 'ar' ? 'إغلاق القائمة' : 'Close Menu' ?>">
                    <?= icon('close', 'icon-sm') ?>
                </button>
            </div>
            <nav class="mobile-drawer-nav" aria-label="<?= $locale === 'ar' ? 'روابط التصفح' : 'Site links' ?>">
                <ul class="mobile-drawer-links">
                    <li>
                        <a href="<?= base_url('website/index.php') ?>" class="<?= $isHomeActive ? 'active' : '' ?>">
                            <?= icon('home', 'icon-sm') ?>
                            <span><?= e(__('nav.home')) ?></span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= base_url('website/campaigns/index.php') ?>" class="<?= str_contains($reqUri, '/campaigns/') ? 'active' : '' ?>">
                            <?= icon('campaigns', 'icon-sm') ?>
                            <span><?= e(__('nav.campaigns')) ?></span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= base_url('website/accommodation/index.php') ?>" class="<?= str_contains($reqUri, '/accommodation/') ? 'active' : '' ?>">
                            <?= icon('building', 'icon-sm') ?>
                            <span><?= e(__('nav.accommodation')) ?></span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= base_url('website/transportation/index.php') ?>" class="<?= str_contains($reqUri, '/transportation/') ? 'active' : '' ?>">
                            <?= icon('bus', 'icon-sm') ?>
                            <span><?= e(__('nav.transportation')) ?></span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= base_url('website/meals/index.php') ?>" class="<?= str_contains($reqUri, '/meals/') ? 'active' : '' ?>">
                            <?= icon('utensils', 'icon-sm') ?>
                            <span><?= e(__('nav.meals')) ?></span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= base_url('website/services/index.php') ?>" class="<?= str_contains($reqUri, '/services/') ? 'active' : '' ?>">
                            <?= icon('sparkles', 'icon-sm') ?>
                            <span><?= e(__('public_services.nav_label')) ?></span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= base_url('website/compare/index.php') ?>" class="<?= str_contains($reqUri, '/compare/') ? 'active' : '' ?>">
                            <?= icon('scale', 'icon-sm') ?>
                            <span><?= e(__('nav.compare')) ?></span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= base_url('website/guide/index.php') ?>" class="<?= str_contains($reqUri, '/guide/') ? 'active' : '' ?>">
                            <?= icon('book-open', 'icon-sm') ?>
                            <span><?= e(__('nav.guide') ?: ($locale === 'ar' ? 'دليل الحج' : 'Hajj Guide')) ?></span>
                        </a>
                    </li>
                </ul>

                <!-- Utility / Account Section inside Mobile Drawer -->
                <div class="mobile-drawer-utilities">
                    <?php if ($currentUser && $isPilgrim): ?>
                        <!-- Pilgrim Mobile Drawer Account Section -->
                        <div style="padding: 0.85rem 1rem; border-radius: var(--radius-md); background: rgba(24, 71, 52, 0.04); border: 1px solid var(--color-border); margin-bottom: 1rem;">
                            <div style="display: flex; align-items: center; gap: 0.65rem;">
                                <div class="header-account-avatar" style="width: 36px; height: 36px; font-size: 0.95rem;">
                                    <?php if (!empty($currentUser['avatar_url'])): ?>
                                        <img src="<?= e(str_starts_with($currentUser['avatar_url'], 'http') ? $currentUser['avatar_url'] : base_url($currentUser['avatar_url'])) ?>" alt="">
                                    <?php else: ?>
                                        <span><?= e(mb_substr((string)$currentUser['full_name'], 0, 1, 'UTF-8')) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div style="flex: 1; min-width: 0;">
                                    <div style="font-weight: 700; font-size: 0.9rem; color: var(--color-text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                        <?= e($currentUser['full_name']) ?>
                                    </div>
                                    <span class="header-dropdown-user-role"><?= $locale === 'ar' ? 'حاج' : 'Pilgrim' ?></span>
                                </div>
                            </div>
                        </div>

                        <ul class="mobile-drawer-links" style="margin-bottom: 1rem; border-bottom: 1px solid var(--color-border); padding-bottom: 0.75rem;">
                            <li>
                                <a href="<?= base_url('website/account/index.php') ?>" class="<?= str_contains($reqUri, '/account/') ? 'active' : '' ?>">
                                    <?= icon('user', 'icon-sm') ?>
                                    <span><?= $locale === 'ar' ? 'حسابي' : 'My Account' ?></span>
                                </a>
                            </li>
                            <li>
                                <a href="<?= base_url('website/favorites/index.php') ?>" class="<?= str_contains($reqUri, '/favorites/') ? 'active' : '' ?>">
                                    <?= icon('heart', 'icon-sm') ?>
                                    <span><?= $locale === 'ar' ? 'حملاتي المفضلة' : 'Saved Campaigns' ?></span>
                                    <?php if ($pilgrimFavCount > 0): ?>
                                        <span class="badge" style="margin-inline-start: auto; background: rgba(220, 38, 38, 0.12); color: #dc2626; font-size: 0.72rem; font-weight: 700;"><?= $pilgrimFavCount ?></span>
                                    <?php endif; ?>
                                </a>
                            </li>
                            <li>
                                <a href="<?= base_url('website/notifications/index.php') ?>" class="<?= str_contains($reqUri, '/notifications/') ? 'active' : '' ?>">
                                    <?= icon('bell', 'icon-sm') ?>
                                    <span><?= $locale === 'ar' ? 'مركز الإشعارات' : 'Notifications' ?></span>
                                    <?php if ($pilgrimNotifCount > 0): ?>
                                        <span class="badge" style="margin-inline-start: auto; background: rgba(24, 71, 52, 0.12); color: var(--color-primary); font-size: 0.72rem; font-weight: 700;"><?= $pilgrimNotifCount ?></span>
                                    <?php endif; ?>
                                </a>
                            </li>
                            <li>
                                <a href="<?= base_url('website/account/settings.php') ?>" class="<?= str_contains($reqUri, '/settings') ? 'active' : '' ?>">
                                    <?= icon('sliders', 'icon-sm') ?>
                                    <span><?= $locale === 'ar' ? 'إعدادات الحساب' : 'Account Settings' ?></span>
                                </a>
                            </li>
                        </ul>

                        <div class="drawer-auth-icons-row" role="group" aria-label="<?= $locale === 'ar' ? 'إجراءات الحساب' : 'Account Actions' ?>">
                            <a href="<?= base_url('website/auth/logout.php') ?>" class="drawer-toggle-item drawer-icon-btn header-action-btn is-logout" title="<?= $locale === 'ar' ? 'تسجيل الخروج' : 'Sign Out' ?>" aria-label="<?= $locale === 'ar' ? 'تسجيل الخروج' : 'Sign Out' ?>">
                                <?= icon('log-out', 'icon-sm') ?>
                            </a>
                            <button type="button" class="drawer-toggle-item drawer-icon-btn drawer-theme-toggle" id="drawer-theme-toggle-btn" aria-label="<?= e(__('theme.toggle')) ?>" title="<?= e(__('theme.toggle')) ?>">
                                <span class="theme-icon-light"><?= icon('sun', 'icon-sm') ?></span>
                                <span class="theme-icon-dark"><?= icon('moon', 'icon-sm') ?></span>
                            </button>
                            <a href="<?= e($directSwitchUrl) ?>" class="drawer-toggle-item drawer-icon-btn" aria-label="<?= $locale === 'ar' ? 'Switch to English' : 'التحويل إلى العربية' ?>" title="<?= $locale === 'ar' ? 'English' : 'العربية' ?>">
                                <?= icon('globe', 'icon-sm') ?>
                            </a>
                        </div>
                    <?php elseif ($currentUser): ?>
                        <!-- Authenticated Admin / Representative: Four Icons in One Single Row -->
                        <div class="drawer-auth-icons-row" role="group" aria-label="<?= $locale === 'ar' ? 'إجراءات الحساب والنظام' : 'Account and System Actions' ?>">
                            <a href="<?= base_url('website/auth/logout.php') ?>" class="drawer-toggle-item drawer-icon-btn header-action-btn is-logout" title="<?= $locale === 'ar' ? 'تسجيل الخروج' : 'Sign Out' ?>" aria-label="<?= $locale === 'ar' ? 'تسجيل الخروج' : 'Sign Out' ?>">
                                <?= icon('log-out', 'icon-sm') ?>
                            </a>
                            <button type="button" class="drawer-toggle-item drawer-icon-btn drawer-theme-toggle" id="drawer-theme-toggle-btn" aria-label="<?= e(__('theme.toggle')) ?>" title="<?= e(__('theme.toggle')) ?>">
                                <span class="theme-icon-light"><?= icon('sun', 'icon-sm') ?></span>
                                <span class="theme-icon-dark"><?= icon('moon', 'icon-sm') ?></span>
                            </button>
                            <a href="<?= e($directSwitchUrl) ?>" class="drawer-toggle-item drawer-icon-btn" aria-label="<?= $locale === 'ar' ? 'Switch to English' : 'التحويل إلى العربية' ?>" title="<?= $locale === 'ar' ? 'English' : 'العربية' ?>">
                                <?= icon('globe', 'icon-sm') ?>
                            </a>
                            <?php if ($dashboardUrl): ?>
                                <a href="<?= e($dashboardUrl) ?>" class="drawer-toggle-item drawer-icon-btn header-action-btn" title="<?= e($dashboardTitle) ?>" aria-label="<?= $locale === 'ar' ? 'لوحة التحكم' : 'Dashboard' ?>">
                                    <?= icon($dashboardIcon, 'icon-sm') ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <!-- Guest Auth / Account Control (Preserved) -->
                        <div class="drawer-auth-block">
                            <a href="<?= base_url('website/auth/login.php') ?>" class="btn btn-primary btn-drawer-login <?= str_contains($reqUri, '/auth/login.php') ? 'active' : '' ?>">
                                <?= icon('shield-check', 'icon-sm') ?>
                                <span><?= e(__('nav.login')) ?></span>
                            </a>
                        </div>

                        <!-- Direct Language Switch & Theme Toggle Row (Icon-Only) -->
                        <div class="drawer-toggles-row">
                            <a href="<?= e($directSwitchUrl) ?>" class="drawer-toggle-item drawer-icon-btn" aria-label="<?= $locale === 'ar' ? 'Switch to English' : 'التحويل إلى العربية' ?>" title="<?= $locale === 'ar' ? 'English' : 'العربية' ?>">
                                <?= icon('globe', 'icon-sm') ?>
                            </a>
                            <button type="button" class="drawer-toggle-item drawer-icon-btn drawer-theme-toggle" id="drawer-theme-toggle-btn" aria-label="<?= e(__('theme.toggle')) ?>" title="<?= e(__('theme.toggle')) ?>">
                                <span class="theme-icon-light"><?= icon('sun', 'icon-sm') ?></span>
                                <span class="theme-icon-dark"><?= icon('moon', 'icon-sm') ?></span>
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
    </div>

    <main>