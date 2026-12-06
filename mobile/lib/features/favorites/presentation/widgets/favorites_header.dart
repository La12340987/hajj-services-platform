import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/theme/app_colors.dart';

/// Top header for Favorites screen with dynamic season badge and saved campaign counter
class FavoritesHeader extends StatelessWidget {
  final String seasonBadge;
  final int count;
  final bool isAuthenticated;

  const FavoritesHeader({
    super.key,
    required this.seasonBadge,
    required this.count,
    required this.isAuthenticated,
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
          // Top Title Row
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
                  context.tr('favorites.title'),
                  style: theme.textTheme.headlineSmall?.copyWith(
                    fontWeight: FontWeight.w800,
                    color: isDark ? AppColors.darkTextPrimary : AppColors.deepEmerald,
                    letterSpacing: -0.3,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
              if (seasonBadge.isNotEmpty) ...[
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
                    seasonBadge,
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

          // Subtitle & Count Row
          Row(
            children: [
              Expanded(
                child: Text(
                  context.tr('favorites.subtitle'),
                  style: theme.textTheme.bodySmall?.copyWith(
                    color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                    height: 1.35,
                  ),
                ),
              ),
              if (isAuthenticated && count > 0) ...[
                const SizedBox(width: 8),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                  decoration: BoxDecoration(
                    color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(
                      color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.25),
                      width: 1,
                    ),
                  ),
                  child: Text(
                    count == 1
                        ? context.tr('favorites.count_singular')
                        : context.tr('favorites.count', {'count': count.toString()}),
                    style: theme.textTheme.labelSmall?.copyWith(
                      fontWeight: FontWeight.w700,
                      color: isDark ? AppColors.gold : AppColors.deepEmerald,
                    ),
                  ),
                ),
              ],
            ],
          ),
        ],
      ),
    );
  }
}

