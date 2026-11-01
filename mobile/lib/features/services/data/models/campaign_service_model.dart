/// Campaign Additional Service Model
/// Mirrors fields from `ServiceRepository::getByCampaignId`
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
  });

  String localizedName(String langCode) => langCode == 'en' ? (nameEn ?? '') : (nameAr ?? '');
  String? localizedDetails(String langCode) => langCode == 'en' ? (detailsEn ?? detailsAr) : (detailsAr ?? detailsEn);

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
    };
  }
}

