import 'package:flutter/material.dart';
import '../../../../core/errors/app_exception.dart';
import '../../../campaigns/data/models/campaign_model.dart';
import '../../../favorites/data/favorites_repository.dart';
import '../../../favorites/presentation/controllers/favorites_provider.dart';
import '../../data/home_repository.dart';

enum HomeState {
  initial,
  loading,
  loaded,
  refreshing,
  error,
}

/// Provider managing Home screen reactive state and data synchronization
class HomeProvider extends ChangeNotifier {
  final HomeRepository _repository;

  HomeState _state = HomeState.initial;
  Map<String, dynamic>? _metaConfig;
  List<CampaignModel> _featuredCampaigns = [];
  List<Map<String, dynamic>> _services = [];
  final Set<int> _favoriteCampaignIds = {};
  FavoritesProvider? _favoritesProvider;
  String? _errorTranslationKey;
  void Function(Map<String, dynamic> metaConfig)? onMetaConfigUpdated;

  HomeProvider(this._repository);

  void attachFavoritesProvider(FavoritesProvider provider) {
    if (_favoritesProvider != provider) {
      _favoritesProvider = provider;
      notifyListeners();
    }
  }

  HomeState get state => _state;
  bool get isLoading => _state == HomeState.loading;
  bool get isRefreshing => _state == HomeState.refreshing;
  bool get hasError => _state == HomeState.error;
  bool get isLoaded => _state == HomeState.loaded;

  Map<String, dynamic>? get metaConfig => _metaConfig;
  List<CampaignModel> get featuredCampaigns => List.unmodifiable(_featuredCampaigns);
  List<Map<String, dynamic>> get services => List.unmodifiable(_services);
  Set<int> get favoriteCampaignIds => _favoritesProvider?.favoriteIds ?? Set.unmodifiable(_favoriteCampaignIds);
  String? get errorTranslationKey => _errorTranslationKey;
  String? get errorMessage => _errorTranslationKey;

  // Canonical season metadata retrieved directly from backend /api/v1/meta/config
  String get currentSeason => _metaConfig?['current_season']?.toString() ?? '';
  String get currentSeasonHijri => _metaConfig?['current_season_hijri']?.toString() ?? '';
  String get seasonBadge => _metaConfig?['season_badge']?.toString() ?? '';

  bool isCampaignFavorited(int campaignId) =>
      _favoritesProvider?.isFavorited(campaignId) ?? _favoriteCampaignIds.contains(campaignId);

  /// Load or refresh Home screen data from canonical APIs
  Future<void> loadHomeData({
    bool isRefresh = false,
    FavoritesRepository? favoritesRepo,
    bool isAuthenticated = false,
  }) async {
    if (isRefresh) {
      _state = HomeState.refreshing;
    } else {
      _state = HomeState.loading;
    }
    _errorTranslationKey = null;
    notifyListeners();

    try {
      // Parallel fetch of backend metaConfig, campaigns, and standard services
      final results = await Future.wait([
        _repository.getMetaConfig(),
        _repository.getFeaturedCampaigns(limit: 6),
        _repository.getServices(),
      ]);

      _metaConfig = results[0] as Map<String, dynamic>;
      onMetaConfigUpdated?.call(_metaConfig!);
      _featuredCampaigns = results[1] as List<CampaignModel>;
      _services = results[2] as List<Map<String, dynamic>>;

      // If user is authenticated, synchronize user favorite IDs from real API
      if (isAuthenticated && favoritesRepo != null) {
        try {
          final favs = await favoritesRepo.getFavorites();
          _favoriteCampaignIds.clear();
          for (final f in favs) {
            final id = f['campaign_id'] ?? f['id'];
            if (id != null) {
              final parsedId = int.tryParse(id.toString());
              if (parsedId != null) {
                _favoriteCampaignIds.add(parsedId);
              }
            }
          }
        } catch (_) {
          // Non-blocking: continue displaying home even if favorites sync fails
        }
      } else {
        _favoriteCampaignIds.clear();
      }

      _state = HomeState.loaded;
    } on AppException catch (e) {
      _errorTranslationKey = e.translationKey;
      _state = HomeState.error;
    } catch (_) {
      _errorTranslationKey = 'errors.unknown';
      _state = HomeState.error;
    }

    notifyListeners();
  }

  /// Toggle favorite status via authentic Favorites API
  Future<bool> toggleFavorite({
    required int campaignId,
    required FavoritesRepository favoritesRepo,
  }) async {
    if (_favoritesProvider != null) {
      return _favoritesProvider!.toggleFavorite(campaignId: campaignId);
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
    } catch (e) {
      // Revert optimistic update on error
      if (isFav) {
        _favoriteCampaignIds.add(campaignId);
      } else {
        _favoriteCampaignIds.remove(campaignId);
      }
      notifyListeners();
      return false;
    }
  }
}

