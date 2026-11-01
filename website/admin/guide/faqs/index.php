<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin Hajj Guide FAQ Management
 * Comprehensive listing, sorting, and publication status control for common questions.
 */

require_once dirname(__DIR__, 2) . '/bootstrap.php';

use HajjPlatform\Services\AdminGuideService;

$activeAdminPage = 'guide';
$siteTitle = $isRtl ? 'إدارة الأسئلة الشائعة | دليل الحج | لوحة تحكم حجك' : 'FAQ Management | Hajj Guide | Hajjk Admin';

$guideService = new AdminGuideService();

// Handle safe archive / soft delete action (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_action'] ?? '') === 'archive') {
    if (verify_csrf($_POST['_csrf_token'] ?? null)) {
        $archiveId = (int)($_POST['faq_id'] ?? 0);
        if ($archiveId > 0) {
            $adminUserId = (int)($user['id'] ?? 1);
            $guideService->archiveFaq($archiveId, $adminUserId);
            header('Location: ' . base_url('website/admin/guide/faqs/index.php?msg=archived'));
            exit;
        }
    }
}

$msg = trim((string)($_GET['msg'] ?? ''));

$repo = $guideService->getRepository();
$faqs = $repo->getFaqs(false);

require_once dirname(__DIR__, 2) . '/includes/layout-start.php';
?>

