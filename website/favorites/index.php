<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/bootstrap.php';
require_once dirname(__DIR__, 2) . '/backend/repositories/FavoriteRepository.php';
require_once dirname(__DIR__, 2) . '/backend/services/CampaignService.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Lang\I18n;
use HajjPlatform\Repositories\FavoriteRepository;
use HajjPlatform\Services\CampaignService;

// Ensure authenticated user (Pilgrim)
$user = require_auth();
$userId = (int)$user['id'];

$locale = I18n::getLocale();
$isRtl = I18n::isRtl();

$pageTitle = $isRtl ? 'حملاتي المفضلة' : 'My Saved Campaigns';
require_once dirname(__DIR__) . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/campaign_card.php';

$favRepo = new FavoriteRepository();
$campaignService = new CampaignService();

$favRows = $favRepo->listFavorites($userId);
$formattedCampaigns = [];
foreach ($favRows as $row) {
    $formattedCampaigns[] = $campaignService->formatPublicSummary($row, $locale);
}
$favCount = count($formattedCampaigns);

$flash = Session::get('favorite_flash');
if ($flash) {
    Session::remove('favorite_flash');
}
?>

<div class="container section-py">
    <!-- Breadcrumb & Header Unit -->
    <div style="margin-bottom: 2rem;">
        <nav class="breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumbs' ?>" style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.88rem; color: var(--color-muted); margin-bottom: 0.75rem;">
            <a href="<?= base_url('website/index.php') ?>" style="color: var(--color-muted); text-decoration: none;"><?= $isRtl ? 'الرئيسية' : 'Home' ?></a>
            <span>/</span>
            <a href="<?= base_url('website/account/index.php') ?>" style="color: var(--color-muted); text-decoration: none;"><?= $isRtl ? 'حسابي' : 'My Account' ?></a>
            <span>/</span>
            <span style="color: var(--color-primary); font-weight: 600;"><?= $isRtl ? 'حملاتي المفضلة' : 'My Favorites' ?></span>
        </nav>

        <div style="display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 1rem; border-bottom: 1px solid var(--color-border); padding-bottom: 1.25rem;">
            <div>
                <div style="display: flex; align-items: center; gap: 0.65rem; margin-bottom: 0.35rem;">
                    <div style="display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 50%; background: rgba(220, 38, 38, 0.1); color: #dc2626;">
                        <?= icon('heart', 'icon-sm') ?>
                    </div>
                    <h1 style="font-size: clamp(1.5rem, 3vw, 1.85rem); font-weight: 800; margin: 0; color: var(--color-text);">
                        <?= $isRtl ? 'حملاتي المفضلة' : 'My Saved Campaigns' ?>
                    </h1>
                </div>
                <p style="margin: 0; color: var(--color-muted); font-size: 0.92rem;">
                    <?= $isRtl ? 'قائمتك الشخصية بالحملات المعتمدة والمحفوظة للمقارنة والرجوع إليها بسهولة.' : 'Your personal list of approved campaigns saved for comparison and quick access.' ?>
                </p>
            </div>

            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <span class="badge" style="background: rgba(24, 71, 52, 0.08); color: var(--color-primary); border: 1px solid rgba(24, 71, 52, 0.2); font-weight: 700; padding: 0.4rem 0.85rem; border-radius: 999px; font-size: 0.88rem;">
                    <?= $isRtl ? $favCount . ' حملات محفوظة' : $favCount . ' Saved' ?>
                </span>
                <a href="<?= base_url('website/campaigns/index.php') ?>" class="btn btn-outline btn-sm">
                    <?= icon('search', 'icon-xs') ?>
                    <span><?= $isRtl ? 'استعراض المزيد من الحملات' : 'Browse More Campaigns' ?></span>
                </a>
            </div>
        </div>
    </div>

    <!-- Flash Message -->
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type'] ?? 'info') ?>" style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
            <?= icon('check-circle', 'icon-sm') ?>
            <span><?= e($flash['message'] ?? '') ?></span>
        </div>
    <?php endif; ?>

    <!-- Main Grid / Empty State -->
    <?php if (empty($formattedCampaigns)): ?>
        <div class="card" style="padding: 4rem 2rem; text-align: center; border-radius: var(--radius-lg); background: var(--color-surface); margin: 2rem 0; border: 1px dashed var(--color-border);">
            <div style="display: inline-flex; align-items: center; justify-content: center; width: 68px; height: 68px; border-radius: 50%; background: rgba(220, 38, 38, 0.08); color: #dc2626; margin-bottom: 1.25rem;">
                <?= icon('heart', 'icon-lg') ?>
            </div>
            <h2 style="font-size: 1.35rem; font-weight: 700; margin: 0 0 0.5rem; color: var(--color-text);">
                <?= $isRtl ? 'لا توجد حملات في المفضلة حالياً' : 'No Saved Campaigns Yet' ?>
            </h2>
            <p style="color: var(--color-muted); max-width: 480px; margin: 0 auto 1.75rem; font-size: 0.95rem; line-height: 1.6;">
                <?= $isRtl ? 'يمكنك استعراض دليل حملات الحج وحفظ الحملات التي تهمك بالنقر على أيقونة القلب للرجوع إليها ومقارنتها في أي وقت.' : 'Explore verified Hajj campaigns and click the heart icon on any card to save it for easy review and comparison.' ?>
            </p>
            <a href="<?= base_url('website/campaigns/index.php') ?>" class="btn btn-primary">
                <?= icon('search', 'icon-sm') ?>
                <span><?= $isRtl ? 'استعراض دليل الحملات' : 'Explore Campaigns' ?></span>
            </a>
        </div>
    <?php else: ?>
        <div class="campaigns-grid">
            <?php foreach ($formattedCampaigns as $camp): ?>
                <?= renderCampaignCard($camp, $locale, true) ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Comparison Floating Bar -->
<div id="compare-tray" class="compare-tray" style="display: none;" aria-live="polite">
    <div class="container compare-tray-inner">
        <div class="compare-tray-info">
            <span class="compare-tray-count" id="compare-tray-count">0</span>
            <span class="compare-tray-label"><?= $isRtl ? 'حملات محددة للمقارنة' : 'campaigns selected for comparison' ?></span>
        </div>
        <div class="compare-tray-actions">
            <button type="button" class="btn btn-sm btn-outline-light" id="compare-tray-clear">
                <?= $isRtl ? 'إلغاء التحديد' : 'Clear' ?>
            </button>
            <a href="<?= base_url('website/compare/index.php') ?>" class="btn btn-sm btn-primary" id="compare-tray-submit">
                <?= $isRtl ? 'مقارنة الآن' : 'Compare Now' ?>
            </a>
        </div>
    </div>
</div>

<script src="<?= base_url('website/js/main.js') ?>" defer></script>
<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>

