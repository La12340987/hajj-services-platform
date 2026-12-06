<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin Content & Global Branding Management
 * Approved Visual Direction: Enterprise dashboard shell, No-Hero, 6 Real KPI Cards,
 * Global Identity & Settings with live preview, Homepage Section Modules, and Hero Slider CMS.
 */

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Services\AdminContentService;

// Protected: Admin role strictly enforced by shared bootstrap
$activeAdminPage = 'content';
$siteTitle = $isRtl ? 'إدارة المحتوى والهوية | لوحة تحكم حجك' : 'Content & Branding Management | Hajjk Admin';

$contentService = new AdminContentService();
$data = $contentService->getContentManagementData();

$counts = $data['counts'] ?? [];
$branding = $data['branding'] ?? [];
$slides = $data['slides'] ?? [];
$sections = $data['sections'] ?? [];

// Check and consume flash message
$flashMessage = Session::get('content_flash');
if ($flashMessage) {
    Session::remove('content_flash');
}

$currentUri = current_admin_uri();

// Localized section titles mapping
$sectionLabels = [
    'hero_slider'        => ['ar' => 'شريط الواجهة الرئيسي (Hero Slider)', 'en' => 'Main Hero Slider', 'icon' => 'sparkles'],
    'search_panel'       => ['ar' => 'لوحة الاستكشاف والتصفية المباشرة', 'en' => 'Interactive Discovery Panel', 'icon' => 'search'],
    'benefit_strip'      => ['ar' => 'شريط ركائز المصداقية والشفافية', 'en' => 'Trust & Transparency Strip', 'icon' => 'shield-check'],
    'core_services'      => ['ar' => 'شبكة الخدمات الأساسية (حملات، سكن، نقل، وجبات)', 'en' => 'Core Services Grid (4 Pillars)', 'icon' => 'layers'],
    'trust_section'      => ['ar' => 'بيان الحيادية وتوثيق المصادر', 'en' => 'Independence & Provenance Statement', 'icon' => 'scale'],
    'campaign_preview'   => ['ar' => 'معاينة الحملات المنشورة للموسم', 'en' => 'Published Campaigns Showcase', 'icon' => 'campaigns'],
    'representative_cta' => ['ar' => 'دعوة انضمام ممثلي الحملات', 'en' => 'Representative Portal Call-to-Action', 'icon' => 'briefcase'],
];

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <!-- 1. Header Bar: Compact Breadcrumb + Page Title + Preview Action -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <!-- Breadcrumb Navigation -->
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/admin/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Dashboard' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'إدارة المحتوى' : 'Content Management' ?></span>
            </nav>

            <!-- Page Title Row -->
            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('layers', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'إدارة المحتوى' : 'Content Management' ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl 
                    ? 'إدارة محتوى المنصة والهوية البصرية والإعدادات العامة للموقع.' 
                    : 'Manage platform content, visual identity, and global website settings.' 
                ?>
            </p>
        </div>

        <div class="admin-header-actions">
            <!-- Public Preview Link -->
            <a href="<?= base_url('website/index.php') ?>" class="admin-btn admin-btn-emerald" target="_blank" rel="noopener noreferrer">
                <?= icon('external-link', 'icon-xs') ?>
                <span><?= $isRtl ? 'معاينة الموقع العام' : 'Preview Public Website' ?></span>
            </a>
        </div>
    </header>

    <!-- Flash Message Notification -->
    <?php if (!empty($flashMessage)): ?>
        <div class="admin-flash-banner <?= ($flashMessage['type'] ?? '') === 'error' ? 'flash-error' : 'flash-success' ?>" role="status" aria-live="polite">
            <div class="flash-icon">
                <?= icon(($flashMessage['type'] ?? '') === 'error' ? 'alert-triangle' : 'check-circle', 'icon-sm') ?>
            </div>
            <div class="flash-text">
                <?= e($isRtl ? ($flashMessage['message_ar'] ?? '') : ($flashMessage['message_en'] ?? '')) ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- 2. Six Real Content KPI Cards (One Row on Large Desktop) -->
    <section class="admin-metrics-grid" aria-label="<?= $isRtl ? 'مؤشرات المحتوى والهوية' : 'Content Key Indicators' ?>">
        <!-- Card 1: Total Content Sections -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-emerald">
                <?= icon('layers', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format((int)($counts['total_sections'] ?? 0)) ?></span>
                <span class="metric-label"><?= $isRtl ? 'أقسام المحتوى' : 'Content Sections' ?></span>
            </div>
        </div>

        <!-- Card 2: Published Sections -->
        <div class="admin-metric-card">
            <div class="metric-icon-box" style="background: rgba(16, 185, 129, 0.08); color: #10B981; border: 1px solid rgba(16, 185, 129, 0.2);">
                <?= icon('check-circle', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format((int)($counts['published_sections'] ?? 0)) ?></span>
                <span class="metric-label"><?= $isRtl ? 'الأقسام المنشورة' : 'Published Sections' ?></span>
            </div>
        </div>

        <!-- Card 3: Active Hero Slides -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-gold">
                <?= icon('sparkles', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format((int)($counts['active_hero_slides'] ?? 0)) ?></span>
                <span class="metric-label"><?= $isRtl ? 'الشرائح النشطة' : 'Active Hero Slides' ?></span>
            </div>
        </div>

        <!-- Card 4: Branding Settings Configured -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-blue">
                <?= icon('kaaba', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format((int)($counts['branding_settings_count'] ?? 0)) ?></span>
                <span class="metric-label"><?= $isRtl ? 'إعدادات الهوية' : 'Branding Settings' ?></span>
            </div>
        </div>

        <!-- Card 5: Media Assets -->
        <div class="admin-metric-card">
            <div class="metric-icon-box" style="background: rgba(99, 102, 241, 0.08); color: #6366F1; border: 1px solid rgba(99, 102, 241, 0.2);">
                <?= icon('file-text', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format((int)($counts['media_assets_count'] ?? 0)) ?></span>
                <span class="metric-label"><?= $isRtl ? 'أصول الوسائط' : 'Media Assets' ?></span>
            </div>
        </div>

        <!-- Card 6: Total CMS Items -->
        <div class="admin-metric-card">
            <div class="metric-icon-box" style="background: rgba(100, 116, 139, 0.08); color: #64748B; border: 1px solid rgba(100, 116, 139, 0.2);">
                <?= icon('sliders', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format((int)($counts['total_cms_items'] ?? 0)) ?></span>
                <span class="metric-label"><?= $isRtl ? 'إجمالي العناصر' : 'Total CMS Items' ?></span>
            </div>
        </div>
    </section>

    <!-- 3. Global Platform Identity & Season Settings -->
    <section class="admin-card" style="margin-bottom: 2rem;">
        <div class="admin-card-header">
            <div class="card-title-wrap">
                <div class="card-title-icon">
                    <?= icon('settings', 'icon-sm') ?>
                </div>
                <h2 class="card-heading"><?= $isRtl ? 'الهوية والإعدادات العامة للمنصة' : 'Global Identity & Settings' ?></h2>
            </div>
            <span class="status-pill status-published">
                <?= $isRtl ? 'مركزي لكافة صفحات الموقع' : 'Centralized for Public Site' ?>
            </span>
        </div>

        <div class="admin-card-body" style="padding: 1.5rem;">
            <!-- Split Layout: Form on 2/3, Live Visual Preview on 1/3 -->
            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem; align-items: start;">
                <!-- Left: Form -->
                <form method="POST" action="<?= base_url('website/admin/content/action.php') ?>" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="save_branding">
                    <input type="hidden" name="return_url" value="<?= e($currentUri) ?>">

                    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
                        <!-- Row 1: Platform Names (Bilingual) -->
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem;">
                            <div>
                                <label class="cms-field-label">
                                    <?= $isRtl ? 'اسم المنصة (بالعربية)' : 'Platform Name (Arabic)' ?> <span style="color: #DC2626;">*</span>
                                </label>
                                <input type="text" name="platform_name_ar" class="admin-input" style="width: 100%;" value="<?= e($branding['platform_name_ar'] ?? 'حجك') ?>" dir="rtl" required>
                            </div>
                            <div>
                                <label class="cms-field-label">
                                    <?= $isRtl ? 'اسم المنصة (بالإنجليزية)' : 'Platform Name (English)' ?> <span style="color: #DC2626;">*</span>
                                </label>
                                <input type="text" name="platform_name_en" class="admin-input" style="width: 100%;" value="<?= e($branding['platform_name_en'] ?? 'Hajjk') ?>" dir="ltr" required>
                            </div>
                        </div>

                        <!-- Row 2: Short Descriptors (Bilingual) -->
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem;">
                            <div>
                                <label class="cms-field-label">
                                    <?= $isRtl ? 'الوصف المختصر للمنصة (بالعربية)' : 'Short Platform Descriptor (Arabic)' ?>
                                </label>
                                <input type="text" name="platform_short_description_ar" class="admin-input" style="width: 100%;" value="<?= e($branding['platform_short_description_ar'] ?? '') ?>" placeholder="<?= $isRtl ? 'منصة مستقلة لاكتشاف ومقارنة حملات الحج' : '' ?>" dir="rtl">
                                <span class="cms-field-hint"><?= $isRtl ? 'يظهر أسفل اسم المنصة وفي بطاقات التذييل وصفحات الدخول.' : 'Appears under brand name in headers, footers and auth pages.' ?></span>
                            </div>
                            <div>
                                <label class="cms-field-label">
                                    <?= $isRtl ? 'الوصف المختصر للمنصة (بالإنجليزية)' : 'Short Platform Descriptor (English)' ?>
                                </label>
                                <input type="text" name="platform_short_description_en" class="admin-input" style="width: 100%;" value="<?= e($branding['platform_short_description_en'] ?? '') ?>" placeholder="Independent platform for discovering and comparing Hajj campaigns" dir="ltr">
                                <span class="cms-field-hint"><?= $isRtl ? 'الوصف باللغة الإنجليزية.' : 'English descriptive platform tagline.' ?></span>
                            </div>
                        </div>

                        <!-- Row 3: Hajj Seasons (Central source for whole platform) -->
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem; background: var(--admin-bg-base); padding: 1.25rem; border-radius: 10px; border: 1px solid var(--admin-border-subtle);">
                            <div>
                                <label class="cms-field-label">
                                    <?= $isRtl ? 'موسم الحج الميلادي (السنة)' : 'Gregorian Hajj Season Year' ?> <span style="color: #DC2626;">*</span>
                                </label>
                                <input type="number" name="current_hajj_season" class="admin-input" style="width: 100%;" value="<?= e($branding['current_hajj_season'] ?? '2026') ?>" min="2020" max="2050" required>
                                <span class="cms-field-hint"><?= $isRtl ? 'يحدد السنة التشغيلية للحملات في كافة صفحات المنصة العامة والإدارية.' : 'Defines the operational season year across all pages.' ?></span>
                            </div>
                            <div>
                                <label class="cms-field-label">
                                    <?= $isRtl ? 'موسم الحج الهجري' : 'Hijri Hajj Season Label' ?> <span style="color: #DC2626;">*</span>
                                </label>
                                <input type="text" name="current_hajj_season_hijri" class="admin-input" style="width: 100%;" value="<?= e($branding['current_hajj_season_hijri'] ?? '1447هـ') ?>" placeholder="1447هـ" dir="rtl" required>
                                <span class="cms-field-hint"><?= $isRtl ? 'الرمز الهجري المعتمد (مثال: 1447هـ دون تكرار اللاحقة).' : 'Hijri season representation (e.g. 1447H).' ?></span>
                            </div>
                        </div>

                        <!-- Row 4: Public Contact Email -->
                        <div>
                            <label class="cms-field-label">
                                <?= $isRtl ? 'البريد الإلكتروني العام للتواصل' : 'Public Contact Email' ?>
                            </label>
                            <input type="email" name="platform_contact_email" class="admin-input" style="width: 100%;" value="<?= e($branding['platform_contact_email'] ?? '') ?>" placeholder="contact@example.com" dir="ltr">
                            <span class="cms-field-hint"><?= $isRtl ? 'يُعرض في تذييل الموقع العام وقنوات التواصل الرسمية.' : 'Displayed in public footer and official inquiry channels.' ?></span>
                        </div>

                        <!-- Row 5: Visual Identity Assets Upload Cards -->
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 1rem;">
                            <!-- Main Logo Card -->
                            <div class="cms-upload-box">
                                <label class="cms-field-label" style="margin-bottom: 0.5rem;"><?= $isRtl ? 'الشعار الرئيسي (Logo)' : 'Primary Logo' ?></label>
                                <div id="preview_box_platform_logo_url" style="width: 100%; height: 60px; background: var(--admin-bg-surface); border: 1px solid var(--admin-border-subtle); border-radius: 8px; display: flex; align-items: center; justify-content: center; margin-bottom: 0.75rem; padding: 0.25rem 0.5rem; overflow: hidden;">
                                    <?php if (!empty($branding['platform_logo_url'])): ?>
                                        <img src="<?= base_url($branding['platform_logo_url']) ?>" alt="Logo" style="max-height: 48px; max-width: 100%; object-fit: contain;">
                                    <?php else: ?>
                                        <div style="font-size: 0.75rem; color: var(--admin-text-muted); display: flex; align-items: center; gap: 0.35rem;">
                                            <?= icon('image', 'icon-xs') ?>
                                            <span><?= $isRtl ? 'الشعار النصي الافتراضي' : 'Default Text Logo' ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div style="display: flex; align-items: center; gap: 0.45rem; width: 100%;">
                                    <input type="file" name="logo_file" accept=".png,.jpg,.jpeg,.webp" class="cms-file-input" style="flex: 1; min-width: 0; width: auto;">
                                    <?php if (!empty($branding['platform_logo_url'])): ?>
                                        <button type="button"
                                                class="admin-action-icon-btn admin-action-trash branding-asset-delete-btn"
                                                data-asset-key="platform_logo_url"
                                                data-confirm-msg="<?= e($isRtl ? 'هل أنت متأكد من رغبتك في حذف الشعار الرئيسي؟' : 'Are you sure you want to remove the Primary Logo?') ?>"
                                                title="<?= e($isRtl ? 'حذف الشعار الرئيسي' : 'Remove Primary Logo') ?>"
                                                aria-label="<?= e($isRtl ? 'حذف الشعار الرئيسي' : 'Remove Primary Logo') ?>"
                                                style="flex-shrink: 0; width: 30px; height: 30px; border-radius: 6px; padding: 0; display: inline-flex; align-items: center; justify-content: center; cursor: pointer;">
                                            <?= icon('trash', 'icon-xs') ?>
                                        </button>
                                    <?php endif; ?>
                                </div>
                                <span class="cms-field-hint"><?= $isRtl ? 'PNG, JPG, WEBP (حد أقصى 2MB)' : 'PNG, JPG, WEBP (Max 2MB)' ?></span>
                            </div>

                            <!-- Compact Icon Card -->
                            <div class="cms-upload-box">
                                <label class="cms-field-label" style="margin-bottom: 0.5rem;"><?= $isRtl ? 'الأيقونة المربعة (Brand Icon)' : 'Square Brand Icon' ?></label>
                                <div id="preview_box_platform_icon_url" style="width: 100%; height: 60px; background: var(--admin-bg-surface); border: 1px solid var(--admin-border-subtle); border-radius: 8px; display: flex; align-items: center; justify-content: center; margin-bottom: 0.75rem; overflow: hidden;">
                                    <?php if (!empty($branding['platform_icon_url'])): ?>
                                        <img src="<?= base_url($branding['platform_icon_url']) ?>" alt="Icon" style="width: 38px; height: 38px; object-fit: contain;">
                                    <?php else: ?>
                                        <div style="width: 38px; height: 38px; border-radius: 8px; background: var(--admin-emerald-subtle); color: var(--admin-emerald); display: flex; align-items: center; justify-content: center;">
                                            <?= icon('kaaba', 'icon-sm') ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div style="display: flex; align-items: center; gap: 0.45rem; width: 100%;">
                                    <input type="file" name="icon_file" accept=".png,.jpg,.jpeg,.webp" class="cms-file-input" style="flex: 1; min-width: 0; width: auto;">
                                    <?php if (!empty($branding['platform_icon_url'])): ?>
                                        <button type="button"
                                                class="admin-action-icon-btn admin-action-trash branding-asset-delete-btn"
                                                data-asset-key="platform_icon_url"
                                                data-confirm-msg="<?= e($isRtl ? 'هل أنت متأكد من رغبتك في حذف الأيقونة المربعة؟' : 'Are you sure you want to remove the Square Brand Icon?') ?>"
                                                title="<?= e($isRtl ? 'حذف الأيقونة المربعة' : 'Remove Square Brand Icon') ?>"
                                                aria-label="<?= e($isRtl ? 'حذف الأيقونة المربعة' : 'Remove Square Brand Icon') ?>"
                                                style="flex-shrink: 0; width: 30px; height: 30px; border-radius: 6px; padding: 0; display: inline-flex; align-items: center; justify-content: center; cursor: pointer;">
                                            <?= icon('trash', 'icon-xs') ?>
                                        </button>
                                    <?php endif; ?>
                                </div>
                                <span class="cms-field-hint"><?= $isRtl ? 'PNG, JPG, WEBP (حد أقصى 1MB)' : 'PNG, JPG, WEBP (Max 1MB)' ?></span>
                            </div>

                            <!-- Favicon Card -->
                            <div class="cms-upload-box">
                                <label class="cms-field-label" style="margin-bottom: 0.5rem;"><?= $isRtl ? 'أيقونة المتصفح (Favicon)' : 'Browser Favicon' ?></label>
                                <div id="preview_box_platform_favicon_url" style="width: 100%; height: 60px; background: var(--admin-bg-surface); border: 1px solid var(--admin-border-subtle); border-radius: 8px; display: flex; align-items: center; justify-content: center; margin-bottom: 0.75rem; overflow: hidden;">
                                    <?php if (!empty($branding['platform_favicon_url'])): ?>
                                        <img src="<?= base_url($branding['platform_favicon_url']) ?>" alt="Favicon" style="width: 28px; height: 28px; object-fit: contain;">
                                    <?php else: ?>
                                        <div style="width: 28px; height: 28px; border-radius: 4px; background: #fff; border: 1px solid var(--admin-border-medium); display: flex; align-items: center; justify-content: center;">
                                            <?= icon('kaaba', 'icon-xs') ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div style="display: flex; align-items: center; gap: 0.45rem; width: 100%;">
                                    <input type="file" name="favicon_file" accept=".ico,.png,.webp" class="cms-file-input" style="flex: 1; min-width: 0; width: auto;">
                                    <?php if (!empty($branding['platform_favicon_url'])): ?>
                                        <button type="button"
                                                class="admin-action-icon-btn admin-action-trash branding-asset-delete-btn"
                                                data-asset-key="platform_favicon_url"
                                                data-confirm-msg="<?= e($isRtl ? 'هل أنت متأكد من رغبتك في حذف أيقونة المتصفح؟' : 'Are you sure you want to remove the Browser Favicon?') ?>"
                                                title="<?= e($isRtl ? 'حذف أيقونة المتصفح' : 'Remove Browser Favicon') ?>"
                                                aria-label="<?= e($isRtl ? 'حذف أيقونة المتصفح' : 'Remove Browser Favicon') ?>"
                                                style="flex-shrink: 0; width: 30px; height: 30px; border-radius: 6px; padding: 0; display: inline-flex; align-items: center; justify-content: center; cursor: pointer;">
                                            <?= icon('trash', 'icon-xs') ?>
                                        </button>
                                    <?php endif; ?>
                                </div>
                                <span class="cms-field-hint"><?= $isRtl ? 'ICO, PNG (32×32 أو 48×48)' : 'ICO, PNG (32×32 or 48×48)' ?></span>
                            </div>
                        </div>

                        <!-- Row 6: Submit Button -->
                        <div style="display: flex; justify-content: flex-end; padding-top: 1rem; border-top: 1px solid var(--admin-border-subtle);">
                            <button type="submit" class="admin-btn admin-btn-emerald" style="padding: 0.75rem 1.75rem; font-weight: 700;">
                                <?= icon('check', 'icon-xs') ?>
                                <span><?= $isRtl ? 'حفظ إعدادات الهوية والموسم' : 'Save Identity & Season Settings' ?></span>
                            </button>
                        </div>
                    </div>
                </form>

                <!-- Right: Live Visual Preview Card -->
                <div class="cms-preview-card" aria-label="<?= $isRtl ? 'معاينة الهوية المعتمدة' : 'Live Brand Preview' ?>">
                    <div class="cms-preview-header">
                        <span style="font-weight: 700; font-size: 0.85rem; color: var(--admin-text-title);"><?= $isRtl ? 'معاينة الهوية المعتمدة' : 'Active Brand Preview' ?></span>
                        <span class="status-pill status-submitted"><?= $isRtl ? 'معاينة مباشرة' : 'Live Preview' ?></span>
                    </div>

                    <div class="cms-preview-body">
                        <!-- Brand Identity Display -->
                        <div style="display: flex; align-items: center; gap: 0.85rem; margin-bottom: 1.25rem;">
                            <div id="live_preview_platform_icon_url" class="brand-icon-box" style="width: 48px; height: 48px; border-radius: 12px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; background: var(--admin-emerald-subtle); color: var(--admin-emerald); border: 1px solid rgba(13, 92, 70, 0.15);">
                                <?php if (!empty($branding['platform_icon_url'])): ?>
                                    <img src="<?= base_url($branding['platform_icon_url']) ?>" alt="Icon" style="width: 32px; height: 32px; object-fit: contain;">
                                <?php else: ?>
                                    <?= icon('kaaba', 'icon-md') ?>
                                <?php endif; ?>
                            </div>
                            <div style="min-width: 0; flex: 1;">
                                <div style="font-weight: 800; font-size: 1.25rem; color: var(--admin-text-title); line-height: 1.2;">
                                    <?= e($branding['platform_name_' . $currentLang] ?? 'حجك') ?>
                                </div>
                                <div style="font-size: 0.78rem; color: var(--admin-text-muted); margin-top: 0.2rem; line-height: 1.4; word-break: break-word;">
                                    <?= e($branding['platform_short_description_' . $currentLang] ?? ($isRtl ? 'منصة مستقلة لاكتشاف ومقارنة حملات الحج' : 'Independent platform for discovering and comparing Hajj campaigns')) ?>
                                </div>
                            </div>
                        </div>

                        <!-- Season Badge Live Display -->
                        <div style="background: var(--admin-bg-base); border: 1px solid var(--admin-border-subtle); border-radius: 8px; padding: 0.85rem; margin-bottom: 1rem;">
                            <span style="font-size: 0.75rem; color: var(--admin-text-muted); display: block; margin-bottom: 0.35rem;">
                                <?= $isRtl ? 'شارة الموسم التشغيلي العام:' : 'Operational Season Badge:' ?>
                            </span>
                            <div style="display: inline-flex; align-items: center; gap: 0.5rem; font-weight: 700; font-size: 0.88rem; color: var(--admin-emerald);">
                                <?= icon('kaaba', 'icon-xs') ?>
                                <span><?= $isRtl ? 'موسم حج ' . e($branding['current_hajj_season_hijri']) . ' - ' . e($branding['current_hajj_season']) . 'م' : 'Hajj Season ' . e($branding['current_hajj_season_hijri']) . ' - ' . e($branding['current_hajj_season']) . 'G' ?></span>
                            </div>
                        </div>

                        <!-- Favicon Miniature Preview -->
                        <div style="display: flex; align-items: center; justify-content: space-between; font-size: 0.8rem; color: var(--admin-text-muted); border-top: 1px solid var(--admin-border-subtle); padding-top: 0.75rem;">
                            <span><?= $isRtl ? 'أيقونة التبويب (Favicon)' : 'Favicon Icon' ?></span>
                            <div id="live_preview_platform_favicon_url" style="width: 24px; height: 24px; border: 1px solid var(--admin-border-medium); border-radius: 4px; display: flex; align-items: center; justify-content: center; background: #fff;">
                                <?php if (!empty($branding['platform_favicon_url'])): ?>
                                    <img src="<?= base_url($branding['platform_favicon_url']) ?>" alt="Favicon" style="width: 16px; height: 16px; object-fit: contain;">
                                <?php else: ?>
                                    <?= icon('kaaba', 'icon-xs') ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 4. Homepage Sections Management (CMS Modules) -->
    <section class="admin-card" style="margin-bottom: 2rem;">
        <div class="admin-card-header">
            <div class="card-title-wrap">
                <div class="card-title-icon">
                    <?= icon('sliders', 'icon-sm') ?>
                </div>
                <h2 class="card-heading"><?= $isRtl ? 'إدارة أقسام المحتوى الرئيسية' : 'Homepage Content Modules' ?></h2>
            </div>
            <span class="status-pill status-submitted">
                <?= count($sections) ?> <?= $isRtl ? 'أقسام معتمدة' : 'modules' ?>
            </span>
        </div>

        <div class="admin-card-body" style="padding: 1.5rem;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(310px, 1fr)); gap: 1.25rem;">
                <?php foreach ($sections as $sec): ?>
                    <?php
                        $sKey = $sec['section_key'];
                        $meta = $sectionLabels[$sKey] ?? [
                            'ar' => $sec['title_ar'] ?? $sKey,
                            'en' => $sec['title_en'] ?? $sKey,
                            'icon' => 'layers',
                        ];
                        $isEnabled = (int)($sec['is_enabled'] ?? 1) === 1;
                        $title = $isRtl ? ($sec['title_ar'] ?: $meta['ar']) : ($sec['title_en'] ?: $meta['en']);
                        $subtitle = $isRtl ? ($sec['subtitle_ar'] ?? '') : ($sec['subtitle_en'] ?? '');
                    ?>
                    <div class="cms-module-card">
                        <div class="cms-module-header">
                            <div class="cms-module-icon">
                                <?= icon($meta['icon'], 'icon-sm') ?>
                            </div>
                            <div class="cms-module-titles">
                                <h4 class="cms-module-title"><?= e($title) ?></h4>
                                <span class="cms-module-key">#<?= e($sKey) ?></span>
                            </div>
                            <div>
                                <?php if ($isEnabled): ?>
                                    <span class="status-pill status-published" style="font-size: 0.72rem;"><?= $isRtl ? 'مفعّل' : 'Active' ?></span>
                                <?php else: ?>
                                    <span class="status-pill status-archived" style="font-size: 0.72rem;"><?= $isRtl ? 'معطل' : 'Hidden' ?></span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if ($subtitle !== ''): ?>
                            <p class="cms-module-desc"><?= e($subtitle) ?></p>
                        <?php endif; ?>

                        <div class="cms-module-footer">
                            <span style="font-size: 0.75rem; color: var(--admin-text-muted);">
                                <?= $isRtl ? 'الترتيب: ' : 'Order: ' ?><strong><?= (int)($sec['sort_order'] ?? 0) ?></strong>
                            </span>

                            <!-- Toggle Visibility Form -->
                            <form method="POST" action="<?= base_url('website/admin/content/action.php') ?>" style="display: inline;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="toggle_section">
                                <input type="hidden" name="section_key" value="<?= e($sKey) ?>">
                                <input type="hidden" name="return_url" value="<?= e($currentUri) ?>">
                                <?php if ($isEnabled): ?>
                                    <button type="submit" class="admin-btn admin-btn-outline" style="padding: 0.3rem 0.6rem; font-size: 0.75rem;" title="<?= $isRtl ? 'إخفاء هذا القسم من الصفحة العامة' : 'Hide section from public page' ?>">
                                        <?= icon('eye-off', 'icon-xs') ?>
                                        <span><?= $isRtl ? 'إخفاء' : 'Hide' ?></span>
                                    </button>
                                <?php else: ?>
                                    <button type="submit" class="admin-btn admin-btn-emerald" style="padding: 0.3rem 0.6rem; font-size: 0.75rem;" title="<?= $isRtl ? 'تفعيل وإظهار هذا القسم' : 'Enable section' ?>">
                                        <?= icon('eye', 'icon-xs') ?>
                                        <span><?= $isRtl ? 'إظهار' : 'Show' ?></span>
                                    </button>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- 5. Hero Slides CMS List -->
    <section class="admin-card" style="margin-bottom: 2rem;">
        <div class="admin-card-header">
            <div class="card-title-wrap">
                <div class="card-title-icon">
                    <?= icon('sparkles', 'icon-sm') ?>
                </div>
                <h2 class="card-heading"><?= $isRtl ? 'شرائح الواجهة الرئيسية (Hero Slides)' : 'Homepage Hero Slides' ?></h2>
            </div>
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <span class="status-pill status-submitted">
                    <?= count($slides) ?> <?= $isRtl ? 'شرائح' : 'slides' ?>
                </span>
                <a href="<?= base_url('website/admin/content/hero/create.php') ?>" class="admin-btn admin-btn-emerald admin-btn-sm" style="display: inline-flex; align-items: center; gap: 0.4rem;">
                    <?= icon('plus', 'icon-xs') ?>
                    <span><?= $isRtl ? 'إضافة شريحة جديدة' : 'Add Hero Slide' ?></span>
                </a>
            </div>
        </div>

        <div class="admin-card-body" style="padding: 0;">
            <div class="admin-table-container">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th><?= $isRtl ? 'الصورة' : 'Image' ?></th>
                            <th><?= $isRtl ? 'العنوان والتمييز' : 'Title & Highlight' ?></th>
                            <th><?= $isRtl ? 'الشارة' : 'Badge' ?></th>
                            <th><?= $isRtl ? 'الإجراء الأساسي (CTA)' : 'Primary Action' ?></th>
                            <th><?= $isRtl ? 'الترتيب' : 'Sort' ?></th>
                            <th><?= $isRtl ? 'الحالة' : 'Status' ?></th>
                            <th><?= $isRtl ? 'الإجراءات' : 'Actions' ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($slides as $slide): ?>
                            <?php
                                $sId = (int)$slide['id'];
                                $title = $isRtl ? $slide['title_ar'] : $slide['title_en'];
                                $highlight = $isRtl ? ($slide['highlight_ar'] ?? '') : ($slide['highlight_en'] ?? '');
                                $badge = $isRtl ? ($slide['badge_ar'] ?? '') : ($slide['badge_en'] ?? '');
                                $ctaLabel = $isRtl ? ($slide['primary_cta_label_ar'] ?? '') : ($slide['primary_cta_label_en'] ?? '');
                                $ctaUrl = $slide['primary_cta_url'] ?? '';
                                $imgUrl = $slide['image_url'] ?? 'images/hero/slide_kaaba.jpg';
                            ?>
                            <tr>
                                <!-- Thumbnail -->
                                <td>
                                    <div style="width: 72px; height: 46px; border-radius: 6px; overflow: hidden; background: #000; border: 1px solid var(--admin-border-subtle); display: flex; align-items: center; justify-content: center;">
                                        <img src="<?= e(get_hero_slide_image_url($imgUrl)) ?>" alt="" style="width: 100%; height: 100%; object-fit: cover;">
                                    </div>
                                </td>

                                <!-- Title & Highlight -->
                                <td>
                                    <div style="display: flex; flex-direction: column; gap: 0.15rem; max-width: 320px;">
                                        <span style="font-weight: 700; font-size: 0.88rem; color: var(--admin-text-main);">
                                            <?= e($title) ?>
                                        </span>
                                        <?php if ($highlight !== ''): ?>
                                            <span style="font-size: 0.8rem; color: var(--admin-gold-dark); font-weight: 600;">
                                                <?= e($highlight) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <!-- Badge -->
                                <td>
                                    <?php if ($badge !== ''): ?>
                                        <span class="status-pill status-submitted" style="font-size: 0.75rem;">
                                            <?= icon($slide['badge_icon'] ?? 'kaaba', 'icon-xs') ?>
                                            <span><?= e($badge) ?></span>
                                        </span>
                                    <?php else: ?>
                                        <span style="color: var(--admin-text-muted);">—</span>
                                    <?php endif; ?>
                                </td>

                                <!-- CTA -->
                                <td>
                                    <?php if ($ctaLabel !== ''): ?>
                                        <div style="display: flex; flex-direction: column; font-size: 0.8rem;">
                                            <span style="font-weight: 600; color: var(--admin-text-main);"><?= e($ctaLabel) ?></span>
                                            <span style="color: var(--admin-text-muted); font-size: 0.72rem; font-family: monospace;"><?= e($ctaUrl) ?></span>
                                        </div>
                                    <?php else: ?>
                                        <span style="color: var(--admin-text-muted);">—</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Sort Order -->
                                <td>
                                    <span style="font-weight: 600; font-size: 0.85rem;"><?= (int)$slide['sort_order'] ?></span>
                                </td>

                                <!-- Status -->
                                <td>
                                    <?php if (($slide['status'] ?? '') === 'published'): ?>
                                        <span class="status-pill status-published"><?= $isRtl ? 'منشورة' : 'Published' ?></span>
                                    <?php else: ?>
                                        <span class="status-pill status-draft"><?= $isRtl ? 'مسودة' : 'Draft' ?></span>
                                    <?php endif; ?>
                                </td>

                                <!-- Actions -->
                                <td>
                                    <div class="review-actions-cluster" style="display: flex; align-items: center; gap: 0.5rem;">
                                        <!-- Edit Hero Slide (Green Pencil, Icon-Only) -->
                                        <a href="<?= base_url('website/admin/content/hero/edit.php?id=' . $sId) ?>" 
                                           class="admin-action-icon-btn admin-action-edit" 
                                           title="<?= $isRtl ? 'تعديل الشريحة' : 'Edit Slide' ?>" 
                                           aria-label="<?= $isRtl ? 'تعديل الشريحة' : 'Edit Slide' ?>">
                                            <?= icon('edit', 'icon-xs') ?>
                                        </a>

                                        <!-- Archive Action (Red Trash, Icon-Only, Soft delete only) -->
                                        <form method="POST" action="<?= base_url('website/admin/content/action.php') ?>" style="display: inline;" onsubmit="return confirm('<?= $isRtl ? 'هل أنت متأكد من رغبتك في أرشفة هذه الشريحة؟' : 'Are you sure you want to archive this slide?' ?>');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="archive_slide">
                                            <input type="hidden" name="slide_id" value="<?= $sId ?>">
                                            <input type="hidden" name="return_url" value="<?= e($currentUri) ?>">
                                            <button type="submit" 
                                                    class="admin-action-icon-btn admin-action-trash" 
                                                    title="<?= $isRtl ? 'أرشفة الشريحة' : 'Archive Slide' ?>" 
                                                    aria-label="<?= $isRtl ? 'أرشفة الشريحة' : 'Archive Slide' ?>">
                                                <?= icon('trash', 'icon-xs') ?>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>

<script>
(function () {
    const deleteButtons = document.querySelectorAll('.branding-asset-delete-btn');
    if (!deleteButtons.length) return;

    const actionUrl = <?= json_encode(base_url('website/admin/content/action.php')) ?>;
    const fallbacks = {
        platform_logo_url: {
            box: <?= json_encode('<div style="font-size: 0.75rem; color: var(--admin-text-muted); display: flex; align-items: center; gap: 0.35rem;">' . icon('image', 'icon-xs') . '<span>' . ($isRtl ? 'الشعار النصي الافتراضي' : 'Default Text Logo') . '</span></div>') ?>
        },
        platform_icon_url: {
            box: <?= json_encode('<div style="width: 38px; height: 38px; border-radius: 8px; background: var(--admin-emerald-subtle); color: var(--admin-emerald); display: flex; align-items: center; justify-content: center;">' . icon('kaaba', 'icon-sm') . '</div>') ?>,
            live: <?= json_encode(icon('kaaba', 'icon-md')) ?>
        },
        platform_favicon_url: {
            box: <?= json_encode('<div style="width: 28px; height: 28px; border-radius: 4px; background: #fff; border: 1px solid var(--admin-border-medium); display: flex; align-items: center; justify-content: center;">' . icon('kaaba', 'icon-xs') . '</div>') ?>,
            live: <?= json_encode(icon('kaaba', 'icon-xs')) ?>
        }
    };

    deleteButtons.forEach(function (btn) {
        btn.addEventListener('click', async function () {
            const assetKey = btn.dataset.assetKey || '';
            const confirmMsg = btn.dataset.confirmMsg || '';
            if (!assetKey || !window.confirm(confirmMsg)) {
                return;
            }

            const form = btn.closest('form');
            const csrfInput = form ? form.querySelector('input[name="_csrf_token"]') : null;
            const csrfToken = csrfInput ? csrfInput.value : '';

            btn.disabled = true;
            btn.style.opacity = '0.6';

            try {
                const payload = new FormData();
                payload.append('_csrf_token', csrfToken);
                payload.append('action', 'delete_branding_asset');
                payload.append('asset_key', assetKey);
                payload.append('ajax', '1');

                const response = await fetch(actionUrl, {
                    method: 'POST',
                    body: payload,
                    credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                const result = await response.json();

                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'Delete failed');
                }

                // 1. Update card preview box immediately
                const previewBox = document.getElementById('preview_box_' + assetKey);
                if (previewBox && fallbacks[assetKey]) {
                    previewBox.innerHTML = fallbacks[assetKey].box;
                }

                // 2. Update Active Brand Preview card immediately if applicable
                const livePreviewBox = document.getElementById('live_preview_' + assetKey);
                if (livePreviewBox && fallbacks[assetKey] && fallbacks[assetKey].live) {
                    livePreviewBox.innerHTML = fallbacks[assetKey].live;
                }

                // 3. Clear file input in this row and remove the trash button
                const rowContainer = btn.parentElement;
                const fileInput = rowContainer ? rowContainer.querySelector('input[type="file"]') : null;
                if (fileInput) {
                    fileInput.value = '';
                }
                btn.remove();
            } catch (err) {
                btn.disabled = false;
                btn.style.opacity = '';
                window.alert(err.message || <?= json_encode($isRtl ? 'تعذر حذف الأصل. يرجى المحاولة مجدداً.' : 'Unable to delete asset. Please try again.') ?>);
            }
        });
    });
})();
</script>

<?php require_once dirname(__DIR__) . '/includes/layout-end.php'; ?>
