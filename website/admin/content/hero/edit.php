<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin Hero Slide Edit Page (Refined Layout)
 * Route: website/admin/content/hero/edit.php?id=<REAL_ID>
 * 
 * Enterprise-grade CMS slide editor with balanced bilingual typography,
 * 16:7 visual preview frame, clean CTA routing, and sticky action bar.
 */

require_once dirname(__DIR__, 2) . '/bootstrap.php';

require_role('admin');

use HajjPlatform\Core\Session;
use HajjPlatform\Services\AdminContentService;

$activeAdminPage = 'content';
$pageTitle = $isRtl ? 'تعديل الشريحة الرئيسية | إدارة المحتوى' : 'Edit Hero Slide | Content Management';

$slideId = (int)($_GET['id'] ?? 0);
if ($slideId <= 0) {
    Session::set('content_flash', [
        'type' => 'error',
        'message_ar' => 'معرف الشريحة غير صالح.',
        'message_en' => 'Invalid slide ID provided.',
    ]);
    redirect(base_url('website/admin/content/index.php'));
}

$contentService = new AdminContentService();
$slide = $contentService->getHeroSlide($slideId);

if (!$slide) {
    Session::set('content_flash', [
        'type' => 'error',
        'message_ar' => 'الشريحة المطلوبة غير موجودة.',
        'message_en' => 'Requested hero slide could not be found.',
    ]);
    redirect(base_url('website/admin/content/index.php'));
}

$flash = Session::get('content_flash');
Session::remove('content_flash');

require_once dirname(__DIR__, 2) . '/includes/layout-start.php';
?>

