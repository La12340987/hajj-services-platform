<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use PDO;
use Throwable;

class AdminUserRepository extends BaseRepository
{
    /**
     * Retrieve aggregated KPI counts for the Admin Users Management module.
     * Calculated strictly from authentic records in users and roles tables.
     *
     * @return array<string, int>
     */
    public function getCounts(): array
    {
        $counts = [
            'total'           => 0,
            'active'          => 0,
            'suspended'       => 0,
            'pilgrims'        => 0,
            'representatives' => 0,
            'admins'          => 0,
        ];

        try {
            $stmt = $this->db->query("
                SELECT 
                    COUNT(u.id) AS total_count,
                    SUM(CASE WHEN u.is_active = 1 THEN 1 ELSE 0 END) AS active_count,
                    SUM(CASE WHEN u.is_active = 0 THEN 1 ELSE 0 END) AS suspended_count,
                    SUM(CASE WHEN r.name = 'pilgrim' THEN 1 ELSE 0 END) AS pilgrim_count,
                    SUM(CASE WHEN r.name = 'campaign_representative' THEN 1 ELSE 0 END) AS rep_count,
                    SUM(CASE WHEN r.name = 'admin' THEN 1 ELSE 0 END) AS admin_count
                FROM users u
                JOIN roles r ON u.role_id = r.id
            ");

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $counts['total']           = (int)($row['total_count'] ?? 0);
                $counts['active']          = (int)($row['active_count'] ?? 0);
                $counts['suspended']       = (int)($row['suspended_count'] ?? 0);
                $counts['pilgrims']        = (int)($row['pilgrim_count'] ?? 0);
                $counts['representatives'] = (int)($row['rep_count'] ?? 0);
                $counts['admins']          = (int)($row['admin_count'] ?? 0);
            }
        } catch (Throwable $e) {
            error_log('AdminUserRepository::getCounts error: ' . $e->getMessage());
        }

        return $counts;
    }

