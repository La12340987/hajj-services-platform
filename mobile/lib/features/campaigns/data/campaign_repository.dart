import '../../../core/api/api_client.dart';
import '../../../core/api/api_endpoints.dart';
import '../../../core/errors/app_exception.dart';
import 'models/campaign_details_model.dart';
import 'models/campaign_model.dart';

/// Repository for Public Published Campaigns
class CampaignRepository {
  final ApiClient _apiClient;

  CampaignRepository({ApiClient? apiClient}) : _apiClient = apiClient ?? ApiClient();

  /// Fetch published campaigns catalog with optional filters and pagination
  Future<Map<String, dynamic>> getCampaigns({
    String? search,
    dynamic season,
    int? seasonYear,
    int? categoryId,
    String? city,
    String? region,
    String? departureCity,
    double? minPrice,
    double? maxPrice,
    int? transportModeId,
    int? housingLocationId,
    int? mealTypeId,
    String? verificationSummary,
    int page = 1,
    int perPage = 12,
    String sort = 'updated',
  }) async {
    try {
      final query = <String, dynamic>{
        if (search != null && search.trim().isNotEmpty) 'search': search.trim(),
        if (season != null && season.toString().isNotEmpty)
          'season': season.toString()
        else if (seasonYear != null && seasonYear > 0)
          'season': seasonYear.toString(),
        if (categoryId != null && categoryId > 0) 'category_id': categoryId.toString(),
        if (city != null && city.trim().isNotEmpty) 'city': city.trim(),
        if (region != null && region.trim().isNotEmpty) 'region': region.trim(),
        if (departureCity != null && departureCity.trim().isNotEmpty) 'departure_city': departureCity.trim(),
        if (minPrice != null) 'min_price': minPrice.toString(),
        if (maxPrice != null) 'max_price': maxPrice.toString(),
        if (transportModeId != null && transportModeId > 0) 'transport_mode_id': transportModeId.toString(),
        if (housingLocationId != null && housingLocationId > 0) 'housing_location_id': housingLocationId.toString(),
        if (mealTypeId != null && mealTypeId > 0) 'meal_type_id': mealTypeId.toString(),
        if (verificationSummary != null && verificationSummary.isNotEmpty) 'verification': verificationSummary,
        'page': page.toString(),
        'per_page': perPage.toString(),
        'sort': sort,
      };

      final response = await _apiClient.get(
        ApiEndpoints.campaigns,
        queryParameters: query,
      );

      final itemsRaw = (response['data'] as List<dynamic>?) ?? [];
      final campaigns = itemsRaw
          .map((item) => CampaignModel.fromJson(item as Map<String, dynamic>))
          .where((camp) => camp.isPublished) // Ensure published only
          .toList();

      final pagination = (response['pagination'] as Map<String, dynamic>?) ?? {};

      return {
        'campaigns': campaigns,
        'pagination': pagination,
      };
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Fetch reference options for dynamic filter lookups
  Future<Map<String, dynamic>> getFilters() async {
    try {
      final response = await _apiClient.get(ApiEndpoints.campaignFilters);
      return (response['data'] as Map<String, dynamic>?) ?? {};
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Fetch detailed view for a single published campaign
  Future<CampaignDetailsModel> getCampaignDetails(int id) async {
    try {
      final response = await _apiClient.get(ApiEndpoints.campaignDetails(id));
      final data = response['data'] as Map<String, dynamic>;
      final campaignJson = (data['campaign'] as Map<String, dynamic>?) ?? data;
      return CampaignDetailsModel.fromJson(campaignJson);
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Optional: fetch standalone services for a campaign
  Future<List<CampaignServiceItem>> getCampaignServices(int id) async {
    try {
      final response = await _apiClient.get(ApiEndpoints.campaignServices(id));
      final data = response['data'] as Map<String, dynamic>? ?? {};
      final list = (data['services'] as List<dynamic>?) ?? [];
      return list.map((s) => CampaignServiceItem.fromJson(s as Map<String, dynamic>)).toList();
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }
}

