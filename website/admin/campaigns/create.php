<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Admin Campaign Creation Workflow (7-Step Wizard)
 * 
 * Secure, enterprise-grade campaign creation interface for Administrators.
 * Reuses canonical backend data models, services, and repositories:
 * - Direct assignment to canonical companies (no duplicate company creation)
 * - Active category binding from campaign_categories
 * - Relational housing, transportation, meals, services, media, and documents
 * - Atomic transactional safety and draft state persistence
 * - Preserves governance rule: Published + Verified = Publicly Visible
 */

require_once dirname(__DIR__) . '/bootstrap.php';
require_once $projectRoot . '/backend/repositories/AdminCampaignRepository.php';
require_once $projectRoot . '/backend/services/AdminCampaignService.php';
require_once $projectRoot . '/backend/services/CampaignService.php';
require_once $projectRoot . '/backend/services/MediaService.php';

use HajjPlatform\Core\Session;
use HajjPlatform\Repositories\AdminCampaignRepository;
use HajjPlatform\Services\AdminCampaignService;
use HajjPlatform\Services\CampaignService;

$activeAdminPage = 'campaigns';
$siteTitle = $isRtl ? 'إضافة حملة جديدة | لوحة تحكم حجك' : 'Add New Campaign | Hajjk Admin';

$adminRepo = new AdminCampaignRepository();
$adminService = new AdminCampaignService($adminRepo);

$canonicalCities = CampaignService::CANONICAL_DEPARTURE_CITIES;

$adminUserId = (int)($user['id'] ?? 0);
$ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;

$companies = $adminRepo->getAvailableCompanies();
$categories = $adminRepo->getAvailableCategories();
$housingLocations = $adminRepo->getHousingLocations();
$transportModes = $adminRepo->getTransportModes();
$mealTypes = $adminRepo->getMealTypes();
$allServices = $adminRepo->getAllServices();

$canonicalSeason = (int)date('Y') + 1; // Default upcoming Hajj season

$errors = [];
$successMessage = null;

// Determine current step (1 to 7)
$activeStep = isset($_GET['step']) ? max(1, min(7, (int)$_GET['step'])) : 1;

// Load draft campaign if campaign_id is passed via GET
$draftId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$draftCampaign = null;
$draftHousing = [];
$draftTransport = [];
$draftMeals = [];
$draftServices = [];

if ($draftId > 0) {
    $reviewDetails = $adminRepo->findReviewDetails($draftId);
    if ($reviewDetails && !empty($reviewDetails['campaign'])) {
        $draftCampaign = $reviewDetails['campaign'];
        $draftHousing = $reviewDetails['housing'] ?? [];
        $draftTransport = $reviewDetails['transport'] ?? [];
        $draftMeals = $reviewDetails['meals'] ?? [];
        $draftServices = $reviewDetails['services'] ?? [];
    }
}

// Initial form state
$formData = [
    'campaign_id'                       => $draftCampaign ? (string)$draftCampaign['id'] : '',
    // Step 1: Basic Info & Company
    'company_id'                        => $draftCampaign ? (string)$draftCampaign['company_id'] : '',
    'category_id'                       => $draftCampaign ? (string)($draftCampaign['category_id'] ?? '') : '',
    'campaign_name_ar'                  => $draftCampaign ? (string)$draftCampaign['campaign_name_ar'] : '',
    'campaign_name_en'                  => $draftCampaign ? (string)($draftCampaign['campaign_name_en'] ?? '') : '',
    'season_year'                       => $canonicalSeason,
    'price'                             => '',
    'city'                              => 'مكة المكرمة',
    'permit_number'                     => '',
    'permit_issue_date'                 => '',
    'permit_expiry_date'                => '',
    'permit_issuing_authority'          => '',
    'establishment_date'                => '',
    'official_external_registration_url'=> '',
    'app_store_android_url'             => '',
    'app_store_ios_url'                 => '',
    'description_ar'                    => '',
    'description_en'                    => '',
    'history_ar'                        => '',
    'history_en'                        => '',
    'visibility_status'                 => 'draft',
    // Step 2: Housing
    'has_housing'                       => '1',
    'housing_location_id'               => '',
    'accommodation_type'                => 'hotel',
    'accommodation_name'                => '',
    'housing_address'                   => '',
    'room_type'                         => 'رباعية',
    'room_capacity'                     => '4',
    'distance_from_relevant_site'       => '',
    'housing_notes_ar'                  => '',
    // Step 3: Transportation
    'has_transportation'                => '1',
    'transport_mode_id'                 => '',
    'route_type'                        => 'city_to_makkah',
    'transport_origin'                  => 'جدة',
    'transport_destination'             => 'مكة المكرمة',
    'transport_provider_name'           => '',
    'transport_vehicle_type'            => 'حافلة حديثة VIP',
    'transport_route_notes'             => '',
    'transport_included_in_price'       => '1',
    // Step 4: Meals
    'has_meals'                         => '1',
    'meal_type_id'                      => '',
    'meal_category'                     => 'fresh_buffet',
    'meal_name_ar'                      => 'بوفيه مفتوح متكامل',
    'meal_name_en'                      => 'Full Open Buffet',
    'meal_serving_time'                 => 'يومياً (إفطار، غداء، عشاء)',
    'meal_dietary_notes'                => '',
    'meal_included_in_price'            => '1',
    // Step 5: Additional Services
    'services'                          => [],
    // Step 7: Documents
    'document_type'                     => 'hajj_permit_copy',
];

// Populate existing values if editing draft
if ($draftCampaign) {
    $c = $draftCampaign;
    $formData['company_id'] = (string)$c['company_id'];
    $formData['category_id'] = (string)($c['category_id'] ?? '');
    $formData['campaign_name_ar'] = (string)$c['campaign_name_ar'];
    $formData['campaign_name_en'] = (string)($c['campaign_name_en'] ?? '');
    $formData['season_year'] = (int)($c['season_year'] ?? $canonicalSeason);
    $formData['price'] = (string)($c['price'] ?? '');
    $formData['city'] = (string)($c['city'] ?? 'مكة المكرمة');
    $formData['permit_number'] = (string)($c['permit_number'] ?? '');
    $formData['permit_issue_date'] = (string)($c['permit_issue_date'] ?? '');
    $formData['permit_expiry_date'] = (string)($c['permit_expiry_date'] ?? '');
    $formData['permit_issuing_authority'] = (string)($c['permit_issuing_authority'] ?? '');
    $formData['establishment_date'] = (string)($c['establishment_date'] ?? '');
    $formData['official_external_registration_url'] = (string)($c['official_external_registration_url'] ?? '');
    $formData['app_store_android_url'] = (string)($c['app_store_android_url'] ?? '');
    $formData['app_store_ios_url'] = (string)($c['app_store_ios_url'] ?? '');
    $formData['description_ar'] = (string)($c['description_ar'] ?? '');
    $formData['description_en'] = (string)($c['description_en'] ?? '');
    $formData['history_ar'] = (string)($c['history_ar'] ?? '');
    $formData['history_en'] = (string)($c['history_en'] ?? '');
    $formData['visibility_status'] = (string)($c['visibility_status'] ?? 'draft');

    // Populate existing relations
    if (!empty($draftHousing)) {
        $h = $draftHousing[0];
        $formData['has_housing'] = '1';
        $formData['housing_location_id'] = (string)($h['housing_location_id'] ?? '');
        $formData['accommodation_type'] = (string)($h['accommodation_type'] ?? 'hotel');
        $formData['accommodation_name'] = (string)($h['accommodation_name'] ?? '');
        $formData['housing_address'] = (string)($h['address'] ?? '');
        $formData['room_type'] = (string)($h['room_type'] ?? '');
        $formData['room_capacity'] = (string)($h['room_capacity'] ?? '');
        $formData['distance_from_relevant_site'] = (string)($h['distance_from_relevant_site'] ?? '');
        $formData['housing_notes_ar'] = (string)($h['notes_ar'] ?? '');
    }

    if (!empty($draftTransport)) {
        $t = $draftTransport[0];
        $formData['has_transportation'] = '1';
        $formData['transport_mode_id'] = (string)($t['transport_mode_id'] ?? '');
        $formData['route_type'] = (string)($t['route_type'] ?? 'city_to_makkah');
        $formData['transport_origin'] = (string)($t['origin'] ?? '');
        $formData['transport_destination'] = (string)($t['destination'] ?? '');
        $formData['transport_provider_name'] = (string)($t['provider_name'] ?? '');
        $formData['transport_vehicle_type'] = (string)($t['vehicle_type'] ?? '');
        $formData['transport_route_notes'] = (string)($t['route_notes'] ?? '');
        $formData['transport_included_in_price'] = !empty($t['included_in_price']) ? '1' : '0';
    }

    if (!empty($draftMeals)) {
        $m = $draftMeals[0];
        $formData['has_meals'] = '1';
        $formData['meal_type_id'] = (string)($m['meal_type_id'] ?? '');
        $formData['meal_category'] = (string)($m['meal_category'] ?? 'fresh_buffet');
        $formData['meal_name_ar'] = (string)($m['meal_name_ar'] ?? '');
        $formData['meal_name_en'] = (string)($m['meal_name_en'] ?? '');
        $formData['meal_serving_time'] = (string)($m['serving_time'] ?? '');
        $formData['meal_dietary_notes'] = (string)($m['dietary_notes'] ?? '');
        $formData['meal_included_in_price'] = !empty($m['included_in_price']) ? '1' : '0';
    }

    $formData['services'] = !empty($draftServices) ? array_map(fn($s) => (int)($s['service_id'] ?? $s['id']), $draftServices) : [];
}

