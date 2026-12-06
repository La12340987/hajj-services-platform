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
import '../controllers/services_provider.dart';
import '../widgets/campaign_service_card.dart';
import '../widgets/master_service_card.dart';
import '../widgets/services_category_selector.dart';
import '../widgets/services_header.dart';
import '../widgets/services_search_bar.dart';

/// Public Additional Services Discovery Screen across published Hajj campaigns
class ServicesScreen extends StatefulWidget {
  const ServicesScreen({super.key});

  @override
  State<ServicesScreen> createState() => _ServicesScreenState();
}

class _ServicesScreenState extends State<ServicesScreen> {
  final ScrollController _scrollController = ScrollController();

  @override
  void initState() {
    super.initState();

    // Initial load after first frame
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final provider = context.read<ServicesProvider>();
      final homeProvider = context.read<HomeProvider>();
      provider.init(seasonBadge: homeProvider.seasonBadge);
    });
  }

  @override
  void dispose() {
    _scrollController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final authProvider = context.watch<AuthProvider>();
    final provider = context.watch<ServicesProvider>();
    final horizontalPad = ResponsiveBreakpoints.horizontalPadding(context);

    return Scaffold(
      backgroundColor: isDark ? AppColors.darkBackground : AppColors.lightBackground,
      body: SafeArea(
        child: RefreshIndicator(
          onRefresh: () => provider.loadServices(isRefresh: true),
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
                      ServicesHeader(seasonBadge: provider.seasonBadge),

                      // 2. Server-side Search Bar
                      ServicesSearchBar(
                        initialValue: provider.searchQuery,
                        onChanged: provider.onSearchChanged,
                        onClear: () => provider.onSearchChanged(''),
                      ),
                      const SizedBox(height: 12),

                      // 3. Category Filter Selector (All + Backend Categories)
                      ServicesCategorySelector(
                        categories: provider.categories,
                        selectedCategory: provider.selectedCategory,
                        onCategorySelected: provider.setCategory,
                      ),
                      const SizedBox(height: 14),

                      // 4. Result Count Context Bar & Reset Filters
                      if (!provider.isLoading && !provider.hasError) ...[
                        Row(
                          children: [
                            Expanded(
                              child: Text(
                                provider.services.length == 1
                                    ? context.tr('services.results_count_singular')
                                    : context.tr('services.results_count', {
                                        'count': provider.services.length.toString(),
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
                                  context.tr('services.reset_filters'),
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
                      onRetry: () => provider.loadServices(isRefresh: false),
                    ),
                  ),
                )
              else if (provider.isEmptyCatalog)
                SliverFillRemaining(
                  hasScrollBody: false,
                  child: Center(
                    child: HajjkEmptyState(
                      icon: Icons.miscellaneous_services_outlined,
                      title: context.tr('empty_state.services_title'),
                      subtitle: context.tr('empty_state.services_desc'),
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
                          context.tr('services.reset_filters'),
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
              else ...[
                // Master Services Section
                SliverPadding(
                  padding: EdgeInsets.symmetric(horizontal: horizontalPad, vertical: 4.0),
                  sliver: SliverToBoxAdapter(
                    child: ResponsiveContentWrapper(
                      child: LayoutBuilder(
                        builder: (context, constraints) {
                          final width = constraints.maxWidth;
                          final int columns = width >= 840
                              ? 3
                              : width >= 480
                                  ? 2
                                  : 1;

                          if (columns == 1) {
                            return ListView.separated(
                              shrinkWrap: true,
                              physics: const NeverScrollableScrollPhysics(),
                              itemCount: provider.services.length,
                              separatorBuilder: (_, _) => const SizedBox(height: 10),
                              itemBuilder: (context, index) {
                                final service = provider.services[index];
                                final isSelected = provider.selectedServiceId == service.id;
                                final count = provider.campaignServices
                                    .where((cs) => cs.serviceId == service.id)
                                    .length;
                                return MasterServiceCard(
                                  service: service,
                                  isSelected: isSelected,
                                  providingCampaignsCount: count,
                                  onTap: () => provider.selectService(service.id),
                                );
                              },
                            );
                          }

                          return GridView.builder(
                            shrinkWrap: true,
                            physics: const NeverScrollableScrollPhysics(),
                            itemCount: provider.services.length,
                            gridDelegate: SliverGridDelegateWithFixedCrossAxisCount(
                              crossAxisCount: columns,
                              crossAxisSpacing: 10,
                              mainAxisSpacing: 10,
                              mainAxisExtent: 150,
                            ),
                            itemBuilder: (context, index) {
                              final service = provider.services[index];
                              final isSelected = provider.selectedServiceId == service.id;
                              final count = provider.campaignServices
                                  .where((cs) => cs.serviceId == service.id)
                                  .length;
                              return MasterServiceCard(
                                service: service,
                                isSelected: isSelected,
                                providingCampaignsCount: count,
                                onTap: () => provider.selectService(service.id),
                              );
                            },
                          );
                        },
                      ),
                    ),
                  ),
                ),

                // Section Divider & Heading for Providing Campaigns
                SliverToBoxAdapter(
                  child: ResponsiveContentWrapper(
                    padding: EdgeInsets.fromLTRB(horizontalPad, 20.0, horizontalPad, 8.0),
                    child: Row(
                      children: [
                        Icon(
                          Icons.campaign_outlined,
                          size: 20,
                          color: isDark ? AppColors.gold : AppColors.deepEmerald,
                        ),
                        const SizedBox(width: 8),
                        Expanded(
                          child: Text(
                            context.tr('services.providing_campaigns'),
                            style: theme.textTheme.titleMedium?.copyWith(
                              fontWeight: FontWeight.w800,
                              color: isDark ? AppColors.darkTextPrimary : AppColors.deepEmerald,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),

                // Campaign Offerings List or Empty Providing Campaigns Notice
                if (provider.activeCampaignOfferings.isEmpty)
                  SliverToBoxAdapter(
                    child: ResponsiveContentWrapper(
                      padding: EdgeInsets.symmetric(horizontal: horizontalPad, vertical: 16.0),
                      child: Container(
                        padding: const EdgeInsets.all(20),
                        decoration: BoxDecoration(
                          color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(
                            color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                            width: 1,
                          ),
                        ),
                        child: Center(
                          child: Column(
                            children: [
                              Icon(
                                Icons.info_outline_rounded,
                                size: 32,
                                color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                              ),
                              const SizedBox(height: 8),
                              Text(
                                context.tr('services.no_providing_campaigns'),
                                style: TextStyle(
                                  fontFamily: 'Cairo',
                                  fontSize: 13,
                                  color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                                ),
                                textAlign: TextAlign.center,
                              ),
                            ],
                          ),
                        ),
                      ),
                    ),
                  )
                else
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

                            final offerings = provider.activeCampaignOfferings;

                            if (columns == 1) {
                              return ListView.separated(
                                shrinkWrap: true,
                                physics: const NeverScrollableScrollPhysics(),
                                itemCount: offerings.length,
                                separatorBuilder: (_, _) => const SizedBox(height: 14),
                                itemBuilder: (context, index) {
                                  return CampaignServiceCard(item: offerings[index]);
                                },
                              );
                            }

                            return GridView.builder(
                              shrinkWrap: true,
                              physics: const NeverScrollableScrollPhysics(),
                              itemCount: offerings.length,
                              gridDelegate: SliverGridDelegateWithFixedCrossAxisCount(
                                crossAxisCount: columns,
                                crossAxisSpacing: 14,
                                mainAxisSpacing: 14,
                                mainAxisExtent: 380,
                              ),
                              itemBuilder: (context, index) {
                                return CampaignServiceCard(item: offerings[index]);
                              },
                            );
                          },
                        ),
                      ),
                    ),
                  ),

                const SliverToBoxAdapter(
                  child: SizedBox(height: 24),
                ),
              ],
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

