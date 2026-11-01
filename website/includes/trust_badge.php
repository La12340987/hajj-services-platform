<?php
declare(strict_types=1);

require_once __DIR__ . '/icons.php';

/**
 * Render trust and verification badge with provenance attribution (SVG icon-based)
 */
function renderTrustBadge(string $status, ?array $source = null, bool $isSmall = false): string
{
    $sizeClass = $isSmall ? 'trust-badge-sm' : 'trust-badge-md';

    switch ($status) {
        case 'verified':
            $label = __('common.verified');
            $badgeClass = 'badge-verified';
            $iconSvg = icon('shield-check', 'badge-svg');
            break;
        case 'under_verification':
        case 'submitted':
        case 'partially_verified':
            $label = __('common.under_verification');
            $badgeClass = 'badge-under-verification';
            $iconSvg = icon('clock', 'badge-svg');
            break;
        case 'unverified':
            $label = __('trust.unverified');
            $badgeClass = 'badge-unavailable';
            $iconSvg = icon('minus', 'badge-svg');
            break;
        default:
            $label = __('common.not_available');
            $badgeClass = 'badge-unavailable';
            $iconSvg = icon('minus', 'badge-svg');
            break;
    }

    $sourceHtml = '';
    if (!empty($source)) {
        $who = !empty($source['organization']) ? $source['organization'] : ($source['name'] ?? '');
        $isOfficial = !empty($source['is_official']);
        $sourceLabel = $isOfficial ? __('common.official_source') : __('common.source');

        if (!empty($who)) {
            $url = !empty($source['url']) ? e($source['url']) : null;
            if ($url) {
                $extIcon = icon('external-link', 'source-svg');
                $sourceHtml = " <span class=\"source-chip\"><a href=\"{$url}\" target=\"_blank\" rel=\"noopener noreferrer\" class=\"source-link\">{$sourceLabel}: " . e($who) . " {$extIcon}</a></span>";
            } else {
                $sourceHtml = " <span class=\"source-chip\">{$sourceLabel}: " . e($who) . "</span>";
            }
        }
    }

    return "<span class=\"trust-badge {$badgeClass} {$sizeClass}\"><span class=\"badge-icon-box\">{$iconSvg}</span> {$label}</span>{$sourceHtml}";
}