<div class="admin-content-container">
    <?php if ($msg === 'archived'): ?>
        <div class="admin-alert admin-alert-success" style="margin-bottom: 1.25rem; background: rgba(35, 101, 74, 0.1); border: 1px solid rgba(35, 101, 74, 0.25); color: var(--admin-emerald); padding: 0.85rem 1.25rem; border-radius: 10px; display: flex; align-items: center; gap: 0.5rem; font-size: 0.9rem;">
            <?= icon('check', 'icon-sm') ?>
            <span><?= $isRtl ? 'تم نقل السؤال إلى الأرشيف بنجاح.' : 'FAQ has been archived successfully.' ?></span>
        </div>
    <?php elseif ($msg === 'updated'): ?>
        <div class="admin-alert admin-alert-success" style="margin-bottom: 1.25rem; background: rgba(35, 101, 74, 0.1); border: 1px solid rgba(35, 101, 74, 0.25); color: var(--admin-emerald); padding: 0.85rem 1.25rem; border-radius: 10px; display: flex; align-items: center; gap: 0.5rem; font-size: 0.9rem;">
            <?= icon('check', 'icon-sm') ?>
            <span><?= $isRtl ? 'تم حفظ وتحديث السؤال بنجاح.' : 'FAQ updated successfully.' ?></span>
        </div>
    <?php elseif ($msg === 'created'): ?>
        <div class="admin-alert admin-alert-success" style="margin-bottom: 1.25rem; background: rgba(35, 101, 74, 0.1); border: 1px solid rgba(35, 101, 74, 0.25); color: var(--admin-emerald); padding: 0.85rem 1.25rem; border-radius: 10px; display: flex; align-items: center; gap: 0.5rem; font-size: 0.9rem;">
            <?= icon('check', 'icon-sm') ?>
            <span><?= $isRtl ? 'تم إنشاء ونشر السؤال بنجاح.' : 'FAQ created successfully.' ?></span>
        </div>
    <?php endif; ?>

    <!-- Header Bar: Breadcrumb + Action Navigation -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/admin/index.php') ?>"><?= $isRtl ? 'الرئيسية' : 'Dashboard' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <a href="<?= base_url('website/admin/guide/index.php') ?>"><?= $isRtl ? 'دليل الحج والمناسك' : 'Hajj Guide' ?></a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'الأسئلة الشائعة' : 'FAQs' ?></span>
            </nav>

            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('help-circle', 'icon-sm') ?>
                </div>
                <h1 class="admin-page-title"><?= $isRtl ? 'إدارة الأسئلة الشائعة وإيضاحات النسك' : 'Common Questions & Clarifications Management' ?></h1>
            </div>
            <p class="admin-page-desc">
                <?= $isRtl 
                    ? 'إدارة الأسئلة الشائعة والإيضاحات الفقهية والتنظيمية المعتمدة في دليل الحج العام.' 
                    : 'Manage official jurisprudential and regulatory FAQs displayed on the public Hajj Guide.' 
                ?>
            </p>
        </div>

        <div class="admin-header-actions" style="display: flex; gap: 0.5rem; align-items: center;">
            <a href="<?= base_url('website/guide/index.php#faq') ?>" target="_blank" rel="noopener noreferrer" class="admin-btn admin-btn-outline">
                <?= icon('external-link', 'icon-xs') ?>
                <span><?= $isRtl ? 'معاينة عامة' : 'Public Preview' ?></span>
            </a>
            <a href="<?= base_url('website/admin/guide/faqs/create.php') ?>" class="admin-btn admin-btn-emerald">
                <?= icon('plus', 'icon-xs') ?>
                <span><?= $isRtl ? 'إضافة سؤال جديد' : 'Add FAQ' ?></span>
            </a>
        </div>
    </header>

    <!-- FAQs Table Card -->
    <section class="admin-card" aria-label="<?= $isRtl ? 'جدول الأسئلة الشائعة' : 'FAQs Table' ?>">
        <div class="admin-card-header">
            <div class="card-title-wrap">
                <div class="card-title-icon">
                    <?= icon('help-circle', 'icon-sm') ?>
                </div>
                <h2 class="card-heading"><?= $isRtl ? 'قائمة الأسئلة الشائعة' : 'FAQ List' ?></h2>
            </div>
            <span class="status-pill status-submitted">
                <?= count($faqs) ?> <?= $isRtl ? 'سؤال' : 'questions' ?>
            </span>
        </div>

        <div class="admin-card-body" style="padding: 0;">
            <?php if (!empty($faqs)): ?>
                <div class="admin-table-container">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th style="min-width: 80px; text-align: center;"><?= $isRtl ? 'الترتيب' : 'Order' ?></th>
                                <th style="min-width: 280px;"><?= $isRtl ? 'السؤال' : 'Question' ?></th>
                                <th style="min-width: 320px;"><?= $isRtl ? 'الإجابة المعتمدة' : 'Answer' ?></th>
                                <th style="min-width: 120px; text-align: center;"><?= $isRtl ? 'حالة النشر' : 'Status' ?></th>
                                <th style="white-space: nowrap; min-width: 110px; text-align: center;"><?= $isRtl ? 'الإجراءات' : 'Actions' ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($faqs as $idx => $f): ?>
                                <?php
                                    $fId = $f['id'] ?? ($idx + 1);
                                    $statusKey = $f['publication_status'] ?? 'published';
                                    $statusCls = $statusKey === 'published' ? 'status-published' : ($statusKey === 'draft' ? 'status-draft' : 'status-archived');
                                    $statusLbl = $statusKey === 'published' ? ($isRtl ? 'منشور' : 'Published') : ($statusKey === 'draft' ? ($isRtl ? 'مسودة' : 'Draft') : ($isRtl ? 'مؤرشف' : 'Archived'));
                                    $q = $isRtl ? ($f['question_ar'] ?? '') : ($f['question_en'] ?? ($f['question_ar'] ?? ''));
                                    $a = $isRtl ? ($f['answer_ar'] ?? '') : ($f['answer_en'] ?? ($f['answer_ar'] ?? ''));
                                ?>
                                <tr>
                                    <td style="text-align: center;">
                                        <span style="font-weight: 700; font-size: 0.85rem; color: var(--admin-text-muted);">
                                            #<?= $f['sort_order'] ?? ($idx + 1) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="font-weight: 700; color: var(--admin-text-title); font-size: 0.95rem; line-height: 1.4;">
                                            <?= htmlspecialchars((string)$q) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <p style="margin: 0; font-size: 0.82rem; color: var(--admin-text-muted); line-height: 1.5; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                            <?= htmlspecialchars((string)$a) ?>
                                        </p>
                                    </td>
                                    <td style="text-align: center;">
                                        <span class="status-badge <?= $statusCls ?>" style="font-size: 0.75rem; padding: 0.25rem 0.6rem; border-radius: 6px;">
                                            <?= $statusLbl ?>
                                        </span>
                                    </td>
                                    <td style="white-space: nowrap; text-align: center;">
                                        <div style="display: inline-flex; gap: 0.5rem; justify-content: center; align-items: center;">
                                            <!-- Green Pencil: Edit FAQ -->
                                            <a href="<?= base_url('website/admin/guide/faqs/edit.php?id=' . (int)$fId) ?>" 
                                               class="admin-action-icon-btn admin-action-edit" 
                                               title="<?= $isRtl ? 'تحرير السؤال' : 'Edit FAQ' ?>" 
                                               aria-label="<?= $isRtl ? 'تحرير السؤال' : 'Edit FAQ' ?>">
                                                <?= icon('edit', 'icon-sm') ?>
                                            </a>

                                            <!-- Red Trash: Safe Archive / Soft Delete -->
                                            <button type="button" 
                                                    class="admin-action-icon-btn admin-action-trash" 
                                                    onclick="openArchiveModal(<?= (int)$fId ?>, '<?= htmlspecialchars(addslashes((string)$q), ENT_QUOTES, 'UTF-8') ?>')" 
                                                    title="<?= $isRtl ? 'حذف السؤال' : 'Delete FAQ' ?>" 
                                                    aria-label="<?= $isRtl ? 'حذف السؤال' : 'Delete FAQ' ?>">
                                                <?= icon('trash', 'icon-sm') ?>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="admin-empty-state">
                    <div class="empty-icon-wrap">
                        <?= icon('help-circle', 'icon-md') ?>
                    </div>
                    <h3 class="empty-title"><?= $isRtl ? 'لا توجد أسئلة شائعة مسجلة حالياً.' : 'No FAQs recorded yet.' ?></h3>
                    <p class="empty-desc"><?= $isRtl ? 'يمكنك إضافة أسئلة شائعة جديدة وتحديد ترتيبها وحالة نشرها.' : 'You can create new FAQs and control their display order and status.' ?></p>
                    <div style="margin-top: 1rem;">
                        <a href="<?= base_url('website/admin/guide/faqs/create.php') ?>" class="admin-btn admin-btn-emerald">
                            <?= icon('plus', 'icon-xs') ?>
                            <span><?= $isRtl ? 'إضافة سؤال جديد' : 'Add FAQ' ?></span>
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<!-- Safe Archive Confirmation Modal -->
<div id="archiveConfirmModal" class="admin-modal-backdrop" style="display: none;" role="dialog" aria-modal="true" aria-labelledby="archiveModalTitle">
    <div class="admin-modal-dialog">
        <div style="display: flex; align-items: center; gap: 0.85rem; margin-bottom: 1rem;">
            <div style="width: 44px; height: 44px; border-radius: 12px; background: rgba(220, 38, 38, 0.12); color: #DC2626; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <?= icon('trash', 'icon-md') ?>
            </div>
            <div>
                <h3 id="archiveModalTitle" style="margin: 0; font-size: 1.1rem; font-weight: 700; color: var(--admin-text-title);">
                    <?= $isRtl ? 'هل تريد حذف هذا السؤال؟' : 'Do you want to delete this question?' ?>
                </h3>
                <span id="archiveTargetTitle" style="font-size: 0.85rem; color: var(--admin-text-muted); font-weight: 600; display: block; margin-top: 0.2rem;"></span>
            </div>
        </div>
        <div style="margin-bottom: 1.5rem;">
            <p style="margin: 0; font-size: 0.9rem; color: var(--admin-text-body); line-height: 1.6;">
                <?= $isRtl 
                    ? 'سيتم نقل السؤال إلى حالة مؤرشف ولن يظهر في دليل الحج العام.' 
                    : 'The question will be moved to archived status and will no longer appear in the public Hajj guide.' 
                ?>
            </p>
        </div>
        <form method="POST" action="<?= base_url('website/admin/guide/faqs/index.php') ?>" id="archiveForm">
            <?= csrf_field() ?>
            <input type="hidden" name="_action" value="archive">
            <input type="hidden" name="faq_id" id="archiveFaqId" value="">
            <div style="display: flex; gap: 0.75rem; justify-content: flex-end; align-items: center;">
                <button type="button" class="admin-btn admin-btn-outline" onclick="closeArchiveModal()" style="min-width: 90px; justify-content: center;">
                    <?= $isRtl ? 'إلغاء' : 'Cancel' ?>
                </button>
                <button type="submit" class="admin-btn admin-btn-danger" style="min-width: 90px; justify-content: center; background: #DC2626; color: #FFFFFF; border: 1px solid #B91C1C;">
                    <?= $isRtl ? 'حذف' : 'Delete' ?>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openArchiveModal(id, title) {
    var idInput = document.getElementById('archiveFaqId');
    var titleElem = document.getElementById('archiveTargetTitle');
    var modal = document.getElementById('archiveConfirmModal');
    if (idInput) idInput.value = id;
    if (titleElem) titleElem.textContent = title ? '«' + title + '»' : '';
    if (modal) modal.style.display = 'flex';
}
function closeArchiveModal() {
    var modal = document.getElementById('archiveConfirmModal');
    if (modal) modal.style.display = 'none';
}
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeArchiveModal();
});
</script>

<?php require_once dirname(__DIR__, 2) . '/includes/layout-end.php'; ?>

