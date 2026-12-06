<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use PDO;
use PDOException;
use Throwable;

/**
 * Canonical Admin Additional Services Repository
 * Manages the canonical `services` reference table with transactional writes,
 * duplicate prevention, referenced-campaign deletion protection, and audit logging.
 */
class AdminServiceRepository extends BaseRepository
{
    public const ALLOWED_CATEGORIES = [
        'guidance',
        'medical',
        'amenities',
        'baggage',
        'accessibility',
        'general',
    ];

    public function getCounts(): array
    {
        $counts = [
            'total'      => 0,
            'active'     => 0,
            'inactive'   => 0,
            'used'       => 0,
            'total_refs' => 0,
        ];
        try {
            $row = $this->db->query("
                SELECT
                    COUNT(*) AS total_cnt,
                    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS active_cnt,
                    SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) AS inactive_cnt
                FROM services
            ")->fetch(PDO::FETCH_ASSOC);

            if ($row) {
                $counts['total'] = (int)($row['total_cnt'] ?? 0);
                $counts['active'] = (int)($row['active_cnt'] ?? 0);
                $counts['inactive'] = (int)($row['inactive_cnt'] ?? 0);
            }

            $refRow = $this->db->query("
                SELECT
                    COUNT(DISTINCT service_id) AS used_services,
                    COUNT(*) AS total_links
                FROM campaign_services
            ")->fetch(PDO::FETCH_ASSOC);

            if ($refRow) {
                $counts['used'] = (int)($refRow['used_services'] ?? 0);
                $counts['total_refs'] = (int)($refRow['total_links'] ?? 0);
            }
        } catch (Throwable $e) {
            error_log('AdminServiceRepository::getCounts error: ' . $e->getMessage());
        }
        return $counts;
    }

    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = [];
        $params = [];

        if (!empty($filters['search'])) {
            $term = '%' . trim((string)$filters['search']) . '%';
            $where[] = "(s.code LIKE :q1 OR s.name_ar LIKE :q2 OR s.name_en LIKE :q3 OR s.description_ar LIKE :q4 OR s.description_en LIKE :q5)";
            for ($i = 1; $i <= 5; $i++) {
                $params[':q' . $i] = $term;
            }
        }

        if (!empty($filters['category']) && in_array($filters['category'], self::ALLOWED_CATEGORIES, true)) {
            $where[] = "s.category = :category";
            $params[':category'] = $filters['category'];
        }

        if (isset($filters['status']) && in_array($filters['status'], ['active', 'inactive'], true)) {
            $where[] = "s.is_active = :is_active";
            $params[':is_active'] = $filters['status'] === 'active' ? 1 : 0;
        }

        $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM services s {$whereSql}");
        foreach ($params as $k => $v) {
            $countStmt->bindValue($k, $v);
        }
        $countStmt->execute();
        $total = (int)$countStmt->fetchColumn();

        $items = [];
        if ($total > 0) {
            $sql = "
                SELECT
                    s.id,
                    s.code,
                    s.name_ar,
                    s.name_en,
                    s.description_ar,
                    s.description_en,
                    s.category,
                    s.icon,
                    s.is_active,
                    s.created_at,
                    s.updated_at,
                    COUNT(cs.id) AS usage_count
                FROM services s
                LEFT JOIN campaign_services cs ON cs.service_id = s.id
                {$whereSql}
                GROUP BY s.id
                ORDER BY s.is_active DESC, s.category ASC, s.id ASC
                LIMIT :limit OFFSET :offset
            ";
            $stmt = $this->db->prepare($sql);
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

        return [
            'items'      => $items,
            'total'      => $total,
            'page'       => $page,
            'perPage'    => $perPage,
            'totalPages' => $perPage > 0 ? (int)ceil($total / $perPage) : 0,
        ];
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                s.*,
                (SELECT COUNT(*) FROM campaign_services cs WHERE cs.service_id = s.id) AS usage_count
            FROM services s
            WHERE s.id = :id
            LIMIT 1
        ");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function getLinkedCampaigns(int $serviceId, int $limit = 25): array
    {
        $stmt = $this->db->prepare("
            SELECT
                cs.id AS link_id,
                cs.is_included,
                cs.additional_cost,
                cs.details_ar,
                cs.details_en,
                c.id AS campaign_id,
                c.campaign_name_ar,
                c.campaign_name_en,
                c.season_year,
                c.visibility_status,
                co.name_ar AS company_name_ar,
                co.name_en AS company_name_en
            FROM campaign_services cs
            JOIN campaigns c ON c.id = cs.campaign_id
            LEFT JOIN companies co ON co.id = c.company_id
            WHERE cs.service_id = :sid
            ORDER BY c.season_year DESC, c.id DESC
            LIMIT :lim
        ");
        $stmt->bindValue(':sid', $serviceId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function codeExists(string $code, ?int $excludeId = null): bool
    {
        $sql = "SELECT 1 FROM services WHERE LOWER(code) = LOWER(:code)";
        $params = [':code' => $code];
        if ($excludeId !== null) {
            $sql .= " AND id != :id";
            $params[':id'] = $excludeId;
        }
        $sql .= " LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() !== false;
    }

    public function nameExists(string $nameAr, string $nameEn, ?int $excludeId = null): bool
    {
        $sql = "SELECT 1 FROM services WHERE (LOWER(TRIM(name_ar)) = LOWER(:ar) OR LOWER(TRIM(name_en)) = LOWER(:en))";
        $params = [':ar' => trim($nameAr), ':en' => trim($nameEn)];
        if ($excludeId !== null) {
            $sql .= " AND id != :id";
            $params[':id'] = $excludeId;
        }
        $sql .= " LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() !== false;
    }

    public function create(array $data, int $adminUserId, ?string $ip = null, ?string $ua = null): array
    {
        try {
            $this->beginTransaction();

            $stmt = $this->db->prepare("
                INSERT INTO services (
                    code, name_ar, name_en, description_ar, description_en,
                    category, icon, is_active, created_at, updated_at
                ) VALUES (
                    :code, :name_ar, :name_en, :description_ar, :description_en,
                    :category, :icon, :is_active, NOW(), NOW()
                )
            ");
            $stmt->execute([
                ':code'           => $data['code'],
                ':name_ar'        => $data['name_ar'],
                ':name_en'        => $data['name_en'],
                ':description_ar' => $data['description_ar'] ?? null,
                ':description_en' => $data['description_en'] ?? null,
                ':category'       => $data['category'],
                ':icon'           => $data['icon'] ?? null,
                ':is_active'      => (int)($data['is_active'] ?? 1),
            ]);

            $id = (int)$this->db->lastInsertId();

            $this->logAudit($adminUserId, 'service_created', $id, null, [
                'code'      => $data['code'],
                'name_ar'   => $data['name_ar'],
                'name_en'   => $data['name_en'],
                'category'  => $data['category'],
                'is_active' => (int)($data['is_active'] ?? 1),
            ], $ip, $ua);

            $this->commit();
            return ['success' => true, 'id' => $id];
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) $this->rollBack();
            if ((string)$e->getCode() === '23000') {
                return ['success' => false, 'error' => 'الرمز التعريفي للخدمة مستخدم مسبقاً.'];
            }
            error_log('AdminServiceRepository::create error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'تعذر إنشاء الخدمة حالياً.'];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->rollBack();
            error_log('AdminServiceRepository::create error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'تعذر إنشاء الخدمة حالياً.'];
        }
    }

    public function update(int $id, array $data, int $adminUserId, ?string $ip = null, ?string $ua = null): array
    {
        $existing = $this->findById($id);
        if (!$existing) {
            return ['success' => false, 'error' => 'الخدمة المطلوبة غير موجودة.'];
        }

        try {
            $this->beginTransaction();

            $stmt = $this->db->prepare("
                UPDATE services
                SET code = :code,
                    name_ar = :name_ar,
                    name_en = :name_en,
                    description_ar = :description_ar,
                    description_en = :description_en,
                    category = :category,
                    icon = :icon,
                    is_active = :is_active,
                    updated_at = NOW()
                WHERE id = :id
            ");
            $stmt->execute([
                ':code'           => $data['code'],
                ':name_ar'        => $data['name_ar'],
                ':name_en'        => $data['name_en'],
                ':description_ar' => $data['description_ar'] ?? null,
                ':description_en' => $data['description_en'] ?? null,
                ':category'       => $data['category'],
                ':icon'           => $data['icon'] ?? null,
                ':is_active'      => (int)($data['is_active'] ?? 1),
                ':id'             => $id,
            ]);

            $this->logAudit($adminUserId, 'service_updated', $id, [
                'code'      => $existing['code'],
                'name_ar'   => $existing['name_ar'],
                'name_en'   => $existing['name_en'],
                'category'  => $existing['category'],
                'is_active' => (int)$existing['is_active'],
            ], [
                'code'      => $data['code'],
                'name_ar'   => $data['name_ar'],
                'name_en'   => $data['name_en'],
                'category'  => $data['category'],
                'is_active' => (int)($data['is_active'] ?? 1),
            ], $ip, $ua);

            $this->commit();
            return ['success' => true];
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) $this->rollBack();
            if ((string)$e->getCode() === '23000') {
                return ['success' => false, 'error' => 'الرمز التعريفي للخدمة مستخدم لخدمة أخرى مسبقاً.'];
            }
            error_log('AdminServiceRepository::update error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'تعذر تحديث الخدمة حالياً.'];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->rollBack();
            error_log('AdminServiceRepository::update error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'تعذر تحديث الخدمة حالياً.'];
        }
    }

    public function setActive(int $id, bool $isActive, int $adminUserId, ?string $ip = null, ?string $ua = null): array
    {
        $existing = $this->findById($id);
        if (!$existing) {
            return ['success' => false, 'error' => 'الخدمة المطلوبة غير موجودة.'];
        }

        try {
            $this->beginTransaction();

            $newVal = $isActive ? 1 : 0;
            $stmt = $this->db->prepare("UPDATE services SET is_active = :val, updated_at = NOW() WHERE id = :id");
            $stmt->execute([':val' => $newVal, ':id' => $id]);

            $action = $isActive ? 'service_activated' : 'service_deactivated';
            $this->logAudit($adminUserId, $action, $id, [
                'is_active' => (int)$existing['is_active'],
            ], [
                'is_active' => $newVal,
            ], $ip, $ua);

            $this->commit();
            return ['success' => true];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->rollBack();
            error_log('AdminServiceRepository::setActive error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'تعذر تحديث حالة الخدمة.'];
        }
    }

    /**
     * Protect existing campaign-service relationships: NEVER delete referenced services.
     */
    public function delete(int $id, int $adminUserId, ?string $ip = null, ?string $ua = null): array
    {
        $existing = $this->findById($id);
        if (!$existing) {
            return ['success' => false, 'error' => 'الخدمة المطلوبة غير موجودة.', 'code' => 404];
        }

        $usageCount = (int)($existing['usage_count'] ?? 0);
        if ($usageCount > 0) {
            return [
                'success' => false,
                'code'    => 409,
                'error'   => "لا يمكن حذف هذه الخدمة لأنها مرتبطة حالياً بـ ({$usageCount}) حملة. يُنصح بتعطيلها بدلاً من الحذف للحفاظ على سلامة البيانات.",
            ];
        }

        try {
            $this->beginTransaction();

            // Re-verify under lock inside transaction
            $check = $this->db->prepare("SELECT COUNT(*) FROM campaign_services WHERE service_id = :id FOR UPDATE");
            $check->execute([':id' => $id]);
            if ((int)$check->fetchColumn() > 0) {
                $this->rollBack();
                return [
                    'success' => false,
                    'code'    => 409,
                    'error'   => 'لا يمكن حذف هذه الخدمة لوجود حملات مرتبطة بها حالياً. يرجى تعطيلها بدلاً من ذلك.',
                ];
            }

            $del = $this->db->prepare("DELETE FROM services WHERE id = :id");
            $del->execute([':id' => $id]);

            $this->logAudit($adminUserId, 'service_deleted', $id, [
                'code'    => $existing['code'],
                'name_ar' => $existing['name_ar'],
                'name_en' => $existing['name_en'],
            ], null, $ip, $ua);

            $this->commit();
            return ['success' => true, 'code' => 200];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->rollBack();
            error_log('AdminServiceRepository::delete error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'تعذر حذف الخدمة حالياً.', 'code' => 500];
        }
    }

    private function logAudit(
        int $adminUserId,
        string $action,
        int $serviceId,
        ?array $oldValues,
        ?array $newValues,
        ?string $ip,
        ?string $ua
    ): void {
        $stmt = $this->db->prepare("
            INSERT INTO audit_logs (
                actor_user_id, action, entity_type, entity_id,
                old_values, new_values, ip_address, user_agent, created_at
            ) VALUES (
                :actor, :action, 'services', :entity_id,
                :old_values, :new_values, :ip, :ua, NOW()
            )
        ");
        $stmt->execute([
            ':actor'      => $adminUserId,
            ':action'     => $action,
            ':entity_id'  => $serviceId,
            ':old_values' => $oldValues !== null ? json_encode($oldValues, JSON_UNESCAPED_UNICODE) : null,
            ':new_values' => $newValues !== null ? json_encode($newValues, JSON_UNESCAPED_UNICODE) : null,
            ':ip'         => $ip,
            ':ua'         => $ua ? mb_substr($ua, 0, 255) : null,
        ]);
    }
}
