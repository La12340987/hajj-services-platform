import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/responsive/responsive_layout.dart';
import '../../../auth/presentation/controllers/auth_provider.dart';
import '../../../favorites/data/favorites_repository.dart';
import '../controllers/home_provider.dart';
import '../widgets/home_bottom_nav_bar.dart';
import '../widgets/home_domains_section.dart';
import '../widgets/home_featured_campaigns_section.dart';
import '../widgets/home_guide_banner.dart';
import '../widgets/home_header.dart';
import '../widgets/home_quick_access_grid.dart';
import '../widgets/home_representative_cta.dart';
import '../widgets/home_search_bar.dart';
import '../widgets/home_trust_section.dart';

/// Public Home Screen for Hajjk Platform
/// Displays dynamic data from backend /api/v1/meta/config and /api/v1/campaigns
class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key});

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _loadData();
    });
  }

  void _loadData({bool isRefresh = false}) {
    final homeProvider = context.read<HomeProvider>();
    final authProvider = context.read<AuthProvider>();
    final favoritesRepo = context.read<FavoritesRepository>();

    homeProvider.loadHomeData(
      isRefresh: isRefresh,
      favoritesRepo: favoritesRepo,
      isAuthenticated: authProvider.isAuthenticated,
    );
  }

  void _handleFavoriteToggle(int campaignId) {
    final authProvider = context.read<AuthProvider>();
    final homeProvider = context.read<HomeProvider>();
    final favoritesRepo = context.read<FavoritesRepository>();

    if (!authProvider.isAuthenticated) {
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
      return;
    }

    homeProvider.toggleFavorite(
      campaignId: campaignId,
      favoritesRepo: favoritesRepo,
    );
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final authProvider = context.watch<AuthProvider>();
    final homeProvider = context.watch<HomeProvider>();

    return Scaffold(
      backgroundColor: isDark ? AppColors.darkBackground : AppColors.lightBackground,
      body: SafeArea(
        child: _buildBody(context, homeProvider, authProvider, isDark),
      ),
      bottomNavigationBar: HomeBottomNavBar(
        currentIndex: 0,
        authProvider: authProvider,
      ),
    );
  }

  Widget _buildBody(
    BuildContext context,
    HomeProvider homeProvider,
    AuthProvider authProvider,
    bool isDark,
  ) {
    // 1. Initial / Loading State
    if (homeProvider.isLoading && !homeProvider.isRefreshing) {
      return Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            const CircularProgressIndicator(
              valueColor: AlwaysStoppedAnimation<Color>(AppColors.deepEmerald),
              strokeWidth: 3,
            ),
            const SizedBox(height: 16),
            Text(
              context.tr('common.loading'),
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 13,
                fontWeight: FontWeight.w600,
                color: isDark ? AppColors.darkTextMuted : AppColors.lightTextSecondary,
              ),
            ),
          ],
        ),
      );
    }

    // 2. Error State
    if (homeProvider.hasError && homeProvider.metaConfig == null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 24.0),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(
                Icons.cloud_off_rounded,
                size: 56,
                color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
              ),
              const SizedBox(height: 16),
              Text(
                context.tr(homeProvider.errorTranslationKey ?? 'errors.unknown'),
                textAlign: TextAlign.center,
                style: TextStyle(
                  fontFamily: 'Cairo',
                  fontSize: 14,
                  fontWeight: FontWeight.w700,
                  color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                ),
              ),
              const SizedBox(height: 16),
              ElevatedButton.icon(
                onPressed: () => _loadData(),
                icon: const Icon(Icons.refresh_rounded, size: 16),
                label: Text(
                  context.tr('common.retry'),
                  style: const TextStyle(fontFamily: 'Cairo', fontSize: 12),
                ),
                style: ElevatedButton.styleFrom(
                  minimumSize: const Size(0, 40),
                  backgroundColor: AppColors.deepEmerald,
                  foregroundColor: Colors.white,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(10),
                  ),
                ),
              ),
            ],
          ),
        ),
      );
    }

    // 3. Loaded / Scrollable Content with Pull-to-Refresh
    return RefreshIndicator(
      onRefresh: () async => _loadData(isRefresh: true),
      color: AppColors.deepEmerald,
      backgroundColor: isDark ? AppColors.darkSurface : AppColors.lightSurface,
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        child: ResponsiveContentWrapper(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              // Top Header: Identity, Live Season Badge, Profile Action
              HomeHeader(
                seasonBadge: homeProvider.seasonBadge,
                authProvider: authProvider,
              ),

              // Search Bar & Primary Exploration CTA
              const HomeSearchBar(),

              // Quick Access 6-Item Domain Grid
              const HomeQuickAccessGrid(),

              // Featured Published Campaigns or Honest Empty State
              HomeFeaturedCampaignsSection(
                campaigns: homeProvider.featuredCampaigns,
                favoriteIds: homeProvider.favoriteCampaignIds,
                onToggleFavorite: _handleFavoriteToggle,
              ),

              // Core Pillars / Logistics Domains
              const HomeDomainsSection(),

              // Trust, Transparency & Platform Notice
              const HomeTrustSection(),

              // Interactive Hajj Guide Banner
              const HomeGuideBanner(),

              // Campaign Representative Invitation Banner
              const HomeRepresentativeCta(),

              // Bottom Spacing for Floating Padding
              const SizedBox(height: 24),
            ],
          ),
        ),
      ),
    );
  }
}
