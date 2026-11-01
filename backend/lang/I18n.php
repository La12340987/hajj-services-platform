<?php
declare(strict_types=1);

namespace HajjPlatform\Lang;

use HajjPlatform\Core\Session;

class I18n
{
    private static string $locale = 'ar';
    private static array $translations = [];
    private static bool $initialized = false;

    public static function init(): void
    {
        if (self::$initialized) {
            return;
        }

        $config = require dirname(__DIR__) . '/config/app.php';
        $supported = $config['supported_locales'] ?? ['ar', 'en'];
        $default = $config['default_locale'] ?? 'ar';

        // 1. Check query parameter ?lang=
        $queryLang = $_GET['lang'] ?? null;
        if ($queryLang && in_array($queryLang, $supported, true)) {
            self::$locale = $queryLang;
            Session::set('locale', $queryLang);
            if (!headers_sent()) {
                setcookie('hajj_lang', $queryLang, [
                    'expires' => time() + 86400 * 365,
                    'path' => '/',
                    'samesite' => 'Lax'
                ]);
            }
        } elseif (Session::has('locale') && in_array(Session::get('locale'), $supported, true)) {
            // 2. Session
            self::$locale = (string)Session::get('locale');
        } elseif (isset($_COOKIE['hajj_lang']) && in_array($_COOKIE['hajj_lang'], $supported, true)) {
            // 3. Cookie
            self::$locale = $_COOKIE['hajj_lang'];
        } else {
            // 4. Default fallback
            self::$locale = $default;
        }

        self::loadTranslations();
        self::$initialized = true;
    }

    private static function loadTranslations(): void
    {
        $file = __DIR__ . '/' . self::$locale . '.php';
        if (file_exists($file)) {
            self::$translations = require $file;
        } else {
            self::$translations = [];
        }
    }

public static function setLocale(string $locale): void
    {
        $config = require dirname(__DIR__) . '/config/app.php';
        $supported = $config['supported_locales'] ?? ['ar', 'en'];
        if (in_array($locale, $supported, true)) {
            self::$locale = $locale;
            self::loadTranslations();
            self::$initialized = true;
        }
    }

    public static function reset(): void
    {
        self::$initialized = false;
        self::$translations = [];
    }

    public static function getLocale(): string
    {
        if (!self::$initialized) {
            self::init();
        }
        return self::$locale;
    }

    public static function isRtl(): bool
    {
        return self::getLocale() === 'ar';
    }

    public static function getDirection(): string
    {
        return self::isRtl() ? 'rtl' : 'ltr';
    }

    public static function trans(string $key, array $replace = []): string
    {
        if (!self::$initialized) {
            self::init();
        }

        if (isset(self::$translations[$key])) {
            $value = (string)self::$translations[$key];
            foreach ($replace as $placeholder => $val) {
                $value = str_replace(':' . $placeholder, (string)$val, $value);
            }
            return $value;
        }

        $segments = explode('.', $key);
        $current = self::$translations;

        foreach ($segments as $segment) {
            if (is_array($current) && isset($current[$segment])) {
                $current = $current[$segment];
            } else {
                return $key; // Return key if not found
            }
        }

        $value = (string)$current;

        foreach ($replace as $placeholder => $val) {
            $value = str_replace(':' . $placeholder, (string)$val, $value);
        }

        return $value;
    }

    /**
     * Retrieve supported locales from app configuration
     */
    public static function getSupportedLocales(): array
    {
        $config = require dirname(__DIR__) . '/config/app.php';
        return $config['supported_locales'] ?? ['ar', 'en'];
    }

    /**
     * Check if a locale code is valid and supported
     */
    public static function isValidLocale(string $locale): bool
    {
        return in_array($locale, self::getSupportedLocales(), true);
    }

    /**
     * Get version string (hash or timestamp) for locale translation file
     */
    public static function getVersion(string $locale): string
    {
        $file = __DIR__ . '/' . $locale . '.php';
        if (file_exists($file)) {
            return (string)filemtime($file);
        }
        return '1';
    }

    /**
     * Load and recursively flatten translations into dot-notation keys
     * e.g. ['welcome' => ['start_exploring' => 'ابدأ الاستكشاف']] -> 'welcome.start_exploring'
     */
    public static function getFlattenedTranslations(string $locale): array
    {
        $supported = self::getSupportedLocales();
        if (!in_array($locale, $supported, true)) {
            $config = require dirname(__DIR__) . '/config/app.php';
            $locale = $config['default_locale'] ?? 'ar';
        }

        $file = __DIR__ . '/' . $locale . '.php';
        if (!file_exists($file)) {
            return [];
        }

        $translations = require $file;
        if (!is_array($translations)) {
            return [];
        }

        return self::flattenArray($translations);
    }

    /**
     * Recursively flatten associative array with dot notation
     */
    private static function flattenArray(array $array, string $prefix = ''): array
    {
        $result = [];
        foreach ($array as $key => $value) {
            $fullKey = $prefix === '' ? (string)$key : "{$prefix}.{$key}";
            if (is_array($value)) {
                $result = array_merge($result, self::flattenArray($value, $fullKey));
            } else {
                $result[$fullKey] = (string)$value;
            }
        }
        return $result;
    }
}
