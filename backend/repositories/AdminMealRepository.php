<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use PDO;
use Throwable;

class AdminMealRepository extends BaseRepository
{
    /**
     * Retrieve authentic KPI counts for the Admin Meals & Catering Management page.
     * Calculated strictly from campaign_meals, meal_types, and verification_records.
     *
     * @return array<string, int>
     */
    public function getCounts(): array
    {
        $counts = [
            'total'       => 0,
            'breakfast'   => 0,
            'lunch'       => 0,
            'dinner'      => 0,
            'refreshment' => 0,
            'verified'    => 0,
        ];

        try {
            // 1. Total meals/catering records
            $stmt = $this->db->query("SELECT COUNT(*) FROM campaign_meals");
            $counts['total'] = (int)$stmt->fetchColumn();

            // 2. Breakfast records
            $stmt = $this->db->query("
                SELECT COUNT(cm.id) 
                FROM campaign_meals cm 
                JOIN meal_types mt ON cm.meal_type_id = mt.id 
                WHERE mt.code = 'breakfast'
            ");
            $counts['breakfast'] = (int)$stmt->fetchColumn();

            // 3. Lunch records
            $stmt = $this->db->query("
                SELECT COUNT(cm.id) 
                FROM campaign_meals cm 
                JOIN meal_types mt ON cm.meal_type_id = mt.id 
                WHERE mt.code = 'lunch'
            ");
            $counts['lunch'] = (int)$stmt->fetchColumn();

            // 4. Dinner records
            $stmt = $this->db->query("
                SELECT COUNT(cm.id) 
                FROM campaign_meals cm 
                JOIN meal_types mt ON cm.meal_type_id = mt.id 
                WHERE mt.code = 'dinner'
            ");
            $counts['dinner'] = (int)$stmt->fetchColumn();

            // 5. Refreshments & Beverages records
            $stmt = $this->db->query("
                SELECT COUNT(cm.id) 
                FROM campaign_meals cm 
                JOIN meal_types mt ON cm.meal_type_id = mt.id 
                WHERE mt.code = 'refreshment'
            ");
            $counts['refreshment'] = (int)$stmt->fetchColumn();

            // 6. Verified records (field-level verification status = 'verified')
            $stmt = $this->db->query("
                SELECT COUNT(DISTINCT cm.id) 
                FROM campaign_meals cm 
                JOIN verification_records vr ON (
                    vr.entity_type IN ('campaign_meals', 'meals', 'catering') 
                    AND vr.entity_id = cm.id 
                    AND vr.status = 'verified' 
                    AND vr.is_current = 1
                )
            ");
            $counts['verified'] = (int)$stmt->fetchColumn();
        } catch (Throwable $e) {
            error_log('AdminMealRepository::getCounts error: ' . $e->getMessage());
        }

        return $counts;
    }

    /**
     * Retrieve canonical meal types from meal_types table.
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
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            error_log('AdminMealRepository::getMealTypes error: ' . $e->getMessage());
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
            error_log('AdminMealRepository::getCampaignsList error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Paginate meals records with filters, search, and relations.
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

        // 1. Text Search: Meal name (AR/EN), Dietary notes, Campaign name, Company name
        if (!empty($filters['search'])) {
            $term = trim((string)$filters['search']);
            $where[] = "(
                cm.meal_name_ar LIKE :term1
                OR cm.meal_name_en LIKE :term2
                OR cm.dietary_notes LIKE :term3
                OR cm.notes_ar LIKE :term4
                OR cm.notes_en LIKE :term5
                OR c.campaign_name_ar LIKE :term6
                OR c.campaign_name_en LIKE :term7
                OR co.name_ar LIKE :term8
                OR co.name_en LIKE :term9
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
            $params[':term9'] = $like;
        }

        // 2. Campaign Filter
        if (!empty($filters['campaign_id']) && $filters['campaign_id'] !== 'all') {
            $where[] = "cm.campaign_id = :campaign_id";
            $params[':campaign_id'] = (int)$filters['campaign_id'];
        }

        // 3. Meal Type Filter
        if (!empty($filters['meal_type_id']) && $filters['meal_type_id'] !== 'all') {
            $where[] = "cm.meal_type_id = :meal_type_id";
            $params[':meal_type_id'] = (int)$filters['meal_type_id'];
        }

        // 4. Meal Serving Category Filter ('packaged', 'fresh_buffet', 'snack_box', 'other')
        if (!empty($filters['meal_category']) && $filters['meal_category'] !== 'all') {
            $where[] = "cm.meal_category = :meal_category";
            $params[':meal_category'] = $filters['meal_category'];
        }

        // 5. Verification Status Filter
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
                SELECT COUNT(cm.id) 
                FROM campaign_meals cm
                JOIN campaigns c ON cm.campaign_id = c.id
                LEFT JOIN companies co ON c.company_id = co.id
                LEFT JOIN meal_types mt ON cm.meal_type_id = mt.id
                LEFT JOIN verification_records vr ON (
                    vr.entity_type IN ('campaign_meals', 'meals', 'catering') 
                    AND vr.entity_id = cm.id 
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
                    c.slug AS campaign_slug,
                    c.permit_number AS campaign_permit_number,
                    co.name_ar AS company_name_ar,
                    co.name_en AS company_name_en,
                    mt.code AS meal_type_code,
                    mt.name_ar AS meal_type_name_ar,
                    mt.name_en AS meal_type_name_en,
                    COALESCE(vr.status, 'unverified') AS verification_status,
                    vr.verified_at AS verified_at
                FROM campaign_meals cm
                JOIN campaigns c ON cm.campaign_id = c.id
                LEFT JOIN companies co ON c.company_id = co.id
                LEFT JOIN meal_types mt ON cm.meal_type_id = mt.id
                LEFT JOIN verification_records vr ON (
                    vr.entity_type IN ('campaign_meals', 'meals', 'catering') 
                    AND vr.entity_id = cm.id 
                    AND vr.is_current = 1
                )
                {$whereSql}
                ORDER BY cm.id DESC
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
            error_log('AdminMealRepository::paginate error: ' . $e->getMessage());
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
     * Find single meal record by ID with full relations.
     *
     * @param int $id
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        try {
            $sql = "
                SELECT 
                    cm.*,
                    c.campaign_name_ar,
                    c.campaign_name_en,
                    c.slug AS campaign_slug,
                    c.permit_number AS campaign_permit_number,
                    co.name_ar AS company_name_ar,
                    co.name_en AS company_name_en,
                    mt.code AS meal_type_code,
                    mt.name_ar AS meal_type_name_ar,
                    mt.name_en AS meal_type_name_en,
                    COALESCE(vr.status, 'unverified') AS verification_status,
                    vr.verified_at AS verified_at,
                    vr.notes AS verification_notes
                FROM campaign_meals cm
                JOIN campaigns c ON cm.campaign_id = c.id
                LEFT JOIN companies co ON c.company_id = co.id
                LEFT JOIN meal_types mt ON cm.meal_type_id = mt.id
                LEFT JOIN verification_records vr ON (
                    vr.entity_type IN ('campaign_meals', 'meals', 'catering') 
                    AND vr.entity_id = cm.id 
                    AND vr.is_current = 1
                )
                WHERE cm.id = :id
                LIMIT 1
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $id]);
            $record = $stmt->fetch(PDO::FETCH_ASSOC);
            return $record ?: null;
        } catch (Throwable $e) {
            error_log('AdminMealRepository::findById error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Create a new campaign meal record directly by an Administrator.
     *
     * @param array<string, mixed> $data
     * @param int $adminUserId
     * @param string|null $ipAddress
     * @param string|null $userAgent
     * @return array{success: bool, message?: string, id?: int, campaign_id?: int}
     */
    public function createMeal(
        array $data,
        int $adminUserId,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): array {
        $campaignId = (int)($data['campaign_id'] ?? 0);
        if ($campaignId <= 0) {
            return ['success' => false, 'message' => 'يجب تحديد الحملة التابع لها سجل الإعاشة.'];
        }

        // Verify campaign exists
        $campStmt = $this->db->prepare("SELECT id, company_id, campaign_name_ar FROM campaigns WHERE id = :id LIMIT 1");
        $campStmt->execute([':id' => $campaignId]);
        $campaign = $campStmt->fetch(PDO::FETCH_ASSOC);
        if (!$campaign) {
            return ['success' => false, 'message' => 'الحملة المحددة غير موجودة في النظام.'];
        }

        // Verify meal_type_id exists
        $mealTypeId = (int)($data['meal_type_id'] ?? 0);
        if ($mealTypeId <= 0) {
            return ['success' => false, 'message' => 'يجب اختيار نوع الوجبة.'];
        }
        $typeStmt = $this->db->prepare("SELECT id, name_ar FROM meal_types WHERE id = :id LIMIT 1");
        $typeStmt->execute([':id' => $mealTypeId]);
        $mealType = $typeStmt->fetch(PDO::FETCH_ASSOC);
        if (!$mealType) {
            return ['success' => false, 'message' => 'نوع الوجبة المحدد غير صالح.'];
        }

        $rawCat = trim((string)($data['meal_category'] ?? 'fresh_buffet'));
        $validCats = ['packaged', 'fresh_buffet', 'snack_box', 'other'];
        $mealCategory = in_array($rawCat, $validCats, true) ? $rawCat : 'fresh_buffet';

        $nameAr = trim((string)($data['meal_name_ar'] ?? ''));
        if ($nameAr === '') {
            return ['success' => false, 'message' => 'عنوان وجبة / باقة الإعاشة (بالعربية) مطلوب.'];
        }
        if (mb_strlen($nameAr) > 150) {
            return ['success' => false, 'message' => 'عنوان الوجبة بالعربية يجب ألا يتجاوز 150 حرفاً.'];
        }

        $nameEn = trim((string)($data['meal_name_en'] ?? ''));
        if ($nameEn === '') {
            $nameEn = $nameAr;
        } elseif (mb_strlen($nameEn) > 150) {
            return ['success' => false, 'message' => 'عنوان الوجبة بالإنجليزية يجب ألا يتجاوز 150 حرفاً.'];
        }

        $servingTime = !empty($data['serving_time']) ? trim((string)$data['serving_time']) : null;
        $daysAvailable = !empty($data['days_available']) ? trim((string)$data['days_available']) : null;
        $dietaryNotes = !empty($data['dietary_notes']) ? trim((string)$data['dietary_notes']) : null;
        $includedInPrice = isset($data['included_in_price']) && ((string)$data['included_in_price'] === '1' || $data['included_in_price'] === true) ? 1 : 0;
        $notesAr = !empty($data['notes_ar']) ? trim((string)$data['notes_ar']) : null;
        $notesEn = !empty($data['notes_en']) ? trim((string)$data['notes_en']) : null;

        try {
            $this->beginTransaction();

            $sql = "
                INSERT INTO campaign_meals (
                    campaign_id, meal_type_id, meal_category, meal_name_ar, meal_name_en,
                    serving_time, days_available, dietary_notes, included_in_price,
                    notes_ar, notes_en, created_at, updated_at
                ) VALUES (
                    :camp_id, :meal_type_id, :cat, :name_ar, :name_en,
                    :serving_time, :days, :dietary, :included,
                    :notes_ar, :notes_en, NOW(), NOW()
                )
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':camp_id'      => $campaignId,
                ':meal_type_id' => $mealTypeId,
                ':cat'          => $mealCategory,
                ':name_ar'      => $nameAr,
                ':name_en'      => $nameEn,
                ':serving_time' => $servingTime,
                ':days'         => $daysAvailable,
                ':dietary'      => $dietaryNotes,
                ':included'     => $includedInPrice,
                ':notes_ar'     => $notesAr,
                ':notes_en'     => $notesEn,
            ]);
            $mealId = (int)$this->db->lastInsertId();

            // Audit log
            $auditStmt = $this->db->prepare("
                INSERT INTO audit_logs (
                    actor_user_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent, created_at
                ) VALUES (
                    :uid, 'admin_create_meal', 'campaign_meals', :eid, NULL, :nval, :ip, :ua, NOW()
                )
            ");
            $auditStmt->execute([
                ':uid'  => $adminUserId,
                ':eid'  => $mealId,
                ':nval' => json_encode([
                    'campaign_id'   => $campaignId,
                    'meal_type_id'  => $mealTypeId,
                    'meal_category' => $mealCategory,
                    'meal_name_ar'  => $nameAr,
                ], JSON_UNESCAPED_UNICODE),
                ':ip'   => $ipAddress,
                ':ua'   => $userAgent,
            ]);

            $this->commit();

            return [
                'success'     => true,
                'id'          => $mealId,
                'campaign_id' => $campaignId,
                'message'     => 'تمت إضافة سجل الإعاشة بنجاح.',
            ];
        } catch (Throwable $e) {
            $this->rollBack();
            error_log('AdminMealRepository::createMeal error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'تعذر حفظ سجل الإعاشة: ' . $e->getMessage()];
        }
    }
}
