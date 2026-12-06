import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/utils/trust_evaluator.dart';
import '../../../../core/widgets/hajjk_network_image.dart';
import '../../data/models/campaign_details_model.dart';

/// Campaign Cover Card, Identity, and Key Summary Card for Campaign Details
/// - Fixed aspect ratio cover card with rounded corners, BoxFit.cover, and real overlays
/// - Compact campaign identity (company, verified badge, campaign name)
/// - One unified compact Key Summary Card containing:
///   * Price (strong emerald emphasis)
///   * Permit Number (real backend value)
///   * Real Verification / Review Status badge
class DetailsHeroHeader extends StatelessWidget {
  final CampaignDetailsModel details;
  final bool isFavorited;
  final bool isCompared;
  final VoidCallback? onFavoriteTap;
  final VoidCallback? onCompareTap;

  const DetailsHeroHeader({
    super.key,
    required this.details,
    this.isFavorited = false,
    this.isCompared = false,
    this.onFavoriteTap,
    this.onCompareTap,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final langCode = Localizations.localeOf(context).languageCode;
    final priceStatus = details.priceTrustStatus;
    final priceColor = TrustEvaluator.getStatusColor(priceStatus);
    final priceKey = TrustEvaluator.getTranslationKey(priceStatus);

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      mainAxisSize: MainAxisSize.min,
      children: [
        // 1. Compact Cover Card (16:9 Aspect Ratio with rounded corners)
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 0),
          child: ClipRRect(
            borderRadius: BorderRadius.circular(16),
            child: AspectRatio(
              aspectRatio: 16 / 9,
              child: Stack(
                fit: StackFit.expand,
                children: [
                  // Real Image or Fallback Placeholder
                  Container(
                    color: isDark ? AppColors.darkSurfaceSecondary : AppColors.warmCream,
                    child: HajjkNetworkImage(
                      imageUrl: details.featuredImageUrl,
                      fit: BoxFit.cover,
                      fallbackWidget: _buildPlaceholder(isDark),
                    ),
                  ),

                  // Soft Gradient overlay for overlay contrast
                  DecoratedBox(
                    decoration: BoxDecoration(
                      gradient: LinearGradient(
                        begin: Alignment.topCenter,
                        end: Alignment.bottomCenter,
                        colors: [
                          Colors.black.withValues(alpha: 0.4),
                          Colors.transparent,
                          Colors.black.withValues(alpha: 0.6),
                        ],
                      ),
                    ),
                  ),

                  // Overlays: Favorite & Compare (Top-End)
                  if (onFavoriteTap != null || onCompareTap != null)
                    PositionedDirectional(
                      top: 10,
                      end: 10,
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          if (onCompareTap != null) ...[
                            Material(
                              color: Colors.black.withValues(alpha: 0.5),
                              shape: const CircleBorder(),
                              child: InkWell(
                                onTap: onCompareTap,
                                customBorder: const CircleBorder(),
                                child: Padding(
                                  padding: const EdgeInsets.all(7.0),
                                  child: Icon(
                                    Icons.balance_rounded,
                                    size: 16,
                                    color: isCompared
                                        ? (isDark ? AppColors.gold : AppColors.statusVerified)
                                        : Colors.white,
                                  ),
                                ),
                              ),
                            ),
                            const SizedBox(width: 8),
                          ],
                          if (onFavoriteTap != null)
                            Material(
                              color: Colors.black.withValues(alpha: 0.5),
                              shape: const CircleBorder(),
                              child: InkWell(
                                onTap: onFavoriteTap,
                                customBorder: const CircleBorder(),
                                child: Padding(
                                  padding: const EdgeInsets.all(7.0),
                                  child: Icon(
                                    isFavorited ? Icons.favorite_rounded : Icons.favorite_border_rounded,
                                    size: 16,
                                    color: isFavorited ? Colors.redAccent : Colors.white,
                                  ),
                                ),
                              ),
                            ),
                        ],
                      ),
                    ),

                  // Overlays: Category & City (Bottom-Start)
                  PositionedDirectional(
                    bottom: 10,
                    start: 10,
                    child: Wrap(
                      spacing: 6,
                      runSpacing: 4,
                      children: [
                        if (details.category.name != null && details.category.name!.isNotEmpty)
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3.5),
                            decoration: BoxDecoration(
                              color: AppColors.gold.withValues(alpha: 0.95),
                              borderRadius: BorderRadius.circular(6),
                            ),
                            child: Text(
                              (details.category.localizedName(langCode) ?? details.category.name)!,
                              style: const TextStyle(
                                fontFamily: 'Cairo',
                                fontSize: 10.5,
                                fontWeight: FontWeight.w800,
                                color: AppColors.darkEmerald,
                              ),
                            ),
                          ),
                        if (details.location.city != null && details.location.city!.isNotEmpty)
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3.5),
                            decoration: BoxDecoration(
                              color: Colors.black.withValues(alpha: 0.65),
                              borderRadius: BorderRadius.circular(6),
                            ),
                            child: Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                const Icon(Icons.location_on_rounded, size: 11, color: AppColors.gold),
                                const SizedBox(width: 3),
                                Text(
                                  details.location.city!,
                                  style: const TextStyle(
                                    fontFamily: 'Cairo',
                                    fontSize: 10.5,
                                    fontWeight: FontWeight.w700,
                                    color: Colors.white,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        if (details.seasonYear > 0)
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3.5),
                            decoration: BoxDecoration(
                              color: Colors.black.withValues(alpha: 0.65),
                              borderRadius: BorderRadius.circular(6),
                            ),
                            child: Text(
                              '${details.seasonYear}م',
                              style: const TextStyle(
                                fontFamily: 'Cairo',
                                fontSize: 10.5,
                                fontWeight: FontWeight.w700,
                                color: Colors.white,
                              ),
                            ),
                          ),
                      ],
                    ),
                  ),

                  // Overlay: Verification Trust Badge (Bottom-End)
                  PositionedDirectional(
                    bottom: 10,
                    end: 10,
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3.5),
                      decoration: BoxDecoration(
                        color: priceColor.withValues(alpha: 0.9),
                        borderRadius: BorderRadius.circular(6),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Icon(
                            priceStatus == TrustStatus.verified
                                ? Icons.verified_rounded
                                : Icons.hourglass_top_rounded,
                            size: 11,
                            color: Colors.white,
                          ),
                          const SizedBox(width: 3.5),
                          Text(
                            context.tr(priceKey),
                            style: const TextStyle(
                              fontFamily: 'Cairo',
                              fontSize: 9.5,
                              fontWeight: FontWeight.w800,
                              color: Colors.white,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),

        // 2. Campaign Identity
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisSize: MainAxisSize.min,
            children: [
              // Company Name & License
              Row(
                crossAxisAlignment: CrossAxisAlignment.center,
                children: [
                  Flexible(
                    child: Text(
                      details.localizedCompanyName(langCode),
                      style: TextStyle(
                        fontFamily: 'Cairo',
                        fontSize: 12.5,
                        fontWeight: FontWeight.w700,
                        color: isDark ? AppColors.gold : AppColors.deepEmerald,
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                  if (details.company.isLicenseVerified) ...[
                    const SizedBox(width: 6),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                      decoration: BoxDecoration(
                        color: AppColors.success.withValues(alpha: 0.12),
                        borderRadius: BorderRadius.circular(6),
                        border: Border.all(color: AppColors.success, width: 0.8),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          const Icon(Icons.verified_rounded, size: 10, color: AppColors.success),
                          const SizedBox(width: 3),
                          Text(
                            context.tr('details.license_verified'),
                            style: const TextStyle(
                              fontFamily: 'Cairo',
                              fontSize: 9,
                              fontWeight: FontWeight.w700,
                              color: AppColors.success,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ],
              ),
              const SizedBox(height: 4),

              // Campaign Name
              Text(
                details.localizedName(langCode),
                style: TextStyle(
                  fontFamily: 'Cairo',
                  fontSize: 17,
                  fontWeight: FontWeight.w800,
                  color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                  height: 1.3,
                ),
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
              ),
            ],
          ),
        ),

        // 3. Compact Key Summary Card
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16),
          child: Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(
                color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                width: 0.8,
              ),
              boxShadow: [
                BoxShadow(
                  color: Colors.black.withValues(alpha: isDark ? 0.2 : 0.03),
                  blurRadius: 6,
                  offset: const Offset(0, 2),
                ),
              ],
            ),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              crossAxisAlignment: CrossAxisAlignment.center,
              children: [
                // Price Column (Emerald / Gold visual hierarchy)
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Text(
                        context.tr('details.price_title'),
                        style: TextStyle(
                          fontFamily: 'Cairo',
                          fontSize: 10.5,
                          fontWeight: FontWeight.w600,
                          color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                        ),
                      ),
                      const SizedBox(height: 2),
                      if (details.pricing.amount != null ||
                          (details.pricing.formatted != null && details.pricing.formatted!.isNotEmpty))
                        FittedBox(
                          fit: BoxFit.scaleDown,
                          alignment: AlignmentDirectional.centerStart,
                          child: Row(
                            crossAxisAlignment: CrossAxisAlignment.baseline,
                            textBaseline: TextBaseline.alphabetic,
                            children: [
                              Text(
                                details.pricing.formatted ?? details.pricing.amount!.toStringAsFixed(0),
                                style: TextStyle(
                                  fontFamily: 'Cairo',
                                  fontSize: 20,
                                  fontWeight: FontWeight.w900,
                                  color: isDark ? AppColors.gold : AppColors.deepEmerald,
                                ),
                              ),
                              const SizedBox(width: 3),
                              Text(
                                context.tr('common.sar'),
                                style: TextStyle(
                                  fontFamily: 'Cairo',
                                  fontSize: 10,
                                  fontWeight: FontWeight.w700,
                                  color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                                ),
                              ),
                            ],
                          ),
                        )
                      else
                        Text(
                          context.tr('common.not_available'),
                          style: TextStyle(
                            fontFamily: 'Cairo',
                            fontSize: 13,
                            fontWeight: FontWeight.w700,
                            color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                          ),
                        ),
                    ],
                  ),
                ),

                // Vertical Divider
                Container(
                  height: 44,
                  width: 1,
                  color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                  margin: const EdgeInsets.symmetric(horizontal: 10),
                ),

                // Permit Number Column
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Text(
                        context.tr('details.permit'),
                        style: TextStyle(
                          fontFamily: 'Cairo',
                          fontSize: 10.5,
                          fontWeight: FontWeight.w600,
                          color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                        ),
                      ),
                      const SizedBox(height: 2),
                      FittedBox(
                        fit: BoxFit.scaleDown,
                        alignment: AlignmentDirectional.centerStart,
                        child: Text(
                          details.permit.number != null && details.permit.number!.isNotEmpty
                              ? details.permit.number!
                              : context.tr('common.not_available'),
                          style: TextStyle(
                            fontFamily: 'Cairo',
                            fontSize: 14,
                            fontWeight: FontWeight.w800,
                            color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                          ),
                        ),
                      ),
                      const SizedBox(height: 3),
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                        decoration: BoxDecoration(
                          color: details.permit.isVerified
                              ? AppColors.success.withValues(alpha: 0.12)
                              : AppColors.warning.withValues(alpha: 0.12),
                          borderRadius: BorderRadius.circular(6),
                          border: Border.all(
                            color: details.permit.isVerified ? AppColors.success : AppColors.warning,
                            width: 0.8,
                          ),
                        ),
                        child: Text(
                          details.permit.isVerified
                              ? context.tr('trust.verified')
                              : context.tr('trust.submitted'),
                          style: TextStyle(
                            fontFamily: 'Cairo',
                            fontSize: 9,
                            fontWeight: FontWeight.w700,
                            color: details.permit.isVerified ? AppColors.success : AppColors.warning,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildPlaceholder(bool isDark) {
    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(
            Icons.mosque_outlined,
            size: 44,
            color: isDark ? AppColors.gold.withValues(alpha: 0.4) : AppColors.deepEmerald.withValues(alpha: 0.3),
          ),
          const SizedBox(height: 4),
          Text(
            'حَجّك',
            style: TextStyle(
              fontFamily: 'Cairo',
              fontSize: 14,
              fontWeight: FontWeight.w800,
              color: isDark ? AppColors.gold.withValues(alpha: 0.4) : AppColors.deepEmerald.withValues(alpha: 0.3),
            ),
          ),
        ],
      ),
    );
  }
}
