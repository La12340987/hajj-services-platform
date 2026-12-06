<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use PDO;
use Throwable;

class AdminMessageRepository extends BaseRepository
{
    /**
     * Get paginated messages for Admin Inbox with filtering & search
     */
    public function getMessages(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $where = [];
        $params = [];

        // Status filter (default to all non-archived unless specifically requested)
        $status = trim((string)($filters['status'] ?? ''));
        if ($status !== '' && $status !== 'all') {
            $where[] = "cm.status = :status";
            $params[':status'] = $status;
        } elseif ($status === '') {
            // Default: show everything except archived
            $where[] = "cm.status != 'archived'";
        }

        // Message Type filter
        $type = trim((string)($filters['type'] ?? ''));
        if ($type !== '' && $type !== 'all') {
            $where[] = "cm.message_type = :type";
            $params[':type'] = $type;
        }

        // Date filter (YYYY-MM-DD)
        $date = trim((string)($filters['date'] ?? ''));
        if ($date !== '') {
            $where[] = "DATE(cm.created_at) = :date";
            $params[':date'] = $date;
        }

        // Search filter (name, email, subject, phone)
        $search = trim((string)($filters['search'] ?? ''));
        if ($search !== '') {
            $where[] = "(cm.name LIKE :search_name OR cm.email LIKE :search_email OR cm.subject LIKE :search_subj OR cm.phone LIKE :search_phone)";
            $q = '%' . $search . '%';
            $params[':search_name'] = $q;
            $params[':search_email'] = $q;
            $params[':search_subj'] = $q;
            $params[':search_phone'] = $q;
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        // Count total matching
        $countSql = "SELECT COUNT(*) FROM contact_messages cm {$whereClause}";
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $totalPages = max(1, (int)ceil($total / $perPage));
        $page = min(max(1, $page), $totalPages);
        $offset = ($page - 1) * $perPage;

        // Fetch records
        $sql = "SELECT cm.*
                FROM contact_messages cm
                {$whereClause}
                ORDER BY cm.created_at DESC, cm.id DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
            'has_prev' => $page > 1,
            'has_next' => $page < $totalPages
        ];
    }

    /**
     * Get single message by ID
     */
    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM contact_messages WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Mark message as read (sets read_at timestamp if not set)
     */
    public function markAsRead(int $id): bool
    {
        $stmt = $this->db->prepare("
            UPDATE contact_messages
            SET status = IF(status = 'new', 'read', status),
                read_at = COALESCE(read_at, NOW())
            WHERE id = :id
        ");
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Update message status
     */
    public function updateStatus(int $id, string $status): bool
    {
        $valid = ['new', 'read', 'in_progress', 'resolved', 'archived'];
        if (!in_array($status, $valid, true)) {
            return false;
        }

        $extraUpdates = '';
        if ($status === 'resolved') {
            $extraUpdates = ', resolved_at = COALESCE(resolved_at, NOW())';
        } elseif ($status === 'read') {
            $extraUpdates = ', read_at = COALESCE(read_at, NOW())';
        }

        $sql = "UPDATE contact_messages 
                SET status = :status {$extraUpdates}
                WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':status' => $status, ':id' => $id]);
    }

    /**
     * Save internal admin note
     */
    public function saveAdminNote(int $id, ?string $note): bool
    {
        $stmt = $this->db->prepare("UPDATE contact_messages SET admin_note = :note WHERE id = :id");
        return $stmt->execute([':note' => $note, ':id' => $id]);
    }

    /**
     * Archive message (soft delete)
     */
    public function archive(int $id): bool
    {
        return $this->updateStatus($id, 'archived');
    }

    /**
     * Get status and total counts for badges & dashboard
     */
    public function getCounts(): array
    {
        try {
            $stmt = $this->db->query("
                SELECT 
                    COUNT(*) as total,
                    SUM(status = 'new') as count_new,
                    SUM(status = 'read') as count_read,
                    SUM(status = 'in_progress') as count_in_progress,
                    SUM(status = 'resolved') as count_resolved,
                    SUM(status = 'archived') as count_archived
                FROM contact_messages
            ");
            $res = $stmt->fetch(PDO::FETCH_ASSOC);
            return [
                'total' => (int)($res['total'] ?? 0),
                'new' => (int)($res['count_new'] ?? 0),
                'read' => (int)($res['count_read'] ?? 0),
                'in_progress' => (int)($res['count_in_progress'] ?? 0),
                'resolved' => (int)($res['count_resolved'] ?? 0),
                'archived' => (int)($res['count_archived'] ?? 0),
            ];
        } catch (Throwable) {
            return ['total' => 0, 'new' => 0, 'read' => 0, 'in_progress' => 0, 'resolved' => 0, 'archived' => 0];
        }
    }

    /**
     * Get new/unread count for sidebar badge
     */
    public function getNewCount(): int
    {
        try {
            $stmt = $this->db->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'new'");
            return (int)$stmt->fetchColumn();
        } catch (Throwable) {
            return 0;
        }
    }
}

