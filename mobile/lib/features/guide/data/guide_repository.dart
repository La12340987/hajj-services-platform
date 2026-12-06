import '../../../core/api/api_client.dart';
import '../../../core/api/api_endpoints.dart';
import '../../../core/errors/app_exception.dart';
import 'models/guide_article_detail_model.dart';
import 'models/guide_article_model.dart';
import 'models/guide_category_model.dart';
import 'models/guide_faq_model.dart';

/// Hajj Guide Repository connecting to canonical backend /api/v1/guide/*
class GuideRepository {
  final ApiClient _apiClient;

  GuideRepository({ApiClient? apiClient}) : _apiClient = apiClient ?? ApiClient();

  /// Fetch active guide categories / sections
  Future<List<GuideCategoryModel>> getCategories() async {
    try {
      final response = await _apiClient.get(ApiEndpoints.guideCategories);
      final data = response['data'] as Map<String, dynamic>? ?? {};
      final list = (data['categories'] as List<dynamic>?) ?? [];
      return list
          .map((item) => GuideCategoryModel.fromJson(item as Map<String, dynamic>))
          .toList();
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Fetch published guide articles with optional category/type/search filter
  Future<List<GuideArticleModel>> getArticles({
    String? category,
    String? type,
    String? search,
  }) async {
    try {
      final queryParams = <String, String>{};
      if (category != null && category.isNotEmpty) {
        queryParams['category'] = category;
      }
      if (type != null && type.isNotEmpty) {
        queryParams['type'] = type;
      }
      if (search != null && search.trim().isNotEmpty) {
        queryParams['q'] = search.trim();
      }

      final response = await _apiClient.get(
        ApiEndpoints.guideArticles,
        queryParameters: queryParams.isNotEmpty ? queryParams : null,
      );
      final data = response['data'] as Map<String, dynamic>? ?? {};
      final list = (data['articles'] as List<dynamic>?) ?? [];
      return list
          .map((item) => GuideArticleModel.fromJson(item as Map<String, dynamic>))
          .toList();
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Fetch published FAQs with optional section filtering
  Future<List<GuideFaqModel>> getFaqs({String? section}) async {
    try {
      final queryParams = <String, String>{};
      if (section != null && section.isNotEmpty) {
        queryParams['section'] = section;
      }

      final response = await _apiClient.get(
        ApiEndpoints.guideFaqs,
        queryParameters: queryParams.isNotEmpty ? queryParams : null,
      );
      final data = response['data'] as Map<String, dynamic>? ?? {};
      final list = (data['faqs'] as List<dynamic>?) ?? [];
      return list
          .map((item) => GuideFaqModel.fromJson(item as Map<String, dynamic>))
          .toList();
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Fetch single published article with body and related FAQs
  Future<GuideArticleDetailModel> getArticleDetail(String slug) async {
    try {
      final response = await _apiClient.get(ApiEndpoints.guideArticleDetail(slug));
      final data = (response['data'] as Map<String, dynamic>?) ?? {};
      return GuideArticleDetailModel.fromJson(data);
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }
}
