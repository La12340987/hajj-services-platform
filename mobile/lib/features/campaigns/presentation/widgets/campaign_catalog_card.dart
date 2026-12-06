import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/utils/trust_evaluator.dart';
import '../../../../core/widgets/hajjk_network_image.dart';
import '../../data/models/campaign_model.dart';

/// Compact, Premium Campaign Card designed specifically for 2-column phone grids
/// Hierarchy: Image (Overlays) -> Campaign Name -> Company -> Price / Compare -> View Details
class CampaignCatalogCard extends StatelessWidget {
  final CampaignModel campaign;
  final bool isFavorited;
  final bool isCompared;
  final VoidCallback onFavoriteTap;
  final VoidCallback onCompareTap;

  const CampaignCatalogCard({
    super.key,
    required this.campaign,
    required this.isFavorited,
    required this.isCompared,
    required this.onFavoriteTap,
    required this.onCompareTap,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final langCode = Localizations.localeOf(context).languageCode;
    final priceStatus = campaign.priceTrustStatus;
    final statusColor = TrustEvaluator.getStatusColor(priceStatus);
    final statusKey = TrustEvaluator.getTranslationKey(priceStatus);

    // Canonical media priority is already resolved in CampaignModel.featuredImageUrl
    final imageUrl = campaign.featuredImageUrl;

    return Container(
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: isCompared
              ? (isDark ? AppColors.gold : AppColors.deepEmerald)
              : (isDark ? AppColors.darkBorder : AppColors.lightBorder),
          width: isCompared ? 1.8 : 0.8,
        ),
        boxShadow: [
          BoxShadow(
            color: isCompared
                ? (isDark
                    ? AppColors.gold.withValues(alpha: 0.25)
                    : AppColors.deepEmerald.withValues(alpha: 0.15))
                : Colors.black.withValues(alpha: isDark ? 0.2 : 0.04),
            blurRadius: isCompared ? 10 : 6,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: () {
            Navigator.of(context).pushNamed(
              AppRoutes.campaignDetails,
              arguments: {
                'id': campaign.id,
                'slug': campaign.slug,
                'campaign': campaign,
              },
            );
          },
          borderRadius: BorderRadius.circular(14),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisSize: MainAxisSize.min,
            children: [
              // 1. Image Area with Overlays
              ClipRRect(
                borderRadius: const BorderRadius.vertical(top: Radius.circular(13)),
                child: AspectRatio(
                  aspectRatio: 1.55,
                  child: Stack(
                    children: [
                      // Media
                      Positioned.fill(
                        child: Container(
                          color: isDark ? AppColors.darkSurfaceSecondary : AppColors.warmCream,
                          child: HajjkNetworkImage(
                            imageUrl: imageUrl,
                            fit: BoxFit.cover,
                            fallbackWidget: _buildPlaceholder(isDark),
                          ),
                        ),
                      ),

                      // Gradient overlay for readability
                      Positioned.fill(
                        child: DecoratedBox(
                          decoration: BoxDecoration(
                            gradient: LinearGradient(
                              begin: Alignment.topCenter,
                              end: Alignment.bottomCenter,
                              colors: [
                                Colors.black.withValues(alpha: 0.3),
                                Colors.transparent,
                                Colors.black.withValues(alpha: 0.5),
                              ],
                            ),
                          ),
                        ),
                      ),

                      // Historical Season Badge Overlay (Top-Start)
                      if (campaign.isHistorical)
                        PositionedDirectional(
                          top: 6,
                          start: 6,
                          child: Container(
                            padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2.5),
                            decoration: BoxDecoration(
                              color: const Color(0xFFB45309).withValues(alpha: 0.92),
                              borderRadius: BorderRadius.circular(6),
                            ),
                            child: Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                const Icon(
                                  Icons.history_rounded,
                                  size: 10,
                                  color: Colors.white,
                                ),
                                const SizedBox(width: 2.5),
                                Text(
                                  context.tr('historical.previous_season_badge'),
                                  style: const TextStyle(
                                    fontFamily: 'Cairo',
                                    fontSize: 8.5,
                                    fontWeight: FontWeight.w700,
                                    color: Colors.white,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),

                      // Favorite Heart Overlay (Top-End)
                      PositionedDirectional(
                        top: 6,
                        end: 6,
                        child: Material(
                          color: Colors.black.withValues(alpha: 0.4),
                          shape: const CircleBorder(),
                          child: InkWell(
                            onTap: onFavoriteTap,
                            customBorder: const CircleBorder(),
                            child: Padding(
                              padding: const EdgeInsets.all(5.5),
                              child: Icon(
                                isFavorited
                                    ? Icons.favorite_rounded
                                    : Icons.favorite_border_rounded,
                                size: 15,
                                color: isFavorited ? Colors.redAccent : Colors.white,
                              ),
                            ),
                          ),
                        ),
                      ),

                      // City Badge Overlay (Bottom-Start)
                      if (campaign.city != null && campaign.city!.isNotEmpty)
                        PositionedDirectional(
                          bottom: 6,
                          start: 6,
                          child: Container(
                            padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2.5),
                            decoration: BoxDecoration(
                              color: AppColors.deepEmerald.withValues(alpha: 0.85),
                              borderRadius: BorderRadius.circular(6),
                            ),
                            child: Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                const Icon(
                                  Icons.location_on_rounded,
                                  size: 10,
                                  color: AppColors.gold,
                                ),
                                const SizedBox(width: 2.5),
                                ConstrainedBox(
                                  constraints: const BoxConstraints(maxWidth: 65),
                                  child: Text(
                                    campaign.city!,
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: const TextStyle(
                                      fontFamily: 'Cairo',
                                      fontSize: 9,
                                      fontWeight: FontWeight.w700,
                                      color: Colors.white,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),

                      // Verification Status Badge Overlay (Bottom-End)
                      PositionedDirectional(
                        bottom: 6,
                        end: 6,
                        child: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2.5),
                          decoration: BoxDecoration(
                            color: statusColor.withValues(alpha: isDark ? 0.35 : 0.85),
                            borderRadius: BorderRadius.circular(6),
                          ),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Icon(
                                priceStatus == TrustStatus.verified
                                    ? Icons.verified_rounded
                                    : Icons.hourglass_top_rounded,
                                size: 10,
                                color: Colors.white,
                              ),
                              const SizedBox(width: 2.5),
                              ConstrainedBox(
                                constraints: const BoxConstraints(maxWidth: 60),
                                child: Text(
                                  context.tr(statusKey),
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(
                                    fontFamily: 'Cairo',
                                    fontSize: 8.5,
                                    fontWeight: FontWeight.w800,
                                    color: Colors.white,
                                  ),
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

              // 2. Card Content Body
              Padding(
                padding: const EdgeInsets.all(8.0),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    // Campaign Name (max 2 lines)
                    Text(
                      campaign.localizedName(langCode),
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontFamily: 'Cairo',
                        fontSize: 12,
                        fontWeight: FontWeight.w800,
                        color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                        height: 1.25,
                      ),
                    ),
                    const SizedBox(height: 2),

                    // Company Name
                    Text(
                      campaign.company.localizedName(langCode),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontFamily: 'Cairo',
                        fontSize: 10,
                        fontWeight: FontWeight.w600,
                        color: isDark ? AppColors.gold : AppColors.deepEmerald,
                      ),
                    ),
                    const SizedBox(height: 6),

                    // Price & Compare Selection Row
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      crossAxisAlignment: CrossAxisAlignment.center,
                      children: [
                        // Price with strong emerald visual hierarchy
                        Flexible(
                          child: (campaign.price != null ||
                                  (campaign.priceFormatted != null &&
                                      campaign.priceFormatted!.isNotEmpty))
                              ? Row(
                                  mainAxisSize: MainAxisSize.min,
                                  crossAxisAlignment: CrossAxisAlignment.baseline,
                                  textBaseline: TextBaseline.alphabetic,
                                  children: [
                                    Flexible(
                                      child: Text(
                                        campaign.priceFormatted ??
                                            campaign.price!.toStringAsFixed(0),
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                        style: TextStyle(
                                          fontFamily: 'Cairo',
                                          fontSize: 13.5,
                                          fontWeight: FontWeight.w900,
                                          color: isDark
                                              ? AppColors.gold
                                              : AppColors.deepEmerald,
                                        ),
                                      ),
                                    ),
                                    const SizedBox(width: 2),
                                    Text(
                                      context.tr('common.sar'),
                                      style: TextStyle(
                                        fontFamily: 'Cairo',
                                        fontSize: 9,
                                        fontWeight: FontWeight.w700,
                                        color: isDark
                                            ? AppColors.darkTextMuted
                                            : AppColors.lightTextMuted,
                                      ),
                                    ),
                                  ],
                                )
                              : Text(
                                  context.tr('common.not_available'),
                                  style: TextStyle(
                                    fontFamily: 'Cairo',
                                    fontSize: 9.5,
                                    fontWeight: FontWeight.w600,
                                    color: isDark
                                        ? AppColors.darkTextMuted
                                        : AppColors.lightTextMuted,
                                  ),
                                ),
                        ),
                        const SizedBox(width: 4),

                        // Compare Selection Control
                        Flexible(
                          child: InkWell(
                            onTap: onCompareTap,
                            borderRadius: BorderRadius.circular(6),
                            child: Container(
                              padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 2),
                              decoration: BoxDecoration(
                                color: isCompared
                                    ? (isDark
                                        ? AppColors.gold.withValues(alpha: 0.22)
                                        : AppColors.deepEmerald.withValues(alpha: 0.12))
                                    : (isDark
                                        ? AppColors.darkSurfaceSecondary
                                        : AppColors.warmCream),
                                borderRadius: BorderRadius.circular(6),
                                border: Border.all(
                                  color: isCompared
                                      ? (isDark ? AppColors.gold : AppColors.deepEmerald)
                                      : (isDark ? AppColors.darkBorder : AppColors.lightBorder),
                                  width: 0.8,
                                ),
                              ),
                              child: Row(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Icon(
                                    isCompared
                                        ? Icons.check_box_rounded
                                        : Icons.check_box_outline_blank_rounded,
                                    size: 12,
                                    color: isCompared
                                        ? (isDark ? AppColors.gold : AppColors.deepEmerald)
                                        : (isDark
                                            ? AppColors.darkTextMuted
                                            : AppColors.lightTextMuted),
                                  ),
                                  const SizedBox(width: 2),
                                  Flexible(
                                    child: Text(
                                      context.tr('catalog.add_to_compare'),
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                      style: TextStyle(
                                        fontFamily: 'Cairo',
                                        fontSize: 9,
                                        fontWeight:
                                            isCompared ? FontWeight.w800 : FontWeight.w600,
                                        color: isCompared
                                            ? (isDark ? AppColors.gold : AppColors.deepEmerald)
                                            : (isDark
                                                ? AppColors.darkTextMuted
                                                : AppColors.lightTextMuted),
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 7),

                    // Details CTA Button: "عرض التفاصيل"
                    Container(
                      width: double.infinity,
                      height: 27,
                      padding: const EdgeInsets.symmetric(horizontal: 4),
                      decoration: BoxDecoration(
                        color: isDark
                            ? AppColors.gold.withValues(alpha: 0.12)
                            : AppColors.deepEmerald.withValues(alpha: 0.08),
                        borderRadius: BorderRadius.circular(6),
                        border: Border.all(
                          color: isDark
                              ? AppColors.gold.withValues(alpha: 0.35)
                              : AppColors.deepEmerald.withValues(alpha: 0.22),
                          width: 0.8,
                        ),
                      ),
                      child: Row(
                        mainAxisAlignment: MainAxisAlignment.center,
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Flexible(
                            child: Text(
                              context.isRtl ? 'عرض التفاصيل' : 'View Details',
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: TextStyle(
                                fontFamily: 'Cairo',
                                fontSize: 9.5,
                                fontWeight: FontWeight.w700,
                                color: isDark ? AppColors.gold : AppColors.deepEmerald,
                              ),
                            ),
                          ),
                          const SizedBox(width: 2),
                          Icon(
                            context.isRtl
                                ? Icons.arrow_back_rounded
                                : Icons.arrow_forward_rounded,
                            size: 10,
                            color: isDark ? AppColors.gold : AppColors.deepEmerald,
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildPlaceholder(bool isDark) {
    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(
            Icons.mosque_outlined,
            size: 28,
            color: isDark
                ? AppColors.gold.withValues(alpha: 0.4)
                : AppColors.deepEmerald.withValues(alpha: 0.3),
          ),
          const SizedBox(height: 2),
          Text(
            'حَجّك',
            style: TextStyle(
              fontFamily: 'Cairo',
              fontSize: 10.5,
              fontWeight: FontWeight.w700,
              color: isDark
                  ? AppColors.gold.withValues(alpha: 0.4)
                  : AppColors.deepEmerald.withValues(alpha: 0.3),
            ),
          ),
        ],
      ),
    );
  }
}
