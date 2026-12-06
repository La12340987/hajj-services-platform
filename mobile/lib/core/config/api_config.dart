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

  /// Canonical Hostinger production API base URL (HTTPS only)
  static const String productionApiBaseUrl = 'https://hajjk.online/api/v1';

  /// Compile-time environment mode (`development` or `production`)
  static const String appEnv = String.fromEnvironment(
    'HAJJK_ENV',
    defaultValue: 'development',
  );

  static bool get isProduction => appEnv.toLowerCase() == 'production';

  /// Compile-time environment variable injection:
  /// Supply via `--dart-define-from-file=env/dev.local.json`,
  /// `--dart-define-from-file=env/prod.json`, or
  /// `--dart-define=HAJJK_API_BASE_URL=https://hajjk.online/api/v1`
  static const String _envBaseUrl = String.fromEnvironment(
    'HAJJK_API_BASE_URL',
  );

  /// Runtime override for unit/widget tests
  static String? _customBaseUrl;

  /// Get currently resolved Base URL (without trailing slash)
  static String get baseUrl {
    final rawUrl = (_customBaseUrl != null && _customBaseUrl!.isNotEmpty)
        ? _customBaseUrl!
        : (_envBaseUrl.isNotEmpty
            ? _envBaseUrl
            : (isProduction ? productionApiBaseUrl : defaultEmulatorBaseUrl));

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

  /// Returns the base origin and deployment path (e.g. "http://192.168.43.218/hajj-services-platform")
  static String get webBaseUrl {
    final uri = Uri.tryParse(baseUrl);
    if (uri != null && uri.host.isNotEmpty) {
      final portPart = uri.hasPort ? ':${uri.port}' : '';
      final path = uri.path;
      final apiIndex = path.indexOf('/api');
      final basePath = apiIndex != -1 ? path.substring(0, apiIndex) : path;
      final cleanBasePath = basePath.endsWith('/')
          ? basePath.substring(0, basePath.length - 1)
          : basePath;
      return '${uri.scheme}://${uri.host}$portPart$cleanBasePath';
    }
    return '';
  }

  /// Returns the base origin (e.g. "http://192.168.43.218" or "http://10.0.2.2")
  static String get originUrl {
    final uri = Uri.tryParse(baseUrl);
    if (uri != null && uri.host.isNotEmpty) {
      final portPart = uri.hasPort ? ':${uri.port}' : '';
      return '${uri.scheme}://${uri.host}$portPart';
    }
    return '';
  }

  /// Resolves relative or localhost media/avatar URLs to the canonical reachable backend host.
  ///
  /// Ensures:
  /// - Backslashes are normalized to forward slashes
  /// - Accidental `/api/v1/` prefixes before uploads/assets are stripped
  /// - Duplicate `/hajj-services-platform/` or `/website/` segments are collapsed
  /// - Bare `uploads/...` or `/uploads/...` paths route through `/website/uploads/...`
  /// - `localhost` / `127.0.0.1` / `10.0.2.2` / `0.0.0.0` hosts are rewritten to [baseUrl] origin
  /// - Optional deterministic [cacheVersion] (e.g. `updated_at`) appends `?v=<version>`
  static String? resolveMediaUrl(String? rawUrl, {String? cacheVersion}) {
    if (rawUrl == null) return null;
    var trimmed = rawUrl.trim().replaceAll('\\', '/');
    if (trimmed.isEmpty) return null;

    final baseUri = Uri.tryParse(baseUrl);
    final webUri = Uri.tryParse(webBaseUrl);
    final origin = (baseUri != null && baseUri.hasScheme && baseUri.host.isNotEmpty)
        ? '${baseUri.scheme}://${baseUri.host}${baseUri.hasPort ? ':${baseUri.port}' : ''}'
        : originUrl;

    final rawRootPath = (webUri?.path ?? '').replaceAll(RegExp(r'/+$'), '');
    final isRootDomainDeploy =
        webUri != null && webUri.host.isNotEmpty && rawRootPath.isEmpty;
    final projectRootPath = isRootDomainDeploy
        ? ''
        : (rawRootPath.isNotEmpty ? rawRootPath : '/hajj-services-platform');
    final normalizedWebPath = isRootDomainDeploy
        ? ''
        : (projectRootPath.endsWith('/website')
            ? projectRootPath
            : '$projectRootPath/website');
    final escapedRoot =
        projectRootPath.isNotEmpty ? RegExp.escape(projectRootPath) : '';

    String normalizePath(String rawPath) {
      var p = rawPath.replaceAll('\\', '/').replaceAll(RegExp(r'/+'), '/');
      if (!p.startsWith('/')) p = '/$p';

      if (isRootDomainDeploy) {
        // Root-domain production deployment (e.g. https://hajjk.online) serves public_html/ at `/`
        p = p.replaceAll(
          RegExp(r'(?:/hajj-services-platform)+', caseSensitive: false),
          '',
        );
        p = p.replaceAll(
          RegExp(r'(?:/website)+', caseSensitive: false),
          '',
        );
        p = p.replaceFirstMapped(
          RegExp(
            r'^/api(?:/v\d+)?(?=/(?:uploads/|assets/|images/))',
            caseSensitive: false,
          ),
          (_) => '',
        );
        p = p.replaceAll(RegExp(r'/+'), '/');
        if (p.isEmpty || !p.startsWith('/')) p = '/$p';
        return p;
      }

      // Collapse duplicated project root or website segments
      p = p.replaceAll(
        RegExp('(?:$escapedRoot)+', caseSensitive: false),
        projectRootPath,
      );
      p = p.replaceAll(
        RegExp(r'(?:/website)+', caseSensitive: false),
        '/website',
      );

      // Strip accidental /api or /api/v1 before uploads/assets/website
      p = p.replaceFirstMapped(
        RegExp(
          '^($escapedRoot)?/api(?:/v\\d+)?(?=/(?:website/|uploads/|assets/))',
          caseSensitive: false,
        ),
        (m) => m.group(1) ?? '',
      );

      // Ensure bare /uploads/... or /assets/... includes /website/...
      if (p.startsWith('/uploads/') || p.startsWith('/assets/')) {
        p = '$normalizedWebPath$p';
      } else if (p.startsWith('$projectRootPath/uploads/') ||
          p.startsWith('$projectRootPath/assets/')) {
        p = '$normalizedWebPath${p.substring(projectRootPath.length)}';
      } else if (p.startsWith('/website/')) {
        p = '$projectRootPath$p';
      }

      // Guard again against duplicated segments after prepending
      p = p.replaceAll(
        RegExp('(?:$escapedRoot)+', caseSensitive: false),
        projectRootPath,
      );
      p = p.replaceAll(
        RegExp(r'(?:/website)+', caseSensitive: false),
        '/website',
      );
      return p;
    }

    String appendCacheVersion(String url) {
      if (cacheVersion == null || cacheVersion.trim().isEmpty) return url;
      final sanitizedVersion = cacheVersion
          .trim()
          .replaceAll(RegExp(r'[^a-zA-Z0-9._-]'), '');
      if (sanitizedVersion.isEmpty) return url;
      final u = Uri.tryParse(url);
      if (u == null) return url;
      final params = Map<String, String>.from(u.queryParameters);
      params['v'] = sanitizedVersion;
      return u.replace(queryParameters: params).toString();
    }

    // Handle fully-qualified HTTP/HTTPS URLs
    if (trimmed.startsWith('http://') || trimmed.startsWith('https://')) {
      final parsed = Uri.tryParse(trimmed);
      if (parsed == null) return null;

      final isLocalHost = parsed.host == 'localhost' ||
          parsed.host == '127.0.0.1' ||
          parsed.host == '10.0.2.2' ||
          parsed.host == '0.0.0.0';
      final isSameOriginHost = baseUri != null &&
          baseUri.host.isNotEmpty &&
          parsed.host.toLowerCase() == baseUri.host.toLowerCase();

      if (isLocalHost || isSameOriginHost) {
        final fixedPath = normalizePath(parsed.path);
        final targetBase = (isLocalHost || (baseUri != null && baseUri.scheme == 'https'))
            ? origin
            : '${parsed.scheme}://${parsed.host}${parsed.hasPort ? ':${parsed.port}' : ''}';
        final resolved = '$targetBase$fixedPath${parsed.hasQuery ? '?${parsed.query}' : ''}';
        return appendCacheVersion(resolved);
      }

      return appendCacheVersion(trimmed);
    }

    // Relative path (Strip query manually before path normalization)
    String pathPart = trimmed;
    String queryPart = '';
    final qIdx = trimmed.indexOf('?');
    if (qIdx != -1) {
      pathPart = trimmed.substring(0, qIdx);
      queryPart = trimmed.substring(qIdx);
    }

    var cleanPath = normalizePath(pathPart);
    // If subfolder deployment and path doesn't start with projectRootPath, mount under webBaseUrl
    if (!isRootDomainDeploy &&
        projectRootPath.isNotEmpty &&
        !cleanPath.startsWith(projectRootPath)) {
      cleanPath = '$normalizedWebPath$cleanPath';
      cleanPath = normalizePath(cleanPath);
    }

    return appendCacheVersion('$origin$cleanPath$queryPart');
  }

  /// Extracts and resolves the canonical campaign card image URL using required priority:
  /// `card_url -> thumbnail_url -> original_url -> cover_url -> featured_image_url -> url`
  static String? resolveCampaignCardMedia(Map<String, dynamic> json) {
    final cover = _extractCoverMap(json);
    final candidates = <dynamic>[
      cover?['card_url'],
      json['card_url'],
      cover?['thumbnail_url'],
      json['thumbnail_url'],
      cover?['original_url'],
      json['original_url'],
      cover?['cover_url'],
      json['cover_url'],
      cover?['featured_image_url'],
      json['featured_image_url'],
      cover?['url'],
      json['url'],
      json['image_url'],
      json['main_image_url'],
    ];
    for (final candidate in candidates) {
      final str = candidate?.toString().trim();
      if (str != null && str.isNotEmpty) {
        final resolved = resolveMediaUrl(str);
        if (resolved != null && resolved.isNotEmpty) return resolved;
      }
    }
    return null;
  }

  /// Extracts and resolves the canonical campaign details hero image URL using required priority:
  /// `detail_url -> original_url -> cover_url -> featured_image_url -> card_url -> thumbnail_url -> url`
  static String? resolveCampaignDetailsMedia(Map<String, dynamic> json) {
    final cover = _extractCoverMap(json);
    final candidates = <dynamic>[
      cover?['detail_url'],
      json['detail_url'],
      cover?['original_url'],
      json['original_url'],
      cover?['cover_url'],
      json['cover_url'],
      cover?['featured_image_url'],
      json['featured_image_url'],
      cover?['card_url'],
      json['card_url'],
      cover?['thumbnail_url'],
      json['thumbnail_url'],
      cover?['url'],
      json['url'],
      json['image_url'],
      json['main_image_url'],
    ];
    for (final candidate in candidates) {
      final str = candidate?.toString().trim();
      if (str != null && str.isNotEmpty) {
        final resolved = resolveMediaUrl(str);
        if (resolved != null && resolved.isNotEmpty) return resolved;
      }
    }
    return null;
  }

  static Map<String, dynamic>? _extractCoverMap(Map<String, dynamic> json) {
    final raw = json['cover_image'] ?? json['cover'];
    if (raw is Map<String, dynamic>) return raw;
    if (raw is Map) {
      return raw.map((k, v) => MapEntry(k.toString(), v));
    }
    return null;
  }
}
