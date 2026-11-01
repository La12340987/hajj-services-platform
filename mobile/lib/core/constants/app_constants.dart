/// Hajjk Platform Foundation Constants
class AppConstants {
  AppConstants._();

  static const String appName = 'حجك';
  static const String appNameEn = 'Hajjk';
  static const String appTaglineAr = 'منصة خدمات وتوثيق حملات الحج';
  static const String appTaglineEn = 'Hajj Campaign Services & Verification Platform';

  // Current Season
  static const String defaultSeasonYear = '2026';

  // Locales
  static const String localeArabic = 'ar';
  static const String localeEnglish = 'en';

  // Storage Keys
  static const String keyAuthToken = 'hajjk_auth_token';
  static const String keyRefreshToken = 'hajjk_refresh_token';
  static const String keyUserSession = 'hajjk_user_session';
  static const String keySelectedLanguage = 'hajjk_selected_language';
  static const String keySelectedTheme = 'hajjk_selected_theme';
  static const String keyFirstLaunch = 'hajjk_first_launch';

  // Network Defaults
  static const Duration connectTimeout = Duration(seconds: 15);
  static const Duration receiveTimeout = Duration(seconds: 15);
}

