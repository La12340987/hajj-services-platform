<?php
declare(strict_types=1);

namespace HajjPlatform\Controllers;

use HajjPlatform\Core\Request;
use HajjPlatform\Core\Response;
use HajjPlatform\Core\Database;
use HajjPlatform\Repositories\RepresentativeDashboardRepository;
use HajjPlatform\Repositories\CampaignSubmissionRepository;
use HajjPlatform\Repositories\RepresentativeReviewRepository;
use HajjPlatform\Repositories\RepresentativeDocumentsRepository;
use HajjPlatform\Repositories\HousingRepository;
use HajjPlatform\Repositories\TransportationRepository;
use HajjPlatform\Repositories\MealRepository;
use HajjPlatform\Repositories\MediaRepository;
use HajjPlatform\Repositories\CompanyRepository;
use HajjPlatform\Repositories\UserRepository;
use HajjPlatform\Services\MediaService;
use HajjPlatform\Lang\I18n;
use PDO;

class RepresentativeApiController
{
    private RepresentativeDashboardRepository $repDashboardRepo;
    private CompanyRepository $companyRepo;
    private UserRepository $userRepo;

    public function __construct(
        ?RepresentativeDashboardRepository $repDashboardRepo = null,
        ?CompanyRepository $companyRepo = null,
        ?UserRepository $userRepo = null
    ) {
        $this->repDashboardRepo = $repDashboardRepo ?? new RepresentativeDashboardRepository();
        $this->companyRepo = $companyRepo ?? new CompanyRepository();
        $this->userRepo = $userRepo ?? new UserRepository();
    }

    /**
     * Authorize approved campaign representative. Returns user array or error Response.
     */
    private function authorizeApprovedRep(Request $request): array|Response
    {
        $user = $request->getUser();
        if (!$user) {
            return json_error('Unauthenticated', 401);
        }

        $roleCode = (string)($user['role_code'] ?? '');
        if ($roleCode !== 'campaign_representative') {
            return json_error('Access restricted to campaign representatives', 403);
        }

        $approvalStatus = (string)($user['approval_status'] ?? 'pending_approval');
        if ($approvalStatus !== 'approved') {
            $msg = $approvalStatus === 'rejected'
                ? 'Your campaign representative application was rejected.'
                : 'Your campaign representative account is pending administrator approval.';
            return json_error($msg, 403, [
                'approval_status'  => $approvalStatus,
                'rejection_reason' => $user['rejection_reason'] ?? null,
                'admin_notes'      => $user['admin_notes'] ?? null,
            ]);
        }

        if ((int)($user['is_active'] ?? 1) !== 1) {
            return json_error('Account is inactive or disabled', 403);
        }

        return $user;
    }

    /**
     * GET /api/v1/representative/dashboard
     * Fetch KPI metrics, recent campaigns, recent activity, operational alerts, and company profile
     * Strictly requires authenticated user with role_code 'campaign_representative' and approval_status 'approved'.
     */
    public function dashboard(Request $request): Response
    {
        $auth = $this->authorizeApprovedRep($request);
        if ($auth instanceof Response) {
            return $auth;
        }
        $user = $auth;

        $repUserId = (int)$user['id'];

        $kpis = $this->repDashboardRepo->getKpis($repUserId);
        $recentCampaigns = $this->repDashboardRepo->getRecentSubmissions($repUserId, 5);
        $recentActivity = $this->repDashboardRepo->getRecentActivity($repUserId, 5);
        $alerts = $this->repDashboardRepo->getOperationalAlerts($repUserId, 5);
        $company = $this->companyRepo->getCompanyByRepresentativeId($repUserId);

        return json_success([
            'kpis'             => $kpis,
            'recent_campaigns' => $recentCampaigns,
            'recent_activity'  => $recentActivity,
            'alerts'           => $alerts,
            'company'          => $company ? [
                'id'              => (int)$company['id'],
                'name_ar'         => (string)($company['name_ar'] ?? ''),
                'name_en'         => (string)($company['name_en'] ?? ''),
                'commercial_reg'  => (string)($company['commercial_registration_number'] ?? ''),
                'license_number'  => (string)($company['license_number'] ?? ''),
                'approval_status' => (string)($company['approval_status'] ?? 'draft'),
            ] : null,
        ], 'Representative dashboard data retrieved successfully');
    }

    /**
     * GET /api/v1/representative/reviews
     * Fetch paginated review-workflow campaigns with real KPIs, seasons, status filters, and admin review notes.
     */
    public function reviews(Request $request): Response
    {
        $user = $request->getUser();
        if (!$user) {
            return json_error('Unauthenticated', 401);
        }

        if ((string)($user['role_code'] ?? '') !== 'campaign_representative') {
            return json_error('Access restricted to campaign representatives', 403);
        }

        if ((string)($user['approval_status'] ?? 'pending_approval') !== 'approved') {
            return json_error('Your campaign representative account is not approved.', 403);
        }

        if ((int)($user['is_active'] ?? 1) !== 1) {
            return json_error('Account is inactive or disabled', 403);
        }

        $repUserId = (int)$user['id'];
        $status = trim((string)($request->get('status') ?? 'all'));
        $season = trim((string)($request->get('season') ?? ''));
        $sort = trim((string)($request->get('sort') ?? 'updated_desc'));
        $page = max(1, (int)($request->get('page') ?? 1));
        $perPage = max(1, min(30, (int)($request->get('per_page') ?? 10)));

        $filters = [
            'review_scope' => true,
            'status'       => $status,
        ];
        if ($season !== '' && is_numeric($season)) {
            $filters['season'] = (int)$season;
        }

        $kpis = $this->repDashboardRepo->getKpis($repUserId);
        $seasons = $this->repDashboardRepo->getRepresentativeAvailableSeasons($repUserId);
        $paginated = $this->repDashboardRepo->paginateRepresentativeCampaigns($repUserId, $filters, $sort, $page, $perPage);

        return json_success([
            'kpis'       => $kpis,
            'seasons'    => $seasons,
            'items'      => $paginated['items'],
            'pagination' => [
                'total'       => $paginated['total'],
                'page'        => $paginated['page'],
                'per_page'    => $paginated['perPage'],
                'total_pages' => $paginated['totalPages'],
            ],
        ], 'Representative review campaigns retrieved successfully');
    }

    /**
     * GET /api/v1/representative/status
     * Fetch authoritative account verification and approval status
     */
    public function status(Request $request): Response
    {
        $user = $request->getUser();
        if (!$user) {
            return json_error('Unauthenticated', 401);
        }

        $freshUser = $this->userRepo->findById((int)$user['id']);
        if (!$freshUser) {
            return json_error('User not found', 404);
        }

        $company = $this->companyRepo->getCompanyByRepresentativeId((int)$freshUser['id']);

        return json_success([
            'role_code'        => (string)($freshUser['role_code'] ?? 'pilgrim'),
            'approval_status'  => (string)($freshUser['approval_status'] ?? 'pending_approval'),
            'rejection_reason' => $freshUser['rejection_reason'] ?? null,
            'admin_notes'      => $freshUser['admin_notes'] ?? null,
            'is_active'        => (int)($freshUser['is_active'] ?? 1) === 1,
            'company'          => $company ? [
                'id'              => (int)$company['id'],
                'name_ar'         => (string)($company['name_ar'] ?? ''),
                'name_en'         => (string)($company['name_en'] ?? ''),
                'approval_status' => (string)($company['approval_status'] ?? 'draft'),
            ] : null,
        ], 'Representative status retrieved successfully');
    }

