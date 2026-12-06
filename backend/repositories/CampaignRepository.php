<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use PDO;

class CampaignRepository extends BaseRepository
{
    /**
     * Whitelist of allowed sort expressions
     */
    private const SORT_MAP = [
        'price_asc'  => 'c.price ASC',
        'price_desc' => 'c.price DESC',
        'updated'    => 'c.updated_at DESC',
        'newest'     => 'c.created_at DESC',
        'name'       => 'c.campaign_name_ar ASC'
    ];

    /**
     * Query published campaigns with safe filtering, prepared search, whitelist sorting, and pagination
     */
    public function findPublished(array $filters = [], string $sort = 'updated', int $page = 1, int $perPage = 12): array
    {
        $params = [];
        $whereClauses = [
            "c.visibility_status = 'published'",
            "EXISTS (SELECT 1 FROM verification_records vr WHERE vr.entity_type IN ('campaign', 'campaigns') AND vr.entity_id = c.id AND vr.status = 'verified' AND vr.is_current = 1)"
        ];

        // 1. Season filter (support: specific year, 'current', 'previous', 'all')
        if (!empty($filters['season_year'])) {
            $seasonVal = (string)$filters['season_year'];
            if ($seasonVal === 'all' || $seasonVal === 'all_available') {
                // Browsing across all seasons - no season constraint
            } elseif ($seasonVal === 'previous') {
                $currSeason = $this->getCurrentSeasonYear();
                $whereClauses[] = "c.season_year < :curr_season";
                $params[':curr_season'] = $currSeason;
            } elseif ($seasonVal === 'current') {
                $currSeason = $this->getCurrentSeasonYear();
                $whereClauses[] = "c.season_year = :curr_season";
                $params[':curr_season'] = $currSeason;
            } elseif (is_numeric($seasonVal)) {
                $whereClauses[] = "c.season_year = :season_year";
                $params[':season_year'] = (int)$seasonVal;
            }
        }

        // 2. Search term (Arabic/English campaign name & company name)
        if (!empty($filters['search'])) {
            $term = trim($filters['search']);
            // Normalize spaces
            $term = preg_replace('/\s+/', ' ', $term);
            // Conservative Alef normalization for search query
            $normalizedTerm = str_replace(['أ', 'إ', 'آ'], 'ا', $term);

            $whereClauses[] = "(
                c.campaign_name_ar LIKE :st1
                OR c.campaign_name_en LIKE :st2
                OR co.name_ar LIKE :st3
                OR co.name_en LIKE :st4
                OR REPLACE(REPLACE(REPLACE(c.campaign_name_ar, 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا') LIKE :nt1
                OR REPLACE(REPLACE(REPLACE(co.name_ar, 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا') LIKE :nt2
            )";
            $likeVal = '%' . $term . '%';
            $likeNorm = '%' . $normalizedTerm . '%';
            $params[':st1'] = $likeVal;
            $params[':st2'] = $likeVal;
            $params[':st3'] = $likeVal;
            $params[':st4'] = $likeVal;
            $params[':nt1'] = $likeNorm;
            $params[':nt2'] = $likeNorm;
        }

        // 3. Category filter
        if (!empty($filters['category_id'])) {
            $whereClauses[] = "c.category_id = :category_id";
            $params[':category_id'] = (int)$filters['category_id'];
        }

        // 4. City / Region filter (Campaign location)
        if (!empty($filters['city'])) {
            $whereClauses[] = "c.city = :city";
            $params[':city'] = $filters['city'];
        }
        if (!empty($filters['region'])) {
            $whereClauses[] = "c.region = :region";
            $params[':region'] = $filters['region'];
        }

        // 5. Price range (only valid prices)
        if (isset($filters['min_price']) && is_numeric($filters['min_price'])) {
            $whereClauses[] = "c.price >= :min_price AND c.price IS NOT NULL";
            $params[':min_price'] = (float)$filters['min_price'];
        }
        if (isset($filters['max_price']) && is_numeric($filters['max_price'])) {
            $whereClauses[] = "c.price <= :max_price AND c.price IS NOT NULL";
            $params[':max_price'] = (float)$filters['max_price'];
        }

        // 6. Transport mode filter (relational join with transport_modes)
        if (!empty($filters['transport_mode_id'])) {
            $whereClauses[] = "EXISTS (
                SELECT 1 FROM campaign_transportation ct 
                WHERE ct.campaign_id = c.id AND ct.transport_mode_id = :transport_mode_id
            )";
            $params[':transport_mode_id'] = (int)$filters['transport_mode_id'];
        }

        // 7. Housing location filter (relational join with housing_locations)
        if (!empty($filters['housing_location_id'])) {
            $whereClauses[] = "EXISTS (
                SELECT 1 FROM campaign_housing ch 
                WHERE ch.campaign_id = c.id AND ch.housing_location_id = :housing_location_id
            )";
            $params[':housing_location_id'] = (int)$filters['housing_location_id'];
        }

        // 8. Meal type filter (relational join with meal_types)
        if (!empty($filters['meal_type_id'])) {
            $whereClauses[] = "EXISTS (
                SELECT 1 FROM campaign_meals cm 
                WHERE cm.campaign_id = c.id AND cm.meal_type_id = :meal_type_id
            )";
            $params[':meal_type_id'] = (int)$filters['meal_type_id'];
        }

        // 9. Departure city filter (from city_to_makkah transportation route)
        if (!empty($filters['departure_city'])) {
            $whereClauses[] = "EXISTS (
                SELECT 1 FROM campaign_transportation ct 
                WHERE ct.campaign_id = c.id 
                  AND ct.route_type = 'city_to_makkah' 
                  AND ct.origin LIKE :departure_city
            )";
            $params[':departure_city'] = '%' . trim($filters['departure_city']) . '%';
        }

        // 10. Verification filter
        if (!empty($filters['verification_summary'])) {
            $whereClauses[] = "c.verification_summary = :verification_summary";
            $params[':verification_summary'] = $filters['verification_summary'];
        }

        $whereSql = implode(' AND ', $whereClauses);

        // Count total matching items
        $countSql = "SELECT COUNT(*) FROM campaigns c 
                     JOIN companies co ON c.company_id = co.id 
                     LEFT JOIN campaign_categories cat ON c.category_id = cat.id 
                     WHERE $whereSql";
        $stmtCount = $this->db->prepare($countSql);
        $stmtCount->execute($params);
        $totalItems = (int)$stmtCount->fetchColumn();

        // Safe pagination bounds
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $totalPages = $totalItems > 0 ? (int)ceil($totalItems / $perPage) : 1;
        $offset = ($page - 1) * $perPage;

        // Whitelist order by
        $orderBySql = self::SORT_MAP[$sort] ?? self::SORT_MAP['updated'];

        // Main select
        $selectSql = "SELECT 
                        c.id, c.company_id, c.category_id,
                        c.campaign_name_ar, c.campaign_name_en, c.slug,
                        c.establishment_date AS campaign_establishment_date,
                        c.history_ar AS campaign_history_ar, c.history_en AS campaign_history_en,
                        c.permit_number, c.permit_number_status,
                        c.permit_issue_date, c.permit_expiry_date, c.permit_issuing_authority,
                        c.price, c.price_currency, c.price_status,
                        c.description_ar, c.description_en,
                        c.official_external_registration_url,
                        c.app_store_android_url AS campaign_app_android,
                        c.app_store_ios_url AS campaign_app_ios,
                        c.official_contact_phone, c.official_contact_email,
                        c.region, c.city, c.season_year,
                        c.visibility_status, c.verification_summary,
                        c.featured_image_url, c.published_at, c.created_at, c.updated_at,
                        co.name_ar AS company_name_ar, co.name_en AS company_name_en,
                        co.description_ar AS company_description_ar, co.description_en AS company_description_en,
                        co.history_ar AS company_history_ar, co.history_en AS company_history_en,
                        co.establishment_year, co.establishment_date AS company_establishment_date,
                        co.license_number, co.license_status, co.license_issuing_authority,
                        co.license_issue_date, co.license_expiry_date,
                        co.official_website_url AS company_website,
                        co.app_store_android_url AS company_app_android, co.app_store_ios_url AS company_app_ios,
                        co.official_phone AS company_phone, co.secondary_phone AS company_secondary_phone,
                        co.official_email AS company_email, co.headquarters_city,
                        cat.name_ar AS category_name_ar, cat.name_en AS category_name_en, cat.code AS category_code,
                        (SELECT ct.origin FROM campaign_transportation ct WHERE ct.campaign_id = c.id AND ct.origin IS NOT NULL AND ct.origin != '' ORDER BY (ct.route_type = 'city_to_makkah') DESC, ct.id ASC LIMIT 1) AS departure_city
                      FROM campaigns c
                      JOIN companies co ON c.company_id = co.id
                      LEFT JOIN campaign_categories cat ON c.category_id = cat.id
                      WHERE $whereSql
                      ORDER BY $orderBySql
                      LIMIT :limit OFFSET :offset";

        $stmtSelect = $this->db->prepare($selectSql);
        foreach ($params as $k => $v) {
            $stmtSelect->bindValue($k, $v);
        }
        $stmtSelect->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmtSelect->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmtSelect->execute();
        $items = $stmtSelect->fetchAll(PDO::FETCH_ASSOC);

        $currSeason = $this->getCurrentSeasonYear();
        foreach ($items as &$item) {
            $item['is_historical'] = ((int)$item['season_year'] < $currSeason);
        }
        unset($item);

        return [
            'items' => $items,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total_items' => $totalItems,
                'total_pages' => $totalPages,
                'has_next' => $page < $totalPages,
                'has_prev' => $page > 1
            ]
        ];
    }

