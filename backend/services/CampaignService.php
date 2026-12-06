<?php
declare(strict_types=1);

namespace HajjPlatform\Services;

use HajjPlatform\Repositories\CampaignRepository;
use HajjPlatform\Repositories\HousingRepository;
use HajjPlatform\Repositories\TransportationRepository;
use HajjPlatform\Repositories\MealRepository;
use HajjPlatform\Repositories\ServiceRepository;
use HajjPlatform\Repositories\MediaRepository;
use HajjPlatform\Services\MediaService;
use HajjPlatform\Lang\I18n;

class CampaignService extends BaseService
{
    /**
     * Canonical supported departure cities vocabulary
     */
    public const CANONICAL_DEPARTURE_CITIES = [
        'جدة',
        'الرياض',
        'الدمام',
        'مكة المكرمة',
        'المدينة المنورة',
        'الخبر',
        'الطائف',
        'أبها',
        'تبوك',
        'القصيم',
        'الأحساء',
        'حائل',
        'جازان',
        'نجران',
    ];

    private CampaignRepository $campaignRepo;
    private HousingRepository $housingRepo;
    private TransportationRepository $transportRepo;
    private MealRepository $mealRepo;
    private ServiceRepository $serviceRepo;
    private VerificationService $verificationService;
    private MediaService $mediaService;
    private MediaRepository $mediaRepo;

    public function __construct(
        ?CampaignRepository $campaignRepo = null,
        ?HousingRepository $housingRepo = null,
        ?TransportationRepository $transportRepo = null,
        ?MealRepository $mealRepo = null,
        ?ServiceRepository $serviceRepo = null,
        ?VerificationService $verificationService = null,
        ?MediaService $mediaService = null
    ) {
        $this->campaignRepo = $campaignRepo ?? new CampaignRepository();
        $this->housingRepo = $housingRepo ?? new HousingRepository();
        $this->transportRepo = $transportRepo ?? new TransportationRepository();
        $this->mealRepo = $mealRepo ?? new MealRepository();
        $this->serviceRepo = $serviceRepo ?? new ServiceRepository();
        $this->verificationService = $verificationService ?? new VerificationService();
        $this->mediaService = $mediaService ?? new MediaService();
        $this->mediaRepo = $this->mediaService->getMediaRepository();
    }

    /**
     * Get paginated catalog for public directory & API
     */
    public function getPublicCatalog(array $filters = [], string $sort = 'updated', int $page = 1, int $perPage = 12): array
    {
        $result = $this->campaignRepo->findPublished($filters, $sort, $page, $perPage);
        $locale = I18n::getLocale();

        $formattedItems = [];
        foreach ($result['items'] as $item) {
            $formattedItems[] = $this->formatPublicSummary($item, $locale);
        }

        return [
            'campaigns' => $formattedItems,
            'pagination' => $result['pagination'],
            'filters_applied' => $filters,
            'sort_applied' => $sort,
            'available_seasons' => $this->campaignRepo->getAvailableSeasons(),
            'current_season' => $this->campaignRepo->getCurrentSeasonYear(),
        ];
    }

    /**
     * Get single published and verified campaign complete profile for public consumers
     */
    public function getPublicDetails(int $id): ?array
    {
        $campaign = $this->campaignRepo->findPublishedById($id);
        if (!$campaign) {
            return null;
        }

        return $this->formatCompleteProfile($campaign);
    }

    /**
     * Get single campaign profile for a specific viewer (Admin, owning Representative, or Public)
     */
    public function getDetailsForViewer(int $id, ?array $user = null): ?array
    {
        // 1. If public & verified, accessible to anyone
        $published = $this->campaignRepo->findPublishedById($id);
        if ($published) {
            return $this->formatCompleteProfile($published);
        }

        // 2. Authenticated role-based access
        if ($user) {
            $role = (string)($user['role_code'] ?? $user['account_type'] ?? '');
            $userId = (int)($user['id'] ?? 0);

            // General Admin sees all campaigns
            if ($role === 'admin') {
                $raw = $this->campaignRepo->findByIdRaw($id);
                if ($raw) {
                    return $this->formatCompleteProfile($raw);
                }
            }

            // Representative sees only their own campaign
            if ($role === 'campaign_representative' && $userId > 0) {
                $raw = $this->campaignRepo->findByIdRaw($id);
                if ($raw && (int)($raw['representative_id'] ?? 0) === $userId) {
                    return $this->formatCompleteProfile($raw);
                }
            }
        }

        return null;
    }

