import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';

/// Quick Access Domain Cards Grid
/// Direct entry points into Hajjk core directory sections
class HomeQuickAccessGrid extends StatelessWidget {
  const HomeQuickAccessGrid({super.key});

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;

    final items = [
      _QuickItem(
        labelKey: 'nav.campaigns',
        icon: Icons.campaign_rounded,
        route: AppRoutes.campaigns,
        accentColor: AppColors.deepEmerald,
      ),
      _QuickItem(
        labelKey: 'nav.accommodation',
        icon: Icons.hotel_rounded,
        route: AppRoutes.accommodation,
        accentColor: AppColors.gold,
      ),
      _QuickItem(
        labelKey: 'nav.transportation',
        icon: Icons.directions_bus_rounded,
        route: AppRoutes.transportation,
        accentColor: AppColors.deepEmerald,
      ),
      _QuickItem(
        labelKey: 'nav.meals',
        icon: Icons.restaurant_rounded,
        route: AppRoutes.meals,
        accentColor: AppColors.gold,
      ),
      _QuickItem(
        labelKey: 'nav.compare',
        icon: Icons.balance_rounded,
        route: AppRoutes.compare,
        accentColor: AppColors.deepEmerald,
      ),
      _QuickItem(
        labelKey: 'nav.guide',
        icon: Icons.auto_stories_rounded,
        route: AppRoutes.guide,
        accentColor: AppColors.gold,
      ),
    ];

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16.0, vertical: 8.0),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Padding(
            padding: const EdgeInsets.symmetric(vertical: 4.0),
            child: Text(
              context.tr('home.quick_links'),
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 14,
                fontWeight: FontWeight.w700,
                color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
              ),
            ),
          ),
          const SizedBox(height: 8),
          GridView.builder(
            itemCount: items.length,
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
              crossAxisCount: 3,
              childAspectRatio: 1.05,
              crossAxisSpacing: 10,
              mainAxisSpacing: 10,
            ),
            itemBuilder: (context, index) {
              final item = items[index];
              return InkWell(
                onTap: () => Navigator.of(context).pushNamed(item.route),
                borderRadius: BorderRadius.circular(14),
                child: Container(
                  decoration: BoxDecoration(
                    color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(
                      color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                      width: 1,
                    ),
                    boxShadow: [
                      BoxShadow(
                        color: Colors.black.withValues(alpha: isDark ? 0.2 : 0.03),
                        blurRadius: 6,
                        offset: const Offset(0, 2),
                      ),
                    ],
                  ),
                  child: Column(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      Container(
                        padding: const EdgeInsets.all(8),
                        decoration: BoxDecoration(
                          color: item.accentColor.withValues(alpha: isDark ? 0.2 : 0.1),
                          shape: BoxShape.circle,
                        ),
                        child: Icon(
                          item.icon,
                          size: 20,
                          color: isDark
                              ? (item.accentColor == AppColors.gold ? AppColors.gold : AppColors.success)
                              : item.accentColor,
                        ),
                      ),
                      const SizedBox(height: 6),
                      Padding(
                        padding: const EdgeInsets.symmetric(horizontal: 4.0),
                        child: Text(
                          context.tr(item.labelKey),
                          textAlign: TextAlign.center,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                            fontFamily: 'Cairo',
                            fontSize: 11,
                            fontWeight: FontWeight.w700,
                            color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              );
            },
          ),
        ],
      ),
    );
  }
}

class _QuickItem {
  final String labelKey;
  final IconData icon;
  final String route;
  final Color accentColor;

  const _QuickItem({
    required this.labelKey,
    required this.icon,
    required this.route,
    required this.accentColor,
  });
}

