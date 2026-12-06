import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/responsive/responsive_layout.dart';
import '../../../../core/widgets/hajjk_empty_state.dart';
import '../../../../core/widgets/hajjk_error_widget.dart';
import '../../../../core/widgets/hajjk_loader.dart';
import '../../../auth/presentation/controllers/auth_provider.dart';
import '../../../home/presentation/controllers/home_provider.dart';
import '../../../home/presentation/widgets/home_bottom_nav_bar.dart';
import '../controllers/meals_provider.dart';
import '../widgets/meals_card.dart';
import '../widgets/meals_category_selector.dart';
import '../widgets/meals_header.dart';
import '../widgets/meals_search_bar.dart';
import '../widgets/meals_type_selector.dart';

/// Public Meals & Catering Discovery Screen across published Hajj campaigns
class MealsScreen extends StatefulWidget {
  const MealsScreen({super.key});

  @override
  State<MealsScreen> createState() => _MealsScreenState();
}

class _MealsScreenState extends State<MealsScreen> {
  final ScrollController _scrollController = ScrollController();

  @override
  void initState() {
    super.initState();
    _scrollController.addListener(_onScroll);

    // Initial load after first frame
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final provider = context.read<MealsProvider>();
      final homeProvider = context.read<HomeProvider>();
      provider.init(seasonBadge: homeProvider.seasonBadge);
    });
  }

  @override
  void dispose() {
    _scrollController.removeListener(_onScroll);
    _scrollController.dispose();
    super.dispose();
  }

  void _onScroll() {
    if (_scrollController.position.pixels >= _scrollController.position.maxScrollExtent - 200) {
      context.read<MealsProvider>().loadMore();
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final authProvider = context.watch<AuthProvider>();
    final provider = context.watch<MealsProvider>();
    final horizontalPad = ResponsiveBreakpoints.horizontalPadding(context);

    return Scaffold(
      backgroundColor: isDark ? AppColors.darkBackground : AppColors.lightBackground,
      body: SafeArea(
        child: RefreshIndicator(
          onRefresh: () => provider.loadMeals(isRefresh: true),
          color: isDark ? AppColors.gold : AppColors.deepEmerald,
          child: CustomScrollView(
            controller: _scrollController,
            physics: const AlwaysScrollableScrollPhysics(parent: BouncingScrollPhysics()),
            slivers: [
              // Header & Filtering Controls Sliver
              SliverToBoxAdapter(
                child: ResponsiveContentWrapper(
                  padding: EdgeInsets.fromLTRB(horizontalPad, 16.0, horizontalPad, 8.0),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      // 1. Header (Title, Back button, Season Badge)
                      MealsHeader(seasonBadge: provider.seasonBadge),

                      // 2. Server-side Search Bar
                      MealsSearchBar(
                        initialValue: provider.searchQuery,
                        onChanged: provider.onSearchChanged,
                        onClear: () => provider.onSearchChanged(''),
                      ),
                      const SizedBox(height: 12),

                      // 3. Meal Type Selector (All + Canonical Backend Meal Types)
                      MealsTypeSelector(
                        types: provider.types,
                        selectedTypeId: provider.selectedTypeId,
                        onTypeSelected: provider.setType,
                      ),
                      const SizedBox(height: 10),

                      // 4. Meal Category Selector (All + Backend Categories)
                      MealsCategorySelector(
                        categories: provider.categories,
                        selectedCategory: provider.selectedCategory,
                        onCategorySelected: provider.setCategory,
                      ),
                      const SizedBox(height: 14),

                      // 5. Result Count Context Bar
                      if (!provider.isLoading && !provider.hasError) ...[
                        Row(
                          children: [
                            Expanded(
                              child: Text(
                                provider.totalCount == 1
                                    ? context.tr('meals.results_count_singular')
                                    : context.tr('meals.results_count', {
                                        'count': provider.totalCount.toString(),
                                      }),
                                style: TextStyle(
                                  fontFamily: 'Cairo',
                                  fontSize: 12.5,
                                  fontWeight: FontWeight.w700,
                                  color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                                ),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                            if (provider.hasActiveFilters) ...[
                              TextButton.icon(
                                onPressed: provider.resetFilters,
                                icon: const Icon(Icons.refresh_rounded, size: 14),
                                label: Text(
                                  context.tr('meals.reset_filters'),
                                  style: const TextStyle(
                                    fontFamily: 'Cairo',
                                    fontSize: 12,
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                                style: TextButton.styleFrom(
                                  foregroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                                  visualDensity: VisualDensity.compact,
                                ),
                              ),
                            ],
                          ],
                        ),
                        const SizedBox(height: 8),
                      ],
                    ],
                  ),
                ),
              ),

              // Dynamic Body: Loading, Error, Empty, or Cards Grid
              if (provider.isLoading)
                const SliverFillRemaining(
                  hasScrollBody: false,
                  child: Center(
                    child: HajjkLoader(size: 36),
                  ),
                )
              else if (provider.hasError)
                SliverFillRemaining(
                  hasScrollBody: false,
                  child: Center(
                    child: HajjkErrorWidget(
                      message: context.tr(provider.errorTranslationKey!),
                      onRetry: provider.retry,
                    ),
                  ),
                )
              else if (provider.isEmptyCatalog)
                SliverFillRemaining(
                  hasScrollBody: false,
                  child: Center(
                    child: HajjkEmptyState(
                      icon: Icons.restaurant_outlined,
                      title: context.tr('empty_state.meals_title'),
                      subtitle: context.tr('empty_state.meals_desc'),
                    ),
                  ),
                )
              else if (provider.isNoResults)
                SliverFillRemaining(
                  hasScrollBody: false,
                  child: Center(
                    child: HajjkEmptyState(
                      icon: Icons.search_off_rounded,
                      title: context.tr('empty_state.no_results'),
                      subtitle: context.tr('empty_state.no_results_desc'),
                      action: ElevatedButton.icon(
                        onPressed: provider.resetFilters,
                        icon: const Icon(Icons.refresh_rounded, size: 16),
                        label: Text(
                          context.tr('meals.reset_filters'),
                          style: const TextStyle(fontFamily: 'Cairo', fontWeight: FontWeight.w700),
                        ),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                          foregroundColor: isDark ? AppColors.darkSurface : Colors.white,
                        ),
                      ),
                    ),
                  ),
                )
              else
                // Cards Grid/List based on Responsive Breakpoints
                SliverPadding(
                  padding: EdgeInsets.symmetric(horizontal: horizontalPad, vertical: 8.0),
                  sliver: SliverToBoxAdapter(
                    child: ResponsiveContentWrapper(
                      child: LayoutBuilder(
                        builder: (context, constraints) {
                          final width = constraints.maxWidth;
                          final int columns = width >= 840
                              ? 3
                              : width >= 600
                                  ? 2
                                  : 1;

                          if (columns == 1) {
                            return ListView.separated(
                              shrinkWrap: true,
                              physics: const NeverScrollableScrollPhysics(),
                              itemCount: provider.items.length,
                              separatorBuilder: (_, _) => const SizedBox(height: 14),
                              itemBuilder: (context, index) {
                                return MealsCard(item: provider.items[index]);
                              },
                            );
                          }

                          // 2 or 3 columns grid on tablets/wide viewports
                          return GridView.builder(
                            shrinkWrap: true,
                            physics: const NeverScrollableScrollPhysics(),
                            itemCount: provider.items.length,
                            gridDelegate: SliverGridDelegateWithFixedCrossAxisCount(
                              crossAxisCount: columns,
                              crossAxisSpacing: 14,
                              mainAxisSpacing: 14,
                              mainAxisExtent: 490,
                            ),
                            itemBuilder: (context, index) {
                              return MealsCard(item: provider.items[index]);
                            },
                          );
                        },
                      ),
                    ),
                  ),
                ),

              // Pagination Loading Indicator
              if (provider.isLoadingMore)
                const SliverToBoxAdapter(
                  child: Padding(
                    padding: EdgeInsets.symmetric(vertical: 20.0),
                    child: Center(
                      child: HajjkLoader(size: 24),
                    ),
                  ),
                ),

              const SliverToBoxAdapter(
                child: SizedBox(height: 24),
              ),
            ],
          ),
        ),
      ),
      // Canonical Bottom Navigation Bar preserved with Home tab context
      bottomNavigationBar: HomeBottomNavBar(
        currentIndex: 0,
        authProvider: authProvider,
      ),
    );
  }
}

