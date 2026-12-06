import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';
import '../controllers/compare_provider.dart';

/// Top header for Campaign Comparison Screen with canonical season badge,
/// differences highlight toggle, and add-campaign action
class CompareHeader extends StatelessWidget {
  final CompareProvider provider;

  const CompareHeader({
    super.key,
    required this.provider,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final canPop = Navigator.of(context).canPop();

    return Padding(
      padding: const EdgeInsets.only(bottom: 12.0),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Top title and season badge row
          Row(
            children: [
              if (canPop) ...[
                IconButton(
                  onPressed: () => Navigator.of(context).maybePop(),
                  icon: const Icon(Icons.arrow_back_rounded),
                  tooltip: context.tr('common.back'),
                  padding: EdgeInsets.zero,
                  constraints: const BoxConstraints(minWidth: 40, minHeight: 40),
                ),
                const SizedBox(width: 8),
              ],
              Expanded(
                child: Text(
                  context.tr('navigation.compare'),
                  style: theme.textTheme.headlineSmall?.copyWith(
                    fontWeight: FontWeight.w800,
                    color: isDark ? AppColors.darkTextPrimary : AppColors.deepEmerald,
                    letterSpacing: -0.3,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
              if (provider.seasonBadge.isNotEmpty) ...[
                const SizedBox(width: 8),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                  decoration: BoxDecoration(
                    color: isDark ? AppColors.darkSurfaceSecondary : AppColors.warmCream,
                    borderRadius: BorderRadius.circular(20),
                    border: Border.all(
                      color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.35),
                      width: 1,
                    ),
                  ),
                  child: Text(
                    provider.seasonBadge,
                    style: theme.textTheme.labelSmall?.copyWith(
                      fontWeight: FontWeight.bold,
                      color: isDark ? AppColors.gold : AppColors.deepEmerald,
                    ),
                  ),
                ),
              ],
            ],
          ),
          const SizedBox(height: 4),

          // Subtitle
          Text(
            context.tr('compare.subtitle'),
            style: theme.textTheme.bodySmall?.copyWith(
              color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
              height: 1.35,
            ),
          ),

          // Action bar (if ready)
          if (provider.isReady) ...[
            const SizedBox(height: 12),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              crossAxisAlignment: WrapCrossAlignment.center,
              children: [
                // Highlight differences toggle
                InkWell(
                  onTap: () => provider.toggleHighlightDifferences(),
                  borderRadius: BorderRadius.circular(20),
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                    decoration: BoxDecoration(
                      color: provider.highlightDifferences
                          ? (isDark ? AppColors.gold : AppColors.deepEmerald)
                          : (isDark ? AppColors.darkSurfaceSecondary : Colors.transparent),
                      borderRadius: BorderRadius.circular(20),
                      border: Border.all(
                        color: isDark ? AppColors.gold : AppColors.deepEmerald,
                        width: 1.2,
                      ),
                    ),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Icon(
                          provider.highlightDifferences ? Icons.tune_rounded : Icons.auto_awesome_rounded,
                          size: 15,
                          color: provider.highlightDifferences
                              ? (isDark ? AppColors.darkEmerald : Colors.white)
                              : (isDark ? AppColors.gold : AppColors.deepEmerald),
                        ),
                        const SizedBox(width: 6),
                        Text(
                          context.tr(provider.highlightDifferences
                              ? 'compare.all_specs'
                              : 'compare.differences_only'),
                          style: theme.textTheme.labelSmall?.copyWith(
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

                // Add campaign CTA if < 3
                if (provider.selectedCount < 3)
                  InkWell(
                    onTap: () {
                      Navigator.of(context).pushNamed(AppRoutes.campaigns);
                    },
                    borderRadius: BorderRadius.circular(20),
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                      decoration: BoxDecoration(
                        color: isDark ? AppColors.darkSurfaceSecondary : AppColors.lightSurface,
                        borderRadius: BorderRadius.circular(20),
                        border: Border.all(
                          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                          width: 1,
                        ),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Icon(
                            Icons.add_rounded,
                            size: 16,
                            color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                          ),
                          const SizedBox(width: 4),
                          Text(
                            context.tr('compare.add_more'),
                            style: theme.textTheme.labelSmall?.copyWith(
                              fontWeight: FontWeight.w600,
                              color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
              ],
            ),
          ],
        ],
      ),
    );
  }
}
