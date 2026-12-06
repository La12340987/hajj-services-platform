import 'package:flutter/material.dart';
import '../../../../core/errors/app_exception.dart';
import '../../data/guide_repository.dart';
import '../../data/models/guide_article_detail_model.dart';
import '../../data/models/guide_article_model.dart';

/// State management for Guide Article Details Screen
/// Authoritative: Refreshes full article specifications from backend
class GuideArticleDetailsProvider extends ChangeNotifier {
  final GuideRepository _repository;
  final String slug;
  final GuideArticleModel? _placeholderArticle;

  GuideArticleDetailModel? _article;
  bool _isLoading = true;
  bool _isRefreshing = false;
  bool _isNotFound = false;
  String? _errorTranslationKey;

  GuideArticleDetailsProvider({
    required GuideRepository repository,
    required this.slug,
    GuideArticleModel? initialPlaceholder,
  })  : _repository = repository,
        _placeholderArticle = initialPlaceholder;

  GuideArticleDetailModel? get article => _article;
  GuideArticleModel? get placeholderArticle => _placeholderArticle;
  bool get isLoading => _isLoading;
  bool get isRefreshing => _isRefreshing;
  bool get isNotFound => _isNotFound;
  String? get errorTranslationKey => _errorTranslationKey;
  bool get hasError => _errorTranslationKey != null;

  /// Load fresh article details from backend
  Future<void> loadArticleDetails({bool isRefresh = false}) async {
    if (isRefresh) {
      _isRefreshing = true;
    } else {
      _isLoading = true;
    }
    _isNotFound = false;
    _errorTranslationKey = null;
    notifyListeners();

    try {
      final fetched = await _repository.getArticleDetail(slug);
      _article = fetched;
    } on NotFoundException {
      _isNotFound = true;
      _errorTranslationKey = 'guide.article_unavailable';
    } on AppException catch (e) {
      _errorTranslationKey = e.translationKey;
    } catch (_) {
      _errorTranslationKey = 'errors.server';
    } finally {
      _isLoading = false;
      _isRefreshing = false;
      notifyListeners();
    }
  }
}