    /**
     * Find single published campaign by ID
     */
    public function findPublishedById(int $id): ?array
    {
        $sql = "SELECT 
                    c.id, c.company_id, c.category_id,
                    c.campaign_name_ar, c.campaign_name_en, c.slug,
                    c.establishment_date AS campaign_establishment_date,
                    c.history_ar AS campaign_history_ar, c.history_en AS campaign_history_en,
                    c.permit_number, c.permit_number_status,
                    c.permit_issue_date, c.permit_expiry_date, c.permit_issuing_authority,
                    c.price, c.price_currency, c.price_status,
                    c.description_ar, c.description_en,
                    c.official_external_registration_url,
                    c.app_store_android_url AS campaign_app_android,
                    c.app_store_ios_url AS campaign_app_ios,
                    c.official_contact_phone, c.official_contact_email,
                    c.region, c.city, c.season_year,
                    c.visibility_status, c.verification_summary,
                    c.featured_image_url, c.published_at, c.created_at, c.updated_at,
                    co.name_ar AS company_name_ar, co.name_en AS company_name_en,
                    co.description_ar AS company_description_ar, co.description_en AS company_description_en,
                    co.history_ar AS company_history_ar, co.history_en AS company_history_en,
                    co.establishment_year, co.establishment_date AS company_establishment_date,
                    co.commercial_registration_number, co.license_number, co.license_status,
                    co.license_issuing_authority, co.license_issue_date, co.license_expiry_date,
                    co.official_website_url AS company_website,
                    co.app_store_android_url AS company_app_android, co.app_store_ios_url AS company_app_ios,
                    co.official_email AS company_email, co.official_phone AS company_phone,
                    co.secondary_phone AS company_secondary_phone,
                    co.headquarters_city,
                    cat.name_ar AS category_name_ar, cat.name_en AS category_name_en, cat.code AS category_code,
                    (SELECT ct.origin FROM campaign_transportation ct WHERE ct.campaign_id = c.id AND ct.origin IS NOT NULL AND ct.origin != '' ORDER BY (ct.route_type = 'city_to_makkah') DESC, ct.id ASC LIMIT 1) AS departure_city
                FROM campaigns c
                JOIN companies co ON c.company_id = co.id
                LEFT JOIN campaign_categories cat ON c.category_id = cat.id
                WHERE c.id = :id 
                  AND c.visibility_status = 'published'
                  AND EXISTS (
                      SELECT 1 FROM verification_records vr 
                      WHERE vr.entity_type IN ('campaign', 'campaigns') 
                        AND vr.entity_id = c.id 
                        AND vr.status = 'verified' 
                        AND vr.is_current = 1
                  )
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        $currSeason = $this->getCurrentSeasonYear();
        $row['is_historical'] = ((int)$row['season_year'] < $currSeason);

        // Attach company documented historical participations
        if (!empty($row['company_id'])) {
            require_once __DIR__ . '/CompanySeasonParticipationRepository.php';
            $cspRepo = new CompanySeasonParticipationRepository();
            $row['company_participations'] = $cspRepo->getByCompanyId((int)$row['company_id'], true);
            $seasons = array_unique(array_filter(array_column($row['company_participations'], 'season_year')));
            $row['company_documented_seasons'] = array_values($seasons);
            $row['company_documented_seasons_count'] = count($seasons);
        }

        return $row;
    }

