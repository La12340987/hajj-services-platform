<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/bootstrap.php';
require_once dirname(__DIR__) . '/includes/icons.php';
require_once dirname(__DIR__) . '/includes/trust_badge.php';
require_once dirname(__DIR__) . '/includes/empty_state.php';

use HajjPlatform\Services\CampaignService;
use HajjPlatform\Services\ReviewService;
use HajjPlatform\Lang\I18n;

$id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;
$campaignService = new CampaignService();
$reviewService = new ReviewService();
$currentUser = function_exists('auth') ? auth() : null;
$campaign = $id > 0 ? $campaignService->getDetailsForViewer($id, $currentUser) : null;

$reviewFlashSuccess = null;
$reviewFlashError = null;
$reviewFormValues = [
    'rating'       => 5,
    'review_title' => '',
    'review_text'  => '',
];

if ($campaign && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['review_action'])) {
    $csrf = (string)($_POST['_csrf_token'] ?? '');
    if (!verify_csrf($csrf)) {
        $reviewFlashError = __('auth.err_csrf');
    } elseif (!$currentUser) {
        $reviewFlashError = __('reviews.login_to_review');
    } else {
        $revAction = (string)$_POST['review_action'];
        $ipAddr = $_SERVER['REMOTE_ADDR'] ?? null;
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;

        if ($revAction === 'create') {
            $reviewFormValues = [
                'rating'       => (int)($_POST['rating'] ?? 5),
                'review_title' => trim((string)($_POST['review_title'] ?? '')),
                'review_text'  => trim((string)($_POST['review_text'] ?? '')),
            ];
            $res = $reviewService->submitReview($currentUser, $id, $reviewFormValues, $ipAddr, $userAgent);
            if ($res['success']) {
                $reviewFlashSuccess = (string)($res['message'] ?? __('reviews.submitted_pending'));
            } else {
                $reviewFlashError = (string)($res['error'] ?? __('reviews.err_save_failed'));
            }
        } elseif ($revAction === 'update') {
            $revId = (int)($_POST['review_id'] ?? 0);
            $payload = [
                'rating'       => (int)($_POST['rating'] ?? 5),
                'review_title' => trim((string)($_POST['review_title'] ?? '')),
                'review_text'  => trim((string)($_POST['review_text'] ?? '')),
            ];
            $res = $reviewService->updateReview($currentUser, $revId, $payload, $ipAddr, $userAgent);
            if ($res['success']) {
                $reviewFlashSuccess = (string)($res['message'] ?? __('reviews.updated_pending'));
            } else {
                $reviewFlashError = (string)($res['error'] ?? __('reviews.err_save_failed'));
            }
        } elseif ($revAction === 'delete') {
            $revId = (int)($_POST['review_id'] ?? 0);
            $res = $reviewService->deleteReview($currentUser, $revId, $ipAddr, $userAgent);
            if ($res['success']) {
                $reviewFlashSuccess = (string)($res['message'] ?? __('reviews.deleted_ok'));
            } else {
                $reviewFlashError = (string)($res['error'] ?? __('reviews.err_delete_failed'));
            }
        }
    }
}

$reviewsPage = max(1, (int)($_GET['reviews_page'] ?? 1));
$reviewsPayload = null;
if ($campaign) {
    $revResult = $reviewService->getPublicCampaignReviews($id, $currentUser, $reviewsPage, 10);
    if ($revResult['success']) {
        $reviewsPayload = $revResult['data'];
    }
}

if (!$campaign) {
    http_response_code(404);
    $pageTitle = __('catalog.not_found');
    require_once dirname(__DIR__) . '/includes/header.php';
    echo '<div class="container section-py">';
    echo renderEmptyState(__('catalog.not_found'), __('empty_state.campaigns_desc'), __('details.back'), base_url('website/campaigns/index.php'), 'no_campaigns');
    echo '</div>';
    require_once dirname(__DIR__) . '/includes/footer.php';
    exit;
}

