import '../../../core/api/api_client.dart';
import '../../../core/api/api_endpoints.dart';
import '../../../core/errors/app_exception.dart';
import 'models/campaign_housing_model.dart';
import 'models/housing_location_model.dart';

/// Repository for Public Accommodation Discovery across published campaigns
class AccommodationRepository {
  final ApiClient _apiClient;

  AccommodationRepository({ApiClient? apiClient}) : _apiClient = apiClient ?? ApiClient();

  /// Fetch public published accommodation records with filters & pagination
  Future<Map<String, dynamic>> getAccommodations({
    String? search,
    int? locationId,
    String? accommodationType,
    String? roomType,
    int page = 1,
    int perPage = 12,
  }) async {
    try {
      final query = <String, dynamic>{
        if (search != null && search.trim().isNotEmpty) 'q': search.trim(),
        if (locationId != null && locationId > 0) 'location_id': locationId.toString(),
        if (accommodationType != null && accommodationType.trim().isNotEmpty) 'type': accommodationType.trim(),
        if (roomType != null && roomType.trim().isNotEmpty) 'room_type': roomType.trim(),
        'page': page.toString(),
        'per_page': perPage.toString(),
      };

      final response = await _apiClient.get(
        ApiEndpoints.accommodations,
        queryParameters: query,
      );

      final itemsRaw = (response['data'] as List<dynamic>?) ?? [];
      final accommodations = itemsRaw
          .map((item) => CampaignHousingModel.fromJson(item as Map<String, dynamic>))
          .where((item) => item.isPublished) // Strictly published campaigns only
          .toList();

      final pagination = (response['pagination'] as Map<String, dynamic>?) ?? {};

      // Parse locations metadata from meta
      final meta = (response['meta'] as Map<String, dynamic>?) ?? {};
      final locationsRaw = (meta['locations'] as List<dynamic>?) ?? [];
      final locations = locationsRaw
          .map((loc) => HousingLocationModel.fromJson(loc as Map<String, dynamic>))
          .toList();

      return {
        'items': accommodations,
        'pagination': pagination,
        'locations': locations,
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

