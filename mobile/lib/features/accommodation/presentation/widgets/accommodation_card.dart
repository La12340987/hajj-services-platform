import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/utils/trust_evaluator.dart';
import '../../data/models/campaign_housing_model.dart';

/// Premium reusable accommodation card presenting verified characteristics and clear campaign attribution
class AccommodationCard extends StatelessWidget {
  final CampaignHousingModel item;

  const AccommodationCard({
    super.key,
    required this.item,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final langCode = Localizations.localeOf(context).languageCode;

    final accommodationName = item.accommodationName ?? context.tr('common.not_available');
    final campaignName = item.localizedCampaignName(langCode);
    final companyName = item.localizedCompanyName(langCode);
    final locationName = item.localizedLocationName(langCode);
    final trustStatus = TrustEvaluator.parseStatus(item.verificationSummary);

    return Container(
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
          width: 1,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.25 : 0.04),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      clipBehavior: Clip.antiAlias,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // 1. Visual Banner / Neutral Placeholder
          _buildVisualPlaceholder(context, isDark, locationName),

          Padding(
            padding: const EdgeInsets.all(16.0),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // 2. Location & Trust Status Header Chips
                Row(
                  children: [
                    if (locationName.isNotEmpty) ...[
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                        decoration: BoxDecoration(
                          color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.12),
                          borderRadius: BorderRadius.circular(12),
                        ),
                        child: Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Icon(
                              Icons.location_on_rounded,
                              size: 13,
                              color: isDark ? AppColors.gold : AppColors.deepEmerald,
                            ),
                            const SizedBox(width: 4),
                            Text(
                              locationName,
                              style: TextStyle(
                                fontFamily: 'Cairo',
                                fontSize: 11.5,
                                fontWeight: FontWeight.w700,
                                color: isDark ? AppColors.gold : AppColors.deepEmerald,
                              ),
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(width: 8),
                    ],
                    const Spacer(),
                    // Trust Status Badge
                    _buildTrustBadge(context, trustStatus),
                  ],
                ),
                const SizedBox(height: 10),

                // 3. Accommodation Title
                Text(
                  accommodationName,
                  style: theme.textTheme.titleMedium?.copyWith(
                    fontWeight: FontWeight.w800,
                    fontSize: 16,
                    height: 1.35,
                    color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                  ),
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                ),
                const SizedBox(height: 6),

                // 4. Campaign & Company Attribution
                Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: isDark ? AppColors.darkSurfaceSecondary : AppColors.lightSurfaceSecondary,
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(
                      color: isDark ? AppColors.darkBorderSubtle : AppColors.lightBorderSubtle,
                      width: 1,
                    ),
                  ),
                  child: Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.all(6),
                        decoration: BoxDecoration(
                          color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.15),
                          shape: BoxShape.circle,
                        ),
                        child: Icon(
                          Icons.campaign_outlined,
                          size: 16,
                          color: isDark ? AppColors.gold : AppColors.deepEmerald,
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              context.tr('accommodation.card_provided_by'),
                              style: TextStyle(
                                fontFamily: 'Cairo',
                                fontSize: 10.5,
                                fontWeight: FontWeight.w600,
                                color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                              ),
                            ),
                            Text(
                              campaignName.isNotEmpty ? campaignName : context.tr('common.not_available'),
                              style: TextStyle(
                                fontFamily: 'Cairo',
                                fontSize: 12.5,
                                fontWeight: FontWeight.w700,
                                color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                              ),
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                            ),
                            if (companyName.isNotEmpty) ...[
                              Text(
                                companyName,
                                style: TextStyle(
                                  fontFamily: 'Cairo',
                                  fontSize: 11,
                                  fontWeight: FontWeight.w500,
                                  color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                                ),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ],
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 12),

                // 5. Characteristics Grid / Pills
                Wrap(
                  spacing: 6.0,
                  runSpacing: 6.0,
                  children: [
                    // Accommodation Type
                    if (item.accommodationType != null && item.accommodationType!.isNotEmpty)
                      _buildPill(
                        context: context,
                        icon: Icons.apartment_rounded,
                        label: _translateAccommodationType(context, item.accommodationType!),
                        isDark: isDark,
                      ),

                    // Room Type
                    if (item.roomType != null && item.roomType!.isNotEmpty)
                      _buildPill(
                        context: context,
                        icon: Icons.meeting_room_outlined,
                        label: item.roomType!,
                        isDark: isDark,
                      ),

                    // Room Capacity
                    if (item.roomCapacity != null && item.roomCapacity! > 0)
                      _buildPill(
                        context: context,
                        icon: Icons.people_outline_rounded,
                        label: context.tr('accommodation.card_capacity_val', {'count': item.roomCapacity.toString()}),
                        isDark: isDark,
                      ),

                    // Distance
                    if (item.distanceFromRelevantSite != null && item.distanceFromRelevantSite!.trim().isNotEmpty)
                      _buildPill(
                        context: context,
                        icon: Icons.directions_walk_rounded,
                        label: item.distanceFromRelevantSite!.trim(),
                        isDark: isDark,
                      ),

                    // Air Conditioning
                    if (item.airConditioning != null && item.airConditioning!.trim().isNotEmpty)
                      _buildPill(
                        context: context,
                        icon: Icons.ac_unit_rounded,
                        label: item.airConditioning!.trim(),
                        isDark: isDark,
                      ),

                    // Accessibility Features
                    if (item.accessibilityFeatures != null && item.accessibilityFeatures!.trim().isNotEmpty)
                      _buildPill(
                        context: context,
                        icon: Icons.accessible_rounded,
                        label: item.accessibilityFeatures!.trim(),
                        isDark: isDark,
                        highlight: true,
                      ),

                    // Bathrooms
                    if (item.bathroomType != null && item.bathroomType!.trim().isNotEmpty)
                      _buildPill(
                        context: context,
                        icon: Icons.bathtub_outlined,
                        label: item.bathroomType!.trim(),
                        isDark: isDark,
                      ),
                  ],
                ),
                const SizedBox(height: 14),

                // 6. Action Button: View Campaign Details
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton.icon(
                    onPressed: () {
                      Navigator.of(context).pushNamed(
                        AppRoutes.campaignDetails,
                        arguments: {
                          'id': item.campaignId,
                          'slug': item.campaignSlug,
                        },
                      );
                    },
                    icon: const Icon(Icons.arrow_forward_rounded, size: 16),
                    label: Text(
                      context.tr('accommodation.card_view_campaign'),
                      style: const TextStyle(
                        fontFamily: 'Cairo',
                        fontWeight: FontWeight.w700,
                        fontSize: 13,
                      ),
                    ),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                      foregroundColor: isDark ? AppColors.darkSurface : Colors.white,
                      padding: const EdgeInsets.symmetric(vertical: 12),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(10),
                      ),
                      elevation: 0,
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

  /// Neutral Hajjk accommodation placeholder banner without misleading stock imagery
  Widget _buildVisualPlaceholder(BuildContext context, bool isDark, String locationName) {
    return Container(
      height: 90,
      decoration: BoxDecoration(
        gradient: LinearGradient(
          colors: isDark
              ? [AppColors.darkSurfaceSecondary, AppColors.darkSurface]
              : [AppColors.deepEmerald, AppColors.darkEmerald],
          begin: AlignmentDirectional.topStart,
          end: AlignmentDirectional.bottomEnd,
        ),
      ),
      child: Stack(
        children: [
          // Background geometric subtle pattern
          PositionedDirectional(
            end: -10,
            bottom: -15,
            child: Icon(
              Icons.hotel_rounded,
              size: 110,
              color: Colors.white.withValues(alpha: isDark ? 0.05 : 0.08),
            ),
          ),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisAlignment: MainAxisAlignment.end,
              children: [
                Row(
                  children: [
                    Icon(
                      Icons.image_not_supported_outlined,
                      size: 14,
                      color: Colors.white.withValues(alpha: 0.7),
                    ),
                    const SizedBox(width: 6),
                    Expanded(
                      child: Text(
                        context.tr('accommodation.no_image_placeholder'),
                        style: TextStyle(
                          fontFamily: 'Cairo',
                          fontSize: 11,
                          color: Colors.white.withValues(alpha: 0.8),
                          fontWeight: FontWeight.w500,
                        ),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildTrustBadge(BuildContext context, TrustStatus status) {
    final statusColor = TrustEvaluator.getStatusColor(status);
    final statusKey = TrustEvaluator.getTranslationKey(status);

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3.5),
      decoration: BoxDecoration(
        color: statusColor.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: statusColor.withValues(alpha: 0.35), width: 1),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(
            status == TrustStatus.verified ? Icons.verified_rounded : Icons.pending_outlined,
            size: 12,
            color: statusColor,
          ),
          const SizedBox(width: 4),
          Text(
            context.tr(statusKey),
            style: TextStyle(
              fontFamily: 'Cairo',
              fontSize: 11,
              fontWeight: FontWeight.w700,
              color: statusColor,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildPill({
    required BuildContext context,
    required IconData icon,
    required String label,
    required bool isDark,
    bool highlight = false,
  }) {
    final bgColor = highlight
        ? (isDark ? AppColors.gold.withValues(alpha: 0.15) : AppColors.deepEmerald.withValues(alpha: 0.1))
        : (isDark ? AppColors.darkSurfaceSecondary : AppColors.lightSurfaceSecondary);

    final textColor = highlight
        ? (isDark ? AppColors.gold : AppColors.deepEmerald)
        : (isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary);

    final borderColor = highlight
        ? (isDark ? AppColors.gold.withValues(alpha: 0.4) : AppColors.deepEmerald.withValues(alpha: 0.3))
        : (isDark ? AppColors.darkBorderSubtle : AppColors.lightBorderSubtle);

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
      decoration: BoxDecoration(
        color: bgColor,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: borderColor, width: 0.8),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 13, color: textColor),
          const SizedBox(width: 4),
          Flexible(
            child: Text(
              label,
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 11.5,
                fontWeight: highlight ? FontWeight.w700 : FontWeight.w600,
                color: textColor,
              ),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
          ),
        ],
      ),
    );
  }

  String _translateAccommodationType(BuildContext context, String type) {
    switch (type.toLowerCase()) {
      case 'hotel':
        return context.tr('accommodation.type_hotel');
      case 'building':
        return context.tr('accommodation.type_building');
      case 'tent_camp':
        return context.tr('accommodation.type_tent_camp');
      case 'hospitality_tower':
        return context.tr('accommodation.type_hospitality_tower');
      case 'other':
      default:
        return context.tr('accommodation.type_other');
    }
  }
}
