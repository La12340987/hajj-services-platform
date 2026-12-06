<?php
declare(strict_types=1);

namespace HajjPlatform\Controllers;

use HajjPlatform\Core\Request;
use HajjPlatform\Core\Response;
use HajjPlatform\Repositories\NotificationRepository;

class NotificationApiController
{
    private NotificationRepository $notificationRepo;

    public function __construct(?NotificationRepository $notificationRepo = null)
    {
        $this->notificationRepo = $notificationRepo ?? new NotificationRepository();
    }

    /**
     * GET /api/v1/notifications
     * Query params:
     *   - status: all | unread | read (default: all)
     *   - type: optional type filter
     *   - page: integer (default: 1)
     *   - per_page: integer (default: 20)
     */
    public function index(Request $request): Response
    {
        $userId = $request->getUserId();
        if (!$userId) {
            return json_error('Unauthenticated', 401);
        }

        $status = (string)($request->getQuery('status') ?? 'all');
        $page = max(1, (int)($request->getQuery('page') ?? 1));
        $perPage = max(1, min(50, (int)($request->getQuery('per_page') ?? 20)));

        $filters = ['status' => $status];
        if ($request->getQuery('type')) {
            $filters['type'] = (string)$request->getQuery('type');
        }

        $result = $this->notificationRepo->getPaginated($userId, $filters, $page, $perPage);
        $result['unread_count'] = $this->notificationRepo->getUnreadCount($userId);

        return json_success($result, 'Notifications retrieved successfully');
    }

    /**
     * GET /api/v1/notifications/unread-count
     */
    public function unreadCount(Request $request): Response
    {
        $userId = $request->getUserId();
        if (!$userId) {
            return json_error('Unauthenticated', 401);
        }

        $count = $this->notificationRepo->getUnreadCount($userId);

        return json_success([
            'unread_count' => $count
        ], 'Unread count retrieved successfully');
    }

    /**
     * POST /api/v1/notifications/{id}/read
     */
    public function markRead(Request $request, array $params): Response
    {
        $userId = $request->getUserId();
        if (!$userId) {
            return json_error('Unauthenticated', 401);
        }

        $id = (int)($params['id'] ?? 0);
        if ($id <= 0) {
            return json_error('Invalid notification ID', 400);
        }

        $existing = $this->notificationRepo->getById($id, $userId);
        if (!$existing) {
            return json_error('Notification not found', 404);
        }

        $this->notificationRepo->markAsRead($id, $userId);

        return json_success([
            'id' => $id,
            'is_read' => true,
            'unread_count' => $this->notificationRepo->getUnreadCount($userId)
        ], 'Notification marked as read');
    }

    /**
     * POST /api/v1/notifications/read-all
     */
    public function markAllRead(Request $request): Response
    {
        $userId = $request->getUserId();
        if (!$userId) {
            return json_error('Unauthenticated', 401);
        }

        $this->notificationRepo->markAllAsRead($userId);

        return json_success([
            'unread_count' => 0
        ], 'All notifications marked as read');
    }
}

