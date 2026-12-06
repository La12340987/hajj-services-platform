import '../../../core/api/api_client.dart';
import '../../../core/api/api_endpoints.dart';
import '../../../core/errors/app_exception.dart';
import 'models/campaign_service_model.dart';
import 'models/master_service_model.dart';

/// Response wrapper for Public Services Discovery
class ServicesDiscoveryData {
  final List<MasterServiceModel> services;
  final List<CampaignServiceModel> campaignServices;
  final List<String> categories;

  const ServicesDiscoveryData({
    required this.services,
    required this.campaignServices,
    required this.categories,
  });
}

/// Services Repository connecting to canonical backend /api/v1/services, /api/v1/campaigns/{id}/services, and /api/v1/meta/config
class ServicesRepository {
  final ApiClient _apiClient;

  ServicesRepository({ApiClient? apiClient}) : _apiClient = apiClient ?? ApiClient();

  /// Fetch standard platform services catalog with optional search and category filters
  Future<ServicesDiscoveryData> getServicesCatalog({
    String? search,
    String? category,
    int? serviceId,
    int? campaignId,
  }) async {
    try {
      final query = <String, dynamic>{
        if (search != null && search.trim().isNotEmpty) 'q': search.trim(),
        if (category != null && category.trim().isNotEmpty) 'category': category.trim(),
        if (serviceId != null && serviceId > 0) 'service_id': serviceId.toString(),
        if (campaignId != null && campaignId > 0) 'campaign_id': campaignId.toString(),
      };

      final response = await _apiClient.get(
        ApiEndpoints.services,
        queryParameters: query,
      );

      final data = response['data'] as Map<String, dynamic>? ?? {};
      final servicesRaw = (data['services'] as List<dynamic>?) ?? [];
      final services = servicesRaw
          .map((item) => MasterServiceModel.fromJson(item as Map<String, dynamic>))
          .toList();

      final campaignServicesRaw = (data['campaign_services'] as List<dynamic>?) ?? [];
      final campaignServices = campaignServicesRaw
          .map((item) => CampaignServiceModel.fromJson(item as Map<String, dynamic>))
          .where((item) => item.isPublished)
          .toList();

      final meta = (response['meta'] as Map<String, dynamic>?) ?? {};
      final categoriesRaw = (meta['categories'] as List<dynamic>?) ?? [];
      final categories = categoriesRaw.map((c) => c.toString()).toList();

      return ServicesDiscoveryData(
        services: services,
        campaignServices: campaignServices,
        categories: categories,
      );
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Legacy helper for raw map representation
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
