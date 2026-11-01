import '../../../core/api/api_client.dart';
import '../../../core/api/api_endpoints.dart';
import '../../../core/errors/app_exception.dart';
import 'models/campaign_service_model.dart';

/// Services Repository connecting to canonical backend /api/v1/services and /api/v1/campaigns/{id}/services
class ServicesRepository {
  final ApiClient _apiClient;

  ServicesRepository({ApiClient? apiClient}) : _apiClient = apiClient ?? ApiClient();

  /// Fetch standard platform services catalog
  Future<List<Map<String, dynamic>>> getAllServices() async {
    try {
      final response = await _apiClient.get(ApiEndpoints.services);
      final data = response['data'] as Map<String, dynamic>? ?? {};
      final list = (data['services'] as List<dynamic>?) ?? [];
      return list.cast<Map<String, dynamic>>();
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Fetch offerings and included/optional services for a specific published campaign
  Future<List<CampaignServiceModel>> getCampaignServices(int campaignId) async {
    try {
      final response = await _apiClient.get(ApiEndpoints.campaignServices(campaignId));
      final data = response['data'] as Map<String, dynamic>? ?? {};
      final list = (data['services'] as List<dynamic>?) ?? [];
      return list
          .map((item) => CampaignServiceModel.fromJson(item as Map<String, dynamic>))
          .toList();
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }
}

