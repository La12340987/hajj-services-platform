import '../../../core/api/api_client.dart';
import '../../../core/api/api_endpoints.dart';
import '../../../core/errors/app_exception.dart';
import '../../campaigns/data/models/campaign_model.dart';

/// Favorites Repository connecting to canonical backend /api/v1/favorites
class FavoritesRepository {
  final ApiClient _apiClient;

  FavoritesRepository({ApiClient? apiClient}) : _apiClient = apiClient ?? ApiClient();

  /// Fetch user favorite campaigns list from backend (raw maps)
  Future<List<Map<String, dynamic>>> getFavorites() async {
    try {
      final response = await _apiClient.get(ApiEndpoints.favorites);
      final data = response['data'] as Map<String, dynamic>? ?? {};
      final list = (data['favorites'] as List<dynamic>?) ?? [];
      return list.cast<Map<String, dynamic>>();
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Fetch user favorite campaigns parsed into canonical CampaignModel list
  Future<List<CampaignModel>> getFavoriteCampaigns() async {
    final list = await getFavorites();
    return list.map((item) => CampaignModel.fromJson(item)).toList();
  }

  /// Fetch platform configuration to evaluate feature flags and season context
  Future<Map<String, dynamic>> getMetaConfig() async {
    try {
      final response = await _apiClient.get(ApiEndpoints.metaConfig);
      return (response['data'] as Map<String, dynamic>?) ?? {};
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Add campaign to favorites
  Future<bool> addFavorite(int campaignId) async {
    try {
      final response = await _apiClient.post(ApiEndpoints.favoriteItem(campaignId));
      return response['success'] == true;
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Remove campaign from favorites
  Future<bool> removeFavorite(int campaignId) async {
    try {
      final response = await _apiClient.delete(ApiEndpoints.favoriteItem(campaignId));
      return response['success'] == true;
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }
}
