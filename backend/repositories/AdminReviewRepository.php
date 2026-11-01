<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use PDO;
use Throwable;

class AdminReviewRepository extends BaseRepository
{
    /**
     * Check whether public reviews are enabled in platform settings.
     * Respects database configuration dynamically.
     */
    public function isReviewsEnabled(): bool
    {
        try {
            $stmt = $this->db->prepare("SELECT `value` FROM settings WHERE `key` = 'reviews_enabled' LIMIT 1");
            $stmt->execute();
            $val = $stmt->fetchColumn();
            return $val !== false && ((string)$val === '1' || (int)$val === 1);
        } catch (Throwable $e) {
            error_log('AdminReviewRepository::isReviewsEnabled error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Retrieve authentic KPI counts for the Reviews & Ratings Management module.
     * Calculated strictly from authentic records in the reviews table. Zero fake data.
     *
     * @return array<string, mixed>
     */
    public function getCounts(): array
    {
        $counts = [
            'total'          => 0,
            'pending'        => 0,
            'approved'       => 0,
            'rejected'       => 0,
            'archived'       => 0,
            'avg_rating'     => null,
            'ratings_count'  => 0,
        ];

        try {
            // Aggregate query for all status counts and average rating in one efficient roundtrip
            $stmt = $this->db->query("
                SELECT 
                    COUNT(*) AS total_count,
                    SUM(CASE WHEN status = 'pending_moderation' THEN 1 ELSE 0 END) AS pending_count,
                    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) AS approved_count,
                    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) AS rejected_count,
                    SUM(CASE WHEN status = 'archived' THEN 1 ELSE 0 END) AS archived_count,
                    COUNT(rating) AS ratings_count,
                    AVG(rating) AS avg_rating
                FROM reviews
            ");

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $counts['total'] = (int)($row['total_count'] ?? 0);
                $counts['pending'] = (int)($row['pending_count'] ?? 0);
                $counts['approved'] = (int)($row['approved_count'] ?? 0);
                $counts['rejected'] = (int)($row['rejected_count'] ?? 0);
                $counts['archived'] = (int)($row['archived_count'] ?? 0);
                $counts['ratings_count'] = (int)($row['ratings_count'] ?? 0);
                $counts['avg_rating'] = $row['avg_rating'] !== null ? round((float)$row['avg_rating'], 1) : null;
            }
        } catch (Throwable $e) {
            error_log('AdminReviewRepository::getCounts error: ' . $e->getMessage());
        }

        return $counts;
    }

    /**
     * Retrieve authentic list of campaigns for the filter dropdown.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCampaignsList(): array
    {
        try {
            $stmt = $this->db->query("
                SELECT id, campaign_name_ar, campaign_name_en, permit_number 
                FROM campaigns 
                ORDER BY campaign_name_ar ASC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('AdminReviewRepository::getCampaignsList error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Find reviews with administrative filtering, search, pagination, and relations.
     * Joins users, campaigns, companies, and moderator user efficiently.
     *
     * @param array<string, mixed> $filters
     * @param int $page
     * @param int $perPage
     * @return array<string, mixed>
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $page = max(1, $page);
        $perPage = max(1, $perPage);
        $offset = ($page - 1) * $perPage;

        $where = [];
        $params = [];

        // 1. Text search across real fields only
        if (!empty($filters['search'])) {
            $search = '%' . trim((string)$filters['search']) . '%';
            $where[] = "(
                r.review_title LIKE :search1 
                OR r.review_text LIKE :search2 
                OR u.full_name LIKE :search3 
                OR u.email LIKE :search4 
                OR c.campaign_name_ar LIKE :search5 
                OR c.campaign_name_en LIKE :search6 
                OR co.name_ar LIKE :search7 
                OR co.name_en LIKE :search8
            )";
            $params[':search1'] = $search;
            $params[':search2'] = $search;
            $params[':search3'] = $search;
            $params[':search4'] = $search;
            $params[':search5'] = $search;
            $params[':search6'] = $search;
            $params[':search7'] = $search;
            $params[':search8'] = $search;
        }

        // 2. Campaign filter
        if (!empty($filters['campaign_id']) && $filters['campaign_id'] !== 'all') {
            $where[] = "r.campaign_id = :campaign_id";
            $params[':campaign_id'] = (int)$filters['campaign_id'];
        }

        // 3. Status filter (whitelist check)
        $allowedStatuses = ['pending_moderation', 'approved', 'rejected', 'archived'];
        if (!empty($filters['status']) && in_array($filters['status'], $allowedStatuses, true)) {
            $where[] = "r.status = :status";
            $params[':status'] = $filters['status'];
        }

        // 4. Rating filter (1-5)
        if (!empty($filters['rating']) && $filters['rating'] !== 'all') {
            $ratingVal = (int)$filters['rating'];
            if ($ratingVal >= 1 && $ratingVal <= 5) {
                $where[] = "r.rating = :rating";
                $params[':rating'] = $ratingVal;
            }
        }

        // 5. Date period filter
        if (!empty($filters['date_range']) && $filters['date_range'] !== 'all') {
            switch ($filters['date_range']) {
                case 'today':
                    $where[] = "r.created_at >= CURDATE()";
                    break;
                case '7days':
                    $where[] = "r.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
                    break;
                case '30days':
                    $where[] = "r.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
                    break;
                case 'season':
                    $where[] = "c.season_year = 2026";
                    break;
            }
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $total = 0;
        $items = [];

        try {
            // Count query
            $countSql = "
                SELECT COUNT(r.id) 
                FROM reviews r
                JOIN users u ON r.user_id = u.id
                JOIN campaigns c ON r.campaign_id = c.id
                LEFT JOIN companies co ON c.company_id = co.id
                {$whereClause}
            ";
            $countStmt = $this->db->prepare($countSql);
            foreach ($params as $k => $v) {
                $countStmt->bindValue($k, $v);
            }
            $countStmt->execute();
            $total = (int)$countStmt->fetchColumn();

            // Dataset query with relations
            if ($total > 0) {
                $dataSql = "
                    SELECT 
                        r.id,
                        r.user_id,
                        r.campaign_id,
                        r.rating,
                        r.review_title,
                        r.review_text,
                        r.status,
                        r.is_verified_experience,
                        r.verification_status,
                        r.moderated_by,
                        r.moderated_at,
                        r.created_at,
                        r.updated_at,
                        u.full_name AS user_name,
                        u.email AS user_email,
                        ro.name AS user_role,
                        ro.display_name_ar AS user_role_name_ar,
                        ro.display_name_en AS user_role_name_en,
                        c.campaign_name_ar,
                        c.campaign_name_en,
                        c.permit_number AS campaign_permit_number,
                        c.slug AS campaign_slug,
                        co.id AS company_id,
                        co.name_ar AS company_name_ar,
                        co.name_en AS company_name_en,
                        mod_u.full_name AS moderator_name
                    FROM reviews r
                    JOIN users u ON r.user_id = u.id
                    LEFT JOIN roles ro ON u.role_id = ro.id
                    JOIN campaigns c ON r.campaign_id = c.id
                    LEFT JOIN companies co ON c.company_id = co.id
                    LEFT JOIN users mod_u ON r.moderated_by = mod_u.id
                    {$whereClause}
                    ORDER BY r.created_at DESC
                    LIMIT :limit OFFSET :offset
                ";
                $dataStmt = $this->db->prepare($dataSql);
                foreach ($params as $k => $v) {
                    $dataStmt->bindValue($k, $v);
                }
                $dataStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
                $dataStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
                $dataStmt->execute();

                $items = $dataStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            }
        } catch (Throwable $e) {
            error_log('AdminReviewRepository::paginate error: ' . $e->getMessage());
        }

        $totalPages = $perPage > 0 ? (int)ceil($total / $perPage) : 0;

        return [
            'items'      => $items,
            'total'      => $total,
            'page'       => $page,
            'perPage'    => $perPage,
            'totalPages' => $totalPages,
        ];
    }

    /**
     * Retrieve single review record with all relations.
     *
     * @param int $id
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        try {
            $sql = "
                SELECT 
                    r.id,
                    r.user_id,
                    r.campaign_id,
                    r.rating,
                    r.review_title,
                    r.review_text,
                    r.status,
                    r.is_verified_experience,
                    r.verification_status,
                    r.moderated_by,
                    r.moderated_at,
                    r.created_at,
                    r.updated_at,
                    u.full_name AS user_name,
                    u.email AS user_email,
                    ro.name AS user_role,
                    ro.display_name_ar AS user_role_name_ar,
                    ro.display_name_en AS user_role_name_en,
                    c.campaign_name_ar,
                    c.campaign_name_en,
                    c.permit_number AS campaign_permit_number,
                    c.slug AS campaign_slug,
                    co.id AS company_id,
                    co.name_ar AS company_name_ar,
                    co.name_en AS company_name_en,
                    mod_u.full_name AS moderator_name
                FROM reviews r
                JOIN users u ON r.user_id = u.id
                LEFT JOIN roles ro ON u.role_id = ro.id
                JOIN campaigns c ON r.campaign_id = c.id
                LEFT JOIN companies co ON c.company_id = co.id
                LEFT JOIN users mod_u ON r.moderated_by = mod_u.id
                WHERE r.id = :id
                LIMIT 1
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            error_log('AdminReviewRepository::findById error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Retrieve audit log entries for a specific review record.
     *
     * @param int $reviewId
     * @return array<int, array<string, mixed>>
     */
    public function getAuditLogsForReview(int $reviewId): array
    {
        try {
            $sql = "
                SELECT 
                    al.id,
                    al.actor_user_id,
                    al.action,
                    al.old_values,
                    al.new_values,
                    al.ip_address,
                    al.user_agent,
                    al.created_at,
                    u.full_name AS actor_name
                FROM audit_logs al
                LEFT JOIN users u ON al.actor_user_id = u.id
                WHERE al.entity_type = 'reviews' AND al.entity_id = :review_id
                ORDER BY al.created_at DESC
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':review_id' => $reviewId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('AdminReviewRepository::getAuditLogsForReview error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Update review moderation status with strict transactional audit logging.
     * No hard delete is allowed. Lifecycle state mutations only.
     *
     * @param int $reviewId
     * @param string $newStatus Allowed: 'pending_moderation', 'approved', 'rejected', 'archived'
     * @param int $adminUserId
     * @param string|null $ipAddress
     * @param string|null $userAgent
     * @return bool
     */
    public function updateStatus(
        int $reviewId, 
        string $newStatus, 
        int $adminUserId, 
        ?string $ipAddress = null, 
        ?string $userAgent = null
    ): bool {
        $allowedStatuses = ['pending_moderation', 'approved', 'rejected', 'archived'];
        if (!in_array($newStatus, $allowedStatuses, true)) {
            return false;
        }

        try {
            $this->beginTransaction();

            // Fetch current review state for immutable audit diff
            $stmt = $this->db->prepare("SELECT `status` FROM reviews WHERE id = :id FOR UPDATE");
            $stmt->execute([':id' => $reviewId]);
            $oldStatus = $stmt->fetchColumn();

            if ($oldStatus === false) {
                $this->rollBack();
                return false;
            }

            // Update review record
            $updateStmt = $this->db->prepare("
                UPDATE reviews 
                SET `status` = :status, 
                    `moderated_by` = :moderated_by, 
                    `moderated_at` = NOW(), 
                    `updated_at` = NOW() 
                WHERE id = :id
            ");
            $updateStmt->execute([
                ':status'       => $newStatus,
                ':moderated_by' => $adminUserId,
                ':id'           => $reviewId,
            ]);

            // Map audit action string
            $actionMap = [
                'approved'           => 'review_approved',
                'rejected'           => 'review_rejected',
                'archived'           => 'review_archived',
                'pending_moderation' => 'review_restored',
            ];
            $action = $actionMap[$newStatus] ?? 'review_status_updated';

            // Insert into audit_logs table
            $auditStmt = $this->db->prepare("
                INSERT INTO audit_logs (
                    actor_user_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent, created_at
                ) VALUES (
                    :actor_user_id, :action, 'reviews', :entity_id, :old_values, :new_values, :ip_address, :user_agent, NOW()
                )
            ");

            $auditStmt->execute([
                ':actor_user_id' => $adminUserId,
                ':action'        => $action,
                ':entity_id'     => $reviewId,
                ':old_values'    => json_encode(['status' => $oldStatus], JSON_UNESCAPED_UNICODE),
                ':new_values'    => json_encode(['status' => $newStatus, 'moderated_by' => $adminUserId], JSON_UNESCAPED_UNICODE),
                ':ip_address'    => $ipAddress,
                ':user_agent'    => $userAgent ? mb_substr($userAgent, 0, 255) : null,
            ]);

            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollBack();
            error_log('AdminReviewRepository::updateStatus error: ' . $e->getMessage());
            return false;
        }
    }
}
