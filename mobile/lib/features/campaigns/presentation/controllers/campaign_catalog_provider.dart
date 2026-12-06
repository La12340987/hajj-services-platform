import 'dart:async';
import 'package:flutter/material.dart';
import '../../../../core/errors/app_exception.dart';
import '../../../favorites/data/favorites_repository.dart';
import '../../../favorites/presentation/controllers/favorites_provider.dart';
import '../../data/campaign_repository.dart';
import '../../data/models/campaign_model.dart';

/// Filter state container matching backend supported query parameters
class CampaignFilterState {
  final int? categoryId;
  final String? city;
  final String? departureCity;
  final int? housingLocationId;
  final int? transportModeId;
  final int? mealTypeId;
  final double? minPrice;
  final double? maxPrice;
  final int? seasonYear;
  final String? seasonFilter;
  final String? verificationSummary;

  const CampaignFilterState({
    this.categoryId,
    this.city,
    this.departureCity,
    this.housingLocationId,
    this.transportModeId,
    this.mealTypeId,
    this.minPrice,
    this.maxPrice,
    this.seasonYear,
    this.seasonFilter,
    this.verificationSummary,
  });

  CampaignFilterState copyWith({
    int? Function()? categoryId,
    String? Function()? city,
    String? Function()? departureCity,
    int? Function()? housingLocationId,
    int? Function()? transportModeId,
    int? Function()? mealTypeId,
    double? Function()? minPrice,
    double? Function()? maxPrice,
    int? Function()? seasonYear,
    String? Function()? seasonFilter,
    String? Function()? verificationSummary,
  }) {
    return CampaignFilterState(
      categoryId: categoryId != null ? categoryId() : this.categoryId,
      city: city != null ? city() : this.city,
      departureCity: departureCity != null ? departureCity() : this.departureCity,
      housingLocationId: housingLocationId != null ? housingLocationId() : this.housingLocationId,
      transportModeId: transportModeId != null ? transportModeId() : this.transportModeId,
      mealTypeId: mealTypeId != null ? mealTypeId() : this.mealTypeId,
      minPrice: minPrice != null ? minPrice() : this.minPrice,
      maxPrice: maxPrice != null ? maxPrice() : this.maxPrice,
      seasonYear: seasonYear != null ? seasonYear() : this.seasonYear,
      seasonFilter: seasonFilter != null ? seasonFilter() : this.seasonFilter,
      verificationSummary: verificationSummary != null ? verificationSummary() : this.verificationSummary,
    );
  }

  bool get isEmpty =>
      categoryId == null &&
      (city == null || city!.isEmpty) &&
      (departureCity == null || departureCity!.isEmpty) &&
      housingLocationId == null &&
      transportModeId == null &&
      mealTypeId == null &&
      minPrice == null &&
      maxPrice == null &&
      (seasonFilter == null || seasonFilter!.isEmpty || seasonFilter == 'all') &&
      (verificationSummary == null || verificationSummary!.isEmpty);

  int get activeCount {
    int count = 0;
    if (categoryId != null) count++;
    if (city != null && city!.isNotEmpty) count++;
    if (departureCity != null && departureCity!.isNotEmpty) count++;
    if (housingLocationId != null) count++;
    if (transportModeId != null) count++;
    if (mealTypeId != null) count++;
    if (minPrice != null || maxPrice != null) count++;
    if (seasonFilter != null && seasonFilter!.isNotEmpty && seasonFilter != 'all') count++;
    if (verificationSummary != null && verificationSummary!.isNotEmpty) count++;
    return count;
  }
}

/// Active Filter Chip Representation
class ActiveFilterItem {
  final String key;
  final String label;
  final VoidCallback onRemove;

  const ActiveFilterItem({
    required this.key,
    required this.label,
    required this.onRemove,
  });
}

/// Reactive Catalog Provider managing server-side search, filtering, pagination, and comparison
class CampaignCatalogProvider extends ChangeNotifier {
  final CampaignRepository _campaignRepository;