    /**
     * Find single campaign by ID without publication/verification constraints (for Admin and owning Representative)
     */
    public function findByIdRaw(int $id): ?array
    {
        $sql = "SELECT 
                    c.id, c.company_id, c.category_id,
                    c.campaign_name_ar, c.campaign_name_en, c.slug,
                    c.establishment_date AS campaign_establishment_date,
                    c.history_ar AS campaign_history_ar, c.history_en AS campaign_history_en,
                    c.permit_number, c.permit_number_status,
                    c.permit_issue_date, c.permit_expiry_date, c.permit_issuing_authority,
                    c.price, c.price_currency, c.price_status,
                    c.description_ar, c.description_en,
                    c.official_external_registration_url,
                    c.app_store_android_url AS campaign_app_android,
                    c.app_store_ios_url AS campaign_app_ios,
                    c.official_contact_phone, c.official_contact_email,
                    c.region, c.city, c.season_year,
                    c.visibility_status, c.verification_summary,
                    c.featured_image_url, c.published_at, c.created_at, c.updated_at,
                    co.name_ar AS company_name_ar, co.name_en AS company_name_en,
                    co.description_ar AS company_description_ar, co.description_en AS company_description_en,
                    co.history_ar AS company_history_ar, co.history_en AS company_history_en,
                    co.establishment_year, co.establishment_date AS company_establishment_date,
                    co.commercial_registration_number, co.license_number, co.license_status,
                    co.license_issuing_authority, co.license_issue_date, co.license_expiry_date,
                    co.official_website_url AS company_website,
                    co.app_store_android_url AS company_app_android, co.app_store_ios_url AS company_app_ios,
                    co.official_email AS company_email, co.official_phone AS company_phone,
                    co.secondary_phone AS company_secondary_phone,
                    co.headquarters_city, co.representative_id,
                    cat.name_ar AS category_name_ar, cat.name_en AS category_name_en, cat.code AS category_code,
                    (SELECT ct.origin FROM campaign_transportation ct WHERE ct.campaign_id = c.id AND ct.origin IS NOT NULL AND ct.origin != '' ORDER BY (ct.route_type = 'city_to_makkah') DESC, ct.id ASC LIMIT 1) AS departure_city
                FROM campaigns c
                JOIN companies co ON c.company_id = co.id
                LEFT JOIN campaign_categories cat ON c.category_id = cat.id
                WHERE c.id = :id
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        $currSeason = $this->getCurrentSeasonYear();
        $row['is_historical'] = ((int)$row['season_year'] < $currSeason);

        if (!empty($row['company_id'])) {
            require_once __DIR__ . '/CompanySeasonParticipationRepository.php';
            $cspRepo = new CompanySeasonParticipationRepository();
            $row['company_participations'] = $cspRepo->getByCompanyId((int)$row['company_id'], false);
            $seasons = array_unique(array_filter(array_column($row['company_participations'], 'season_year')));
            $row['company_documented_seasons'] = array_values($seasons);
            $row['company_documented_seasons_count'] = count($seasons);
        }

        return $row;
    }

