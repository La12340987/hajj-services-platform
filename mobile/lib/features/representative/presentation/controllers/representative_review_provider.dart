import 'package:flutter/material.dart';
import '../../../../core/errors/app_exception.dart';
import '../../data/models/representative_dashboard_model.dart';
import '../../data/representative_repository.dart';

class RepresentativeReviewProvider extends ChangeNotifier {
  final RepresentativeRepository _repository;

  bool _isLoading = false;
  bool _isLoadingMore = false;
  RepresentativeKpiModel _kpis = RepresentativeKpiModel.empty();
  List<String> _seasons = [];
  List<RepresentativeCampaignItemModel> _items = [];
  String _selectedStatus = 'all';
  String? _selectedSeason;
  String _selectedSort = 'updated_desc';
  int _page = 1;
  int _totalPages = 0;
  int _total = 0;
  String? _errorMessage;

  RepresentativeReviewProvider({RepresentativeRepository? repository})
      : _repository = repository ?? RepresentativeRepository();

  bool get isLoading => _isLoading;
  bool get isLoadingMore => _isLoadingMore;
  RepresentativeKpiModel get kpis => _kpis;
  List<String> get seasons => List.unmodifiable(_seasons);
  List<RepresentativeCampaignItemModel> get items => List.unmodifiable(_items);
  String get selectedStatus => _selectedStatus;
  String? get selectedSeason => _selectedSeason;
  String get selectedSort => _selectedSort;
  int get page => _page;
  int get totalPages => _totalPages;
  int get total => _total;
  bool get hasMore => _page < _totalPages;
  bool get hasActiveFilters =>
      _selectedStatus != 'all' || _selectedSeason != null || _selectedSort != 'updated_desc';
  String? get errorMessage => _errorMessage;
  bool get hasError => _errorMessage != null;

  /// Total review-relevant count across approved, under_review, changes_requested, and rejected
  int get totalReviewCount =>
      _kpis.approved + _kpis.underReview + _kpis.changesRequested + _kpis.rejected;

  Future<void> loadReviews({bool refresh = false}) async {
    if (refresh) {
      _page = 1;
    }
    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      final result = await _repository.getReviewCampaigns(
        status: _selectedStatus,
        season: _selectedSeason,
        sort: _selectedSort,
        page: 1,
        perPage: 10,
      );
      _kpis = result.kpis;
      _seasons = result.seasons;
      _items = result.items;
      _page = result.page;
      _totalPages = result.totalPages;
      _total = result.total;
      _errorMessage = null;
    } on AppException catch (e) {
      _errorMessage = e.translationKey;
    } catch (_) {
      _errorMessage = 'errors.unknown';
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<void> loadNextPage() async {
    if (_isLoadingMore || _isLoading || !hasMore) return;

    _isLoadingMore = true;
    notifyListeners();

    try {
      final nextPage = _page + 1;
      final result = await _repository.getReviewCampaigns(
        status: _selectedStatus,
        season: _selectedSeason,
        sort: _selectedSort,
        page: nextPage,
        perPage: 10,
      );
      _kpis = result.kpis;
      _seasons = result.seasons;
      _items = [..._items, ...result.items];
      _page = result.page;
      _totalPages = result.totalPages;
      _total = result.total;
      _errorMessage = null;
    } catch (_) {
      // Retain existing loaded items cleanly on transient pagination failure
    } finally {
      _isLoadingMore = false;
      notifyListeners();
    }
  }

  Future<void> setStatus(String status) async {
    if (_selectedStatus == status) return;
    _selectedStatus = status;
    await loadReviews(refresh: true);
  }

  Future<void> setSeason(String? season) async {
    final normalized = (season == null || season == 'all') ? null : season;
    if (_selectedSeason == normalized) return;
    _selectedSeason = normalized;
    await loadReviews(refresh: true);
  }

  Future<void> setSort(String sort) async {
    if (_selectedSort == sort) return;
    _selectedSort = sort;
    await loadReviews(refresh: true);
  }

  Future<void> resetFilters() async {
    _selectedStatus = 'all';
    _selectedSeason = null;
    _selectedSort = 'updated_desc';
    await loadReviews(refresh: true);
  }

  void reset() {
    _isLoading = false;
    _isLoadingMore = false;
    _kpis = RepresentativeKpiModel.empty();
    _seasons = [];
    _items = [];
    _selectedStatus = 'all';
    _selectedSeason = null;
    _selectedSort = 'updated_desc';
    _page = 1;
    _totalPages = 0;
    _total = 0;
    _errorMessage = null;
    notifyListeners();
  }
}

