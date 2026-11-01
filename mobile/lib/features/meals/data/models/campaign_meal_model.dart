/// Campaign Meal & Catering Model
/// Mirrors fields from `MealRepository::getAllPublished` and `MealApiController`
class CampaignMealModel {
  final int id;
  final int campaignId;
  final int mealTypeId;
  final String? mealCategory;
  final String? mealNameAr;
  final String? mealNameEn;
  final String? servingTime;
  final String? daysAvailable;
  final bool includedInPrice;
  final String? dietaryNotes;
  final String? notesAr;
  final String? notesEn;

  // Joined Relational Data
  final String? typeNameAr;
  final String? typeNameEn;
  final String? typeCode;
  final String? campaignNameAr;
  final String? campaignNameEn;
  final String? companyNameAr;
  final String? companyNameEn;

  const CampaignMealModel({
    required this.id,
    required this.campaignId,
    required this.mealTypeId,
    this.mealCategory,
    this.mealNameAr,
    this.mealNameEn,
    this.servingTime,
    this.daysAvailable,
    required this.includedInPrice,
    this.dietaryNotes,
    this.notesAr,
    this.notesEn,
    this.typeNameAr,
    this.typeNameEn,
    this.typeCode,
    this.campaignNameAr,
    this.campaignNameEn,
    this.companyNameAr,
    this.companyNameEn,
  });

  String localizedMealName(String langCode) =>
      langCode == 'en' ? (mealNameEn ?? '') : (mealNameAr ?? '');

  String localizedTypeName(String langCode) =>
      langCode == 'en' ? (typeNameEn ?? '') : (typeNameAr ?? '');

  factory CampaignMealModel.fromJson(Map<String, dynamic> json) {
    return CampaignMealModel(
      id: json['id'] is int ? json['id'] as int : int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      campaignId: json['campaign_id'] is int
          ? json['campaign_id'] as int
          : int.tryParse(json['campaign_id']?.toString() ?? '0') ?? 0,
      mealTypeId: json['meal_type_id'] is int
          ? json['meal_type_id'] as int
          : int.tryParse(json['meal_type_id']?.toString() ?? '0') ?? 0,
      mealCategory: json['meal_category']?.toString(),
      mealNameAr: json['meal_name_ar']?.toString(),
      mealNameEn: json['meal_name_en']?.toString(),
      servingTime: json['serving_time']?.toString(),
      daysAvailable: json['days_available']?.toString(),
      includedInPrice: json['included_in_price'] == 1 ||
          json['included_in_price'] == true ||
          json['included_in_price'] == '1',
      dietaryNotes: json['dietary_notes']?.toString(),
      notesAr: json['notes_ar']?.toString(),
      notesEn: json['notes_en']?.toString(),
      typeNameAr: json['type_name_ar']?.toString(),
      typeNameEn: json['type_name_en']?.toString(),
      typeCode: json['type_code']?.toString(),
      campaignNameAr: json['campaign_name_ar']?.toString(),
      campaignNameEn: json['campaign_name_en']?.toString(),
      companyNameAr: json['company_name_ar']?.toString(),
      companyNameEn: json['company_name_en']?.toString(),
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'campaign_id': campaignId,
      'meal_type_id': mealTypeId,
      'meal_category': mealCategory,
      'meal_name_ar': mealNameAr,
      'meal_name_en': mealNameEn,
      'serving_time': servingTime,
      'days_available': daysAvailable,
      'included_in_price': includedInPrice ? 1 : 0,
      'dietary_notes': dietaryNotes,
      'notes_ar': notesAr,
      'notes_en': notesEn,
      'type_name_ar': typeNameAr,
      'type_name_en': typeNameEn,
      'type_code': typeCode,
      'campaign_name_ar': campaignNameAr,
      'campaign_name_en': campaignNameEn,
      'company_name_ar': companyNameAr,
      'company_name_en': companyNameEn,
    };
  }
}

