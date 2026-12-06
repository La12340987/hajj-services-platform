/// Campaign Additional Service Model
/// Mirrors fields from `ServiceRepository::getByCampaignId` and `ServiceRepository::getPublishedCampaignServices`
class CampaignServiceModel {
  final int id;
  final int campaignId;
  final int serviceId;
  final bool isIncluded;
  final double? additionalCost;
  final String? detailsAr;
  final String? detailsEn;

  // Joined Service Master Data
  final String? code;
  final String? nameAr;
  final String? nameEn;
  final String? category;
  final String? icon;

  // Campaign & Company Provenance Data
  final String? campaignNameAr;
  final String? campaignNameEn;
  final String? campaignSlug;
  final String? verificationSummary;
  final String? visibilityStatus;
  final String? companyNameAr;
  final String? companyNameEn;

  const CampaignServiceModel({
    required this.id,
    required this.campaignId,
    required this.serviceId,
    required this.isIncluded,
    this.additionalCost,
    this.detailsAr,
    this.detailsEn,
    this.code,
    this.nameAr,
    this.nameEn,
    this.category,
    this.icon,
    this.campaignNameAr,
    this.campaignNameEn,
    this.campaignSlug,
    this.verificationSummary,
    this.visibilityStatus,
    this.companyNameAr,
    this.companyNameEn,
  });

  bool get isPublished => visibilityStatus == null || visibilityStatus == 'published';

  String localizedName(String langCode) => langCode == 'en' ? (nameEn ?? '') : (nameAr ?? '');
  String? localizedDetails(String langCode) => langCode == 'en' ? (detailsEn ?? detailsAr) : (detailsAr ?? detailsEn);
  String localizedCampaignName(String langCode) =>
      langCode == 'en' ? (campaignNameEn ?? campaignNameAr ?? '') : (campaignNameAr ?? campaignNameEn ?? '');
  String localizedCompanyName(String langCode) =>
      langCode == 'en' ? (companyNameEn ?? companyNameAr ?? '') : (companyNameAr ?? companyNameEn ?? '');

  factory CampaignServiceModel.fromJson(Map<String, dynamic> json) {
    return CampaignServiceModel(
      id: json['id'] is int ? json['id'] as int : int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      campaignId: json['campaign_id'] is int
          ? json['campaign_id'] as int
          : int.tryParse(json['campaign_id']?.toString() ?? '0') ?? 0,
      serviceId: json['service_id'] is int
          ? json['service_id'] as int
          : int.tryParse(json['service_id']?.toString() ?? '0') ?? 0,
      isIncluded: json['is_included'] == 1 || json['is_included'] == true || json['is_included'] == '1',
      additionalCost: json['additional_cost'] != null ? double.tryParse(json['additional_cost'].toString()) : null,
      detailsAr: json['details_ar']?.toString(),
      detailsEn: json['details_en']?.toString(),
      code: json['code']?.toString(),
      nameAr: json['name_ar']?.toString(),
      nameEn: json['name_en']?.toString(),
      category: json['category']?.toString(),
      icon: json['icon']?.toString(),
      campaignNameAr: json['campaign_name_ar']?.toString(),
      campaignNameEn: json['campaign_name_en']?.toString(),
      campaignSlug: json['campaign_slug']?.toString() ?? json['slug']?.toString(),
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
      'service_id': serviceId,
      'is_included': isIncluded ? 1 : 0,
      'additional_cost': additionalCost,
      'details_ar': detailsAr,
      'details_en': detailsEn,
      'code': code,
      'name_ar': nameAr,
      'name_en': nameEn,
      'category': category,
      'icon': icon,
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