  // Search & Filters State
  String _searchQuery = '';
  CampaignFilterState _filters = const CampaignFilterState();
  String _sort = 'updated';

  // Results State
  List<CampaignModel> _campaigns = [];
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

  // Dynamic filter lookup metadata
  Map<String, dynamic> _filterOptions = {};
  bool _hasLoadedFilterOptions = false;

  // Compare selection (min 2, max 3)
  final Set<int> _selectedCompareIds = <int>{};

  // Favorites tracking
  final Set<int> _favoriteCampaignIds = <int>{};
  FavoritesProvider? _favoritesProvider;

  // Debounce & Request concurrency management
  Timer? _debounceTimer;
  int _currentRequestId = 0;

  CampaignCatalogProvider(this._campaignRepository);

  void attachFavoritesProvider(FavoritesProvider provider) {
    if (_favoritesProvider != provider) {
      _favoritesProvider = provider;
      notifyListeners();
    }
  }

  // Getters
  String get searchQuery => _searchQuery;
  CampaignFilterState get filters => _filters;
  String get sort => _sort;
  List<CampaignModel> get campaigns => List.unmodifiable(_campaigns);
  int get page => _page;
  int get totalPages => _totalPages;
  int get totalCount => _totalCount;
  bool get hasNextPage => _hasNextPage;
  bool get isLoading => _isLoading;
  bool get isRefreshing => _isRefreshing;
  bool get isLoadingMore => _isLoadingMore;
  String? get errorTranslationKey => _errorTranslationKey;
  bool get hasError => _errorTranslationKey != null;

  Map<String, dynamic> get filterOptions => _filterOptions;
  Set<int> get selectedCompareIds => Set.unmodifiable(_selectedCompareIds);
  Set<int> get favoriteCampaignIds => _favoritesProvider?.favoriteIds ?? Set.unmodifiable(_favoriteCampaignIds);

  bool get hasActiveFilters => !_filters.isEmpty || _searchQuery.trim().isNotEmpty;
  bool get isEmptyCatalog => !_isLoading && _campaigns.isEmpty && !hasActiveFilters;
  bool get isNoResults => !_isLoading && _campaigns.isEmpty && hasActiveFilters;

  bool isCampaignCompared(int id) => _selectedCompareIds.contains(id);
  bool isCampaignFavorited(int id) =>
      _favoritesProvider?.isFavorited(id) ?? _favoriteCampaignIds.contains(id);

  @override
  void dispose() {
    _debounceTimer?.cancel();
    super.dispose();
  }

  /// Initial load of the catalog & lookup filter metadata
  Future<void> init({
    int? seasonYear,
    FavoritesRepository? favoritesRepo,
    bool isAuthenticated = false,
  }) async {
    if (seasonYear != null && seasonYear > 0) {
      _filters = _filters.copyWith(seasonYear: () => seasonYear);
    }

    await Future.wait([
      _loadFilterOptions(),
      _syncFavorites(favoritesRepo: favoritesRepo, isAuthenticated: isAuthenticated),
      loadCatalog(isRefresh: false),
    ]);
  }

  /// Load lookup filter options from backend
  Future<void> _loadFilterOptions() async {
    if (_hasLoadedFilterOptions) return;
    try {
      _filterOptions = await _campaignRepository.getFilters();
      _hasLoadedFilterOptions = true;
      notifyListeners();
    } catch (_) {
      // Non-blocking: fallback to empty options
    }
  }

  /// Synchronize favorites from backend
  Future<void> _syncFavorites({
    FavoritesRepository? favoritesRepo,
    bool isAuthenticated = false,
  }) async {
    if (!isAuthenticated || favoritesRepo == null) {
      _favoriteCampaignIds.clear();
      return;
    }
    try {
      final favs = await favoritesRepo.getFavorites();
      _favoriteCampaignIds.clear();
      for (final f in favs) {
        final id = f['campaign_id'] ?? f['id'];
        if (id != null) {
          final parsed = int.tryParse(id.toString());
          if (parsed != null) _favoriteCampaignIds.add(parsed);
        }
      }
      notifyListeners();
    } catch (_) {
      // Non-blocking
    }
  }

