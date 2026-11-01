<?php
declare(strict_types=1);

require_once __DIR__ . '/icons.php';

/**
 * Render premium empty state panel with SVG illustration and context-specific CTAs (Rule #6)
 *
 * @param string $variant 'no_campaigns' | 'no_housing' | 'no_transport' | 'no_meals' | 'no_compare' | 'no_search_results' | 'generic'
 */
function renderEmptyState(
    string $title,
    string $desc,
    ?string $ctaText = null,
    ?string $ctaUrl = null,
    string $variant = 'no_campaigns',
    ?string $secondaryText = null,
    ?string $secondaryUrl = null
): string {
    // Map variant to vector illustration
    $illustrations = [
        'no_campaigns' => '<svg class="empty-state-svg" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="12" y="16" width="40" height="40" rx="8"/><path d="M22 28h20"/><path d="M22 36h14"/><path d="M32 8v8"/><circle cx="44" cy="44" r="8"/><path d="M50 50l6 6"/></svg>',
        'no_housing' => '<svg class="empty-state-svg" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="14" y="10" width="36" height="46" rx="6"/><path d="M26 56v-10h12v10"/><path d="M22 20h4"/><path d="M38 20h4"/><path d="M22 28h4"/><path d="M38 28h4"/><path d="M22 36h4"/><path d="M38 36h4"/></svg>',
        'no_transport' => '<svg class="empty-state-svg" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="10" y="12" width="44" height="34" rx="8"/><path d="M10 26h44"/><circle cx="20" cy="46" r="4"/><circle cx="44" cy="46" r="4"/><path d="M14 46v6"/><path d="M50 46v6"/><path d="M24 18h16"/></svg>',
        'no_meals' => '<svg class="empty-state-svg" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 40h40"/><path d="M16 40c0-12 7-18 16-18s16 6 16 18"/><circle cx="32" cy="18" r="3"/><path d="M10 48h44v4H10z"/></svg>',
        'no_compare' => '<svg class="empty-state-svg" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M32 8v48"/><path d="M16 18l16-8 16 8"/><path d="M10 32l6-14 6 14a6 6 0 0 1-12 0z"/><path d="M42 32l6-14 6 14a6 6 0 0 1-12 0z"/><path d="M14 56h36"/></svg>',
        'no_search_results' => '<svg class="empty-state-svg" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="28" cy="28" r="16"/><line x1="52" y1="52" x2="39.5" y2="39.5"/><line x1="22" y1="22" x2="34" y2="34"/><line x1="34" y1="22" x2="22" y2="34"/></svg>'
    ];

    $svg = $illustrations[$variant] ?? $illustrations['no_campaigns'];

    $html = '<div class="empty-state-card" role="region" aria-label="No data available">';
    $html .= '<div class="empty-state-icon-box">' . $svg . '</div>';
    $html .= '<h3 class="empty-state-title">' . e($title) . '</h3>';
    $html .= '<p class="empty-state-desc">' . e($desc) . '</p>';

    if ($ctaText || $secondaryText) {
        $html .= '<div class="empty-state-actions">';
        if ($ctaText && $ctaUrl) {
            $html .= '<a href="' . e($ctaUrl) . '" class="btn btn-primary">' . e($ctaText) . '</a>';
        }
        if ($secondaryText && $secondaryUrl) {
            $html .= '<a href="' . e($secondaryUrl) . '" class="btn btn-outline">' . e($secondaryText) . '</a>';
        }
        $html .= '</div>';
    }

    $html .= '</div>';
    return $html;
}