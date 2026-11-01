<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin Edit Data Source Workspace
 * Update existing provenance data source record with server-side validation and audit logging.
 */

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\Services\AdminSourceService;

// Protected: Admin role strictly enforced by shared bootstrap
$activeAdminPage = 'sources';

$id = max(0, (int)($_GET['id'] ?? 0));
$sourceService = new AdminSourceService();
$repo = $sourceService->getRepository();

$item = $id > 0 ? $repo->findSourceById($id) : null;
if (!$item) {
    header('Location: ' . base_url('website/admin/sources/index.php?msg=not_found'));
    exit;
}

$siteTitle = $isRtl 
    ? 'تعديل مصدر التوثيق: ' . htmlspecialchars($item['name']) . ' | لوحة تحكم حجك'
    : 'Edit Data Source: ' . htmlspecialchars($item['name']) . ' | Hajjk Admin';

$errors = [];
$formData = [
    'name'          => $_POST['name'] ?? (string)$item['name'],
    'organization'  => $_POST['organization'] ?? (string)$item['organization'],
    'source_type'   => $_POST['source_type'] ?? (string)$item['source_type'],
    'canonical_url' => $_POST['canonical_url'] ?? (string)($item['canonical_url'] ?? ''),
    'is_official'   => isset($_POST['is_official']) ? 1 : (isset($_POST) && $_SERVER['REQUEST_METHOD'] === 'POST' ? 0 : (int)$item['is_official']),
    'notes'         => $_POST['notes'] ?? (string)($item['notes'] ?? ''),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['_csrf_token'] ?? null)) {
        $errors['csrf'] = $isRtl ? 'انتهت صلاحية جلسة النموذج. يرجى إعادة المحاولة.' : 'Session token expired. Please retry.';
    } else {
        $adminUserId = (int)($user['id'] ?? 1);
        $result = $sourceService->saveSource($_POST, $id, $adminUserId);

        if ($result['success']) {
            header('Location: ' . base_url('website/admin/sources/view.php?id=' . $id . '&msg=updated'));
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
                <a href="<?= base_url('website/admin/sources/index.php') ?>"><?= $isRtl ? 'مصادر التوثيق' : 'Data Sources' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <a href="<?= base_url('website/admin/sources/view.php?id=' . $id) ?>"><?= htmlspecialchars($item['name']) ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'تعديل' : 'Edit' ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('edit', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'تعديل بيانات مصدر التوثيق' : 'Edit Data Source' ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl 
                    ? 'تعديل بيانات المصدر وحالة اعتماده الرسمي. يتم حفظ التعديلات في سجل التدقيق الإداري.' 
                    : 'Update source attributes and official status. Changes are tracked in the administrative audit log.' 
                ?>
            </p>
        </div>

        <div class="admin-header-actions" style="display: flex; gap: 0.5rem; align-items: center;">
            <a href="<?= base_url('website/admin/sources/view.php?id=' . $id) ?>" class="admin-btn admin-btn-outline">
                <?= icon('eye', 'icon-xs') ?>
                <span><?= $isRtl ? 'معاينة التفاصيل' : 'View Details' ?></span>
            </a>
            <a href="<?= base_url('website/admin/sources/index.php') ?>" class="admin-btn admin-btn-outline">
                <?= icon($isRtl ? 'arrow-right' : 'arrow-left', 'icon-xs') ?>
                <span><?= $isRtl ? 'العودة للمصادر' : 'Back to Sources' ?></span>
            </a>
        </div>
    </header>

    <!-- General Error Banner -->
    <?php if (!empty($errors['csrf']) || !empty($errors['general'])): ?>
        <div class="admin-alert admin-alert-danger" style="margin-bottom: 1.5rem; background: rgba(220, 38, 38, 0.1); border: 1px solid rgba(220, 38, 38, 0.25); color: #DC2626; padding: 0.85rem 1.25rem; border-radius: 10px; display: flex; align-items: center; gap: 0.5rem; font-size: 0.9rem;">
            <?= icon('alert-triangle', 'icon-sm') ?>
            <span><?= htmlspecialchars($errors['csrf'] ?? $errors['general'] ?? '') ?></span>
        </div>
    <?php endif; ?>

    <!-- Edit Form Card -->
    <div class="admin-card" style="max-width: 860px; margin: 0 auto;">
        <div class="admin-card-header">
            <div class="card-title-wrap">
                <div class="card-title-icon">
                    <?= icon('edit', 'icon-sm') ?>
                </div>
                <h2 class="card-heading"><?= $isRtl ? 'تعديل بيانات المصدر' : 'Edit Source Information' ?></h2>
            </div>
            <span style="font-size: 0.78rem; color: var(--admin-text-muted); font-family: monospace;">
                ID: #<?= $id ?>
            </span>
        </div>

        <div class="admin-card-body" style="padding: 1.75rem;">
            <form method="POST" action="<?= base_url('website/admin/sources/edit.php?id=' . $id) ?>" class="admin-form" novalidate>
                <?= csrf_field() ?>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 1.25rem; margin-bottom: 1.25rem;">
                    <!-- 1. Source Name -->
                    <div class="form-group">
                        <label for="name" class="form-label" style="display: block; font-weight: 700; font-size: 0.88rem; color: var(--admin-text-title); margin-bottom: 0.4rem;">
                            <?= $isRtl ? 'اسم المصدر' : 'Source Name' ?> <span style="color: #DC2626;">*</span>
                        </label>
                        <input 
                            type="text" 
                            id="name" 
                            name="name" 
                            class="admin-input <?= !empty($errors['name']) ? 'is-invalid' : '' ?>" 
                            value="<?= htmlspecialchars((string)$formData['name']) ?>" 
                            required 
                            maxlength="200"
                        >
                        <?php if (!empty($errors['name'])): ?>
                            <div style="font-size: 0.78rem; color: #DC2626; margin-top: 0.3rem;">
                                <?= htmlspecialchars($errors['name']) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- 2. Organization -->
                    <div class="form-group">
                        <label for="organization" class="form-label" style="display: block; font-weight: 700; font-size: 0.88rem; color: var(--admin-text-title); margin-bottom: 0.4rem;">
                            <?= $isRtl ? 'الجهة المسؤولة عن المصدر' : 'Responsible Organization' ?> <span style="color: #DC2626;">*</span>
                        </label>
                        <input 
                            type="text" 
                            id="organization" 
                            name="organization" 
                            class="admin-input <?= !empty($errors['organization']) ? 'is-invalid' : '' ?>" 
                            value="<?= htmlspecialchars((string)$formData['organization']) ?>" 
                            required 
                            maxlength="200"
                        >
                        <?php if (!empty($errors['organization'])): ?>
                            <div style="font-size: 0.78rem; color: #DC2626; margin-top: 0.3rem;">
                                <?= htmlspecialchars($errors['organization']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 1.25rem; margin-bottom: 1.25rem;">
                    <!-- 3. Source Type -->
                    <div class="form-group">
                        <label for="source_type" class="form-label" style="display: block; font-weight: 700; font-size: 0.88rem; color: var(--admin-text-title); margin-bottom: 0.4rem;">
                            <?= $isRtl ? 'نوع المصدر' : 'Source Type' ?> <span style="color: #DC2626;">*</span>
                        </label>
                        <select id="source_type" name="source_type" class="admin-select <?= !empty($errors['source_type']) ? 'is-invalid' : '' ?>" style="width: 100%;" required>
                            <?php foreach (AdminSourceService::ALLOWED_SOURCE_TYPES as $tKey => $tMeta): ?>
                                <option value="<?= $tKey ?>" <?= ($formData['source_type'] === $tKey) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($isRtl ? $tMeta['ar'] : $tMeta['en']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (!empty($errors['source_type'])): ?>
                            <div style="font-size: 0.78rem; color: #DC2626; margin-top: 0.3rem;">
                                <?= htmlspecialchars($errors['source_type']) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- 4. Canonical URL -->
                    <div class="form-group">
                        <label for="canonical_url" class="form-label" style="display: block; font-weight: 700; font-size: 0.88rem; color: var(--admin-text-title); margin-bottom: 0.4rem;">
                            <?= $isRtl ? 'الرابط الأساسي للمصدر' : 'Canonical URL' ?>
                        </label>
                        <input 
                            type="url" 
                            id="canonical_url" 
                            name="canonical_url" 
                            class="admin-input <?= !empty($errors['canonical_url']) ? 'is-invalid' : '' ?>" 
                            value="<?= htmlspecialchars((string)$formData['canonical_url']) ?>" 
                            placeholder="https://example.gov.sa" 
                            style="direction: ltr; text-align: left;"
                            maxlength="500"
                        >
                        <span style="font-size: 0.75rem; color: var(--admin-text-muted); display: block; margin-top: 0.25rem;">
                            <?= $isRtl ? 'يُفضل استخدام بروتوكول HTTPS المشفر' : 'Prefer secure HTTPS protocol' ?>
                        </span>
                        <?php if (!empty($errors['canonical_url'])): ?>
                            <div style="font-size: 0.78rem; color: #DC2626; margin-top: 0.3rem;">
                                <?= htmlspecialchars($errors['canonical_url']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- 5. Official Source Toggle -->
                <div class="form-group" style="margin-bottom: 1.5rem; background: var(--admin-bg-muted); border: 1px solid var(--admin-border-subtle); border-radius: 10px; padding: 1rem 1.25rem;">
                    <label style="display: flex; align-items: flex-start; gap: 0.75rem; cursor: pointer; user-select: none;">
                        <input 
                            type="checkbox" 
                            name="is_official" 
                            value="1" 
                            <?= !empty($formData['is_official']) ? 'checked' : '' ?> 
                            style="width: 20px; height: 20px; accent-color: var(--admin-emerald); margin-top: 2px; flex-shrink: 0;"
                        >
                        <div>
                            <div style="font-weight: 700; font-size: 0.95rem; color: var(--admin-text-title);">
                                <?= $isRtl ? 'مصدر رسمي معتمد (Official Source)' : 'Official Authoritative Source' ?>
                            </div>
                            <p style="margin: 0.25rem 0 0 0; font-size: 0.82rem; color: var(--admin-text-muted); line-height: 1.5;">
                                <?= $isRtl 
                                    ? 'فعّل هذا الخيار فقط عندما تكون الجهة أو القناة موثقة رسميًا بموجب مرجع حكومي أو نظامي معتمد.' 
                                    : 'Enable this option only when the entity or channel is officially verified by an authoritative regulatory body.' 
                                ?>
                            </p>
                        </div>
                    </label>
                </div>

                <!-- 6. Notes -->
                <div class="form-group" style="margin-bottom: 1.75rem;">
                    <label for="notes" class="form-label" style="display: block; font-weight: 700; font-size: 0.88rem; color: var(--admin-text-title); margin-bottom: 0.4rem;">
                        <?= $isRtl ? 'ملاحظات وتفاصيل إضافية' : 'Source Notes / Description' ?>
                    </label>
                    <textarea 
                        id="notes" 
                        name="notes" 
                        class="admin-textarea" 
                        rows="4" 
                        placeholder="<?= $isRtl ? 'أي ملاحظات تدقيقية أو تفاصيل حول آلية جلب البيانات والتحقق منها...' : 'Any audit notes, verification scope, or data collection details...' ?>"
                    ><?= htmlspecialchars((string)$formData['notes']) ?></textarea>
                </div>

                <!-- Form Submit Action Bar -->
                <div style="display: flex; gap: 0.75rem; justify-content: flex-end; align-items: center; border-top: 1px solid var(--admin-border-subtle); padding-top: 1.25rem;">
                    <a href="<?= base_url('website/admin/sources/view.php?id=' . $id) ?>" class="admin-btn admin-btn-outline" style="min-width: 100px; justify-content: center;">
                        <?= $isRtl ? 'إلغاء' : 'Cancel' ?>
                    </a>
                    <button type="submit" class="admin-btn admin-btn-emerald" style="min-width: 140px; justify-content: center;">
                        <?= icon('check', 'icon-xs') ?>
                        <span><?= $isRtl ? 'حفظ التعديلات' : 'Save Changes' ?></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/layout-end.php'; ?>
