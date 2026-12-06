import '../config/api_config.dart';

/// Canonical Platform Branding Configuration synchronized from `/api/v1/meta/config`.
/// Mirrors Website `website/includes/header.php` branding behavior:
/// - `logoUrl`: Primary Main Logo (`platform_logo_url`)
/// - `iconUrl`: Square Brand Icon (`platform_icon_url`)
/// - `name`: Canonical Platform Name (`platform_name_ar` / `platform_name_en`)
class BrandingConfig {
  final String? logoUrl;
  final String? iconUrl;
  final String? faviconUrl;
  final String? name;

  const BrandingConfig({
    this.logoUrl,
    this.iconUrl,
    this.faviconUrl,
    this.name,
  });

  factory BrandingConfig.empty() => const BrandingConfig();

  factory BrandingConfig.fromMetaConfigJson(Map<String, dynamic> json) {
    final brandingMap = json['branding'] as Map<String, dynamic>?;
    final rawLogo = brandingMap?['logo_url']?.toString() ?? json['logo_url']?.toString();
    final rawIcon = brandingMap?['icon_url']?.toString() ?? json['icon_url']?.toString();
    final rawFavicon = brandingMap?['favicon_url']?.toString() ?? json['favicon_url']?.toString();
    final rawName = brandingMap?['name']?.toString() ?? json['app_name']?.toString();

    return BrandingConfig(
      logoUrl: (rawLogo != null && rawLogo.trim().isNotEmpty) ? rawLogo.trim() : null,
      iconUrl: (rawIcon != null && rawIcon.trim().isNotEmpty) ? rawIcon.trim() : null,
      faviconUrl: (rawFavicon != null && rawFavicon.trim().isNotEmpty) ? rawFavicon.trim() : null,
      name: (rawName != null && rawName.trim().isNotEmpty) ? rawName.trim() : null,
    );
  }

  String? get resolvedLogoUrl => ApiConfig.resolveMediaUrl(logoUrl);
  String? get resolvedIconUrl => ApiConfig.resolveMediaUrl(iconUrl);
  String? get resolvedFaviconUrl => ApiConfig.resolveMediaUrl(faviconUrl);

  @override
  bool operator ==(Object other) {
    return identical(this, other) ||
        (other is BrandingConfig &&
            other.logoUrl == logoUrl &&
            other.iconUrl == iconUrl &&
            other.faviconUrl == faviconUrl &&
            other.name == name);
  }

  @override
  int get hashCode => Object.hash(logoUrl, iconUrl, faviconUrl, name);
}

