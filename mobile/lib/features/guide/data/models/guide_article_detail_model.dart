import 'guide_faq_model.dart';

/// Model representing complete Hajj Guide Article Details
/// Mirrors canonical MariaDB `guide_contents` details with joined section and FAQs
class GuideArticleDetailModel {
  final int id;
  final int guideSectionId;
  final String slug;
  final String contentType;
  final String titleAr;
  final String titleEn;
  final String summaryAr;
  final String summaryEn;
  final String bodyAr;
  final String bodyEn;
  final String? noticeAr;
  final String? noticeEn;
  final int sortOrder;
  final String? publishedAt;
  final String? updatedAt;
  final String categorySlug;
  final String categoryTitleAr;
  final String categoryTitleEn;
  final String? categoryIcon;
  final List<GuideFaqModel> faqs;

  const GuideArticleDetailModel({
    required this.id,
    required this.guideSectionId,
    required this.slug,
    required this.contentType,
    required this.titleAr,
    required this.titleEn,
    required this.summaryAr,
    required this.summaryEn,
    required this.bodyAr,
    required this.bodyEn,
    this.noticeAr,
    this.noticeEn,
    required this.sortOrder,
    this.publishedAt,
    this.updatedAt,
    required this.categorySlug,
    required this.categoryTitleAr,
    required this.categoryTitleEn,
    this.categoryIcon,
    this.faqs = const [],
  });

  String localizedTitle(String langCode) => langCode == 'en' ? titleEn : titleAr;
  String localizedSummary(String langCode) => langCode == 'en' ? summaryEn : summaryAr;
  String localizedBody(String langCode) => langCode == 'en' ? bodyEn : bodyAr;
  String? localizedNotice(String langCode) {
    final notice = langCode == 'en' ? noticeEn : noticeAr;
    return (notice != null && notice.trim().isNotEmpty) ? notice : null;
  }
  String localizedCategoryTitle(String langCode) => langCode == 'en' ? categoryTitleEn : categoryTitleAr;

  /// Returns clean bullet points/paragraphs parsed from the body text
  List<String> getBodyPoints(String langCode) {
    final raw = localizedBody(langCode);
    if (raw.trim().isEmpty) return const [];
    return raw
        .split('\n')
        .map((e) => e.trim())
        .where((e) => e.isNotEmpty)
        .toList();
  }

  factory GuideArticleDetailModel.fromJson(Map<String, dynamic> json) {
    final rawFaqs = json['faqs'] as List<dynamic>? ?? [];
    final parsedFaqs = rawFaqs
        .map((e) => GuideFaqModel.fromJson(e as Map<String, dynamic>))
        .toList();

    return GuideArticleDetailModel(
      id: json['id'] is int ? json['id'] as int : int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      guideSectionId: json['guide_section_id'] is int
          ? json['guide_section_id'] as int
          : int.tryParse(json['guide_section_id']?.toString() ?? '0') ?? 0,
      slug: json['slug']?.toString() ?? '',
      contentType: json['content_type']?.toString() ?? '',
      titleAr: json['title_ar']?.toString() ?? '',
      titleEn: json['title_en']?.toString() ?? '',
      summaryAr: json['summary_ar']?.toString() ?? '',
      summaryEn: json['summary_en']?.toString() ?? '',
      bodyAr: json['body_ar']?.toString() ?? '',
      bodyEn: json['body_en']?.toString() ?? '',
      noticeAr: json['notice_ar']?.toString(),
      noticeEn: json['notice_en']?.toString(),
      sortOrder: json['sort_order'] is int ? json['sort_order'] as int : int.tryParse(json['sort_order']?.toString() ?? '0') ?? 0,
      publishedAt: json['published_at']?.toString(),
      updatedAt: json['updated_at']?.toString(),
      categorySlug: json['category_slug']?.toString() ?? '',
      categoryTitleAr: json['category_title_ar']?.toString() ?? '',
      categoryTitleEn: json['category_title_en']?.toString() ?? '',
      categoryIcon: json['category_icon']?.toString(),
      faqs: parsedFaqs,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'guide_section_id': guideSectionId,
      'slug': slug,
      'content_type': contentType,
      'title_ar': titleAr,
      'title_en': titleEn,
      'summary_ar': summaryAr,
      'summary_en': summaryEn,
      'body_ar': bodyAr,
      'body_en': bodyEn,
      'notice_ar': noticeAr,
      'notice_en': noticeEn,
      'sort_order': sortOrder,
      'published_at': publishedAt,
      'updated_at': updatedAt,
      'category_slug': categorySlug,
      'category_title_ar': categoryTitleAr,
      'category_title_en': categoryTitleEn,
      'category_icon': categoryIcon,
      'faqs': faqs.map((f) => f.toJson()).toList(),
    };
  }
}

