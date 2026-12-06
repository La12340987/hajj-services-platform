<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\Services\AdminServiceCatalogService;

$activeAdminPage = 'services';
$id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;

$serviceCatalog = new AdminServiceCatalogService();
$service = $id > 0 ? $serviceCatalog->getDetails($id) : null;

if (!$service) {
    redirect(base_url('website/admin/services/index.php?error=' . urlencode($isRtl ? 'الخدمة المطلوبة غير موجودة.' : 'Service not found.')));
}

$siteTitle = ($isRtl ? $service['name_ar'] : $service['name_en']) . ' | ' . ($isRtl ? 'الخدمات الإضافية' : 'Additional Services');
$isActive = (int)($service['is_active'] ?? 1) === 1;
$usageCount = (int)($service['usage_count'] ?? 0);
$linkedCampaigns = $service['linked_campaigns'] ?? [];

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
                <span class="admin-breadcrumb-current"><?= e($isRtl ? $service['name_ar'] : $service['name_en']) ?></span>
            </nav>
            <h1 class="admin-page-title"><?= e($isRtl ? $service['name_ar'] : $service['name_en']) ?></h1>
        </div>
        <div class="admin-header-actions">
            <a href="<?= base_url('website/admin/services/edit.php?id=' . $id) ?>" class="admin-btn admin-btn-emerald"><?= $isRtl ? 'تعديل الخدمة' : 'Edit Service' ?></a>
            <a href="<?= base_url('website/admin/services/index.php') ?>" class="admin-btn admin-btn-outline"><?= $isRtl ? 'العودة للقائمة' : 'Back' ?></a>
        </div>
    </header>

    <section class="admin-card" style="margin-bottom: 1.5rem;">
        <div class="admin-card-header" style="justify-content: space-between;">
            <h2 class="card-heading"><?= $isRtl ? 'البيانات المرجعية للخدمة' : 'Service Reference Metadata' ?></h2>
            <span class="status-pill <?= $isActive ? 'status-published' : 'status-draft' ?>">
                <?= $isActive ? ($isRtl ? 'نشطة' : 'Active') : ($isRtl ? 'معطلة' : 'Inactive') ?>
            </span>
        </div>
        <div class="admin-card-body" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
            <div><strong><?= $isRtl ? 'الرمز التعريفي:' : 'Code:' ?></strong> <code><?= e($service['code']) ?></code></div>
            <div><strong><?= $isRtl ? 'التصنيف:' : 'Category:' ?></strong> <?= e($service['category']) ?></div>
            <div><strong><?= $isRtl ? 'الأيقونة:' : 'Icon:' ?></strong> <?= e($service['icon'] ?: '-') ?></div>
            <div><strong><?= $isRtl ? 'عدد الحملات المرتبطة:' : 'Referenced Campaigns:' ?></strong> <?= $usageCount ?></div>
            <div style="grid-column: 1 / -1;"><strong><?= $isRtl ? 'الاسم بالعربية:' : 'Arabic Name:' ?></strong> <?= e($service['name_ar']) ?></div>
            <div style="grid-column: 1 / -1;"><strong><?= $isRtl ? 'الاسم بالإنجليزية:' : 'English Name:' ?></strong> <?= e($service['name_en']) ?></div>
            <div style="grid-column: 1 / -1;"><strong><?= $isRtl ? 'الوصف بالعربية:' : 'Arabic Description:' ?></strong> <?= e($service['description_ar'] ?: '-') ?></div>
            <div style="grid-column: 1 / -1;"><strong><?= $isRtl ? 'الوصف بالإنجليزية:' : 'English Description:' ?></strong> <?= e($service['description_en'] ?: '-') ?></div>
        </div>
    </section>

    <section class="admin-card">
        <div class="admin-card-header" style="justify-content: space-between;">
            <h2 class="card-heading"><?= $isRtl ? 'الحملات المرتبطة بهذه الخدمة' : 'Campaigns Using This Service' ?></h2>
            <span class="status-pill status-submitted"><?= $usageCount ?></span>
        </div>
        <div class="admin-card-body" style="padding: 0;">
            <?php if (empty($linkedCampaigns)): ?>
                <div style="padding: 2rem; text-align: center; color: var(--admin-text-muted);">
                    <?= $isRtl ? 'لا توجد حملات مرتبطة بهذه الخدمة حالياً.' : 'No campaigns currently reference this service.' ?>
                </div>
            <?php else: ?>
                <div class="admin-table-container">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th><?= $isRtl ? 'الحملة' : 'Campaign' ?></th>
                                <th><?= $isRtl ? 'المنشأة' : 'Company' ?></th>
                                <th><?= $isRtl ? 'الموسم' : 'Season' ?></th>
                                <th><?= $isRtl ? 'التضمين / التكلفة' : 'Inclusion / Cost' ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($linkedCampaigns as $lc): ?>
                                <tr>
                                    <td><strong><?= e($isRtl ? $lc['campaign_name_ar'] : ($lc['campaign_name_en'] ?: $lc['campaign_name_ar'])) ?></strong></td>
                                    <td><?= e($isRtl ? ($lc['company_name_ar'] ?? '-') : ($lc['company_name_en'] ?? $lc['company_name_ar'] ?? '-')) ?></td>
                                    <td><?= e((string)($lc['season_year'] ?? '-')) ?></td>
                                    <td>
                                        <?php if ((int)($lc['is_included'] ?? 1) === 1): ?>
                                            <span class="status-pill status-published"><?= $isRtl ? 'مشمولة' : 'Included' ?></span>
                                        <?php else: ?>
                                            <span class="status-pill status-submitted">
                                                <?= $isRtl ? 'إضافية' : 'Add-on' ?>
                                                <?= !empty($lc['additional_cost']) ? ' (' . number_format((float)$lc['additional_cost'], 0) . ')' : '' ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<?php require_once dirname(__DIR__) . '/includes/layout-end.php'; ?>
