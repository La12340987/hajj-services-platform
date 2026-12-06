<?php
declare(strict_types=1);

/**
 * Hajjk Platform — Dedicated Mobile Application Landing & Download Page
 * Production URL: https://hajjk.online/app/
 *
 * Strictly reuses shared header/footer, centralized localization (ar/en),
 * shared branding settings, canonical URL helpers, and backend/config/mobile_release.php.
 */

require_once dirname(__DIR__, 2) . '/backend/bootstrap.php';
require_once dirname(__DIR__) . '/includes/icons.php';

$pageTitle = __('app_page.page_title');
$bodyClass = 'page-mobile-app';
require_once dirname(__DIR__) . '/includes/header.php';

$release = require dirname(__DIR__, 2) . '/backend/config/mobile_release.php';
$apkAvailable = !empty($release['available']);
$apkUrl = (string)($release['apk_url'] ?? base_url('website/downloads/Hajjk.apk'));
$apkVersion = $release['version'] ?? null;
$apkSize = $release['file_size_formatted'] ?? null;
$apkMinAndroid = $release['min_android'] ?? null;
$canonicalAppUrl = (string)($release['canonical_app_url'] ?? 'https://hajjk.online/app/');

$brandVisualAsset = get_platform_icon_url() ?: get_platform_logo_url();
$qrSvgRel = 'images/app/hajjk_app_qr.svg';
$qrDiskPath = dirname(__DIR__) . '/' . $qrSvgRel;
$qrAssetUrl = asset_url($qrSvgRel) . (is_file($qrDiskPath) ? ('?v=' . filemtime($qrDiskPath)) : '');

$features = [
    ['icon' => 'campaigns',   'title' => __('app_page.feat_discover_title'),      'desc' => __('app_page.feat_discover_desc')],
    ['icon' => 'search',      'title' => __('app_page.feat_search_title'),        'desc' => __('app_page.feat_search_desc')],
    ['icon' => 'scale',       'title' => __('app_page.feat_compare_title'),       'desc' => __('app_page.feat_compare_desc')],
    ['icon' => 'tent',        'title' => __('app_page.feat_accommodation_title'), 'desc' => __('app_page.feat_accommodation_desc')],
    ['icon' => 'bus',         'title' => __('app_page.feat_transport_title'),     'desc' => __('app_page.feat_transport_desc')],
    ['icon' => 'utensils',    'title' => __('app_page.feat_meals_title'),         'desc' => __('app_page.feat_meals_desc')],
    ['icon' => 'sparkles',    'title' => __('app_page.feat_services_title'),      'desc' => __('app_page.feat_services_desc')],
    ['icon' => 'heart',       'title' => __('app_page.feat_favorites_title'),     'desc' => __('app_page.feat_favorites_desc')],
    ['icon' => 'book',        'title' => __('app_page.feat_guide_title'),         'desc' => __('app_page.feat_guide_desc')],
    ['icon' => 'clock',       'title' => __('app_page.feat_seasons_title'),       'desc' => __('app_page.feat_seasons_desc')],
    ['icon' => 'globe',       'title' => __('app_page.feat_i18n_theme_title'),    'desc' => __('app_page.feat_i18n_theme_desc')],
    ['icon' => 'briefcase',   'title' => __('app_page.feat_rep_title'),           'desc' => __('app_page.feat_rep_desc')],
];

$installSteps = [
    ['title' => __('app_page.install_step_1_title'), 'desc' => __('app_page.install_step_1_desc')],
    ['title' => __('app_page.install_step_2_title'), 'desc' => __('app_page.install_step_2_desc')],
    ['title' => __('app_page.install_step_3_title'), 'desc' => __('app_page.install_step_3_desc')],
    ['title' => __('app_page.install_step_4_title'), 'desc' => __('app_page.install_step_4_desc')],
    ['title' => __('app_page.install_step_5_title'), 'desc' => __('app_page.install_step_5_desc')],
];

$appCssPath = dirname(__DIR__) . '/css/app.css';
?>
<link rel="stylesheet" href="<?= base_url('website/css/app.css?v=' . (is_file($appCssPath) ? filemtime($appCssPath) : '1')) ?>">

