import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';

/// Truthful empty state displayed when an authenticated user has no saved favorites yet
/// Compact design with no hero banner
class FavoritesEmptyState extends StatelessWidget {
  const FavoritesEmptyState({super.key});

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final isRtl = context.isRtl;

    final titleKey = context.tr('favorites.empty_title');
    final descKey = context.tr('favorites.empty_desc');
    final exploreKey = context.tr('favorites.explore_campaigns');

    final title = (titleKey.isNotEmpty && titleKey != 'favorites.empty_title')
        ? titleKey
        : (isRtl ? 'لا توجد حملات مفضلة بعد' : 'No Saved Campaigns Yet');

    final subtitle = (descKey.isNotEmpty && descKey != 'favorites.empty_desc')
        ? descKey
        : (isRtl
            ? 'احفظ الحملات التي تهمك للعودة إليها بسهولة.'
            : 'Save campaigns you are interested in to find them easily.');

    final buttonText = (exploreKey.isNotEmpty && exploreKey != 'favorites.explore_campaigns')
        ? exploreKey
        : (isRtl ? 'استكشف الحملات' : 'Explore Campaigns');

    return Center(
      child: SingleChildScrollView(
        padding: const EdgeInsets.symmetric(horizontal: 28, vertical: 36),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          crossAxisAlignment: CrossAxisAlignment.center,
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: 76,
              height: 76,
              decoration: BoxDecoration(
                color: isDark ? AppColors.darkSurfaceSecondary : AppColors.warmCream,
                shape: BoxShape.circle,
                border: Border.all(
                  color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.25),
                  width: 1.5,
                ),
              ),
              child: Icon(
                Icons.favorite_border_rounded,
                size: 36,
                color: isDark ? AppColors.gold : AppColors.deepEmerald,
              ),
            ),
            const SizedBox(height: 20),

            Text(
              title,
              style: theme.textTheme.titleMedium?.copyWith(
                fontWeight: FontWeight.bold,
                fontSize: 16,
                color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
              ),
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: 8),

            ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 380),
              child: Text(
                subtitle,
                style: theme.textTheme.bodySmall?.copyWith(
                  color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                  height: 1.45,
                  fontSize: 12.5,
                ),
                textAlign: TextAlign.center,
              ),
            ),
            const SizedBox(height: 24),

            ElevatedButton.icon(
              onPressed: () {
                Navigator.of(context).pushNamed(AppRoutes.campaigns);
              },
              icon: const Icon(Icons.explore_rounded, size: 18),
              label: Text(
                buttonText,
                style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13),
              ),
              style: ElevatedButton.styleFrom(
                backgroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                foregroundColor: isDark ? AppColors.darkEmerald : Colors.white,
                padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 12),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(10),
                ),
                elevation: 1,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
