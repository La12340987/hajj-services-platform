<?php
declare(strict_types=1);

/**
 * Shared Admin Bootstrap
 * Canonical single-entry initialization for all Admin pages and modules.
 * Resolves project root portably, initializes backend services, authentication,
 * localization state, and common Admin context variables.
 */

$projectRoot = dirname(__DIR__, 2);

require_once $projectRoot . '/backend/bootstrap.php';
require_once $projectRoot . '/backend/helpers/url.php';
require_once $projectRoot . '/website/includes/icons.php';

use HajjPlatform\Lang\I18n;

// 1. Strict Admin Role Authentication Guard
$user = $user ?? require_role('admin');

// 2. Localization & Direction State
$currentLang = $currentLang ?? I18n::getLocale();
$isRtl = $isRtl ?? I18n::isRtl();
$otherLang = $isRtl ? 'en' : 'ar';

// 3. Centralized Admin Environment Context
$appConfig = require $projectRoot . '/backend/config/app.php';
$season = $season ?? (string)get_current_hajj_season();
$counts = $counts ?? [];

// 4. Canonical Current Admin URI (Preserves Route & Query String, Prevents Public Redirection)
$currentAdminUri = current_admin_uri();
