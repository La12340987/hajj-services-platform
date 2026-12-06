import '../../../core/api/api_client.dart';
import '../../../core/api/api_endpoints.dart';
import '../../../core/errors/app_exception.dart';
import '../../campaigns/data/models/campaign_details_model.dart';

/// Canonical comparison response including cross-season metadata
class CompareCampaignsResult {
  final List<CampaignDetailsModel> campaigns;
  final bool isCrossSeason;
  final List<int> seasons;
  final String? crossSeasonNoticeAr;
  final String? crossSeasonNoticeEn;
  final String? crossSeasonNoticeLocalized;

  const CompareCampaignsResult({
    required this.campaigns,
    required this.isCrossSeason,
    required this.seasons,
    this.crossSeasonNoticeAr,
    this.crossSeasonNoticeEn,
    this.crossSeasonNoticeLocalized,
  });

  String? localizedNotice(String langCode) {
    if (crossSeasonNoticeLocalized != null && crossSeasonNoticeLocalized!.isNotEmpty) {
      return crossSeasonNoticeLocalized;
    }
    return langCode == 'en' ? crossSeasonNoticeEn : crossSeasonNoticeAr;
  }
}

/// Campaign Compare Repository connecting to canonical backend /api/v1/campaigns/compare and /api/v1/meta/config
class CompareRepository {
  final ApiClient _apiClient;

  CompareRepository({ApiClient? apiClient}) : _apiClient = apiClient ?? ApiClient();

  /// Compare 2 to 3 published campaigns side by side (with cross-season metadata)
  Future<CompareCampaignsResult> compareCampaignsWithMeta(List<int> campaignIds) async {
    if (campaignIds.length < 2 || campaignIds.length > 3) {
      throw const ValidationException(
        errors: {'ids': 'Comparison requires between 2 and 3 campaigns'},
        translationKey: 'compare.min_selection_notice',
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
      final campaigns = list
          .map((item) => CampaignDetailsModel.fromJson(item as Map<String, dynamic>))
          .toList();

      final rawSeasons = (data['seasons'] as List<dynamic>?) ?? [];
      final seasons = rawSeasons
          .map((s) => int.tryParse(s.toString()))
          .whereType<int>()
          .toList();
      final derivedSeasons = seasons.isNotEmpty
          ? seasons
          : campaigns.map((c) => c.seasonYear).where((y) => y > 0).toSet().toList();

      final isCrossSeason = data['is_cross_season'] == true || derivedSeasons.toSet().length > 1;
      final noticeMap = data['cross_season_notice'] is Map<String, dynamic>
          ? data['cross_season_notice'] as Map<String, dynamic>
          : null;

      return CompareCampaignsResult(
        campaigns: campaigns,
        isCrossSeason: isCrossSeason,
        seasons: derivedSeasons,
        crossSeasonNoticeAr: noticeMap?['ar']?.toString(),
        crossSeasonNoticeEn: noticeMap?['en']?.toString(),
        crossSeasonNoticeLocalized: noticeMap?['localized']?.toString(),
      );
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Backward-compatible wrapper returning only the list of compared campaigns
  Future<List<CampaignDetailsModel>> compareCampaigns(List<int> campaignIds) async {
    final result = await compareCampaignsWithMeta(campaignIds);
    return result.campaigns;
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
