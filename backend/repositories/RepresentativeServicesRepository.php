<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use HajjPlatform\Core\Database;
use PDO;
use Throwable;

class RepresentativeServicesRepository extends BaseRepository
{
    /**
     * Compute authentic aggregated KPI metrics for representative additional services.
     * Guaranteed server-side ownership enforcement (IDOR prevention).
     * Protected against row-multiplication via EXISTS subquery rather than JOINing campaign_submissions.
     * Strictly based on real schema:
     * - total: total campaign_services rows attached to representative-owned campaigns
     * - campaigns_with_services: COUNT(DISTINCT campaign_id) among representative-owned service links
     * - available_services: total count of real services rows in services table
     * - campaigns_without_services: representative-owned campaigns with zero linked campaign_services
     *
     * @param int $repUserId Authenticated representative user ID
     * @return array{total: int, campaigns_with_services: int, available_services: int, campaigns_without_services: int}
     */
    public function getRepresentativeServicesKpis(int $repUserId): array
    {
        $kpis = [
            'total'                      => 0,
            'campaigns_with_services'   => 0,
            'available_services'        => 0,
            'campaigns_without_services' => 0,
        ];

        try {
            // 1 & 2: Total added campaign services & campaigns with services
            $sqlCounts = "
                SELECT 
                    COUNT(cs.id) AS total_services,
                    COUNT(DISTINCT cs.campaign_id) AS campaigns_with_services
                FROM campaign_services cs
                JOIN campaigns c ON cs.campaign_id = c.id
                JOIN companies comp ON c.company_id = comp.id
                WHERE (
                    comp.representative_id = :rep_id_comp
                    OR EXISTS (
                        SELECT 1
                        FROM campaign_submissions sub
                        WHERE sub.campaign_id = c.id
                          AND sub.representative_id = :rep_id_sub
                    )
                )
            ";
            $stmtCounts = $this->db->prepare($sqlCounts);
            $stmtCounts->execute([
                ':rep_id_comp' => $repUserId,
                ':rep_id_sub'  => $repUserId,
            ]);
            $rowCounts = $stmtCounts->fetch(PDO::FETCH_ASSOC);
            if ($rowCounts) {
                $kpis['total'] = (int)($rowCounts['total_services'] ?? 0);
                $kpis['campaigns_with_services'] = (int)($rowCounts['campaigns_with_services'] ?? 0);
            }

            // 3: Total platform available services in real services table
            $stmtServices = $this->db->query("SELECT COUNT(*) FROM services");
            $kpis['available_services'] = (int)$stmtServices->fetchColumn();

            // 4: Campaigns without services: representative-owned campaigns with zero linked services
            $sqlNoServices = "
                SELECT COUNT(c.id)
                FROM campaigns c
                JOIN companies comp ON c.company_id = comp.id
                WHERE (
                    comp.representative_id = :rep_id_comp
                    OR EXISTS (
                        SELECT 1
                        FROM campaign_submissions sub
                        WHERE sub.campaign_id = c.id
                          AND sub.representative_id = :rep_id_sub
                    )
                )
                AND NOT EXISTS (
                    SELECT 1 FROM campaign_services cs WHERE cs.campaign_id = c.id
                )
            ";
            $stmtNoServices = $this->db->prepare($sqlNoServices);
            $stmtNoServices->execute([
                ':rep_id_comp' => $repUserId,
                ':rep_id_sub'  => $repUserId,
            ]);
            $kpis['campaigns_without_services'] = (int)$stmtNoServices->fetchColumn();

        } catch (Throwable $e) {
            error_log('RepresentativeServicesRepository::getRepresentativeServicesKpis error: ' . $e->getMessage());
        }

        return $kpis;
    }

