import 'package:flutter/material.dart';
import '../api/api_client.dart';
import '../api/api_endpoints.dart';
import '../models/branding_config.dart';

/// Shared Platform Branding Provider (Single source of truth for Pilgrim & Representative headers).
/// Refreshes from canonical `/api/v1/meta/config` at app startup, config refresh, and app resume.
class BrandingProvider extends ChangeNotifier {
  final ApiClient _apiClient;

  BrandingConfig _config = BrandingConfig.empty();
  bool _isLoading = false;

  BrandingProvider({ApiClient? apiClient, BrandingConfig? initialConfig})
      : _apiClient = apiClient ?? ApiClient(),
        _config = initialConfig ?? BrandingConfig.empty();

  BrandingConfig get config => _config;
  bool get isLoading => _isLoading;

  String? get resolvedLogoUrl => _config.resolvedLogoUrl;
  String? get resolvedIconUrl => _config.resolvedIconUrl;
  String? get brandName => _config.name;

  /// Fetch canonical meta config and update branding state.
  Future<void> loadBranding() async {
    if (_isLoading) return;
    _isLoading = true;

    try {
      final response = await _apiClient.get(ApiEndpoints.metaConfig);
      final data = response['data'] as Map<String, dynamic>?;
      if (data != null) {
        applyMetaConfig(data);
      }
    } catch (_) {
      // Non-blocking fallback: preserve current or local fallback asset cleanly
    } finally {
      _isLoading = false;
    }
  }

  /// Apply an already-fetched `/api/v1/meta/config` payload and evict stale logo image cache if replaced/deleted.
  void applyMetaConfig(Map<String, dynamic> metaConfigJson) {
    final nextConfig = BrandingConfig.fromMetaConfigJson(metaConfigJson);
    if (nextConfig == _config) return;

    _evictIfChanged(_config.resolvedLogoUrl, nextConfig.resolvedLogoUrl);
    _evictIfChanged(_config.resolvedIconUrl, nextConfig.resolvedIconUrl);

    _config = nextConfig;
    notifyListeners();
  }

  /// Explicit config setter for deterministic tests
  void setBranding(BrandingConfig nextConfig) {
    if (nextConfig == _config) return;
    _evictIfChanged(_config.resolvedLogoUrl, nextConfig.resolvedLogoUrl);
    _evictIfChanged(_config.resolvedIconUrl, nextConfig.resolvedIconUrl);
    _config = nextConfig;
    notifyListeners();
  }

  void _evictIfChanged(String? oldUrl, String? newUrl) {
    if (oldUrl != null && oldUrl.isNotEmpty && oldUrl != newUrl) {
      try {
        PaintingBinding.instance.imageCache.evict(NetworkImage(oldUrl));
      } catch (_) {
        // Safe non-fatal fallback if PaintingBinding is not initialized
      }
    }
  }
}