    /**
     * GET /api/v1/representative/company
     * Fetch the canonical active company record for authenticated representative
     */
    public function getCompany(Request $request): Response
    {
        $user = $request->getUser() ?? (function_exists('auth') ? auth() : null);
        if (!$user) {
            return json_error('Unauthenticated', 401);
        }

        $company = $this->companyRepo->getCompanyByRepresentativeId((int)$user['id']);
        return json_success(
            $company ? $this->formatCompanyDto($company) : null,
            $company ? 'Company retrieved successfully' : 'No company found'
        );
    }

    /**
     * POST /api/v1/representative/company
     * Save draft or update existing company record (enforces ONE company per representative)
     */
    public function saveCompany(Request $request): Response
    {
        $user = $request->getUser() ?? (function_exists('auth') ? auth() : null);
        if (!$user) {
            return json_error('Unauthenticated', 401);
        }

        $repUserId = (int)$user['id'];
        $body = $request->getParsedBody() ?: $request->getBody() ?: [];
        $existing = $this->companyRepo->getCompanyByRepresentativeId($repUserId);

        if ($existing) {
            $companyId = (int)$existing['id'];
            $res = $this->companyRepo->updateCompany($companyId, $repUserId, $body);
            if (!$res['success']) {
                return json_error((string)$res['message'], 422);
            }
            $fresh = $this->companyRepo->getCompanyByRepresentativeId($repUserId);
            return json_success($this->formatCompanyDto($fresh), (string)$res['message']);
        } else {
            $res = $this->companyRepo->createDraftCompany($repUserId, $body);
            if (!$res['success']) {
                return json_error((string)$res['message'], 422);
            }
            $fresh = $this->companyRepo->getCompanyByRepresentativeId($repUserId);
            return json_success($this->formatCompanyDto($fresh), (string)$res['message'], 201);
        }
    }

    /**
     * POST /api/v1/representative/company/submit
     * Submit company for administrative review (transitions draft/changes_requested -> submitted)
     */
    public function submitCompany(Request $request): Response
    {
        $user = $request->getUser() ?? (function_exists('auth') ? auth() : null);
        if (!$user) {
            return json_error('Unauthenticated', 401);
        }

        $repUserId = (int)$user['id'];
        $company = $this->companyRepo->getCompanyByRepresentativeId($repUserId);
        if (!$company) {
            return json_error('لم يتم العثور على منشأة مسجلة لتقديمها.', 404);
        }

        $companyId = (int)$company['id'];
        $res = $this->companyRepo->submitCompanyForReview($companyId, $repUserId);
        if (!$res['success']) {
            return json_error((string)$res['message'], 422);
        }

        $fresh = $this->companyRepo->getCompanyByRepresentativeId($repUserId);
        return json_success($this->formatCompanyDto($fresh), (string)$res['message']);
    }

    private function formatCompanyDto(array $company): array
    {
        $partRepo = new \HajjPlatform\Repositories\CompanySeasonParticipationRepository();
        $participations = $partRepo->getByCompanyId((int)$company['id'], false);

        return [
            'id'                             => (int)$company['id'],
            'representative_id'              => (int)($company['representative_id'] ?? 0),
            'name_ar'                        => (string)($company['name_ar'] ?? ''),
            'name_en'                        => (string)($company['name_en'] ?? ''),
            'commercial_registration_number' => (string)($company['commercial_registration_number'] ?? ''),
            'license_number'                 => (string)($company['license_number'] ?? ''),
            'license_status'                 => (string)($company['license_status'] ?? 'unverified'),
            'license_issuing_authority'      => $company['license_issuing_authority'] ?? null,
            'license_issue_date'             => $company['license_issue_date'] ?? null,
            'license_expiry_date'            => $company['license_expiry_date'] ?? null,
            'establishment_year'             => $company['establishment_year'] ? (int)$company['establishment_year'] : null,
            'establishment_date'             => $company['establishment_date'] ?? null,
            'official_website_url'           => $company['official_website_url'] ?? null,
            'official_email'                 => $company['official_email'] ?? null,
            'official_phone'                 => $company['official_phone'] ?? null,
            'secondary_phone'                => $company['secondary_phone'] ?? null,
            'headquarters_city'              => $company['headquarters_city'] ?? null,
            'address'                        => $company['address'] ?? null,
            'description_ar'                 => $company['description_ar'] ?? null,
            'description_en'                 => $company['description_en'] ?? null,
            'history_ar'                     => $company['history_ar'] ?? null,
            'history_en'                     => $company['history_en'] ?? null,
            'app_store_android_url'          => $company['app_store_android_url'] ?? null,
            'app_store_ios_url'              => $company['app_store_ios_url'] ?? null,
            'approval_status'                => (string)($company['approval_status'] ?? 'draft'),
            'rejection_reason'               => $company['rejection_reason'] ?? null,
            'admin_notes'                    => $company['admin_notes'] ?? null,
            'is_active'                      => (int)($company['is_active'] ?? 1) === 1,
            'participations'                 => $participations,
            'season_participations'          => $participations,
            'created_at'                     => $company['created_at'] ?? null,
            'updated_at'                     => $company['updated_at'] ?? null,
        ];
    }

    // =========================================================================
    // Canonical 7-Step Campaign Creation / Edit Wizard Endpoints
    // =========================================================================

