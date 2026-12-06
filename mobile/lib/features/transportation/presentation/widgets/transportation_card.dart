import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/utils/trust_evaluator.dart';
import '../../data/models/campaign_transportation_model.dart';

/// Premium reusable transportation route card presenting verified route details and campaign attribution
/// Redesigned to be significantly cleaner, more compact, and aligned with Hajjk visual identity:
/// - Top row: Mode chip, Route type badge, and Trust badge
/// - Directional route visualization: Origin → Destination
/// - Compact secondary information: Carrier/Provider, associated Campaign, Vehicle type
/// - Included status badge
/// - Compact "عرض تفاصيل الحملة" details CTA
class TransportationCard extends StatelessWidget {
  final CampaignTransportationModel item;

  const TransportationCard({
    super.key,
    required this.item,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final langCode = Localizations.localeOf(context).languageCode;
    final isRtl = Directionality.of(context) == TextDirection.rtl;

    final campaignName = item.localizedCampaignName(langCode);
    final companyName = item.localizedCompanyName(langCode);
    final modeName = item.localizedModeName(langCode);
    final routeType = item.localizedRouteType(context);
    final trustStatus = TrustEvaluator.parseStatus(item.verificationSummary);

    return Container(
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
          width: 0.8,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.2 : 0.04),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      clipBehavior: Clip.antiAlias,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        mainAxisSize: MainAxisSize.min,
        children: [
          // 1. Top Badges Header Row
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
            decoration: BoxDecoration(
              color: isDark ? AppColors.darkSurfaceSecondary : AppColors.lightSurfaceSecondary,
              border: Border(
                bottom: BorderSide(
                  color: isDark ? AppColors.darkBorderSubtle : AppColors.lightBorderSubtle,
                  width: 0.8,
                ),
              ),
            ),
            child: Wrap(
              spacing: 6,
              runSpacing: 4,
              alignment: WrapAlignment.spaceBetween,
              crossAxisAlignment: WrapCrossAlignment.center,
              children: [
                // Mode Chip
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(
                      color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.3),
                      width: 0.8,
                    ),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(
                        _getModeIcon(item.modeCode),
                        size: 12,
                        color: isDark ? AppColors.gold : AppColors.deepEmerald,
                      ),
                      const SizedBox(width: 4),
                      Text(
                        modeName.isNotEmpty ? modeName : context.tr('common.not_available'),
                        style: TextStyle(
                          fontFamily: 'Cairo',
                          fontSize: 10.5,
                          fontWeight: FontWeight.w700,
                          color: isDark ? AppColors.gold : AppColors.deepEmerald,
                        ),
                      ),
                    ],
                  ),
                ),

                // Route Type Badge
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(
                      color: isDark ? AppColors.darkBorderSubtle : AppColors.lightBorderSubtle,
                      width: 0.8,
                    ),
                  ),
                  child: Text(
                    routeType,
                    style: TextStyle(
                      fontFamily: 'Cairo',
                      fontSize: 10.5,
                      fontWeight: FontWeight.w600,
                      color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                    ),
                  ),
                ),

                // Trust Status Badge
                _buildTrustBadge(context, trustStatus),
              ],
            ),
          ),

          // 2. Card Content Body
          Padding(
            padding: const EdgeInsets.all(12.0),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                // Directional Route Visualization (Origin → Destination)
                _buildRouteVisualization(context, isDark, isRtl),
                const SizedBox(height: 10),

                // Campaign Attribution
                Row(
                  crossAxisAlignment: CrossAxisAlignment.center,
                  children: [
                    Icon(
                      Icons.campaign_outlined,
                      size: 15,
                      color: isDark ? AppColors.gold : AppColors.deepEmerald,
                    ),
                    const SizedBox(width: 6),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Text(
                            campaignName.isNotEmpty ? campaignName : context.tr('common.not_available'),
                            style: TextStyle(
                              fontFamily: 'Cairo',
                              fontSize: 12,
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
                                fontSize: 10.5,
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
                const SizedBox(height: 8),

                // Metadata Chips: Carrier, Vehicle, Schedule, Notes, Inclusions
                Wrap(
                  spacing: 6.0,
                  runSpacing: 5.0,
                  children: [
                    // Carrier / Provider
                    if (item.providerName != null && item.providerName!.trim().isNotEmpty)
                      _buildPill(
                        icon: Icons.business_rounded,
                        label: item.providerName!.trim(),
                        isDark: isDark,
                      ),

                    // Vehicle Type
                    if (item.vehicleType != null && item.vehicleType!.trim().isNotEmpty)
                      _buildPill(
                        icon: Icons.directions_car_rounded,
                        label: item.vehicleType!.trim(),
                        isDark: isDark,
                      ),

                    // Schedule
                    if (item.scheduleText != null && item.scheduleText!.trim().isNotEmpty)
                      _buildPill(
                        icon: Icons.access_time_rounded,
                        label: item.scheduleText!.trim(),
                        isDark: isDark,
                      ),

                    // Departure
                    if (item.departureTime != null && item.departureTime!.isNotEmpty)
                      _buildPill(
                        icon: Icons.schedule_rounded,
                        label: '${context.tr('transportation.card_departure')}: ${item.departureTime}',
                        isDark: isDark,
                      ),

                    // Included in Price
                    if (item.includedInPrice)
                      _buildStatusPill(
                        icon: Icons.check_circle_outline_rounded,
                        label: context.tr('transportation.card_included'),
                        color: AppColors.statusVerified,
                      )
                    else if (item.extraCost != null && item.extraCost! > 0)
                      _buildStatusPill(
                        icon: Icons.payments_outlined,
                        label: context.tr('transportation.card_extra_cost', {
                          'cost': item.extraCost! % 1 == 0
                              ? item.extraCost!.toInt().toString()
                              : item.extraCost!.toStringAsFixed(2),
                        }),
                        color: AppColors.gold,
                      ),

                    // Route Notes
                    if (item.routeNotes != null && item.routeNotes!.trim().isNotEmpty)
                      _buildPill(
                        icon: Icons.info_outline_rounded,
                        label: item.routeNotes!.trim(),
                        isDark: isDark,
                      ),
                  ],
                ),
                const SizedBox(height: 10),

                // Details CTA Button: "عرض تفاصيل الحملة"
                SizedBox(
                  width: double.infinity,
                  height: 36,
                  child: ElevatedButton(
                    onPressed: () {
                      Navigator.of(context).pushNamed(
                        AppRoutes.campaignDetails,
                        arguments: {
                          'id': item.campaignId,
                          'slug': item.campaignSlug,
                        },
                      );
                    },
                    style: ElevatedButton.styleFrom(
                      backgroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                      foregroundColor: isDark ? AppColors.darkSurface : Colors.white,
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(8),
                      ),
                      padding: const EdgeInsets.symmetric(horizontal: 12),
                      elevation: 0,
                    ),
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Flexible(
                          child: Text(
                            context.tr('transportation.card_view_campaign'),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(
                              fontFamily: 'Cairo',
                              fontWeight: FontWeight.w700,
                              fontSize: 12,
                            ),
                          ),
                        ),
                        const SizedBox(width: 4),
                        Icon(
                          isRtl ? Icons.arrow_back_rounded : Icons.arrow_forward_rounded,
                          size: 14,
                        ),
                      ],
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

  /// Clean directional route row adapting properly to RTL/LTR
  Widget _buildRouteVisualization(BuildContext context, bool isDark, bool isRtl) {
    final originText = item.origin ?? context.tr('common.not_available');
    final destinationText = item.destination ?? context.tr('common.not_available');

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
      decoration: BoxDecoration(
        color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.08),
        borderRadius: BorderRadius.circular(10),
        border: Border.all(
          color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.2),
          width: 0.8,
        ),
      ),
      child: Row(
        children: [
          // Origin
          Expanded(
            child: Row(
              children: [
                Icon(
                  Icons.trip_origin_rounded,
                  size: 13,
                  color: isDark ? AppColors.gold : AppColors.deepEmerald,
                ),
                const SizedBox(width: 5),
                Expanded(
                  child: Text(
                    originText,
                    style: TextStyle(
                      fontFamily: 'Cairo',
                      fontSize: 12.5,
                      fontWeight: FontWeight.w700,
                      color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              ],
            ),
          ),

          // Directional Arrow
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 6.0),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Container(
                  height: 1.5,
                  width: 14,
                  color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.4),
                ),
                Icon(
                  isRtl ? Icons.arrow_left_rounded : Icons.arrow_right_rounded,
                  size: 18,
                  color: isDark ? AppColors.gold : AppColors.deepEmerald,
                ),
              ],
            ),
          ),

          // Destination
          Expanded(
            child: Row(
              children: [
                Icon(
                  Icons.location_on_rounded,
                  size: 14,
                  color: isDark ? AppColors.gold : AppColors.deepEmerald,
                ),
                const SizedBox(width: 5),
                Expanded(
                  child: Text(
                    destinationText,
                    style: TextStyle(
                      fontFamily: 'Cairo',
                      fontSize: 12.5,
                      fontWeight: FontWeight.w700,
                      color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildTrustBadge(BuildContext context, TrustStatus status) {
    final color = TrustEvaluator.getStatusColor(status);
    final key = TrustEvaluator.getTranslationKey(status);

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2.5),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(6),
        border: Border.all(color: color.withValues(alpha: 0.35), width: 0.8),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(
            status == TrustStatus.verified
                ? Icons.verified_rounded
                : Icons.hourglass_top_rounded,
            size: 10,
            color: color,
          ),
          const SizedBox(width: 3.5),
          Text(
            context.tr(key),
            style: TextStyle(
              fontFamily: 'Cairo',
              fontSize: 9.5,
              fontWeight: FontWeight.w700,
              color: color,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildPill({
    required IconData icon,
    required String label,
    required bool isDark,
  }) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 3),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurfaceSecondary : AppColors.lightSurfaceSecondary,
        borderRadius: BorderRadius.circular(6),
        border: Border.all(
          color: isDark ? AppColors.darkBorderSubtle : AppColors.lightBorderSubtle,
          width: 0.8,
        ),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(
            icon,
            size: 11,
            color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
          ),
          const SizedBox(width: 4),
          ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 160),
            child: Text(
              label,
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 10,
                color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
              ),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildStatusPill({
    required IconData icon,
    required String label,
    required Color color,
  }) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 3),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(6),
        border: Border.all(color: color.withValues(alpha: 0.3), width: 0.8),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 11, color: color),
          const SizedBox(width: 4),
          ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 160),
            child: Text(
              label,
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 10,
                fontWeight: FontWeight.w700,
                color: color,
              ),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
          ),
        ],
      ),
    );
  }

  IconData _getModeIcon(String? modeCode) {
    switch (modeCode?.toLowerCase()) {
      case 'bus':
        return Icons.directions_bus_rounded;
      case 'shuttle_bus':
        return Icons.airport_shuttle_rounded;
      case 'train':
        return Icons.train_rounded;
      case 'coach':
        return Icons.directions_bus_filled_rounded;
      default:
        return Icons.commute_rounded;
    }
  }
}
