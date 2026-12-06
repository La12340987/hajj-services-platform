import '../../../core/api/api_client.dart';
import '../../../core/api/api_endpoints.dart';
import '../../../core/errors/app_exception.dart';
import 'models/campaign_review_model.dart';

/// Canonical Campaign Reviews Repository connecting Flutter to:
/// - GET    /api/v1/campaigns/{id}/reviews
/// - POST   /api/v1/campaigns/{id}/reviews
/// - PUT    /api/v1/reviews/{id}
/// - DELETE /api/v1/reviews/{id}
class CampaignReviewRepository {
  final ApiClient _apiClient;

  CampaignReviewRepository({ApiClient? apiClient})
      : _apiClient = apiClient ?? ApiClient();

  Future<CampaignReviewsPayload> getCampaignReviews(int campaignId, {int page = 1}) async {
    try {
      final response = await _apiClient.get(
        ApiEndpoints.campaignReviews(campaignId),
        queryParameters: {'page': page},
      );
      final data = response['data'] as Map<String, dynamic>;
      return CampaignReviewsPayload.fromJson(data);
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  Future<({CampaignReviewModel? review, String message})> submitReview({
    required int campaignId,
    required int rating,
    String? title,
    required String comment,
  }) async {
    try {
      final response = await _apiClient.post(
        ApiEndpoints.campaignReviews(campaignId),
        body: {
          'rating': rating,
          if (title != null && title.trim().isNotEmpty) 'review_title': title.trim(),
          'review_text': comment.trim(),
        },
      );
      final data = response['data'] as Map<String, dynamic>?;
      final rawReview = data?['review'];
      return (
        review: rawReview is Map<String, dynamic>
            ? CampaignReviewModel.fromJson(rawReview)
            : null,
        message: (response['message'] ?? '').toString(),
      );
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  Future<({CampaignReviewModel? review, String message})> updateReview({
    required int reviewId,
    required int rating,
    String? title,
    required String comment,
  }) async {
    try {
      final response = await _apiClient.put(
        ApiEndpoints.reviewItem(reviewId),
        body: {
          'rating': rating,
          'review_title': title?.trim() ?? '',
          'review_text': comment.trim(),
        },
      );
      final data = response['data'] as Map<String, dynamic>?;
      final rawReview = data?['review'];
      return (
        review: rawReview is Map<String, dynamic>
            ? CampaignReviewModel.fromJson(rawReview)
            : null,
        message: (response['message'] ?? '').toString(),
      );
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  Future<String> deleteReview(int reviewId) async {
    try {
      final response = await _apiClient.delete(ApiEndpoints.reviewItem(reviewId));
      return (response['message'] ?? '').toString();
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }
}
