import 'dart:async';
import 'package:flutter/material.dart';
import '../../../../core/errors/app_exception.dart';
import '../../data/accommodation_repository.dart';
import '../../data/models/campaign_housing_model.dart';
import '../../data/models/housing_location_model.dart';

/// Provider managing server-side search, location filtering, pagination, and state for Accommodation Discovery
class AccommodationProvider extends ChangeNotifier {
  final AccommodationRepository _repository;

  // Search & Filters State
  String _searchQuery = '';
  int? _selectedLocationId;
  String? _selectedAccommodationType;
  String? _selectedRoomType;

  // Metadata State
  List<HousingLocationModel> _locations = [];
  String _seasonBadge = '';

  // Results State
  List<CampaignHousingModel> _items = [];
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

  AccommodationProvider(this._repository);

  // Getters
  String get searchQuery => _searchQuery;
  int? get selectedLocationId => _selectedLocationId;
  String? get selectedAccommodationType => _selectedAccommodationType;
  String? get selectedRoomType => _selectedRoomType;

  List<HousingLocationModel> get locations => List.unmodifiable(_locations);
  List<CampaignHousingModel> get items => List.unmodifiable(_items);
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
      _selectedLocationId != null ||
      (_selectedAccommodationType != null && _selectedAccommodationType!.isNotEmpty) ||
      (_selectedRoomType != null && _selectedRoomType!.isNotEmpty) ||
      _searchQuery.trim().isNotEmpty;

  /// True when no accommodation exists platform-wide for this season
  bool get isEmptyCatalog => !_isLoading && _items.isEmpty && !hasActiveFilters;

  /// True when filters/search yield no matching results
  bool get isNoResults => !_isLoading && _items.isEmpty && hasActiveFilters;

  @override
  void dispose() {
    _debounceTimer?.cancel();
    super.dispose();
  }

  /// Initialize state and load accommodation
  Future<void> init({String? seasonBadge}) async {
    if (seasonBadge != null && seasonBadge.isNotEmpty) {
      _seasonBadge = seasonBadge;
    } else {
      _fetchSeasonBadge();
    }
    await loadAccommodations(isRefresh: false);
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

  /// Load accommodation from backend with current filters & search query
  Future<void> loadAccommodations({bool isRefresh = false}) async {
    final int requestId = ++_currentRequestId;

    if (isRefresh) {
      _isRefreshing = true;
    } else {
      _isLoading = true;
    }
    _errorTranslationKey = null;
    notifyListeners();

    try {
      final result = await _repository.getAccommodations(
        search: _searchQuery,
        locationId: _selectedLocationId,
        accommodationType: _selectedAccommodationType,
        roomType: _selectedRoomType,
        page: 1,
        perPage: _perPage,
      );

      if (requestId != _currentRequestId) return;

      final fetchedItems = (result['items'] as List<CampaignHousingModel>?) ?? [];
      final pagination = (result['pagination'] as Map<String, dynamic>?) ?? {};
      final fetchedLocations = (result['locations'] as List<HousingLocationModel>?) ?? [];

      _items = fetchedItems;
      _page = 1;
      _totalPages = (pagination['total_pages'] as int?) ?? 1;
      _totalCount = (pagination['total_items'] as int?) ?? fetchedItems.length;
      _hasNextPage = _page < _totalPages;

      if (fetchedLocations.isNotEmpty) {
        _locations = fetchedLocations;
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
      final result = await _repository.getAccommodations(
        search: _searchQuery,
        locationId: _selectedLocationId,
        accommodationType: _selectedAccommodationType,
        roomType: _selectedRoomType,
        page: nextPage,
        perPage: _perPage,
      );

      if (requestId != _currentRequestId) return;

      final fetchedItems = (result['items'] as List<CampaignHousingModel>?) ?? [];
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

  /// Change active location filter
  void setLocation(int? locationId) {
    if (_selectedLocationId == locationId) return;
    _selectedLocationId = locationId;
    loadAccommodations(isRefresh: false);
  }

  /// Change search query with debounce
  void onSearchChanged(String query) {
    _debounceTimer?.cancel();
    _debounceTimer = Timer(const Duration(milliseconds: 350), () {
      if (_searchQuery == query) return;
      _searchQuery = query;
      loadAccommodations(isRefresh: false);
    });
  }

  /// Apply accommodation type filter
  void setTypeFilter(String? type) {
    if (_selectedAccommodationType == type) return;
    _selectedAccommodationType = type;
    loadAccommodations(isRefresh: false);
  }

  /// Reset all filters to default
  void resetFilters() {
    _debounceTimer?.cancel();
    _searchQuery = '';
    _selectedLocationId = null;
    _selectedAccommodationType = null;
    _selectedRoomType = null;
    loadAccommodations(isRefresh: false);
  }

  /// Retry after error
  Future<void> retry() => loadAccommodations(isRefresh: false);
}

