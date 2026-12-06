import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/widgets/hajjk_empty_state.dart';
import '../../../../core/widgets/hajjk_error_widget.dart';
import '../../../../core/widgets/hajjk_loader.dart';
import '../../../auth/presentation/controllers/auth_provider.dart';
import '../../../campaigns/data/models/campaign_model.dart';
import '../../../compare/presentation/controllers/compare_provider.dart';
import '../../../home/presentation/controllers/home_provider.dart';
import '../../../home/presentation/widgets/home_bottom_nav_bar.dart';
import '../../../home/presentation/widgets/home_header.dart';
import '../controllers/favorites_provider.dart';
import '../widgets/favorite_campaign_card.dart';
import '../widgets/favorites_auth_state.dart';
import '../widgets/favorites_disabled_state.dart';
import '../widgets/favorites_empty_state.dart';

enum FavoriteSortOption {
  latest,
  priceLowToHigh,
  priceHighToLow,
  name,
}

/// Saved Favorites Screen displaying authentic pilgrim bookmarked campaigns
/// Strictly NO Hero section: starts directly with the approved compact Global Header
class FavoritesScreen extends StatefulWidget {
  const FavoritesScreen({super.key});

  @override
  State<FavoritesScreen> createState() => _FavoritesScreenState();
}

class _FavoritesScreenState extends State<FavoritesScreen> {
  final TextEditingController _searchController = TextEditingController();
  final ScrollController _scrollController = ScrollController();
  String _searchQuery = '';
  FavoriteSortOption _selectedSort = FavoriteSortOption.latest;

  @override
  void initState() {
    super.initState();

    _searchController.addListener(() {
      final text = _searchController.text.trim();
      if (_searchQuery != text) {
        setState(() {
          _searchQuery = text;
        });
      }
    });

    WidgetsBinding.instance.addPostFrameCallback((_) {
      final authProvider = context.read<AuthProvider>();
      final favoritesProvider = context.read<FavoritesProvider>();
      final homeProvider = context.read<HomeProvider>();

      favoritesProvider.init(
        seasonBadge: homeProvider.seasonBadge,
        isAuthenticated: authProvider.isAuthenticated,
      );
    });
  }

  @override
  void dispose() {
    _searchController.dispose();
    _scrollController.dispose();
    super.dispose();
  }

  void _clearSearch() {
    _searchController.clear();
    setState(() {
      _searchQuery = '';
    });
  }

