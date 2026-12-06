<?php
declare(strict_types=1);

// Send 503 Service Unavailable header
if (!headers_sent()) {
    http_response_code(503);
    header('Retry-After: 3600');
}

use HajjPlatform\Lang\I18n;

$locale = I18n::getLocale();
$isRtl = I18n::isRtl();
$platformBrandName = get_platform_name($locale);
$platformDescriptor = get_platform_descriptor($locale);
$platformFavicon = get_platform_favicon_url();
$platformLogo = get_platform_logo_url();
$platformIcon = get_platform_icon_url();
$seasonBadge = get_current_hajj_season_badge($locale);
$message = get_maintenance_message($locale);

$pageTitle = ($locale === 'ar' ? 'المنصة قيد الصيانة المجدولة' : 'Platform Under Maintenance') . ' - ' . $platformBrandName;
?>
<!DOCTYPE html>
<html lang="<?= e($locale) ?>" dir="<?= e($isRtl ? 'rtl' : 'ltr') ?>" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="robots" content="noindex, nofollow">
    <?php if (!empty($platformFavicon)): ?>
        <link rel="icon" href="<?= base_url($platformFavicon) ?>">
    <?php endif; ?>

    <!-- Google Fonts: Cairo & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Stylesheets -->
    <link rel="stylesheet" href="<?= base_url('website/css/main.css') ?>">
    <link rel="stylesheet" href="<?= base_url('website/css/' . ($isRtl ? 'rtl.css' : 'ltr.css')) ?>">

    <style>
        .maintenance-wrapper {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1.5rem;
            background: linear-gradient(135deg, #064e3b 0%, #065f46 50%, #047857 100%);
            color: #ffffff;
            position: relative;
            overflow: hidden;
            font-family: <?= $isRtl ? "'Cairo', sans-serif" : "'Inter', sans-serif" ?>;
        }

        .maintenance-bg-pattern {
            position: absolute;
            inset: 0;
            background-image: radial-gradient(rgba(255, 255, 255, 0.08) 1px, transparent 1px);
            background-size: 24px 24px;
            pointer-events: none;
        }

        .maintenance-card {
            position: relative;
            z-index: 10;
            background: rgba(255, 255, 255, 0.98);
            color: #1e293b;
            max-width: 580px;
            width: 100%;
            border-radius: 20px;
            padding: 3rem 2.5rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35);
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        [data-theme="dark"] .maintenance-card {
            background: #0f172a;
            color: #f1f5f9;
            border-color: #334155;
        }

        .maintenance-logo-area {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            margin-bottom: 1.5rem;
        }

        .maintenance-logo-img {
            max-height: 52px;
            width: auto;
        }

        .maintenance-season-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(217, 119, 6, 0.12);
            color: #d97706;
            border: 1px solid rgba(217, 119, 6, 0.3);
            border-radius: 999px;
            padding: 0.35rem 1rem;
            font-size: 0.85rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
        }

        .maintenance-icon-badge {
            width: 68px;
            height: 68px;
            border-radius: 50%;
            background: rgba(16, 185, 129, 0.12);
            color: #059669;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.25rem;
        }

        .maintenance-title {
            font-size: 1.5rem;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 1rem;
            line-height: 1.35;
        }

        [data-theme="dark"] .maintenance-title {
            color: #f8fafc;
        }

        .maintenance-message {
            font-size: 1.05rem;
            color: #475569;
            line-height: 1.7;
            margin-bottom: 2rem;
            padding: 1.25rem;
            background: #f8fafc;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
        }

        [data-theme="dark"] .maintenance-message {
            background: #1e293b;
            color: #cbd5e1;
            border-color: #334155;
        }

        .maintenance-footer-actions {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1.25rem;
            flex-wrap: wrap;
            padding-top: 1.5rem;
            border-top: 1px solid #e2e8f0;
        }

        [data-theme="dark"] .maintenance-footer-actions {
            border-color: #334155;
        }

        .maintenance-link {
            font-size: 0.88rem;
            color: #059669;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.15s ease;
        }

        .maintenance-link:hover {
            color: #047857;
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="maintenance-wrapper">
        <div class="maintenance-bg-pattern"></div>
        <div class="maintenance-card">
            <div class="maintenance-logo-area">
                <?php if (!empty($platformLogo)): ?>
                    <img src="<?= base_url($platformLogo) ?>" alt="<?= e($platformBrandName) ?>" class="maintenance-logo-img">
                <?php else: ?>
                    <span style="font-size: 1.4rem; font-weight: 800; color: #047857;"><?= e($platformBrandName) ?></span>
                <?php endif; ?>
            </div>

            <div>
                <span class="maintenance-season-badge">
                    <?= e($seasonBadge) ?>
                </span>
            </div>

            <div class="maintenance-icon-badge">
                <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
            </div>

            <h1 class="maintenance-title">
                <?= $isRtl ? 'المنصة قيد أعمال الصيانة والتحديث' : 'Platform Under Scheduled Maintenance' ?>
            </h1>

            <div class="maintenance-message">
                <?= nl2br(e($message)) ?>
            </div>

            <div class="maintenance-footer-actions">
                <a href="<?= base_url('website/switch_lang.php?lang=' . ($locale === 'ar' ? 'en' : 'ar')) ?>" class="maintenance-link">
                    <?= $locale === 'ar' ? 'English Version' : 'النسخة العربية' ?>
                </a>
                <span style="color: #cbd5e1;">•</span>
                <a href="<?= base_url('website/auth/login.php') ?>" class="maintenance-link">
                    <?= $isRtl ? 'دخول المشرفين' : 'Admin Login' ?>
                </a>
            </div>
        </div>
    </div>
</body>
</html>
