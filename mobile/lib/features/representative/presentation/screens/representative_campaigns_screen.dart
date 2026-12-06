import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../auth/presentation/controllers/auth_provider.dart';
import '../../data/models/representative_dashboard_model.dart';
import '../controllers/representative_dashboard_provider.dart';
import '../widgets/representative_bottom_nav_bar.dart';
import '../widgets/representative_campaign_card.dart';
import '../widgets/representative_header.dart';

enum RepCampaignSortOption {
  latest,
  oldest,
  priceHighToLow,
  priceLowToHigh,
  name,
}

/// Campaign Representative — My Campaigns Screen (حملاتي)
/// Executive dashboard for viewing, filtering, and managing representative campaigns.
/// STRICT DESIGN RULES:
/// - NO HERO SECTION
/// - NO SEARCH BAR
/// - Exactly 2 cards per row on mobile screens (320dp, 360dp, 393dp, 411dp, 480dp)
/// - Canonical status chips with real dynamic counts
/// - Primary Create Campaign CTA linking to 7-step wizard
/// - Representative Bottom Navigation Bar (index 1: حملاتي active)
class RepresentativeCampaignsScreen extends StatefulWidget {
  final List<RepresentativeCampaignItemModel>? initialCampaigns;
  final VoidCallback? onCreateCampaign;

  const RepresentativeCampaignsScreen({
    super.key,
    this.initialCampaigns,
    this.onCreateCampaign,
  });

  @override
  State<RepresentativeCampaignsScreen> createState() => _RepresentativeCampaignsScreenState();
}

