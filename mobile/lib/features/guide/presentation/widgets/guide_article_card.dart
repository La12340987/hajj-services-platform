import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';
import '../../data/models/guide_article_model.dart';

/// Card component representing an authentic published guide article
/// Uses approved Hajjk styling: Ivory/White surface, subtle border, soft shadow,
/// category badge, title, 2-line description, and directional "قراءة الدليل" CTA
class GuideArticleCard extends StatelessWidget {
  final GuideArticleModel article;

  const GuideArticleCard({
    super.key,
    required this.article,
  });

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
    final langCode = context.languageCode;
    final isRtl = context.isRtl;

    final title = article.localizedTitle(langCode);
    final summary = article.localizedSummary(langCode);
    final categoryTitle = article.localizedCategoryTitle(langCode);

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
          width: 0.8,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.2 : 0.04),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          borderRadius: BorderRadius.circular(14),
          onTap: () {
            Navigator.of(context).pushNamed(
              AppRoutes.guideArticle,
              arguments: {
                'slug': article.slug,
                'article': article,
              },
            );
          },
          child: Padding(
            padding: const EdgeInsets.all(14),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                // 1. Category Header Row
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Flexible(
                      child: Container(
                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3.5),
                        decoration: BoxDecoration(
                          color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.12),
                          borderRadius: BorderRadius.circular(6),
                          border: Border.all(
                            color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.25),
                            width: 0.8,
                          ),
                        ),
                        child: Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Icon(
                              _mapCategoryIcon(article.categoryIcon),
                              size: 12,
                              color: isDark ? AppColors.gold : AppColors.deepEmerald,
                            ),
                            const SizedBox(width: 4),
                            Flexible(
                              child: Text(
                                categoryTitle,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: TextStyle(
                                  fontFamily: 'Cairo',
                                  fontSize: 10.5,
                                  fontWeight: FontWeight.w700,
                                  color: isDark ? AppColors.gold : AppColors.deepEmerald,
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                    if (article.contentType == 'ritual_stage' && article.sortOrder > 0) ...[
                      const SizedBox(width: 8),
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                        decoration: BoxDecoration(
                          color: isDark ? AppColors.darkSurfaceSecondary : AppColors.warmCream,
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(
                            color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                            width: 0.8,
                          ),
                        ),
                        child: Text(
                          '${article.sortOrder}',
                          style: TextStyle(
                            fontFamily: 'Cairo',
                            fontSize: 10.5,
                            fontWeight: FontWeight.w700,
                            color: isDark ? AppColors.gold : AppColors.deepEmerald,
                          ),
                        ),
                      ),
                    ],
                  ],
                ),
                const SizedBox(height: 8),

                // 2. Article Title (Max 2 lines)
                Text(
                  title,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 14,
                    fontWeight: FontWeight.w800,
                    color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                    height: 1.3,
                  ),
                ),
                const SizedBox(height: 5),

                // 3. Summary / Excerpt (Max 2 lines)
                if (summary.isNotEmpty)
                  Text(
                    summary,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      fontFamily: 'Cairo',
                      fontSize: 12,
                      color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                      height: 1.4,
                    ),
                  ),
                const SizedBox(height: 10),

                // 4. Directional CTA: "قراءة الدليل"
                Row(
                  mainAxisAlignment: MainAxisAlignment.end,
                  children: [
                    Text(
                      context.tr('guide.read_article'),
                      style: TextStyle(
                        fontFamily: 'Cairo',
                        fontSize: 11.5,
                        fontWeight: FontWeight.w700,
                        color: isDark ? AppColors.gold : AppColors.deepEmerald,
                      ),
                    ),
                    const SizedBox(width: 4),
                    Icon(
                      isRtl ? Icons.arrow_back_rounded : Icons.arrow_forward_rounded,
                      size: 13,
                      color: isDark ? AppColors.gold : AppColors.deepEmerald,
                    ),
                  ],
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
