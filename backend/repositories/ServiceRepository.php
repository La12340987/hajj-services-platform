<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use PDO;

class ServiceRepository extends BaseRepository
{
    /**
     * Get all active platform standard services catalog with optional filters
     */
    public function getAllServices(array $filters = []): array
    {
        $sql = "SELECT id, code, name_ar, name_en, description_ar, description_en, category, icon, is_active, created_at, updated_at
                FROM services
                WHERE 1=1";
        $params = [];

        if (empty($filters['include_inactive'])) {
            $sql .= " AND is_active = 1";
        }

        if (!empty($filters['category'])) {
            $sql .= " AND category = :category";
            $params[':category'] = $filters['category'];
        }

        if (!empty($filters['service_id'])) {
            $sql .= " AND id = :service_id";
            $params[':service_id'] = (int)$filters['service_id'];
        }

        if (!empty($filters['q'])) {
            $search = '%' . trim((string)$filters['q']) . '%';
            $sql .= " AND (name_ar LIKE :q1 OR name_en LIKE :q2 OR description_ar LIKE :q3 OR description_en LIKE :q4 OR code LIKE :q5 OR category LIKE :q6)";
            $params[':q1'] = $search;
            $params[':q2'] = $search;
            $params[':q3'] = $search;
            $params[':q4'] = $search;
            $params[':q5'] = $search;
            $params[':q6'] = $search;
        }

        $sql .= " ORDER BY category ASC, id ASC";

        if (empty($params)) {
            $stmt = $this->db->query($sql);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get distinct active service categories
     */
    public function getCategories(): array
    {
        $sql = "SELECT DISTINCT category FROM services WHERE is_active = 1 AND category IS NOT NULL AND category != '' ORDER BY category ASC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Canonical public visibility SQL clause: Published + Verified = Publicly Visible.
     */
    private function publicVisibilityWhere(): string
    {
        return "c.visibility_status = 'published'
                AND EXISTS (
                    SELECT 1
                    FROM verification_records vr
                    WHERE vr.entity_type IN ('campaign', 'campaigns')
                      AND vr.entity_id = c.id
                      AND vr.status = 'verified'
                      AND vr.is_current = 1
                )";
    }

    /**
     * Get service offerings across publicly visible (Published + Verified) campaigns with optional filters
     */
    public function getPublishedCampaignServices(array $filters = []): array
    {
        $sql = "SELECT 
                    cs.id, cs.campaign_id, cs.service_id,
                    cs.is_included, cs.additional_cost,
                    cs.details_ar, cs.details_en,
                    s.code, s.name_ar, s.name_en, s.description_ar, s.description_en, s.category, s.icon,
                    c.campaign_name_ar, c.campaign_name_en, c.slug AS campaign_slug,
                    c.season_year, c.verification_summary, c.visibility_status,
                    co.name_ar AS company_name_ar, co.name_en AS company_name_en
                FROM campaign_services cs
                JOIN services s ON cs.service_id = s.id AND s.is_active = 1
                JOIN campaigns c ON cs.campaign_id = c.id
                LEFT JOIN companies co ON c.company_id = co.id
                WHERE " . $this->publicVisibilityWhere();

        $params = [];
        $sql .= $this->buildCampaignServicesFilterSql($filters, $params);
        $sql .= " ORDER BY s.category ASC, s.id ASC, c.id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Paginated service offerings across publicly visible (Published + Verified) campaigns.
     */
    public function paginatePublishedCampaignServices(array $filters = [], int $page = 1, int $perPage = 12): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(48, $perPage));
        $offset = ($page - 1) * $perPage;

        $baseFrom = "
            FROM campaign_services cs
            JOIN services s ON cs.service_id = s.id AND s.is_active = 1
            JOIN campaigns c ON cs.campaign_id = c.id
            LEFT JOIN companies co ON c.company_id = co.id
            WHERE " . $this->publicVisibilityWhere();

        $params = [];
        $filterSql = $this->buildCampaignServicesFilterSql($filters, $params);

        $countStmt = $this->db->prepare("SELECT COUNT(cs.id) {$baseFrom} {$filterSql}");
        foreach ($params as $k => $v) {
            $countStmt->bindValue($k, $v);
        }
        $countStmt->execute();
        $total = (int)$countStmt->fetchColumn();

        $items = [];
        if ($total > 0) {
            $dataSql = "
                SELECT
                    cs.id, cs.campaign_id, cs.service_id,
                    cs.is_included, cs.additional_cost,
                    cs.details_ar, cs.details_en,
                    s.code, s.name_ar, s.name_en, s.description_ar, s.description_en, s.category, s.icon,
                    c.campaign_name_ar, c.campaign_name_en, c.slug AS campaign_slug,
                    c.season_year, c.verification_summary, c.visibility_status,
                    co.name_ar AS company_name_ar, co.name_en AS company_name_en
                {$baseFrom}
                {$filterSql}
                ORDER BY s.category ASC, s.id ASC, c.id ASC
                LIMIT :limit OFFSET :offset
            ";
            $stmt = $this->db->prepare($dataSql);
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

        return [
            'items' => $items,
            'pagination' => [
                'current_page' => $page,
                'per_page'     => $perPage,
                'total_items'  => $total,
                'total_pages'  => $perPage > 0 ? (int)ceil($total / $perPage) : 0,
            ],
        ];
    }

    /**
     * Get service offerings for a publicly visible (Published + Verified) campaign
     */
    public function getByCampaignId(int $campaignId): array
    {
        $sql = "SELECT 
                    cs.id, cs.campaign_id, cs.service_id,
                    cs.is_included, cs.additional_cost,
                    cs.details_ar, cs.details_en,
                    s.code, s.name_ar, s.name_en, s.description_ar, s.description_en, s.category, s.icon,
                    c.campaign_name_ar, c.campaign_name_en, c.slug AS campaign_slug,
                    c.season_year, c.verification_summary, c.visibility_status,
                    co.name_ar AS company_name_ar, co.name_en AS company_name_en
                FROM campaign_services cs
                JOIN services s ON cs.service_id = s.id AND s.is_active = 1
                JOIN campaigns c ON cs.campaign_id = c.id
                LEFT JOIN companies co ON c.company_id = co.id
                WHERE cs.campaign_id = :campaign_id
                  AND " . $this->publicVisibilityWhere() . "
                ORDER BY s.category ASC, s.id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':campaign_id' => $campaignId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function buildCampaignServicesFilterSql(array $filters, array &$params): string
    {
        $sql = '';
        if (!empty($filters['service_id'])) {
            $sql .= " AND cs.service_id = :service_id";
            $params[':service_id'] = (int)$filters['service_id'];
        }

        if (!empty($filters['campaign_id'])) {
            $sql .= " AND cs.campaign_id = :campaign_id";
            $params[':campaign_id'] = (int)$filters['campaign_id'];
        }

        if (!empty($filters['category'])) {
            $sql .= " AND s.category = :category";
            $params[':category'] = $filters['category'];
        }

        if (isset($filters['is_included']) && $filters['is_included'] !== '') {
            $sql .= " AND cs.is_included = :is_included";
            $params[':is_included'] = (int)$filters['is_included'];
        }

        if (!empty($filters['q'])) {
            $searchTerm = '%' . trim((string)$filters['q']) . '%';
            $sql .= " AND (s.name_ar LIKE :q1 OR s.name_en LIKE :q2 OR s.description_ar LIKE :q3 OR s.description_en LIKE :q4 OR cs.details_ar LIKE :q5 OR cs.details_en LIKE :q6 OR c.campaign_name_ar LIKE :q7 OR c.campaign_name_en LIKE :q8 OR co.name_ar LIKE :q9 OR co.name_en LIKE :q10)";
            for ($i = 1; $i <= 10; $i++) {
                $params[':q' . $i] = $searchTerm;
            }
        }
        return $sql;
    }
}
