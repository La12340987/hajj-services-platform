<?php
declare(strict_types=1);

namespace HajjPlatform\Services;

use HajjPlatform\Repositories\AdminCampaignCategoryRepository;
use HajjPlatform\Lang\I18n;

class AdminCampaignCategoryService extends BaseService
{
    private AdminCampaignCategoryRepository $repository;

    public function __construct(?AdminCampaignCategoryRepository $repository = null)
    {
        $this->repository = $repository ?? new AdminCampaignCategoryRepository();
    }

    /**
     * Get all categories with campaign usage counts.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAllCategories(): array
    {
        return $this->repository->getAllWithCounts();
    }

    /**
     * Get category by ID.
     *
     * @param int $id
     * @return array<string, mixed>|null
     */
    public function getCategory(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        return $this->repository->findById($id);
    }

    /**
     * Validate and create a new category.
     *
     * @param array<string, mixed> $input
     * @return array{success: bool, id: int|null, errors: array<string, string>, message: string}
     */
    public function createCategory(array $input): array
    {
        $errors = $this->validateInput($input);

        if (!empty($errors)) {
            return [
                'success' => false,
                'id'      => null,
                'errors'  => $errors,
                'message' => I18n::trans('campaign_categories.err_validation') ?: 'Validation failed',
            ];
        }

        $code = $this->resolveCode($input['code'] ?? '', $input['name_en'] ?? '', $input['name_ar'] ?? '');

        // Check code uniqueness
        if ($this->repository->findByCode($code) !== null) {
            $code = $code . '-' . substr(bin2hex(random_bytes(2)), 0, 4);
        }

        $createData = [
            'code'           => $code,
            'name_ar'        => trim((string)($input['name_ar'] ?? '')),
            'name_en'        => trim((string)($input['name_en'] ?? '')),
            'description_ar' => trim((string)($input['description_ar'] ?? '')),
            'description_en' => trim((string)($input['description_en'] ?? '')),
            'sort_order'     => (int)($input['sort_order'] ?? 0),
            'is_active'      => isset($input['is_active']) ? ((int)$input['is_active'] ? 1 : 0) : 1,
        ];

        $newId = $this->repository->create($createData);

        if ($newId > 0) {
            return [
                'success' => true,
                'id'      => $newId,
                'errors'  => [],
                'message' => I18n::trans('campaign_categories.success_created'),
            ];
        }

        return [
            'success' => false,
            'id'      => null,
            'errors'  => ['general' => 'Database insert error'],
            'message' => 'Failed to create campaign category.',
        ];
    }

    /**
     * Validate and update an existing category.
     *
     * @param int $id
     * @param array<string, mixed> $input
     * @return array{success: bool, errors: array<string, string>, message: string}
     */
    public function updateCategory(int $id, array $input): array
    {
        if ($id <= 0) {
            return [
                'success' => false,
                'errors'  => ['id' => I18n::trans('campaign_categories.err_invalid_id')],
                'message' => I18n::trans('campaign_categories.err_invalid_id'),
            ];
        }

        $existing = $this->repository->findById($id);
        if (!$existing) {
            return [
                'success' => false,
                'errors'  => ['id' => I18n::trans('campaign_categories.err_invalid_id')],
                'message' => I18n::trans('campaign_categories.err_invalid_id'),
            ];
        }

        $errors = $this->validateInput($input, $id);

        if (!empty($errors)) {
            return [
                'success' => false,
                'errors'  => $errors,
                'message' => I18n::trans('campaign_categories.err_validation') ?: 'Validation failed',
            ];
        }

        $code = !empty($input['code'])
            ? $this->resolveCode($input['code'], $input['name_en'] ?? '', $input['name_ar'] ?? '', $id)
            : $existing['code'];

        $updateData = [
            'code'           => $code,
            'name_ar'        => trim((string)($input['name_ar'] ?? '')),
            'name_en'        => trim((string)($input['name_en'] ?? '')),
            'description_ar' => trim((string)($input['description_ar'] ?? '')),
            'description_en' => trim((string)($input['description_en'] ?? '')),
            'sort_order'     => (int)($input['sort_order'] ?? 0),
            'is_active'      => isset($input['is_active']) ? ((int)$input['is_active'] ? 1 : 0) : (int)$existing['is_active'],
        ];

        $updated = $this->repository->update($id, $updateData);

        return [
            'success' => $updated,
            'errors'  => $updated ? [] : ['general' => 'Database update error'],
            'message' => $updated ? I18n::trans('campaign_categories.success_updated') : 'Failed to update category.',
        ];
    }

    /**
     * Toggle active/inactive status.
     *
     * @param int $id
     * @param bool $isActive
     * @return array{success: bool, message: string}
     */
    public function toggleStatus(int $id, bool $isActive): array
    {
        if ($id <= 0) {
            return ['success' => false, 'message' => I18n::trans('campaign_categories.err_invalid_id')];
        }

        $success = $this->repository->toggleActive($id, $isActive);
        $msgKey = $isActive ? 'campaign_categories.success_activated' : 'campaign_categories.success_deactivated';

        return [
            'success' => $success,
            'message' => I18n::trans($msgKey),
        ];
    }

