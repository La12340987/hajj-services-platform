import 'dart:async';
import 'package:flutter/material.dart';
import '../../../../core/errors/app_exception.dart';
import '../../data/models/campaign_service_model.dart';
import '../../data/models/master_service_model.dart';
import '../../data/services_repository.dart';

/// Provider managing server-side search, category filtering, service selection, and state for Services Discovery
class ServicesProvider extends ChangeNotifier {
  final ServicesRepository _repository;

  // Search & Filters State
  String _searchQuery = '';
  String? _selectedCategory;
  int? _selectedServiceId;

  // Metadata State
  List<String> _categories = [];
  String _seasonBadge = '';

  // Results State
  List<MasterServiceModel> _services = [];
  List<CampaignServiceModel> _campaignServices = [];

  // Status flags
  bool _isLoading = false;
  bool _isRefreshing = false;
  String? _errorTranslationKey;

  // Debounce & concurrency management
  Timer? _debounceTimer;
  int _currentRequestId = 0;

  ServicesProvider(this._repository);

  // Getters
  String get searchQuery => _searchQuery;
  String? get selectedCategory => _selectedCategory;
  int? get selectedServiceId => _selectedServiceId;

  List<String> get categories => List.unmodifiable(_categories);
  List<MasterServiceModel> get services => List.unmodifiable(_services);
  List<CampaignServiceModel> get campaignServices => List.unmodifiable(_campaignServices);
  String get seasonBadge => _seasonBadge;

  bool get isLoading => _isLoading;
  bool get isRefreshing => _isRefreshing;
  String? get errorTranslationKey => _errorTranslationKey;
  bool get hasError => _errorTranslationKey != null;

  bool get hasActiveFilters =>
      (_selectedCategory != null && _selectedCategory!.isNotEmpty) ||
      _selectedServiceId != null ||
      _searchQuery.trim().isNotEmpty;

  /// True when no services exist platform-wide for this season
  bool get isEmptyCatalog => !_isLoading && _services.isEmpty && !hasActiveFilters;

  /// True when filters/search yield no matching results
  bool get isNoResults => !_isLoading && _services.isEmpty && hasActiveFilters;

  MasterServiceModel? get selectedService {
    if (_selectedServiceId == null) return null;
    try {
      return _services.firstWhere((s) => s.id == _selectedServiceId);
    } catch (_) {
      return null;
    }
  }

  /// Campaigns offering either the selected service, or matching active filters
  List<CampaignServiceModel> get activeCampaignOfferings {
    if (_selectedServiceId != null) {
      return _campaignServices.where((cs) => cs.serviceId == _selectedServiceId).toList();
    }
    return _campaignServices;
  }

  @override
  void dispose() {
    _debounceTimer?.cancel();
    super.dispose();
  }

  /// Initialize state and load services
  Future<void> init({String? seasonBadge}) async {
    if (seasonBadge != null && seasonBadge.isNotEmpty) {
      _seasonBadge = seasonBadge;
    } else {
      _fetchSeasonBadge();
    }
    await loadServices(isRefresh: false);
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

  /// Load services with current filters from backend
  Future<void> loadServices({bool isRefresh = false}) async {
    final requestId = ++_currentRequestId;

    if (isRefresh) {
      _isRefreshing = true;
    } else {
      _isLoading = true;
    }
    _errorTranslationKey = null;
    notifyListeners();

    try {
      final data = await _repository.getServicesCatalog(
        search: _searchQuery,
        category: _selectedCategory,
        serviceId: _selectedServiceId,
      );

      if (requestId != _currentRequestId) return;

      _services = data.services;
      _campaignServices = data.campaignServices;
      if (data.categories.isNotEmpty) {
        _categories = data.categories;
      }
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

  /// Handle debounced search query input
  void onSearchChanged(String query) {
    _debounceTimer?.cancel();
    _debounceTimer = Timer(const Duration(milliseconds: 350), () {
      if (_searchQuery != query) {
        _searchQuery = query;
        loadServices(isRefresh: false);
      }
    });
  }

  /// Select or clear category filter
  void setCategory(String? category) {
    if (_selectedCategory == category) return;
    _selectedCategory = category;
    loadServices(isRefresh: false);
  }

  /// Select or deselect a specific service to filter providing campaigns
  void selectService(int? serviceId) {
    if (_selectedServiceId == serviceId) {
      _selectedServiceId = null;
    } else {
      _selectedServiceId = serviceId;
    }
    notifyListeners();
  }

  /// Reset all filters and reload
  void resetFilters() {
    _searchQuery = '';
    _selectedCategory = null;
    _selectedServiceId = null;
    _debounceTimer?.cancel();
    loadServices(isRefresh: false);
  }
}

