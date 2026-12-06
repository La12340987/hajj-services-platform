<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Public Homepage (Approved Redesign)
 * Photographic cinematic Hero slider, floating multi-facet discovery panel,
 * SVG benefits strip, core services grid, provenance & trust architecture,
 * and real database campaign preview.
 */

require_once dirname(__DIR__) . '/backend/bootstrap.php';

use HajjPlatform\Services\CampaignService;
use HajjPlatform\Repositories\HousingRepository;
use HajjPlatform\Repositories\TransportationRepository;
use HajjPlatform\Repositories\MealRepository;
use HajjPlatform\Core\Database;
use HajjPlatform\Lang\I18n;

$locale = I18n::getLocale();
$isRtl = I18n::isRtl();

// Load centralized CMS homepage configuration
$homepageConfig = require dirname(__DIR__) . '/backend/config/homepage.php';

// Load CMS Hero Slides & Section statuses from AdminContentRepository
$contentRepo = new \HajjPlatform\Repositories\AdminContentRepository();
$dbSlides = $contentRepo->getHeroSlides(true);
if (!empty($dbSlides)) {
    $slides = $dbSlides;
} else {
    $slides = array_filter($homepageConfig['slides'] ?? [], fn($s) => !empty($s['enabled']));
    usort($slides, fn($a, $b) => ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0));
}

$sectionRows = $contentRepo->getContentSections();
$sectionStatus = [];
foreach ($sectionRows as $sr) {
    $sectionStatus[$sr['section_key']] = (bool)$sr['is_enabled'];
}
$isSectionActive = fn(string $key, bool $default = true): bool => $sectionStatus[$key] ?? $default;

// Instantiate domain services & repositories
$campaignService = new CampaignService();
$housingRepo = new HousingRepository();
$transportRepo = new TransportationRepository();
$mealRepo = new MealRepository();
$pdo = Database::getConnection();