  /// Load or reload catalog from page 1
  Future<void> loadCatalog({bool isRefresh = false}) async {
    final requestId = ++_currentRequestId;

    if (isRefresh) {
      _isRefreshing = true;
    } else {
      _isLoading = true;
    }
    _errorTranslationKey = null;
    notifyListeners();

    try {
      final result = await _campaignRepository.getCampaigns(
        search: _searchQuery.trim().isNotEmpty ? _searchQuery.trim() : null,
        season: _filters.seasonFilter ?? _filters.seasonYear?.toString(),
        seasonYear: _filters.seasonYear,
        categoryId: _filters.categoryId,
        city: _filters.city,
        departureCity: _filters.departureCity,
        housingLocationId: _filters.housingLocationId,
        transportModeId: _filters.transportModeId,
        mealTypeId: _filters.mealTypeId,
        minPrice: _filters.minPrice,
        maxPrice: _filters.maxPrice,
        verificationSummary: _filters.verificationSummary,
        sort: _sort,
        page: 1,
        perPage: _perPage,
      );

      // Discard stale response
      if (requestId != _currentRequestId) return;

      final List<CampaignModel> items = (result['campaigns'] as List<CampaignModel>?) ?? [];
      final Map<String, dynamic> pagination = (result['pagination'] as Map<String, dynamic>?) ?? {};

      _campaigns = items;
      _page = 1;
      _totalCount = int.tryParse(pagination['total_items']?.toString() ?? '0') ?? items.length;
      _totalPages = int.tryParse(pagination['total_pages']?.toString() ?? '1') ?? 1;
      _hasNextPage = pagination['has_next'] == true || _page < _totalPages;
      _isLoading = false;
      _isRefreshing = false;
      _errorTranslationKey = null;
      notifyListeners();
    } on AppException catch (e) {
      if (requestId != _currentRequestId) return;
      _errorTranslationKey = e.translationKey;
      _isLoading = false;
      _isRefreshing = false;
      notifyListeners();
    } catch (_) {
      if (requestId != _currentRequestId) return;
      _errorTranslationKey = 'errors.unknown';
      _isLoading = false;
      _isRefreshing = false;
      notifyListeners();
    }
  }

  /// Infinite scroll pagination: fetch next page and append
  Future<void> loadMore() async {
    if (_isLoading || _isLoadingMore || _isRefreshing || !_hasNextPage) return;

    _isLoadingMore = true;
    notifyListeners();

    final nextPage = _page + 1;
    final requestId = _currentRequestId;

    try {
      final result = await _campaignRepository.getCampaigns(
        search: _searchQuery.trim().isNotEmpty ? _searchQuery.trim() : null,
        season: _filters.seasonFilter ?? _filters.seasonYear?.toString(),
        seasonYear: _filters.seasonYear,
        categoryId: _filters.categoryId,
        city: _filters.city,
        departureCity: _filters.departureCity,
        housingLocationId: _filters.housingLocationId,
        transportModeId: _filters.transportModeId,
        mealTypeId: _filters.mealTypeId,
        minPrice: _filters.minPrice,
        maxPrice: _filters.maxPrice,
        verificationSummary: _filters.verificationSummary,
        sort: _sort,
        page: nextPage,
        perPage: _perPage,
      );

      if (requestId != _currentRequestId) return;

      final List<CampaignModel> newItems = (result['campaigns'] as List<CampaignModel>?) ?? [];
      final Map<String, dynamic> pagination = (result['pagination'] as Map<String, dynamic>?) ?? {};

      // De-duplicate items by id
      final existingIds = _campaigns.map((c) => c.id).toSet();
      for (final item in newItems) {
        if (!existingIds.contains(item.id)) {
          _campaigns.add(item);
        }
      }

      _page = nextPage;
      _totalCount = int.tryParse(pagination['total_items']?.toString() ?? '0') ?? _campaigns.length;
      _totalPages = int.tryParse(pagination['total_pages']?.toString() ?? '1') ?? 1;
      _hasNextPage = pagination['has_next'] == true || _page < _totalPages;
      _isLoadingMore = false;
      notifyListeners();
    } catch (_) {
      if (requestId != _currentRequestId) return;
      _isLoadingMore = false;
      notifyListeners();
    }
  }

