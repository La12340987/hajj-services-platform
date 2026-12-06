import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/responsive/responsive_layout.dart';
import '../../../../core/widgets/hajjk_empty_state.dart';
import '../../../../core/widgets/hajjk_error_widget.dart';
import '../../../../core/widgets/hajjk_loader.dart';
import '../../../auth/presentation/controllers/auth_provider.dart';
import '../../../favorites/data/favorites_repository.dart';
import '../../../favorites/presentation/controllers/favorites_provider.dart';
import '../../../home/presentation/controllers/home_provider.dart';
import '../../../home/presentation/widgets/home_header.dart';
import '../../data/campaign_repository.dart';
import '../../data/models/campaign_model.dart';
import '../controllers/campaign_catalog_provider.dart';
import '../controllers/campaign_details_provider.dart';
import '../widgets/details_bottom_action_bar.dart';
import '../widgets/details_company_profile_section.dart';
import '../widgets/details_hero_header.dart';
import '../widgets/details_housing_section.dart';
import '../widgets/details_meals_section.dart';
import '../widgets/details_overview_section.dart';
import '../widgets/details_services_section.dart';
import '../widgets/details_transport_section.dart';
import '../widgets/details_trust_card.dart';
import '../widgets/details_trust_provenance_section.dart';
import '../widgets/details_reviews_section.dart';

/// Hajjk Public Campaign Details Screen
/// High-density informational hub presenting comprehensive verified campaign specifications
/// Features:
/// - Shared compact Global Header (Home style, NO hero, NO extra title)
/// - Compact cover card with real media overlays
/// - Campaign identity & unified Key Summary Card (Price, Permit, Verification)
/// - Reusable information section cards (Overview, Accommodation, Transport, Meals, Services, Verification)
/// - Compact bottom action bar
class CampaignDetailsScreen extends StatefulWidget {
  final int campaignId;
  final String? slug;
  final CampaignModel? initialPlaceholder;

  const CampaignDetailsScreen({
    super.key,
    required this.campaignId,
    this.slug,
    this.initialPlaceholder,
  });

  @override
  State<CampaignDetailsScreen> createState() => _CampaignDetailsScreenState();
}

class _CampaignDetailsScreenState extends State<CampaignDetailsScreen> {
  late final CampaignDetailsProvider _provider;

