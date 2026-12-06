import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/theme/app_colors.dart';
import '../../data/models/campaign_details_model.dart';

/// Sticky bottom action bar for Phones
/// Provides direct Favorite, Compare, and External Official Registration CTA
class DetailsBottomActionBar extends StatelessWidget {
  final CampaignDetailsModel details;
  final bool isFavorited;
  final bool isCompared;
  final VoidCallback onFavoriteTap;
  final VoidCallback onCompareTap;

  const DetailsBottomActionBar({
    super.key,
    required this.details,
    required this.isFavorited,
    required this.isCompared,
    required this.onFavoriteTap,
    required this.onCompareTap,
  });

  Future<void> _launchExternalRegistration(BuildContext context) async {
    final rawUrl = details.externalRegistration.url;
    if (rawUrl == null || rawUrl.trim().isEmpty) {
      _showNotice(context, context.tr('details.official_registration_unavailable'));
      return;
    }

    final trimmed = rawUrl.trim();
    final uri = Uri.tryParse(trimmed);

    // Security requirement: allow ONLY https or http. Never javascript:, file:, or custom schemes.
    if (uri == null || !uri.hasScheme || (uri.scheme != 'https' && uri.scheme != 'http')) {
      _showNotice(context, context.tr('details.invalid_url'));
      return;
    }

    try {
      final launched = await launchUrl(uri, mode: LaunchMode.externalApplication);
      if (!launched && context.mounted) {
        _showNotice(context, context.tr('details.invalid_url'));
      }
    } catch (_) {
      if (context.mounted) {
        _showNotice(context, context.tr('details.invalid_url'));
      }
    }
  }

  void _showNotice(BuildContext context, String message) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(
          message,
          style: const TextStyle(fontFamily: 'Cairo', fontSize: 12),
        ),
        backgroundColor: AppColors.deepEmerald,
        behavior: SnackBarBehavior.floating,
        duration: const Duration(seconds: 2),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final isHistorical = details.isHistorical;
    final hasUrl = !isHistorical &&
        details.externalRegistration.isAvailable &&
        details.externalRegistration.url != null &&
        details.externalRegistration.url!.isNotEmpty;

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        border: Border(
          top: BorderSide(
            color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
            width: 1,
          ),
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.35 : 0.08),
            blurRadius: 10,
            offset: const Offset(0, -3),
          ),
        ],
      ),
      child: SafeArea(
        top: false,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Row(
              children: [
                // 1. Favorite Action Icon
                Material(
                  color: isDark ? AppColors.darkSurfaceSecondary : AppColors.warmCream,
                  borderRadius: BorderRadius.circular(12),
                  child: InkWell(
                    onTap: onFavoriteTap,
                    borderRadius: BorderRadius.circular(12),
                    child: Container(
                      height: 48,
                      width: 48,
                      decoration: BoxDecoration(
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(
                          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                          width: 1,
                        ),
                      ),
                      child: Icon(
                        isFavorited ? Icons.favorite_rounded : Icons.favorite_border_rounded,
                        size: 22,
                        color: isFavorited ? Colors.redAccent : (isDark ? AppColors.gold : AppColors.deepEmerald),
                      ),
                    ),
                  ),
                ),
                const SizedBox(width: 8),

                // 2. Compare Action Icon
                Material(
                  color: isCompared
                      ? (isDark ? AppColors.gold : AppColors.deepEmerald)
                      : (isDark ? AppColors.darkSurfaceSecondary : AppColors.warmCream),
                  borderRadius: BorderRadius.circular(12),
                  child: InkWell(
                    onTap: onCompareTap,
                    borderRadius: BorderRadius.circular(12),
                    child: Container(
                      height: 48,
                      width: 48,
                      decoration: BoxDecoration(
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(
                          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                          width: 1,
                        ),
                      ),
                      child: Icon(
                        Icons.balance_rounded,
                        size: 22,
                        color: isCompared
                            ? (isDark ? AppColors.darkSurface : Colors.white)
                            : (isDark ? AppColors.gold : AppColors.deepEmerald),
                      ),
                    ),
                  ),
                ),
                const SizedBox(width: 10),

                // 3. Official External Registration CTA (disabled for historical campaigns)
                Expanded(
                  child: SizedBox(
                    height: 48,
                    child: ElevatedButton(
                      key: const Key('details_registration_cta_btn'),
                      onPressed: hasUrl ? () => _launchExternalRegistration(context) : null,
                      style: ElevatedButton.styleFrom(
                        backgroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                        foregroundColor: isDark ? AppColors.darkSurface : Colors.white,
                        disabledBackgroundColor: isHistorical
                            ? Colors.amber.shade700.withValues(alpha: isDark ? 0.2 : 0.14)
                            : (isDark ? Colors.white12 : Colors.black12),
                        disabledForegroundColor: isHistorical
                            ? (isDark ? Colors.amber.shade200 : Colors.amber.shade900)
                            : (isDark ? Colors.white38 : Colors.black38),
                        elevation: 0,
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        padding: const EdgeInsets.symmetric(horizontal: 12),
                      ),
                      child: Row(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          if (isHistorical) ...[
                            const Icon(Icons.history_rounded, size: 15),
                            const SizedBox(width: 5),
                          ],
                          Flexible(
                            child: Text(
                              isHistorical
                                  ? context.tr('historical.previous_season_badge')
                                  : (hasUrl
                                      ? context.tr('details.official_registration_cta')
                                      : context.tr('details.official_registration_unavailable')),
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(
                                fontFamily: 'Cairo',
                                fontSize: 12.5,
                                fontWeight: FontWeight.w800,
                              ),
                            ),
                          ),
                          if (hasUrl) ...[
                            const SizedBox(width: 6),
                            const Icon(Icons.open_in_new_rounded, size: 16),
                          ],
                        ],
                      ),
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 4),
            Text(
              isHistorical
                  ? context.tr('historical.registration_closed_notice')
                  : context.tr('details.registration_notice'),
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 9.5,
                color: isHistorical
                    ? (isDark ? Colors.amber.shade200 : Colors.amber.shade900)
                    : (isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

