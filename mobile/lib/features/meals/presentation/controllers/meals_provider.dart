import 'dart:async';
import 'package:flutter/material.dart';
import '../../../../core/errors/app_exception.dart';
import '../../data/models/campaign_meal_model.dart';
import '../../data/models/meal_type_model.dart';
import '../../data/meals_repository.dart';

/// Provider managing server-side search, meal type / category filtering, pagination, and state for Meals Discovery
class MealsProvider extends ChangeNotifier {
  final MealsRepository _repository;

  // Search & Filters State
  String _searchQuery = '';
  int? _selectedTypeId;
  String? _selectedCategory;

  // Metadata State
  List<MealTypeModel> _types = [];
  List<String> _categories = [];
  String _seasonBadge = '';

  // Results State
  List<CampaignMealModel> _items = [];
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

  MealsProvider(this._repository);

  // Getters
  String get searchQuery => _searchQuery;
  int? get selectedTypeId => _selectedTypeId;
  String? get selectedCategory => _selectedCategory;

  List<MealTypeModel> get types => List.unmodifiable(_types);
  List<String> get categories => List.unmodifiable(_categories);
  List<CampaignMealModel> get items => List.unmodifiable(_items);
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
      _selectedTypeId != null ||
      (_selectedCategory != null && _selectedCategory!.isNotEmpty) ||
      _searchQuery.trim().isNotEmpty;

  /// True when no meals exist platform-wide for this season
  bool get isEmptyCatalog => !_isLoading && _items.isEmpty && !hasActiveFilters;

  /// True when filters/search yield no matching results
  bool get isNoResults => !_isLoading && _items.isEmpty && hasActiveFilters;

  @override
  void dispose() {
    _debounceTimer?.cancel();
    super.dispose();
  }

  /// Initialize state and load meals
  Future<void> init({String? seasonBadge}) async {
    if (seasonBadge != null && seasonBadge.isNotEmpty) {
      _seasonBadge = seasonBadge;
    } else {
      _fetchSeasonBadge();
    }
    await loadMeals(isRefresh: false);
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

  /// Load meals from backend with current filters
  Future<void> loadMeals({bool isRefresh = false}) async {
    final requestId = ++_currentRequestId;

    if (isRefresh) {
      _isRefreshing = true;
    } else {
      _isLoading = true;
    }
    _errorTranslationKey = null;
    notifyListeners();

    try {
      final result = await _repository.getMeals(
        search: _searchQuery,
        typeId: _selectedTypeId,
        category: _selectedCategory,
        page: 1,
        perPage: _perPage,
      );

      if (requestId != _currentRequestId) return;

      _items = (result['items'] as List<CampaignMealModel>?) ?? [];
      final pagination = (result['pagination'] as Map<String, dynamic>?) ?? {};
      _page = 1;
      _totalCount = pagination['total_items'] as int? ?? _items.length;
      _totalPages = pagination['total_pages'] as int? ?? 1;
      _hasNextPage = _page < _totalPages;

      // Update types and categories if returned
      final typesList = (result['types'] as List<MealTypeModel>?) ?? [];
      if (typesList.isNotEmpty) {
        _types = typesList;
      }

      final categoriesList = (result['categories'] as List<String>?) ?? [];
      if (categoriesList.isNotEmpty) {
        _categories = categoriesList;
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

  /// Load next page for infinite scrolling
  Future<void> loadMore() async {
    if (_isLoading || _isLoadingMore || !_hasNextPage) return;

    _isLoadingMore = true;
    notifyListeners();

    final nextPage = _page + 1;
    final requestId = _currentRequestId;

    try {
      final result = await _repository.getMeals(
        search: _searchQuery,
        typeId: _selectedTypeId,
        category: _selectedCategory,
        page: nextPage,
        perPage: _perPage,
      );

      if (requestId != _currentRequestId) return;

      final newItems = (result['items'] as List<CampaignMealModel>?) ?? [];
      final existingIds = _items.map((m) => m.id).toSet();
      for (final item in newItems) {
        if (!existingIds.contains(item.id)) {
          _items.add(item);
          existingIds.add(item.id);
        }
      }

      _page = nextPage;
      final pagination = (result['pagination'] as Map<String, dynamic>?) ?? {};
      _totalPages = pagination['total_pages'] as int? ?? _totalPages;
      _totalCount = pagination['total_items'] as int? ?? _totalCount;
      _hasNextPage = _page < _totalPages;
    } catch (_) {
      // Non-blocking pagination failure
    } finally {
      if (requestId == _currentRequestId) {
        _isLoadingMore = false;
        notifyListeners();
      }
    }
  }

  /// Debounced server-side search (approx 400ms)
  void onSearchChanged(String query) {
    _debounceTimer?.cancel();
    _searchQuery = query;

    _debounceTimer = Timer(const Duration(milliseconds: 400), () {
      loadMeals(isRefresh: false);
    });
  }

  /// Filter by meal type ID
  void setType(int? typeId) {
    if (_selectedTypeId == typeId) return;
    _selectedTypeId = typeId;
    loadMeals(isRefresh: false);
  }

  /// Filter by meal category
  void setCategory(String? category) {
    if (_selectedCategory == category) return;
    _selectedCategory = category;
    loadMeals(isRefresh: false);
  }

  /// Clear all filters and query, reloading catalog
  void resetFilters() {
    _debounceTimer?.cancel();
    _searchQuery = '';
    _selectedTypeId = null;
    _selectedCategory = null;
    loadMeals(isRefresh: false);
  }

  /// Retry fetching meals
  void retry() {
    loadMeals(isRefresh: false);
  }
}