  List<CampaignModel> _getFilteredAndSortedCampaigns(
    List<CampaignModel> campaigns,
    String langCode,
  ) {
    var list = campaigns;

    // Filter by query
    if (_searchQuery.isNotEmpty) {
      final q = _searchQuery.toLowerCase();
      list = list.where((c) {
        final nameAr = c.campaignNameAr.toLowerCase();
        final nameEn = c.campaignNameEn.toLowerCase();
        final compAr = c.company.nameAr.toLowerCase();
        final compEn = c.company.nameEn.toLowerCase();
        final city = (c.city ?? '').toLowerCase();
        final permit = (c.permitNumber ?? '').toLowerCase();
        final catAr = (c.categoryNameAr ?? '').toLowerCase();
        final catEn = (c.categoryNameEn ?? '').toLowerCase();

        return nameAr.contains(q) ||
            nameEn.contains(q) ||
            compAr.contains(q) ||
            compEn.contains(q) ||
            city.contains(q) ||
            permit.contains(q) ||
            catAr.contains(q) ||
            catEn.contains(q);
      }).toList();
    }

    // Sort list
    final sorted = List<CampaignModel>.from(list);
    switch (_selectedSort) {
      case FavoriteSortOption.latest:
        // Default order preserves backend bookmark order (latest saved first)
        break;
      case FavoriteSortOption.priceLowToHigh:
        sorted.sort((a, b) => (a.price ?? double.infinity).compareTo(b.price ?? double.infinity));
        break;
      case FavoriteSortOption.priceHighToLow:
        sorted.sort((a, b) => (b.price ?? 0.0).compareTo(a.price ?? 0.0));
        break;
      case FavoriteSortOption.name:
        sorted.sort((a, b) => a.localizedName(langCode).compareTo(b.localizedName(langCode)));
        break;
    }

    return sorted;
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final isRtl = context.isRtl;
    final langCode = Localizations.localeOf(context).languageCode;

    final authProvider = context.watch<AuthProvider>();
    final favoritesProvider = context.watch<FavoritesProvider>();
    final homeProvider = context.watch<HomeProvider>();

    CompareProvider? compareProvider;
    try {
      compareProvider = context.watch<CompareProvider>();
    } catch (_) {}

    final seasonBadge = homeProvider.seasonBadge;
    final allFavorites = favoritesProvider.favoriteCampaigns;
    final displayedCampaigns = _getFilteredAndSortedCampaigns(allFavorites, langCode);

    return Scaffold(
      backgroundColor: isDark ? AppColors.darkBackground : AppColors.lightBackground,
      body: SafeArea(
        child: Column(
          children: [
            // 1. Approved Global Header (Home style, NO hero, NO extra title)
            HomeHeader(
              seasonBadge: seasonBadge,
              authProvider: authProvider,
            ),

            // 2. Compact Search Bar (Immediately below global header)
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
              child: Container(
                height: 46,
                decoration: BoxDecoration(
                  color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(
                    color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                    width: 0.8,
                  ),
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withValues(alpha: isDark ? 0.2 : 0.03),
                      blurRadius: 4,
                      offset: const Offset(0, 1.5),
                    ),
                  ],
                ),
                child: Row(
                  children: [
                    const SizedBox(width: 12),
                    Icon(
                      Icons.search_rounded,
                      size: 20,
                      color: isDark ? AppColors.gold : AppColors.deepEmerald,
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: _searchController,
                        style: TextStyle(
                          fontFamily: 'Cairo',
                          fontSize: 13,
                          color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                        ),
                        decoration: InputDecoration(
                          hintText: isRtl
                              ? 'ابحث في الحملات المفضلة...'
                              : 'Search saved campaigns...',
                          hintStyle: TextStyle(
                            fontFamily: 'Cairo',
                            fontSize: 12.5,
                            color: isDark
                                ? AppColors.darkTextMuted
                                : AppColors.lightTextMuted,
                          ),
                          border: InputBorder.none,
                          isDense: true,
                          contentPadding: const EdgeInsets.symmetric(vertical: 10),
                        ),
                      ),
                    ),
                    if (_searchQuery.isNotEmpty)
                      IconButton(
                        icon: const Icon(Icons.close_rounded, size: 18),
                        color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                        onPressed: _clearSearch,
                      ),
                    const SizedBox(width: 4),
                  ],
                ),
              ),
            ),

            // 3. Favorites Summary Bar (Dynamic count + Sort control)
            if (authProvider.isAuthenticated &&
                favoritesProvider.isFavoritesEnabled &&
                !favoritesProvider.isLoading &&
                !favoritesProvider.hasError &&
                allFavorites.isNotEmpty)
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  crossAxisAlignment: CrossAxisAlignment.center,
                  children: [
                    // Dynamic count with small red heart icon
                    Flexible(
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          const Icon(
                            Icons.favorite_rounded,
                            size: 15,
                            color: Colors.redAccent,
                          ),
                          const SizedBox(width: 6),
                          Flexible(
                            child: Text(
                              isRtl
                                  ? '${displayedCampaigns.length} حملات مفضلة'
                                  : '${displayedCampaigns.length} saved campaigns',
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: TextStyle(
                                fontFamily: 'Cairo',
                                fontSize: 12,
                                fontWeight: FontWeight.w700,
                                color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(width: 8),

                    // Compact Sort Control
                    PopupMenuButton<FavoriteSortOption>(
                      initialValue: _selectedSort,
                      onSelected: (option) {
                        setState(() {
                          _selectedSort = option;
                        });
                      },
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(10),
                      ),
                      color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
                      child: Container(
                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3.5),
                        decoration: BoxDecoration(
                          color: isDark
                              ? AppColors.gold.withValues(alpha: 0.12)
                              : AppColors.deepEmerald.withValues(alpha: 0.08),
                          borderRadius: BorderRadius.circular(8),
                          border: Border.all(
                            color: isDark
                                ? AppColors.gold.withValues(alpha: 0.3)
                                : AppColors.deepEmerald.withValues(alpha: 0.2),
                            width: 0.8,
                          ),
                        ),
                        child: Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Icon(
                              Icons.sort_rounded,
                              size: 14,
                              color: isDark ? AppColors.gold : AppColors.deepEmerald,
                            ),
                            const SizedBox(width: 4),
                            Text(
                              _getSortLabel(_selectedSort, isRtl),
                              style: TextStyle(
                                fontFamily: 'Cairo',
                                fontSize: 10.5,
                                fontWeight: FontWeight.w700,
                                color: isDark ? AppColors.gold : AppColors.deepEmerald,
                              ),
                            ),
                            const SizedBox(width: 2),
                            Icon(
                              Icons.arrow_drop_down_rounded,
                              size: 16,
                              color: isDark ? AppColors.gold : AppColors.deepEmerald,
                            ),
                          ],
                        ),
                      ),
                      itemBuilder: (context) => [
                        PopupMenuItem(
                          value: FavoriteSortOption.latest,
                          child: Text(
                            isRtl ? 'الترتيب: الأحدث' : 'Sort: Latest',
                            style: const TextStyle(fontFamily: 'Cairo', fontSize: 11.5),
                          ),
                        ),
                        PopupMenuItem(
                          value: FavoriteSortOption.priceLowToHigh,
                          child: Text(
                            isRtl ? 'السعر: من الأقل للأعلى' : 'Price: Low to High',
                            style: const TextStyle(fontFamily: 'Cairo', fontSize: 11.5),
                          ),
                        ),
                        PopupMenuItem(
                          value: FavoriteSortOption.priceHighToLow,
                          child: Text(
                            isRtl ? 'السعر: من الأعلى للأقل' : 'Price: High to Low',
                            style: const TextStyle(fontFamily: 'Cairo', fontSize: 11.5),
                          ),
                        ),
                        PopupMenuItem(
                          value: FavoriteSortOption.name,
                          child: Text(
                            isRtl ? 'الاسم: أبجدياً' : 'Name: Alphabetical',
                            style: const TextStyle(fontFamily: 'Cairo', fontSize: 11.5),
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),

            // 4. Main Body Content
            Expanded(
              child: RefreshIndicator(
                onRefresh: () async {
                  if (authProvider.isAuthenticated) {
                    await favoritesProvider.loadFavorites(isRefresh: true);
                  }
                },
                color: isDark ? AppColors.gold : AppColors.deepEmerald,
                child: _buildBody(
                  context,
                  isDark,
                  isRtl,
                  authProvider,
                  favoritesProvider,
                  compareProvider,
                  displayedCampaigns,
                ),
              ),
            ),
          ],
        ),
      ),
      bottomNavigationBar: HomeBottomNavBar(
        currentIndex: 3,
        authProvider: authProvider,
      ),
    );
  }

