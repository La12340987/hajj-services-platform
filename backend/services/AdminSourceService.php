<?php
declare(strict_types=1);

namespace HajjPlatform\Services;

use HajjPlatform\Repositories\AdminSourceRepository;

class AdminSourceService extends BaseService
{
    /**
     * Supported Source Types strictly aligned with database ENUM schema.
     */
    public const ALLOWED_SOURCE_TYPES = [
        'ministry' => [
            'ar'    => 'جهة وزارية / حكومية',
            'en'    => 'Ministry / Government',
            'icon'  => 'building',
            'color' => 'emerald',
        ],
        'nusuk' => [
            'ar'    => 'منصة نسك الرسمية',
            'en'    => 'Official Nusuk Platform',
            'icon'  => 'shield-check',
            'color' => 'gold',
        ],
        'official_campaign_website' => [
            'ar'    => 'موقع الحملة الرسمي',
            'en'    => 'Official Campaign Website',
            'icon'  => 'globe',
            'color' => 'teal',
        ],
        'official_company_website' => [
            'ar'    => 'موقع الشركة الرسمي',
            'en'    => 'Official Company Website',
            'icon'  => 'globe',
            'color' => 'blue',
        ],
        'campaign_representative_submission' => [
            'ar'    => 'إيداع ممثل الحملة المعتمد',
            'en'    => 'Representative Submission',
            'icon'  => 'clipboard',
            'color' => 'purple',
        ],
        'admin_verified_document' => [
            'ar'    => 'وثيقة محققة إدارياً',
            'en'    => 'Admin Verified Document',
            'icon'  => 'file-text',
            'color' => 'amber',
        ],
        'other' => [
            'ar'    => 'مصدر آخر',
            'en'    => 'Other Source',
            'icon'  => 'database',
            'color' => 'slate',
        ],
    ];

    /**
     * Polymorphic Entity Type human-readable mappings.
     */
    public const ENTITY_TYPE_LABELS = [
        'campaign'                => ['ar' => 'حملة حج', 'en' => 'Hajj Campaign', 'icon' => 'campaigns'],
        'company'                 => ['ar' => 'شركة حج', 'en' => 'Hajj Company', 'icon' => 'briefcase'],
        'campaign_housing'        => ['ar' => 'سكن الحملة', 'en' => 'Campaign Accommodation', 'icon' => 'tent'],
        'campaign_transportation' => ['ar' => 'نقل وتفويج الحملة', 'en' => 'Campaign Transportation', 'icon' => 'bus'],
        'campaign_meal'           => ['ar' => 'إعاشة الحملة', 'en' => 'Campaign Meal', 'icon' => 'utensils'],
        'campaign_service'        => ['ar' => 'خدمة الحملة', 'en' => 'Campaign Service', 'icon' => 'sparkles'],
    ];

    private AdminSourceRepository $repository;

    public function __construct(?AdminSourceRepository $repository = null)
    {
        $this->repository = $repository ?? new AdminSourceRepository();
    }

    public function getRepository(): AdminSourceRepository
    {
        return $this->repository;
    }

