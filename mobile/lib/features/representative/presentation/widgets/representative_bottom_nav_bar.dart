import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';

/// Campaign Representative Bottom Navigation Bar
/// Strictly role-isolated: contains ONLY representative destinations:
/// 0: الرئيسية (Home / Dashboard)
/// 1: حملاتي (My Campaigns)
/// 2: إنشاء حملة (Create Campaign)
/// 3: المراجعة (Reviews / Feedback)
/// 4: الحساب (Account / Profile)
class RepresentativeBottomNavBar extends StatelessWidget {
  final int currentIndex;

  const RepresentativeBottomNavBar({
    super.key,
    required this.currentIndex,
  });

  void _onItemTapped(BuildContext context, int index) {
    if (index == currentIndex) return;

    switch (index) {
      case 0:
        Navigator.of(context).pushReplacementNamed(AppRoutes.representativeDashboard);
        break;
      case 1:
        Navigator.of(context).pushReplacementNamed(AppRoutes.representativeCampaigns);
        break;
      case 2:
        Navigator.of(context).pushReplacementNamed(AppRoutes.representativeCreateCampaign);
        break;
      case 3:
        Navigator.of(context).pushReplacementNamed(AppRoutes.representativeReview);
        break;
      case 4:
        Navigator.of(context).pushReplacementNamed(AppRoutes.representativeAccount);
        break;
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final isRtl = context.isRtl;

    final activeColor = isDark ? AppColors.gold : AppColors.deepEmerald;
    final inactiveColor = isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted;

    return Container(
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        border: Border(
          top: BorderSide(
            color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
            width: 1,
          ),
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.25 : 0.05),
            blurRadius: 10,
            offset: const Offset(0, -2),
          ),
        ],
      ),
      child: SafeArea(
        top: false,
        child: SizedBox(
          height: 62,
          child: Row(
            mainAxisAlignment: MainAxisAlignment.spaceAround,
            children: [
              _buildNavItem(
                context: context,
                index: 0,
                icon: Icons.dashboard_rounded,
                label: isRtl ? 'الرئيسية' : 'Dashboard',
                isSelected: currentIndex == 0,
                activeColor: activeColor,
                inactiveColor: inactiveColor,
              ),
              _buildNavItem(
                context: context,
                index: 1,
                icon: Icons.layers_outlined,
                label: isRtl ? 'حملاتي' : 'My Campaigns',
                isSelected: currentIndex == 1,
                activeColor: activeColor,
                inactiveColor: inactiveColor,
              ),
              _buildNavItem(
                context: context,
                index: 2,
                icon: Icons.add_circle_outline_rounded,
                label: isRtl ? 'إنشاء حملة' : 'New Campaign',
                isSelected: currentIndex == 2,
                activeColor: activeColor,
                inactiveColor: inactiveColor,
                isPrimaryAction: true,
              ),
              _buildNavItem(
                context: context,
                index: 3,
                icon: Icons.fact_check_outlined,
                label: isRtl ? 'المراجعة' : 'Review',
                isSelected: currentIndex == 3,
                activeColor: activeColor,
                inactiveColor: inactiveColor,
              ),
              _buildNavItem(
                context: context,
                index: 4,
                icon: Icons.person_outline_rounded,
                label: isRtl ? 'الحساب' : 'Account',
                isSelected: currentIndex == 4,
                activeColor: activeColor,
                inactiveColor: inactiveColor,
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildNavItem({
    required BuildContext context,
    required int index,
    required IconData icon,
    required String label,
    required bool isSelected,
    required Color activeColor,
    required Color inactiveColor,
    bool isPrimaryAction = false,
  }) {
    return Expanded(
      child: InkWell(
        key: Key('rep_bottom_nav_$index'),
        onTap: () => _onItemTapped(context, index),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              icon,
              size: isPrimaryAction ? 24 : 22,
              color: isSelected ? activeColor : inactiveColor,
            ),
            const SizedBox(height: 3),
            Text(
              label,
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 10.5,
                fontWeight: isSelected ? FontWeight.bold : FontWeight.w500,
                color: isSelected ? activeColor : inactiveColor,
              ),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
          ],
        ),
      ),
    );
  }
}

