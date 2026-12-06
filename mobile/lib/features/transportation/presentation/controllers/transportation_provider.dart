import 'dart:async';
import 'package:flutter/material.dart';
import '../../../../core/errors/app_exception.dart';
import '../../data/models/campaign_transportation_model.dart';
import '../../data/models/transport_mode_model.dart';
import '../../data/transportation_repository.dart';

/// Provider managing server-side search, route type / transport mode filtering, pagination, and state for Transportation Discovery
class TransportationProvider extends ChangeNotifier {
  final TransportationRepository _repository;

  // Search & Filters State
  String _searchQuery = '';
  String? _selectedRouteType;
  int? _selectedModeId;

  // Metadata State
  List<TransportModeModel> _modes = [];
  List<String> _routeTypes = [];
  String _seasonBadge = '';

  // Results State
  List<CampaignTransportationModel> _items = [];
  int _page = 1;
  final int _perPage = 12;
  int _totalPages = 1;
  int _totalCount = 0;
  bool _hasNextPage = false;

  // Status flags
  bool _isLoading = false;
  bool _isRefreshing = false;
  bool _isLoadingMore = false;
  String? _errorTranslationKey;

  // Debounce & concurrency management
  Timer? _debounceTimer;
  int _currentRequestId = 0;

  TransportationProvider(this._repository);

  // Getters
  String get searchQuery => _searchQuery;
  String? get selectedRouteType => _selectedRouteType;
  int? get selectedModeId => _selectedModeId;

  List<TransportModeModel> get modes => List.unmodifiable(_modes);
  List<String> get routeTypes => List.unmodifiable(_routeTypes);
  List<CampaignTransportationModel> get items => List.unmodifiable(_items);
  String get seasonBadge => _seasonBadge;

  int get page => _page;
  int get totalPages => _totalPages;
  int get totalCount => _totalCount;
  bool get hasNextPage => _hasNextPage;

  bool get isLoading => _isLoading;
  bool get isRefreshing => _isRefreshing;
  bool get isLoadingMore => _isLoadingMore;
  String? get errorTranslationKey => _errorTranslationKey;
  bool get hasError => _errorTranslationKey != null;

  bool get hasActiveFilters =>
      (_selectedRouteType != null && _selectedRouteType!.isNotEmpty) ||
      _selectedModeId != null ||
      _searchQuery.trim().isNotEmpty;

  /// True when no transportation exists platform-wide for this season
  bool get isEmptyCatalog => !_isLoading && _items.isEmpty && !hasActiveFilters;

  /// True when filters/search yield no matching results
  bool get isNoResults => !_isLoading && _items.isEmpty && hasActiveFilters;

  @override
  void dispose() {
    _debounceTimer?.cancel();
    super.dispose();
  }

  /// Initialize state and load transportation
  Future<void> init({String? seasonBadge}) async {
    if (seasonBadge != null && seasonBadge.isNotEmpty) {
      _seasonBadge = seasonBadge;
    } else {
      _fetchSeasonBadge();
    }
    await loadTransportation(isRefresh: false);
  }

  Future<void> _fetchSeasonBadge() async {
    try {
      final config = await _repository.getMetaConfig();
      final badge = config['season_badge']?.toString() ?? '';
      if (badge.isNotEmpty) {
        _seasonBadge = badge;
        notifyListeners();
      }
    } catch (_) {
      // Non-blocking metadata fetch
    }
  }

  /// Load transportation from backend with current filters & search query
  Future<void> loadTransportation({bool isRefresh = false}) async {
    final int requestId = ++_currentRequestId;

    if (isRefresh) {
      _isRefreshing = true;
    } else {
      _isLoading = true;
    }
    _errorTranslationKey = null;
    notifyListeners();

    try {
      final result = await _repository.getTransportation(
        search: _searchQuery,
        routeType: _selectedRouteType,
        modeId: _selectedModeId,
        page: 1,
        perPage: _perPage,
      );

      if (requestId != _currentRequestId) return;

      final fetchedItems = (result['items'] as List<CampaignTransportationModel>?) ?? [];
      final pagination = (result['pagination'] as Map<String, dynamic>?) ?? {};
      final fetchedModes = (result['modes'] as List<TransportModeModel>?) ?? [];
      final fetchedRouteTypes = (result['route_types'] as List<String>?) ?? [];

      _items = fetchedItems;
      _page = 1;
      _totalPages = (pagination['total_pages'] as int?) ?? 1;
      _totalCount = (pagination['total_items'] as int?) ?? fetchedItems.length;
      _hasNextPage = _page < _totalPages;

      if (fetchedModes.isNotEmpty) {
        _modes = fetchedModes;
      }
      if (fetchedRouteTypes.isNotEmpty) {
        _routeTypes = fetchedRouteTypes;
      }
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

  /// Pagination: load next page
  Future<void> loadMore() async {
    if (_isLoadingMore || !_hasNextPage || _isLoading || _isRefreshing) return;

    _isLoadingMore = true;
    notifyListeners();

    final nextPage = _page + 1;
    final int requestId = _currentRequestId;

    try {
      final result = await _repository.getTransportation(
        search: _searchQuery,
        routeType: _selectedRouteType,
        modeId: _selectedModeId,
        page: nextPage,
        perPage: _perPage,
      );

      if (requestId != _currentRequestId) return;

      final fetchedItems = (result['items'] as List<CampaignTransportationModel>?) ?? [];
      final pagination = (result['pagination'] as Map<String, dynamic>?) ?? {};

      // Avoid duplicates
      final existingIds = _items.map((e) => e.id).toSet();
      final newUniqueItems = fetchedItems.where((e) => !existingIds.contains(e.id)).toList();

      _items.addAll(newUniqueItems);
      _page = nextPage;
      _totalPages = (pagination['total_pages'] as int?) ?? _totalPages;
      _totalCount = (pagination['total_items'] as int?) ?? _totalCount;
      _hasNextPage = _page < _totalPages;
    } catch (_) {
      // Fail silently on pagination
    } finally {
      if (requestId == _currentRequestId) {
        _isLoadingMore = false;
        notifyListeners();
      }
    }
  }

  /// Change active route type filter
  void setRouteType(String? routeType) {
    if (_selectedRouteType == routeType) return;
    _selectedRouteType = routeType;
    loadTransportation(isRefresh: false);
  }

  /// Change active transport mode filter
  void setMode(int? modeId) {
    if (_selectedModeId == modeId) return;
    _selectedModeId = modeId;
    loadTransportation(isRefresh: false);
  }

  /// Change search query with debounce
  void onSearchChanged(String query) {
    _debounceTimer?.cancel();
    _debounceTimer = Timer(const Duration(milliseconds: 350), () {
      if (_searchQuery == query) return;
      _searchQuery = query;
      loadTransportation(isRefresh: false);
    });
  }

  /// Reset all filters to default
  void resetFilters() {
    _debounceTimer?.cancel();
    _searchQuery = '';
    _selectedRouteType = null;
    _selectedModeId = null;
    loadTransportation(isRefresh: false);
  }

  /// Retry after error
  Future<void> retry() => loadTransportation(isRefresh: false);
}

