import '../../../core/api/api_client.dart';
import '../../../core/api/api_endpoints.dart';
import '../../../core/errors/app_exception.dart';
import 'models/campaign_meal_model.dart';
import 'models/meal_type_model.dart';

/// Repository for Public Meals & Catering Discovery across published campaigns
class MealsRepository {
  final ApiClient _apiClient;

  MealsRepository({ApiClient? apiClient}) : _apiClient = apiClient ?? ApiClient();

  /// Fetch public published meal records with filters & pagination
  Future<Map<String, dynamic>> getMeals({
    String? search,
    int? typeId,
    String? category,
    int? campaignId,
    int page = 1,
    int perPage = 12,
  }) async {
    try {
      final query = <String, dynamic>{
        if (search != null && search.trim().isNotEmpty) 'q': search.trim(),
        if (typeId != null && typeId > 0) 'type_id': typeId.toString(),
        if (category != null && category.trim().isNotEmpty) 'category': category.trim(),
        if (campaignId != null && campaignId > 0) 'campaign_id': campaignId.toString(),
        'page': page.toString(),
        'per_page': perPage.toString(),
      };

      final response = await _apiClient.get(
        ApiEndpoints.meals,
        queryParameters: query,
      );

      final itemsRaw = (response['data'] as List<dynamic>?) ?? [];
      final meals = itemsRaw
          .map((item) => CampaignMealModel.fromJson(item as Map<String, dynamic>))
          .where((item) => item.isPublished) // Strictly published campaigns only
          .toList();

      final pagination = (response['pagination'] as Map<String, dynamic>?) ?? {};

      // Parse metadata from meta
      final meta = (response['meta'] as Map<String, dynamic>?) ?? {};
      final typesRaw = (meta['types'] as List<dynamic>?) ?? [];
      final types = typesRaw
          .map((t) => MealTypeModel.fromJson(t as Map<String, dynamic>))
          .toList();

      final categoriesRaw = (meta['categories'] as List<dynamic>?) ?? [];
      final categories = categoriesRaw.map((c) => c.toString()).toList();

      return {
        'items': meals,
        'pagination': pagination,
        'types': types,
        'categories': categories,
      };
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Retrieve platform meta configuration (season badge, etc.)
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
}

