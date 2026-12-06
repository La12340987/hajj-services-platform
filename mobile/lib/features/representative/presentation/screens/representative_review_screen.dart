import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../auth/presentation/controllers/auth_provider.dart';
import '../../data/models/representative_dashboard_model.dart';
import '../controllers/representative_dashboard_provider.dart';
import '../controllers/representative_review_provider.dart';
import '../widgets/representative_bottom_nav_bar.dart';
import '../widgets/representative_header.dart';
import '../widgets/representative_review_card.dart';

/// Campaign Representative — Review & Status Tracking Screen (المراجعة)
/// Redesign using the exact approved card style and layout grammar of My Campaigns (حملاتي).
/// STRICT RULES:
/// - NO HERO SECTION
/// - NO SEARCH BAR
/// - Exactly 4 Review KPI cards (Approved, Under Review, Changes Requested, Rejected)
/// - 2 review cards per row on all phone widths (320dp–480dp+)
/// - Representative Bottom Navigation Bar (index 3: المراجعة active)
class RepresentativeReviewScreen extends StatefulWidget {
  final List<RepresentativeCampaignItemModel>? initialCampaigns;
  final RepresentativeKpiModel? initialKpis;
  final void Function(RepresentativeCampaignItemModel campaign)? onEditCampaign;

  const RepresentativeReviewScreen({
    super.key,
    this.initialCampaigns,
    this.initialKpis,
    this.onEditCampaign,
  });

  @override
  State<RepresentativeReviewScreen> createState() => _RepresentativeReviewScreenState();
}

class _RepresentativeReviewScreenState extends State<RepresentativeReviewScreen> {
  String _localStatus = 'all';
  String? _localSeason;
  String _localSort = 'updated_desc';

