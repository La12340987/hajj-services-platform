<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/backend/bootstrap.php';
require_once dirname(__DIR__) . '/includes/icons.php';
require_once dirname(__DIR__) . '/includes/trust_badge.php';
require_once dirname(__DIR__) . '/includes/empty_state.php';

use HajjPlatform\Services\CampaignService;
use HajjPlatform\Lang\I18n;

$id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;
$campaignService = new CampaignService();
$campaign = $id > 0 ? $campaignService->getPublicDetails($id) : null;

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

    <!-- Campaign Header Banner -->
    <div class="card campaign-details-header">
        <div class="campaign-header-grid">
            <div>
                <div style="display: flex; gap: 0.5rem; align-items: center; margin-bottom: 0.75rem; flex-wrap: wrap;">
                    <span class="badge badge-gold"><?= e($campaign['category']['name'] ?? __('common.not_available')) ?></span>
                    <span class="badge badge-emerald"><?= e(__('season.badge', ['year' => $campaign['season_year']])) ?></span>
                    <?= renderTrustBadge($campaign['verification']['summary_status'], null, true) ?>
                </div>

                <h1 style="font-size: clamp(1.85rem, 3.5vw, 2.5rem); margin-bottom: 0.5rem; font-weight: 800; color: var(--color-primary);">
                    <?= e($campaign['name']) ?>
                </h1>

                <div style="font-size: 1.1rem; color: var(--text-muted); font-weight: 600; margin-bottom: 1.25rem;">
                    <?= e(__('details.company')) ?>: <span style="color: var(--text-primary); font-weight: 700;"><?= e($campaign['company']['name']) ?></span>
                    <?php if ($campaign['company']['is_license_verified']): ?>
                        <span class="badge badge-emerald" style="font-size: 0.75rem; margin-inline-start: 0.5rem;">
                            <?= icon('check', 'icon-sm') ?> ترخيص موثق: <?= e($campaign['company']['license_number']) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <div style="display: flex; gap: 1.5rem; font-size: 0.88rem; flex-wrap: wrap; color: var(--text-muted);">
                    <div>
                        <strong><?= e(__('details.permit')) ?>:</strong>
                        <span style="color: var(--text-primary); font-weight: 600;"><?= !empty($campaign['permit']['number']) ? e($campaign['permit']['number']) : e(__('common.not_available')) ?></span>
                        <?= renderTrustBadge($campaign['permit']['is_verified'] ? 'verified' : 'under_verification', null, true) ?>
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
                <div style="font-size: 0.88rem; font-weight: 700; color: var(--text-muted); margin-bottom: 0.5rem;"><?= e(__('details.price_title')) ?></div>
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
                    <?php if ($campaign['external_registration']['is_available']): ?>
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
                    <?= e(__('trust.field_level_notice') ?? 'يتم توثيق كل معلومة وفق سجلات التحقق والمصادر المعلنة.') ?>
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
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>