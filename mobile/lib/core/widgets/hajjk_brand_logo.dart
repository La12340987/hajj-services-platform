import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../app/localization/app_localization.dart';
import '../../app/theme/app_colors.dart';
import '../constants/app_constants.dart';
import '../providers/branding_provider.dart';

/// Shared Hajjk Brand Logo Widget
/// Consumes canonical backend branding via [BrandingProvider] (`GET /api/v1/meta/config`),
/// matching `website/includes/header.php`:
/// 1. If Main Logo (`platform_logo_url`) is configured, render that image cleanly.
/// 2. Otherwise fall back to Square Brand Icon (`platform_icon_url`) or local Mosque emblem + Brand Name.
class HajjkBrandLogo extends StatelessWidget {
  final bool isCompact;
  final double badgeSize;
  final Color? titleColor;
  final double? titleFontSize;

  const HajjkBrandLogo({
    super.key,
    this.isCompact = false,
    this.badgeSize = 36,
    this.titleColor,
    this.titleFontSize,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final branding = Provider.of<BrandingProvider?>(context, listen: true);
    final logoUrl = branding?.resolvedLogoUrl;
    final iconUrl = branding?.resolvedIconUrl;

    // 1. Primary Canonical Main Logo (when configured in Admin Branding Settings)
    if (logoUrl != null && logoUrl.isNotEmpty) {
      return ConstrainedBox(
        constraints: BoxConstraints(
          maxHeight: isCompact ? 32 : 38,
          maxWidth: isCompact ? 110 : 140,
        ),
        child: Image.network(
          logoUrl,
          key: const Key('header_canonical_logo_img'),
          fit: BoxFit.contain,
          errorBuilder: (_, _, _) => _buildEmblemWithWordmark(
            context: context,
            isDark: isDark,
            iconUrl: iconUrl,
            brandingName: branding?.brandName,
          ),
        ),
      );
    }

    // 2. Canonical Fallback: Icon (uploaded or local vector emblem) + Brand Wordmark
    return _buildEmblemWithWordmark(
      context: context,
      isDark: isDark,
      iconUrl: iconUrl,
      brandingName: branding?.brandName,
    );
  }

  Widget _buildEmblemWithWordmark({
    required BuildContext context,
    required bool isDark,
    required String? iconUrl,
    required String? brandingName,
  }) {
    final double boxDim = isCompact ? 32 : badgeSize;
    final translatedBrand = context.tr('brand.name');
    final displayTitle = (brandingName != null && brandingName.isNotEmpty)
        ? brandingName
        : (translatedBrand.isNotEmpty && translatedBrand != 'brand.name'
            ? translatedBrand
            : (context.isRtl ? AppConstants.appName : AppConstants.appNameEn));

    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(
          width: boxDim,
          height: boxDim,
          decoration: BoxDecoration(
            color: AppColors.deepEmerald,
            borderRadius: BorderRadius.circular(isCompact ? 8 : 10),
            border: Border.all(
              color: AppColors.gold.withValues(alpha: 0.4),
              width: isCompact ? 1.0 : 1.5,
            ),
          ),
          clipBehavior: Clip.antiAlias,
          child: Center(
            child: (iconUrl != null && iconUrl.isNotEmpty)
                ? Image.network(
                    iconUrl,
                    key: const Key('header_canonical_icon_img'),
                    width: boxDim * 0.65,
                    height: boxDim * 0.65,
                    fit: BoxFit.contain,
                    errorBuilder: (_, _, _) => Icon(
                      Icons.mosque_rounded,
                      color: AppColors.gold,
                      size: isCompact ? 18 : 20,
                    ),
                  )
                : Icon(
                    Icons.mosque_rounded,
                    color: AppColors.gold,
                    size: isCompact ? 18 : 20,
                  ),
          ),
        ),
        const SizedBox(width: 7),
        Text(
          displayTitle,
          style: TextStyle(
            fontFamily: 'Cairo',
            fontSize: titleFontSize ?? (isCompact ? 16 : 18),
            fontWeight: FontWeight.w800,
            color: titleColor ?? (isDark ? AppColors.darkTextPrimary : AppColors.deepEmerald),
          ),
        ),
      ],
    );
  }
}