  bool get _isFixtureMode => widget.initialCampaigns != null;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!_isFixtureMode) {
        context.read<RepresentativeReviewProvider?>()?.loadReviews(refresh: true);
        context.read<AuthProvider?>()?.refreshProfile(silent: true);
      }
    });
  }

  void _resetLocalFilters() {
    setState(() {
      _localStatus = 'all';
      _localSeason = null;
      _localSort = 'updated_desc';
    });
  }

  List<RepresentativeCampaignItemModel> _filterLocalCampaigns(
    List<RepresentativeCampaignItemModel> source,
    String langCode,
  ) {
    // Only review-workflow relevant statuses
    var filtered = source.where((c) => c.isReviewRelevant).toList();

    if (_localStatus != 'all') {
      filtered = filtered.where((c) => c.normalizedReviewStatus == _localStatus).toList();
    }

    if (_localSeason != null && _localSeason != 'all') {
      filtered = filtered.where((c) => (c.seasonYear ?? '').contains(_localSeason!)).toList();
    }

    final sorted = List<RepresentativeCampaignItemModel>.from(filtered);
    switch (_localSort) {
      case 'updated_asc':
        sorted.sort((a, b) => a.id.compareTo(b.id));
        break;
      case 'price_desc':
        sorted.sort((a, b) => (b.price ?? 0.0).compareTo(a.price ?? 0.0));
        break;
      case 'price_asc':
        sorted.sort((a, b) => (a.price ?? double.infinity).compareTo(b.price ?? double.infinity));
        break;
      case 'name_asc':
        sorted.sort((a, b) => a.localizedName(langCode).compareTo(b.localizedName(langCode)));
        break;
      case 'updated_desc':
      default:
        sorted.sort((a, b) => b.id.compareTo(a.id));
        break;
    }
    return sorted;
  }

  RepresentativeKpiModel _computeLocalKpis(List<RepresentativeCampaignItemModel> source) {
    if (widget.initialKpis != null) return widget.initialKpis!;
    final relevant = source.where((c) => c.isReviewRelevant).toList();
    return RepresentativeKpiModel(
      total: relevant.length,
      approved: relevant.where((c) => c.normalizedReviewStatus == 'approved').length,
      underReview: relevant.where((c) => c.normalizedReviewStatus == 'under_review').length,
      changesRequested: relevant.where((c) => c.normalizedReviewStatus == 'changes_requested').length,
      rejected: relevant.where((c) => c.normalizedReviewStatus == 'rejected').length,
    );
  }

  void _openEditWizard(BuildContext context, RepresentativeCampaignItemModel campaign) {
    if (widget.onEditCampaign != null) {
      widget.onEditCampaign!(campaign);
      return;
    }

    final isDark = Theme.of(context).brightness == Brightness.dark;
    final isRtl = context.isRtl;
    final langCode = Localizations.localeOf(context).languageCode;

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 22),
        decoration: BoxDecoration(
          color: isDark ? AppColors.darkSurface : Colors.white,
          borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withValues(alpha: isDark ? 0.35 : 0.08),
              blurRadius: 20,
              offset: const Offset(0, -4),
            ),
          ],
        ),
        child: SafeArea(
          top: false,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Center(
                child: Container(
                  width: 44,
                  height: 4,
                  decoration: BoxDecoration(
                    color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ),
              const SizedBox(height: 16),
              Row(
                children: [
                  Container(
                    padding: const EdgeInsets.all(10),
                    decoration: BoxDecoration(
                      color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Icon(
                      Icons.edit_document,
                      size: 22,
                      color: isDark ? AppColors.gold : AppColors.deepEmerald,
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          isRtl ? 'استكمال تعديلات الحملة' : 'Complete Campaign Modifications',
                          style: TextStyle(
                            fontFamily: 'Cairo',
                            fontSize: 15.5,
                            fontWeight: FontWeight.bold,
                            color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                          ),
                        ),
                        Text(
                          campaign.localizedName(langCode),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                            fontFamily: 'Cairo',
                            fontSize: 12,
                            color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
              if (campaign.hasReviewNotes) ...[
                const SizedBox(height: 12),
                Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: const Color(0xFFE11D48).withValues(alpha: isDark ? 0.16 : 0.08),
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(
                      color: const Color(0xFFE11D48).withValues(alpha: 0.28),
                    ),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        isRtl ? 'ملاحظات الإدارة المطلوب تعديلها:' : 'Requested Changes:',
                        style: const TextStyle(
                          fontFamily: 'Cairo',
                          fontSize: 11.5,
                          fontWeight: FontWeight.w700,
                          color: Color(0xFFE11D48),
                        ),
                      ),
                      const SizedBox(height: 3),
                      Text(
                        campaign.reviewNotes!,
                        style: TextStyle(
                          fontFamily: 'Cairo',
                          fontSize: 12,
                          color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
              const SizedBox(height: 14),
              _buildWizardStep(1, isRtl ? 'البيانات الأساسية والتصريح' : 'Basic Info & Permit', Icons.info_outline_rounded, isDark, prefill: campaign.localizedName(langCode)),
              _buildWizardStep(2, isRtl ? 'الباقات والأسعار' : 'Packages & Pricing', Icons.monetization_on_outlined, isDark, prefill: campaign.formattedPrice(isRtl)),
              _buildWizardStep(3, isRtl ? 'السكن والإقامة' : 'Accommodation', Icons.hotel_outlined, isDark),
              _buildWizardStep(4, isRtl ? 'النقل والتفويج' : 'Transportation', Icons.directions_bus_outlined, isDark, prefill: campaign.location),
              _buildWizardStep(5, isRtl ? 'الوجبات والإعاشة' : 'Meals & Catering', Icons.restaurant_outlined, isDark),
              _buildWizardStep(6, isRtl ? 'الخدمات الإضافية والمستندات' : 'Additional Services & Documents', Icons.folder_shared_outlined, isDark),
              _buildWizardStep(7, isRtl ? 'المراجعة وإعادة الإرسال' : 'Review & Resubmit', Icons.verified_outlined, isDark),
              const SizedBox(height: 16),
              SizedBox(
                height: 44,
                child: ElevatedButton.icon(
                  onPressed: () {
                    Navigator.of(ctx).pop();
                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(
                        content: Text(
                          isRtl
                              ? 'فتح معالج التعديل لحملة "${campaign.localizedName('ar')}" بالبيانات المحفوظة...'
                              : 'Opening 7-step edit wizard for "${campaign.localizedName('en')}"...',
                          style: const TextStyle(fontFamily: 'Cairo'),
                        ),
                        backgroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                      ),
                    );
                  },
                  icon: const Icon(Icons.edit_rounded, size: 18),
                  label: Text(
                    isRtl ? 'متابعة التعديل وإعادة الإرسال' : 'Continue Editing',
                    style: const TextStyle(fontFamily: 'Cairo', fontWeight: FontWeight.bold),
                  ),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                    foregroundColor: isDark ? AppColors.darkSurface : Colors.white,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildWizardStep(int numStep, String title, IconData icon, bool isDark, {String? prefill}) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 3.5),
      child: Row(
        children: [
          Container(
            width: 21,
            height: 21,
            decoration: BoxDecoration(
              color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.14),
              shape: BoxShape.circle,
            ),
            alignment: Alignment.center,
            child: Text(
              '$numStep',
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 10.5,
                fontWeight: FontWeight.bold,
                color: isDark ? AppColors.gold : AppColors.deepEmerald,
              ),
            ),
          ),
          const SizedBox(width: 9),
          Icon(icon, size: 15, color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary),
          const SizedBox(width: 7),
          Expanded(
            child: Text(
              title,
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 12,
                fontWeight: FontWeight.w600,
                color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
              ),
            ),
          ),
          if (prefill != null && prefill.isNotEmpty)
            Flexible(
              child: Text(
                prefill,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: TextStyle(
                  fontFamily: 'Cairo',
                  fontSize: 11,
                  color: isDark ? AppColors.gold : AppColors.deepEmerald,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ),
        ],
      ),
    );
  }

  void _showReviewNotesSheet(BuildContext context, RepresentativeCampaignItemModel campaign) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final isRtl = context.isRtl;
    final langCode = Localizations.localeOf(context).languageCode;
    final isChangesReq = campaign.rawStatus == 'changes_requested';

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 22),
        decoration: BoxDecoration(
          color: isDark ? AppColors.darkSurface : Colors.white,
          borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
        ),
        child: SafeArea(
          top: false,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Center(
                child: Container(
                  width: 44,
                  height: 4,
                  decoration: BoxDecoration(
                    color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ),
              const SizedBox(height: 16),
              Row(
                children: [
                  Icon(
                    Icons.rate_review_rounded,
                    size: 22,
                    color: isDark ? AppColors.gold : AppColors.deepEmerald,
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      isRtl ? 'ملاحظات المراجعة الإدارية' : 'Administration Review Notes',
                      style: TextStyle(
                        fontFamily: 'Cairo',
                        fontSize: 15.5,
                        fontWeight: FontWeight.bold,
                        color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 8),
              Text(
                '${campaign.localizedName(langCode)} · ${campaign.localizedReviewStatus(isRtl)}',
                style: TextStyle(
                  fontFamily: 'Cairo',
                  fontSize: 12.5,
                  fontWeight: FontWeight.w600,
                  color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                ),
              ),
              if (campaign.reviewDate != null && campaign.reviewDate!.isNotEmpty) ...[
                const SizedBox(height: 2),
                Text(
                  campaign.reviewDate!,
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 11,
                    color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                  ),
                ),
              ],
              const SizedBox(height: 14),
              Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: isDark ? AppColors.darkSurfaceSecondary : AppColors.lightSurfaceSecondary,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(
                    color: isDark ? AppColors.darkBorderSubtle : AppColors.lightBorderSubtle,
                  ),
                ),
                child: Text(
                  campaign.reviewNotes ?? '',
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 13,
                    height: 1.55,
                    color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                  ),
                ),
              ),
              const SizedBox(height: 16),
              if (isChangesReq)
                ElevatedButton.icon(
                  onPressed: () {
                    Navigator.of(ctx).pop();
                    _openEditWizard(context, campaign);
                  },
                  icon: const Icon(Icons.edit_rounded, size: 17),
                  label: Text(
                    isRtl ? 'استكمال التعديلات' : 'Complete Edits',
                    style: const TextStyle(fontFamily: 'Cairo', fontWeight: FontWeight.bold),
                  ),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                    foregroundColor: isDark ? AppColors.darkSurface : Colors.white,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                )
              else
                OutlinedButton(
                  onPressed: () => Navigator.of(ctx).pop(),
                  style: OutlinedButton.styleFrom(
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                  child: Text(
                    isRtl ? 'إغلاق' : 'Close',
                    style: const TextStyle(fontFamily: 'Cairo', fontWeight: FontWeight.bold),
                  ),
                ),
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final isRtl = context.isRtl;
    final langCode = Localizations.localeOf(context).languageCode;
    final authProvider = context.watch<AuthProvider>();
    final user = authProvider.currentUser;

    // Role Guard: Only authenticated approved representatives permitted
    if (!_isFixtureMode) {
      if (authProvider.isLoading) {
        return const Scaffold(body: Center(child: CircularProgressIndicator()));
      }

      if (user == null) {
        WidgetsBinding.instance.addPostFrameCallback((_) {
          if (!mounted) return;
          Navigator.of(context).pushReplacementNamed(AppRoutes.login);
        });
        return const Scaffold(body: Center(child: CircularProgressIndicator()));
      }

      if (!user.isRepresentative) {
        WidgetsBinding.instance.addPostFrameCallback((_) {
          if (!mounted) return;
          Navigator.of(context).pushReplacementNamed(AppRoutes.home);
        });
        return const Scaffold(body: Center(child: CircularProgressIndicator()));
      }

      if (!user.isApprovedRepresentative) {
        WidgetsBinding.instance.addPostFrameCallback((_) {
          if (!mounted) return;
          Navigator.of(context).pushReplacementNamed(AppRoutes.representativePending);
        });
        return const Scaffold(body: Center(child: CircularProgressIndicator()));
      }
    }

    final dashProvider = context.watch<RepresentativeDashboardProvider?>();
    final reviewProvider = context.watch<RepresentativeReviewProvider?>();

    final alertCount = dashProvider?.alertCount ?? 0;

    final bool isLoading;
    final bool isLoadingMore;
    final RepresentativeKpiModel kpis;
    final List<String> availableSeasons;
    final List<RepresentativeCampaignItemModel> displayedCampaigns;
    final String selectedStatus;
    final String? selectedSeason;
    final String selectedSort;
    final bool hasAnyReviewCampaigns;
    final bool hasActiveFilters;
    final bool hasMore;
    final int currentPage;
    final int totalPages;

    if (_isFixtureMode) {
      isLoading = false;
      isLoadingMore = false;
      final source = widget.initialCampaigns!;
      kpis = _computeLocalKpis(source);
      availableSeasons = source
          .map((c) => c.seasonYear ?? '')
          .where((s) => s.isNotEmpty)
          .toSet()
          .toList();
      displayedCampaigns = _filterLocalCampaigns(source, langCode);
      selectedStatus = _localStatus;
      selectedSeason = _localSeason;
      selectedSort = _localSort;
      hasAnyReviewCampaigns = source.any((c) => c.isReviewRelevant);
      hasActiveFilters = _localStatus != 'all' || _localSeason != null || _localSort != 'updated_desc';
      hasMore = false;
      currentPage = 1;
      totalPages = displayedCampaigns.isEmpty ? 0 : 1;
    } else {
      isLoading = reviewProvider?.isLoading ?? false;
      isLoadingMore = reviewProvider?.isLoadingMore ?? false;
      kpis = reviewProvider?.kpis ?? RepresentativeKpiModel.empty();
      availableSeasons = reviewProvider?.seasons ?? [];
      displayedCampaigns = reviewProvider?.items ?? [];
      selectedStatus = reviewProvider?.selectedStatus ?? 'all';
      selectedSeason = reviewProvider?.selectedSeason;
      selectedSort = reviewProvider?.selectedSort ?? 'updated_desc';
      hasActiveFilters = reviewProvider?.hasActiveFilters ?? false;
      hasAnyReviewCampaigns = (reviewProvider?.totalReviewCount ?? 0) > 0 || displayedCampaigns.isNotEmpty;
      hasMore = reviewProvider?.hasMore ?? false;
      currentPage = reviewProvider?.page ?? 1;
      totalPages = reviewProvider?.totalPages ?? 0;
    }

    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, _) {
        if (didPop) return;
        Navigator.of(context).pushReplacementNamed(AppRoutes.representativeDashboard);
      },
      child: Scaffold(
      backgroundColor: isDark ? AppColors.darkBackground : AppColors.lightBackground,
      body: SafeArea(
        child: Column(
          children: [
            // 1. Representative Global Header (Reused canonical header)
            RepresentativeHeader(
              authProvider: authProvider,
              alertCount: alertCount,
            ),

            // 2. Scrollable Main Content (Header Intro + KPI + Filters + 2-Col Grid + Pagination)
            Expanded(
              child: RefreshIndicator(
                onRefresh: () async {
                  if (!_isFixtureMode) {
                    await reviewProvider?.loadReviews(refresh: true);
                  }
                },
                color: isDark ? AppColors.gold : AppColors.deepEmerald,
                child: LayoutBuilder(
                  builder: (context, constraints) {
                    final width = constraints.maxWidth;
                    final int crossAxisCount = width >= 900 ? 4 : (width >= 600 ? 3 : 2);
                    final double horizontalPadding = width <= 360 ? 10.0 : 12.0;
                    final double spacing = width <= 360 ? 8.0 : 10.0;
                    final textScaler = MediaQuery.textScalerOf(context);
                    final double textScaleFactor = textScaler.scale(1.0).clamp(0.85, 1.35);
                    final cardWidth = (width - (2 * horizontalPadding) - ((crossAxisCount - 1) * spacing)) / crossAxisCount;
                    final requiredCardHeight = (cardWidth / 1.55) + (196.0 * textScaleFactor);
                    final double childAspectRatio = (cardWidth / requiredCardHeight).clamp(0.42, 0.68);

                    return CustomScrollView(
                      physics: const AlwaysScrollableScrollPhysics(),
                      slivers: [
                        // 2a. Page Intro (Typography only - NO HERO)
                        SliverToBoxAdapter(
                          child: Padding(
                            padding: EdgeInsets.fromLTRB(horizontalPadding + 2, 12, horizontalPadding + 2, 8),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  isRtl ? 'المراجعة' : 'Review',
                                  style: TextStyle(
                                    fontFamily: 'Cairo',
                                    fontSize: 20,
                                    fontWeight: FontWeight.w800,
                                    letterSpacing: -0.3,
                                    color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                                  ),
                                ),
                                const SizedBox(height: 2),
                                Text(
                                  isRtl
                                      ? 'متابعة حالة حملاتك لدى إدارة المنصة.'
                                      : 'Track the review status of your campaigns with platform administration.',
                                  style: TextStyle(
                                    fontFamily: 'Cairo',
                                    fontSize: 12,
                                    fontWeight: FontWeight.w500,
                                    color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),

                        // 2b. Review Summary KPI Grid (Exactly 4 compact cards, 2 per row on phone)
                        SliverToBoxAdapter(
                          child: Padding(
                            padding: EdgeInsets.symmetric(horizontal: horizontalPadding, vertical: 4),
                            child: _buildReviewKpiGrid(kpis, isDark, isRtl),
                          ),
                        ),

                        // 2c. Status Filter Chips
                        SliverToBoxAdapter(
                          child: Padding(
                            padding: const EdgeInsets.only(top: 10, bottom: 4),
                            child: _buildStatusFilterChips(
                              kpis: kpis,
                              selectedStatus: selectedStatus,
                              isDark: isDark,
                              isRtl: isRtl,
                              onSelect: (key) {
                                if (_isFixtureMode) {
                                  setState(() => _localStatus = key);
                                } else {
                                  reviewProvider?.setStatus(key);
                                }
                              },
                            ),
                          ),
                        ),

                        // 2d. Secondary Filters (Season & Sort - STRICTLY NO SEARCH BAR)
                        SliverToBoxAdapter(
                          child: Padding(
                            padding: EdgeInsets.symmetric(horizontal: horizontalPadding + 2, vertical: 6),
                            child: _buildSecondaryFilters(
                              availableSeasons: availableSeasons,
                              selectedSeason: selectedSeason,
                              selectedSort: selectedSort,
                              isDark: isDark,
                              isRtl: isRtl,
                              onSeasonChanged: (val) {
                                if (_isFixtureMode) {
                                  setState(() => _localSeason = val == 'all' ? null : val);
                                } else {
                                  reviewProvider?.setSeason(val);
                                }
                              },
                              onSortChanged: (val) {
                                if (_isFixtureMode) {
                                  setState(() => _localSort = val);
                                } else {
                                  reviewProvider?.setSort(val);
                                }
                              },
                            ),
                          ),
                        ),

                        // 2e. Content Area: Loading / Empty / Filtered Empty / 2-Col Grid
                        if (isLoading && displayedCampaigns.isEmpty)
                          SliverFillRemaining(
                            hasScrollBody: false,
                            child: Center(
                              child: Padding(
                                padding: const EdgeInsets.all(24),
                                child: CircularProgressIndicator(
                                  color: isDark ? AppColors.gold : AppColors.deepEmerald,
                                ),
                              ),
                            ),
                          )
                        else if (!hasAnyReviewCampaigns && !hasActiveFilters)
                          SliverFillRemaining(
                            hasScrollBody: false,
                            child: _buildEmptyState(isDark, isRtl),
                          )
                        else if (displayedCampaigns.isEmpty)
                          SliverFillRemaining(
                            hasScrollBody: false,
                            child: _buildFilteredEmptyState(
                              isDark: isDark,
                              isRtl: isRtl,
                              onReset: () {
                                if (_isFixtureMode) {
                                  _resetLocalFilters();
                                } else {
                                  reviewProvider?.resetFilters();
                                }
                              },
                            ),
                          )
                        else ...[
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
                                  return RepresentativeReviewCard(
                                    key: Key('rep_review_card_${campaign.id}'),
                                    campaign: campaign,
                                    onViewDetails: () {
                                      Navigator.of(context).pushNamed(
                                        AppRoutes.campaignDetails,
                                        arguments: {'id': campaign.id, 'campaign': null},
                                      );
                                    },
                                    onContinueEditing: () => _openEditWizard(context, campaign),
                                    onViewReviewNotes: () => _showReviewNotesSheet(context, campaign),
                                  );
                                },
                                childCount: displayedCampaigns.length,
                              ),
                            ),
                          ),

                          // 2f. Compact Pagination Controls
                          if (totalPages > 1 || hasMore)
                            SliverToBoxAdapter(
                              child: Padding(
                                padding: const EdgeInsets.symmetric(vertical: 14, horizontal: 16),
                                child: Column(
                                  children: [
                                    if (totalPages > 0)
                                      Text(
                                        isRtl
                                            ? 'صفحة $currentPage من $totalPages'
                                            : 'Page $currentPage of $totalPages',
                                        style: TextStyle(
                                          fontFamily: 'Cairo',
                                          fontSize: 11.5,
                                          color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                                        ),
                                      ),
                                    if (hasMore) ...[
                                      const SizedBox(height: 8),
                                      OutlinedButton.icon(
                                        key: const Key('rep_review_load_more_btn'),
                                        onPressed: isLoadingMore
                                            ? null
                                            : () => reviewProvider?.loadNextPage(),
                                        icon: isLoadingMore
                                            ? const SizedBox(
                                                width: 14,
                                                height: 14,
                                                child: CircularProgressIndicator(strokeWidth: 2),
                                              )
                                            : const Icon(Icons.expand_more_rounded, size: 18),
                                        label: Text(
                                          isRtl ? 'عرض المزيد' : 'Load More',
                                          style: const TextStyle(
                                            fontFamily: 'Cairo',
                                            fontSize: 12,
                                            fontWeight: FontWeight.w700,
                                          ),
                                        ),
                                        style: OutlinedButton.styleFrom(
                                          minimumSize: Size.zero,
                                          padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 8),
                                          shape: RoundedRectangleBorder(
                                            borderRadius: BorderRadius.circular(10),
                                          ),
                                        ),
                                      ),
                                    ],
                                  ],
                                ),
                              ),
                            ),
                        ],

                        const SliverToBoxAdapter(child: SizedBox(height: 16)),
                      ],
                    );
                  },
                ),
              ),
            ),
          ],
        ),
      ),
      // 3. Representative Bottom Navigation (Index 3: المراجعة active)
      bottomNavigationBar: const RepresentativeBottomNavBar(
        currentIndex: 3,
      ),
    ),
  );
  }

  /// 4 Review Summary KPI Cards (2 per row on phones)
  Widget _buildReviewKpiGrid(RepresentativeKpiModel kpis, bool isDark, bool isRtl) {
    return Column(
      children: [
        Row(
          children: [
            Expanded(
              child: _buildKpiTile(
                key: const Key('rep_review_kpi_approved'),
                title: isRtl ? 'معتمدة' : 'Approved',
                count: kpis.approved,
                icon: Icons.check_circle_outline_rounded,
                accentColor: const Color(0xFF10B981),
                isDark: isDark,
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: _buildKpiTile(
                key: const Key('rep_review_kpi_under_review'),
                title: isRtl ? 'قيد المراجعة' : 'Under Review',
                count: kpis.underReview,
                icon: Icons.hourglass_top_rounded,
                accentColor: const Color(0xFFD97706),
                isDark: isDark,
              ),
            ),
          ],
        ),
        const SizedBox(height: 10),
        Row(
          children: [
            Expanded(
              child: _buildKpiTile(
                key: const Key('rep_review_kpi_changes_requested'),
                title: isRtl ? 'مطلوب تعديلات' : 'Changes Requested',
                count: kpis.changesRequested,
                icon: Icons.edit_note_rounded,
                accentColor: const Color(0xFFE11D48),
                isDark: isDark,
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: _buildKpiTile(
                key: const Key('rep_review_kpi_rejected'),
                title: isRtl ? 'مرفوضة' : 'Rejected',
                count: kpis.rejected,
                icon: Icons.cancel_outlined,
                accentColor: const Color(0xFFDC2626),
                isDark: isDark,
              ),
            ),
          ],
        ),
      ],
    );
  }

  Widget _buildKpiTile({
    required Key key,
    required String title,
    required int count,
    required IconData icon,
    required Color accentColor,
    required bool isDark,
  }) {
    return Container(
      key: key,
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: accentColor.withValues(alpha: isDark ? 0.35 : 0.22),
          width: 1,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.2 : 0.03),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Row(
        children: [
          Container(
            padding: const EdgeInsets.all(6),
            decoration: BoxDecoration(
              color: accentColor.withValues(alpha: isDark ? 0.18 : 0.12),
              borderRadius: BorderRadius.circular(9),
            ),
            child: Icon(icon, size: 17, color: accentColor),
          ),
          const SizedBox(width: 9),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  '$count',
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 16.5,
                    fontWeight: FontWeight.w800,
                    height: 1.1,
                    color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                  ),
                ),
                Text(
                  title,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 11,
                    fontWeight: FontWeight.w600,
                    color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  /// Status Filter Chips with Real Dynamic Counts
  Widget _buildStatusFilterChips({
    required RepresentativeKpiModel kpis,
    required String selectedStatus,
    required bool isDark,
    required bool isRtl,
    required void Function(String key) onSelect,
  }) {
    final totalReview = kpis.approved + kpis.underReview + kpis.changesRequested + kpis.rejected;
    final items = [
      {'key': 'all', 'label': isRtl ? 'الكل' : 'All', 'count': totalReview},
      {'key': 'under_review', 'label': isRtl ? 'قيد المراجعة' : 'Under Review', 'count': kpis.underReview},
      {'key': 'changes_requested', 'label': isRtl ? 'مطلوب تعديلات' : 'Changes Requested', 'count': kpis.changesRequested},
      {'key': 'approved', 'label': isRtl ? 'معتمدة' : 'Approved', 'count': kpis.approved},
      {'key': 'rejected', 'label': isRtl ? 'مرفوضة' : 'Rejected', 'count': kpis.rejected},
    ];

    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      physics: const BouncingScrollPhysics(),
      padding: const EdgeInsets.symmetric(horizontal: 14),
      child: Row(
        children: items.map((item) {
          final key = item['key'] as String;
          final label = item['label'] as String;
          final count = item['count'] as int;
          final isSelected = selectedStatus == key;

          return Padding(
            padding: const EdgeInsetsDirectional.only(end: 8),
            child: InkWell(
              key: Key('rep_review_filter_$key'),
              onTap: () => onSelect(key),
              borderRadius: BorderRadius.circular(20),
              child: AnimatedContainer(
                duration: const Duration(milliseconds: 180),
                padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 5.5),
                decoration: BoxDecoration(
                  color: isSelected
                      ? (isDark ? AppColors.gold : AppColors.deepEmerald)
                      : (isDark ? AppColors.darkSurface : Colors.white),
                  borderRadius: BorderRadius.circular(20),
                  border: Border.all(
                    color: isSelected
                        ? (isDark ? AppColors.gold : AppColors.deepEmerald)
                        : (isDark ? AppColors.darkBorder : AppColors.lightBorder),
                  ),
                ),
                child: Text(
                  '$label ($count)',
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 11.5,
                    fontWeight: isSelected ? FontWeight.w700 : FontWeight.w600,
                    color: isSelected
                        ? (isDark ? AppColors.darkSurface : Colors.white)
                        : (isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary),
                  ),
                ),
              ),
            ),
          );
        }).toList(),
      ),
    );
  }

  /// Secondary Filters: Season & Sort (NO SEARCH BAR)
  Widget _buildSecondaryFilters({
    required List<String> availableSeasons,
    required String? selectedSeason,
    required String selectedSort,
    required bool isDark,
    required bool isRtl,
    required void Function(String val) onSeasonChanged,
    required void Function(String val) onSortChanged,
  }) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        // Season Dropdown
        Flexible(
          child: PopupMenuButton<String>(
            key: const Key('rep_review_season_filter'),
            padding: EdgeInsets.zero,
            color: isDark ? AppColors.darkSurface : Colors.white,
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(12),
              side: BorderSide(color: isDark ? AppColors.darkBorder : AppColors.lightBorder),
            ),
            onSelected: onSeasonChanged,
            itemBuilder: (ctx) => [
              PopupMenuItem(
                value: 'all',
                height: 36,
                child: Text(
                  isRtl ? 'جميع المواسم' : 'All Seasons',
                  style: const TextStyle(fontFamily: 'Cairo', fontSize: 12),
                ),
              ),
              ...availableSeasons.map(
                (season) => PopupMenuItem(
                  value: season,
                  height: 36,
                  child: Text(
                    isRtl ? 'موسم $seasonهـ' : 'Season $season',
                    style: const TextStyle(fontFamily: 'Cairo', fontSize: 12),
                  ),
                ),
              ),
            ],
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
              decoration: BoxDecoration(
                color: isDark ? AppColors.darkSurface : Colors.white,
                borderRadius: BorderRadius.circular(10),
                border: Border.all(
                  color: selectedSeason != null
                      ? (isDark ? AppColors.gold : AppColors.deepEmerald)
                      : (isDark ? AppColors.darkBorder : AppColors.lightBorder),
                ),
              ),
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Icon(
                    Icons.calendar_month_outlined,
                    size: 14,
                    color: isDark ? AppColors.gold : AppColors.deepEmerald,
                  ),
                  const SizedBox(width: 5),
                  Flexible(
                    child: Text(
                      selectedSeason != null
                          ? (isRtl ? 'موسم $selectedSeasonهـ' : 'Season $selectedSeason')
                          : (isRtl ? 'جميع المواسم' : 'All Seasons'),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontFamily: 'Cairo',
                        fontSize: 11,
                        fontWeight: FontWeight.w600,
                        color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                      ),
                    ),
                  ),
                  const SizedBox(width: 2),
                  Icon(
                    Icons.arrow_drop_down_rounded,
                    size: 18,
                    color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                  ),
                ],
              ),
            ),
          ),
        ),
        const SizedBox(width: 8),

        // Sort Dropdown
        Flexible(
          child: PopupMenuButton<String>(
            key: const Key('rep_review_sort_filter'),
            padding: EdgeInsets.zero,
            color: isDark ? AppColors.darkSurface : Colors.white,
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(12),
              side: BorderSide(color: isDark ? AppColors.darkBorder : AppColors.lightBorder),
            ),
            onSelected: onSortChanged,
            itemBuilder: (ctx) => [
              PopupMenuItem(
                value: 'updated_desc',
                height: 36,
                child: Text(isRtl ? 'الترتيب: الأحدث' : 'Sort: Latest', style: const TextStyle(fontFamily: 'Cairo', fontSize: 12)),
              ),
              PopupMenuItem(
                value: 'updated_asc',
                height: 36,
                child: Text(isRtl ? 'الأقدم' : 'Oldest', style: const TextStyle(fontFamily: 'Cairo', fontSize: 12)),
              ),
              PopupMenuItem(
                value: 'price_desc',
                height: 36,
                child: Text(isRtl ? 'السعر: من الأعلى' : 'Price: High to Low', style: const TextStyle(fontFamily: 'Cairo', fontSize: 12)),
              ),
              PopupMenuItem(
                value: 'price_asc',
                height: 36,
                child: Text(isRtl ? 'السعر: من الأقل' : 'Price: Low to High', style: const TextStyle(fontFamily: 'Cairo', fontSize: 12)),
              ),
              PopupMenuItem(
                value: 'name_asc',
                height: 36,
                child: Text(isRtl ? 'الاسم: أبجدياً' : 'Name: A-Z', style: const TextStyle(fontFamily: 'Cairo', fontSize: 12)),
              ),
            ],
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
              decoration: BoxDecoration(
                color: isDark ? AppColors.darkSurface : Colors.white,
                borderRadius: BorderRadius.circular(10),
                border: Border.all(
                  color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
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
                  const SizedBox(width: 5),
                  Flexible(
                    child: Text(
                      _sortLabel(selectedSort, isRtl),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontFamily: 'Cairo',
                        fontSize: 11,
                        fontWeight: FontWeight.w600,
                        color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                      ),
                    ),
                  ),
                  const SizedBox(width: 2),
                  Icon(
                    Icons.arrow_drop_down_rounded,
                    size: 18,
                    color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                  ),
                ],
              ),
            ),
          ),
        ),
      ],
    );
  }

  String _sortLabel(String sort, bool isRtl) {
    switch (sort) {
      case 'updated_asc':
        return isRtl ? 'الأقدم' : 'Oldest';
      case 'price_desc':
        return isRtl ? 'الأعلى سعراً' : 'Price: High';
      case 'price_asc':
        return isRtl ? 'الأقل سعراً' : 'Price: Low';
      case 'name_asc':
        return isRtl ? 'الاسم' : 'Name';
      case 'updated_desc':
      default:
        return isRtl ? 'ترتيب: الأحدث' : 'Sort: Latest';
    }
  }

  Widget _buildEmptyState(bool isDark, bool isRtl) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.1),
                shape: BoxShape.circle,
              ),
              child: Icon(
                Icons.fact_check_outlined,
                size: 44,
                color: isDark ? AppColors.gold : AppColors.deepEmerald,
              ),
            ),
            const SizedBox(height: 14),
            Text(
              isRtl ? 'لا توجد حملات قيد المراجعة حالياً' : 'No Campaigns Under Review Currently',
              textAlign: TextAlign.center,
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 16,
                fontWeight: FontWeight.bold,
                color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
              ),
            ),
            const SizedBox(height: 6),
            Text(
              isRtl
                  ? 'ستظهر هنا الحملات التي أرسلتها للمراجعة وحالاتها.'
                  : 'Campaigns submitted for administrative review and their statuses will appear here.',
              textAlign: TextAlign.center,
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 12.5,
                color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildFilteredEmptyState({
    required bool isDark,
    required bool isRtl,
    required VoidCallback onReset,
  }) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              padding: const EdgeInsets.all(15),
              decoration: BoxDecoration(
                color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.1),
                shape: BoxShape.circle,
              ),
              child: Icon(
                Icons.filter_list_off_rounded,
                size: 40,
                color: isDark ? AppColors.gold : AppColors.deepEmerald,
              ),
            ),
            const SizedBox(height: 12),
            Text(
              isRtl ? 'لا توجد نتائج مطابقة' : 'No Matching Results',
              textAlign: TextAlign.center,
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 15.5,
                fontWeight: FontWeight.bold,
                color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
              ),
            ),
            const SizedBox(height: 14),
            ElevatedButton.icon(
              key: const Key('rep_review_reset_filters_btn'),
              onPressed: onReset,
              icon: const Icon(Icons.refresh_rounded, size: 16),
              label: Text(
                isRtl ? 'إعادة ضبط التصفية' : 'Reset Filters',
                style: const TextStyle(fontFamily: 'Cairo', fontWeight: FontWeight.bold),
              ),
              style: ElevatedButton.styleFrom(
                backgroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                foregroundColor: isDark ? AppColors.darkSurface : Colors.white,
                minimumSize: Size.zero,
                padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 10),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

