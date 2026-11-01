<?php
declare(strict_types=1);

namespace HajjPlatform\Controllers;

use HajjPlatform\Core\Request;
use HajjPlatform\Core\Response;
use HajjPlatform\Lang\I18n;

class TranslationApiController
{
    /**
     * Handle GET /api/v1/translations
     * Query parameters:
     * - locale (string): 'ar' | 'en' (optional, defaults to current/configured locale)
     */
    public function index(Request $request): Response
    {
        $supported = I18n::getSupportedLocales();
        $requestedLocale = $request->getQuery('locale') ?? $request->getQuery('lang');

        if ($requestedLocale !== null && $requestedLocale !== '') {
            $normalized = strtolower(trim((string)$requestedLocale));
            if (!in_array($normalized, $supported, true)) {
                return json_error(
                    "Unsupported locale: '{$requestedLocale}'. Supported locales are: " . implode(', ', $supported),
                    400,
                    [
                        'supported_locales' => $supported,
                        'default_locale' => $supported[0] ?? 'ar',
                    ]
                );
            }
            $targetLocale = $normalized;
        } else {
            $targetLocale = I18n::getLocale();
        }

        $translations = I18n::getFlattenedTranslations($targetLocale);
        $version = I18n::getVersion($targetLocale);

        $data = [
            'locale' => $targetLocale,
            'direction' => $targetLocale === 'ar' ? 'rtl' : 'ltr',
            'version' => $version,
            'count' => count($translations),
            'translations' => $translations,
        ];

        return json_success(
            $data,
            'Translations retrieved successfully',
            200,
            [
                'locale' => $targetLocale,
                'version' => $version,
            ]
        );
    }
}

