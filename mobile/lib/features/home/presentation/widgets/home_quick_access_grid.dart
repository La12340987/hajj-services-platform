import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';

/// 5-Item Compact Quick Access Cards
/// Direct shortcuts: Campaigns (primary), Comparison, Accommodation, Transportation, Guide
class HomeQuickAccessGrid extends StatelessWidget {
  const HomeQuickAccessGrid({super.key});

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;

    final items = [
      _QuickAccessItem(
        titleAr: 'الحملات',
        titleEn: 'Campaigns',
        icon: Icons.campaign_rounded,
        route: AppRoutes.campaigns,
        isPrimary: true,
      ),
      _QuickAccessItem(
        titleAr: 'المقارنة',
        titleEn: 'Compare',
        icon: Icons.balance_rounded,
        route: AppRoutes.compare,
      ),
      _QuickAccessItem(
        titleAr: 'السكن',
        titleEn: 'Hotels',
        icon: Icons.hotel_rounded,
        route: AppRoutes.accommodation,
      ),
      _QuickAccessItem(
        titleAr: 'النقل',
        titleEn: 'Transit',
        icon: Icons.directions_bus_rounded,
        route: AppRoutes.transportation,
      ),
      _QuickAccessItem(
        titleAr: 'دليل الحج',
        titleEn: 'Guide',
        icon: Icons.menu_book_rounded,
        route: AppRoutes.guide,
      ),
    ];

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 14.0, vertical: 8.0),
      child: LayoutBuilder(
        builder: (context, constraints) {
          final isNarrow = constraints.maxWidth < 340;

          return Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: items.map((item) {
              return Expanded(
                child: Padding(
                  padding: EdgeInsets.symmetric(horizontal: isNarrow ? 2.0 : 3.0),
                  child: _buildItemCard(context, item, isDark, isNarrow),
                ),
              );
            }).toList(),
          );
        },
      ),
    );
  }

  Widget _buildItemCard(
    BuildContext context,
    _QuickAccessItem item,
    bool isDark,
    bool isNarrow,
  ) {
    final label = context.isRtl ? item.titleAr : item.titleEn;
    final isPrimary = item.isPrimary;

    return Material(
      color: Colors.transparent,
      child: InkWell(
        onTap: () => Navigator.of(context).pushNamed(item.route),
        borderRadius: BorderRadius.circular(14),
        child: Container(
          padding: EdgeInsets.symmetric(
            vertical: isNarrow ? 8.0 : 10.0,
            horizontal: 2.0,
          ),
          decoration: BoxDecoration(
            color: isPrimary
                ? (isDark ? AppColors.deepEmerald : AppColors.deepEmerald)
                : (isDark ? AppColors.darkSurface : AppColors.lightSurface),
            borderRadius: BorderRadius.circular(14),
            border: Border.all(
              color: isPrimary
                  ? AppColors.gold.withValues(alpha: 0.6)
                  : (isDark ? AppColors.darkBorder : AppColors.lightBorder),
              width: isPrimary ? 1.4 : 1.0,
            ),
            boxShadow: [
              BoxShadow(
                color: isPrimary
                    ? AppColors.deepEmerald.withValues(alpha: isDark ? 0.4 : 0.2)
                    : Colors.black.withValues(alpha: isDark ? 0.25 : 0.03),
                blurRadius: 6,
                offset: const Offset(0, 2),
              ),
            ],
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Container(
                width: isNarrow ? 32 : 36,
                height: isNarrow ? 32 : 36,
                decoration: BoxDecoration(
                  color: isPrimary
                      ? Colors.white.withValues(alpha: 0.15)
                      : (isDark
                          ? AppColors.darkSurfaceSecondary
                          : AppColors.warmCream.withValues(alpha: 0.7)),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Icon(
                  item.icon,
                  size: isNarrow ? 18 : 20,
                  color: isPrimary
                      ? AppColors.gold
                      : (isDark ? AppColors.gold : AppColors.deepEmerald),
                ),
              ),
              const SizedBox(height: 6),
              Text(
                label,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                textAlign: TextAlign.center,
                style: TextStyle(
                  fontFamily: 'Cairo',
                  fontSize: isNarrow ? 10 : 11,
                  fontWeight: isPrimary ? FontWeight.w800 : FontWeight.w700,
                  color: isPrimary
                      ? Colors.white
                      : (isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _QuickAccessItem {
  final String titleAr;
  final String titleEn;
  final IconData icon;
  final String route;
  final bool isPrimary;

  const _QuickAccessItem({
    required this.titleAr,
    required this.titleEn,
    required this.icon,
    required this.route,
    this.isPrimary = false,
  });
}