$pageTitle = $campaign['name'];
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="container section-py">
    <!-- Breadcrumb -->
    <nav class="breadcrumb-nav" aria-label="Breadcrumb" style="display: flex; gap: 0.5rem; align-items: center; font-size: 0.88rem; color: var(--text-muted); margin-bottom: 1.5rem;">
        <a href="<?= base_url('website/index.php') ?>" style="color: var(--text-muted); text-decoration: none;"><?= e(__('nav.home')) ?></a>
        <span>›</span>
        <a href="<?= base_url('website/campaigns/index.php') ?>" style="color: var(--text-muted); text-decoration: none;"><?= e(__('nav.campaigns')) ?></a>
        <span>›</span>
        <span class="active" style="color: var(--color-primary); font-weight: 700;"><?= e($campaign['name']) ?></span>
    </nav>

    <!-- Campaign Hero Cover Banner -->
    <?php
    $heroCoverUrl = $campaign['cover_image']['detail_url'] 
        ?? $campaign['cover_image']['card_url'] 
        ?? $campaign['cover_image']['url'] 
        ?? $campaign['cover_image']['original_url'] 
        ?? (!empty($campaign['featured_image_url']) ? (str_starts_with($campaign['featured_image_url'], 'http') ? $campaign['featured_image_url'] : asset_url($campaign['featured_image_url'])) : null);
    $heroCoverAlt = !empty($campaign['cover_image']['alt_ar']) && $locale === 'ar' 
        ? $campaign['cover_image']['alt_ar'] 
        : ($campaign['cover_image']['alt_en'] ?? $campaign['name']);
    $hasCoverUrl = !empty($heroCoverUrl);
    ?>
    <div class="campaign-hero-cover" style="margin-bottom: 1.5rem; border-radius: var(--radius-lg); overflow: hidden; height: clamp(220px, 32vw, 380px); box-shadow: var(--shadow-md); position: relative; background: linear-gradient(135deg, rgba(24, 71, 52, 0.08) 0%, rgba(180, 142, 63, 0.12) 100%); display: flex; align-items: center; justify-content: center;">
        <div class="campaign-hero-fallback" aria-hidden="<?= $hasCoverUrl ? 'true' : 'false' ?>" style="display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 0.75rem; color: var(--color-primary, #184734); opacity: 0.7; text-align: center; padding: 1.5rem; user-select: none;">
            <div style="width: 56px; height: 56px; border-radius: 50%; background: var(--bg-surface, #ffffff); box-shadow: var(--shadow-sm); display: flex; align-items: center; justify-content: center; color: var(--color-primary, #184734);">
                <?= icon('kaaba', 'icon-md') ?>
            </div>
            <span style="font-size: 1rem; font-weight: 700; max-width: 450px; line-height: 1.4; color: var(--text-title, var(--color-primary, #184734));">
                <?= e($campaign['name']) ?>
            </span>
        </div>
        <?php if ($hasCoverUrl): ?>
            <img src="<?= e($heroCoverUrl) ?>" 
                 alt="<?= e($heroCoverAlt) ?>" 
                 style="position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; display: block; cursor: pointer;" 
                 onclick="openMediaLightbox('<?= e($heroCoverUrl) ?>', '<?= e(addslashes($heroCoverAlt)) ?>', '')" 
                 loading="eager" 
                 onerror="this.style.display='none'; this.previousElementSibling.removeAttribute('aria-hidden');">
        <?php endif; ?>
    </div>

    <!-- Historical Season Informational Banner (if applicable) -->
    <?php if (!empty($campaign['is_historical'])): ?>
        <div class="historical-season-banner" style="background: rgba(180, 83, 9, 0.08); border: 1px solid rgba(180, 83, 9, 0.3); border-radius: var(--radius-md); padding: 1rem 1.25rem; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.75rem;">
            <div style="color: #b45309; flex-shrink: 0;">
                <?= icon('clock', 'icon-md') ?>
            </div>
            <div style="font-size: 0.95rem; color: #92400e; line-height: 1.5; font-weight: 600;">
                <?= e(__('historical.campaign_notice')) ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Campaign Header Banner -->
    <div class="card campaign-details-header">
        <div class="campaign-header-grid">
            <div>
                <div style="display: flex; gap: 0.5rem; align-items: center; margin-bottom: 0.75rem; flex-wrap: wrap;">
                    <span class="badge badge-gold"><?= e($campaign['category']['name'] ?? __('common.not_available')) ?></span>
                    <span class="badge badge-emerald"><?= e(__('season.badge', ['year' => $campaign['season_year']])) ?></span>
                    <?php if (!empty($campaign['is_historical'])): ?>
                        <span class="badge" style="background: rgba(180, 83, 9, 0.12); color: #92400e; border: 1px solid rgba(180, 83, 9, 0.35);">
                            <?= e(__('historical.previous_season_badge')) ?>
                        </span>
                    <?php endif; ?>
                    <?= renderTrustBadge($campaign['verification']['summary_status'], null, true) ?>
                </div>

                <h1 style="font-size: clamp(1.85rem, 3.5vw, 2.5rem); margin-bottom: 0.5rem; font-weight: 800; color: var(--color-primary);">
                    <?= e($campaign['name']) ?>
                </h1>

                <div style="font-size: 1.1rem; color: var(--text-muted); font-weight: 600; margin-bottom: 1.25rem;">
                    <?= e(__('details.company')) ?>: <span style="color: var(--text-primary); font-weight: 700;"><?= e($campaign['company']['name']) ?></span>
                    <?php if (!empty($campaign['company']['is_license_expired'])): ?>
                        <span class="badge" style="font-size: 0.75rem; margin-inline-start: 0.5rem; background: rgba(220, 38, 38, 0.1); color: #991b1b; border: 1px solid rgba(220, 38, 38, 0.3);">
                            <?= e(__('historical.license_expired_badge')) ?>
                        </span>
                    <?php elseif ($campaign['company']['is_license_verified']): ?>
                        <span class="badge badge-emerald" style="font-size: 0.75rem; margin-inline-start: 0.5rem;">
                            <?= icon('check', 'icon-sm') ?> <?= e(__('historical.company_licensed')) ?>: <?= e($campaign['company']['license_number']) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <div style="display: flex; gap: 1.5rem; font-size: 0.88rem; flex-wrap: wrap; color: var(--text-muted);">
                    <div>
                        <strong><?= e(__('details.permit')) ?>:</strong>
                        <span style="color: var(--text-primary); font-weight: 600;"><?= !empty($campaign['permit']['number']) ? e($campaign['permit']['number']) : e(__('common.not_available')) ?></span>
                        <?php if (!empty($campaign['permit']['is_historical'])): ?>
                            <span class="badge" style="font-size: 0.72rem; background: rgba(180, 83, 9, 0.12); color: #92400e; border: 1px solid rgba(180, 83, 9, 0.3);">
                                <?= e(__('historical.permit_past_badge')) ?>
                            </span>
                        <?php elseif (!empty($campaign['permit']['is_expired'])): ?>
                            <span class="badge" style="font-size: 0.72rem; background: rgba(220, 38, 38, 0.1); color: #991b1b; border: 1px solid rgba(220, 38, 38, 0.3);">
                                <?= e(__('historical.permit_expired_badge')) ?>
                            </span>
                        <?php else: ?>
                            <?= renderTrustBadge($campaign['permit']['is_verified'] ? 'verified' : 'under_verification', null, true) ?>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($campaign['location']['city'])): ?>
                        <div>
                            <strong><?= e(__('details.city')) ?>:</strong>
                            <span style="color: var(--text-primary); font-weight: 600;"><?= e($campaign['location']['city']) ?></span>
                        </div>
                    <?php endif; ?>
                    <div>
                        <strong><?= e(__('common.last_updated')) ?>:</strong>
                        <span style="color: var(--text-primary); font-weight: 600;"><?= date('Y-m-d', strtotime($campaign['last_updated'])) ?></span>
                    </div>
                </div>
            </div>

            <!-- Price & Action Box -->
            <div class="campaign-action-box">
                <div style="font-size: 0.88rem; font-weight: 700; color: var(--text-muted); margin-bottom: 0.5rem;">
                    <?= !empty($campaign['is_historical']) ? e(__('historical.price_historical_label')) : e(__('details.price_title')) ?>
                </div>
                <div style="margin-bottom: 1.25rem;">
                    <?php if ($campaign['pricing']['amount'] !== null): ?>
                        <div style="font-size: 2.2rem; font-weight: 800; color: var(--color-primary); line-height: 1;">
                            <?= e($campaign['pricing']['formatted']) ?>
                            <span style="font-size: 1rem; color: var(--color-gold); font-weight: 700;"><?= e(__('common.sar')) ?></span>
                        </div>
                        <div style="margin-top: 0.5rem;">
                            <?= renderTrustBadge($campaign['pricing']['status'], null, false) ?>
                        </div>
                    <?php else: ?>
                        <div style="font-size: 1.4rem; color: var(--text-muted); font-weight: 700;"><?= e(__('common.not_available')) ?></div>
                    <?php endif; ?>
                </div>

                <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                    <?php if (!empty($campaign['is_historical'])): ?>
                        <div style="background: rgba(180, 83, 9, 0.08); border: 1px solid rgba(180, 83, 9, 0.3); border-radius: var(--radius-md); padding: 0.75rem 0.9rem; font-size: 0.82rem; color: #92400e; line-height: 1.5; font-weight: 600;">
                            <?= e(__('historical.registration_closed_notice')) ?>
                        </div>
                        <?php if (!empty($campaign['company']['official_website_url'])): ?>
                            <a href="<?= e($campaign['company']['official_website_url']) ?>"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="btn btn-outline"
                               style="width: 100%; display: flex; align-items: center; justify-content: center; gap: 0.45rem;">
                                <span><?= e(__('historical.company_website_info')) ?></span>
                                <?= icon('external-link', 'icon-sm') ?>
                            </a>
                        <?php endif; ?>
                    <?php elseif ($campaign['external_registration']['is_available']): ?>
                        <a href="<?= e($campaign['external_registration']['url']) ?>" 
                           target="_blank" 
                           rel="noopener noreferrer" 
                           class="btn btn-primary" 
                           style="width: 100%;">
                            <span><?= e(__('details.official_registration_cta')) ?></span>
                            <?= icon('external-link', 'icon-sm') ?>
                        </a>
                    <?php else: ?>
                        <div style="background: var(--bg-muted); border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 0.65rem 0.85rem; font-size: 0.82rem; color: var(--text-muted);">
                            <?= e(__('details.official_registration_unavailable')) ?>
                        </div>
                    <?php endif; ?>

                    <?php
                        $isFavDetail = false;
                        if (auth_check()) {
                            require_once dirname(__DIR__, 2) . '/backend/repositories/FavoriteRepository.php';
                            $favRepo = new \HajjPlatform\Repositories\FavoriteRepository();
                            $isFavDetail = $favRepo->isFavorite((int)auth_id(), (int)$campaign['id']);
                        }
                        $detailFavClass = $isFavDetail ? 'is-favorited' : '';
                        $detailFavText = $isFavDetail 
                            ? ($locale === 'ar' ? 'محفوظة في المفضلة' : 'Saved in Favorites')
                            : ($locale === 'ar' ? 'حفظ في المفضلة' : 'Save to Favorites');
                    ?>
                    <button type="button" 
                            class="btn btn-outline card-favorite-btn-detail <?= $detailFavClass ?>" 
                            data-campaign-id="<?= (int)$campaign['id'] ?>"
                            data-csrf="<?= e(csrf_token()) ?>"
                            style="width: 100%; display: flex; align-items: center; justify-content: center; gap: 0.5rem;">
                        <?= icon('heart', 'icon-sm') ?>
                        <span class="fav-btn-text"><?= e($detailFavText) ?></span>
                    </button>

                    <div style="font-size: 0.75rem; color: var(--text-muted); line-height: 1.4;">
                        <?= e(__('details.registration_notice')) ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabbed Detailed Specifications (SVG Icons) -->
    <div style="margin-top: 2.5rem;">
        <div class="details-tab-nav" role="tablist">
            <button class="tab-btn active" onclick="switchDetailTab('tab-overview', this)" role="tab" aria-selected="true">
                <?= icon('clipboard', 'icon-sm') ?>
                <span><?= e(__('details.overview_tab')) ?></span>
            </button>
            <button class="tab-btn" onclick="switchDetailTab('tab-housing', this)" role="tab" aria-selected="false">
                <?= icon('building', 'icon-sm') ?>
                <span><?= e(__('details.housing_tab')) ?> (<?= count($campaign['housing']) ?>)</span>
            </button>
            <button class="tab-btn" onclick="switchDetailTab('tab-transport', this)" role="tab" aria-selected="false">
                <?= icon('bus', 'icon-sm') ?>
                <span><?= e(__('details.transport_tab')) ?> (<?= count($campaign['transportation']) ?>)</span>
            </button>
            <button class="tab-btn" onclick="switchDetailTab('tab-meals', this)" role="tab" aria-selected="false">
                <?= icon('utensils', 'icon-sm') ?>
                <span><?= e(__('details.meals_tab')) ?> (<?= count($campaign['meals']) ?>)</span>
            </button>
            <button class="tab-btn" onclick="switchDetailTab('tab-services', this)" role="tab" aria-selected="false">
                <?= icon('document', 'icon-sm') ?>
                <span><?= e(__('details.services_tab')) ?> (<?= count($campaign['services']) ?>)</span>
            </button>
            <button class="tab-btn" onclick="switchDetailTab('tab-trust', this)" role="tab" aria-selected="false">
                <?= icon('shield-check', 'icon-sm') ?>
                <span><?= e(__('details.trust_tab')) ?></span>
            </button>
            <button class="tab-btn" onclick="switchDetailTab('tab-company', this)" role="tab" aria-selected="false">
                <?= icon('building', 'icon-sm') ?>
                <span><?= $locale === 'ar' ? 'عن الشركة وتاريخها' : 'Company Profile & History' ?></span>
            </button>
        </div>

        <!-- 1. Overview Tab -->
        <div id="tab-overview" class="tab-pane active" role="tabpanel">
            <div class="card" style="padding: 2.25rem;">
                <h3 style="font-size: 1.3rem; margin-bottom: 1rem; color: var(--color-primary);"><?= e(__('details.overview_tab')) ?></h3>
                <?php if (!empty($campaign['description'])): ?>
                    <p style="font-size: 1rem; line-height: 1.8; color: var(--text-primary); margin-bottom: 2rem;">
                        <?= nl2br(e($campaign['description'])) ?>
                    </p>
                <?php else: ?>
                    <p style="color: var(--text-muted);"><?= e(__('common.not_available')) ?></p>
                <?php endif; ?>

                <h4 style="font-size: 1.1rem; margin-bottom: 0.75rem; color: var(--color-primary);"><?= e(__('details.contact_title')) ?></h4>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
                    <div>
                        <strong><?= e(__('details.contact_phone')) ?>:</strong> 
                        <span style="color: var(--text-primary);"><?= !empty($campaign['official_contact']['phone']) ? e($campaign['official_contact']['phone']) : e(__('common.not_available')) ?></span>
                    </div>
                    <div>
                        <strong><?= e(__('details.contact_email')) ?>:</strong> 
                        <span style="color: var(--text-primary);"><?= !empty($campaign['official_contact']['email']) ? e($campaign['official_contact']['email']) : e(__('common.not_available')) ?></span>
                    </div>
                </div>

                <!-- Campaign Photo Gallery (Lightbox) -->
                <?php if (!empty($campaign['gallery'])): ?>
                    <div style="margin-top: 2rem; border-top: 1px solid var(--border-color); padding-top: 1.5rem;">
                        <h4 style="font-size: 1.15rem; margin-bottom: 1rem; color: var(--color-primary); display: flex; align-items: center; gap: 0.5rem;">
                            <?= icon('image', 'icon-sm') ?>
                            <span><?= $locale === 'ar' ? 'صور الحملة' : 'Campaign Images' ?></span>
                            <span class="badge badge-emerald" style="font-size: 0.75rem;"><?= count($campaign['gallery']) ?></span>
                        </h4>

                        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 1rem;">
                            <?php foreach ($campaign['gallery'] as $g): ?>
                                <?php
                                $gUrl = $g['detail_url'] ?? $g['url'];
                                $gThumb = $g['card_url'] ?? $g['thumbnail_url'] ?? $g['url'];
                                $gAlt = !empty($g['alt_ar']) && $locale === 'ar' ? $g['alt_ar'] : ($g['alt_en'] ?? $campaign['name']);
                                $gCaption = !empty($g['caption_ar']) && $locale === 'ar' ? $g['caption_ar'] : ($g['caption_en'] ?? '');
                                ?>
                                <div style="border-radius: var(--radius-md); overflow: hidden; background: var(--bg-surface); box-shadow: var(--shadow-sm); border: 1px solid var(--border-color); cursor: pointer; transition: transform 0.2s;" onclick="openMediaLightbox('<?= e($gUrl) ?>', '<?= e(addslashes($gAlt)) ?>', '<?= e(addslashes($gCaption)) ?>')">
                                    <div style="height: 140px; overflow: hidden; background: var(--bg-surface-alt, rgba(24, 71, 52, 0.04));">
                                        <img src="<?= e($gThumb) ?>" alt="<?= e($gAlt) ?>" style="width: 100%; height: 100%; object-fit: cover; display: block;" loading="lazy">
                                    </div>
                                    <?php if (!empty($gCaption)): ?>
                                        <div style="padding: 0.5rem 0.65rem; font-size: 0.78rem; color: var(--text-muted); line-height: 1.3;">
                                            <?= e($gCaption) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- 2. Housing Tab -->
        <div id="tab-housing" class="tab-pane" role="tabpanel" style="display: none;">
            <?php if (!empty($campaign['housing'])): ?>
                <div class="specs-grid">
                    <?php foreach ($campaign['housing'] as $h): ?>
                        <div class="card spec-card">
                            <span class="badge badge-emerald" style="margin-bottom: 0.75rem;"><?= e($h['location_name']) ?></span>
                            <h4 style="font-size: 1.2rem; margin-bottom: 0.5rem; color: var(--color-primary);"><?= e($h['accommodation_name']) ?></h4>
                            <ul class="spec-list">
                                <li><strong>نوع الغرفة:</strong> <?= !empty($h['room_type']) ? e($h['room_type']) : e(__('common.not_available')) ?></li>
                                <li><strong>سعة الغرفة:</strong> <?= !empty($h['room_capacity']) ? e((string)$h['room_capacity']) . ' أشخاص' : e(__('common.not_available')) ?></li>
                                <li><strong>دورة المياه:</strong> <?= !empty($h['bathroom_type']) ? e($h['bathroom_type']) : e(__('common.not_available')) ?></li>
                                <li><strong>التكييف:</strong> <?= !empty($h['air_conditioning']) ? e($h['air_conditioning']) : e(__('common.not_available')) ?></li>
                                <li><strong>المسافة:</strong> <?= !empty($h['distance']) ? e($h['distance']) : e(__('common.not_available')) ?></li>
                            </ul>
                            <?php if (!empty($h['images'])): ?>
                                <div style="margin-top: 1rem; border-top: 1px dashed var(--border-color); padding-top: 0.75rem;">
                                    <span style="font-size: 0.8rem; font-weight: 700; color: var(--text-muted); margin-bottom: 0.4rem; display: block;">
                                        <?= icon('image', 'icon-xs') ?> <?= $locale === 'ar' ? 'صور السكن' : 'Accommodation Images' ?> (<?= count($h['images']) ?>)
                                    </span>
                                    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                                        <?php foreach ($h['images'] as $img): ?>
                                            <img src="<?= e($img['thumbnail_url'] ?? $img['url']) ?>" alt="<?= e($img['alt_ar'] ?? $h['accommodation_name']) ?>" style="width: 60px; height: 50px; object-fit: cover; border-radius: var(--radius-sm); cursor: pointer; border: 1px solid var(--border-color);" onclick="openMediaLightbox('<?= e($img['detail_url'] ?? $img['url']) ?>', '<?= e(addslashes($img['alt_ar'] ?? $h['accommodation_name'])) ?>', '<?= e(addslashes($img['caption_ar'] ?? '')) ?>')" loading="lazy">
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="card" style="padding: 3rem 2rem; text-align: center; color: var(--text-muted);">
                    <?= e(__('details.no_housing_data')) ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- 3. Transportation Tab -->
        <div id="tab-transport" class="tab-pane" role="tabpanel" style="display: none;">
            <?php if (!empty($campaign['transportation'])): ?>
                <div class="specs-grid">
                    <?php foreach ($campaign['transportation'] as $t): ?>
                        <div class="card spec-card">
                            <span class="badge badge-gold" style="margin-bottom: 0.75rem;"><?= e($t['mode_name']) ?></span>
                            <h4 style="font-size: 1.15rem; margin-bottom: 0.5rem; color: var(--color-primary);">
                                <?= e($t['origin']) ?> ➔ <?= e($t['destination']) ?>
                            </h4>
                            <ul class="spec-list">
                                <li><strong>المسار:</strong> <?= e($t['route_type']) ?></li>
                                <li><strong>الناقل:</strong> <?= !empty($t['provider']) ? e($t['provider']) : e(__('common.not_available')) ?></li>
                                <li><strong>نوع المركبة:</strong> <?= !empty($t['vehicle_type']) ? e($t['vehicle_type']) : e(__('common.not_available')) ?></li>
                                <li><strong>الجدول:</strong> <?= !empty($t['schedule']) ? e($t['schedule']) : e(__('common.not_available')) ?></li>
                            </ul>
                            <?php if (!empty($t['images'])): ?>
                                <div style="margin-top: 1rem; border-top: 1px dashed var(--border-color); padding-top: 0.75rem;">
                                    <span style="font-size: 0.8rem; font-weight: 700; color: var(--text-muted); margin-bottom: 0.4rem; display: block;">
                                        <?= icon('image', 'icon-xs') ?> <?= $locale === 'ar' ? 'صور النقل' : 'Transportation Images' ?> (<?= count($t['images']) ?>)
                                    </span>
                                    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                                        <?php foreach ($t['images'] as $img): ?>
                                            <img src="<?= e($img['thumbnail_url'] ?? $img['url']) ?>" alt="<?= e($img['alt_ar'] ?? $t['mode_name']) ?>" style="width: 60px; height: 50px; object-fit: cover; border-radius: var(--radius-sm); cursor: pointer; border: 1px solid var(--border-color);" onclick="openMediaLightbox('<?= e($img['detail_url'] ?? $img['url']) ?>', '<?= e(addslashes($img['alt_ar'] ?? $t['mode_name'])) ?>', '<?= e(addslashes($img['caption_ar'] ?? '')) ?>')" loading="lazy">
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="card" style="padding: 3rem 2rem; text-align: center; color: var(--text-muted);">
                    <?= e(__('details.no_transport_data')) ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- 4. Meals Tab -->
        <div id="tab-meals" class="tab-pane" role="tabpanel" style="display: none;">
            <?php if (!empty($campaign['meals'])): ?>
                <div class="specs-grid">
                    <?php foreach ($campaign['meals'] as $m): ?>
                        <div class="card spec-card">
                            <span class="badge badge-emerald" style="margin-bottom: 0.75rem;"><?= e($m['type_name']) ?></span>
                            <h4 style="font-size: 1.15rem; margin-bottom: 0.5rem; color: var(--color-primary);"><?= e($m['name']) ?></h4>
                            <ul class="spec-list">
                                <li><strong>النمط:</strong> <?= e($m['category']) ?></li>
                                <li><strong>التوقيت:</strong> <?= !empty($m['serving_time']) ? e($m['serving_time']) : e(__('common.not_available')) ?></li>
                                <li><strong>الأيام:</strong> <?= !empty($m['days_available']) ? e($m['days_available']) : e(__('common.not_available')) ?></li>
                            </ul>
                            <?php if (!empty($m['images'])): ?>
                                <div style="margin-top: 1rem; border-top: 1px dashed var(--border-color); padding-top: 0.75rem;">
                                    <span style="font-size: 0.8rem; font-weight: 700; color: var(--text-muted); margin-bottom: 0.4rem; display: block;">
                                        <?= icon('image', 'icon-xs') ?> <?= $locale === 'ar' ? 'صور الإعاشة' : 'Meal Images' ?> (<?= count($m['images']) ?>)
                                    </span>
                                    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                                        <?php foreach ($m['images'] as $img): ?>
                                            <img src="<?= e($img['thumbnail_url'] ?? $img['url']) ?>" alt="<?= e($img['alt_ar'] ?? $m['name']) ?>" style="width: 60px; height: 50px; object-fit: cover; border-radius: var(--radius-sm); cursor: pointer; border: 1px solid var(--border-color);" onclick="openMediaLightbox('<?= e($img['detail_url'] ?? $img['url']) ?>', '<?= e(addslashes($img['alt_ar'] ?? $m['name'])) ?>', '<?= e(addslashes($img['caption_ar'] ?? '')) ?>')" loading="lazy">
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="card" style="padding: 3rem 2rem; text-align: center; color: var(--text-muted);">
                    <?= e(__('details.no_meals_data')) ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- 5. Services Tab -->
        <div id="tab-services" class="tab-pane" role="tabpanel" style="display: none;">
            <?php if (!empty($campaign['services'])): ?>
                <div class="specs-grid">
                    <?php foreach ($campaign['services'] as $s): ?>
                        <div class="card spec-card">
                            <h4 style="font-size: 1.15rem; margin-bottom: 0.5rem; color: var(--color-primary);"><?= e($s['name']) ?></h4>
                            <p style="font-size: 0.9rem; color: var(--text-muted);">
                                <?= !empty($s['details']) ? e($s['details']) : e(__('common.not_available')) ?>
                            </p>
                            <?php if (!empty($s['images'])): ?>
                                <div style="margin-top: 0.75rem; border-top: 1px dashed var(--border-color); padding-top: 0.5rem;">
                                    <span style="font-size: 0.8rem; font-weight: 700; color: var(--text-muted); margin-bottom: 0.4rem; display: block;">
                                        <?= icon('image', 'icon-xs') ?> <?= $locale === 'ar' ? 'صور الخدمة' : 'Service Images' ?> (<?= count($s['images']) ?>)
                                    </span>
                                    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                                        <?php foreach ($s['images'] as $img): ?>
                                            <img src="<?= e($img['thumbnail_url'] ?? $img['url']) ?>" alt="<?= e($img['alt_ar'] ?? $s['name']) ?>" style="width: 60px; height: 50px; object-fit: cover; border-radius: var(--radius-sm); cursor: pointer; border: 1px solid var(--border-color);" onclick="openMediaLightbox('<?= e($img['detail_url'] ?? $img['url']) ?>', '<?= e(addslashes($img['alt_ar'] ?? $s['name'])) ?>', '<?= e(addslashes($img['caption_ar'] ?? '')) ?>')" loading="lazy">
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="card" style="padding: 3rem 2rem; text-align: center; color: var(--text-muted);">
                    <?= e(__('details.no_services_data')) ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- 6. Trust & Provenance Tab -->
        <div id="tab-trust" class="tab-pane" role="tabpanel" style="display: none;">
            <div class="card" style="padding: 2.25rem;">
                <h3 style="font-size: 1.3rem; margin-bottom: 1rem; color: var(--color-primary);"><?= e(__('details.trust_tab')) ?></h3>
                <p style="font-size: 0.95rem; color: var(--text-muted); line-height: 1.65; margin-bottom: 1.75rem;">
                    <?= e(__('trust.field_level_notice')) ?>
                </p>

                <?php if (!empty($campaign['verification']['field_map'])): ?>
                    <div style="overflow-x: auto;">
                        <table class="comparison-table">
                            <thead>
                                <tr>
                                    <th>الحقل</th>
                                    <th>حالة التحقق</th>
                                    <th>المصدر</th>
                                    <th>تاريخ التحقق</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($campaign['verification']['field_map'] as $fKey => $fData): ?>
                                    <tr>
                                        <td><strong><?= e($fKey) ?></strong></td>
                                        <td><?= renderTrustBadge($fData['status'], null, true) ?></td>
                                        <td>
                                            <?php if (!empty($fData['source_organization']) || !empty($fData['source_name'])): ?>
                                                <?php $sWho = !empty($fData['source_organization']) ? $fData['source_organization'] : $fData['source_name']; ?>
                                                <?php if (!empty($fData['reference_url'])): ?>
                                                    <a href="<?= e($fData['reference_url']) ?>" target="_blank" rel="noopener noreferrer" class="source-link">
                                                        <span><?= e($sWho) ?></span>
                                                        <?= icon('external-link', 'source-svg') ?>
                                                    </a>
                                                <?php else: ?>
                                                    <?= e($sWho) ?>
                                                <?php endif; ?>
                                                <?php if ($fData['is_official']): ?>
                                                    <span class="badge badge-gold" style="font-size: 0.7rem; margin-inline-start: 0.25rem;">المصدر الرسمي</span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span style="color: var(--text-muted);"><?= e(__('common.not_available')) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= !empty($fData['verified_at']) ? date('Y-m-d', strtotime($fData['verified_at'])) : e(__('common.not_available')) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div style="color: var(--text-muted); font-size: 0.95rem;">
                        <?= e(__('empty_state.campaigns_desc')) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- 7. Company Profile & History Tab -->
        <div id="tab-company" class="tab-pane" role="tabpanel" style="display: none;">
            <div class="card" style="padding: 2.25rem;">
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1.25rem;">
                    <div>
                        <h3 style="font-size: 1.4rem; font-weight: 800; color: var(--color-primary); margin: 0 0 0.35rem;">
                            <?= e($campaign['company']['name']) ?>
                        </h3>
                        <div style="font-size: 0.9rem; color: var(--text-muted);">
                            <?php if (!empty($campaign['company']['establishment_date'])): ?>
                                <span><?= $locale === 'ar' ? 'تاريخ التأسيس: ' : 'Established: ' ?><strong><?= e($campaign['company']['establishment_date']) ?></strong></span>
                            <?php elseif (!empty($campaign['company']['establishment_year'])): ?>
                                <span><?= $locale === 'ar' ? 'سنة التأسيس: ' : 'Est. Year: ' ?><strong><?= (int)$campaign['company']['establishment_year'] ?>م</strong></span>
                            <?php endif; ?>
                            <?php if (!empty($campaign['company']['headquarters_city'])): ?>
                                <span style="margin-inline-start: 1rem;"><?= icon('map-pin', 'meta-icon') ?> <?= e($campaign['company']['headquarters_city']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div>
                        <?php if (!empty($campaign['company']['is_license_verified'])): ?>
                            <span class="badge badge-emerald" style="padding: 0.45rem 0.85rem; font-size: 0.85rem;">
                                <?= icon('shield-check', 'icon-xs') ?>
                                <span><?= $locale === 'ar' ? 'منشأة معتمدة ومرخصة رسمياً' : 'Officially Licensed & Verified' ?></span>
                            </span>
                        <?php else: ?>
                            <span class="badge badge-gold" style="padding: 0.45rem 0.85rem; font-size: 0.85rem;">
                                <?= icon('shield-alert', 'icon-xs') ?>
                                <span><?= $locale === 'ar' ? 'بيانات قيد التدقيق' : 'Under Verification' ?></span>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Company Overview & Heritage -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.75rem; margin-bottom: 2rem;">
                    <div>
                        <h4 style="font-size: 1.05rem; font-weight: 700; color: var(--color-primary); margin: 0 0 0.75rem; display: flex; align-items: center; gap: 0.4rem;">
                            <?= icon('file-text', 'icon-xs') ?>
                            <span><?= $locale === 'ar' ? 'النبذة التعريفية للمنشأة' : 'About the Company' ?></span>
                        </h4>
                        <div style="font-size: 0.95rem; color: var(--text-body); line-height: 1.7; background: var(--bg-surface-elevated, var(--bg-muted)); padding: 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--border-color);">
                            <?php 
                                $desc = ($locale === 'en' && !empty($campaign['company']['description_en'])) 
                                    ? $campaign['company']['description_en'] 
                                    : ($campaign['company']['description_ar'] ?? '');
                            ?>
                            <?= !empty($desc) ? nl2br(e($desc)) : '<span style="color: var(--text-muted);">' . ($locale === 'ar' ? 'النبذة التعريفية للمنشأة قيد الاستكمال والتوثيق.' : 'Company overview is being updated.') . '</span>' ?>
                        </div>
                    </div>

                    <div>
                        <h4 style="font-size: 1.05rem; font-weight: 700; color: var(--color-primary); margin: 0 0 0.75rem; display: flex; align-items: center; gap: 0.4rem;">
                            <?= icon('calendar', 'icon-xs') ?>
                            <span><?= $locale === 'ar' ? 'تاريخ المنشأة ومسيرتها في خدمة ضيوف الرحمن' : 'Heritage & Service History' ?></span>
                        </h4>
                        <div style="font-size: 0.95rem; color: var(--text-body); line-height: 1.7; background: var(--bg-surface-elevated, var(--bg-muted)); padding: 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--border-color);">
                            <?php 
                                $hist = ($locale === 'en' && !empty($campaign['company']['history_en'])) 
                                    ? $campaign['company']['history_en'] 
                                    : ($campaign['company']['history_ar'] ?? '');
                            ?>
                            <?= !empty($hist) ? nl2br(e($hist)) : '<span style="color: var(--text-muted);">' . ($locale === 'ar' ? 'السجل التاريخي للمنشأة وتطور خدماتها متاح للمواسم المسجلة أدناه.' : 'Historical records available in documented participations below.') . '</span>' ?>
                        </div>
                    </div>
                </div>

                <!-- Legal Licenses & Contact Grid -->
                <div style="background: var(--bg-muted); border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 1.5rem; margin-bottom: 2rem;">
                    <h4 style="font-size: 1rem; font-weight: 700; color: var(--color-primary); margin: 0 0 1rem; display: flex; align-items: center; gap: 0.4rem;">
                        <?= icon('shield-check', 'icon-xs') ?>
                        <span><?= $locale === 'ar' ? 'التراخيص النظامية وبيانات التواصل المعتمدة' : 'Regulatory Licenses & Official Contact' ?></span>
                    </h4>

                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem; font-size: 0.9rem;">
                        <div>
                            <span style="display: block; color: var(--text-muted); font-size: 0.78rem; margin-bottom: 0.2rem;"><?= $locale === 'ar' ? 'رقم ترخيص وزارة الحج والعمرة:' : 'Hajj Ministry License:' ?></span>
                            <strong style="font-variant-numeric: tabular-nums;"><?= e($campaign['company']['license_number'] ?: __('common.not_available')) ?></strong>
                        </div>

                        <div>
                            <span style="display: block; color: var(--text-muted); font-size: 0.78rem; margin-bottom: 0.2rem;"><?= $locale === 'ar' ? 'جهة إصدار الترخيص:' : 'Issuing Authority:' ?></span>
                            <span><?= e($campaign['company']['license_issuing_authority'] ?: __('common.not_available')) ?></span>
                        </div>

                        <?php if (!empty($campaign['company']['license_issue_date']) || !empty($campaign['company']['license_expiry_date'])): ?>
                            <div>
                                <span style="display: block; color: var(--text-muted); font-size: 0.78rem; margin-bottom: 0.2rem;"><?= $locale === 'ar' ? 'صلاحية الترخيص:' : 'License Validity:' ?></span>
                                <span style="font-variant-numeric: tabular-nums;"><?= e($campaign['company']['license_issue_date'] ?: '') ?> <?= (!empty($campaign['company']['license_issue_date']) && !empty($campaign['company']['license_expiry_date'])) ? '—' : '' ?> <?= e($campaign['company']['license_expiry_date'] ?: '') ?></span>
                            </div>
                        <?php endif; ?>

                        <div>
                            <span style="display: block; color: var(--text-muted); font-size: 0.78rem; margin-bottom: 0.2rem;"><?= $locale === 'ar' ? 'رقم السجل التجاري:' : 'Commercial Registration No:' ?></span>
                            <strong style="font-variant-numeric: tabular-nums;"><?= e($campaign['company']['commercial_registration_number'] ?: __('common.not_available')) ?></strong>
                        </div>

                        <?php if (!empty($campaign['company']['official_phone'])): ?>
                            <div>
                                <span style="display: block; color: var(--text-muted); font-size: 0.78rem; margin-bottom: 0.2rem;"><?= $locale === 'ar' ? 'الهاتف الرسمي:' : 'Official Phone:' ?></span>
                                <span style="direction: ltr; display: inline-block; font-variant-numeric: tabular-nums;"><?= e($campaign['company']['official_phone']) ?></span>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($campaign['company']['secondary_phone'])): ?>
                            <div>
                                <span style="display: block; color: var(--text-muted); font-size: 0.78rem; margin-bottom: 0.2rem;"><?= $locale === 'ar' ? 'الهاتف الثانوي:' : 'Secondary Phone:' ?></span>
                                <span style="direction: ltr; display: inline-block; font-variant-numeric: tabular-nums;"><?= e($campaign['company']['secondary_phone']) ?></span>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($campaign['company']['official_website_url'])): ?>
                            <div style="grid-column: 1 / -1;">
                                <span style="display: block; color: var(--text-muted); font-size: 0.78rem; margin-bottom: 0.2rem;"><?= $locale === 'ar' ? 'الموقع الإلكتروني الرسمي:' : 'Official Website:' ?></span>
                                <a href="<?= e($campaign['company']['official_website_url']) ?>" target="_blank" rel="noopener noreferrer" style="color: var(--color-primary); text-decoration: underline; word-break: break-all;">
                                    <?= e($campaign['company']['official_website_url']) ?> <?= icon('external-link', 'icon-xs') ?>
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Official Mobile Apps (if available) -->
                    <?php if (!empty($campaign['company']['app_store_android_url']) || !empty($campaign['company']['app_store_ios_url'])): ?>
                        <div style="margin-top: 1.25rem; padding-top: 1.25rem; border-top: 1px dashed var(--border-color); display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
                            <span style="font-weight: 700; color: var(--color-primary); font-size: 0.88rem;">
                                <?= $locale === 'ar' ? 'تطبيقات الجوال الرسمية للمنشأة:' : 'Official Mobile Apps:' ?>
                            </span>
                            <?php if (!empty($campaign['company']['app_store_android_url'])): ?>
                                <a href="<?= e($campaign['company']['app_store_android_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm" style="display: inline-flex; align-items: center; gap: 0.4rem;">
                                    <?= icon('external-link', 'icon-xs') ?>
                                    <span>Google Play (Android)</span>
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($campaign['company']['app_store_ios_url'])): ?>
                                <a href="<?= e($campaign['company']['app_store_ios_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm" style="display: inline-flex; align-items: center; gap: 0.4rem;">
                                    <?= icon('external-link', 'icon-xs') ?>
                                    <span>App Store (iOS)</span>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Documented Historical Season Participations -->
                <div>
                    <h4 style="font-size: 1.15rem; font-weight: 800; color: var(--color-primary); margin: 0 0 1rem; display: flex; align-items: center; gap: 0.5rem;">
                        <?= icon('calendar', 'icon-sm') ?>
                        <span><?= $locale === 'ar' ? 'سجل مشاركات مواسم الحج السابقة الموثقة' : 'Documented Historical Hajj Seasons' ?></span>
                    </h4>

                    <?php $participations = $campaign['company']['season_participations'] ?? []; ?>
                    <?php if (!empty($participations)): ?>
                        <div style="overflow-x: auto;">
                            <table class="comparison-table">
                                <thead>
                                    <tr>
                                        <th><?= $locale === 'ar' ? 'الموسم' : 'Season' ?></th>
                                        <th><?= $locale === 'ar' ? 'تصنيف الخدمة' : 'Category' ?></th>
                                        <th><?= $locale === 'ar' ? 'نبذة عن الخدمات المقدمة' : 'Services Overview' ?></th>
                                        <th><?= $locale === 'ar' ? 'حالة التوثيق' : 'Verification' ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($participations as $part): ?>
                                        <tr>
                                            <td>
                                                <strong style="color: var(--color-primary); font-variant-numeric: tabular-nums;">
                                                    <?= (int)$part['season_year'] ?>م
                                                </strong>
                                                <span style="font-size: 0.8rem; color: var(--text-muted); display: block;">
                                                    <?= ((int)$part['season_year'] - 579) ?>هـ
                                                </span>
                                            </td>
                                            <td>
                                                <strong><?= e($part['category_name_ar'] ?: ($locale === 'ar' ? 'عام' : 'General')) ?></strong>
                                            </td>
                                            <td style="line-height: 1.5; font-size: 0.9rem;">
                                                <?php 
                                                    $pNotes = ($locale === 'en' && !empty($part['historical_notes_en'])) 
                                                        ? $part['historical_notes_en'] 
                                                        : ($part['historical_notes_ar'] ?? '');
                                                ?>
                                                <?= !empty($pNotes) ? e($pNotes) : '<span style="color: var(--text-muted);">' . ($locale === 'ar' ? 'مشاركة موثقة بسجلات الحج.' : 'Documented participation.') . '</span>' ?>
                                            </td>
                                            <td>
                                                <?php if (($part['verification_status'] ?? '') === 'verified'): ?>
                                                    <span class="badge badge-emerald" style="font-size: 0.75rem;">
                                                        <?= icon('check', 'icon-xs') ?> <?= $locale === 'ar' ? 'موثق رسمياً' : 'Verified' ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge badge-gold" style="font-size: 0.75rem;">
                                                        <?= $locale === 'ar' ? 'قيد التحقق' : 'Under Review' ?>
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div style="background: var(--bg-muted); border: 1px dashed var(--border-color); border-radius: var(--radius-md); padding: 1.5rem; text-align: center; color: var(--text-muted); font-size: 0.92rem;">
                            <?= $locale === 'ar' 
                                ? 'لا توجد مشاركات مواسم سابقة مسجلة وموثقة لهذه المنشأة في قاعدة البيانات حالياً.' 
                                : 'No documented previous season participations are on file for this company currently.' ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Approved Reviews & Ratings Section -->
                <?php if ($reviewsPayload !== null): ?>
                    <?php
                        $revEnabled = !empty($reviewsPayload['reviews_enabled']);
                        $revSummary = $reviewsPayload['summary'] ?? ['average_rating' => null, 'approved_count' => 0, 'distribution' => []];
                        $revItems = $reviewsPayload['items'] ?? [];
                        $revPagination = $reviewsPayload['pagination'] ?? ['current_page' => 1, 'total_pages' => 0];
                        $myReview = $reviewsPayload['my_review'] ?? null;
                        $canSubmitReview = !empty($reviewsPayload['can_submit']);
                        $eligReason = $reviewsPayload['eligibility_reason'] ?? null;

                        $revStatusBadgeMap = [
                            'pending_moderation' => ['label' => __('reviews.status_pending_moderation'), 'bg' => 'rgba(217, 119, 6, 0.12)', 'color' => '#b45309', 'border' => 'rgba(217, 119, 6, 0.35)'],
                            'approved'           => ['label' => __('reviews.status_approved'), 'bg' => 'rgba(5, 150, 105, 0.12)', 'color' => '#065f46', 'border' => 'rgba(5, 150, 105, 0.35)'],
                            'rejected'           => ['label' => __('reviews.status_rejected'), 'bg' => 'rgba(220, 38, 38, 0.12)', 'color' => '#991b1b', 'border' => 'rgba(220, 38, 38, 0.35)'],
                            'archived'           => ['label' => __('reviews.status_archived'), 'bg' => 'rgba(100, 116, 139, 0.14)', 'color' => '#475569', 'border' => 'rgba(100, 116, 139, 0.35)'],
                        ];
                    ?>
                    <section id="campaign-reviews" class="card" style="margin-top: 2rem; padding: 1.75rem; border-radius: var(--radius-lg); border: 1px solid var(--color-border);">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; flex-wrap: wrap; margin-bottom: 1.25rem; padding-bottom: 1rem; border-bottom: 1px solid var(--color-border-light, var(--color-border));">
                            <div>
                                <h2 style="margin: 0 0 0.25rem; font-size: 1.35rem; font-weight: 800; color: var(--color-primary);">
                                    <?= e(__('reviews.section_title')) ?>
                                </h2>
                                <p style="margin: 0; font-size: 0.88rem; color: var(--text-muted);">
                                    <?= e(__('reviews.section_subtitle')) ?>
                                </p>
                            </div>
                            <span class="badge badge-gold" style="font-size: 0.85rem;">
                                <?= (int)$revSummary['approved_count'] ?> <?= e(__('reviews.total_reviews')) ?>
                            </span>
                        </div>

                        <?php if ($reviewFlashSuccess): ?>
                            <div role="status" style="margin-bottom: 1.25rem; padding: 0.9rem 1.1rem; border-radius: var(--radius-md); background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.32); color: #065f46; font-weight: 600; font-size: 0.9rem;">
                                <?= e($reviewFlashSuccess) ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($reviewFlashError): ?>
                            <div role="alert" style="margin-bottom: 1.25rem; padding: 0.9rem 1.1rem; border-radius: var(--radius-md); background: rgba(220, 38, 38, 0.1); border: 1px solid rgba(220, 38, 38, 0.3); color: #991b1b; font-weight: 600; font-size: 0.9rem;">
                                <?= e($reviewFlashError) ?>
                            </div>
                        <?php endif; ?>

                        <!-- Rating Summary & Distribution -->
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1.5rem; margin-bottom: 1.75rem; padding: 1.25rem; background: var(--surface-bg, rgba(24, 71, 52, 0.03)); border-radius: var(--radius-md); border: 1px solid var(--color-border-light, var(--color-border));">
                            <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center;">
                                <div style="font-size: 2.6rem; font-weight: 800; color: var(--color-primary); line-height: 1;">
                                    <?= $revSummary['average_rating'] !== null ? number_format((float)$revSummary['average_rating'], 1) : '—' ?>
                                </div>
                                <div style="margin: 0.45rem 0; font-size: 1.15rem; color: #d97706; letter-spacing: 2px;" aria-label="<?= e(__('reviews.average_rating')) ?>">
                                    <?php
                                        $avgRounded = $revSummary['average_rating'] !== null ? (int)round((float)$revSummary['average_rating']) : 0;
                                        for ($s = 1; $s <= 5; $s++) {
                                            echo $s <= $avgRounded ? '★' : '☆';
                                        }
                                    ?>
                                </div>
                                <div style="font-size: 0.85rem; color: var(--text-muted); font-weight: 600;">
                                    <?= (int)$revSummary['approved_count'] ?> <?= e(__('reviews.total_reviews')) ?>
                                </div>
                            </div>

                            <div style="display: flex; flex-direction: column; gap: 0.45rem; justify-content: center;">
                                <?php foreach ($revSummary['distribution'] as $star => $dist): ?>
                                    <div style="display: flex; align-items: center; gap: 0.65rem; font-size: 0.84rem;">
                                        <span style="min-width: 56px; font-weight: 700; color: var(--text-primary);"><?= (int)$star ?> ★</span>
                                        <div style="flex: 1; height: 8px; border-radius: 999px; background: rgba(148, 163, 184, 0.25); overflow: hidden;">
                                            <div style="width: <?= (float)$dist['percentage'] ?>%; height: 100%; background: var(--color-gold, #c9a24b); border-radius: 999px;"></div>
                                        </div>
                                        <span style="min-width: 34px; text-align: end; color: var(--text-muted); font-weight: 600;"><?= (int)$dist['count'] ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- User's Own Review Management Card -->
                        <?php if ($myReview !== null): ?>
                            <?php
                                $mySt = $revStatusBadgeMap[$myReview['status']] ?? $revStatusBadgeMap['pending_moderation'];
                            ?>
                            <div style="margin-bottom: 1.5rem; padding: 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--color-primary); background: rgba(24, 71, 52, 0.04);">
                                <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; flex-wrap: wrap; margin-bottom: 0.75rem;">
                                    <strong style="color: var(--color-primary); font-size: 1rem;"><?= e(__('reviews.your_review')) ?></strong>
                                    <span style="padding: 0.25rem 0.65rem; border-radius: 999px; font-size: 0.78rem; font-weight: 700; background: <?= $mySt['bg'] ?>; color: <?= $mySt['color'] ?>; border: 1px solid <?= $mySt['border'] ?>;">
                                        <?= e($mySt['label']) ?>
                                    </span>
                                </div>
                                <div style="color: #d97706; font-size: 1.05rem; margin-bottom: 0.4rem;">
                                    <?= str_repeat('★', (int)$myReview['rating']) . str_repeat('☆', 5 - (int)$myReview['rating']) ?>
                                </div>
                                <?php if (!empty($myReview['review_title'])): ?>
                                    <div style="font-weight: 700; margin-bottom: 0.35rem; color: var(--text-primary);"><?= e($myReview['review_title']) ?></div>
                                <?php endif; ?>
                                <p style="margin: 0 0 1rem; color: var(--text-secondary, var(--text-primary)); line-height: 1.65;"><?= nl2br(e($myReview['review_text'])) ?></p>

                                <?php if (!empty($myReview['can_edit']) && $revEnabled): ?>
                                    <details style="margin-bottom: 0.75rem;">
                                        <summary style="cursor: pointer; font-weight: 700; color: var(--color-primary); font-size: 0.9rem;"><?= e(__('reviews.edit_review')) ?></summary>
                                        <form method="POST" action="<?= current_url() ?>#campaign-reviews" style="margin-top: 0.9rem; display: flex; flex-direction: column; gap: 0.85rem;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="review_action" value="update">
                                            <input type="hidden" name="review_id" value="<?= (int)$myReview['id'] ?>">
                                            <div>
                                                <label style="display: block; font-size: 0.85rem; font-weight: 700; margin-bottom: 0.3rem;"><?= e(__('reviews.rating_label')) ?></label>
                                                <select name="rating" required class="form-input" style="max-width: 220px; padding: 0.55rem 0.75rem; border-radius: var(--radius-sm); border: 1px solid var(--color-border); background: var(--color-background); color: var(--text-primary);">
                                                    <?php for ($s = 5; $s >= 1; $s--): ?>
                                                        <option value="<?= $s ?>" <?= (int)$myReview['rating'] === $s ? 'selected' : '' ?>><?= $s ?> ★</option>
                                                    <?php endfor; ?>
                                                </select>
                                            </div>
                                            <div>
                                                <label style="display: block; font-size: 0.85rem; font-weight: 700; margin-bottom: 0.3rem;"><?= e(__('reviews.title_label')) ?></label>
                                                <input type="text" name="review_title" maxlength="150" value="<?= e($myReview['review_title'] ?? '') ?>" class="form-input" style="width: 100%; padding: 0.6rem 0.8rem; border-radius: var(--radius-sm); border: 1px solid var(--color-border); background: var(--color-background); color: var(--text-primary);">
                                            </div>
                                            <div>
                                                <label style="display: block; font-size: 0.85rem; font-weight: 700; margin-bottom: 0.3rem;"><?= e(__('reviews.comment_label')) ?> *</label>
                                                <textarea name="review_text" rows="3" minlength="10" maxlength="2000" required class="form-input" style="width: 100%; padding: 0.65rem 0.8rem; border-radius: var(--radius-sm); border: 1px solid var(--color-border); background: var(--color-background); color: var(--text-primary);"><?= e($myReview['review_text']) ?></textarea>
                                            </div>
                                            <div style="font-size: 0.8rem; color: var(--text-muted);"><?= e(__('reviews.moderation_notice')) ?></div>
                                            <div>
                                                <button type="submit" class="btn btn-primary" style="padding: 0.6rem 1.2rem; font-size: 0.88rem;"><?= e(__('reviews.update_btn')) ?></button>
                                            </div>
                                        </form>
                                    </details>
                                <?php endif; ?>

                                <?php if (!empty($myReview['can_delete'])): ?>
                                    <form method="POST" action="<?= current_url() ?>#campaign-reviews" onsubmit="return confirm('<?= e(addslashes(__('reviews.delete_confirm'))) ?>');" style="display: inline;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="review_action" value="delete">
                                        <input type="hidden" name="review_id" value="<?= (int)$myReview['id'] ?>">
                                        <button type="submit" style="background: transparent; border: 1px solid rgba(220, 38, 38, 0.35); color: #dc2626; padding: 0.4rem 0.9rem; border-radius: var(--radius-sm); font-size: 0.82rem; font-weight: 700; cursor: pointer;">
                                            <?= e(__('reviews.delete_btn')) ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php elseif (!$revEnabled): ?>
                            <div style="margin-bottom: 1.5rem; padding: 0.85rem 1rem; border-radius: var(--radius-md); background: rgba(100, 116, 139, 0.1); color: var(--text-muted); font-size: 0.88rem;">
                                <?= e(__('reviews.disabled_notice')) ?>
                            </div>
                        <?php elseif ($canSubmitReview): ?>
                            <form method="POST" action="<?= current_url() ?>#campaign-reviews" style="margin-bottom: 1.75rem; padding: 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--color-border); background: var(--color-background); display: flex; flex-direction: column; gap: 0.9rem;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="review_action" value="create">
                                <h3 style="margin: 0; font-size: 1.05rem; font-weight: 800; color: var(--color-primary);"><?= e(__('reviews.write_review')) ?></h3>

                                <div>
                                    <label for="review_rating" style="display: block; font-size: 0.86rem; font-weight: 700; margin-bottom: 0.35rem;"><?= e(__('reviews.rating_label')) ?> *</label>
                                    <select id="review_rating" name="rating" required class="form-input" style="max-width: 220px; padding: 0.6rem 0.85rem; border-radius: var(--radius-sm); border: 1px solid var(--color-border); background: var(--bg-surface, #fff); color: var(--text-primary);">
                                        <?php for ($s = 5; $s >= 1; $s--): ?>
                                            <option value="<?= $s ?>" <?= (int)$reviewFormValues['rating'] === $s ? 'selected' : '' ?>><?= $s ?> ★</option>
                                        <?php endfor; ?>
                                    </select>
                                </div>

                                <div>
                                    <label for="review_title" style="display: block; font-size: 0.86rem; font-weight: 700; margin-bottom: 0.35rem;"><?= e(__('reviews.title_label')) ?></label>
                                    <input type="text" id="review_title" name="review_title" maxlength="150" value="<?= e($reviewFormValues['review_title']) ?>" placeholder="<?= e(__('reviews.title_placeholder')) ?>" class="form-input" style="width: 100%; padding: 0.65rem 0.85rem; border-radius: var(--radius-sm); border: 1px solid var(--color-border); background: var(--bg-surface, #fff); color: var(--text-primary);">
                                </div>

                                <div>
                                    <label for="review_text" style="display: block; font-size: 0.86rem; font-weight: 700; margin-bottom: 0.35rem;"><?= e(__('reviews.comment_label')) ?> *</label>
                                    <textarea id="review_text" name="review_text" rows="3" minlength="10" maxlength="2000" required placeholder="<?= e(__('reviews.comment_placeholder')) ?>" class="form-input" style="width: 100%; padding: 0.7rem 0.85rem; border-radius: var(--radius-sm); border: 1px solid var(--color-border); background: var(--bg-surface, #fff); color: var(--text-primary);"><?= e($reviewFormValues['review_text']) ?></textarea>
                                </div>

                                <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap;">
                                    <span style="font-size: 0.8rem; color: var(--text-muted);"><?= e(__('reviews.moderation_notice')) ?></span>
                                    <button type="submit" class="btn btn-primary" style="padding: 0.65rem 1.35rem; font-weight: 700;">
                                        <?= e(__('reviews.submit_btn')) ?>
                                    </button>
                                </div>
                            </form>
                        <?php elseif ($eligReason === 'login_required'): ?>
                            <div style="margin-bottom: 1.5rem; padding: 0.9rem 1.1rem; border-radius: var(--radius-md); background: rgba(24, 71, 52, 0.05); border: 1px solid var(--color-border); display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap;">
                                <span style="font-size: 0.9rem; color: var(--text-muted);"><?= e(__('reviews.login_to_review')) ?></span>
                                <a href="<?= base_url('website/auth/login.php') ?>" class="btn btn-primary" style="padding: 0.5rem 1rem; font-size: 0.85rem;"><?= e(__('nav.login')) ?></a>
                            </div>
                        <?php elseif ($eligReason === 'pilgrim_only' || $eligReason === 'own_campaign_forbidden'): ?>
                            <div style="margin-bottom: 1.5rem; padding: 0.85rem 1rem; border-radius: var(--radius-md); background: rgba(100, 116, 139, 0.08); color: var(--text-muted); font-size: 0.88rem;">
                                <?= e(__('reviews.pilgrim_only_notice')) ?>
                            </div>
                        <?php endif; ?>

                        <!-- Approved Reviews List -->
                        <?php if (empty($revItems)): ?>
                            <div style="text-align: center; padding: 2rem 1rem; color: var(--text-muted);">
                                <div style="font-weight: 700; color: var(--text-primary); margin-bottom: 0.3rem;"><?= e(__('reviews.empty_title')) ?></div>
                                <div style="font-size: 0.88rem;"><?= e(__('reviews.empty_desc')) ?></div>
                            </div>
                        <?php else: ?>
                            <div style="display: flex; flex-direction: column; gap: 1rem;">
                                <?php foreach ($revItems as $rev): ?>
                                    <article style="padding: 1.1rem 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--color-border-light, var(--color-border)); background: var(--color-background);">
                                        <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; flex-wrap: wrap; margin-bottom: 0.45rem;">
                                            <div style="font-weight: 700; color: var(--text-primary);"><?= e($rev['reviewer_name']) ?></div>
                                            <div style="display: flex; align-items: center; gap: 0.75rem;">
                                                <span style="color: #d97706; font-size: 0.95rem;" aria-label="<?= (int)$rev['rating'] ?>/5">
                                                    <?= str_repeat('★', (int)$rev['rating']) . str_repeat('☆', 5 - (int)$rev['rating']) ?>
                                                </span>
                                                <?php if (!empty($rev['created_at'])): ?>
                                                    <time style="font-size: 0.78rem; color: var(--text-muted);"><?= e(substr((string)$rev['created_at'], 0, 10)) ?></time>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <?php if (!empty($rev['review_title'])): ?>
                                            <h4 style="margin: 0 0 0.35rem; font-size: 0.96rem; font-weight: 700; color: var(--color-primary);"><?= e($rev['review_title']) ?></h4>
                                        <?php endif; ?>
                                        <p style="margin: 0; font-size: 0.9rem; line-height: 1.65; color: var(--text-secondary, var(--text-primary));"><?= nl2br(e($rev['review_text'])) ?></p>
                                    </article>
                                <?php endforeach; ?>
                            </div>

                            <?php if ((int)$revPagination['total_pages'] > 1): ?>
                                <div style="display: flex; justify-content: center; gap: 0.5rem; margin-top: 1.25rem; flex-wrap: wrap;">
                                    <?php for ($p = 1; $p <= (int)$revPagination['total_pages']; $p++): ?>
                                        <a href="<?= base_url('website/campaigns/details.php?id=' . $id . '&reviews_page=' . $p) ?>#campaign-reviews"
                                           style="padding: 0.35rem 0.75rem; border-radius: var(--radius-sm); border: 1px solid var(--color-border); text-decoration: none; font-weight: 700; font-size: 0.85rem; <?= $p === (int)$revPagination['current_page'] ? 'background: var(--color-primary); color: #fff;' : 'color: var(--text-primary);' ?>">
                                            <?= $p ?>
                                        </a>
                                    <?php endfor; ?>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </section>
                <?php endif; ?>

                <!-- Informational Platform Disclaimer -->
                <div style="margin-top: 2rem; background: rgba(24, 71, 52, 0.04); border: 1px solid rgba(24, 71, 52, 0.15); border-radius: var(--radius-md); padding: 1rem 1.25rem; display: flex; align-items: center; gap: 0.75rem;">
                    <div style="color: var(--color-primary); flex-shrink: 0;">
                        <?= icon('shield-check', 'icon-sm') ?>
                    </div>
                    <div style="font-size: 0.85rem; color: var(--text-muted); line-height: 1.55;">
                        <?= $locale === 'ar' 
                            ? 'منصة حجك منصة معلوماتية مستقلة لاستعراض ومقارنة خدمات الحج المرخصة، ولا تقدم خدمات الحجز الداخلي أو السداد المالي.' 
                            : 'Hajjk is an independent informational platform for browsing and comparing licensed Hajj services. It does not provide internal booking or financial transactions.' ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Public Media Lightbox Modal -->