  /// Set search query with 400ms debounce
  void setSearchQuery(String query) {
    if (_searchQuery == query) return;
    _searchQuery = query;

    _debounceTimer?.cancel();
    if (query.trim().isEmpty) {
      loadCatalog();
    } else {
      _debounceTimer = Timer(const Duration(milliseconds: 400), () {
        loadCatalog();
      });
    }
  }

  /// Clear search query and immediately reload
  void clearSearch() {
    _debounceTimer?.cancel();
    _searchQuery = '';
    loadCatalog();
  }

  /// Apply updated filter state and reload from page 1
  void applyFilters(CampaignFilterState newFilters) {
    _filters = newFilters;
    loadCatalog();
  }

  /// Clear all filters (preserves seasonYear if bound to active season)
  void clearFilters() {
    _filters = CampaignFilterState(seasonYear: _filters.seasonYear);
    _searchQuery = '';
    loadCatalog();
  }

  /// Set sort mode and reload
  void setSort(String newSort) {
    if (_sort == newSort) return;
    _sort = newSort;
    loadCatalog();
  }

  /// Set season filter ('all', 'current', 'previous', or specific year) and reload
  void setSeasonFilter(String? season) {
    if (_filters.seasonFilter == season) return;
    _filters = _filters.copyWith(seasonFilter: () => season);
    loadCatalog();
  }

  /// Toggle compare campaign ID (Returns false if rejecting 4th campaign)
  bool toggleCompare(int campaignId) {
    if (_selectedCompareIds.contains(campaignId)) {
      _selectedCompareIds.remove(campaignId);
      notifyListeners();
      return true;
    }

    if (_selectedCompareIds.length >= 3) {
      return false; // Rejection: max 3 campaigns allowed
    }

    _selectedCompareIds.add(campaignId);
    notifyListeners();
    return true;
  }

  /// Clear compare selection
  void clearCompare() {
    _selectedCompareIds.clear();
    notifyListeners();
  }

  /// Handle favorite toggle
  Future<bool> toggleFavorite({
    required int campaignId,
    required bool isAuthenticated,
    required FavoritesRepository favoritesRepo,
  }) async {
    if (!isAuthenticated) return false;

    if (_favoritesProvider != null) {
      // Find summary if in current campaign list to pass to favorites
      CampaignModel? summary;
      try {
        summary = _campaigns.firstWhere((c) => c.id == campaignId);
      } catch (_) {}
      return _favoritesProvider!.toggleFavorite(
        campaignId: campaignId,
        campaignSummary: summary,
      );
    }

    final isFav = _favoriteCampaignIds.contains(campaignId);
    // Optimistic UI update
    if (isFav) {
      _favoriteCampaignIds.remove(campaignId);
    } else {
      _favoriteCampaignIds.add(campaignId);
    }
    notifyListeners();

    try {
      if (isFav) {
        await favoritesRepo.removeFavorite(campaignId);
      } else {
        await favoritesRepo.addFavorite(campaignId);
      }
      return true;
    } catch (_) {
      // Revert on error
      if (isFav) {
        _favoriteCampaignIds.add(campaignId);
      } else {
        _favoriteCampaignIds.remove(campaignId);
      }
      notifyListeners();
      return false;
    }
  }

