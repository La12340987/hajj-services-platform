import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';

/// Core Services & Logistics Domains Section
/// Introduces foundational pillars: Accommodation, Transportation, Meals, and Additional Services
class HomeDomainsSection extends StatelessWidget {
  const HomeDomainsSection({super.key});

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;

    final domains = [
      _DomainCardData(
        titleKey: 'home.acc_title',
        descKey: 'home.acc_desc',
        icon: Icons.hotel_rounded,
        route: AppRoutes.accommodation,
        accentColor: AppColors.deepEmerald,
      ),
      _DomainCardData(
        titleKey: 'home.trans_title',
        descKey: 'home.trans_desc',
        icon: Icons.directions_bus_rounded,
        route: AppRoutes.transportation,
        accentColor: AppColors.gold,
      ),
      _DomainCardData(
        titleKey: 'home.meals_title',
        descKey: 'home.meals_desc',
        icon: Icons.restaurant_rounded,
        route: AppRoutes.meals,
        accentColor: AppColors.deepEmerald,
      ),
    ];

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16.0, vertical: 8.0),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Section Title & Subtitle
          Text(
            context.tr('home.domains_title'),
            style: TextStyle(
              fontFamily: 'Cairo',
              fontSize: 16,
              fontWeight: FontWeight.w800,
              color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
            ),
          ),
          const SizedBox(height: 2),
          Text(
            context.tr('home.domains_subtitle'),
            style: TextStyle(
              fontFamily: 'Cairo',
              fontSize: 11,
              fontWeight: FontWeight.w600,
              color: isDark ? AppColors.darkTextMuted : AppColors.lightTextSecondary,
            ),
          ),
          const SizedBox(height: 10),

          // Domain Cards List
          ListView.separated(
            itemCount: domains.length,
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            separatorBuilder: (context, index) => const SizedBox(height: 8),
            itemBuilder: (context, index) {
              final d = domains[index];
              return InkWell(
                onTap: () => Navigator.of(context).pushNamed(d.route),
                borderRadius: BorderRadius.circular(14),
                child: Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(
                      color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                      width: 1,
                    ),
                  ),
                  child: Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.all(10),
                        decoration: BoxDecoration(
                          color: d.accentColor.withValues(alpha: isDark ? 0.2 : 0.1),
                          borderRadius: BorderRadius.circular(12),
                        ),
                        child: Icon(
                          d.icon,
                          size: 22,
                          color: isDark
                              ? (d.accentColor == AppColors.gold ? AppColors.gold : AppColors.success)
                              : d.accentColor,
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              context.tr(d.titleKey),
                              style: TextStyle(
                                fontFamily: 'Cairo',
                                fontSize: 13,
                                fontWeight: FontWeight.w700,
                                color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                              ),
                            ),
                            const SizedBox(height: 2),
                            Text(
                              context.tr(d.descKey),
                              maxLines: 2,
                              overflow: TextOverflow.ellipsis,
                              style: TextStyle(
                                fontFamily: 'Cairo',
                                fontSize: 10,
                                height: 1.4,
                                color: isDark ? AppColors.darkTextMuted : AppColors.lightTextSecondary,
                              ),
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(width: 6),
                      Icon(
                        context.isRtl ? Icons.arrow_back_ios_new_rounded : Icons.arrow_forward_ios_rounded,
                        size: 13,
                        color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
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

class _DomainCardData {
  final String titleKey;
  final String descKey;
  final IconData icon;
  final String route;
  final Color accentColor;

  const _DomainCardData({
    required this.titleKey,
    required this.descKey,
    required this.icon,
    required this.route,
    required this.accentColor,
  });
}
