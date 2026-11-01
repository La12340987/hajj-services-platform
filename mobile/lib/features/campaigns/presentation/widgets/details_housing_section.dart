import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/theme/app_colors.dart';
import '../../data/models/campaign_details_model.dart';

/// Accommodation / Housing Section
class DetailsHousingSection extends StatelessWidget {
  final List<CampaignHousingItem> housing;

  const DetailsHousingSection({
    super.key,
    required this.housing,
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
              Icon(Icons.apartment_rounded, size: 18, color: isDark ? AppColors.gold : AppColors.deepEmerald),
              const SizedBox(width: 8),
              Flexible(
                child: Text(
                  '${context.tr('details.housing_tab')} (${housing.length})',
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
          if (housing.isEmpty)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 16),
              child: Center(
                child: Text(
                  context.tr('details.no_housing_data'),
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 12.5,
                    color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                  ),
                ),
              ),
            )
          else
            ...housing.map((h) => _buildHousingCard(context, h, isDark)),
        ],
      ),
    );
  }

  Widget _buildHousingCard(BuildContext context, CampaignHousingItem h, bool isDark) {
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
              // Location Badge
              Flexible(
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: AppColors.deepEmerald,
                    borderRadius: BorderRadius.circular(6),
                  ),
                  child: Text(
                    h.locationName.isNotEmpty ? h.locationName : h.locationCode,
                    overflow: TextOverflow.ellipsis,
                    maxLines: 1,
                    style: const TextStyle(
                      fontFamily: 'Cairo',
                      fontSize: 10.5,
                      fontWeight: FontWeight.w700,
                      color: Colors.white,
                    ),
                  ),
                ),
              ),
              if (h.type.isNotEmpty) ...[
                const SizedBox(width: 8),
                Flexible(
                  child: Text(
                    h.type,
                    overflow: TextOverflow.ellipsis,
                    maxLines: 1,
                    style: TextStyle(
                      fontFamily: 'Cairo',
                      fontSize: 11,
                      fontWeight: FontWeight.w600,
                      color: isDark ? AppColors.gold : AppColors.deepEmerald,
                    ),
                  ),
                ),
              ],
            ],
          ),
          const SizedBox(height: 8),

          // Accommodation Name
          Text(
            h.accommodationName,
            style: TextStyle(
              fontFamily: 'Cairo',
              fontSize: 14,
              fontWeight: FontWeight.w800,
              color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
            ),
          ),
          const SizedBox(height: 8),

          // Specs list
          _buildSpecRow(context, 'details.room_type', h.roomType, isDark),
          if (h.roomCapacity != null)
            _buildSpecRow(context, 'details.room_capacity', '${h.roomCapacity} ${context.tr('details.persons')}', isDark),
          _buildSpecRow(context, 'details.bathroom_type', h.bathroomType, isDark),
          _buildSpecRow(context, 'details.air_conditioning', h.airConditioning, isDark),
          _buildSpecRow(context, 'details.distance', h.distance, isDark),

          // Notes
          if (h.notes != null && h.notes!.isNotEmpty) ...[
            const SizedBox(height: 6),
            Text(
              h.notes!,
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 11,
                fontStyle: FontStyle.italic,
                color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
              ),
            ),
          ],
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
