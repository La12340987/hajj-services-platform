<?php
declare(strict_types=1);

require_once __DIR__ . '/icons.php';

use HajjPlatform\Lang\I18n;

$locale = I18n::getLocale();
$isRtl = I18n::isRtl();
$otherLang = $locale === 'ar' ? 'en' : 'ar';
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);

// Fetch sanitized platform contact email (NULL default, dev email never exposed)
$pdo = \HajjPlatform\Core\Database::getConnection();
$stmtEmail = $pdo->query("SELECT value FROM settings WHERE `key` = 'platform_contact_email' LIMIT 1");
$platformEmail = $stmtEmail->fetchColumn();
?>
    </main>

    <!-- Floating Campaign Comparison Tray -->
    <div id="compare-tray" class="compare-floating-tray" style="display: none;" role="region" aria-label="Comparison Tray">
        <div class="container compare-tray-flex">
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <span class="compare-tray-badge" id="compare-count-badge" aria-live="polite">0</span>
                <span style="font-weight: 700; font-size: 0.92rem;" id="compare-tray-label"><?= e(__('catalog.compare_tray_title')) ?></span>
            </div>
            <div style="display: flex; gap: 0.5rem; align-items: center;">
                <button type="button" id="compare-clear-btn" class="btn btn-outline btn-sm" aria-label="<?= e(__('catalog.clear_filters') ?? 'مسح الكل') ?>"><?= e(__('common.close')) ?></button>
                <a href="<?= base_url('website/compare/index.php') ?>" id="compare-launch-btn" class="btn btn-primary btn-sm disabled" aria-disabled="true" data-compare-url="<?= base_url('website/compare/index.php') ?>" data-label-template="<?= e(__('catalog.compare_btn', ['count' => ':count'])) ?>">
                    <?= e(__('catalog.compare_btn', ['count' => 0])) ?>
                </a>
            </div>
        </div>
    </div>


    <!-- Structured 4-Column Footer (Correction #5: No Prominent Technical Health Link) -->
    <footer class="site-footer">
        <div class="container">
            <div class="footer-grid-4">
                <!-- Column 1: Brand & Mission -->
                <div>
                    <div class="brand-logo" style="margin-bottom: 1rem;">
                        <?php $footerLogo = get_platform_logo_url(); ?>
                        <?php if (!empty($footerLogo)): ?>
                            <img src="<?= base_url($footerLogo) ?>" alt="<?= e(get_platform_name($locale)) ?>" style="max-height: 40px; width: auto; object-fit: contain;">
                        <?php else: ?>
                            <div class="brand-icon-box" style="width: 40px; height: 40px;">
                                <?php $footerIcon = get_platform_icon_url(); ?>
                                <?php if (!empty($footerIcon)): ?>
                                    <img src="<?= base_url($footerIcon) ?>" alt="" style="width: 24px; height: 24px; object-fit: contain;">
                                <?php else: ?>
                                    <?= icon('kaaba', 'icon-md') ?>
                                <?php endif; ?>
                            </div>
                            <div class="brand-text">
                                <div class="brand-title" style="font-size: 1.35rem;"><?= e(get_platform_name($locale)) ?></div>
                            </div>
                        <?php endif; ?>
                    </div>
                    <p style="font-size: 0.9rem; line-height: 1.7; margin-bottom: 1.25rem; color: var(--text-muted);">
                        <?= e(get_platform_descriptor($locale)) ?>
                    </p>
                    <span class="badge badge-emerald">
                        <?= icon('check', 'icon-sm') ?> <?= e(get_current_hajj_season_badge($locale)) ?>
                    </span>
                </div>

                <!-- Column 2: Explore -->
                <div>
                    <h4 class="footer-col-title"><?= e(__('footer.quick_links')) ?></h4>
                    <ul class="footer-links-list">
                        <li><a href="<?= base_url('website/campaigns/index.php') ?>"><?= e(__('nav.campaigns')) ?></a></li>
                        <li><a href="<?= base_url('website/accommodation/index.php') ?>"><?= e(__('nav.accommodation')) ?></a></li>
                        <li><a href="<?= base_url('website/transportation/index.php') ?>"><?= e(__('nav.transportation')) ?></a></li>
                        <li><a href="<?= base_url('website/meals/index.php') ?>"><?= e(__('nav.meals')) ?></a></li>
                        <li><a href="<?= base_url('website/compare/index.php') ?>"><?= e(__('nav.compare')) ?></a></li>
                        <li><a href="<?= base_url('website/app/') ?>"><?= e(__('footer.app_link')) ?></a></li>
                    </ul>
                </div>

                <!-- Column 3: Trust & Transparency -->
                <div>
                    <h4 class="footer-col-title"><?= $isRtl ? 'الشفافية والتوثيق' : 'Transparency & Verification' ?></h4>
                    <ul class="footer-links-list">
                        <li><a href="<?= base_url('website/index.php#why-hajjk') ?>"><?= $isRtl ? 'شفافية وتوثيق' : 'Transparency & Verification' ?></a></li>
                        <li><a href="<?= base_url('website/index.php#why-hajjk') ?>"><?= $isRtl ? 'مقارنة موضوعية' : 'Objective Comparison' ?></a></li>
                        <li><a href="<?= base_url('website/index.php#why-hajjk') ?>"><?= $isRtl ? 'لا بيانات مختلقة' : 'No Fabricated Data' ?></a></li>
                        <li><a href="<?= base_url('website/guide/index.php') ?>"><?= $isRtl ? 'دليل الحج' : 'Hajj Guide' ?></a></li>
                        <li><a href="<?= base_url('website/contact/index.php') ?>"><?= $isRtl ? 'تواصل معنا' : 'Contact Us' ?></a></li>
                    </ul>
                </div>

                <!-- Column 4: Contact & Support (Sanitized) -->
                <div>
                    <h4 class="footer-col-title"><?= e(__('footer.support_title')) ?></h4>
                    <ul class="footer-links-list">
                        <li>
                            <span style="color: var(--text-muted);"><?= $isRtl ? 'البريد الإلكتروني:' : 'Email:' ?></span>
                            <?= !empty($platformEmail) ? e($platformEmail) : e(__('common.not_available')) ?>
                        </li>
                        <li>
                            <a href="<?= base_url('website/index.php#rep-cta') ?>" style="color: var(--color-primary); font-weight: 700;">
                                <?= $isRtl ? 'تقديم بيانات حملة' : 'Representative Portal' ?> →
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="footer-bottom-row">
                <div class="footer-copyright">
                    © <?= date('Y') ?> <?= e(get_platform_name($locale)) ?>. <?= e(__('footer.rights')) ?>.
                </div>
            </div>
        </div>
    </footer>

    <!-- Core Scripts -->
    <script src="<?= asset_url('js/i18n.js') ?>"></script>
    <script src="<?= asset_url('js/main.js') . '?v=' . filemtime(dirname(__DIR__) . '/js/main.js') ?>"></script>
</body>
</html>