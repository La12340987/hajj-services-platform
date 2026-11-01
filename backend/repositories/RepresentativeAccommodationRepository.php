<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use HajjPlatform\Core\Database;
use PDO;
use Throwable;

class RepresentativeAccommodationRepository extends BaseRepository
{
    /**
     * Compute authentic aggregated KPI metrics for representative accommodation.
     * Guaranteed server-side ownership enforcement (IDOR prevention).
     * Zero hardcoded IDs, zero fake counts.
     *
     * @param int $repUserId Authenticated representative user ID
     * @return array{total: int, makkah: int, mina: int, arafat_muzdalifah: int}
     */
    public function getRepresentativeHousingKpis(int $repUserId): array
    {
        $kpis = [
            'total'              => 0,
            'makkah'             => 0,
            'mina'               => 0,
            'arafat_muzdalifah'  => 0,
        ];

        try {
            $sql = "
                SELECT 
                    COUNT(ch.id) AS total_count,
                    SUM(CASE WHEN hl.code = 'makkah' THEN 1 ELSE 0 END) AS makkah_count,
                    SUM(CASE WHEN hl.code = 'mina' THEN 1 ELSE 0 END) AS mina_count,
                    SUM(CASE WHEN hl.code IN ('arafat', 'muzdalifah') THEN 1 ELSE 0 END) AS arafat_muzdalifah_count
                FROM campaign_housing ch
                JOIN campaigns c ON ch.campaign_id = c.id
                JOIN companies comp ON c.company_id = comp.id
                JOIN housing_locations hl ON ch.housing_location_id = hl.id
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
                $kpis['total']             = (int)($row['total_count'] ?? 0);
                $kpis['makkah']            = (int)($row['makkah_count'] ?? 0);
                $kpis['mina']              = (int)($row['mina_count'] ?? 0);
                $kpis['arafat_muzdalifah'] = (int)($row['arafat_muzdalifah_count'] ?? 0);
            }
        } catch (Throwable $e) {
            error_log('RepresentativeAccommodationRepository::getRepresentativeHousingKpis error: ' . $e->getMessage());
        }

