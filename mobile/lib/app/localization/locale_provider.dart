import 'package:flutter/material.dart';
import '../../core/api/api_client.dart';
import '../../core/constants/app_constants.dart';
import '../../core/storage/preferences_service.dart';
import 'app_localization.dart';
import 'data/localization_repository.dart';

/// State Management Provider for Locale & Dynamic Backend Translations
/// Manages active locale, loads cached server translations, and refreshes from backend.
/// Contains ZERO local translation dictionaries.
class LocaleProvider extends ChangeNotifier {
  final PreferencesService _prefs;
  final LocalizationRepository? _localizationRepo;
  final ApiClient? _apiClient;
  Locale _locale = const Locale(AppConstants.localeArabic);
  bool _isLoadingTranslations = false;
  bool _lastFetchFailed = false;

  LocaleProvider(
    this._prefs, {
    LocalizationRepository? localizationRepo,
    ApiClient? apiClient,
  })  : _apiClient = apiClient,
        _localizationRepo = localizationRepo ??
            (apiClient != null
                ? LocalizationRepository(apiClient: apiClient, prefs: _prefs)
                : null) {
    _initLocale();
  }

  Locale get locale => _locale;
  String get languageCode => _locale.languageCode;
  bool get isRtl => _locale.languageCode == AppConstants.localeArabic;
  bool get isLoadingTranslations => _isLoadingTranslations;
  bool get lastFetchFailed => _lastFetchFailed;

  /// Check whether translations are available (from server or cache)
  bool get hasTranslations => AppLocalization.hasTranslationsFor(_locale.languageCode);

  /// True when first launch has zero cache and translations are unavailable
  bool get isZeroNetworkZeroCache => !hasTranslations && !_isLoadingTranslations;

  void _initLocale() {
    final code = _prefs.getLanguageCode();
    _locale = Locale(code);

    // 1. Load cached server translations if previously stored
    if (_localizationRepo != null) {
      final cached = _localizationRepo.getCachedTranslations(code);
      if (cached != null && cached.isNotEmpty) {
        AppLocalization.setTranslationsForLocale(code, cached);
      }
    }

    // 2. Refresh from PHP backend asynchronously
    _fetchFreshTranslations(code);
  }

  /// Change active app locale (Arabic <-> English)
  Future<void> setLocale(Locale newLocale) async {
    if (_locale.languageCode == newLocale.languageCode && hasTranslations) return;
    _locale = newLocale;
    final code = newLocale.languageCode;

    // 1. Persist selection
    await _prefs.setLanguageCode(code);

    // 2. Synchronize ApiClient Accept-Language header
    _apiClient?.updateLanguage(code);

    // 3. Load cached server translations immediately if available
    if (_localizationRepo != null) {
      final cached = _localizationRepo.getCachedTranslations(code);
      if (cached != null && cached.isNotEmpty) {
        AppLocalization.setTranslationsForLocale(code, cached);
      }
    }

    // Notify listeners so UI updates immediately
    notifyListeners();

    // 4. Background fetch fresh translations from PHP backend
    await _fetchFreshTranslations(code);
  }

  /// Toggle between Arabic and English
  Future<void> toggleLanguage() async {
    if (_locale.languageCode == AppConstants.localeArabic) {
      await setLocale(const Locale(AppConstants.localeEnglish));
    } else {
      await setLocale(const Locale(AppConstants.localeArabic));
    }
  }

  /// Background fetch fresh translations from backend
  Future<void> _fetchFreshTranslations(String code) async {
    if (_localizationRepo == null) return;
    try {
      _isLoadingTranslations = true;
      _lastFetchFailed = false;
      final fresh = await _localizationRepo.fetchTranslations(code);
      AppLocalization.setTranslationsForLocale(code, fresh);
      _lastFetchFailed = false;
      notifyListeners();
    } catch (_) {
      _lastFetchFailed = true;
      notifyListeners();
    } finally {
      _isLoadingTranslations = false;
    }
  }

  /// Force manual refresh of translations (e.g. retry button on zero-cache state)
  Future<void> refreshTranslations() async {
    await _fetchFreshTranslations(_locale.languageCode);
  }
}
