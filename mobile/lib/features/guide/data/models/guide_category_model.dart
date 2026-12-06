/// Model representing a Hajj Guide Category / Section
/// Mirrors canonical MariaDB `guide_sections` schema
class GuideCategoryModel {
  final int id;
  final String slug;
  final String titleAr;
  final String titleEn;
  final String descriptionAr;
  final String descriptionEn;
  final String? icon;
  final int sortOrder;

  const GuideCategoryModel({
    required this.id,
    required this.slug,
    required this.titleAr,
    required this.titleEn,
    required this.descriptionAr,
    required this.descriptionEn,
    this.icon,
    required this.sortOrder,
  });

  String localizedTitle(String langCode) => langCode == 'en' ? titleEn : titleAr;
  String localizedDescription(String langCode) => langCode == 'en' ? descriptionEn : descriptionAr;

  factory GuideCategoryModel.fromJson(Map<String, dynamic> json) {
    return GuideCategoryModel(
      id: json['id'] is int ? json['id'] as int : int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      slug: json['slug']?.toString() ?? '',
      titleAr: json['title_ar']?.toString() ?? '',
      titleEn: json['title_en']?.toString() ?? '',
      descriptionAr: json['description_ar']?.toString() ?? '',
      descriptionEn: json['description_en']?.toString() ?? '',
      icon: json['icon']?.toString(),
      sortOrder: json['sort_order'] is int ? json['sort_order'] as int : int.tryParse(json['sort_order']?.toString() ?? '0') ?? 0,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'slug': slug,
      'title_ar': titleAr,
      'title_en': titleEn,
      'description_ar': descriptionAr,
      'description_en': descriptionEn,
      'icon': icon,
      'sort_order': sortOrder,
    };
  }
}

