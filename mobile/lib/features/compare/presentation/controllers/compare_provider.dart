import 'package:flutter/material.dart';
import '../../../../core/errors/app_exception.dart';
import '../../../campaigns/data/models/campaign_details_model.dart';
import '../../data/compare_repository.dart';

/// Provider managing comparison state, selected campaign IDs, canonical backend comparison data, and difference highlighting
class CompareProvider extends ChangeNotifier {
  final CompareRepository _repository;

  // Selected Campaign IDs (min 2, max 3)
  final Set<int> _selectedIds = <int>{};

  // Canonical comparison dataset loaded from GET /api/v1/campaigns/compare?ids=...
  List<CampaignDetailsModel> _campaigns = [];

  // Cross-season awareness
  bool _isCrossSeason = false;
  String? _crossSeasonNoticeAr;
  String? _crossSeasonNoticeEn;
  String? _crossSeasonNoticeLocalized;

  // Metadata
  String _seasonBadge = '';

  // UI & UX options
  bool _highlightDifferences = false;

  // Status flags
  bool _isLoading = false;
  bool _isRefreshing = false;
  String? _errorTranslationKey;

  // Concurrency guard
  int _currentRequestId = 0;

  CompareProvider(this._repository);

  // Getters
  Set<int> get selectedIds => Set.unmodifiable(_selectedIds);
  int get selectedCount => _selectedIds.length;
  List<CampaignDetailsModel> get campaigns => List.unmodifiable(_campaigns);
  String get seasonBadge => _seasonBadge;
  bool get highlightDifferences => _highlightDifferences;

  /// True whenever compared campaigns span multiple Hajj seasons
  bool get isCrossSeason =>
      _isCrossSeason ||
      _campaigns.map((c) => c.seasonYear).where((y) => y > 0).toSet().length > 1;

  String? crossSeasonNotice(String langCode) {
    if (_crossSeasonNoticeLocalized != null && _crossSeasonNoticeLocalized!.isNotEmpty) {
      return _crossSeasonNoticeLocalized;
    }
    return langCode == 'en' ? _crossSeasonNoticeEn : _crossSeasonNoticeAr;
  }

  bool get isLoading => _isLoading;
  bool get isRefreshing => _isRefreshing;
  String? get errorTranslationKey => _errorTranslationKey;
  bool get hasError => _errorTranslationKey != null;

  /// True when fewer than 2 campaigns are selected or returned
  bool get isEmpty => !_isLoading && (_selectedIds.length < 2 || _campaigns.length < 2);

  /// True when comparison table is ready to render (2 or 3 campaigns)
  bool get isReady => !_isLoading && !hasError && _campaigns.length >= 2;

  bool isComparing(int id) => _selectedIds.contains(id);

  /// Initialize comparison state
  Future<void> init({List<int>? initialIds, String? seasonBadge}) async {
    if (seasonBadge != null && seasonBadge.isNotEmpty) {
      _seasonBadge = seasonBadge;
    } else {
      _fetchSeasonBadge();
    }

    if (initialIds != null && initialIds.isNotEmpty) {
      _selectedIds.clear();
      for (final id in initialIds.take(3)) {
        if (id > 0) _selectedIds.add(id);
      }
    }

    await loadComparison(isRefresh: false);
  }

  Future<void> _fetchSeasonBadge() async {
    try {
      final config = await _repository.getMetaConfig();
      final badge = config['season_badge']?.toString() ?? '';
      if (badge.isNotEmpty) {
        _seasonBadge = badge;
        notifyListeners();
      }
    } catch (_) {
      // Non-blocking metadata fetch
    }
  }

  /// Toggle campaign selection. Returns false if rejected (maximum 3 campaigns reached).
  bool toggleCampaign(int campaignId) {
    if (_selectedIds.contains(campaignId)) {
      _selectedIds.remove(campaignId);
      if (_selectedIds.length < 2) {
        _campaigns = [];
      } else {
        _campaigns.removeWhere((c) => c.id == campaignId);
      }
      notifyListeners();
      return true;
    }

    if (_selectedIds.length >= 3) {
      return false; // Rejection: max 3 campaigns allowed
    }

    _selectedIds.add(campaignId);
    notifyListeners();
    return true;
  }

  /// Explicitly add a campaign ID. Returns false if maximum 3 campaigns reached.
  bool addCampaign(int campaignId) {
    if (_selectedIds.contains(campaignId)) return true;
    if (_selectedIds.length >= 3) return false;
    _selectedIds.add(campaignId);
    notifyListeners();
    return true;
  }

  /// Remove a campaign from comparison
  void removeCampaign(int campaignId) {
    if (_selectedIds.remove(campaignId)) {
      _campaigns.removeWhere((c) => c.id == campaignId);
      if (_selectedIds.length < 2) {
        _campaigns = [];
        _isCrossSeason = false;
      } else {
        _isCrossSeason = _campaigns.map((c) => c.seasonYear).where((y) => y > 0).toSet().length > 1;
      }
      notifyListeners();
    }
  }

  /// Set selected IDs in batch
  void setSelectedIds(Iterable<int> ids) {
    _selectedIds.clear();
    for (final id in ids.take(3)) {
      if (id > 0) _selectedIds.add(id);
    }
    notifyListeners();
  }

  /// Clear all selected campaigns
  void clear() {
    _selectedIds.clear();
    _campaigns = [];
    _isCrossSeason = false;
    _crossSeasonNoticeAr = null;
    _crossSeasonNoticeEn = null;
    _crossSeasonNoticeLocalized = null;
    _errorTranslationKey = null;
    notifyListeners();
  }

  /// Toggle visual highlighting of differing specs
  void toggleHighlightDifferences() {
    _highlightDifferences = !_highlightDifferences;
    notifyListeners();
  }

  /// Fetch canonical comparison dataset from backend
  Future<void> loadComparison({bool isRefresh = false}) async {
    final requestId = ++_currentRequestId;

    if (_selectedIds.length < 2) {
      _campaigns = [];
      _isCrossSeason = false;
      _isLoading = false;
      _isRefreshing = false;
      _errorTranslationKey = null;
      notifyListeners();
      return;
    }

    if (isRefresh) {
      _isRefreshing = true;
    } else {
      _isLoading = true;
    }
    _errorTranslationKey = null;
    notifyListeners();

    try {
      final result = await _repository.compareCampaignsWithMeta(_selectedIds.toList());

      if (requestId != _currentRequestId) return;

      _campaigns = result.campaigns;
      _isCrossSeason = result.isCrossSeason;
      _crossSeasonNoticeAr = result.crossSeasonNoticeAr;
      _crossSeasonNoticeEn = result.crossSeasonNoticeEn;
      _crossSeasonNoticeLocalized = result.crossSeasonNoticeLocalized;

      // Keep selected IDs in sync with actually returned published campaigns
      final returnedIds = _campaigns.map((c) => c.id).toSet();
      _selectedIds.removeWhere((id) => !returnedIds.contains(id));

      if (_campaigns.length < 2) {
        _errorTranslationKey = 'compare.empty_desc';
      } else {
        _errorTranslationKey = null;
      }
    } on AppException catch (e) {
      if (requestId != _currentRequestId) return;
      _errorTranslationKey = e.translationKey;
    } catch (_) {
      if (requestId != _currentRequestId) return;
      _errorTranslationKey = 'errors.unknown';
    } finally {
      if (requestId == _currentRequestId) {
        _isLoading = false;
        _isRefreshing = false;
        notifyListeners();
      }
    }
  }
}

