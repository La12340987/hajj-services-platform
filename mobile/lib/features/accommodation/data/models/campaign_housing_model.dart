/// Campaign Housing & Accommodation Model
/// Mirrors fields from `HousingRepository::getAllPublished` and `AccommodationApiController`
class CampaignHousingModel {
  final int id;
  final int campaignId;
  final int housingLocationId;
  final String? accommodationName;
  final String? accommodationType;
  final String? address;
  final String? roomType;
  final int? roomCapacity;
  final String? bathroomType;
  final int? bathroomCount;
  final String? airConditioning;
  final String? accessibilityFeatures;
  final String? distanceFromRelevantSite;
  final double? latitude;
  final double? longitude;
  final String? notesAr;
  final String? notesEn;

  // Joined Relational Data
  final String? locationNameAr;
  final String? locationNameEn;
  final String? locationCode;
  final String? campaignSlug;
  final String? campaignNameAr;
  final String? campaignNameEn;
  final String? companyNameAr;
  final String? companyNameEn;
  final String? verificationSummary;
  final String? visibilityStatus;

  const CampaignHousingModel({
    required this.id,
    required this.campaignId,
    required this.housingLocationId,
    this.accommodationName,
    this.accommodationType,
    this.address,
    this.roomType,
    this.roomCapacity,
    this.bathroomType,
    this.bathroomCount,
    this.airConditioning,
    this.accessibilityFeatures,
    this.distanceFromRelevantSite,
    this.latitude,
    this.longitude,
    this.notesAr,
    this.notesEn,
    this.locationNameAr,
    this.locationNameEn,
    this.locationCode,
    this.campaignSlug,
    this.campaignNameAr,
    this.campaignNameEn,
    this.companyNameAr,
    this.companyNameEn,
    this.verificationSummary,
    this.visibilityStatus,
  });

  bool get isPublished => visibilityStatus == 'published';

  String localizedLocationName(String langCode) =>
      langCode == 'en' ? (locationNameEn ?? '') : (locationNameAr ?? '');

  String localizedCampaignName(String langCode) {
    if (langCode == 'en') {
      return (campaignNameEn != null && campaignNameEn!.isNotEmpty)
          ? campaignNameEn!
          : (campaignNameAr ?? '');
    }
    return (campaignNameAr != null && campaignNameAr!.isNotEmpty)
        ? campaignNameAr!
        : (campaignNameEn ?? '');
  }

  String localizedCompanyName(String langCode) {
    if (langCode == 'en') {
      return (companyNameEn != null && companyNameEn!.isNotEmpty)
          ? companyNameEn!
          : (companyNameAr ?? '');
    }
    return (companyNameAr != null && companyNameAr!.isNotEmpty)
        ? companyNameAr!
        : (companyNameEn ?? '');
  }

  String? localizedNotes(String langCode) {
    if (langCode == 'en') {
      return (notesEn != null && notesEn!.isNotEmpty) ? notesEn : notesAr;
    }
    return (notesAr != null && notesAr!.isNotEmpty) ? notesAr : notesEn;
  }

  factory CampaignHousingModel.fromJson(Map<String, dynamic> json) {
    return CampaignHousingModel(
      id: json['id'] is int ? json['id'] as int : int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      campaignId: json['campaign_id'] is int
          ? json['campaign_id'] as int
          : int.tryParse(json['campaign_id']?.toString() ?? '0') ?? 0,
      housingLocationId: json['housing_location_id'] is int
          ? json['housing_location_id'] as int
          : int.tryParse(json['housing_location_id']?.toString() ?? '0') ?? 0,
      accommodationName: json['accommodation_name']?.toString(),
      accommodationType: json['accommodation_type']?.toString(),
      address: json['address']?.toString(),
      roomType: json['room_type']?.toString(),
      roomCapacity: json['room_capacity'] != null ? int.tryParse(json['room_capacity'].toString()) : null,
      bathroomType: json['bathroom_type']?.toString(),
      bathroomCount: json['bathroom_count'] != null ? int.tryParse(json['bathroom_count'].toString()) : null,
      airConditioning: json['air_conditioning']?.toString(),
      accessibilityFeatures: json['accessibility_features']?.toString(),
      distanceFromRelevantSite: json['distance_from_relevant_site']?.toString(),
      latitude: json['latitude'] != null ? double.tryParse(json['latitude'].toString()) : null,
      longitude: json['longitude'] != null ? double.tryParse(json['longitude'].toString()) : null,
      notesAr: json['notes_ar']?.toString(),
      notesEn: json['notes_en']?.toString(),
      locationNameAr: json['location_name_ar']?.toString(),
      locationNameEn: json['location_name_en']?.toString(),
      locationCode: json['location_code']?.toString(),
      campaignSlug: json['campaign_slug']?.toString(),
      campaignNameAr: json['campaign_name_ar']?.toString(),
      campaignNameEn: json['campaign_name_en']?.toString(),
      companyNameAr: json['company_name_ar']?.toString(),
      companyNameEn: json['company_name_en']?.toString(),
      verificationSummary: json['verification_summary']?.toString(),
      visibilityStatus: json['visibility_status']?.toString(),
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'campaign_id': campaignId,
      'housing_location_id': housingLocationId,
      'accommodation_name': accommodationName,
      'accommodation_type': accommodationType,
      'address': address,
      'room_type': roomType,
      'room_capacity': roomCapacity,
      'bathroom_type': bathroomType,
      'bathroom_count': bathroomCount,
      'air_conditioning': airConditioning,
      'accessibility_features': accessibilityFeatures,
      'distance_from_relevant_site': distanceFromRelevantSite,
      'latitude': latitude,
      'longitude': longitude,
      'notes_ar': notesAr,
      'notes_en': notesEn,
      'location_name_ar': locationNameAr,
      'location_name_en': locationNameEn,
      'location_code': locationCode,
      'campaign_slug': campaignSlug,
      'campaign_name_ar': campaignNameAr,
      'campaign_name_en': campaignNameEn,
      'company_name_ar': companyNameAr,
      'company_name_en': companyNameEn,
      'verification_summary': verificationSummary,
      'visibility_status': visibilityStatus,
    };
  }
}
