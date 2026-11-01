<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use HajjPlatform\Core\Database;
use PDO;
use Throwable;

class RepresentativeTransportRepository extends BaseRepository
{
    /**
     * Compute authentic aggregated KPI metrics for representative transportation.
     * Guaranteed server-side ownership enforcement (IDOR prevention).
     * Protected against row-multiplication via EXISTS subquery rather than JOINing campaign_submissions.
     * Strictly based on real schema:
     * - total: count of all transportation records owned by representative
     * - city_to_makkah: count of records where route_type = 'city_to_makkah' (From Departure City)
     * - holy_sites: count of records where route_type = 'holy_sites_corridor' (Between Holy Sites)
     * - campaigns_count: distinct count of campaigns having at least one transportation record
     *
     * @param int $repUserId Authenticated representative user ID
     * @return array{total: int, city_to_makkah: int, holy_sites: int, campaigns_count: int}
     */
    public function getRepresentativeTransportKpis(int $repUserId): array
    {
        $kpis = [
            'total'           => 0,
            'city_to_makkah'  => 0,
            'holy_sites'      => 0,
            'campaigns_count' => 0,
        ];

        try {
            $sql = "
                SELECT 
                    COUNT(ct.id) AS total_count,
                    SUM(CASE WHEN ct.route_type = 'city_to_makkah' THEN 1 ELSE 0 END) AS city_to_makkah_count,
                    SUM(CASE WHEN ct.route_type = 'holy_sites_corridor' THEN 1 ELSE 0 END) AS holy_sites_count,
                    COUNT(DISTINCT ct.campaign_id) AS campaigns_count
                FROM campaign_transportation ct
                JOIN campaigns c ON ct.campaign_id = c.id
                JOIN companies comp ON c.company_id = comp.id
                WHERE (
                    comp.representative_id = :rep_id_comp
                    OR EXISTS (
                        SELECT 1
                        FROM campaign_submissions cs
                        WHERE cs.campaign_id = c.id
                          AND cs.representative_id = :rep_id_cs
                    )
                )
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':rep_id_comp' => $repUserId,
                ':rep_id_cs'   => $repUserId,
            ]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($row) {
                $kpis['total']           = (int)($row['total_count'] ?? 0);
                $kpis['city_to_makkah']  = (int)($row['city_to_makkah_count'] ?? 0);
                $kpis['holy_sites']      = (int)($row['holy_sites_count'] ?? 0);
                $kpis['campaigns_count'] = (int)($row['campaigns_count'] ?? 0);
            }
        } catch (Throwable $e) {
            error_log('RepresentativeTransportRepository::getRepresentativeTransportKpis error: ' . $e->getMessage());
        }

