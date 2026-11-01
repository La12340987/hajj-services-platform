import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../auth/presentation/controllers/auth_provider.dart';

/// Canonical Bottom Navigation Bar for Hajjk Platform
/// Provides direct navigation with authenticated route protection for Favorites & Account
class HomeBottomNavBar extends StatelessWidget {
  final int currentIndex;
  final AuthProvider authProvider;

  const HomeBottomNavBar({
    super.key,
    this.currentIndex = 0,
    required this.authProvider,
  });

  void _onItemTapped(BuildContext context, int index) {
    if (index == currentIndex) return;

    switch (index) {
      case 0:
        Navigator.of(context).pushReplacementNamed(AppRoutes.home);
        break;
      case 1:
        Navigator.of(context).pushNamed(AppRoutes.campaigns);
        break;
      case 2:
        Navigator.of(context).pushNamed(AppRoutes.compare);
        break;
      case 3:
        if (authProvider.isAuthenticated) {
          Navigator.of(context).pushNamed(AppRoutes.favorites);
        } else {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(
                context.tr('home.auth_required_favorites'),
                style: const TextStyle(fontFamily: 'Cairo', fontSize: 12),
              ),
              backgroundColor: AppColors.deepEmerald,
              behavior: SnackBarBehavior.floating,
              duration: const Duration(seconds: 2),
            ),
          );
          Navigator.of(context).pushNamed(AppRoutes.login);
        }
        break;
      case 4:
        if (authProvider.isAuthenticated) {
          Navigator.of(context).pushNamed(AppRoutes.profile);
        } else {
          Navigator.of(context).pushNamed(AppRoutes.login);
        }
        break;
    }
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;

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
            color: Colors.black.withValues(alpha: isDark ? 0.3 : 0.04),
            blurRadius: 8,
            offset: const Offset(0, -2),
          ),
        ],
      ),
      child: BottomNavigationBar(
        currentIndex: currentIndex,
        onTap: (index) => _onItemTapped(context, index),
        type: BottomNavigationBarType.fixed,
        backgroundColor: Colors.transparent,
        elevation: 0,
        selectedItemColor: isDark ? AppColors.gold : AppColors.deepEmerald,
        unselectedItemColor: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
        iconSize: 24,
        selectedLabelStyle: const TextStyle(
          fontFamily: 'Cairo',
          fontSize: 11,
          fontWeight: FontWeight.w700,
          letterSpacing: 0.1,
          height: 1.3,
        ),
        unselectedLabelStyle: const TextStyle(
          fontFamily: 'Cairo',
          fontSize: 10.5,
          fontWeight: FontWeight.w600,
          height: 1.3,
        ),
        items: [
          BottomNavigationBarItem(
            icon: const Icon(Icons.home_outlined),
            activeIcon: const Icon(Icons.home_rounded),
            label: context.tr('bottom_nav.home'),
          ),
          BottomNavigationBarItem(
            icon: const Icon(Icons.campaign_outlined),
            activeIcon: const Icon(Icons.campaign_rounded),
            label: context.tr('bottom_nav.campaigns'),
          ),
          BottomNavigationBarItem(
            icon: const Icon(Icons.balance_outlined),
            activeIcon: const Icon(Icons.balance_rounded),
            label: context.tr('bottom_nav.compare'),
          ),
          BottomNavigationBarItem(
            icon: const Icon(Icons.favorite_outline_rounded),
            activeIcon: const Icon(Icons.favorite_rounded),
            label: context.tr('bottom_nav.favorites'),
          ),
          BottomNavigationBarItem(
            icon: const Icon(Icons.person_outline_rounded),
            activeIcon: const Icon(Icons.person_rounded),
            label: context.tr('bottom_nav.account'),
          ),
        ],
      ),
    );
  }
}

