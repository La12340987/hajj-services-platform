<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use PDO;
use Throwable;

class AdminCampaignCategoryRepository extends BaseRepository
{
    /**
     * Retrieve all campaign categories with their usage count in campaigns.
     * Uses efficient aggregate join with zero N+1 queries.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAllWithCounts(): array
    {
        try {
            $sql = "
                SELECT 
                    cat.id,
                    cat.code,
                    cat.name_ar,
                    cat.name_en,
                    cat.description_ar,
                    cat.description_en,
                    cat.sort_order,
                    cat.is_active,
                    cat.created_at,
                    cat.updated_at,
                    COUNT(c.id) AS campaigns_count
                FROM campaign_categories cat
                LEFT JOIN campaigns c ON c.category_id = cat.id
                GROUP BY cat.id
                ORDER BY cat.sort_order ASC, cat.id ASC
            ";
            $stmt = $this->db->query($sql);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('AdminCampaignCategoryRepository::getAllWithCounts error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Find category by ID.
     *
     * @param int $id
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT * FROM campaign_categories WHERE id = :id LIMIT 1
            ");
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            error_log('AdminCampaignCategoryRepository::findById error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Find category by code, optionally excluding an ID.
     *
     * @param string $code
     * @param int|null $excludeId
     * @return array<string, mixed>|null
     */
    public function findByCode(string $code, ?int $excludeId = null): ?array
    {
        try {
            $sql = "SELECT id, code, name_ar, name_en FROM campaign_categories WHERE code = :code";
            $params = [':code' => $code];
            if ($excludeId !== null && $excludeId > 0) {
                $sql .= " AND id != :exclude_id";
                $params[':exclude_id'] = $excludeId;
            }
            $sql .= " LIMIT 1";

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            error_log('AdminCampaignCategoryRepository::findByCode error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Find category by Arabic name, optionally excluding an ID.
     *
     * @param string $nameAr
     * @param int|null $excludeId
     * @return array<string, mixed>|null
     */
    public function findByNameAr(string $nameAr, ?int $excludeId = null): ?array
    {
        try {
            $sql = "SELECT id, code, name_ar, name_en FROM campaign_categories WHERE name_ar = :name_ar";
            $params = [':name_ar' => $nameAr];
            if ($excludeId !== null && $excludeId > 0) {
                $sql .= " AND id != :exclude_id";
                $params[':exclude_id'] = $excludeId;
            }
            $sql .= " LIMIT 1";

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            error_log('AdminCampaignCategoryRepository::findByNameAr error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Retrieve all active categories ordered by sort_order ASC, name_ar ASC, id ASC.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getActiveCategories(): array
    {
        try {
            $stmt = $this->db->query("
                SELECT id, code, name_ar, name_en, description_ar, description_en, sort_order, is_active
                FROM campaign_categories
                WHERE is_active = 1
                ORDER BY sort_order ASC, name_ar ASC, id ASC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('AdminCampaignCategoryRepository::getActiveCategories error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get usage count of category in campaigns.
     *
     * @param int $id
     * @return int
     */
    public function getUsageCount(int $id): int
    {
        try {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM campaigns WHERE category_id = :id");
            $stmt->execute([':id' => $id]);
            return (int)$stmt->fetchColumn();
        } catch (Throwable $e) {
            error_log('AdminCampaignCategoryRepository::getUsageCount error: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Create a new campaign category.
     *
     * @param array<string, mixed> $data
     * @return int Inserted ID or 0 on failure
     */
    public function create(array $data): int
    {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO campaign_categories (
                    code, name_ar, name_en, description_ar, description_en, sort_order, is_active, created_at, updated_at
                ) VALUES (
                    :code, :name_ar, :name_en, :desc_ar, :desc_en, :sort_order, :is_active, NOW(), NOW()
                )
            ");
            $stmt->execute([
                ':code'        => $data['code'],
                ':name_ar'     => $data['name_ar'],
                ':name_en'     => $data['name_en'] ?? '',
                ':desc_ar'     => !empty($data['description_ar']) ? $data['description_ar'] : null,
                ':desc_en'     => !empty($data['description_en']) ? $data['description_en'] : null,
                ':sort_order'  => (int)($data['sort_order'] ?? 0),
                ':is_active'   => !empty($data['is_active']) ? 1 : 0,
            ]);

            return (int)$this->db->lastInsertId();
        } catch (Throwable $e) {
            error_log('AdminCampaignCategoryRepository::create error: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Update an existing campaign category.
     *
     * @param int $id
     * @param array<string, mixed> $data
     * @return bool
     */
    public function update(int $id, array $data): bool
    {
        try {
            $stmt = $this->db->prepare("
                UPDATE campaign_categories
                SET code = :code,
                    name_ar = :name_ar,
                    name_en = :name_en,
                    description_ar = :desc_ar,
                    description_en = :desc_en,
                    sort_order = :sort_order,
                    is_active = :is_active,
                    updated_at = NOW()
                WHERE id = :id
            ");
            return $stmt->execute([
                ':id'          => $id,
                ':code'        => $data['code'],
                ':name_ar'     => $data['name_ar'],
                ':name_en'     => $data['name_en'] ?? '',
                ':desc_ar'     => !empty($data['description_ar']) ? $data['description_ar'] : null,
                ':desc_en'     => !empty($data['description_en']) ? $data['description_en'] : null,
                ':sort_order'  => (int)($data['sort_order'] ?? 0),
                ':is_active'   => !empty($data['is_active']) ? 1 : 0,
            ]);
        } catch (Throwable $e) {
            error_log('AdminCampaignCategoryRepository::update error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Toggle active status.
     *
     * @param int $id
     * @param bool $isActive
     * @return bool
     */
    public function toggleActive(int $id, bool $isActive): bool
    {
        try {
            $stmt = $this->db->prepare("
                UPDATE campaign_categories
                SET is_active = :is_active, updated_at = NOW()
                WHERE id = :id
            ");
            return $stmt->execute([
                ':id'        => $id,
                ':is_active' => $isActive ? 1 : 0,
            ]);
        } catch (Throwable $e) {
            error_log('AdminCampaignCategoryRepository::toggleActive error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Safe Delete with transactional detachment of non-conflicting historical
     * participations and conflict detection against uq_company_season_camp_cat_norm.
     *
     * Never silently deletes historical participation records.
     *
     * @param int $id
     * @return array{success: bool, blocked: bool, conflict?: bool, reason?: string, detached_participations?: int}
     */
    public function deleteSafely(int $id): array
    {
        $startedTx = false;
        try {
            if (!$this->db->inTransaction()) {
                $this->beginTransaction();
                $startedTx = true;
            }

            // 1. Block deletion if referenced by any existing campaign
            $campUsageStmt = $this->db->prepare("SELECT COUNT(*) FROM campaigns WHERE category_id = :id FOR UPDATE");
            $campUsageStmt->execute([':id' => $id]);
            if ((int)$campUsageStmt->fetchColumn() > 0) {
                if ($startedTx) {
                    $this->rollBack();
                }
                return [
                    'success' => false,
                    'blocked' => true,
                    'reason'  => 'campaigns_in_use',
                ];
            }

            // 2. Inspect and lock any historical participations referencing this category
            $partStmt = $this->db->prepare("
                SELECT id, company_id, season_year, campaign_key
                FROM company_season_participations
                WHERE category_id = :id
                FOR UPDATE
            ");
            $partStmt->execute([':id' => $id]);
            $linkedParticipations = $partStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            if (!empty($linkedParticipations)) {
                $seenDetachedKeys = [];
                $conflictCheckStmt = $this->db->prepare("
                    SELECT id
                    FROM company_season_participations
                    WHERE company_id = :comp_id
                      AND season_year = :season
                      AND campaign_key = :camp_key
                      AND category_key = 0
                      AND id != :self_id
                    LIMIT 1
                    FOR UPDATE
                ");
                foreach ($linkedParticipations as $lp) {
                    $tupleKey = (int)$lp['company_id'] . ':' . (int)$lp['season_year'] . ':' . (int)$lp['campaign_key'];
                    if (isset($seenDetachedKeys[$tupleKey])) {
                        if ($startedTx) {
                            $this->rollBack();
                        }
                        return [
                            'success'  => false,
                            'blocked'  => true,
                            'conflict' => true,
                            'reason'   => 'participation_conflict',
                        ];
                    }
                    $seenDetachedKeys[$tupleKey] = true;

                    $conflictCheckStmt->execute([
                        ':comp_id'  => (int)$lp['company_id'],
                        ':season'   => (int)$lp['season_year'],
                        ':camp_key' => (int)$lp['campaign_key'],
                        ':self_id'  => (int)$lp['id'],
                    ]);
                    if ($conflictCheckStmt->fetchColumn()) {
                        if ($startedTx) {
                            $this->rollBack();
                        }
                        return [
                            'success'  => false,
                            'blocked'  => true,
                            'conflict' => true,
                            'reason'   => 'participation_conflict',
                        ];
                    }
                }

                // Safely detach category_id = NULL (STORED category_key recalculates to 0 atomically)
                $detachStmt = $this->db->prepare("
                    UPDATE company_season_participations
                    SET category_id = NULL, updated_at = NOW()
                    WHERE category_id = :id
                ");
                $detachStmt->execute([':id' => $id]);
            }

            // 3. Delete the category itself
            $stmt = $this->db->prepare("DELETE FROM campaign_categories WHERE id = :id");
            $deleted = $stmt->execute([':id' => $id]) && $stmt->rowCount() > 0;

            if ($startedTx) {
                $this->commit();
            }

            return [
                'success'                 => $deleted,
                'blocked'                 => false,
                'detached_participations' => count($linkedParticipations),
            ];
        } catch (Throwable $e) {
            if ($startedTx && $this->db->inTransaction()) {
                $this->rollBack();
            }
            error_log('AdminCampaignCategoryRepository::deleteSafely error: ' . $e->getMessage());
            $isConflict = str_contains($e->getMessage(), 'uq_company_season_camp_cat_norm') || str_contains($e->getMessage(), '1062');
            return [
                'success'  => false,
                'blocked'  => $isConflict,
                'conflict' => $isConflict,
                'reason'   => $isConflict ? 'participation_conflict' : 'db_error',
            ];
        }
    }

    /**
     * Safe Delete: Deletes a category ONLY if zero campaigns reference it and
     * detaching historical participations creates no uniqueness conflict.
     *
     * @param int $id
     * @return bool
     */
    public function delete(int $id): bool
    {
        return $this->deleteSafely($id)['success'];
    }
}

