<?php
declare(strict_types=1);

namespace HajjPlatform\Controllers;

use HajjPlatform\Core\Request;
use HajjPlatform\Core\Response;
use HajjPlatform\Lang\I18n;

class MetaController
{
    public function config(Request $request): Response
    {
        $config = require dirname(__DIR__) . '/config/app.php';

        $locale = I18n::getLocale();

        $currentSeason = function_exists('get_current_hajj_season')
            ? get_current_hajj_season()
            : ($config['current_season'] ?? 2027);

        $currentSeasonHijri = function_exists('get_current_hajj_season_hijri')
            ? get_current_hajj_season_hijri()
            : '1448هـ';

        $seasonBadge = function_exists('get_current_hajj_season_badge')
            ? get_current_hajj_season_badge($locale)
            : ($locale === 'ar' ? "موسم حج {$currentSeasonHijri} - {$currentSeason}م" : "Hajj Season {$currentSeasonHijri} - {$currentSeason}G");

        $platformName = function_exists('get_platform_name')
            ? get_platform_name($locale)
            : $config['name'];

        $platformDescriptor = function_exists('get_platform_descriptor')
            ? get_platform_descriptor($locale)
            : '';

        $platformLogo = function_exists('get_platform_logo_url') ? get_platform_logo_url() : null;
        $platformIcon = function_exists('get_platform_icon_url') ? get_platform_icon_url() : null;
        $platformFavicon = function_exists('get_platform_favicon_url') ? get_platform_favicon_url() : null;

        // Append filemtime version parameter so replacements invalidate stale caches reliably
        $versionedAsset = static function (?string $path): ?string {
            if ($path === null || trim($path) === '') {
                return null;
            }
            $trimmed = trim($path);
            if (!str_starts_with($trimmed, 'http://') && !str_starts_with($trimmed, 'https://')) {
                $cleanRel = ltrim($trimmed, '/');
                $webRel = str_starts_with($cleanRel, 'website/') ? substr($cleanRel, 8) : $cleanRel;
                $diskPath = function_exists('web_root_path')
                    ? web_root_path($webRel)
                    : (dirname(__DIR__, 2) . '/' . $cleanRel);
                if (!is_file($diskPath)) {
                    $diskPath = dirname(__DIR__, 2) . '/' . $cleanRel;
                }
                $resolvedUrl = function_exists('asset_url') ? asset_url($webRel) : $trimmed;
                if (is_file($diskPath)) {
                    $sep = str_contains($resolvedUrl, '?') ? '&' : '?';
                    return $resolvedUrl . $sep . 'v=' . filemtime($diskPath);
                }
                return $resolvedUrl;
            }
            return $trimmed;
        };

        $data = [
            'app_name' => $platformName,
            'descriptor' => $platformDescriptor,
            'current_season' => $currentSeason,
            'current_season_hijri' => $currentSeasonHijri,
            'season_badge' => $seasonBadge,
            'default_locale' => $config['default_locale'],
            'supported_locales' => $config['supported_locales'],
            'base_url' => $config['url'],
            'api_version' => 'v1',
            'branding' => [
                'logo_url'    => $versionedAsset($platformLogo),
                'icon_url'    => $versionedAsset($platformIcon),
                'favicon_url' => $versionedAsset($platformFavicon),
                'name'        => $platformName,
            ],
            'features' => [
                'campaign_submission_enabled' => function_exists('is_campaign_submission_enabled') ? is_campaign_submission_enabled() : true,
                'favorites_enabled' => function_exists('is_favorites_enabled') ? is_favorites_enabled() : true,
                'reviews_enabled' => function_exists('is_reviews_enabled') ? is_reviews_enabled() : false,
                'maintenance_mode' => function_exists('is_maintenance_mode_enabled') ? is_maintenance_mode_enabled() : false,
            ]
        ];

        return json_success($data, 'Platform configuration retrieved successfully');
    }
}
