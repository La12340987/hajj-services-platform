<?php
declare(strict_types=1);

namespace HajjPlatform\Services;

use HajjPlatform\Repositories\VerificationRepository;

class VerificationService extends BaseService
{
    private VerificationRepository $verificationRepo;

    public function __construct(?VerificationRepository $verificationRepo = null)
    {
        $this->verificationRepo = $verificationRepo ?? new VerificationRepository();
    }

    /**
     * Compute trusted field representation:
     * - NULL or empty value -> 'unavailable' (غير متوفر / Not available)
     * - Value exists + verification record status is 'verified' -> 'verified' (موثق / Verified)
     * - Value exists + status not verified -> 'under_verification' (تحت التحقق / Under verification)
     */
    public function evaluateField(mixed $value, ?array $verificationRecord): array
    {
        if ($value === null || $value === '') {
            return [
                'status' => 'unavailable',
                'value' => null,
                'is_verified' => false,
                'source' => null
            ];
        }

        $recordStatus = $verificationRecord['status'] ?? 'unverified';
        $isVerified = ($recordStatus === 'verified');

        $source = null;
        if (!empty($verificationRecord['source_name']) || !empty($verificationRecord['source_organization'])) {
            $source = [
                'name' => $verificationRecord['source_name'] ?? '',
                'organization' => $verificationRecord['source_organization'] ?? '',
                'url' => $this->sanitizeUrl($verificationRecord['reference_url'] ?? $verificationRecord['canonical_url'] ?? null),
                'is_official' => (bool)($verificationRecord['is_official'] ?? false),
                'verified_at' => $verificationRecord['verified_at'] ?? null
            ];
        }

        return [
            'status' => $isVerified ? 'verified' : 'under_verification',
            'value' => $value,
            'is_verified' => $isVerified,
            'source' => $source
        ];
    }

    /**
     * Fetch all public field-level verification records for an entity and index by field_name
     */
    public function getEntityVerificationMap(string $entityType, int $entityId): array
    {
        $records = $this->verificationRepo->getForEntity($entityType, $entityId);
        $map = [];
        foreach ($records as $r) {
            $fieldName = $r['field_name'];
            $map[$fieldName] = [
                'status' => $r['status'],
                'verified_at' => $r['verified_at'],
                'source_name' => $r['source_name'],
                'source_organization' => $r['source_organization'],
                'reference_url' => $this->sanitizeUrl($r['reference_url'] ?? $r['source_canonical_url'] ?? null),
                'is_official' => (bool)$r['is_official']
            ];
        }
        return $map;
    }

    /**
     * Format source attribution string with mandatory organization/name
     */
    public function formatSourceAttribution(?array $source, string $locale = 'ar'): string
    {
        if (!$source || (empty($source['organization']) && empty($source['name']))) {
            return $locale === 'ar' ? 'غير متوفر' : 'Not available';
        }

        $who = !empty($source['organization']) ? $source['organization'] : $source['name'];
        if (!empty($source['is_official'])) {
            return $locale === 'ar' ? "المصدر الرسمي: {$who}" : "Official Source: {$who}";
        }
        return $locale === 'ar' ? "المصدر: {$who}" : "Source: {$who}";
    }

    private function sanitizeUrl(?string $url): ?string
    {
        if (!$url) return null;
        $url = trim($url);
        if (filter_var($url, FILTER_VALIDATE_URL) && (str_starts_with($url, 'https://') || str_starts_with($url, 'http://'))) {
            return $url;
        }
        return null;
    }
}