// Handle Form Submission (Draft or Publish)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['_csrf_token'] ?? null)) {
        $errors['csrf'] = $isRtl ? 'انتهت صلاحية جلسة الأمان، يرجى إعادة المحاولة.' : 'Security token expired. Please try again.';
    } else {
        // Collect POST values
        $formData['campaign_id'] = trim((string)($_POST['campaign_id'] ?? ''));
        $formData['visibility_status'] = trim((string)($_POST['visibility_status'] ?? 'draft'));
        $activeStep = isset($_POST['current_step']) ? max(1, min(7, (int)$_POST['current_step'])) : $activeStep;

        // Basic inputs
        $formData['company_id'] = trim((string)($_POST['company_id'] ?? ''));
        $formData['category_id'] = trim((string)($_POST['category_id'] ?? ''));
        $formData['campaign_name_ar'] = trim((string)($_POST['campaign_name_ar'] ?? ''));
        $formData['campaign_name_en'] = trim((string)($_POST['campaign_name_en'] ?? ''));
        $formData['season_year'] = (int)($_POST['season_year'] ?? $canonicalSeason);
        $formData['price'] = trim((string)($_POST['price'] ?? ''));
        $formData['city'] = trim((string)($_POST['city'] ?? ''));
        $formData['permit_number'] = trim((string)($_POST['permit_number'] ?? ''));
        $formData['permit_issue_date'] = trim((string)($_POST['permit_issue_date'] ?? ''));
        $formData['permit_expiry_date'] = trim((string)($_POST['permit_expiry_date'] ?? ''));
        $formData['permit_issuing_authority'] = trim((string)($_POST['permit_issuing_authority'] ?? ''));
        $formData['establishment_date'] = trim((string)($_POST['establishment_date'] ?? ''));
        $formData['official_external_registration_url'] = trim((string)($_POST['official_external_registration_url'] ?? ''));
        $formData['app_store_android_url'] = trim((string)($_POST['app_store_android_url'] ?? ''));
        $formData['app_store_ios_url'] = trim((string)($_POST['app_store_ios_url'] ?? ''));
        $formData['description_ar'] = trim((string)($_POST['description_ar'] ?? ''));
        $formData['description_en'] = trim((string)($_POST['description_en'] ?? ''));
        $formData['history_ar'] = trim((string)($_POST['history_ar'] ?? ''));
        $formData['history_en'] = trim((string)($_POST['history_en'] ?? ''));

        // Housing input
        $formData['has_housing'] = !empty($_POST['has_housing']) ? '1' : '0';
        $formData['housing_location_id'] = trim((string)($_POST['housing_location_id'] ?? ''));
        $formData['accommodation_type'] = trim((string)($_POST['accommodation_type'] ?? 'hotel'));
        $formData['accommodation_name'] = trim((string)($_POST['accommodation_name'] ?? ''));
        $formData['housing_address'] = trim((string)($_POST['housing_address'] ?? ''));
        $formData['room_type'] = trim((string)($_POST['room_type'] ?? ''));
        $formData['room_capacity'] = trim((string)($_POST['room_capacity'] ?? ''));
        $formData['distance_from_relevant_site'] = trim((string)($_POST['distance_from_relevant_site'] ?? ''));
        $formData['housing_notes_ar'] = trim((string)($_POST['housing_notes_ar'] ?? ''));

        // Transport input
        $formData['has_transportation'] = !empty($_POST['has_transportation']) ? '1' : '0';
        $formData['transport_mode_id'] = trim((string)($_POST['transport_mode_id'] ?? ''));
        $formData['route_type'] = trim((string)($_POST['route_type'] ?? 'city_to_makkah'));
        $formData['transport_origin'] = trim((string)($_POST['transport_origin'] ?? ''));
        $formData['transport_destination'] = trim((string)($_POST['transport_destination'] ?? ''));
        $formData['transport_provider_name'] = trim((string)($_POST['transport_provider_name'] ?? ''));
        $formData['transport_vehicle_type'] = trim((string)($_POST['transport_vehicle_type'] ?? ''));
        $formData['transport_route_notes'] = trim((string)($_POST['transport_route_notes'] ?? ''));
        $formData['transport_included_in_price'] = !empty($_POST['transport_included_in_price']) ? '1' : '0';

        // Meal input
        $formData['has_meals'] = !empty($_POST['has_meals']) ? '1' : '0';
        $formData['meal_type_id'] = trim((string)($_POST['meal_type_id'] ?? ''));
        $formData['meal_category'] = trim((string)($_POST['meal_category'] ?? 'fresh_buffet'));
        $formData['meal_name_ar'] = trim((string)($_POST['meal_name_ar'] ?? ''));
        $formData['meal_name_en'] = trim((string)($_POST['meal_name_en'] ?? ''));
        $formData['meal_serving_time'] = trim((string)($_POST['meal_serving_time'] ?? ''));
        $formData['meal_dietary_notes'] = trim((string)($_POST['meal_dietary_notes'] ?? ''));
        $formData['meal_included_in_price'] = !empty($_POST['meal_included_in_price']) ? '1' : '0';

        // Services input
        $postedServices = $_POST['services'] ?? [];
        $formData['services'] = is_array($postedServices) ? array_map('intval', $postedServices) : [];

        // Document type
        $formData['document_type'] = trim((string)($_POST['document_type'] ?? 'hajj_permit_copy'));

        // Validation for Step 1 fields
        if ($formData['company_id'] === '') {
            $errors['company_id'] = $isRtl ? 'يجب اختيار المنشأة / الشركة المنظمة للحملة.' : 'Company selection is required.';
        }
        if ($formData['campaign_name_ar'] === '') {
            $errors['campaign_name_ar'] = $isRtl ? 'اسم الحملة باللغة العربية مطلوب.' : 'Arabic campaign name is required.';
        } elseif (mb_strlen($formData['campaign_name_ar']) > 255) {
            $errors['campaign_name_ar'] = $isRtl ? 'اسم الحملة بالعربية يجب ألا يتجاوز 255 حرفاً.' : 'Campaign name must not exceed 255 chars.';
        }

        if (empty($errors)) {
            // Build canonical transactional payload
            $payload = [
                'campaign_id'                        => !empty($formData['campaign_id']) ? (int)$formData['campaign_id'] : null,
                'company_id'                         => (int)$formData['company_id'],
                'category_id'                        => !empty($formData['category_id']) ? (int)$formData['category_id'] : null,
                'campaign_name_ar'                   => $formData['campaign_name_ar'],
                'campaign_name_en'                   => $formData['campaign_name_en'],
                'season_year'                        => $formData['season_year'],
                'price'                              => $formData['price'] !== '' ? $formData['price'] : null,
                'city'                               => $formData['city'],
                'permit_number'                      => $formData['permit_number'],
                'official_external_registration_url' => $formData['official_external_registration_url'],
                'description_ar'                     => $formData['description_ar'],
                'description_en'                     => $formData['description_en'],
                'visibility_status'                  => ($formData['visibility_status'] === 'published') ? 'published' : 'draft',
                'services'                           => $formData['services'],
                'document_type'                      => $formData['document_type'],
            ];

            // Add housing if configured
            if ($formData['has_housing'] === '1' && !empty($formData['housing_location_id'])) {
                $payload['housing'] = [
                    [
                        'housing_location_id'         => (int)$formData['housing_location_id'],
                        'accommodation_type'          => $formData['accommodation_type'],
                        'accommodation_name'          => !empty($formData['accommodation_name']) ? $formData['accommodation_name'] : 'سكن معتمد للحملة',
                        'address'                     => $formData['housing_address'],
                        'room_type'                   => $formData['room_type'],
                        'room_capacity'               => $formData['room_capacity'] !== '' ? (int)$formData['room_capacity'] : null,
                        'distance_from_relevant_site' => $formData['distance_from_relevant_site'],
                        'notes_ar'                    => $formData['housing_notes_ar'],
                    ]
                ];
            }

            // Add transport if configured
            if ($formData['has_transportation'] === '1' && !empty($formData['transport_mode_id'])) {
                $payload['transportation'] = [
                    [
                        'transport_mode_id' => (int)$formData['transport_mode_id'],
                        'route_type'        => $formData['route_type'],
                        'origin'            => $formData['transport_origin'],
                        'destination'       => $formData['transport_destination'],
                        'provider_name'     => $formData['transport_provider_name'],
                        'vehicle_type'      => $formData['transport_vehicle_type'],
                        'route_notes'       => $formData['transport_route_notes'],
                        'included_in_price' => $formData['transport_included_in_price'] === '1',
                    ]
                ];
            }

            // Add meals if configured
            if ($formData['has_meals'] === '1' && !empty($formData['meal_type_id'])) {
                $payload['meals'] = [
                    [
                        'meal_type_id'      => (int)$formData['meal_type_id'],
                        'meal_category'     => $formData['meal_category'],
                        'meal_name_ar'      => !empty($formData['meal_name_ar']) ? $formData['meal_name_ar'] : 'وجبة متكاملة',
                        'meal_name_en'      => $formData['meal_name_en'],
                        'serving_time'      => $formData['meal_serving_time'],
                        'dietary_notes'     => $formData['meal_dietary_notes'],
                        'included_in_price' => $formData['meal_included_in_price'] === '1',
                    ]
                ];
            }

            // Execute transactional campaign creation / update
            $res = $adminService->createCampaign($payload, $_FILES, $adminUserId, $ipAddress, $userAgent);

            if ($res['success'] && !empty($res['campaign_id'])) {
                $savedCampaignId = (int)$res['campaign_id'];

                if ($formData['visibility_status'] === 'published') {
                    // Redirect immediately to canonical Campaign Review details view
                    $destUrl = base_url('website/admin/campaigns/review.php?id=' . $savedCampaignId . '&created=1');
                    header('Location: ' . $destUrl);
                    exit;
                } else {
                    // Draft saved: reload wizard preserving the campaign ID and active step
                    $destUrl = base_url('website/admin/campaigns/create.php?id=' . $savedCampaignId . '&step=' . $activeStep . '&saved=1');
                    header('Location: ' . $destUrl);
                    exit;
                }
            } else {
                $errors['general'] = $res['message'] ?? ($isRtl ? 'تعذر حفظ الحملة، يرجى المحاولة لاحقاً.' : 'Failed to save campaign.');
                if (!empty($res['errors'])) {
                    $errors = array_merge($errors, $res['errors']);
                }
            }
        }
    }
}

require_once dirname(__DIR__) . '/includes/layout-start.php';
?>

