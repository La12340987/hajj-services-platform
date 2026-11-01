<?php
declare(strict_types=1);

namespace HajjPlatform\Services;

use HajjPlatform\Repositories\CampaignRepository;
use HajjPlatform\Repositories\HousingRepository;
use HajjPlatform\Repositories\TransportationRepository;
use HajjPlatform\Repositories\MealRepository;
use HajjPlatform\Repositories\ServiceRepository;
use HajjPlatform\Lang\I18n;

class CampaignService extends BaseService
{
    private CampaignRepository $campaignRepo;
    private HousingRepository $housingRepo;
    private TransportationRepository $transportRepo;
    private MealRepository $mealRepo;
    private ServiceRepository $serviceRepo;
    private VerificationService $verificationService;

    public function __construct(
        ?CampaignRepository $campaignRepo = null,
        ?HousingRepository $housingRepo = null,
        ?TransportationRepository $transportRepo = null,
        ?MealRepository $mealRepo = null,
        ?ServiceRepository $serviceRepo = null,
        ?VerificationService $verificationService = null
    ) {
        $this->campaignRepo = $campaignRepo ?? new CampaignRepository();
        $this->housingRepo = $housingRepo ?? new HousingRepository();
        $this->transportRepo = $transportRepo ?? new TransportationRepository();
        $this->mealRepo = $mealRepo ?? new MealRepository();
        $this->serviceRepo = $serviceRepo ?? new ServiceRepository();
        $this->verificationService = $verificationService ?? new VerificationService();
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
            'sort_applied' => $sort
        ];
    }

    /**
     * Get single published campaign complete profile
     */
    public function getPublicDetails(int $id): ?array
    {
        $campaign = $this->campaignRepo->findPublishedById($id);
        if (!$campaign) {
            return null;
        }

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
        $hasRegistrationUrl = !empty($urlEval['value']) && filter_var($urlEval['value'], FILTER_VALIDATE_URL) && str_starts_with($urlEval['value'], 'https://');

        // Company licensing status: neutral unless verified
        $isCompanyLicenseVerified = ($campaign['license_status'] === 'verified');

        return [
            'id' => (int)$campaign['id'],
            'name' => $locale === 'ar' ? $campaign['campaign_name_ar'] : $campaign['campaign_name_en'],
            'name_ar' => $campaign['campaign_name_ar'],
            'name_en' => $campaign['campaign_name_en'],
            'slug' => $campaign['slug'],
            'featured_image_url' => $campaign['featured_image_url'] ?? null,
            'season_year' => (int)$campaign['season_year'],
            'company' => [
                'id' => (int)$campaign['company_id'],
                'name' => $locale === 'ar' ? $campaign['company_name_ar'] : $campaign['company_name_en'],
                'name_ar' => $campaign['company_name_ar'],
                'name_en' => $campaign['company_name_en'],
                'is_license_verified' => $isCompanyLicenseVerified,
                'license_number' => $isCompanyLicenseVerified ? $campaign['license_number'] : null,
                'establishment_year' => $campaign['establishment_year'] ?? null,
                'website' => $campaign['company_website'] ?? null,
                'city' => $campaign['headquarters_city'] ?? null
            ],
            'category' => [
                'id' => $campaign['category_id'] ? (int)$campaign['category_id'] : null,
                'name' => $locale === 'ar' ? ($campaign['category_name_ar'] ?? null) : ($campaign['category_name_en'] ?? null),
                'code' => $campaign['category_code'] ?? null
            ],
            'permit' => [
                'number' => $campaign['permit_number'],
                'is_verified' => ($campaign['permit_number_status'] === 'verified')
            ],
            'pricing' => [
                'amount' => $priceEval['value'] !== null ? (float)$priceEval['value'] : null,
                'currency' => $campaign['price_currency'] ?? 'SAR',
                'status' => $priceEval['status'],
                'is_verified' => $priceEval['is_verified'],
                'formatted' => $priceEval['value'] !== null ? number_format((float)$priceEval['value'], 2) : null
            ],
            'location' => [
                'city' => $campaign['city'],
                'region' => $campaign['region']
            ],
            'description' => $locale === 'ar' ? $campaign['description_ar'] : $campaign['description_en'],
            'verification' => [
                'summary_status' => $campaign['verification_summary'], // canonical DB enum
                'field_map' => $vMap
            ],
            'external_registration' => [
                'is_available' => $hasRegistrationUrl,
                'url' => $hasRegistrationUrl ? $urlEval['value'] : null,
                'status' => $urlEval['status']
            ],
            'official_contact' => [
                'phone' => $campaign['official_contact_phone'],
                'email' => $campaign['official_contact_email']
            ],
            'housing' => array_map(function($h) use ($locale) {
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
                    'notes' => $locale === 'ar' ? ($h['notes_ar'] ?? null) : ($h['notes_en'] ?? null)
                ];
            }, $housing),
            'transportation' => array_map(function($t) use ($locale) {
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
                    'included_in_price' => (bool)$t['included_in_price']
                ];
            }, $transport),
            'meals' => array_map(function($m) use ($locale) {
                return [
                    'id' => (int)$m['id'],
                    'type_name' => $locale === 'ar' ? $m['type_name_ar'] : $m['type_name_en'],
                    'category' => $m['meal_category'], // packaged, fresh_buffet, etc.
                    'name' => $locale === 'ar' ? $m['meal_name_ar'] : $m['meal_name_en'],
                    'serving_time' => $m['serving_time'] ?? null,
                    'days_available' => $m['days_available'] ?? null,
                    'dietary_notes' => $m['dietary_notes'] ?? null,
                    'included_in_price' => (bool)$m['included_in_price']
                ];
            }, $meals),
            'services' => array_map(function($s) use ($locale) {
                return [
                    'id' => (int)$s['id'],
                    'code' => $s['code'],
                    'name' => $locale === 'ar' ? $s['name_ar'] : $s['name_en'],
                    'category' => $s['category'],
                    'icon' => $s['icon'],
                    'is_included' => (bool)$s['is_included'],
                    'details' => $locale === 'ar' ? ($s['details_ar'] ?? null) : ($s['details_en'] ?? null)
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
     * Get available departure cities from verified transportation routes
     */
    public function getDepartureCities(): array
    {
        return $this->campaignRepo->getAvailableDepartureCities();
    }

    /**
     * Format campaign summary row into public DTO
     */
    private function formatPublicSummary(array $row, string $locale, ?array $vMap = null): array
    {
        $id = (int)$row['id'];
        $vMap = $vMap ?? $this->verificationService->getEntityVerificationMap('campaign', $id);
        $priceEval = $this->verificationService->evaluateField($row['price'], $vMap['price'] ?? null);

        $isCompanyLicenseVerified = (($row['license_status'] ?? '') === 'verified');

        return [
            'id' => $id,
            'name' => ($locale === 'ar' ? (!empty($row['campaign_name_ar']) ? $row['campaign_name_ar'] : ($row['campaign_name_en'] ?? '')) : (!empty($row['campaign_name_en']) ? $row['campaign_name_en'] : ($row['campaign_name_ar'] ?? ''))),
            'name_ar' => $row['campaign_name_ar'],
            'name_en' => $row['campaign_name_en'],
            'slug' => $row['slug'] ?? '',
            'company_name' => ($locale === 'ar' ? (!empty($row['company_name_ar']) ? $row['company_name_ar'] : ($row['company_name_en'] ?? '')) : (!empty($row['company_name_en']) ? $row['company_name_en'] : ($row['company_name_ar'] ?? ''))),
            'is_company_license_verified' => $isCompanyLicenseVerified,
            'category_name' => $locale === 'ar' ? ($row['category_name_ar'] ?? null) : ($row['category_name_en'] ?? null),
            'city' => $row['city'] ?? null,
            'region' => $row['region'] ?? null,
            'season_year' => (int)$row['season_year'],
            'price' => [
                'amount' => $priceEval['value'] !== null ? (float)$priceEval['value'] : null,
                'currency' => $row['price_currency'] ?? 'SAR',
                'status' => $priceEval['status'],
                'is_verified' => $priceEval['is_verified'],
                'formatted' => $priceEval['value'] !== null ? number_format((float)$priceEval['value'], 2) : null
            ],
            'permit_number_status' => $row['permit_number_status'] ?? 'unverified',
            'verification_summary' => $row['verification_summary'] ?? 'unverified',
            'featured_image_url' => $row['featured_image_url'] ?? null,
            'updated_at' => $row['updated_at'] ?? $row['created_at']
        ];
    }
}