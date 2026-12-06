import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../auth/presentation/controllers/auth_provider.dart';
import '../../../representative/presentation/widgets/representative_bottom_nav_bar.dart';

/// Canonical Bottom Navigation Bar for Hajjk Platform
/// Premium dark-emerald styling with clear active home indicator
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

    final user = authProvider.currentUser;
    if (user != null && user.isApprovedRepresentative) {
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
      return;
    }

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
        Navigator.of(context).pushNamed(AppRoutes.profile);
        break;
    }
  }

  @override
  Widget build(BuildContext context) {
    final user = authProvider.currentUser;
    if (user != null && user.isApprovedRepresentative) {
      int repIndex = 0;
      switch (currentIndex) {
        case 0:
          repIndex = 0; // Dashboard
          break;
        case 1:
          repIndex = 1; // My Campaigns
          break;
        case 2:
          repIndex = 2; // Create Campaign
          break;
        case 3:
          repIndex = 3; // Review
          break;
        case 4:
          repIndex = 4; // Account
          break;
        default:
          repIndex = 0;
      }
      return RepresentativeBottomNavBar(currentIndex: repIndex);
    }

    return Container(
      decoration: BoxDecoration(
        color: AppColors.darkEmerald,
        border: Border(
          top: BorderSide(
            color: AppColors.gold.withValues(alpha: 0.25),
            width: 1,
          ),
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.25),
            blurRadius: 10,
            offset: const Offset(0, -3),
          ),
        ],
      ),
      child: SafeArea(
        top: false,
        child: BottomNavigationBar(
          currentIndex: currentIndex,
          onTap: (index) => _onItemTapped(context, index),
          type: BottomNavigationBarType.fixed,
          backgroundColor: Colors.transparent,
          elevation: 0,
          selectedItemColor: AppColors.gold,
          unselectedItemColor: Colors.white.withValues(alpha: 0.65),
          iconSize: 24,
          selectedLabelStyle: const TextStyle(
            fontFamily: 'Cairo',
            fontSize: 11,
            fontWeight: FontWeight.w800,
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
      ),
    );
  }
}
