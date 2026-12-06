import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/widgets/hajjk_empty_state.dart';
import '../../../../core/widgets/hajjk_error_widget.dart';
import '../../../../core/widgets/hajjk_loader.dart';
import '../../../auth/presentation/controllers/auth_provider.dart';
import '../../../favorites/data/favorites_repository.dart';
import '../../../favorites/presentation/controllers/favorites_provider.dart';
import '../../../home/presentation/controllers/home_provider.dart';
import '../../../home/presentation/widgets/home_bottom_nav_bar.dart';
import '../../../home/presentation/widgets/home_header.dart';
import '../controllers/campaign_catalog_provider.dart';
import '../widgets/campaign_active_chips.dart';
import '../widgets/campaign_catalog_card.dart';
import '../widgets/campaign_compare_bar.dart';
import '../widgets/campaign_filter_bar.dart';
import '../widgets/campaign_filter_sheet.dart';
import '../widgets/campaign_search_bar.dart';
import '../widgets/campaign_sort_sheet.dart';

/// Hajjk Public Campaigns Directory Screen
/// Approved 2-column phone grid design with compact global header, top search bar,
/// horizontal compact filter bar, results count header, and canonical bottom navigation.
class CampaignsScreen extends StatefulWidget {
  const CampaignsScreen({super.key});

  @override
  State<CampaignsScreen> createState() => _CampaignsScreenState();
}

class _CampaignsScreenState extends State<CampaignsScreen> {
  final ScrollController _scrollController = ScrollController();