  @override
  void initState() {
    super.initState();
    _provider = CampaignDetailsProvider(
      campaignRepository: context.read<CampaignRepository>(),
      campaignId: widget.campaignId,
      slug: widget.slug,
      initialPlaceholder: widget.initialPlaceholder,
    );

    // Initial canonical load
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _loadData();
    });
  }

  void _loadData({bool isRefresh = false}) {
    final authProvider = context.read<AuthProvider>();
    final favoritesRepo = context.read<FavoritesRepository>();
    try {
      final favoritesProvider = context.read<FavoritesProvider>();
      _provider.attachFavoritesProvider(favoritesProvider);
    } catch (_) {
      // Non-blocking fallback for widget tests without FavoritesProvider
    }

    CampaignCatalogProvider? catalogProvider;
    try {
      catalogProvider = context.read<CampaignCatalogProvider>();
    } catch (_) {
      // Graceful fallback if opened from a route without catalog provider
    }

    _provider.loadDetails(
      isRefresh: isRefresh,
      favoritesRepo: favoritesRepo,
      isAuthenticated: authProvider.isAuthenticated,
      currentCompareIds: catalogProvider?.selectedCompareIds,
    );
  }

  @override
  void dispose() {
    _provider.dispose();
    super.dispose();
  }

  void _onFavoriteTap(BuildContext context) async {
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
      Navigator.of(context).pushNamed(AppRoutes.login);
      return;
    }

    FavoritesProvider? favProvider;
    try {
      favProvider = context.read<FavoritesProvider>();
    } catch (_) {}

    final summary = _provider.details?.toCampaignModel() ?? _provider.placeholderCampaign;
    if (favProvider != null) {
      await favProvider.toggleFavorite(
        campaignId: widget.campaignId,
        campaignSummary: summary,
      );
    } else {
      final favoritesRepo = context.read<FavoritesRepository>();
      await _provider.toggleFavorite(
        isAuthenticated: true,
        favoritesRepo: favoritesRepo,
      );
    }
  }

  void _onCompareTap(BuildContext context) {
    CampaignCatalogProvider? catalogProvider;
    try {
      catalogProvider = context.read<CampaignCatalogProvider>();
    } catch (_) {
      catalogProvider = null;
    }

    if (catalogProvider == null) {
      return;
    }

    final allowed = catalogProvider.toggleCompare(widget.campaignId);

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
    } else {
      _provider.setCompared(catalogProvider.isCampaignCompared(widget.campaignId));
    }
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final isTablet = ResponsiveBreakpoints.isTablet(context);
    final authProvider = context.watch<AuthProvider>();
    final homeProvider = context.watch<HomeProvider>();
    final seasonBadge = homeProvider.seasonBadge;

    return ChangeNotifierProvider<CampaignDetailsProvider>.value(
      value: _provider,
      child: Consumer<CampaignDetailsProvider>(
        builder: (context, provider, _) {
          final details = provider.details;
          FavoritesProvider? favProvider;
          try {
            favProvider = context.watch<FavoritesProvider>();
          } catch (_) {
            // Non-blocking fallback for widget tests without FavoritesProvider
          }
          final isFavorited = favProvider?.isFavorited(widget.campaignId) ?? provider.isFavorited;

          return Scaffold(
            backgroundColor: isDark ? AppColors.darkBackground : AppColors.lightBackground,
            body: SafeArea(
              child: Column(
                children: [
                  // 1. Shared Global Header (Home style, NO hero, NO extra title)
                  HomeHeader(
                    seasonBadge: seasonBadge,
                    authProvider: authProvider,
                  ),

                  // 2. Main Details Scrollable Body
                  Expanded(
                    child: _buildBody(context, isDark, provider, isTablet, isFavorited),
                  ),
                ],
              ),
            ),
            bottomNavigationBar: details != null
                ? DetailsBottomActionBar(
                    details: details,
                    isFavorited: isFavorited,
                    isCompared: provider.isCompared,
                    onFavoriteTap: () => _onFavoriteTap(context),
                    onCompareTap: () => _onCompareTap(context),
                  )
                : null,
          );
        },
      ),
    );
  }

  Widget _buildBody(
    BuildContext context,
    bool isDark,
    CampaignDetailsProvider provider,
    bool isTablet,
    bool isFavorited,
  ) {
    // State 1: Initial Loading
    if (provider.isLoading && provider.details == null) {
      return const Center(child: HajjkLoader());
    }

    // State 2: Not Found / Unpublished (404)
    if (provider.isNotFound || (provider.details == null && !provider.hasError)) {
      return Center(
        child: SingleChildScrollView(
          physics: const AlwaysScrollableScrollPhysics(),
          child: HajjkEmptyState(
            title: context.tr('catalog.not_found'),
            subtitle: context.tr('empty_state.campaigns_desc'),
            icon: Icons.campaign_outlined,
            action: ElevatedButton.icon(
              onPressed: () => Navigator.of(context).pop(),
              icon: const Icon(Icons.arrow_back_rounded, size: 16),
              label: Text(context.tr('details.back')),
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

    // State 3: Generic / Network / Server Error
    if (provider.hasError && provider.details == null) {
      return Center(
        child: SingleChildScrollView(
          physics: const AlwaysScrollableScrollPhysics(),
          child: HajjkErrorWidget(
            message: context.tr(provider.errorTranslationKey!),
            onRetry: () => _loadData(),
          ),
        ),
      );
    }

    final details = provider.details!;

    // State 4: Loaded Details
    return RefreshIndicator(
      onRefresh: () async => _loadData(isRefresh: true),
      color: isDark ? AppColors.gold : AppColors.deepEmerald,
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        child: ResponsiveContentWrapper(
          maxWidth: 1080,
          child: Padding(
            padding: EdgeInsets.symmetric(
              horizontal: isTablet ? 24 : 0,
              vertical: isTablet ? 12 : 4,
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // Historical Season Notice Banner
                if (details.isHistorical) ...[
                  Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
                    child: Container(
                      padding: const EdgeInsets.all(14),
                      decoration: BoxDecoration(
                        color: Colors.amber.shade50.withValues(alpha: isDark ? 0.08 : 0.95),
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(
                          color: Colors.amber.shade700.withValues(alpha: isDark ? 0.4 : 0.6),
                        ),
                      ),
                      child: Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Icon(Icons.history_rounded, size: 22, color: Colors.amber.shade800),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  context.tr('historical.campaign_notice_title'),
                                  style: TextStyle(
                                    fontFamily: 'Cairo',
                                    fontSize: 13,
                                    fontWeight: FontWeight.w800,
                                    color: isDark ? Colors.amber.shade300 : Colors.amber.shade900,
                                  ),
                                ),
                                const SizedBox(height: 3),
                                Text(
                                  details.historicalNotice ?? context.tr('historical.campaign_notice'),
                                  style: TextStyle(
                                    fontFamily: 'Cairo',
                                    fontSize: 11.5,
                                    height: 1.4,
                                    color: isDark ? Colors.white70 : Colors.black87,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ],

                // 1. Cover Card, Identity, and Unified Key Summary Card
                DetailsHeroHeader(
                  details: details,
                  isFavorited: isFavorited,
                  isCompared: provider.isCompared,
                  onFavoriteTap: () => _onFavoriteTap(context),
                  onCompareTap: () => _onCompareTap(context),
                ),

                // 2. Trust Verification Badge Overview
                DetailsTrustCard(details: details),

                // 3. Company Profile & Participation History
                DetailsCompanyProfileSection(details: details),

                // 4. Overview & Official Contacts
                DetailsOverviewSection(details: details),

                // 4. Accommodation Logistics
                DetailsHousingSection(housing: details.housing),

                // 5. Transportation Logistics
                DetailsTransportSection(transportation: details.transportation),

                // 6. Meals & Catering Logistics
                DetailsMealsSection(meals: details.meals),

                // 7. Additional Services
                DetailsServicesSection(services: details.services),

                // 8. Field-level Provenance Verification & Transparency
                DetailsTrustProvenanceSection(details: details),

                // 9. Approved Pilgrim Reviews & Ratings
                DetailsReviewsSection(campaignId: details.id),

                const SizedBox(height: 24),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
