<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin Data Source Details Workspace
 * Inspects source identity, canonical metadata, and linked polymorphic source references.
 */

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\Services\AdminSourceService;

// Protected: Admin role strictly enforced by shared bootstrap
$activeAdminPage = 'sources';

$id = max(0, (int)($_GET['id'] ?? 0));
$sourceService = new AdminSourceService();
$details = $id > 0 ? $sourceService->getSourceDetails($id, $currentLang) : null;

if (!$details) {
    header('Location: ' . base_url('website/admin/sources/index.php?msg=not_found'));
    exit;
}

$source = $details['source'];
$references = $details['references'];
$verificationUsage = $details['verification_usage'];

$siteTitle = $isRtl 
    ? 'تفاصيل المصدر: ' . htmlspecialchars($source['name']) . ' | لوحة تحكم حجك'
    : 'Source Details: ' . htmlspecialchars($source['name']) . ' | Hajjk Admin';

$msg = trim((string)($_GET['msg'] ?? ''));

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <!-- Flash Messages -->
    <?php if ($msg === 'created'): ?>
        <div class="admin-alert admin-alert-success" style="margin-bottom: 1.25rem; background: rgba(35, 101, 74, 0.1); border: 1px solid rgba(35, 101, 74, 0.25); color: var(--admin-emerald); padding: 0.85rem 1.25rem; border-radius: 10px; display: flex; align-items: center; gap: 0.5rem; font-size: 0.9rem;">
            <?= icon('check', 'icon-sm') ?>
            <span><?= $isRtl ? 'تم إنشاء مصدر التوثيق بنجاح.' : 'Data source created successfully.' ?></span>
        </div>
    <?php elseif ($msg === 'updated'): ?>
        <div class="admin-alert admin-alert-success" style="margin-bottom: 1.25rem; background: rgba(35, 101, 74, 0.1); border: 1px solid rgba(35, 101, 74, 0.25); color: var(--admin-emerald); padding: 0.85rem 1.25rem; border-radius: 10px; display: flex; align-items: center; gap: 0.5rem; font-size: 0.9rem;">
            <?= icon('check', 'icon-sm') ?>
            <span><?= $isRtl ? 'تم تحديث بيانات مصدر التوثيق بنجاح.' : 'Data source updated successfully.' ?></span>
        </div>
    <?php endif; ?>

    <!-- Header Bar: Breadcrumb + Action Navigation -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/admin/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Dashboard' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <a href="<?= base_url('website/admin/sources/index.php') ?>"><?= $isRtl ? 'مصادر التوثيق' : 'Data Sources' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= htmlspecialchars($source['name']) ?></span>
            </nav>

            <div class="admin-page-title-row" style="flex-wrap: wrap; gap: 0.75rem;">
                <div class="admin-page-title-icon">
                    <?= icon($source['type_icon'], 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title" style="margin: 0;"><?= htmlspecialchars($source['name']) ?></h1>
                
                <span class="status-badge <?= $source['official_cls'] ?>" style="font-size: 0.8rem; padding: 0.3rem 0.75rem; border-radius: 6px;">
                    <?= htmlspecialchars($source['official_lbl']) ?>
                </span>

                <span class="source-type-pill type-<?= htmlspecialchars($source['type_color']) ?>">
                    <?= icon($source['type_icon'], 'icon-xs') ?>
                    <span><?= htmlspecialchars($source['type_label']) ?></span>
                </span>
            </div>
            <p class="admin-page-desc">
                <?= icon('building', 'icon-xs') ?>
                <span><?= htmlspecialchars($source['organization']) ?></span>
            </p>
        </div>

        <div class="admin-header-actions" style="display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap;">
            <a href="<?= base_url('website/admin/sources/index.php') ?>" class="admin-btn admin-btn-outline">
                <?= icon($isRtl ? 'arrow-right' : 'arrow-left', 'icon-xs') ?>
                <span><?= $isRtl ? 'العودة للمصادر' : 'Back to Sources' ?></span>
            </a>

            <a href="<?= base_url('website/admin/sources/edit.php?id=' . (int)$source['id']) ?>" class="admin-btn admin-btn-emerald">
                <?= icon('edit', 'icon-xs') ?>
                <span><?= $isRtl ? 'تعديل المصدر' : 'Edit Source' ?></span>
            </a>
        </div>
    </header>

    <!-- 1. Source Identity & Metrics Grid -->
    <section class="admin-metrics-grid" style="margin-bottom: 1.5rem;" aria-label="<?= $isRtl ? 'مؤشرات المصدر' : 'Source Metrics' ?>">
        <!-- Metric 1: Linked References -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-emerald">
                <?= icon('clipboard', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format((int)$source['references_count']) ?></span>
                <span class="metric-label"><?= $isRtl ? 'المراجع المرتبطة' : 'Linked References' ?></span>
            </div>
        </div>

        <!-- Metric 2: Distinct Entities Supported -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-purple">
                <?= icon('layers', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format((int)($source['distinct_entities_count'] ?? 0)) ?></span>
                <span class="metric-label"><?= $isRtl ? 'الكيانات المسندة' : 'Attributed Entities' ?></span>
            </div>
        </div>

        <!-- Metric 3: Verification Records Supported -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-gold">
                <?= icon('shield-check', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count"><?= number_format((int)$verificationUsage['total_verifications']) ?></span>
                <span class="metric-label"><?= $isRtl ? 'سجلات التحقق المرتبطة' : 'Verification Records' ?></span>
            </div>
        </div>

        <!-- Metric 4: Latest Check Date -->
        <div class="admin-metric-card">
            <div class="metric-icon-box metric-icon-blue">
                <?= icon('clock', 'icon-md') ?>
            </div>
            <div class="metric-info">
                <span class="metric-count" style="font-size: 1.15rem;">
                    <?= !empty($source['latest_checked_at']) ? htmlspecialchars(substr((string)$source['latest_checked_at'], 0, 10)) : ($isRtl ? 'غير متوفر' : 'N/A') ?>
                </span>
                <span class="metric-label"><?= $isRtl ? 'آخر فحص مرجعي' : 'Latest Check' ?></span>
            </div>
        </div>
    </section>

    <!-- 2. Source Comprehensive Metadata Card -->
    <section class="admin-card" style="margin-bottom: 1.5rem;" aria-label="<?= $isRtl ? 'بطاقة هوية المصدر' : 'Source Identity Card' ?>">
        <div class="admin-card-header">
            <div class="card-title-wrap">
                <div class="card-title-icon">
                    <?= icon('info', 'icon-sm') ?>
                </div>
                <h2 class="card-heading"><?= $isRtl ? 'بيانات وهوية المصدر' : 'Source Identity & Attributes' ?></h2>
            </div>
        </div>

        <div class="admin-card-body">
            <div class="source-details-grid">
                <!-- Source Name -->
                <div class="source-meta-box">
                    <div class="source-meta-label"><?= $isRtl ? 'اسم المصدر الرسمي' : 'Source Official Name' ?></div>
                    <div class="source-meta-value"><?= htmlspecialchars($source['name']) ?></div>
                </div>

                <!-- Responsible Organization -->
                <div class="source-meta-box">
                    <div class="source-meta-label"><?= $isRtl ? 'الجهة المسؤولة' : 'Responsible Organization' ?></div>
                    <div class="source-meta-value"><?= htmlspecialchars($source['organization']) ?></div>
                </div>

                <!-- Source Type -->
                <div class="source-meta-box">
                    <div class="source-meta-label"><?= $isRtl ? 'نوع المصدر' : 'Source Type' ?></div>
                    <div class="source-meta-value" style="display: flex; align-items: center; gap: 0.4rem;">
                        <?= icon($source['type_icon'], 'icon-xs') ?>
                        <span><?= htmlspecialchars($source['type_label']) ?></span>
                    </div>
                </div>

                <!-- Official Classification -->
                <div class="source-meta-box">
                    <div class="source-meta-label"><?= $isRtl ? 'حالة الاعتماد الرسمي' : 'Official Classification' ?></div>
                    <div class="source-meta-value">
                        <span class="status-badge <?= $source['official_cls'] ?>" style="font-size: 0.8rem; padding: 0.25rem 0.65rem; border-radius: 6px;">
                            <?= htmlspecialchars($source['official_lbl']) ?>
                        </span>
                    </div>
                </div>

                <!-- Canonical URL -->
                <div class="source-meta-box" style="grid-column: 1 / -1;">
                    <div class="source-meta-label"><?= $isRtl ? 'الرابط الأساسي للمصدر' : 'Canonical Source URL' ?></div>
                    <div class="source-meta-value">
                        <?php if (!empty($source['canonical_url'])): ?>
                            <a href="<?= htmlspecialchars($source['canonical_url']) ?>" target="_blank" rel="noopener noreferrer" style="color: var(--admin-emerald); display: inline-flex; align-items: center; gap: 0.4rem; text-decoration: none; font-size: 0.95rem; word-break: break-all;">
                                <?= icon('external-link', 'icon-xs') ?>
                                <span style="direction: ltr; text-align: left;"><?= htmlspecialchars($source['canonical_url']) ?></span>
                            </a>
                        <?php else: ?>
                            <span style="color: var(--admin-text-muted); font-style: italic; font-size: 0.9rem;">
                                <?= $isRtl ? 'لم يتم تحديد رابط إلكتروني أساسي لهذا المصدر' : 'No canonical URL specified for this source' ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Timestamps -->
                <div class="source-meta-box">
                    <div class="source-meta-label"><?= $isRtl ? 'تاريخ الإضافة بالنظام' : 'Created Date' ?></div>
                    <div class="source-meta-value" style="font-size: 0.9rem; font-variant-numeric: tabular-nums;">
                        <?= htmlspecialchars((string)($source['created_at'] ?? '—')) ?>
                    </div>
                </div>

                <div class="source-meta-box">
                    <div class="source-meta-label"><?= $isRtl ? 'تاريخ آخر تحديث' : 'Last Updated Date' ?></div>
                    <div class="source-meta-value" style="font-size: 0.9rem; font-variant-numeric: tabular-nums;">
                        <?= htmlspecialchars((string)($source['updated_at'] ?? '—')) ?>
                    </div>
                </div>
            </div>

            <!-- Notes Section -->
            <?php if (!empty($source['notes'])): ?>
                <div style="margin-top: 1.25rem; background: var(--admin-bg-surface); border: 1px solid var(--admin-border-subtle); border-radius: 10px; padding: 1.25rem;">
                    <div style="font-weight: 700; font-size: 0.85rem; color: var(--admin-text-title); margin-bottom: 0.35rem;">
                        <?= $isRtl ? 'ملاحظات وتفاصيل المصدر' : 'Source Notes / Description' ?>
                    </div>
                    <p style="margin: 0; font-size: 0.88rem; color: var(--admin-text-body); line-height: 1.6; white-space: pre-line;">
                        <?= htmlspecialchars($source['notes']) ?>
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- 3. Linked Source References Table (source_references) -->
    <section class="admin-card" id="references" aria-label="<?= $isRtl ? 'المراجع المرتبطة بالمصدر' : 'Linked Source References' ?>">
        <div class="admin-card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
            <div class="card-title-wrap">
                <div class="card-title-icon">
                    <?= icon('clipboard', 'icon-sm') ?>
                </div>
                <h2 class="card-heading"><?= $isRtl ? 'المراجع المرتبطة بالمصدر (source_references)' : 'Linked Source References' ?></h2>
            </div>

            <span class="status-pill status-submitted">
                <?= count($references) ?> <?= $isRtl ? 'مرجع إسناد' : 'references' ?>
            </span>
        </div>

        <div class="admin-card-body" style="padding: 0;">
            <?php if (!empty($references)): ?>
                <div class="admin-table-container">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th style="white-space: nowrap; min-width: 140px;"><?= $isRtl ? 'نوع الكيان' : 'Entity Type' ?></th>
                                <th style="white-space: nowrap; min-width: 90px; text-align: center;"><?= $isRtl ? 'معرّف الكيان' : 'Entity ID' ?></th>
                                <th style="min-width: 220px;"><?= $isRtl ? 'المرجع / الرابط الموثق' : 'Reference URL / Document' ?></th>
                                <th style="white-space: nowrap; min-width: 130px; text-align: center;"><?= $isRtl ? 'تاريخ الجلب' : 'Retrieved At' ?></th>
                                <th style="white-space: nowrap; min-width: 130px; text-align: center;"><?= $isRtl ? 'آخر فحص' : 'Last Checked' ?></th>
                                <th style="min-width: 180px;"><?= $isRtl ? 'ملاحظات الإسناد' : 'Notes' ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($references as $ref): ?>
                                <tr>
                                    <!-- Entity Type -->
                                    <td style="white-space: nowrap;">
                                        <span style="display: inline-flex; align-items: center; gap: 0.4rem; font-weight: 600; color: var(--admin-text-title); font-size: 0.88rem;">
                                            <?= icon($ref['entity_icon'], 'icon-xs') ?>
                                            <span><?= htmlspecialchars($ref['entity_label']) ?></span>
                                        </span>
                                    </td>

                                    <!-- Entity ID -->
                                    <td style="white-space: nowrap; text-align: center;">
                                        <span style="font-weight: 700; font-size: 0.85rem; color: var(--admin-text-muted); font-variant-numeric: tabular-nums;">
                                            #<?= (int)$ref['entity_id'] ?>
                                        </span>
                                    </td>

                                    <!-- Reference URL / Document Reference -->
                                    <td>
                                        <?php if (!empty($ref['reference_url'])): ?>
                                            <a href="<?= htmlspecialchars($ref['reference_url']) ?>" target="_blank" rel="noopener noreferrer" style="color: var(--admin-emerald); display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.82rem; text-decoration: none; word-break: break-all;">
                                                <?= icon('external-link', 'icon-xs') ?>
                                                <span style="direction: ltr; text-align: left;"><?= htmlspecialchars(mb_substr($ref['reference_url'], 0, 45) . (mb_strlen($ref['reference_url']) > 45 ? '...' : '')) ?></span>
                                            </a>
                                        <?php elseif (!empty($ref['document_reference'])): ?>
                                            <span style="display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.82rem; color: var(--admin-text-body);">
                                                <?= icon('file-text', 'icon-xs') ?>
                                                <span><?= htmlspecialchars($ref['document_reference']) ?></span>
                                            </span>
                                        <?php else: ?>
                                            <span style="color: var(--admin-text-muted); font-size: 0.8rem; font-style: italic;">
                                                <?= $isRtl ? 'إسناد مباشر' : 'Direct Attribution' ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Retrieved At -->
                                    <td style="white-space: nowrap; text-align: center; font-size: 0.8rem; color: var(--admin-text-body); font-variant-numeric: tabular-nums;">
                                        <?= htmlspecialchars(substr((string)$ref['retrieved_at'], 0, 10)) ?>
                                    </td>

                                    <!-- Last Checked At -->
                                    <td style="white-space: nowrap; text-align: center; font-size: 0.8rem; font-variant-numeric: tabular-nums;">
                                        <?php if (!empty($ref['last_checked_at'])): ?>
                                            <span style="color: var(--admin-emerald); font-weight: 600;">
                                                <?= htmlspecialchars(substr((string)$ref['last_checked_at'], 0, 10)) ?>
                                            </span>
                                        <?php else: ?>
                                            <span style="color: var(--admin-text-muted);">
                                                <?= $isRtl ? 'غير متوفر' : '—' ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Notes -->
                                    <td>
                                        <span style="font-size: 0.8rem; color: var(--admin-text-muted); line-height: 1.4;">
                                            <?= htmlspecialchars((string)($ref['notes'] ?? '—')) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <!-- Empty References State -->
                <div class="admin-empty-state" style="padding: 2.5rem 1.5rem;">
                    <div class="empty-icon-wrap" style="width: 48px; height: 48px;">
                        <?= icon('clipboard', 'icon-md') ?>
                    </div>
                    <h3 class="empty-title" style="font-size: 1rem;">
                        <?= $isRtl ? 'لا توجد مراجع إسناد مرتبطة بهذا المصدر حالياً.' : 'No source references linked to this data source yet.' ?>
                    </h3>
                    <p class="empty-desc" style="font-size: 0.85rem;">
                        <?= $isRtl 
                            ? 'سيتم ظهور المراجع المرتبطة تلقائياً عند قيام النظام أو المدقق بإسناد بيانات الحملات والخدمات إلى هذا المصدر.' 
                            : 'Linked references will appear automatically when campaigns or services are attributed to this source.' 
                        ?>
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<?php require_once dirname(__DIR__) . '/includes/layout-end.php'; ?>
