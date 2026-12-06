import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/responsive/responsive_layout.dart';
import '../../../auth/presentation/controllers/auth_provider.dart';
import '../../../favorites/data/favorites_repository.dart';
import '../../../favorites/presentation/controllers/favorites_provider.dart';
import '../../../notifications/presentation/controllers/notifications_provider.dart';
import '../controllers/home_provider.dart';
import '../widgets/home_bottom_nav_bar.dart';
import '../widgets/home_compare_cta.dart';
import '../widgets/home_core_services_section.dart';
import '../widgets/home_featured_campaigns_section.dart';
import '../widgets/home_guide_banner.dart';
import '../widgets/home_header.dart';
import '../widgets/home_quick_access_grid.dart';
import '../widgets/home_search_bar.dart';

/// Public Home Screen for Hajjk Platform
/// Displays the approved compact, premium design hierarchy:
/// 1. Compact Header (Identity, Dynamic Season, Bell, Avatar Popover)
/// 2. Search Bar (Full-width rounded + compact filter button)
/// 3. Quick Access (5 compact cards)
/// 4. Featured Campaigns (Horizontal carousel with partial next card peek)
/// 5. Compare CTA (Compact comparison banner)
/// 6. Core Hajj Services (3 compact cards: Housing, Transit, Catering)
/// 7. Hajj Guide Card (Prominent interactive guide card)
/// 8. Bottom Navigation (Premium dark emerald styling)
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
    HomeProvider? homeProvider;
    AuthProvider? authProvider;
    FavoritesRepository? favoritesRepo;

    try {
      homeProvider = context.read<HomeProvider>();
      authProvider = context.read<AuthProvider>();
      favoritesRepo = context.read<FavoritesRepository>();
    } catch (_) {
      // Non-blocking fallback for widget tests
      return;
    }

    try {
      final favoritesProvider = context.read<FavoritesProvider>();
      homeProvider.attachFavoritesProvider(favoritesProvider);
    } catch (_) {
      // Non-blocking fallback for widget tests without FavoritesProvider
    }

    homeProvider.loadHomeData(
      isRefresh: isRefresh,
      favoritesRepo: favoritesRepo,
      isAuthenticated: authProvider.isAuthenticated,
    );

    if (authProvider.isAuthenticated) {
      try {
        context.read<NotificationsProvider>().fetchUnreadCount(isAuthenticated: true);
      } catch (_) {
        // Non-blocking fallback for widget tests
      }
    }
  }

  void _handleFavoriteToggle(int campaignId) {
    final authProvider = context.read<AuthProvider>();
    final homeProvider = context.read<HomeProvider>();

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

    FavoritesProvider? favProvider;
    try {
      favProvider = context.read<FavoritesProvider>();
    } catch (_) {}

    final summary = homeProvider.featuredCampaigns.where((c) => c.id == campaignId).firstOrNull;

    if (favProvider != null) {
      favProvider.toggleFavorite(
        campaignId: campaignId,
        campaignSummary: summary,
      );
    } else {
      final favoritesRepo = context.read<FavoritesRepository>();
      homeProvider.toggleFavorite(
        campaignId: campaignId,
        favoritesRepo: favoritesRepo,
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final authProvider = context.watch<AuthProvider>();
    final user = authProvider.currentUser;

    // Strict Role Guard: Authenticated representatives must never view Pilgrim Home
    if (authProvider.isAuthenticated && user != null && user.isRepresentative) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (!mounted) return;
        if (user.isApprovedRepresentative) {
          Navigator.of(context).pushReplacementNamed(AppRoutes.representativeDashboard);
        } else {
          Navigator.of(context).pushReplacementNamed(AppRoutes.representativePending);
        }
      });
      return const Scaffold(body: Center(child: CircularProgressIndicator()));
    }

    final isDark = Theme.of(context).brightness == Brightness.dark;
    final homeProvider = context.watch<HomeProvider>();
    FavoritesProvider? favProvider;
    try {
      favProvider = context.watch<FavoritesProvider>();
    } catch (_) {
      // Non-blocking fallback for widget tests without FavoritesProvider
    }
    final favoriteIds = favProvider?.favoriteIds ?? homeProvider.favoriteCampaignIds;

    return Scaffold(
      backgroundColor: isDark ? AppColors.darkBackground : AppColors.lightBackground,
      body: SafeArea(
        child: _buildBody(context, homeProvider, authProvider, isDark, favoriteIds),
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
    Set<int> favoriteIds,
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
              // 1. Compact Header: Identity, Live Dynamic Season, Bell Popover, Avatar Popover
              HomeHeader(
                seasonBadge: homeProvider.seasonBadge,
                authProvider: authProvider,
              ),

              // 2. Full-Width Rounded Search Bar + Compact Filter
              const HomeSearchBar(),

              // 3. Exactly 5 Compact Quick Access Cards
              const HomeQuickAccessGrid(),

              // 4. Featured Campaigns Carousel (with partial card peek & details link)
              HomeFeaturedCampaignsSection(
                campaigns: homeProvider.featuredCampaigns,
                favoriteIds: favoriteIds,
                onToggleFavorite: _handleFavoriteToggle,
              ),

              // 5. Compare CTA Banner
              const HomeCompareCta(),

              // 6. Exactly 3 Core Hajj Services Cards (Accommodation, Transit, Catering)
              const HomeCoreServicesSection(),

              // 7. Interactive Hajj Guide Prominent Feature Card
              const HomeGuideBanner(),

              // Bottom Spacing
              const SizedBox(height: 20),
            ],
          ),
        ),
      ),
    );
  }
}
