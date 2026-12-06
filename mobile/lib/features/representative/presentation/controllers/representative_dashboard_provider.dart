import 'package:flutter/material.dart';
import '../../data/models/representative_dashboard_model.dart';
import '../../data/representative_repository.dart';
import '../../../../core/errors/app_exception.dart';

class RepresentativeDashboardProvider extends ChangeNotifier {
  final RepresentativeRepository _repository;

  bool _isLoading = false;
  RepresentativeDashboardData _data = RepresentativeDashboardData.empty();
  String? _errorMessage;

  RepresentativeDashboardProvider({RepresentativeRepository? repository})
      : _repository = repository ?? RepresentativeRepository();

  bool get isLoading => _isLoading;
  RepresentativeDashboardData get data => _data;
  RepresentativeKpiModel get kpis => _data.kpis;
  List<RepresentativeCampaignItemModel> get recentCampaigns => _data.recentCampaigns;
  List<RepresentativeActivityItemModel> get recentActivity => _data.recentActivity;
  RepresentativeCompanyModel? get company => _data.company;
  int get alertCount => _data.alertCount;
  String? get errorMessage => _errorMessage;
  bool get hasError => _errorMessage != null;

  Future<void> loadDashboard() async {
    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      _data = await _repository.getDashboardData();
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

  Future<void> refresh() async {
    try {
      _data = await _repository.getDashboardData();
      _errorMessage = null;
      notifyListeners();
    } catch (_) {
      // Non-blocking refresh failure
    }
  }

  void reset() {
    _data = RepresentativeDashboardData.empty();
    _errorMessage = null;
    _isLoading = false;
    notifyListeners();
  }
}

