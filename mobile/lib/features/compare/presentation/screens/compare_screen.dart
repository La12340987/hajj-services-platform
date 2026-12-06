import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/responsive/responsive_layout.dart';
import '../../../../core/widgets/hajjk_error_widget.dart';
import '../../../../core/widgets/hajjk_loader.dart';
import '../../../auth/presentation/controllers/auth_provider.dart';
import '../../../campaigns/data/models/campaign_details_model.dart';
import '../../../home/presentation/controllers/home_provider.dart';
import '../../../home/presentation/widgets/home_bottom_nav_bar.dart';
import '../../../home/presentation/widgets/home_header.dart';
import '../controllers/compare_provider.dart';
import '../widgets/compare_campaign_cards.dart';
import '../widgets/compare_empty_state.dart';
import '../widgets/compare_intro_banner.dart';
import '../widgets/compare_section.dart';
import '../widgets/compare_toolbar.dart';

/// Public Campaign Comparison Screen allowing pilgrims to compare 2 or 3 campaigns side-by-side
/// Features approved global header, compact emerald intro banner, toolbar, responsive campaign cards,
/// clear Deep Emerald column header badges, and structured neutral specification matrix.
class CompareScreen extends StatefulWidget {
  final List<int>? initialIds;

  const CompareScreen({
    super.key,
    this.initialIds,
  });

  @override
  State<CompareScreen> createState() => _CompareScreenState();
}