    private function buildWizardPayload(int $campaignId, int $repUserId): ?array
    {
        $subRepo = new CampaignSubmissionRepository();
        $wizard = $subRepo->getCampaignSubmissionForWizard($campaignId, $repUserId);
        if (!$wizard) {
            return null;
        }

        $mediaRepo = new MediaRepository();
        $mediaService = new MediaService($mediaRepo);
        $reviewRepo = new RepresentativeReviewRepository();
        $reviewData = $reviewRepo->getCampaignReviewData($campaignId, $repUserId);

        $formatMediaList = static function (array $items) use ($mediaService): array {
            return array_values(array_map(
                static fn(array $m): array => $mediaService->formatMediaForDisplay($m),
                $items
            ));
        };

        $coverItems = $formatMediaList($mediaRepo->getEntityMedia('campaign', $campaignId, 'cover'));
        if (empty($coverItems) && !empty($wizard['featured_image_url'])) {
            $rawFeatured = (string)$wizard['featured_image_url'];
            $resolvedFeatured = (str_starts_with($rawFeatured, 'http://') || str_starts_with($rawFeatured, 'https://'))
                ? $rawFeatured
                : (function_exists('asset_url') ? asset_url($rawFeatured) : $rawFeatured);
            $coverItems = [[
                'id'            => 0,
                'media_id'      => 0,
                'url'           => $resolvedFeatured,
                'original_url'  => $resolvedFeatured,
                'thumbnail_url' => $resolvedFeatured,
                'card_url'      => $resolvedFeatured,
                'detail_url'    => $resolvedFeatured,
                'original_name' => basename($rawFeatured),
                'is_primary'    => true,
                'role'          => 'cover',
            ]];
        }
        $galleryItems = $formatMediaList($mediaRepo->getEntityMedia('campaign', $campaignId, 'gallery'));

        $housing = array_map(static function (array $h) use ($mediaRepo, $formatMediaList): array {
            $h['images'] = $formatMediaList($mediaRepo->getEntityMedia('campaign_housing', (int)$h['id'], 'housing'));
            return $h;
        }, $wizard['housing'] ?? []);

        $transportation = array_map(static function (array $t) use ($mediaRepo, $formatMediaList): array {
            $t['images'] = $formatMediaList($mediaRepo->getEntityMedia('campaign_transportation', (int)$t['id'], 'transportation'));
            return $t;
        }, $wizard['transportation'] ?? []);

        $meals = array_map(static function (array $m) use ($mediaRepo, $formatMediaList): array {
            $m['images'] = $formatMediaList($mediaRepo->getEntityMedia('campaign_meal', (int)$m['id'], 'meal'));
            return $m;
        }, $wizard['meals'] ?? []);

        $services = array_map(static function (array $s) use ($mediaRepo, $formatMediaList): array {
            $s['images'] = $formatMediaList($mediaRepo->getEntityMedia('campaign_service', (int)$s['id'], 'service'));
            return $s;
        }, $wizard['services'] ?? []);

        $currentCatId = !empty($wizard['category_id']) ? (int)$wizard['category_id'] : null;
        $categories = $subRepo->getAvailableCategories($currentCatId);
        $latestFeedback = $subRepo->getLatestReviewFeedback($campaignId);

        $subStatus = (string)($wizard['submission_status'] ?? $wizard['visibility_status'] ?? 'draft');
        $canEdit = in_array($subStatus, ['draft', 'changes_requested'], true);

        return [
            'campaign_id'                       => (int)$wizard['campaign_id'],
            'submission_id'                     => (int)($wizard['submission_id'] ?? 0),
            'company_id'                        => (int)$wizard['company_id'],
            'company_name_ar'                   => (string)($wizard['company_name_ar'] ?? ''),
            'company_name_en'                   => (string)($wizard['company_name_en'] ?? ''),
            'category_id'                       => $currentCatId,
            'category_name_ar'                  => $wizard['category_name_ar'] ?? null,
            'category_name_en'                  => $wizard['category_name_en'] ?? null,
            'campaign_name_ar'                  => (string)($wizard['campaign_name_ar'] ?? ''),
            'campaign_name_en'                  => (string)($wizard['campaign_name_en'] ?? ''),
            'city'                              => $wizard['city'] ?? null,
            'region'                            => $wizard['region'] ?? null,
            'season_year'                       => (int)($wizard['season_year'] ?? (function_exists('get_current_hajj_season') ? get_current_hajj_season() : 2027)),
            'price'                             => $wizard['price'] !== null ? (float)$wizard['price'] : null,
            'price_currency'                    => (string)($wizard['price_currency'] ?? 'SAR'),
            'permit_number'                     => $wizard['permit_number'] ?? null,
            'permit_issue_date'                 => $wizard['permit_issue_date'] ?? null,
            'permit_expiry_date'                => $wizard['permit_expiry_date'] ?? null,
            'permit_issuing_authority'          => $wizard['permit_issuing_authority'] ?? null,
            'establishment_date'                => $wizard['establishment_date'] ?? null,
            'history_ar'                        => $wizard['history_ar'] ?? null,
            'history_en'                        => $wizard['history_en'] ?? null,
            'official_external_registration_url'=> $wizard['official_external_registration_url'] ?? null,
            'app_store_android_url'             => $wizard['app_store_android_url'] ?? null,
            'app_store_ios_url'                 => $wizard['app_store_ios_url'] ?? null,
            'description_ar'                    => $wizard['description_ar'] ?? null,
            'description_en'                    => $wizard['description_en'] ?? null,
            'submission_status'                 => $subStatus,
            'visibility_status'                 => (string)($wizard['visibility_status'] ?? 'draft'),
            'current_step'                      => (int)($wizard['current_step'] ?? 1),
            'can_edit'                          => $canEdit,
            'cover_media'                       => $coverItems,
            'gallery_media'                     => $galleryItems,
            'has_cover'                         => !empty($coverItems),
            'housing'                           => $housing,
            'transportation'                    => $transportation,
            'meals'                             => $meals,
            'services'                          => $services,
            'documents'                         => $wizard['documents'] ?? [],
            'categories'                        => $categories,
            'latest_feedback'                   => $latestFeedback,
            'review'                            => $reviewData ? [
                'steps'                => $reviewData['steps'],
                'missing_sections'     => $reviewData['missing_sections'],
                'readiness_percentage' => $reviewData['readiness_percentage'],
                'can_submit'           => $reviewData['can_submit'],
                'is_company_eligible'  => $reviewData['is_company_eligible'],
                'admin_feedback'       => $reviewData['admin_feedback'],
            ] : null,
        ];
    }

    private function parseCampaignValidationErrors(array $body, array $categories, bool $requireNameEn = false): array
    {
        $isRtl = I18n::isRtl();
        $errors = [];

        $nameAr = trim((string)($body['campaign_name_ar'] ?? ''));
        $nameEn = trim((string)($body['campaign_name_en'] ?? ''));
        $catRaw = $body['category_id'] ?? null;
        $priceRaw = $body['price'] ?? null;
        $permit = trim((string)($body['permit_number'] ?? ''));
        $url = trim((string)($body['official_external_registration_url'] ?? ''));

        if ($nameAr === '') {
            $errors['campaign_name_ar'] = $isRtl ? 'اسم الحملة باللغة العربية مطلوب.' : 'Campaign name in Arabic is required.';
        } elseif (mb_strlen($nameAr) > 255) {
            $errors['campaign_name_ar'] = $isRtl ? 'اسم الحملة يجب ألا يتجاوز 255 حرفاً.' : 'Campaign name must not exceed 255 characters.';
        }

        if ($requireNameEn && $nameEn === '') {
            $errors['campaign_name_en'] = $isRtl ? 'اسم الحملة بالإنجليزية مطلوب.' : 'Campaign name in English is required.';
        } elseif ($nameEn !== '' && mb_strlen($nameEn) > 255) {
            $errors['campaign_name_en'] = $isRtl ? 'اسم الحملة بالإنجليزية يجب ألا يتجاوز 255 حرفاً.' : 'Campaign name in English must not exceed 255 characters.';
        }

        if ($catRaw !== null && $catRaw !== '') {
            $catId = (int)$catRaw;
            $matches = array_filter($categories, static fn(array $c): bool => (int)$c['id'] === $catId);
            if (empty($matches)) {
                $errors['category_id'] = $isRtl ? 'التصنيف المختار غير صالح أو غير متاح حالياً.' : 'The selected category is invalid or unavailable.';
            }
        }

        if ($priceRaw !== null && $priceRaw !== '') {
            if (!is_numeric($priceRaw) || (float)$priceRaw < 0) {
                $errors['price'] = $isRtl ? 'يرجى إدخال مبلغ صحيح وموجب للسعر.' : 'Please enter a valid positive numeric amount for price.';
            }
        }

        if ($permit !== '' && mb_strlen($permit) > 100) {
            $errors['permit_number'] = $isRtl ? 'رقم التصريح يجب ألا يتجاوز 100 حرف.' : 'Permit number must not exceed 100 characters.';
        }

        if ($url !== '') {
            if (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('#^https://#i', $url)) {
                $errors['official_external_registration_url'] = $isRtl ? 'يرجى إدخال رابط آمن وصحيح يبدأ بـ https://' : 'Please enter a valid secure URL starting with https://';
            } elseif (strlen($url) > 500) {
                $errors['official_external_registration_url'] = $isRtl ? 'الرابط يجب ألا يتجاوز 500 حرف.' : 'URL must not exceed 500 characters.';
            }
        }

        return $errors;
    }

