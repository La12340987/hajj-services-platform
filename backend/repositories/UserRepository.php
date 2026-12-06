<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use PDO;

class UserRepository extends BaseRepository
{
    /**
     * Find a user by their primary key ID with role name
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT u.*, r.name AS role_code, r.display_name_ar AS role_name_ar, r.display_name_en AS role_name_en
            FROM users u
            JOIN roles r ON u.role_id = r.id
            WHERE u.id = :id
            LIMIT 1
        ");
        $stmt->execute(['id' => $id]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    /**
     * Find a user by their email address with role name
     */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare("
            SELECT u.*, r.name AS role_code, r.display_name_ar AS role_name_ar, r.display_name_en AS role_name_en
            FROM users u
            JOIN roles r ON u.role_id = r.id
            WHERE LOWER(u.email) = LOWER(:email)
            LIMIT 1
        ");
        $stmt->execute(['email' => trim($email)]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    /**
     * Find a user by their phone number with role name
     */
    public function findByPhone(string $phone): ?array
    {
        $stmt = $this->db->prepare("
            SELECT u.*, r.name AS role_code, r.display_name_ar AS role_name_ar, r.display_name_en AS role_name_en
            FROM users u
            JOIN roles r ON u.role_id = r.id
            WHERE u.phone = :phone
            LIMIT 1
        ");
        $stmt->execute(['phone' => trim($phone)]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    /**
     * Check if an email is already registered
     */
    public function emailExists(string $email, ?int $excludeUserId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM users WHERE LOWER(email) = LOWER(:email)";
        $params = ['email' => trim($email)];
        if ($excludeUserId !== null) {
            $sql .= " AND id != :exclude_id";
            $params['exclude_id'] = $excludeUserId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Check if a phone number is already registered
     */
    public function phoneExists(string $phone, ?int $excludeUserId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM users WHERE phone = :phone";
        $params = ['phone' => trim($phone)];
        if ($excludeUserId !== null) {
            $sql .= " AND id != :exclude_id";
            $params['exclude_id'] = $excludeUserId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Check if a national ID / Iqama is already registered
     */
    public function nationalIdExists(string $nationalId, ?int $excludeUserId = null): bool
    {
        $clean = trim($nationalId);
        if ($clean === '') {
            return false;
        }
        $sql = "SELECT COUNT(*) FROM users WHERE national_id = :national_id";
        $params = ['national_id' => $clean];
        if ($excludeUserId !== null) {
            $sql .= " AND id != :exclude_id";
            $params['exclude_id'] = $excludeUserId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn() > 0;
    }

    private static ?bool $hasApprovalStatusColumn = null;

    /**
     * Check if approval_status column exists in users table (non-destructive inspection)
     */
    public function hasApprovalStatusColumn(): bool
    {
        if (self::$hasApprovalStatusColumn === null) {
            try {
                $check = $this->db->query("SHOW COLUMNS FROM users LIKE 'approval_status'");
                self::$hasApprovalStatusColumn = ($check && $check->fetch() !== false);
            } catch (\Throwable) {
                self::$hasApprovalStatusColumn = false;
            }
        }
        return self::$hasApprovalStatusColumn;
    }

    /**
     * Create a new user record
     */
    public function create(array $data): int
    {
        $hasApproval = $this->hasApprovalStatusColumn();
        if ($hasApproval) {
            $stmt = $this->db->prepare("
                INSERT INTO users (
                    role_id, full_name, email, phone, password, is_active, approval_status, created_at, updated_at
                ) VALUES (
                    :role_id, :full_name, :email, :phone, :password, :is_active, :approval_status, NOW(), NOW()
                )
            ");
            $stmt->execute([
                'role_id'         => $data['role_id'],
                'full_name'       => $data['full_name'],
                'email'           => strtolower(trim($data['email'])),
                'phone'           => trim($data['phone']),
                'password'        => $data['password'],
                'is_active'       => $data['is_active'] ?? 1,
                'approval_status' => $data['approval_status'] ?? 'approved',
            ]);
        } else {
            $stmt = $this->db->prepare("
                INSERT INTO users (
                    role_id, full_name, email, phone, password, is_active, created_at, updated_at
                ) VALUES (
                    :role_id, :full_name, :email, :phone, :password, :is_active, NOW(), NOW()
                )
            ");
            $stmt->execute([
                'role_id'   => $data['role_id'],
                'full_name' => $data['full_name'],
                'email'     => strtolower(trim($data['email'])),
                'phone'     => trim($data['phone']),
                'password'  => $data['password'],
                'is_active' => $data['is_active'] ?? 1
            ]);
        }

        return (int)$this->db->lastInsertId();
    }

    /**
     * Update user password
     */
    public function updatePassword(int $userId, string $hashedPassword): bool
    {
        $stmt = $this->db->prepare("
            UPDATE users
            SET password = :password, updated_at = NOW()
            WHERE id = :id
        ");
        return $stmt->execute([
            'password' => $hashedPassword,
            'id'       => $userId
        ]);
    }

    /**
     * Update user personal information (self-service profile edit)
     */
    public function updateProfile(
        int $userId,
        string $fullName,
        string $email,
        string $phone,
        ?string $nationality = null,
        ?string $nationalId = null
    ): bool {
        $stmt = $this->db->prepare("
            UPDATE users
            SET full_name = :full_name,
                email = :email,
                phone = :phone,
                nationality = :nationality,
                national_id = :national_id,
                updated_at = NOW()
            WHERE id = :id
        ");
        return $stmt->execute([
            'full_name'   => trim($fullName),
            'email'       => strtolower(trim($email)),
            'phone'       => trim($phone),
            'nationality' => $nationality !== null ? trim($nationality) : null,
            'national_id' => $nationalId !== null && trim($nationalId) !== '' ? trim($nationalId) : null,
            'id'          => $userId
        ]);
    }

    /**
     * Update user avatar relative URL
     */
    public function updateAvatar(int $userId, string $avatarUrl): bool
    {
        $stmt = $this->db->prepare("
            UPDATE users
            SET avatar_url = :avatar_url,
                updated_at = NOW()
            WHERE id = :id
        ");
        return $stmt->execute([
            'avatar_url' => trim($avatarUrl),
            'id'         => $userId
        ]);
    }

    /**
     * Retrieve audit logs related to a specific user
     */
    public function getAuditLogsForUser(int $userId, int $limit = 10): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT al.*
                FROM audit_logs al
                WHERE (al.actor_user_id = :user_id OR (al.entity_type = 'users' AND al.entity_id = :user_id))
                ORDER BY al.created_at DESC
                LIMIT :limit
            ");
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            error_log('UserRepository::getAuditLogsForUser error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Write an audit log entry
     */
    public function logAudit(int $actorUserId, string $action, string $entityType, int $entityId, ?array $oldValues = null, ?array $newValues = null): void
    {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO audit_logs (
                    actor_user_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent, created_at
                ) VALUES (
                    :actor_user_id, :action, :entity_type, :entity_id, :old_values, :new_values, :ip_address, :user_agent, NOW()
                )
            ");
            $stmt->execute([
                'actor_user_id' => $actorUserId,
                'action'        => $action,
                'entity_type'   => $entityType,
                'entity_id'     => $entityId,
                'old_values'    => $oldValues ? json_encode($oldValues, JSON_UNESCAPED_UNICODE) : null,
                'new_values'    => $newValues ? json_encode($newValues, JSON_UNESCAPED_UNICODE) : null,
                'ip_address'    => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
                'user_agent'    => mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255, 'UTF-8')
            ]);
        } catch (\Throwable $e) {
            error_log('UserRepository::logAudit error: ' . $e->getMessage());
        }
    }

    /**
     * Look up role by its machine name ('pilgrim', 'campaign_representative', 'admin')
     */
    public function findRoleByName(string $roleName): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM roles WHERE name = :name LIMIT 1");
        $stmt->execute(['name' => trim($roleName)]);
        $role = $stmt->fetch();
        return $role ?: null;
    }

    /**
     * Look up role by its primary ID
     */
    public function findRoleById(int $roleId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM roles WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $roleId]);
        $role = $stmt->fetch();
        return $role ?: null;
    }

    /**
     * Store or replace password reset token for an email
     */
    public function storePasswordResetToken(string $email, string $tokenHash): bool
    {
        // Delete previous token if any
        $this->deletePasswordResetToken($email);

        $stmt = $this->db->prepare("
            INSERT INTO password_reset_tokens (email, token, created_at)
            VALUES (:email, :token, NOW())
        ");
        return $stmt->execute([
            'email' => strtolower(trim($email)),
            'token' => $tokenHash
        ]);
    }

    /**
     * Find active password reset token by email
     */
    public function findPasswordResetToken(string $email): ?array
    {
        $stmt = $this->db->prepare("
            SELECT email, token, created_at, TIMESTAMPDIFF(SECOND, created_at, NOW()) AS age_seconds
            FROM password_reset_tokens
            WHERE LOWER(email) = LOWER(:email)
            LIMIT 1
        ");
        $stmt->execute(['email' => trim($email)]);
        $res = $stmt->fetch();
        return $res ?: null;
    }

    /**
     * Invalidate password reset token
     */
    public function deletePasswordResetToken(string $email): bool
    {
        $stmt = $this->db->prepare("DELETE FROM password_reset_tokens WHERE LOWER(email) = LOWER(:email)");
        return $stmt->execute(['email' => trim($email)]);
    }

    /**
     * Clean up expired reset tokens older than N hours
     */
    public function cleanupExpiredResetTokens(int $hours = 2): int
    {
        $stmt = $this->db->prepare("
            DELETE FROM password_reset_tokens
            WHERE created_at < DATE_SUB(NOW(), INTERVAL :hours HOUR)
        ");
        $stmt->execute(['hours' => $hours]);
        return $stmt->rowCount();
    }
}