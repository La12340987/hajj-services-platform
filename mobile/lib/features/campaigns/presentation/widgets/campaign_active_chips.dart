import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/theme/app_colors.dart';
import '../controllers/campaign_catalog_provider.dart';

/// Horizontally scrollable row of active filter chips with individual removal and Clear All
class CampaignActiveChips extends StatelessWidget {
  final List<ActiveFilterItem> items;
  final VoidCallback onClearAll;

  const CampaignActiveChips({
    super.key,
    required this.items,
    required this.onClearAll,
  });

  @override
  Widget build(BuildContext context) {
    if (items.isEmpty) return const SizedBox.shrink();

    final isDark = Theme.of(context).brightness == Brightness.dark;

    return Container(
      height: 38,
      margin: const EdgeInsets.only(bottom: 8),
      child: ListView.separated(
        padding: const EdgeInsets.symmetric(horizontal: 16),
        scrollDirection: Axis.horizontal,
        itemCount: items.length + 1, // +1 for Clear All action
        separatorBuilder: (context, index) => const SizedBox(width: 8),
        itemBuilder: (context, index) {
          if (index == 0) {
            // Clear All Chip
            return ActionChip(
              onPressed: onClearAll,
              backgroundColor: isDark
                  ? Colors.redAccent.withValues(alpha: 0.15)
                  : Colors.red.withValues(alpha: 0.08),
              side: BorderSide(
                color: Colors.redAccent.withValues(alpha: 0.4),
                width: 0.8,
              ),
              avatar: const Icon(Icons.close_rounded, size: 14, color: Colors.redAccent),
              label: Text(
                context.tr('catalog.clear_filters'),
                style: const TextStyle(
                  fontFamily: 'Cairo',
                  fontSize: 11,
                  fontWeight: FontWeight.w700,
                  color: Colors.redAccent,
                ),
              ),
              padding: const EdgeInsets.symmetric(horizontal: 6),
              visualDensity: VisualDensity.compact,
            );
          }

          final item = items[index - 1];
          return Chip(
            backgroundColor: isDark ? AppColors.darkSurfaceSecondary : AppColors.warmCream,
            side: BorderSide(
              color: isDark ? AppColors.gold.withValues(alpha: 0.5) : AppColors.deepEmerald.withValues(alpha: 0.3),
              width: 0.8,
            ),
            deleteIcon: Icon(
              Icons.cancel_rounded,
              size: 15,
              color: isDark ? AppColors.gold : AppColors.deepEmerald,
            ),
            onDeleted: item.onRemove,
            label: Text(
              item.label,
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 11,
                fontWeight: FontWeight.w600,
                color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
              ),
            ),
            padding: const EdgeInsets.symmetric(horizontal: 6),
            visualDensity: VisualDensity.compact,
          );
        },
      ),
    );
  }
}
