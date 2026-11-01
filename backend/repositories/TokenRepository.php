<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use PDO;

class TokenRepository extends BaseRepository
{
    /**
     * Create a cryptographically secure opaque bearer token
     * Plain token is returned once to the caller; SHA-256 hash is stored in the database.
     */
    public function createToken(int $userId, string $name = 'mobile_api', int $expiryDays = 30): array
    {
        $plainToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $plainToken);
        $expiresAt = date('Y-m-d H:i:s', time() + ($expiryDays * 86400));

        $stmt = $this->db->prepare("
            INSERT INTO personal_access_tokens 
                (tokenable_type, tokenable_id, name, token, abilities, expires_at, created_at, updated_at)
            VALUES 
                ('user', :user_id, :name, :token, '[\"*\"]', :expires_at, NOW(), NOW())
        ");
        $stmt->execute([
            ':user_id'    => $userId,
            ':name'       => $name,
            ':token'      => $tokenHash,
            ':expires_at' => $expiresAt,
        ]);

        return [
            'token'      => $plainToken,
            'expires_at' => $expiresAt,
            'token_type' => 'Bearer',
        ];
    }

    /**
     * Find an active, unexpired token record by plain token
     */
    public function findValidToken(string $plainToken): ?array
    {
        $tokenHash = hash('sha256', trim($plainToken));
        $stmt = $this->db->prepare("
            SELECT * FROM personal_access_tokens 
            WHERE token = :token 
              AND (expires_at IS NULL OR expires_at > NOW())
            LIMIT 1
        ");
        $stmt->execute([':token' => $tokenHash]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Touch last_used_at timestamp on token
     */
    public function updateLastUsed(int $tokenId): void
    {
        $stmt = $this->db->prepare("
            UPDATE personal_access_tokens 
            SET last_used_at = NOW() 
            WHERE id = :id
        ");
        $stmt->execute([':id' => $tokenId]);
    }

    /**
     * Revoke single token by plain token (e.g. on logout)
     */
    public function revokeToken(string $plainToken): bool
    {
        $tokenHash = hash('sha256', trim($plainToken));
        $stmt = $this->db->prepare("DELETE FROM personal_access_tokens WHERE token = :token");
        return $stmt->execute([':token' => $tokenHash]);
    }

    /**
     * Revoke all tokens for a user
     */
    public function revokeAllForUser(int $userId): bool
    {
        $stmt = $this->db->prepare("
            DELETE FROM personal_access_tokens 
            WHERE tokenable_id = :user_id AND tokenable_type = 'user'
        ");
        return $stmt->execute([':user_id' => $userId]);
    }
}

