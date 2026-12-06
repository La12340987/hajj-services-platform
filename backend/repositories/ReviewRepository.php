<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use PDO;
use PDOException;
use Throwable;

/**
 * Canonical Public & Pilgrim Reviews Repository
 * Reuses the existing `reviews` table and Admin moderation lifecycle:
 * status ENUM('pending_moderation', 'approved', 'rejected', 'archived')
 * verification_status ENUM('unverified', 'verified', 'rejected')
 */
class ReviewRepository extends BaseRepository
{
    public function isReviewsEnabled(): bool
    {
        try {
            $stmt = $this->db->prepare("SELECT `value` FROM settings WHERE `key` = 'reviews_enabled' LIMIT 1");
            $stmt->execute();
            $val = $stmt->fetchColumn();
            return $val !== false && ((string)$val === '1' || (int)$val === 1);
        } catch (Throwable $e) {
            error_log('ReviewRepository::isReviewsEnabled error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Enforces canonical public visibility policy: Published + Verified = Publicly Visible.
     */
    public function isCampaignPubliclyVisible(int $campaignId): bool
    {
        $stmt = $this->db->prepare("
            SELECT 1
            FROM campaigns c
            WHERE c.id = :id
              AND c.visibility_status = 'published'
              AND EXISTS (
                  SELECT 1
                  FROM verification_records vr
                  WHERE vr.entity_type IN ('campaign', 'campaigns')
                    AND vr.entity_id = c.id
                    AND vr.status = 'verified'
                    AND vr.is_current = 1
              )
            LIMIT 1
        ");
        $stmt->execute([':id' => $campaignId]);
        return $stmt->fetchColumn() !== false;
    }

    /**
     * Check whether a user is associated as a representative/owner of the campaign or its company.
     */
    public function isRepresentativeForCampaign(int $userId, int $campaignId): bool
    {
        $stmt = $this->db->prepare("
            SELECT 1
            FROM campaigns c
            LEFT JOIN companies co ON co.id = c.company_id
            LEFT JOIN campaign_submissions cs ON cs.campaign_id = c.id
            WHERE c.id = :campaign_id
              AND (co.representative_id = :uid1 OR cs.representative_id = :uid2)
            LIMIT 1
        ");
        $stmt->execute([
            ':campaign_id' => $campaignId,
            ':uid1'        => $userId,
            ':uid2'        => $userId,
        ]);
        return $stmt->fetchColumn() !== false;
    }

    /**
     * Aggregate summary strictly from APPROVED reviews of a campaign.
     *
     * @return array{average_rating: ?float, approved_count: int, distribution: array<int, array{stars: int, count: int, percentage: float}>}
     */
    public function getApprovedSummary(int $campaignId): array
    {
        $stmt = $this->db->prepare("
            SELECT
                COUNT(*) AS approved_count,
                AVG(rating) AS avg_rating,
                SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) AS r5,
                SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) AS r4,
                SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) AS r3,
                SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) AS r2,
                SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) AS r1
            FROM reviews
            WHERE campaign_id = :campaign_id
              AND status = 'approved'
        ");
        $stmt->execute([':campaign_id' => $campaignId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $count = (int)($row['approved_count'] ?? 0);
        $avg = ($count > 0 && isset($row['avg_rating']) && $row['avg_rating'] !== null)
            ? round((float)$row['avg_rating'], 1)
            : null;

        $distribution = [];
        for ($star = 5; $star >= 1; $star--) {
            $starCount = (int)($row['r' . $star] ?? 0);
            $pct = $count > 0 ? round(($starCount / $count) * 100, 1) : 0.0;
            $distribution[$star] = [
                'stars'      => $star,
                'count'      => $starCount,
                'percentage' => $pct,
            ];
        }

        return [
            'average_rating' => $avg,
            'approved_count' => $count,
            'distribution'   => $distribution,
        ];
    }

    /**
     * Paginated approved reviews for public display.
     * Exposes ONLY non-sensitive public reviewer fields (never email, phone, national_id, etc.).
     *
     * @return array{items: array<int, array<string, mixed>>, pagination: array<string, int>}
     */
    public function getApprovedByCampaign(int $campaignId, int $page = 1, int $perPage = 10): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $offset = ($page - 1) * $perPage;

        $countStmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM reviews
            WHERE campaign_id = :campaign_id
              AND status = 'approved'
        ");
        $countStmt->execute([':campaign_id' => $campaignId]);
        $total = (int)$countStmt->fetchColumn();

        $items = [];
        if ($total > 0) {
            $stmt = $this->db->prepare("
                SELECT
                    r.id,
                    r.campaign_id,
                    r.rating,
                    r.review_title,
                    r.review_text,
                    r.status,
                    r.is_verified_experience,
                    r.verification_status,
                    r.created_at,
                    r.updated_at,
                    u.full_name AS reviewer_name
                FROM reviews r
                JOIN users u ON u.id = r.user_id
                WHERE r.campaign_id = :campaign_id
                  AND r.status = 'approved'
                ORDER BY r.created_at DESC, r.id DESC
                LIMIT :limit OFFSET :offset
            ");
            $stmt->bindValue(':campaign_id', $campaignId, PDO::PARAM_INT);
            $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();

            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
                $items[] = $this->sanitizePublicRow($row);
            }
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

    public function findUserReviewForCampaign(int $userId, int $campaignId): ?array
    {
        $stmt = $this->db->prepare("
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
                r.moderated_at,
                r.created_at,
                r.updated_at,
                u.full_name AS reviewer_name
            FROM reviews r
            JOIN users u ON u.id = r.user_id
            WHERE r.user_id = :user_id
              AND r.campaign_id = :campaign_id
            LIMIT 1
        ");
        $stmt->execute([
            ':user_id'     => $userId,
            ':campaign_id' => $campaignId,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->sanitizeOwnRow($row) : null;
    }

    public function findRawById(int $reviewId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                r.*,
                u.full_name AS reviewer_name
            FROM reviews r
            JOIN users u ON u.id = r.user_id
            WHERE r.id = :id
            LIMIT 1
        ");
        $stmt->execute([':id' => $reviewId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Insert a new review strictly into `pending_moderation` with `is_verified_experience = 0`.
     */
    public function create(
        int $userId,
        int $campaignId,
        int $rating,
        ?string $title,
        string $text,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): array {
        try {
            $this->beginTransaction();

            $stmt = $this->db->prepare("
                INSERT INTO reviews (
                    user_id, campaign_id, rating, review_title, review_text,
                    status, is_verified_experience, verification_status,
                    created_at, updated_at
                ) VALUES (
                    :user_id, :campaign_id, :rating, :review_title, :review_text,
                    'pending_moderation', 0, 'unverified',
                    NOW(), NOW()
                )
            ");
            $stmt->execute([
                ':user_id'      => $userId,
                ':campaign_id'  => $campaignId,
                ':rating'       => $rating,
                ':review_title' => ($title !== null && trim($title) !== '') ? trim($title) : null,
                ':review_text'  => trim($text),
            ]);

            $reviewId = (int)$this->db->lastInsertId();

            $this->writeAuditLog(
                $userId,
                'review_submitted',
                $reviewId,
                null,
                [
                    'campaign_id' => $campaignId,
                    'rating'      => $rating,
                    'status'      => 'pending_moderation',
                ],
                $ipAddress,
                $userAgent
            );

            $this->commit();

            // Notify admins cleanly (best-effort)
            try {
                $notifRepo = new NotificationRepository();
                $notifRepo->notifyAdmins(
                    'review_submitted',
                    'تقييم حملة جديد بانتظار المراجعة',
                    "تم إرسال تقييم جديد ({$rating}/5) لإحدى الحملات وهو بانتظار الإشراف الإداري.",
                    'website/admin/reviews/view.php?id=' . $reviewId,
                    'reviews',
                    $reviewId,
                    $userId
                );
            } catch (Throwable $ne) {
                error_log('ReviewRepository::create notifyAdmins failed: ' . $ne->getMessage());
            }

            $created = $this->findUserReviewForCampaign($userId, $campaignId);
            return [
                'success' => true,
                'review'  => $created,
                'code'    => 201,
            ];
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->rollBack();
            }
            if ((string)$e->getCode() === '23000') {
                return [
                    'success' => false,
                    'error'   => __('reviews.err_duplicate'),
                    'code'    => 409,
                ];
            }
            error_log('ReviewRepository::create PDO error: ' . $e->getMessage());
            return [
                'success' => false,
                'error'   => __('reviews.err_save_failed'),
                'code'    => 500,
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->rollBack();
            }
            error_log('ReviewRepository::create error: ' . $e->getMessage());
            return [
                'success' => false,
                'error'   => __('reviews.err_save_failed'),
                'code'    => 500,
            ];
        }
    }

    /**
     * Update an existing review owned by $userId.
     * Any material change returns the review to `pending_moderation` for Admin re-moderation.
     */
    public function updateOwn(
        int $reviewId,
        int $userId,
        int $rating,
        ?string $title,
        string $text,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): array {
        $existing = $this->findRawById($reviewId);
        if (!$existing) {
            return ['success' => false, 'error' => __('reviews.err_not_found'), 'code' => 404];
        }
        if ((int)$existing['user_id'] !== $userId) {
            return ['success' => false, 'error' => __('reviews.err_forbidden'), 'code' => 403];
        }
        if ((string)$existing['status'] === 'archived') {
            return ['success' => false, 'error' => __('reviews.err_archived_locked'), 'code' => 422];
        }

        $cleanTitle = ($title !== null && trim($title) !== '') ? trim($title) : null;
        $cleanText = trim($text);
        $oldTitle = $existing['review_title'] !== null ? trim((string)$existing['review_title']) : null;
        $oldText = trim((string)$existing['review_text']);

        $materialChange = (
            (int)$existing['rating'] !== $rating ||
            $oldTitle !== $cleanTitle ||
            $oldText !== $cleanText
        );

        $nextStatus = $materialChange ? 'pending_moderation' : (string)$existing['status'];

        try {
            $this->beginTransaction();

            $stmt = $this->db->prepare("
                UPDATE reviews
                SET rating = :rating,
                    review_title = :review_title,
                    review_text = :review_text,
                    status = :status,
                    moderated_by = CASE WHEN :reset_mod1 = 1 THEN NULL ELSE moderated_by END,
                    moderated_at = CASE WHEN :reset_mod2 = 1 THEN NULL ELSE moderated_at END,
                    updated_at = NOW()
                WHERE id = :id AND user_id = :user_id
            ");
            $stmt->execute([
                ':rating'       => $rating,
                ':review_title' => $cleanTitle,
                ':review_text'  => $cleanText,
                ':status'       => $nextStatus,
                ':reset_mod1'   => $materialChange ? 1 : 0,
                ':reset_mod2'   => $materialChange ? 1 : 0,
                ':id'           => $reviewId,
                ':user_id'      => $userId,
            ]);

            $this->writeAuditLog(
                $userId,
                'review_updated',
                $reviewId,
                [
                    'rating' => (int)$existing['rating'],
                    'status' => (string)$existing['status'],
                ],
                [
                    'rating'          => $rating,
                    'status'          => $nextStatus,
                    'material_change' => $materialChange,
                ],
                $ipAddress,
                $userAgent
            );

            $this->commit();

            $updated = $this->findRawById($reviewId);
            return [
                'success'          => true,
                'review'           => $updated ? $this->sanitizeOwnRow($updated) : null,
                'remoderation'     => $materialChange,
                'code'             => 200,
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->rollBack();
            }
            error_log('ReviewRepository::updateOwn error: ' . $e->getMessage());
            return ['success' => false, 'error' => __('reviews.err_save_failed'), 'code' => 500];
        }
    }

    /**
     * Delete a review strictly owned by $userId.
     */
    public function deleteOwn(
        int $reviewId,
        int $userId,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): array {
        $existing = $this->findRawById($reviewId);
        if (!$existing) {
            return ['success' => false, 'error' => __('reviews.err_not_found'), 'code' => 404];
        }
        if ((int)$existing['user_id'] !== $userId) {
            return ['success' => false, 'error' => __('reviews.err_forbidden'), 'code' => 403];
        }

        try {
            $this->beginTransaction();

            $stmt = $this->db->prepare("DELETE FROM reviews WHERE id = :id AND user_id = :user_id");
            $stmt->execute([
                ':id'      => $reviewId,
                ':user_id' => $userId,
            ]);

            $this->writeAuditLog(
                $userId,
                'review_deleted',
                $reviewId,
                [
                    'campaign_id' => (int)$existing['campaign_id'],
                    'rating'      => (int)$existing['rating'],
                    'status'      => (string)$existing['status'],
                ],
                null,
                $ipAddress,
                $userAgent
            );

            $this->commit();
            return ['success' => true, 'code' => 200];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->rollBack();
            }
            error_log('ReviewRepository::deleteOwn error: ' . $e->getMessage());
            return ['success' => false, 'error' => __('reviews.err_delete_failed'), 'code' => 500];
        }
    }

    private function sanitizePublicRow(array $row): array
    {
        return [
            'id'                     => (int)$row['id'],
            'campaign_id'            => (int)$row['campaign_id'],
            'reviewer_name'          => $this->maskDisplayName((string)($row['reviewer_name'] ?? '')),
            'rating'                 => (int)$row['rating'],
            'review_title'           => $row['review_title'] !== null ? (string)$row['review_title'] : null,
            'review_text'            => (string)$row['review_text'],
            'status'                 => (string)$row['status'],
            'is_verified_experience' => (int)($row['is_verified_experience'] ?? 0) === 1,
            'verification_status'    => (string)($row['verification_status'] ?? 'unverified'),
            'created_at'             => $row['created_at'] ?? null,
            'updated_at'             => $row['updated_at'] ?? null,
        ];
    }

    private function sanitizeOwnRow(array $row): array
    {
        $status = (string)$row['status'];
        return [
            'id'                     => (int)$row['id'],
            'campaign_id'            => (int)$row['campaign_id'],
            'reviewer_name'          => (string)($row['reviewer_name'] ?? ''),
            'rating'                 => (int)$row['rating'],
            'review_title'           => $row['review_title'] !== null ? (string)$row['review_title'] : null,
            'review_text'            => (string)$row['review_text'],
            'status'                 => $status,
            'is_verified_experience' => (int)($row['is_verified_experience'] ?? 0) === 1,
            'verification_status'    => (string)($row['verification_status'] ?? 'unverified'),
            'can_edit'               => $status !== 'archived',
            'can_delete'             => true,
            'created_at'             => $row['created_at'] ?? null,
            'updated_at'             => $row['updated_at'] ?? null,
        ];
    }

    /**
     * Public display name without leaking private identifiers (email, phone, national ID).
     */
    private function maskDisplayName(string $fullName): string
    {
        $trimmed = trim($fullName);
        if ($trimmed === '') {
            return __('reviews.anonymous_pilgrim');
        }
        $parts = preg_split('/\s+/u', $trimmed) ?: [];
        if (count($parts) <= 1) {
            return $parts[0];
        }
        $first = $parts[0];
        $lastInitial = mb_substr($parts[count($parts) - 1], 0, 1);
        return $first . ' ' . $lastInitial . '.';
    }

    private function writeAuditLog(
        ?int $actorUserId,
        string $action,
        int $reviewId,
        ?array $oldValues,
        ?array $newValues,
        ?string $ipAddress,
        ?string $userAgent
    ): void {
        $stmt = $this->db->prepare("
            INSERT INTO audit_logs (
                actor_user_id, action, entity_type, entity_id,
                old_values, new_values, ip_address, user_agent, created_at
            ) VALUES (
                :actor_user_id, :action, 'reviews', :entity_id,
                :old_values, :new_values, :ip_address, :user_agent, NOW()
            )
        ");
        $stmt->execute([
            ':actor_user_id' => $actorUserId,
            ':action'        => $action,
            ':entity_id'     => $reviewId,
            ':old_values'    => $oldValues !== null ? json_encode($oldValues, JSON_UNESCAPED_UNICODE) : null,
            ':new_values'    => $newValues !== null ? json_encode($newValues, JSON_UNESCAPED_UNICODE) : null,
            ':ip_address'    => $ipAddress,
            ':user_agent'    => $userAgent ? mb_substr($userAgent, 0, 255) : null,
        ]);
    }
}
