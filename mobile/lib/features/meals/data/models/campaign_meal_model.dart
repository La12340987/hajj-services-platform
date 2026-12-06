import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';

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
  final String? campaignSlug;
  final String? verificationSummary;
  final String? visibilityStatus;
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
    this.campaignSlug,
    this.verificationSummary,
    this.visibilityStatus,
    this.companyNameAr,
    this.companyNameEn,
  });

  bool get isPublished => visibilityStatus == 'published';

  String localizedMealName(String langCode) {
    if (langCode == 'en' && mealNameEn != null && mealNameEn!.trim().isNotEmpty) {
      return mealNameEn!.trim();
    }
    return mealNameAr?.trim() ?? mealNameEn?.trim() ?? '';
  }

  String localizedTypeName(String langCode) {
    if (langCode == 'en' && typeNameEn != null && typeNameEn!.trim().isNotEmpty) {
      return typeNameEn!.trim();
    }
    return typeNameAr?.trim() ?? typeNameEn?.trim() ?? '';
  }

  String localizedCampaignName(String langCode) {
    if (langCode == 'en' && campaignNameEn != null && campaignNameEn!.trim().isNotEmpty) {
      return campaignNameEn!.trim();
    }
    return campaignNameAr?.trim() ?? campaignNameEn?.trim() ?? '';
  }

  String localizedCompanyName(String langCode) {
    if (langCode == 'en' && companyNameEn != null && companyNameEn!.trim().isNotEmpty) {
      return companyNameEn!.trim();
    }
    return companyNameAr?.trim() ?? companyNameEn?.trim() ?? '';
  }

  String localizedNotes(String langCode) {
    if (langCode == 'en' && notesEn != null && notesEn!.trim().isNotEmpty) {
      return notesEn!.trim();
    }
    return notesAr?.trim() ?? notesEn?.trim() ?? '';
  }

  /// Map backend canonical category codes to translated labels
  String localizedCategory(BuildContext context) {
    final cat = mealCategory?.toLowerCase().trim();
    switch (cat) {
      case 'packaged':
        return context.tr('meals.cat_packaged');
      case 'fresh_buffet':
        return context.tr('meals.cat_fresh_buffet');
      case 'snack_box':
        return context.tr('meals.cat_snack_box');
      case 'other':
      default:
        return cat != null && cat.isNotEmpty ? context.tr('meals.cat_other') : '';
    }
  }

  /// Map backend meal type code or localized name
  String localizedMealType(BuildContext context, String langCode) {
    final fromBackend = localizedTypeName(langCode);
    if (fromBackend.isNotEmpty) return fromBackend;

    final code = typeCode?.toLowerCase().trim();
    switch (code) {
      case 'breakfast':
        return context.tr('meals.type_breakfast');
      case 'lunch':
        return context.tr('meals.type_lunch');
      case 'dinner':
        return context.tr('meals.type_dinner');
      case 'refreshment':
        return context.tr('meals.type_refreshment');
      case 'other':
      default:
        return code != null && code.isNotEmpty ? context.tr('meals.type_other') : '';
    }
  }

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
      campaignSlug: json['campaign_slug']?.toString(),
      verificationSummary: json['verification_summary']?.toString(),
      visibilityStatus: json['visibility_status']?.toString(),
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
      'campaign_slug': campaignSlug,
      'verification_summary': verificationSummary,
      'visibility_status': visibilityStatus,
      'company_name_ar': companyNameAr,
      'company_name_en': companyNameEn,
    };
  }
}
