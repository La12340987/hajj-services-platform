import 'package:shared_preferences/shared_preferences.dart';
import '../constants/app_constants.dart';

/// Lightweight User Preferences Service using SharedPreferences
/// Persists non-sensitive settings: selected language, theme mode, onboarding state.
class PreferencesService {
  final SharedPreferences _prefs;

  PreferencesService(this._prefs);

  static Future<PreferencesService> init() async {
    final prefs = await SharedPreferences.getInstance();
    return PreferencesService(prefs);
  }

  /// Get Selected Language Code (defaults to 'ar' for Arabic)
  String getLanguageCode() {
    return _prefs.getString(AppConstants.keySelectedLanguage) ?? AppConstants.localeArabic;
  }

  /// Set Selected Language Code
  Future<bool> setLanguageCode(String code) async {
    return await _prefs.setString(AppConstants.keySelectedLanguage, code);
  }

  /// Get Selected Theme Mode ('system', 'light', 'dark')
  String getThemeMode() {
    return _prefs.getString(AppConstants.keySelectedTheme) ?? 'system';
  }

  /// Set Selected Theme Mode
  Future<bool> setThemeMode(String mode) async {
    return await _prefs.setString(AppConstants.keySelectedTheme, mode);
  }

  /// Is First Launch Check
  bool isFirstLaunch() {
    return _prefs.getBool(AppConstants.keyFirstLaunch) ?? true;
  }

  /// Set First Launch Completed
  Future<bool> setFirstLaunchCompleted() async {
    return await _prefs.setBool(AppConstants.keyFirstLaunch, false);
  }

  /// Get cached translations JSON string for a given locale
  String? getCachedTranslationsJson(String locale) {
    return _prefs.getString('hajjk_translations_$locale');
  }

  /// Save cached translations JSON string for a given locale
  Future<bool> setCachedTranslationsJson(String locale, String json) async {
    return await _prefs.setString('hajjk_translations_$locale', json);
  }

  /// Get cached translations version tag
  String? getCachedTranslationsVersion(String locale) {
    return _prefs.getString('hajjk_translations_version_$locale');
  }

  /// Save cached translations version tag
  Future<bool> setCachedTranslationsVersion(String locale, String version) async {
    return await _prefs.setString('hajjk_translations_version_$locale', version);
  }
}