  @override
  void initState() {
    super.initState();
    _scrollController.addListener(_onScroll);

    // Initial load after first frame
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final homeProvider = context.read<HomeProvider>();
      final authProvider = context.read<AuthProvider>();
      final favoritesRepo = context.read<FavoritesRepository>();
      final catalogProvider = context.read<CampaignCatalogProvider>();

      try {
        final favoritesProvider = context.read<FavoritesProvider>();
        catalogProvider.attachFavoritesProvider(favoritesProvider);
      } catch (_) {
        // Non-blocking fallback for widget tests without FavoritesProvider
      }

      final seasonYear = int.tryParse(homeProvider.currentSeason);

      catalogProvider.init(
        seasonYear: seasonYear,
        favoritesRepo: favoritesRepo,
        isAuthenticated: authProvider.isAuthenticated,
      );
    });
  }

  @override
  void dispose() {
    _scrollController.removeListener(_onScroll);
    _scrollController.dispose();
    super.dispose();
  }

  void _onScroll() {
    if (!_scrollController.hasClients) return;
    final maxScroll = _scrollController.position.maxScrollExtent;
    final currentScroll = _scrollController.position.pixels;

    // Load next page when user scrolls near the end (threshold 250px)
    if (maxScroll - currentScroll <= 250) {
      context.read<CampaignCatalogProvider>().loadMore();
    }
  }

  void _onFavoriteTap(BuildContext context, int campaignId) async {
    final authProvider = context.read<AuthProvider>();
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
      Navigator.of(context).pushNamed('/auth/login');
      return;
    }

    final catalogProvider = context.read<CampaignCatalogProvider>();
    final favoritesRepo = context.read<FavoritesRepository>();
    FavoritesProvider? favProvider;
    try {
      favProvider = context.read<FavoritesProvider>();
    } catch (_) {}

    final summary = catalogProvider.campaigns.where((c) => c.id == campaignId).firstOrNull;
    if (favProvider != null) {
      favProvider.toggleFavorite(campaignId: campaignId, campaignSummary: summary);
    } else {
      await catalogProvider.toggleFavorite(
        campaignId: campaignId,
        isAuthenticated: true,
        favoritesRepo: favoritesRepo,
      );
    }
  }

  void _onCompareTap(BuildContext context, int campaignId) {
    final catalogProvider = context.read<CampaignCatalogProvider>();
    final allowed = catalogProvider.toggleCompare(campaignId);

    if (!allowed) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            context.tr('catalog.compare_max_notice'),
            style: const TextStyle(fontFamily: 'Cairo', fontSize: 12),
          ),
          backgroundColor: AppColors.deepEmerald,
          behavior: SnackBarBehavior.floating,
          duration: const Duration(seconds: 2),
        ),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final langCode = Localizations.localeOf(context).languageCode;
    final homeProvider = context.watch<HomeProvider>();
    final authProvider = context.watch<AuthProvider>();
    final catalogProvider = context.watch<CampaignCatalogProvider>();

    final seasonBadge = homeProvider.seasonBadge;
    final activeChips = catalogProvider.getActiveFilterItems(langCode);

    return Scaffold(
      backgroundColor: isDark ? AppColors.darkBackground : AppColors.lightBackground,
      body: SafeArea(
        child: Column(
          children: [
            // 1. Approved Home-Style Global Header (No Campaigns title, no back arrow)
            HomeHeader(
              seasonBadge: seasonBadge,
              authProvider: authProvider,
            ),

            // 2. Search Bar — Moved Directly Below Header
            CampaignSearchBar(
              initialQuery: catalogProvider.searchQuery,
              onQueryChanged: catalogProvider.setSearchQuery,
              onClear: catalogProvider.clearSearch,
              activeFilterCount: catalogProvider.filters.activeCount,
              currentSort: catalogProvider.sort,
              onFilterTap: () => CampaignFilterSheet.show(context, provider: catalogProvider),
              onSortTap: () => CampaignSortSheet.show(
                context,
                currentSort: catalogProvider.sort,
                onSelectSort: catalogProvider.setSort,
              ),
            ),

            // 3. Compact Filter Bar (City, Price, Category, Verification, Sort)
            CampaignFilterBar(provider: catalogProvider),

            // 4. Active Filter Chips (if any applied)
            if (activeChips.isNotEmpty)
              CampaignActiveChips(
                items: activeChips,
                onClearAll: catalogProvider.clearFilters,
              ),

            // 5. Results Count Header (Real Provider/API count)
            if (!catalogProvider.isLoading &&
                !catalogProvider.hasError &&
                catalogProvider.campaigns.isNotEmpty)
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  crossAxisAlignment: CrossAxisAlignment.center,
                  children: [
                    Expanded(
                      child: Text(
                        context.isRtl ? 'الحملات المعتمدة' : 'Approved Campaigns',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          fontFamily: 'Cairo',
                          fontSize: 13,
                          fontWeight: FontWeight.w800,
                          color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2.5),
                      decoration: BoxDecoration(
                        color: isDark
                            ? AppColors.gold.withValues(alpha: 0.15)
                            : AppColors.deepEmerald.withValues(alpha: 0.1),
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: Text(
                        context.tr('catalog.results_count').isNotEmpty &&
                                context.tr('catalog.results_count') != 'catalog.results_count'
                            ? context.tr('catalog.results_count').replaceAll(
                                ':count',
                                catalogProvider.totalCount.toString(),
                              )
                            : (context.isRtl
                                ? '${catalogProvider.totalCount} حملة'
                                : '${catalogProvider.totalCount} campaigns'),
                        style: TextStyle(
                          fontFamily: 'Cairo',
                          fontSize: 11,
                          fontWeight: FontWeight.w700,
                          color: isDark ? AppColors.gold : AppColors.deepEmerald,
                        ),
                      ),
                    ),
                  ],
                ),
              ),

            // 6. Main Catalog Content Body (2 cards per row on phones)
            Expanded(
              child: RefreshIndicator(
                onRefresh: () => catalogProvider.loadCatalog(isRefresh: true),
                color: isDark ? AppColors.gold : AppColors.deepEmerald,
                child: _buildBody(context, isDark, catalogProvider),
              ),
            ),

            // 7. Floating Compare CTA Bar (When 2 or 3 campaigns selected)
            if (catalogProvider.selectedCompareIds.length >= 2)
              CampaignCompareBar(
                selectedIds: catalogProvider.selectedCompareIds,
                onClear: catalogProvider.clearCompare,
              ),
          ],
        ),
      ),

      // 8. Canonical Bottom Navigation (Campaigns active)
      bottomNavigationBar: HomeBottomNavBar(
        currentIndex: 1,
        authProvider: authProvider,
      ),
    );
  }

  Widget _buildBody(
    BuildContext context,
    bool isDark,
    CampaignCatalogProvider catalogProvider,
  ) {
    FavoritesProvider? favProvider;
    try {
      favProvider = context.watch<FavoritesProvider>();
    } catch (_) {
      // Non-blocking fallback for widget tests without FavoritesProvider
    }

    // State 1: Initial Loading Skeleton / Spinner
    if (catalogProvider.isLoading) {
      return const Center(child: HajjkLoader());
    }

    // State 2: Error State
    if (catalogProvider.hasError) {
      return Center(
        child: SingleChildScrollView(
          physics: const AlwaysScrollableScrollPhysics(),
          child: HajjkErrorWidget(
            message: context.tr(catalogProvider.errorTranslationKey!),
            onRetry: () => catalogProvider.loadCatalog(),
          ),
        ),
      );
    }

    // State 3: Truthful empty catalog (zero campaigns published for season)
    if (catalogProvider.isEmptyCatalog) {
      return Center(
        child: SingleChildScrollView(
          physics: const AlwaysScrollableScrollPhysics(),
          child: HajjkEmptyState(
            title: context.tr('empty_state.campaigns_title'),
            subtitle: context.tr('empty_state.campaigns_desc'),
            icon: Icons.campaign_outlined,
          ),
        ),
      );
    }

    // State 4: No matching results for active search / filters
    if (catalogProvider.isNoResults) {
      return Center(
        child: SingleChildScrollView(
          physics: const AlwaysScrollableScrollPhysics(),
          child: HajjkEmptyState(
            title: context.tr('empty_state.no_results'),
            subtitle: context.tr('empty_state.no_results_desc'),
            icon: Icons.search_off_rounded,
            action: ElevatedButton.icon(
              onPressed: catalogProvider.clearFilters,
              icon: const Icon(Icons.refresh_rounded, size: 16),
              label: Text(context.tr('catalog.clear_filters')),
              style: ElevatedButton.styleFrom(
                backgroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                foregroundColor: isDark ? AppColors.darkSurface : Colors.white,
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
              ),
            ),
          ),
        ),
      );
    }

    // State 5: Campaign Results 2-Column Grid (Exactly 2 cards per row on phones)
    return LayoutBuilder(
      builder: (context, constraints) {
        final width = constraints.maxWidth;
        // Exactly 2 cards per row on all phone viewports (< 600dp)
        final int crossAxisCount = width >= 900 ? 4 : (width >= 600 ? 3 : 2);
        final double horizontalPadding = width <= 360 ? 10.0 : 12.0;
        final double spacing = width <= 360 ? 8.0 : 10.0;
        final textScaler = MediaQuery.textScalerOf(context);
        final double textScaleFactor = textScaler.scale(1.0).clamp(0.85, 1.35);

        // Compute aspect ratio dynamically so card never overflows under any width or scaling
        final cardWidth =
            (width - (2 * horizontalPadding) - ((crossAxisCount - 1) * spacing)) /
                crossAxisCount;
        final requiredCardHeight = (cardWidth / 1.55) + (148.0 * textScaleFactor);
        final double childAspectRatio = (cardWidth / requiredCardHeight).clamp(0.50, 0.76);

        return CustomScrollView(
          controller: _scrollController,
          physics: const AlwaysScrollableScrollPhysics(),
          slivers: [
            SliverPadding(
              padding: EdgeInsets.symmetric(
                horizontal: horizontalPadding,
                vertical: 6,
              ),
              sliver: SliverGrid(
                gridDelegate: SliverGridDelegateWithFixedCrossAxisCount(
                  crossAxisCount: crossAxisCount,
                  crossAxisSpacing: spacing,
                  mainAxisSpacing: spacing,
                  childAspectRatio: childAspectRatio,
                ),
                delegate: SliverChildBuilderDelegate(
                  (context, index) {
                    final campaign = catalogProvider.campaigns[index];
                    final isFavorited = favProvider?.isFavorited(campaign.id) ??
                        catalogProvider.isCampaignFavorited(campaign.id);
                    final isCompared = catalogProvider.isCampaignCompared(campaign.id);

                    return CampaignCatalogCard(
                      campaign: campaign,
                      isFavorited: isFavorited,
                      isCompared: isCompared,
                      onFavoriteTap: () => _onFavoriteTap(context, campaign.id),
                      onCompareTap: () => _onCompareTap(context, campaign.id),
                    );
                  },
                  childCount: catalogProvider.campaigns.length,
                ),
              ),
            ),

            // Bottom Loading More Indicator
            if (catalogProvider.isLoadingMore)
              const SliverToBoxAdapter(
                child: Padding(
                  padding: EdgeInsets.symmetric(vertical: 20),
                  child: Center(
                    child: SizedBox(
                      width: 24,
                      height: 24,
                      child: CircularProgressIndicator(strokeWidth: 2.5),
                    ),
                  ),
                ),
              ),
          ],
        );
      },
    );
  }
}
