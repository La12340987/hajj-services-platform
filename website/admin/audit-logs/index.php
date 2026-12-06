<?php
declare(strict_types=1);

/**
 * Hajjk Platform — Read-Only Administrative Audit Logs Viewer
 * Strictly Admin-only, parameterized queries, escaped output, and recursive
 * redaction of sensitive metadata. Contains ZERO delete, edit, or truncate controls.
 */

require_once dirname(__DIR__) . '/bootstrap.php';

use HajjPlatform\Repositories\AdminAuditLogRepository;

$activeAdminPage = 'audit_logs';
$siteTitle = $isRtl ? 'سجل التدقيق الإداري | لوحة تحكم حجك' : 'Administrative Audit Logs | Hajjk Admin';

$search = trim((string)($_GET['search'] ?? ''));
$actionFilter = trim((string)($_GET['action'] ?? 'all'));
$entityFilter = trim((string)($_GET['entity_type'] ?? 'all'));
$actorFilter = trim((string)($_GET['actor_id'] ?? 'all'));
$dateFrom = trim((string)($_GET['date_from'] ?? ''));
$dateTo = trim((string)($_GET['date_to'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;

$filters = [
    'search'      => $search,
    'action'      => $actionFilter,
    'entity_type' => $entityFilter,
    'actor_id'    => $actorFilter,
    'date_from'   => $dateFrom,
    'date_to'     => $dateTo,
];

$auditRepo = new AdminAuditLogRepository();
$summary = $auditRepo->getSummaryCounts();
$actionsList = $auditRepo->getDistinctActions();
$entitiesList = $auditRepo->getDistinctEntityTypes();
$actorsList = $auditRepo->getActorsList();
$result = $auditRepo->paginate($filters, $page, $perPage);

$logs = $result['items'] ?? [];
$total = (int)($result['total'] ?? 0);
$totalPages = (int)($result['totalPages'] ?? 0);
$hasActiveFilters = (
    $search !== '' ||
    $actionFilter !== 'all' ||
    $entityFilter !== 'all' ||
    $actorFilter !== 'all' ||
    $dateFrom !== '' ||
    $dateTo !== ''
);

$buildAuditUrl = static function (int $pageNum) use ($filters): string {
    $params = ['page' => $pageNum];
    foreach ($filters as $k => $v) {
        if ($v !== '' && $v !== 'all') {
            $params[$k] = $v;
        }
    }
    return base_url('website/admin/audit-logs/index.php?' . http_build_query($params));
};

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/admin/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Dashboard' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'سجل التدقيق الإداري' : 'Audit Logs' ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('shield-check', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'سجل التدقيق الإداري والأمني' : 'Administrative & Security Audit Logs' ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl ? 'سجل للقراءة فقط للأحداث الإدارية والتشغيلية والأمنية المسجلة في المنصة مع تنقيح تلقائي للبيانات الحساسة.' : 'Read-only trail of administrative, operational, and security events with automatic redaction of sensitive metadata.' ?>
            </p>
        </div>
        <div class="admin-header-actions">
            <span class="status-pill status-published">
                <?= $isRtl ? 'للقراءة فقط (سجل محمي)' : 'Read-Only Immutable Trail' ?>
            </span>
        </div>
    </header>

    <!-- Summary KPI Cards -->
    <section class="admin-metrics-grid" aria-label="<?= $isRtl ? 'ملخص سجل التدقيق' : 'Audit Summary' ?>">
        <div class="admin-metric-card">
            <div class="metric-label"><?= $isRtl ? 'إجمالي الأحداث' : 'Total Events' ?></div>
            <div class="metric-value"><?= (int)$summary['total'] ?></div>
        </div>
        <div class="admin-metric-card">
            <div class="metric-label"><?= $isRtl ? 'أحداث اليوم' : 'Today' ?></div>
            <div class="metric-value" style="color: #059669;"><?= (int)$summary['today'] ?></div>
        </div>
        <div class="admin-metric-card">
            <div class="metric-label"><?= $isRtl ? 'آخر 7 أيام' : 'Last 7 Days' ?></div>
            <div class="metric-value"><?= (int)$summary['last_7_days'] ?></div>
        </div>
        <div class="admin-metric-card">
            <div class="metric-label"><?= $isRtl ? 'أنواع الإجراءات' : 'Distinct Actions' ?></div>
            <div class="metric-value"><?= (int)$summary['actions'] ?></div>
        </div>
        <div class="admin-metric-card">
            <div class="metric-label"><?= $isRtl ? 'المستخدمون المسجلون' : 'Distinct Actors' ?></div>
            <div class="metric-value"><?= (int)$summary['actors'] ?></div>
        </div>
    </section>

    <!-- Shared Admin Filter Bar -->
    <section class="admin-filter-card">
        <form method="GET" action="<?= base_url('website/admin/audit-logs/index.php') ?>" class="admin-filter-form">
            <div class="admin-filter-row">
                <div class="admin-filter-field admin-filter-search">
                    <label for="audit-search" class="admin-filter-label"><?= $isRtl ? 'بحث' : 'Search' ?></label>
                    <input type="search" id="audit-search" name="search" class="admin-filter-input" value="<?= e($search) ?>" placeholder="<?= $isRtl ? 'الإجراء، الكيان، رقم السجل، الفاعل، أو IP...' : 'Action, entity, ID, actor, or IP...' ?>">
                </div>

                <div class="admin-filter-field">
                    <label for="audit-action" class="admin-filter-label"><?= $isRtl ? 'نوع الإجراء' : 'Action' ?></label>
                    <select id="audit-action" name="action" class="admin-filter-select">
                        <option value="all"><?= $isRtl ? 'جميع الإجراءات' : 'All Actions' ?></option>
                        <?php foreach ($actionsList as $act): ?>
                            <option value="<?= e($act) ?>" <?= $actionFilter === $act ? 'selected' : '' ?>><?= e($act) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="admin-filter-field">
                    <label for="audit-entity" class="admin-filter-label"><?= $isRtl ? 'الكيان المتأثر' : 'Entity' ?></label>
                    <select id="audit-entity" name="entity_type" class="admin-filter-select">
                        <option value="all"><?= $isRtl ? 'جميع الكيانات' : 'All Entities' ?></option>
                        <?php foreach ($entitiesList as $ent): ?>
                            <option value="<?= e($ent) ?>" <?= $entityFilter === $ent ? 'selected' : '' ?>><?= e($ent) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="admin-filter-field">
                    <label for="audit-actor" class="admin-filter-label"><?= $isRtl ? 'المنفّذ' : 'Actor' ?></label>
                    <select id="audit-actor" name="actor_id" class="admin-filter-select">
                        <option value="all"><?= $isRtl ? 'الكل' : 'All Actors' ?></option>
                        <option value="system" <?= $actorFilter === 'system' ? 'selected' : '' ?>><?= $isRtl ? 'النظام / غير مسجل' : 'System / Unauthenticated' ?></option>
                        <?php foreach ($actorsList as $ac): ?>
                            <option value="<?= (int)$ac['id'] ?>" <?= $actorFilter === (string)$ac['id'] ? 'selected' : '' ?>>
                                <?= e($ac['full_name']) ?> (<?= e($ac['role_code'] ?? '-') ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="admin-filter-field">
                    <label for="audit-from" class="admin-filter-label"><?= $isRtl ? 'من تاريخ' : 'From Date' ?></label>
                    <input type="date" id="audit-from" name="date_from" class="admin-filter-input" value="<?= e($dateFrom) ?>">
                </div>

                <div class="admin-filter-field">
                    <label for="audit-to" class="admin-filter-label"><?= $isRtl ? 'إلى تاريخ' : 'To Date' ?></label>
                    <input type="date" id="audit-to" name="date_to" class="admin-filter-input" value="<?= e($dateTo) ?>">
                </div>

                <div class="admin-filter-actions">
                    <button type="submit" class="admin-btn admin-btn-emerald"><?= $isRtl ? 'تصفية' : 'Filter' ?></button>
                    <?php if ($hasActiveFilters): ?>
                        <a href="<?= base_url('website/admin/audit-logs/index.php') ?>" class="admin-btn admin-btn-outline"><?= $isRtl ? 'إعادة ضبط' : 'Reset' ?></a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </section>

    <!-- Audit Events Table -->
    <section class="admin-card">
        <div class="admin-card-header" style="justify-content: space-between;">
            <h2 class="card-heading"><?= $isRtl ? 'سجل الأحداث' : 'Audit Trail Events' ?></h2>
            <span class="status-pill status-submitted"><?= $total ?> <?= $isRtl ? 'حدث' : 'Events' ?></span>
        </div>

        <div class="admin-card-body" style="padding: 0;">
            <?php if (empty($logs)): ?>
                <div style="padding: 2.5rem; text-align: center; color: var(--admin-text-muted);">
                    <?= $isRtl ? 'لا توجد أحداث تدقيق مطابقة لمعايير التصفية.' : 'No audit events match the selected filters.' ?>
                </div>
            <?php else: ?>
                <div class="admin-table-container">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th><?= $isRtl ? 'التاريخ والوقت' : 'Timestamp' ?></th>
                                <th><?= $isRtl ? 'الإجراء' : 'Action' ?></th>
                                <th><?= $isRtl ? 'المنفّذ' : 'Actor' ?></th>
                                <th><?= $isRtl ? 'الكيان المتأثر' : 'Entity' ?></th>
                                <th><?= $isRtl ? 'التفاصيل المنقحة' : 'Sanitized Metadata' ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $row): ?>
                                <?php
                                    $oldMeta = $row['sanitized_old_values'] ?? null;
                                    $newMeta = $row['sanitized_new_values'] ?? null;
                                    $hasMeta = ($oldMeta !== null || $newMeta !== null);
                                ?>
                                <tr>
                                    <td style="font-variant-numeric: tabular-nums; color: var(--admin-text-muted);"><?= (int)$row['id'] ?></td>
                                    <td style="white-space: nowrap; font-size: 0.82rem; font-variant-numeric: tabular-nums;">
                                        <?= e((string)($row['created_at'] ?? '-')) ?>
                                        <?php if (!empty($row['ip_address'])): ?>
                                            <div style="font-size: 0.74rem; color: var(--admin-text-muted);"><?= e((string)$row['ip_address']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><code style="font-size: 0.8rem;"><?= e((string)$row['action']) ?></code></td>
                                    <td>
                                        <?php if (!empty($row['actor_name'])): ?>
                                            <div style="font-weight: 700; font-size: 0.86rem;"><?= e((string)$row['actor_name']) ?></div>
                                            <div style="font-size: 0.75rem; color: var(--admin-text-muted);"><?= e((string)($row['actor_role'] ?? '')) ?></div>
                                        <?php else: ?>
                                            <span style="font-size: 0.82rem; color: var(--admin-text-muted);"><?= $isRtl ? 'النظام' : 'System' ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-size: 0.84rem;">
                                        <code><?= e((string)$row['entity_type']) ?></code>
                                        <span style="color: var(--admin-text-muted);">#<?= (int)$row['entity_id'] ?></span>
                                    </td>
                                    <td style="max-width: 340px;">
                                        <?php if ($hasMeta): ?>
                                            <details>
                                                <summary style="cursor: pointer; font-size: 0.8rem; font-weight: 700; color: var(--admin-emerald);">
                                                    <?= $isRtl ? 'عرض التفاصيل المنقحة' : 'Inspect Sanitized Details' ?>
                                                </summary>
                                                <div style="margin-top: 0.45rem; font-size: 0.75rem; direction: ltr; text-align: left;">
                                                    <?php if ($oldMeta !== null): ?>
                                                        <div style="margin-bottom: 0.35rem;">
                                                            <strong>old:</strong>
                                                            <pre style="margin: 0.2rem 0; padding: 0.45rem; background: var(--admin-bg-muted); border-radius: 6px; overflow-x: auto; max-height: 150px;"><?= e(json_encode($oldMeta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '') ?></pre>
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if ($newMeta !== null): ?>
                                                        <div>
                                                            <strong>new:</strong>
                                                            <pre style="margin: 0.2rem 0; padding: 0.45rem; background: var(--admin-bg-muted); border-radius: 6px; overflow-x: auto; max-height: 150px;"><?= e(json_encode($newMeta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '') ?></pre>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </details>
                                        <?php else: ?>
                                            <span style="font-size: 0.8rem; color: var(--admin-text-muted);">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($totalPages > 1): ?>
                    <div style="display: flex; justify-content: center; gap: 0.4rem; padding: 1.25rem; flex-wrap: wrap;">
                        <?php
                            $startPage = max(1, $page - 3);
                            $endPage = min($totalPages, $page + 3);
                            for ($p = $startPage; $p <= $endPage; $p++):
                        ?>
                            <a href="<?= e($buildAuditUrl($p)) ?>" class="admin-btn admin-btn-xs <?= $p === $page ? 'admin-btn-emerald' : 'admin-btn-outline' ?>">
                                <?= $p ?>
                            </a>
                        <?php endfor; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>
</div>

<?php require_once dirname(__DIR__) . '/includes/layout-end.php'; ?>
