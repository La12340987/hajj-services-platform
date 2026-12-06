<?php
declare(strict_types=1);

namespace HajjPlatform\Services;

use HajjPlatform\Repositories\AdminServiceRepository;

class AdminServiceCatalogService extends BaseService
{
    private AdminServiceRepository $repo;

    public function __construct(?AdminServiceRepository $repo = null)
    {
        $this->repo = $repo ?? new AdminServiceRepository();
    }

    public function getListingData(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $counts = $this->repo->getCounts();
        $paginated = $this->repo->paginate($filters, $page, $perPage);
        return [
            'counts'     => $counts,
            'services'   => $paginated['items'],
            'total'      => $paginated['total'],
            'page'       => $paginated['page'],
            'perPage'    => $paginated['perPage'],
            'totalPages' => $paginated['totalPages'],
        ];
    }

    public function getDetails(int $id): ?array
    {
        $service = $this->repo->findById($id);
        if (!$service) {
            return null;
        }
        $service['linked_campaigns'] = $this->repo->getLinkedCampaigns($id);
        return $service;
    }

    public function createService(array $input, int $adminUserId, ?string $ip = null, ?string $ua = null): array
    {
        $validation = $this->validate($input, null);
        if (!$validation['valid']) {
            return ['success' => false, 'errors' => $validation['errors']];
        }

        $res = $this->repo->create($validation['data'], $adminUserId, $ip, $ua);
        if (!$res['success']) {
            return ['success' => false, 'errors' => ['general' => $res['error'] ?? 'Failed to create service.']];
        }
        return $res;
    }

    public function updateService(int $id, array $input, int $adminUserId, ?string $ip = null, ?string $ua = null): array
    {
        $validation = $this->validate($input, $id);
        if (!$validation['valid']) {
            return ['success' => false, 'errors' => $validation['errors']];
        }

        $res = $this->repo->update($id, $validation['data'], $adminUserId, $ip, $ua);
        if (!$res['success']) {
            return ['success' => false, 'errors' => ['general' => $res['error'] ?? 'Failed to update service.']];
        }
        return $res;
    }

    public function toggleActive(int $id, bool $active, int $adminUserId, ?string $ip = null, ?string $ua = null): array
    {
        return $this->repo->setActive($id, $active, $adminUserId, $ip, $ua);
    }

    public function deleteService(int $id, int $adminUserId, ?string $ip = null, ?string $ua = null): array
    {
        return $this->repo->delete($id, $adminUserId, $ip, $ua);
    }

    private function validate(array $input, ?int $excludeId): array
    {
        $errors = [];

        $code = strtolower(trim((string)($input['code'] ?? '')));
        $nameAr = trim((string)($input['name_ar'] ?? ''));
        $nameEn = trim((string)($input['name_en'] ?? ''));
        $descAr = trim((string)($input['description_ar'] ?? ''));
        $descEn = trim((string)($input['description_en'] ?? ''));
        $category = trim((string)($input['category'] ?? 'general'));
        $icon = trim((string)($input['icon'] ?? ''));
        $isActive = isset($input['is_active']) ? ((string)$input['is_active'] === '1' || $input['is_active'] === true ? 1 : 0) : 1;

        if ($code === '') {
            // Auto-derive clean slug code from English name if left empty
            $derived = preg_replace('/[^a-z0-9]+/', '_', strtolower($nameEn));
            $code = trim((string)$derived, '_');
        }

        if ($code === '' || !preg_match('/^[a-z0-9_]{2,50}$/', $code)) {
            $errors['code'] = 'الرمز التعريفي يجب أن يتكون من أحرف إنجليزية صغيرة وأرقام أو (_) فقط (2-50 حرفاً).';
        } elseif ($this->repo->codeExists($code, $excludeId)) {
            $errors['code'] = 'الرمز التعريفي مستخدم لخدمة أخرى مسبقاً.';
        }

        if ($nameAr === '' || mb_strlen($nameAr) > 150) {
            $errors['name_ar'] = 'اسم الخدمة بالعربية مطلوب ولا يتجاوز 150 حرفاً.';
        }
        if ($nameEn === '' || mb_strlen($nameEn) > 150) {
            $errors['name_en'] = 'اسم الخدمة بالإنجليزية مطلوب ولا يتجاوز 150 حرفاً.';
        }
        if (empty($errors['name_ar']) && empty($errors['name_en']) && $this->repo->nameExists($nameAr, $nameEn, $excludeId)) {
            $errors['name_ar'] = 'توجد خدمة مسجلة بنفس الاسم العربي أو الإنجليزي مسبقاً.';
        }

        if (!in_array($category, AdminServiceRepository::ALLOWED_CATEGORIES, true)) {
            $errors['category'] = 'تصنيف الخدمة المختار غير صالح.';
        }

        if ($icon !== '' && !preg_match('/^[a-z0-9\-]{1,50}$/', $icon)) {
            $errors['icon'] = 'اسم الأيقونة غير صالح.';
        }

        return [
            'valid'  => empty($errors),
            'errors' => $errors,
            'data'   => [
                'code'           => $code,
                'name_ar'        => $nameAr,
                'name_en'        => $nameEn,
                'description_ar' => $descAr !== '' ? $descAr : null,
                'description_en' => $descEn !== '' ? $descEn : null,
                'category'       => $category,
                'icon'           => $icon !== '' ? $icon : null,
                'is_active'      => $isActive,
            ],
        ];
    }
}