    /**
     * Format full campaign profile with logistics and verification data
     */
    public function formatCompleteProfile(array $campaign): array
    {
        $id = (int)$campaign['id'];
        $locale = I18n::getLocale();
        $vMap = $this->verificationService->getEntityVerificationMap('campaign', $id);

        // Sub-logistics
        $housing = $this->housingRepo->getByCampaignId($id);
        $transport = $this->transportRepo->getByCampaignId($id);
        $meals = $this->mealRepo->getByCampaignId($id);
        $services = $this->serviceRepo->getByCampaignId($id);

        $summary = $this->formatPublicSummary($campaign, $locale, $vMap);

        // Price evaluation with trust
        $priceEval = $this->verificationService->evaluateField($campaign['price'], $vMap['price'] ?? null);

        // External registration URL validation
        $rawUrl = $campaign['official_external_registration_url'] ?? null;
        $urlEval = $this->verificationService->evaluateField($rawUrl, $vMap['official_external_registration_url'] ?? null);
        $isHistorical = (bool)($campaign['is_historical'] ?? (((int)$campaign['season_year']) < $this->campaignRepo->getCurrentSeasonYear()));
        $hasValidRegistrationUrl = !empty($urlEval['value']) && filter_var($urlEval['value'], FILTER_VALIDATE_URL) && str_starts_with($urlEval['value'], 'https://');
        // Public safety rule: historical campaigns NEVER expose active registration booking CTAs
        $hasRegistrationUrl = !$isHistorical && $hasValidRegistrationUrl;

        // Company licensing status: neutral unless verified AND not expired
        $licenseExpiryTs = !empty($campaign['license_expiry_date']) ? strtotime((string)$campaign['license_expiry_date']) : false;
        $isLicenseExpired = (($campaign['license_status'] ?? '') === 'expired') || ($licenseExpiryTs !== false && $licenseExpiryTs < strtotime('today'));
        $isCompanyLicenseVerified = (($campaign['license_status'] ?? '') === 'verified') && !$isLicenseExpired;

        // Permit expiration / past-season awareness
        $permitExpiryTs = !empty($campaign['permit_expiry_date']) ? strtotime((string)$campaign['permit_expiry_date']) : false;
        $isPermitExpired = $isHistorical || ($permitExpiryTs !== false && $permitExpiryTs < strtotime('today'));

        // Media resolution
        $coverMedia = $this->mediaRepo->getPrimaryForEntity('campaign', $id, 'cover');
        $coverFormatted = $coverMedia ? $this->mediaService->formatMediaForDisplay($coverMedia) : null;
        if (!$coverFormatted && !empty($campaign['featured_image_url'])) {
            $featUrl = str_starts_with($campaign['featured_image_url'], 'http') ? $campaign['featured_image_url'] : asset_url($campaign['featured_image_url']);
            $coverFormatted = [
                'id'            => 0,
                'media_id'      => 0,
                'url'           => $featUrl,
                'original_url'  => $featUrl,
                'thumbnail_url' => $featUrl,
                'card_url'      => $featUrl,
                'detail_url'    => $featUrl,
                'alt_ar'        => $campaign['campaign_name_ar'] ?? null,
                'alt_en'        => $campaign['campaign_name_en'] ?? null,
                'caption_ar'    => null,
                'caption_en'    => null,
                'is_primary'    => true,
                'role'          => 'cover',
            ];
        }

        $galleryRaw = $this->mediaRepo->getEntityMedia('campaign', $id, 'gallery');
        $galleryFormatted = array_map(fn($item) => $this->mediaService->formatMediaForDisplay($item), $galleryRaw);

        $publicParticipations = $campaign['company_participations'] ?? [];

        return [
            'id' => (int)$campaign['id'],
            'name' => $locale === 'ar' ? $campaign['campaign_name_ar'] : $campaign['campaign_name_en'],
            'name_ar' => $campaign['campaign_name_ar'],
            'name_en' => $campaign['campaign_name_en'],
            'slug' => $campaign['slug'],
            'featured_image_url' => $coverFormatted['url'] ?? $campaign['featured_image_url'] ?? null,
            'cover_image' => $coverFormatted,
            'gallery' => $galleryFormatted,
            'season_year' => (int)$campaign['season_year'],
            'is_historical' => $isHistorical,
            'season_badge' => $isHistorical
                ? I18n::trans('historical.previous_season_badge')
                : I18n::trans('historical.season_current'),
            'historical_notice' => $isHistorical
                ? I18n::trans('historical.campaign_notice')
                : null,
            'establishment_date' => $campaign['campaign_establishment_date'] ?? $campaign['establishment_date'] ?? null,
            'history' => $locale === 'ar' ? ($campaign['campaign_history_ar'] ?? $campaign['history_ar'] ?? null) : ($campaign['campaign_history_en'] ?? $campaign['history_en'] ?? null),
            'history_ar' => $campaign['campaign_history_ar'] ?? $campaign['history_ar'] ?? null,
            'history_en' => $campaign['campaign_history_en'] ?? $campaign['history_en'] ?? null,
            'company' => [
                'id' => (int)$campaign['company_id'],
                'name' => $locale === 'ar' ? $campaign['company_name_ar'] : $campaign['company_name_en'],
                'name_ar' => $campaign['company_name_ar'],
                'name_en' => $campaign['company_name_en'],
                'description' => $locale === 'ar' ? ($campaign['company_description_ar'] ?? null) : ($campaign['company_description_en'] ?? null),
                'description_ar' => $campaign['company_description_ar'] ?? null,
                'description_en' => $campaign['company_description_en'] ?? null,
                'history' => $locale === 'ar' ? ($campaign['company_history_ar'] ?? null) : ($campaign['company_history_en'] ?? null),
                'history_ar' => $campaign['company_history_ar'] ?? null,
                'history_en' => $campaign['company_history_en'] ?? null,
                'establishment_year' => $campaign['establishment_year'] ?? null,
                'establishment_date' => $campaign['company_establishment_date'] ?? null,
                'commercial_registration_number' => $campaign['commercial_registration_number'] ?? null,
                'license_number' => $campaign['license_number'] ?? null,
                'is_license_verified' => $isCompanyLicenseVerified,
                'is_license_expired' => $isLicenseExpired,
                'license_status' => $isLicenseExpired ? 'expired' : ($campaign['license_status'] ?? 'unverified'),
                'license_issuing_authority' => $campaign['license_issuing_authority'] ?? null,
                'license_issue_date' => $campaign['license_issue_date'] ?? null,
                'license_expiry_date' => $campaign['license_expiry_date'] ?? null,
                'website' => $campaign['company_website'] ?? null,
                'official_website_url' => $campaign['company_website'] ?? null,
                'app_store_android_url' => $campaign['company_app_android'] ?? null,
                'app_store_ios_url' => $campaign['company_app_ios'] ?? null,
                'official_email' => $campaign['company_email'] ?? null,
                'official_phone' => $campaign['company_phone'] ?? null,
                'secondary_phone' => $campaign['company_secondary_phone'] ?? null,
                'city' => $campaign['headquarters_city'] ?? null,
                'headquarters_city' => $campaign['headquarters_city'] ?? null,
                'participations' => $publicParticipations,
                'season_participations' => $publicParticipations,
                'documented_seasons' => $campaign['company_documented_seasons'] ?? [],
                'documented_seasons_count' => $campaign['company_documented_seasons_count'] ?? 0,
            ],
            'category' => [
                'id' => $campaign['category_id'] ? (int)$campaign['category_id'] : null,
                'name' => $locale === 'ar' ? (!empty($campaign['category_name_ar']) ? $campaign['category_name_ar'] : ($campaign['category_name_en'] ?? null)) : (!empty($campaign['category_name_en']) ? $campaign['category_name_en'] : ($campaign['category_name_ar'] ?? null)),
                'name_ar' => $campaign['category_name_ar'] ?? null,
                'name_en' => $campaign['category_name_en'] ?? null,
                'code' => $campaign['category_code'] ?? null
            ],
            'permit' => [
                'number' => $campaign['permit_number'],
                'is_verified' => ($campaign['permit_number_status'] === 'verified'),
                'is_historical' => $isHistorical,
                'is_expired' => $isPermitExpired,
                'status' => $campaign['permit_number_status'] ?? 'unverified',
                'issuing_authority' => $campaign['permit_issuing_authority'] ?? null,
                'issue_date' => $campaign['permit_issue_date'] ?? null,
                'expiry_date' => $campaign['permit_expiry_date'] ?? null,
            ],
            'official_links' => [
                'campaign_website' => !$isHistorical ? ($campaign['official_external_registration_url'] ?? null) : null,
                'company_website' => $campaign['company_website'] ?? null,
                'app_store_android_url' => $campaign['campaign_app_android'] ?? $campaign['app_store_android_url'] ?? null,
                'app_store_ios_url' => $campaign['campaign_app_ios'] ?? $campaign['app_store_ios_url'] ?? null,
            ],
            'pricing' => [
                'amount' => $priceEval['value'] !== null ? (float)$priceEval['value'] : null,
                'currency' => $campaign['price_currency'] ?? 'SAR',
                'status' => $priceEval['status'],
                'is_verified' => $priceEval['is_verified'],
                'is_historical' => $isHistorical,
                'formatted' => $priceEval['value'] !== null ? number_format((float)$priceEval['value'], 2) : null
            ],
            'location' => [
                'city' => $campaign['city'] ?? $campaign['departure_city'] ?? $campaign['headquarters_city'] ?? null,
                'region' => $campaign['region'] ?? null,
                'departure_city' => $campaign['departure_city'] ?? null,
            ],
            'departure_city' => $campaign['departure_city'] ?? null,
            'description' => $locale === 'ar' ? $campaign['description_ar'] : $campaign['description_en'],
            'verification' => [
                'summary_status' => $campaign['verification_summary'], // canonical DB enum
                'field_map' => $vMap
            ],
            'external_registration' => [
                'is_available' => $hasRegistrationUrl,
                'url' => $hasRegistrationUrl ? $urlEval['value'] : null,
                'status' => $isHistorical ? 'historical_closed' : $urlEval['status'],
                'is_historical_disabled' => $isHistorical,
            ],
            'official_contact' => [
                'phone' => $campaign['official_contact_phone'],
                'email' => $campaign['official_contact_email']
            ],
            'housing' => array_map(function($h) use ($locale) {
                $hMedia = $this->mediaRepo->getEntityMedia('campaign_housing', (int)$h['id'], 'housing');
                return [
                    'id' => (int)$h['id'],
                    'location_code' => $h['location_code'],
                    'location_name' => $locale === 'ar' ? $h['location_name_ar'] : $h['location_name_en'],
                    'accommodation_name' => $h['accommodation_name'],
                    'type' => $h['accommodation_type'],
                    'room_type' => $h['room_type'] ?? null,
                    'room_capacity' => $h['room_capacity'] ?? null,
                    'bathroom_type' => $h['bathroom_type'] ?? null,
                    'air_conditioning' => $h['air_conditioning'] ?? null,
                    'distance' => $h['distance_from_relevant_site'] ?? null,
                    'accessibility' => $h['accessibility_features'] ?? null,
                    'notes' => $locale === 'ar' ? ($h['notes_ar'] ?? null) : ($h['notes_en'] ?? null),
                    'images' => array_map(fn($item) => $this->mediaService->formatMediaForDisplay($item), $hMedia),
                ];
            }, $housing),
            'transportation' => array_map(function($t) use ($locale) {
                $tMedia = $this->mediaRepo->getEntityMedia('campaign_transportation', (int)$t['id'], 'transportation');
                return [
                    'id' => (int)$t['id'],
                    'mode_code' => $t['mode_code'],
                    'mode_name' => $locale === 'ar' ? $t['mode_name_ar'] : $t['mode_name_en'],
                    'route_type' => $t['route_type'],
                    'origin' => $t['origin'],
                    'destination' => $t['destination'],
                    'provider' => $t['provider_name'] ?? null,
                    'vehicle_type' => $t['vehicle_type'] ?? null,
                    'schedule' => $t['schedule_text'] ?? null,
                    'included_in_price' => (bool)$t['included_in_price'],
                    'images' => array_map(fn($item) => $this->mediaService->formatMediaForDisplay($item), $tMedia),
                ];
            }, $transport),
            'meals' => array_map(function($m) use ($locale) {
                $mMedia = $this->mediaRepo->getEntityMedia('campaign_meal', (int)$m['id'], 'meal');
                return [
                    'id' => (int)$m['id'],
                    'type_name' => $locale === 'ar' ? $m['type_name_ar'] : $m['type_name_en'],
                    'category' => $m['meal_category'], // packaged, fresh_buffet, etc.
                    'name' => $locale === 'ar' ? $m['meal_name_ar'] : $m['meal_name_en'],
                    'serving_time' => $m['serving_time'] ?? null,
                    'days_available' => $m['days_available'] ?? null,
                    'dietary_notes' => $m['dietary_notes'] ?? null,
                    'included_in_price' => (bool)$m['included_in_price'],
                    'images' => array_map(fn($item) => $this->mediaService->formatMediaForDisplay($item), $mMedia),
                ];
            }, $meals),
            'services' => array_map(function($s) use ($locale) {
                $sMedia = $this->mediaRepo->getEntityMedia('campaign_service', (int)$s['id'], 'service');
                return [
                    'id' => (int)$s['id'],
                    'code' => $s['code'],
                    'name' => $locale === 'ar' ? $s['name_ar'] : $s['name_en'],
                    'category' => $s['category'],
                    'icon' => $s['icon'],
                    'is_included' => (bool)$s['is_included'],
                    'additional_cost' => isset($s['additional_cost']) && $s['additional_cost'] !== null ? (float)$s['additional_cost'] : null,
                    'details' => $locale === 'ar' ? ($s['details_ar'] ?? null) : ($s['details_en'] ?? null),
                    'images' => array_map(fn($item) => $this->mediaService->formatMediaForDisplay($item), $sMedia),
                ];
            }, $services),
            'last_updated' => $campaign['updated_at']
        ];
    }

