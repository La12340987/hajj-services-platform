<?php
declare(strict_types=1);

namespace HajjPlatform\Services;

use HajjPlatform\Core\Database;
use HajjPlatform\Repositories\MediaRepository;
use PDO;
use Throwable;
use finfo;

class MediaService extends BaseService
{
    public const ALLOWED_MIME_TYPES = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png'  => ['png'],
        'image/webp' => ['webp'],
    ];

    public const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];
    public const MAX_FILE_SIZE_BYTES = 5242880; // 5 MB

    public const ALLOWED_ENTITY_TYPES = [
        'campaign',
        'campaign_housing',
        'campaign_transportation',
        'campaign_meal',
        'campaign_service',
    ];

    public const ALLOWED_MEDIA_ROLES = [
        'cover',
        'gallery',
        'housing',
        'transportation',
        'meal',
        'service',
    ];

    private MediaRepository $mediaRepo;
    private string $uploadsBasePath;

    public function __construct(?MediaRepository $mediaRepo = null, ?string $uploadsBasePath = null)
    {
        $this->mediaRepo = $mediaRepo ?? new MediaRepository();
        $this->uploadsBasePath = $uploadsBasePath ?? (function_exists('web_root_path')
            ? web_root_path('uploads')
            : (dirname(__DIR__, 2) . '/website/uploads'));
    }

    public function getMediaRepository(): MediaRepository
    {
        return $this->mediaRepo;
    }

    /**
     * Check if a representative has edit access to the given campaign.
     */
    public function canRepresentativeEditCampaign(int $campaignId, int $repUserId): bool
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT c.id, c.visibility_status,
                   COALESCE((SELECT cs.submission_status FROM campaign_submissions cs WHERE cs.campaign_id = c.id ORDER BY cs.id DESC LIMIT 1), c.visibility_status) AS submission_status
            FROM campaigns c
            JOIN companies comp ON c.company_id = comp.id
            WHERE c.id = :campaign_id
              AND (
                  comp.representative_id = :rep_id_comp 
                  OR EXISTS (SELECT 1 FROM campaign_submissions cs WHERE cs.campaign_id = c.id AND cs.representative_id = :rep_id_cs)
              )
            LIMIT 1
        ");

        $stmt->execute([
            ':campaign_id'  => $campaignId,
            ':rep_id_comp'  => $repUserId,
            ':rep_id_cs'    => $repUserId,
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return false;
        }

        $status = $row['submission_status'] ?? 'draft';
        return in_array($status, ['draft', 'changes_requested'], true);
    }

    /**
     * Check if a representative owns the given campaign (read or edit).
     */
    public function doesRepresentativeOwnCampaign(int $campaignId, int $repUserId): bool
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT COUNT(*)
            FROM campaigns c
            JOIN companies comp ON c.company_id = comp.id
            WHERE c.id = :campaign_id
              AND (
                  comp.representative_id = :rep_id_comp 
                  OR EXISTS (SELECT 1 FROM campaign_submissions cs WHERE cs.campaign_id = c.id AND cs.representative_id = :rep_id_cs)
              )
        ");

        $stmt->execute([
            ':campaign_id' => $campaignId,
            ':rep_id_comp' => $repUserId,
            ':rep_id_cs'   => $repUserId,
        ]);

        return ((int)$stmt->fetchColumn()) > 0;
    }

    /**
     * Validate an uploaded file for image security, MIME type, size, and validity.
     *
     * @param array $file $_FILES['image'] item
     * @return array{valid: bool, error: ?string, ext: ?string, mime: ?string, width: ?int, height: ?int}
     */
    public function validateUpload(array $file): array
    {
        if (!isset($file['error']) || is_array($file['error'])) {
            return ['valid' => false, 'error' => 'Invalid upload parameters.', 'ext' => null, 'mime' => null, 'width' => null, 'height' => null];
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $msg = match ($file['error']) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'File exceeds maximum upload size.',
                UPLOAD_ERR_PARTIAL => 'File was only partially uploaded.',
                UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
                default => 'File upload failed with code: ' . $file['error'],
            };
            return ['valid' => false, 'error' => $msg, 'ext' => null, 'mime' => null, 'width' => null, 'height' => null];
        }

        if (!isset($file['size']) || $file['size'] > self::MAX_FILE_SIZE_BYTES) {
            return ['valid' => false, 'error' => 'File size exceeds maximum allowed size (5 MB).', 'ext' => null, 'mime' => null, 'width' => null, 'height' => null];
        }

        $tmpPath = $file['tmp_name'] ?? '';
        if (!is_file($tmpPath) || !is_readable($tmpPath)) {
            return ['valid' => false, 'error' => 'Uploaded temporary file not found.', 'ext' => null, 'mime' => null, 'width' => null, 'height' => null];
        }

        // Strict binary MIME check
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo->file($tmpPath);

        if (!array_key_exists($detectedMime, self::ALLOWED_MIME_TYPES)) {
            return ['valid' => false, 'error' => 'Unsupported image format. Allowed formats: JPG, PNG, WEBP.', 'ext' => null, 'mime' => null, 'width' => null, 'height' => null];
        }

        $originalName = $file['name'] ?? '';
        // Prevent double extensions like file.php.jpg
        $cleanBase = basename($originalName);
        if (preg_match('/\.(php|phtml|phps|cgi|pl|exe|sh|py|asp|aspx)\./i', $cleanBase)) {
            return ['valid' => false, 'error' => 'Dangerous file name pattern detected.', 'ext' => null, 'mime' => null, 'width' => null, 'height' => null];
        }

        $ext = strtolower(pathinfo($cleanBase, PATHINFO_EXTENSION));
        if (!in_array($ext, self::ALLOWED_EXTENSIONS, true) || !in_array($ext, self::ALLOWED_MIME_TYPES[$detectedMime], true)) {
            // Normalize extension according to detected MIME
            $ext = self::ALLOWED_MIME_TYPES[$detectedMime][0];
        }

        // Image validity and dimension check via getimagesize()
        $imgInfo = @getimagesize($tmpPath);
        if ($imgInfo === false || empty($imgInfo[0]) || empty($imgInfo[1])) {
            return ['valid' => false, 'error' => 'Invalid or corrupt image content.', 'ext' => null, 'mime' => null, 'width' => null, 'height' => null];
        }

        $width = (int)$imgInfo[0];
        $height = (int)$imgInfo[1];

        return [
            'valid'  => true,
            'error'  => null,
            'ext'    => $ext,
            'mime'   => $detectedMime,
            'width'  => $width,
            'height' => $height,
        ];
    }

    /**
     * Upload an image file, generate responsive variants, and attach to an entity.
     *
     * @param int $campaignId
     * @param string $entityType
     * @param int $entityId
     * @param string $mediaRole
     * @param array $file $_FILES['image']
     * @param array $metadata ['alt_ar', 'alt_en', 'caption_ar', 'caption_en']
     * @param int|null $userId Authenticated user ID
     * @param bool $isPrimary Force primary
     * @return array{success: bool, message: string, entity_media_id?: int, media_id?: int, file_path?: string}
     */
    public function handleUpload(
        int $campaignId,
        string $entityType,
        int $entityId,
        string $mediaRole,
        array $file,
        array $metadata = [],
        ?int $userId = null,
        bool $isPrimary = false
    ): array {
        if ($entityType === 'campaign_meals') {
            $entityType = 'campaign_meal';
        }
        if ($mediaRole === 'meals') {
            $mediaRole = 'meal';
        }

        if (!in_array($entityType, self::ALLOWED_ENTITY_TYPES, true)) {
            return ['success' => false, 'message' => 'Invalid entity type.'];
        }

        if (!in_array($mediaRole, self::ALLOWED_MEDIA_ROLES, true)) {
            return ['success' => false, 'message' => 'Invalid media role.'];
        }

        if (!$this->mediaRepo->verifyEntityBelongsToCampaign($entityType, $entityId, $campaignId)) {
            return ['success' => false, 'message' => 'Target entity does not belong to this campaign.'];
        }

        $val = $this->validateUpload($file);
        if (!$val['valid']) {
            return ['success' => false, 'message' => $val['error'] ?? 'Image validation failed.'];
        }

        $ext = $val['ext'];
        $mime = $val['mime'];
        $width = $val['width'];
        $height = $val['height'];

        // Determine destination folder: website/uploads/campaigns/{campaign_id}/{role}/
        $relDir = 'uploads/campaigns/' . $campaignId . '/' . $mediaRole;
        $targetDir = $this->uploadsBasePath . '/campaigns/' . $campaignId . '/' . $mediaRole;

        if (!is_dir($targetDir)) {
            if (!@mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
                return ['success' => false, 'message' => 'Failed to create storage directory on server.'];
            }
        }

        $randomHex = bin2hex(random_bytes(6));
        $fileBaseName = sprintf('%s_%d_%d_%s', $mediaRole, $campaignId, time(), $randomHex);
        $storedName = $fileBaseName . '.' . $ext;
        $targetPath = $targetDir . '/' . $storedName;
        $relativeFilePath = $relDir . '/' . $storedName;

        $createdFiles = [];

        // Move uploaded file (supports both HTTP upload and CLI/testing environment)
        $moveSuccess = is_uploaded_file($file['tmp_name']) 
            ? move_uploaded_file($file['tmp_name'], $targetPath) 
            : copy($file['tmp_name'], $targetPath);

        if (!$moveSuccess) {
            return ['success' => false, 'message' => 'Failed to move uploaded file to destination.'];
        }
        $createdFiles[] = $targetPath;

        // Generate responsive variants: thumbnail, card, detail
        $this->generateImageVariants($targetPath, $targetDir, $fileBaseName, $ext, $mime, $width, $height, $createdFiles);

        // Determine whether this should automatically be primary
        // If it's a cover image, it is always primary
        if ($mediaRole === 'cover') {
            $isPrimary = true;
        } elseif (!$isPrimary) {
            // If it's the first image for this entity & role, make it primary
            $existing = $this->mediaRepo->getEntityMedia($entityType, $entityId, $mediaRole);
            if (empty($existing)) {
                $isPrimary = true;
            }
        }

        // Determine sort order: put at end
        $existingMedia = $this->mediaRepo->getEntityMedia($entityType, $entityId, $mediaRole);
        $nextSortOrder = count($existingMedia);

        $db = Database::getConnection();
        $db->beginTransaction();

        try {
            $mediaId = $this->mediaRepo->createAsset([
                'file_path'     => $relativeFilePath,
                'original_name' => substr(basename($file['name'] ?? $storedName), 0, 255),
                'stored_name'   => $storedName,
                'mime_type'     => $mime,
                'file_size'     => (int)$file['size'],
                'width'         => $width,
                'height'        => $height,
                'alt_ar'        => $metadata['alt_ar'] ?? null,
                'alt_en'        => $metadata['alt_en'] ?? null,
                'caption_ar'    => $metadata['caption_ar'] ?? null,
                'caption_en'    => $metadata['caption_en'] ?? null,
                'uploaded_by'   => $userId,
            ]);

            $entityMediaId = $this->mediaRepo->attachEntityMedia(
                $mediaId,
                $entityType,
                $entityId,
                $mediaRole,
                $nextSortOrder,
                $isPrimary
            );

            // If primary cover image, sync campaign featured_image_url
            if ($entityType === 'campaign' && $mediaRole === 'cover' && $isPrimary) {
                $this->mediaRepo->syncCampaignFeaturedImage($campaignId);
            }

            $db->commit();

            return [
                'success'         => true,
                'message'         => 'Image uploaded and processed successfully.',
                'entity_media_id' => $entityMediaId,
                'media_id'        => $mediaId,
                'file_path'       => $relativeFilePath,
            ];
        } catch (Throwable $e) {
            $db->rollBack();
            // Clean up files created on disk
            foreach ($createdFiles as $f) {
                if (file_exists($f)) {
                    @unlink($f);
                }
            }
            error_log('MediaService::handleUpload error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Database error while saving media asset.'];
        }
    }

    /**
     * Generate responsive variants using GD (thumbnail, card, detail).
     */
    private function generateImageVariants(
        string $sourcePath,
        string $targetDir,
        string $baseName,
        string $ext,
        string $mime,
        int $origWidth,
        int $origHeight,
        array &$createdFiles
    ): void {
        $variants = [
            'thumb'  => 400,
            'card'   => 800,
            'detail' => 1600,
        ];

        $sourceImg = null;
        switch ($mime) {
            case 'image/jpeg':
                $sourceImg = @imagecreatefromjpeg($sourcePath);
                break;
            case 'image/png':
                $sourceImg = @imagecreatefrompng($sourcePath);
                break;
            case 'image/webp':
                $sourceImg = @imagecreatefromwebp($sourcePath);
                break;
        }

        if (!$sourceImg) {
            return;
        }

        foreach ($variants as $suffix => $targetWidth) {
            if ($origWidth <= $targetWidth) {
                continue; // Do not upscale smaller images
            }

            $ratio = $targetWidth / $origWidth;
            $targetHeight = (int)round($origHeight * $ratio);

            $variantImg = imagecreatetruecolor($targetWidth, $targetHeight);

            // Preserve transparency for PNG and WebP
            if ($mime === 'image/png' || $mime === 'image/webp') {
                imagealphablending($variantImg, false);
                imagesavealpha($variantImg, true);
                $transparent = imagecolorallocatealpha($variantImg, 255, 255, 255, 127);
                imagefilledrectangle($variantImg, 0, 0, $targetWidth, $targetHeight, $transparent);
            }

            imagecopyresampled($variantImg, $sourceImg, 0, 0, 0, 0, $targetWidth, $targetHeight, $origWidth, $origHeight);

            $variantFilename = sprintf('%s_%s.%s', $baseName, $suffix, $ext);
            $variantPath = $targetDir . '/' . $variantFilename;

            $saved = false;
            if ($ext === 'png') {
                $saved = imagepng($variantImg, $variantPath, 8);
            } elseif ($ext === 'webp') {
                $saved = imagewebp($variantImg, $variantPath, 85);
            } else {
                $saved = imagejpeg($variantImg, $variantPath, 85);
            }

            imagedestroy($variantImg);

            if ($saved) {
                $createdFiles[] = $variantPath;
            }
        }

        imagedestroy($sourceImg);
    }

    /**
     * Delete an entity media attachment and clean up orphaned assets & files.
     */
    public function deleteEntityMedia(int $entityMediaId, int $campaignId): array
    {
        $item = $this->mediaRepo->getEntityMediaById($entityMediaId);
        if (!$item) {
            return ['success' => false, 'message' => 'Media item not found.'];
        }

        $entityType = $item['entity_type'];
        $entityId = (int)$item['entity_id'];
        $mediaRole = $item['media_role'];
        $mediaId = (int)$item['media_id'];
        $wasPrimary = (bool)$item['is_primary'];

        // Verify entity belongs to campaign
        if (!$this->mediaRepo->verifyEntityBelongsToCampaign($entityType, $entityId, $campaignId)) {
            return ['success' => false, 'message' => 'Entity does not belong to campaign.'];
        }

        $db = Database::getConnection();
        $db->beginTransaction();

        $filesToUnlink = [];

        try {
            $this->mediaRepo->detachMedia($entityMediaId);

            // If the deleted image was primary, promote the next image if any exists
            if ($wasPrimary) {
                $remaining = $this->mediaRepo->getEntityMedia($entityType, $entityId, $mediaRole);
                if (!empty($remaining)) {
                    $nextPrimaryId = (int)$remaining[0]['entity_media_id'];
                    $this->mediaRepo->setPrimary($nextPrimaryId, $entityType, $entityId, $mediaRole);
                }
            }

            // Sync campaign featured image if it was a cover image
            if ($entityType === 'campaign' && $mediaRole === 'cover') {
                $this->mediaRepo->syncCampaignFeaturedImage($campaignId);
            }

            // Check if asset is now orphaned (not attached to any other entity)
            $usageCount = $this->mediaRepo->countMediaUsage($mediaId);
            if ($usageCount === 0) {
                $this->mediaRepo->deleteAsset($mediaId);
                // Collect file paths to unlink on disk
                $this->collectAssetFilePaths($item, $filesToUnlink);
            }

            $db->commit();

            // Unlink disk files safely post-commit
            foreach ($filesToUnlink as $filePath) {
                if (file_exists($filePath)) {
                    @unlink($filePath);
                }
            }

            return ['success' => true, 'message' => 'Media item deleted successfully.'];
        } catch (Throwable $e) {
            $db->rollBack();
            error_log('MediaService::deleteEntityMedia error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to delete media item.'];
        }
    }

    /**
     * Replace an existing media item atomically with a new uploaded image.
     */
    public function replaceEntityMedia(
        int $entityMediaId,
        int $campaignId,
        array $newFile,
        ?int $userId = null
    ): array {
        $item = $this->mediaRepo->getEntityMediaById($entityMediaId);
        if (!$item) {
            return ['success' => false, 'message' => 'Media item not found.'];
        }

        $entityType = $item['entity_type'];
        $entityId = (int)$item['entity_id'];
        $mediaRole = $item['media_role'];
        $isPrimary = (bool)$item['is_primary'];
        $meta = [
            'alt_ar'     => $item['alt_ar'],
            'alt_en'     => $item['alt_en'],
            'caption_ar' => $item['caption_ar'],
            'caption_en' => $item['caption_en'],
        ];

        // 1. Upload new image
        $uploadResult = $this->handleUpload(
            $campaignId,
            $entityType,
            $entityId,
            $mediaRole,
            $newFile,
            $meta,
            $userId,
            $isPrimary
        );

        if (!$uploadResult['success']) {
            return $uploadResult;
        }

        // 2. Delete the old entity_media item
        $this->deleteEntityMedia($entityMediaId, $campaignId);

        return [
            'success'         => true,
            'message'         => 'Image replaced successfully.',
            'entity_media_id' => $uploadResult['entity_media_id'] ?? null,
            'file_path'       => $uploadResult['file_path'] ?? null,
        ];
    }

    /**
     * Set a media item as primary for its entity and role.
     */
    public function setPrimaryMedia(int $entityMediaId, int $campaignId): array
    {
        $item = $this->mediaRepo->getEntityMediaById($entityMediaId);
        if (!$item) {
            return ['success' => false, 'message' => 'Media item not found.'];
        }

        $entityType = $item['entity_type'];
        $entityId = (int)$item['entity_id'];
        $mediaRole = $item['media_role'];

        if (!$this->mediaRepo->verifyEntityBelongsToCampaign($entityType, $entityId, $campaignId)) {
            return ['success' => false, 'message' => 'Entity does not belong to campaign.'];
        }

        $db = Database::getConnection();
        $db->beginTransaction();

        try {
            $this->mediaRepo->setPrimary($entityMediaId, $entityType, $entityId, $mediaRole);

            if ($entityType === 'campaign' && $mediaRole === 'cover') {
                $this->mediaRepo->syncCampaignFeaturedImage($campaignId);
            }

            $db->commit();
            return ['success' => true, 'message' => 'Primary media updated successfully.'];
        } catch (Throwable $e) {
            $db->rollBack();
            error_log('MediaService::setPrimaryMedia error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to update primary media.'];
        }
    }

    /**
     * Reorder media items for an entity and role.
     */
    public function reorderMedia(
        int $campaignId,
        string $entityType,
        int $entityId,
        string $mediaRole,
        array $orderedEntityMediaIds
    ): array {
        if (!$this->mediaRepo->verifyEntityBelongsToCampaign($entityType, $entityId, $campaignId)) {
            return ['success' => false, 'message' => 'Entity does not belong to campaign.'];
        }

        try {
            $this->mediaRepo->reorder($entityType, $entityId, $mediaRole, $orderedEntityMediaIds);
            return ['success' => true, 'message' => 'Media order updated successfully.'];
        } catch (Throwable $e) {
            error_log('MediaService::reorderMedia error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to update media order.'];
        }
    }

    /**
     * Update metadata (alt texts and captions) for an asset.
     */
    public function updateMetadata(int $entityMediaId, int $campaignId, array $metadata): array
    {
        $item = $this->mediaRepo->getEntityMediaById($entityMediaId);
        if (!$item) {
            return ['success' => false, 'message' => 'Media item not found.'];
        }

        if (!$this->mediaRepo->verifyEntityBelongsToCampaign($item['entity_type'], (int)$item['entity_id'], $campaignId)) {
            return ['success' => false, 'message' => 'Entity does not belong to campaign.'];
        }

        $mediaId = (int)$item['media_id'];
        $ok = $this->mediaRepo->updateAssetMetadata($mediaId, $metadata);

        return [
            'success' => $ok,
            'message' => $ok ? 'Metadata updated successfully.' : 'Failed to update metadata.',
        ];
    }

    /**
     * Helper to collect all physical disk file paths (original + variants) for an asset.
     */
    private function collectAssetFilePaths(array $assetItem, array &$paths): void
    {
        $relPath = $assetItem['file_path'] ?? '';
        if (empty($relPath)) {
            return;
        }

        $fullPath = dirname($this->uploadsBasePath) . '/' . ltrim($relPath, '/');
        $paths[] = $fullPath;

        $dir = dirname($fullPath);
        $storedName = $assetItem['stored_name'] ?? basename($fullPath);
        $baseName = pathinfo($storedName, PATHINFO_FILENAME);
        $ext = pathinfo($storedName, PATHINFO_EXTENSION);

        foreach (['thumb', 'card', 'detail'] as $suffix) {
            $paths[] = $dir . '/' . $baseName . '_' . $suffix . '.' . $ext;
        }
    }

    /**
     * Return formatted media object with absolute URLs and variant URLs for public and API consumption.
     */
    public function formatMediaForDisplay(array $item): array
    {
        $relPath = $item['file_path'] ?? '';
        $fullUrl = !empty($relPath) ? asset_url($relPath) : null;

        $thumbUrl = $fullUrl;
        $cardUrl = $fullUrl;
        $detailUrl = $fullUrl;

        if (!empty($relPath)) {
            $ext = pathinfo($relPath, PATHINFO_EXTENSION);
            $base = pathinfo($relPath, PATHINFO_FILENAME);
            $dir = dirname($relPath);

            $thumbRel = "{$dir}/{$base}_thumb.{$ext}";
            $cardRel = "{$dir}/{$base}_card.{$ext}";
            $detailRel = "{$dir}/{$base}_detail.{$ext}";

            $websiteBase = function_exists('web_root_path')
                ? (rtrim(web_root_path(), '/') . '/')
                : (dirname(__DIR__, 2) . '/website/');
            if (is_file($websiteBase . $thumbRel)) {
                $thumbUrl = asset_url($thumbRel);
            }
            if (is_file($websiteBase . $cardRel)) {
                $cardUrl = asset_url($cardRel);
            }
            if (is_file($websiteBase . $detailRel)) {
                $detailUrl = asset_url($detailRel);
            }
        }

        return [
            'id'             => (int)($item['entity_media_id'] ?? $item['id'] ?? 0),
            'media_id'       => (int)($item['media_id'] ?? 0),
            'url'            => $fullUrl,
            'original_url'   => $fullUrl,
            'thumbnail_url'  => $thumbUrl,
            'card_url'       => $cardUrl,
            'detail_url'     => $detailUrl,
            'alt_ar'         => $item['alt_ar'] ?? null,
            'alt_en'         => $item['alt_en'] ?? null,
            'caption_ar'     => $item['caption_ar'] ?? null,
            'caption_en'     => $item['caption_en'] ?? null,
            'width'          => isset($item['width']) ? (int)$item['width'] : null,
            'height'         => isset($item['height']) ? (int)$item['height'] : null,
            'mime_type'      => $item['mime_type'] ?? null,
            'file_size'      => isset($item['file_size']) ? (int)$item['file_size'] : null,
            'is_primary'     => (bool)($item['is_primary'] ?? false),
            'sort_order'     => (int)($item['sort_order'] ?? 0),
            'role'           => $item['media_role'] ?? 'gallery',
        ];
    }
}