  String _getSortLabel(FavoriteSortOption option, bool isRtl) {
    switch (option) {
      case FavoriteSortOption.latest:
        return isRtl ? 'الترتيب: الأحدث' : 'Sort: Latest';
      case FavoriteSortOption.priceLowToHigh:
        return isRtl ? 'الأقل سعراً' : 'Price: Low';
      case FavoriteSortOption.priceHighToLow:
        return isRtl ? 'الأعلى سعراً' : 'Price: High';
      case FavoriteSortOption.name:
        return isRtl ? 'الاسم' : 'Name';
    }
  }

  Widget _buildBody(
    BuildContext context,
    bool isDark,
    bool isRtl,
    AuthProvider authProvider,
    FavoritesProvider favoritesProvider,
    CompareProvider? compareProvider,
    List<CampaignModel> displayedCampaigns,
  ) {
    // 1. Guest User State (Unauthenticated)
    if (!authProvider.isAuthenticated) {
      return const FavoritesAuthState();
    }

    // 2. Feature Disabled State
    if (!favoritesProvider.isFavoritesEnabled) {
      return const FavoritesDisabledState();
    }

    // 3. Loading Indicator
    if (favoritesProvider.isLoading) {
      return const Center(child: HajjkLoader());
    }

    // 4. Error State with Localized Message & Retry
    if (favoritesProvider.hasError) {
      return Center(
        child: SingleChildScrollView(
          physics: const AlwaysScrollableScrollPhysics(),
          child: HajjkErrorWidget(
            message: context.tr(favoritesProvider.errorTranslationKey!),
            onRetry: () => favoritesProvider.loadFavorites(),
          ),
        ),
      );
    }

    // 5. Empty Favorites State (0 items in provider)
    if (favoritesProvider.isEmpty) {
      return const Center(
        child: SingleChildScrollView(
          physics: AlwaysScrollableScrollPhysics(),
          child: FavoritesEmptyState(),
        ),
      );
    }

    // 6. Search No-Results State (Favorites exist, but search query matches nothing)
    if (displayedCampaigns.isEmpty) {
      return Center(
        child: SingleChildScrollView(
          physics: const AlwaysScrollableScrollPhysics(),
          child: HajjkEmptyState(
            title: isRtl ? 'لا توجد نتائج مطابقة' : 'No Matching Results',
            subtitle: isRtl
                ? 'لم نتمكن من العثور على أي حملة مفضلة تطابق بحثك.'
                : 'No saved campaigns matched your search term.',
            icon: Icons.search_off_rounded,
            action: ElevatedButton.icon(
              onPressed: _clearSearch,
              icon: const Icon(Icons.refresh_rounded, size: 16),
              label: Text(isRtl ? 'إعادة تعيين البحث' : 'Reset Search'),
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

    // 7. Populated Favorites Grid (Exactly 2 cards per row on phones)
    return LayoutBuilder(
      builder: (context, constraints) {
        final width = constraints.maxWidth;
        // Exactly 2 cards per row on phone viewports (<600dp), 3 on tablet, 4 on desktop
        final int crossAxisCount = width >= 900 ? 4 : (width >= 600 ? 3 : 2);
        final double horizontalPadding = width <= 360 ? 10.0 : 12.0;
        final double spacing = width <= 360 ? 8.0 : 10.0;
        final textScaler = MediaQuery.textScalerOf(context);
        final double textScaleFactor = textScaler.scale(1.0).clamp(0.85, 1.35);

        // Aspect ratio dynamically calculated to prevent overflow on all phone widths
        final cardWidth =
            (width - (2 * horizontalPadding) - ((crossAxisCount - 1) * spacing)) / crossAxisCount;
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
                    final campaign = displayedCampaigns[index];
                    return FavoriteCampaignCard(
                      campaign: campaign,
                      isRemoving: favoritesProvider.isMutating(campaign.id),
                      onRemove: () => _handleRemoveFavorite(context, campaign.id),
                      compareProvider: compareProvider,
                    );
                  },
                  childCount: displayedCampaigns.length,
                ),
              ),
            ),
            const SliverToBoxAdapter(
              child: SizedBox(height: 16),
            ),
          ],
        );
      },
    );
  }

  Future<void> _handleRemoveFavorite(BuildContext context, int campaignId) async {
    final provider = context.read<FavoritesProvider>();
    final success = await provider.removeFavorite(campaignId);
    if (!success && context.mounted && provider.mutationErrorKey != null) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            context.tr(provider.mutationErrorKey!),
            style: const TextStyle(fontFamily: 'Cairo', fontSize: 12),
          ),
          backgroundColor: AppColors.error,
          behavior: SnackBarBehavior.floating,
          duration: const Duration(seconds: 3),
        ),
      );
    }
  }
}