    /**
     * Build the complete data package for the Admin Data Sources page.
     *
     * @param array<string, mixed> $filters
     * @param int $page
     * @param int $perPage
     * @param string $lang
     * @return array<string, mixed>
     */
    public function getSourceManagementData(array $filters, int $page, int $perPage, string $lang = 'ar'): array
    {
        $isRtl = ($lang === 'ar');
        $counts = $this->repository->getCounts();

        // 6 Real Schema-Derived KPI Cards
        $kpis = [
            [
                'id'       => 'total_sources',
                'label_ar' => 'إجمالي المصادر',
                'label_en' => 'Total Data Sources',
                'value'    => $counts['total_sources'],
                'icon'     => 'database',
                'color'    => 'emerald',
            ],
            [
                'id'       => 'official_sources',
                'label_ar' => 'المصادر الرسمية',
                'label_en' => 'Official Sources',
                'value'    => $counts['official_sources'],
                'icon'     => 'shield-check',
                'color'    => 'gold',
            ],
            [
                'id'       => 'non_official_sources',
                'label_ar' => 'المصادر غير الرسمية',
                'label_en' => 'Non-Official Sources',
                'value'    => $counts['non_official_sources'],
                'icon'     => 'info',
                'color'    => 'blue',
            ],
            [
                'id'       => 'linked_references',
                'label_ar' => 'المراجع المرتبطة',
                'label_en' => 'Linked References',
                'value'    => $counts['linked_references'],
                'icon'     => 'clipboard',
                'color'    => 'purple',
            ],
            [
                'id'       => 'sources_with_url',
                'label_ar' => 'مصادر برابط أساسي',
                'label_en' => 'With Canonical URL',
                'value'    => $counts['sources_with_url'],
                'icon'     => 'globe',
                'color'    => 'teal',
            ],
            [
                'id'       => 'sources_referenced',
                'label_ar' => 'مصادر مستخدمة بإسناد',
                'label_en' => 'Referenced by Entities',
                'value'    => $counts['sources_referenced'],
                'icon'     => 'activity',
                'color'    => 'amber',
            ],
        ];

        $paginated = $this->repository->getSources($filters, $page, $perPage);
        $rawItems = $paginated['items'];
        $formattedItems = [];

        foreach ($rawItems as $item) {
            $typeKey = $item['source_type'] ?? 'other';
            $typeMeta = self::ALLOWED_SOURCE_TYPES[$typeKey] ?? self::ALLOWED_SOURCE_TYPES['other'];
            $isOfficial = ((int)($item['is_official'] ?? 0) === 1);

            $formattedItems[] = array_merge($item, [
                'type_key'     => $typeKey,
                'type_label'   => $isRtl ? $typeMeta['ar'] : $typeMeta['en'],
                'type_icon'    => $typeMeta['icon'],
                'type_color'   => $typeMeta['color'],
                'is_official'  => $isOfficial,
                'official_lbl' => $isOfficial ? ($isRtl ? 'رسمي' : 'Official') : ($isRtl ? 'غير رسمي' : 'Non-official'),
                'official_cls' => $isOfficial ? 'status-official' : 'status-nonofficial',
                'display_url'  => $this->formatDisplayUrl($item['canonical_url'] ?? null),
            ]);
        }

        // Type distribution metrics for lightweight analytics
        $rawDistribution = $this->repository->getTypeDistribution();
        $typeDistribution = [];
        foreach ($rawDistribution as $d) {
            $tKey = $d['source_type'];
            $tMeta = self::ALLOWED_SOURCE_TYPES[$tKey] ?? self::ALLOWED_SOURCE_TYPES['other'];
            $typeDistribution[] = [
                'type'       => $tKey,
                'label'      => $isRtl ? $tMeta['ar'] : $tMeta['en'],
                'icon'       => $tMeta['icon'],
                'count'      => (int)$d['count'],
                'percentage' => $counts['total_sources'] > 0 ? round(((int)$d['count'] / $counts['total_sources']) * 100, 1) : 0,
            ];
        }

        return [
            'counts'            => $counts,
            'kpis'              => $kpis,
            'items'             => $formattedItems,
            'total'             => $paginated['total'],
            'totalPages'        => $paginated['totalPages'],
            'type_distribution' => $typeDistribution,
        ];
    }

    /**
     * Retrieve full details of a specific source including linked references and verification usage.
     *
     * @param int $id
     * @param string $lang
     * @return array<string, mixed>|null
     */
    public function getSourceDetails(int $id, string $lang = 'ar'): ?array
    {
        $isRtl = ($lang === 'ar');
        $source = $this->repository->findSourceById($id);
        if (!$source) {
            return null;
        }

        $typeKey = $source['source_type'] ?? 'other';
        $typeMeta = self::ALLOWED_SOURCE_TYPES[$typeKey] ?? self::ALLOWED_SOURCE_TYPES['other'];
        $isOfficial = ((int)($source['is_official'] ?? 0) === 1);

        $references = $this->repository->getSourceReferences($id, 100);
        $formattedRefs = [];
        foreach ($references as $ref) {
            $eType = $ref['entity_type'] ?? '';
            $eMeta = self::ENTITY_TYPE_LABELS[$eType] ?? ['ar' => $eType, 'en' => $eType, 'icon' => 'database'];

            $formattedRefs[] = array_merge($ref, [
                'entity_label' => $isRtl ? $eMeta['ar'] : $eMeta['en'],
                'entity_icon'  => $eMeta['icon'],
            ]);
        }

        $verificationUsage = $this->repository->getVerificationUsageSummary($id);

        return [
            'source'             => array_merge($source, [
                'type_key'     => $typeKey,
                'type_label'   => $isRtl ? $typeMeta['ar'] : $typeMeta['en'],
                'type_icon'    => $typeMeta['icon'],
                'type_color'   => $typeMeta['color'],
                'is_official'  => $isOfficial,
                'official_lbl' => $isOfficial ? ($isRtl ? 'رسمي' : 'Official') : ($isRtl ? 'غير رسمي' : 'Non-official'),
                'official_cls' => $isOfficial ? 'status-official' : 'status-nonofficial',
                'display_url'  => $this->formatDisplayUrl($source['canonical_url'] ?? null),
            ]),
            'references'         => $formattedRefs,
            'verification_usage' => $verificationUsage,
        ];
    }