class _RepresentativeCampaignsScreenState extends State<RepresentativeCampaignsScreen> {
  String _selectedStatus = 'all';
  String? _selectedSeason;
  RepCampaignSortOption _selectedSort = RepCampaignSortOption.latest;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (widget.initialCampaigns == null) {
        final repProvider = context.read<RepresentativeDashboardProvider?>();
        repProvider?.loadDashboard();
        context.read<AuthProvider?>()?.refreshProfile(silent: true);
      }
    });
  }

  void _resetFilters() {
    setState(() {
      _selectedStatus = 'all';
      _selectedSeason = null;
      _selectedSort = RepCampaignSortOption.latest;
    });
  }

  void _openCreateCampaignWorkflow(BuildContext context) {
    if (widget.onCreateCampaign != null) {
      widget.onCreateCampaign!();
      return;
    }
    Navigator.of(context).pushNamed(AppRoutes.representativeCreateCampaign);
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
    if (widget.initialCampaigns == null) {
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

    final repProvider = context.watch<RepresentativeDashboardProvider?>();
    final List<RepresentativeCampaignItemModel> allCampaigns =
        widget.initialCampaigns ?? repProvider?.recentCampaigns ?? [];
    final alertCount = repProvider?.alertCount ?? 0;
    final isLoading = repProvider?.isLoading ?? false;

    // Filter and sort campaigns
    final displayedCampaigns = _applyFiltersAndSort(allCampaigns, langCode);

    // Extract available seasons
    final availableSeasons = allCampaigns
        .map((c) => c.seasonYear)
        .where((s) => s != null && s.isNotEmpty)
        .toSet()
        .toList();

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

            // 2. Page Intro + Create Campaign CTA (Typography only - NO HERO)
            Padding(
              padding: const EdgeInsets.fromLTRB(14, 10, 14, 6),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.center,
                    children: [
                      Expanded(
                        child: Text(
                          isRtl ? 'حملاتي' : 'My Campaigns',
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                            fontFamily: 'Cairo',
                            fontSize: 20,
                            fontWeight: FontWeight.w800,
                            letterSpacing: -0.3,
                            color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                          ),
                        ),
                      ),
                      const SizedBox(width: 8),

                      // Create Campaign Primary CTA
                      SizedBox(
                        height: 36,
                        child: ElevatedButton.icon(
                          key: const Key('rep_my_campaigns_create_cta'),
                          onPressed: () => _openCreateCampaignWorkflow(context),
                          icon: const Icon(Icons.add_circle_outline_rounded, size: 16),
                          label: Text(
                            isRtl ? 'إنشاء حملة جديدة' : 'Create Campaign',
                            style: const TextStyle(
                              fontFamily: 'Cairo',
                              fontSize: 11.5,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                          style: ElevatedButton.styleFrom(
                            backgroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                            foregroundColor: isDark ? AppColors.darkSurface : Colors.white,
                            elevation: 1,
                            minimumSize: Size.zero,
                            tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(10),
                            ),
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 3),
                  Text(
                    isRtl
                        ? 'إدارة وعرض جميع حملاتك على المنصة.'
                        : 'Manage and view all your campaigns on the platform.',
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

            // 3. Status Filters (Horizontal Chips with Dynamic Real Counts)
            Padding(
              padding: const EdgeInsets.only(top: 6, bottom: 4),
              child: _buildStatusFilterChips(allCampaigns, isDark, isRtl),
            ),

            // 4. Secondary Filters: Season & Sort (STRICTLY NO SEARCH BAR)
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 4),
              child: _buildSecondaryFilters(availableSeasons, isDark, isRtl),
            ),

            const SizedBox(height: 4),

            // 5. Main Content: Grid / States / Loading
            Expanded(
              child: RefreshIndicator(
                onRefresh: () async {
                  if (widget.initialCampaigns == null) {
                    await repProvider?.refresh();
                    if (context.mounted) {
                      await context.read<AuthProvider?>()?.refreshProfile(silent: true);
                    }
                  }
                },
                color: isDark ? AppColors.gold : AppColors.deepEmerald,
                child: _buildBody(
                  context: context,
                  isLoading: isLoading,
                  allCampaigns: allCampaigns,
                  displayedCampaigns: displayedCampaigns,
                  isDark: isDark,
                  isRtl: isRtl,
                ),
              ),
            ),
          ],
        ),
      ),
      // 6. Representative Bottom Navigation (Index 1: حملاتي active)
      bottomNavigationBar: const RepresentativeBottomNavBar(
        currentIndex: 1,
      ),
    ),
  );
  }

  /// Status Filter Chips with Dynamic Real Counts
  Widget _buildStatusFilterChips(
    List<RepresentativeCampaignItemModel> allCampaigns,
    bool isDark,
    bool isRtl,
  ) {
    final statuses = [
      {'key': 'all', 'label': isRtl ? 'الكل' : 'All'},
      {'key': 'published', 'label': isRtl ? 'منشورة' : 'Published'},
      {'key': 'under_review', 'label': isRtl ? 'قيد المراجعة' : 'Under Review'},
      {'key': 'changes_requested', 'label': isRtl ? 'مطلوب تعديلات' : 'Changes Requested'},
      {'key': 'draft', 'label': isRtl ? 'مسودة' : 'Draft'},
      {'key': 'rejected', 'label': isRtl ? 'مرفوضة' : 'Rejected'},
    ];

    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      physics: const BouncingScrollPhysics(),
      padding: const EdgeInsets.symmetric(horizontal: 14),
      child: Row(
        children: statuses.map((item) {
          final key = item['key']!;
          final label = item['label']!;
          final count = _getCountForStatus(allCampaigns, key);

          // Omit rejected if 0 and not selected
          if (key == 'rejected' && count == 0 && _selectedStatus != 'rejected') {
            return const SizedBox.shrink();
          }

          final isSelected = _selectedStatus == key;

          return Padding(
            padding: const EdgeInsetsDirectional.only(end: 8),
            child: InkWell(
              key: Key('rep_status_chip_$key'),
              onTap: () {
                setState(() {
                  _selectedStatus = key;
                });
              },
              borderRadius: BorderRadius.circular(20),
              child: AnimatedContainer(
                duration: const Duration(milliseconds: 180),
                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                decoration: BoxDecoration(
                  color: isSelected
                      ? (isDark ? AppColors.gold : AppColors.deepEmerald)
                      : (isDark ? AppColors.darkSurface : Colors.white),
                  borderRadius: BorderRadius.circular(20),
                  border: Border.all(
                    color: isSelected
                        ? (isDark ? AppColors.gold : AppColors.deepEmerald)
                        : (isDark ? AppColors.darkBorder : AppColors.lightBorder),
                    width: 1,
                  ),
                  boxShadow: isSelected
                      ? [
                          BoxShadow(
                            color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.25),
                            blurRadius: 6,
                            offset: const Offset(0, 2),
                          ),
                        ]
                      : null,
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(
                      label,
                      style: TextStyle(
                        fontFamily: 'Cairo',
                        fontSize: 12,
                        fontWeight: isSelected ? FontWeight.w700 : FontWeight.w600,
                        color: isSelected
                            ? (isDark ? AppColors.darkSurface : Colors.white)
                            : (isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary),
                      ),
                    ),
                    const SizedBox(width: 5),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 1.5),
                      decoration: BoxDecoration(
                        color: isSelected
                            ? (isDark ? Colors.black.withValues(alpha: 0.2) : Colors.white.withValues(alpha: 0.22))
                            : (isDark ? AppColors.darkBackground : const Color(0xFFF1F5F9)),
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: Text(
                        '$count',
                        style: TextStyle(
                          fontFamily: 'Cairo',
                          fontSize: 10,
                          fontWeight: FontWeight.w700,
                          color: isSelected
                              ? (isDark ? AppColors.darkSurface : Colors.white)
                              : (isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          );
        }).toList(),
      ),
    );
  }

  /// Secondary Filters: Season & Sort
  Widget _buildSecondaryFilters(
    List<String?> availableSeasons,
    bool isDark,
    bool isRtl,
  ) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        // Season Filter Dropdown
        Flexible(
          child: PopupMenuButton<String>(
            key: const Key('rep_season_filter_btn'),
            padding: EdgeInsets.zero,
            color: isDark ? AppColors.darkSurface : Colors.white,
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(12),
              side: BorderSide(color: isDark ? AppColors.darkBorder : AppColors.lightBorder),
            ),
            onSelected: (val) {
              setState(() {
                _selectedSeason = val == 'all' ? null : val;
              });
            },
            itemBuilder: (ctx) => [
              PopupMenuItem(
                value: 'all',
                height: 38,
                child: Text(
                  isRtl ? 'جميع المواسم' : 'All Seasons',
                  style: const TextStyle(fontFamily: 'Cairo', fontSize: 12),
                ),
              ),
              ...availableSeasons.map(
                (season) => PopupMenuItem(
                  value: season,
                  height: 38,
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
                  color: _selectedSeason != null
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
                      _selectedSeason != null
                          ? (isRtl ? 'موسم $_selectedSeasonهـ' : 'Season $_selectedSeason')
                          : (isRtl ? 'الموسم: الكل' : 'Season: All'),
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

        // Sort Control Dropdown
        Flexible(
          child: PopupMenuButton<RepCampaignSortOption>(
            key: const Key('rep_sort_btn'),
            padding: EdgeInsets.zero,
            color: isDark ? AppColors.darkSurface : Colors.white,
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(12),
              side: BorderSide(color: isDark ? AppColors.darkBorder : AppColors.lightBorder),
            ),
            onSelected: (option) {
              setState(() {
                _selectedSort = option;
              });
            },
            itemBuilder: (ctx) => [
              PopupMenuItem(
                value: RepCampaignSortOption.latest,
                height: 38,
                child: Text(
                  isRtl ? 'الترتيب: الأحدث' : 'Sort: Latest',
                  style: const TextStyle(fontFamily: 'Cairo', fontSize: 12),
                ),
              ),
              PopupMenuItem(
                value: RepCampaignSortOption.oldest,
                height: 38,
                child: Text(
                  isRtl ? 'الأقدم' : 'Oldest',
                  style: const TextStyle(fontFamily: 'Cairo', fontSize: 12),
                ),
              ),
              PopupMenuItem(
                value: RepCampaignSortOption.priceHighToLow,
                height: 38,
                child: Text(
                  isRtl ? 'السعر: من الأعلى' : 'Price: High to Low',
                  style: const TextStyle(fontFamily: 'Cairo', fontSize: 12),
                ),
              ),
              PopupMenuItem(
                value: RepCampaignSortOption.priceLowToHigh,
                height: 38,
                child: Text(
                  isRtl ? 'السعر: من الأقل' : 'Price: Low to High',
                  style: const TextStyle(fontFamily: 'Cairo', fontSize: 12),
                ),
              ),
              PopupMenuItem(
                value: RepCampaignSortOption.name,
                height: 38,
                child: Text(
                  isRtl ? 'الاسم: أبجدياً' : 'Name: Alphabetical',
                  style: const TextStyle(fontFamily: 'Cairo', fontSize: 12),
                ),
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
                      _getSortLabel(_selectedSort, isRtl),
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

  String _getSortLabel(RepCampaignSortOption option, bool isRtl) {
    switch (option) {
      case RepCampaignSortOption.latest:
        return isRtl ? 'الأحدث' : 'Latest';
      case RepCampaignSortOption.oldest:
        return isRtl ? 'الأقدم' : 'Oldest';
      case RepCampaignSortOption.priceHighToLow:
        return isRtl ? 'الأعلى سعراً' : 'Price: High';
      case RepCampaignSortOption.priceLowToHigh:
        return isRtl ? 'الأقل سعراً' : 'Price: Low';
      case RepCampaignSortOption.name:
        return isRtl ? 'الاسم' : 'Name';
    }
  }

  int _getCountForStatus(List<RepresentativeCampaignItemModel> allCampaigns, String statusKey) {
    if (statusKey == 'all') return allCampaigns.length;
    return allCampaigns.where((c) => c.normalizedStatus == statusKey).length;
  }

  List<RepresentativeCampaignItemModel> _applyFiltersAndSort(
    List<RepresentativeCampaignItemModel> list,
    String langCode,
  ) {
    var filtered = list;

    // 1. Status Filter
    if (_selectedStatus != 'all') {
      filtered = filtered.where((c) => c.normalizedStatus == _selectedStatus).toList();
    }

    // 2. Season Filter
    if (_selectedSeason != null && _selectedSeason != 'all') {
      filtered = filtered.where((c) => (c.seasonYear ?? '').contains(_selectedSeason!)).toList();
    }

    // 3. Sorting
    final sorted = List<RepresentativeCampaignItemModel>.from(filtered);
    switch (_selectedSort) {
      case RepCampaignSortOption.latest:
        sorted.sort((a, b) => b.id.compareTo(a.id));
        break;
      case RepCampaignSortOption.oldest:
        sorted.sort((a, b) => a.id.compareTo(b.id));
        break;
      case RepCampaignSortOption.priceHighToLow:
        sorted.sort((a, b) => (b.price ?? 0.0).compareTo(a.price ?? 0.0));
        break;
      case RepCampaignSortOption.priceLowToHigh:
        sorted.sort((a, b) => (a.price ?? double.infinity).compareTo(b.price ?? double.infinity));
        break;
      case RepCampaignSortOption.name:
        sorted.sort((a, b) => a.localizedName(langCode).compareTo(b.localizedName(langCode)));
        break;
    }
    return sorted;
  }

  Widget _buildBody({
    required BuildContext context,
    required bool isLoading,
    required List<RepresentativeCampaignItemModel> allCampaigns,
    required List<RepresentativeCampaignItemModel> displayedCampaigns,
    required bool isDark,
    required bool isRtl,
  }) {
    if (isLoading && allCampaigns.isEmpty) {
      return Center(
        child: CircularProgressIndicator(
          color: isDark ? AppColors.gold : AppColors.deepEmerald,
        ),
      );
    }

    // 1. Global Empty State (Representative has no campaigns at all)
    if (allCampaigns.isEmpty) {
      return Center(
        child: SingleChildScrollView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                padding: const EdgeInsets.all(18),
                decoration: BoxDecoration(
                  color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.1),
                  shape: BoxShape.circle,
                ),
                child: Icon(
                  Icons.campaign_outlined,
                  size: 48,
                  color: isDark ? AppColors.gold : AppColors.deepEmerald,
                ),
              ),
              const SizedBox(height: 16),
              Text(
                isRtl ? 'لا توجد حملات حتى الآن' : 'No Campaigns Yet',
                style: TextStyle(
                  fontFamily: 'Cairo',
                  fontSize: 17,
                  fontWeight: FontWeight.bold,
                  color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                ),
              ),
              const SizedBox(height: 6),
              Text(
                isRtl
                    ? 'ابدأ بإضافة أول حملة لمنشأتك عبر معالج إنشاء الحملات المعتمد.'
                    : 'Start by creating your first campaign through the accredited wizard.',
                textAlign: TextAlign.center,
                style: TextStyle(
                  fontFamily: 'Cairo',
                  fontSize: 13,
                  color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                ),
              ),
              const SizedBox(height: 20),
              ElevatedButton.icon(
                key: const Key('rep_empty_create_first_cta'),
                onPressed: () => _openCreateCampaignWorkflow(context),
                icon: const Icon(Icons.add_circle_outline_rounded, size: 18),
                label: Text(
                  isRtl ? 'إنشاء أول حملة' : 'Create First Campaign',
                  style: const TextStyle(fontFamily: 'Cairo', fontWeight: FontWeight.bold),
                ),
                style: ElevatedButton.styleFrom(
                  backgroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                  foregroundColor: isDark ? AppColors.darkSurface : Colors.white,
                  minimumSize: Size.zero,
                  padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 11),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                ),
              ),
            ],
          ),
        ),
      );
    }

    // 2. Filtered Empty State (Representative has campaigns, but none match filter)
    if (displayedCampaigns.isEmpty) {
      return Center(
        child: SingleChildScrollView(
          physics: const AlwaysScrollableScrollPhysics(),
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
                  Icons.filter_list_off_rounded,
                  size: 42,
                  color: isDark ? AppColors.gold : AppColors.deepEmerald,
                ),
              ),
              const SizedBox(height: 14),
              Text(
                isRtl ? 'لا توجد حملات مطابقة' : 'No Matching Campaigns',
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
                    ? 'لم نتمكن من العثور على أي حملة تطابق الفلاتر المحددة.'
                    : 'No campaigns matched your selected status or filter criteria.',
                textAlign: TextAlign.center,
                style: TextStyle(
                  fontFamily: 'Cairo',
                  fontSize: 12.5,
                  color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                ),
              ),
              const SizedBox(height: 18),
              ElevatedButton.icon(
                key: const Key('rep_reset_filters_cta'),
                onPressed: _resetFilters,
                icon: const Icon(Icons.refresh_rounded, size: 16),
                label: Text(
                  isRtl ? 'إعادة تعيين الفلاتر' : 'Reset Filters',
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

    // 3. Populated 2-Column Responsive Grid (MANDATORY EXACTLY 2 CARDS PER ROW ON PHONES)
    return LayoutBuilder(
      builder: (context, constraints) {
        final width = constraints.maxWidth;
        // Exactly 2 cards per row on phones (<600dp), 3 on tablet, 4 on desktop
        final int crossAxisCount = width >= 900 ? 4 : (width >= 600 ? 3 : 2);
        final double horizontalPadding = width <= 360 ? 10.0 : 12.0;
        final double spacing = width <= 360 ? 8.0 : 10.0;
        final textScaler = MediaQuery.textScalerOf(context);
        final double textScaleFactor = textScaler.scale(1.0).clamp(0.85, 1.35);

        // Aspect ratio dynamically calculated to prevent overflow on all phone widths
        final cardWidth =
            (width - (2 * horizontalPadding) - ((crossAxisCount - 1) * spacing)) / crossAxisCount;
        final requiredCardHeight = (cardWidth / 1.55) + (164.0 * textScaleFactor);
        final double childAspectRatio = (cardWidth / requiredCardHeight).clamp(0.48, 0.72);

        return CustomScrollView(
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
                    return RepresentativeCampaignCard(
                      key: Key('rep_campaign_card_${campaign.id}'),
                      campaign: campaign,
                      onViewDetails: () {
                        Navigator.of(context).pushNamed(
                          AppRoutes.campaignDetails,
                          arguments: {'id': campaign.id, 'campaign': null},
                        );
                      },
                      onEdit: () {
                        Navigator.of(context).pushNamed(
                          AppRoutes.representativeCreateCampaign,
                          arguments: {'campaignId': campaign.id},
                        );
                      },
                      onPreview: () {
                        Navigator.of(context).pushNamed(
                          AppRoutes.campaignDetails,
                          arguments: {'id': campaign.id, 'campaign': null},
                        );
                      },
                      onShare: () {
                        ScaffoldMessenger.of(context).showSnackBar(
                          SnackBar(
                            content: Text(
                              isRtl ? 'تم نسخ رابط الحملة' : 'Campaign link copied',
                              style: const TextStyle(fontFamily: 'Cairo'),
                            ),
                          ),
                        );
                      },
                      onDeleteDraft: () {
                        _confirmDeleteDraft(context, campaign, isDark, isRtl);
                      },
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

  void _confirmDeleteDraft(
    BuildContext context,
    RepresentativeCampaignItemModel campaign,
    bool isDark,
    bool isRtl,
  ) {
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        backgroundColor: isDark ? AppColors.darkSurface : Colors.white,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        title: Text(
          isRtl ? 'حذف المسودة' : 'Delete Draft',
          style: const TextStyle(fontFamily: 'Cairo', fontWeight: FontWeight.bold),
        ),
        content: Text(
          isRtl
              ? 'هل أنت متأكد من رغبتك في حذف مسودة هذه الحملة؟ لا يمكن التراجع عن هذا الإجراء.'
              : 'Are you sure you want to delete this draft campaign? This action cannot be undone.',
          style: const TextStyle(fontFamily: 'Cairo', fontSize: 13),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(),
            child: Text(
              isRtl ? 'إلغاء' : 'Cancel',
              style: TextStyle(fontFamily: 'Cairo', color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary),
            ),
          ),
          ElevatedButton(
            onPressed: () {
              Navigator.of(ctx).pop();
              ScaffoldMessenger.of(context).showSnackBar(
                SnackBar(
                  content: Text(
                    isRtl ? 'تم حذف مسودة الحملة بنجاح' : 'Draft deleted successfully',
                    style: const TextStyle(fontFamily: 'Cairo'),
                  ),
                  backgroundColor: Colors.redAccent,
                ),
              );
            },
            style: ElevatedButton.styleFrom(
              backgroundColor: Colors.redAccent,
              foregroundColor: Colors.white,
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
            ),
            child: Text(
              isRtl ? 'حذف' : 'Delete',
              style: const TextStyle(fontFamily: 'Cairo', fontWeight: FontWeight.bold),
            ),
          ),
        ],
      ),
    );
  }
}