        return $kpis;
    }

    /**
     * Retrieve paginated list of representative-owned transportation records.
     * Strictly filters by representative ownership without row-multiplication risk.
     *
     * @param int $repUserId
     * @param array<string, mixed> $filters
     * @param int $page
     * @param int $perPage
     * @return array{items: array, total: int, page: int, per_page: int, total_pages: int}
     */
    public function getPaginatedTransport(int $repUserId, array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = [
            '(
                comp.representative_id = :rep_id_comp
                OR EXISTS (
                    SELECT 1
                    FROM campaign_submissions cs
                    WHERE cs.campaign_id = c.id
                      AND cs.representative_id = :rep_id_cs
                )
            )'
        ];
        $params = [
            ':rep_id_comp' => $repUserId,
            ':rep_id_cs'   => $repUserId,
        ];

        // Filter: Specific campaign
        if (!empty($filters['campaign_id'])) {
            $where[] = "ct.campaign_id = :filter_camp_id";
            $params[':filter_camp_id'] = (int)$filters['campaign_id'];
        }

        // Filter: Transport mode
        if (!empty($filters['transport_mode_id'])) {
            $where[] = "ct.transport_mode_id = :filter_mode_id";
            $params[':filter_mode_id'] = (int)$filters['transport_mode_id'];
        }

        // Filter: Route type (city_to_makkah, holy_sites_corridor, internal_shuttle, other)
        if (!empty($filters['route_type']) && $filters['route_type'] !== 'all') {
            $where[] = "ct.route_type = :filter_route_type";
            $params[':filter_route_type'] = (string)$filters['route_type'];
        }

        // Filter: Search term
        if (!empty($filters['search'])) {
            $where[] = "(
                c.campaign_name_ar LIKE :search_term 
                OR c.campaign_name_en LIKE :search_term 
                OR ct.origin LIKE :search_term 
                OR ct.destination LIKE :search_term 
                OR ct.provider_name LIKE :search_term 
                OR ct.vehicle_type LIKE :search_term 
                OR ct.route_notes LIKE :search_term
            )";
            $params[':search_term'] = '%' . trim((string)$filters['search']) . '%';
        }

        $whereSql = implode(' AND ', $where);

        try {
            // Count total matching (no cs join prevents duplication)
            $countSql = "
                SELECT COUNT(ct.id)
                FROM campaign_transportation ct
                JOIN campaigns c ON ct.campaign_id = c.id
                JOIN companies comp ON c.company_id = comp.id
                JOIN transport_modes tm ON ct.transport_mode_id = tm.id
                WHERE {$whereSql}
            ";
            $countStmt = $this->db->prepare($countSql);
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();

            if ($total === 0) {
                return [
                    'items'       => [],
                    'total'       => 0,
                    'page'        => $page,
                    'per_page'    => $perPage,
                    'total_pages' => 0,
                ];
            }

            // Fetch records using scalar subquery for latest submission
            $dataSql = "
                SELECT 
                    ct.id,
                    ct.campaign_id,
                    ct.transport_mode_id,
                    ct.route_type,
                    ct.origin,
                    ct.destination,
                    ct.provider_name,
                    ct.vehicle_type,
                    ct.schedule_text,
                    ct.departure_time,
                    ct.arrival_time,
                    ct.route_notes,
                    ct.included_in_price,
                    ct.extra_cost,
                    ct.created_at,
                    ct.updated_at,
                    c.campaign_name_ar,
                    c.campaign_name_en,
                    c.season_year,
                    c.visibility_status,
                    c.verification_summary,
                    (
                        SELECT cs.id 
                        FROM campaign_submissions cs 
                        WHERE cs.campaign_id = c.id 
                        ORDER BY cs.id DESC 
                        LIMIT 1
                    ) AS submission_id,
                    (
                        SELECT cs.submission_status 
                        FROM campaign_submissions cs 
                        WHERE cs.campaign_id = c.id 
                        ORDER BY cs.id DESC 
                        LIMIT 1
                    ) AS submission_status,
                    comp.name_ar AS company_name_ar,
                    comp.name_en AS company_name_en,
                    tm.code AS mode_code,
                    tm.name_ar AS mode_name_ar,
                    tm.name_en AS mode_name_en
                FROM campaign_transportation ct
                JOIN campaigns c ON ct.campaign_id = c.id
                JOIN companies comp ON c.company_id = comp.id
                JOIN transport_modes tm ON ct.transport_mode_id = tm.id
                WHERE {$whereSql}
                ORDER BY ct.id DESC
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

            // Add lifecycle editable flag
            foreach ($items as &$item) {
                $status = $item['submission_status'] ?? $item['visibility_status'] ?? 'draft';
                $item['is_editable'] = in_array($status, ['draft', 'changes_requested'], true);
            }
            unset($item);

            return [
                'items'       => $items,
                'total'       => $total,
                'page'        => $page,
                'per_page'    => $perPage,
                'total_pages' => (int)ceil($total / $perPage),
            ];
        } catch (Throwable $e) {
            error_log('RepresentativeTransportRepository::getPaginatedTransport error: ' . $e->getMessage());
            return [
                'items'       => [],
                'total'       => 0,
                'page'        => $page,
                'per_page'    => $perPage,
                'total_pages' => 0,
            ];
        }
    }

    /**
     * Retrieve all canonical transport modes from transport_modes table.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getTransportModes(): array
    {
        try {
            $stmt = $this->db->query("
                SELECT id, code, name_ar, name_en
                FROM transport_modes
                ORDER BY id ASC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('RepresentativeTransportRepository::getTransportModes error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Retrieve campaigns owned by the representative.
     * Protected against duplication via EXISTS subquery.
     * Optionally filters only editable campaigns (draft, changes_requested).
     *
     * @param int $repUserId
     * @param bool $onlyEditable
     * @return array<int, array<string, mixed>>
     */
    public function getRepresentativeCampaigns(int $repUserId, bool $onlyEditable = false): array
    {
        try {
            $where = [
                '(
                    comp.representative_id = :rep_id_comp
                    OR EXISTS (
                        SELECT 1
                        FROM campaign_submissions cs
                        WHERE cs.campaign_id = c.id
                          AND cs.representative_id = :rep_id_cs
                    )
                )'
            ];

            if ($onlyEditable) {
                $where[] = "COALESCE(
                    (SELECT cs.submission_status FROM campaign_submissions cs WHERE cs.campaign_id = c.id ORDER BY cs.id DESC LIMIT 1),
                    c.visibility_status
                ) IN ('draft', 'changes_requested')";
            }

            $whereSql = implode(' AND ', $where);

            $sql = "
                SELECT 
                    c.id,
                    c.campaign_name_ar,
                    c.campaign_name_en,
                    c.season_year,
                    c.visibility_status,
                    (
                        SELECT cs.id 
                        FROM campaign_submissions cs 
                        WHERE cs.campaign_id = c.id 
                        ORDER BY cs.id DESC 
                        LIMIT 1
                    ) AS submission_id,
                    (
                        SELECT cs.submission_status 
                        FROM campaign_submissions cs 
                        WHERE cs.campaign_id = c.id 
                        ORDER BY cs.id DESC 
                        LIMIT 1
                    ) AS submission_status
                FROM campaigns c
                JOIN companies comp ON c.company_id = comp.id
                WHERE {$whereSql}
                ORDER BY c.created_at DESC, c.id DESC
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':rep_id_comp' => $repUserId,
                ':rep_id_cs'   => $repUserId,
            ]);

            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('RepresentativeTransportRepository::getRepresentativeCampaigns error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Fetch single transportation record with full details, strictly verifying ownership.
     * Protected against duplication via EXISTS subquery.
     *
     * @param int $transportId
     * @param int $repUserId
     * @return array<string, mixed>|null
     */
    public function getTransportByIdAndRep(int $transportId, int $repUserId): ?array
    {
        try {
            $sql = "
                SELECT 
                    ct.id,
                    ct.campaign_id,
                    ct.transport_mode_id,
                    ct.route_type,
                    ct.origin,
                    ct.destination,
                    ct.provider_name,
                    ct.vehicle_type,
                    ct.schedule_text,
                    ct.departure_time,
                    ct.arrival_time,
                    ct.route_notes,
                    ct.included_in_price,
                    ct.extra_cost,
                    ct.created_at,
                    ct.updated_at,
                    c.campaign_name_ar,
                    c.campaign_name_en,
                    c.season_year,
                    c.visibility_status,
                    c.verification_summary,
                    (
                        SELECT cs.id 
                        FROM campaign_submissions cs 
                        WHERE cs.campaign_id = c.id 
                        ORDER BY cs.id DESC 
                        LIMIT 1
                    ) AS submission_id,
                    (
                        SELECT cs.submission_status 
                        FROM campaign_submissions cs 
                        WHERE cs.campaign_id = c.id 
                        ORDER BY cs.id DESC 
                        LIMIT 1
                    ) AS submission_status,
                    comp.name_ar AS company_name_ar,
                    comp.name_en AS company_name_en,
                    tm.code AS mode_code,
                    tm.name_ar AS mode_name_ar,
                    tm.name_en AS mode_name_en
                FROM campaign_transportation ct
                JOIN campaigns c ON ct.campaign_id = c.id
                JOIN companies comp ON c.company_id = comp.id
                JOIN transport_modes tm ON ct.transport_mode_id = tm.id
                WHERE ct.id = :trans_id
                  AND (
                      comp.representative_id = :rep_id_comp
                      OR EXISTS (
                          SELECT 1
                          FROM campaign_submissions cs
                          WHERE cs.campaign_id = c.id
                            AND cs.representative_id = :rep_id_cs
                      )
                  )
                LIMIT 1
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':trans_id'     => $transportId,
                ':rep_id_comp'  => $repUserId,
                ':rep_id_cs'    => $repUserId,
            ]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                return null;
            }

            $status = $row['submission_status'] ?? $row['visibility_status'] ?? 'draft';
            $row['is_editable'] = in_array($status, ['draft', 'changes_requested'], true);

            return $row;
        } catch (Throwable $e) {
            error_log('RepresentativeTransportRepository::getTransportByIdAndRep error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Create transportation record attached to representative-owned campaign.
     * Enforces ownership, campaign editability, schema validation, and step completion.
     *
     * @param int $campaignId
     * @param int $repUserId
     * @param array<string, mixed> $data
     * @return array{success: bool, message: string, transport_id?: int}
     */
    public function createTransport(int $campaignId, int $repUserId, array $data): array
    {
        // 1. Verify campaign ownership & editability
        $submissionRepo = new CampaignSubmissionRepository();
        $campaign = $submissionRepo->getCampaignSubmissionForWizard($campaignId, $repUserId);
        if (!$campaign) {
            return ['success' => false, 'message' => 'الحملة المحددة غير موجودة أو لا تملك صلاحية الوصول إليها.'];
        }

        $subStatus = $campaign['submission_status'] ?? $campaign['visibility_status'] ?? 'draft';
        if (!in_array($subStatus, ['draft', 'changes_requested'], true)) {
            return ['success' => false, 'message' => 'لا يمكن إضافة بيانات نقل لحملة ليست في حالة مسودة أو مطلوب تعديلها.'];
        }

        // 2. Validate transport mode
        $modeId = (int)($data['transport_mode_id'] ?? 0);
        if ($modeId <= 0) {
            return ['success' => false, 'message' => 'يرجى تحديد وسيلة النقل المعتمدة.'];
        }

        $modeCheck = $this->db->prepare("SELECT id FROM transport_modes WHERE id = :mode_id LIMIT 1");
        $modeCheck->execute([':mode_id' => $modeId]);
        if (!$modeCheck->fetch()) {
            return ['success' => false, 'message' => 'وسيلة النقل المحددة غير صالحة.'];
        }

        // 3. Validate route type
        $allowedRouteTypes = ['city_to_makkah', 'holy_sites_corridor', 'internal_shuttle', 'other'];
        $routeType = (string)($data['route_type'] ?? 'city_to_makkah');
        if (!in_array($routeType, $allowedRouteTypes, true)) {
            $routeType = 'city_to_makkah';
        }

        // 4. Validate origin & destination
        $origin = trim((string)($data['origin'] ?? ''));
        $destination = trim((string)($data['destination'] ?? ''));
        if ($origin === '') {
            return ['success' => false, 'message' => 'يرجى إدخال نقطة / مدينة الانطلاق.'];
        }
        if ($destination === '') {
            return ['success' => false, 'message' => 'يرجى إدخال وجهة / نقطة الوصول.'];
        }

        // 5. Sanitize other fields
        $providerName = !empty($data['provider_name']) ? trim((string)$data['provider_name']) : null;
        $vehicleType  = !empty($data['vehicle_type']) ? trim((string)$data['vehicle_type']) : null;
        $scheduleText = !empty($data['schedule_text']) ? trim((string)$data['schedule_text']) : null;
        $departureTime = !empty($data['departure_time']) ? trim((string)$data['departure_time']) : null;
        $arrivalTime   = !empty($data['arrival_time']) ? trim((string)$data['arrival_time']) : null;
        $routeNotes   = !empty($data['route_notes']) ? trim((string)$data['route_notes']) : null;
        $included     = isset($data['included_in_price']) ? (int)(bool)$data['included_in_price'] : 1;
        $extraCost    = (isset($data['extra_cost']) && $data['extra_cost'] !== '' && !$included) 
            ? (float)$data['extra_cost'] 
            : null;

        try {
            $sql = "
                INSERT INTO campaign_transportation (
                    campaign_id, transport_mode_id, route_type, origin, destination,
                    provider_name, vehicle_type, schedule_text, departure_time, arrival_time,
                    route_notes, included_in_price, extra_cost, created_at, updated_at
                ) VALUES (
                    :camp_id, :mode_id, :route_type, :origin, :destination,
                    :provider_name, :vehicle_type, :schedule_text, :departure_time, :arrival_time,
                    :route_notes, :included, :extra_cost, NOW(), NOW()
                )
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':camp_id'        => $campaignId,
                ':mode_id'        => $modeId,
                ':route_type'     => $routeType,
                ':origin'         => $origin,
                ':destination'    => $destination,
                ':provider_name'  => $providerName,
                ':vehicle_type'   => $vehicleType,
                ':schedule_text'  => $scheduleText,
                ':departure_time' => $departureTime,
                ':arrival_time'   => $arrivalTime,
                ':route_notes'    => $routeNotes,
                ':included'       => $included,
                ':extra_cost'     => $extraCost,
            ]);
            $transId = (int)$this->db->lastInsertId();

            // Mark Step 3 (transportation) completed in submission wizard (single canonical synchronization)
            if (!empty($campaign['submission_id'])) {
                $submissionRepo->markStepCompleted((int)$campaign['submission_id'], 3, 'transportation');
            }

            return [
                'success'      => true,
                'message'      => 'تمت إضافة خدمة النقل بنجاح.',
                'transport_id' => $transId,
            ];
        } catch (Throwable $e) {
            error_log('RepresentativeTransportRepository::createTransport error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'حدث خطأ أثناء حفظ بيانات النقل: ' . $e->getMessage()];
        }
    }

    /**
     * Update transportation record owned by representative.
     * Enforces ownership, campaign editability, schema validation.
     *
     * @param int $transportId
     * @param int $repUserId
     * @param array<string, mixed> $data
     * @return array{success: bool, message: string}
     */
    public function updateTransport(int $transportId, int $repUserId, array $data): array
    {
        // 1. Verify existence & ownership
        $existing = $this->getTransportByIdAndRep($transportId, $repUserId);
        if (!$existing) {
            return ['success' => false, 'message' => 'سجل النقل غير موجود أو لا تملك صلاحية تعديله.'];
        }

        if (empty($existing['is_editable'])) {
            return ['success' => false, 'message' => 'لا يمكن تعديل خدمة النقل لأن الحملة المرتبطة بها ليست في حالة مسودة أو مطلوب تعديلها.'];
        }

        // 2. Validate transport mode
        $modeId = (int)($data['transport_mode_id'] ?? $existing['transport_mode_id']);
        if ($modeId <= 0) {
            return ['success' => false, 'message' => 'يرجى تحديد وسيلة النقل المعتمدة.'];
        }

        $modeCheck = $this->db->prepare("SELECT id FROM transport_modes WHERE id = :mode_id LIMIT 1");
        $modeCheck->execute([':mode_id' => $modeId]);
        if (!$modeCheck->fetch()) {
            return ['success' => false, 'message' => 'وسيلة النقل المحددة غير صالحة.'];
        }

        // 3. Validate route type
        $allowedRouteTypes = ['city_to_makkah', 'holy_sites_corridor', 'internal_shuttle', 'other'];
        $routeType = (string)($data['route_type'] ?? $existing['route_type']);
        if (!in_array($routeType, $allowedRouteTypes, true)) {
            $routeType = 'city_to_makkah';
        }

        // 4. Validate origin & destination
        $origin = trim((string)($data['origin'] ?? $existing['origin']));
        $destination = trim((string)($data['destination'] ?? $existing['destination']));
        if ($origin === '') {
            return ['success' => false, 'message' => 'يرجى إدخال نقطة / مدينة الانطلاق.'];
        }
        if ($destination === '') {
            return ['success' => false, 'message' => 'يرجى إدخال وجهة / نقطة الوصول.'];
        }

        // 5. Sanitize other fields
        $providerName = isset($data['provider_name']) ? (trim((string)$data['provider_name']) ?: null) : $existing['provider_name'];
        $vehicleType  = isset($data['vehicle_type']) ? (trim((string)$data['vehicle_type']) ?: null) : $existing['vehicle_type'];
        $scheduleText = isset($data['schedule_text']) ? (trim((string)$data['schedule_text']) ?: null) : $existing['schedule_text'];
        $departureTime = isset($data['departure_time']) ? (trim((string)$data['departure_time']) ?: null) : $existing['departure_time'];
        $arrivalTime   = isset($data['arrival_time']) ? (trim((string)$data['arrival_time']) ?: null) : $existing['arrival_time'];
        $routeNotes   = isset($data['route_notes']) ? (trim((string)$data['route_notes']) ?: null) : $existing['route_notes'];
        $included     = isset($data['included_in_price']) ? (int)(bool)$data['included_in_price'] : (int)$existing['included_in_price'];
        $extraCost    = (isset($data['extra_cost']) && $data['extra_cost'] !== '' && !$included) 
            ? (float)$data['extra_cost'] 
            : null;

        try {
            $sql = "
                UPDATE campaign_transportation SET
                    transport_mode_id = :mode_id,
                    route_type        = :route_type,
                    origin            = :origin,
                    destination       = :destination,
                    provider_name     = :provider_name,
                    vehicle_type      = :vehicle_type,
                    schedule_text     = :schedule_text,
                    departure_time    = :departure_time,
                    arrival_time      = :arrival_time,
                    route_notes       = :route_notes,
                    included_in_price = :included,
                    extra_cost        = :extra_cost,
                    updated_at        = NOW()
                WHERE id = :id
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':id'             => $transportId,
                ':mode_id'        => $modeId,
                ':route_type'     => $routeType,
                ':origin'         => $origin,
                ':destination'    => $destination,
                ':provider_name'  => $providerName,
                ':vehicle_type'   => $vehicleType,
                ':schedule_text'  => $scheduleText,
                ':departure_time' => $departureTime,
                ':arrival_time'   => $arrivalTime,
                ':route_notes'    => $routeNotes,
                ':included'       => $included,
                ':extra_cost'     => $extraCost,
            ]);

            return ['success' => true, 'message' => 'تم تحديث خدمة النقل بنجاح.'];
        } catch (Throwable $e) {
            error_log('RepresentativeTransportRepository::updateTransport error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'حدث خطأ أثناء تعديل بيانات النقل: ' . $e->getMessage()];
        }
    }

    /**
     * Delete transportation record owned by representative.
     * Enforces ownership, campaign editability, and Step 3 synchronization.
     *
     * Rules:
     * - Physical deletion allowed ONLY for editable campaigns (draft, changes_requested)
     * - Blocked for: submitted, under_review, approved, published, rejected, archived
     * - Blocked if active verification records reference this transport item
     * - If the LAST transportation record is deleted, Step 3 is reset to is_completed = 0
     *
     * @param int $transportId
     * @param int $repUserId
     * @return array{success: bool, message: string}
     */
    public function deleteTransport(int $transportId, int $repUserId): array
    {
        $existing = $this->getTransportByIdAndRep($transportId, $repUserId);
        if (!$existing) {
            return ['success' => false, 'message' => 'سجل النقل غير موجود أو لا تملك صلاحية حذفه.'];
        }

        $status = $existing['submission_status'] ?? $existing['visibility_status'] ?? 'draft';
        if (!in_array($status, ['draft', 'changes_requested'], true)) {
            return [
                'success' => false, 
                'message' => 'لا يمكن حذف خدمة النقل لأن الحملة ليست في حالة قابلة للتعديل (مسودة أو مطلوب تعديلها).'
            ];
        }

        // Safety check: ensure no active verification_records reference this transport item
        try {
            $checkVr = $this->db->prepare("
                SELECT COUNT(*) FROM verification_records 
                WHERE entity_type IN ('campaign_transportation', 'transportation', 'transport') 
                  AND entity_id = :id
            ");
            $checkVr->execute([':id' => $transportId]);
            if ((int)$checkVr->fetchColumn() > 0) {
                return [
                    'success' => false, 
                    'message' => 'لا يمكن حذف سجل النقل لوجود سجلات توثيق وتدقيق مرتبطة به.'
                ];
            }

            $campaignId = (int)$existing['campaign_id'];

            // Execute physical deletion
            $stmt = $this->db->prepare("DELETE FROM campaign_transportation WHERE id = :id");
            $stmt->execute([':id' => $transportId]);

            // Step 3 Synchronization: Check remaining transportation records for this campaign
            $remainingStmt = $this->db->prepare("SELECT COUNT(*) FROM campaign_transportation WHERE campaign_id = :camp_id");
            $remainingStmt->execute([':camp_id' => $campaignId]);
            $remainingCount = (int)$remainingStmt->fetchColumn();

            if ($remainingCount === 0) {
                // If the LAST transportation record is removed: Step 3 is_completed = 0
                $subStmt = $this->db->prepare("SELECT id FROM campaign_submissions WHERE campaign_id = :camp_id");
                $subStmt->execute([':camp_id' => $campaignId]);
                $submissionIds = $subStmt->fetchAll(PDO::FETCH_COLUMN);

                $submissionRepo = new CampaignSubmissionRepository();
                foreach ($submissionIds as $subId) {
                    $submissionRepo->markStepIncomplete((int)$subId, 3);
                }
            }

            return ['success' => true, 'message' => 'تم حذف خدمة النقل بنجاح.'];
        } catch (Throwable $e) {
            error_log('RepresentativeTransportRepository::deleteTransport error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'حدث خطأ أثناء حذف خدمة النقل: ' . $e->getMessage()];
        }
    }
}