    /**
     * Retrieve companies list that have registered representatives for filtering.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCompaniesList(): array
    {
        try {
            $stmt = $this->db->query("
                SELECT DISTINCT c.id, c.name_ar, c.name_en 
                FROM companies c 
                WHERE c.representative_id IS NOT NULL 
                   OR c.id IN (SELECT DISTINCT company_id FROM campaign_submissions WHERE company_id IS NOT NULL)
                ORDER BY c.name_ar ASC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('AdminUserRepository::getCompaniesList error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Find users with administrative filtering, search, pagination, and role/company relations.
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

        // 1. Text search across real user fields only (Name, Email, Phone)
        if (!empty($filters['search'])) {
            $search = '%' . trim((string)$filters['search']) . '%';
            $where[] = "(u.full_name LIKE :search1 OR u.email LIKE :search2 OR u.phone LIKE :search3)";
            $params[':search1'] = $search;
            $params[':search2'] = $search;
            $params[':search3'] = $search;
        }

        // 2. Role filter
        $allowedRoles = ['pilgrim', 'campaign_representative', 'admin'];
        if (!empty($filters['role']) && in_array($filters['role'], $allowedRoles, true)) {
            $where[] = "r.name = :role";
            $params[':role'] = $filters['role'];
        }

        // 3. Status filter
        if (isset($filters['status']) && $filters['status'] !== 'all' && $filters['status'] !== '') {
            if ($filters['status'] === 'active') {
                $where[] = "u.is_active = 1";
            } elseif ($filters['status'] === 'suspended') {
                $where[] = "u.is_active = 0";
            }
        }

        // 4. Registration Date period filter
        if (!empty($filters['date_range']) && $filters['date_range'] !== 'all') {
            switch ($filters['date_range']) {
                case 'today':
                    $where[] = "DATE(u.created_at) = CURDATE()";
                    break;
                case '7days':
                    $where[] = "u.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
                    break;
                case '30days':
                    $where[] = "u.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
                    break;
                case 'season':
                    $where[] = "YEAR(u.created_at) = 2026";
                    break;
            }
        }

        // 5. Linked Company Filter
        if (!empty($filters['company_id']) && $filters['company_id'] !== 'all') {
            $where[] = "(comp.id = :comp_id OR sub_comp.id = :sub_comp_id)";
            $params[':comp_id'] = (int)$filters['company_id'];
            $params[':sub_comp_id'] = (int)$filters['company_id'];
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $total = 0;
        $items = [];

        try {
            // Count query
            $countSql = "
                SELECT COUNT(DISTINCT u.id) 
                FROM users u
                JOIN roles r ON u.role_id = r.id
                LEFT JOIN companies comp ON comp.representative_id = u.id
                LEFT JOIN campaign_submissions cs ON cs.representative_id = u.id
                LEFT JOIN companies sub_comp ON cs.company_id = sub_comp.id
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
                        u.id,
                        u.role_id,
                        u.full_name,
                        u.email,
                        u.phone,
                        u.nationality,
                        u.national_id,
                        u.avatar_url,
                        u.is_active,
                        u.email_verified_at,
                        u.created_at,
                        u.updated_at,
                        r.name AS role_code,
                        r.display_name_ar AS role_name_ar,
                        r.display_name_en AS role_name_en,
                        COALESCE(comp.id, sub_comp.id) AS company_id,
                        COALESCE(comp.name_ar, sub_comp.name_ar) AS company_name_ar,
                        COALESCE(comp.name_en, sub_comp.name_en) AS company_name_en,
                        sub_camp.id AS campaign_id,
                        sub_camp.campaign_name_ar,
                        sub_camp.campaign_name_en,
                        cs_meta.submissions_count
                    FROM users u
                    JOIN roles r ON u.role_id = r.id
                    LEFT JOIN companies comp ON comp.representative_id = u.id
                    LEFT JOIN (
                        SELECT 
                            representative_id, 
                            MAX(company_id) AS company_id, 
                            MAX(campaign_id) AS campaign_id,
                            COUNT(id) AS submissions_count
                        FROM campaign_submissions 
                        GROUP BY representative_id
                    ) cs_meta ON cs_meta.representative_id = u.id
                    LEFT JOIN companies sub_comp ON cs_meta.company_id = sub_comp.id
                    LEFT JOIN campaigns sub_camp ON cs_meta.campaign_id = sub_camp.id
                    {$whereClause}
                    ORDER BY u.created_at DESC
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
            error_log('AdminUserRepository::paginate error: ' . $e->getMessage());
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
     * Retrieve single user details along with role and company/campaign associations.
     * Never exposes password hash or token strings.
     *
     * @param int $id
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        try {
            $sql = "
                SELECT 
                    u.id,
                    u.role_id,
                    u.full_name,
                    u.email,
                    u.phone,
                    u.nationality,
                    u.national_id,
                    u.avatar_url,
                    u.is_active,
                    u.email_verified_at,
                    u.created_at,
                    u.updated_at,
                    r.name AS role_code,
                    r.display_name_ar AS role_name_ar,
                    r.display_name_en AS role_name_en,
                    COALESCE(comp.id, sub_comp.id) AS company_id,
                    COALESCE(comp.name_ar, sub_comp.name_ar) AS company_name_ar,
                    COALESCE(comp.name_en, sub_comp.name_en) AS company_name_en,
                    comp.commercial_registration_number,
                    comp.license_number,
                    sub_camp.id AS campaign_id,
                    sub_camp.campaign_name_ar,
                    sub_camp.campaign_name_en,
                    cs_meta.submissions_count
                FROM users u
                JOIN roles r ON u.role_id = r.id
                LEFT JOIN companies comp ON comp.representative_id = u.id
                LEFT JOIN (
                    SELECT 
                        representative_id, 
                        MAX(company_id) AS company_id, 
                        MAX(campaign_id) AS campaign_id,
                        COUNT(id) AS submissions_count
                    FROM campaign_submissions 
                    GROUP BY representative_id
                ) cs_meta ON cs_meta.representative_id = u.id
                LEFT JOIN companies sub_comp ON cs_meta.company_id = sub_comp.id
                LEFT JOIN campaigns sub_camp ON cs_meta.campaign_id = sub_camp.id
                WHERE u.id = :id
                LIMIT 1
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            error_log('AdminUserRepository::findById error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Count active administrators excluding a specified user ID.
     * Prevents last active administrator accidental suspension.
     *
     * @param int $excludeUserId
     * @return int
     */
    public function getActiveAdminCount(int $excludeUserId = 0): int
    {
        try {
            $stmt = $this->db->prepare("
                SELECT COUNT(u.id) 
                FROM users u
                JOIN roles r ON u.role_id = r.id
                WHERE r.name = 'admin' AND u.is_active = 1 AND u.id != :exclude_id
            ");
            $stmt->execute([':exclude_id' => $excludeUserId]);
            return (int)$stmt->fetchColumn();
        } catch (Throwable $e) {
            error_log('AdminUserRepository::getActiveAdminCount error: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Retrieve audit log entries for a specific user.
     *
     * @param int $userId
     * @return array<int, array<string, mixed>>
     */
    public function getAuditLogsForUser(int $userId): array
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
                WHERE al.entity_type = 'users' AND al.entity_id = :user_id
                ORDER BY al.created_at DESC
                LIMIT 20
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':user_id' => $userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('AdminUserRepository::getAuditLogsForUser error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Update user account status (active 1 / suspended 0) with strict audit logging.
     * Permanent deletion is prohibited.
     *
     * @param int $userId
     * @param int $newStatus (1 = active, 0 = suspended)
     * @param int $adminUserId
     * @param string|null $ipAddress
     * @param string|null $userAgent
     * @return bool
     */
    public function updateStatus(
        int $userId,
        int $newStatus,
        int $adminUserId,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): bool {
        if ($newStatus !== 0 && $newStatus !== 1) {
            return false;
        }

        try {
            $this->beginTransaction();

            // Fetch current state for audit diff
            $stmt = $this->db->prepare("SELECT is_active FROM users WHERE id = :id FOR UPDATE");
            $stmt->execute([':id' => $userId]);
            $oldStatus = $stmt->fetchColumn();

            if ($oldStatus === false) {
                $this->rollBack();
                return false;
            }

            $oldStatusInt = (int)$oldStatus;

            // Update user status
            $updateStmt = $this->db->prepare("
                UPDATE users 
                SET is_active = :is_active, 
                    updated_at = NOW() 
                WHERE id = :id
            ");
            $updateStmt->execute([
                ':is_active' => $newStatus,
                ':id'        => $userId,
            ]);

            // Determine audit action
            $action = ($newStatus === 1) ? 'user_reactivated' : 'user_suspended';

            // Insert into immutable audit_logs
            $auditStmt = $this->db->prepare("
                INSERT INTO audit_logs (
                    actor_user_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent, created_at
                ) VALUES (
                    :actor_user_id, :action, 'users', :entity_id, :old_values, :new_values, :ip_address, :user_agent, NOW()
                )
            ");

            $auditStmt->execute([
                ':actor_user_id' => $adminUserId,
                ':action'        => $action,
                ':entity_id'     => $userId,
                ':old_values'    => json_encode(['is_active' => $oldStatusInt], JSON_UNESCAPED_UNICODE),
                ':new_values'    => json_encode(['is_active' => $newStatus], JSON_UNESCAPED_UNICODE),
                ':ip_address'    => $ipAddress,
                ':user_agent'    => $userAgent ? mb_substr($userAgent, 0, 255) : null,
            ]);

            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollBack();
            error_log('AdminUserRepository::updateStatus error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Retrieve aggregated KPI counts for Representative Requests.
     *
     * @return array<string, int>
     */
    public function getRepresentativeCounts(): array
    {
        $counts = [
            'total'    => 0,
            'pending'  => 0,
            'approved' => 0,
            'rejected' => 0,
        ];

        try {
            $stmt = $this->db->query("
                SELECT 
                    COUNT(u.id) AS total_count,
                    COALESCE(SUM(CASE WHEN u.approval_status = 'pending_approval' THEN 1 ELSE 0 END), 0) AS pending_count,
                    COALESCE(SUM(CASE WHEN u.approval_status = 'approved' THEN 1 ELSE 0 END), 0) AS approved_count,
                    COALESCE(SUM(CASE WHEN u.approval_status = 'rejected' THEN 1 ELSE 0 END), 0) AS rejected_count
                FROM users u
                JOIN roles r ON u.role_id = r.id
                WHERE r.name = 'campaign_representative'
            ");
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $counts['total']    = (int)($row['total_count'] ?? 0);
                $counts['pending']  = (int)($row['pending_count'] ?? 0);
                $counts['approved'] = (int)($row['approved_count'] ?? 0);
                $counts['rejected'] = (int)($row['rejected_count'] ?? 0);
            }
        } catch (Throwable $e) {
            error_log('AdminUserRepository::getRepresentativeCounts error: ' . $e->getMessage());
            try {
                $stmt = $this->db->query("
                    SELECT COUNT(u.id) 
                    FROM users u
                    JOIN roles r ON u.role_id = r.id
                    WHERE r.name = 'campaign_representative'
                ");
                $counts['total'] = (int)$stmt->fetchColumn();
            } catch (Throwable) {}
        }

        return $counts;
    }

    /**
     * Paginate Representative Account requests with filtering and search.
     *
     * @param array<string, mixed> $filters
     * @param int $page
     * @param int $perPage
     * @return array<string, mixed>
     */
    public function paginateRepresentatives(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $page = max(1, $page);
        $perPage = max(1, $perPage);
        $offset = ($page - 1) * $perPage;

        $hasApproval = (new UserRepository())->hasApprovalStatusColumn();

        $where = ["r.name = 'campaign_representative'"];
        $params = [];

        // 1. Text Search: Name, Email, Phone
        if (!empty($filters['search'])) {
            $search = '%' . trim((string)$filters['search']) . '%';
            $where[] = "(u.full_name LIKE :search1 OR u.email LIKE :search2 OR u.phone LIKE :search3)";
            $params[':search1'] = $search;
            $params[':search2'] = $search;
            $params[':search3'] = $search;
        }

        // 2. Approval Status Filter
        if ($hasApproval && !empty($filters['status']) && $filters['status'] !== 'all') {
            $allowedStatuses = ['pending_approval', 'approved', 'rejected'];
            if (in_array($filters['status'], $allowedStatuses, true)) {
                $where[] = "u.approval_status = :approval_status";
                $params[':approval_status'] = $filters['status'];
            }
        }

        $whereClause = 'WHERE ' . implode(' AND ', $where);

        $total = 0;
        $items = [];

        try {
            $countSql = "
                SELECT COUNT(DISTINCT u.id)
                FROM users u
                JOIN roles r ON u.role_id = r.id
                LEFT JOIN companies comp ON comp.representative_id = u.id
                {$whereClause}
            ";
            $countStmt = $this->db->prepare($countSql);
            foreach ($params as $k => $v) {
                $countStmt->bindValue($k, $v);
            }
            $countStmt->execute();
            $total = (int)$countStmt->fetchColumn();

            if ($total > 0) {
                $approvalSelect = $hasApproval ? "u.approval_status, u.rejection_reason, u.admin_notes, u.reviewed_by, u.reviewed_at," : "u.approval_status, NULL AS rejection_reason, NULL AS admin_notes, NULL AS reviewed_by, NULL AS reviewed_at,";

                $dataSql = "
                    SELECT 
                        u.id,
                        u.full_name,
                        u.email,
                        u.phone,
                        u.nationality,
                        u.national_id,
                        u.avatar_url,
                        u.is_active,
                        {$approvalSelect}
                        u.created_at,
                        u.updated_at,
                        r.name AS role_code,
                        r.display_name_ar AS role_name_ar,
                        r.display_name_en AS role_name_en,
                        COALESCE(comp.id, sub_comp.id) AS company_id,
                        COALESCE(comp.name_ar, sub_comp.name_ar) AS company_name_ar,
                        COALESCE(comp.name_en, sub_comp.name_en) AS company_name_en,
                        comp.license_number,
                        comp.license_status,
                        rev_u.full_name AS reviewer_name
                    FROM users u
                    JOIN roles r ON u.role_id = r.id
                    LEFT JOIN companies comp ON comp.representative_id = u.id
                    LEFT JOIN (
                        SELECT 
                            representative_id, 
                            MAX(company_id) AS company_id,
                            COUNT(id) AS submissions_count
                        FROM campaign_submissions 
                        GROUP BY representative_id
                    ) cs_meta ON cs_meta.representative_id = u.id
                    LEFT JOIN companies sub_comp ON cs_meta.company_id = sub_comp.id
                    LEFT JOIN users rev_u ON " . ($hasApproval ? "u.reviewed_by = rev_u.id" : "1 = 0") . "
                    {$whereClause}
                    ORDER BY 
                        " . ($hasApproval ? "CASE WHEN u.approval_status = 'pending_approval' THEN 1 WHEN u.approval_status = 'rejected' THEN 2 ELSE 3 END," : "") . "
                        u.created_at DESC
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
            error_log('AdminUserRepository::paginateRepresentatives error: ' . $e->getMessage());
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
     * Retrieve single representative details for review.
     * Strictly omits password hashes, reset tokens, and secrets.
     *
     * @param int $id
     * @return array<string, mixed>|null
     */
    public function findRepresentativeById(int $id): ?array
    {
        try {
            $hasApproval = (new UserRepository())->hasApprovalStatusColumn();
            $approvalSelect = $hasApproval ? "u.approval_status, u.rejection_reason, u.admin_notes, u.reviewed_by, u.reviewed_at," : "u.approval_status, NULL AS rejection_reason, NULL AS admin_notes, NULL AS reviewed_by, NULL AS reviewed_at,";

            $sql = "
                SELECT 
                    u.id,
                    u.full_name,
                    u.email,
                    u.phone,
                    u.nationality,
                    u.national_id,
                    u.avatar_url,
                    u.is_active,
                    {$approvalSelect}
                    u.email_verified_at,
                    u.created_at,
                    u.updated_at,
                    r.name AS role_code,
                    r.display_name_ar AS role_name_ar,
                    r.display_name_en AS role_name_en,
                    COALESCE(comp.id, sub_comp.id) AS company_id,
                    COALESCE(comp.name_ar, sub_comp.name_ar) AS company_name_ar,
                    COALESCE(comp.name_en, sub_comp.name_en) AS company_name_en,
                    comp.commercial_registration_number,
                    comp.license_number,
                    comp.license_status,
                    comp.headquarters_city,
                    comp.official_email AS company_email,
                    comp.official_phone AS company_phone,
                    rev_u.full_name AS reviewer_name,
                    cs_meta.submissions_count
                FROM users u
                JOIN roles r ON u.role_id = r.id
                LEFT JOIN companies comp ON comp.representative_id = u.id
                LEFT JOIN (
                    SELECT 
                        representative_id, 
                        MAX(company_id) AS company_id,
                        COUNT(id) AS submissions_count
                    FROM campaign_submissions 
                    GROUP BY representative_id
                ) cs_meta ON cs_meta.representative_id = u.id
                LEFT JOIN companies sub_comp ON cs_meta.company_id = sub_comp.id
                LEFT JOIN users rev_u ON " . ($hasApproval ? "u.reviewed_by = rev_u.id" : "1 = 0") . "
                WHERE u.id = :id AND r.name = 'campaign_representative'
                LIMIT 1
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            error_log('AdminUserRepository::findRepresentativeById error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Approve a representative account.
     * Transitions: pending_approval -> approved
     * Does NOT touch campaigns or campaign approvals.
     *
     * @param int $userId
     * @param int $adminUserId
     * @param string|null $adminNotes
     * @param string|null $ipAddress
     * @param string|null $userAgent
     * @return bool
     */
    public function approveRepresentative(
        int $userId,
        int $adminUserId,
        ?string $adminNotes = null,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): bool {
        try {
            $this->beginTransaction();

            $stmt = $this->db->prepare("SELECT id, is_active FROM users WHERE id = :id FOR UPDATE");
            $stmt->execute([':id' => $userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                $this->rollBack();
                return false;
            }

            $hasApproval = (new UserRepository())->hasApprovalStatusColumn();
            if ($hasApproval) {
                $updateStmt = $this->db->prepare("
                    UPDATE users 
                    SET approval_status = 'approved',
                        rejection_reason = NULL,
                        admin_notes = :admin_notes,
                        reviewed_by = :reviewed_by,
                        reviewed_at = NOW(),
                        updated_at = NOW()
                    WHERE id = :id
                ");
                $updateStmt->execute([
                    ':admin_notes' => !empty($adminNotes) ? trim($adminNotes) : null,
                    ':reviewed_by' => $adminUserId,
                    ':id'          => $userId,
                ]);
            }

            // Write immutable audit log
            $auditStmt = $this->db->prepare("
                INSERT INTO audit_logs (
                    actor_user_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent, created_at
                ) VALUES (
                    :actor_user_id, 'representative_account_approved', 'users', :entity_id, :old_values, :new_values, :ip_address, :user_agent, NOW()
                )
            ");
            $auditStmt->execute([
                ':actor_user_id' => $adminUserId,
                ':entity_id'     => $userId,
                ':old_values'    => json_encode(['approval_status' => 'pending_approval'], JSON_UNESCAPED_UNICODE),
                ':new_values'    => json_encode(['approval_status' => 'approved', 'reviewed_by' => $adminUserId], JSON_UNESCAPED_UNICODE),
                ':ip_address'    => $ipAddress,
                ':user_agent'    => $userAgent ? mb_substr($userAgent, 0, 255) : null,
            ]);

            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollBack();
            error_log('AdminUserRepository::approveRepresentative error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Reject a representative account with mandatory reason.
     * Transitions: pending_approval -> rejected
     * Account is NEVER hard-deleted.
     *
     * @param int $userId
     * @param string $rejectionReason Representative-visible reason
     * @param int $adminUserId
     * @param string|null $adminNotes Internal admin notes only
     * @param string|null $ipAddress
     * @param string|null $userAgent
     * @return bool
     */
    public function rejectRepresentative(
        int $userId,
        string $rejectionReason,
        int $adminUserId,
        ?string $adminNotes = null,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): bool {
        $cleanReason = trim($rejectionReason);
        if ($cleanReason === '') {
            return false;
        }

        try {
            $this->beginTransaction();

            $stmt = $this->db->prepare("SELECT id, is_active FROM users WHERE id = :id FOR UPDATE");
            $stmt->execute([':id' => $userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                $this->rollBack();
                return false;
            }

            $hasApproval = (new UserRepository())->hasApprovalStatusColumn();
            if ($hasApproval) {
                $updateStmt = $this->db->prepare("
                    UPDATE users 
                    SET approval_status = 'rejected',
                        rejection_reason = :rejection_reason,
                        admin_notes = :admin_notes,
                        reviewed_by = :reviewed_by,
                        reviewed_at = NOW(),
                        updated_at = NOW()
                    WHERE id = :id
                ");
                $updateStmt->execute([
                    ':rejection_reason' => $cleanReason,
                    ':admin_notes'      => !empty($adminNotes) ? trim($adminNotes) : null,
                    ':reviewed_by'      => $adminUserId,
                    ':id'               => $userId,
                ]);
            }

            // Write immutable audit log
            $auditStmt = $this->db->prepare("
                INSERT INTO audit_logs (
                    actor_user_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent, created_at
                ) VALUES (
                    :actor_user_id, 'representative_account_rejected', 'users', :entity_id, :old_values, :new_values, :ip_address, :user_agent, NOW()
                )
            ");
            $auditStmt->execute([
                ':actor_user_id' => $adminUserId,
                ':entity_id'     => $userId,
                ':old_values'    => json_encode(['approval_status' => 'pending_approval'], JSON_UNESCAPED_UNICODE),
                ':new_values'    => json_encode([
                    'approval_status'  => 'rejected',
                    'rejection_reason' => $cleanReason,
                    'reviewed_by'      => $adminUserId
                ], JSON_UNESCAPED_UNICODE),
                ':ip_address'    => $ipAddress,
                ':user_agent'    => $userAgent ? mb_substr($userAgent, 0, 255) : null,
            ]);

            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollBack();
            error_log('AdminUserRepository::rejectRepresentative error: ' . $e->getMessage());
            return false;
        }
    }
}
