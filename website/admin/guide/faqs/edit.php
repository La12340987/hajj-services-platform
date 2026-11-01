<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin Hajj Guide FAQ Edit Workspace
 */

require_once dirname(__DIR__, 2) . '/bootstrap.php';

use HajjPlatform\Services\AdminGuideService;

$activeAdminPage = 'guide';

$id = max(0, (int)($_GET['id'] ?? 0));
$guideService = new AdminGuideService();
$repo = $guideService->getRepository();

$item = $id > 0 ? $repo->findFaqById($id) : null;
if (!$item) {
    header('Location: ' . base_url('website/admin/guide/faqs/index.php?msg=not_found'));
    exit;
}

$siteTitle = $isRtl ? 'تعديل السؤال الشائع | لوحة تحكم حجك' : 'Edit FAQ | Hajjk Admin';

$errors = [];
$formData = [
    'question_ar'        => $_POST['question_ar'] ?? (string)$item['question_ar'],
    'question_en'        => $_POST['question_en'] ?? (string)$item['question_en'],
    'answer_ar'          => $_POST['answer_ar'] ?? (string)$item['answer_ar'],
    'answer_en'          => $_POST['answer_en'] ?? (string)$item['answer_en'],
    'sort_order'         => $_POST['sort_order'] ?? (string)$item['sort_order'],
    'publication_status' => $_POST['publication_status'] ?? (string)$item['publication_status'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['_csrf_token'] ?? null)) {
        $errors['csrf'] = $isRtl ? 'انتهت صلاحية جلسة النموذج. يرجى إعادة المحاولة.' : 'Session token expired. Please retry.';
    } else {
        $action = $_POST['_action'] ?? 'update';
        if ($action === 'archive') {
            $guideService->archiveFaq($id, (int)($user['id'] ?? 1));
            header('Location: ' . base_url('website/admin/guide/faqs/index.php?msg=archived'));
            exit;
        }

        $result = $guideService->saveFaq($_POST, $id, (int)($user['id'] ?? 1));
        if ($result['success']) {
            header('Location: ' . base_url('website/admin/guide/faqs/index.php?msg=updated'));
            exit;
        }
        $errors = $result['errors'] ?? [];
    }
}

