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
if (function_exists('is_maintenance_mode_enabled') && is_maintenance_mode_enabled() && !has_role('admin')) {
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $isExempt = str_contains($script, 'login.php') ||
                str_contains($script, 'logout.php') ||
                str_contains($script, 'lang.php') ||
                str_contains($script, 'switch_lang.php') ||
                str_contains($script, '/admin/');
    if (!$isExempt) {
        require __DIR__ . '/../maintenance.php';
        exit;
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
    <link rel="stylesheet" href="<?= base_url('website/css/main.css') ?>">
    <link rel="stylesheet" href="<?= base_url('website/css/' . ($isRtl ? 'rtl.css' : 'ltr.css')) ?>">

    <!-- Synchronous Theme Script to prevent flash of wrong theme -->
    <script>
        (function() {
            var saved = localStorage.getItem('hajjk_theme') || 'light';
            document.documentElement.setAttribute('data-theme', saved);
        })();
    </script>
    <!-- Scripts -->
    <script src="<?= base_url('website/js/theme.js') ?>" defer></script>
</head>
<body>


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
                <a href="<?= base_url('website/compare/index.php') ?>" class="nav-link <?= str_contains($reqUri, '/compare/') ? 'active' : '' ?>">
                    <span><?= e(__('nav.compare')) ?></span>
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
                            $dashboardUrl = base_url('website/account.php');
                            $dashboardTitle = $locale === 'ar' ? 'حسابي' : 'My Account';
                            $dashboardIcon = 'user';
                        }
                    }
                ?>

                <?php if ($currentUser): ?>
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
                        <a href="<?= base_url('website/compare/index.php') ?>" class="<?= str_contains($reqUri, '/compare/') ? 'active' : '' ?>">
                            <?= icon('scale', 'icon-sm') ?>
                            <span><?= e(__('nav.compare')) ?></span>
                        </a>
                    </li>
                </ul>

                <!-- Utility / Account Section inside Mobile Drawer -->
                <div class="mobile-drawer-utilities">
                    <?php if ($currentUser): ?>
                        <!-- Authenticated: Four Icons in One Single Row [ Logout ] [ Theme ] [ Language ] [ Dashboard ] -->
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