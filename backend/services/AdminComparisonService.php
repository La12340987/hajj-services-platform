<?php
declare(strict_types=1);

namespace HajjPlatform\Services;

use HajjPlatform\Repositories\AdminComparisonRepository;

class AdminComparisonService extends BaseService
{
    private AdminComparisonRepository $repository;

    public function __construct(?AdminComparisonRepository $repository = null)
    {
        $this->repository = $repository ?? new AdminComparisonRepository();
    }

    /**
     * Get complete dataset for the Admin Campaign Comparison Management page.
     * Computes deterministic readiness evaluations and dimension completeness per campaign.
     *
     * @param array<string, mixed> $filters
     * @param int $page
     * @param int $perPage
     * @return array<string, mixed>
     */
    public function getComparisonManagementData(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $counts = $this->repository->getCounts();
        $categories = $this->repository->getCategories();
        $pagination = $this->repository->paginate($filters, $page, $perPage);

        $processedCampaigns = [];
        foreach ($pagination['items'] as $item) {
            $processedCampaigns[] = $this->evaluateCampaignReadiness($item);
        }

        return [
            'counts'     => $counts,
            'categories' => $categories,
            'campaigns'  => $processedCampaigns,
            'total'      => $pagination['total'],
            'page'       => $pagination['page'],
            'perPage'    => $pagination['perPage'],
            'totalPages' => $pagination['totalPages'],
            'filters'    => $filters,
        ];
    }

    /**
     * Deterministically evaluate 5 comparison dimensions and compute readiness classification.
     *
     * @param array<string, mixed> $item
     * @return array<string, mixed>
     */
    public function evaluateCampaignReadiness(array $item): array
    {
        // 5 Core Comparison Dimensions
        $dimensions = [
            'price' => [
                'is_available' => ($item['price'] !== null && (float)$item['price'] > 0),
                'value'        => $item['price'] !== null ? (float)$item['price'] : null,
                'currency'     => $item['price_currency'] ?? 'SAR',
                'status'       => $item['price_status'] ?? 'unverified',
            ],
            'housing' => [
                'is_available' => ((int)($item['housing_count'] ?? 0) > 0),
                'count'        => (int)($item['housing_count'] ?? 0),
            ],
            'transport' => [
                'is_available' => ((int)($item['transport_count'] ?? 0) > 0),
                'count'        => (int)($item['transport_count'] ?? 0),
            ],
            'meals' => [
                'is_available' => ((int)($item['meals_count'] ?? 0) > 0),
                'count'        => (int)($item['meals_count'] ?? 0),
            ],
            'services' => [
                'is_available' => ((int)($item['services_count'] ?? 0) > 0),
                'count'        => (int)($item['services_count'] ?? 0),
            ],
        ];

        // Completeness score: exactly 20% per available dimension (0% - 100%)
        $availableCount = 0;
        foreach ($dimensions as $dim) {
            if ($dim['is_available']) {
                $availableCount++;
            }
        }
        $completenessScore = (int)round(($availableCount / 5) * 100);

        // Readiness determination
        $isPublished = ($item['visibility_status'] === 'published');

        if (!$isPublished) {
            $readinessKey = 'not_eligible';
            $readinessLabelAr = 'غير مؤهلة (غير منشورة)';
            $readinessLabelEn = 'Not Eligible (Unpublished)';
            $readinessBadgeClass = 'status-draft';
        } elseif ($availableCount === 5) {
            $readinessKey = 'ready';
            $readinessLabelAr = 'جاهزة للمقارنة';
            $readinessLabelEn = 'Ready for Comparison';
            $readinessBadgeClass = 'status-published';
        } elseif ($availableCount >= 2) {
            $readinessKey = 'missing_data';
            $readinessLabelAr = 'بيانات ناقصة (' . $availableCount . '/5)';
            $readinessLabelEn = 'Missing Data (' . $availableCount . '/5)';
            $readinessBadgeClass = 'status-submitted';
        } else {
            $readinessKey = 'not_eligible';
            $readinessLabelAr = 'غير مؤهلة (بيانات غير كافية)';
            $readinessLabelEn = 'Not Eligible (Insufficient Data)';
            $readinessBadgeClass = 'status-archived';
        }

        $item['dimensions'] = $dimensions;
        $item['available_dimensions_count'] = $availableCount;
        $item['completeness_score'] = $completenessScore;
        $item['readiness_key'] = $readinessKey;
        $item['readiness_label_ar'] = $readinessLabelAr;
        $item['readiness_label_en'] = $readinessLabelEn;
        $item['readiness_badge_class'] = $readinessBadgeClass;

        return $item;
    }
}
