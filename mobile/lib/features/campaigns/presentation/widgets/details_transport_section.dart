import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/theme/app_colors.dart';
import '../../data/models/campaign_details_model.dart';

/// Transportation & Routes Section
class DetailsTransportSection extends StatelessWidget {
  final List<CampaignTransportationItem> transportation;

  const DetailsTransportSection({
    super.key,
    required this.transportation,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;

    return Container(
      margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
          width: 1,
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Section Title
          Row(
            children: [
              Icon(Icons.directions_bus_rounded, size: 18, color: isDark ? AppColors.gold : AppColors.deepEmerald),
              const SizedBox(width: 8),
              Flexible(
                child: Text(
                  '${context.tr('details.transport_tab')} (${transportation.length})',
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 14,
                    fontWeight: FontWeight.w800,
                    color: isDark ? AppColors.gold : AppColors.deepEmerald,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),

          // Items or Empty State
          if (transportation.isEmpty)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 16),
              child: Center(
                child: Text(
                  context.tr('details.no_transport_data'),
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 12.5,
                    color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                  ),
                ),
              ),
            )
          else
            ...transportation.map((t) => _buildTransportCard(context, t, isDark)),
        ],
      ),
    );
  }

  Widget _buildTransportCard(BuildContext context, CampaignTransportationItem t, bool isDark) {
    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurfaceSecondary : AppColors.warmCream,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
          width: 0.8,
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              // Mode Badge
              Flexible(
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: AppColors.gold,
                    borderRadius: BorderRadius.circular(6),
                  ),
                  child: Text(
                    t.modeName.isNotEmpty ? t.modeName : t.modeCode,
                    overflow: TextOverflow.ellipsis,
                    maxLines: 1,
                    style: const TextStyle(
                      fontFamily: 'Cairo',
                      fontSize: 10.5,
                      fontWeight: FontWeight.w800,
                      color: AppColors.darkEmerald,
                    ),
                  ),
                ),
              ),
              const SizedBox(width: 8),
              // Included in price status
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                decoration: BoxDecoration(
                  color: t.includedInPrice
                      ? AppColors.success.withValues(alpha: 0.15)
                      : Colors.grey.withValues(alpha: 0.15),
                  borderRadius: BorderRadius.circular(4),
                ),
                child: Text(
                  t.includedInPrice
                      ? context.tr('details.included_in_price')
                      : context.tr('details.not_included_in_price'),
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 10,
                    fontWeight: FontWeight.w700,
                    color: t.includedInPrice ? AppColors.success : Colors.grey,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),

          // Route: Origin ➔ Destination
          Row(
            children: [
              Expanded(
                child: Text(
                  '${t.origin} ➔ ${t.destination}',
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 14,
                    fontWeight: FontWeight.w800,
                    color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),

          // Route details
          _buildSpecRow(context, 'details.route_type', t.routeType, isDark),
          _buildSpecRow(context, 'details.carrier', t.provider, isDark),
          _buildSpecRow(context, 'details.vehicle_type', t.vehicleType, isDark),
          _buildSpecRow(context, 'details.schedule', t.schedule, isDark),
        ],
      ),
    );
  }

  Widget _buildSpecRow(BuildContext context, String labelKey, String? value, bool isDark) {
    if (value == null || value.trim().isEmpty) return const SizedBox.shrink();

    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 2.0),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            '${context.tr(labelKey)}: ',
            style: TextStyle(
              fontFamily: 'Cairo',
              fontSize: 11.5,
              fontWeight: FontWeight.w700,
              color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
            ),
          ),
          Expanded(
            child: Text(
              value,
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 11.5,
                fontWeight: FontWeight.w600,
                color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
