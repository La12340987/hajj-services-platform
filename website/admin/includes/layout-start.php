<?php
declare(strict_types=1);

/**
 * Reusable Admin Layout Start Component
 * Initializes Admin security guard, HTML head, fonts, admin CSS, and shell scaffolding.
 */

require_once dirname(__DIR__) . '/bootstrap.php';

$siteTitle = $siteTitle ?? ($isRtl ? 'لوحة تحكم حجك | الإدارة العامة' : 'Hajjk Admin Dashboard');
?>
<!DOCTYPE html>
<html lang="<?= e($currentLang) ?>" dir="<?= $isRtl ? 'rtl' : 'ltr' ?>" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($siteTitle) ?></title>
    <?php $adminFavicon = get_platform_favicon_url(); ?>
    <?php if (!empty($adminFavicon)): ?>
        <link rel="icon" href="<?= base_url($adminFavicon) ?>">
    <?php endif; ?>

    <!-- Google Fonts: Cairo (Arabic) & Inter (English) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Design System & Admin Stylesheet -->
    <link rel="stylesheet" href="<?= base_url('website/css/main.css?v=' . filemtime(dirname(__DIR__, 2) . '/css/main.css')) ?>">
    <link rel="stylesheet" href="<?= base_url('website/css/admin.css?v=' . filemtime(dirname(__DIR__, 2) . '/css/admin.css')) ?>">

    <!-- Inline Theme Preference Applicator (Prevents Flash of Light Mode) -->
    <script>
    (function() {
        try {
            var savedTheme = localStorage.getItem('hajj_theme_preference');
            if (savedTheme === 'dark' || (!savedTheme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.setAttribute('data-theme', 'dark');
            } else {
                document.documentElement.setAttribute('data-theme', 'light');
            }
        } catch (e) {}
    })();
    </script>
</head>
<body class="admin-body">
    <div class="admin-wrapper">
        <!-- Reusable Admin Sidebar -->
        <?php require __DIR__ . '/sidebar.php'; ?>

        <!-- Main Wrapper -->
        <div class="admin-main-wrap">
            <!-- Reusable Top Header -->
            <?php require __DIR__ . '/header.php'; ?>