// Fetch real database options for discovery panel (zero fake records)
$departureCities = $campaignService->getDepartureCities();
$categories = $pdo->query("SELECT id, name_ar, name_en FROM campaign_categories WHERE is_active = 1 ORDER BY sort_order ASC, name_ar ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
$housingLocations = $housingRepo->getLocations();
$transportModes = $transportRepo->getModes();
$mealTypes = $mealRepo->getTypes();

// Fetch featured published campaigns (real DB records only)
$previewLimit = $homepageConfig['sections']['campaign_preview']['limit'] ?? 3;
$featuredCampaigns = $campaignService->getFeaturedCampaigns($previewLimit);

$pageTitle = $locale === 'ar' ? 'الرئيسية | دليلك الموثوق لاكتشاف حملات الحج' : 'Home | Your Trusted Guide to Discovering Hajj Campaigns';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/campaign_card.php';
?>

<?php if ($isSectionActive('hero_slider', true) && !empty($slides)): ?>
<!-- ========================================================
     1. PHOTOGRAPHIC HERO SLIDER SECTION
     Cinematic visual slider with dark emerald overlay,
     large typography with gold accents, and dual CTAs.
     ======================================================== -->
<section class="hero-slider-wrapper" id="hero-slider" aria-label="<?= $locale === 'ar' ? 'معرض صور حملات الحج' : 'Hajj Campaigns Hero Showcase' ?>">
    <div class="hero-slider">
        <?php foreach ($slides as $index => $slide): ?>
            <?php
                $isActive = ($index === 0);
                $title = $locale === 'ar' ? $slide['title_ar'] : $slide['title_en'];
                $highlight = $locale === 'ar' ? $slide['highlight_ar'] : $slide['highlight_en'];
                $desc = $locale === 'ar' ? $slide['description_ar'] : $slide['description_en'];
                $badge = $locale === 'ar' ? ($slide['badge_ar'] ?? '') : ($slide['badge_en'] ?? '');
                if (empty($badge)) {
                    $badge = get_current_hajj_season_badge($locale);
                }
                $primaryCtaLabel = $locale === 'ar' ? $slide['primary_cta_label_ar'] : $slide['primary_cta_label_en'];
                $secondaryCtaLabel = $locale === 'ar' ? $slide['secondary_cta_label_ar'] : $slide['secondary_cta_label_en'];
                $badgeIcon = $slide['badge_icon'] ?? 'kaaba';
                $rawImg = $slide['image_url'] ?? $slide['image'] ?? '';
                $imageUrl = get_hero_slide_image_url($rawImg);
                $primaryUrl = $slide['primary_cta_url'] ?? 'website/campaigns/index.php';
                $primaryHref = (str_starts_with($primaryUrl, 'http://') || str_starts_with($primaryUrl, 'https://')) ? $primaryUrl : base_url($primaryUrl);
                $secondaryUrl = $slide['secondary_cta_url'] ?? 'website/guide/index.php';
                $secondaryHref = (str_starts_with($secondaryUrl, 'http://') || str_starts_with($secondaryUrl, 'https://')) ? $secondaryUrl : base_url($secondaryUrl);
            ?>
            <div class="hero-slide <?= $isActive ? 'active' : '' ?>" 
                 data-slide-index="<?= $index ?>" 
                 aria-hidden="<?= $isActive ? 'false' : 'true' ?>">
                
                <!-- Background Image (Local Optimized Asset) -->
                <img src="<?= e($imageUrl) ?>" 
                     alt="<?= e($title) ?>" 
                     class="hero-slide-bg"
                     loading="<?= $index === 0 ? 'eager' : 'lazy' ?>"
                     decoding="async">

                <!-- Cinematic Dark Emerald Overlay -->
                <div class="hero-slide-overlay"></div>

                <!-- Slide Content Container -->
                <div class="container hero-slide-container">
                    <div class="hero-slide-content">
                        <?php if (!empty($badge)): ?>
                            <div class="hero-slide-badge">
                                <?= icon($badgeIcon, 'icon-sm') ?>
                                <span><?= e($badge) ?></span>
                            </div>
                        <?php endif; ?>

                        <h1 class="hero-slide-title">
                            <?= e($title) ?>
                            <?php if (!empty($highlight)): ?>
                                <span class="hero-title-highlight"><?= e($highlight) ?></span>
                            <?php endif; ?>
                        </h1>

                        <p class="hero-slide-desc">
                            <?= e($desc) ?>
                        </p>

                        <div class="hero-slide-ctas">
                            <a href="<?= e($primaryHref) ?>" class="hero-cta-primary">
                                <span><?= e($primaryCtaLabel) ?></span>
                                <?= icon($isRtl ? 'arrow-left' : 'arrow-right', 'icon-sm') ?>
                            </a>
                            <a href="<?= e($secondaryHref) ?>" class="hero-cta-secondary">
                                <?= icon('scale', 'icon-sm') ?>
                                <span><?= e($secondaryCtaLabel) ?></span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Manual Slider Controls: Previous / Next Arrows -->
    <?php if (count($slides) > 1): ?>
        <div class="hero-slider-arrows">
            <button type="button" class="hero-arrow-btn hero-arrow-prev" aria-label="<?= $locale === 'ar' ? 'الشريحة السابقة' : 'Previous Slide' ?>">
                <?= icon($isRtl ? 'chevron-right' : 'chevron-left', 'icon-md') ?>
            </button>
            <button type="button" class="hero-arrow-btn hero-arrow-next" aria-label="<?= $locale === 'ar' ? 'الشريحة التالية' : 'Next Slide' ?>">
                <?= icon($isRtl ? 'chevron-left' : 'chevron-right', 'icon-md') ?>
            </button>
        </div>

        <!-- Pagination Dots -->
        <div class="hero-slider-dots" role="tablist" aria-label="<?= $locale === 'ar' ? 'مؤشرات الشرائح' : 'Slide Pagination' ?>">
            <?php foreach ($slides as $idx => $s): ?>
                <button type="button" 
                        class="hero-dot <?= $idx === 0 ? 'active' : '' ?>" 
                        data-slide-to="<?= $idx ?>" 
                        role="tab" 
                        aria-label="<?= ($locale === 'ar' ? 'الانتقال للشريحة ' : 'Go to slide ') . ($idx + 1) ?>" 
                        aria-selected="<?= $idx === 0 ? 'true' : 'false' ?>">
                </button>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>

<!-- ========================================================
     2. FLOATING DISCOVERY & FILTER PANEL (Prompt #10)
     Overlapping or immediately below Hero, mapping ONLY
     to real supported database directory parameters.
     ======================================================== -->
<section class="discovery-panel-section">
    <div class="container">
        <div class="discovery-panel-card">
            <div class="discovery-panel-header">
                <h2 class="discovery-panel-title">
                    <?= icon('search', 'icon-sm') ?>
                    <span><?= $locale === 'ar' ? 'استكشف الحملات وباقات الحج المعتمدة' : 'Discover Verified Hajj Campaigns & Packages' ?></span>
                </h2>
                <span class="discovery-season-tag">
                    <?= icon('kaaba', 'icon-xs') ?>
                    <span><?= e(__('season.badge', ['year' => $currentSeason])) ?></span>
                </span>
            </div>

            <form action="<?= base_url('website/campaigns/index.php') ?>" method="GET" class="discovery-form-grid" role="search">
                <!-- 1. Search text -->
                <div class="discovery-field-item">
                    <label for="search-input" class="discovery-label">
                        <?= icon('search', 'icon-xs') ?>
                        <span><?= $locale === 'ar' ? 'اسم الحملة أو الشركة' : 'Campaign or Company' ?></span>
                    </label>
                    <div class="discovery-input-wrap">
                        <input type="text" 
                               id="search-input"
                               name="search" 
                               placeholder="<?= e(__('home.search_placeholder')) ?>" 
                               class="discovery-input"
                               aria-label="<?= e(__('catalog.search_label')) ?>">
                    </div>
                </div>

                <!-- 2. Departure City -->
                <div class="discovery-field-item">
                    <label for="departure-city-select" class="discovery-label">
                        <?= icon('map-pin', 'icon-xs') ?>
                        <span><?= e(__('catalog.filter_departure_city')) ?></span>
                    </label>
                    <div class="discovery-input-wrap">
                        <select id="departure-city-select" name="departure_city" class="discovery-select" aria-label="<?= e(__('catalog.filter_departure_city')) ?>">
                            <option value=""><?= e(__('catalog.filter_all')) ?></option>
                            <?php foreach ($departureCities as $city): ?>
                                <option value="<?= e($city) ?>"><?= e($city) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- 3. Campaign Category (Real DB) -->
                <div class="discovery-field-item">
                    <label for="category-select" class="discovery-label">
                        <?= icon('clipboard', 'icon-xs') ?>
                        <span><?= e(__('catalog.filter_category')) ?></span>
                    </label>
                    <div class="discovery-input-wrap">
                        <select id="category-select" name="category_id" class="discovery-select" aria-label="<?= e(__('catalog.filter_category')) ?>">
                            <option value=""><?= e(__('catalog.filter_all')) ?></option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int)$cat['id'] ?>">
                                    <?= e($locale === 'ar' ? $cat['name_ar'] : $cat['name_en']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- 4. Housing Location (Real DB) -->
                <div class="discovery-field-item">
                    <label for="housing-location-select" class="discovery-label">
                        <?= icon('building', 'icon-xs') ?>
                        <span><?= e(__('catalog.filter_housing_location')) ?></span>
                    </label>
                    <div class="discovery-input-wrap">
                        <select id="housing-location-select" name="housing_location_id" class="discovery-select" aria-label="<?= e(__('catalog.filter_housing_location')) ?>">
                            <option value=""><?= e(__('catalog.filter_all')) ?></option>
                            <?php foreach ($housingLocations as $loc): ?>
                                <option value="<?= (int)$loc['id'] ?>">
                                    <?= e($locale === 'ar' ? $loc['name_ar'] : $loc['name_en']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- 5. Transportation Mode (Real DB) -->
                <div class="discovery-field-item">
                    <label for="transport-mode-select" class="discovery-label">
                        <?= icon('bus', 'icon-xs') ?>
                        <span><?= e(__('catalog.filter_transport_mode')) ?></span>
                    </label>
                    <div class="discovery-input-wrap">
                        <select id="transport-mode-select" name="transport_mode_id" class="discovery-select" aria-label="<?= e(__('catalog.filter_transport_mode')) ?>">
                            <option value=""><?= e(__('catalog.filter_all')) ?></option>
                            <?php foreach ($transportModes as $tm): ?>
                                <option value="<?= (int)$tm['id'] ?>">
                                    <?= e($locale === 'ar' ? $tm['name_ar'] : $tm['name_en']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Submit Button -->
                <div>
                    <button type="submit" class="discovery-submit-btn">
                        <span><?= e(__('home.explore_btn')) ?></span>
                        <?= icon($isRtl ? 'arrow-left' : 'arrow-right', 'icon-sm') ?>
                    </button>
                </div>
            </form>
        </div>

        <!-- ========================================================
             3. TRUST / BENEFITS STRIP (Prompt #11)
             Directly beneath the Hero / search area with SVG icons.
             ======================================================== -->
        <?php 
            $benefitItems = $homepageConfig['sections']['benefit_strip']['items'] ?? [];
        ?>
        <?php if (!empty($benefitItems)): ?>
            <div class="benefits-strip-grid" role="region" aria-label="<?= $locale === 'ar' ? 'مزايا منصة حجك' : 'Hajjk Platform Benefits' ?>">
                <?php foreach ($benefitItems as $item): ?>
                    <?php
                        $bTitle = $locale === 'ar' ? $item['title_ar'] : $item['title_en'];
                        $bDesc = $locale === 'ar' ? $item['desc_ar'] : $item['desc_en'];
                    ?>
                    <div class="benefit-card">
                        <div class="benefit-icon-wrap">
                            <?= icon($item['icon'] ?? 'check', 'icon-md') ?>
                        </div>
                        <div class="benefit-content">
                            <h3 class="benefit-title"><?= e($bTitle) ?></h3>
                            <p class="benefit-desc"><?= e($bDesc) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- ========================================================
     4. CORE SERVICES SECTION (# أبرز خدماتنا - Prompt #12)
     Cards: حملات الحج، السكن والإقامة، النقل والمواصلات، الوجبات والإعاشة
     ======================================================== -->
<?php if ($isSectionActive('core_services', true)): ?>
<?php 
    $coreConfig = $homepageConfig['sections']['core_services'] ?? [];
    $serviceCards = $coreConfig['cards'] ?? [];
    $coreTitle = $locale === 'ar' ? ($coreConfig['title_ar'] ?? 'أبرز خدماتنا') : ($coreConfig['title_en'] ?? 'Our Core Services');
    $coreSubtitle = $locale === 'ar' ? ($coreConfig['subtitle_ar'] ?? '') : ($coreConfig['subtitle_en'] ?? '');
?>
<section class="section-py section-alt" id="core-services">
    <div class="container">
        <div class="section-header">
            <span class="badge badge-emerald"><?= icon('kaaba', 'icon-xs') ?> <?= $locale === 'ar' ? 'منظومة الخدمات' : 'Services Ecosystem' ?></span>
            <h2 class="section-title"><?= e($coreTitle) ?></h2>
            <?php if (!empty($coreSubtitle)): ?>
                <p class="section-subtitle"><?= e($coreSubtitle) ?></p>
            <?php endif; ?>
        </div>

        <div class="core-services-grid">
            <?php foreach ($serviceCards as $card): ?>
                <?php
                    $cTitle = $locale === 'ar' ? $card['title_ar'] : $card['title_en'];
                    $cDesc = $locale === 'ar' ? $card['desc_ar'] : $card['desc_en'];
                    $cCta = $locale === 'ar' ? $card['cta_ar'] : $card['cta_en'];
                ?>
                <div class="core-service-card">
                    <div class="core-service-body">
                        <div class="core-service-icon-box">
                            <?= icon($card['icon'] ?? 'building', 'icon-lg') ?>
                        </div>
                        <h3 class="core-service-title"><?= e($cTitle) ?></h3>
                        <p class="core-service-desc"><?= e($cDesc) ?></p>
                    </div>
                    <div class="core-service-footer">
                        <a href="<?= base_url(e($card['url'])) ?>" class="core-service-link">
                            <span><?= e($cCta) ?></span>
                            <?= icon($isRtl ? 'arrow-left' : 'arrow-right', 'icon-xs') ?>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ========================================================
     5. TRUST & TRANSPARENCY SECTION (Prompt #13)
     Preserving Hajjk's strongest product principle.
     ======================================================== -->
<?php if ($isSectionActive('transparency_trust', true)): ?>
<section class="section-py" id="why-hajjk">
    <div class="container">
        <div class="section-header" style="text-align: center; max-width: 680px; margin-left: auto; margin-right: auto;">
            <span class="badge badge-gold"><?= icon('shield-check', 'icon-xs') ?> <?= $locale === 'ar' ? 'الشفافية والموثوقية' : 'Transparency & Integrity' ?></span>
            <h2 class="section-title" style="font-size: 2rem; margin: 0.5rem 0 0.5rem;">
                <?= $locale === 'ar' ? 'مبدأ الشفافية في منصة حجك' : 'The Transparency Principle in Hajjk' ?>
            </h2>
            <p class="section-subtitle" style="font-size: 0.98rem;">
                <?= $locale === 'ar' ? 'نلتزم بالمصداقية والموضوعية لتكون قراراتك مبنية على حقائق موثقة دون أي مبالغة أو تضليل' : 'We commit to neutrality and factual accuracy so your pilgrimage decisions are backed by verified data' ?>
            </p>
        </div>

        <div class="features-grid">
            <div class="card feature-card">
                <div class="feature-icon-box">
                    <?= icon('shield-check', 'icon-lg') ?>
                </div>
                <h3 class="feature-title"><?= e(__('home.why_transparency')) ?></h3>
                <p class="feature-desc"><?= e(__('home.why_transparency_desc')) ?></p>
            </div>

            <div class="card feature-card">
                <div class="feature-icon-box">
                    <?= icon('scale', 'icon-lg') ?>
                </div>
                <h3 class="feature-title"><?= e(__('home.why_comparison')) ?></h3>
                <p class="feature-desc"><?= e(__('home.why_comparison_desc')) ?></p>
            </div>

            <div class="card feature-card">
                <div class="feature-icon-box">
                    <?= icon('document', 'icon-lg') ?>
                </div>
                <h3 class="feature-title"><?= e(__('home.why_no_invented')) ?></h3>
                <p class="feature-desc"><?= e(__('home.why_no_invented_desc')) ?></p>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ========================================================
     6. PUBLISHED CAMPAIGN PREVIEW SECTION (Prompt #14)
     Real database records ONLY or honest empty state.
     Zero fake campaign cards or prices.
     ======================================================== -->
<?php if ($isSectionActive('campaign_preview', true)): ?>
<section class="section-py section-alt" id="published-campaigns">
    <div class="container">
        <div class="section-header" style="display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 1rem;">
            <div>
                <span class="badge badge-emerald"><?= icon('check', 'icon-xs') ?> <?= e(__('season.badge', ['year' => $currentSeason])) ?></span>
                <h2 class="section-title"><?= e(__('home.featured_title')) ?></h2>
                <p class="section-subtitle"><?= e(__('home.featured_subtitle')) ?></p>
            </div>
            <div>
                <a href="<?= base_url('website/campaigns/index.php') ?>" class="btn btn-outline btn-sm">
                    <span><?= e(__('home.explore_btn')) ?></span>
                    <?= icon($isRtl ? 'arrow-left' : 'arrow-right', 'icon-sm') ?>
                </a>
            </div>
        </div>

        <?php if (!empty($featuredCampaigns)): ?>
            <div class="campaigns-grid">
                <?php foreach ($featuredCampaigns as $c): ?>
                    <?= renderCampaignCard($c, $locale) ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <!-- Honest Context-Specific Empty State (Zero Fake Data) -->
            <?= renderEmptyState(
                __('empty_state.campaigns_title'),
                __('empty_state.campaigns_desc'),
                __('home.explore_btn'),
                base_url('website/campaigns/index.php'),
                'no_campaigns',
                __('home.rep_title'),
                base_url('website/index.php#rep-cta')
            ) ?>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<!-- ========================================================
     7. CAMPAIGN REPRESENTATIVE CTA SECTION (Prompt #15)
     Refined representative invitation card leading to auth flow.
     ======================================================== -->
<?php if ($isSectionActive('representative_cta', true)): ?>
<?php
    $repConfig = $homepageConfig['sections']['representative_cta'] ?? [];
    $repTitle = $locale === 'ar' ? ($repConfig['title_ar'] ?? 'هل تمثل حملة حج؟') : ($repConfig['title_en'] ?? 'Do you represent a Hajj campaign?');
    $repDesc = $locale === 'ar' ? ($repConfig['desc_ar'] ?? 'أرسل بيانات حملتك للمراجعة والتوثيق وإدارتها عبر منصة حجك.') : ($repConfig['desc_en'] ?? 'Submit your campaign data for review, verification, and management on the Hajjk platform.');
    $repBtnLabel = $locale === 'ar' ? ($repConfig['btn_label_ar'] ?? 'تقديم بيانات الحملة للمراجعة') : ($repConfig['btn_label_en'] ?? 'Submit Campaign for Review');
    $repBtnUrl = $repConfig['btn_url'] ?? 'website/auth/login.php';
?>
<section class="section-py" id="rep-cta">
    <div class="container">
        <div class="card rep-cta-card">
            <div style="max-width: 680px; position: relative; z-index: 2;">
                <span class="badge badge-gold"><?= icon('building', 'icon-xs') ?> <?= $locale === 'ar' ? 'لأصحاب وممثلي الحملات' : 'For Campaign Representatives' ?></span>
                <h2 style="font-size: clamp(1.6rem, 2.5vw, 2.1rem); margin: 0.85rem 0 0.65rem; color: var(--color-primary); font-weight: 800;">
                    <?= e($repTitle) ?>
                </h2>
                <p style="color: var(--text-muted); font-size: 1.02rem; line-height: 1.7; margin-bottom: 2rem;">
                    <?= e($repDesc) ?>
                </p>
                <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                    <a href="<?= base_url(e($repBtnUrl)) ?>" class="btn btn-primary" style="padding: 0.85rem 1.85rem; font-weight: 800;">
                        <span><?= e($repBtnLabel) ?></span>
                        <?= icon($isRtl ? 'arrow-left' : 'arrow-right', 'icon-sm') ?>
                    </a>
                    <a href="<?= base_url('website/guide/index.php') ?>" class="btn btn-outline" style="padding: 0.85rem 1.5rem;">
                        <?= icon('book', 'icon-sm') ?>
                        <span><?= e(__('nav.guide')) ?></span>
                    </a>
                </div>
            </div>
            <div class="rep-icon-watermark" aria-hidden="true">
                <?= icon('clipboard', 'icon-xl') ?>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>