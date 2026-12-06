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
import '../../../home/presentation/widgets/home_header.dart';
import '../controllers/transportation_provider.dart';
import '../widgets/transportation_card.dart';
import '../widgets/transportation_mode_selector.dart';
import '../widgets/transportation_route_type_selector.dart';
import '../widgets/transportation_search_bar.dart';

/// Public Transportation Discovery Screen across published Hajj campaigns
/// Features:
/// - Shared compact Global Header (Home style, NO hero, NO extra title)
/// - Server-side search immediately under header
/// - Route Type and Transport Mode filter chips
/// - Real result count context bar
/// - Redesigned compact Route Cards
class TransportationScreen extends StatefulWidget {
  const TransportationScreen({super.key});

  @override
  State<TransportationScreen> createState() => _TransportationScreenState();
}

class _TransportationScreenState extends State<TransportationScreen> {
  final ScrollController _scrollController = ScrollController();

  @override
  void initState() {
    super.initState();
    _scrollController.addListener(_onScroll);

    // Initial load after first frame
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final provider = context.read<TransportationProvider>();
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
      context.read<TransportationProvider>().loadMore();
    }
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final authProvider = context.watch<AuthProvider>();
    final homeProvider = context.watch<HomeProvider>();
    final provider = context.watch<TransportationProvider>();
    final horizontalPad = ResponsiveBreakpoints.horizontalPadding(context);
    final seasonBadge = homeProvider.seasonBadge;

    return Scaffold(
      backgroundColor: isDark ? AppColors.darkBackground : AppColors.lightBackground,
      body: SafeArea(
        child: RefreshIndicator(
          onRefresh: () => provider.loadTransportation(isRefresh: true),
          color: isDark ? AppColors.gold : AppColors.deepEmerald,
          child: CustomScrollView(
            controller: _scrollController,
            physics: const AlwaysScrollableScrollPhysics(parent: BouncingScrollPhysics()),
            slivers: [
              // 1. Shared Global Header Sliver (NO hero, NO extra title)
              SliverToBoxAdapter(
                child: HomeHeader(
                  seasonBadge: seasonBadge,
                  authProvider: authProvider,
                ),
              ),

              // 2. Search & Filter Controls Section
              SliverToBoxAdapter(
                child: ResponsiveContentWrapper(
                  padding: EdgeInsets.fromLTRB(horizontalPad, 6.0, horizontalPad, 8.0),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      // Server-side Search Bar (Immediately under global header)
                      TransportationSearchBar(
                        initialValue: provider.searchQuery,
                        onChanged: provider.onSearchChanged,
                        onClear: () => provider.onSearchChanged(''),
                      ),
                      const SizedBox(height: 10),

                      // Route Type Selector
                      TransportationRouteTypeSelector(
                        routeTypes: provider.routeTypes,
                        selectedRouteType: provider.selectedRouteType,
                        onRouteTypeSelected: provider.setRouteType,
                      ),
                      const SizedBox(height: 8),

                      // Transport Mode Selector
                      TransportationModeSelector(
                        modes: provider.modes,
                        selectedModeId: provider.selectedModeId,
                        onModeSelected: provider.setMode,
                      ),
                      const SizedBox(height: 12),

                      // Real Result Count Context Bar
                      if (!provider.isLoading && !provider.hasError) ...[
                        Row(
                          children: [
                            Expanded(
                              child: Text(
                                provider.totalCount == 1
                                    ? context.tr('transportation.results_count_singular')
                                    : (context.tr('transportation.results_count').isNotEmpty &&
                                            context.tr('transportation.results_count') != 'transportation.results_count'
                                        ? context.tr('transportation.results_count', {
                                            'count': provider.totalCount.toString(),
                                          })
                                        : (context.isRtl
                                            ? 'تم العثور على ${provider.totalCount} مسار نقل'
                                            : 'Found ${provider.totalCount} transit routes')),
                                style: TextStyle(
                                  fontFamily: 'Cairo',
                                  fontSize: 12,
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
                                icon: const Icon(Icons.refresh_rounded, size: 13),
                                label: Text(
                                  context.tr('transportation.reset_filters'),
                                  style: const TextStyle(
                                    fontFamily: 'Cairo',
                                    fontSize: 11.5,
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                                style: TextButton.styleFrom(
                                  foregroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                                  padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                  visualDensity: VisualDensity.compact,
                                ),
                              ),
                            ],
                          ],
                        ),
                        const SizedBox(height: 6),
                      ],
                    ],
                  ),
                ),
              ),

              // 3. Dynamic Body: Loading, Error, Empty, or Cards Grid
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
                      icon: Icons.directions_bus_outlined,
                      title: context.tr('empty_state.transport_title'),
                      subtitle: context.tr('empty_state.transport_desc'),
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
                          context.tr('transportation.reset_filters'),
                          style: const TextStyle(fontFamily: 'Cairo', fontWeight: FontWeight.w700),
                        ),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                          foregroundColor: isDark ? AppColors.darkSurface : Colors.white,
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                        ),
                      ),
                    ),
                  ),
                )
              else
                // Cards Grid/List based on Responsive Breakpoints
                SliverPadding(
                  padding: EdgeInsets.symmetric(horizontal: horizontalPad, vertical: 6.0),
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
                              separatorBuilder: (_, _) => const SizedBox(height: 12),
                              itemBuilder: (context, index) {
                                return TransportationCard(item: provider.items[index]);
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
                              mainAxisExtent: 440,
                            ),
                            itemBuilder: (context, index) {
                              return TransportationCard(item: provider.items[index]);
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
