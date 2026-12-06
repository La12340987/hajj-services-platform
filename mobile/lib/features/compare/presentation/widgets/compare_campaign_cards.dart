import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/utils/trust_evaluator.dart';
import '../../../../core/widgets/hajjk_network_image.dart';
import '../../../campaigns/data/models/campaign_details_model.dart';
import '../controllers/compare_provider.dart';

/// Top horizontal row of 2 or 3 campaign identification cards
/// On phones: exactly 2 cards per row for 2 campaigns,
/// and responsive compact cards without horizontal overflow for 3 campaigns.
class CompareCampaignCards extends StatelessWidget {
  final List<CampaignDetailsModel> campaigns;
  final CompareProvider provider;

  const CompareCampaignCards({
    super.key,
    required this.campaigns,
    required this.provider,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final langCode = Localizations.localeOf(context).languageCode;
    final screenWidth = MediaQuery.of(context).size.width;
    final isCompact = screenWidth < 380 || campaigns.length >= 3;

    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        for (int i = 0; i < campaigns.length; i++) ...[
          if (i > 0) SizedBox(width: isCompact ? 6 : 8),
          Expanded(
            child: _buildCampaignCard(
              context: context,
              theme: theme,
              isDark: isDark,
              langCode: langCode,
              campaign: campaigns[i],
              isCompact: isCompact,
            ),
          ),
        ],
      ],
    );
  }

  Widget _buildCampaignCard({
    required BuildContext context,
    required ThemeData theme,
    required bool isDark,
    required String langCode,
    required CampaignDetailsModel campaign,
    required bool isCompact,
  }) {
    final trustStatus = campaign.summaryTrustStatus;
    final isVerified = trustStatus == TrustStatus.verified;
    final statusColor = TrustEvaluator.getStatusColor(trustStatus);
    final statusKey = TrustEvaluator.getTranslationKey(trustStatus);

    return Container(
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
          width: 1,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.25 : 0.04),
            blurRadius: 6,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // Header thumbnail / remove bar
          Stack(
            children: [
              // Campaign image thumbnail or fallback
              ClipRRect(
                borderRadius: const BorderRadius.vertical(top: Radius.circular(11)),
                child: SizedBox(
                  height: isCompact ? 64 : 76,
                  width: double.infinity,
                  child: HajjkNetworkImage(
                    imageUrl: campaign.featuredImageUrl,
                    fit: BoxFit.cover,
                    fallbackWidget: _buildFallbackThumbnail(isDark),
                  ),
                ),
              ),

              // Remove campaign button
              Positioned.directional(
                textDirection: Directionality.of(context),
                top: 4,
                end: 4,
                child: Material(
                  color: Colors.black.withValues(alpha: 0.55),
                  shape: const CircleBorder(),
                  child: InkWell(
                    customBorder: const CircleBorder(),
                    onTap: () => provider.removeCampaign(campaign.id),
                    child: Padding(
                      padding: const EdgeInsets.all(4.0),
                      child: Icon(
                        Icons.close_rounded,
                        size: isCompact ? 13 : 15,
                        color: Colors.white,
                      ),
                    ),
                  ),
                ),
              ),
            ],
          ),

          // Details content
          Padding(
            padding: EdgeInsets.symmetric(
              horizontal: isCompact ? 6 : 10,
              vertical: isCompact ? 6 : 8,
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // Verification badge only when supported
                if (isVerified) ...[
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 2),
                    decoration: BoxDecoration(
                      color: statusColor.withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(8),
                      border: Border.all(
                        color: statusColor.withValues(alpha: 0.35),
                        width: 0.8,
                      ),
                    ),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Icon(
                          Icons.verified_rounded,
                          size: 9.5,
                          color: statusColor,
                        ),
                        const SizedBox(width: 2.5),
                        Flexible(
                          child: Text(
                            context.tr(statusKey),
                            style: theme.textTheme.labelSmall?.copyWith(
                              fontSize: isCompact ? 8.5 : 9.5,
                              fontWeight: FontWeight.bold,
                              color: statusColor,
                            ),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 4),
                ],

                // Campaign Name (max 2 lines)
                Text(
                  campaign.localizedName(langCode),
                  style: theme.textTheme.titleSmall?.copyWith(
                    fontWeight: FontWeight.bold,
                    fontSize: isCompact ? 11 : 12.5,
                    height: 1.25,
                    color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                  ),
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                ),
                const SizedBox(height: 3),

                // Company Name
                Row(
                  children: [
                    Icon(
                      Icons.business_rounded,
                      size: isCompact ? 10 : 11,
                      color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                    ),
                    const SizedBox(width: 3),
                    Expanded(
                      child: Text(
                        campaign.localizedCompanyName(langCode),
                        style: theme.textTheme.bodySmall?.copyWith(
                          fontSize: isCompact ? 9.5 : 10.5,
                          color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                        ),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 5),

                // Season Badge (always show actual season + previous season indicator when historical)
                Wrap(
                  spacing: 4,
                  runSpacing: 4,
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 2),
                      decoration: BoxDecoration(
                        color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.12),
                        borderRadius: BorderRadius.circular(6),
                      ),
                      child: Text(
                        '${campaign.seasonYear}',
                        style: theme.textTheme.labelSmall?.copyWith(
                          fontSize: isCompact ? 8.5 : 9.5,
                          fontWeight: FontWeight.w800,
                          color: isDark ? AppColors.gold : AppColors.deepEmerald,
                        ),
                      ),
                    ),
                    if (campaign.isHistorical)
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 2),
                        decoration: BoxDecoration(
                          color: const Color(0xFFB45309).withValues(alpha: 0.14),
                          borderRadius: BorderRadius.circular(6),
                          border: Border.all(
                            color: const Color(0xFFB45309).withValues(alpha: 0.35),
                            width: 0.7,
                          ),
                        ),
                        child: Text(
                          context.tr('historical.previous_season_badge'),
                          style: theme.textTheme.labelSmall?.copyWith(
                            fontSize: isCompact ? 8 : 9,
                            fontWeight: FontWeight.w700,
                            color: isDark ? Colors.amber.shade300 : const Color(0xFF92400E),
                          ),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                  ],
                ),
                const SizedBox(height: 5),

                // Price display (clearly distinguished when historical)
                Text(
                  campaign.pricing.formatted ??
                      (campaign.pricing.amount != null
                          ? '${campaign.pricing.amount} ${campaign.pricing.currency}'
                          : context.tr('common.not_available')),
                  style: theme.textTheme.labelMedium?.copyWith(
                    fontWeight: FontWeight.w800,
                    fontSize: isCompact ? 11 : 12,
                    color: isDark ? AppColors.gold : AppColors.deepEmerald,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
                if (campaign.isHistorical && campaign.pricing.amount != null) ...[
                  const SizedBox(height: 2),
                  Text(
                    context.tr('historical.price_historical_label'),
                    style: theme.textTheme.labelSmall?.copyWith(
                      fontSize: isCompact ? 8 : 8.5,
                      fontWeight: FontWeight.w700,
                      color: isDark ? Colors.amber.shade300 : const Color(0xFFB45309),
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ],
                const SizedBox(height: 6),

                // View Details Link Button
                SizedBox(
                  width: double.infinity,
                  child: OutlinedButton(
                    onPressed: () {
                      Navigator.of(context).pushNamed(
                        AppRoutes.campaignDetails,
                        arguments: {'id': campaign.id, 'slug': campaign.slug},
                      );
                    },
                    style: OutlinedButton.styleFrom(
                      padding: const EdgeInsets.symmetric(vertical: 3, horizontal: 2),
                      minimumSize: Size(0, isCompact ? 25 : 28),
                      side: BorderSide(
                        color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.5),
                        width: 1,
                      ),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(7),
                      ),
                    ),
                    child: Text(
                      context.tr('compare.view_campaign'),
                      style: TextStyle(
                        fontFamily: 'Cairo',
                        fontSize: isCompact ? 9 : 10,
                        fontWeight: FontWeight.bold,
                        color: isDark ? AppColors.gold : AppColors.deepEmerald,
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildFallbackThumbnail(bool isDark) {
    return Container(
      color: isDark ? AppColors.darkSurfaceSecondary : AppColors.warmCream,
      child: Center(
        child: Icon(
          Icons.mosque_rounded,
          size: 26,
          color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.35),
        ),
      ),
    );
  }
}
