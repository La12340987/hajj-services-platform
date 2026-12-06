<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\Services\AdminServiceCatalogService;

$activeAdminPage = 'services';
$id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;

$serviceCatalog = new AdminServiceCatalogService();
$existing = $id > 0 ? $serviceCatalog->getDetails($id) : null;

if (!$existing) {
    redirect(base_url('website/admin/services/index.php?error=' . urlencode($isRtl ? 'الخدمة المطلوبة غير موجودة.' : 'Service not found.')));
}

$siteTitle = $isRtl ? 'تعديل الخدمة الإضافية | لوحة تحكم حجك' : 'Edit Additional Service | Hajjk Admin';
$errors = [];

$form = [
    'code'           => (string)$existing['code'],
    'name_ar'        => (string)$existing['name_ar'],
    'name_en'        => (string)$existing['name_en'],
    'description_ar' => (string)($existing['description_ar'] ?? ''),
    'description_en' => (string)($existing['description_en'] ?? ''),
    'category'       => (string)$existing['category'],
    'icon'           => (string)($existing['icon'] ?? ''),
    'is_active'      => (int)($existing['is_active'] ?? 1) === 1 ? '1' : '0',
];

$categoryLabels = [
    'guidance'      => ['ar' => 'الإرشاد والتوعية', 'en' => 'Guidance & Awareness'],
    'medical'       => ['ar' => 'الرعاية الطبية', 'en' => 'Medical Care'],
    'amenities'     => ['ar' => 'المرافق والضيافة', 'en' => 'Amenities & Hospitality'],
    'baggage'       => ['ar' => 'الأمتعة واللوجستيات', 'en' => 'Baggage & Logistics'],
    'accessibility' => ['ar' => 'دعم كبار السن وذوي الإعاقة', 'en' => 'Accessibility & Seniors'],
    'general'       => ['ar' => 'خدمات عامة', 'en' => 'General Services'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf((string)($_POST['_csrf_token'] ?? ''))) {
        $errors['general'] = __('auth.err_csrf');
    } else {
        $form = [
            'code'           => trim((string)($_POST['code'] ?? '')),
            'name_ar'        => trim((string)($_POST['name_ar'] ?? '')),
            'name_en'        => trim((string)($_POST['name_en'] ?? '')),
            'description_ar' => trim((string)($_POST['description_ar'] ?? '')),
            'description_en' => trim((string)($_POST['description_en'] ?? '')),
            'category'       => trim((string)($_POST['category'] ?? 'general')),
            'icon'           => trim((string)($_POST['icon'] ?? '')),
            'is_active'      => isset($_POST['is_active']) ? '1' : '0',
        ];

        $res = $serviceCatalog->updateService(
            $id,
            $form,
            (int)$user['id'],
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null
        );

        if ($res['success']) {
            redirect(base_url('website/admin/services/index.php?msg=updated'));
        }
        $errors = $res['errors'] ?? ['general' => 'تعذر تحديث الخدمة.'];
    }
}

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <nav class="admin-breadcrumb">
                <a href="<?= base_url('website/admin/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Dashboard' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <a href="<?= base_url('website/admin/services/index.php') ?>"><?= $isRtl ? 'الخدمات الإضافية' : 'Additional Services' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'تعديل الخدمة' : 'Edit Service' ?></span>
            </nav>
            <h1 class="admin-page-title"><?= $isRtl ? 'تعديل الخدمة الإضافية' : 'Edit Additional Service' ?></h1>
        </div>
        <div class="admin-header-actions">
            <a href="<?= base_url('website/admin/services/view.php?id=' . $id) ?>" class="admin-btn admin-btn-outline"><?= $isRtl ? 'عرض التفاصيل' : 'View Details' ?></a>
            <a href="<?= base_url('website/admin/services/index.php') ?>" class="admin-btn admin-btn-outline"><?= $isRtl ? 'العودة للقائمة' : 'Back to List' ?></a>
        </div>
    </header>

    <?php if (!empty($errors['general'])): ?>
        <div class="alert alert-danger" style="margin-bottom: 1.25rem; padding: 0.9rem 1.2rem; border-radius: var(--radius-md); background: rgba(220,38,38,0.1); border: 1px solid rgba(220,38,38,0.3); color: #991b1b;">
            <?= e($errors['general']) ?>
        </div>
    <?php endif; ?>

    <section class="admin-card">
        <div class="admin-card-body">
            <form method="POST" action="<?= base_url('website/admin/services/edit.php?id=' . $id) ?>" class="admin-form-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem;">
                <?= csrf_field() ?>

                <div>
                    <label for="name_ar" class="admin-form-label"><?= $isRtl ? 'اسم الخدمة (بالعربية) *' : 'Service Name (Arabic) *' ?></label>
                    <input type="text" id="name_ar" name="name_ar" required maxlength="150" class="admin-form-input" value="<?= e($form['name_ar']) ?>">
                    <?php if (!empty($errors['name_ar'])): ?><div style="color:#dc2626;font-size:0.8rem;margin-top:4px;"><?= e($errors['name_ar']) ?></div><?php endif; ?>
                </div>

                <div>
                    <label for="name_en" class="admin-form-label"><?= $isRtl ? 'اسم الخدمة (بالإنجليزية) *' : 'Service Name (English) *' ?></label>
                    <input type="text" id="name_en" name="name_en" required maxlength="150" class="admin-form-input" value="<?= e($form['name_en']) ?>">
                    <?php if (!empty($errors['name_en'])): ?><div style="color:#dc2626;font-size:0.8rem;margin-top:4px;"><?= e($errors['name_en']) ?></div><?php endif; ?>
                </div>

                <div>
                    <label for="code" class="admin-form-label"><?= $isRtl ? 'الرمز التعريفي (Code) *' : 'Service Code *' ?></label>
                    <input type="text" id="code" name="code" required maxlength="50" class="admin-form-input" value="<?= e($form['code']) ?>">
                    <?php if (!empty($errors['code'])): ?><div style="color:#dc2626;font-size:0.8rem;margin-top:4px;"><?= e($errors['code']) ?></div><?php endif; ?>
                </div>

                <div>
                    <label for="category" class="admin-form-label"><?= $isRtl ? 'التصنيف *' : 'Category *' ?></label>
                    <select id="category" name="category" class="admin-form-select" required>
                        <?php foreach ($categoryLabels as $ck => $cl): ?>
                            <option value="<?= e($ck) ?>" <?= $form['category'] === $ck ? 'selected' : '' ?>><?= e($isRtl ? $cl['ar'] : $cl['en']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="icon" class="admin-form-label"><?= $isRtl ? 'الأيقونة (اختياري)' : 'Icon Name (Optional)' ?></label>
                    <input type="text" id="icon" name="icon" maxlength="50" class="admin-form-input" value="<?= e($form['icon']) ?>">
                </div>

                <div style="display: flex; align-items: center; gap: 0.6rem; padding-top: 1.5rem;">
                    <input type="checkbox" id="is_active" name="is_active" value="1" <?= $form['is_active'] === '1' ? 'checked' : '' ?>>
                    <label for="is_active" style="font-weight: 700;"><?= $isRtl ? 'خدمة نشطة ومتاحة للاختيار' : 'Active and available for selection' ?></label>
                </div>

                <div style="grid-column: 1 / -1;">
                    <label for="description_ar" class="admin-form-label"><?= $isRtl ? 'وصف الخدمة (بالعربية)' : 'Description (Arabic)' ?></label>
                    <textarea id="description_ar" name="description_ar" rows="3" class="admin-form-input"><?= e($form['description_ar']) ?></textarea>
                </div>

                <div style="grid-column: 1 / -1;">
                    <label for="description_en" class="admin-form-label"><?= $isRtl ? 'وصف الخدمة (بالإنجليزية)' : 'Description (English)' ?></label>
                    <textarea id="description_en" name="description_en" rows="3" class="admin-form-input"><?= e($form['description_en']) ?></textarea>
                </div>

                <div style="grid-column: 1 / -1; display: flex; gap: 0.75rem; justify-content: flex-end; padding-top: 0.5rem;">
                    <a href="<?= base_url('website/admin/services/index.php') ?>" class="admin-btn admin-btn-outline"><?= $isRtl ? 'إلغاء' : 'Cancel' ?></a>
                    <button type="submit" class="admin-btn admin-btn-emerald"><?= $isRtl ? 'حفظ التعديلات' : 'Save Changes' ?></button>
                </div>
            </form>
        </div>
    </section>
</div>

<?php require_once dirname(__DIR__) . '/includes/layout-end.php'; ?>
