import '../../../core/api/api_client.dart';
import '../../../core/api/api_endpoints.dart';
import '../../../core/errors/app_exception.dart';
import 'models/notification_model.dart';

class PaginatedNotifications {
  final List<NotificationModel> items;
  final int total;
  final int page;
  final int perPage;
  final int totalPages;
  final int unreadCount;

  const PaginatedNotifications({
    required this.items,
    required this.total,
    required this.page,
    required this.perPage,
    required this.totalPages,
    required this.unreadCount,
  });
}

/// Notifications Repository connecting to canonical backend /api/v1/notifications
class NotificationsRepository {
  final ApiClient _apiClient;

  NotificationsRepository({ApiClient? apiClient}) : _apiClient = apiClient ?? ApiClient();

  /// Retrieve paginated notifications with optional status and page filters
  Future<PaginatedNotifications> getNotifications({
    String status = 'all',
    int page = 1,
    int perPage = 20,
    String? type,
  }) async {
    try {
      final queryParams = <String, dynamic>{
        'status': status,
        'page': page.toString(),
        'per_page': perPage.toString(),
      };
      if (type != null && type.isNotEmpty) {
        queryParams['type'] = type;
      }

      final response = await _apiClient.get(
        ApiEndpoints.notifications,
        queryParameters: queryParams,
      );

      final data = response['data'] as Map<String, dynamic>? ?? {};
      final rawItems = (data['items'] as List<dynamic>?) ?? [];
      final items = rawItems
          .map((item) => NotificationModel.fromJson(item as Map<String, dynamic>))
          .toList();

      return PaginatedNotifications(
        items: items,
        total: (data['total'] as num?)?.toInt() ?? items.length,
        page: (data['page'] as num?)?.toInt() ?? page,
        perPage: (data['per_page'] as num?)?.toInt() ?? perPage,
        totalPages: (data['total_pages'] as num?)?.toInt() ?? 1,
        unreadCount: (data['unread_count'] as num?)?.toInt() ?? 0,
      );
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Retrieve current unread notifications count for header badge
  Future<int> getUnreadCount() async {
    try {
      final response = await _apiClient.get(ApiEndpoints.notificationsUnreadCount);
      final data = response['data'] as Map<String, dynamic>? ?? {};
      return (data['unread_count'] as num?)?.toInt() ?? 0;
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Mark single notification as read
  Future<bool> markAsRead(int notificationId) async {
    try {
      final response = await _apiClient.post(ApiEndpoints.notificationRead(notificationId));
      return response['success'] == true;
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Mark all notifications as read for current user
  Future<bool> markAllAsRead() async {
    try {
      final response = await _apiClient.post(ApiEndpoints.notificationsReadAll);
      return response['success'] == true;
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }
}