<div class="app-landing-page">
    <!-- 1. Hero Section -->
    <section class="app-landing-hero" aria-labelledby="app-hero-title">
        <div class="container">
            <div class="app-landing-hero-grid">
                <div>
                    <div class="app-landing-badge">
                        <?= icon('shield-check', 'icon-sm') ?>
                        <span><?= e(__('app_page.hero_badge')) ?></span>
                    </div>

                    <h1 id="app-hero-title" class="app-landing-hero-title">
                        <?= e(__('app_page.hero_title')) ?>
                    </h1>

                    <p class="app-landing-hero-subtitle">
                        <?= e(__('app_page.hero_subtitle')) ?>
                    </p>

                    <p class="app-landing-hero-desc">
                        <?= e(__('app_page.hero_description')) ?>
                    </p>

                    <div class="app-landing-hero-actions">
                        <?php if ($apkAvailable): ?>
                            <a href="<?= e($apkUrl) ?>"
                               download="Hajjk.apk"
                               class="app-landing-btn-download app-landing-btn-gold">
                                <svg class="icon icon-md" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                    <polyline points="7 10 12 15 17 10"></polyline>
                                    <line x1="12" y1="15" x2="12" y2="3"></line>
                                </svg>
                                <span><?= e(__('app_page.download_cta')) ?></span>
                            </a>
                        <?php else: ?>
                            <button type="button"
                                    class="app-landing-btn-download app-landing-btn-disabled"
                                    disabled
                                    aria-disabled="true">
                                <?= icon('clock', 'icon-sm') ?>
                                <span><?= e(__('app_page.download_cta_pending')) ?></span>
                            </button>
                        <?php endif; ?>

                        <a href="#install-guide" class="app-landing-btn-download app-landing-btn-ghost">
                            <?= icon('info', 'icon-sm') ?>
                            <span><?= e(__('app_page.scroll_to_install')) ?></span>
                        </a>
                    </div>

                    <div class="app-landing-info-pill" role="note">
                        <?= icon('info', 'icon-sm') ?>
                        <span><?= e(__('app_page.informational_notice')) ?></span>
                    </div>
                </div>

                <!-- Clean Branding Visual (no fabricated screenshots) -->
                <div class="app-landing-brand-visual">
                    <div class="app-landing-brand-card">
                        <div class="app-landing-app-icon-frame">
                            <?php if (!empty($brandVisualAsset)): ?>
                                <img src="<?= base_url($brandVisualAsset) ?>" alt="<?= e(get_platform_name($locale)) ?>">
                            <?php else: ?>
                                <?= icon('kaaba', 'icon-lg') ?>
                            <?php endif; ?>
                        </div>
                        <div class="app-landing-brand-card-title"><?= e(__('app_page.hero_title')) ?></div>
                        <p class="app-landing-brand-card-tagline"><?= e(__('app_page.brand_card_tagline')) ?></p>
                        <div class="app-landing-brand-pills">
                            <span class="app-landing-brand-pill">
                                <?= icon('check-circle', 'icon-xs') ?>
                                <span><?= e(__('app_page.brand_card_platform')) ?></span>
                            </span>
                            <span class="app-landing-brand-pill">
                                <?= icon('globe', 'icon-xs') ?>
                                <span><?= e(__('app_page.brand_card_bilingual')) ?></span>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. Features Section -->
    <section class="app-landing-section" aria-labelledby="app-features-title">
        <div class="container">
            <div class="app-landing-section-head">
                <span class="app-landing-section-kicker">
                    <?= icon('sparkles', 'icon-xs') ?>
                    <span><?= e(__('app_page.features_badge')) ?></span>
                </span>
                <h2 id="app-features-title" class="app-landing-section-title">
                    <?= e(__('app_page.features_title')) ?>
                </h2>
                <p class="app-landing-section-subtitle">
                    <?= e(__('app_page.features_subtitle')) ?>
                </p>
            </div>

            <div class="app-landing-features-grid">
                <?php foreach ($features as $feat): ?>
                    <article class="app-landing-feature-card">
                        <div class="app-landing-feature-icon">
                            <?= icon($feat['icon'], 'icon-md') ?>
                        </div>
                        <h3 class="app-landing-feature-title"><?= e($feat['title']) ?></h3>
                        <p class="app-landing-feature-desc"><?= e($feat['desc']) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- 3. Download & QR Code Section -->
    <section id="download-section" class="app-landing-section app-landing-section-alt" aria-labelledby="app-download-title">
        <div class="container">
            <div class="app-landing-download-grid">
                <!-- Download & Release Metadata Card -->
                <div class="app-landing-panel">
                    <div>
                        <div class="app-landing-status-row" style="margin-bottom: 0.75rem;">
                            <h2 id="app-download-title" class="app-landing-section-title" style="margin: 0; font-size: 1.45rem;">
                                <?= e(__('app_page.download_section_title')) ?>
                            </h2>
                            <span class="app-landing-status-badge <?= $apkAvailable ? 'is-available' : 'is-pending' ?>">
                                <?= icon($apkAvailable ? 'check-circle' : 'clock', 'icon-xs') ?>
                                <span><?= e($apkAvailable ? __('app_page.status_available') : __('app_page.status_pending')) ?></span>
                            </span>
                        </div>
                        <p class="app-landing-section-subtitle" style="margin-bottom: 1.25rem;">
                            <?= e(__('app_page.download_section_subtitle')) ?>
                        </p>

                        <?php if (!$apkAvailable): ?>
                            <div class="app-landing-pending-box" role="status">
                                <h3><?= e(__('app_page.status_pending_title')) ?></h3>
                                <p><?= e(__('app_page.status_pending_desc')) ?></p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="app-landing-meta-grid">
                        <div class="app-landing-meta-item">
                            <span class="app-landing-meta-label"><?= e(__('app_page.meta_availability')) ?></span>
                            <span class="app-landing-meta-value">
                                <?= e($apkAvailable ? __('app_page.status_available') : __('app_page.meta_pending_value')) ?>
                            </span>
                        </div>
                        <div class="app-landing-meta-item">
                            <span class="app-landing-meta-label"><?= e(__('app_page.meta_version')) ?></span>
                            <span class="app-landing-meta-value">
                                <?= e($apkVersion !== null ? (string)$apkVersion : ($apkAvailable ? __('app_page.meta_unspecified_value') : __('app_page.meta_pending_value'))) ?>
                            </span>
                        </div>
                        <div class="app-landing-meta-item">
                            <span class="app-landing-meta-label"><?= e(__('app_page.meta_size')) ?></span>
                            <span class="app-landing-meta-value">
                                <?= e($apkSize !== null ? (string)$apkSize : __('app_page.meta_pending_value')) ?>
                            </span>
                        </div>
                        <div class="app-landing-meta-item">
                            <span class="app-landing-meta-label"><?= e(__('app_page.meta_min_android')) ?></span>
                            <span class="app-landing-meta-value">
                                <?= e($apkMinAndroid !== null ? (string)$apkMinAndroid : ($apkAvailable ? __('app_page.meta_unspecified_value') : __('app_page.meta_pending_value'))) ?>
                            </span>
                        </div>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                        <?php if ($apkAvailable): ?>
                            <a href="<?= e($apkUrl) ?>"
                               download="Hajjk.apk"
                               class="app-landing-btn-download app-landing-btn-primary-dl">
                                <svg class="icon icon-md" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                    <polyline points="7 10 12 15 17 10"></polyline>
                                    <line x1="12" y1="15" x2="12" y2="3"></line>
                                </svg>
                                <span><?= e(__('app_page.download_cta')) ?></span>
                            </a>
                        <?php else: ?>
                            <button type="button"
                                    class="app-landing-btn-download app-landing-btn-surface-disabled"
                                    disabled
                                    aria-disabled="true">
                                <?= icon('clock', 'icon-sm') ?>
                                <span><?= e(__('app_page.download_cta_pending')) ?></span>
                            </button>
                        <?php endif; ?>

                        <p class="app-landing-store-note">
                            <?= e(__('app_page.store_availability_note')) ?>
                        </p>
                    </div>
                </div>

                <!-- Local Verified QR Code Card -->
                <div class="app-landing-panel app-landing-qr-panel">
                    <h3 class="app-landing-qr-title"><?= e(__('app_page.qr_title')) ?></h3>
                    <div class="app-landing-qr-box">
                        <img src="<?= e($qrAssetUrl) ?>"
                             alt="<?= e(__('app_page.qr_alt')) ?>"
                             width="196"
                             height="196"
                             loading="lazy">
                    </div>
                    <p class="app-landing-qr-caption"><?= e(__('app_page.qr_caption')) ?></p>
                    <div class="app-landing-qr-url">
                        <span><?= e($canonicalAppUrl) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 4. Android Installation Instructions Section -->
    <section id="install-guide" class="app-landing-section" aria-labelledby="app-install-title">
        <div class="container">
            <div class="app-landing-section-head">
                <h2 id="app-install-title" class="app-landing-section-title">
                    <?= e(__('app_page.install_title')) ?>
                </h2>
                <p class="app-landing-section-subtitle">
                    <?= e(__('app_page.install_subtitle')) ?>
                </p>
            </div>

            <ol class="app-landing-steps">
                <?php foreach ($installSteps as $idx => $step): ?>
                    <li class="app-landing-step-card">
                        <span class="app-landing-step-num" aria-hidden="true"><?= $idx + 1 ?></span>
                        <h3 class="app-landing-step-title"><?= e($step['title']) ?></h3>
                        <p class="app-landing-step-desc"><?= e($step['desc']) ?></p>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>
    </section>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
