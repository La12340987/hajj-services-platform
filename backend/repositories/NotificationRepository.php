<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use HajjPlatform\Core\Database;
use PDO;

class NotificationRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * Create a notification record.
     */
    public function create(array $data): int
    {
        $sql = "
            INSERT INTO notifications (
                recipient_user_id, type, title, message, actor_user_id,
                entity_type, entity_id, action_url, read_at, created_at
            ) VALUES (
                :recipient_user_id, :type, :title, :message, :actor_user_id,
                :entity_type, :entity_id, :action_url, NULL, NOW()
            )
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':recipient_user_id' => (int)$data['recipient_user_id'],
            ':type'              => (string)$data['type'],
            ':title'             => mb_substr((string)$data['title'], 0, 255),
            ':message'           => (string)$data['message'],
            ':actor_user_id'     => !empty($data['actor_user_id']) ? (int)$data['actor_user_id'] : null,
            ':entity_type'       => !empty($data['entity_type']) ? mb_substr((string)$data['entity_type'], 0, 60) : null,
            ':entity_id'         => !empty($data['entity_id']) ? (int)$data['entity_id'] : null,
            ':action_url'        => !empty($data['action_url']) ? mb_substr((string)$data['action_url'], 0, 255) : null,
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Notify a specific user.
     */
    public function notifyUser(
        int $recipientUserId,
        string $type,
        string $title,
        string $message,
        ?string $actionUrl = null,
        ?string $entityType = null,
        ?int $entityId = null,
        ?int $actorUserId = null
    ): int {
        return $this->create([
            'recipient_user_id' => $recipientUserId,
            'type'              => $type,
            'title'             => $title,
            'message'           => $message,
            'action_url'        => $actionUrl,
            'entity_type'       => $entityType,
            'entity_id'         => $entityId,
            'actor_user_id'     => $actorUserId,
        ]);
    }

    /**
     * Notify all active General Administrators.
     */
    public function notifyAdmins(
        string $type,
        string $title,
        string $message,
        ?string $actionUrl = null,
        ?string $entityType = null,
        ?int $entityId = null,
        ?int $actorUserId = null
    ): int {
        $stmt = $this->pdo->query("
            SELECT u.id FROM users u
            JOIN roles r ON u.role_id = r.id
            WHERE r.name = 'admin' AND u.is_active = 1
        ");
        $adminIds = $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];

        $createdCount = 0;
        foreach ($adminIds as $adminId) {
            $this->create([
                'recipient_user_id' => (int)$adminId,
                'type'              => $type,
                'title'             => $title,
                'message'           => $message,
                'action_url'        => $actionUrl,
                'entity_type'       => $entityType,
                'entity_id'         => $entityId,
                'actor_user_id'     => $actorUserId,
            ]);
            $createdCount++;
        }

        return $createdCount;
    }

    /**
     * Count unread notifications for a user.
     */
    public function getUnreadCount(int $recipientUserId): int
    {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) FROM notifications
            WHERE recipient_user_id = :uid AND read_at IS NULL
        ");
        $stmt->execute([':uid' => $recipientUserId]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Get the latest notifications for header dropdown (e.g. 6-8 items).
     */
    public function getLatest(int $recipientUserId, int $limit = 8): array
    {
        $limit = max(1, min(20, $limit));
        $stmt = $this->pdo->prepare("
            SELECT * FROM notifications
            WHERE recipient_user_id = :uid
            ORDER BY created_at DESC
            LIMIT {$limit}
        ");
        $stmt->execute([':uid' => $recipientUserId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Find a notification by ID enforcing recipient ownership.
     */
    public function getById(int $id, int $recipientUserId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT * FROM notifications
            WHERE id = :id AND recipient_user_id = :uid
            LIMIT 1
        ");
        $stmt->execute([
            ':id'  => $id,
            ':uid' => $recipientUserId,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Mark a single notification as read (with recipient validation).
     */
    public function markAsRead(int $id, int $recipientUserId): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE notifications
            SET read_at = NOW()
            WHERE id = :id AND recipient_user_id = :uid AND read_at IS NULL
        ");
        return $stmt->execute([
            ':id'  => $id,
            ':uid' => $recipientUserId,
        ]);
    }

    /**
     * Mark all unread notifications as read for a recipient.
     */
    public function markAllAsRead(int $recipientUserId): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE notifications
            SET read_at = NOW()
            WHERE recipient_user_id = :uid AND read_at IS NULL
        ");
        return $stmt->execute([':uid' => $recipientUserId]);
    }

    /**
     * Fetch paginated notifications with optional status, type, and date filters.
     */
    public function getPaginated(int $recipientUserId, array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = ['recipient_user_id = :uid'];
        $params = [':uid' => $recipientUserId];

        $status = $filters['status'] ?? 'all';
        if ($status === 'unread') {
            $where[] = 'read_at IS NULL';
        } elseif ($status === 'read') {
            $where[] = 'read_at IS NOT NULL';
        }

        if (!empty($filters['type'])) {
            $where[] = 'type = :type';
            $params[':type'] = (string)$filters['type'];
        }

        if (!empty($filters['date'])) {
            $where[] = 'DATE(created_at) = :date';
            $params[':date'] = (string)$filters['date'];
        }

        $whereClause = implode(' AND ', $where);

        // Count total
        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM notifications WHERE {$whereClause}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        // Fetch items
        $dataStmt = $this->pdo->prepare("
            SELECT * FROM notifications
            WHERE {$whereClause}
            ORDER BY created_at DESC
            LIMIT {$perPage} OFFSET {$offset}
        ");
        $dataStmt->execute($params);
        $items = $dataStmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'items'       => $items,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => (int)ceil($total / $perPage),
        ];
    }
}

