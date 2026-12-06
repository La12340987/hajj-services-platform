import '../../../core/api/api_client.dart';
import '../../../core/api/api_endpoints.dart';
import '../../../core/errors/app_exception.dart';
import 'models/campaign_transportation_model.dart';
import 'models/transport_mode_model.dart';

/// Repository for Public Transportation Discovery across published campaigns
class TransportationRepository {
  final ApiClient _apiClient;

  TransportationRepository({ApiClient? apiClient}) : _apiClient = apiClient ?? ApiClient();

  /// Fetch public published transportation records with filters & pagination
  Future<Map<String, dynamic>> getTransportation({
    String? search,
    int? modeId,
    String? routeType,
    int? campaignId,
    int page = 1,
    int perPage = 12,
  }) async {
    try {
      final query = <String, dynamic>{
        if (search != null && search.trim().isNotEmpty) 'q': search.trim(),
        if (modeId != null && modeId > 0) 'mode_id': modeId.toString(),
        if (routeType != null && routeType.trim().isNotEmpty) 'route_type': routeType.trim(),
        if (campaignId != null && campaignId > 0) 'campaign_id': campaignId.toString(),
        'page': page.toString(),
        'per_page': perPage.toString(),
      };

      final response = await _apiClient.get(
        ApiEndpoints.transportation,
        queryParameters: query,
      );

      final itemsRaw = (response['data'] as List<dynamic>?) ?? [];
      final routes = itemsRaw
          .map((item) => CampaignTransportationModel.fromJson(item as Map<String, dynamic>))
          .where((item) => item.isPublished) // Strictly published campaigns only
          .toList();

      final pagination = (response['pagination'] as Map<String, dynamic>?) ?? {};

      // Parse metadata from meta
      final meta = (response['meta'] as Map<String, dynamic>?) ?? {};
      final modesRaw = (meta['modes'] as List<dynamic>?) ?? [];
      final modes = modesRaw
          .map((m) => TransportModeModel.fromJson(m as Map<String, dynamic>))
          .toList();

      final routeTypesRaw = (meta['route_types'] as List<dynamic>?) ?? [];
      final routeTypes = routeTypesRaw.map((r) => r.toString()).toList();

      return {
        'items': routes,
        'pagination': pagination,
        'modes': modes,
        'route_types': routeTypes,
      };
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Retrieve platform meta configuration (season, badge, etc.)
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

