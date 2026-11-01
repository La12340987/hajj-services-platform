<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use PDO;

class LanguageRepository extends BaseRepository
{
    /**
     * Retrieve all enabled languages ordered by sort_order
     */
    public function getEnabledLanguages(): array
    {
        $stmt = $this->db->query("SELECT id, code, name_native, name_en, direction, is_default, sort_order 
                                  FROM languages 
                                  WHERE is_enabled = 1 
                                  ORDER BY sort_order ASC, id ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Find language by ISO code
     */
    public function findByCode(string $code): ?array
    {
        $stmt = $this->db->prepare("SELECT id, code, name_native, name_en, direction, is_enabled, is_default, sort_order 
                                    FROM languages 
                                    WHERE code = :code LIMIT 1");
        $stmt->execute([':code' => $code]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }
}