    /**
     * GET /api/v1/representative/campaigns/meta
     * Return canonical lookups & company status for the 7-step campaign wizard
     */
    public function wizardMeta(Request $request): Response
    {
        $auth = $this->authorizeApprovedRep($request);
        if ($auth instanceof Response) {
            return $auth;
        }
        $repUserId = (int)$auth['id'];

        $subRepo = new CampaignSubmissionRepository();
        $housingRepo = new HousingRepository();
        $transRepo = new TransportationRepository();
        $mealRepo = new MealRepository();
        $db = Database::getConnection();

        $company = $subRepo->getCompanyByRepresentativeId($repUserId);
        $companyApprovalStatus = $company ? ($company['approval_status'] ?? 'draft') : 'no_company';
        $isCompanyApproved = $company && $companyApprovalStatus === 'approved';

        $categories = $subRepo->getAvailableCategories();
        $housingLocations = $housingRepo->getLocations();
        $transportModes = $transRepo->getModes();
        $mealTypes = $mealRepo->getTypes();
        $services = $db->query("SELECT * FROM services WHERE is_active = 1 ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // Canonical cities: existing distinct cities from DB + canonical Saudi cities
        $dbOrigins = $db->query("
            SELECT DISTINCT origin FROM campaign_transportation
            WHERE route_type = 'city_to_makkah' AND origin IS NOT NULL AND TRIM(origin) != ''
            UNION
            SELECT DISTINCT city FROM campaigns
            WHERE city IS NOT NULL AND TRIM(city) != ''
        ")->fetchAll(PDO::FETCH_COLUMN) ?: [];
        $canonicalCities = [
            'الرياض', 'جدة', 'المدينة المنورة', 'الدمام', 'الخبر',
            'مكة المكرمة', 'الطائف', 'أبها', 'تبوك', 'القصيم', 'الأحساء', 'حائل', 'جازان', 'نجران',
        ];
        $departureCities = array_values(array_unique(array_merge(
            array_map('trim', $dbOrigins),
            $canonicalCities
        )));

        $canonicalSeason = function_exists('get_current_hajj_season') ? get_current_hajj_season() : 2027;
        $canonicalHijri = function_exists('get_current_hajj_season_hijri') ? get_current_hajj_season_hijri() : '1448';

        $docTypes = [];
        foreach (RepresentativeDocumentsRepository::ALLOWED_DOC_TYPES as $code => $labels) {
            $docTypes[] = [
                'code'    => $code,
                'name_ar' => $labels['ar'],
                'name_en' => $labels['en'],
            ];
        }

        return json_success([
            'company' => $company ? [
                'id'              => (int)$company['id'],
                'name_ar'         => (string)($company['name_ar'] ?? ''),
                'name_en'         => (string)($company['name_en'] ?? ''),
                'approval_status' => $companyApprovalStatus,
                'is_approved'     => $isCompanyApproved,
            ] : null,
            'is_company_approved'  => $isCompanyApproved,
            'current_season'       => $canonicalSeason,
            'current_season_hijri' => $canonicalHijri,
            'categories'           => $categories,
            'departure_cities'     => $departureCities,
            'housing_locations'    => $housingLocations,
            'transport_modes'      => $transportModes,
            'meal_types'           => $mealTypes,
            'services'             => $services,
            'document_types'       => $docTypes,
        ], 'Representative wizard metadata retrieved successfully');
    }

    /**
     * GET /api/v1/representative/campaigns/{id}/wizard
     */
    public function wizardShow(Request $request, array $params): Response
    {
        $auth = $this->authorizeApprovedRep($request);
        if ($auth instanceof Response) {
            return $auth;
        }
        $repUserId = (int)$auth['id'];
        $campaignId = (int)($params['id'] ?? 0);
        if ($campaignId <= 0) {
            return json_error('Invalid campaign ID', 400);
        }

        $payload = $this->buildWizardPayload($campaignId, $repUserId);
        if (!$payload) {
            return json_error('Campaign not found or access denied', 404);
        }

        return json_success($payload, 'Campaign wizard data retrieved successfully');
    }

    /**
     * POST /api/v1/representative/campaigns
     */
    public function createDraft(Request $request): Response
    {
        $auth = $this->authorizeApprovedRep($request);
        if ($auth instanceof Response) {
            return $auth;
        }
        $repUserId = (int)$auth['id'];
        $body = $request->getParsedBody();

        $subRepo = new CampaignSubmissionRepository();
        $categories = $subRepo->getAvailableCategories();
        $errors = $this->parseCampaignValidationErrors($body, $categories, false);
        if (!empty($errors)) {
            return json_error((string)reset($errors), 422, ['errors' => $errors]);
        }

        $canonicalSeason = function_exists('get_current_hajj_season') ? get_current_hajj_season() : 2027;
        $data = [
            'campaign_name_ar'                   => trim((string)($body['campaign_name_ar'] ?? '')),
            'campaign_name_en'                   => trim((string)($body['campaign_name_en'] ?? '')),
            'category_id'                        => !empty($body['category_id']) ? (int)$body['category_id'] : null,
            'season_year'                        => !empty($body['season_year']) ? (int)$body['season_year'] : $canonicalSeason,
            'city'                               => !empty($body['city']) ? trim((string)$body['city']) : null,
            'price'                              => ($body['price'] ?? '') !== '' ? (float)$body['price'] : null,
            'permit_number'                      => trim((string)($body['permit_number'] ?? '')),
            'official_external_registration_url' => trim((string)($body['official_external_registration_url'] ?? '')),
            'description_ar'                     => trim((string)($body['description_ar'] ?? '')),
            'description_en'                     => trim((string)($body['description_en'] ?? '')),
            'establishment_date'                 => !empty($body['establishment_date']) ? trim((string)$body['establishment_date']) : null,
            'history_ar'                         => !empty($body['history_ar']) ? trim((string)$body['history_ar']) : null,
            'history_en'                         => !empty($body['history_en']) ? trim((string)$body['history_en']) : null,
            'permit_issue_date'                  => !empty($body['permit_issue_date']) ? trim((string)$body['permit_issue_date']) : null,
            'permit_expiry_date'                 => !empty($body['permit_expiry_date']) ? trim((string)$body['permit_expiry_date']) : null,
            'permit_issuing_authority'           => !empty($body['permit_issuing_authority']) ? trim((string)$body['permit_issuing_authority']) : null,
            'app_store_android_url'              => !empty($body['app_store_android_url']) ? trim((string)$body['app_store_android_url']) : null,
            'app_store_ios_url'                  => !empty($body['app_store_ios_url']) ? trim((string)$body['app_store_ios_url']) : null,
        ];

        $res = $subRepo->createDraftCampaign($repUserId, $data);
        if (!$res['success'] || empty($res['campaign_id'])) {
            return json_error((string)($res['message'] ?? 'Unable to create campaign draft'), 422);
        }

        $payload = $this->buildWizardPayload((int)$res['campaign_id'], $repUserId);
        return json_success($payload, (string)$res['message'], 201);
    }

    /**
     * PUT /api/v1/representative/campaigns/{id}/basic
     */
    public function updateBasic(Request $request, array $params): Response
    {
        $auth = $this->authorizeApprovedRep($request);
        if ($auth instanceof Response) {
            return $auth;
        }
        $repUserId = (int)$auth['id'];
        $campaignId = (int)($params['id'] ?? 0);
        if ($campaignId <= 0) {
            return json_error('Invalid campaign ID', 400);
        }

        $subRepo = new CampaignSubmissionRepository();
        $existing = $subRepo->getCampaignSubmissionForWizard($campaignId, $repUserId);
        if (!$existing) {
            return json_error('Campaign not found or access denied', 404);
        }

        $currentCatId = !empty($existing['category_id']) ? (int)$existing['category_id'] : null;
        $categories = $subRepo->getAvailableCategories($currentCatId);
        $body = $request->getParsedBody();
        $errors = $this->parseCampaignValidationErrors($body, $categories, false);
        if (!empty($errors)) {
            return json_error((string)reset($errors), 422, ['errors' => $errors]);
        }

        $data = [
            'campaign_name_ar'                   => trim((string)($body['campaign_name_ar'] ?? '')),
            'campaign_name_en'                   => trim((string)($body['campaign_name_en'] ?? '')),
            'category_id'                        => !empty($body['category_id']) ? (int)$body['category_id'] : $currentCatId,
            'price'                              => ($body['price'] ?? '') !== '' ? (float)$body['price'] : null,
            'permit_number'                      => trim((string)($body['permit_number'] ?? '')),
            'official_external_registration_url' => trim((string)($body['official_external_registration_url'] ?? '')),
            'description_ar'                     => trim((string)($body['description_ar'] ?? '')),
            'description_en'                     => trim((string)($body['description_en'] ?? '')),
            'establishment_date'                 => !empty($body['establishment_date']) ? trim((string)$body['establishment_date']) : null,
            'history_ar'                         => !empty($body['history_ar']) ? trim((string)$body['history_ar']) : null,
            'history_en'                         => !empty($body['history_en']) ? trim((string)$body['history_en']) : null,
            'permit_issue_date'                  => !empty($body['permit_issue_date']) ? trim((string)$body['permit_issue_date']) : null,
            'permit_expiry_date'                 => !empty($body['permit_expiry_date']) ? trim((string)$body['permit_expiry_date']) : null,
            'permit_issuing_authority'           => !empty($body['permit_issuing_authority']) ? trim((string)$body['permit_issuing_authority']) : null,
            'app_store_android_url'              => !empty($body['app_store_android_url']) ? trim((string)$body['app_store_android_url']) : null,
            'app_store_ios_url'                  => !empty($body['app_store_ios_url']) ? trim((string)$body['app_store_ios_url']) : null,
        ];
        if (array_key_exists('city', $body)) {
            $data['city'] = !empty($body['city']) ? trim((string)$body['city']) : null;
        }

        $res = $subRepo->updateDraftCampaign($campaignId, $repUserId, $data);
        if (!$res['success']) {
            return json_error((string)$res['message'], 422);
        }

        $payload = $this->buildWizardPayload($campaignId, $repUserId);
        return json_success($payload, (string)$res['message']);
    }

    /**
     * POST /api/v1/representative/campaigns/{id}/media
     */
    public function uploadMedia(Request $request, array $params): Response
    {
        $auth = $this->authorizeApprovedRep($request);
        if ($auth instanceof Response) {
            return $auth;
        }
        $repUserId = (int)$auth['id'];
        $campaignId = (int)($params['id'] ?? 0);
        if ($campaignId <= 0) {
            return json_error('Invalid campaign ID', 400);
        }

        $mediaService = new MediaService();
        if (!$mediaService->canRepresentativeEditCampaign($campaignId, $repUserId)) {
            return json_error('Campaign cannot be modified in its current status or access denied', 403);
        }

        $body = $request->getParsedBody();
        $entityType = trim((string)($body['entity_type'] ?? 'campaign'));
        $entityId = !empty($body['entity_id']) ? (int)$body['entity_id'] : $campaignId;
        $mediaRole = trim((string)($body['media_role'] ?? 'cover'));
        $setPrimary = !isset($body['set_primary']) || filter_var($body['set_primary'], FILTER_VALIDATE_BOOLEAN);

        $file = $_FILES['file'] ?? $_FILES['image'] ?? null;
        if (!$file || !is_array($file)) {
            return json_error('Image file is required', 422);
        }

        $res = $mediaService->handleUpload(
            $campaignId,
            $entityType,
            $entityId,
            $mediaRole,
            $file,
            [
                'alt_ar' => $body['alt_ar'] ?? null,
                'alt_en' => $body['alt_en'] ?? null,
            ],
            $repUserId,
            $setPrimary
        );

        if (!$res['success']) {
            return json_error((string)($res['message'] ?? 'Media upload failed'), 422);
        }

        $payload = $this->buildWizardPayload($campaignId, $repUserId);
        return json_success($payload, (string)$res['message'], 201);
    }

    /**
     * DELETE /api/v1/representative/campaigns/{id}/media/{mediaId}
     */
    public function deleteMedia(Request $request, array $params): Response
    {
        $auth = $this->authorizeApprovedRep($request);
        if ($auth instanceof Response) {
            return $auth;
        }
        $repUserId = (int)$auth['id'];
        $campaignId = (int)($params['id'] ?? 0);
        $entityMediaId = (int)($params['mediaId'] ?? 0);

        $mediaService = new MediaService();
        if (!$mediaService->canRepresentativeEditCampaign($campaignId, $repUserId)) {
            return json_error('Campaign cannot be modified in its current status or access denied', 403);
        }

        $res = $mediaService->deleteEntityMedia($entityMediaId, $campaignId);
        if (!$res['success']) {
            return json_error((string)($res['message'] ?? 'Unable to delete media'), 422);
        }

        $payload = $this->buildWizardPayload($campaignId, $repUserId);
        return json_success($payload, (string)$res['message']);
    }

    /**
     * POST /api/v1/representative/campaigns/{id}/housing
     */
    public function addHousing(Request $request, array $params): Response
    {
        $auth = $this->authorizeApprovedRep($request);
        if ($auth instanceof Response) {
            return $auth;
        }
        $repUserId = (int)$auth['id'];
        $campaignId = (int)($params['id'] ?? 0);
        $body = $request->getParsedBody();

        $subRepo = new CampaignSubmissionRepository();
        $res = $subRepo->addHousing($campaignId, $repUserId, [
            'housing_location_id'         => (int)($body['housing_location_id'] ?? 0),
            'accommodation_name'          => trim((string)($body['accommodation_name'] ?? '')),
            'accommodation_type'          => trim((string)($body['accommodation_type'] ?? 'hotel')),
            'address'                     => trim((string)($body['address'] ?? '')),
            'room_type'                   => trim((string)($body['room_type'] ?? '')),
            'room_capacity'               => !empty($body['room_capacity']) ? (int)$body['room_capacity'] : null,
            'distance_from_relevant_site' => trim((string)($body['distance_from_relevant_site'] ?? '')),
            'notes_ar'                    => trim((string)($body['notes_ar'] ?? '')),
        ]);

        if (!$res['success']) {
            return json_error((string)$res['message'], 422);
        }

        $payload = $this->buildWizardPayload($campaignId, $repUserId);
        return json_success($payload, (string)$res['message'], 201);
    }

    /**
     * DELETE /api/v1/representative/campaigns/{id}/housing/{housingId}
     */
    public function deleteHousing(Request $request, array $params): Response
    {
        $auth = $this->authorizeApprovedRep($request);
        if ($auth instanceof Response) {
            return $auth;
        }
        $repUserId = (int)$auth['id'];
        $campaignId = (int)($params['id'] ?? 0);
        $housingId = (int)($params['housingId'] ?? 0);

        $subRepo = new CampaignSubmissionRepository();
        $res = $subRepo->deleteHousing($campaignId, $housingId, $repUserId);
        if (!$res['success']) {
            return json_error((string)$res['message'], 422);
        }

        $payload = $this->buildWizardPayload($campaignId, $repUserId);
        return json_success($payload, (string)$res['message']);
    }

    /**
     * POST /api/v1/representative/campaigns/{id}/transportation
     */
    public function addTransportation(Request $request, array $params): Response
    {
        $auth = $this->authorizeApprovedRep($request);
        if ($auth instanceof Response) {
            return $auth;
        }
        $repUserId = (int)$auth['id'];
        $campaignId = (int)($params['id'] ?? 0);
        $body = $request->getParsedBody();

        $subRepo = new CampaignSubmissionRepository();
        $res = $subRepo->addTransportation($campaignId, $repUserId, [
            'transport_mode_id' => (int)($body['transport_mode_id'] ?? 0),
            'route_type'        => trim((string)($body['route_type'] ?? 'city_to_makkah')),
            'origin'            => trim((string)($body['origin'] ?? '')),
            'destination'       => trim((string)($body['destination'] ?? '')),
            'provider_name'     => trim((string)($body['provider_name'] ?? '')),
            'vehicle_type'      => trim((string)($body['vehicle_type'] ?? '')),
            'route_notes'       => trim((string)($body['route_notes'] ?? '')),
            'included_in_price' => !isset($body['included_in_price']) || filter_var($body['included_in_price'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
        ]);

        if (!$res['success']) {
            return json_error((string)$res['message'], 422);
        }

        $payload = $this->buildWizardPayload($campaignId, $repUserId);
        return json_success($payload, (string)$res['message'], 201);
    }

    /**
     * DELETE /api/v1/representative/campaigns/{id}/transportation/{transId}
     */
    public function deleteTransportation(Request $request, array $params): Response
    {
        $auth = $this->authorizeApprovedRep($request);
        if ($auth instanceof Response) {
            return $auth;
        }
        $repUserId = (int)$auth['id'];
        $campaignId = (int)($params['id'] ?? 0);
        $transId = (int)($params['transId'] ?? 0);

        $subRepo = new CampaignSubmissionRepository();
        $res = $subRepo->deleteTransportation($campaignId, $transId, $repUserId);
        if (!$res['success']) {
            return json_error((string)$res['message'], 422);
        }

        $payload = $this->buildWizardPayload($campaignId, $repUserId);
        return json_success($payload, (string)$res['message']);
    }

    /**
     * POST /api/v1/representative/campaigns/{id}/meals
     */
    public function addMeal(Request $request, array $params): Response
    {
        $auth = $this->authorizeApprovedRep($request);
        if ($auth instanceof Response) {
            return $auth;
        }
        $repUserId = (int)$auth['id'];
        $campaignId = (int)($params['id'] ?? 0);
        $body = $request->getParsedBody();

        $subRepo = new CampaignSubmissionRepository();
        $res = $subRepo->addMeal($campaignId, $repUserId, [
            'meal_type_id'      => (int)($body['meal_type_id'] ?? 0),
            'meal_category'     => trim((string)($body['meal_category'] ?? 'fresh_buffet')),
            'meal_name_ar'      => trim((string)($body['meal_name_ar'] ?? '')),
            'meal_name_en'      => trim((string)($body['meal_name_en'] ?? '')),
            'serving_time'      => trim((string)($body['serving_time'] ?? '')),
            'dietary_notes'     => trim((string)($body['dietary_notes'] ?? '')),
            'notes_ar'          => trim((string)($body['notes_ar'] ?? '')),
            'included_in_price' => !isset($body['included_in_price']) || filter_var($body['included_in_price'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
        ]);

        if (!$res['success']) {
            return json_error((string)$res['message'], 422);
        }

        $payload = $this->buildWizardPayload($campaignId, $repUserId);
        return json_success($payload, (string)$res['message'], 201);
    }

    /**
     * DELETE /api/v1/representative/campaigns/{id}/meals/{mealId}
     */
    public function deleteMeal(Request $request, array $params): Response
    {
        $auth = $this->authorizeApprovedRep($request);
        if ($auth instanceof Response) {
            return $auth;
        }
        $repUserId = (int)$auth['id'];
        $campaignId = (int)($params['id'] ?? 0);
        $mealId = (int)($params['mealId'] ?? 0);

        $subRepo = new CampaignSubmissionRepository();
        $res = $subRepo->deleteMeal($campaignId, $mealId, $repUserId);
        if (!$res['success']) {
            return json_error((string)$res['message'], 422);
        }

        $payload = $this->buildWizardPayload($campaignId, $repUserId);
        return json_success($payload, (string)$res['message']);
    }

    /**
     * POST /api/v1/representative/campaigns/{id}/services
     * Supports bulk save (`service_ids` array) OR single add (`service_id` + `details_ar`).
     */
    public function saveServices(Request $request, array $params): Response
    {
        $auth = $this->authorizeApprovedRep($request);
        if ($auth instanceof Response) {
            return $auth;
        }
        $repUserId = (int)$auth['id'];
        $campaignId = (int)($params['id'] ?? 0);
        $body = $request->getParsedBody();

        $subRepo = new CampaignSubmissionRepository();
        if (isset($body['service_ids']) && is_array($body['service_ids'])) {
            $ids = array_map('intval', $body['service_ids']);
            $details = isset($body['details']) && is_array($body['details']) ? $body['details'] : [];
            $res = $subRepo->saveServices($campaignId, $repUserId, $ids, $details);
        } else {
            $serviceId = (int)($body['service_id'] ?? 0);
            $detailsAr = trim((string)($body['details_ar'] ?? ''));
            $res = $subRepo->addCampaignService($campaignId, $repUserId, $serviceId, $detailsAr !== '' ? $detailsAr : null);
        }

        if (!$res['success']) {
            return json_error((string)$res['message'], 422);
        }

        $payload = $this->buildWizardPayload($campaignId, $repUserId);
        return json_success($payload, (string)$res['message']);
    }

    /**
     * DELETE /api/v1/representative/campaigns/{id}/services/{serviceLinkId}
     */
    public function deleteService(Request $request, array $params): Response
    {
        $auth = $this->authorizeApprovedRep($request);
        if ($auth instanceof Response) {
            return $auth;
        }
        $repUserId = (int)$auth['id'];
        $campaignId = (int)($params['id'] ?? 0);
        $serviceLinkId = (int)($params['serviceLinkId'] ?? 0);

        $subRepo = new CampaignSubmissionRepository();
        $res = $subRepo->deleteServiceLink($campaignId, $serviceLinkId, $repUserId);
        if (!$res['success']) {
            return json_error((string)$res['message'], 422);
        }

        $payload = $this->buildWizardPayload($campaignId, $repUserId);
        return json_success($payload, (string)$res['message']);
    }

    /**
     * POST /api/v1/representative/campaigns/{id}/documents
     */
    public function uploadDocument(Request $request, array $params): Response
    {
        $auth = $this->authorizeApprovedRep($request);
        if ($auth instanceof Response) {
            return $auth;
        }
        $repUserId = (int)$auth['id'];
        $campaignId = (int)($params['id'] ?? 0);
        $body = $request->getParsedBody();

        $docType = trim((string)($body['document_type'] ?? 'other'));
        $file = $_FILES['document_file'] ?? $_FILES['file'] ?? null;
        if (!$file || !is_array($file)) {
            return json_error('Document file is required', 422);
        }

        $docRepo = new RepresentativeDocumentsRepository();
        $res = $docRepo->uploadDocument($campaignId, $repUserId, $docType, $file);
        if (!$res['success']) {
            return json_error((string)$res['message'], 422);
        }

        $payload = $this->buildWizardPayload($campaignId, $repUserId);
        return json_success($payload, (string)$res['message'], 201);
    }

    /**
     * DELETE /api/v1/representative/campaigns/{id}/documents/{docId}
     */
    public function deleteDocument(Request $request, array $params): Response
    {
        $auth = $this->authorizeApprovedRep($request);
        if ($auth instanceof Response) {
            return $auth;
        }
        $repUserId = (int)$auth['id'];
        $campaignId = (int)($params['id'] ?? 0);
        $docId = (int)($params['docId'] ?? 0);

        $docRepo = new RepresentativeDocumentsRepository();
        $res = $docRepo->deleteDocument($docId, $repUserId);
        if (!$res['success']) {
            return json_error((string)$res['message'], 422);
        }

        $payload = $this->buildWizardPayload($campaignId, $repUserId);
        return json_success($payload, (string)$res['message']);
    }

    /**
     * POST /api/v1/representative/campaigns/{id}/submit
     */
    public function submitForReview(Request $request, array $params): Response
    {
        $auth = $this->authorizeApprovedRep($request);
        if ($auth instanceof Response) {
            return $auth;
        }
        $repUserId = (int)$auth['id'];
        $campaignId = (int)($params['id'] ?? 0);
        if ($campaignId <= 0) {
            return json_error('Invalid campaign ID', 400);
        }

        $reviewRepo = new RepresentativeReviewRepository();
        $evalData = $reviewRepo->getCampaignReviewData($campaignId, $repUserId);
        if (!$evalData) {
            return json_error('Campaign not found or access denied', 404);
        }

        $isRtl = I18n::isRtl();
        if (!$evalData['is_company_eligible']) {
            return json_error(
                $isRtl
                    ? 'لا يمكن إرسال الحملة لأن ملف الشركة التابع لها غير معتمد أو غير نشط حالياً.'
                    : 'Cannot submit campaign because your company profile is not approved or inactive.',
                422
            );
        }

        if (!$evalData['is_editable']) {
            return json_error(
                $isRtl
                    ? 'لا يمكن إرسال الحملة نظراً لأنها في حالة: ' . ($evalData['submission_status'] ?? '')
                    : 'Cannot submit campaign in current status: ' . ($evalData['submission_status'] ?? ''),
                422
            );
        }

        if (!empty($evalData['missing_sections'])) {
            $missingTitles = array_map(
                static fn(array $sec): string => $isRtl ? (string)$sec['title_ar'] : (string)$sec['title_en'],
                $evalData['missing_sections']
            );
            return json_error(
                $isRtl
                    ? 'الحملة غير جاهزة للإرسال. يرجى استكمال الأقسام الإلزامية أولاً: ' . implode('، ', $missingTitles)
                    : 'Campaign is not ready. Please complete required sections first: ' . implode(', ', $missingTitles),
                422,
                ['missing_sections' => $evalData['missing_sections']]
            );
        }

        $subRepo = new CampaignSubmissionRepository();
        $res = $subRepo->submitForReview(
            (int)$evalData['submission_id'],
            $repUserId,
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null
        );

        if (!$res['success']) {
            return json_error((string)$res['message'], 422);
        }

        $payload = $this->buildWizardPayload($campaignId, $repUserId);
        return json_success($payload, (string)$res['message']);
    }

    /**
     * GET /api/v1/representative/participations
     */
    public function getParticipations(Request $request): Response
    {
        $auth = $this->authorizeApprovedRep($request);
        if ($auth instanceof Response) {
            return $auth;
        }

        $company = $this->companyRepo->getCompanyByRepresentativeId((int)$auth['id']);
        if (!$company) {
            return json_error('لم يتم العثور على منشأة تابعة للممثل.', 404);
        }

        $partRepo = new \HajjPlatform\Repositories\CompanySeasonParticipationRepository();
        $items = $partRepo->getByCompanyId((int)$company['id'], false);

        $pdo = \HajjPlatform\Core\Database::getConnection();
        $categories = $pdo->query("SELECT id, code, name_ar, name_en FROM campaign_categories WHERE is_active = 1 ORDER BY sort_order ASC, name_ar ASC")->fetchAll(\PDO::FETCH_ASSOC);

        return json_success([
            'participations' => $items,
            'categories'     => $categories,
        ], 'Participations retrieved successfully');
    }

    /**
     * POST /api/v1/representative/participations
     * Representatives can only create unverified records (draft or submitted for review).
     */
    public function addParticipation(Request $request): Response
    {
        $auth = $this->authorizeApprovedRep($request);
        if ($auth instanceof Response) {
            return $auth;
        }
        $repUserId = (int)$auth['id'];

        $company = $this->companyRepo->getCompanyByRepresentativeId($repUserId);
        if (!$company) {
            return json_error('لم يتم العثور على منشأة تابعة للممثل.', 404);
        }

        $body = $request->getParsedBody() ?: $request->getBody() ?: [];
        $seasonYear = (int)($body['season_year'] ?? 0);
        if ($seasonYear < 1950 || $seasonYear > 2100) {
            return json_error('سنة موسم الحج غير صالحة (يرجى إدخال سنة ميلادية صحيحة).', 422);
        }

        $submitNow = !empty($body['submit_for_review']) && ($body['submit_for_review'] === true || $body['submit_for_review'] === '1' || $body['submit_for_review'] === 1);

        $partRepo = new \HajjPlatform\Repositories\CompanySeasonParticipationRepository();
        $res = $partRepo->create([
            'company_id'           => (int)$company['id'],
            'season_year'          => $seasonYear,
            'campaign_id'          => !empty($body['campaign_id']) ? (int)$body['campaign_id'] : null,
            'category_id'          => !empty($body['category_id']) ? (int)$body['category_id'] : null,
            'permit_number'        => !empty($body['permit_number']) ? trim((string)$body['permit_number']) : null,
            'description_ar'       => $body['description_ar'] ?? $body['historical_notes_ar'] ?? null,
            'description_en'       => $body['description_en'] ?? $body['historical_notes_en'] ?? null,
            'supporting_reference' => $body['supporting_reference'] ?? $body['source_document_reference'] ?? null,
            // Hard-enforced anti-self-verification boundary:
            'verification_status'  => 'unverified',
            'review_status'        => $submitNow ? 'submitted' : 'draft',
            'submitted_by'         => $submitNow ? $repUserId : null,
        ], $repUserId);

        if (!$res['success']) {
            return json_error((string)$res['message'], 422);
        }

        $createdId = (int)$res['id'];
        if (!empty($_FILES['document_file']) && is_array($_FILES['document_file']) && ($_FILES['document_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $partRepo->attachDocument($createdId, (int)$company['id'], $repUserId, $_FILES['document_file']);
        }

        $items = $partRepo->getByCompanyId((int)$company['id'], false);
        return json_success([
            'id'             => $createdId,
            'participations' => $items,
        ], (string)$res['message'], 201);
    }

    /**
     * PUT /api/v1/representative/participations/{id}
     * Representatives can only edit records belonging to their company while in draft or changes_requested state.
     */
    public function updateParticipation(Request $request, array $params): Response
    {
        $auth = $this->authorizeApprovedRep($request);
        if ($auth instanceof Response) {
            return $auth;
        }
        $repUserId = (int)$auth['id'];

        $company = $this->companyRepo->getCompanyByRepresentativeId($repUserId);
        if (!$company) {
            return json_error('لم يتم العثور على منشأة تابعة للممثل.', 404);
        }

        $partId = (int)($params['id'] ?? 0);
        $partRepo = new \HajjPlatform\Repositories\CompanySeasonParticipationRepository();
        $existing = $partRepo->findById($partId);
        if (!$existing || (int)$existing['company_id'] !== (int)$company['id']) {
            return json_error('سجل المشاركة غير موجود أو لا تملك صلاحية تعديله.', 404);
        }

        if (empty($existing['can_edit'])) {
            return json_error('لا يمكن تعديل سجل المشاركة في حالته الحالية (قيد المراجعة أو موثق).', 422);
        }

        $body = $request->getParsedBody() ?: $request->getBody() ?: [];
        $res = $partRepo->update($partId, [
            'season_year'          => !empty($body['season_year']) ? (int)$body['season_year'] : (int)$existing['season_year'],
            'campaign_id'          => array_key_exists('campaign_id', $body) ? (!empty($body['campaign_id']) ? (int)$body['campaign_id'] : null) : $existing['campaign_id'],
            'category_id'          => array_key_exists('category_id', $body) ? (!empty($body['category_id']) ? (int)$body['category_id'] : null) : $existing['category_id'],
            'permit_number'        => array_key_exists('permit_number', $body) ? $body['permit_number'] : $existing['permit_number'],
            'description_ar'       => $body['description_ar'] ?? $body['historical_notes_ar'] ?? $existing['description_ar'],
            'description_en'       => $body['description_en'] ?? $body['historical_notes_en'] ?? $existing['description_en'],
            'supporting_reference' => $body['supporting_reference'] ?? $body['source_document_reference'] ?? $existing['supporting_reference'],
            // Strictly prevent self-verification or review bypass:
            'verification_status'  => 'unverified',
            'review_status'        => (string)$existing['review_status'],
        ], $repUserId);

        if (!$res['success']) {
            return json_error((string)$res['message'], 422);
        }

        $items = $partRepo->getByCompanyId((int)$company['id'], false);
        return json_success([
            'participations' => $items,
        ], (string)$res['message']);
    }

    /**
     * POST /api/v1/representative/participations/{id}/submit
     * Submit an editable participation record for administrative review.
     */
    public function submitParticipation(Request $request, array $params): Response
    {
        $auth = $this->authorizeApprovedRep($request);
        if ($auth instanceof Response) {
            return $auth;
        }
        $repUserId = (int)$auth['id'];

        $company = $this->companyRepo->getCompanyByRepresentativeId($repUserId);
        if (!$company) {
            return json_error('لم يتم العثور على منشأة تابعة للممثل.', 404);
        }

        $partId = (int)($params['id'] ?? 0);
        $partRepo = new \HajjPlatform\Repositories\CompanySeasonParticipationRepository();
        $res = $partRepo->submitForReview($partId, (int)$company['id'], $repUserId);
        if (!$res['success']) {
            return json_error((string)$res['message'], 422);
        }

        $items = $partRepo->getByCompanyId((int)$company['id'], false);
        return json_success([
            'participations' => $items,
        ], (string)$res['message']);
    }

    /**
     * POST /api/v1/representative/participations/{id}/document
     * Upload a private supporting document for an editable participation record.
     */
    public function uploadParticipationDocument(Request $request, array $params): Response
    {
        $auth = $this->authorizeApprovedRep($request);
        if ($auth instanceof Response) {
            return $auth;
        }
        $repUserId = (int)$auth['id'];

        $company = $this->companyRepo->getCompanyByRepresentativeId($repUserId);
        if (!$company) {
            return json_error('لم يتم العثور على منشأة تابعة للممثل.', 404);
        }

        $file = $_FILES['document_file'] ?? $_FILES['file'] ?? null;
        if (!$file || !is_array($file)) {
            return json_error('ملف المستند الداعم مطلوب.', 422);
        }

        $partId = (int)($params['id'] ?? 0);
        $partRepo = new \HajjPlatform\Repositories\CompanySeasonParticipationRepository();
        $res = $partRepo->attachDocument($partId, (int)$company['id'], $repUserId, $file);
        if (!$res['success']) {
            return json_error((string)$res['message'], 422);
        }

        $items = $partRepo->getByCompanyId((int)$company['id'], false);
        return json_success([
            'participations' => $items,
        ], (string)$res['message'], 201);
    }

    /**
     * GET /api/v1/representative/participations/{id}/document
     * Securely streams a private historical participation document to an authorized
     * Admin or the approved Representative owning that company.
     */
    public function downloadParticipationDocument(Request $request, array $params): Response
    {
        $user = $request->getUser();
        if (!$user) {
            return json_error(__('errors.unauthorized') ?: 'Unauthenticated', 401);
        }

        $partId = (int)($params['id'] ?? 0);
        if ($partId <= 0) {
            return json_error(__('historical.participations_document_not_found'), 404);
        }

        $partRepo = new \HajjPlatform\Repositories\CompanySeasonParticipationRepository();
        $resolved = $partRepo->resolveAuthorizedDocument($partId, $user, true);
        if (empty($resolved['success'])) {
            return json_error(
                (string)($resolved['message'] ?? __('historical.participations_document_not_found')),
                (int)($resolved['code'] ?? 404)
            );
        }

        $bytes = @file_get_contents((string)$resolved['path']);
        if ($bytes === false) {
            return json_error(__('historical.participations_document_not_found'), 404);
        }

        $download = (string)($request->get('download') ?? '') === '1';
        $disposition = $download ? 'attachment' : 'inline';
        $safeFilename = preg_replace('/[^a-zA-Z0-9._-]/', '_', (string)$resolved['filename']);

        $response = new Response();
        $response->setStatusCode(200)
            ->setHeader('Content-Type', (string)$resolved['mime'])
            ->setHeader('Content-Disposition', $disposition . '; filename="' . $safeFilename . '"')
            ->setHeader('Content-Length', (string)strlen($bytes))
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, no-store, no-cache, must-revalidate, max-age=0')
            ->setHeader('Pragma', 'no-cache')
            ->setContent($bytes);

        return $response;
    }

    /**
     * DELETE /api/v1/representative/participations/{id}/document
     * Remove supporting document from an editable participation record.
     */
    public function removeParticipationDocument(Request $request, array $params): Response
    {
        $auth = $this->authorizeApprovedRep($request);
        if ($auth instanceof Response) {
            return $auth;
        }
        $repUserId = (int)$auth['id'];

        $company = $this->companyRepo->getCompanyByRepresentativeId($repUserId);
        if (!$company) {
            return json_error('لم يتم العثور على منشأة تابعة للممثل.', 404);
        }

        $partId = (int)($params['id'] ?? 0);
        $partRepo = new \HajjPlatform\Repositories\CompanySeasonParticipationRepository();
        $res = $partRepo->removeDocument($partId, (int)$company['id'], $repUserId);
        if (!$res['success']) {
            return json_error((string)$res['message'], (int)($res['code'] ?? 422));
        }

        $items = $partRepo->getByCompanyId((int)$company['id'], false);
        return json_success([
            'participations' => $items,
        ], (string)$res['message']);
    }

    /**
     * DELETE /api/v1/representative/participations/{id}
     */
    public function deleteParticipation(Request $request, array $params): Response
    {
        $auth = $this->authorizeApprovedRep($request);
        if ($auth instanceof Response) {
            return $auth;
        }
        $repUserId = (int)$auth['id'];

        $company = $this->companyRepo->getCompanyByRepresentativeId($repUserId);
        if (!$company) {
            return json_error('لم يتم العثور على منشأة تابعة للممثل.', 404);
        }

        $partId = (int)($params['id'] ?? 0);
        $partRepo = new \HajjPlatform\Repositories\CompanySeasonParticipationRepository();
        $existing = $partRepo->findById($partId);
        if (!$existing || (int)$existing['company_id'] !== (int)$company['id']) {
            return json_error('سجل المشاركة غير موجود أو لا تملك صلاحية حذفه.', 404);
        }

        if (empty($existing['can_delete'])) {
            return json_error('لا يمكن حذف سجل مشاركة تم توثيقه أو قيد المراجعة الإدارية.', 422);
        }

        $dRes = $partRepo->delete($partId, $repUserId);
        if (!$dRes['success']) {
            return json_error((string)$dRes['message'], 422);
        }

        $items = $partRepo->getByCompanyId((int)$company['id'], false);
        return json_success([
            'participations' => $items,
        ], 'تم حذف سجل المشاركة بنجاح.');
    }
}

