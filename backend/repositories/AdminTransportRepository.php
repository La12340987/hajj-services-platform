<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use PDO;
use Throwable;

class AdminTransportRepository extends BaseRepository
{
    /**
     * Retrieve authentic KPI counts for the Admin Transportation Management page.
     * Calculated strictly from campaign_transportation, transport_modes, and verification_records.
     *
     * @return array<string, int>
     */
    public function getCounts(): array
    {
        $counts = [
            'total'      => 0,
            'makkah'     => 0,
            'mina'       => 0,
            'arafat'     => 0,
            'muzdalifah' => 0,
            'verified'   => 0,
        ];

        try {
            // 1. Total transportation records
            $stmt = $this->db->query("SELECT COUNT(*) FROM campaign_transportation");
            $counts['total'] = (int)$stmt->fetchColumn();

            // 2. Makkah records (Origin/Destination or city_to_makkah corridor)
            $stmt = $this->db->query("
                SELECT COUNT(ct.id) 
                FROM campaign_transportation ct 
                WHERE ct.origin LIKE '%مكة%' 
                   OR ct.destination LIKE '%مكة%' 
                   OR ct.origin LIKE '%makkah%' 
                   OR ct.destination LIKE '%makkah%' 
                   OR ct.route_type = 'city_to_makkah'
            ");
            $counts['makkah'] = (int)$stmt->fetchColumn();

            // 3. Mina records
            $stmt = $this->db->query("
                SELECT COUNT(ct.id) 
                FROM campaign_transportation ct 
                WHERE ct.origin LIKE '%منى%' 
                   OR ct.destination LIKE '%منى%' 
                   OR ct.origin LIKE '%mina%' 
                   OR ct.destination LIKE '%mina%'
            ");
            $counts['mina'] = (int)$stmt->fetchColumn();

            // 4. Arafat records
            $stmt = $this->db->query("
                SELECT COUNT(ct.id) 
                FROM campaign_transportation ct 
                WHERE ct.origin LIKE '%عرفات%' 
                   OR ct.destination LIKE '%عرفات%' 
                   OR ct.origin LIKE '%arafat%' 
                   OR ct.destination LIKE '%arafat%'
            ");
            $counts['arafat'] = (int)$stmt->fetchColumn();

            // 5. Muzdalifah records
            $stmt = $this->db->query("
                SELECT COUNT(ct.id) 
                FROM campaign_transportation ct 
                WHERE ct.origin LIKE '%مزدلفة%' 
                   OR ct.destination LIKE '%مزدلفة%' 
                   OR ct.origin LIKE '%muzdalifah%' 
                   OR ct.destination LIKE '%muzdalifah%'
            ");
            $counts['muzdalifah'] = (int)$stmt->fetchColumn();

            // 6. Verified records (field-level verification status = 'verified')
            $stmt = $this->db->query("
                SELECT COUNT(DISTINCT ct.id) 
                FROM campaign_transportation ct 
                JOIN verification_records vr ON (
                    vr.entity_type IN ('campaign_transportation', 'transportation', 'transport') 
                    AND vr.entity_id = ct.id 
                    AND vr.status = 'verified' 
                    AND vr.is_current = 1
                )
            ");
            $counts['verified'] = (int)$stmt->fetchColumn();
        } catch (Throwable $e) {
            error_log('AdminTransportRepository::getCounts error: ' . $e->getMessage());
        }

        return $counts;
    }

    /**
     * Retrieve canonical transport modes from transport_modes table.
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
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            error_log('AdminTransportRepository::getTransportModes error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Retrieve campaigns list for filtering.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCampaignsList(): array
    {
        try {
            $stmt = $this->db->query("
                SELECT c.id, c.campaign_name_ar, c.campaign_name_en, c.company_id, co.name_ar AS company_name
                FROM campaigns c
                LEFT JOIN companies co ON c.company_id = co.id
                ORDER BY c.campaign_name_ar ASC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('AdminTransportRepository::getCampaignsList error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Paginate transportation records with filters, search, and relations.
     *
     * @param array<string, mixed> $filters
     * @param int $page
     * @param int $perPage
     * @return array<string, mixed>
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = [];
        $params = [];

        // 1. Text Search: Origin, Destination, Provider name, Vehicle type, Campaign name, Company name
        if (!empty($filters['search'])) {
            $term = trim((string)$filters['search']);
            $where[] = "(
                ct.origin LIKE :term1
                OR ct.destination LIKE :term2
                OR ct.provider_name LIKE :term3
                OR ct.vehicle_type LIKE :term4
                OR c.campaign_name_ar LIKE :term5
                OR c.campaign_name_en LIKE :term6
                OR co.name_ar LIKE :term7
                OR co.name_en LIKE :term8
            )";
            $like = '%' . $term . '%';
            $params[':term1'] = $like;
            $params[':term2'] = $like;
            $params[':term3'] = $like;
            $params[':term4'] = $like;
            $params[':term5'] = $like;
            $params[':term6'] = $like;
            $params[':term7'] = $like;
            $params[':term8'] = $like;
        }

        // 2. Campaign Filter
        if (!empty($filters['campaign_id']) && $filters['campaign_id'] !== 'all') {
            $where[] = "ct.campaign_id = :campaign_id";
            $params[':campaign_id'] = (int)$filters['campaign_id'];
        }

        // 3. Transport Mode Filter
        if (!empty($filters['mode_id']) && $filters['mode_id'] !== 'all') {
            $where[] = "ct.transport_mode_id = :mode_id";
            $params[':mode_id'] = (int)$filters['mode_id'];
        }

        // 4. Route Type Filter
        if (!empty($filters['route_type']) && $filters['route_type'] !== 'all') {
            $where[] = "ct.route_type = :route_type";
            $params[':route_type'] = $filters['route_type'];
        }

        // 5. Canonical Location Filter (makkah, mina, arafat, muzdalifah)
        if (!empty($filters['location']) && $filters['location'] !== 'all') {
            $loc = strtolower(trim((string)$filters['location']));
            if ($loc === 'makkah') {
                $where[] = "(ct.origin LIKE '%مكة%' OR ct.destination LIKE '%مكة%' OR ct.origin LIKE '%makkah%' OR ct.destination LIKE '%makkah%' OR ct.route_type = 'city_to_makkah')";
            } elseif ($loc === 'mina') {
                $where[] = "(ct.origin LIKE '%منى%' OR ct.destination LIKE '%منى%' OR ct.origin LIKE '%mina%' OR ct.destination LIKE '%mina%')";
            } elseif ($loc === 'arafat') {
                $where[] = "(ct.origin LIKE '%عرفات%' OR ct.destination LIKE '%عرفات%' OR ct.origin LIKE '%arafat%' OR ct.destination LIKE '%arafat%')";
            } elseif ($loc === 'muzdalifah') {
                $where[] = "(ct.origin LIKE '%مزدلفة%' OR ct.destination LIKE '%مزدلفة%' OR ct.origin LIKE '%muzdalifah%' OR ct.destination LIKE '%muzdalifah%')";
            }
        }

        // 6. Verification Status Filter
        if (!empty($filters['verification_status']) && $filters['verification_status'] !== 'all') {
            if ($filters['verification_status'] === 'unverified') {
                $where[] = "(vr.status IS NULL OR vr.status = 'unverified')";
            } else {
                $where[] = "vr.status = :verif_status";
                $params[':verif_status'] = $filters['verification_status'];
            }
        }

        $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        try {
            // Count matching records
            $countSql = "
                SELECT COUNT(ct.id) 
                FROM campaign_transportation ct
                JOIN campaigns c ON ct.campaign_id = c.id
                LEFT JOIN companies co ON c.company_id = co.id
                LEFT JOIN transport_modes tm ON ct.transport_mode_id = tm.id
                LEFT JOIN verification_records vr ON (
                    vr.entity_type IN ('campaign_transportation', 'transportation', 'transport') 
                    AND vr.entity_id = ct.id 
                    AND vr.is_current = 1
                )
                {$whereSql}
            ";
            $countStmt = $this->db->prepare($countSql);
            foreach ($params as $k => $v) {
                $countStmt->bindValue($k, $v);
            }
            $countStmt->execute();
            $total = (int)$countStmt->fetchColumn();

            if ($total === 0) {
                return [
                    'items'      => [],
                    'total'      => 0,
                    'page'       => $page,
                    'perPage'    => $perPage,
                    'totalPages' => 0,
                ];
            }

            // Fetch records with efficient joins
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
                    c.slug AS campaign_slug,
                    c.permit_number AS campaign_permit_number,
                    co.name_ar AS company_name_ar,
                    co.name_en AS company_name_en,
                    tm.code AS mode_code,
                    tm.name_ar AS mode_name_ar,
                    tm.name_en AS mode_name_en,
                    COALESCE(vr.status, 'unverified') AS verification_status,
                    vr.verified_at AS verified_at
                FROM campaign_transportation ct
                JOIN campaigns c ON ct.campaign_id = c.id
                LEFT JOIN companies co ON c.company_id = co.id
                LEFT JOIN transport_modes tm ON ct.transport_mode_id = tm.id
                LEFT JOIN verification_records vr ON (
                    vr.entity_type IN ('campaign_transportation', 'transportation', 'transport') 
                    AND vr.entity_id = ct.id 
                    AND vr.is_current = 1
                )
                {$whereSql}
                ORDER BY ct.id DESC
                LIMIT :limit OFFSET :offset
            ";
            $stmt = $this->db->prepare($dataSql);
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();

            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $totalPages = (int)ceil($total / $perPage);

            return [
                'items'      => $items,
                'total'      => $total,
                'page'       => $page,
                'perPage'    => $perPage,
                'totalPages' => $totalPages,
            ];
        } catch (Throwable $e) {
            error_log('AdminTransportRepository::paginate error: ' . $e->getMessage());
            return [
                'items'      => [],
                'total'      => 0,
                'page'       => $page,
                'perPage'    => $perPage,
                'totalPages' => 0,
            ];
        }
    }

    /**
     * Find single transportation record by ID with full relations.
     *
     * @param int $id
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        try {
            $sql = "
                SELECT 
                    ct.*,
                    c.campaign_name_ar,
                    c.campaign_name_en,
                    c.slug AS campaign_slug,
                    c.permit_number AS campaign_permit_number,
                    co.name_ar AS company_name_ar,
                    co.name_en AS company_name_en,
                    tm.code AS mode_code,
                    tm.name_ar AS mode_name_ar,
                    tm.name_en AS mode_name_en,
                    COALESCE(vr.status, 'unverified') AS verification_status,
                    vr.verified_at AS verified_at,
                    vr.notes AS verification_notes
                FROM campaign_transportation ct
                JOIN campaigns c ON ct.campaign_id = c.id
                LEFT JOIN companies co ON c.company_id = co.id
                LEFT JOIN transport_modes tm ON ct.transport_mode_id = tm.id
                LEFT JOIN verification_records vr ON (
                    vr.entity_type IN ('campaign_transportation', 'transportation', 'transport') 
                    AND vr.entity_id = ct.id 
                    AND vr.is_current = 1
                )
                WHERE ct.id = :id
                LIMIT 1
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $id]);
            $record = $stmt->fetch(PDO::FETCH_ASSOC);
            return $record ?: null;
        } catch (Throwable $e) {
            error_log('AdminTransportRepository::findById error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Create a new campaign transportation record directly by an Administrator.
     *
     * @param array<string, mixed> $data
     * @param int $adminUserId
     * @param string|null $ipAddress
     * @param string|null $userAgent
     * @return array{success: bool, message?: string, id?: int, campaign_id?: int}
     */
    public function createTransport(
        array $data,
        int $adminUserId,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): array {
        $campaignId = (int)($data['campaign_id'] ?? 0);
        if ($campaignId <= 0) {
            return ['success' => false, 'message' => 'يجب تحديد الحملة التابع لها مسار النقل.'];
        }

        // Verify campaign exists
        $campStmt = $this->db->prepare("SELECT id, company_id, campaign_name_ar FROM campaigns WHERE id = :id LIMIT 1");
        $campStmt->execute([':id' => $campaignId]);
        $campaign = $campStmt->fetch(PDO::FETCH_ASSOC);
        if (!$campaign) {
            return ['success' => false, 'message' => 'الحملة المحددة غير موجودة في النظام.'];
        }

        // Verify transport_mode_id exists
        $modeId = (int)($data['transport_mode_id'] ?? 0);
        if ($modeId <= 0) {
            return ['success' => false, 'message' => 'يجب اختيار وسيلة النقل.'];
        }
        $modeStmt = $this->db->prepare("SELECT id, name_ar FROM transport_modes WHERE id = :id LIMIT 1");
        $modeStmt->execute([':id' => $modeId]);
        $mode = $modeStmt->fetch(PDO::FETCH_ASSOC);
        if (!$mode) {
            return ['success' => false, 'message' => 'وسيلة النقل المحددة غير صالحة.'];
        }

        $rawRoute = trim((string)($data['route_type'] ?? 'city_to_makkah'));
        $validRoutes = ['city_to_makkah', 'holy_sites_corridor', 'internal_shuttle', 'other'];
        $routeType = in_array($rawRoute, $validRoutes, true) ? $rawRoute : 'city_to_makkah';

        $origin = trim((string)($data['origin'] ?? ''));
        if ($origin === '') {
            return ['success' => false, 'message' => 'نقطة الانطلاق / التحرك مطلوبة.'];
        }
        if (mb_strlen($origin) > 150) {
            return ['success' => false, 'message' => 'نقطة الانطلاق يجب ألا تتجاوز 150 حرفاً.'];
        }

        $destination = trim((string)($data['destination'] ?? ''));
        if ($destination === '') {
            return ['success' => false, 'message' => 'نقطة الوصول مطلوبة.'];
        }
        if (mb_strlen($destination) > 150) {
            return ['success' => false, 'message' => 'نقطة الوصول يجب ألا تتجاوز 150 حرفاً.'];
        }

        $providerName = !empty($data['provider_name']) ? trim((string)$data['provider_name']) : null;
        $vehicleType = !empty($data['vehicle_type']) ? trim((string)$data['vehicle_type']) : null;
        $scheduleText = !empty($data['schedule_text']) ? trim((string)$data['schedule_text']) : null;
        $departureTime = !empty($data['departure_time']) ? trim((string)$data['departure_time']) : null;
        $arrivalTime = !empty($data['arrival_time']) ? trim((string)$data['arrival_time']) : null;
        $routeNotes = !empty($data['route_notes']) ? trim((string)$data['route_notes']) : null;
        $includedInPrice = isset($data['included_in_price']) && ((string)$data['included_in_price'] === '1' || $data['included_in_price'] === true) ? 1 : 0;
        $extraCost = (isset($data['extra_cost']) && is_numeric($data['extra_cost']) && (float)$data['extra_cost'] >= 0) ? round((float)$data['extra_cost'], 2) : null;

        try {
            $this->beginTransaction();

            $sql = "
                INSERT INTO campaign_transportation (
                    campaign_id, transport_mode_id, route_type, origin, destination,
                    provider_name, vehicle_type, schedule_text, departure_time, arrival_time,
                    route_notes, included_in_price, extra_cost, created_at, updated_at
                ) VALUES (
                    :camp_id, :mode_id, :route_type, :origin, :destination,
                    :provider, :vehicle, :schedule, :dep_time, :arr_time,
                    :notes, :included, :cost, NOW(), NOW()
                )
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':camp_id'     => $campaignId,
                ':mode_id'     => $modeId,
                ':route_type'  => $routeType,
                ':origin'      => $origin,
                ':destination' => $destination,
                ':provider'    => $providerName,
                ':vehicle'     => $vehicleType,
                ':schedule'    => $scheduleText,
                ':dep_time'    => $departureTime,
                ':arr_time'    => $arrivalTime,
                ':notes'       => $routeNotes,
                ':included'    => $includedInPrice,
                ':cost'        => $extraCost,
            ]);
            $transportId = (int)$this->db->lastInsertId();

            // Audit log
            $auditStmt = $this->db->prepare("
                INSERT INTO audit_logs (
                    actor_user_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent, created_at
                ) VALUES (
                    :uid, 'admin_create_transport', 'campaign_transportation', :eid, NULL, :nval, :ip, :ua, NOW()
                )
            ");
            $auditStmt->execute([
                ':uid'  => $adminUserId,
                ':eid'  => $transportId,
                ':nval' => json_encode([
                    'campaign_id'       => $campaignId,
                    'transport_mode_id' => $modeId,
                    'route_type'        => $routeType,
                    'origin'            => $origin,
                    'destination'       => $destination,
                ], JSON_UNESCAPED_UNICODE),
                ':ip'   => $ipAddress,
                ':ua'   => $userAgent,
            ]);

            $this->commit();

            return [
                'success'     => true,
                'id'          => $transportId,
                'campaign_id' => $campaignId,
                'message'     => 'تمت إضافة سجل النقل بنجاح.',
            ];
        } catch (Throwable $e) {
            $this->rollBack();
            error_log('AdminTransportRepository::createTransport error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'تعذر حفظ سجل النقل: ' . $e->getMessage()];
        }
    }
}
