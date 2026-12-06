<?php
declare(strict_types=1);

namespace HajjPlatform\Repositories;

use HajjPlatform\Core\Database;
use PDO;
use Throwable;

/**
 * RepresentativeReviewRepository
 *
 * Provides readiness evaluation, completeness summary, section counts,
 * trust-level verification status aggregation, and representative-visible admin feedback.
 * Strictly enforces server-side representative ownership across all queries (Zero IDOR).
 * Resolves ONE canonical CURRENT submission per campaign across revision cycles without row duplication.
 */
class RepresentativeReviewRepository extends BaseRepository
{
    public function __construct(?PDO $db = null)
    {
        if ($db !== null) {
            $this->db = $db;
        } else {
            parent::__construct();
        }
    }

    /**
     * Retrieve all campaigns owned by the representative for the review selector.
     * Protected against duplication via EXISTS subquery.
     *
     * @param int $repUserId
     * @return array<int, array<string, mixed>>
     */
    public function getRepresentativeCampaigns(int $repUserId): array
    {
        try {
            $sql = "
                SELECT 
                    c.id,
                    c.campaign_name_ar,
                    c.campaign_name_en,
                    c.season_year,
                    c.visibility_status,
                    c.created_at,
                    (
                        SELECT cs.id 
                        FROM campaign_submissions cs 
                        WHERE cs.campaign_id = c.id 
                        ORDER BY cs.id DESC 
                        LIMIT 1
                    ) AS current_submission_id,
                    (
                        SELECT cs.submission_status 
                        FROM campaign_submissions cs 
                        WHERE cs.campaign_id = c.id 
                        ORDER BY cs.id DESC 
                        LIMIT 1
                    ) AS current_submission_status,
                    (
                        SELECT cs.current_step 
                        FROM campaign_submissions cs 
                        WHERE cs.campaign_id = c.id 
                        ORDER BY cs.id DESC 
                        LIMIT 1
                    ) AS current_step
                FROM campaigns c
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
                ORDER BY c.created_at DESC, c.id DESC
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':rep_id_comp' => $repUserId,
                ':rep_id_cs'   => $repUserId,
            ]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('RepresentativeReviewRepository::getRepresentativeCampaigns error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Retrieve complete review data for a specific campaign.
     * Strictly verifies representative ownership to prevent IDOR.
     * Resolves exactly ONE canonical current submission.
     *
     * @param int $campaignId
     * @param int $repUserId
     * @return array<string, mixed>|null
     */
    public function getCampaignReviewData(int $campaignId, int $repUserId): ?array
    {
        try {
            // 1. Fetch Campaign and verify representative ownership
            $campSql = "
                SELECT 
                    c.id AS campaign_id,
                    c.company_id,
                    c.category_id,
                    c.campaign_name_ar,
                    c.campaign_name_en,
                    c.slug,
                    c.permit_number,
                    c.permit_number_status,
                    c.price,
                    c.price_currency,
                    c.price_status,
                    c.description_ar,
                    c.description_en,
                    c.official_external_registration_url,
                    c.official_contact_phone,
                    c.official_contact_email,
                    c.region,
                    c.city,
                    c.season_year,
                    c.visibility_status,
                    c.verification_summary,
                    c.created_at AS campaign_created_at,
                    c.updated_at AS campaign_updated_at,
                    comp.id AS company_id,
                    comp.name_ar AS company_name_ar,
                    comp.name_en AS company_name_en,
                    comp.commercial_registration_number,
                    comp.license_number,
                    comp.approval_status AS company_approval_status,
                    comp.is_active AS company_is_active,
                    cat.name_ar AS category_name_ar,
                    cat.name_en AS category_name_en
                FROM campaigns c
                JOIN companies comp ON c.company_id = comp.id
                LEFT JOIN campaign_categories cat ON c.category_id = cat.id
                WHERE c.id = :campaign_id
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
            $campStmt = $this->db->prepare($campSql);
            $campStmt->execute([
                ':campaign_id' => $campaignId,
                ':rep_id_comp' => $repUserId,
                ':rep_id_cs'   => $repUserId,
            ]);
            $campaign = $campStmt->fetch(PDO::FETCH_ASSOC);

            if (!$campaign) {
                return null;
            }

            // 2. Resolve ONE canonical CURRENT submission for this campaign
            $subSql = "
                SELECT 
                    cs.id AS submission_id,
                    cs.representative_id,
                    cs.company_id,
                    cs.campaign_id,
                    cs.submission_status,
                    cs.current_step,
                    cs.submitted_at,
                    cs.reviewed_at,
                    cs.created_at,
                    cs.updated_at
                FROM campaign_submissions cs
                WHERE cs.campaign_id = :campaign_id
                ORDER BY cs.id DESC
                LIMIT 1
            ";
            $subStmt = $this->db->prepare($subSql);
            $subStmt->execute([':campaign_id' => $campaignId]);
            $submission = $subStmt->fetch(PDO::FETCH_ASSOC) ?: null;

            $submissionId = $submission ? (int)$submission['submission_id'] : 0;
            $submissionStatus = $submission['submission_status'] ?? ($campaign['visibility_status'] ?? 'draft');

            if ($submissionId === 0) {
                $insSub = $this->db->prepare("
                    INSERT INTO campaign_submissions (campaign_id, company_id, representative_id, submission_status, current_step, created_at, updated_at)
                    VALUES (:cid, :coid, :repid, 'draft', 1, NOW(), NOW())
                ");
                $insSub->execute([
                    ':cid'   => $campaignId,
                    ':coid'  => (int)$campaign['company_id'],
                    ':repid' => $repUserId,
                ]);
                $submissionId = (int)$this->db->lastInsertId();
                $submissionStatus = 'draft';
            }

            // 3. Child section counts (Zero row duplication)
            // Housing
            $hStmt = $this->db->prepare("SELECT COUNT(*) FROM campaign_housing WHERE campaign_id = :cid");
            $hStmt->execute([':cid' => $campaignId]);
            $housingCount = (int)$hStmt->fetchColumn();

            // Transportation
            $tStmt = $this->db->prepare("SELECT COUNT(*) FROM campaign_transportation WHERE campaign_id = :cid");
            $tStmt->execute([':cid' => $campaignId]);
            $transportCount = (int)$tStmt->fetchColumn();

            // Meals
            $mStmt = $this->db->prepare("SELECT COUNT(*) FROM campaign_meals WHERE campaign_id = :cid");
            $mStmt->execute([':cid' => $campaignId]);
            $mealsCount = (int)$mStmt->fetchColumn();

            // Additional Services
            $sStmt = $this->db->prepare("SELECT COUNT(*) FROM campaign_services WHERE campaign_id = :cid");
            $sStmt->execute([':cid' => $campaignId]);
            $servicesCount = (int)$sStmt->fetchColumn();

            // Submission Documents (Attached to the current submission or this campaign's submissions)
            $dStmt = $this->db->prepare("
                SELECT COUNT(*) 
                FROM campaign_submission_documents csd 
                JOIN campaign_submissions cs ON csd.submission_id = cs.id 
                WHERE cs.campaign_id = :cid
            ");
            $dStmt->execute([':cid' => $campaignId]);
            $documentsCount = (int)$dStmt->fetchColumn();

            // 4. Retrieve verification_records for trust-sensitive fields
            $vStmt = $this->db->prepare("
                SELECT field_name, status, last_checked_at
                FROM verification_records
                WHERE entity_type = 'campaigns'
                  AND entity_id = :cid
                  AND is_current = 1
            ");
            $vStmt->execute([':cid' => $campaignId]);
            $verificationRows = $vStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $verifications = [];
            foreach ($verificationRows as $vRow) {
                $verifications[$vRow['field_name']] = $vRow['status'];
            }

            // 5. Retrieve recorded steps from campaign_submission_steps for CURRENT submission
            $recordedSteps = [];
            if ($submissionId > 0) {
                $stepStmt = $this->db->prepare("
                    SELECT step_number, step_name, is_completed, completed_at
                    FROM campaign_submission_steps
                    WHERE submission_id = :sid
                    ORDER BY step_number ASC
                ");
                $stepStmt->execute([':sid' => $submissionId]);
                $sRows = $stepStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
                foreach ($sRows as $sRow) {
                    $recordedSteps[(int)$sRow['step_number']] = $sRow;
                }
            }

            // 6. Evaluate Authentic Step Statuses & Readiness
            // Real business validation rules (never trust stale flags if underlying data missing)
            $hasBasicInfo = (
                (!empty($campaign['campaign_name_ar']) || !empty($campaign['campaign_name_en'])) &&
                !empty($campaign['permit_number']) &&
                (float)($campaign['price'] ?? 0) > 0 &&
                !empty($campaign['season_year']) &&
                !empty($campaign['category_id'])
            );

            $mediaRepo = new MediaRepository($this->db);
            $hasCoverImage = $mediaRepo->hasCoverImage($campaignId);

            $stepEvaluation = [
                1 => [
                    'key'         => 'basic_information',
                    'title_ar'    => 'المعلومات الأساسية',
                    'title_en'    => 'Basic Information',
                    'is_required' => true,
                    'status'      => ($hasBasicInfo && $hasCoverImage) ? 'complete' : 'incomplete',
                    'route'       => base_url('website/representative/campaigns/edit.php?id=' . $campaignId . '&step=basic'),
                    'count'       => $hasBasicInfo ? 1 : 0,
                ],
                2 => [
                    'key'         => 'accommodation',
                    'title_ar'    => 'السكن والإقامة',
                    'title_en'    => 'Accommodation',
                    'is_required' => true,
                    'status'      => ($housingCount > 0) ? 'complete' : 'incomplete',
                    'route'       => base_url('website/representative/accommodation/index.php?campaign_id=' . $campaignId),
                    'count'       => $housingCount,
                ],
                3 => [
                    'key'         => 'transportation',
                    'title_ar'    => 'النقل والتنقل',
                    'title_en'    => 'Transportation',
                    'is_required' => true,
                    'status'      => ($transportCount > 0) ? 'complete' : 'incomplete',
                    'route'       => base_url('website/representative/transportation/index.php?campaign_id=' . $campaignId),
                    'count'       => $transportCount,
                ],
                4 => [
                    'key'         => 'meals',
                    'title_ar'    => 'الوجبات والإعاشة',
                    'title_en'    => 'Meals & Catering',
                    'is_required' => true,
                    'status'      => ($mealsCount > 0) ? 'complete' : 'incomplete',
                    'route'       => base_url('website/representative/meals/index.php?campaign_id=' . $campaignId),
                    'count'       => $mealsCount,
                ],
                5 => [
                    'key'         => 'additional_services',
                    'title_ar'    => 'الخدمات الإضافية',
                    'title_en'    => 'Additional Services',
                    'is_required' => false,
                    'status'      => ($servicesCount > 0) ? 'complete' : 'not_required',
                    'route'       => base_url('website/representative/services/index.php?campaign_id=' . $campaignId),
                    'count'       => $servicesCount,
                ],
                6 => [
                    'key'         => 'documents',
                    'title_ar'    => 'المستندات الداعمة والتراخيص',
                    'title_en'    => 'Supporting Documents',
                    'is_required' => true,
                    'status'      => ($documentsCount > 0) ? 'complete' : 'incomplete',
                    'route'       => base_url('website/representative/documents/index.php?campaign_id=' . $campaignId),
                    'count'       => $documentsCount,
                ],
                7 => [
                    'key'         => 'review_submit',
                    'title_ar'    => 'المراجعة والإرسال',
                    'title_en'    => 'Review & Submit',
                    'is_required' => true,
                    'status'      => in_array($submissionStatus, ['submitted', 'under_review', 'approved', 'published'], true) ? 'complete' : 'pending',
                    'route'       => base_url('website/representative/review/index.php?campaign_id=' . $campaignId),
                    'count'       => 0,
                ],
            ];

            // 7. Calculate Real Readiness Percentage & Missing Sections
            // Total required preparatory steps = 5 (Steps 1, 2, 3, 4, 6)
            $requiredStepsKeys = [1, 2, 3, 4, 6];
            $completedRequiredCount = 0;
            $missingSections = [];

            foreach ($requiredStepsKeys as $stepNum) {
                if ($stepEvaluation[$stepNum]['status'] === 'complete') {
                    $completedRequiredCount++;
                } else {
                    $missingSections[] = [
                        'step_num' => $stepNum,
                        'key'      => $stepEvaluation[$stepNum]['key'],
                        'title_ar' => $stepEvaluation[$stepNum]['title_ar'],
                        'title_en' => $stepEvaluation[$stepNum]['title_en'],
                        'route'    => $stepEvaluation[$stepNum]['route'],
                    ];
                }
            }

            $readinessPercentage = (int)round(($completedRequiredCount / count($requiredStepsKeys)) * 100);

            // Synchronize campaign_submission_steps with real evaluated states
            if ($submissionId > 0) {
                try {
                    $syncStepStmt = $this->db->prepare("
                        INSERT INTO campaign_submission_steps (submission_id, step_number, step_name, is_completed, completed_at, updated_at)
                        VALUES (:sid, :num, :name, :is_comp, :comp_at, NOW())
                        ON DUPLICATE KEY UPDATE 
                            is_completed = VALUES(is_completed),
                            completed_at = VALUES(completed_at),
                            updated_at = NOW()
                    ");
                    foreach ($stepEvaluation as $sNum => $sInfo) {
                        $isComp = ($sInfo['status'] === 'complete') ? 1 : 0;
                        $compAt = $isComp ? date('Y-m-d H:i:s') : null;
                        $syncStepStmt->execute([
                            ':sid'     => $submissionId,
                            ':num'     => $sNum,
                            ':name'    => $sInfo['key'],
                            ':is_comp' => $isComp,
                            ':comp_at' => $compAt,
                        ]);
                    }
                } catch (Throwable $e) {
                    error_log('RepresentativeReviewRepository sync step error: ' . $e->getMessage());
                }
            }

            // Submission eligibility
            $isEditable = in_array($submissionStatus, ['draft', 'changes_requested'], true);
            $isCompanyEligible = ((int)($campaign['company_is_active'] ?? 1) === 1) && (($campaign['company_approval_status'] ?? '') === 'approved');
            $canSubmit = ($isEditable && empty($missingSections) && $isCompanyEligible && $submissionId > 0 && $hasCoverImage);

            // 8. Retrieve Representative-visible review actions/feedback
            $feedbackStmt = $this->db->prepare("
                SELECT action, notes, created_at
                FROM admin_review_actions
                WHERE entity_type = 'campaigns'
                  AND entity_id = :cid
                  AND notes IS NOT NULL
                  AND TRIM(notes) != ''
                ORDER BY created_at DESC, id DESC
                LIMIT 5
            ");
            $feedbackStmt->execute([':cid' => $campaignId]);
            $adminFeedback = $feedbackStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            return [
                'campaign'             => $campaign,
                'submission'           => $submission,
                'submission_id'        => $submissionId,
                'submission_status'    => $submissionStatus,
                'is_editable'          => $isEditable,
                'is_company_eligible'  => $isCompanyEligible,
                'counts'               => [
                    'housing'    => $housingCount,
                    'transport'  => $transportCount,
                    'meals'      => $mealsCount,
                    'services'   => $servicesCount,
                    'documents'  => $documentsCount,
                ],
                'verifications'        => $verifications,
                'steps'                => $stepEvaluation,
                'completed_required'   => $completedRequiredCount,
                'total_required'       => count($requiredStepsKeys),
                'readiness_percentage' => $readinessPercentage,
                'missing_sections'     => $missingSections,
                'can_submit'           => $canSubmit,
                'admin_feedback'       => $adminFeedback,
            ];
        } catch (Throwable $e) {
            error_log('RepresentativeReviewRepository::getCampaignReviewData error: ' . $e->getMessage());
            return null;
        }
    }
}

