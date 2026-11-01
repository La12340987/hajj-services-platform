import 'dart:convert';
import 'package:flutter/foundation.dart';
import '../../../../core/api/api_client.dart';
import '../../../../core/api/api_endpoints.dart';
import '../../../../core/storage/preferences_service.dart';

/// Single-source repository for Hajjk Platform localization strings.
/// All translations originate exclusively from the PHP backend (/api/v1/translations).
/// The only local copy is a client cache of previously fetched server data.
/// No static translation dictionaries exist in the mobile codebase.
class LocalizationRepository {
  final ApiClient _apiClient;
  final PreferencesService _prefs;

  LocalizationRepository({
    required ApiClient apiClient,
    required PreferencesService prefs,
  })  : _apiClient = apiClient,
        _prefs = prefs;

  /// Fetch authoritative translations from PHP backend
  Future<Map<String, String>> fetchTranslations(String locale) async {
    try {
      final response = await _apiClient.get(
        ApiEndpoints.translations,
        queryParameters: {'locale': locale},
      );

      final data = response['data'] as Map<String, dynamic>?;
      if (data == null) {
        throw Exception('Invalid translation response: missing data block');
      }

      final rawMap = data['translations'] as Map<String, dynamic>? ?? {};
      final version = data['version']?.toString() ?? '1';

      final Map<String, String> translations = {};
      rawMap.forEach((key, val) {
        if (val != null) {
          translations[key] = val.toString();
        }
      });

      // Cache server translations locally for offline operation
      await _prefs.setCachedTranslationsJson(locale, jsonEncode(translations));
      await _prefs.setCachedTranslationsVersion(locale, version);

      return translations;
    } catch (e) {
      debugPrint('[LocalizationRepository] Failed to fetch translations for $locale: $e');
      rethrow;
    }
  }

  /// Load cached server translations from local storage
  Map<String, String>? getCachedTranslations(String locale) {
    try {
      final cachedJson = _prefs.getCachedTranslationsJson(locale);
      if (cachedJson != null && cachedJson.isNotEmpty) {
        final decoded = jsonDecode(cachedJson) as Map<String, dynamic>;
        final Map<String, String> map = {};
        decoded.forEach((k, v) {
          if (v != null) {
            map[k] = v.toString();
          }
        });
        return map;
      }
    } catch (e) {
      debugPrint('[LocalizationRepository] Failed reading cached translations: $e');
    }
    return null;
  }

  /// Check whether valid cached server translations exist for a locale
  bool hasCachedTranslations(String locale) {
    final cached = getCachedTranslations(locale);
    return cached != null && cached.isNotEmpty;
  }
}
