import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';

/// Core Hajj Services Section
/// Exactly 3 compact cards: Accommodation, Transportation, Meals
class HomeCoreServicesSection extends StatelessWidget {
  const HomeCoreServicesSection({super.key});

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;

    final services = [
      _CoreServiceItem(
        titleAr: 'السكن والإقامة',
        titleEn: 'Accommodation & Housing',
        descAr: 'مقار سكن الحجاج بالفنادق ومخيمات المشاعر وتصنيفاتها',
        descEn: 'Hotels and holy site camp locations with ratings',
        icon: Icons.hotel_rounded,
        route: AppRoutes.accommodation,
      ),
      _CoreServiceItem(
        titleAr: 'النقل والمواصلات',
        titleEn: 'Transportation & Transit',
        descAr: 'حافلات وقطارات وخطط التنقل الترددي بين المشاعر',
        descEn: 'Buses, trains and organized transit plans',
        icon: Icons.directions_bus_rounded,
        route: AppRoutes.transportation,
      ),
      _CoreServiceItem(
        titleAr: 'الوجبات والإعاشة',
        titleEn: 'Catering & Meals',
        descAr: 'بوفيهات ووجبات يومية صحية ومعتمدة طوال الموسم',
        descEn: 'Daily certified meals and healthy buffets',
        icon: Icons.restaurant_rounded,
        route: AppRoutes.meals,
      ),
    ];

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16.0, vertical: 8.0),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Section Title: "خدمات الحج الأساسية"
          Text(
            context.isRtl ? 'خدمات الحج الأساسية' : 'Core Hajj Services',
            style: TextStyle(
              fontFamily: 'Cairo',
              fontSize: 16,
              fontWeight: FontWeight.w800,
              color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
            ),
          ),

          const SizedBox(height: 10),

          // 3 Compact Cards
          Column(
            children: services.map((s) {
              return Padding(
                padding: const EdgeInsets.only(bottom: 8.0),
                child: _buildServiceCard(context, s, isDark),
              );
            }).toList(),
          ),
        ],
      ),
    );
  }

  Widget _buildServiceCard(BuildContext context, _CoreServiceItem item, bool isDark) {
    final title = context.isRtl ? item.titleAr : item.titleEn;
    final desc = context.isRtl ? item.descAr : item.descEn;

    return Material(
      color: Colors.transparent,
      child: InkWell(
        onTap: () => Navigator.of(context).pushNamed(item.route),
        borderRadius: BorderRadius.circular(14),
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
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
          child: Row(
            children: [
              // Icon Container
              Container(
                width: 42,
                height: 42,
                decoration: BoxDecoration(
                  color: isDark
                      ? AppColors.gold.withValues(alpha: 0.15)
                      : AppColors.deepEmerald.withValues(alpha: 0.08),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(
                    color: isDark
                        ? AppColors.gold.withValues(alpha: 0.3)
                        : AppColors.deepEmerald.withValues(alpha: 0.2),
                    width: 1,
                  ),
                ),
                child: Icon(
                  item.icon,
                  size: 20,
                  color: isDark ? AppColors.gold : AppColors.deepEmerald,
                ),
              ),

              const SizedBox(width: 12),

              // Title & One Short Description
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(
                      title,
                      style: TextStyle(
                        fontFamily: 'Cairo',
                        fontSize: 13.5,
                        fontWeight: FontWeight.w700,
                        color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      desc,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontFamily: 'Cairo',
                        fontSize: 11,
                        color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                      ),
                    ),
                  ],
                ),
              ),

              const SizedBox(width: 8),

              // Directional Chevron
              Icon(
                context.isRtl ? Icons.chevron_left_rounded : Icons.chevron_right_rounded,
                size: 20,
                color: isDark ? AppColors.gold : AppColors.deepEmerald,
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _CoreServiceItem {
  final String titleAr;
  final String titleEn;
  final String descAr;
  final String descEn;
  final IconData icon;
  final String route;

  const _CoreServiceItem({
    required this.titleAr,
    required this.titleEn,
    required this.descAr,
    required this.descEn,
    required this.icon,
    required this.route,
  });
}