<div id="mediaLightboxModal" style="display: none; position: fixed; inset: 0; z-index: 99999; background: rgba(0,0,0,0.88); backdrop-filter: blur(6px); align-items: center; justify-content: center; padding: 1.5rem;" onclick="closeMediaLightbox()">
    <div style="position: relative; max-width: 90vw; max-height: 90vh; text-align: center;" onclick="event.stopPropagation()">
        <button type="button" onclick="closeMediaLightbox()" style="position: absolute; top: -45px; inset-inline-end: 0; background: none; border: none; color: #fff; font-size: 2rem; cursor: pointer; line-height: 1;" title="<?= $locale === 'ar' ? 'إغلاق' : 'Close' ?>">&times;</button>
        <img id="mediaLightboxImg" src="" alt="" style="max-width: 100%; max-height: 78vh; object-fit: contain; border-radius: 8px; box-shadow: 0 10px 30px rgba(0,0,0,0.5);">
        <div id="mediaLightboxCaption" style="color: #f1f5f9; font-size: 0.95rem; margin-top: 0.75rem; font-weight: 600;"></div>
    </div>
</div>

<script>
function switchDetailTab(tabId, btn) {
    document.querySelectorAll('.tab-pane').forEach(p => p.style.display = 'none');
    document.querySelectorAll('.tab-btn').forEach(b => {
        b.classList.remove('active');
        b.setAttribute('aria-selected', 'false');
    });
    const target = document.getElementById(tabId);
    if (target) target.style.display = 'block';
    btn.classList.add('active');
    btn.setAttribute('aria-selected', 'true');
}

function openMediaLightbox(url, alt, caption) {
    var modal = document.getElementById('mediaLightboxModal');
    var img = document.getElementById('mediaLightboxImg');
    var cap = document.getElementById('mediaLightboxCaption');
    if (modal && img) {
        img.src = url;
        img.alt = alt || '';
        if (cap) {
            cap.textContent = caption || alt || '';
        }
        modal.style.display = 'flex';
    }
}

function closeMediaLightbox() {
    var modal = document.getElementById('mediaLightboxModal');
    if (modal) modal.style.display = 'none';
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeMediaLightbox();
});
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>