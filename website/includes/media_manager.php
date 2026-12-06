<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Unified Media Manager Component
 *
 * Provides a production-grade, accessible, and responsive interface for:
 * - Campaign Main Cover Image (upload, replace, metadata, preview, single primary enforcement)
 * - Campaign Photo Gallery & Sub-Logistics Galleries (multi-upload, preview grid, reorder, primary toggle, delete, replace, metadata)
 * - Public Lightbox Viewer
 */

require_once __DIR__ . '/icons.php';

use HajjPlatform\Lang\I18n;

function renderMediaManager(
    string $entityType,
    int $entityId,
    int $campaignId,
    string $mediaRole,
    array $items,
    bool $canEdit,
    string $actionUrl,
    string $returnUrl,
    string $title,
    string $description = '',
    bool $isCover = false
): string {
    $locale = I18n::getLocale();
    $isRtl = I18n::isRtl();
    $managerId = 'mm_' . preg_replace('/[^a-zA-Z0-9_]/', '_', "{$entityType}_{$entityId}_{$mediaRole}");

    ob_start();
    ?>
    <section class="admin-card media-manager-container" id="<?= $managerId ?>" style="padding: 1.5rem; border-radius: 12px; margin-bottom: 2rem; background: var(--admin-bg-surface, #ffffff); border: 1px solid var(--admin-border-subtle, #e2e8f0);">
        <!-- Header -->
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 0.75rem;">
            <div>
                <h3 style="font-size: 1.1rem; font-weight: 800; color: var(--admin-text-title, #1e293b); margin: 0 0 0.35rem; display: flex; align-items: center; gap: 0.5rem;">
                    <?= icon('image', 'icon-sm') ?>
                    <span><?= htmlspecialchars($title) ?></span>
                    <?php if ($isCover): ?>
                        <span class="admin-badge" style="background: rgba(180, 142, 63, 0.15); color: #8a6822; font-size: 0.75rem; font-weight: 700; padding: 0.15rem 0.55rem; border-radius: 4px;">
                            <?= $isRtl ? 'إلزامي للاعتماد' : 'Required for Approval' ?>
                        </span>
                    <?php else: ?>
                        <span class="admin-badge" style="background: var(--admin-bg-badge, #f1f5f9); color: var(--admin-text-muted, #64748b); font-size: 0.75rem; font-weight: 700; padding: 0.15rem 0.55rem; border-radius: 4px;">
                            <?= count($items) ?> <?= $isRtl ? 'صور' : 'images' ?>
                        </span>
                    <?php endif; ?>
                </h3>
                <?php if (!empty($description)): ?>
                    <p style="margin: 0; color: var(--admin-text-muted, #64748b); font-size: 0.85rem; line-height: 1.5;">
                        <?= htmlspecialchars($description) ?>
                    </p>
                <?php endif; ?>
            </div>

            <?php if ($canEdit && !$isCover): ?>
                <button type="button" class="admin-btn admin-btn-sm admin-btn-outline" onclick="document.getElementById('<?= $managerId ?>_upload_form').scrollIntoView({behavior: 'smooth'})">
                    <?= icon('plus', 'icon-xs') ?>
                    <span><?= $isRtl ? 'إضافة صورة جديدة' : 'Add New Image' ?></span>
                </button>
            <?php endif; ?>
        </div>

        <?php if ($isCover): ?>
            <!-- COVER IMAGE VIEW -->
            <?php if (!empty($items)): ?>
                <?php $cover = $items[0]; ?>
                <div class="cover-image-preview-card" style="border: 1px solid var(--admin-border-subtle, #e2e8f0); border-radius: 10px; overflow: hidden; background: var(--admin-bg-alt, #f8fafc);">
                    <div style="position: relative; max-height: 360px; overflow: hidden; background: #000; text-align: center;">
                        <img src="<?= asset_url($cover['file_path']) ?>" alt="<?= htmlspecialchars($cover['alt_ar'] ?? $cover['alt_en'] ?? $title) ?>" style="width: 100%; height: 320px; object-fit: cover; display: block; cursor: pointer;" onclick="openMediaLightbox('<?= asset_url($cover['file_path']) ?>', '<?= htmlspecialchars(addslashes($cover['alt_ar'] ?? $cover['alt_en'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($cover['caption_ar'] ?? $cover['caption_en'] ?? '')) ?>')">
                        <span style="position: absolute; top: 12px; inset-inline-start: 12px; background: rgba(24, 71, 52, 0.9); color: #fff; padding: 0.25rem 0.75rem; border-radius: 6px; font-size: 0.8rem; font-weight: 700; display: flex; align-items: center; gap: 0.35rem; backdrop-filter: blur(4px);">
                            <?= icon('check', 'icon-xs') ?> <?= $isRtl ? 'صورة الغلاف المعتمدة' : 'Primary Cover Image' ?>
                        </span>
                    </div>

                    <div style="padding: 1rem 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                        <div style="font-size: 0.85rem; color: var(--admin-text-muted, #64748b);">
                            <strong><?= htmlspecialchars($cover['original_name']) ?></strong>
                            <span style="margin: 0 0.5rem;">•</span>
                            <span><?= !empty($cover['width']) && !empty($cover['height']) ? "{$cover['width']} × {$cover['height']} px" : '' ?></span>
                            <span style="margin: 0 0.5rem;">•</span>
                            <span><?= number_format(((int)($cover['file_size'] ?? 0)) / 1024, 1) ?> KB</span>
                            <?php if (!empty($cover['alt_ar'])): ?>
                                <div style="margin-top: 0.35rem; color: var(--admin-text-main, #334155);">
                                    <span style="font-weight: 600;"><?= $isRtl ? 'النص البديل:' : 'Alt Text:' ?></span> <?= htmlspecialchars($cover['alt_ar']) ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <?php if ($canEdit): ?>
                            <div style="display: flex; gap: 0.5rem; align-items: center;">
                                <!-- Edit Metadata -->
                                <button type="button" class="admin-btn admin-btn-xs admin-btn-outline" onclick="openMediaMetaModal(<?= (int)$cover['entity_media_id'] ?>, '<?= htmlspecialchars(addslashes($cover['alt_ar'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($cover['alt_en'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($cover['caption_ar'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($cover['caption_en'] ?? '')) ?>')">
                                    <?= icon('edit', 'icon-xs') ?>
                                    <span><?= $isRtl ? 'تعديل الوصف' : 'Edit Info' ?></span>
                                </button>

                                <!-- Replace Form -->
                                <button type="button" class="admin-btn admin-btn-xs admin-btn-secondary" onclick="openMediaReplaceModal(<?= (int)$cover['entity_media_id'] ?>)">
                                    <?= icon('refresh', 'icon-xs') ?>
                                    <span><?= $isRtl ? 'استبدال الصورة' : 'Replace' ?></span>
                                </button>

                                <!-- Delete Form -->
                                <form method="POST" action="<?= $actionUrl ?>" onsubmit="return confirm('<?= $isRtl ? 'تحذير: صورة الغلاف مطلوبة لاعتماد الحملة. هل أنت متأكد من الحذف؟' : 'Warning: A cover image is required for campaign approval. Are you sure you want to delete it?' ?>');" style="display: inline;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="campaign_id" value="<?= $campaignId ?>">
                                    <input type="hidden" name="entity_media_id" value="<?= (int)$cover['entity_media_id'] ?>">
                                    <input type="hidden" name="return_url" value="<?= htmlspecialchars($returnUrl) ?>">
                                    <button type="submit" class="admin-btn admin-btn-xs" style="background: rgba(220, 38, 38, 0.1); color: #dc2626; border: 1px solid rgba(220, 38, 38, 0.25);">
                                        <?= icon('trash', 'icon-xs') ?>
                                        <span><?= $isRtl ? 'حذف' : 'Delete' ?></span>
                                    </button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php else: ?>
                <!-- No Cover Image uploaded yet -->
                <div style="background: rgba(180, 142, 63, 0.05); border: 2px dashed rgba(180, 142, 63, 0.35); border-radius: 12px; padding: 2.5rem 1.5rem; text-align: center;">
                    <div style="font-size: 2.5rem; margin-bottom: 0.75rem; color: #8a6822;">
                        <?= icon('image', 'icon-lg') ?>
                    </div>
                    <h4 style="font-size: 1.05rem; font-weight: 700; color: var(--admin-text-title, #1e293b); margin: 0 0 0.5rem;">
                        <?= $isRtl ? 'لم يتم رفع صورة غلاف رئيسية للحملة' : 'No primary cover image has been uploaded yet' ?>
                    </h4>
                    <p style="color: var(--admin-text-muted, #64748b); font-size: 0.88rem; max-width: 500px; margin: 0 auto 1.5rem;">
                        <?= $isRtl 
                            ? 'صورة الغلاف هي الواجهة البصرية الأساسية لبطاقة الحملة في دليل الحج وصفحة التفاصيل، وتعتبر متطلبًا إلزاميًا لإرسال الحملة للاعتماد.' 
                            : 'The cover image is the primary visual banner for the campaign card and details page, and is strictly required for approval.' ?>
                    </p>

                    <?php if ($canEdit): ?>
                        <form method="POST" action="<?= $actionUrl ?>" enctype="multipart/form-data" style="max-width: 460px; margin: 0 auto; text-align: start;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="upload">
                            <input type="hidden" name="campaign_id" value="<?= $campaignId ?>">
                            <input type="hidden" name="entity_type" value="<?= htmlspecialchars($entityType) ?>">
                            <input type="hidden" name="entity_id" value="<?= $entityId ?>">
                            <input type="hidden" name="media_role" value="cover">
                            <input type="hidden" name="is_primary" value="1">
                            <input type="hidden" name="return_url" value="<?= htmlspecialchars($returnUrl) ?>">

                            <div style="margin-bottom: 1rem;">
                                <label style="display: block; font-size: 0.85rem; font-weight: 700; margin-bottom: 0.35rem; color: var(--admin-text-main, #334155);">
                                    <?= $isRtl ? 'اختر ملف الصورة (JPG, PNG, WEBP - حد أقصى 5 ميجابايت)' : 'Select image file (JPG, PNG, WEBP - max 5MB)' ?>
                                </label>
                                <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required class="admin-form-input" style="width: 100%; padding: 0.5rem;">
                            </div>

                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; margin-bottom: 1rem;">
                                <div>
                                    <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.25rem;">
                                        <?= $isRtl ? 'النص البديل (عربي)' : 'Alt Text (Arabic)' ?>
                                    </label>
                                    <input type="text" name="alt_ar" class="admin-form-input" placeholder="<?= $isRtl ? 'وصف مختصر للصورة' : 'Brief description' ?>" style="width: 100%;">
                                </div>
                                <div>
                                    <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 0.25rem;">
                                        <?= $isRtl ? 'النص البديل (إنجليزي)' : 'Alt Text (English)' ?>
                                    </label>
                                    <input type="text" name="alt_en" class="admin-form-input" placeholder="Brief description in English" style="width: 100%;">
                                </div>
                            </div>

                            <button type="submit" class="admin-btn admin-btn-primary" style="width: 100%; height: 42px; font-weight: 700;">
                                <?= icon('upload', 'icon-xs') ?>
                                <span><?= $isRtl ? 'رفع صورة الغلاف' : 'Upload Cover Image' ?></span>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <!-- GALLERY / SECTION MEDIA VIEW -->
            <?php if (!empty($items)): ?>
                <div class="media-gallery-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
                    <?php foreach ($items as $idx => $m): ?>
                        <div class="media-card-item" style="border: 1px solid var(--admin-border-subtle, #e2e8f0); border-radius: 8px; overflow: hidden; background: var(--admin-bg-surface, #fff); box-shadow: 0 1px 3px rgba(0,0,0,0.05); display: flex; flex-direction: column;">
                            <div style="position: relative; height: 140px; background: #0f172a; overflow: hidden;">
                                <img src="<?= asset_url($m['file_path']) ?>" alt="<?= htmlspecialchars($m['alt_ar'] ?? $m['alt_en'] ?? '') ?>" style="width: 100%; height: 100%; object-fit: cover; cursor: pointer;" onclick="openMediaLightbox('<?= asset_url($m['file_path']) ?>', '<?= htmlspecialchars(addslashes($m['alt_ar'] ?? $m['alt_en'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($m['caption_ar'] ?? $m['caption_en'] ?? '')) ?>')">
                                
                                <!-- Badges -->
                                <div style="position: absolute; top: 8px; inset-inline-start: 8px; display: flex; gap: 0.35rem; flex-wrap: wrap;">
                                    <?php if (!empty($m['is_primary'])): ?>
                                        <span class="admin-badge" style="background: #184734; color: #fff; font-size: 0.7rem; font-weight: 700; padding: 0.15rem 0.45rem; border-radius: 4px;">
                                            <?= $isRtl ? 'رئيسية' : 'Primary' ?>
                                        </span>
                                    <?php endif; ?>
                                    <span class="admin-badge" style="background: rgba(0,0,0,0.6); color: #fff; font-size: 0.7rem; font-weight: 600; padding: 0.15rem 0.4rem; border-radius: 4px;">
                                        #<?= $idx + 1 ?>
                                    </span>
                                </div>
                            </div>

                            <div style="padding: 0.75rem; font-size: 0.8rem; color: var(--admin-text-muted, #64748b); flex: 1; display: flex; flex-direction: column; justify-content: space-between;">
                                <div>
                                    <div style="font-weight: 600; color: var(--admin-text-main, #334155); margin-bottom: 0.25rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?= htmlspecialchars($m['original_name']) ?>">
                                        <?= htmlspecialchars($m['original_name']) ?>
                                    </div>
                                    <?php if (!empty($m['alt_ar'])): ?>
                                        <div style="font-size: 0.75rem; color: var(--admin-text-muted, #64748b); margin-bottom: 0.5rem; line-height: 1.3;">
                                            <?= htmlspecialchars($m['alt_ar']) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <?php if ($canEdit): ?>
                                    <div style="display: flex; gap: 0.25rem; align-items: center; justify-content: space-between; border-top: 1px solid var(--admin-border-subtle, #e2e8f0); padding-top: 0.5rem; margin-top: 0.5rem;">
                                        <!-- Primary Toggle -->
                                        <?php if (empty($m['is_primary'])): ?>
                                            <form method="POST" action="<?= $actionUrl ?>" style="margin: 0;">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="set_primary">
                                                <input type="hidden" name="campaign_id" value="<?= $campaignId ?>">
                                                <input type="hidden" name="entity_media_id" value="<?= (int)$m['entity_media_id'] ?>">
                                                <input type="hidden" name="return_url" value="<?= htmlspecialchars($returnUrl) ?>">
                                                <button type="submit" class="admin-icon-btn" title="<?= $isRtl ? 'تعيين كصورة رئيسية' : 'Set as primary' ?>" style="font-size: 0.75rem; color: #184734;">
                                                    <?= icon('star', 'icon-xs') ?>
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <!-- Edit Metadata -->
                                        <button type="button" class="admin-icon-btn" title="<?= $isRtl ? 'تعديل البيانات' : 'Edit info' ?>" onclick="openMediaMetaModal(<?= (int)$m['entity_media_id'] ?>, '<?= htmlspecialchars(addslashes($m['alt_ar'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($m['alt_en'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($m['caption_ar'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($m['caption_en'] ?? '')) ?>')">
                                            <?= icon('edit', 'icon-xs') ?>
                                        </button>

                                        <!-- Replace -->
                                        <button type="button" class="admin-icon-btn" title="<?= $isRtl ? 'استبدال الملف' : 'Replace file' ?>" onclick="openMediaReplaceModal(<?= (int)$m['entity_media_id'] ?>)">
                                            <?= icon('refresh', 'icon-xs') ?>
                                        </button>

                                        <!-- Delete -->
                                        <form method="POST" action="<?= $actionUrl ?>" onsubmit="return confirm('<?= $isRtl ? 'هل أنت متأكد من حذف هذه الصورة؟' : 'Are you sure you want to delete this photo?' ?>');" style="margin: 0;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="campaign_id" value="<?= $campaignId ?>">
                                            <input type="hidden" name="entity_media_id" value="<?= (int)$m['entity_media_id'] ?>">
                                            <input type="hidden" name="return_url" value="<?= htmlspecialchars($returnUrl) ?>">
                                            <button type="submit" class="admin-icon-btn" title="<?= $isRtl ? 'حذف' : 'Delete' ?>" style="color: #dc2626;">
                                                <?= icon('trash', 'icon-xs') ?>
                                            </button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div style="background: var(--admin-bg-alt, #f8fafc); border: 1px dashed var(--admin-border-subtle, #cbd5e1); border-radius: 8px; padding: 2rem 1rem; text-align: center; margin-bottom: 1.5rem;">
                    <p style="color: var(--admin-text-muted, #64748b); font-size: 0.9rem; margin: 0;">
                        <?= $isRtl ? 'لا توجد صور مرفوعة في هذا القسم حتى الآن.' : 'No images have been uploaded in this section yet.' ?>
                    </p>
                </div>
            <?php endif; ?>

            <!-- UPLOAD FORM -->
            <?php if ($canEdit): ?>
                <div id="<?= $managerId ?>_upload_form" style="background: var(--admin-bg-surface-elevated, #f8fafc); border: 1px solid var(--admin-border-subtle, #e2e8f0); border-radius: 8px; padding: 1.25rem;">
                    <h4 style="font-size: 0.95rem; font-weight: 700; color: var(--admin-text-title, #1e293b); margin: 0 0 1rem; display: flex; align-items: center; gap: 0.4rem;">
                        <?= icon('upload', 'icon-xs') ?>
                        <span><?= $isRtl ? 'رفع صورة جديدة' : 'Upload New Image' ?></span>
                    </h4>

                    <form method="POST" action="<?= $actionUrl ?>" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="upload">
                        <input type="hidden" name="campaign_id" value="<?= $campaignId ?>">
                        <input type="hidden" name="entity_type" value="<?= htmlspecialchars($entityType) ?>">
                        <input type="hidden" name="entity_id" value="<?= $entityId ?>">
                        <input type="hidden" name="media_role" value="<?= htmlspecialchars($mediaRole) ?>">
                        <input type="hidden" name="return_url" value="<?= htmlspecialchars($returnUrl) ?>">

                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
                            <div>
                                <label style="display: block; font-size: 0.8rem; font-weight: 700; margin-bottom: 0.35rem;">
                                    <?= $isRtl ? 'الملف (JPG, PNG, WEBP - حد 5MB)' : 'File (JPG, PNG, WEBP - max 5MB)' ?>
                                </label>
                                <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required class="admin-form-input" style="width: 100%;">
                            </div>
                            <div>
                                <label style="display: block; font-size: 0.8rem; font-weight: 700; margin-bottom: 0.35rem;">
                                    <?= $isRtl ? 'النص البديل (عربي)' : 'Alt Text (Arabic)' ?>
                                </label>
                                <input type="text" name="alt_ar" class="admin-form-input" placeholder="<?= $isRtl ? 'وصف موجز للمحتوى' : 'Brief content description' ?>" style="width: 100%;">
                            </div>
                            <div>
                                <label style="display: block; font-size: 0.8rem; font-weight: 700; margin-bottom: 0.35rem;">
                                    <?= $isRtl ? 'النص البديل (إنجليزي)' : 'Alt Text (English)' ?>
                                </label>
                                <input type="text" name="alt_en" class="admin-form-input" placeholder="Brief description in English" style="width: 100%;">
                            </div>
                        </div>

                        <div style="display: flex; justify-content: flex-end;">
                            <button type="submit" class="admin-btn admin-btn-sm admin-btn-primary">
                                <?= icon('plus', 'icon-xs') ?>
                                <span><?= $isRtl ? 'رفع الصورة' : 'Upload Image' ?></span>
                            </button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </section>

    <!-- Unified Modals & Scripts (rendered once globally or idempotently) -->
    <?php if (!defined('HAJJK_MEDIA_MODALS_RENDERED')): ?>
        <?php define('HAJJK_MEDIA_MODALS_RENDERED', true); ?>

        <!-- 1. LIGHTBOX MODAL -->
        <div id="mediaLightboxModal" style="display: none; position: fixed; inset: 0; z-index: 99999; background: rgba(0,0,0,0.88); backdrop-filter: blur(6px); align-items: center; justify-content: center; padding: 1.5rem;" onclick="closeMediaLightbox()">
            <div style="position: relative; max-width: 90vw; max-height: 90vh; text-align: center;" onclick="event.stopPropagation()">
                <button type="button" onclick="closeMediaLightbox()" style="position: absolute; top: -45px; inset-inline-end: 0; background: none; border: none; color: #fff; font-size: 2rem; cursor: pointer; line-height: 1;" title="<?= $isRtl ? 'إغلاق' : 'Close' ?>">&times;</button>
                <img id="mediaLightboxImg" src="" alt="" style="max-width: 100%; max-height: 78vh; object-fit: contain; border-radius: 8px; box-shadow: 0 10px 30px rgba(0,0,0,0.5);">
                <div id="mediaLightboxCaption" style="color: #f1f5f9; font-size: 0.95rem; margin-top: 0.75rem; font-weight: 600;"></div>
            </div>
        </div>

        <!-- 2. EDIT METADATA MODAL -->
        <div id="mediaMetaModal" style="display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(0,0,0,0.6); backdrop-filter: blur(4px); align-items: center; justify-content: center; padding: 1rem;">
            <div style="background: var(--admin-bg-surface, #fff); border-radius: 12px; width: 100%; max-width: 500px; padding: 1.75rem; box-shadow: 0 15px 35px rgba(0,0,0,0.2);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
                    <h4 style="margin: 0; font-size: 1.1rem; font-weight: 700;"><?= $isRtl ? 'تعديل بيانات الصورة والنص البديل' : 'Edit Media Metadata' ?></h4>
                    <button type="button" onclick="closeMediaMetaModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--admin-text-muted);">&times;</button>
                </div>

                <form method="POST" action="<?= $actionUrl ?>" id="mediaMetaForm">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_metadata">
                    <input type="hidden" name="campaign_id" value="<?= $campaignId ?>">
                    <input type="hidden" name="entity_media_id" id="meta_entity_media_id" value="0">
                    <input type="hidden" name="return_url" value="<?= htmlspecialchars($returnUrl) ?>">

                    <div style="margin-bottom: 1rem;">
                        <label style="display: block; font-size: 0.85rem; font-weight: 700; margin-bottom: 0.35rem;"><?= $isRtl ? 'النص البديل (عربي)' : 'Alt Text (Arabic)' ?></label>
                        <input type="text" name="alt_ar" id="meta_alt_ar" class="admin-form-input" style="width: 100%;">
                    </div>
                    <div style="margin-bottom: 1rem;">
                        <label style="display: block; font-size: 0.85rem; font-weight: 700; margin-bottom: 0.35rem;"><?= $isRtl ? 'النص البديل (إنجليزي)' : 'Alt Text (English)' ?></label>
                        <input type="text" name="alt_en" id="meta_alt_en" class="admin-form-input" style="width: 100%;">
                    </div>
                    <div style="margin-bottom: 1rem;">
                        <label style="display: block; font-size: 0.85rem; font-weight: 700; margin-bottom: 0.35rem;"><?= $isRtl ? 'التعليق التوضيحي (عربي)' : 'Caption (Arabic)' ?></label>
                        <textarea name="caption_ar" id="meta_caption_ar" class="admin-form-textarea" rows="2" style="width: 100%;"></textarea>
                    </div>
                    <div style="margin-bottom: 1.5rem;">
                        <label style="display: block; font-size: 0.85rem; font-weight: 700; margin-bottom: 0.35rem;"><?= $isRtl ? 'التعليق التوضيحي (إنجليزي)' : 'Caption (English)' ?></label>
                        <textarea name="caption_en" id="meta_caption_en" class="admin-form-textarea" rows="2" style="width: 100%;"></textarea>
                    </div>

                    <div style="display: flex; justify-content: flex-end; gap: 0.75rem;">
                        <button type="button" class="admin-btn admin-btn-sm admin-btn-outline" onclick="closeMediaMetaModal()"><?= $isRtl ? 'إلغاء' : 'Cancel' ?></button>
                        <button type="submit" class="admin-btn admin-btn-sm admin-btn-primary"><?= $isRtl ? 'حفظ التعديلات' : 'Save Changes' ?></button>
                    </div>
                </form>
            </div>
        </div>

        <!-- 3. REPLACE MEDIA MODAL -->
        <div id="mediaReplaceModal" style="display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(0,0,0,0.6); backdrop-filter: blur(4px); align-items: center; justify-content: center; padding: 1rem;">
            <div style="background: var(--admin-bg-surface, #fff); border-radius: 12px; width: 100%; max-width: 480px; padding: 1.75rem; box-shadow: 0 15px 35px rgba(0,0,0,0.2);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
                    <h4 style="margin: 0; font-size: 1.1rem; font-weight: 700;"><?= $isRtl ? 'استبدال الصورة الحالية' : 'Replace Image' ?></h4>
                    <button type="button" onclick="closeMediaReplaceModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--admin-text-muted);">&times;</button>
                </div>

                <form method="POST" action="<?= $actionUrl ?>" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="replace">
                    <input type="hidden" name="campaign_id" value="<?= $campaignId ?>">
                    <input type="hidden" name="entity_media_id" id="replace_entity_media_id" value="0">
                    <input type="hidden" name="return_url" value="<?= htmlspecialchars($returnUrl) ?>">

                    <p style="font-size: 0.88rem; color: var(--admin-text-muted, #64748b); margin: 0 0 1rem;">
                        <?= $isRtl ? 'حدد ملف الصورة الجديد. سيتم استبدال الصورة القديمة وحذف ملفاتها وتوليد المقاسات المحسّنة آلياً.' : 'Select a new image. The old image will be securely replaced and responsive variants regenerated.' ?>
                    </p>

                    <div style="margin-bottom: 1.5rem;">
                        <label style="display: block; font-size: 0.85rem; font-weight: 700; margin-bottom: 0.35rem;">
                            <?= $isRtl ? 'الملف الجديد (JPG, PNG, WEBP - حد 5MB)' : 'New File (JPG, PNG, WEBP - max 5MB)' ?>
                        </label>
                        <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required class="admin-form-input" style="width: 100%;">
                    </div>

                    <div style="display: flex; justify-content: flex-end; gap: 0.75rem;">
                        <button type="button" class="admin-btn admin-btn-sm admin-btn-outline" onclick="closeMediaReplaceModal()"><?= $isRtl ? 'إلغاء' : 'Cancel' ?></button>
                        <button type="submit" class="admin-btn admin-btn-sm admin-btn-primary"><?= $isRtl ? 'تأكيد الاستبدال' : 'Confirm Replacement' ?></button>
                    </div>
                </form>
            </div>
        </div>

        <script>
            function openMediaLightbox(url, alt, caption) {
                var modal = document.getElementById('mediaLightboxModal');
                var img = document.getElementById('mediaLightboxImg');
                var cap = document.getElementById('mediaLightboxCaption');
                if (modal && img) {
                    img.src = url;
                    img.alt = alt || '';
                    if (cap) {
                        cap.textContent = caption || alt || '';
                    }
                    modal.style.display = 'flex';
                }
            }
            function closeMediaLightbox() {
                var modal = document.getElementById('mediaLightboxModal');
                if (modal) modal.style.display = 'none';
            }

            function openMediaMetaModal(id, altAr, altEn, capAr, capEn) {
                var modal = document.getElementById('mediaMetaModal');
                if (!modal) return;
                document.getElementById('meta_entity_media_id').value = id;
                document.getElementById('meta_alt_ar').value = altAr || '';
                document.getElementById('meta_alt_en').value = altEn || '';
                document.getElementById('meta_caption_ar').value = capAr || '';
                document.getElementById('meta_caption_en').value = capEn || '';
                modal.style.display = 'flex';
            }
            function closeMediaMetaModal() {
                var modal = document.getElementById('mediaMetaModal');
                if (modal) modal.style.display = 'none';
            }

            function openMediaReplaceModal(id) {
                var modal = document.getElementById('mediaReplaceModal');
                if (!modal) return;
                document.getElementById('replace_entity_media_id').value = id;
                modal.style.display = 'flex';
            }
            function closeMediaReplaceModal() {
                var modal = document.getElementById('mediaReplaceModal');
                if (modal) modal.style.display = 'none';
            }

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    closeMediaLightbox();
                    closeMediaMetaModal();
                    closeMediaReplaceModal();
                }
            });
        </script>
    <?php endif; ?>
    <?php
    return ob_get_clean();
}

