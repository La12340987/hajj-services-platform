/// Model representing a Hajj Guide FAQ
/// Mirrors canonical MariaDB `guide_faqs` schema
class GuideFaqModel {
  final int id;
  final int guideSectionId;
  final String questionAr;
  final String questionEn;
  final String answerAr;
  final String answerEn;
  final int sortOrder;
  final String? sectionSlug;
  final String? sectionTitleAr;
  final String? sectionTitleEn;

  const GuideFaqModel({
    required this.id,
    required this.guideSectionId,
    required this.questionAr,
    required this.questionEn,
    required this.answerAr,
    required this.answerEn,
    required this.sortOrder,
    this.sectionSlug,
    this.sectionTitleAr,
    this.sectionTitleEn,
  });

  String localizedQuestion(String langCode) => langCode == 'en' ? questionEn : questionAr;
  String localizedAnswer(String langCode) => langCode == 'en' ? answerEn : answerAr;
  String? localizedSectionTitle(String langCode) => langCode == 'en' ? sectionTitleEn : sectionTitleAr;

  factory GuideFaqModel.fromJson(Map<String, dynamic> json) {
    return GuideFaqModel(
      id: json['id'] is int ? json['id'] as int : int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      guideSectionId: json['guide_section_id'] is int
          ? json['guide_section_id'] as int
          : int.tryParse(json['guide_section_id']?.toString() ?? '0') ?? 0,
      questionAr: json['question_ar']?.toString() ?? '',
      questionEn: json['question_en']?.toString() ?? '',
      answerAr: json['answer_ar']?.toString() ?? '',
      answerEn: json['answer_en']?.toString() ?? '',
      sortOrder: json['sort_order'] is int ? json['sort_order'] as int : int.tryParse(json['sort_order']?.toString() ?? '0') ?? 0,
      sectionSlug: json['section_slug']?.toString(),
      sectionTitleAr: json['section_title_ar']?.toString(),
      sectionTitleEn: json['section_title_en']?.toString(),
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'guide_section_id': guideSectionId,
      'question_ar': questionAr,
      'question_en': questionEn,
      'answer_ar': answerAr,
      'answer_en': answerEn,
      'sort_order': sortOrder,
      'section_slug': sectionSlug,
      'section_title_ar': sectionTitleAr,
      'section_title_en': sectionTitleEn,
    };
  }
}

