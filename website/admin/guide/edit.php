<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin Hajj Guide Content Edit Workspace
 * Bilingual content modification with CSRF protection, audit logging, soft-archiving, and publication controls.
 */

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\Services\AdminGuideService;

$activeAdminPage = 'guide';

$id = max(0, (int)($_GET['id'] ?? 0));
$guideService = new AdminGuideService();
$repo = $guideService->getRepository();

$item = $id > 0 ? $repo->findContentById($id) : null;
if (!$item) {
    header('Location: ' . base_url('website/admin/guide/index.php?msg=not_found'));
    exit;
}

$siteTitle = $isRtl ? 'تعديل محتوى الدليل: ' . e($item['title_ar']) . ' | لوحة تحكم حجك' : 'Edit Guide Content: ' . e($item['title_en']) . ' | Hajjk Admin';
$sections = $repo->getSections();

$errors = [];
$formData = [
    'guide_section_id'   => $_POST['guide_section_id'] ?? (string)$item['guide_section_id'],
    'content_type'       => $_POST['content_type'] ?? (string)$item['content_type'],
    'publication_status' => $_POST['publication_status'] ?? (string)$item['publication_status'],
    'sort_order'         => $_POST['sort_order'] ?? (string)$item['sort_order'],
    'slug'               => $_POST['slug'] ?? (string)$item['slug'],
    'title_ar'           => $_POST['title_ar'] ?? (string)$item['title_ar'],
    'title_en'           => $_POST['title_en'] ?? (string)$item['title_en'],
    'summary_ar'         => $_POST['summary_ar'] ?? (string)($item['summary_ar'] ?? ''),
    'summary_en'         => $_POST['summary_en'] ?? (string)($item['summary_en'] ?? ''),
    'body_ar'            => $_POST['body_ar'] ?? (string)$item['body_ar'],
    'body_en'            => $_POST['body_en'] ?? (string)$item['body_en'],
    'notice_ar'          => $_POST['notice_ar'] ?? (string)($item['notice_ar'] ?? ''),
    'notice_en'          => $_POST['notice_en'] ?? (string)($item['notice_en'] ?? ''),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['_csrf_token'] ?? null)) {
        $errors['csrf'] = $isRtl ? 'انتهت صلاحية جلسة النموذج. يرجى إعادة المحاولة.' : 'Session token expired. Please retry.';
    } else {
        $action = $_POST['_action'] ?? 'update';
        if ($action === 'archive') {
            $guideService->archiveContent($id, (int)($user['id'] ?? 1));
            header('Location: ' . base_url('website/admin/guide/index.php?msg=archived'));
            exit;
        }

        $result = $guideService->saveContent($_POST, $id, (int)($user['id'] ?? 1));
        if ($result['success']) {
            header('Location: ' . base_url('website/admin/guide/index.php?msg=updated'));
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
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'تعديل المحتوى' : 'Edit Content' ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('edit', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'تعديل محتوى الدليل' : 'Edit Hajj Guide Content' ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl 
                    ? 'تعديل وتحديث بيانات المحتوى التوعوي والإرشادي وضبط تصنيفه وحالة نشره.' 
                    : 'Update guidance content attributes, bilingual texts, classification, and publication status.' 
                ?>
            </p>
        </div>

        <div class="admin-header-actions" style="display: flex; gap: 0.5rem; align-items: center;">
            <a href="<?= base_url('website/guide/index.php#' . ($item['slug'] ?? '')) ?>" target="_blank" rel="noopener noreferrer" class="admin-btn admin-btn-outline" title="<?= $isRtl ? 'معاينة في الدليل العام' : 'Preview Public' ?>">
                <?= icon('external-link', 'icon-xs') ?>
                <span><?= $isRtl ? 'معاينة عامة' : 'Public Preview' ?></span>
            </a>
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

    <!-- Content Edit Form -->
    <form method="POST" action="<?= base_url('website/admin/guide/edit.php?id=' . $id) ?>">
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
                            <input type="text" name="title_ar" value="<?= htmlspecialchars((string)$formData['title_ar']) ?>" dir="rtl" required class="toolbar-search-input" style="width: 100%; border: 1px solid var(--admin-border-subtle); border-radius: 8px; padding: 0.65rem 0.85rem;">
                        </div>

                        <div>
                            <label style="display: block; font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem; color: var(--admin-text-title);">
                                الموجز / مقتطف العرض
                            </label>
                            <textarea name="summary_ar" dir="rtl" rows="2" class="toolbar-search-input" style="width: 100%; border: 1px solid var(--admin-border-subtle); border-radius: 8px; padding: 0.65rem 0.85rem; resize: vertical;"><?= htmlspecialchars((string)$formData['summary_ar']) ?></textarea>
                        </div>

                        <div>
                            <label style="display: block; font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem; color: var(--admin-text-title);">
                                نص المحتوى والتفاصيل <span style="color: #DC2626;">*</span>
                            </label>
                            <textarea name="body_ar" dir="rtl" rows="6" required class="toolbar-search-input" style="width: 100%; border: 1px solid var(--admin-border-subtle); border-radius: 8px; padding: 0.65rem 0.85rem; resize: vertical;"><?= htmlspecialchars((string)$formData['body_ar']) ?></textarea>
                        </div>

                        <div>
                            <label style="display: block; font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem; color: var(--admin-text-title);">
                                تنبيه تنظيمي أو ملحوظة مرافقة (اختياري)
                            </label>
                            <input type="text" name="notice_ar" value="<?= htmlspecialchars((string)$formData['notice_ar']) ?>" dir="rtl" class="toolbar-search-input" style="width: 100%; border: 1px solid var(--admin-border-subtle); border-radius: 8px; padding: 0.65rem 0.85rem;">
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
                            <input type="text" name="title_en" value="<?= htmlspecialchars((string)$formData['title_en']) ?>" dir="ltr" required class="toolbar-search-input" style="width: 100%; border: 1px solid var(--admin-border-subtle); border-radius: 8px; padding: 0.65rem 0.85rem;">
                        </div>

                        <div>
                            <label style="display: block; font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem; color: var(--admin-text-title);">
                                English Summary / Excerpt
                            </label>
                            <textarea name="summary_en" dir="ltr" rows="2" class="toolbar-search-input" style="width: 100%; border: 1px solid var(--admin-border-subtle); border-radius: 8px; padding: 0.65rem 0.85rem; resize: vertical;"><?= htmlspecialchars((string)$formData['summary_en']) ?></textarea>
                        </div>

                        <div>
                            <label style="display: block; font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem; color: var(--admin-text-title);">
                                English Body Content <span style="color: #DC2626;">*</span>
                            </label>
                            <textarea name="body_en" dir="ltr" rows="6" required class="toolbar-search-input" style="width: 100%; border: 1px solid var(--admin-border-subtle); border-radius: 8px; padding: 0.65rem 0.85rem; resize: vertical;"><?= htmlspecialchars((string)$formData['body_en']) ?></textarea>
                        </div>

                        <div>
                            <label style="display: block; font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem; color: var(--admin-text-title);">
                                English Notice / Callout (Optional)
                            </label>
                            <input type="text" name="notice_en" value="<?= htmlspecialchars((string)$formData['notice_en']) ?>" dir="ltr" class="toolbar-search-input" style="width: 100%; border: 1px solid var(--admin-border-subtle); border-radius: 8px; padding: 0.65rem 0.85rem;">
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
                                <?php foreach ($sections as $s): ?>
                                    <?php 
                                        $sId = (string)$s['id'];
                                        $sSlug = (string)($s['slug'] ?? '');
                                        $curSec = (string)$formData['guide_section_id'];
                                        $itemSecSlug = (string)($item['section_slug'] ?? '');
                                        $isSelected = ($curSec === $sId || $curSec === $sSlug || $itemSecSlug === $sSlug);
                                    ?>
                                    <option value="<?= $s['id'] ?>" <?= $isSelected ? 'selected' : '' ?>>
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
                                    <?php 
                                        $curType = (string)$formData['content_type'];
                                        $isTypeSelected = ($curType === $k 
                                            || ($curType === 'stage' && $k === 'ritual_stage') 
                                            || ($curType === 'health' && $k === 'health_guidance') 
                                            || ($curType === 'safety' && $k === 'safety_notice') 
                                            || ($curType === 'checklist' && $k === 'preparation') 
                                            || ($curType === 'notice' && $k === 'safety_notice'));
                                    ?>
                                    <option value="<?= $k ?>" <?= $isTypeSelected ? 'selected' : '' ?>>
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

                        <!-- Custom Slug -->
                        <div>
                            <label style="display: block; font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem; color: var(--admin-text-title);">
                                <?= $isRtl ? 'المعرف الفريد (Slug)' : 'Unique Slug' ?>
                            </label>
                            <input type="text" name="slug" value="<?= htmlspecialchars((string)$formData['slug']) ?>" class="toolbar-search-input" style="width: 100%; border: 1px solid var(--admin-border-subtle); border-radius: 8px; padding: 0.55rem 0.75rem; font-family: monospace;">
                        </div>

                        <!-- Action Buttons -->
                        <div style="margin-top: 1rem; display: flex; flex-direction: column; gap: 0.5rem;">
                            <button type="submit" name="_action" value="update" class="admin-btn admin-btn-emerald" style="width: 100%; justify-content: center;">
                                <?= icon('check', 'icon-xs') ?>
                                <span><?= $isRtl ? 'حفظ التعديلات' : 'Save Changes' ?></span>
                            </button>

                            <?php if ($formData['publication_status'] !== 'archived'): ?>
                                <button type="submit" name="_action" value="archive" class="admin-btn admin-btn-outline" style="width: 100%; justify-content: center; color: #DC2626; border-color: rgba(220, 38, 38, 0.3);" onclick="return confirm('<?= $isRtl ? 'هل أنت متأكد من أرشفة هذا المحتوى؟' : 'Are you sure you want to archive this content?' ?>');">
                                    <?= icon('archive', 'icon-xs') ?>
                                    <span><?= $isRtl ? 'أرشفة المحتوى' : 'Archive Content' ?></span>
                                </button>
                            <?php endif; ?>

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
