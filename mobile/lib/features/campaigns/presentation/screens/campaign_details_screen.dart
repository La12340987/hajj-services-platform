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
import '../../data/campaign_repository.dart';
import '../../data/models/campaign_model.dart';
import '../controllers/campaign_catalog_provider.dart';
import '../controllers/campaign_details_provider.dart';
import '../widgets/details_bottom_action_bar.dart';
import '../widgets/details_hero_header.dart';
import '../widgets/details_housing_section.dart';
import '../widgets/details_meals_section.dart';
import '../widgets/details_overview_section.dart';
import '../widgets/details_services_section.dart';
import '../widgets/details_transport_section.dart';
import '../widgets/details_trust_card.dart';
import '../widgets/details_trust_provenance_section.dart';

/// Hajjk Public Campaign Details Screen
/// High-density informational hub presenting comprehensive verified campaign specifications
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

    final favoritesRepo = context.read<FavoritesRepository>();
    await _provider.toggleFavorite(
      isAuthenticated: true,
      favoritesRepo: favoritesRepo,
    );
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

    return ChangeNotifierProvider<CampaignDetailsProvider>.value(
      value: _provider,
      child: Consumer<CampaignDetailsProvider>(
        builder: (context, provider, _) {
          final details = provider.details;

          return Scaffold(
            backgroundColor: isDark ? AppColors.darkBackground : AppColors.lightBackground,
            appBar: AppBar(
              backgroundColor: isDark ? AppColors.darkSurface : AppColors.lightSurface,
              elevation: 0,
              leading: IconButton(
                icon: const Icon(Icons.arrow_back_rounded),
                color: isDark ? AppColors.gold : AppColors.deepEmerald,
                onPressed: () => Navigator.of(context).pop(),
                tooltip: context.tr('details.back'),
              ),
              title: Text(
                context.tr('details.title'),
                style: TextStyle(
                  fontFamily: 'Cairo',
                  fontSize: 16,
                  fontWeight: FontWeight.w800,
                  color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                ),
              ),
              actions: [
                if (details != null) ...[
                  // Favorite Action Button in AppBar
                  IconButton(
                    icon: Icon(
                      provider.isFavorited ? Icons.favorite_rounded : Icons.favorite_border_rounded,
                      color: provider.isFavorited ? Colors.redAccent : (isDark ? AppColors.gold : AppColors.deepEmerald),
                    ),
                    onPressed: () => _onFavoriteTap(context),
                  ),
                  // Compare Action Button in AppBar
                  IconButton(
                    icon: Icon(
                      Icons.balance_rounded,
                      color: provider.isCompared
                          ? (isDark ? AppColors.gold : AppColors.deepEmerald)
                          : (isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted),
                    ),
                    onPressed: () => _onCompareTap(context),
                  ),
                ],
              ],
            ),
            body: SafeArea(
              top: false,
              bottom: details == null,
              child: _buildBody(context, isDark, provider, isTablet),
            ),
            bottomNavigationBar: details != null
                ? DetailsBottomActionBar(
                    details: details,
                    isFavorited: provider.isFavorited,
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
              vertical: isTablet ? 16 : 0,
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // 1. Hero Identity & Price Summary
                DetailsHeroHeader(details: details),

                // 2. Trust Verification Badge Overview
                DetailsTrustCard(details: details),

                // 3. Overview & Official Contacts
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

                const SizedBox(height: 32),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
