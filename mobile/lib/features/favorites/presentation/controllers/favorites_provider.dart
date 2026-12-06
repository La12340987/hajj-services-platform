import 'package:flutter/material.dart';
import '../../../../core/errors/app_exception.dart';
import '../../../campaigns/data/models/campaign_model.dart';
import '../../data/favorites_repository.dart';

/// Centralized state provider for pilgrim saved favorites across the entire application
class FavoritesProvider extends ChangeNotifier {
  final FavoritesRepository _repository;

  // Real campaign records loaded from backend
  List<CampaignModel> _favoriteCampaigns = [];

  // Quick lookup set of favorite campaign IDs
  final Set<int> _favoriteIds = <int>{};

  // IDs currently undergoing network mutation (prevents double taps)
  final Set<int> _mutationInProgressIds = <int>{};

  // Loading & status flags
  bool _isLoading = false;
  bool _isRefreshing = false;
  String? _errorTranslationKey;
  String? _mutationErrorKey;

  // Feature flag & season context from GET /api/v1/meta/config
  bool _isFavoritesEnabled = true;
  String _seasonBadge = '';

  // Concurrency guard
  int _currentRequestId = 0;

  FavoritesProvider(this._repository);

  // Getters
  List<CampaignModel> get favoriteCampaigns => List.unmodifiable(_favoriteCampaigns);
  Set<int> get favoriteIds => Set.unmodifiable(_favoriteIds);
  int get count => _favoriteCampaigns.length;

  bool isFavorited(int campaignId) => _favoriteIds.contains(campaignId);
  bool isMutating(int campaignId) => _mutationInProgressIds.contains(campaignId);

  bool get isLoading => _isLoading;
  bool get isRefreshing => _isRefreshing;
  bool get hasError => _errorTranslationKey != null;
  String? get errorTranslationKey => _errorTranslationKey;
  String? get mutationErrorKey => _mutationErrorKey;

  bool get isFavoritesEnabled => _isFavoritesEnabled;
  String get seasonBadge => _seasonBadge;

  bool get isEmpty => !_isLoading && !hasError && _favoriteCampaigns.isEmpty;

  /// Initialize provider with optional season badge and authentication check
  Future<void> init({String? seasonBadge, bool isAuthenticated = false}) async {
    if (seasonBadge != null && seasonBadge.isNotEmpty) {
      _seasonBadge = seasonBadge;
    }

    await _checkPlatformConfig();

    if (!isAuthenticated) {
      _favoriteCampaigns = [];
      _favoriteIds.clear();
      _isLoading = false;
      _isRefreshing = false;
      _errorTranslationKey = null;
      notifyListeners();
      return;
    }

    await loadFavorites(isRefresh: false);
  }

  /// Check backend platform configuration for favorites_enabled feature flag
  Future<void> _checkPlatformConfig() async {
    try {
      final config = await _repository.getMetaConfig();
      final features = config['features'] as Map<String, dynamic>?;
      if (features != null && features.containsKey('favorites_enabled')) {
        _isFavoritesEnabled = features['favorites_enabled'] == true;
      }
      final badge = config['season_badge']?.toString();
      if (badge != null && badge.isNotEmpty) {
        _seasonBadge = badge;
      }
    } catch (_) {
      // Non-blocking metadata check
    }
  }

  /// Load authenticated favorites from canonical GET /api/v1/favorites
  Future<void> loadFavorites({bool isRefresh = false}) async {
    final requestId = ++_currentRequestId;

    if (!_isFavoritesEnabled) {
      _errorTranslationKey = 'favorites.feature_disabled';
      _isLoading = false;
      _isRefreshing = false;
      notifyListeners();
      return;
    }

    if (isRefresh) {
      _isRefreshing = true;
    } else {
      _isLoading = true;
    }
    _errorTranslationKey = null;
    notifyListeners();

    try {
      final results = await _repository.getFavoriteCampaigns();

      if (requestId != _currentRequestId) return;

      _favoriteCampaigns = results;
      _favoriteIds.clear();
      for (final camp in results) {
        _favoriteIds.add(camp.id);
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

  /// Toggle favorite status via authentic API with optimistic update & rollback on error
  Future<bool> toggleFavorite({
    required int campaignId,
    CampaignModel? campaignSummary,
  }) async {
    if (!_isFavoritesEnabled) {
      _errorTranslationKey = 'favorites.feature_disabled';
      notifyListeners();
      return false;
    }

    if (_mutationInProgressIds.contains(campaignId)) {
      return false; // Prevent concurrent requests for the same campaign
    }

    _mutationInProgressIds.add(campaignId);
    final isFav = _favoriteIds.contains(campaignId);

    // Save rollback snapshot
    final backupCampaigns = List<CampaignModel>.from(_favoriteCampaigns);
    final backupIds = Set<int>.from(_favoriteIds);

    // Optimistic UI mutation
    if (isFav) {
      _favoriteIds.remove(campaignId);
      _favoriteCampaigns.removeWhere((c) => c.id == campaignId);
    } else {
      _favoriteIds.add(campaignId);
      if (campaignSummary != null) {
        _favoriteCampaigns.removeWhere((c) => c.id == campaignId);
        _favoriteCampaigns.insert(0, campaignSummary);
      }
    }
    notifyListeners();

    try {
      if (isFav) {
        await _repository.removeFavorite(campaignId);
      } else {
        await _repository.addFavorite(campaignId);
      }
      _mutationInProgressIds.remove(campaignId);
      _mutationErrorKey = null;
      notifyListeners();
      return true;
    } on AppException catch (e) {
      // Rollback on server failure
      _favoriteCampaigns = backupCampaigns;
      _favoriteIds.clear();
      _favoriteIds.addAll(backupIds);
      _mutationInProgressIds.remove(campaignId);
      _mutationErrorKey = e.translationKey;
      notifyListeners();
      return false;
    } catch (_) {
      // Rollback on unexpected failure
      _favoriteCampaigns = backupCampaigns;
      _favoriteIds.clear();
      _favoriteIds.addAll(backupIds);
      _mutationInProgressIds.remove(campaignId);
      _mutationErrorKey = 'errors.unknown';
      notifyListeners();
      return false;
    }
  }

  /// Remove campaign from favorites
  Future<bool> removeFavorite(int campaignId) async {
    return toggleFavorite(campaignId: campaignId);
  }

  /// Synchronize favorites IDs from an external list (e.g. from home or catalog initial payload)
  void syncFavoriteIds(Iterable<int> ids) {
    _favoriteIds.clear();
    _favoriteIds.addAll(ids);
    notifyListeners();
  }

  /// Reset on user logout
  void clear() {
    _favoriteCampaigns = [];
    _favoriteIds.clear();
    _mutationInProgressIds.clear();
    _errorTranslationKey = null;
    notifyListeners();
  }
}
