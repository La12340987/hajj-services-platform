<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin System Settings Module
 * Refined UI/UX Layout: Compact 6-KPI Status Strip, 3-Column General Settings,
 * Balanced Operational Feature Cards, Header-Integrated Maintenance Controls,
 * Streamlined Technical Definition Rows, and Compact Audit Log Activity Panel.
 */

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\Services\AdminSettingsService;

// Protected: Admin role strictly enforced
$activeAdminPage = 'settings';
$siteTitle = $isRtl ? 'إعدادات المنظومة | لوحة تحكم حجك' : 'System Settings | Hajjk Admin';

// Instantiate Settings Service and fetch authentic data
$settingsService = new AdminSettingsService();
$data = $settingsService->getSettingsData($currentLang);

$kpis = $data['kpis'] ?? [];
$settings = $data['settings'] ?? [];
$languages = $data['languages'] ?? [];
$defaultLang = $data['default_lang'] ?? 'ar';
$features = $data['features'] ?? [];
$maintenance = $data['maintenance'] ?? [];
$technicalInfo = $data['technical_info'] ?? [];
$auditLogs = $data['audit_logs'] ?? [];

// Canonical Season badge (Read-only)
$seasonBadge = get_current_hajj_season_badge($currentLang);

// Flash status messages
$msg = trim((string)($_GET['msg'] ?? ''));
$errors = $_SESSION['admin_settings_errors'] ?? [];
unset($_SESSION['admin_settings_errors']);

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <!-- Flash Status Notifications -->
    <?php if ($msg === 'general_saved'): ?>
        <div class="admin-alert admin-alert-success" style="margin-bottom: 1.15rem; background: rgba(35, 101, 74, 0.1); border: 1px solid rgba(35, 101, 74, 0.25); color: var(--admin-emerald); padding: 0.75rem 1.15rem; border-radius: 9px; display: flex; align-items: center; gap: 0.5rem; font-size: 0.88rem;">
            <?= icon('check', 'icon-xs') ?>
            <span><?= $isRtl ? 'تم حفظ الإعدادات العامة للمنظومة بنجاح.' : 'General system settings saved successfully.' ?></span>
        </div>
    <?php elseif ($msg === 'features_saved'): ?>
        <div class="admin-alert admin-alert-success" style="margin-bottom: 1.15rem; background: rgba(35, 101, 74, 0.1); border: 1px solid rgba(35, 101, 74, 0.25); color: var(--admin-emerald); padding: 0.75rem 1.15rem; border-radius: 9px; display: flex; align-items: center; gap: 0.5rem; font-size: 0.88rem;">
            <?= icon('check', 'icon-xs') ?>
            <span><?= $isRtl ? 'تم تحديث خصائص وميزات المنصة بنجاح.' : 'Platform feature toggles updated successfully.' ?></span>
        </div>
    <?php elseif ($msg === 'maintenance_saved'): ?>
        <div class="admin-alert admin-alert-success" style="margin-bottom: 1.15rem; background: rgba(35, 101, 74, 0.1); border: 1px solid rgba(35, 101, 74, 0.25); color: var(--admin-emerald); padding: 0.75rem 1.15rem; border-radius: 9px; display: flex; align-items: center; gap: 0.5rem; font-size: 0.88rem;">
            <?= icon('check', 'icon-xs') ?>
            <span><?= $isRtl ? 'تم حفظ إعدادات وضع الصيانة المجدولة بنجاح.' : 'Maintenance mode configuration saved successfully.' ?></span>
        </div>
    <?php elseif ($msg === 'csrf_error'): ?>
        <div class="admin-alert admin-alert-warning" style="margin-bottom: 1.15rem; background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.25); color: #dc2626; padding: 0.75rem 1.15rem; border-radius: 9px; display: flex; align-items: center; gap: 0.5rem; font-size: 0.88rem;">
            <?= icon('alert-triangle', 'icon-xs') ?>
            <span><?= $isRtl ? 'انتهت صلاحية جلسة الحماية (CSRF). يرجى إعادة المحاولة.' : 'Security session token expired. Please try again.' ?></span>
        </div>
    <?php elseif ($msg === 'error' && !empty($errors)): ?>
        <div class="admin-alert admin-alert-warning" style="margin-bottom: 1.15rem; background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.25); color: #dc2626; padding: 0.75rem 1.15rem; border-radius: 9px; display: flex; align-items: flex-start; gap: 0.5rem; font-size: 0.88rem;">
            <div style="flex-shrink: 0; margin-top: 2px;"><?= icon('alert-triangle', 'icon-xs') ?></div>
            <div>
                <strong><?= $isRtl ? 'حدث خطأ أثناء حفظ الإعدادات:' : 'Error saving settings:' ?></strong>
                <ul style="margin: 0.25rem 0 0; padding-inline-start: 1.15rem;">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>

    <!-- 1. Header Bar: Breadcrumb + Compact Title + Content Link -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/admin/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Dashboard' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'إعدادات المنظومة' : 'System Settings' ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('settings', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'إعدادات المنظومة' : 'System Settings' ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl 
                    ? 'إدارة الإعدادات التشغيلية وسلوك المنصة وخصائصها العامة.' 
                    : 'Manage operational settings, platform behavior, and system features.' 
                ?>
            </p>
        </div>

        <div class="admin-header-actions">
            <a href="<?= base_url('website/admin/content/index.php') ?>" class="admin-btn admin-btn-outline" style="font-size: 0.84rem; padding: 0.45rem 0.85rem;" title="<?= $isRtl ? 'الانتقال إلى إدارة الهوية والشعار والمحتوى' : 'Go to Content Management' ?>">
                <?= icon('layers', 'icon-xs') ?>
                <span><?= $isRtl ? 'إدارة الهوية والمحتوى' : 'Content & Branding' ?></span>
            </a>
        </div>
    </header>

    <!-- 2. System Status KPI Strip (6 Real Truthful Status Cards in 1 Row) -->
    <div class="settings-kpi-grid">
        <?php foreach ($kpis as $kpi): ?>
            <div class="settings-kpi-card">
                <div class="settings-kpi-icon-badge <?= e($kpi['color'] ?? 'emerald') ?>">
                    <?= icon($kpi['icon'], 'icon-xs') ?>
                </div>
                <div class="settings-kpi-value">
                    <?= e($isRtl ? $kpi['value_ar'] : $kpi['value_en']) ?>
                </div>
                <div class="settings-kpi-label">
                    <?= e($isRtl ? $kpi['label_ar'] : $kpi['label_en']) ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- 3. General System Settings Card (3-Column Clean Grid) -->
    <div class="settings-card">
        <div class="settings-card-header">
            <div class="settings-card-title-group">
                <div class="settings-card-icon-wrap">
                    <?= icon('sliders', 'icon-sm') ?>
                </div>
                <div>
                    <h2 class="settings-card-title"><?= $isRtl ? 'الإعدادات العامة للنظام' : 'General System Settings' ?></h2>
                    <p class="settings-card-desc"><?= $isRtl ? 'ضبط اللغة الافتراضية واستعراض التوقيت والموسم التشغيلي المعتمد' : 'Configure platform default language and review operational time & season' ?></p>
                </div>
            </div>
        </div>

        <form method="POST" action="<?= base_url('website/admin/settings/action.php') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_general">

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.15rem; margin-bottom: 1.25rem;">
                <!-- 1. Default Language Selection -->
                <div class="admin-form-group" style="margin-bottom: 0;">
                    <label for="default_language" class="admin-form-label" style="font-size: 0.86rem; font-weight: 700; margin-bottom: 0.35rem;">
                        <?= $isRtl ? 'اللغة الافتراضية للمنصة' : 'Platform Default Language' ?>
                        <span style="color: var(--admin-emerald);">*</span>
                    </label>
                    <select id="default_language" name="default_language" class="admin-form-select" style="width: 100%;">
                        <?php foreach ($languages as $lang): ?>
                            <option value="<?= e($lang['code']) ?>" <?= $defaultLang === $lang['code'] ? 'selected' : '' ?>>
                                <?= e($isRtl ? ($lang['name_native'] ?? $lang['code']) : ($lang['name_en'] ?? $lang['code'])) ?>
                                (<?= e(strtoupper($lang['code'])) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="admin-form-hint" style="font-size: 0.76rem; margin-top: 0.35rem; display: block;">
                        <?= $isRtl 
                            ? 'تحدد لغة العرض الافتراضية للزوار والجلسات الجديدة.' 
                            : 'Determines the default language for new sessions.' 
                        ?>
                    </span>
                </div>

                <!-- 2. Server Timezone (Read-Only) -->
                <div class="admin-form-group" style="margin-bottom: 0;">
                    <label class="admin-form-label" style="font-size: 0.86rem; font-weight: 700; margin-bottom: 0.35rem;">
                        <?= $isRtl ? 'المنطقة الزمنية للخادم' : 'Server Timezone' ?>
                    </label>
                    <div class="settings-readonly-box">
                        <div class="settings-readonly-content">
                            <span style="color: var(--admin-emerald);"><?= icon('clock', 'icon-xs') ?></span>
                            <span style="font-family: monospace;"><?= e($technicalInfo['server_timezone'] ?? 'Asia/Riyadh') ?></span>
                        </div>
                        <span class="settings-readonly-badge"><?= $isRtl ? 'للقراءة فقط' : 'Read-Only' ?></span>
                    </div>
                    <span class="admin-form-hint" style="font-size: 0.76rem; margin-top: 0.35rem; display: block;">
                        <?= $isRtl 
                            ? 'التوقيت التشغيلي المعتمد لبيئة تشغيل المنظومة.' 
                            : 'Operational timezone configured in runtime environment.' 
                        ?>
                    </span>
                </div>

                <!-- 3. Current Operational Hajj Season (Read-Only with link to Content CMS) -->
                <div class="admin-form-group" style="margin-bottom: 0;">
                    <label class="admin-form-label" style="font-size: 0.86rem; font-weight: 700; margin-bottom: 0.35rem;">
                        <?= $isRtl ? 'موسم الحج التشغيلي الحالي' : 'Operational Hajj Season' ?>
                    </label>
                    <div class="settings-readonly-box">
                        <div class="settings-readonly-content">
                            <span style="color: var(--admin-gold);"><?= icon('calendar', 'icon-xs') ?></span>
                            <span><?= e($seasonBadge) ?></span>
                        </div>
                        <a href="<?= base_url('website/admin/content/index.php') ?>" style="font-size: 0.76rem; color: var(--admin-emerald); text-decoration: underline; font-weight: 700; white-space: nowrap;">
                            <?= $isRtl ? 'إدارة الموسم' : 'Manage Season' ?>
                        </a>
                    </div>
                    <span class="admin-form-hint" style="font-size: 0.76rem; margin-top: 0.35rem; display: block;">
                        <?= $isRtl 
                            ? 'يُدار مركزيًا من إدارة المحتوى لضمان توحيد الهوية.' 
                            : 'Centrally managed in Content Management to unify branding.' 
                        ?>
                    </span>
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; padding-top: 0.75rem; border-top: 1px solid var(--admin-border-subtle);">
                <button type="submit" class="admin-btn admin-btn-primary" style="font-size: 0.88rem; padding: 0.5rem 1.15rem;">
                    <?= icon('check', 'icon-xs') ?>
                    <span><?= $isRtl ? 'حفظ الإعدادات العامة' : 'Save General Settings' ?></span>
                </button>
            </div>
        </form>
    </div>

    <!-- 4. Feature Controls Section (خصائص وميزات المنصة) -->
    <div class="settings-card">
        <div class="settings-card-header">
            <div class="settings-card-title-group">
                <div class="settings-card-icon-wrap purple">
                    <?= icon('toggle-left', 'icon-sm') ?>
                </div>
                <div>
                    <h2 class="settings-card-title"><?= $isRtl ? 'خصائص وميزات المنصة' : 'Platform Feature Flags' ?></h2>
                    <p class="settings-card-desc"><?= $isRtl ? 'التحكم التشغيلي في تفعيل أو إيقاف الميزات التفاعلية العامة' : 'Manage operational toggles for platform interactive features' ?></p>
                </div>
            </div>
        </div>

        <form method="POST" action="<?= base_url('website/admin/settings/action.php') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_features">

            <div class="features-grid">
                <!-- 1. Campaign Submissions Toggle -->
                <div class="feature-toggle-card">
                    <div class="feature-toggle-top">
                        <div class="feature-toggle-header-left">
                            <div class="feature-icon-badge">
                                <?= icon('briefcase', 'icon-xs') ?>
                            </div>
                            <h3 class="feature-name"><?= $isRtl ? 'استقبال طلبات الحملات' : 'Campaign Submissions' ?></h3>
                        </div>

                        <div class="feature-toggle-control-wrap">
                            <span id="text_submission" class="feature-toggle-state-text <?= !empty($features['campaign_submission_enabled']) ? 'is-active' : 'is-inactive' ?>">
                                <?= !empty($features['campaign_submission_enabled']) ? ($isRtl ? 'مفعّل' : 'Enabled') : ($isRtl ? 'معطّل' : 'Disabled') ?>
                            </span>
                            <label class="admin-switch" for="toggle_submission">
                                <input type="checkbox" id="toggle_submission" name="campaign_submission_enabled" value="1" <?= !empty($features['campaign_submission_enabled']) ? 'checked' : '' ?> onchange="updateToggleStateText('toggle_submission', 'text_submission')">
                                <span class="admin-switch-slider"></span>
                            </label>
                        </div>
                    </div>

                    <p class="feature-desc">
                        <?= $isRtl 
                            ? 'السماح لممثلي الحملات بتقديم وتحديث بيانات حملاتهم للمراجعة. عند التعطيل تبقى السجلات السابقة محفوظة.' 
                            : 'Allow licensed campaign representatives to submit details for review. Existing records remain intact when turned off.' 
                        ?>
                    </p>

                    <div class="feature-toggle-footer">
                        <span style="font-size: 0.72rem; color: var(--admin-text-muted); font-family: monospace;">campaign_submission_enabled</span>
                        <span class="feature-status-badge <?= !empty($features['campaign_submission_enabled']) ? 'is-active' : 'is-inactive' ?>">
                            <?= !empty($features['campaign_submission_enabled']) ? ($isRtl ? '● مفعّل حالياً' : '● Enabled') : ($isRtl ? '○ معطّل حالياً' : '○ Disabled') ?>
                        </span>
                    </div>
                </div>

                <!-- 2. Saved Favorites Toggle -->
                <div class="feature-toggle-card">
                    <div class="feature-toggle-top">
                        <div class="feature-toggle-header-left">
                            <div class="feature-icon-badge">
                                <?= icon('heart', 'icon-xs') ?>
                            </div>
                            <h3 class="feature-name"><?= $isRtl ? 'تفعيل المفضلة' : 'Saved Favorites' ?></h3>
                        </div>

                        <div class="feature-toggle-control-wrap">
                            <span id="text_favorites" class="feature-toggle-state-text <?= !empty($features['favorites_enabled']) ? 'is-active' : 'is-inactive' ?>">
                                <?= !empty($features['favorites_enabled']) ? ($isRtl ? 'مفعّل' : 'Enabled') : ($isRtl ? 'معطّل' : 'Disabled') ?>
                            </span>
                            <label class="admin-switch" for="toggle_favorites">
                                <input type="checkbox" id="toggle_favorites" name="favorites_enabled" value="1" <?= !empty($features['favorites_enabled']) ? 'checked' : '' ?> onchange="updateToggleStateText('toggle_favorites', 'text_favorites')">
                                <span class="admin-switch-slider"></span>
                            </label>
                        </div>
                    </div>

                    <p class="feature-desc">
                        <?= $isRtl 
                            ? 'السماح للمستخدمين وحجاج بيت الله بحفظ الحملات في قائمة المفضلة للرجوع إليها لاحقاً.' 
                            : 'Enable pilgrims to bookmark and save campaigns to their personal favorites list.' 
                        ?>
                    </p>

                    <div class="feature-toggle-footer">
                        <span style="font-size: 0.72rem; color: var(--admin-text-muted); font-family: monospace;">favorites_enabled</span>
                        <span class="feature-status-badge <?= !empty($features['favorites_enabled']) ? 'is-active' : 'is-inactive' ?>">
                            <?= !empty($features['favorites_enabled']) ? ($isRtl ? '● مفعّل حالياً' : '● Enabled') : ($isRtl ? '○ معطّل حالياً' : '○ Disabled') ?>
                        </span>
                    </div>
                </div>

                <!-- 3. Reviews & Ratings Toggle -->
                <div class="feature-toggle-card">
                    <div class="feature-toggle-top">
                        <div class="feature-toggle-header-left">
                            <div class="feature-icon-badge">
                                <?= icon('star', 'icon-xs') ?>
                            </div>
                            <h3 class="feature-name"><?= $isRtl ? 'تفعيل المراجعات والتقييمات' : 'Reviews & Ratings' ?></h3>
                        </div>

                        <div class="feature-toggle-control-wrap">
                            <span id="text_reviews" class="feature-toggle-state-text <?= !empty($features['reviews_enabled']) ? 'is-active' : 'is-inactive' ?>">
                                <?= !empty($features['reviews_enabled']) ? ($isRtl ? 'مفعّل' : 'Enabled') : ($isRtl ? 'معطّل' : 'Disabled') ?>
                            </span>
                            <label class="admin-switch" for="toggle_reviews">
                                <input type="checkbox" id="toggle_reviews" name="reviews_enabled" value="1" <?= !empty($features['reviews_enabled']) ? 'checked' : '' ?> onchange="updateToggleStateText('toggle_reviews', 'text_reviews')">
                                <span class="admin-switch-slider"></span>
                            </label>
                        </div>
                    </div>

                    <p class="feature-desc">
                        <?= $isRtl 
                            ? 'السماح بعرض واستخدام نظام المراجعات والتقييمات في الموقع العام عند اكتمال آلية التحقق.' 
                            : 'Allow public reviews and ratings display once independent verification mechanism is verified.' 
                        ?>
                    </p>

                    <div class="feature-toggle-footer">
                        <span style="font-size: 0.72rem; color: var(--admin-text-muted); font-family: monospace;">reviews_enabled</span>
                        <span class="feature-status-badge <?= !empty($features['reviews_enabled']) ? 'is-active' : 'is-inactive' ?>">
                            <?= !empty($features['reviews_enabled']) ? ($isRtl ? '● مفعّل حالياً' : '● Enabled') : ($isRtl ? '○ معطّل حالياً' : '○ Disabled') ?>
                        </span>
                    </div>
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; padding-top: 0.75rem; border-top: 1px solid var(--admin-border-subtle);">
                <button type="submit" class="admin-btn admin-btn-primary" style="font-size: 0.88rem; padding: 0.5rem 1.15rem;">
                    <?= icon('check', 'icon-xs') ?>
                    <span><?= $isRtl ? 'حفظ إعدادات الميزات' : 'Save Feature Flags' ?></span>
                </button>
            </div>
        </form>
    </div>

    <!-- 5. Maintenance Mode Configuration Card (Clean Header-Integrated Toggle) -->
    <div class="settings-card">
        <form method="POST" action="<?= base_url('website/admin/settings/action.php') ?>" onsubmit="return confirmMaintenanceAction(this);">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_maintenance">

            <div class="settings-card-header" style="align-items: center;">
                <div class="settings-card-title-group">
                    <div class="settings-card-icon-wrap amber">
                        <?= icon('alert-triangle', 'icon-sm') ?>
                    </div>
                    <div>
                        <h2 class="settings-card-title"><?= $isRtl ? 'وضع الصيانة المجدولة' : 'Scheduled Maintenance Mode' ?></h2>
                        <p class="settings-card-desc"><?= $isRtl ? 'إيقاف الوصول العام مؤقتًا مع بقاء لوحة الإدارة ومسارات المشرفين متاحة دائمًا' : 'Temporarily suspend public browsing while keeping admin panel accessible' ?></p>
                    </div>
                </div>

                <!-- Clean Top Toggle integrated into Header -->
                <div style="display: flex; align-items: center; gap: 0.65rem; background: var(--admin-bg-muted); padding: 0.35rem 0.75rem; border-radius: 999px; border: 1px solid var(--admin-border-subtle);">
                    <span id="text_maintenance" style="font-size: 0.82rem; font-weight: 700; color: <?= !empty($maintenance['enabled']) ? '#dc2626' : 'var(--admin-text-muted)' ?>;">
                        <?= !empty($maintenance['enabled']) ? ($isRtl ? 'مفعّل حالياً' : 'Active') : ($isRtl ? 'معطّل' : 'Inactive') ?>
                    </span>
                    <label class="admin-switch" for="toggle_maintenance">
                        <input type="checkbox" id="toggle_maintenance" name="maintenance_mode_enabled" value="1" <?= !empty($maintenance['enabled']) ? 'checked' : '' ?> onchange="updateMaintenanceToggleText()">
                        <span class="admin-switch-slider"></span>
                    </label>
                </div>
            </div>

            <!-- Contextual Operational Banner (Subtle Info when OFF, Alert when ON) -->
            <?php if (!empty($maintenance['enabled'])): ?>
                <div class="maintenance-alert-banner danger">
                    <div style="flex-shrink: 0;"><?= icon('alert-triangle', 'icon-xs') ?></div>
                    <div>
                        <strong><?= $isRtl ? 'وضع الصيانة مفعّل حالياً:' : 'Maintenance Mode Active:' ?></strong>
                        <span><?= $isRtl ? ' الوصول العام متوقف ومحوّل لشاشة الصيانة (503). المشرفون فقط يمكنهم تصفح لوحة الإدارة.' : ' Public access suspended. Authenticated administrators retain full panel access.' ?></span>
                    </div>
                </div>
            <?php else: ?>
                <div class="maintenance-alert-banner info">
                    <div style="flex-shrink: 0;"><?= icon('info', 'icon-xs') ?></div>
                    <div>
                        <span><?= $isRtl ? 'المنصة في وضع التشغيل الطبيعي. عند تفعيل الصيانة، سيتم تحويل الزوار لشاشة الصيانة مع بقاء لوحة الإدارة متاحة للمشرفين.' : 'Platform operational. Enabling maintenance redirects public visitors to a 503 screen while preserving admin access.' ?></span>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Balanced 2-Column Grid for Bilingual Messages -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.15rem; margin-bottom: 1.25rem;">
                <!-- Arabic Message -->
                <div class="admin-form-group" style="margin-bottom: 0;">
                    <label for="maintenance_message_ar" class="admin-form-label" style="font-size: 0.86rem; font-weight: 700; margin-bottom: 0.35rem;">
                        <?= $isRtl ? 'رسالة الصيانة (باللغة العربية)' : 'Maintenance Message (Arabic)' ?>
                        <span style="color: var(--admin-emerald);">*</span>
                    </label>
                    <textarea id="maintenance_message_ar" name="maintenance_message_ar" class="admin-form-input" rows="4" maxlength="500" style="width: 100%; height: 110px; resize: vertical; font-size: 0.88rem; line-height: 1.6;"><?= e($maintenance['message_ar'] ?? '') ?></textarea>
                    <span class="admin-form-hint" style="font-size: 0.76rem; margin-top: 0.3rem; display: block;">
                        <?= $isRtl ? 'تظهر لزوار الواجهة العربية أثناء فترة الصيانة (حد أقصى 500 حرف).' : 'Shown to Arabic visitors during maintenance (max 500 chars).' ?>
                    </span>
                </div>

                <!-- English Message -->
                <div class="admin-form-group" style="margin-bottom: 0;">
                    <label for="maintenance_message_en" class="admin-form-label" style="font-size: 0.86rem; font-weight: 700; margin-bottom: 0.35rem;">
                        <?= $isRtl ? 'رسالة الصيانة (باللغة الإنجليزية)' : 'Maintenance Message (English)' ?>
                        <span style="color: var(--admin-emerald);">*</span>
                    </label>
                    <textarea id="maintenance_message_en" name="maintenance_message_en" class="admin-form-input" rows="4" maxlength="500" dir="ltr" style="width: 100%; height: 110px; resize: vertical; font-size: 0.88rem; line-height: 1.6;"><?= e($maintenance['message_en'] ?? '') ?></textarea>
                    <span class="admin-form-hint" style="font-size: 0.76rem; margin-top: 0.3rem; display: block;">
                        <?= $isRtl ? 'تظهر لزوار الواجهة الإنجليزية أثناء فترة الصيانة (حد أقصى 500 حرف).' : 'Shown to English visitors during maintenance (max 500 chars).' ?>
                    </span>
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; padding-top: 0.75rem; border-top: 1px solid var(--admin-border-subtle);">
                <button type="submit" class="admin-btn admin-btn-primary" style="font-size: 0.88rem; padding: 0.5rem 1.15rem;">
                    <?= icon('check', 'icon-xs') ?>
                    <span><?= $isRtl ? 'حفظ إعدادات الصيانة' : 'Save Maintenance Settings' ?></span>
                </button>
            </div>
        </form>
    </div>

    <!-- 6. 50/50 Balanced Row: Technical System Information & Recent Audit Activity -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 1.25rem; margin-bottom: 1.5rem;">
        
        <!-- Technical System Information (Clean Definition Rows, Zero Secrets) -->
        <div class="settings-card" style="margin-bottom: 0; display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <div class="settings-card-header">
                    <div class="settings-card-title-group">
                        <div class="settings-card-icon-wrap">
                            <?= icon('cpu', 'icon-sm') ?>
                        </div>
                        <div>
                            <h2 class="settings-card-title"><?= $isRtl ? 'المعلومات التقنية للنظام' : 'Technical System Information' ?></h2>
                            <p class="settings-card-desc"><?= $isRtl ? 'مؤشرات بيئة التشغيل الآمنة وحالة الربط التقني' : 'Safe runtime indicators and connectivity state' ?></p>
                        </div>
                    </div>
                </div>

                <div class="tech-rows-list">
                    <div class="tech-row-item">
                        <div class="tech-row-label">
                            <?= icon('code', 'icon-xs') ?>
                            <span><?= $isRtl ? 'إصدار PHP' : 'PHP Version' ?></span>
                        </div>
                        <div class="tech-row-value" style="font-family: monospace; color: var(--admin-emerald);">
                            <?= e($technicalInfo['php_version'] ?? PHP_VERSION) ?>
                        </div>
                    </div>

                    <div class="tech-row-item">
                        <div class="tech-row-label">
                            <?= icon('database', 'icon-xs') ?>
                            <span><?= $isRtl ? 'حالة قاعدة البيانات' : 'Database Status' ?></span>
                        </div>
                        <div class="tech-row-value">
                            <span class="tech-badge-emerald">
                                <span style="display: inline-block; width: 6px; height: 6px; border-radius: 50%; background: #10b981;"></span>
                                <span><?= e($technicalInfo['db_status'] ?? 'متصل') ?></span>
                            </span>
                        </div>
                    </div>

                    <div class="tech-row-item">
                        <div class="tech-row-label">
                            <?= icon('hard-drive', 'icon-xs') ?>
                            <span><?= $isRtl ? 'محرك الربط' : 'Driver' ?></span>
                        </div>
                        <div class="tech-row-value" style="font-family: monospace;">
                            <?= e($technicalInfo['db_driver'] ?? 'PDO MySQL') ?>
                        </div>
                    </div>

                    <div class="tech-row-item">
                        <div class="tech-row-label">
                            <?= icon('globe', 'icon-xs') ?>
                            <span><?= $isRtl ? 'التوقيت التشغيلي' : 'Timezone' ?></span>
                        </div>
                        <div class="tech-row-value" style="font-family: monospace;">
                            <?= e($technicalInfo['server_timezone'] ?? 'Asia/Riyadh') ?>
                        </div>
                    </div>

                    <div class="tech-row-item">
                        <div class="tech-row-label">
                            <?= icon('clock', 'icon-xs') ?>
                            <span><?= $isRtl ? 'وقت الخادم الحالي' : 'Server Time' ?></span>
                        </div>
                        <div class="tech-row-value" style="font-size: 0.82rem; font-family: monospace;">
                            <?= e($technicalInfo['current_time'] ?? date('Y-m-d H:i:s')) ?>
                        </div>
                    </div>

                    <div class="tech-row-item">
                        <div class="tech-row-label">
                            <?= icon('sliders', 'icon-xs') ?>
                            <span><?= $isRtl ? 'إجمالي الإعدادات المُدارة' : 'Managed Settings' ?></span>
                        </div>
                        <div class="tech-row-value" style="font-weight: 800;">
                            <?= e($technicalInfo['total_settings'] ?? '0') ?>
                        </div>
                    </div>
                </div>
            </div>

            <div style="margin-top: 1rem; padding: 0.65rem 0.85rem; background: var(--admin-bg-muted); border-radius: 8px; font-size: 0.76rem; color: var(--admin-text-muted); display: flex; align-items: center; gap: 0.45rem;">
                <?= icon('shield', 'icon-xs') ?>
                <span><?= $isRtl ? 'حماية تامة: لا يتم عرض أي كلمات مرور أو مسارات ملفات محلية أو مفاتيح سرية.' : 'Security Protected: No credentials, filesystem paths, or secrets are exposed.' ?></span>
            </div>
        </div>

        <!-- Recent Settings Audit Activity -->
        <div class="settings-card" style="margin-bottom: 0; display: flex; flex-direction: column;">
            <div class="settings-card-header">
                <div class="settings-card-title-group">
                    <div class="settings-card-icon-wrap gold">
                        <?= icon('activity', 'icon-sm') ?>
                    </div>
                    <div>
                        <h2 class="settings-card-title"><?= $isRtl ? 'سجل آخر التغييرات' : 'Recent Settings Activity' ?></h2>
                        <p class="settings-card-desc"><?= $isRtl ? 'توثيق رسمي للعمليات التي طرأت على إعدادات المنظومة' : 'Audit log records for recent setting modifications' ?></p>
                    </div>
                </div>
            </div>

            <?php if (!empty($auditLogs)): ?>
                <div style="overflow-x: auto; flex: 1;">
                    <table class="admin-data-table" style="width: 100%; font-size: 0.84rem;">
                        <thead>
                            <tr>
                                <th style="padding: 0.5rem 0.65rem;"><?= $isRtl ? 'الوقت' : 'Time' ?></th>
                                <th style="padding: 0.5rem 0.65rem;"><?= $isRtl ? 'المستخدم' : 'Actor' ?></th>
                                <th style="padding: 0.5rem 0.65rem;"><?= $isRtl ? 'الإجراء' : 'Action' ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($auditLogs as $log): ?>
                                <tr>
                                    <td style="white-space: nowrap; font-family: monospace; font-size: 0.76rem; color: var(--admin-text-muted); padding: 0.5rem 0.65rem;">
                                        <?= e(date('m/d H:i', strtotime($log['created_at'] ?? 'now'))) ?>
                                    </td>
                                    <td style="font-weight: 600; color: var(--admin-text-title); padding: 0.5rem 0.65rem;">
                                        <?= e($log['actor_name'] ?? ($isRtl ? 'مشرف النظام' : 'Admin')) ?>
                                    </td>
                                    <td style="padding: 0.5rem 0.65rem;">
                                        <?php
                                            $actionKey = (string)($log['action'] ?? '');
                                            $descMapAr = [
                                                'campaign_submission_enabled'  => 'تفعيل استقبال طلبات الحملات',
                                                'campaign_submission_disabled' => 'إيقاف استقبال طلبات الحملات',
                                                'favorites_enabled'            => 'تفعيل قائمة المفضلة',
                                                'favorites_disabled'           => 'إيقاف قائمة المفضلة',
                                                'reviews_enabled'              => 'تفعيل محرك المراجعات والتقييمات',
                                                'reviews_disabled'             => 'إيقاف محرك المراجعات والتقييمات',
                                                'maintenance_mode_enabled'     => 'تشغيل وضع الصيانة المجدولة',
                                                'maintenance_mode_disabled'    => 'إيقاف وضع الصيانة المجدولة',
                                                'default_language_changed'     => 'تغيير اللغة الافتراضية للمنصة',
                                            ];
                                            $descMapEn = [
                                                'campaign_submission_enabled'  => 'Enabled campaign submissions',
                                                'campaign_submission_disabled' => 'Disabled campaign submissions',
                                                'favorites_enabled'            => 'Enabled saved favorites',
                                                'favorites_disabled'           => 'Disabled saved favorites',
                                                'reviews_enabled'              => 'Enabled reviews & ratings',
                                                'reviews_disabled'             => 'Disabled reviews & ratings',
                                                'maintenance_mode_enabled'     => 'Activated maintenance mode',
                                                'maintenance_mode_disabled'    => 'Deactivated maintenance mode',
                                                'default_language_changed'     => 'Changed default platform language',
                                            ];
                                            echo e($isRtl ? ($descMapAr[$actionKey] ?? $actionKey) : ($descMapEn[$actionKey] ?? $actionKey));
                                        ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <!-- Truthful Compact Empty State -->
                <div class="audit-empty-compact">
                    <div class="audit-empty-icon">
                        <?= icon('inbox', 'icon-sm') ?>
                    </div>
                    <div style="font-weight: 700; color: var(--admin-text-title); font-size: 0.9rem; margin-bottom: 0.2rem;">
                        <?= $isRtl ? 'لا توجد سجلات تدقيق حديثة' : 'No recent settings audit logs' ?>
                    </div>
                    <p style="font-size: 0.78rem; color: var(--admin-text-muted); margin: 0;">
                        <?= $isRtl ? 'يتم توثيق كل تغيير يطرأ على إعدادات المنظومة فور تنفيذه.' : 'Every settings change is permanently logged here.' ?>
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function updateToggleStateText(inputId, textId) {
    const cb = document.getElementById(inputId);
    const label = document.getElementById(textId);
    if (!cb || !label) return;
    const isRtl = <?= json_encode($isRtl) ?>;
    if (cb.checked) {
        label.textContent = isRtl ? 'مفعّل' : 'Enabled';
        label.className = 'feature-toggle-state-text is-active';
    } else {
        label.textContent = isRtl ? 'معطّل' : 'Disabled';
        label.className = 'feature-toggle-state-text is-inactive';
    }
}

function updateMaintenanceToggleText() {
    const cb = document.getElementById('toggle_maintenance');
    const label = document.getElementById('text_maintenance');
    if (!cb || !label) return;
    const isRtl = <?= json_encode($isRtl) ?>;
    if (cb.checked) {
        label.textContent = isRtl ? 'مفعّل حالياً' : 'Active';
        label.style.color = '#dc2626';
    } else {
        label.textContent = isRtl ? 'معطّل' : 'Inactive';
        label.style.color = 'var(--admin-text-muted)';
    }
}

function confirmMaintenanceAction(form) {
    const isChecked = document.getElementById('toggle_maintenance').checked;
    if (isChecked) {
        const confirmMsg = <?= json_encode($isRtl 
            ? 'تنبيه: سيتم إيقاف الوصول العام إلى المنصة مؤقتًا وتحويل الزوار لشاشة الصيانة، مع بقاء لوحة الإدارة متاحة للمشرفين. هل تؤكد المتابعة؟' 
            : 'Warning: Public access will be suspended and visitors will see the 503 maintenance page. Admin panel remains accessible. Proceed?') ?>;
        return confirm(confirmMsg);
    }
    return true;
}
</script>

<?php
require_once dirname(__DIR__) . '/includes/layout-end.php';

