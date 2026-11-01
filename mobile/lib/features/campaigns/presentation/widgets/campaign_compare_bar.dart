import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';

/// Floating CTA Bar displayed when 2 or 3 campaigns are selected for comparison
class CampaignCompareBar extends StatelessWidget {
  final Set<int> selectedIds;
  final VoidCallback onClear;

  const CampaignCompareBar({
    super.key,
    required this.selectedIds,
    required this.onClear,
  });

  @override
  Widget build(BuildContext context) {
    if (selectedIds.length < 2) return const SizedBox.shrink();

    final isDark = Theme.of(context).brightness == Brightness.dark;

    return Container(
      margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.deepEmerald,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: isDark ? AppColors.gold : AppColors.gold.withValues(alpha: 0.6),
          width: 1.5,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.4 : 0.25),
            blurRadius: 16,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Row(
        children: [
          // 1. Icon & Count
          Container(
            padding: const EdgeInsets.all(8),
            decoration: BoxDecoration(
              color: isDark ? AppColors.gold.withValues(alpha: 0.2) : Colors.white.withValues(alpha: 0.15),
              shape: BoxShape.circle,
            ),
            child: Icon(
              Icons.balance_rounded,
              color: isDark ? AppColors.gold : Colors.white,
              size: 20,
            ),
          ),
          const SizedBox(width: 12),

          // 2. Information text
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  context.tr('catalog.compare_tray_title'),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 12.5,
                    fontWeight: FontWeight.w700,
                    color: isDark ? AppColors.darkTextPrimary : Colors.white,
                  ),
                ),
                Text(
                  context.tr('catalog.results_count').replaceAll(':count', selectedIds.length.toString()),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 10.5,
                    fontWeight: FontWeight.w600,
                    color: isDark ? AppColors.gold : AppColors.gold,
                  ),
                ),
              ],
            ),
          ),

          // 3. Clear button
          IconButton(
            onPressed: onClear,
            icon: const Icon(Icons.close_rounded, size: 18),
            color: isDark ? AppColors.darkTextMuted : Colors.white70,
            tooltip: context.tr('catalog.clear_filters'),
          ),

          // 4. Compare CTA Button
          ElevatedButton(
            onPressed: () {
              Navigator.of(context).pushNamed(
                AppRoutes.compare,
                arguments: {'ids': selectedIds.toList()},
              );
            },
            style: ElevatedButton.styleFrom(
              backgroundColor: isDark ? AppColors.gold : AppColors.gold,
              foregroundColor: AppColors.darkEmerald,
              minimumSize: const Size(0, 36),
              elevation: 0,
              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
            ),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  context.tr('catalog.compare_now'),
                  style: const TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 12,
                    fontWeight: FontWeight.w800,
                  ),
                ),
                const SizedBox(width: 4),
                const Icon(Icons.arrow_forward_rounded, size: 14),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
