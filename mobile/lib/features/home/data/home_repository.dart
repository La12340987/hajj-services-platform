import '../../../core/api/api_client.dart';
import '../../../core/api/api_endpoints.dart';
import '../../../core/errors/app_exception.dart';
import '../../campaigns/data/models/campaign_model.dart';

/// Repository for Home screen data retrieval from canonical PHP backend
class HomeRepository {
  final ApiClient _apiClient;

  HomeRepository({ApiClient? apiClient}) : _apiClient = apiClient ?? ApiClient();

  /// Retrieve platform meta configuration (season, badge, platform name, feature flags)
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

  /// Retrieve published featured campaigns strictly from real database records
  Future<List<CampaignModel>> getFeaturedCampaigns({int limit = 5}) async {
    try {
      final response = await _apiClient.get(
        ApiEndpoints.campaigns,
        queryParameters: {
          'per_page': limit.toString(),
          'sort': 'updated',
        },
      );

      final itemsRaw = (response['data'] as List<dynamic>?) ?? [];
      final campaigns = itemsRaw
          .map((item) => CampaignModel.fromJson(item as Map<String, dynamic>))
          .where((camp) => camp.isPublished)
          .toList();

      return campaigns;
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Retrieve standard services list from canonical backend catalog
  Future<List<Map<String, dynamic>>> getServices() async {
    try {
      final response = await _apiClient.get(ApiEndpoints.services);
      final data = (response['data'] as Map<String, dynamic>?) ?? {};
      final list = (data['services'] as List<dynamic>?) ?? [];
      return list.cast<Map<String, dynamic>>();
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }
}

