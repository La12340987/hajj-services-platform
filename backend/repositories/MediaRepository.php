<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use HajjPlatform\Core\Database;
use PDO;
use Throwable;

/**
 * MediaRepository
 *
 * Handles persistent data access for media_assets and entity_media.
 * Supports normalized, polymorphic entity attachments with strict atomic ordering and primary designation.
 */
class MediaRepository extends BaseRepository
{
    public function __construct(?PDO $db = null)
    {
        if ($db !== null) {
            $this->db = $db;
        } else {
            parent::__construct();
        }
    }

    /**
     * Insert a new record into media_assets.
     *
     * @param array $data
     * @return int Inserted asset ID
     */
    public function createAsset(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO media_assets (
                file_path, original_name, stored_name, mime_type, file_size,
                width, height, alt_ar, alt_en, caption_ar, caption_en, uploaded_by, created_at, updated_at
            ) VALUES (
                :file_path, :original_name, :stored_name, :mime_type, :file_size,
                :width, :height, :alt_ar, :alt_en, :caption_ar, :caption_en, :uploaded_by, NOW(), NOW()
            )
        ");

        $uploadedBy = null;
        if (!empty($data['uploaded_by']) && (int)$data['uploaded_by'] > 0) {
            $userCheck = $this->db->prepare("SELECT COUNT(*) FROM users WHERE id = :id");
            $userCheck->execute([':id' => (int)$data['uploaded_by']]);
            if (((int)$userCheck->fetchColumn()) > 0) {
                $uploadedBy = (int)$data['uploaded_by'];
            }
        }

        $stmt->execute([
            ':file_path'     => $data['file_path'],
            ':original_name' => $data['original_name'],
            ':stored_name'   => $data['stored_name'],
            ':mime_type'     => $data['mime_type'],
            ':file_size'     => (int)$data['file_size'],
            ':width'         => isset($data['width']) ? (int)$data['width'] : null,
            ':height'        => isset($data['height']) ? (int)$data['height'] : null,
            ':alt_ar'        => $data['alt_ar'] ?? null,
            ':alt_en'        => $data['alt_en'] ?? null,
            ':caption_ar'    => $data['caption_ar'] ?? null,
            ':caption_en'    => $data['caption_en'] ?? null,
            ':uploaded_by'   => $uploadedBy,
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Retrieve single media asset by ID.
     */
    public function getAssetById(int $assetId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM media_assets WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $assetId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Update metadata (alt text, caption) of a media asset.
     */
    public function updateAssetMetadata(int $assetId, array $data): bool
    {
        $stmt = $this->db->prepare("
            UPDATE media_assets
            SET alt_ar = :alt_ar,
                alt_en = :alt_en,
                caption_ar = :caption_ar,
                caption_en = :caption_en,
                updated_at = NOW()
            WHERE id = :id
        ");

        return $stmt->execute([
            ':id'         => $assetId,
            ':alt_ar'     => $data['alt_ar'] ?? null,
            ':alt_en'     => $data['alt_en'] ?? null,
            ':caption_ar' => $data['caption_ar'] ?? null,
            ':caption_en' => $data['caption_en'] ?? null,
        ]);
    }

    /**
     * Delete media asset record.
     */
    public function deleteAsset(int $assetId): bool
    {
        $stmt = $this->db->prepare("DELETE FROM media_assets WHERE id = :id");
        return $stmt->execute([':id' => $assetId]);
    }

    /**
     * Count how many entity_media records refer to this asset.
     */
    public function countMediaUsage(int $assetId): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM entity_media WHERE media_id = :media_id");
        $stmt->execute([':media_id' => $assetId]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Attach an asset to an entity.
     */
    public function attachEntityMedia(
        int $mediaId,
        string $entityType,
        int $entityId,
        string $mediaRole,
        int $sortOrder = 0,
        bool $isPrimary = false
    ): int {
        // If isPrimary is true, unmark any existing primary for this entity + role
        if ($isPrimary) {
            $this->clearPrimary($entityType, $entityId, $mediaRole);
        }

        $stmt = $this->db->prepare("
            INSERT INTO entity_media (
                media_id, entity_type, entity_id, media_role, sort_order, is_primary, created_at, updated_at
            ) VALUES (
                :media_id, :entity_type, :entity_id, :media_role, :sort_order, :is_primary, NOW(), NOW()
            )
        ");

        $stmt->execute([
            ':media_id'    => $mediaId,
            ':entity_type' => $entityType,
            ':entity_id'   => $entityId,
            ':media_role'  => $mediaRole,
            ':sort_order'  => $sortOrder,
            ':is_primary'  => $isPrimary ? 1 : 0,
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Clear is_primary flag for all media of a specific entity and role.
     */
    public function clearPrimary(string $entityType, int $entityId, string $mediaRole): bool
    {
        $stmt = $this->db->prepare("
            UPDATE entity_media
            SET is_primary = 0, updated_at = NOW()
            WHERE entity_type = :entity_type
              AND entity_id = :entity_id
              AND media_role = :media_role
        ");

        return $stmt->execute([
            ':entity_type' => $entityType,
            ':entity_id'   => $entityId,
            ':media_role'  => $mediaRole,
        ]);
    }

    /**
     * Set a specific entity_media item as primary, demoting others for that entity + role.
     */
    public function setPrimary(int $entityMediaId, string $entityType, int $entityId, string $mediaRole): bool
    {
        $this->clearPrimary($entityType, $entityId, $mediaRole);

        $stmt = $this->db->prepare("
            UPDATE entity_media
            SET is_primary = 1, sort_order = 0, updated_at = NOW()
            WHERE id = :id AND entity_type = :entity_type AND entity_id = :entity_id
        ");

        return $stmt->execute([
            ':id'          => $entityMediaId,
            ':entity_type' => $entityType,
            ':entity_id'   => $entityId,
        ]);
    }

    /**
     * Get entity media item by entity_media ID with joined asset.
     */
    public function getEntityMediaById(int $entityMediaId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT em.id AS entity_media_id, em.media_id, em.entity_type, em.entity_id, em.media_role,
                   em.sort_order, em.is_primary, em.created_at AS attached_at,
                   ma.file_path, ma.original_name, ma.stored_name, ma.mime_type, ma.file_size,
                   ma.width, ma.height, ma.alt_ar, ma.alt_en, ma.caption_ar, ma.caption_en,
                   ma.uploaded_by, ma.created_at AS asset_created_at
            FROM entity_media em
            JOIN media_assets ma ON em.media_id = ma.id
            WHERE em.id = :id
            LIMIT 1
        ");

        $stmt->execute([':id' => $entityMediaId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Retrieve all media attached to an entity, ordered by sort_order ASC, id ASC.
     * Optionally filtered by media_role.
     */
    public function getEntityMedia(string $entityType, int $entityId, ?string $mediaRole = null): array
    {
        $sql = "
            SELECT em.id AS entity_media_id, em.media_id, em.entity_type, em.entity_id, em.media_role,
                   em.sort_order, em.is_primary, em.created_at AS attached_at,
                   ma.file_path, ma.original_name, ma.stored_name, ma.mime_type, ma.file_size,
                   ma.width, ma.height, ma.alt_ar, ma.alt_en, ma.caption_ar, ma.caption_en,
                   ma.uploaded_by, ma.created_at AS asset_created_at
            FROM entity_media em
            JOIN media_assets ma ON em.media_id = ma.id
            WHERE em.entity_type = :entity_type AND em.entity_id = :entity_id
        ";

        $params = [
            ':entity_type' => $entityType,
            ':entity_id'   => $entityId,
        ];

        if ($mediaRole !== null) {
            $sql .= " AND em.media_role = :media_role";
            $params[':media_role'] = $mediaRole;
        }

        $sql .= " ORDER BY em.sort_order ASC, em.is_primary DESC, em.id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Retrieve primary media for an entity & role.
     */
    public function getPrimaryForEntity(string $entityType, int $entityId, string $mediaRole): ?array
    {
        $stmt = $this->db->prepare("
            SELECT em.id AS entity_media_id, em.media_id, em.entity_type, em.entity_id, em.media_role,
                   em.sort_order, em.is_primary, em.created_at AS attached_at,
                   ma.file_path, ma.original_name, ma.stored_name, ma.mime_type, ma.file_size,
                   ma.width, ma.height, ma.alt_ar, ma.alt_en, ma.caption_ar, ma.caption_en,
                   ma.uploaded_by, ma.created_at AS asset_created_at
            FROM entity_media em
            JOIN media_assets ma ON em.media_id = ma.id
            WHERE em.entity_type = :entity_type
              AND em.entity_id = :entity_id
              AND em.media_role = :media_role
              AND em.is_primary = 1
            LIMIT 1
        ");

        $stmt->execute([
            ':entity_type' => $entityType,
            ':entity_id'   => $entityId,
            ':media_role'  => $mediaRole,
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Delete an entity_media row.
     */
    public function detachMedia(int $entityMediaId): bool
    {
        $stmt = $this->db->prepare("DELETE FROM entity_media WHERE id = :id");
        return $stmt->execute([':id' => $entityMediaId]);
    }

    /**
     * Reorder entity_media records by an array of entity_media IDs.
     */
    public function reorder(string $entityType, int $entityId, string $mediaRole, array $orderedIds): bool
    {
        $stmt = $this->db->prepare("
            UPDATE entity_media
            SET sort_order = :sort_order, updated_at = NOW()
            WHERE id = :id AND entity_type = :entity_type AND entity_id = :entity_id AND media_role = :media_role
        ");

        foreach ($orderedIds as $index => $id) {
            $stmt->execute([
                ':sort_order'  => (int)$index,
                ':id'          => (int)$id,
                ':entity_type' => $entityType,
                ':entity_id'   => $entityId,
                ':media_role'  => $mediaRole,
            ]);
        }

        return true;
    }

    /**
     * Check if a campaign has at least one active cover image.
     */
    public function hasCoverImage(int $campaignId): bool
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) 
            FROM entity_media 
            WHERE entity_type = 'campaign' 
              AND entity_id = :campaign_id 
              AND media_role = 'cover'
        ");
        $stmt->execute([':campaign_id' => $campaignId]);
        if (((int)$stmt->fetchColumn()) > 0) {
            return true;
        }

        $stmt2 = $this->db->prepare("SELECT featured_image_url FROM campaigns WHERE id = :id");
        $stmt2->execute([':id' => $campaignId]);
        $feat = $stmt2->fetchColumn();
        return !empty($feat);
    }

    /**
     * Sync campaign featured_image_url with primary cover image.
     */
    public function syncCampaignFeaturedImage(int $campaignId): void
    {
        $primary = $this->getPrimaryForEntity('campaign', $campaignId, 'cover');
        $url = null;
        if ($primary && !empty($primary['file_path'])) {
            $url = $primary['file_path'];
        }

        $stmt = $this->db->prepare("
            UPDATE campaigns
            SET featured_image_url = :featured_image_url,
                updated_at = NOW()
            WHERE id = :campaign_id
        ");
        $stmt->execute([
            ':featured_image_url' => $url,
            ':campaign_id'        => $campaignId,
        ]);
    }

    /**
     * Fetch all media associated with a campaign and its sub-entities (housing, transport, meals, services)
     * structured into a comprehensive categorized map.
     */
    public function getAllCampaignMediaGrouped(int $campaignId): array
    {
        $grouped = [
            'cover'          => [],
            'gallery'        => [],
            'housing'        => [],
            'transportation' => [],
            'meals'          => [],
            'services'       => [],
        ];

        // 1. Campaign Cover & Gallery
        $campaignMedia = $this->getEntityMedia('campaign', $campaignId);
        foreach ($campaignMedia as $item) {
            if ($item['media_role'] === 'cover') {
                $grouped['cover'][] = $item;
            } else {
                $grouped['gallery'][] = $item;
            }
        }

        // 2. Housing Media
        $stmtH = $this->db->prepare("
            SELECT em.id AS entity_media_id, em.media_id, em.entity_type, em.entity_id, em.media_role,
                   em.sort_order, em.is_primary, em.created_at AS attached_at,
                   ma.file_path, ma.original_name, ma.stored_name, ma.mime_type, ma.file_size,
                   ma.width, ma.height, ma.alt_ar, ma.alt_en, ma.caption_ar, ma.caption_en,
                   ch.accommodation_name, ch.accommodation_type, hl.name_ar AS location_name_ar, hl.name_en AS location_name_en, hl.code AS location_code
            FROM entity_media em
            JOIN media_assets ma ON em.media_id = ma.id
            JOIN campaign_housing ch ON em.entity_id = ch.id
            LEFT JOIN housing_locations hl ON ch.housing_location_id = hl.id
            WHERE em.entity_type = 'campaign_housing' AND ch.campaign_id = :campaign_id
            ORDER BY em.is_primary DESC, em.sort_order ASC, em.id ASC
        ");
        $stmtH->execute([':campaign_id' => $campaignId]);
        $grouped['housing'] = $stmtH->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // 3. Transportation Media
        $stmtT = $this->db->prepare("
            SELECT em.id AS entity_media_id, em.media_id, em.entity_type, em.entity_id, em.media_role,
                   em.sort_order, em.is_primary, em.created_at AS attached_at,
                   ma.file_path, ma.original_name, ma.stored_name, ma.mime_type, ma.file_size,
                   ma.width, ma.height, ma.alt_ar, ma.alt_en, ma.caption_ar, ma.caption_en,
                   ct.route_type, ct.origin, ct.destination, ct.provider_name, tm.name_ar AS mode_name_ar, tm.name_en AS mode_name_en
            FROM entity_media em
            JOIN media_assets ma ON em.media_id = ma.id
            JOIN campaign_transportation ct ON em.entity_id = ct.id
            LEFT JOIN transport_modes tm ON ct.transport_mode_id = tm.id
            WHERE em.entity_type = 'campaign_transportation' AND ct.campaign_id = :campaign_id
            ORDER BY em.is_primary DESC, em.sort_order ASC, em.id ASC
        ");
        $stmtT->execute([':campaign_id' => $campaignId]);
        $grouped['transportation'] = $stmtT->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // 4. Meals Media
        $stmtM = $this->db->prepare("
            SELECT em.id AS entity_media_id, em.media_id, em.entity_type, em.entity_id, em.media_role,
                   em.sort_order, em.is_primary, em.created_at AS attached_at,
                   ma.file_path, ma.original_name, ma.stored_name, ma.mime_type, ma.file_size,
                   ma.width, ma.height, ma.alt_ar, ma.alt_en, ma.caption_ar, ma.caption_en,
                   cm.meal_category, cm.meal_name_ar, cm.meal_name_en, mt.name_ar AS type_name_ar, mt.name_en AS type_name_en
            FROM entity_media em
            JOIN media_assets ma ON em.media_id = ma.id
            JOIN campaign_meals cm ON em.entity_id = cm.id
            LEFT JOIN meal_types mt ON cm.meal_type_id = mt.id
            WHERE em.entity_type = 'campaign_meal' AND cm.campaign_id = :campaign_id
            ORDER BY em.is_primary DESC, em.sort_order ASC, em.id ASC
        ");
        $stmtM->execute([':campaign_id' => $campaignId]);
        $grouped['meals'] = $stmtM->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // 5. Services Media
        $stmtS = $this->db->prepare("
            SELECT em.id AS entity_media_id, em.media_id, em.entity_type, em.entity_id, em.media_role,
                   em.sort_order, em.is_primary, em.created_at AS attached_at,
                   ma.file_path, ma.original_name, ma.stored_name, ma.mime_type, ma.file_size,
                   ma.width, ma.height, ma.alt_ar, ma.alt_en, ma.caption_ar, ma.caption_en,
                   cs.service_id, s.name_ar AS service_name_ar, s.name_en AS service_name_en, s.category AS service_category
            FROM entity_media em
            JOIN media_assets ma ON em.media_id = ma.id
            JOIN campaign_services cs ON em.entity_id = cs.id
            JOIN services s ON cs.service_id = s.id
            WHERE em.entity_type = 'campaign_service' AND cs.campaign_id = :campaign_id
            ORDER BY em.is_primary DESC, em.sort_order ASC, em.id ASC
        ");
        $stmtS->execute([':campaign_id' => $campaignId]);
        $grouped['services'] = $stmtS->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return $grouped;
    }

    /**
     * Verify whether a sub-entity belongs to a specific campaign.
     */
    public function verifyEntityBelongsToCampaign(string $entityType, int $entityId, int $campaignId): bool
    {
        if ($entityType === 'campaign_meals') {
            $entityType = 'campaign_meal';
        }
        switch ($entityType) {
            case 'campaign':
                return $entityId === $campaignId;

            case 'campaign_housing':
                $stmt = $this->db->prepare("SELECT COUNT(*) FROM campaign_housing WHERE id = :id AND campaign_id = :campaign_id");
                $stmt->execute([':id' => $entityId, ':campaign_id' => $campaignId]);
                return ((int)$stmt->fetchColumn()) > 0;

            case 'campaign_transportation':
                $stmt = $this->db->prepare("SELECT COUNT(*) FROM campaign_transportation WHERE id = :id AND campaign_id = :campaign_id");
                $stmt->execute([':id' => $entityId, ':campaign_id' => $campaignId]);
                return ((int)$stmt->fetchColumn()) > 0;

            case 'campaign_meal':
                $stmt = $this->db->prepare("SELECT COUNT(*) FROM campaign_meals WHERE id = :id AND campaign_id = :campaign_id");
                $stmt->execute([':id' => $entityId, ':campaign_id' => $campaignId]);
                return ((int)$stmt->fetchColumn()) > 0;

            case 'campaign_service':
                $stmt = $this->db->prepare("SELECT COUNT(*) FROM campaign_services WHERE id = :id AND campaign_id = :campaign_id");
                $stmt->execute([':id' => $entityId, ':campaign_id' => $campaignId]);
                return ((int)$stmt->fetchColumn()) > 0;

            default:
                return false;
        }
    }
}
