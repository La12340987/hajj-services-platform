<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin Hajj Guide Content Creation Workspace
 * Bilingual content creation with CSRF validation, audit logging, and publication status controls.
 */

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\Services\AdminGuideService;

$activeAdminPage = 'guide';
$siteTitle = $isRtl ? 'إضافة محتوى جديد في دليل الحج | لوحة تحكم حجك' : 'Add Hajj Guide Content | Hajjk Admin';

$guideService = new AdminGuideService();
$repo = $guideService->getRepository();
$sections = $repo->getSections();

$errors = [];
$formData = [
    'guide_section_id'   => $_POST['guide_section_id'] ?? '',
    'content_type'       => $_POST['content_type'] ?? 'guidance',
    'publication_status' => $_POST['publication_status'] ?? 'published',
    'sort_order'         => $_POST['sort_order'] ?? '10',
    'slug'               => $_POST['slug'] ?? '',
    'title_ar'           => $_POST['title_ar'] ?? '',
    'title_en'           => $_POST['title_en'] ?? '',
    'summary_ar'         => $_POST['summary_ar'] ?? '',
    'summary_en'         => $_POST['summary_en'] ?? '',
    'body_ar'            => $_POST['body_ar'] ?? '',
    'body_en'            => $_POST['body_en'] ?? '',
    'notice_ar'          => $_POST['notice_ar'] ?? '',
    'notice_en'          => $_POST['notice_en'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['_csrf_token'] ?? null)) {
        $errors['csrf'] = $isRtl ? 'انتهت صلاحية جلسة النموذج. يرجى إعادة المحاولة.' : 'Session token expired. Please retry.';
    } else {
        $result = $guideService->saveContent($_POST, null, (int)($user['id'] ?? 1));
        if ($result['success']) {
            header('Location: ' . base_url('website/admin/guide/index.php?msg=created'));
            exit;
        }
        $errors = $result['errors'] ?? [];
    }
}

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <!-- Header Bar: Breadcrumb + Action Navigation -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/admin/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Dashboard' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <a href="<?= base_url('website/admin/guide/index.php') ?>"><?= $isRtl ? 'دليل الحج والمناسك' : 'Hajj Guide' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'إضافة محتوى جديد' : 'Add Content' ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('plus', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'إضافة محتوى جديد في دليل الحج' : 'Add New Hajj Guide Content' ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl 
                    ? 'إدخال محتوى توعوي وإرشادي جديد مع التحكم في لغات العرض وحالة النشر والترتيب.' 
                    : 'Create new bilingual guidance content with direct publication status and sort order controls.' 
                ?>
            </p>
        </div>

        <div class="admin-header-actions">
            <a href="<?= base_url('website/admin/guide/index.php') ?>" class="admin-btn admin-btn-outline">
                <?= icon('arrow-left', 'icon-xs') ?>
                <span><?= $isRtl ? 'العودة للقائمة' : 'Back to Guide' ?></span>
            </a>
        </div>
    </header>

    <?php if (!empty($errors)): ?>
        <div class="admin-card" style="margin-bottom: 1.5rem; border-color: rgba(220, 38, 38, 0.4); background: rgba(220, 38, 38, 0.04);">
            <div class="admin-card-body" style="padding: 1rem 1.25rem;">
                <div style="display: flex; align-items: center; gap: 0.5rem; color: #DC2626; font-weight: 700; margin-bottom: 0.5rem;">
                    <?= icon('alert-triangle', 'icon-xs') ?>
                    <span><?= $isRtl ? 'يرجى تصحيح الأخطاء التالية:' : 'Please correct the following errors:' ?></span>
                </div>
                <ul style="margin: 0; padding-inline-start: 1.5rem; color: #B91C1C; font-size: 0.85rem;">
                    <?php foreach ($errors as $err): ?>
                        <li><?= htmlspecialchars($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>

    <!-- Content Form Card -->
    <form method="POST" action="<?= base_url('website/admin/guide/create.php') ?>">
        <?= csrf_field() ?>

        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem; align-items: start;">
            <!-- Main Content Column -->
            <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                <!-- Card 1: Arabic Content (RTL) -->
                <div class="admin-card">
                    <div class="admin-card-header">
                        <div class="card-title-wrap">
                            <div class="card-title-icon">
                                <?= icon('book', 'icon-sm') ?>
                            </div>
                            <h2 class="card-heading"><?= $isRtl ? 'المحتوى باللغة العربية' : 'Arabic Content (RTL)' ?></h2>
                        </div>
                        <span class="status-badge status-published" style="font-size: 0.75rem;">إلزامي</span>
                    </div>
                    <div class="admin-card-body" style="padding: 1.25rem; display: flex; flex-direction: column; gap: 1rem;">
                        <div>
                            <label style="display: block; font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem; color: var(--admin-text-title);">
                                العنوان بالعربية <span style="color: #DC2626;">*</span>
                            </label>
                            <input type="text" name="title_ar" value="<?= htmlspecialchars((string)$formData['title_ar']) ?>" dir="rtl" required class="toolbar-search-input" style="width: 100%; border: 1px solid var(--admin-border-subtle); border-radius: 8px; padding: 0.65rem 0.85rem;" placeholder="مثال: الإحرام من الميقات">
                        </div>

                        <div>
                            <label style="display: block; font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem; color: var(--admin-text-title);">
                                الموجز / مقتطف العرض
                            </label>
                            <textarea name="summary_ar" dir="rtl" rows="2" class="toolbar-search-input" style="width: 100%; border: 1px solid var(--admin-border-subtle); border-radius: 8px; padding: 0.65rem 0.85rem; resize: vertical;" placeholder="موجز يظهر في بطاقات الاستعراض وجداول المقارنة..."><?= htmlspecialchars((string)$formData['summary_ar']) ?></textarea>
                        </div>

                        <div>
                            <label style="display: block; font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem; color: var(--admin-text-title);">
                                نص المحتوى والتفاصيل <span style="color: #DC2626;">*</span>
                            </label>
                            <textarea name="body_ar" dir="rtl" rows="6" required class="toolbar-search-input" style="width: 100%; border: 1px solid var(--admin-border-subtle); border-radius: 8px; padding: 0.65rem 0.85rem; resize: vertical;" placeholder="اكتب تفاصيل النسك أو الإرشادات هنا (يمكن إدراج عدة أسطر لنقاط التوجيه)..."><?= htmlspecialchars((string)$formData['body_ar']) ?></textarea>
                        </div>

                        <div>
                            <label style="display: block; font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem; color: var(--admin-text-title);">
                                تنبيه تنظيمي أو ملحوظة مرافقة (اختياري)
                            </label>
                            <input type="text" name="notice_ar" value="<?= htmlspecialchars((string)$formData['notice_ar']) ?>" dir="rtl" class="toolbar-search-input" style="width: 100%; border: 1px solid var(--admin-border-subtle); border-radius: 8px; padding: 0.65rem 0.85rem;" placeholder="مثال: الالتزام بجدول التفويج إلزامي لحفظ السلامة.">
                        </div>
                    </div>
                </div>

                <!-- Card 2: English Content (LTR) -->
                <div class="admin-card">
                    <div class="admin-card-header">
                        <div class="card-title-wrap">
                            <div class="card-title-icon">
                                <?= icon('globe', 'icon-sm') ?>
                            </div>
                            <h2 class="card-heading"><?= $isRtl ? 'المحتوى باللغة الإنجليزية' : 'English Content (LTR)' ?></h2>
                        </div>
                        <span class="status-badge status-published" style="font-size: 0.75rem;">Required</span>
                    </div>
                    <div class="admin-card-body" style="padding: 1.25rem; display: flex; flex-direction: column; gap: 1rem;">
                        <div>
                            <label style="display: block; font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem; color: var(--admin-text-title);">
                                English Title <span style="color: #DC2626;">*</span>
                            </label>
                            <input type="text" name="title_en" value="<?= htmlspecialchars((string)$formData['title_en']) ?>" dir="ltr" required class="toolbar-search-input" style="width: 100%; border: 1px solid var(--admin-border-subtle); border-radius: 8px; padding: 0.65rem 0.85rem;" placeholder="e.g. Assuming Ihram from Miqat">
                        </div>

                        <div>
                            <label style="display: block; font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem; color: var(--admin-text-title);">
                                English Summary / Excerpt
                            </label>
                            <textarea name="summary_en" dir="ltr" rows="2" class="toolbar-search-input" style="width: 100%; border: 1px solid var(--admin-border-subtle); border-radius: 8px; padding: 0.65rem 0.85rem; resize: vertical;" placeholder="Concise overview displayed on preview cards..."><?= htmlspecialchars((string)$formData['summary_en']) ?></textarea>
                        </div>

                        <div>
                            <label style="display: block; font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem; color: var(--admin-text-title);">
                                English Body Content <span style="color: #DC2626;">*</span>
                            </label>
                            <textarea name="body_en" dir="ltr" rows="6" required class="toolbar-search-input" style="width: 100%; border: 1px solid var(--admin-border-subtle); border-radius: 8px; padding: 0.65rem 0.85rem; resize: vertical;" placeholder="Detailed step-by-step guidance points..."><?= htmlspecialchars((string)$formData['body_en']) ?></textarea>
                        </div>

                        <div>
                            <label style="display: block; font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem; color: var(--admin-text-title);">
                                English Notice / Callout (Optional)
                            </label>
                            <input type="text" name="notice_en" value="<?= htmlspecialchars((string)$formData['notice_en']) ?>" dir="ltr" class="toolbar-search-input" style="width: 100%; border: 1px solid var(--admin-border-subtle); border-radius: 8px; padding: 0.65rem 0.85rem;" placeholder="e.g. Strict compliance with group dispatch slots is mandatory.">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sidebar Configuration Column -->
            <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                <div class="admin-card">
                    <div class="admin-card-header">
                        <div class="card-title-wrap">
                            <div class="card-title-icon">
                                <?= icon('settings', 'icon-sm') ?>
                            </div>
                            <h2 class="card-heading"><?= $isRtl ? 'إعدادات النشر والتنظيم' : 'Publishing & Classification' ?></h2>
                        </div>
                    </div>
                    <div class="admin-card-body" style="padding: 1.25rem; display: flex; flex-direction: column; gap: 1rem;">
                        <!-- Section Dropdown -->
                        <div>
                            <label style="display: block; font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem; color: var(--admin-text-title);">
                                <?= $isRtl ? 'قسم الدليل' : 'Guide Section' ?> <span style="color: #DC2626;">*</span>
                            </label>
                            <select name="guide_section_id" required class="admin-select" style="width: 100%;">
                                <option value=""><?= $isRtl ? 'اختر القسم...' : 'Select Section...' ?></option>
                                <?php foreach ($sections as $s): ?>
                                    <option value="<?= $s['id'] ?>" <?= (string)$formData['guide_section_id'] === (string)$s['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($isRtl ? $s['title_ar'] : $s['title_en']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Content Type Dropdown -->
                        <div>
                            <label style="display: block; font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem; color: var(--admin-text-title);">
                                <?= $isRtl ? 'نوع المحتوى' : 'Content Type' ?> <span style="color: #DC2626;">*</span>
                            </label>
                            <select name="content_type" required class="admin-select" style="width: 100%;">
                                <?php foreach (AdminGuideService::ALLOWED_TYPES as $k => $m): ?>
                                    <option value="<?= $k ?>" <?= (string)$formData['content_type'] === $k ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($isRtl ? $m['ar'] : $m['en']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Publication Status Dropdown -->
                        <div>
                            <label style="display: block; font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem; color: var(--admin-text-title);">
                                <?= $isRtl ? 'حالة النشر' : 'Publication Status' ?> <span style="color: #DC2626;">*</span>
                            </label>
                            <select name="publication_status" required class="admin-select" style="width: 100%;">
                                <option value="published" <?= $formData['publication_status'] === 'published' ? 'selected' : '' ?>><?= $isRtl ? 'منشور مباشرة في الدليل العام' : 'Published (Live)' ?></option>
                                <option value="draft" <?= $formData['publication_status'] === 'draft' ? 'selected' : '' ?>><?= $isRtl ? 'مسودة (غير ظاهر للعامة)' : 'Draft (Hidden)' ?></option>
                                <option value="archived" <?= $formData['publication_status'] === 'archived' ? 'selected' : '' ?>><?= $isRtl ? 'مؤرشف' : 'Archived' ?></option>
                            </select>
                        </div>

                        <!-- Sort Order -->
                        <div>
                            <label style="display: block; font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem; color: var(--admin-text-title);">
                                <?= $isRtl ? 'الترتيب العددي' : 'Sort Order' ?>
                            </label>
                            <input type="number" name="sort_order" value="<?= htmlspecialchars((string)$formData['sort_order']) ?>" min="0" max="9999" class="toolbar-search-input" style="width: 100%; border: 1px solid var(--admin-border-subtle); border-radius: 8px; padding: 0.55rem 0.75rem;">
                        </div>

                        <!-- Custom Slug (Optional) -->
                        <div>
                            <label style="display: block; font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem; color: var(--admin-text-title);">
                                <?= $isRtl ? 'المعرف الفريد (Slug)' : 'Unique Slug' ?>
                            </label>
                            <input type="text" name="slug" value="<?= htmlspecialchars((string)$formData['slug']) ?>" class="toolbar-search-input" style="width: 100%; border: 1px solid var(--admin-border-subtle); border-radius: 8px; padding: 0.55rem 0.75rem; font-family: monospace;" placeholder="يتم التوليد تلقائياً إذا تُرك فارغاً">
                        </div>

                        <!-- Action Buttons -->
                        <div style="margin-top: 1rem; display: flex; flex-direction: column; gap: 0.5rem;">
                            <button type="submit" class="admin-btn admin-btn-emerald" style="width: 100%; justify-content: center;">
                                <?= icon('check', 'icon-xs') ?>
                                <span><?= $isRtl ? 'حفظ المحتوى' : 'Save Content' ?></span>
                            </button>
                            <a href="<?= base_url('website/admin/guide/index.php') ?>" class="admin-btn admin-btn-outline" style="width: 100%; justify-content: center;">
                                <span><?= $isRtl ? 'إلغاء' : 'Cancel' ?></span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<?php require_once dirname(__DIR__) . '/includes/layout-end.php'; ?>