    /**
     * Safe Delete: Block deletion if referenced by existing campaigns or if
     * detaching linked historical participations would cause a uniqueness conflict.
     *
     * @param int $id
     * @return array{success: bool, message: string, blocked: bool, conflict?: bool}
     */
    public function deleteCategory(int $id): array
    {
        if ($id <= 0) {
            return ['success' => false, 'message' => I18n::trans('campaign_categories.err_invalid_id'), 'blocked' => false];
        }

        $res = $this->repository->deleteSafely($id);

        if (!$res['success']) {
            if (($res['reason'] ?? '') === 'campaigns_in_use') {
                return [
                    'success' => false,
                    'message' => I18n::trans('campaign_categories.cannot_delete_used'),
                    'blocked' => true,
                ];
            }
            if (($res['reason'] ?? '') === 'participation_conflict') {
                return [
                    'success'  => false,
                    'message'  => I18n::trans('campaign_categories.cannot_delete_participation_conflict'),
                    'blocked'  => true,
                    'conflict' => true,
                ];
            }
            return [
                'success' => false,
                'message' => 'Failed to delete category.',
                'blocked' => (bool)($res['blocked'] ?? false),
            ];
        }

        return [
            'success' => true,
            'message' => I18n::trans('campaign_categories.success_deleted'),
            'blocked' => false,
        ];
    }

    /**
     * Validate category form input.
     *
     * @param array<string, mixed> $input
     * @param int|null $excludeId
     * @return array<string, string>
     */
    private function validateInput(array $input, ?int $excludeId = null): array
    {
        $errors = [];
        $nameAr = trim((string)($input['name_ar'] ?? ''));
        $nameEn = trim((string)($input['name_en'] ?? ''));
        $code = trim((string)($input['code'] ?? ''));

        // 1. Required Arabic name
        if ($nameAr === '') {
            $errors['name_ar'] = I18n::trans('campaign_categories.err_name_ar_required');
        } elseif (mb_strlen($nameAr, 'UTF-8') > 150) {
            $errors['name_ar'] = I18n::trans('campaign_categories.err_name_ar_length') ?: 'اسم التصنيف يجب ألا يتجاوز 150 حرفاً.';
        } else {
            // Check duplicate Arabic name
            $dupAr = $this->repository->findByNameAr($nameAr, $excludeId);
            if ($dupAr !== null) {
                $errors['name_ar'] = I18n::trans('campaign_categories.err_name_ar_exists');
            }
        }

        // 2. Required English name (Bilingual platform requirement & DB NOT NULL constraint)
        if ($nameEn === '') {
            $errors['name_en'] = I18n::trans('campaign_categories.err_name_en_required');
        } elseif (mb_strlen($nameEn, 'UTF-8') > 150) {
            $errors['name_en'] = I18n::trans('campaign_categories.err_name_en_length') ?: 'English name must not exceed 150 characters.';
        }

        // 3. Code validation if provided
        if ($code !== '') {
            if (!preg_match('/^[a-z0-9_-]+$/i', $code)) {
                $errors['code'] = 'الرمز التعريفي يجب أن يحتوي على أحرف إنجليزية وأرقام وشرطات فقط.';
            } elseif (strlen($code) > 50) {
                $errors['code'] = 'الرمز التعريفي يجب ألا يتجاوز 50 حرفاً.';
            } else {
                $dupCode = $this->repository->findByCode(strtolower($code), $excludeId);
                if ($dupCode !== null) {
                    $errors['code'] = I18n::trans('campaign_categories.err_code_exists');
                }
            }
        }

        return $errors;
    }

    /**
     * Resolve or generate a unique category code.
     */
    private function resolveCode(string $rawCode, string $nameEn, string $nameAr, ?int $excludeId = null): string
    {
        $base = strtolower(trim($rawCode));
        if ($base === '' && $nameEn !== '') {
            $base = strtolower(trim(preg_replace('/[^A-Za-z0-9_-]+/', '-', $nameEn), '-_'));
        }
        if ($base === '' && $nameAr !== '') {
            // Fallback unique hash-based slug
            $base = 'cat-' . substr(md5($nameAr . microtime()), 0, 8);
        }
        if ($base === '') {
            $base = 'cat-' . substr(bin2hex(random_bytes(4)), 0, 8);
        }

        // Truncate to 40 chars to allow numeric suffix if needed
        $base = substr($base, 0, 40);

        $candidate = $base;
        $suffix = 1;
        while ($this->repository->findByCode($candidate, $excludeId) !== null) {
            $candidate = $base . '-' . (++$suffix);
        }

        return $candidate;
    }
}

