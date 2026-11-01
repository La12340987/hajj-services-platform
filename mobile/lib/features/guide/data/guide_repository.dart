import '../../../core/api/api_client.dart';
import '../../../core/api/api_endpoints.dart';
import '../../../core/errors/app_exception.dart';

/// Hajj Guide Repository connecting to canonical backend /api/v1/guide/*
class GuideRepository {
  final ApiClient _apiClient;

  GuideRepository({ApiClient? apiClient}) : _apiClient = apiClient ?? ApiClient();

  /// Fetch active guide categories / sections
  Future<List<Map<String, dynamic>>> getCategories() async {
    try {
      final response = await _apiClient.get(ApiEndpoints.guideCategories);
      final data = response['data'] as Map<String, dynamic>? ?? {};
      final list = (data['categories'] as List<dynamic>?) ?? [];
      return list.cast<Map<String, dynamic>>();
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Fetch published guide articles with optional category/type filter
  Future<List<Map<String, dynamic>>> getArticles({String? category, String? type}) async {
    try {
      final queryParams = <String, String>{};
      if (category != null && category.isNotEmpty) {
        queryParams['category'] = category;
      }
      if (type != null && type.isNotEmpty) {
        queryParams['type'] = type;
      }

      final response = await _apiClient.get(
        ApiEndpoints.guideArticles,
        queryParameters: queryParams.isNotEmpty ? queryParams : null,
      );
      final data = response['data'] as Map<String, dynamic>? ?? {};
      final list = (data['articles'] as List<dynamic>?) ?? [];
      return list.cast<Map<String, dynamic>>();
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Fetch single published article with body and related FAQs
  Future<Map<String, dynamic>> getArticleDetail(String slug) async {
    try {
      final response = await _apiClient.get(ApiEndpoints.guideArticleDetail(slug));
      return (response['data'] as Map<String, dynamic>?) ?? {};
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }
}
