<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use HajjPlatform\Core\Database;
use PDO;
use Throwable;

class RepresentativeMealsRepository extends BaseRepository
{
    /**
     * Compute authentic aggregated KPI metrics for representative meals & catering.
     * Guaranteed server-side ownership enforcement (IDOR prevention).
     * Protected against row-multiplication via EXISTS subquery rather than JOINing campaign_submissions.
     * Strictly based on real schema:
     * - total: count of all meal records owned by representative
     * - breakfast: count of records where mt.code = 'breakfast'
     * - lunch: count of records where mt.code = 'lunch'
     * - dinner: count of records where mt.code = 'dinner'
     *
     * @param int $repUserId Authenticated representative user ID
     * @return array{total: int, breakfast: int, lunch: int, dinner: int}
     */
    public function getRepresentativeMealsKpis(int $repUserId): array
    {
        $kpis = [
            'total'     => 0,
            'breakfast' => 0,
            'lunch'     => 0,
            'dinner'    => 0,
        ];

        try {
            $sql = "
                SELECT 
                    COUNT(cm.id) AS total_count,
                    SUM(CASE WHEN mt.code = 'breakfast' THEN 1 ELSE 0 END) AS breakfast_count,
                    SUM(CASE WHEN mt.code = 'lunch' THEN 1 ELSE 0 END) AS lunch_count,
                    SUM(CASE WHEN mt.code = 'dinner' THEN 1 ELSE 0 END) AS dinner_count
                FROM campaign_meals cm
                JOIN campaigns c ON cm.campaign_id = c.id
                JOIN companies comp ON c.company_id = comp.id
                JOIN meal_types mt ON cm.meal_type_id = mt.id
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
                $kpis['total']     = (int)($row['total_count'] ?? 0);
                $kpis['breakfast'] = (int)($row['breakfast_count'] ?? 0);
                $kpis['lunch']     = (int)($row['lunch_count'] ?? 0);
                $kpis['dinner']    = (int)($row['dinner_count'] ?? 0);
            }
        } catch (Throwable $e) {
            error_log('RepresentativeMealsRepository::getRepresentativeMealsKpis error: ' . $e->getMessage());
        }