class _CompareScreenState extends State<CompareScreen> {
  @override
  void initState() {
    super.initState();

    WidgetsBinding.instance.addPostFrameCallback((_) {
      final compareProvider = context.read<CompareProvider>();
      final homeProvider = context.read<HomeProvider>();

      compareProvider.init(
        initialIds: widget.initialIds,
        seasonBadge: homeProvider.seasonBadge,
      );
    });
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final authProvider = context.watch<AuthProvider>();
    final homeProvider = context.watch<HomeProvider>();
    final provider = context.watch<CompareProvider>();
    final horizontalPad = ResponsiveBreakpoints.horizontalPadding(context);

    final seasonBadge = homeProvider.seasonBadge.isNotEmpty
        ? homeProvider.seasonBadge
        : provider.seasonBadge;

    return Scaffold(
      backgroundColor: isDark ? AppColors.darkBackground : AppColors.lightBackground,
      body: SafeArea(
        child: Column(
          children: [
            // 1. Approved Global Header (same as Home and Campaigns)
            HomeHeader(
              seasonBadge: seasonBadge,
              authProvider: authProvider,
            ),

            // 2. Scrollable comparison content
            Expanded(
              child: RefreshIndicator(
                onRefresh: () => provider.loadComparison(isRefresh: true),
                child: CustomScrollView(
                  physics: const AlwaysScrollableScrollPhysics(),
                  slivers: [
                    // Compare Intro Banner
                    const SliverToBoxAdapter(
                      child: ResponsiveContentWrapper(
                        maxWidth: 1200,
                        child: CompareIntroBanner(),
                      ),
                    ),

                    // Selected Campaigns Toolbar (when ready)
                    if (provider.isReady)
                      SliverToBoxAdapter(
                        child: ResponsiveContentWrapper(
                          maxWidth: 1200,
                          child: CompareToolbar(provider: provider),
                        ),
                      ),

                    // Loading indicator
                    if (provider.isLoading)
                      const SliverFillRemaining(
                        hasScrollBody: false,
                        child: Center(child: HajjkLoader()),
                      )
                    // Error state
                    else if (provider.hasError)
                      SliverFillRemaining(
                        hasScrollBody: false,
                        child: Center(
                          child: HajjkErrorWidget(
                            message: context.tr(provider.errorTranslationKey ?? 'errors.unknown'),
                            onRetry: () => provider.loadComparison(),
                          ),
                        ),
                      )
                    // Empty selection state (fewer than 2 campaigns selected or returned)
                    else if (provider.isEmpty)
                      const SliverFillRemaining(
                        hasScrollBody: false,
                        child: CompareEmptyState(),
                      )
                    // Comparison Table Body
                    else ...[
                      const SliverToBoxAdapter(
                        child: SizedBox(height: 8),
                      ),

                      // Cross-Season Informational Warning Banner
                      if (provider.isCrossSeason)
                        SliverPadding(
                          padding: EdgeInsets.fromLTRB(horizontalPad, 0, horizontalPad, 10),
                          sliver: SliverToBoxAdapter(
                            child: ResponsiveContentWrapper(
                              maxWidth: 1200,
                              child: Container(
                                key: const Key('compare_cross_season_banner'),
                                padding: const EdgeInsets.all(12),
                                decoration: BoxDecoration(
                                  color: Colors.amber.shade50.withValues(alpha: isDark ? 0.1 : 0.95),
                                  borderRadius: BorderRadius.circular(12),
                                  border: Border.all(
                                    color: Colors.amber.shade700.withValues(alpha: isDark ? 0.45 : 0.6),
                                  ),
                                ),
                                child: Row(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Icon(Icons.history_rounded, size: 20, color: Colors.amber.shade800),
                                    const SizedBox(width: 10),
                                    Expanded(
                                      child: Text(
                                        provider.crossSeasonNotice(Localizations.localeOf(context).languageCode) ??
                                            context.tr('historical.cross_season_notice'),
                                        style: TextStyle(
                                          fontFamily: 'Cairo',
                                          fontSize: 12,
                                          fontWeight: FontWeight.w700,
                                          height: 1.45,
                                          color: isDark ? Colors.amber.shade200 : Colors.amber.shade900,
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ),
                          ),
                        ),

                      // Selected Campaign Summary Cards
                      SliverPadding(
                        padding: EdgeInsets.symmetric(horizontal: horizontalPad),
                        sliver: SliverToBoxAdapter(
                          child: ResponsiveContentWrapper(
                            maxWidth: 1200,
                            child: CompareCampaignCards(
                              campaigns: provider.campaigns,
                              provider: provider,
                            ),
                          ),
                        ),
                      ),

                      // Deep Emerald Matrix Column Header Badges
                      SliverPadding(
                        padding: EdgeInsets.symmetric(horizontal: horizontalPad),
                        sliver: SliverToBoxAdapter(
                          child: ResponsiveContentWrapper(
                            maxWidth: 1200,
                            child: _CompareMatrixHeaders(campaigns: provider.campaigns),
                          ),
                        ),
                      ),

                      // Comparison Specification Sections
                      SliverPadding(
                        padding: EdgeInsets.symmetric(horizontal: horizontalPad),
                        sliver: SliverToBoxAdapter(
                          child: ResponsiveContentWrapper(
                            maxWidth: 1200,
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.stretch,
                              children: [
                                // 1. Pricing Section
                                CompareSectionBuilders.buildPricingSection(
                                  context: context,
                                  campaigns: provider.campaigns,
                                  highlightDifferences: provider.highlightDifferences,
                                ),

                                // 2. Trust & Provenance Section
                                CompareSectionBuilders.buildTrustSection(
                                  context: context,
                                  campaigns: provider.campaigns,
                                  highlightDifferences: provider.highlightDifferences,
                                ),

                                // 3. Basic & Location Information Section
                                CompareSectionBuilders.buildGeneralSection(
                                  context: context,
                                  campaigns: provider.campaigns,
                                  highlightDifferences: provider.highlightDifferences,
                                ),

                                // 4. Accommodations Section
                                CompareSectionBuilders.buildHousingSection(
                                  context: context,
                                  campaigns: provider.campaigns,
                                  highlightDifferences: provider.highlightDifferences,
                                ),

                                // 5. Transportation Section
                                CompareSectionBuilders.buildTransportationSection(
                                  context: context,
                                  campaigns: provider.campaigns,
                                  highlightDifferences: provider.highlightDifferences,
                                ),

                                // 6. Catering & Meals Section
                                CompareSectionBuilders.buildMealsSection(
                                  context: context,
                                  campaigns: provider.campaigns,
                                  highlightDifferences: provider.highlightDifferences,
                                ),

                                // 7. Additional Services Matrix Section
                                CompareSectionBuilders.buildServicesSection(
                                  context: context,
                                  campaigns: provider.campaigns,
                                  highlightDifferences: provider.highlightDifferences,
                                ),

                                // 8. Official Registration & Contact Section
                                CompareSectionBuilders.buildRegistrationSection(
                                  context: context,
                                  campaigns: provider.campaigns,
                                  highlightDifferences: provider.highlightDifferences,
                                ),

                                const SizedBox(height: 24),
                              ],
                            ),
                          ),
                        ),
                      ),
                    ],
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
      bottomNavigationBar: HomeBottomNavBar(
        currentIndex: 2,
        authProvider: authProvider,
      ),
    );
  }
}

/// Column Header Badges with Deep Emerald background identifying each column
class _CompareMatrixHeaders extends StatelessWidget {
  final List<CampaignDetailsModel> campaigns;

  const _CompareMatrixHeaders({required this.campaigns});

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final isRtl = context.isRtl;

    return Container(
      margin: const EdgeInsets.only(top: 8, bottom: 8),
      child: Row(
        children: [
          for (int i = 0; i < campaigns.length; i++) ...[
            if (i > 0) const SizedBox(width: 8),
            Expanded(
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 6),
                decoration: BoxDecoration(
                  color: isDark ? AppColors.darkEmerald : AppColors.deepEmerald,
                  borderRadius: BorderRadius.circular(8),
                  border: Border.all(
                    color: AppColors.gold.withValues(alpha: 0.4),
                    width: 1,
                  ),
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withValues(alpha: isDark ? 0.25 : 0.05),
                      blurRadius: 4,
                      offset: const Offset(0, 1),
                    ),
                  ],
                ),
                child: Center(
                  child: Text(
                    isRtl ? 'الحملة ${i + 1}' : 'Campaign ${i + 1}',
                    style: const TextStyle(
                      fontFamily: 'Cairo',
                      fontSize: 11,
                      fontWeight: FontWeight.bold,
                      color: Colors.white,
                    ),
                  ),
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }
}
