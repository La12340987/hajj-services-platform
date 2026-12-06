import 'package:flutter/material.dart';
import '../config/api_config.dart';
import '../../app/theme/app_colors.dart';

/// Shared remote image renderer for Hajjk campaigns, avatars, and media assets.
///
/// Guarantees:
/// - Normalizes any raw/relative/localhost URL via [ApiConfig.resolveMediaUrl]
/// - Never renders a raw URL string, Flutter red error widget, or generic broken-image icon
/// - Shows smooth loading state and clean Hajjk fallback placeholder on empty URL or error
class HajjkNetworkImage extends StatelessWidget {
  final String? imageUrl;
  final double? width;
  final double? height;
  final BoxFit fit;
  final BorderRadius? borderRadius;
  final bool isCircle;
  final IconData fallbackIcon;
  final double fallbackIconSize;
  final Color? fallbackBackgroundColor;
  final Color? fallbackIconColor;
  final Widget? fallbackWidget;
  final String? cacheVersion;

  const HajjkNetworkImage({
    super.key,
    required this.imageUrl,
    this.width,
    this.height,
    this.fit = BoxFit.cover,
    this.borderRadius,
    this.isCircle = false,
    this.fallbackIcon = Icons.mosque_outlined,
    this.fallbackIconSize = 32,
    this.fallbackBackgroundColor,
    this.fallbackIconColor,
    this.fallbackWidget,
    this.cacheVersion,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final resolvedUrl = ApiConfig.resolveMediaUrl(
      imageUrl,
      cacheVersion: cacheVersion,
    );

    Widget content;
    if (resolvedUrl == null || resolvedUrl.isEmpty) {
      content = _buildFallback(isDark);
    } else {
      content = Image.network(
        resolvedUrl,
        key: ValueKey<String>(resolvedUrl),
        width: width,
        height: height,
        fit: fit,
        gaplessPlayback: true,
        loadingBuilder: (context, child, loadingProgress) {
          if (loadingProgress == null) return child;
          return _buildLoading(isDark);
        },
        errorBuilder: (context, error, stackTrace) {
          return _buildFallback(isDark);
        },
      );
    }

    if (isCircle) {
      return ClipOval(
        child: SizedBox(
          width: width,
          height: height,
          child: content,
        ),
      );
    }

    if (borderRadius != null) {
      return ClipRRect(
        borderRadius: borderRadius!,
        child: SizedBox(
          width: width,
          height: height,
          child: content,
        ),
      );
    }

    if (width != null || height != null) {
      return SizedBox(
        width: width,
        height: height,
        child: content,
      );
    }

    return content;
  }

  Widget _buildLoading(bool isDark) {
    final bgColor = fallbackBackgroundColor ??
        (isDark
            ? AppColors.darkSurfaceSecondary
            : AppColors.warmCream.withValues(alpha: 0.7));
    return Container(
      width: width,
      height: height,
      color: bgColor,
      alignment: Alignment.center,
      child: SizedBox(
        width: 20,
        height: 20,
        child: CircularProgressIndicator(
          strokeWidth: 2,
          color: (isDark ? AppColors.gold : AppColors.deepEmerald)
              .withValues(alpha: 0.45),
        ),
      ),
    );
  }

  Widget _buildFallback(bool isDark) {
    if (fallbackWidget != null) {
      return SizedBox(
        width: width,
        height: height,
        child: fallbackWidget,
      );
    }
    final bgColor = fallbackBackgroundColor ??
        (isDark
            ? AppColors.darkSurface
            : AppColors.deepEmerald.withValues(alpha: 0.08));
    final iconColor = fallbackIconColor ??
        (isDark
            ? AppColors.gold.withValues(alpha: 0.55)
            : AppColors.deepEmerald.withValues(alpha: 0.45));
    return Container(
      width: width,
      height: height,
      decoration: BoxDecoration(
        color: bgColor,
        gradient: fallbackBackgroundColor == null
            ? LinearGradient(
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
                colors: isDark
                    ? const [AppColors.darkSurface, AppColors.darkSurfaceSecondary]
                    : [
                        AppColors.deepEmerald.withValues(alpha: 0.08),
                        AppColors.gold.withValues(alpha: 0.12),
                      ],
              )
            : null,
      ),
      alignment: Alignment.center,
      child: Icon(
        fallbackIcon,
        size: fallbackIconSize,
        color: iconColor,
      ),
    );
  }
}