require_once dirname(__DIR__, 2) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/admin/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Dashboard' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <a href="<?= base_url('website/admin/guide/index.php') ?>"><?= $isRtl ? 'دليل الحج والمناسك' : 'Hajj Guide' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <a href="<?= base_url('website/admin/guide/faqs/index.php') ?>"><?= $isRtl ? 'الأسئلة الشائعة' : 'FAQs' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'تعديل' : 'Edit' ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('edit', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'تعديل السؤال الشائع' : 'Edit FAQ' ?></h1>
            </div>
        </div>

        <div class="admin-header-actions">
            <a href="<?= base_url('website/admin/guide/faqs/index.php') ?>" class="admin-btn admin-btn-outline">
                <?= icon('arrow-left', 'icon-xs') ?>
                <span><?= $isRtl ? 'العودة للأسئلة' : 'Back to FAQs' ?></span>
            </a>
        </div>
    </header>

    <?php if (!empty($errors)): ?>
        <div class="admin-card" style="margin-bottom: 1.5rem; border-color: rgba(220, 38, 38, 0.4); background: rgba(220, 38, 38, 0.04);">
            <div class="admin-card-body" style="padding: 1rem 1.25rem;">
                <ul style="margin: 0; padding-inline-start: 1.5rem; color: #B91C1C; font-size: 0.85rem;">
                    <?php foreach ($errors as $err): ?>
                        <li><?= htmlspecialchars($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?= base_url('website/admin/guide/faqs/edit.php?id=' . $id) ?>">
        <?= csrf_field() ?>

        <div class="admin-card">
            <div class="admin-card-body" style="padding: 1.5rem; display: flex; flex-direction: column; gap: 1.25rem;">
                <div>
                    <label style="display: block; font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem; color: var(--admin-text-title);">
                        نص السؤال بالعربية <span style="color: #DC2626;">*</span>
                    </label>
                    <input type="text" name="question_ar" value="<?= htmlspecialchars((string)$formData['question_ar']) ?>" dir="rtl" required class="toolbar-search-input" style="width: 100%; border: 1px solid var(--admin-border-subtle); border-radius: 8px; padding: 0.65rem 0.85rem;">
                </div>

                <div>
                    <label style="display: block; font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem; color: var(--admin-text-title);">
                        English Question <span style="color: #DC2626;">*</span>
                    </label>
                    <input type="text" name="question_en" value="<?= htmlspecialchars((string)$formData['question_en']) ?>" dir="ltr" required class="toolbar-search-input" style="width: 100%; border: 1px solid var(--admin-border-subtle); border-radius: 8px; padding: 0.65rem 0.85rem;">
                </div>

                <div>
                    <label style="display: block; font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem; color: var(--admin-text-title);">
                        نص الإجابة بالعربية <span style="color: #DC2626;">*</span>
                    </label>
                    <textarea name="answer_ar" dir="rtl" rows="4" required class="toolbar-search-input" style="width: 100%; border: 1px solid var(--admin-border-subtle); border-radius: 8px; padding: 0.65rem 0.85rem;"><?= htmlspecialchars((string)$formData['answer_ar']) ?></textarea>
                </div>

                <div>
                    <label style="display: block; font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem; color: var(--admin-text-title);">
                        English Answer <span style="color: #DC2626;">*</span>
                    </label>
                    <textarea name="answer_en" dir="ltr" rows="4" required class="toolbar-search-input" style="width: 100%; border: 1px solid var(--admin-border-subtle); border-radius: 8px; padding: 0.65rem 0.85rem;"><?= htmlspecialchars((string)$formData['answer_en']) ?></textarea>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div>
                        <label style="display: block; font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem; color: var(--admin-text-title);">
                            <?= $isRtl ? 'الترتيب العددي' : 'Sort Order' ?>
                        </label>
                        <input type="number" name="sort_order" value="<?= htmlspecialchars((string)$formData['sort_order']) ?>" min="0" class="toolbar-search-input" style="width: 100%; border: 1px solid var(--admin-border-subtle); border-radius: 8px; padding: 0.55rem 0.75rem;">
                    </div>
                    <div>
                        <label style="display: block; font-weight: 700; font-size: 0.85rem; margin-bottom: 0.35rem; color: var(--admin-text-title);">
                            <?= $isRtl ? 'حالة النشر' : 'Publication Status' ?>
                        </label>
                        <select name="publication_status" class="admin-select" style="width: 100%;">
                            <option value="published" <?= $formData['publication_status'] === 'published' ? 'selected' : '' ?>><?= $isRtl ? 'منشور مباشرة' : 'Published' ?></option>
                            <option value="draft" <?= $formData['publication_status'] === 'draft' ? 'selected' : '' ?>><?= $isRtl ? 'مسودة' : 'Draft' ?></option>
                            <option value="archived" <?= $formData['publication_status'] === 'archived' ? 'selected' : '' ?>><?= $isRtl ? 'مؤرشف' : 'Archived' ?></option>
                        </select>
                    </div>
                </div>

                <div style="display: flex; gap: 0.75rem; margin-top: 1rem;">
                    <button type="submit" name="_action" value="update" class="admin-btn admin-btn-emerald">
                        <?= icon('check', 'icon-xs') ?>
                        <span><?= $isRtl ? 'حفظ التعديلات' : 'Save Changes' ?></span>
                    </button>
                    <button type="submit" name="_action" value="archive" class="admin-btn admin-btn-outline" style="color: #DC2626; border-color: rgba(220, 38, 38, 0.3);" onclick="return confirm('<?= $isRtl ? 'هل أنت متأكد من أرشفة هذا السؤال؟' : 'Are you sure you want to archive this question?' ?>');">
                        <?= icon('archive', 'icon-xs') ?>
                        <span><?= $isRtl ? 'أرشفة' : 'Archive' ?></span>
                    </button>
                    <a href="<?= base_url('website/admin/guide/faqs/index.php') ?>" class="admin-btn admin-btn-outline">
                        <span><?= $isRtl ? 'إلغاء' : 'Cancel' ?></span>
                    </a>
                </div>
            </div>
        </div>
    </form>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/layout-end.php'; ?>