    /**
     * Retrieve paginated list of representative-owned campaign service links.
     * Strictly filters by representative ownership without row-multiplication risk.
     *
     * @param int $repUserId
     * @param array<string, mixed> $filters
     * @param int $page
     * @param int $perPage
     * @return array{items: array, total: int, page: int, per_page: int, total_pages: int}
     */
    public function getPaginatedServices(int $repUserId, array $filters = [], int $page = 1, int $perPage = 15): array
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
            $where[] = "cs.campaign_id = :filter_camp_id";
            $params[':filter_camp_id'] = (int)$filters['campaign_id'];
        }

        // Filter: Specific service
        if (!empty($filters['service_id'])) {
            $where[] = "cs.service_id = :filter_service_id";
            $params[':filter_service_id'] = (int)$filters['service_id'];
        }

        // Filter: Service category (if provided)
        if (!empty($filters['category']) && $filters['category'] !== 'all') {
            $allowedCategories = ['guidance', 'medical', 'amenities', 'baggage', 'accessibility', 'general'];
            if (in_array($filters['category'], $allowedCategories, true)) {
                $where[] = "s.category = :filter_category";
                $params[':filter_category'] = (string)$filters['category'];
            }
        }

        // Filter: Search term (campaign name, service name, service code, details)
        if (!empty($filters['search'])) {
            $where[] = "(
                c.campaign_name_ar LIKE :search_term 
                OR c.campaign_name_en LIKE :search_term 
                OR s.name_ar LIKE :search_term 
                OR s.name_en LIKE :search_term 
                OR s.code LIKE :search_term 
                OR cs.details_ar LIKE :search_term 
                OR cs.details_en LIKE :search_term
            )";
            $params[':search_term'] = '%' . trim((string)$filters['search']) . '%';
        }

        $whereSql = implode(' AND ', $where);

        try {
            // Count total matching rows
            $countSql = "
                SELECT COUNT(cs.id)
                FROM campaign_services cs
                JOIN campaigns c ON cs.campaign_id = c.id
                JOIN companies comp ON c.company_id = comp.id
                JOIN services s ON cs.service_id = s.id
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

            // Fetch records with scalar subquery for latest submission
            $dataSql = "
                SELECT 
                    cs.id,
                    cs.campaign_id,
                    cs.service_id,
                    cs.is_included,
                    cs.additional_cost,
                    cs.details_ar,
                    cs.details_en,
                    cs.created_at,
                    s.code AS service_code,
                    s.name_ar AS service_name_ar,
                    s.name_en AS service_name_en,
                    s.category AS service_category,
                    s.icon AS service_icon,
                    c.campaign_name_ar,
                    c.campaign_name_en,
                    c.season_year,
                    c.visibility_status,
                    (
                        SELECT sub.id 
                        FROM campaign_submissions sub 
                        WHERE sub.campaign_id = c.id 
                        ORDER BY sub.id DESC 
                        LIMIT 1
                    ) AS submission_id,
                    (
                        SELECT sub.submission_status 
                        FROM campaign_submissions sub 
                        WHERE sub.campaign_id = c.id 
                        ORDER BY sub.id DESC 
                        LIMIT 1
                    ) AS submission_status
                FROM campaign_services cs
                JOIN campaigns c ON cs.campaign_id = c.id
                JOIN companies comp ON c.company_id = comp.id
                JOIN services s ON cs.service_id = s.id
                WHERE {$whereSql}
                ORDER BY cs.created_at DESC, cs.id DESC
                LIMIT :limit OFFSET :offset
            ";

            $stmt = $this->db->prepare($dataSql);
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();

            $items = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            foreach ($items as &$item) {
                $subStatus = $item['submission_status'] ?? $item['visibility_status'] ?? 'draft';
                $item['is_editable'] = in_array($subStatus, ['draft', 'changes_requested'], true);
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
            error_log('RepresentativeServicesRepository::getPaginatedServices error: ' . $e->getMessage());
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
            error_log('RepresentativeServicesRepository::getRepresentativeCampaigns error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Retrieve all canonical services from services table.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAllPlatformServices(): array
    {
        try {
            $stmt = $this->db->query("
                SELECT id, code, name_ar, name_en, description_ar, description_en, category, icon, created_at
                FROM services
                WHERE is_active = 1
                ORDER BY id ASC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('RepresentativeServicesRepository::getAllPlatformServices error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Fetch single service mapping with full details, strictly verifying ownership.
     * Protected against duplication via EXISTS subquery.
     *
     * @param int $serviceLinkId ID of the campaign_services record
     * @param int $repUserId
     * @return array<string, mixed>|null
     */
    public function getServiceLinkByIdAndRep(int $serviceLinkId, int $repUserId): ?array
    {
        try {
            $sql = "
                SELECT 
                    cs.id,
                    cs.campaign_id,
                    cs.service_id,
                    cs.is_included,
                    cs.additional_cost,
                    cs.details_ar,
                    cs.details_en,
                    cs.created_at,
                    s.code AS service_code,
                    s.name_ar AS service_name_ar,
                    s.name_en AS service_name_en,
                    s.category AS service_category,
                    s.icon AS service_icon,
                    c.campaign_name_ar,
                    c.campaign_name_en,
                    c.season_year,
                    c.visibility_status,
                    c.price,
                    c.price_currency,
                    comp.name_ar AS company_name_ar,
                    comp.name_en AS company_name_en,
                    (
                        SELECT sub.id 
                        FROM campaign_submissions sub 
                        WHERE sub.campaign_id = c.id 
                        ORDER BY sub.id DESC 
                        LIMIT 1
                    ) AS submission_id,
                    (
                        SELECT sub.submission_status 
                        FROM campaign_submissions sub 
                        WHERE sub.campaign_id = c.id 
                        ORDER BY sub.id DESC 
                        LIMIT 1
                    ) AS submission_status
                FROM campaign_services cs
                JOIN campaigns c ON cs.campaign_id = c.id
                JOIN companies comp ON c.company_id = comp.id
                JOIN services s ON cs.service_id = s.id
                WHERE cs.id = :cs_id
                  AND (
                      comp.representative_id = :rep_id_comp
                      OR EXISTS (
                          SELECT 1
                          FROM campaign_submissions cs2
                          WHERE cs2.campaign_id = c.id
                            AND cs2.representative_id = :rep_id_cs
                      )
                  )
                LIMIT 1
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':cs_id'       => $serviceLinkId,
                ':rep_id_comp' => $repUserId,
                ':rep_id_cs'   => $repUserId,
            ]);
            $record = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($record) {
                $subStatus = $record['submission_status'] ?? $record['visibility_status'] ?? 'draft';
                $record['is_editable'] = in_array($subStatus, ['draft', 'changes_requested'], true);
                return $record;
            }

            return null;
        } catch (Throwable $e) {
            error_log('RepresentativeServicesRepository::getServiceLinkByIdAndRep error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Retrieve all linked services for a specific representative-owned campaign.
     *
     * @param int $campaignId
     * @param int $repUserId
     * @return array<int, array<string, mixed>>
     */
    public function getCampaignServices(int $campaignId, int $repUserId): array
    {
        try {
            $sql = "
                SELECT 
                    cs.id,
                    cs.campaign_id,
                    cs.service_id,
                    cs.is_included,
                    cs.additional_cost,
                    cs.details_ar,
                    cs.details_en,
                    cs.created_at,
                    s.code AS service_code,
                    s.name_ar AS service_name_ar,
                    s.name_en AS service_name_en,
                    s.category AS service_category,
                    s.icon AS service_icon
                FROM campaign_services cs
                JOIN campaigns c ON cs.campaign_id = c.id
                JOIN companies comp ON c.company_id = comp.id
                JOIN services s ON cs.service_id = s.id
                WHERE cs.campaign_id = :camp_id
                  AND (
                      comp.representative_id = :rep_id_comp
                      OR EXISTS (
                          SELECT 1
                          FROM campaign_submissions cs2
                          WHERE cs2.campaign_id = c.id
                            AND cs2.representative_id = :rep_id_cs
                      )
                  )
                ORDER BY s.id ASC
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':camp_id'     => $campaignId,
                ':rep_id_comp' => $repUserId,
                ':rep_id_cs'   => $repUserId,
            ]);

            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('RepresentativeServicesRepository::getCampaignServices error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Delete an individual campaign_services record owned by representative.
     * Enforces ownership, campaign editability, verification check, and Step 5 synchronization.
     *
     * Rules:
     * - Scoped removal allowed ONLY for editable campaigns (draft, changes_requested)
     * - Blocked for: submitted, under_review, approved, published, rejected, archived
     * - Blocked if active verification records reference this service mapping
     * - If remaining services > 0: updates Step 5 completion count on CURRENT active submission
     * - If the LAST service is removed: resets Step 5 (is_completed = 0) on CURRENT active submission
     * - Historical submissions remain untouched
     *
     * @param int $serviceLinkId ID of campaign_services row
     * @param int $repUserId
     * @return array{success: bool, message: string}
     */
    public function deleteServiceLink(int $serviceLinkId, int $repUserId): array
    {
        $existing = $this->getServiceLinkByIdAndRep($serviceLinkId, $repUserId);
        if (!$existing) {
            return [
                'success' => false,
                'message' => 'سجل الخدمة الإضافية غير موجود أو لا تملك صلاحية حذفه.',
            ];
        }

        $status = $existing['submission_status'] ?? $existing['visibility_status'] ?? 'draft';
        if (!in_array($status, ['draft', 'changes_requested'], true)) {
            return [
                'success' => false,
                'message' => 'لا يمكن حذف الخدمة الإضافية لأن الحملة ليست في حالة قابلة للتعديل (مسودة أو مطلوب تعديلها).',
            ];
        }

        try {
            // Safety check: ensure no active verification_records reference this service mapping
            $checkVr = $this->db->prepare("
                SELECT COUNT(*) FROM verification_records 
                WHERE entity_type IN ('campaign_services', 'services', 'service') 
                  AND entity_id = :id
            ");
            $checkVr->execute([':id' => $serviceLinkId]);
            if ((int)$checkVr->fetchColumn() > 0) {
                return [
                    'success' => false,
                    'message' => 'لا يمكن حذف الخدمة لوجود سجلات تدقيق وتوثيق مرتبطة بها.',
                ];
            }

            $campaignId = (int)$existing['campaign_id'];

            // Execute deletion
            $delStmt = $this->db->prepare("DELETE FROM campaign_services WHERE id = :id");
            $delStmt->execute([':id' => $serviceLinkId]);

            // Synchronize Step 5 on CURRENT active submission
            $remainingStmt = $this->db->prepare("SELECT COUNT(*) FROM campaign_services WHERE campaign_id = :camp_id");
            $remainingStmt->execute([':camp_id' => $campaignId]);
            $remainingCount = (int)$remainingStmt->fetchColumn();

            // Locate current editable submission
            $subStmt = $this->db->prepare("
                SELECT id 
                FROM campaign_submissions 
                WHERE campaign_id = :camp_id 
                  AND submission_status IN ('draft', 'changes_requested')
                ORDER BY id DESC 
                LIMIT 1
            ");
            $subStmt->execute([':camp_id' => $campaignId]);
            $currentSubId = (int)$subStmt->fetchColumn();

            if ($currentSubId > 0) {
                $submissionRepo = new CampaignSubmissionRepository();
                if ($remainingCount > 0) {
                    $submissionRepo->markStepCompleted($currentSubId, 5, 'additional_services', ['count' => $remainingCount]);
                } else {
                    $submissionRepo->markStepIncomplete($currentSubId, 5);
                }
            }

            return [
                'success' => true,
                'message' => 'تم حذف الخدمة الإضافية من الحملة بنجاح.',
            ];
        } catch (Throwable $e) {
            error_log('RepresentativeServicesRepository::deleteServiceLink error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'حدث خطأ أثناء حذف الخدمة: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Add or link an individual service to a campaign draft.
     * Enforces ownership, campaign editability, service validity, and Step 5 synchronization.
     *
     * @param int $campaignId
     * @param int $repUserId
     * @param int $serviceId
     * @param string|null $details
     * @return array{success: bool, message: string, service_link_id?: int}
     */
    public function addCampaignService(int $campaignId, int $repUserId, int $serviceId, ?string $details = null): array
    {
        $campaign = (new CampaignSubmissionRepository())->getCampaignSubmissionForWizard($campaignId, $repUserId);
        if (!$campaign) {
            return [
                'success' => false,
                'message' => 'الحملة المحددة غير موجودة أو لا تملك صلاحية الوصول إليها.',
            ];
        }

        $subStatus = $campaign['submission_status'] ?? $campaign['visibility_status'] ?? 'draft';
        if (!in_array($subStatus, ['draft', 'changes_requested'], true)) {
            return [
                'success' => false,
                'message' => 'لا يمكن إضافة خدمات لحملة ليست في حالة مسودة أو مطلوب تعديلها.',
            ];
        }

        if ($serviceId <= 0) {
            return [
                'success' => false,
                'message' => 'يرجى تحديد الخدمة الإضافية المراد إضافتها.',
            ];
        }

        $srvCheck = $this->db->prepare("SELECT id FROM services WHERE id = :sid LIMIT 1");
        $srvCheck->execute([':sid' => $serviceId]);
        if (!$srvCheck->fetch()) {
            return [
                'success' => false,
                'message' => 'الخدمة المحددة غير صالحة أو غير مسجلة بالمنصة.',
            ];
        }

        try {
            // Check if already linked
            $checkStmt = $this->db->prepare("SELECT id FROM campaign_services WHERE campaign_id = :cid AND service_id = :sid LIMIT 1");
            $checkStmt->execute([':cid' => $campaignId, ':sid' => $serviceId]);
            $existingId = $checkStmt->fetchColumn();

            if ($existingId) {
                if ($details !== null && $details !== '') {
                    $upStmt = $this->db->prepare("UPDATE campaign_services SET details_ar = :det WHERE id = :id");
                    $upStmt->execute([':det' => $details, ':id' => (int)$existingId]);
                }
                $serviceLinkId = (int)$existingId;
            } else {
                $insStmt = $this->db->prepare("
                    INSERT INTO campaign_services (
                        campaign_id, service_id, is_included, details_ar, created_at
                    ) VALUES (
                        :cid, :sid, 1, :det, NOW()
                    )
                ");
                $insStmt->execute([
                    ':cid' => $campaignId,
                    ':sid' => $serviceId,
                    ':det' => ($details !== '' ? $details : null),
                ]);
                $serviceLinkId = (int)$this->db->lastInsertId();
            }

            // Synchronize Step 5 on active submission
            if (!empty($campaign['submission_id'])) {
                $countStmt = $this->db->prepare("SELECT COUNT(*) FROM campaign_services WHERE campaign_id = :cid");
                $countStmt->execute([':cid' => $campaignId]);
                $srvCount = (int)$countStmt->fetchColumn();
                (new CampaignSubmissionRepository())->markStepCompleted((int)$campaign['submission_id'], 5, 'additional_services', ['count' => $srvCount]);
            }

            return [
                'success'         => true,
                'message'         => 'تمت إضافة الخدمة الإضافية بنجاح.',
                'service_link_id' => $serviceLinkId,
            ];
        } catch (Throwable $e) {
            error_log('RepresentativeServicesRepository::addCampaignService error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'حدث خطأ أثناء إضافة الخدمة: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Synchronize services for a campaign draft.
     * Delegates directly to CampaignSubmissionRepository::saveServices()
     * preserving a single canonical business logic implementation.
     *
     * @param int $campaignId
     * @param int $repUserId
     * @param array<int> $serviceIds
     * @param array<int, string> $details
     * @return array{success: bool, message: string}
     */
    public function saveCampaignServices(int $campaignId, int $repUserId, array $serviceIds, array $details = []): array
    {
        $submissionRepo = new CampaignSubmissionRepository();
        return $submissionRepo->saveServices($campaignId, $repUserId, $serviceIds, $details);
    }
}
