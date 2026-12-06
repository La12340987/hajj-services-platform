import 'package:flutter/material.dart';
import '../../../../core/errors/app_exception.dart';
import '../../data/models/notification_model.dart';
import '../../data/notifications_repository.dart';

/// Centralized state provider for Pilgrim Notifications Center
class NotificationsProvider extends ChangeNotifier {
  final NotificationsRepository _repository;

  List<NotificationModel> _items = [];
  int _unreadCount = 0;
  String _statusFilter = 'all'; // 'all', 'unread', 'read'

  bool _isLoading = false;
  bool _isRefreshing = false;
  bool _isLoadingMore = false;
  String? _errorTranslationKey;

  int _page = 1;
  int _totalPages = 1;
  bool _hasMore = false;
  bool _isInitialized = false;

  int _currentRequestId = 0;

  NotificationsProvider(this._repository);

  // Getters
  List<NotificationModel> get items => List.unmodifiable(_items);
  int get unreadCount => _unreadCount;
  String get statusFilter => _statusFilter;
  bool get isInitialized => _isInitialized;

  bool get isLoading => _isLoading;
  bool get isRefreshing => _isRefreshing;
  bool get isLoadingMore => _isLoadingMore;
  bool get hasError => _errorTranslationKey != null;
  String? get errorTranslationKey => _errorTranslationKey;
  bool get hasMore => _hasMore;
  bool get isEmpty => !_isLoading && !hasError && _items.isEmpty;

  /// Badge text representation capped at 99+
  String get unreadBadgeText {
    if (_unreadCount <= 0) return '';
    if (_unreadCount > 99) return '99+';
    return _unreadCount.toString();
  }

  /// Reset all state (called on logout)
  void clear() {
    _items = [];
    _unreadCount = 0;
    _statusFilter = 'all';
    _isLoading = false;
    _isRefreshing = false;
    _isLoadingMore = false;
    _errorTranslationKey = null;
    _page = 1;
    _totalPages = 1;
    _hasMore = false;
    _isInitialized = false;
    notifyListeners();
  }

  /// Initialize and load unread count or full list if authenticated
  Future<void> init({bool isAuthenticated = false}) async {
    if (!isAuthenticated) {
      clear();
      return;
    }
    _isInitialized = true;
    await Future.wait([
      fetchUnreadCount(isAuthenticated: true),
      loadNotifications(isRefresh: false),
    ]);
  }

  /// Poll / fetch current unread count for the header bell badge
  Future<void> fetchUnreadCount({bool isAuthenticated = true}) async {
    if (!isAuthenticated) {
      _unreadCount = 0;
      notifyListeners();
      return;
    }

    try {
      final count = await _repository.getUnreadCount();
      _unreadCount = count;
      notifyListeners();
    } catch (_) {
      // Non-blocking header counter
    }
  }

  /// Switch filter: 'all', 'unread', 'read'
  Future<void> setFilter(String filter) async {
    if (_statusFilter == filter) return;
    _statusFilter = filter;
    notifyListeners();
    await loadNotifications(isRefresh: false);
  }

  /// Load initial page of notifications with current filter
  Future<void> loadNotifications({bool isRefresh = false}) async {
    final requestId = ++_currentRequestId;

    if (isRefresh) {
      _isRefreshing = true;
    } else {
      _isLoading = true;
    }
    _errorTranslationKey = null;
    notifyListeners();

    try {
      final result = await _repository.getNotifications(
        status: _statusFilter,
        page: 1,
        perPage: 20,
      );

      if (requestId != _currentRequestId) return;

      _items = result.items;
      _page = result.page;
      _totalPages = result.totalPages;
      _hasMore = _page < _totalPages;
      _unreadCount = result.unreadCount;
      _errorTranslationKey = null;
    } on AppException catch (e) {
      if (requestId != _currentRequestId) return;
      _errorTranslationKey = e.translationKey;
    } catch (_) {
      if (requestId != _currentRequestId) return;
      _errorTranslationKey = 'errors.unknown';
    } finally {
      if (requestId == _currentRequestId) {
        _isLoading = false;
        _isRefreshing = false;
        notifyListeners();
      }
    }
  }

  /// Load next page for infinite scroll
  Future<void> loadMore() async {
    if (_isLoadingMore || !_hasMore || _isLoading) return;

    _isLoadingMore = true;
    notifyListeners();

    try {
      final nextPage = _page + 1;
      final result = await _repository.getNotifications(
        status: _statusFilter,
        page: nextPage,
        perPage: 20,
      );

      _items.addAll(result.items);
      _page = result.page;
      _totalPages = result.totalPages;
      _hasMore = _page < _totalPages;
      _unreadCount = result.unreadCount;
    } catch (_) {
      // Retain existing items on pagination error
    } finally {
      _isLoadingMore = false;
      notifyListeners();
    }
  }

  /// Mark single notification as read
  Future<bool> markAsRead(int notificationId) async {
    final index = _items.indexWhere((n) => n.id == notificationId);
    if (index == -1) return false;

    final target = _items[index];
    if (target.isRead) return true; // Already read

    // Optimistic UI update
    _items[index] = target.copyWith(readAt: DateTime.now());
    if (_unreadCount > 0) {
      _unreadCount--;
    }
    notifyListeners();

    try {
      final success = await _repository.markAsRead(notificationId);
      if (!success) {
        // Rollback
        _items[index] = target;
        _unreadCount++;
        notifyListeners();
        return false;
      }
      return true;
    } catch (_) {
      // Rollback
      _items[index] = target;
      _unreadCount++;
      notifyListeners();
      return false;
    }
  }

  /// Mark all unread notifications as read
  Future<bool> markAllAsRead() async {
    if (_unreadCount == 0) return true;

    // Snapshot for rollback
    final previousItems = List<NotificationModel>.from(_items);
    final previousUnread = _unreadCount;

    // Optimistic UI update
    final now = DateTime.now();
    _items = _items.map((n) => n.isRead ? n : n.copyWith(readAt: now)).toList();
    _unreadCount = 0;
    notifyListeners();

    try {
      final success = await _repository.markAllAsRead();
      if (!success) {
        _items = previousItems;
        _unreadCount = previousUnread;
        notifyListeners();
        return false;
      }
      return true;
    } catch (_) {
      _items = previousItems;
      _unreadCount = previousUnread;
      notifyListeners();
      return false;
    }
  }
}
