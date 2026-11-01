import '../../../core/api/api_client.dart';
import '../../../core/api/api_endpoints.dart';
import '../../../core/errors/app_exception.dart';

/// Favorites Repository connecting to canonical backend /api/v1/favorites
class FavoritesRepository {
  final ApiClient _apiClient;

  FavoritesRepository({ApiClient? apiClient}) : _apiClient = apiClient ?? ApiClient();

  /// Fetch user favorite campaigns list from backend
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