    /**
     * Get configured current operational Hajj season year (e.g. 2027)
     */
    public function getCurrentSeasonYear(): int
    {
        try {
            $stmt = $this->db->prepare("SELECT value FROM settings WHERE `key` = 'current_hajj_season' LIMIT 1");
            $stmt->execute();
            $val = $stmt->fetchColumn();
            return $val ? (int)$val : (int)date('Y');
        } catch (Throwable $e) {
            return (int)date('Y');
        }
    }

    /**
     * Get all available verified seasons for directory filtering
     *
     * @return array<int, int>
     */
    public function getAvailableSeasons(): array
    {
        try {
            $sql = "
                SELECT DISTINCT c.season_year 
                FROM campaigns c
                WHERE c.visibility_status = 'published'
                  AND EXISTS (
                      SELECT 1 FROM verification_records vr 
                      WHERE vr.entity_type IN ('campaign', 'campaigns') 
                        AND vr.entity_id = c.id 
                        AND vr.status = 'verified' 
                        AND vr.is_current = 1
                  )
                ORDER BY c.season_year DESC
            ";
            $seasons = $this->db->query($sql)->fetchAll(PDO::FETCH_COLUMN);
            $current = $this->getCurrentSeasonYear();
            if (!in_array($current, $seasons, true)) {
                array_unshift($seasons, $current);
            }
            return array_map('intval', array_values(array_unique($seasons)));
        } catch (Throwable $e) {
            return [$this->getCurrentSeasonYear()];
        }
    }

