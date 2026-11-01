<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Reusable Representative Layout Start Component
 * Initializes HTML head, Google fonts (Cairo & Inter), admin/main CSS, and shell scaffolding.
 */

$locale = $locale ?? \HajjPlatform\Lang\I18n::getLocale();
$isRtl = $isRtl ?? \HajjPlatform\Lang\I18n::isRtl();
$siteTitle = $siteTitle ?? ($isRtl ? 'بوابة ممثل الحملة | لوحة تحكم حجك' : 'Campaign Representative Portal | Hajjk');
?>
<!DOCTYPE html>
<html lang="<?= e($locale) ?>" dir="<?= $isRtl ? 'rtl' : 'ltr' ?>" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($siteTitle) ?></title>
    <?php $platformFavicon = get_platform_favicon_url(); ?>
    <?php if (!empty($platformFavicon)): ?>
        <link rel="icon" href="<?= base_url($platformFavicon) ?>">
    <?php endif; ?>

    <!-- Google Fonts: Cairo (Arabic) & Inter (English) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Design System & Admin Stylesheet (Sibling Portal) -->
    <link rel="stylesheet" href="<?= base_url('website/css/main.css') ?>">
    <link rel="stylesheet" href="<?= base_url('website/css/admin.css') ?>">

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
        <!-- Reusable Representative Sidebar -->
        <?php require __DIR__ . '/sidebar.php'; ?>

        <!-- Main Wrapper -->
        <div class="admin-main-wrap">
            <!-- Reusable Representative Top Header -->
            <?php require __DIR__ . '/header.php'; ?>
