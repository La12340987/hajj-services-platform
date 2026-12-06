import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/utils/trust_evaluator.dart';
import '../../../../core/widgets/hajjk_network_image.dart';
import '../../../campaigns/data/models/campaign_model.dart';
import '../../../compare/presentation/controllers/compare_provider.dart';

/// Reusable campaign card for Saved Favorites
/// Follows the approved CampaignCatalogCard visual identity adapted for 2-column phone grids:
/// - 1.55 aspect ratio thumbnail with rounded top corners
/// - Overlays: Active heart (with deletion spinner), City badge, and Verification badge
/// - Content body: Campaign Name (max 2 lines), Company & Permit #, Price hierarchy (Emerald/Gold),
///   Compare selection, and compact "عرض التفاصيل" CTA
class FavoriteCampaignCard extends StatelessWidget {
  final CampaignModel campaign;
  final bool isRemoving;
  final VoidCallback onRemove;
  final CompareProvider? compareProvider;

  const FavoriteCampaignCard({
    super.key,
    required this.campaign,
    required this.isRemoving,
    required this.onRemove,
    this.compareProvider,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final langCode = Localizations.localeOf(context).languageCode;

    final priceStatus = campaign.priceTrustStatus;
    final statusColor = TrustEvaluator.getStatusColor(priceStatus);
    final statusKey = TrustEvaluator.getTranslationKey(priceStatus);

    final isComparing = compareProvider?.isComparing(campaign.id) ?? false;
    final imageUrl = campaign.featuredImageUrl;

    return Container(
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: isComparing
              ? (isDark ? AppColors.gold : AppColors.deepEmerald)
              : (isDark ? AppColors.darkBorder : AppColors.lightBorder),
          width: isComparing ? 1.8 : 0.8,
        ),
        boxShadow: [
          BoxShadow(
            color: isComparing
                ? (isDark
                    ? AppColors.gold.withValues(alpha: 0.25)
                    : AppColors.deepEmerald.withValues(alpha: 0.15))
                : Colors.black.withValues(alpha: isDark ? 0.2 : 0.04),
            blurRadius: isComparing ? 10 : 6,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          borderRadius: BorderRadius.circular(14),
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
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisSize: MainAxisSize.min,
            children: [
              // 1. Image Area with Overlays (1.55 Aspect Ratio)
              ClipRRect(
                borderRadius: const BorderRadius.vertical(top: Radius.circular(13)),
                child: AspectRatio(
                  aspectRatio: 1.55,
                  child: Stack(
                    children: [
                      // Media / Thumbnail
                      Positioned.fill(
                        child: Container(
                          color: isDark ? AppColors.darkSurfaceSecondary : AppColors.warmCream,
                          child: HajjkNetworkImage(
                            imageUrl: imageUrl,
                            fit: BoxFit.cover,
                            fallbackWidget: _buildFallbackThumbnail(isDark),
                          ),
                        ),
                      ),

                      // Gradient overlay for contrast
                      Positioned.fill(
                        child: DecoratedBox(
                          decoration: BoxDecoration(
                            gradient: LinearGradient(
                              begin: Alignment.topCenter,
                              end: Alignment.bottomCenter,
                              colors: [
                                Colors.black.withValues(alpha: 0.35),
                                Colors.transparent,
                                Colors.black.withValues(alpha: 0.55),
                              ],
                            ),
                          ),
                        ),
                      ),

                      // Favorite Active Heart Button (Top End)
                      PositionedDirectional(
                        top: 6,
                        end: 6,
                        child: Material(
                          color: Colors.black.withValues(alpha: 0.5),
                          shape: const CircleBorder(),
                          child: InkWell(
                            customBorder: const CircleBorder(),
                            onTap: isRemoving ? null : onRemove,
                            child: Padding(
                              padding: const EdgeInsets.all(5.5),
                              child: isRemoving
                                  ? const SizedBox(
                                      width: 15,
                                      height: 15,
                                      child: CircularProgressIndicator(
                                        strokeWidth: 2,
                                        valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                                      ),
                                    )
                                  : const Icon(
                                      Icons.favorite_rounded,
                                      size: 15,
                                      color: Colors.redAccent,
                                    ),
                            ),
                          ),
                        ),
                      ),

                      // City Badge (Bottom Start)
                      if (campaign.city != null && campaign.city!.isNotEmpty)
                        PositionedDirectional(
                          bottom: 6,
                          start: 6,
                          child: Container(
                            padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2.5),
                            decoration: BoxDecoration(
                              color: AppColors.deepEmerald.withValues(alpha: 0.9),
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
                                  constraints: const BoxConstraints(maxWidth: 70),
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

                      // Verification Status Badge (Bottom End)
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

                    // Company Name and Permit Number
                    Row(
                      children: [
                        Expanded(
                          child: Text(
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
                        ),
                        if (campaign.permitNumber != null) ...[
                          const SizedBox(width: 4),
                          Text(
                            campaign.permitNumber!,
                            style: TextStyle(
                              fontFamily: 'Cairo',
                              fontSize: 8.5,
                              color: isDark
                                  ? AppColors.darkTextSecondary
                                  : AppColors.lightTextSecondary,
                            ),
                          ),
                        ],
                      ],
                    ),
                    const SizedBox(height: 6),

                    // Price & Compare Selection Row
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      crossAxisAlignment: CrossAxisAlignment.center,
                      children: [
                        // Price with strong emerald visual hierarchy
                        Flexible(
                          child: Text(
                            campaign.priceFormatted ??
                                (campaign.price != null
                                    ? '${campaign.price!.toStringAsFixed(0)} ${context.tr('common.sar')}'
                                    : context.tr('common.not_available')),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                              fontFamily: 'Cairo',
                              fontSize: 12,
                              fontWeight: FontWeight.w900,
                              color: isDark ? AppColors.gold : AppColors.deepEmerald,
                            ),
                          ),
                        ),
                        if (compareProvider != null) ...[
                          const SizedBox(width: 4),
                          // Compare Selection Control
                          Flexible(
                            child: InkWell(
                              onTap: () {
                                final res = compareProvider!.toggleCampaign(campaign.id);
                                if (!res && context.mounted) {
                                  ScaffoldMessenger.of(context).showSnackBar(
                                    SnackBar(
                                      content: Text(
                                        context.tr('compare.max_selection_notice'),
                                        style: const TextStyle(fontFamily: 'Cairo', fontSize: 12),
                                      ),
                                      backgroundColor: AppColors.deepEmerald,
                                      behavior: SnackBarBehavior.floating,
                                      duration: const Duration(seconds: 2),
                                    ),
                                  );
                                }
                              },
                              borderRadius: BorderRadius.circular(6),
                              child: Container(
                                padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 2),
                                decoration: BoxDecoration(
                                  color: isComparing
                                      ? (isDark
                                          ? AppColors.gold.withValues(alpha: 0.22)
                                          : AppColors.deepEmerald.withValues(alpha: 0.12))
                                      : (isDark
                                          ? AppColors.darkSurfaceSecondary
                                          : AppColors.warmCream),
                                  borderRadius: BorderRadius.circular(6),
                                  border: Border.all(
                                    color: isComparing
                                        ? (isDark ? AppColors.gold : AppColors.deepEmerald)
                                        : (isDark ? AppColors.darkBorder : AppColors.lightBorder),
                                    width: 0.8,
                                  ),
                                ),
                                child: Row(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    Icon(
                                      isComparing
                                          ? Icons.check_box_rounded
                                          : Icons.check_box_outline_blank_rounded,
                                      size: 11,
                                      color: isComparing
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
                                          fontSize: 8.5,
                                          fontWeight:
                                              isComparing ? FontWeight.w800 : FontWeight.w600,
                                          color: isComparing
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
                              context.tr('services.card_view_campaign'),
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

  Widget _buildFallbackThumbnail(bool isDark) {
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
