<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use PDO;

class FavoriteRepository extends BaseRepository
{
    /**
     * Retrieve all favorited published campaigns for a user
     */
    public function listFavorites(int $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT 
                f.id AS favorite_id,
                f.created_at AS favorited_at,
                c.id,
                c.company_id,
                c.campaign_name_ar,
                c.campaign_name_en,
                c.slug,
                c.season_year,
                c.price,
                c.price_currency,
                c.price_status,
                c.permit_number,
                c.permit_number_status,
                c.city,
                c.visibility_status,
                c.verification_summary,
                c.featured_image_url,
                comp.name_ar AS company_name_ar,
                comp.name_en AS company_name_en
            FROM favorites f
            JOIN campaigns c ON f.campaign_id = c.id
            JOIN companies comp ON c.company_id = comp.id
            WHERE f.user_id = :user_id 
              AND c.visibility_status = 'published'
            ORDER BY f.created_at DESC
        ");
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Check if a specific published campaign is favorited by user
     */
    public function isFavorite(int $userId, int $campaignId): bool
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM favorites 
            WHERE user_id = :user_id AND campaign_id = :campaign_id
        ");
        $stmt->execute([':user_id' => $userId, ':campaign_id' => $campaignId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Add a published campaign to user's favorites list (idempotent)
     */
    public function addFavorite(int $userId, int $campaignId): bool
    {
        // 1. Ensure campaign exists and is published
        $checkStmt = $this->db->prepare("
            SELECT id FROM campaigns 
            WHERE id = :id AND visibility_status = 'published' 
            LIMIT 1
        ");
        $checkStmt->execute([':id' => $campaignId]);
        if (!$checkStmt->fetchColumn()) {
            return false;
        }

        // 2. Insert or ignore duplicate
        $stmt = $this->db->prepare("
            INSERT IGNORE INTO favorites (user_id, campaign_id, created_at)
            VALUES (:user_id, :campaign_id, NOW())
        ");
        return $stmt->execute([':user_id' => $userId, ':campaign_id' => $campaignId]);
    }

    /**
     * Remove campaign from user's favorites
     */
    public function removeFavorite(int $userId, int $campaignId): bool
    {
        $stmt = $this->db->prepare("
            DELETE FROM favorites 
            WHERE user_id = :user_id AND campaign_id = :campaign_id
        ");
        $stmt->execute([':user_id' => $userId, ':campaign_id' => $campaignId]);
        return $stmt->rowCount() > 0;
    }
}