    /**
     * Check if a specific campaign is genuinely verified in verification_records
     */
    public function isCampaignVerified(int $campaignId): bool
    {
        $sql = "SELECT 1 FROM verification_records vr 
                WHERE vr.entity_type IN ('campaign', 'campaigns') 
                  AND vr.entity_id = :id 
                  AND vr.status = 'verified' 
                  AND vr.is_current = 1 
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $campaignId]);
        return (bool)$stmt->fetchColumn();
    }

    /**
     * Retrieve featured published campaigns for the Home page
     */
    public function findFeatured(int $limit = 3): array
    {
        $limit = max(1, min(10, $limit));
        $sql = "SELECT 
                    c.id, c.company_id, c.category_id,
                    c.campaign_name_ar, c.campaign_name_en, c.slug,
                    c.permit_number, c.permit_number_status,
                    c.price, c.price_currency, c.price_status,
                    c.description_ar, c.description_en,
                    c.official_external_registration_url,
                    c.region, c.city, c.season_year,
                    c.visibility_status, c.verification_summary,
                    c.featured_image_url, c.published_at, c.created_at, c.updated_at,
                    co.name_ar AS company_name_ar, co.name_en AS company_name_en,
                    co.license_number, co.license_status,
                    cat.name_ar AS category_name_ar, cat.name_en AS category_name_en,
                    (SELECT ct.origin FROM campaign_transportation ct WHERE ct.campaign_id = c.id AND ct.origin IS NOT NULL AND ct.origin != '' ORDER BY (ct.route_type = 'city_to_makkah') DESC, ct.id ASC LIMIT 1) AS departure_city
                FROM campaigns c
                JOIN companies co ON c.company_id = co.id
                LEFT JOIN campaign_categories cat ON c.category_id = cat.id
                WHERE c.visibility_status = 'published'
                  AND EXISTS (
                      SELECT 1 FROM verification_records vr 
                      WHERE vr.entity_type IN ('campaign', 'campaigns') 
                        AND vr.entity_id = c.id 
                        AND vr.status = 'verified' 
                        AND vr.is_current = 1
                  )
                ORDER BY c.updated_at DESC
                LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get distinct departure cities currently available in verified routes for published campaigns
     */
    public function getAvailableDepartureCities(): array
    {
        $sql = "SELECT DISTINCT ct.origin 
                FROM campaign_transportation ct
                JOIN campaigns c ON ct.campaign_id = c.id
                WHERE c.visibility_status = 'published'
                  AND EXISTS (
                      SELECT 1 FROM verification_records vr 
                      WHERE vr.entity_type IN ('campaign', 'campaigns') 
                        AND vr.entity_id = c.id 
                        AND vr.status = 'verified' 
                        AND vr.is_current = 1
                  )
                  AND ct.route_type = 'city_to_makkah'
                  AND ct.origin IS NOT NULL AND ct.origin != ''
                ORDER BY ct.origin ASC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_COLUMN);
    }
}