  /// Build list of active filter items with removable callbacks
  List<ActiveFilterItem> getActiveFilterItems(String langCode) {
    final items = <ActiveFilterItem>[];

    // Search query
    if (_searchQuery.trim().isNotEmpty) {
      items.add(
        ActiveFilterItem(
          key: 'search',
          label: _searchQuery.trim(),
          onRemove: clearSearch,
        ),
      );
    }

    // Category
    if (_filters.categoryId != null) {
      final categories = (_filterOptions['categories'] as List<dynamic>?) ?? [];
      final cat = categories.firstWhere(
        (c) => c['id'] == _filters.categoryId,
        orElse: () => null,
      );
      final label = cat != null
          ? (langCode == 'en' ? (cat['name_en'] ?? cat['name_ar']) : (cat['name_ar'] ?? cat['name_en']))
          : '#${_filters.categoryId}';
      items.add(
        ActiveFilterItem(
          key: 'category',
          label: label.toString(),
          onRemove: () => applyFilters(_filters.copyWith(categoryId: () => null)),
        ),
      );
    }

    // Departure City
    if (_filters.departureCity != null && _filters.departureCity!.isNotEmpty) {
      items.add(
        ActiveFilterItem(
          key: 'departure_city',
          label: _filters.departureCity!,
          onRemove: () => applyFilters(_filters.copyWith(departureCity: () => null)),
        ),
      );
    }

    // Housing Location
    if (_filters.housingLocationId != null) {
      final locations = (_filterOptions['housing_locations'] as List<dynamic>?) ?? [];
      final loc = locations.firstWhere(
        (l) => l['id'] == _filters.housingLocationId,
        orElse: () => null,
      );
      final label = loc != null
          ? (langCode == 'en' ? (loc['name_en'] ?? loc['name_ar']) : (loc['name_ar'] ?? loc['name_en']))
          : '#${_filters.housingLocationId}';
      items.add(
        ActiveFilterItem(
          key: 'housing_location',
          label: label.toString(),
          onRemove: () => applyFilters(_filters.copyWith(housingLocationId: () => null)),
        ),
      );
    }

    // Transport Mode
    if (_filters.transportModeId != null) {
      final modes = (_filterOptions['transport_modes'] as List<dynamic>?) ?? [];
      final mode = modes.firstWhere(
        (m) => m['id'] == _filters.transportModeId,
        orElse: () => null,
      );
      final label = mode != null
          ? (langCode == 'en' ? (mode['name_en'] ?? mode['name_ar']) : (mode['name_ar'] ?? mode['name_en']))
          : '#${_filters.transportModeId}';
      items.add(
        ActiveFilterItem(
          key: 'transport_mode',
          label: label.toString(),
          onRemove: () => applyFilters(_filters.copyWith(transportModeId: () => null)),
        ),
      );
    }

    // Meal Type
    if (_filters.mealTypeId != null) {
      final types = (_filterOptions['meal_types'] as List<dynamic>?) ?? [];
      final type = types.firstWhere(
        (t) => t['id'] == _filters.mealTypeId,
        orElse: () => null,
      );
      final label = type != null
          ? (langCode == 'en' ? (type['name_en'] ?? type['name_ar']) : (type['name_ar'] ?? type['name_en']))
          : '#${_filters.mealTypeId}';
      items.add(
        ActiveFilterItem(
          key: 'meal_type',
          label: label.toString(),
          onRemove: () => applyFilters(_filters.copyWith(mealTypeId: () => null)),
        ),
      );
    }

    // Price Range
    if (_filters.minPrice != null || _filters.maxPrice != null) {
      final min = _filters.minPrice != null ? _filters.minPrice!.toStringAsFixed(0) : '0';
      final max = _filters.maxPrice != null ? _filters.maxPrice!.toStringAsFixed(0) : '∞';
      items.add(
        ActiveFilterItem(
          key: 'price',
          label: '$min - $max',
          onRemove: () => applyFilters(_filters.copyWith(minPrice: () => null, maxPrice: () => null)),
        ),
      );
    }

    // Verification Status
    if (_filters.verificationSummary != null && _filters.verificationSummary!.isNotEmpty) {
      items.add(
        ActiveFilterItem(
          key: 'verification',
          label: langCode == 'en' ? 'Verified Only' : 'موثق رسمياً فقط',
          onRemove: () => applyFilters(_filters.copyWith(verificationSummary: () => null)),
        ),
      );
    }

    return items;
  }
}
