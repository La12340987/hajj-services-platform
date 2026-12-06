import 'package:flutter/widgets.dart';

/// App Localization Service for Hajjk Platform
/// Authoritative translations are loaded exclusively from PHP Backend (/api/v1/translations)
/// and stored in local cache. No static language dictionaries exist in Flutter.
class AppLocalization {
  final Locale locale;
  final Map<String, String> _translations;

  AppLocalization(this.locale, [Map<String, String>? translations])
      : _translations = translations ?? _globalTranslations[locale.languageCode] ?? const {};

  /// Global translation registry populated exclusively from backend/cache by LocaleProvider
  static final Map<String, Map<String, String>> _globalTranslations = {};

  /// Update globally cached translations for a locale (called exclusively with server data)
  static void setTranslationsForLocale(String localeCode, Map<String, String> translations) {
    _globalTranslations[localeCode] = Map<String, String>.from(translations);
  }

  /// Check whether translations are loaded for a locale
  static bool hasTranslationsFor(String localeCode) {
    final map = _globalTranslations[localeCode];
    return map != null && map.isNotEmpty;
  }

  static AppLocalization? of(BuildContext context) {
    return Localizations.of<AppLocalization>(context, AppLocalization);
  }

  static const LocalizationsDelegate<AppLocalization> delegate = _AppLocalizationDelegate();

  static const List<Locale> supportedLocales = [
    Locale('ar', ''),
    Locale('en', ''),
  ];

  /// Check whether translations are loaded in this instance
  bool get hasTranslations => _translations.isNotEmpty;

  /// Authoritative fallback dictionary for critical navigation and baseline keys
  static const Map<String, Map<String, String>> _fallbackTranslations = {
    'ar': {
      'home.empty_featured_title': 'لا توجد حملات مميزة حاليًا',
      'home.empty_featured_desc': 'ستظهر هنا الحملات الموثقة والمميزة عند توفرها.',
      'navigation.compare': 'المقارنة',
      'bottom_nav.compare': 'المقارنة',
      'bottom_nav.home': 'الرئيسية',
      'bottom_nav.campaigns': 'الحملات',
      'bottom_nav.favorites': 'المفضلة',
      'bottom_nav.account': 'الحساب',
      'common.loading': 'جاري التحميل...',
      'common.retry': 'إعادة المحاولة',
      'common.back': 'رجوع',
    },
    'en': {
      'home.empty_featured_title': 'No featured campaigns available',
      'home.empty_featured_desc': 'Verified featured campaigns will appear here when available.',
      'navigation.compare': 'Compare',
      'bottom_nav.compare': 'Compare',
      'bottom_nav.home': 'Home',
      'bottom_nav.campaigns': 'Campaigns',
      'bottom_nav.favorites': 'Favorites',
      'bottom_nav.account': 'Account',
      'common.loading': 'Loading...',
      'common.retry': 'Retry',
      'common.back': 'Back',
    },
  };

  /// Translate a canonical backend dot-notation key (e.g. 'welcome.start_exploring')
  String translate(String key, [Map<String, String>? params]) {
    String? value = _translations[key] ?? _fallbackTranslations[locale.languageCode]?[key];

    if (value == null) {
      assert(() {
        debugPrint('[AppLocalization] Warning: unmapped localization key: "$key" for locale: ${locale.languageCode}');
        return true;
      }());
    }

    // If key not found in loaded translations or fallback, return the key as technical identifier
    String result = value ?? key;

    // Parameter interpolation supporting both {param} and :param (PHP format)
    if (params != null && params.isNotEmpty) {
      params.forEach((paramKey, paramVal) {
        result = result.replaceAll('{$paramKey}', paramVal);
        result = result.replaceAll(':$paramKey', paramVal);
      });
    }

    return result;
  }

  /// Convenience helpers
  String tr(String key, [Map<String, String>? params]) => translate(key, params);
  String t(String key, [Map<String, String>? params]) => translate(key, params);

  bool get isRtl => locale.languageCode == 'ar';
}

class _AppLocalizationDelegate extends LocalizationsDelegate<AppLocalization> {
  const _AppLocalizationDelegate();

  @override
  bool isSupported(Locale locale) {
    return ['ar', 'en'].contains(locale.languageCode);
  }

  @override
  Future<AppLocalization> load(Locale locale) async {
    return AppLocalization(locale);
  }

  @override
  bool shouldReload(_AppLocalizationDelegate old) => true;
}

/// BuildContext extension for concise translation syntax: `context.tr('section.key')`
extension LocalizationExtension on BuildContext {
  String tr(String key, [Map<String, String>? params]) {
    return AppLocalization.of(this)?.translate(key, params) ?? key;
  }

  String t(String key, [Map<String, String>? params]) {
    return AppLocalization.of(this)?.translate(key, params) ?? key;
  }

  String get languageCode => AppLocalization.of(this)?.locale.languageCode ?? 'ar';

  bool get isRtl => AppLocalization.of(this)?.isRtl ?? true;
}
