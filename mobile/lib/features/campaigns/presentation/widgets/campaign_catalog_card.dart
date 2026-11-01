import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/utils/trust_evaluator.dart';
import '../../data/models/campaign_model.dart';

/// Campaign Catalog Card designed for directory list and grid layouts.
/// Provides direct comparison selection, favorite toggling, and trust badges.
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

    return Container(
      margin: const EdgeInsets.symmetric(vertical: 6),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: isCompared
              ? (isDark ? AppColors.gold : AppColors.deepEmerald)
              : (isDark ? AppColors.darkBorder : AppColors.lightBorder),
          width: isCompared ? 2 : 1,
        ),
        boxShadow: [
          BoxShadow(
            color: isCompared
                ? (isDark ? AppColors.gold.withValues(alpha: 0.2) : AppColors.deepEmerald.withValues(alpha: 0.15))
                : Colors.black.withValues(alpha: isDark ? 0.25 : 0.05),
            blurRadius: isCompared ? 12 : 8,
            offset: const Offset(0, 3),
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
          borderRadius: BorderRadius.circular(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisSize: MainAxisSize.min,
            children: [
              // 1. Featured Image or Neutral Brand Header
              ClipRRect(
                borderRadius: const BorderRadius.vertical(top: Radius.circular(15)),
                child: Stack(
                  children: [
                    Container(
                      height: 135,
                      width: double.infinity,
                      color: isDark ? AppColors.darkSurfaceSecondary : AppColors.warmCream,
                      child: campaign.featuredImageUrl != null && campaign.featuredImageUrl!.isNotEmpty
                          ? Image.network(
                              campaign.featuredImageUrl!,
                              fit: BoxFit.cover,
                              errorBuilder: (context, error, stackTrace) => _buildPlaceholder(isDark),
                            )
                          : _buildPlaceholder(isDark),
                    ),

                    // Gradient overlay
                    Positioned.fill(
                      child: DecoratedBox(
                        decoration: BoxDecoration(
                          gradient: LinearGradient(
                            begin: Alignment.topCenter,
                            end: Alignment.bottomCenter,
                            colors: [
                              Colors.transparent,
                              Colors.black.withValues(alpha: 0.45),
                            ],
                          ),
                        ),
                      ),
                    ),

                    // Top Action Row (Compare Checkbox on Start, Favorite on End)
                    PositionedDirectional(
                      top: 8,
                      start: 8,
                      child: Material(
                        color: isCompared
                            ? (isDark ? AppColors.gold : AppColors.deepEmerald)
                            : Colors.black.withValues(alpha: 0.4),
                        borderRadius: BorderRadius.circular(8),
                        child: InkWell(
                          onTap: onCompareTap,
                          borderRadius: BorderRadius.circular(8),
                          child: Padding(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                            child: Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Icon(
                                  isCompared ? Icons.check_box_rounded : Icons.check_box_outline_blank_rounded,
                                  size: 16,
                                  color: isCompared
                                      ? (isDark ? AppColors.darkSurface : Colors.white)
                                      : Colors.white,
                                ),
                                const SizedBox(width: 4),
                                Text(
                                  context.tr('catalog.add_to_compare'),
                                  style: TextStyle(
                                    fontFamily: 'Cairo',
                                    fontSize: 10.5,
                                    fontWeight: FontWeight.w700,
                                    color: isCompared
                                        ? (isDark ? AppColors.darkSurface : Colors.white)
                                        : Colors.white,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                      ),
                    ),

                    // Favorite Button on End
                    PositionedDirectional(
                      top: 8,
                      end: 8,
                      child: Material(
                        color: Colors.black.withValues(alpha: 0.4),
                        shape: const CircleBorder(),
                        child: InkWell(
                          onTap: onFavoriteTap,
                          customBorder: const CircleBorder(),
                          child: Padding(
                            padding: const EdgeInsets.all(7.0),
                            child: Icon(
                              isFavorited ? Icons.favorite_rounded : Icons.favorite_border_rounded,
                              size: 18,
                              color: isFavorited ? Colors.redAccent : Colors.white,
                            ),
                          ),
                        ),
                      ),
                    ),

                    // City / Location Badge on Bottom
                    if (campaign.city != null && campaign.city!.isNotEmpty)
                      PositionedDirectional(
                        bottom: 8,
                        start: 8,
                        child: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                          decoration: BoxDecoration(
                            color: AppColors.deepEmerald.withValues(alpha: 0.85),
                            borderRadius: BorderRadius.circular(8),
                          ),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              const Icon(
                                Icons.location_on_rounded,
                                size: 11,
                                color: AppColors.gold,
                              ),
                              const SizedBox(width: 4),
                              Text(
                                campaign.city!,
                                style: const TextStyle(
                                  fontFamily: 'Cairo',
                                  fontSize: 10,
                                  fontWeight: FontWeight.w700,
                                  color: Colors.white,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),

                    // Category Badge if present
                    if (campaign.localizedCategory(langCode) != null &&
                        campaign.localizedCategory(langCode)!.isNotEmpty)
                      PositionedDirectional(
                        bottom: 8,
                        end: 8,
                        child: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                          decoration: BoxDecoration(
                            color: Colors.black.withValues(alpha: 0.65),
                            borderRadius: BorderRadius.circular(8),
                          ),
                          child: Text(
                            campaign.localizedCategory(langCode)!,
                            style: const TextStyle(
                              fontFamily: 'Cairo',
                              fontSize: 10,
                              fontWeight: FontWeight.w600,
                              color: Colors.white,
                            ),
                          ),
                        ),
                      ),
                  ],
                ),
              ),

              // 2. Card Content Body
              Padding(
                padding: const EdgeInsets.all(12.0),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    // Company Name & License verification indicator
                    Row(
                      children: [
                        Flexible(
                          child: Text(
                            campaign.company.localizedName(langCode),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                              fontFamily: 'Cairo',
                              fontSize: 11.5,
                              fontWeight: FontWeight.w600,
                              color: isDark ? AppColors.gold : AppColors.deepEmerald,
                            ),
                          ),
                        ),
                        if (campaign.company.isLicenseVerified) ...[
                          const SizedBox(width: 4),
                          const Icon(
                            Icons.verified_rounded,
                            size: 13,
                            color: AppColors.deepEmerald,
                          ),
                        ],
                      ],
                    ),
                    const SizedBox(height: 3),

                    // Campaign Name
                    Text(
                      campaign.localizedName(langCode),
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontFamily: 'Cairo',
                        fontSize: 14.5,
                        fontWeight: FontWeight.w800,
                        color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                        height: 1.3,
                      ),
                    ),
                    const SizedBox(height: 10),

                    // Trust Badge & Price Row
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      crossAxisAlignment: CrossAxisAlignment.center,
                      children: [
                        // Trust Badge
                        Flexible(
                          child: Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3.5),
                            decoration: BoxDecoration(
                              color: statusColor.withValues(alpha: isDark ? 0.2 : 0.12),
                              borderRadius: BorderRadius.circular(6),
                              border: Border.all(
                                color: statusColor.withValues(alpha: 0.5),
                                width: 0.8,
                              ),
                            ),
                            child: Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Icon(
                                  priceStatus == TrustStatus.verified
                                      ? Icons.verified_rounded
                                      : Icons.hourglass_top_rounded,
                                  size: 12,
                                  color: statusColor,
                                ),
                                const SizedBox(width: 4),
                                Flexible(
                                  child: Text(
                                    context.tr(statusKey),
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: TextStyle(
                                      fontFamily: 'Cairo',
                                      fontSize: 10,
                                      fontWeight: FontWeight.w700,
                                      color: statusColor,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                        const SizedBox(width: 8),

                        // Price
                        if (campaign.price != null || (campaign.priceFormatted != null && campaign.priceFormatted!.isNotEmpty))
                          Row(
                            mainAxisSize: MainAxisSize.min,
                            crossAxisAlignment: CrossAxisAlignment.baseline,
                            textBaseline: TextBaseline.alphabetic,
                            children: [
                              Text(
                                campaign.priceFormatted ?? campaign.price!.toStringAsFixed(0),
                                style: TextStyle(
                                  fontFamily: 'Cairo',
                                  fontSize: 16,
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
                          )
                        else
                          Text(
                            context.tr('common.not_available'),
                            style: TextStyle(
                              fontFamily: 'Cairo',
                              fontSize: 11,
                              fontWeight: FontWeight.w600,
                              color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                            ),
                          ),
                      ],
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
        children: [
          Icon(
            Icons.mosque_outlined,
            size: 38,
            color: isDark ? AppColors.gold.withValues(alpha: 0.4) : AppColors.deepEmerald.withValues(alpha: 0.3),
          ),
          const SizedBox(height: 4),
          Text(
            'حَجّك',
            style: TextStyle(
              fontFamily: 'Cairo',
              fontSize: 12,
              fontWeight: FontWeight.w700,
              color: isDark ? AppColors.gold.withValues(alpha: 0.4) : AppColors.deepEmerald.withValues(alpha: 0.3),
            ),
          ),
        ],
      ),
    );
  }
}

