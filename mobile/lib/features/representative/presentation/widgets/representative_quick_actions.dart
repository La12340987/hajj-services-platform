import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';

/// Representative Quick Actions Widget
/// Actions:
/// 1. إنشاء حملة جديدة (Primary emphasis)
/// 2. بيانات المنشأة
/// 3. السكن والإقامة
/// 4. النقل والتفويج
/// 5. الوجبات والإعاشة
/// 6. المستندات
class RepresentativeQuickActions extends StatelessWidget {
  const RepresentativeQuickActions({super.key});

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final isRtl = context.isRtl;

    final primaryFg = isDark ? AppColors.darkEmerald : Colors.white;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        // Section Header
        Row(
          children: [
            Icon(
              Icons.flash_on_rounded,
              size: 20,
              color: isDark ? AppColors.gold : AppColors.deepEmerald,
            ),
            const SizedBox(width: 8),
            Text(
              isRtl ? 'الإجراءات السريعة' : 'Quick Actions',
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 16,
                fontWeight: FontWeight.bold,
                color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
              ),
            ),
          ],
        ),
        const SizedBox(height: 12),

        // 1. Primary Hero Action: Create New Campaign
        InkWell(
          key: const Key('rep_action_create_campaign'),
          onTap: () {
            Navigator.of(context).pushNamed(AppRoutes.representativeCreateCampaign);
          },
          borderRadius: BorderRadius.circular(16),
          child: Container(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
            decoration: BoxDecoration(
              gradient: LinearGradient(
                colors: isDark
                    ? [AppColors.gold, AppColors.gold.withValues(alpha: 0.85)]
                    : [AppColors.deepEmerald, AppColors.darkEmerald],
                begin: AlignmentDirectional.topStart,
                end: AlignmentDirectional.bottomEnd,
              ),
              borderRadius: BorderRadius.circular(16),
              boxShadow: [
                BoxShadow(
                  color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.3),
                  blurRadius: 12,
                  offset: const Offset(0, 4),
                ),
              ],
            ),
            child: Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: Colors.white.withValues(alpha: isDark ? 0.25 : 0.15),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Icon(
                    Icons.add_circle_outline_rounded,
                    size: 24,
                    color: primaryFg,
                  ),
                ),
                const SizedBox(width: 14),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        isRtl ? 'إنشاء حملة جديدة' : 'Create New Campaign',
                        style: TextStyle(
                          fontFamily: 'Cairo',
                          fontSize: 15,
                          fontWeight: FontWeight.w800,
                          color: primaryFg,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        isRtl
                            ? 'إدخال بيانات السكن والنقل والإعاشة والخدمات والتقديم للاعتماد'
                            : 'Enter accommodation, transport, meals, and submit for review',
                        style: TextStyle(
                          fontFamily: 'Cairo',
                          fontSize: 11,
                          color: primaryFg.withValues(alpha: 0.85),
                        ),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ],
                  ),
                ),
                Icon(
                  isRtl ? Icons.arrow_back_ios_new_rounded : Icons.arrow_forward_ios_rounded,
                  size: 16,
                  color: primaryFg.withValues(alpha: 0.9),
                ),
              ],
            ),
          ),
        ),

        const SizedBox(height: 12),

        // 2. Secondary 5 Quick Actions in Grid
        Wrap(
          spacing: 10,
          runSpacing: 10,
          children: [
            _buildActionChip(
              context: context,
              icon: Icons.business_rounded,
              title: isRtl ? 'بيانات المنشأة' : 'Company Data',
              isDark: isDark,
              onTap: () => Navigator.of(context).pushNamed(AppRoutes.representativeCompany),
            ),
            _buildActionChip(
              context: context,
              icon: Icons.hotel_rounded,
              title: isRtl ? 'السكن والإقامة' : 'Accommodation',
              isDark: isDark,
              onTap: () => Navigator.of(context).pushNamed(
                AppRoutes.representativeCreateCampaign,
                arguments: {'initialStep': 1},
              ),
            ),
            _buildActionChip(
              context: context,
              icon: Icons.directions_bus_rounded,
              title: isRtl ? 'النقل والتفويج' : 'Transportation',
              isDark: isDark,
              onTap: () => Navigator.of(context).pushNamed(
                AppRoutes.representativeCreateCampaign,
                arguments: {'initialStep': 2},
              ),
            ),
            _buildActionChip(
              context: context,
              icon: Icons.restaurant_rounded,
              title: isRtl ? 'الوجبات والإعاشة' : 'Meals',
              isDark: isDark,
              onTap: () => Navigator.of(context).pushNamed(
                AppRoutes.representativeCreateCampaign,
                arguments: {'initialStep': 3},
              ),
            ),
            _buildActionChip(
              context: context,
              icon: Icons.folder_shared_rounded,
              title: isRtl ? 'المستندات' : 'Documents',
              isDark: isDark,
              onTap: () => Navigator.of(context).pushNamed(AppRoutes.representativeCampaigns),
            ),
          ],
        ),
      ],
    );
  }

  Widget _buildActionChip({
    required BuildContext context,
    required IconData icon,
    required String title,
    required bool isDark,
    required VoidCallback onTap,
  }) {
    final double width = (MediaQuery.of(context).size.width - 56) / 2;

    return SizedBox(
      width: width.clamp(140.0, 360.0),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(12),
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
          decoration: BoxDecoration(
            color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
            borderRadius: BorderRadius.circular(12),
            border: Border.all(
              color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
              width: 1,
            ),
          ),
          child: Row(
            children: [
              Container(
                padding: const EdgeInsets.all(6),
                decoration: BoxDecoration(
                  color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Icon(
                  icon,
                  size: 17,
                  color: isDark ? AppColors.gold : AppColors.deepEmerald,
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  title,
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 12,
                    fontWeight: FontWeight.w600,
                    color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
