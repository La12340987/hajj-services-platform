import 'dart:async';
import 'package:flutter/material.dart';
import '../../../../core/errors/app_exception.dart';
import '../../data/guide_repository.dart';
import '../../data/models/guide_article_model.dart';
import '../../data/models/guide_category_model.dart';
import '../../data/models/guide_faq_model.dart';

/// State management for Hajj Guide Discovery Screen
/// Authoritative: Loads published CMS guide categories, articles, and FAQs from backend
class GuideProvider extends ChangeNotifier {
  final GuideRepository _repository;

  List<GuideCategoryModel> _categories = [];
  List<GuideArticleModel> _articles = [];
  List<GuideFaqModel> _faqs = [];

  String? _selectedCategorySlug;
  String _searchQuery = '';

  bool _isLoading = true;
  bool _isRefreshing = false;
  String? _errorTranslationKey;

  Timer? _debounceTimer;

  GuideProvider(this._repository);

  List<GuideCategoryModel> get categories => _categories;
  List<GuideArticleModel> get articles => _articles;
  List<GuideFaqModel> get faqs => _faqs;
  String? get selectedCategorySlug => _selectedCategorySlug;
  String get searchQuery => _searchQuery;
  bool get isLoading => _isLoading;
  bool get isRefreshing => _isRefreshing;
  String? get errorTranslationKey => _errorTranslationKey;
  bool get hasError => _errorTranslationKey != null;

  /// Returns true if the currently selected category is the FAQ section
  bool get isFaqCategorySelected => _selectedCategorySlug == 'faq';

  /// Initial or refresh fetch of guide data
  Future<void> loadGuideData({bool isRefresh = false}) async {
    if (isRefresh) {
      _isRefreshing = true;
    } else {
      _isLoading = true;
    }
    _errorTranslationKey = null;
    notifyListeners();

    try {
      // 1. Fetch categories if empty or refreshing
      if (_categories.isEmpty || isRefresh) {
        _categories = await _repository.getCategories();
      }

      // 2. Fetch published content
      await _fetchActiveContent();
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

  /// Select a category filter (null = all categories)
  Future<void> selectCategory(String? slug) async {
    if (_selectedCategorySlug == slug) return;
    _selectedCategorySlug = slug;
    _isLoading = true;
    _errorTranslationKey = null;
    notifyListeners();

    try {
      await _fetchActiveContent();
    } on AppException catch (e) {
      _errorTranslationKey = e.translationKey;
    } catch (_) {
      _errorTranslationKey = 'errors.server';
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  /// Debounced server-side search input (approx 400ms debounce)
  void onSearchChanged(String query) {
    _searchQuery = query;
    _debounceTimer?.cancel();
    _debounceTimer = Timer(const Duration(milliseconds: 400), () async {
      _isLoading = true;
      _errorTranslationKey = null;
      notifyListeners();

      try {
        await _fetchActiveContent();
      } on AppException catch (e) {
        _errorTranslationKey = e.translationKey;
      } catch (_) {
        _errorTranslationKey = 'errors.server';
      } finally {
        _isLoading = false;
        notifyListeners();
      }
    });
  }

  /// Clear active search query
  void clearSearch() {
    if (_searchQuery.isEmpty) return;
    _searchQuery = '';
    _debounceTimer?.cancel();
    _isLoading = true;
    notifyListeners();

    _fetchActiveContent().then((_) {
      _isLoading = false;
      notifyListeners();
    }).catchError((e) {
      _isLoading = false;
      _errorTranslationKey = e is AppException ? e.translationKey : 'errors.server';
      notifyListeners();
    });
  }

  Future<void> _fetchActiveContent() async {
    if (isFaqCategorySelected) {
      _faqs = await _repository.getFaqs(section: 'faq');
      _articles = [];
    } else {
      _articles = await _repository.getArticles(
        category: _selectedCategorySlug,
        search: _searchQuery.isNotEmpty ? _searchQuery : null,
      );
      // Also load FAQs if "All" is selected and search is empty
      if (_selectedCategorySlug == null && _searchQuery.isEmpty) {
        _faqs = await _repository.getFaqs();
      } else {
        _faqs = [];
      }
    }
  }

  @override
  void dispose() {
    _debounceTimer?.cancel();
    super.dispose();
  }
}