        return $kpis;
    }

    /**
     * Retrieve paginated list of representative-owned housing records.
     * Strictly filters by representative ownership.
     *
     * @param int $repUserId
     * @param array<string, mixed> $filters
     * @param int $page
     * @param int $perPage
     * @return array{items: array, total: int, page: int, per_page: int, total_pages: int}
     */
    public function getPaginatedHousing(int $repUserId, array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = [
            '(comp.representative_id = :rep_id_comp OR EXISTS (SELECT 1 FROM campaign_submissions cs WHERE cs.campaign_id = c.id AND cs.representative_id = :rep_id_cs))'
        ];
        $params = [
            ':rep_id_comp' => $repUserId,
            ':rep_id_cs'   => $repUserId,
        ];

        // Filter: Specific campaign
        if (!empty($filters['campaign_id'])) {
            $where[] = "ch.campaign_id = :filter_camp_id";
            $params[':filter_camp_id'] = (int)$filters['campaign_id'];
        }

        // Filter: Specific location
        if (!empty($filters['housing_location_id'])) {
            $where[] = "ch.housing_location_id = :filter_loc_id";
            $params[':filter_loc_id'] = (int)$filters['housing_location_id'];
        }

        // Filter: Search term
        if (!empty($filters['search'])) {
            $searchTerm = '%' . trim((string)$filters['search']) . '%';
            $where[] = "(
                c.campaign_name_ar LIKE :search1 
                OR c.campaign_name_en LIKE :search2 
                OR ch.accommodation_name LIKE :search3 
                OR ch.address LIKE :search4 
                OR hl.name_ar LIKE :search5 
                OR hl.name_en LIKE :search6
            )";
            $params[':search1'] = $searchTerm;
            $params[':search2'] = $searchTerm;
            $params[':search3'] = $searchTerm;
            $params[':search4'] = $searchTerm;
            $params[':search5'] = $searchTerm;
            $params[':search6'] = $searchTerm;
        }

        $whereSql = implode(' AND ', $where);

        try {
            // Count total (strictly 1:1 on campaign_housing)
            $countSql = "
                SELECT COUNT(ch.id)
                FROM campaign_housing ch
                JOIN campaigns c ON ch.campaign_id = c.id
                JOIN companies comp ON c.company_id = comp.id
                JOIN housing_locations hl ON ch.housing_location_id = hl.id
                WHERE {$whereSql}
            ";
            $countStmt = $this->db->prepare($countSql);
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();

            // Fetch items
            $sql = "
                SELECT 
                    ch.*,
                    c.campaign_name_ar,
                    c.campaign_name_en,
                    c.season_year,
                    c.visibility_status AS campaign_visibility,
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
                    hl.code AS location_code,
                    hl.name_ar AS location_name_ar,
                    hl.name_en AS location_name_en,
                    hl.sort_order AS location_sort_order
                FROM campaign_housing ch
                JOIN campaigns c ON ch.campaign_id = c.id
                JOIN companies comp ON c.company_id = comp.id
                JOIN housing_locations hl ON ch.housing_location_id = hl.id
                WHERE {$whereSql}
                ORDER BY ch.created_at DESC, ch.id DESC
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

            // Add computed metadata (strictly checks both campaign and submission editability)
            foreach ($items as &$item) {
                $campVis = (string)($item['campaign_visibility'] ?? '');
                $subStat = (string)($item['submission_status'] ?? '');
                $item['is_editable'] = in_array($campVis, ['draft', 'changes_requested'], true)
                                    && in_array($subStat, ['draft', 'changes_requested', ''], true);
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
            error_log('RepresentativeAccommodationRepository::getPaginatedHousing error: ' . $e->getMessage());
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
     * Retrieve all canonical housing locations from housing_locations table.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getHousingLocations(): array
    {
        try {
            $stmt = $this->db->query("
                SELECT id, code, name_ar, name_en, sort_order
                FROM housing_locations
                ORDER BY sort_order ASC, id ASC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('RepresentativeAccommodationRepository::getHousingLocations error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Retrieve campaigns owned by the representative.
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
                '(comp.representative_id = :rep_id_comp OR EXISTS (SELECT 1 FROM campaign_submissions cs WHERE cs.campaign_id = c.id AND cs.representative_id = :rep_id_cs))'
            ];

            if ($onlyEditable) {
                $where[] = "COALESCE((SELECT cs.submission_status FROM campaign_submissions cs WHERE cs.campaign_id = c.id ORDER BY cs.id DESC LIMIT 1), c.visibility_status) IN ('draft', 'changes_requested')";
            }

            $whereSql = implode(' AND ', $where);

            $sql = "
                SELECT 
                    c.id,
                    c.campaign_name_ar,
                    c.campaign_name_en,
                    c.season_year,
                    c.visibility_status,
                    (SELECT cs.id FROM campaign_submissions cs WHERE cs.campaign_id = c.id ORDER BY cs.id DESC LIMIT 1) AS submission_id,
                    (SELECT cs.submission_status FROM campaign_submissions cs WHERE cs.campaign_id = c.id ORDER BY cs.id DESC LIMIT 1) AS submission_status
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
            error_log('RepresentativeAccommodationRepository::getRepresentativeCampaigns error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Retrieve single housing record by ID with strict representative ownership check.
     * Prevents Insecure Direct Object Reference (IDOR).
     *
     * @param int $housingId
     * @param int $repUserId
     * @return array<string, mixed>|null
     */
    public function getHousingByIdAndRep(int $housingId, int $repUserId): ?array
    {
        try {
            $sql = "
                SELECT 
                    ch.*,
                    c.id AS real_campaign_id,
                    c.campaign_name_ar,
                    c.campaign_name_en,
                    c.season_year,
                    c.visibility_status AS campaign_visibility,
                    c.verification_summary,
                    (SELECT cs.id FROM campaign_submissions cs WHERE cs.campaign_id = c.id ORDER BY cs.id DESC LIMIT 1) AS submission_id,
                    (SELECT cs.submission_status FROM campaign_submissions cs WHERE cs.campaign_id = c.id ORDER BY cs.id DESC LIMIT 1) AS submission_status,
                    comp.name_ar AS company_name_ar,
                    comp.name_en AS company_name_en,
                    hl.code AS location_code,
                    hl.name_ar AS location_name_ar,
                    hl.name_en AS location_name_en,
                    hl.sort_order AS location_sort_order
                FROM campaign_housing ch
                JOIN campaigns c ON ch.campaign_id = c.id
                JOIN companies comp ON c.company_id = comp.id
                JOIN housing_locations hl ON ch.housing_location_id = hl.id
                WHERE ch.id = :housing_id
                  AND (comp.representative_id = :rep_id_comp OR EXISTS (SELECT 1 FROM campaign_submissions cs WHERE cs.campaign_id = c.id AND cs.representative_id = :rep_id_cs))
                LIMIT 1
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':housing_id'   => $housingId,
                ':rep_id_comp'  => $repUserId,
                ':rep_id_cs'    => $repUserId,
            ]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                return null;
            }

            $campVisibility = (string)($row['campaign_visibility'] ?? '');
            $subStatus = (string)($row['submission_status'] ?? '');
            $row['is_editable'] = in_array($campVisibility, ['draft', 'changes_requested'], true)
                               && in_array($subStatus, ['draft', 'changes_requested', ''], true);

            return $row;
        } catch (Throwable $e) {
            error_log('RepresentativeAccommodationRepository::getHousingByIdAndRep error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Create accommodation record attached to representative-owned campaign.
     * Enforces ownership, campaign editability, schema validation, and step completion.
     *
     * @param int $campaignId
     * @param int $repUserId
     * @param array<string, mixed> $data
     * @return array{success: bool, message: string, housing_id?: int}
     */
    public function createHousing(int $campaignId, int $repUserId, array $data): array
    {
        // 1. Verify campaign ownership & editability
        $campaign = (new CampaignSubmissionRepository())->getCampaignSubmissionForWizard($campaignId, $repUserId);
        if (!$campaign) {
            return ['success' => false, 'message' => 'الحملة المحددة غير موجودة أو لا تملك صلاحية الوصول إليها.'];
        }

        $subStatus = $campaign['submission_status'] ?? $campaign['visibility_status'] ?? 'draft';
        if (!in_array($subStatus, ['draft', 'changes_requested'], true)) {
            return ['success' => false, 'message' => 'لا يمكن إضافة بيانات سكن لحملة ليست في حالة مسودة أو مطلوب تعديلها.'];
        }

        // 2. Validate location
        $locId = (int)($data['housing_location_id'] ?? 0);
        if ($locId <= 0) {
            return ['success' => false, 'message' => 'يرجى تحديد موقع السكن (مكة، منى، عرفات، مزدلفة).'];
        }

        $locCheck = $this->db->prepare("SELECT id FROM housing_locations WHERE id = :loc_id LIMIT 1");
        $locCheck->execute([':loc_id' => $locId]);
        if (!$locCheck->fetch()) {
            return ['success' => false, 'message' => 'موقع السكن المحدد غير صالح.'];
        }

        // 3. Validate accommodation name
        $name = trim((string)($data['accommodation_name'] ?? ''));
        if ($name === '') {
            return ['success' => false, 'message' => 'يرجى إدخال اسم مقر الإقامة أو الفندق.'];
        }

        // 4. Validate accommodation type
        $type = trim((string)($data['accommodation_type'] ?? 'hotel'));
        $allowedTypes = ['hotel', 'building', 'tent_camp', 'hospitality_tower', 'other'];
        if (!in_array($type, $allowedTypes, true)) {
            $type = 'hotel';
        }

        // 5. Normalize optional schema fields
        $address = !empty($data['address']) ? trim((string)$data['address']) : null;
        $latitude = (isset($data['latitude']) && is_numeric($data['latitude'])) ? (float)$data['latitude'] : null;
        $longitude = (isset($data['longitude']) && is_numeric($data['longitude'])) ? (float)$data['longitude'] : null;
        $roomType = !empty($data['room_type']) ? trim((string)$data['room_type']) : null;
        $roomCapacity = (isset($data['room_capacity']) && $data['room_capacity'] !== '' && is_numeric($data['room_capacity'])) ? (int)$data['room_capacity'] : null;
        $bathroomType = !empty($data['bathroom_type']) ? trim((string)$data['bathroom_type']) : null;
        $bathroomCount = (isset($data['bathroom_count']) && $data['bathroom_count'] !== '' && is_numeric($data['bathroom_count'])) ? (int)$data['bathroom_count'] : null;
        $airConditioning = !empty($data['air_conditioning']) ? trim((string)$data['air_conditioning']) : null;
        $accessibilityFeatures = !empty($data['accessibility_features']) ? trim((string)$data['accessibility_features']) : null;
        $distance = !empty($data['distance_from_relevant_site']) ? trim((string)$data['distance_from_relevant_site']) : null;
        $notesAr = !empty($data['notes_ar']) ? trim((string)$data['notes_ar']) : null;
        $notesEn = !empty($data['notes_en']) ? trim((string)$data['notes_en']) : null;

        $isOuterTransaction = $this->db->inTransaction();
        try {
            if (!$isOuterTransaction) {
                $this->beginTransaction();
            }

            $sql = "
                INSERT INTO campaign_housing (
                    campaign_id, housing_location_id, accommodation_name, accommodation_type,
                    address, latitude, longitude, room_type, room_capacity,
                    bathroom_type, bathroom_count, air_conditioning,
                    accessibility_features, distance_from_relevant_site,
                    notes_ar, notes_en, created_at, updated_at
                ) VALUES (
                    :camp_id, :loc_id, :name, :type,
                    :addr, :lat, :lng, :room_type, :room_capacity,
                    :bath_type, :bath_count, :ac,
                    :access_feat, :distance,
                    :notes_ar, :notes_en, NOW(), NOW()
                )
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':camp_id'        => $campaignId,
                ':loc_id'         => $locId,
                ':name'           => $name,
                ':type'           => $type,
                ':addr'           => $address,
                ':lat'            => $latitude,
                ':lng'            => $longitude,
                ':room_type'      => $roomType,
                ':room_capacity'  => $roomCapacity,
                ':bath_type'      => $bathroomType,
                ':bath_count'     => $bathroomCount,
                ':ac'             => $airConditioning,
                ':access_feat'    => $accessibilityFeatures,
                ':distance'       => $distance,
                ':notes_ar'       => $notesAr,
                ':notes_en'       => $notesEn,
            ]);
            $housingId = (int)$this->db->lastInsertId();

            // Synchronize wizard Step 2 (accommodation) completion
            if (!empty($campaign['submission_id'])) {
                (new CampaignSubmissionRepository())->markStepCompleted((int)$campaign['submission_id'], 2, 'accommodation');
            }

            // Audit log
            $auditStmt = $this->db->prepare("
                INSERT INTO audit_logs (
                    actor_user_id, action, entity_type, entity_id, new_values, created_at
                ) VALUES (
                    :actor_id, 'housing_created', 'campaign_housing', :entity_id, :new_vals, NOW()
                )
            ");
            $auditStmt->execute([
                ':actor_id'  => $repUserId,
                ':entity_id' => $housingId,
                ':new_vals'  => json_encode([
                    'campaign_id'         => $campaignId,
                    'accommodation_name'  => $name,
                    'housing_location_id' => $locId,
                ], JSON_UNESCAPED_UNICODE),
            ]);

            if (!$isOuterTransaction) {
                $this->commit();
            }

            return [
                'success'    => true,
                'message'    => 'تم إضافة بيانات السكن بنجاح.',
                'housing_id' => $housingId,
            ];
        } catch (Throwable $e) {
            if (!$isOuterTransaction && $this->db->inTransaction()) {
                $this->rollBack();
            }
            error_log('RepresentativeAccommodationRepository::createHousing error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'حدث خطأ أثناء حفظ بيانات السكن: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Update existing accommodation record.
     * Enforces ownership, campaign editability, schema validation, and audit logging.
     *
     * @param int $housingId
     * @param int $repUserId
     * @param array<string, mixed> $data
     * @return array{success: bool, message: string}
     */
    public function updateHousing(int $housingId, int $repUserId, array $data): array
    {
        $existing = $this->getHousingByIdAndRep($housingId, $repUserId);
        if (!$existing) {
            return ['success' => false, 'message' => 'سجل السكن غير موجود أو لا تملك صلاحية تعديله.'];
        }

        if (empty($existing['is_editable'])) {
            return ['success' => false, 'message' => 'لا يمكن تعديل هذا السكن لأن الحملة المرتبطة به ليست في حالة قابلة للتعديل.'];
        }

        // Validate location
        $locId = !empty($data['housing_location_id']) ? (int)$data['housing_location_id'] : (int)$existing['housing_location_id'];
        $locCheck = $this->db->prepare("SELECT id FROM housing_locations WHERE id = :loc_id LIMIT 1");
        $locCheck->execute([':loc_id' => $locId]);
        if (!$locCheck->fetch()) {
            return ['success' => false, 'message' => 'موقع السكن المحدد غير صالح.'];
        }

        // Validate accommodation name
        $name = isset($data['accommodation_name']) ? trim((string)$data['accommodation_name']) : $existing['accommodation_name'];
        if ($name === '') {
            return ['success' => false, 'message' => 'يرجى إدخال اسم مقر الإقامة أو الفندق.'];
        }

        // Validate accommodation type
        $type = isset($data['accommodation_type']) ? trim((string)$data['accommodation_type']) : $existing['accommodation_type'];
        $allowedTypes = ['hotel', 'building', 'tent_camp', 'hospitality_tower', 'other'];
        if (!in_array($type, $allowedTypes, true)) {
            $type = 'hotel';
        }

        // Normalize optional schema fields
        $address = isset($data['address']) ? (trim((string)$data['address']) ?: null) : $existing['address'];
        $latitude = (isset($data['latitude']) && is_numeric($data['latitude'])) ? (float)$data['latitude'] : $existing['latitude'];
        $longitude = (isset($data['longitude']) && is_numeric($data['longitude'])) ? (float)$data['longitude'] : $existing['longitude'];
        $roomType = isset($data['room_type']) ? (trim((string)$data['room_type']) ?: null) : $existing['room_type'];
        $roomCapacity = (isset($data['room_capacity']) && $data['room_capacity'] !== '' && is_numeric($data['room_capacity'])) ? (int)$data['room_capacity'] : $existing['room_capacity'];
        $bathroomType = isset($data['bathroom_type']) ? (trim((string)$data['bathroom_type']) ?: null) : $existing['bathroom_type'];
        $bathroomCount = (isset($data['bathroom_count']) && $data['bathroom_count'] !== '' && is_numeric($data['bathroom_count'])) ? (int)$data['bathroom_count'] : $existing['bathroom_count'];
        $airConditioning = isset($data['air_conditioning']) ? (trim((string)$data['air_conditioning']) ?: null) : $existing['air_conditioning'];
        $accessibilityFeatures = isset($data['accessibility_features']) ? (trim((string)$data['accessibility_features']) ?: null) : $existing['accessibility_features'];
        $distance = isset($data['distance_from_relevant_site']) ? (trim((string)$data['distance_from_relevant_site']) ?: null) : $existing['distance_from_relevant_site'];
        $notesAr = isset($data['notes_ar']) ? (trim((string)$data['notes_ar']) ?: null) : $existing['notes_ar'];
        $notesEn = isset($data['notes_en']) ? (trim((string)$data['notes_en']) ?: null) : $existing['notes_en'];

        $isOuterTransaction = $this->db->inTransaction();
        try {
            if (!$isOuterTransaction) {
                $this->beginTransaction();
            }

            $sql = "
                UPDATE campaign_housing
                SET housing_location_id = :loc_id,
                    accommodation_name = :name,
                    accommodation_type = :type,
                    address = :addr,
                    latitude = :lat,
                    longitude = :lng,
                    room_type = :room_type,
                    room_capacity = :room_capacity,
                    bathroom_type = :bath_type,
                    bathroom_count = :bath_count,
                    air_conditioning = :ac,
                    accessibility_features = :access_feat,
                    distance_from_relevant_site = :distance,
                    notes_ar = :notes_ar,
                    notes_en = :notes_en,
                    updated_at = NOW()
                WHERE id = :id AND campaign_id = :camp_id
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':id'             => $housingId,
                ':camp_id'        => (int)$existing['campaign_id'],
                ':loc_id'         => $locId,
                ':name'           => $name,
                ':type'           => $type,
                ':addr'           => $address,
                ':lat'            => $latitude,
                ':lng'            => $longitude,
                ':room_type'      => $roomType,
                ':room_capacity'  => $roomCapacity,
                ':bath_type'      => $bathroomType,
                ':bath_count'     => $bathroomCount,
                ':ac'             => $airConditioning,
                ':access_feat'    => $accessibilityFeatures,
                ':distance'       => $distance,
                ':notes_ar'       => $notesAr,
                ':notes_en'       => $notesEn,
            ]);

            // Audit log
            $auditStmt = $this->db->prepare("
                INSERT INTO audit_logs (
                    actor_user_id, action, entity_type, entity_id, old_values, new_values, created_at
                ) VALUES (
                    :actor_id, 'housing_updated', 'campaign_housing', :entity_id, :old_vals, :new_vals, NOW()
                )
            ");
            $auditStmt->execute([
                ':actor_id'  => $repUserId,
                ':entity_id' => $housingId,
                ':old_vals'  => json_encode([
                    'accommodation_name'  => $existing['accommodation_name'],
                    'housing_location_id' => $existing['housing_location_id'],
                ], JSON_UNESCAPED_UNICODE),
                ':new_vals'  => json_encode([
                    'accommodation_name'  => $name,
                    'housing_location_id' => $locId,
                ], JSON_UNESCAPED_UNICODE),
            ]);

            if (!$isOuterTransaction) {
                $this->commit();
            }

            return ['success' => true, 'message' => 'تم تحديث بيانات السكن بنجاح.'];
        } catch (Throwable $e) {
            if (!$isOuterTransaction && $this->db->inTransaction()) {
                $this->rollBack();
            }
            error_log('RepresentativeAccommodationRepository::updateHousing error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'حدث خطأ أثناء تحديث بيانات السكن: ' . $e->getMessage()];
        }
    }

    /**
     * Delete accommodation record.
     * Enforces ownership, campaign editability, updates step completion when empty.
     *
     * @param int $housingId
     * @param int $repUserId
     * @return array{success: bool, message: string}
     */
    public function deleteHousing(int $housingId, int $repUserId): array
    {
        $existing = $this->getHousingByIdAndRep($housingId, $repUserId);
        if (!$existing) {
            return ['success' => false, 'message' => 'سجل السكن غير موجود أو لا تملك صلاحية حذفه.'];
        }

        if (empty($existing['is_editable'])) {
            return ['success' => false, 'message' => 'لا يمكن حذف هذا السكن لأن الحملة المرتبطة به ليست في حالة قابلة للتعديل.'];
        }

        $campaignId = (int)$existing['campaign_id'];
        $submissionId = !empty($existing['submission_id']) ? (int)$existing['submission_id'] : 0;

        $isOuterTransaction = $this->db->inTransaction();
        try {
            if (!$isOuterTransaction) {
                $this->beginTransaction();
            }

            $stmt = $this->db->prepare("DELETE FROM campaign_housing WHERE id = :id AND campaign_id = :camp_id");
            $stmt->execute([':id' => $housingId, ':camp_id' => $campaignId]);

            // Check if any housing remains for this campaign
            $remainStmt = $this->db->prepare("SELECT COUNT(*) FROM campaign_housing WHERE campaign_id = :camp_id");
            $remainStmt->execute([':camp_id' => $campaignId]);
            $remainingCount = (int)$remainStmt->fetchColumn();

            // If 0 records remain, set step 2 is_completed = 0
            if ($remainingCount === 0) {
                if ($submissionId > 0) {
                    $stepStmt = $this->db->prepare("
                        UPDATE campaign_submission_steps
                        SET is_completed = 0,
                            updated_at = NOW()
                        WHERE submission_id = :sub_id AND step_number = 2
                    ");
                    $stepStmt->execute([':sub_id' => $submissionId]);
                }
                $stepAllStmt = $this->db->prepare("
                    UPDATE campaign_submission_steps css
                    JOIN campaign_submissions cs ON css.submission_id = cs.id
                    SET css.is_completed = 0,
                        css.updated_at = NOW()
                    WHERE cs.campaign_id = :camp_id AND css.step_number = 2
                ");
                $stepAllStmt->execute([':camp_id' => $campaignId]);
            }

            // Audit log
            $auditStmt = $this->db->prepare("
                INSERT INTO audit_logs (
                    actor_user_id, action, entity_type, entity_id, old_values, created_at
                ) VALUES (
                    :actor_id, 'housing_deleted', 'campaign_housing', :entity_id, :old_vals, NOW()
                )
            ");
            $auditStmt->execute([
                ':actor_id'  => $repUserId,
                ':entity_id' => $housingId,
                ':old_vals'  => json_encode([
                    'campaign_id'        => $campaignId,
                    'accommodation_name' => $existing['accommodation_name'],
                ], JSON_UNESCAPED_UNICODE),
            ]);

            if (!$isOuterTransaction) {
                $this->commit();
            }

            return ['success' => true, 'message' => 'تم حذف السكن بنجاح.'];
        } catch (Throwable $e) {
            if (!$isOuterTransaction && $this->db->inTransaction()) {
                $this->rollBack();
            }
            error_log('RepresentativeAccommodationRepository::deleteHousing error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'حدث خطأ أثناء الحذف: ' . $e->getMessage()];
        }
    }
}
