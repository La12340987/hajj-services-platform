/// Model representing a Hajj Guide Article preview item in list/grid
/// Mirrors canonical MariaDB `guide_contents` schema
class GuideArticleModel {
  final int id;
  final String slug;
  final String contentType;
  final String titleAr;
  final String titleEn;
  final String summaryAr;
  final String summaryEn;
  final int sortOrder;
  final String? publishedAt;
  final String? updatedAt;
  final String categorySlug;
  final String categoryTitleAr;
  final String categoryTitleEn;
  final String? categoryIcon;

  const GuideArticleModel({
    required this.id,
    required this.slug,
    required this.contentType,
    required this.titleAr,
    required this.titleEn,
    required this.summaryAr,
    required this.summaryEn,
    required this.sortOrder,
    this.publishedAt,
    this.updatedAt,
    required this.categorySlug,
    required this.categoryTitleAr,
    required this.categoryTitleEn,
    this.categoryIcon,
  });

  String localizedTitle(String langCode) => langCode == 'en' ? titleEn : titleAr;
  String localizedSummary(String langCode) => langCode == 'en' ? summaryEn : summaryAr;
  String localizedCategoryTitle(String langCode) => langCode == 'en' ? categoryTitleEn : categoryTitleAr;

  factory GuideArticleModel.fromJson(Map<String, dynamic> json) {
    return GuideArticleModel(
      id: json['id'] is int ? json['id'] as int : int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      slug: json['slug']?.toString() ?? '',
      contentType: json['content_type']?.toString() ?? '',
      titleAr: json['title_ar']?.toString() ?? '',
      titleEn: json['title_en']?.toString() ?? '',
      summaryAr: json['summary_ar']?.toString() ?? '',
      summaryEn: json['summary_en']?.toString() ?? '',
      sortOrder: json['sort_order'] is int ? json['sort_order'] as int : int.tryParse(json['sort_order']?.toString() ?? '0') ?? 0,
      publishedAt: json['published_at']?.toString(),
      updatedAt: json['updated_at']?.toString(),
      categorySlug: json['category_slug']?.toString() ?? '',
      categoryTitleAr: json['category_title_ar']?.toString() ?? '',
      categoryTitleEn: json['category_title_en']?.toString() ?? '',
      categoryIcon: json['category_icon']?.toString(),
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'slug': slug,
      'content_type': contentType,
      'title_ar': titleAr,
      'title_en': titleEn,
      'summary_ar': summaryAr,
      'summary_en': summaryEn,
      'sort_order': sortOrder,
      'published_at': publishedAt,
      'updated_at': updatedAt,
      'category_slug': categorySlug,
      'category_title_ar': categoryTitleAr,
      'category_title_en': categoryTitleEn,
      'category_icon': categoryIcon,
    };
  }
}

