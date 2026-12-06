<?php
declare(strict_types=1);

/**
 * Hajjk Platform — Canonical Mobile App Release Metadata Configuration
 *
 * Single source of truth for Android APK availability and release metadata
 * without requiring any database table.
 *
 * Deployment workflow:
 *   1. Upload the signed release APK to:
 *        HOSTINGER_ROOT/public_html/downloads/Hajjk.apk
 *      (or locally: website/downloads/Hajjk.apk)
 *   2. Once uploaded, availability and actual file size are detected automatically
 *      from disk via web_root_path('downloads/Hajjk.apk').
 *   3. Update `version` and `min_android` below ONLY when publishing a verified
 *      signed release APK (leave null while no built APK is deployed so unbuilt
 *      or outdated metadata is never displayed).
 */

$apkRelPath = 'downloads/Hajjk.apk';
$apkDiskPath = function_exists('web_root_path')
    ? web_root_path($apkRelPath)
    : (dirname(__DIR__, 2) . '/website/' . $apkRelPath);

$apkExists = is_file($apkDiskPath) && is_readable($apkDiskPath);
$apkBytes = $apkExists ? (int)filesize($apkDiskPath) : 0;
$apkAvailable = $apkExists && $apkBytes > 0;

$formatBytes = static function (int $bytes): string {
    if ($bytes <= 0) {
        return '';
    }
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1) . ' MB';
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 0) . ' KB';
    }
    return $bytes . ' B';
};

// Verified signed release metadata (matched against compiled AndroidManifest.xml of Hajjk.apk)
$publishedVersion = '1.0.3';
$publishedMinAndroid = 'Android 7.0';

return [
    'platform'             => 'Android',
    'apk_filename'         => 'Hajjk.apk',
    'apk_relative_path'    => $apkRelPath,
    'apk_disk_path'        => $apkDiskPath,
    'apk_url'              => function_exists('base_url') ? base_url('website/' . $apkRelPath) : '/downloads/Hajjk.apk',
    'canonical_app_url'    => 'https://hajjk.online/app/',
    'available'            => $apkAvailable,
    'file_size_bytes'      => $apkBytes,
    'file_size_formatted'  => $apkAvailable ? $formatBytes($apkBytes) : null,
    'version'              => $apkAvailable ? $publishedVersion : null,
    'min_android'          => $apkAvailable ? $publishedMinAndroid : null,
    'updated_at_timestamp' => $apkAvailable ? (@filemtime($apkDiskPath) ?: null) : null,
];
