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
import '../controllers/guide_provider.dart';
import '../widgets/guide_article_card.dart';
import '../widgets/guide_category_chip.dart';
import '../widgets/guide_faq_accordion.dart';

/// Hajj Guide Discovery Screen
/// CMS-driven informational hub displaying published rituals, health, safety, and checklist guidance
/// Features:
/// - Reused compact Global Header (Home style, NO hero, NO extra title)
/// - Search bar immediately under header
/// - Horizontal category chips
/// - Compact article count / result context
/// - Premium compact Guide article cards
class HajjGuideScreen extends StatefulWidget {
  const HajjGuideScreen({super.key});

  @override
  State<HajjGuideScreen> createState() => _HajjGuideScreenState();
}

class _HajjGuideScreenState extends State<HajjGuideScreen> {
  late final TextEditingController _searchController;
  final ScrollController _scrollController = ScrollController();

  @override
  void initState() {
    super.initState();
    _searchController = TextEditingController();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final provider = context.read<GuideProvider>();
      if (provider.categories.isEmpty) {
        provider.loadGuideData();
      }
    });
  }

  @override
  void dispose() {
    _searchController.dispose();
    _scrollController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final guideProvider = context.watch<GuideProvider>();
    final authProvider = context.watch<AuthProvider>();
    final homeProvider = context.watch<HomeProvider>();

    final double screenWidth = MediaQuery.of(context).size.width;
    final bool isTablet = screenWidth >= 600;
    final double horizontalPad = ResponsiveBreakpoints.horizontalPadding(context);

    // Keep controller text in sync if search is cleared externally
    if (_searchController.text != guideProvider.searchQuery && guideProvider.searchQuery.isEmpty) {
      _searchController.clear();
    }

    final seasonBadge = homeProvider.seasonBadge;

    return Scaffold(
      backgroundColor: isDark ? AppColors.darkBackground : AppColors.lightBackground,
      body: SafeArea(
        child: RefreshIndicator(
          onRefresh: () => guideProvider.loadGuideData(isRefresh: true),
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

              // 2. Search & Categories Header Controls
              SliverToBoxAdapter(
                child: ResponsiveContentWrapper(
                  padding: EdgeInsets.fromLTRB(horizontalPad, 6.0, horizontalPad, 8.0),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      // Server-side Search Bar (Immediately below global header)
                      _buildSearchBar(context, isDark, guideProvider),
                      const SizedBox(height: 10),

                      // Category Filter Chips (Horizontal Scrolling)
                      _buildCategorySelector(context, isDark, guideProvider),
                      const SizedBox(height: 10),

                      // Compact Article Count / Context Bar
                      if (!guideProvider.isLoading &&
                          !guideProvider.hasError &&
                          !guideProvider.isFaqCategorySelected &&
                          guideProvider.articles.isNotEmpty)
                        Padding(
                          padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 2),
                          child: Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              Text(
                                context.isRtl
                                    ? '${guideProvider.articles.length} موضوع إرشادي'
                                    : '${guideProvider.articles.length} guide articles',
                                style: TextStyle(
                                  fontFamily: 'Cairo',
                                  fontSize: 11.5,
                                  fontWeight: FontWeight.w700,
                                  color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                                ),
                              ),
                              if (guideProvider.searchQuery.isNotEmpty ||
                                  guideProvider.selectedCategorySlug != null)
                                TextButton.icon(
                                  onPressed: () {
                                    _searchController.clear();
                                    guideProvider.clearSearch();
                                    guideProvider.selectCategory(null);
                                  },
                                  icon: const Icon(Icons.refresh_rounded, size: 13),
                                  label: Text(
                                    context.tr('guide.clear_search'),
                                    style: const TextStyle(
                                      fontFamily: 'Cairo',
                                      fontSize: 11,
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
                          ),
                        ),
                    ],
                  ),
                ),
              ),

              // 3. Dynamic Content Slivers
              if (guideProvider.isLoading)
                const SliverFillRemaining(
                  hasScrollBody: false,
                  child: Center(
                    child: HajjkLoader(size: 36),
                  ),
                )
              else if (guideProvider.hasError)
                SliverFillRemaining(
                  hasScrollBody: false,
                  child: Center(
                    child: HajjkErrorWidget(
                      message: context.tr(guideProvider.errorTranslationKey!),
                      onRetry: () => guideProvider.loadGuideData(isRefresh: false),
                    ),
                  ),
                )
              else if (guideProvider.isFaqCategorySelected)
                _buildFaqsSliver(context, guideProvider, horizontalPad)
              else if (guideProvider.articles.isEmpty)
                _buildEmptyStateSliver(context, guideProvider)
              else
                _buildArticlesSliver(context, guideProvider, isTablet, screenWidth, horizontalPad),
            ],
          ),
        ),
      ),
      bottomNavigationBar: HomeBottomNavBar(
        currentIndex: 0,
        authProvider: authProvider,
      ),
    );
  }

  Widget _buildSearchBar(BuildContext context, bool isDark, GuideProvider provider) {
    final isRtl = context.isRtl;

    return Container(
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
              onChanged: provider.onSearchChanged,
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 13,
                color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
              ),
              decoration: InputDecoration(
                hintText: isRtl ? 'ابحث في دليل الحج...' : 'Search Hajj Guide...',
                hintStyle: TextStyle(
                  fontFamily: 'Cairo',
                  fontSize: 12.5,
                  color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                ),
                border: InputBorder.none,
                isDense: true,
                contentPadding: const EdgeInsets.symmetric(vertical: 10),
              ),
            ),
          ),
          if (provider.searchQuery.isNotEmpty)
            IconButton(
              icon: const Icon(Icons.close_rounded, size: 18),
              color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
              onPressed: () {
                _searchController.clear();
                provider.clearSearch();
              },
            ),
          const SizedBox(width: 4),
        ],
      ),
    );
  }

  Widget _buildCategorySelector(BuildContext context, bool isDark, GuideProvider provider) {
    return SizedBox(
      height: 38,
      child: ListView.builder(
        key: const Key('guide_category_list'),
        scrollDirection: Axis.horizontal,
        physics: const BouncingScrollPhysics(),
        itemCount: provider.categories.length + 1,
        itemBuilder: (context, index) {
          if (index == 0) {
            return GuideCategoryChip(
              category: null,
              isSelected: provider.selectedCategorySlug == null,
              onTap: () => provider.selectCategory(null),
            );
          }
          final category = provider.categories[index - 1];
          return GuideCategoryChip(
            category: category,
            isSelected: provider.selectedCategorySlug == category.slug,
            onTap: () => provider.selectCategory(category.slug),
          );
        },
      ),
    );
  }

  Widget _buildEmptyStateSliver(BuildContext context, GuideProvider provider) {
    final bool hasSearch = provider.searchQuery.isNotEmpty;
    final bool hasCategory = provider.selectedCategorySlug != null;

    final String title = hasSearch
        ? context.tr('guide.no_results')
        : (hasCategory ? context.tr('guide.no_articles') : context.tr('guide.content_unavailable'));

    return SliverFillRemaining(
      hasScrollBody: false,
      child: Center(
        child: HajjkEmptyState(
          icon: hasSearch ? Icons.search_off_rounded : Icons.menu_book_outlined,
          title: title,
          subtitle: hasSearch
              ? context.tr('empty_state.no_results_desc')
              : '',
          action: (hasSearch || hasCategory)
              ? ElevatedButton.icon(
                  onPressed: () {
                    _searchController.clear();
                    provider.clearSearch();
                    if (hasCategory) {
                      provider.selectCategory(null);
                    }
                  },
                  icon: const Icon(Icons.refresh_rounded, size: 16),
                  label: Text(
                    context.tr('guide.clear_search'),
                    style: const TextStyle(fontFamily: 'Cairo', fontSize: 13, fontWeight: FontWeight.w700),
                  ),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: Theme.of(context).brightness == Brightness.dark
                        ? AppColors.gold
                        : AppColors.deepEmerald,
                    foregroundColor: Theme.of(context).brightness == Brightness.dark
                        ? AppColors.darkSurface
                        : Colors.white,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                )
              : null,
        ),
      ),
    );
  }

  Widget _buildFaqsSliver(BuildContext context, GuideProvider provider, double horizontalPad) {
    if (provider.faqs.isEmpty) {
      return SliverFillRemaining(
        hasScrollBody: false,
        child: Center(
          child: HajjkEmptyState(
            icon: Icons.help_outline_rounded,
            title: context.tr('guide.no_articles'),
            subtitle: '',
          ),
        ),
      );
    }

    return SliverPadding(
      padding: EdgeInsets.fromLTRB(horizontalPad, 8, horizontalPad, 32),
      sliver: SliverList(
        delegate: SliverChildBuilderDelegate(
          (context, index) {
            final faq = provider.faqs[index];
            return ResponsiveContentWrapper(
              child: GuideFaqAccordion(faq: faq),
            );
          },
          childCount: provider.faqs.length,
        ),
      ),
    );
  }

  Widget _buildArticlesSliver(
    BuildContext context,
    GuideProvider provider,
    bool isTablet,
    double screenWidth,
    double horizontalPad,
  ) {
    final articles = provider.articles;
    final faqs = provider.faqs;

    if (isTablet) {
      final int crossAxisCount = screenWidth >= 840 ? 3 : 2;
      final double textScale = MediaQuery.textScalerOf(context).scale(1.0);
      final double cardHeight = (textScale > 1.2 ? 240.0 : 200.0) * textScale.clamp(1.0, 1.4);

      return SliverPadding(
        padding: EdgeInsets.fromLTRB(horizontalPad, 8, horizontalPad, 32),
        sliver: SliverList(
          delegate: SliverChildListDelegate([
            ResponsiveContentWrapper(
              child: GridView.builder(
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                gridDelegate: SliverGridDelegateWithFixedCrossAxisCount(
                  crossAxisCount: crossAxisCount,
                  crossAxisSpacing: 14,
                  mainAxisSpacing: 14,
                  mainAxisExtent: cardHeight,
                ),
                itemCount: articles.length,
                itemBuilder: (context, index) => GuideArticleCard(article: articles[index]),
              ),
            ),
            if (faqs.isNotEmpty) ...[
              const SizedBox(height: 24),
              ResponsiveContentWrapper(
                child: Text(
                  context.tr('guide.faq'),
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 16,
                    fontWeight: FontWeight.w800,
                    color: Theme.of(context).brightness == Brightness.dark
                        ? AppColors.darkTextPrimary
                        : AppColors.deepEmerald,
                  ),
                ),
              ),
              const SizedBox(height: 12),
              ...faqs.map((f) => ResponsiveContentWrapper(child: GuideFaqAccordion(faq: f))),
            ],
          ]),
        ),
      );
    }

    // Phone single-column list
    return SliverPadding(
      padding: EdgeInsets.fromLTRB(horizontalPad, 8, horizontalPad, 32),
      sliver: SliverList(
        delegate: SliverChildBuilderDelegate(
          (context, index) {
            if (index < articles.length) {
              return ResponsiveContentWrapper(
                child: GuideArticleCard(article: articles[index]),
              );
            }
            // Optional FAQs append at bottom when in "All" view
            final faqIndex = index - articles.length;
            if (faqIndex == 0) {
              return ResponsiveContentWrapper(
                child: Padding(
                  padding: const EdgeInsets.only(top: 16, bottom: 10),
                  child: Text(
                    context.tr('guide.faq'),
                    style: TextStyle(
                      fontFamily: 'Cairo',
                      fontSize: 15,
                      fontWeight: FontWeight.w800,
                      color: Theme.of(context).brightness == Brightness.dark
                          ? AppColors.darkTextPrimary
                          : AppColors.deepEmerald,
                    ),
                  ),
                ),
              );
            }
            final faq = faqs[faqIndex - 1];
            return ResponsiveContentWrapper(
              child: GuideFaqAccordion(faq: faq),
            );
          },
          childCount: articles.length + (faqs.isNotEmpty ? faqs.length + 1 : 0),
        ),
      ),
    );
  }
}