        return $kpis;
    }

    /**
     * Retrieve paginated list of representative-owned meal records.
     * Strictly filters by representative ownership without row-multiplication risk.
     *
     * @param int $repUserId
     * @param array<string, mixed> $filters
     * @param int $page
     * @param int $perPage
     * @return array{items: array, total: int, page: int, per_page: int, total_pages: int}
     */
    public function getPaginatedMeals(int $repUserId, array $filters = [], int $page = 1, int $perPage = 15): array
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
            $where[] = "cm.campaign_id = :filter_camp_id";
            $params[':filter_camp_id'] = (int)$filters['campaign_id'];
        }

        // Filter: Meal type
        if (!empty($filters['meal_type_id'])) {
            $where[] = "cm.meal_type_id = :filter_type_id";
            $params[':filter_type_id'] = (int)$filters['meal_type_id'];
        }

        // Filter: Meal category (serving style)
        if (!empty($filters['meal_category']) && $filters['meal_category'] !== 'all') {
            $where[] = "cm.meal_category = :filter_category";
            $params[':filter_category'] = (string)$filters['meal_category'];
        }

        // Filter: Search term
        if (!empty($filters['search'])) {
            $where[] = "(
                c.campaign_name_ar LIKE :search_term 
                OR c.campaign_name_en LIKE :search_term 
                OR cm.meal_name_ar LIKE :search_term 
                OR cm.meal_name_en LIKE :search_term 
                OR cm.serving_time LIKE :search_term 
                OR cm.days_available LIKE :search_term 
                OR cm.dietary_notes LIKE :search_term 
                OR cm.notes_ar LIKE :search_term
            )";
            $params[':search_term'] = '%' . trim((string)$filters['search']) . '%';
        }

        $whereSql = implode(' AND ', $where);

        try {
            // Count total matching (no cs join prevents duplication)
            $countSql = "
                SELECT COUNT(cm.id)
                FROM campaign_meals cm
                JOIN campaigns c ON cm.campaign_id = c.id
                JOIN companies comp ON c.company_id = comp.id
                JOIN meal_types mt ON cm.meal_type_id = mt.id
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

            // Fetch records using scalar subqueries for latest submission
            $dataSql = "
                SELECT 
                    cm.id,
                    cm.campaign_id,
                    cm.meal_type_id,
                    cm.meal_category,
                    cm.meal_name_ar,
                    cm.meal_name_en,
                    cm.serving_time,
                    cm.days_available,
                    cm.dietary_notes,
                    cm.included_in_price,
                    cm.notes_ar,
                    cm.notes_en,
                    cm.created_at,
                    cm.updated_at,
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
                    mt.code AS meal_type_code,
                    mt.name_ar AS meal_type_name_ar,
                    mt.name_en AS meal_type_name_en
                FROM campaign_meals cm
                JOIN campaigns c ON cm.campaign_id = c.id
                JOIN companies comp ON c.company_id = comp.id
                JOIN meal_types mt ON cm.meal_type_id = mt.id
                WHERE {$whereSql}
                ORDER BY cm.id DESC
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
            error_log('RepresentativeMealsRepository::getPaginatedMeals error: ' . $e->getMessage());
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
     * Retrieve all canonical meal types from meal_types table.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getMealTypes(): array
    {
        try {
            $stmt = $this->db->query("
                SELECT id, code, name_ar, name_en
                FROM meal_types
                ORDER BY id ASC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('RepresentativeMealsRepository::getMealTypes error: ' . $e->getMessage());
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
            error_log('RepresentativeMealsRepository::getRepresentativeCampaigns error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Fetch single meal record with full details, strictly verifying ownership.
     * Protected against duplication via EXISTS subquery.
     *
     * @param int $mealId
     * @param int $repUserId
     * @return array<string, mixed>|null
     */
    public function getMealByIdAndRep(int $mealId, int $repUserId): ?array
    {
        try {
            $sql = "
                SELECT 
                    cm.id,
                    cm.campaign_id,
                    cm.meal_type_id,
                    cm.meal_category,
                    cm.meal_name_ar,
                    cm.meal_name_en,
                    cm.serving_time,
                    cm.days_available,
                    cm.dietary_notes,
                    cm.included_in_price,
                    cm.notes_ar,
                    cm.notes_en,
                    cm.created_at,
                    cm.updated_at,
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
                    mt.code AS meal_type_code,
                    mt.name_ar AS meal_type_name_ar,
                    mt.name_en AS meal_type_name_en
                FROM campaign_meals cm
                JOIN campaigns c ON cm.campaign_id = c.id
                JOIN companies comp ON c.company_id = comp.id
                JOIN meal_types mt ON cm.meal_type_id = mt.id
                WHERE cm.id = :meal_id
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
                ':meal_id'      => $mealId,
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
            error_log('RepresentativeMealsRepository::getMealByIdAndRep error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Create meal record attached to representative-owned campaign.
     * Enforces ownership, campaign editability, schema validation, and Step 4 completion.
     *
     * @param int $campaignId
     * @param int $repUserId
     * @param array<string, mixed> $data
     * @return array{success: bool, message: string, meal_id?: int}
     */
    public function createMeal(int $campaignId, int $repUserId, array $data): array
    {
        // 1. Verify campaign ownership & editability
        $submissionRepo = new CampaignSubmissionRepository();
        $campaign = $submissionRepo->getCampaignSubmissionForWizard($campaignId, $repUserId);
        if (!$campaign) {
            return ['success' => false, 'message' => 'الحملة المحددة غير موجودة أو لا تملك صلاحية الوصول إليها.'];
        }

        $subStatus = $campaign['submission_status'] ?? $campaign['visibility_status'] ?? 'draft';
        if (!in_array($subStatus, ['draft', 'changes_requested'], true)) {
            return ['success' => false, 'message' => 'لا يمكن إضافة بيانات وجبات لحملة ليست في حالة مسودة أو مطلوب تعديلها.'];
        }

        // 2. Validate meal type
        $typeId = (int)($data['meal_type_id'] ?? 0);
        if ($typeId <= 0) {
            return ['success' => false, 'message' => 'يرجى تحديد نوع الوجبة.'];
        }

        $typeCheck = $this->db->prepare("SELECT id FROM meal_types WHERE id = :type_id LIMIT 1");
        $typeCheck->execute([':type_id' => $typeId]);
        if (!$typeCheck->fetch()) {
            return ['success' => false, 'message' => 'نوع الوجبة المحدد غير صالح.'];
        }

        // 3. Validate meal category (serving style)
        $category = trim((string)($data['meal_category'] ?? 'fresh_buffet'));
        $allowedCats = ['packaged', 'fresh_buffet', 'snack_box', 'other'];
        if (!in_array($category, $allowedCats, true)) {
            $category = 'fresh_buffet';
        }

        // 4. Validate meal name (Arabic required, English falls back to Arabic if empty)
        $mealNameAr = trim((string)($data['meal_name_ar'] ?? ''));
        if ($mealNameAr === '') {
            return ['success' => false, 'message' => 'يرجى إدخال اسم أو وصف الوجبة بالعربية.'];
        }
        $mealNameEn = !empty($data['meal_name_en']) ? trim((string)$data['meal_name_en']) : $mealNameAr;

        // 5. Sanitize other fields
        $servingTime   = !empty($data['serving_time']) ? trim((string)$data['serving_time']) : null;
        $daysAvailable = !empty($data['days_available']) ? trim((string)$data['days_available']) : null;
        $dietaryNotes  = !empty($data['dietary_notes']) ? trim((string)$data['dietary_notes']) : null;
        $included      = isset($data['included_in_price']) ? (int)(bool)$data['included_in_price'] : 1;
        $notesAr       = !empty($data['notes_ar']) ? trim((string)$data['notes_ar']) : null;
        $notesEn       = !empty($data['notes_en']) ? trim((string)$data['notes_en']) : null;

        try {
            $sql = "
                INSERT INTO campaign_meals (
                    campaign_id, meal_type_id, meal_category, meal_name_ar, meal_name_en,
                    serving_time, days_available, dietary_notes, included_in_price,
                    notes_ar, notes_en, created_at, updated_at
                ) VALUES (
                    :camp_id, :type_id, :category, :name_ar, :name_en,
                    :serving_time, :days_available, :dietary_notes, :included,
                    :notes_ar, :notes_en, NOW(), NOW()
                )
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':camp_id'        => $campaignId,
                ':type_id'        => $typeId,
                ':category'       => $category,
                ':name_ar'        => $mealNameAr,
                ':name_en'        => $mealNameEn,
                ':serving_time'   => $servingTime,
                ':days_available' => $daysAvailable,
                ':dietary_notes'  => $dietaryNotes,
                ':included'       => $included,
                ':notes_ar'       => $notesAr,
                ':notes_en'       => $notesEn,
            ]);
            $mealId = (int)$this->db->lastInsertId();

            // Mark Step 4 (meals) completed in submission wizard on current active editable submission
            $subStmt = $this->db->prepare("
                SELECT id 
                FROM campaign_submissions 
                WHERE campaign_id = :camp_id 
                  AND submission_status IN ('draft', 'changes_requested')
                ORDER BY id DESC 
                LIMIT 1
            ");
            $subStmt->execute([':camp_id' => $campaignId]);
            $currentSubId = $subStmt->fetchColumn();

            if ($currentSubId) {
                $submissionRepo->markStepCompleted((int)$currentSubId, 4, 'meals');
            }

            return [
                'success' => true,
                'message' => 'تمت إضافة خدمة الوجبات بنجاح.',
                'meal_id' => $mealId,
            ];
        } catch (Throwable $e) {
            error_log('RepresentativeMealsRepository::createMeal error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'حدث خطأ أثناء حفظ بيانات الوجبة: ' . $e->getMessage()];
        }
    }

    /**
     * Update meal record owned by representative.
     * Enforces ownership, campaign editability, schema validation.
     *
     * @param int $mealId
     * @param int $repUserId
     * @param array<string, mixed> $data
     * @return array{success: bool, message: string}
     */
    public function updateMeal(int $mealId, int $repUserId, array $data): array
    {
        // 1. Verify existence & ownership
        $existing = $this->getMealByIdAndRep($mealId, $repUserId);
        if (!$existing) {
            return ['success' => false, 'message' => 'سجل الوجبة غير موجود أو لا تملك صلاحية تعديله.'];
        }

        if (empty($existing['is_editable'])) {
            return ['success' => false, 'message' => 'لا يمكن تعديل خدمة الوجبات لأن الحملة المرتبطة بها ليست في حالة مسودة أو مطلوب تعديلها.'];
        }

        // 2. Validate meal type
        $typeId = (int)($data['meal_type_id'] ?? $existing['meal_type_id']);
        if ($typeId <= 0) {
            return ['success' => false, 'message' => 'يرجى تحديد نوع الوجبة.'];
        }

        $typeCheck = $this->db->prepare("SELECT id FROM meal_types WHERE id = :type_id LIMIT 1");
        $typeCheck->execute([':type_id' => $typeId]);
        if (!$typeCheck->fetch()) {
            return ['success' => false, 'message' => 'نوع الوجبة المحدد غير صالح.'];
        }

        // 3. Validate meal category
        $category = trim((string)($data['meal_category'] ?? $existing['meal_category']));
        $allowedCats = ['packaged', 'fresh_buffet', 'snack_box', 'other'];
        if (!in_array($category, $allowedCats, true)) {
            $category = 'fresh_buffet';
        }

        // 4. Validate meal name
        $mealNameAr = trim((string)($data['meal_name_ar'] ?? $existing['meal_name_ar']));
        if ($mealNameAr === '') {
            return ['success' => false, 'message' => 'يرجى إدخال اسم أو وصف الوجبة بالعربية.'];
        }
        $mealNameEn = !empty($data['meal_name_en']) 
            ? trim((string)$data['meal_name_en']) 
            : (!empty($existing['meal_name_en']) ? $existing['meal_name_en'] : $mealNameAr);

        // 5. Sanitize other fields
        $servingTime   = isset($data['serving_time']) ? (trim((string)$data['serving_time']) ?: null) : $existing['serving_time'];
        $daysAvailable = isset($data['days_available']) ? (trim((string)$data['days_available']) ?: null) : $existing['days_available'];
        $dietaryNotes  = isset($data['dietary_notes']) ? (trim((string)$data['dietary_notes']) ?: null) : $existing['dietary_notes'];
        $included      = isset($data['included_in_price']) ? (int)(bool)$data['included_in_price'] : (int)$existing['included_in_price'];
        $notesAr       = isset($data['notes_ar']) ? (trim((string)$data['notes_ar']) ?: null) : $existing['notes_ar'];
        $notesEn       = isset($data['notes_en']) ? (trim((string)$data['notes_en']) ?: null) : $existing['notes_en'];

        try {
            $sql = "
                UPDATE campaign_meals SET
                    meal_type_id      = :type_id,
                    meal_category     = :category,
                    meal_name_ar      = :name_ar,
                    meal_name_en      = :name_en,
                    serving_time      = :serving_time,
                    days_available    = :days_available,
                    dietary_notes     = :dietary_notes,
                    included_in_price = :included,
                    notes_ar          = :notes_ar,
                    notes_en          = :notes_en,
                    updated_at        = NOW()
                WHERE id = :id
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':id'             => $mealId,
                ':type_id'        => $typeId,
                ':category'       => $category,
                ':name_ar'        => $mealNameAr,
                ':name_en'        => $mealNameEn,
                ':serving_time'   => $servingTime,
                ':days_available' => $daysAvailable,
                ':dietary_notes'  => $dietaryNotes,
                ':included'       => $included,
                ':notes_ar'       => $notesAr,
                ':notes_en'       => $notesEn,
            ]);

            return ['success' => true, 'message' => 'تم تحديث خدمة الوجبات بنجاح.'];
        } catch (Throwable $e) {
            error_log('RepresentativeMealsRepository::updateMeal error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'حدث خطأ أثناء تعديل بيانات الوجبة: ' . $e->getMessage()];
        }
    }

    /**
     * Delete meal record owned by representative.
     * Enforces ownership, campaign editability, and Step 4 synchronization.
     *
     * Rules:
     * - Physical deletion allowed ONLY for editable campaigns (draft, changes_requested)
     * - Blocked for: submitted, under_review, approved, published, rejected, archived
     * - Blocked if active verification records reference this meal item
     * - If the LAST meal record is deleted, Step 4 is reset to is_completed = 0 on current submission
     *
     * @param int $mealId
     * @param int $repUserId
     * @return array{success: bool, message: string}
     */
    public function deleteMeal(int $mealId, int $repUserId): array
    {
        $existing = $this->getMealByIdAndRep($mealId, $repUserId);
        if (!$existing) {
            return ['success' => false, 'message' => 'سجل الوجبة غير موجود أو لا تملك صلاحية حذفه.'];
        }

        $status = $existing['submission_status'] ?? $existing['visibility_status'] ?? 'draft';
        if (!in_array($status, ['draft', 'changes_requested'], true)) {
            return [
                'success' => false, 
                'message' => 'لا يمكن حذف خدمة الوجبات لأن الحملة ليست في حالة قابلة للتعديل (مسودة أو مطلوب تعديلها).'
            ];
        }

        // Safety check: ensure no active verification_records reference this meal item
        try {
            $checkVr = $this->db->prepare("
                SELECT COUNT(*) FROM verification_records 
                WHERE entity_type IN ('campaign_meals', 'meals', 'meal') 
                  AND entity_id = :id
            ");
            $checkVr->execute([':id' => $mealId]);
            if ((int)$checkVr->fetchColumn() > 0) {
                return [
                    'success' => false, 
                    'message' => 'لا يمكن حذف سجل الوجبة لوجود سجلات توثيق وتدقيق مرتبطة به.'
                ];
            }

            $campaignId = (int)$existing['campaign_id'];

            // Execute physical deletion
            $stmt = $this->db->prepare("DELETE FROM campaign_meals WHERE id = :id");
            $stmt->execute([':id' => $mealId]);

            // Step 4 Synchronization: Check remaining meal records for this campaign
            $remainingStmt = $this->db->prepare("SELECT COUNT(*) FROM campaign_meals WHERE campaign_id = :camp_id");
            $remainingStmt->execute([':camp_id' => $campaignId]);
            $remainingCount = (int)$remainingStmt->fetchColumn();

            if ($remainingCount === 0) {
                // If the LAST meal record is removed: Step 4 is_completed = 0 on CURRENT submission only
                $subStmt = $this->db->prepare("
                    SELECT id 
                    FROM campaign_submissions 
                    WHERE campaign_id = :camp_id 
                      AND submission_status IN ('draft', 'changes_requested')
                    ORDER BY id DESC 
                    LIMIT 1
                ");
                $subStmt->execute([':camp_id' => $campaignId]);
                $currentSubId = $subStmt->fetchColumn();

                if ($currentSubId) {
                    $submissionRepo = new CampaignSubmissionRepository();
                    $submissionRepo->markStepIncomplete((int)$currentSubId, 4);
                }
            }

            return ['success' => true, 'message' => 'تم حذف خدمة الوجبات بنجاح.'];
        } catch (Throwable $e) {
            error_log('RepresentativeMealsRepository::deleteMeal error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'حدث خطأ أثناء حذف خدمة الوجبات: ' . $e->getMessage()];
        }
    }
}
