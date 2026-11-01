<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use PDO;

class ServiceRepository extends BaseRepository
{
    /**
     * Get all active platform standard services catalog
     */
    public function getAllServices(): array
    {
        $sql = "SELECT id, code, name_ar, name_en, category, icon, created_at 
                FROM services 
                ORDER BY category ASC, id ASC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get service offerings for a published campaign
     */
    public function getByCampaignId(int $campaignId): array
    {
        $sql = "SELECT 
                    cs.id, cs.campaign_id, cs.service_id,
                    cs.is_included, cs.additional_cost,
                    cs.details_ar, cs.details_en,
                    s.code, s.name_ar, s.name_en, s.category, s.icon
                FROM campaign_services cs
                JOIN services s ON cs.service_id = s.id
                JOIN campaigns c ON cs.campaign_id = c.id
                WHERE cs.campaign_id = :campaign_id 
                  AND c.visibility_status = 'published'
                ORDER BY s.category ASC, s.id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':campaign_id' => $campaignId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}