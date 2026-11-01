/// Centralized API Configuration for Hajjk Platform
///
/// Reads the full API base URL from the compile-time environment variable
/// `HAJJK_API_BASE_URL` using [String.fromEnvironment], with a safe Android
/// emulator development fallback.
///
/// Zero developer-specific physical-device IP addresses exist in source code.
class ApiConfig {
  ApiConfig._();

  /// Default API version prefix
  static const String apiVersion = 'v1';

  /// Safe local emulator development fallback (routes to host machine's localhost)
  static const String defaultEmulatorBaseUrl = 'http://10.0.2.2/hajj-services-platform/api/v1';

  /// Compile-time environment variable injection:
  /// Supply via `--dart-define-from-file=env/dev.local.json` or
  /// `--dart-define=HAJJK_API_BASE_URL=http://...`
  static const String _envBaseUrl = String.fromEnvironment(
    'HAJJK_API_BASE_URL',
    defaultValue: defaultEmulatorBaseUrl,
  );

  /// Runtime override for unit/widget tests
  static String? _customBaseUrl;

  /// Get currently resolved Base URL (without trailing slash)
  static String get baseUrl {
    final rawUrl = (_customBaseUrl != null && _customBaseUrl!.isNotEmpty)
        ? _customBaseUrl!
        : _envBaseUrl;

    if (rawUrl.endsWith('/')) {
      return rawUrl.substring(0, rawUrl.length - 1);
    }
    return rawUrl;
  }

  /// Change active base URL dynamically (used in unit/integration tests)
  static void setCustomBaseUrl(String? url) {
    _customBaseUrl = url;
  }

  /// Reset to environment base URL
  static void reset() {
    _customBaseUrl = null;
  }

  /// Request timeouts
  static const Duration requestTimeout = Duration(seconds: 15);
}
