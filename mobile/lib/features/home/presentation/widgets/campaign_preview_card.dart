import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/utils/trust_evaluator.dart';
import '../../../../core/widgets/hajjk_network_image.dart';
import '../../../campaigns/data/models/campaign_model.dart';

/// Reusable Campaign Preview Card for Featured Carousel
/// Strictly renders authentic backend fields with Hajjk provenance and trust badges
class CampaignPreviewCard extends StatelessWidget {
  final CampaignModel campaign;
  final bool isFavorited;
  final VoidCallback onFavoriteTap;

  const CampaignPreviewCard({
    super.key,
    required this.campaign,
    required this.isFavorited,
    required this.onFavoriteTap,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final langCode = Localizations.localeOf(context).languageCode;
    final priceStatus = campaign.priceTrustStatus;
    final statusColor = TrustEvaluator.getStatusColor(priceStatus);
    final statusKey = TrustEvaluator.getTranslationKey(priceStatus);

    return Container(
      width: 280,
      margin: const EdgeInsets.symmetric(vertical: 4),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
          width: 1,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.25 : 0.05),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
      ),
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
            // 1. Image Header
            ClipRRect(
              borderRadius: const BorderRadius.vertical(top: Radius.circular(15)),
              child: Stack(
                children: [
                  Container(
                    height: 120,
                    width: double.infinity,
                    color: isDark ? AppColors.darkSurfaceSecondary : AppColors.warmCream,
                    child: HajjkNetworkImage(
                      imageUrl: campaign.featuredImageUrl,
                      fit: BoxFit.cover,
                      fallbackWidget: _buildPlaceholder(isDark),
                    ),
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

                  // Favorite Action Button
                  PositionedDirectional(
                    top: 8,
                    end: 8,
                    child: Material(
                      color: Colors.black.withValues(alpha: 0.35),
                      shape: const CircleBorder(),
                      child: InkWell(
                        onTap: onFavoriteTap,
                        customBorder: const CircleBorder(),
                        child: Padding(
                          padding: const EdgeInsets.all(6.0),
                          child: Icon(
                            isFavorited ? Icons.favorite_rounded : Icons.favorite_border_rounded,
                            size: 18,
                            color: isFavorited ? Colors.redAccent : Colors.white,
                          ),
                        ),
                      ),
                    ),
                  ),

                  // City / Location Tag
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
                            const SizedBox(width: 3),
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
                          color: AppColors.gold.withValues(alpha: 0.9),
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: Text(
                          campaign.localizedCategory(langCode)!,
                          style: const TextStyle(
                            fontFamily: 'Cairo',
                            fontSize: 10,
                            fontWeight: FontWeight.w800,
                            color: AppColors.darkEmerald,
                          ),
                        ),
                      ),
                    ),
                ],
              ),
            ),

            // 2. Content Body
            Padding(
              padding: const EdgeInsets.all(12),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisSize: MainAxisSize.min,
                children: [
                  // Company Name
                  Text(
                    campaign.company.localizedName(langCode),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      fontFamily: 'Cairo',
                      fontSize: 11,
                      height: 1.2,
                      fontWeight: FontWeight.w600,
                      color: isDark ? AppColors.gold : AppColors.deepEmerald,
                    ),
                  ),
                  const SizedBox(height: 2),

                  // Campaign Title
                  Text(
                    campaign.localizedName(langCode),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      fontFamily: 'Cairo',
                      fontSize: 13.5,
                      height: 1.2,
                      fontWeight: FontWeight.w800,
                      color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                    ),
                  ),
                  const SizedBox(height: 8),

                  // Trust Status Badge & Price Row
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      // Trust / Verification Badge
                      Flexible(
                        child: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 3),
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
                                size: 11,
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
                      const SizedBox(width: 6),

                      // Price Display
                      if (campaign.price != null)
                        Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Text(
                              campaign.price!.toStringAsFixed(0),
                              style: TextStyle(
                                fontFamily: 'Cairo',
                                fontSize: 14.5,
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
                  const SizedBox(height: 10),

                  // "عرض التفاصيل" (Details CTA)
                  Row(
                    mainAxisAlignment: MainAxisAlignment.end,
                    children: [
                      Text(
                        context.isRtl ? 'عرض التفاصيل' : 'View Details',
                        style: TextStyle(
                          fontFamily: 'Cairo',
                          fontSize: 11.5,
                          fontWeight: FontWeight.w700,
                          color: isDark ? AppColors.gold : AppColors.deepEmerald,
                        ),
                      ),
                      const SizedBox(width: 4),
                      Icon(
                        context.isRtl ? Icons.arrow_back_rounded : Icons.arrow_forward_rounded,
                        size: 13,
                        color: isDark ? AppColors.gold : AppColors.deepEmerald,
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ],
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
            size: 32,
            color: isDark ? AppColors.gold.withValues(alpha: 0.4) : AppColors.deepEmerald.withValues(alpha: 0.3),
          ),
          const SizedBox(height: 4),
          Text(
            'حَجّك',
            style: TextStyle(
              fontFamily: 'Cairo',
              fontSize: 11,
              fontWeight: FontWeight.w700,
              color: isDark ? AppColors.gold.withValues(alpha: 0.4) : AppColors.deepEmerald.withValues(alpha: 0.3),
            ),
          ),
        ],
      ),
    );
  }
}
