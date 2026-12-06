import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/responsive/responsive_layout.dart';
import '../../../../core/widgets/hajjk_empty_state.dart';
import '../../../../core/widgets/hajjk_error_widget.dart';
import '../../../../core/widgets/hajjk_loader.dart';
import '../../data/guide_repository.dart';
import '../../data/models/guide_article_model.dart';
import '../controllers/guide_article_details_provider.dart';
import '../widgets/guide_faq_accordion.dart';

/// Hajj Guide Article Details Screen
/// High-readability educational surface presenting official ritual steps, directives, and section FAQs
class GuideArticleDetailsScreen extends StatefulWidget {
  final String slug;
  final GuideArticleModel? initialPlaceholder;

  const GuideArticleDetailsScreen({
    super.key,
    required this.slug,
    this.initialPlaceholder,
  });

  @override
  State<GuideArticleDetailsScreen> createState() => _GuideArticleDetailsScreenState();
}

class _GuideArticleDetailsScreenState extends State<GuideArticleDetailsScreen> {
  late final GuideArticleDetailsProvider _provider;

  @override
  void initState() {
    super.initState();
    final repository = context.read<GuideRepository>();
    _provider = GuideArticleDetailsProvider(
      repository: repository,
      slug: widget.slug,
      initialPlaceholder: widget.initialPlaceholder,
    );
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _provider.loadArticleDetails();
    });
  }

  @override
  void dispose() {
    _provider.dispose();
    super.dispose();
  }

  IconData _mapCategoryIcon(String? iconName) {
    switch (iconName) {
      case 'kaaba':
        return Icons.mosque_rounded;
      case 'heart':
        return Icons.favorite_rounded;
      case 'alert-triangle':
        return Icons.warning_amber_rounded;
      case 'briefcase':
        return Icons.checklist_rounded;
      case 'info':
        return Icons.info_outline_rounded;
      default:
        return Icons.menu_book_rounded;
    }
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final isRtl = context.isRtl;

    return ChangeNotifierProvider.value(
      value: _provider,
      child: Consumer<GuideArticleDetailsProvider>(
        builder: (context, provider, _) {
          return Scaffold(
            backgroundColor: isDark ? AppColors.darkBackground : AppColors.lightBackground,
            appBar: AppBar(
              backgroundColor: isDark ? AppColors.darkSurface : Colors.white,
              elevation: 0.5,
              scrolledUnderElevation: 1.0,
              leading: IconButton(
                icon: Icon(
                  isRtl ? Icons.arrow_forward_ios_rounded : Icons.arrow_back_ios_rounded,
                  size: 18,
                  color: isDark ? AppColors.gold : AppColors.deepEmerald,
                ),
                onPressed: () => Navigator.of(context).maybePop(),
              ),
              title: Text(
                provider.article?.localizedCategoryTitle(context.languageCode) ??
                    provider.placeholderArticle?.localizedCategoryTitle(context.languageCode) ??
                    context.tr('guide.title'),
                style: TextStyle(
                  fontFamily: 'Cairo',
                  fontSize: 15,
                  fontWeight: FontWeight.w700,
                  color: isDark ? AppColors.darkTextPrimary : AppColors.deepEmerald,
                ),
              ),
              centerTitle: true,
            ),
            body: SafeArea(
              child: _buildBody(context, provider, isDark),
            ),
          );
        },
      ),
    );
  }

  Widget _buildBody(BuildContext context, GuideArticleDetailsProvider provider, bool isDark) {
    if (provider.isLoading && provider.article == null && provider.placeholderArticle == null) {
      return const Center(child: HajjkLoader(size: 38));
    }

    if (provider.isNotFound) {
      return Center(
        child: HajjkEmptyState(
          icon: Icons.article_outlined,
          title: context.tr('guide.article_unavailable'),
          subtitle: '',
          action: ElevatedButton.icon(
            onPressed: () => Navigator.of(context).maybePop(),
            icon: const Icon(Icons.arrow_back_rounded, size: 16),
            label: Text(
              context.tr('nav.guide'),
              style: const TextStyle(fontFamily: 'Cairo', fontWeight: FontWeight.w700),
            ),
            style: ElevatedButton.styleFrom(
              backgroundColor: AppColors.deepEmerald,
              foregroundColor: Colors.white,
            ),
          ),
        ),
      );
    }

    if (provider.hasError && provider.article == null) {
      return Center(
        child: HajjkErrorWidget(
          message: context.tr(provider.errorTranslationKey!),
          onRetry: () => provider.loadArticleDetails(isRefresh: false),
        ),
      );
    }

    final article = provider.article;
    final placeholder = provider.placeholderArticle;
    final langCode = context.languageCode;

    final title = article?.localizedTitle(langCode) ?? placeholder?.localizedTitle(langCode) ?? '';
    final summary = article?.localizedSummary(langCode) ?? placeholder?.localizedSummary(langCode) ?? '';
    final categoryTitle = article?.localizedCategoryTitle(langCode) ?? placeholder?.localizedCategoryTitle(langCode) ?? '';
    final categoryIcon = article?.categoryIcon ?? placeholder?.categoryIcon;
    final notice = article?.localizedNotice(langCode);
    final points = article?.getBodyPoints(langCode) ?? const [];
    final faqs = article?.faqs ?? const [];
    final updatedAt = article?.updatedAt ?? article?.publishedAt;

    final double horizontalPad = ResponsiveBreakpoints.horizontalPadding(context);

    return RefreshIndicator(
      onRefresh: () => provider.loadArticleDetails(isRefresh: true),
      color: isDark ? AppColors.gold : AppColors.deepEmerald,
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(parent: BouncingScrollPhysics()),
        child: Align(
          alignment: Alignment.topCenter,
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 780),
            child: Padding(
              padding: EdgeInsets.fromLTRB(horizontalPad, 20, horizontalPad, 36),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // 1. Category Badge Row
                  Row(
                    children: [
                      Flexible(
                        child: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                          decoration: BoxDecoration(
                            color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.12),
                            borderRadius: BorderRadius.circular(8),
                            border: Border.all(
                              color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.3),
                              width: 0.8,
                            ),
                          ),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Icon(
                                _mapCategoryIcon(categoryIcon),
                                size: 14,
                                color: isDark ? AppColors.gold : AppColors.deepEmerald,
                              ),
                              const SizedBox(width: 6),
                              Flexible(
                                child: Text(
                                  categoryTitle,
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: TextStyle(
                                    fontFamily: 'Cairo',
                                    fontSize: 11.5,
                                    fontWeight: FontWeight.w700,
                                    color: isDark ? AppColors.gold : AppColors.deepEmerald,
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                      if (article != null && article.sortOrder > 0) ...[
                        const SizedBox(width: 8),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                          decoration: BoxDecoration(
                            color: isDark ? AppColors.darkSurfaceSecondary : AppColors.lightSurfaceSecondary,
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(
                              color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                              width: 0.8,
                            ),
                          ),
                          child: Text(
                            '#${article.sortOrder}',
                            style: TextStyle(
                              fontFamily: 'Cairo',
                              fontSize: 11,
                              fontWeight: FontWeight.w700,
                              color: isDark ? AppColors.gold : AppColors.deepEmerald,
                            ),
                          ),
                        ),
                      ],
                    ],
                  ),
                  const SizedBox(height: 14),

                  // 2. Localized Article Title
                  Text(
                    title,
                    style: TextStyle(
                      fontFamily: 'Cairo',
                      fontSize: 21,
                      fontWeight: FontWeight.w800,
                      color: isDark ? AppColors.darkTextPrimary : AppColors.deepEmerald,
                      height: 1.35,
                    ),
                  ),
                  const SizedBox(height: 12),

                  // 3. Localized Summary / Excerpt Card
                  if (summary.isNotEmpty)
                    Container(
                      width: double.infinity,
                      padding: const EdgeInsets.all(14),
                      decoration: BoxDecoration(
                        color: isDark ? AppColors.darkSurface : AppColors.lightSurfaceSecondary,
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(
                          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                          width: 1,
                        ),
                      ),
                      child: Text(
                        summary,
                        style: TextStyle(
                          fontFamily: 'Cairo',
                          fontSize: 13,
                          color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                          height: 1.5,
                        ),
                      ),
                    ),
                  const SizedBox(height: 18),

                  // 4. Important Directive / Notice Callout Box
                  if (notice != null && notice.isNotEmpty) ...[
                    Container(
                      width: double.infinity,
                      padding: const EdgeInsets.all(14),
                      decoration: BoxDecoration(
                        color: isDark
                            ? AppColors.gold.withValues(alpha: 0.12)
                            : AppColors.gold.withValues(alpha: 0.15),
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(
                          color: AppColors.gold.withValues(alpha: 0.6),
                          width: 1.2,
                        ),
                      ),
                      child: Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Padding(
                            padding: EdgeInsetsDirectional.only(end: 10, top: 2),
                            child: Icon(
                              Icons.info_outline_rounded,
                              size: 20,
                              color: AppColors.gold,
                            ),
                          ),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  context.tr('guide.important_notice'),
                                  style: TextStyle(
                                    fontFamily: 'Cairo',
                                    fontSize: 12.5,
                                    fontWeight: FontWeight.w700,
                                    color: isDark ? AppColors.gold : AppColors.darkEmerald,
                                  ),
                                ),
                                const SizedBox(height: 4),
                                Text(
                                  notice,
                                  style: TextStyle(
                                    fontFamily: 'Cairo',
                                    fontSize: 12,
                                    fontWeight: FontWeight.w600,
                                    color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                                    height: 1.5,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 20),
                  ],

                  // 5. Body Points / Paragraphs
                  if (points.isNotEmpty) ...[
                    Text(
                      context.tr('guide.steps_and_points'),
                      style: TextStyle(
                        fontFamily: 'Cairo',
                        fontSize: 15,
                        fontWeight: FontWeight.w800,
                        color: isDark ? AppColors.darkTextPrimary : AppColors.deepEmerald,
                      ),
                    ),
                    const SizedBox(height: 12),
                    ...points.map(
                      (point) => Container(
                        margin: const EdgeInsets.only(bottom: 12),
                        padding: const EdgeInsets.all(14),
                        decoration: BoxDecoration(
                          color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(
                            color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                            width: 1,
                          ),
                        ),
                        child: Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Container(
                              margin: const EdgeInsetsDirectional.only(end: 10, top: 3),
                              width: 8,
                              height: 8,
                              decoration: BoxDecoration(
                                color: isDark ? AppColors.gold : AppColors.deepEmerald,
                                shape: BoxShape.circle,
                              ),
                            ),
                            Expanded(
                              child: Text(
                                point,
                                style: TextStyle(
                                  fontFamily: 'Cairo',
                                  fontSize: 13.5,
                                  color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                                  height: 1.6,
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                    const SizedBox(height: 16),
                  ],

                  // 6. Section FAQs Accordion
                  if (faqs.isNotEmpty) ...[
                    const SizedBox(height: 8),
                    Text(
                      context.tr('guide.faq'),
                      style: TextStyle(
                        fontFamily: 'Cairo',
                        fontSize: 15,
                        fontWeight: FontWeight.w800,
                        color: isDark ? AppColors.darkTextPrimary : AppColors.deepEmerald,
                      ),
                    ),
                    const SizedBox(height: 12),
                    ...faqs.map((f) => GuideFaqAccordion(faq: f)),
                    const SizedBox(height: 16),
                  ],

                  // 7. Last Updated Metadata
                  if (updatedAt != null && updatedAt.isNotEmpty) ...[
                    const Divider(height: 32),
                    Row(
                      children: [
                        Icon(
                          Icons.update_rounded,
                          size: 14,
                          color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                        ),
                        const SizedBox(width: 6),
                        Text(
                          '${context.tr('guide.last_updated')}: ${updatedAt.length >= 10 ? updatedAt.substring(0, 10) : updatedAt}',
                          style: TextStyle(
                            fontFamily: 'Cairo',
                            fontSize: 11,
                            color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                          ),
                        ),
                      ],
                    ),
                  ],
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}
