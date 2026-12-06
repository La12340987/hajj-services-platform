<?php
declare(strict_types=1);

namespace HajjPlatform\Services;

use HajjPlatform\Repositories\AdminCampaignRepository;

class AdminCampaignService extends BaseService
{
    private AdminCampaignRepository $repository;

    public function __construct(?AdminCampaignRepository $repository = null)
    {
        $this->repository = $repository ?? new AdminCampaignRepository();
    }

    /**
     * Get complete dataset for the Admin Campaign Management page.
     *
     * @param array<string, mixed> $filters
     * @param int $page
     * @param int $perPage
     * @return array<string, mixed>
     */
    public function getCampaignManagementData(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $counts = $this->repository->getCounts();
        $categories = $this->repository->getCategories();
        $pagination = $this->repository->paginate($filters, $page, $perPage);

        return [
            'counts'     => $counts,
            'categories' => $categories,
            'campaigns'  => $pagination['items'],
            'total'      => $pagination['total'],
            'page'       => $pagination['page'],
            'perPage'    => $pagination['perPage'],
            'totalPages' => $pagination['totalPages'],
            'filters'    => $filters,
        ];
    }

    /**
     * Canonical Campaign Verification Action.
     */
    public function verifyCampaign(
        int $campaignId,
        ?string $notes,
        int $adminUserId,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): bool {
        return $this->repository->verifyCampaign($campaignId, $notes, $adminUserId, $ipAddress, $userAgent);
    }

    /**
     * Permanent Campaign Deletion.
     */
    public function deleteCampaignPermanently(
        int $campaignId,
        int $adminUserId,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): array {
        return $this->repository->deleteCampaignPermanently($campaignId, $adminUserId, $ipAddress, $userAgent);
    }

    /**
     * Create Campaign with associated dependencies, media, and documents by Administrator.
     *
     * @param array<string, mixed> $input Form inputs
     * @param array<string, mixed> $files Uploaded files ($_FILES)
     * @param int $adminUserId
     * @param string|null $ipAddress
     * @param string|null $userAgent
     * @return array{success: bool, message?: string, campaign_id?: int, errors?: array}
     */
    public function createCampaign(
        array $input,
        array $files,
        int $adminUserId,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): array {
        // 1. Basic validation
        $errors = [];
        $nameAr = trim((string)($input['campaign_name_ar'] ?? ''));
        if ($nameAr === '') {
            $errors['campaign_name_ar'] = 'اسم الحملة باللغة العربية مطلوب.';
        } elseif (mb_strlen($nameAr) > 255) {
            $errors['campaign_name_ar'] = 'اسم الحملة بالعربية يجب ألا يتجاوز 255 حرفاً.';
        }

        $companyId = (int)($input['company_id'] ?? 0);
        if ($companyId <= 0) {
            $errors['company_id'] = 'يجب اختيار المنشأة / الشركة المنظمة للحملة.';
        }

        if (!empty($input['price']) && (!is_numeric($input['price']) || (float)$input['price'] < 0)) {
            $errors['price'] = 'يرجى إدخال سعر صحيح وموجب.';
        }

        if (!empty($errors)) {
            return ['success' => false, 'message' => 'يرجى تصحيح الأخطاء في النموذج.', 'errors' => $errors];
        }

        // 2. Delegate creation to repository (handles transaction & relational data)
        $result = $this->repository->createCampaignByAdmin($input, $adminUserId, $ipAddress, $userAgent);
        if (!$result['success'] || empty($result['campaign_id'])) {
            return $result;
        }

        $campaignId = (int)$result['campaign_id'];
        $submissionId = (int)($result['submission_id'] ?? 0);
        $housingIds = $result['housing_ids'] ?? [];
        $transportIds = $result['transport_ids'] ?? [];
        $mealIds = $result['meal_ids'] ?? [];

        // 3. Media Uploads
        $mediaService = new MediaService();

        // 3a. Cover image
        if (isset($files['cover_image']) && is_array($files['cover_image']) && ($files['cover_image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $mediaService->handleUpload(
                $campaignId,
                'campaign',
                $campaignId,
                'cover',
                $files['cover_image'],
                ['alt_ar' => $nameAr, 'alt_en' => (string)($input['campaign_name_en'] ?? $nameAr)],
                $adminUserId,
                true
            );
        }

        // 3b. Gallery images
        if (isset($files['gallery_images']) && is_array($files['gallery_images']['name'] ?? null)) {
            $names = (array)$files['gallery_images']['name'];
            $types = (array)$files['gallery_images']['type'];
            $tmpNames = (array)$files['gallery_images']['tmp_name'];
            $errorsArr = (array)$files['gallery_images']['error'];
            $sizes = (array)$files['gallery_images']['size'];

            for ($i = 0; $i < count($names); $i++) {
                if (($errorsArr[$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                    $singleFile = [
                        'name'     => $names[$i],
                        'type'     => $types[$i] ?? 'image/jpeg',
                        'tmp_name' => $tmpNames[$i],
                        'error'    => $errorsArr[$i],
                        'size'     => $sizes[$i] ?? 0,
                    ];
                    $mediaService->handleUpload(
                        $campaignId,
                        'campaign',
                        $campaignId,
                        'gallery',
                        $singleFile,
                        ['alt_ar' => $nameAr],
                        $adminUserId,
                        false
                    );
                }
            }
        }

        // 3c. Housing image
        if (!empty($housingIds) && isset($files['housing_image']) && ($files['housing_image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $mediaService->handleUpload(
                $campaignId,
                'campaign_housing',
                $housingIds[0],
                'housing',
                $files['housing_image'],
                ['alt_ar' => 'صورة السكن'],
                $adminUserId,
                false
            );
        }

        // 3d. Transport image
        if (!empty($transportIds) && isset($files['transport_image']) && ($files['transport_image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $mediaService->handleUpload(
                $campaignId,
                'campaign_transportation',
                $transportIds[0],
                'transportation',
                $files['transport_image'],
                ['alt_ar' => 'صورة النقل'],
                $adminUserId,
                false
            );
        }

        // 3e. Meal image
        if (!empty($mealIds) && isset($files['meal_image']) && ($files['meal_image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $mediaService->handleUpload(
                $campaignId,
                'campaign_meal',
                $mealIds[0],
                'meal',
                $files['meal_image'],
                ['alt_ar' => 'صورة الإعاشة'],
                $adminUserId,
                false
            );
        }

        // 4. Document attachment
        if ($submissionId > 0 && isset($files['document_file']) && ($files['document_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $docType = (string)($input['document_type'] ?? 'hajj_permit_copy');
            $this->repository->attachDocument($submissionId, $docType, $files['document_file']);
        }

        return [
            'success'     => true,
            'campaign_id' => $campaignId,
            'message'     => 'تم إنشاء الحملة بنجاح.'
        ];
    }
}
