import '../../../core/api/api_client.dart';
import '../../../core/api/api_endpoints.dart';
import '../../../core/errors/app_exception.dart';
import '../../campaigns/data/models/campaign_model.dart';

/// Campaign Compare Repository connecting to canonical backend /api/v1/campaigns/compare
class CompareRepository {
  final ApiClient _apiClient;

  CompareRepository({ApiClient? apiClient}) : _apiClient = apiClient ?? ApiClient();

  /// Compare 2 to 3 published campaigns side by side
  Future<List<CampaignModel>> compareCampaigns(List<int> campaignIds) async {
    if (campaignIds.length < 2 || campaignIds.length > 3) {
      throw const ValidationException(
        errors: {'ids': 'Comparison requires between 2 and 3 campaigns'},
        translationKey: 'catalog.compare_min_notice',
        technicalMessage: 'Comparison requires between 2 and 3 campaigns.',
      );
    }

    try {
      final response = await _apiClient.get(
        ApiEndpoints.campaignsCompare,
        queryParameters: {'ids': campaignIds.join(',')},
      );
      final data = response['data'] as Map<String, dynamic>? ?? {};
      final list = (data['campaigns'] as List<dynamic>?) ?? [];
      return list
          .map((item) => CampaignModel.fromJson(item as Map<String, dynamic>))
          .toList();
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }
}
