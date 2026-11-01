<?php
declare(strict_types=1);

namespace HajjPlatform\Services;

use HajjPlatform\Repositories\AdminUserRepository;

class AdminUserService extends BaseService
{
    private AdminUserRepository $repository;

    public function __construct(?AdminUserRepository $repository = null)
    {
        $this->repository = $repository ?? new AdminUserRepository();
    }

    /**
     * Get complete dataset for the Admin Users Management page.
     *
     * @param array<string, mixed> $filters
     * @param int $page
     * @param int $perPage
     * @return array<string, mixed>
     */
    public function getUsersManagementData(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $counts = $this->repository->getCounts();
        $companies = $this->repository->getCompaniesList();
        $pagination = $this->repository->paginate($filters, $page, $perPage);

        return [
            'counts'     => $counts,
            'companies'  => $companies,
            'users'      => $pagination['items'],
            'total'      => $pagination['total'],
            'page'       => $pagination['page'],
            'perPage'    => $pagination['perPage'],
            'totalPages' => $pagination['totalPages'],
            'filters'    => $filters,
        ];
    }

    /**
     * Get single user record details.
     *
     * @param int $id
     * @return array<string, mixed>|null
     */
    public function getUserById(int $id): ?array
    {
        return $this->repository->findById($id);
    }

    /**
     * Get audit log history for a specific user.
     *
     * @param int $userId
     * @return array<int, array<string, mixed>>
     */
    public function getAuditHistory(int $userId): array
    {
        return $this->repository->getAuditLogsForUser($userId);
    }

    /**
     * Toggle user account status (suspend / reactivate) with strict safeguards:
     * 1. Self-suspension is strictly forbidden to protect active session.
     * 2. Last active administrator suspension is forbidden to prevent platform lockout.
     * 3. Full immutable audit trail is logged.
     *
     * @param int $targetUserId
     * @param int $adminUserId
     * @param string|null $ipAddress
     * @param string|null $userAgent
     * @return array{success: bool, message: string, new_status?: int}
     */
    public function toggleUserStatus(
        int $targetUserId,
        int $adminUserId,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): array {
        if ($targetUserId <= 0) {
            return [
                'success' => false,
                'message' => 'معرف المستخدم غير صالح / Invalid user ID',
            ];
        }

        // Safeguard 1: Disallow self-suspension
        if ($targetUserId === $adminUserId) {
            return [
                'success' => false,
                'message' => 'لا يمكنك تعليق حسابك الحالي المسجل به لحماية وصول الإدارة / You cannot suspend your own active administrator account',
            ];
        }

        $targetUser = $this->repository->findById($targetUserId);
        if (!$targetUser) {
            return [
                'success' => false,
                'message' => 'المستخدم غير موجود في النظام / User not found',
            ];
        }

        $currentStatus = (int)($targetUser['is_active'] ?? 1);
        $newStatus = ($currentStatus === 1) ? 0 : 1;

        // Safeguard 2: Prevent last-active-admin lockout
        if ($newStatus === 0 && ($targetUser['role_code'] ?? '') === 'admin') {
            $remainingAdmins = $this->repository->getActiveAdminCount($targetUserId);
            if ($remainingAdmins <= 0) {
                return [
                    'success' => false,
                    'message' => 'لا يمكن تعليق حساب المدير الأخير النشط لتجنب فقدان الوصول إلى المنظومة / Cannot suspend the last active system administrator',
                ];
            }
        }

        $success = $this->repository->updateStatus(
            $targetUserId,
            $newStatus,
            $adminUserId,
            $ipAddress,
            $userAgent
        );

        if ($success) {
            $msg = ($newStatus === 1)
                ? 'تمت إعادة تفعيل حساب المستخدم بنجاح / User account reactivated successfully'
                : 'تم تعليق حساب المستخدم بنجاح / User account suspended successfully';

            return [
                'success'    => true,
                'message'    => $msg,
                'new_status' => $newStatus,
            ];
        }

        return [
            'success' => false,
            'message' => 'حدث خطأ أثناء تحديث حالة الحساب / Failed to update account status',
        ];
    }

    /**
     * Canonical metadata for roles (Arabic, English, CSS badge class).
     *
     * @return array<string, array{ar: string, en: string, class: string}>
     */
    public static function getRoleMetadata(): array
    {
        return [
            'pilgrim' => [
                'ar'    => 'حاج / مستخدم',
                'en'    => 'Pilgrim / Visitor',
                'class' => 'role-badge-pilgrim',
            ],
            'campaign_representative' => [
                'ar'    => 'ممثل حملة',
                'en'    => 'Campaign Representative',
                'class' => 'role-badge-representative',
            ],
            'admin' => [
                'ar'    => 'مدير النظام',
                'en'    => 'Administrator',
                'class' => 'role-badge-admin',
            ],
        ];
    }
}
