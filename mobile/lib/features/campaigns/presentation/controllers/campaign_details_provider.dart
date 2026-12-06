import 'package:flutter/material.dart';
import '../../../../core/errors/app_exception.dart';
import '../../../favorites/data/favorites_repository.dart';
import '../../../favorites/presentation/controllers/favorites_provider.dart';
import '../../data/campaign_repository.dart';
import '../../data/models/campaign_details_model.dart';
import '../../data/models/campaign_model.dart';

/// State management for Campaign Details Screen
/// Authoritative: Refreshes full details from backend and avoids stale summary trust
class CampaignDetailsProvider extends ChangeNotifier {
  final CampaignRepository _campaignRepository;
  final int campaignId;
  final String? slug;

  CampaignDetailsModel? _details;
  CampaignModel? _placeholderCampaign;
  bool _isLoading = true;
  bool _isRefreshing = false;
  bool _isNotFound = false;
  String? _errorTranslationKey;
  bool _isFavorited = false;
  bool _isCompared = false;
  FavoritesProvider? _favoritesProvider;

  CampaignDetailsProvider({
    required CampaignRepository campaignRepository,
    required this.campaignId,
    this.slug,
    CampaignModel? initialPlaceholder,
  })  : _campaignRepository = campaignRepository,
        _placeholderCampaign = initialPlaceholder;

  void attachFavoritesProvider(FavoritesProvider provider) {
    _favoritesProvider = provider;
  }

  CampaignDetailsModel? get details => _details;
  CampaignModel? get placeholderCampaign => _placeholderCampaign;
  bool get isLoading => _isLoading;
  bool get isRefreshing => _isRefreshing;
  bool get isNotFound => _isNotFound;
  String? get errorTranslationKey => _errorTranslationKey;
  bool get hasError => _errorTranslationKey != null;
  bool get isFavorited => _favoritesProvider?.isFavorited(campaignId) ?? _isFavorited;
  bool get isCompared => _isCompared;

  /// Load canonical details from Backend
  Future<void> loadDetails({
    bool isRefresh = false,
    FavoritesRepository? favoritesRepo,
    bool isAuthenticated = false,
    Set<int>? currentCompareIds,
  }) async {
    if (isRefresh) {
      _isRefreshing = true;
    } else {
      _isLoading = true;
    }
    _errorTranslationKey = null;
    _isNotFound = false;
    notifyListeners();

    try {
      final freshDetails = await _campaignRepository.getCampaignDetails(campaignId);
      _details = freshDetails;
      _placeholderCampaign = null; // Backend data is now authoritative

      // Sync favorite state if authenticated
      if (isAuthenticated && favoritesRepo != null) {
        try {
          final favs = await favoritesRepo.getFavorites();
          _isFavorited = favs.any((f) {
            final id = f['campaign_id'] ?? f['id'];
            return id != null && int.tryParse(id.toString()) == campaignId;
          });
        } catch (_) {
          // Non-blocking
        }
      }

      // Sync compare state
      if (currentCompareIds != null) {
        _isCompared = currentCompareIds.contains(campaignId);
      }

      _isLoading = false;
      _isRefreshing = false;
      _isNotFound = false;
      _errorTranslationKey = null;
      notifyListeners();
    } on NotFoundException {
      _details = null;
      _placeholderCampaign = null; // Do NOT retain placeholder if not found/unpublished
      _isNotFound = true;
      _errorTranslationKey = null;
      _isLoading = false;
      _isRefreshing = false;
      notifyListeners();
    } on AppException catch (e) {
      _details = null;
      _placeholderCampaign = null;
      _isNotFound = false;
      _errorTranslationKey = e.translationKey;
      _isLoading = false;
      _isRefreshing = false;
      notifyListeners();
    } catch (_) {
      _details = null;
      _placeholderCampaign = null;
      _isNotFound = false;
      _errorTranslationKey = 'errors.unknown';
      _isLoading = false;
      _isRefreshing = false;
      notifyListeners();
    }
  }

  /// Toggle favorite on current campaign
  Future<bool> toggleFavorite({
    required bool isAuthenticated,
    required FavoritesRepository favoritesRepo,
  }) async {
    if (!isAuthenticated) return false;

    if (_favoritesProvider != null) {
      final success = await _favoritesProvider!.toggleFavorite(
        campaignId: campaignId,
        campaignSummary: _details?.toCampaignModel() ?? _placeholderCampaign,
      );
      _isFavorited = _favoritesProvider!.isFavorited(campaignId);
      notifyListeners();
      return success;
    }

    final nextFav = !_isFavorited;
    _isFavorited = nextFav;
    notifyListeners();

    try {
      if (nextFav) {
        await favoritesRepo.addFavorite(campaignId);
      } else {
        await favoritesRepo.removeFavorite(campaignId);
      }
      return true;
    } catch (_) {
      // Revert on error
      _isFavorited = !nextFav;
      notifyListeners();
      return false;
    }
  }

  /// Set compare state
  void setCompared(bool compared) {
    if (_isCompared != compared) {
      _isCompared = compared;
      notifyListeners();
    }
  }
}