    /**
     * Validate and save (create or update) a Data Source record.
     *
     * @param array<string, mixed> $postData
     * @param int|null $id
     * @param int|null $userId
     * @return array{success: bool, id?: int, errors?: array<string, string>}
     */
    public function saveSource(array $postData, ?int $id = null, ?int $userId = null): array
    {
        $errors = [];

        $name = trim((string)($postData['name'] ?? ''));
        $organization = trim((string)($postData['organization'] ?? ''));
        $sourceType = trim((string)($postData['source_type'] ?? ''));
        $rawUrl = trim((string)($postData['canonical_url'] ?? ''));
        $isOfficial = isset($postData['is_official']) && ($postData['is_official'] === '1' || $postData['is_official'] === 1 || $postData['is_official'] === true || $postData['is_official'] === 'on') ? 1 : 0;
        $notes = trim((string)($postData['notes'] ?? ''));

        // 1. Validate Name
        if ($name === '') {
            $errors['name'] = 'اسم المصدر مطلوب.';
        } elseif (mb_strlen($name) > 200) {
            $errors['name'] = 'يجب ألا يتجاوز اسم المصدر 200 حرف.';
        }

        // 2. Validate Organization
        if ($organization === '') {
            $errors['organization'] = 'اسم الجهة المسؤولة عن المصدر مطلوب.';
        } elseif (mb_strlen($organization) > 200) {
            $errors['organization'] = 'يجب ألا يتجاوز اسم الجهة 200 حرف.';
        }

        // 3. Validate Source Type
        if (!array_key_exists($sourceType, self::ALLOWED_SOURCE_TYPES)) {
            $errors['source_type'] = 'نوع المصدر غير صالح.';
        }

        // 4. Validate Canonical URL
        $cleanUrl = null;
        if ($rawUrl !== '') {
            $validatedUrl = $this->validateAndNormalizeUrl($rawUrl);
            if ($validatedUrl === null) {
                $errors['canonical_url'] = 'صيغة الرابط غير صحيحة. يرجى إدخال رابط يبدأ بـ https:// أو http://';
            } else {
                $cleanUrl = $validatedUrl;
            }
        }

        if (!empty($errors)) {
            return [
                'success' => false,
                'errors'  => $errors,
            ];
        }

        $data = [
            'name'          => $name,
            'source_type'   => $sourceType,
            'organization'  => $organization,
            'canonical_url' => $cleanUrl,
            'is_official'   => $isOfficial,
            'notes'         => $notes !== '' ? $notes : null,
        ];

        if ($id !== null && $id > 0) {
            $ok = $this->repository->updateSource($id, $data, $userId);
            if ($ok) {
                return ['success' => true, 'id' => $id];
            }
            return ['success' => false, 'errors' => ['general' => 'تعذر تحديث بيانات المصدر.']];
        }

        $newId = $this->repository->createSource($data, $userId);
        return ['success' => true, 'id' => $newId];
    }

    /**
     * Validate and normalize a URL safely.
     * Rejects javascript:, data:, newlines, control characters.
     *
     * @param string $url
     * @return string|null Normalized URL, or null if invalid/unsafe
     */
    public function validateAndNormalizeUrl(string $url): ?string
    {
        $url = trim($url);

        // Strip CRLF injection and control characters
        if (preg_match('/[\r\n\t\x00-\x1F\x7F]/', $url)) {
            return null;
        }

        // Must start with http:// or https://
        $lowered = strtolower($url);
        if (!str_starts_with($lowered, 'http://') && !str_starts_with($lowered, 'https://')) {
            return null;
        }

        // Disallow dangerous schemes
        if (str_starts_with($lowered, 'javascript:') || str_starts_with($lowered, 'data:') || str_starts_with($lowered, 'vbscript:')) {
            return null;
        }

        // Filter validate
        $filtered = filter_var($url, FILTER_VALIDATE_URL);
        if ($filtered === false) {
            return null;
        }

        return (string)$filtered;
    }

    /**
     * Format a long URL for clean, truncated display in table cells.
     *
     * @param string|null $url
     * @return string
     */
    private function formatDisplayUrl(?string $url): string
    {
        if (empty($url)) {
            return '';
        }

        $host = parse_url($url, PHP_URL_HOST);
        $path = parse_url($url, PHP_URL_PATH);

        if (!$host) {
            return mb_substr($url, 0, 40) . (mb_strlen($url) > 40 ? '...' : '');
        }

        $display = (string)$host;
        if (!empty($path) && $path !== '/') {
            $trimmedPath = mb_substr((string)$path, 0, 20);
            $display .= $trimmedPath . (mb_strlen((string)$path) > 20 ? '...' : '');
        }

        return $display;
    }
}