<div class="admin-content-container admin-form-page">
    <!-- Header Row -->
    <header class="admin-page-header">
        <div class="admin-header-title-block">
            <nav class="admin-breadcrumb" aria-label="<?= $isRtl ? 'مسار التنقل' : 'Breadcrumb' ?>">
                <a href="<?= base_url('website/admin/index.php') ?>" class="admin-breadcrumb-link">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg>
                    <span><?= $isRtl ? 'لوحة التحكم' : 'Dashboard' ?></span>
                </a>
                <span class="admin-breadcrumb-sep">/</span>
                <a href="<?= base_url('website/admin/campaigns/index.php') ?>" class="admin-breadcrumb-link">
                    <span><?= $isRtl ? 'إدارة الحملات' : 'Campaigns' ?></span>
                </a>
                <span class="admin-breadcrumb-sep">/</span>
                <span class="admin-breadcrumb-current"><?= $isRtl ? 'معالج إنشاء حملة (7 خطوات)' : 'Create Campaign Wizard' ?></span>
            </nav>
            <div class="admin-page-title-row">
                <div class="admin-page-title-icon">
                    <?= icon('plus', 'icon-md') ?>
                </div>
                <div>
                    <h1 class="admin-page-title">
                        <span><?= $isRtl ? 'معالج إنشاء حملة حج جديدة' : 'New Campaign Creation Wizard' ?></span>
                        <?php if (!empty($formData['campaign_id'])): ?>
                            <span class="admin-badge admin-badge-gold" style="font-size: 0.8rem; font-weight: 600; padding: 0.2rem 0.6rem; border-radius: 999px; margin-right: 0.5rem;">
                                <?= $isRtl ? 'مسودة #' . e($formData['campaign_id']) : 'Draft #' . e($formData['campaign_id']) ?>
                            </span>
                        <?php endif; ?>
                    </h1>
                    <p class="admin-page-desc"><?= $isRtl ? 'إنشاء وتجهيز حزم وباقات الحج المعتمدة خطوة بخطوة وفق المتطلبات الرسمية' : 'Create and configure verified Hajj packages step by step' ?></p>
                </div>
            </div>
        </div>
        <div class="admin-header-actions">
            <a href="<?= base_url('website/admin/campaigns/index.php') ?>" class="admin-btn admin-btn-outline">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                <span><?= $isRtl ? 'العودة للقائمة' : 'Back to list' ?></span>
            </a>
        </div>
    </header>

    <!-- Success Alert -->
    <?php if (!empty($successMessage) || isset($_GET['saved'])): ?>
        <div class="admin-alert-banner success" style="margin-bottom: 1.25rem; padding: 1rem 1.25rem; border-radius: 12px; background: #ECFDF5; border: 1px solid #A7F3D0; color: #065F46; display: flex; align-items: center; gap: 0.75rem;">
            <div style="color: #059669;"><?= icon('check-circle', 'icon-sm') ?></div>
            <div style="font-weight: 600; font-size: 0.95rem;"><?= $isRtl ? 'تم حفظ مسودة بيانات الحملة بنجاح.' : 'Campaign draft saved successfully.' ?></div>
        </div>
    <?php endif; ?>

    <!-- Error Alerts -->
    <?php if (!empty($errors)): ?>
        <div class="admin-alert-banner danger" style="margin-bottom: 1.25rem; padding: 1rem 1.25rem; border-radius: 12px; background: #FEF2F2; border: 1px solid #FCA5A5; color: #991B1B;">
            <div style="display: flex; align-items: flex-start; gap: 0.75rem;">
                <div style="color: #DC2626; margin-top: 2px;"><?= icon('alert-triangle', 'icon-sm') ?></div>
                <div>
                    <strong><?= $isRtl ? 'تنبيه: يرجى مراجعة الأخطاء التالية:' : 'Please fix the following errors:' ?></strong>
                    <ul style="margin: 0.5rem 0 0 1.25rem; padding: 0;">
                        <?php foreach ($errors as $eMsg): ?>
                            <li><?= e($eMsg) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- 7-STEP WIZARD STEPPER INDICATOR -->
    <div class="wizard-stepper-container" style="background: var(--admin-bg-card, #ffffff); border: 1px solid var(--admin-border-subtle, #E8E0D2); border-radius: 14px; padding: 1.25rem; margin-bottom: 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
        <div class="wizard-stepper-track" style="display: flex; align-items: center; justify-content: space-between; position: relative; gap: 0.5rem; overflow-x: auto; padding: 0.25rem 0;">
            
            <?php
            $wizardSteps = [
                1 => ['title' => 'البيانات الأساسية والمنشأة', 'icon' => 'file-text'],
                2 => ['title' => 'السكن والإقامة', 'icon' => 'home'],
                3 => ['title' => 'النقل والمواصلات', 'icon' => 'truck'],
                4 => ['title' => 'الإعاشة والوجبات', 'icon' => 'coffee'],
                5 => ['title' => 'الخدمات الإضافية', 'icon' => 'layers'],
                6 => ['title' => 'الصور والوسائط', 'icon' => 'image'],
                7 => ['title' => 'المستندات والمراجعة', 'icon' => 'check-circle'],
            ];
            foreach ($wizardSteps as $stepNum => $stepMeta):
            ?>
                <div class="wizard-step-node" id="stepperNode<?= $stepNum ?>" onclick="handleStepClick(<?= $stepNum ?>)" style="display: flex; flex-direction: column; align-items: center; text-align: center; cursor: pointer; min-width: 95px; flex: 1; position: relative; z-index: 2;">
                    <div class="wizard-step-badge" id="stepperBadge<?= $stepNum ?>" style="width: 38px; height: 38px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.95rem; margin-bottom: 0.4rem; transition: all 0.25s ease; border: 2px solid #CBD5E1; background: #F8FAFC; color: #64748B;">
                        <span class="badge-number"><?= $stepNum ?></span>
                        <span class="badge-icon" style="display: none;"><?= icon('check', 'icon-xs') ?></span>
                    </div>
                    <span class="wizard-step-title" id="stepperTitle<?= $stepNum ?>" style="font-size: 0.78rem; font-weight: 600; color: #64748B; transition: color 0.25s ease; white-space: normal; line-height: 1.3;">
                        <?= e($stepMeta['title']) ?>
                    </span>
                </div>
                <?php if ($stepNum < 7): ?>
                    <div class="wizard-step-connector" id="stepperConnector<?= $stepNum ?>" style="flex: 1; height: 2px; background: #E2E8F0; margin: 0 -0.25rem 1.4rem -0.25rem; z-index: 1;"></div>
                <?php endif; ?>
            <?php endforeach; ?>

        </div>
    </div>

    <!-- MAIN WIZARD FORM -->
    <form id="adminCampaignWizardForm" method="POST" action="<?= base_url('website/admin/campaigns/create.php') ?>" enctype="multipart/form-data">
        <input type="hidden" name="_csrf_token" value="<?= csrf_token() ?>">
        <input type="hidden" name="campaign_id" id="campaign_id" value="<?= e($formData['campaign_id']) ?>">
        <input type="hidden" name="visibility_status" id="visibility_status" value="<?= e($formData['visibility_status']) ?>">
        <input type="hidden" name="current_step" id="current_step" value="<?= (int)$activeStep ?>">

        <!-- STEP 1: BASIC INFORMATION & COMPANY -->
        <div class="wizard-step-panel" id="wizardPanel1" style="display: none;">
            <div class="admin-form-card">
                <div class="admin-form-card-header">
                    <div class="admin-form-card-icon">
                        <?= icon('file-text', 'icon-sm') ?>
                    </div>
                    <div>
                        <h2 class="admin-form-card-title"><?= $isRtl ? 'الخطوة 1: البيانات الأساسية والمنشأة المنظمة' : 'Step 1: Basic Information & Company' ?></h2>
                        <p class="admin-form-card-subtitle"><?= $isRtl ? 'حدد المنشأة المرخصة وتصنيف الحملة والبيانات الرسمية المعتمدة وفق اشتراطات وزارة الحج والعمرة' : 'Select licensed company, campaign category, and general package details' ?></p>
                    </div>
                </div>

                <div class="admin-form-grid grid-2-cols">
                    <!-- Company -->
                    <div class="admin-field">
                        <label for="company_id" class="admin-field-label">
                            <?= $isRtl ? 'المنشأة / الشركة المنظمة' : 'Company' ?> <span class="required-star">*</span>
                        </label>
                        <select id="company_id" name="company_id" class="admin-select <?= isset($errors['company_id']) ? 'is-invalid' : '' ?>" required>
                            <option value=""><?= $isRtl ? '-- اختر المنشأة المنظمة --' : '-- Select Company --' ?></option>
                            <?php foreach ($companies as $comp): ?>
                                <option value="<?= (int)$comp['id'] ?>" <?= (string)$formData['company_id'] === (string)$comp['id'] ? 'selected' : '' ?>>
                                    <?= e($comp['name_ar']) ?> <?= !empty($comp['license_number']) ? '(' . ($isRtl ? 'ترخيص: ' : 'License: ') . e($comp['license_number']) . ')' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="admin-field-error" id="err_company_id" style="display: none;"></div>
                        <?php if (isset($errors['company_id'])): ?>
                            <div class="admin-field-error"><?= e($errors['company_id']) ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Category -->
                    <div class="admin-field">
                        <label for="category_id" class="admin-field-label">
                            <?= $isRtl ? 'تصنيف الحملة' : 'Campaign Category' ?>
                        </label>
                        <select id="category_id" name="category_id" class="admin-select">
                            <option value=""><?= $isRtl ? '-- اختر تصنيف الحملة --' : '-- Select Category --' ?></option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int)$cat['id'] ?>" <?= (string)$formData['category_id'] === (string)$cat['id'] ? 'selected' : '' ?>>
                                    <?= e($isRtl ? $cat['name_ar'] : ($cat['name_en'] ?? $cat['name_ar'])) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Campaign Name AR (Full Width) -->
                    <div class="admin-field col-span-full">
                        <label for="campaign_name_ar" class="admin-field-label">
                            <?= $isRtl ? 'اسم الحملة (بالعربية)' : 'Campaign Name (Arabic)' ?> <span class="required-star">*</span>
                        </label>
                        <input type="text" id="campaign_name_ar" name="campaign_name_ar" value="<?= e($formData['campaign_name_ar']) ?>" class="admin-input <?= isset($errors['campaign_name_ar']) ? 'is-invalid' : '' ?>" placeholder="<?= $isRtl ? 'مثال: باقة ضيوف الرحمن المتميزة - فئة أ' : 'e.g. Premium Guests of Rahman Package' ?>" required>
                        <div class="admin-field-error" id="err_campaign_name_ar" style="display: none;"></div>
                        <?php if (isset($errors['campaign_name_ar'])): ?>
                            <div class="admin-field-error"><?= e($errors['campaign_name_ar']) ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Campaign Name EN (Full Width) -->
                    <div class="admin-field col-span-full">
                        <label for="campaign_name_en" class="admin-field-label">
                            <?= $isRtl ? 'اسم الحملة (بالإنجليزية - اختياري)' : 'Campaign Name (English)' ?>
                        </label>
                        <input type="text" id="campaign_name_en" name="campaign_name_en" value="<?= e($formData['campaign_name_en']) ?>" class="admin-input" placeholder="e.g. Premium Guests of Rahman Package - Category A" style="direction: ltr; text-align: left;">
                    </div>

                    <!-- Season -->
                    <div class="admin-field">
                        <label for="season_year" class="admin-field-label">
                            <?= $isRtl ? 'موسم الحج (السنة)' : 'Season Year' ?> <span class="required-star">*</span>
                        </label>
                        <input type="number" id="season_year" name="season_year" value="<?= e((string)$formData['season_year']) ?>" class="admin-input">
                    </div>

                    <!-- Price -->
                    <div class="admin-field">
                        <label for="price" class="admin-field-label">
                            <?= $isRtl ? 'سعر الباقة الإجمالي (ر.س)' : 'Total Package Price (SAR)' ?>
                        </label>
                        <input type="number" step="0.01" min="0" id="price" name="price" value="<?= e($formData['price']) ?>" class="admin-input" placeholder="8500">
                        <div class="admin-field-error" id="err_price" style="display: none;"></div>
                    </div>

                    <!-- Departure City (Canonical Selector) -->
                    <div class="admin-field">
                        <label for="city" class="admin-field-label">
                            <?= $isRtl ? 'مدينة الانطلاق / التجمع' : 'Departure City' ?> <span class="required-star">*</span>
                        </label>
                        <select id="city" name="city" class="admin-select <?= isset($errors['city']) ? 'is-invalid' : '' ?>" required>
                            <option value=""><?= $isRtl ? '-- اختر مدينة الانطلاق --' : '-- Select Departure City --' ?></option>
                            <?php foreach ($canonicalCities as $cCity): ?>
                                <option value="<?= e($cCity) ?>" <?= ($formData['city'] === $cCity) ? 'selected' : '' ?>><?= e($cCity) ?></option>
                            <?php endforeach; ?>
                            <?php if (!empty($formData['city']) && !in_array($formData['city'], $canonicalCities, true)): ?>
                                <option value="<?= e($formData['city']) ?>" selected><?= e($formData['city']) ?></option>
                            <?php endif; ?>
                        </select>
                        <div class="admin-field-error" id="err_city" style="display: none;"></div>
                        <?php if (isset($errors['city'])): ?>
                            <div class="admin-field-error"><?= e($errors['city']) ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Permit Number -->
                    <div class="admin-field">
                        <label for="permit_number" class="admin-field-label">
                            <?= $isRtl ? 'رقم تصريح / ترخيص الحملة' : 'Permit Number' ?>
                        </label>
                        <input type="text" id="permit_number" name="permit_number" value="<?= e($formData['permit_number']) ?>" class="admin-input" placeholder="HAJJ-1448-092">
                    </div>

                    <!-- Permit Issuing Authority -->
                    <div class="admin-field">
                        <label for="permit_issuing_authority" class="admin-field-label">
                            <?= $isRtl ? 'جهة إصدار التصريح' : 'Permit Issuing Authority' ?>
                        </label>
                        <input type="text" id="permit_issuing_authority" name="permit_issuing_authority" value="<?= e($formData['permit_issuing_authority'] ?? '') ?>" class="admin-input" placeholder="<?= $isRtl ? 'وزارة الحج والعمرة' : 'Ministry of Hajj and Umrah' ?>">
                    </div>

                    <!-- Permit Issue Date -->
                    <div class="admin-field">
                        <label for="permit_issue_date" class="admin-field-label">
                            <?= $isRtl ? 'تاريخ إصدار التصريح' : 'Permit Issue Date' ?>
                        </label>
                        <input type="date" id="permit_issue_date" name="permit_issue_date" value="<?= e($formData['permit_issue_date'] ?? '') ?>" class="admin-input">
                    </div>

                    <!-- Permit Expiry Date -->
                    <div class="admin-field">
                        <label for="permit_expiry_date" class="admin-field-label">
                            <?= $isRtl ? 'تاريخ انتهاء التصريح' : 'Permit Expiry Date' ?>
                        </label>
                        <input type="date" id="permit_expiry_date" name="permit_expiry_date" value="<?= e($formData['permit_expiry_date'] ?? '') ?>" class="admin-input">
                    </div>

                    <!-- Campaign Establishment Date -->
                    <div class="admin-field col-span-full">
                        <label for="establishment_date" class="admin-field-label">
                            <?= $isRtl ? 'تاريخ تأسيس الحملة / إطلاق البرنامج (اختياري)' : 'Campaign / Package Launch Date (Optional)' ?>
                        </label>
                        <input type="date" id="establishment_date" name="establishment_date" value="<?= e($formData['establishment_date'] ?? '') ?>" class="admin-input">
                    </div>

                    <!-- Official Mobile Apps -->
                    <div class="admin-field">
                        <label for="app_store_android_url" class="admin-field-label">
                            <?= $isRtl ? 'رابط تطبيق أندرويد (Google Play)' : 'Android App URL (Google Play)' ?>
                        </label>
                        <input type="url" id="app_store_android_url" name="app_store_android_url" value="<?= e($formData['app_store_android_url'] ?? '') ?>" class="admin-input" placeholder="https://play.google.com/store/apps/details?id=..." style="direction: ltr; text-align: left;">
                    </div>

                    <div class="admin-field">
                        <label for="app_store_ios_url" class="admin-field-label">
                            <?= $isRtl ? 'رابط تطبيق آيفون (App Store)' : 'iOS App URL (App Store)' ?>
                        </label>
                        <input type="url" id="app_store_ios_url" name="app_store_ios_url" value="<?= e($formData['app_store_ios_url'] ?? '') ?>" class="admin-input" placeholder="https://apps.apple.com/app/..." style="direction: ltr; text-align: left;">
                    </div>

                    <!-- Official Registration URL (Full Width) -->
                    <div class="admin-field col-span-full">
                        <label for="official_external_registration_url" class="admin-field-label">
                            <?= $isRtl ? 'رابط التسجيل أو الحجز الرسمي المعتمد (منصة نسك / البوابة الرسمية)' : 'Official Registration URL (Nusuk / Portal)' ?>
                        </label>
                        <input type="url" id="official_external_registration_url" name="official_external_registration_url" value="<?= e($formData['official_external_registration_url']) ?>" class="admin-input" placeholder="https://..." style="direction: ltr; text-align: left;">
                    </div>

                    <!-- Description AR (Full Width) -->
                    <div class="admin-field col-span-full">
                        <label for="description_ar" class="admin-field-label">
                            <?= $isRtl ? 'وصف الحملة ومميزاتها العامة (بالعربية)' : 'Campaign Description (Arabic)' ?>
                        </label>
                        <textarea id="description_ar" name="description_ar" rows="3" class="admin-textarea" placeholder="<?= $isRtl ? 'اكتب نبذة تعريفية شاملة عن مميزات الحملة والخدمات المقدمة...' : 'Comprehensive description of the package...' ?>"><?= e($formData['description_ar']) ?></textarea>
                    </div>

                    <!-- Description EN (Full Width) -->
                    <div class="admin-field col-span-full">
                        <label for="description_en" class="admin-field-label">
                            <?= $isRtl ? 'وصف الحملة (بالإنجليزية - اختياري)' : 'Campaign Description (English)' ?>
                        </label>
                        <textarea id="description_en" name="description_en" rows="2" class="admin-textarea" placeholder="English description of the package..." style="direction: ltr; text-align: left;"><?= e($formData['description_en']) ?></textarea>
                    </div>

                    <!-- History AR (Full Width) -->
                    <div class="admin-field col-span-full">
                        <label for="history_ar" class="admin-field-label">
                            <?= $isRtl ? 'السجل التاريخي للحملة ومحطات التطوير عبر المواسم (بالعربية)' : 'Historical Campaign Heritage & Evolution (Arabic)' ?>
                        </label>
                        <textarea id="history_ar" name="history_ar" rows="3" class="admin-textarea" placeholder="<?= $isRtl ? 'سجل مواسم تقديم هذه الباقة والتطورات التي طرأت عليها...' : 'Historical milestones of this package across seasons...' ?>"><?= e($formData['history_ar'] ?? '') ?></textarea>
                    </div>

                    <!-- History EN (Full Width) -->
                    <div class="admin-field col-span-full">
                        <label for="history_en" class="admin-field-label">
                            <?= $isRtl ? 'السجل التاريخي للحملة (بالإنجليزية - اختياري)' : 'Historical Campaign Heritage (English)' ?>
                        </label>
                        <textarea id="history_en" name="history_en" rows="2" class="admin-textarea" placeholder="Historical milestones in English..." style="direction: ltr; text-align: left;"><?= e($formData['history_en'] ?? '') ?></textarea>
                    </div>

                    <!-- Permit Issuing Authority -->
                    <div class="admin-field">
                        <label for="permit_issuing_authority" class="admin-field-label">
                            <?= $isRtl ? 'جهة إصدار تصريح الحملة' : 'Permit Issuing Authority' ?>
                        </label>
                        <input type="text" id="permit_issuing_authority" name="permit_issuing_authority" value="<?= e($formData['permit_issuing_authority'] ?? '') ?>" class="admin-input" placeholder="<?= $isRtl ? 'وزارة الحج والعمرة' : 'Ministry of Hajj & Umrah' ?>">
                    </div>

                    <!-- Establishment Date -->
                    <div class="admin-field">
                        <label for="establishment_date" class="admin-field-label">
                            <?= $isRtl ? 'تاريخ تأسيس الحملة / إطلاقها' : 'Establishment Date' ?>
                        </label>
                        <input type="date" id="establishment_date" name="establishment_date" value="<?= e($formData['establishment_date'] ?? '') ?>" class="admin-input">
                    </div>

                    <!-- Permit Issue Date -->
                    <div class="admin-field">
                        <label for="permit_issue_date" class="admin-field-label">
                            <?= $isRtl ? 'تاريخ إصدار التصريح' : 'Permit Issue Date' ?>
                        </label>
                        <input type="date" id="permit_issue_date" name="permit_issue_date" value="<?= e($formData['permit_issue_date'] ?? '') ?>" class="admin-input">
                    </div>

                    <!-- Permit Expiry Date -->
                    <div class="admin-field">
                        <label for="permit_expiry_date" class="admin-field-label">
                            <?= $isRtl ? 'تاريخ انتهاء التصريح' : 'Permit Expiry Date' ?>
                        </label>
                        <input type="date" id="permit_expiry_date" name="permit_expiry_date" value="<?= e($formData['permit_expiry_date'] ?? '') ?>" class="admin-input">
                    </div>

                    <!-- Official App Android -->
                    <div class="admin-field">
                        <label for="app_store_android_url" class="admin-field-label">
                            <?= $isRtl ? 'رابط تطبيق أندرويد (Google Play)' : 'Android App URL' ?>
                        </label>
                        <input type="url" id="app_store_android_url" name="app_store_android_url" value="<?= e($formData['app_store_android_url'] ?? '') ?>" class="admin-input" placeholder="https://play.google.com/..." style="direction: ltr; text-align: left;">
                    </div>

                    <!-- Official App iOS -->
                    <div class="admin-field">
                        <label for="app_store_ios_url" class="admin-field-label">
                            <?= $isRtl ? 'رابط تطبيق آيفون (App Store)' : 'iOS App URL' ?>
                        </label>
                        <input type="url" id="app_store_ios_url" name="app_store_ios_url" value="<?= e($formData['app_store_ios_url'] ?? '') ?>" class="admin-input" placeholder="https://apps.apple.com/..." style="direction: ltr; text-align: left;">
                    </div>

                    <!-- History AR -->
                    <div class="admin-field col-span-full">
                        <label for="history_ar" class="admin-field-label">
                            <?= $isRtl ? 'السجل التاريخي ومسيرة الحملة في المواسم السابقة (بالعربية)' : 'Historical Record & Past Seasons Journey (Arabic)' ?>
                        </label>
                        <textarea id="history_ar" name="history_ar" rows="3" class="admin-textarea" placeholder="<?= $isRtl ? 'توثيق تاريخ الحملة في المواسم السابقة ومحطات خدمتها لضيوف الرحمن...' : 'Historical background and previous seasons track record...' ?>"><?= e($formData['history_ar'] ?? '') ?></textarea>
                    </div>

                    <!-- History EN -->
                    <div class="admin-field col-span-full">
                        <label for="history_en" class="admin-field-label">
                            <?= $isRtl ? 'السجل التاريخي للحملة (بالإنجليزية - اختياري)' : 'Campaign History (English)' ?>
                        </label>
                        <textarea id="history_en" name="history_en" rows="2" class="admin-textarea" placeholder="Historical background in English..." style="direction: ltr; text-align: left;"><?= e($formData['history_en'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- STEP 2: ACCOMMODATION -->
        <div class="wizard-step-panel" id="wizardPanel2" style="display: none;">
            <div class="admin-form-card">
                <div class="admin-form-card-header" style="justify-content: space-between; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 0.85rem;">
                        <div class="admin-form-card-icon">
                            <?= icon('home', 'icon-sm') ?>
                        </div>
                        <div>
                            <h2 class="admin-form-card-title"><?= $isRtl ? 'الخطوة 2: السكن والإقامة' : 'Step 2: Accommodation & Housing' ?></h2>
                            <p class="admin-form-card-subtitle"><?= $isRtl ? 'تحديد مقرات الإقامة الفندقية، مخيمات المشاعر، ونوع الغرف والمرافق' : 'Configure hotels, camps, and room types for pilgrims' ?></p>
                        </div>
                    </div>
                    <div>
                        <label class="admin-toggle-row" for="has_housing" style="padding: 0.5rem 0.85rem;">
                            <input type="checkbox" id="has_housing" name="has_housing" value="1" <?= $formData['has_housing'] === '1' ? 'checked' : '' ?> onchange="toggleSection('housing_content_wrapper', this.checked)">
                            <span class="admin-toggle-label"><?= $isRtl ? 'تضمين السكن في هذه الحملة' : 'Include Housing' ?></span>
                        </label>
                    </div>
                </div>

                <div id="housing_content_wrapper" style="<?= $formData['has_housing'] === '1' ? '' : 'display: none;' ?>">
                    <div class="admin-form-grid grid-2-cols">
                        <!-- Housing Location -->
                        <div class="admin-field">
                            <label for="housing_location_id" class="admin-field-label">
                                <?= $isRtl ? 'موقع السكن الرئيسي' : 'Housing Location' ?>
                            </label>
                            <select id="housing_location_id" name="housing_location_id" class="admin-select">
                                <option value=""><?= $isRtl ? '-- اختر موقع السكن --' : '-- Select Location --' ?></option>
                                <?php foreach ($housingLocations as $hl): ?>
                                    <option value="<?= (int)$hl['id'] ?>" <?= (string)$formData['housing_location_id'] === (string)$hl['id'] ? 'selected' : '' ?>>
                                        <?= e($isRtl ? $hl['name_ar'] : ($hl['name_en'] ?? $hl['name_ar'])) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Accommodation Type -->
                        <div class="admin-field">
                            <label for="accommodation_type" class="admin-field-label">
                                <?= $isRtl ? 'نوع السكن' : 'Accommodation Type' ?>
                            </label>
                            <select id="accommodation_type" name="accommodation_type" class="admin-select">
                                <option value="hotel" <?= $formData['accommodation_type'] === 'hotel' ? 'selected' : '' ?>><?= $isRtl ? 'فندق مصنف' : 'Classified Hotel' ?></option>
                                <option value="camp" <?= in_array($formData['accommodation_type'], ['camp', 'tent_camp'], true) ? 'selected' : '' ?>><?= $isRtl ? 'مخيم مطور (المشاعر)' : 'Upgraded Campsite' ?></option>
                                <option value="building" <?= $formData['accommodation_type'] === 'building' ? 'selected' : '' ?>><?= $isRtl ? 'عمارة سكنية فندقية' : 'Residential Building' ?></option>
                                <option value="other" <?= $formData['accommodation_type'] === 'other' ? 'selected' : '' ?>><?= $isRtl ? 'أخرى' : 'Other' ?></option>
                            </select>
                        </div>

                        <!-- Hotel/Camp Name (Full Width) -->
                        <div class="admin-field col-span-full">
                            <label for="accommodation_name" class="admin-field-label">
                                <?= $isRtl ? 'اسم الفندق أو المخيم' : 'Hotel / Camp Name' ?>
                            </label>
                            <input type="text" id="accommodation_name" name="accommodation_name" value="<?= e($formData['accommodation_name']) ?>" class="admin-input" placeholder="<?= $isRtl ? 'مثال: فندق سويس أوتيل المقام / مخيمات الفئة (أ) المطورة بمشعر منى' : 'e.g. Swissôtel Makkah / Mina Category A Camp' ?>">
                        </div>

                        <!-- Room Type -->
                        <div class="admin-field">
                            <label for="room_type" class="admin-field-label">
                                <?= $isRtl ? 'نوع الغرفة' : 'Room Type' ?>
                            </label>
                            <input type="text" id="room_type" name="room_type" value="<?= e($formData['room_type']) ?>" class="admin-input" placeholder="<?= $isRtl ? 'مثال: رباعية / ثنائية / جناح' : 'e.g. Quadruple / Double / Suite' ?>">
                        </div>

                        <!-- Room Capacity -->
                        <div class="admin-field">
                            <label for="room_capacity" class="admin-field-label">
                                <?= $isRtl ? 'سعة الغرفة (أفراد)' : 'Room Capacity' ?>
                            </label>
                            <input type="number" min="1" max="20" id="room_capacity" name="room_capacity" value="<?= e($formData['room_capacity']) ?>" class="admin-input">
                        </div>

                        <!-- Distance -->
                        <div class="admin-field">
                            <label for="distance_from_relevant_site" class="admin-field-label">
                                <?= $isRtl ? 'المسافة عن الحرم أو المشاعر' : 'Distance from Haram' ?>
                            </label>
                            <input type="text" id="distance_from_relevant_site" name="distance_from_relevant_site" value="<?= e($formData['distance_from_relevant_site']) ?>" class="admin-input" placeholder="<?= $isRtl ? 'مثال: 450 متر عن ساحات الحرم' : 'e.g. 450m from Haram' ?>">
                        </div>

                        <!-- Housing Address -->
                        <div class="admin-field">
                            <label for="housing_address" class="admin-field-label">
                                <?= $isRtl ? 'العنوان / الحي' : 'Address / District' ?>
                            </label>
                            <input type="text" id="housing_address" name="housing_address" value="<?= e($formData['housing_address']) ?>" class="admin-input" placeholder="<?= $isRtl ? 'مثال: مكة المكرمة - أجياد المصافي' : 'e.g. Makkah - Ajyad' ?>">
                        </div>

                        <!-- Housing Image Upload Box (Full Width) -->
                        <div class="admin-field col-span-full">
                            <label class="admin-field-label"><?= $isRtl ? 'صورة السكن أو الفندق (اختياري)' : 'Accommodation Image (Optional)' ?></label>
                            <div class="admin-upload-box" onclick="document.getElementById('housing_image').click()">
                                <input type="file" id="housing_image" name="housing_image" accept="image/*" style="display: none;" onchange="updateUploadBadge(this, 'housing_image_badge')">
                                <div class="admin-upload-icon">
                                    <?= icon('home', 'icon-md') ?>
                                </div>
                                <div class="admin-upload-title"><?= $isRtl ? 'انقر لاختيار صورة السكن أو المبنى' : 'Click to select image' ?></div>
                                <div class="admin-upload-hint"><?= $isRtl ? 'الصيغ المدعومة: JPG, PNG, WEBP (الحد الأقصى: 5 ميجابايت)' : 'Supported: JPG, PNG, WEBP (Max 5MB)' ?></div>
                                <div id="housing_image_badge" class="admin-upload-file-badge" style="display: none;"></div>
                            </div>
                        </div>

                        <!-- Notes (Full Width) -->
                        <div class="admin-field col-span-full">
                            <label for="housing_notes_ar" class="admin-field-label">
                                <?= $isRtl ? 'ملاحظات وتفاصيل إضافية عن السكن' : 'Housing Notes' ?>
                            </label>
                            <textarea id="housing_notes_ar" name="housing_notes_ar" rows="2" class="admin-textarea" placeholder="<?= $isRtl ? 'ملاحظات حول المصاعد، الإطلالة، الخدمات الفندقية...' : 'Additional notes regarding elevators, view, amenities...' ?>"><?= e($formData['housing_notes_ar']) ?></textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- STEP 3: TRANSPORTATION -->
        <div class="wizard-step-panel" id="wizardPanel3" style="display: none;">
            <div class="admin-form-card">
                <div class="admin-form-card-header" style="justify-content: space-between; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 0.85rem;">
                        <div class="admin-form-card-icon">
                            <?= icon('truck', 'icon-sm') ?>
                        </div>
                        <div>
                            <h2 class="admin-form-card-title"><?= $isRtl ? 'الخطوة 3: النقل والمواصلات' : 'Step 3: Transportation' ?></h2>
                            <p class="admin-form-card-subtitle"><?= $isRtl ? 'تحديد وسيلة النقل ومسارات الرحلات وتفاصيل الحافلات والقطارات' : 'Configure transit modes, shuttle corridors, and bus specifications' ?></p>
                        </div>
                    </div>
                    <div>
                        <label class="admin-toggle-row" for="has_transportation" style="padding: 0.5rem 0.85rem;">
                            <input type="checkbox" id="has_transportation" name="has_transportation" value="1" <?= $formData['has_transportation'] === '1' ? 'checked' : '' ?> onchange="toggleSection('trans_content_wrapper', this.checked)">
                            <span class="admin-toggle-label"><?= $isRtl ? 'تضمين النقل في هذه الحملة' : 'Include Transportation' ?></span>
                        </label>
                    </div>
                </div>

                <div id="trans_content_wrapper" style="<?= $formData['has_transportation'] === '1' ? '' : 'display: none;' ?>">
                    <div class="admin-form-grid grid-2-cols">
                        <!-- Mode -->
                        <div class="admin-field">
                            <label for="transport_mode_id" class="admin-field-label">
                                <?= $isRtl ? 'وسيلة النقل' : 'Transport Mode' ?>
                            </label>
                            <select id="transport_mode_id" name="transport_mode_id" class="admin-select">
                                <option value=""><?= $isRtl ? '-- اختر وسيلة النقل --' : '-- Select Mode --' ?></option>
                                <?php foreach ($transportModes as $tm): ?>
                                    <option value="<?= (int)$tm['id'] ?>" <?= (string)$formData['transport_mode_id'] === (string)$tm['id'] ? 'selected' : '' ?>>
                                        <?= e($isRtl ? $tm['name_ar'] : ($tm['name_en'] ?? $tm['name_ar'])) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Route Type -->
                        <div class="admin-field">
                            <label for="route_type" class="admin-field-label">
                                <?= $isRtl ? 'نوع المسار' : 'Route Type' ?>
                            </label>
                            <select id="route_type" name="route_type" class="admin-select">
                                <option value="city_to_makkah" <?= $formData['route_type'] === 'city_to_makkah' ? 'selected' : '' ?>><?= $isRtl ? 'من مدينة الانطلاق إلى مكة المكرمة' : 'City to Makkah' ?></option>
                                <option value="internal_mashair" <?= $formData['route_type'] === 'internal_mashair' ? 'selected' : '' ?>><?= $isRtl ? 'النقل الترددي بين المشاعر المقدسة' : 'Holy Sites Shuttle' ?></option>
                                <option value="intercity" <?= $formData['route_type'] === 'intercity' ? 'selected' : '' ?>><?= $isRtl ? 'بين المدن (مكة - المدينة)' : 'Intercity' ?></option>
                                <option value="airport_transfer" <?= $formData['route_type'] === 'airport_transfer' ? 'selected' : '' ?>><?= $isRtl ? 'استقبال وتوديع المطار' : 'Airport Transfer' ?></option>
                            </select>
                        </div>

                        <!-- Origin -->
                        <div class="admin-field">
                            <label for="transport_origin" class="admin-field-label">
                                <?= $isRtl ? 'نقطة الانطلاق' : 'Origin Point' ?>
                            </label>
                            <input type="text" id="transport_origin" name="transport_origin" value="<?= e($formData['transport_origin']) ?>" class="admin-input" placeholder="<?= $isRtl ? 'مثال: مطار الملك عبدالعزيز - جدة' : 'e.g. King Abdulaziz Airport' ?>">
                        </div>

                        <!-- Destination -->
                        <div class="admin-field">
                            <label for="transport_destination" class="admin-field-label">
                                <?= $isRtl ? 'نقطة الوصول' : 'Destination Point' ?>
                            </label>
                            <input type="text" id="transport_destination" name="transport_destination" value="<?= e($formData['transport_destination']) ?>" class="admin-input" placeholder="<?= $isRtl ? 'مثال: فندق الإقامة بمكة المكرمة' : 'e.g. Hotel in Makkah' ?>">
                        </div>

                        <!-- Provider -->
                        <div class="admin-field">
                            <label for="transport_provider_name" class="admin-field-label">
                                <?= $isRtl ? 'الجهة المشغلة للنقل' : 'Operator / Provider' ?>
                            </label>
                            <input type="text" id="transport_provider_name" name="transport_provider_name" value="<?= e($formData['transport_provider_name']) ?>" class="admin-input" placeholder="<?= $isRtl ? 'مثال: النقابة العامة للسيارات / سابتكو' : 'e.g. SAPTCO' ?>">
                        </div>

                        <!-- Vehicle Type -->
                        <div class="admin-field">
                            <label for="transport_vehicle_type" class="admin-field-label">
                                <?= $isRtl ? 'نوع الحافلة / المركبة' : 'Vehicle Type' ?>
                            </label>
                            <input type="text" id="transport_vehicle_type" name="transport_vehicle_type" value="<?= e($formData['transport_vehicle_type']) ?>" class="admin-input" placeholder="<?= $isRtl ? 'مثال: حافلة مرسيدس VIP موديل 2024' : 'e.g. Mercedes VIP Bus 2024' ?>">
                        </div>

                        <!-- Included in price (Full Width) -->
                        <div class="admin-field col-span-full">
                            <label class="admin-field-label"><?= $isRtl ? 'الشمول في سعر الباقة' : 'Pricing Status' ?></label>
                            <label class="admin-toggle-row" for="transport_included_in_price">
                                <input type="checkbox" id="transport_included_in_price" name="transport_included_in_price" value="1" <?= $formData['transport_included_in_price'] === '1' ? 'checked' : '' ?>>
                                <span class="admin-toggle-label"><?= $isRtl ? 'تكلفة النقل مشمولة في السعر الإجمالي للباقة' : 'Transportation included in package price' ?></span>
                            </label>
                        </div>

                        <!-- Transport Image Upload Box (Full Width) -->
                        <div class="admin-field col-span-full">
                            <label class="admin-field-label"><?= $isRtl ? 'صورة وسيلة النقل (اختياري)' : 'Vehicle Photo (Optional)' ?></label>
                            <div class="admin-upload-box" onclick="document.getElementById('transport_image').click()">
                                <input type="file" id="transport_image" name="transport_image" accept="image/*" style="display: none;" onchange="updateUploadBadge(this, 'transport_image_badge')">
                                <div class="admin-upload-icon">
                                    <?= icon('truck', 'icon-md') ?>
                                </div>
                                <div class="admin-upload-title"><?= $isRtl ? 'انقر لاختيار صورة وسيلة النقل' : 'Click to select vehicle photo' ?></div>
                                <div class="admin-upload-hint"><?= $isRtl ? 'الصيغ المدعومة: JPG, PNG, WEBP (الحد الأقصى: 5 ميجابايت)' : 'Supported: JPG, PNG, WEBP (Max 5MB)' ?></div>
                                <div id="transport_image_badge" class="admin-upload-file-badge" style="display: none;"></div>
                            </div>
                        </div>

                        <!-- Route Notes (Full Width) -->
                        <div class="admin-field col-span-full">
                            <label for="transport_route_notes" class="admin-field-label">
                                <?= $isRtl ? 'ملاحظات النقل والمسارات' : 'Route Notes' ?>
                            </label>
                            <textarea id="transport_route_notes" name="transport_route_notes" rows="2" class="admin-textarea" placeholder="<?= $isRtl ? 'تفاصيل المحطات، قطار الحرمين، أوقات الترددي...' : 'Details regarding stations, Haramain train, shuttle schedules...' ?>"><?= e($formData['transport_route_notes']) ?></textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- STEP 4: MEALS -->
        <div class="wizard-step-panel" id="wizardPanel4" style="display: none;">
            <div class="admin-form-card">
                <div class="admin-form-card-header" style="justify-content: space-between; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 0.85rem;">
                        <div class="admin-form-card-icon">
                            <?= icon('coffee', 'icon-sm') ?>
                        </div>
                        <div>
                            <h2 class="admin-form-card-title"><?= $isRtl ? 'الخطوة 4: الإعاشة والوجبات الغذائية' : 'Step 4: Meals & Catering' ?></h2>
                            <p class="admin-form-card-subtitle"><?= $isRtl ? 'تحديد خدمات الإعاشة، نمط التقديم، جدول الوجبات، والملاحظات الغذائية' : 'Configure catering services, buffet plans, and dietary notes' ?></p>
                        </div>
                    </div>
                    <div>
                        <label class="admin-toggle-row" for="has_meals" style="padding: 0.5rem 0.85rem;">
                            <input type="checkbox" id="has_meals" name="has_meals" value="1" <?= $formData['has_meals'] === '1' ? 'checked' : '' ?> onchange="toggleSection('meals_content_wrapper', this.checked)">
                            <span class="admin-toggle-label"><?= $isRtl ? 'تضمين الإعاشة في هذه الحملة' : 'Include Catering' ?></span>
                        </label>
                    </div>
                </div>

                <div id="meals_content_wrapper" style="<?= $formData['has_meals'] === '1' ? '' : 'display: none;' ?>">
                    <div class="admin-form-grid grid-2-cols">
                        <!-- Meal Type -->
                        <div class="admin-field">
                            <label for="meal_type_id" class="admin-field-label">
                                <?= $isRtl ? 'نوع الوجبة' : 'Meal Type' ?>
                            </label>
                            <select id="meal_type_id" name="meal_type_id" class="admin-select">
                                <option value=""><?= $isRtl ? '-- اختر نوع الوجبة --' : '-- Select Meal Type --' ?></option>
                                <?php foreach ($mealTypes as $mt): ?>
                                    <option value="<?= (int)$mt['id'] ?>" <?= (string)$formData['meal_type_id'] === (string)$mt['id'] ? 'selected' : '' ?>>
                                        <?= e($isRtl ? $mt['name_ar'] : ($mt['name_en'] ?? $mt['name_ar'])) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Meal Category -->
                        <div class="admin-field">
                            <label for="meal_category" class="admin-field-label">
                                <?= $isRtl ? 'نمط وطريقة التقديم' : 'Presentation Style' ?>
                            </label>
                            <select id="meal_category" name="meal_category" class="admin-select">
                                <option value="fresh_buffet" <?= $formData['meal_category'] === 'fresh_buffet' ? 'selected' : '' ?>><?= $isRtl ? 'بوفيه مفتوح طازج' : 'Fresh Open Buffet' ?></option>
                                <option value="packaged" <?= $formData['meal_category'] === 'packaged' ? 'selected' : '' ?>><?= $isRtl ? 'وجبات مسبقة التجهيز ومعقمة' : 'Packaged Pre-cooked Meals' ?></option>
                                <option value="snack_box" <?= $formData['meal_category'] === 'snack_box' ? 'selected' : '' ?>><?= $isRtl ? 'وجبات جافة وسناك خفيف' : 'Snack Boxes' ?></option>
                                <option value="other" <?= $formData['meal_category'] === 'other' ? 'selected' : '' ?>><?= $isRtl ? 'أخرى' : 'Other' ?></option>
                            </select>
                        </div>

                        <!-- Meal Name AR (Full Width) -->
                        <div class="admin-field col-span-full">
                            <label for="meal_name_ar" class="admin-field-label">
                                <?= $isRtl ? 'عنوان باقة الإعاشة (بالعربية)' : 'Meal Title (Arabic)' ?>
                            </label>
                            <input type="text" id="meal_name_ar" name="meal_name_ar" value="<?= e($formData['meal_name_ar']) ?>" class="admin-input" placeholder="<?= $isRtl ? 'مثال: بوفيه مفتوح متكامل يشمل الوجبات الساخنة والمشروبات طوال اليوم' : 'e.g. Full Open Buffet Package' ?>">
                        </div>

                        <!-- Meal Name EN (Full Width) -->
                        <div class="admin-field col-span-full">
                            <label for="meal_name_en" class="admin-field-label">
                                <?= $isRtl ? 'عنوان باقة الإعاشة (بالإنجليزية - اختياري)' : 'Meal Title (English)' ?>
                            </label>
                            <input type="text" id="meal_name_en" name="meal_name_en" value="<?= e($formData['meal_name_en']) ?>" class="admin-input" placeholder="e.g. Full Open Buffet with Hot Meals & Cold Drinks" style="direction: ltr; text-align: left;">
                        </div>

                        <!-- Serving Time -->
                        <div class="admin-field">
                            <label for="meal_serving_time" class="admin-field-label">
                                <?= $isRtl ? 'مواعيد التقديم' : 'Serving Times' ?>
                            </label>
                            <input type="text" id="meal_serving_time" name="meal_serving_time" value="<?= e($formData['meal_serving_time']) ?>" class="admin-input" placeholder="<?= $isRtl ? 'مثال: يومياً (إفطار: 6-9 ص، غداء: 1-4 م، عشاء: 8-11 م)' : 'e.g. Daily: 3 Meals' ?>">
                        </div>

                        <!-- Dietary Notes -->
                        <div class="admin-field">
                            <label for="meal_dietary_notes" class="admin-field-label">
                                <?= $isRtl ? 'الملاحظات والاشتراطات الغذائية' : 'Dietary Notes' ?>
                            </label>
                            <input type="text" id="meal_dietary_notes" name="meal_dietary_notes" value="<?= e($formData['meal_dietary_notes']) ?>" class="admin-input" placeholder="<?= $isRtl ? 'مثال: خيارات لمرضى السكري، خالي من الغلوتين' : 'e.g. Diabetic, gluten-free options' ?>">
                        </div>

                        <!-- Included in price (Full Width) -->
                        <div class="admin-field col-span-full">
                            <label class="admin-field-label"><?= $isRtl ? 'الشمول في سعر الباقة' : 'Pricing Status' ?></label>
                            <label class="admin-toggle-row" for="meal_included_in_price">
                                <input type="checkbox" id="meal_included_in_price" name="meal_included_in_price" value="1" <?= $formData['meal_included_in_price'] === '1' ? 'checked' : '' ?>>
                                <span class="admin-toggle-label"><?= $isRtl ? 'تكلفة الإعاشة والوجبات مشمولة في السعر الإجمالي للباقة' : 'Catering included in total package price' ?></span>
                            </label>
                        </div>

                        <!-- Meal Image Upload Box (Full Width) -->
                        <div class="admin-field col-span-full">
                            <label class="admin-field-label"><?= $isRtl ? 'صورة تقديم الوجبات (اختياري)' : 'Catering Photo (Optional)' ?></label>
                            <div class="admin-upload-box" onclick="document.getElementById('meal_image').click()">
                                <input type="file" id="meal_image" name="meal_image" accept="image/*" style="display: none;" onchange="updateUploadBadge(this, 'meal_image_badge')">
                                <div class="admin-upload-icon">
                                    <?= icon('coffee', 'icon-md') ?>
                                </div>
                                <div class="admin-upload-title"><?= $isRtl ? 'انقر لاختيار صورة تقديم الوجبات' : 'Click to select catering image' ?></div>
                                <div class="admin-upload-hint"><?= $isRtl ? 'الصيغ المدعومة: JPG, PNG, WEBP (الحد الأقصى: 5 ميجابايت)' : 'Supported: JPG, PNG, WEBP (Max 5MB)' ?></div>
                                <div id="meal_image_badge" class="admin-upload-file-badge" style="display: none;"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- STEP 5: ADDITIONAL SERVICES -->
        <div class="wizard-step-panel" id="wizardPanel5" style="display: none;">
            <div class="admin-form-card">
                <div class="admin-form-card-header">
                    <div class="admin-form-card-icon">
                        <?= icon('layers', 'icon-sm') ?>
                    </div>
                    <div>
                        <h2 class="admin-form-card-title"><?= $isRtl ? 'الخطوة 5: الخدمات الإضافية والمميزات' : 'Step 5: Additional Services' ?></h2>
                        <p class="admin-form-card-subtitle"><?= $isRtl ? 'حدد الخدمات الإرشادية والطبية واللوجستية والمرافق الإضافية المشمولة في الحملة' : 'Select spiritual, medical, and logistical amenities included' ?></p>
                    </div>
                </div>

                <?php if (empty($allServices)): ?>
                    <div style="padding: 2rem; text-align: center; color: var(--admin-text-muted);">
                        <?= $isRtl ? 'لا توجد خدمات إضافية مسجلة في النظام حالياً.' : 'No additional services registered.' ?>
                    </div>
                <?php else: ?>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 1rem;">
                        <?php foreach ($allServices as $srv): 
                            $isSrvChecked = in_array((int)$srv['id'], $formData['services'], true);
                        ?>
                            <label class="service-checkbox-card" style="display: flex; align-items: flex-start; gap: 0.75rem; padding: 1rem; border: 1px solid <?= $isSrvChecked ? 'var(--admin-emerald, #184734)' : 'var(--admin-border-subtle, #E8E0D2)' ?>; background: <?= $isSrvChecked ? 'rgba(24, 71, 52, 0.05)' : 'var(--admin-bg-card, #FFF)' ?>; border-radius: 12px; cursor: pointer; transition: all 0.2s ease;">
                                <input type="checkbox" name="services[]" value="<?= (int)$srv['id'] ?>" <?= $isSrvChecked ? 'checked' : '' ?> onchange="updateServiceCardStyle(this)" style="margin-top: 3px; accent-color: var(--admin-emerald, #184734);">
                                <div style="flex: 1;">
                                    <div style="font-weight: 700; font-size: 0.92rem; color: var(--admin-text-main); margin-bottom: 0.2rem;">
                                        <?= e($isRtl ? $srv['name_ar'] : ($srv['name_en'] ?? $srv['name_ar'])) ?>
                                    </div>
                                    <?php if (!empty($srv['name_en']) && $isRtl): ?>
                                        <div style="font-size: 0.78rem; color: var(--admin-text-muted); margin-bottom: 0.35rem;">
                                            <?= e($srv['name_en']) ?>
                                        </div>
                                    <?php endif; ?>
                                    <span style="font-size: 0.72rem; padding: 0.15rem 0.5rem; border-radius: 4px; background: var(--admin-bg-muted, #F3ECE0); color: var(--admin-text-muted); font-weight: 600;">
                                        <?= e($srv['category'] ?? 'general') ?>
                                    </span>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- STEP 6: MEDIA -->
        <div class="wizard-step-panel" id="wizardPanel6" style="display: none;">
            <div class="admin-form-card">
                <div class="admin-form-card-header">
                    <div class="admin-form-card-icon">
                        <?= icon('image', 'icon-sm') ?>
                    </div>
                    <div>
                        <h2 class="admin-form-card-title"><?= $isRtl ? 'الخطوة 6: الصور والوسائط الرسمية' : 'Step 6: Official Media & Gallery' ?></h2>
                        <p class="admin-form-card-subtitle"><?= $isRtl ? 'ارفع الصورة البارزة (الغلاف) ومعرض الصور التوضيحية للحملة وفق المواصفات القياسية' : 'Upload primary cover image and visual gallery for this campaign' ?></p>
                    </div>
                </div>

                <div class="admin-form-grid grid-2-cols">
                    <!-- Cover Image Upload Box -->
                    <div class="admin-field">
                        <label class="admin-field-label"><?= $isRtl ? 'صورة غلاف الحملة (الرئيسية)' : 'Primary Cover Image' ?></label>
                        <div class="admin-upload-box" onclick="document.getElementById('cover_image').click()">
                            <input type="file" id="cover_image" name="cover_image" accept="image/jpeg,image/png,image/webp" style="display: none;" onchange="previewCoverImage(this)">
                            <div class="admin-upload-icon">
                                <?= icon('image', 'icon-md') ?>
                            </div>
                            <div class="admin-upload-title"><?= $isRtl ? 'انقر لاختيار صورة الغلاف' : 'Click to select cover image' ?></div>
                            <div class="admin-upload-hint"><?= $isRtl ? 'المقاس الموصى به: 1200×630 (حد أقصى: 5 ميجابايت)' : 'Recommended: 1200x630 (Max 5MB)' ?></div>
                            <div id="coverPreviewContainer" style="margin-top: 1rem; display: none; text-align: center;">
                                <img id="coverPreviewImg" src="" alt="Cover preview" style="max-height: 140px; max-width: 100%; border-radius: 8px; object-fit: cover; border: 1px solid var(--admin-border-subtle);">
                            </div>
                        </div>
                    </div>

                    <!-- Gallery Images Upload Box -->
                    <div class="admin-field">
                        <label class="admin-field-label"><?= $isRtl ? 'معرض صور الحملة الإضافية' : 'Gallery Photos' ?></label>
                        <div class="admin-upload-box" onclick="document.getElementById('gallery_images').click()">
                            <input type="file" id="gallery_images" name="gallery_images[]" multiple accept="image/jpeg,image/png,image/webp" style="display: none;" onchange="updateGalleryCount(this)">
                            <div class="admin-upload-icon">
                                <?= icon('grid', 'icon-md') ?>
                            </div>
                            <div class="admin-upload-title"><?= $isRtl ? 'انقر لاختيار صور المعرض' : 'Click to select gallery photos' ?></div>
                            <div class="admin-upload-hint"><?= $isRtl ? 'يمكنك تحديد حتى 10 صور (JPG, PNG, WEBP)' : 'Up to 10 images (JPG, PNG, WEBP)' ?></div>
                            <div id="galleryCountBadge" class="admin-upload-file-badge" style="display: none;">
                                <span></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- STEP 7: DOCUMENTS & FINAL REVIEW -->
        <div class="wizard-step-panel" id="wizardPanel7" style="display: none;">
            <div class="admin-form-card">
                <div class="admin-form-card-header">
                    <div class="admin-form-card-icon">
                        <?= icon('check-circle', 'icon-sm') ?>
                    </div>
                    <div>
                        <h2 class="admin-form-card-title"><?= $isRtl ? 'الخطوة 7: المستندات الثبوتية والمراجعة النهائية' : 'Step 7: Documents & Final Review' ?></h2>
                        <p class="admin-form-card-subtitle"><?= $isRtl ? 'إرفاق المستندات النظامية ومراجعة ملخص بيانات الحملة قبل الحفظ النهائي أو النشر' : 'Attach compliance documents and review all campaign sections before saving' ?></p>
                    </div>
                </div>

                <!-- Document Upload Section -->
                <div style="border: 1px solid var(--admin-border-subtle, #E8E0D2); border-radius: 12px; padding: 1.25rem; background: var(--admin-bg-base, #FAF8F3); margin-bottom: 1.5rem;">
                    <h3 style="font-size: 0.98rem; font-weight: 700; color: var(--admin-text-title); margin: 0 0 0.85rem 0; display: flex; align-items: center; gap: 0.5rem;">
                        <?= icon('file-text', 'icon-xs') ?>
                        <span><?= $isRtl ? 'إرفاق وثيقة أو ترخيص رسمي للحملة' : 'Attach Official License Document' ?></span>
                    </h3>
                    <div class="admin-form-grid grid-2-cols">
                        <div class="admin-field">
                            <label for="document_type" class="admin-field-label">
                                <?= $isRtl ? 'نوع الوثيقة / المستند' : 'Document Type' ?>
                            </label>
                            <select id="document_type" name="document_type" class="admin-select">
                                <option value="hajj_permit_copy" <?= $formData['document_type'] === 'hajj_permit_copy' ? 'selected' : '' ?>><?= $isRtl ? 'صورة ترخيص / تصريح الحج' : 'Hajj Permit Copy' ?></option>
                                <option value="commercial_registration_copy" <?= $formData['document_type'] === 'commercial_registration_copy' ? 'selected' : '' ?>><?= $isRtl ? 'صورة السجل التجاري' : 'Commercial Registration' ?></option>
                                <option value="civil_defense_license" <?= $formData['document_type'] === 'civil_defense_license' ? 'selected' : '' ?>><?= $isRtl ? 'ترخيص الدفاع المدني' : 'Civil Defense License' ?></option>
                                <option value="other" <?= $formData['document_type'] === 'other' ? 'selected' : '' ?>><?= $isRtl ? 'مستند رسمي آخر' : 'Other Document' ?></option>
                            </select>
                        </div>
                        <div class="admin-field">
                            <label class="admin-field-label"><?= $isRtl ? 'ملف المستند (PDF أو صورة حتى 10 ميجابايت)' : 'Document File' ?></label>
                            <div class="admin-upload-box" style="padding: 1rem;" onclick="document.getElementById('document_file').click()">
                                <input type="file" id="document_file" name="document_file" accept=".pdf,image/*" style="display: none;" onchange="updateUploadBadge(this, 'document_file_badge')">
                                <div style="display: flex; align-items: center; gap: 0.75rem; justify-content: center;">
                                    <div class="admin-upload-icon" style="width: 36px; height: 36px; margin-bottom: 0;">
                                        <?= icon('upload', 'icon-xs') ?>
                                    </div>
                                    <div style="text-align: right;">
                                        <div class="admin-upload-title" style="font-size: 0.88rem; margin: 0;"><?= $isRtl ? 'انقر لاختيار المستند' : 'Click to select document' ?></div>
                                        <div class="admin-upload-hint"><?= $isRtl ? 'PDF, JPG, PNG' : 'PDF, JPG, PNG' ?></div>
                                    </div>
                                </div>
                                <div id="document_file_badge" class="admin-upload-file-badge" style="display: none;"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- DYNAMIC REVIEW SUMMARY ACCORDIONS / CARDS -->
                <h3 style="font-size: 1rem; font-weight: 700; color: var(--admin-text-title); margin: 1.5rem 0 1rem 0; display: flex; align-items: center; gap: 0.5rem;">
                    <?= icon('eye', 'icon-xs') ?>
                    <span><?= $isRtl ? 'ملخص مراجعة بيانات الحملة' : 'Campaign Data Summary' ?></span>
                </h3>

                <div style="display: flex; flex-direction: column; gap: 1rem;">
                    <!-- Review Card 1: Basic Info -->
                    <div class="review-summary-card" style="border: 1px solid var(--admin-border-subtle, #E8E0D2); border-radius: 12px; padding: 1.15rem 1.25rem; background: var(--admin-bg-card, #FFF);">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                            <h4 style="margin: 0; font-size: 0.95rem; font-weight: 700; color: var(--admin-text-title); display: flex; align-items: center; gap: 0.5rem;">
                                <span style="color: var(--admin-emerald);"><?= icon('file-text', 'icon-xs') ?></span>
                                <span><?= $isRtl ? '1. البيانات الأساسية والمنشأة' : '1. Basic Info & Company' ?></span>
                            </h4>
                            <button type="button" class="admin-btn admin-btn-sm admin-btn-outline" onclick="goToStep(1)">
                                <?= icon('edit', 'icon-xs') ?>
                                <span><?= $isRtl ? 'تعديل' : 'Edit' ?></span>
                            </button>
                        </div>
                        <div id="summary_step1" style="font-size: 0.86rem; color: var(--admin-text-main); line-height: 1.7;"></div>
                    </div>

                    <!-- Review Card 2: Housing -->
                    <div class="review-summary-card" style="border: 1px solid var(--admin-border-subtle, #E8E0D2); border-radius: 12px; padding: 1.15rem 1.25rem; background: var(--admin-bg-card, #FFF);">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                            <h4 style="margin: 0; font-size: 0.95rem; font-weight: 700; color: var(--admin-text-title); display: flex; align-items: center; gap: 0.5rem;">
                                <span style="color: var(--admin-emerald);"><?= icon('home', 'icon-xs') ?></span>
                                <span><?= $isRtl ? '2. السكن والإقامة' : '2. Housing' ?></span>
                            </h4>
                            <button type="button" class="admin-btn admin-btn-sm admin-btn-outline" onclick="goToStep(2)">
                                <?= icon('edit', 'icon-xs') ?>
                                <span><?= $isRtl ? 'تعديل' : 'Edit' ?></span>
                            </button>
                        </div>
                        <div id="summary_step2" style="font-size: 0.86rem; color: var(--admin-text-main); line-height: 1.7;"></div>
                    </div>

                    <!-- Review Card 3: Transportation -->
                    <div class="review-summary-card" style="border: 1px solid var(--admin-border-subtle, #E8E0D2); border-radius: 12px; padding: 1.15rem 1.25rem; background: var(--admin-bg-card, #FFF);">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                            <h4 style="margin: 0; font-size: 0.95rem; font-weight: 700; color: var(--admin-text-title); display: flex; align-items: center; gap: 0.5rem;">
                                <span style="color: var(--admin-emerald);"><?= icon('truck', 'icon-xs') ?></span>
                                <span><?= $isRtl ? '3. النقل والمواصلات' : '3. Transportation' ?></span>
                            </h4>
                            <button type="button" class="admin-btn admin-btn-sm admin-btn-outline" onclick="goToStep(3)">
                                <?= icon('edit', 'icon-xs') ?>
                                <span><?= $isRtl ? 'تعديل' : 'Edit' ?></span>
                            </button>
                        </div>
                        <div id="summary_step3" style="font-size: 0.86rem; color: var(--admin-text-main); line-height: 1.7;"></div>
                    </div>

                    <!-- Review Card 4: Meals -->
                    <div class="review-summary-card" style="border: 1px solid var(--admin-border-subtle, #E8E0D2); border-radius: 12px; padding: 1.15rem 1.25rem; background: var(--admin-bg-card, #FFF);">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                            <h4 style="margin: 0; font-size: 0.95rem; font-weight: 700; color: var(--admin-text-title); display: flex; align-items: center; gap: 0.5rem;">
                                <span style="color: var(--admin-emerald);"><?= icon('coffee', 'icon-xs') ?></span>
                                <span><?= $isRtl ? '4. الإعاشة والوجبات' : '4. Catering' ?></span>
                            </h4>
                            <button type="button" class="admin-btn admin-btn-sm admin-btn-outline" onclick="goToStep(4)">
                                <?= icon('edit', 'icon-xs') ?>
                                <span><?= $isRtl ? 'تعديل' : 'Edit' ?></span>
                            </button>
                        </div>
                        <div id="summary_step4" style="font-size: 0.86rem; color: var(--admin-text-main); line-height: 1.7;"></div>
                    </div>

                    <!-- Review Card 5: Services -->
                    <div class="review-summary-card" style="border: 1px solid var(--admin-border-subtle, #E8E0D2); border-radius: 12px; padding: 1.15rem 1.25rem; background: var(--admin-bg-card, #FFF);">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                            <h4 style="margin: 0; font-size: 0.95rem; font-weight: 700; color: var(--admin-text-title); display: flex; align-items: center; gap: 0.5rem;">
                                <span style="color: var(--admin-emerald);"><?= icon('layers', 'icon-xs') ?></span>
                                <span><?= $isRtl ? '5. الخدمات الإضافية' : '5. Additional Services' ?></span>
                            </h4>
                            <button type="button" class="admin-btn admin-btn-sm admin-btn-outline" onclick="goToStep(5)">
                                <?= icon('edit', 'icon-xs') ?>
                                <span><?= $isRtl ? 'تعديل' : 'Edit' ?></span>
                            </button>
                        </div>
                        <div id="summary_step5" style="font-size: 0.86rem; color: var(--admin-text-main); line-height: 1.7;"></div>
                    </div>

                    <!-- Review Card 6: Media -->
                    <div class="review-summary-card" style="border: 1px solid var(--admin-border-subtle, #E8E0D2); border-radius: 12px; padding: 1.15rem 1.25rem; background: var(--admin-bg-card, #FFF);">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                            <h4 style="margin: 0; font-size: 0.95rem; font-weight: 700; color: var(--admin-text-title); display: flex; align-items: center; gap: 0.5rem;">
                                <span style="color: var(--admin-emerald);"><?= icon('image', 'icon-xs') ?></span>
                                <span><?= $isRtl ? '6. الوسائط والصور' : '6. Media & Photos' ?></span>
                            </h4>
                            <button type="button" class="admin-btn admin-btn-sm admin-btn-outline" onclick="goToStep(6)">
                                <?= icon('edit', 'icon-xs') ?>
                                <span><?= $isRtl ? 'تعديل' : 'Edit' ?></span>
                            </button>
                        </div>
                        <div id="summary_step6" style="font-size: 0.86rem; color: var(--admin-text-main); line-height: 1.7;"></div>
                    </div>
                </div>

                <!-- Governance Notice Banner -->
                <div style="margin-top: 1.5rem; padding: 1rem 1.25rem; border-radius: 10px; background: rgba(24, 71, 52, 0.05); border: 1px solid var(--admin-border-subtle, #E8E0D2); color: var(--admin-emerald); display: flex; align-items: flex-start; gap: 0.75rem;">
                    <div style="color: var(--admin-gold); margin-top: 2px;"><?= icon('shield', 'icon-sm') ?></div>
                    <div style="font-size: 0.85rem; line-height: 1.5; color: var(--admin-text-main);">
                        <strong><?= $isRtl ? 'تنبيه الحوكمة والتحقق:' : 'Governance Notice:' ?></strong>
                        <?= $isRtl ? 'عند النقر على «حفظ ونشر»، ستصبح حالة الحملة <code>published</code>، ولكنها ستظل <code>unverified</code> ولن تظهر للجمهور في الموقع العام إلا بعد استكمال إجراءات التحقق والتوثيق الرسمية وفق قاعدة <em>(المعتمد والمحقق = متاح للجمهور)</em>.' : 'When clicking Save & Publish, visibility becomes published, but remains unverified until authoritative governance verification is completed.' ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- STICKY WIZARD ACTION FOOTER -->
        <div class="admin-form-actions" style="margin-bottom: 2rem; justify-content: space-between;">
            <div>
                <button type="button" id="btnPrevStep" class="admin-btn admin-btn-outline" onclick="previousStep()" style="display: none;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"></polyline></svg>
                    <span><?= $isRtl ? 'السابق' : 'Previous' ?></span>
                </button>
            </div>

            <div style="display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap;">
                <!-- Save as Draft (Always Available across all steps) -->
                <button type="button" class="admin-btn admin-btn-outline" onclick="submitDraft()">
                    <?= icon('save', 'icon-xs') ?>
                    <span><?= $isRtl ? 'حفظ كمسودة' : 'Save as Draft' ?></span>
                </button>

                <!-- Next Step (Steps 1 to 6) -->
                <button type="button" id="btnNextStep" class="admin-btn admin-btn-primary" onclick="nextStep()">
                    <span><?= $isRtl ? 'التالي' : 'Next' ?></span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"></polyline></svg>
                </button>

                <!-- Publish Button (ONLY on Step 7) -->
                <button type="button" id="btnPublishStep" class="admin-btn admin-btn-primary" onclick="submitPublish()" style="display: none; background: #047857;">
                    <?= icon('check-circle', 'icon-xs') ?>
                    <span><?= $isRtl ? 'حفظ ونشر' : 'Save & Publish' ?></span>
                </button>
            </div>
        </div>
    </form>
</div>

<script>
let currentStep = <?= (int)$activeStep ?>;
const totalSteps = 7;

document.addEventListener('DOMContentLoaded', function() {
    goToStep(currentStep, false);
});

function goToStep(stepNum, validateCurrent = true) {
    if (validateCurrent && stepNum > currentStep) {
        if (!validateStep(currentStep)) {
            return;
        }
    }

    if (stepNum < 1 || stepNum > totalSteps) {
        return;
    }

    currentStep = stepNum;
    document.getElementById('current_step').value = currentStep;

    // Show only active panel
    for (let i = 1; i <= totalSteps; i++) {
        const panel = document.getElementById('wizardPanel' + i);
        if (panel) {
            panel.style.display = (i === currentStep) ? 'block' : 'none';
        }
    }

    // Update stepper visual states
    for (let i = 1; i <= totalSteps; i++) {
        const badge = document.getElementById('stepperBadge' + i);
        const title = document.getElementById('stepperTitle' + i);
        const connector = document.getElementById('stepperConnector' + i);
        const numSpan = badge.querySelector('.badge-number');
        const iconSpan = badge.querySelector('.badge-icon');

        if (i < currentStep) {
            // Completed
            badge.style.background = '#ECFDF5';
            badge.style.borderColor = '#10B981';
            badge.style.color = '#059669';
            if (numSpan) numSpan.style.display = 'none';
            if (iconSpan) iconSpan.style.display = 'inline-block';
            if (title) title.style.color = '#065F46';
            if (connector) connector.style.background = '#10B981';
        } else if (i === currentStep) {
            // Active
            badge.style.background = '#184734';
            badge.style.borderColor = '#184734';
            badge.style.color = '#FFFFFF';
            badge.style.boxShadow = '0 0 0 4px rgba(24, 71, 52, 0.2)';
            if (numSpan) numSpan.style.display = 'inline-block';
            if (iconSpan) iconSpan.style.display = 'none';
            if (title) title.style.color = '#184734';
            if (connector) connector.style.background = '#E8E0D2';
        } else {
            // Inactive
            badge.style.background = '#F8FAFC';
            badge.style.borderColor = '#CBD5E1';
            badge.style.color = '#64748B';
            badge.style.boxShadow = 'none';
            if (numSpan) numSpan.style.display = 'inline-block';
            if (iconSpan) iconSpan.style.display = 'none';
            if (title) title.style.color = '#64748B';
            if (connector) connector.style.background = '#E8E0D2';
        }
    }

    // Update bottom navigation buttons
    const btnPrev = document.getElementById('btnPrevStep');
    const btnNext = document.getElementById('btnNextStep');
    const btnPublish = document.getElementById('btnPublishStep');

    if (btnPrev) {
        btnPrev.style.display = (currentStep > 1) ? 'inline-flex' : 'none';
    }

    if (currentStep === totalSteps) {
        if (btnNext) btnNext.style.display = 'none';
        if (btnPublish) btnPublish.style.display = 'inline-flex';
        renderReviewSummary();
    } else {
        if (btnNext) btnNext.style.display = 'inline-flex';
        if (btnPublish) btnPublish.style.display = 'none';
    }

    window.scrollTo({ top: 120, behavior: 'smooth' });
}

function handleStepClick(targetStep) {
    if (targetStep < currentStep) {
        goToStep(targetStep, false);
    } else if (targetStep > currentStep) {
        goToStep(targetStep, true);
    }
}

function nextStep() {
    if (validateStep(currentStep)) {
        goToStep(currentStep + 1, false);
    }
}

function previousStep() {
    if (currentStep > 1) {
        goToStep(currentStep - 1, false);
    }
}

function validateStep(step) {
    let isValid = true;

    if (step === 1) {
        const companyEl = document.getElementById('company_id');
        const nameArEl = document.getElementById('campaign_name_ar');
        const priceEl = document.getElementById('price');

        // Validate Company
        const errCompany = document.getElementById('err_company_id');
        if (!companyEl.value || companyEl.value.trim() === '') {
            showFieldError(companyEl, errCompany, '<?= $isRtl ? "يجب اختيار المنشأة / الشركة المنظمة للحملة." : "Company selection is required." ?>');
            isValid = false;
        } else {
            clearFieldError(companyEl, errCompany);
        }

        // Validate Name AR
        const errNameAr = document.getElementById('err_campaign_name_ar');
        if (!nameArEl.value || nameArEl.value.trim() === '') {
            showFieldError(nameArEl, errNameAr, '<?= $isRtl ? "اسم الحملة باللغة العربية مطلوب." : "Arabic campaign name is required." ?>');
            isValid = false;
        } else {
            clearFieldError(nameArEl, errNameAr);
        }

        // Validate Price if entered
        const errPrice = document.getElementById('err_price');
        if (priceEl && priceEl.value.trim() !== '') {
            const pVal = parseFloat(priceEl.value);
            if (isNaN(pVal) || pVal < 0) {
                showFieldError(priceEl, errPrice, '<?= $isRtl ? "يرجى إدخال سعر صحيح وموجب." : "Please enter a valid positive price." ?>');
                isValid = false;
            } else {
                clearFieldError(priceEl, errPrice);
            }
        }
    }

    return isValid;
}

function showFieldError(inputEl, errorEl, msg) {
    inputEl.classList.add('is-invalid');
    if (errorEl) {
        errorEl.textContent = msg;
        errorEl.style.display = 'block';
    }
    inputEl.focus();
}

function clearFieldError(inputEl, errorEl) {
    inputEl.classList.remove('is-invalid');
    if (errorEl) {
        errorEl.style.display = 'none';
        errorEl.textContent = '';
    }
}

function toggleSection(elementId, isChecked) {
    const el = document.getElementById(elementId);
    if (el) {
        el.style.display = isChecked ? 'block' : 'none';
    }
}

function updateServiceCardStyle(checkbox) {
    const card = checkbox.closest('.service-checkbox-card');
    if (card) {
        if (checkbox.checked) {
            card.style.borderColor = 'var(--admin-emerald, #184734)';
            card.style.background = 'rgba(24, 71, 52, 0.05)';
        } else {
            card.style.borderColor = 'var(--admin-border-subtle, #E8E0D2)';
            card.style.background = 'var(--admin-bg-card, #FFFFFF)';
        }
    }
}

function updateUploadBadge(input, badgeId) {
    const badge = document.getElementById(badgeId);
    if (!badge) return;
    if (input.files && input.files.length > 0) {
        badge.textContent = input.files[0].name;
        badge.style.display = 'inline-flex';
    } else {
        badge.style.display = 'none';
    }
}

function previewCoverImage(input) {
    const container = document.getElementById('coverPreviewContainer');
    const img = document.getElementById('coverPreviewImg');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            img.src = e.target.result;
            container.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function updateGalleryCount(input) {
    const badge = document.getElementById('galleryCountBadge');
    if (input.files && input.files.length > 0) {
        badge.querySelector('span').textContent = '<?= $isRtl ? "تم اختيار " : "Selected " ?>' + input.files.length + '<?= $isRtl ? " صور للمعرض" : " gallery photos" ?>';
        badge.style.display = 'inline-flex';
    } else {
        badge.style.display = 'none';
    }
}

function renderReviewSummary() {
    // 1. Basic Info
    const compSelect = document.getElementById('company_id');
    const compText = compSelect.options[compSelect.selectedIndex] ? compSelect.options[compSelect.selectedIndex].text : '-';
    const catSelect = document.getElementById('category_id');
    const catText = catSelect.options[catSelect.selectedIndex] ? catSelect.options[catSelect.selectedIndex].text : '-';
    const nameAr = document.getElementById('campaign_name_ar').value || '-';
    const nameEn = document.getElementById('campaign_name_en').value || '-';
    const season = document.getElementById('season_year').value || '-';
    const price = document.getElementById('price').value ? (document.getElementById('price').value + ' <?= $isRtl ? "ر.س" : "SAR" ?>') : '-';
    const citySelect = document.getElementById('city');
    const cityText = citySelect.options[citySelect.selectedIndex] ? citySelect.options[citySelect.selectedIndex].text : '-';
    const permit = document.getElementById('permit_number').value || '-';

    document.getElementById('summary_step1').innerHTML = `
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.5rem;">
            <div><strong><?= $isRtl ? "المنشأة:" : "Company:" ?></strong> ${escapeHtml(compText)}</div>
            <div><strong><?= $isRtl ? "التصنيف:" : "Category:" ?></strong> ${escapeHtml(catText)}</div>
            <div><strong><?= $isRtl ? "اسم الحملة (عربي):" : "Name (AR):" ?></strong> ${escapeHtml(nameAr)}</div>
            <div><strong><?= $isRtl ? "اسم الحملة (إنجليزي):" : "Name (EN):" ?></strong> ${escapeHtml(nameEn)}</div>
            <div><strong><?= $isRtl ? "الموسم:" : "Season:" ?></strong> ${escapeHtml(season)}</div>
            <div><strong><?= $isRtl ? "السعر:" : "Price:" ?></strong> ${escapeHtml(price)}</div>
            <div><strong><?= $isRtl ? "مدينة التجمع:" : "Departure City:" ?></strong> ${escapeHtml(cityText)}</div>
            <div><strong><?= $isRtl ? "رقم التصريح:" : "Permit #:" ?></strong> ${escapeHtml(permit)}</div>
        </div>
    `;

    // 2. Housing
    const hasHousing = document.getElementById('has_housing').checked;
    if (hasHousing) {
        const hlSelect = document.getElementById('housing_location_id');
        const hlText = hlSelect.options[hlSelect.selectedIndex] ? hlSelect.options[hlSelect.selectedIndex].text : '-';
        const hName = document.getElementById('accommodation_name').value || '-';
        const hType = document.getElementById('accommodation_type').value || 'hotel';
        const rType = document.getElementById('room_type').value || '-';
        const rCap = document.getElementById('room_capacity').value || '-';
        const dist = document.getElementById('distance_from_relevant_site').value || '-';
        document.getElementById('summary_step2').innerHTML = `
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.5rem;">
                <div><strong><?= $isRtl ? "الحالة:" : "Status:" ?></strong> <span class="admin-badge admin-badge-emerald"><?= $isRtl ? "مشمول" : "Included" ?></span></div>
                <div><strong><?= $isRtl ? "الفندق / المخيم:" : "Hotel/Camp:" ?></strong> ${escapeHtml(hName)}</div>
                <div><strong><?= $isRtl ? "الموقع:" : "Location:" ?></strong> ${escapeHtml(hlText)}</div>
                <div><strong><?= $isRtl ? "النوع:" : "Type:" ?></strong> ${escapeHtml(hType)}</div>
                <div><strong><?= $isRtl ? "الغرفة:" : "Room:" ?></strong> ${escapeHtml(rType)} (<?= $isRtl ? "سعة" : "Cap:" ?> ${escapeHtml(rCap)})</div>
                <div><strong><?= $isRtl ? "المسافة:" : "Distance:" ?></strong> ${escapeHtml(dist)}</div>
            </div>
        `;
    } else {
        document.getElementById('summary_step2').innerHTML = '<span style="color: var(--admin-text-muted);"><?= $isRtl ? "تم استبعاد بيانات السكن من هذه الحملة." : "Housing excluded." ?></span>';
    }

    // 3. Transportation
    const hasTrans = document.getElementById('has_transportation').checked;
    if (hasTrans) {
        const tmSelect = document.getElementById('transport_mode_id');
        const tmText = tmSelect.options[tmSelect.selectedIndex] ? tmSelect.options[tmSelect.selectedIndex].text : '-';
        const tOrigin = document.getElementById('transport_origin').value || '-';
        const tDest = document.getElementById('transport_destination').value || '-';
        const tVehicle = document.getElementById('transport_vehicle_type').value || '-';
        const tInc = document.getElementById('transport_included_in_price').checked ? '<?= $isRtl ? "مشمول في السعر" : "Included" ?>' : '<?= $isRtl ? "غير مشمول" : "Not included" ?>';
        document.getElementById('summary_step3').innerHTML = `
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.5rem;">
                <div><strong><?= $isRtl ? "الحالة:" : "Status:" ?></strong> <span class="admin-badge admin-badge-emerald"><?= $isRtl ? "مشمول" : "Included" ?></span></div>
                <div><strong><?= $isRtl ? "وسيلة النقل:" : "Mode:" ?></strong> ${escapeHtml(tmText)}</div>
                <div><strong><?= $isRtl ? "المسار:" : "Route:" ?></strong> <?= $isRtl ? "من" : "From" ?> ${escapeHtml(tOrigin)} <?= $isRtl ? "إلى" : "to" ?> ${escapeHtml(tDest)}</div>
                <div><strong><?= $isRtl ? "المركبة:" : "Vehicle:" ?></strong> ${escapeHtml(tVehicle)}</div>
                <div><strong><?= $isRtl ? "التكلفة:" : "Cost:" ?></strong> ${escapeHtml(tInc)}</div>
            </div>
        `;
    } else {
        document.getElementById('summary_step3').innerHTML = '<span style="color: var(--admin-text-muted);"><?= $isRtl ? "تم استبعاد بيانات النقل من هذه الحملة." : "Transportation excluded." ?></span>';
    }

    // 4. Meals
    const hasMeals = document.getElementById('has_meals').checked;
    if (hasMeals) {
        const mtSelect = document.getElementById('meal_type_id');
        const mtText = mtSelect.options[mtSelect.selectedIndex] ? mtSelect.options[mtSelect.selectedIndex].text : '-';
        const mCat = document.getElementById('meal_category').value || '-';
        const mTitle = document.getElementById('meal_name_ar').value || '-';
        const mTime = document.getElementById('meal_serving_time').value || '-';
        const mInc = document.getElementById('meal_included_in_price').checked ? '<?= $isRtl ? "مشمول في السعر" : "Included" ?>' : '<?= $isRtl ? "غير مشمول" : "Not included" ?>';
        document.getElementById('summary_step4').innerHTML = `
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.5rem;">
                <div><strong><?= $isRtl ? "الحالة:" : "Status:" ?></strong> <span class="admin-badge admin-badge-emerald"><?= $isRtl ? "مشمول" : "Included" ?></span></div>
                <div><strong><?= $isRtl ? "نوع الوجبة:" : "Meal Type:" ?></strong> ${escapeHtml(mtText)} (${escapeHtml(mCat)})</div>
                <div><strong><?= $isRtl ? "عنوان الباقة:" : "Title:" ?></strong> ${escapeHtml(mTitle)}</div>
                <div><strong><?= $isRtl ? "مواعيد التقديم:" : "Serving:" ?></strong> ${escapeHtml(mTime)}</div>
                <div><strong><?= $isRtl ? "التكلفة:" : "Cost:" ?></strong> ${escapeHtml(tInc)}</div>
            </div>
        `;
    } else {
        document.getElementById('summary_step4').innerHTML = '<span style="color: var(--admin-text-muted);"><?= $isRtl ? "تم استبعاد بيانات الإعاشة من هذه الحملة." : "Catering excluded." ?></span>';
    }

    // 5. Services
    const checkedServices = document.querySelectorAll('input[name="services[]"]:checked');
    if (checkedServices.length > 0) {
        let srvHtml = '<div style="display: flex; flex-wrap: wrap; gap: 0.4rem;">';
        checkedServices.forEach(cb => {
            const card = cb.closest('.service-checkbox-card');
            const name = card ? card.querySelector('div div').textContent.trim() : 'خدمة';
            srvHtml += `<span class="admin-badge admin-badge-emerald" style="padding: 0.3rem 0.6rem; border-radius: 6px;">${escapeHtml(name)}</span>`;
        });
        srvHtml += '</div>';
        document.getElementById('summary_step5').innerHTML = srvHtml;
    } else {
        document.getElementById('summary_step5').innerHTML = '<span style="color: var(--admin-text-muted);"><?= $isRtl ? "لم يتم تحديد أي خدمات إضافية." : "No additional services selected." ?></span>';
    }

    // 6. Media
    const coverFile = document.getElementById('cover_image').files;
    const galleryFiles = document.getElementById('gallery_images').files;
    const coverStatus = (coverFile && coverFile.length > 0) ? '<?= $isRtl ? "تم تحديد صورة غلاف جديدة" : "Cover selected" ?>' : '<?= $isRtl ? "لم يتم اختيار صورة غلاف جديدة" : "No new cover" ?>';
    const galleryStatus = (galleryFiles && galleryFiles.length > 0) ? (`<?= $isRtl ? "تم تحديد " : "Selected " ?>${galleryFiles.length}<?= $isRtl ? " صور للمعرض" : " gallery photos" ?>`) : '<?= $isRtl ? "لم يتم تحديد صور جديدة للمعرض" : "No new gallery photos" ?>';
    document.getElementById('summary_step6').innerHTML = `
        <div><strong><?= $isRtl ? "الغلاف:" : "Cover:" ?></strong> ${escapeHtml(coverStatus)}</div>
        <div><strong><?= $isRtl ? "المعرض:" : "Gallery:" ?></strong> ${escapeHtml(galleryStatus)}</div>
    `;
}

function escapeHtml(text) {
    if (!text) return '';
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.toString().replace(/[&<>"']/g, function(m) { return map[m]; });
}

function submitDraft() {
    // Basic validation
    if (!validateStep(1)) {
        goToStep(1, false);
        return;
    }
    document.getElementById('visibility_status').value = 'draft';
    document.getElementById('current_step').value = currentStep;
    document.getElementById('adminCampaignWizardForm').submit();
}

function submitPublish() {
    // Full validation
    if (!validateStep(1)) {
        goToStep(1, false);
        return;
    }
    document.getElementById('visibility_status').value = 'published';
    document.getElementById('current_step').value = 7;
    document.getElementById('adminCampaignWizardForm').submit();
}
</script>

<?php require_once dirname(__DIR__) . '/includes/layout-end.php'; ?>