<div class="admin-dashboard-container">
    <div class="hero-editor-container">
        <!-- Unified Professional Page Header Card -->
        <header class="hero-header-card" aria-label="<?= $isRtl ? 'ترويسة صفحة تعديل الشريحة' : 'Hero Slide Edit Header' ?>">
            <!-- Top Row: Breadcrumb Navigation -->
            <nav class="hero-header-nav" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumbs' ?>">
                <div class="hero-header-breadcrumbs">
                    <a href="<?= base_url('website/admin/index.php') ?>" class="hero-header-crumb"><?= $isRtl ? 'الرئيسية' : 'Dashboard' ?></a>
                    <span class="hero-header-crumb-sep" aria-hidden="true">/</span>
                    <a href="<?= base_url('website/admin/content/index.php') ?>" class="hero-header-crumb"><?= $isRtl ? 'إدارة المحتوى' : 'Content Management' ?></a>
                    <span class="hero-header-crumb-sep" aria-hidden="true">/</span>
                    <span class="hero-header-crumb current" aria-current="page"><?= $isRtl ? 'تعديل الشريحة #' . $slideId : 'Edit Slide #' . $slideId ?></span>
                </div>
            </nav>

            <!-- Main Row: Identity (Icon + Title + Status + Description) & Return Action -->
            <div class="hero-header-main-row">
                <div class="hero-header-identity">
                    <div class="hero-header-icon-box" aria-hidden="true">
                        <?= icon('sliders', 'icon-md') ?>
                    </div>
                    <div class="hero-header-titles-wrap">
                        <div class="hero-header-title-row">
                            <h1 class="hero-header-title">
                                <?= $isRtl ? 'تعديل الشريحة الرئيسية #' . $slideId : 'Edit Hero Slide #' . $slideId ?>
                            </h1>

                            <!-- Semantic Status Badge directly beside Title -->
                            <?php if ($slide['status'] === 'published'): ?>
                                <span class="status-pill status-published"><?= $isRtl ? 'منشورة حالياً' : 'Published' ?></span>
                            <?php elseif ($slide['status'] === 'draft'): ?>
                                <span class="status-pill status-draft"><?= $isRtl ? 'مسودة' : 'Draft' ?></span>
                            <?php else: ?>
                                <span class="status-pill status-archived"><?= $isRtl ? 'مؤرشفة' : 'Archived' ?></span>
                            <?php endif; ?>
                        </div>
                        <p class="hero-header-desc">
                            <?= $isRtl ? 'تعديل محتوى الشريحة وعناوينها وصورتها وروابطها وحالة نشرها.' : 'Update slide copy, visual background, CTA destinations and publication status.' ?>
                        </p>
                    </div>
                </div>

                <!-- Far Opposite Side: Back to Content Management Action -->
                <div class="hero-header-action-wrap">
                    <a href="<?= base_url('website/admin/content/index.php') ?>" class="hero-header-back-btn">
                        <?= icon($isRtl ? 'arrow-right' : 'arrow-left', 'icon-xs') ?>
                        <span><?= $isRtl ? 'العودة لإدارة المحتوى' : 'Back to Content Management' ?></span>
                    </a>
                </div>
            </div>
        </header>

        <!-- Flash Feedback -->
        <?php if ($flash): ?>
            <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?>" style="margin-bottom: 0;">
                <?= icon($flash['type'] === 'success' ? 'check' : 'alert-circle', 'icon-sm') ?>
                <span><?= e($isRtl ? $flash['message_ar'] : $flash['message_en']) ?></span>
            </div>
        <?php endif; ?>

        <!-- Slide Edit Form -->
        <form method="POST" action="<?= base_url('website/admin/content/action.php') ?>" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 1.5rem;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_slide">
            <input type="hidden" name="id" value="<?= (int)$slide['id'] ?>">
            <input type="hidden" name="existing_image_url" value="<?= e($slide['image_url'] ?? '') ?>">
            <input type="hidden" name="return_url" value="website/admin/content/hero/edit.php?id=<?= (int)$slide['id'] ?>">

            <!-- Card 1: Hero Background Image -->
            <div class="hero-editor-card">
                <div class="hero-editor-card-header">
                    <h2 class="hero-editor-card-title">
                        <?= icon('image', 'icon-sm') ?>
                        <span><?= $isRtl ? 'صورة الشريحة الخلفية' : 'Hero Background Image' ?></span>
                    </h2>
                    <span class="cms-field-hint" style="margin: 0;">
                        <?= $isRtl ? 'تظهر بدقة عالية مع تظليل داكن في أعلى الصفحة الرئيسية' : 'Displays in full resolution with cinematic overlay' ?>
                    </span>
                </div>
                <div class="hero-editor-card-body">
                    <div class="hero-image-grid">
                        <!-- Current Image Preview -->
                        <div>
                            <div class="hero-preview-frame">
                                <img id="imagePreview" src="<?= e(get_hero_slide_image_url($slide['image_url'] ?? '')) ?>" alt="Preview">
                                <span class="hero-preview-tag">
                                    <?= $isRtl ? 'الصورة الحالية للشريحة' : 'Current Active Image' ?>
                                </span>
                            </div>
                        </div>

                        <!-- Replacement Upload Area -->
                        <div class="hero-upload-pane">
                            <label for="imageFileInput" class="cms-field-label">
                                <?= $isRtl ? 'استبدال صورة الشريحة' : 'Replace Hero Background' ?>
                            </label>
                            <input type="file" name="image_file" id="imageFileInput" accept=".jpg,.jpeg,.png,.webp" class="admin-input" style="padding: 0.5rem; width: 100%;" onchange="previewSlideImage(this)">
                            
                            <div style="display: flex; flex-direction: column; gap: 0.25rem; margin-top: 0.25rem;">
                                <span class="cms-field-hint" style="margin: 0; font-weight: 600; color: var(--admin-text-main);">
                                    <?= $isRtl ? 'الملفات المدعومة: JPG, JPEG, PNG, WEBP (الحد الأقصى: 5MB)' : 'Supported: JPG, JPEG, PNG, WEBP (Max: 5MB)' ?>
                                </span>
                                <span class="cms-field-hint" style="margin: 0;">
                                    <?= $isRtl ? 'ستبقى الصورة الحالية كما هي دون تغيير ما لم تقم باختيار ملف جديد.' : 'Existing image will remain unchanged unless you select a new file.' ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card 2: Slide Content (Bilingual Two-Column) -->
            <div class="hero-editor-card">
                <div class="hero-editor-card-header">
                    <h2 class="hero-editor-card-title">
                        <?= icon('document', 'icon-sm') ?>
                        <span><?= $isRtl ? 'محتوى الشريحة' : 'Slide Content' ?></span>
                    </h2>
                    <span class="cms-field-hint" style="margin: 0;">
                        <?= $isRtl ? 'العناوين والنصوص ثنائية اللغة' : 'Bilingual titles, accents and copy' ?>
                    </span>
                </div>
                <div class="hero-editor-card-body">
                    <div class="hero-bilingual-grid">
                        <!-- Arabic Content Column (RTL) -->
                        <div class="hero-lang-column">
                            <span class="hero-lang-pill">
                                <?= icon('globe', 'icon-xs') ?>
                                <span><?= $isRtl ? 'المحتوى باللغة العربية (RTL)' : 'Arabic Content (RTL)' ?></span>
                            </span>

                            <!-- Main Title (AR) -->
                            <div>
                                <label for="title_ar" class="cms-field-label">
                                    <?= $isRtl ? 'العنوان الرئيسي (بالعربية)' : 'Main Title (Arabic)' ?> <span style="color: #DC2626;">*</span>
                                </label>
                                <input type="text" id="title_ar" name="title_ar" class="admin-input" style="width: 100%;" value="<?= e($slide['title_ar'] ?? '') ?>" dir="rtl" required>
                            </div>

                            <!-- Highlight Accent (AR) -->
                            <div>
                                <label for="highlight_ar" class="cms-field-label">
                                    <?= $isRtl ? 'النص المميز ذهبياً (بالعربية)' : 'Highlighted Accent (Arabic)' ?>
                                </label>
                                <input type="text" id="highlight_ar" name="highlight_ar" class="admin-input" style="width: 100%;" value="<?= e($slide['highlight_ar'] ?? '') ?>" dir="rtl">
                                <span class="cms-field-hint"><?= $isRtl ? 'يظهر بلون ذهبي دافئ مميز بجوار العنوان الرئيسي.' : 'Renders with warm gold accent next to the title.' ?></span>
                            </div>

                            <!-- Description (AR) -->
                            <div>
                                <label for="description_ar" class="cms-field-label">
                                    <?= $isRtl ? 'الوصف التوضيحي (بالعربية)' : 'Description (Arabic)' ?> <span style="color: #DC2626;">*</span>
                                </label>
                                <textarea id="description_ar" name="description_ar" class="admin-input" style="width: 100%; min-height: 125px; resize: vertical; line-height: 1.6;" rows="4" dir="rtl" required><?= e($slide['description_ar'] ?? '') ?></textarea>
                            </div>
                        </div>

                        <!-- English Content Column (LTR) -->
                        <div class="hero-lang-column">
                            <span class="hero-lang-pill">
                                <?= icon('globe', 'icon-xs') ?>
                                <span><?= $isRtl ? 'المحتوى باللغة الإنجليزية (LTR)' : 'English Content (LTR)' ?></span>
                            </span>

                            <!-- Main Title (EN) -->
                            <div>
                                <label for="title_en" class="cms-field-label">
                                    <?= $isRtl ? 'العنوان الرئيسي (بالإنجليزية)' : 'Main Title (English)' ?> <span style="color: #DC2626;">*</span>
                                </label>
                                <input type="text" id="title_en" name="title_en" class="admin-input" style="width: 100%;" value="<?= e($slide['title_en'] ?? '') ?>" dir="ltr" required>
                            </div>

                            <!-- Highlight Accent (EN) -->
                            <div>
                                <label for="highlight_en" class="cms-field-label">
                                    <?= $isRtl ? 'النص المميز ذهبياً (بالإنجليزية)' : 'Highlighted Accent (English)' ?>
                                </label>
                                <input type="text" id="highlight_en" name="highlight_en" class="admin-input" style="width: 100%;" value="<?= e($slide['highlight_en'] ?? '') ?>" dir="ltr">
                                <span class="cms-field-hint"><?= $isRtl ? 'التمييز الذهبي باللغة الإنجليزية.' : 'Golden accent text in English.' ?></span>
                            </div>

                            <!-- Description (EN) -->
                            <div>
                                <label for="description_en" class="cms-field-label">
                                    <?= $isRtl ? 'الوصف التوضيحي (بالإنجليزية)' : 'Description (English)' ?> <span style="color: #DC2626;">*</span>
                                </label>
                                <textarea id="description_en" name="description_en" class="admin-input" style="width: 100%; min-height: 125px; resize: vertical; line-height: 1.6;" rows="4" dir="ltr" required><?= e($slide['description_en'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card 3: Slide Badge -->
            <div class="hero-editor-card">
                <div class="hero-editor-card-header">
                    <h2 class="hero-editor-card-title">
                        <?= icon('sparkles', 'icon-sm') ?>
                        <span><?= $isRtl ? 'شارة الشريحة' : 'Slide Badge' ?></span>
                    </h2>
                    <span class="cms-field-hint" style="margin: 0;">
                        <?= $isRtl ? 'الشارة العلوية المصغرة المعروضة أعلى عنوان الشريحة' : 'Top compact badge tag displayed above hero title' ?>
                    </span>
                </div>
                <div class="hero-editor-card-body">
                    <div class="hero-badge-grid">
                        <div>
                            <label for="badge_ar" class="cms-field-label">
                                <?= $isRtl ? 'نص الشارة (بالعربية)' : 'Badge Text (Arabic)' ?>
                            </label>
                            <input type="text" id="badge_ar" name="badge_ar" class="admin-input" style="width: 100%;" value="<?= e($slide['badge_ar'] ?? '') ?>" placeholder="<?= $isRtl ? 'مثال: موسم حج 1447هـ - 2026م' : '' ?>" dir="rtl">
                        </div>
                        <div>
                            <label for="badge_en" class="cms-field-label">
                                <?= $isRtl ? 'نص الشارة (بالإنجليزية)' : 'Badge Text (English)' ?>
                            </label>
                            <input type="text" id="badge_en" name="badge_en" class="admin-input" style="width: 100%;" value="<?= e($slide['badge_en'] ?? '') ?>" placeholder="e.g. Hajj Season 1447H - 2026G" dir="ltr">
                        </div>
                        <div>
                            <label for="badge_icon" class="cms-field-label">
                                <?= $isRtl ? 'أيقونة الشارة' : 'Badge Icon' ?>
                            </label>
                            <?php $bIcon = $slide['badge_icon'] ?? 'kaaba'; ?>
                            <select id="badge_icon" name="badge_icon" class="admin-input" style="width: 100%;">
                                <option value="kaaba" <?= $bIcon === 'kaaba' ? 'selected' : '' ?>><?= $isRtl ? 'الكعبة المشرفة (kaaba)' : 'Holy Kaaba (kaaba)' ?></option>
                                <option value="building" <?= $bIcon === 'building' ? 'selected' : '' ?>><?= $isRtl ? 'المخيمات والسكن (building)' : 'Accommodation (building)' ?></option>
                                <option value="bus" <?= $bIcon === 'bus' ? 'selected' : '' ?>><?= $isRtl ? 'النقل والمواصلات (bus)' : 'Transportation (bus)' ?></option>
                                <option value="sparkles" <?= $bIcon === 'sparkles' ? 'selected' : '' ?>><?= $isRtl ? 'الخدمات المميزة (sparkles)' : 'Featured Services (sparkles)' ?></option>
                                <option value="shield-check" <?= $bIcon === 'shield-check' ? 'selected' : '' ?>><?= $isRtl ? 'الموثوقية والشفافية (shield-check)' : 'Trust & Transparency (shield-check)' ?></option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card 4: Call to Action (CTA Actions) -->
            <div class="hero-editor-card">
                <div class="hero-editor-card-header">
                    <h2 class="hero-editor-card-title">
                        <?= icon('external-link', 'icon-sm') ?>
                        <span><?= $isRtl ? 'روابط الإجراءات التفاعلية (Call to Action)' : 'Call to Action Buttons' ?></span>
                    </h2>
                    <span class="cms-field-hint" style="margin: 0;">
                        <?= $isRtl ? 'الأزرار التفاعلية الموجهة للمستخدمين داخل الشريحة' : 'Primary and secondary interactive action destinations' ?>
                    </span>
                </div>
                <div class="hero-editor-card-body" style="display: flex; flex-direction: column; gap: 1.25rem;">
                    <!-- Subgroup A: Primary CTA -->
                    <div class="hero-cta-subgroup">
                        <div style="display: flex; align-items: center; justify-content: space-between;">
                            <span style="font-weight: 700; font-size: 0.88rem; color: var(--admin-emerald); display: flex; align-items: center; gap: 0.35rem;">
                                <?= icon('arrow-left', 'icon-xs') ?>
                                <span><?= $isRtl ? 'زر الإجراء الرئيسي (Primary CTA)' : 'Primary Action Button' ?></span>
                            </span>
                            <span class="cms-field-hint" style="margin: 0;"><?= $isRtl ? 'الزر البارز باللون الأخضر الزمردي' : 'Emerald prominent button' ?></span>
                        </div>
                        <div class="hero-cta-grid">
                            <div>
                                <label for="primary_cta_label_ar" class="cms-field-label"><?= $isRtl ? 'نص الزر (بالعربية)' : 'Button Label (Arabic)' ?></label>
                                <input type="text" id="primary_cta_label_ar" name="primary_cta_label_ar" class="admin-input" style="width: 100%;" value="<?= e($slide['primary_cta_label_ar'] ?? '') ?>" placeholder="<?= $isRtl ? 'استكشف الحملات' : '' ?>" dir="rtl">
                            </div>
                            <div>
                                <label for="primary_cta_label_en" class="cms-field-label"><?= $isRtl ? 'نص الزر (بالإنجليزية)' : 'Button Label (English)' ?></label>
                                <input type="text" id="primary_cta_label_en" name="primary_cta_label_en" class="admin-input" style="width: 100%;" value="<?= e($slide['primary_cta_label_en'] ?? '') ?>" placeholder="Explore Campaigns" dir="ltr">
                            </div>
                            <div>
                                <label for="primary_cta_url" class="cms-field-label"><?= $isRtl ? 'رابط الوجهة (URL)' : 'Destination URL' ?></label>
                                <input type="text" id="primary_cta_url" name="primary_cta_url" class="admin-input" style="width: 100%; font-family: monospace;" value="<?= e($slide['primary_cta_url'] ?? '') ?>" placeholder="website/campaigns/index.php" dir="ltr">
                            </div>
                        </div>
                    </div>

                    <!-- Subgroup B: Secondary CTA -->
                    <div class="hero-cta-subgroup">
                        <div style="display: flex; align-items: center; justify-content: space-between;">
                            <span style="font-weight: 700; font-size: 0.88rem; color: var(--admin-text-main); display: flex; align-items: center; gap: 0.35rem;">
                                <?= icon('scale', 'icon-xs') ?>
                                <span><?= $isRtl ? 'زر الإجراء الثانوي (Secondary CTA)' : 'Secondary Action Button' ?></span>
                            </span>
                            <span class="cms-field-hint" style="margin: 0;"><?= $isRtl ? 'الزر الشفاف ذو الحدود الرقيقة' : 'Outline neutral button' ?></span>
                        </div>
                        <div class="hero-cta-grid">
                            <div>
                                <label for="secondary_cta_label_ar" class="cms-field-label"><?= $isRtl ? 'نص الزر (بالعربية)' : 'Button Label (Arabic)' ?></label>
                                <input type="text" id="secondary_cta_label_ar" name="secondary_cta_label_ar" class="admin-input" style="width: 100%;" value="<?= e($slide['secondary_cta_label_ar'] ?? '') ?>" placeholder="<?= $isRtl ? 'قارن بين الحملات' : '' ?>" dir="rtl">
                            </div>
                            <div>
                                <label for="secondary_cta_label_en" class="cms-field-label"><?= $isRtl ? 'نص الزر (بالإنجليزية)' : 'Button Label (English)' ?></label>
                                <input type="text" id="secondary_cta_label_en" name="secondary_cta_label_en" class="admin-input" style="width: 100%;" value="<?= e($slide['secondary_cta_label_en'] ?? '') ?>" placeholder="Compare Campaigns" dir="ltr">
                            </div>
                            <div>
                                <label for="secondary_cta_url" class="cms-field-label"><?= $isRtl ? 'رابط الوجهة (URL)' : 'Destination URL' ?></label>
                                <input type="text" id="secondary_cta_url" name="secondary_cta_url" class="admin-input" style="width: 100%; font-family: monospace;" value="<?= e($slide['secondary_cta_url'] ?? '') ?>" placeholder="website/compare/index.php" dir="ltr">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card 5: Publication Settings & Display Order -->
            <div class="hero-editor-card">
                <div class="hero-editor-card-header">
                    <h2 class="hero-editor-card-title">
                        <?= icon('settings', 'icon-sm') ?>
                        <span><?= $isRtl ? 'إعدادات النشر والترتيب' : 'Publication & Display Settings' ?></span>
                    </h2>
                    <span class="cms-field-hint" style="margin: 0;">
                        <?= $isRtl ? 'التحكم في ظهور الشريحة وترتيبها النسبي' : 'Control slide visibility and relative carousel order' ?>
                    </span>
                </div>
                <div class="hero-editor-card-body">
                    <div class="hero-pub-grid">
                        <div>
                            <label for="status" class="cms-field-label">
                                <?= $isRtl ? 'حالة النشر (Status)' : 'Publication Status' ?> <span style="color: #DC2626;">*</span>
                            </label>
                            <select id="status" name="status" class="admin-input" style="width: 100%;">
                                <option value="published" <?= $slide['status'] === 'published' ? 'selected' : '' ?>><?= $isRtl ? 'منشورة مباشرة على الواجهة الرئيسية (Published)' : 'Published' ?></option>
                                <option value="draft" <?= $slide['status'] === 'draft' ? 'selected' : '' ?>><?= $isRtl ? 'مسودة - غير معروضة للعامة (Draft)' : 'Draft' ?></option>
                                <option value="archived" <?= $slide['status'] === 'archived' ? 'selected' : '' ?>><?= $isRtl ? 'مؤرشفة (Archived)' : 'Archived' ?></option>
                            </select>
                            <span class="cms-field-hint"><?= $isRtl ? 'الشرائح المنشورة فقط هي التي تُعرض لزوار الموقع العام.' : 'Only published slides appear publicly.' ?></span>
                        </div>
                        <div>
                            <label for="sort_order" class="cms-field-label">
                                <?= $isRtl ? 'ترتيب الظهور (Sort Order)' : 'Display Sort Order' ?>
                            </label>
                            <input type="number" id="sort_order" name="sort_order" class="admin-input" style="width: 100%;" value="<?= (int)($slide['sort_order'] ?? 0) ?>" min="0" max="999">
                            <span class="cms-field-hint"><?= $isRtl ? 'يتم ترتيب الشرائح تصاعديًا وفق هذه القيمة.' : 'Slides are sorted in ascending order by this value.' ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sticky Bottom Action Bar -->
            <div class="hero-sticky-actions">
                <div style="display: flex; align-items: center; gap: 0.5rem; color: var(--admin-text-muted); font-size: 0.85rem;">
                    <?= icon('info', 'icon-xs') ?>
                    <span>
                        <?= $isRtl ? 'الشريحة #' . $slideId . ': ' : 'Slide #' . $slideId . ': ' ?>
                        <strong style="color: var(--admin-text-main);"><?= e($slide['title_' . $currentLang] ?? $slide['title_ar']) ?></strong>
                    </span>
                </div>
                <div style="display: flex; align-items: center; gap: 0.75rem;">
                    <a href="<?= base_url('website/admin/content/index.php') ?>" class="admin-btn admin-btn-outline">
                        <span><?= $isRtl ? 'إلغاء' : 'Cancel' ?></span>
                    </a>
                    <button type="submit" class="admin-btn admin-btn-emerald">
                        <?= icon('check', 'icon-xs') ?>
                        <span><?= $isRtl ? 'حفظ التعديلات' : 'Save Changes' ?></span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function previewSlideImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('imagePreview');
            if (preview) {
                preview.src = e.target.result;
            }
        }
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php require_once dirname(__DIR__, 2) . '/includes/layout-end.php'; ?>
