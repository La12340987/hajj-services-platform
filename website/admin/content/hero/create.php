<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin Hero Slide Creation Page
 * Route: website/admin/content/hero/create.php
 */

require_once dirname(__DIR__, 2) . '/bootstrap.php';

require_role('admin');

use HajjPlatform\Core\Session;

$activeAdminPage = 'content';
$pageTitle = $isRtl ? 'إضافة شريحة رئيسية | إدارة المحتوى' : 'Add Hero Slide | Content Management';

$flash = Session::get('content_flash');
Session::remove('content_flash');

require_once dirname(__DIR__, 2) . '/includes/layout-start.php';
?>

<div class="admin-dashboard-container">
    <!-- Breadcrumb & Header Navigation -->
    <div class="admin-page-header" style="margin-bottom: 1.5rem;">
        <nav class="admin-breadcrumbs" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumbs' ?>">
            <a href="<?= base_url('website/admin/index.php') ?>" class="breadcrumb-item"><?= $isRtl ? 'الرئيسية' : 'Dashboard' ?></a>
            <span class="breadcrumb-separator"><?= $isRtl ? '/' : '/' ?></span>
            <a href="<?= base_url('website/admin/content/index.php') ?>" class="breadcrumb-item"><?= $isRtl ? 'إدارة المحتوى' : 'Content Management' ?></a>
            <span class="breadcrumb-separator"><?= $isRtl ? '/' : '/' ?></span>
            <span class="breadcrumb-current"><?= $isRtl ? 'إضافة شريحة جديدة' : 'Add Hero Slide' ?></span>
        </nav>
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-top: 0.5rem;">
            <div>
                <h1 class="page-title" style="margin: 0; font-size: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
                    <?= icon('sparkles', 'icon-md') ?>
                    <span><?= $isRtl ? 'إضافة شريحة رئيسية جديدة' : 'Add New Hero Slide' ?></span>
                </h1>
                <p class="page-subtitle" style="margin-top: 0.25rem;">
                    <?= $isRtl ? 'إنشاء شريحة بصرية سينمائية جديدة للواجهة الرئيسية مع نصوص ثنائية اللغة وروابط إجراءات آمنة.' : 'Create a new visual cinematic homepage slide with bilingual copy and verified CTA links.' ?>
                </p>
            </div>
            <a href="<?= base_url('website/admin/content/index.php') ?>" class="admin-btn admin-btn-outline">
                <?= icon($isRtl ? 'arrow-right' : 'arrow-left', 'icon-xs') ?>
                <span><?= $isRtl ? 'العودة لإدارة المحتوى' : 'Back to Content Management' ?></span>
            </a>
        </div>
    </div>

    <!-- Flash Feedback -->
    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?>" style="margin-bottom: 1.5rem;">
            <?= icon($flash['type'] === 'success' ? 'check' : 'alert-circle', 'icon-sm') ?>
            <span><?= e($isRtl ? $flash['message_ar'] : $flash['message_en']) ?></span>
        </div>
    <?php endif; ?>

    <!-- Create Slide Form Card -->
    <div class="admin-card">
        <div class="admin-card-header">
            <div class="card-title-wrap">
                <div class="card-title-icon">
                    <?= icon('document', 'icon-sm') ?>
                </div>
                <h2 class="card-heading"><?= $isRtl ? 'بيانات الشريحة' : 'Slide Details' ?></h2>
            </div>
        </div>

        <form method="POST" action="<?= base_url('website/admin/content/action.php') ?>" enctype="multipart/form-data" class="admin-card-body" style="padding: 1.75rem;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_slide">
            <input type="hidden" name="id" value="0">
            <input type="hidden" name="return_url" value="website/admin/content/index.php">

            <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                <!-- Image Upload Block -->
                <div style="background: var(--admin-bg-base); border: 1px dashed var(--admin-border-subtle); border-radius: 12px; padding: 1.25rem;">
                    <label class="cms-field-label" style="font-size: 0.9rem; margin-bottom: 0.5rem;">
                        <?= icon('image', 'icon-xs') ?>
                        <span><?= $isRtl ? 'صورة الشريحة الخلفية (Hero Background Image)' : 'Hero Background Image' ?></span>
                    </label>
                    <div style="display: grid; grid-template-columns: minmax(180px, 240px) 1fr; gap: 1.25rem; align-items: center;">
                        <div style="height: 120px; border-radius: 8px; overflow: hidden; background: #000; border: 1px solid var(--admin-border-subtle); display: flex; align-items: center; justify-content: center;">
                            <img id="imagePreview" src="<?= get_hero_slide_image_url('images/hero/slide_kaaba.jpg') ?>" alt="" style="width: 100%; height: 100%; object-fit: cover;">
                        </div>
                        <div>
                            <input type="file" name="image_file" id="imageFileInput" accept=".jpg,.jpeg,.png,.webp" class="admin-input" style="padding: 0.45rem;" onchange="previewSlideImage(this)">
                            <span class="cms-field-hint" style="margin-top: 0.5rem;">
                                <?= $isRtl ? 'الملفات المدعومة: JPG, JPEG, PNG, WEBP (الحد الأقصى: 5MB). يُفضل استخدام صور أفقية بدقة 1920×1080.' : 'Supported formats: JPG, JPEG, PNG, WEBP (Max 5MB). Recommended resolution: 1920×1080.' ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Row 1: Titles (Bilingual) -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem;">
                    <div>
                        <label class="cms-field-label">
                            <?= $isRtl ? 'العنوان الرئيسي (بالعربية)' : 'Main Title (Arabic)' ?> <span style="color: #DC2626;">*</span>
                        </label>
                        <input type="text" name="title_ar" class="admin-input" placeholder="<?= $isRtl ? 'مثال: حجك.. دليلك الموثوق' : 'Arabic Title' ?>" dir="rtl" required>
                    </div>
                    <div>
                        <label class="cms-field-label">
                            <?= $isRtl ? 'العنوان الرئيسي (بالإنجليزية)' : 'Main Title (English)' ?> <span style="color: #DC2626;">*</span>
                        </label>
                        <input type="text" name="title_en" class="admin-input" placeholder="e.g. Hajjk.. Your Trusted Guide" dir="ltr" required>
                    </div>
                </div>

                <!-- Row 2: Highlights (Bilingual) -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem;">
                    <div>
                        <label class="cms-field-label">
                            <?= $isRtl ? 'النص المميز ذهبياً (بالعربية)' : 'Highlighted Accent (Arabic)' ?>
                        </label>
                        <input type="text" name="highlight_ar" class="admin-input" placeholder="<?= $isRtl ? 'مثال: لاكتشاف حملات الحج' : 'Arabic Highlight' ?>" dir="rtl">
                        <span class="cms-field-hint"><?= $isRtl ? 'يظهر بلون ذهبي دافئ مميز بجوار العنوان.' : 'Renders with warm gold accent color next to the title.' ?></span>
                    </div>
                    <div>
                        <label class="cms-field-label">
                            <?= $isRtl ? 'النص المميز ذهبياً (بالإنجليزية)' : 'Highlighted Accent (English)' ?>
                        </label>
                        <input type="text" name="highlight_en" class="admin-input" placeholder="e.g. to Discovering Hajj Campaigns" dir="ltr">
                        <span class="cms-field-hint"><?= $isRtl ? 'التمييز الذهبي بالإنجليزية.' : 'Gold accent text in English.' ?></span>
                    </div>
                </div>

                <!-- Row 3: Descriptions (Bilingual) -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem;">
                    <div>
                        <label class="cms-field-label">
                            <?= $isRtl ? 'الوصف التوضيحي (بالعربية)' : 'Description (Arabic)' ?> <span style="color: #DC2626;">*</span>
                        </label>
                        <textarea name="description_ar" class="admin-input" rows="3" style="resize: vertical; min-height: 80px;" dir="rtl" required></textarea>
                    </div>
                    <div>
                        <label class="cms-field-label">
                            <?= $isRtl ? 'الوصف التوضيحي (بالإنجليزية)' : 'Description (English)' ?> <span style="color: #DC2626;">*</span>
                        </label>
                        <textarea name="description_en" class="admin-input" rows="3" style="resize: vertical; min-height: 80px;" dir="ltr" required></textarea>
                    </div>
                </div>

                <!-- Row 4: Badge & Icon -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.25rem; background: var(--admin-bg-base); padding: 1.25rem; border-radius: 10px; border: 1px solid var(--admin-border-subtle);">
                    <div>
                        <label class="cms-field-label">
                            <?= $isRtl ? 'نص الشارة (بالعربية)' : 'Badge Label (Arabic)' ?>
                        </label>
                        <input type="text" name="badge_ar" class="admin-input" placeholder="<?= $isRtl ? 'مثال: موسم حج 1447هـ - 2026م' : 'Badge Arabic' ?>" dir="rtl">
                    </div>
                    <div>
                        <label class="cms-field-label">
                            <?= $isRtl ? 'نص الشارة (بالإنجليزية)' : 'Badge Label (English)' ?>
                        </label>
                        <input type="text" name="badge_en" class="admin-input" placeholder="e.g. Hajj Season 1447H - 2026G" dir="ltr">
                    </div>
                    <div>
                        <label class="cms-field-label">
                            <?= $isRtl ? 'أيقونة الشارة' : 'Badge Icon' ?>
                        </label>
                        <select name="badge_icon" class="admin-input">
                            <option value="kaaba">kaaba (الكعبة المشرفة)</option>
                            <option value="building">building (المخيمات والسكن)</option>
                            <option value="bus">bus (النقل والمواصلات)</option>
                            <option value="sparkles">sparkles (الخدمات المميزة)</option>
                            <option value="shield-check">shield-check (الموثوقية)</option>
                        </select>
                    </div>
                </div>

                <!-- Row 5: Actions / CTAs -->
                <div style="background: var(--admin-bg-base); padding: 1.25rem; border-radius: 10px; border: 1px solid var(--admin-border-subtle); display: flex; flex-direction: column; gap: 1rem;">
                    <h3 style="font-size: 0.95rem; font-weight: 700; margin: 0; color: var(--admin-text-main);">
                        <?= icon('link', 'icon-xs') ?>
                        <span><?= $isRtl ? 'روابط الإجراءات التفاعلية (Call to Action)' : 'Call to Action Buttons' ?></span>
                    </h3>

                    <!-- Primary CTA -->
                    <div style="display: grid; grid-template-columns: 1fr 1fr 1.5fr; gap: 1rem;">
                        <div>
                            <label class="cms-field-label"><?= $isRtl ? 'زر الإجراء الرئيسي (عربي)' : 'Primary CTA Label (Arabic)' ?></label>
                            <input type="text" name="primary_cta_label_ar" class="admin-input" placeholder="<?= $isRtl ? 'استكشف الحملات' : '' ?>" dir="rtl">
                        </div>
                        <div>
                            <label class="cms-field-label"><?= $isRtl ? 'زر الإجراء الرئيسي (إنجليزي)' : 'Primary CTA Label (English)' ?></label>
                            <input type="text" name="primary_cta_label_en" class="admin-input" placeholder="Explore Campaigns" dir="ltr">
                        </div>
                        <div>
                            <label class="cms-field-label"><?= $isRtl ? 'رابط الإجراء الرئيسي' : 'Primary CTA URL' ?></label>
                            <input type="text" name="primary_cta_url" class="admin-input" value="website/campaigns/index.php" dir="ltr">
                        </div>
                    </div>

                    <!-- Secondary CTA -->
                    <div style="display: grid; grid-template-columns: 1fr 1fr 1.5fr; gap: 1rem;">
                        <div>
                            <label class="cms-field-label"><?= $isRtl ? 'زر الإجراء الثانوي (عربي)' : 'Secondary CTA Label (Arabic)' ?></label>
                            <input type="text" name="secondary_cta_label_ar" class="admin-input" placeholder="<?= $isRtl ? 'قارن بين الحملات' : '' ?>" dir="rtl">
                        </div>
                        <div>
                            <label class="cms-field-label"><?= $isRtl ? 'زر الإجراء الثانوي (إنجليزي)' : 'Secondary CTA Label (English)' ?></label>
                            <input type="text" name="secondary_cta_label_en" class="admin-input" placeholder="Compare Campaigns" dir="ltr">
                        </div>
                        <div>
                            <label class="cms-field-label"><?= $isRtl ? 'رابط الإجراء الثانوي' : 'Secondary CTA URL' ?></label>
                            <input type="text" name="secondary_cta_url" class="admin-input" value="website/compare/index.php" dir="ltr">
                        </div>
                    </div>
                </div>

                <!-- Row 6: Sort Order and Publication Status -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem;">
                    <div>
                        <label class="cms-field-label">
                            <?= $isRtl ? 'ترتيب الظهور (Sort Order)' : 'Display Sort Order' ?>
                        </label>
                        <input type="number" name="sort_order" class="admin-input" value="1" min="0" max="999">
                        <span class="cms-field-hint"><?= $isRtl ? 'يتم الترتيب تصاعدياً (الأصغر يظهر أولاً).' : 'Ascending order (lower numbers appear first).' ?></span>
                    </div>
                    <div>
                        <label class="cms-field-label">
                            <?= $isRtl ? 'حالة النشر (Status)' : 'Publication Status' ?>
                        </label>
                        <select name="status" class="admin-input">
                            <option value="published"><?= $isRtl ? 'منشورة مباشرة على الواجهة الرئيسية (Published)' : 'Published' ?></option>
                            <option value="draft"><?= $isRtl ? 'مسودة - غير معروضة للعامة (Draft)' : 'Draft' ?></option>
                        </select>
                    </div>
                </div>

                <!-- Form Action Buttons -->
                <div style="display: flex; gap: 1rem; justify-content: flex-end; padding-top: 1rem; border-top: 1px solid var(--admin-border-subtle);">
                    <a href="<?= base_url('website/admin/content/index.php') ?>" class="admin-btn admin-btn-outline">
                        <span><?= $isRtl ? 'إلغاء' : 'Cancel' ?></span>
                    </a>
                    <button type="submit" class="admin-btn admin-btn-emerald">
                        <?= icon('check', 'icon-sm') ?>
                        <span><?= $isRtl ? 'حفظ ونشر الشريحة' : 'Save & Publish Slide' ?></span>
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
            document.getElementById('imagePreview').src = e.target.result;
        }
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php require_once dirname(__DIR__, 2) . '/includes/layout-end.php'; ?>
