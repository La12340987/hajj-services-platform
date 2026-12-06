import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';
import '../controllers/compare_provider.dart';

/// Clean responsive toolbar under the intro banner showing selected campaign count,
/// differences toggle, and add-campaign action.
class CompareToolbar extends StatelessWidget {
  final CompareProvider provider;

  const CompareToolbar({
    super.key,
    required this.provider,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final isRtl = context.isRtl;
    final screenWidth = MediaQuery.of(context).size.width;
    final isCompact = screenWidth < 380;

    final selectedCountText = isRtl
        ? 'الحملات المختارة (${provider.selectedCount} / 3)'
        : 'Selected Campaigns (${provider.selectedCount} / 3)';

    return Container(
      margin: EdgeInsets.symmetric(
        horizontal: isCompact ? 8 : 16,
        vertical: 4,
      ),
      padding: EdgeInsets.symmetric(
        horizontal: isCompact ? 8 : 10,
        vertical: 6,
      ),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : Colors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
          width: 1,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.2 : 0.03),
            blurRadius: 4,
            offset: const Offset(0, 1),
          ),
        ],
      ),
      child: Wrap(
        alignment: WrapAlignment.spaceBetween,
        runAlignment: WrapAlignment.center,
        crossAxisAlignment: WrapCrossAlignment.center,
        spacing: 6,
        runSpacing: 6,
        children: [
          // Count indicator badge
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 4),
            decoration: BoxDecoration(
              color: (isDark ? AppColors.gold : AppColors.deepEmerald)
                  .withValues(alpha: 0.1),
              borderRadius: BorderRadius.circular(8),
            ),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Icon(
                  Icons.layers_rounded,
                  size: 13,
                  color: isDark ? AppColors.gold : AppColors.deepEmerald,
                ),
                const SizedBox(width: 4),
                Flexible(
                  child: Text(
                    selectedCountText,
                    style: TextStyle(
                      fontFamily: 'Cairo',
                      fontSize: isCompact ? 10 : 11,
                      fontWeight: FontWeight.bold,
                      color: isDark ? AppColors.gold : AppColors.deepEmerald,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              ],
            ),
          ),

          // Actions Wrap (Differences toggle + Add campaign action)
          Wrap(
            spacing: 6,
            runSpacing: 6,
            crossAxisAlignment: WrapCrossAlignment.center,
            children: [
              // Differences toggle pill
              InkWell(
                onTap: () => provider.toggleHighlightDifferences(),
                borderRadius: BorderRadius.circular(16),
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                  decoration: BoxDecoration(
                    color: provider.highlightDifferences
                        ? (isDark ? AppColors.gold : AppColors.deepEmerald)
                        : (isDark
                            ? AppColors.darkSurfaceSecondary
                            : AppColors.warmCream.withValues(alpha: 0.5)),
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(
                      color: isDark ? AppColors.gold : AppColors.deepEmerald,
                      width: 1,
                    ),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(
                        provider.highlightDifferences
                            ? Icons.tune_rounded
                            : Icons.auto_awesome_rounded,
                        size: 12,
                        color: provider.highlightDifferences
                            ? (isDark ? AppColors.darkEmerald : Colors.white)
                            : (isDark ? AppColors.gold : AppColors.deepEmerald),
                      ),
                      const SizedBox(width: 4),
                      Text(
                        context.tr(provider.highlightDifferences
                            ? 'compare.all_specs'
                            : 'compare.differences_only'),
                        style: TextStyle(
                          fontFamily: 'Cairo',
                          fontSize: isCompact ? 9.5 : 10.5,
                          fontWeight: FontWeight.w700,
                          color: provider.highlightDifferences
                              ? (isDark ? AppColors.darkEmerald : Colors.white)
                              : (isDark ? AppColors.gold : AppColors.deepEmerald),
                        ),
                      ),
                    ],
                  ),
                ),
              ),

              // Add Campaign Action (when < 3)
              if (provider.selectedCount < 3)
                InkWell(
                  onTap: () {
                    Navigator.of(context).pushNamed(AppRoutes.campaigns);
                  },
                  borderRadius: BorderRadius.circular(16),
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                    decoration: BoxDecoration(
                      color: isDark
                          ? AppColors.darkSurfaceSecondary
                          : AppColors.deepEmerald.withValues(alpha: 0.08),
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(
                        color: (isDark ? AppColors.gold : AppColors.deepEmerald)
                            .withValues(alpha: 0.5),
                        width: 1,
                      ),
                    ),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Icon(
                          Icons.add_rounded,
                          size: 13,
                          color: isDark ? AppColors.gold : AppColors.deepEmerald,
                        ),
                        const SizedBox(width: 3),
                        Text(
                          isRtl ? 'إضافة حملة' : 'Add Campaign',
                          style: TextStyle(
                            fontFamily: 'Cairo',
                            fontSize: isCompact ? 9.5 : 10.5,
                            fontWeight: FontWeight.bold,
                            color: isDark ? AppColors.gold : AppColors.deepEmerald,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
            ],
          ),
        ],
      ),
    );
  }
}