    /**
     * Featured campaigns for home page
     */
    public function getFeaturedCampaigns(int $limit = 3): array
    {
        $raw = $this->campaignRepo->findFeatured($limit);
        $locale = I18n::getLocale();
        $formatted = [];
        foreach ($raw as $c) {
            $formatted[] = $this->formatPublicSummary($c, $locale);
        }
        return $formatted;
    }

    /**
     * Get canonical departure cities combining standard vocabulary and verified routes
     */
    public function getDepartureCities(): array
    {
        $dbCities = $this->campaignRepo->getAvailableDepartureCities();
        $merged = array_merge(self::CANONICAL_DEPARTURE_CITIES, $dbCities);
        $clean = array_map('trim', $merged);
        return array_values(array_unique(array_filter($clean)));
    }

    /**
     * Format campaign summary row into public DTO
     */
    /**
     * Format a raw campaign database row into a canonical public card/summary DTO
     */
    public function formatPublicSummary(array $row, string $locale, ?array $vMap = null): array
    {
        $id = (int)$row['id'];
        $vMap = $vMap ?? $this->verificationService->getEntityVerificationMap('campaign', $id);
        $priceEval = $this->verificationService->evaluateField($row['price'], $vMap['price'] ?? null);

        $isCompanyLicenseVerified = (($row['license_status'] ?? '') === 'verified');

        $coverMedia = $this->mediaRepo->getPrimaryForEntity('campaign', $id, 'cover');
        $coverFormatted = $coverMedia ? $this->mediaService->formatMediaForDisplay($coverMedia) : null;
        $featuredUrl = $coverFormatted['url'] ?? (!empty($row['featured_image_url']) ? (str_starts_with($row['featured_image_url'], 'http') ? $row['featured_image_url'] : asset_url($row['featured_image_url'])) : null);
        if (!$coverFormatted && $featuredUrl) {
            $coverFormatted = [
                'id'            => 0,
                'media_id'      => 0,
                'url'           => $featuredUrl,
                'original_url'  => $featuredUrl,
                'thumbnail_url' => $featuredUrl,
                'card_url'      => $featuredUrl,
                'detail_url'    => $featuredUrl,
                'alt_ar'        => $row['campaign_name_ar'] ?? null,
                'alt_en'        => $row['campaign_name_en'] ?? null,
                'caption_ar'    => null,
                'caption_en'    => null,
                'is_primary'    => true,
                'role'          => 'cover',
            ];
        }

        return [
            'id' => $id,
            'name' => ($locale === 'ar' ? (!empty($row['campaign_name_ar']) ? $row['campaign_name_ar'] : ($row['campaign_name_en'] ?? '')) : (!empty($row['campaign_name_en']) ? $row['campaign_name_en'] : ($row['campaign_name_ar'] ?? ''))),
            'name_ar' => $row['campaign_name_ar'],
            'name_en' => $row['campaign_name_en'],
            'slug' => $row['slug'] ?? '',
            'company_name' => ($locale === 'ar' ? (!empty($row['company_name_ar']) ? $row['company_name_ar'] : ($row['company_name_en'] ?? '')) : (!empty($row['company_name_en']) ? $row['company_name_en'] : ($row['company_name_ar'] ?? ''))),
            'is_company_license_verified' => $isCompanyLicenseVerified,
            'category_name' => $locale === 'ar'
                ? (!empty($row['category_name_ar']) ? $row['category_name_ar'] : ($row['category_name_en'] ?? null))
                : (!empty($row['category_name_en']) ? $row['category_name_en'] : ($row['category_name_ar'] ?? null)),
            'category_id' => !empty($row['category_id']) ? (int)$row['category_id'] : null,
            'category_name_ar' => $row['category_name_ar'] ?? null,
            'category_name_en' => $row['category_name_en'] ?? null,
            'category' => !empty($row['category_id']) ? [
                'id' => (int)$row['category_id'],
                'name' => $locale === 'ar'
                    ? (!empty($row['category_name_ar']) ? $row['category_name_ar'] : ($row['category_name_en'] ?? null))
                    : (!empty($row['category_name_en']) ? $row['category_name_en'] : ($row['category_name_ar'] ?? null)),
                'name_ar' => $row['category_name_ar'] ?? null,
                'name_en' => $row['category_name_en'] ?? null,
                'code' => $row['category_code'] ?? null,
            ] : null,
            'city' => $row['city'] ?? $row['departure_city'] ?? null,
            'region' => $row['region'] ?? null,
            'departure_city' => $row['departure_city'] ?? null,
            'season_year' => (int)$row['season_year'],
            'is_historical' => ((int)$row['season_year'] < $this->campaignRepo->getCurrentSeasonYear()),
            'season_badge' => ((int)$row['season_year'] < $this->campaignRepo->getCurrentSeasonYear())
                ? I18n::trans('historical.previous_season_badge')
                : I18n::trans('historical.season_current'),
            'historical_notice' => ((int)$row['season_year'] < $this->campaignRepo->getCurrentSeasonYear())
                ? I18n::trans('historical.campaign_notice')
                : null,
            'price' => [
                'amount' => $priceEval['value'] !== null ? (float)$priceEval['value'] : null,
                'currency' => $row['price_currency'] ?? 'SAR',
                'status' => $priceEval['status'],
                'is_verified' => $priceEval['is_verified'],
                'is_historical' => ((int)$row['season_year'] < $this->campaignRepo->getCurrentSeasonYear()),
                'formatted' => $priceEval['value'] !== null ? number_format((float)$priceEval['value'], 2) : null
            ],
            'permit_number' => $row['permit_number'] ?? null,
            'permit_number_status' => $row['permit_number_status'] ?? 'unverified',
            'verification_summary' => $row['verification_summary'] ?? 'unverified',
            'cover_image' => $coverFormatted,
            'featured_image_url' => $featuredUrl,
            'app_store_android_url' => $row['campaign_app_android'] ?? $row['app_store_android_url'] ?? null,
            'app_store_ios_url' => $row['campaign_app_ios'] ?? $row['app_store_ios_url'] ?? null,
            'updated_at' => $row['updated_at'] ?? $row['created_at'] ?? null
        ];
    }
}