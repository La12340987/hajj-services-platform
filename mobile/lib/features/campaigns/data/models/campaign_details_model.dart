import '../../../../core/utils/trust_evaluator.dart';
import 'campaign_model.dart';
import 'company_model.dart';

/// Complete Campaign Profile Model matching GET /api/v1/campaigns/{id}
class CampaignDetailsModel {
  final int id;
  final String name;
  final String nameAr;
  final String nameEn;
  final String slug;
  final int seasonYear;
  final String? featuredImageUrl;
  final CampaignDetailCompany company;
  final CampaignDetailCategory category;
  final CampaignDetailPermit permit;
  final CampaignDetailPricing pricing;
  final CampaignDetailLocation location;
  final String? description;
  final CampaignDetailVerification verification;
  final CampaignDetailExternalRegistration externalRegistration;
  final CampaignDetailContact officialContact;
  final List<CampaignHousingItem> housing;
  final List<CampaignTransportationItem> transportation;
  final List<CampaignMealItem> meals;
  final List<CampaignServiceItem> services;
  final String? lastUpdated;

  const CampaignDetailsModel({
    required this.id,
    required this.name,
    required this.nameAr,
    required this.nameEn,
    required this.slug,
    required this.seasonYear,
    this.featuredImageUrl,
    required this.company,
    required this.category,
    required this.permit,
    required this.pricing,
    required this.location,
    this.description,
    required this.verification,
    required this.externalRegistration,
    required this.officialContact,
    required this.housing,
    required this.transportation,
    required this.meals,
    required this.services,
    this.lastUpdated,
  });

  String localizedName(String langCode) =>
      langCode == 'en' ? (nameEn.isNotEmpty ? nameEn : name) : (nameAr.isNotEmpty ? nameAr : name);

  String localizedCompanyName(String langCode) =>
      langCode == 'en' ? (company.nameEn.isNotEmpty ? company.nameEn : company.name) : (company.nameAr.isNotEmpty ? company.nameAr : company.name);

  TrustStatus get priceTrustStatus => TrustEvaluator.parseStatus(pricing.status);
  TrustStatus get summaryTrustStatus => TrustEvaluator.parseStatus(verification.summaryStatus);
  TrustStatus get permitTrustStatus =>
      permit.isVerified ? TrustStatus.verified : (permit.number != null ? TrustStatus.submitted : TrustStatus.unverified);

  CampaignModel toCampaignModel() {
    return CampaignModel(
      id: id,
      companyId: company.id,
      categoryId: category.id,
      campaignNameAr: nameAr,
      campaignNameEn: nameEn,
      slug: slug,
      permitNumber: permit.number,
      permitNumberStatus: permit.isVerified ? 'verified' : 'under_verification',
      price: pricing.amount,
      priceCurrency: pricing.currency,
      priceStatus: pricing.status,
      priceFormatted: pricing.formatted,
      descriptionAr: description,
      descriptionEn: description,
      region: location.region,
      city: location.city,
      seasonYear: seasonYear,
      visibilityStatus: 'published',
      verificationSummary: verification.summaryStatus,
      featuredImageUrl: featuredImageUrl,
      company: CompanyModel(
        id: company.id,
        nameAr: company.nameAr,
        nameEn: company.nameEn,
        licenseNumber: company.licenseNumber,
        licenseStatus: company.isLicenseVerified ? 'verified' : 'unverified',
        officialWebsiteUrl: company.website,
        headquartersCity: company.city,
      ),
      categoryNameAr: category.name,
      categoryNameEn: category.name,
      categoryCode: category.code,
    );
  }

  factory CampaignDetailsModel.fromJson(Map<String, dynamic> json) {
    // Top level fields
    final rawName = json['name']?.toString() ?? '';
    final nameAr = (json['name_ar'] ?? json['campaign_name_ar'] ?? rawName).toString();
    final nameEn = (json['name_en'] ?? json['campaign_name_en'] ?? rawName).toString();

    // Company
    final compJson = (json['company'] as Map<String, dynamic>?) ?? {};
    final company = CampaignDetailCompany.fromJson(compJson);

    // Category
    final catJson = (json['category'] as Map<String, dynamic>?) ?? {};
    final category = CampaignDetailCategory.fromJson(catJson);

    // Permit
    final permJson = (json['permit'] as Map<String, dynamic>?) ?? {};
    final permit = CampaignDetailPermit.fromJson(permJson);

    // Pricing
    final priceJson = (json['pricing'] as Map<String, dynamic>?) ?? (json['price'] as Map<String, dynamic>?) ?? {};
    final pricing = CampaignDetailPricing.fromJson(priceJson);

    // Location
    final locJson = (json['location'] as Map<String, dynamic>?) ?? {};
    final location = CampaignDetailLocation.fromJson(locJson);

    // Verification
    final verJson = (json['verification'] as Map<String, dynamic>?) ?? {};
    final verification = CampaignDetailVerification.fromJson(verJson);

    // External Registration
    final regJson = (json['external_registration'] as Map<String, dynamic>?) ?? {};
    final externalRegistration = CampaignDetailExternalRegistration.fromJson(regJson);

    // Official Contact
    final contactJson = (json['official_contact'] as Map<String, dynamic>?) ?? {};
    final officialContact = CampaignDetailContact.fromJson(contactJson);

    // Housing list
    final housingRaw = (json['housing'] as List<dynamic>?) ?? [];
    final housing = housingRaw
        .map((h) => CampaignHousingItem.fromJson(h as Map<String, dynamic>))
        .toList();

    // Transportation list
    final transRaw = (json['transportation'] as List<dynamic>?) ?? [];
    final transportation = transRaw
        .map((t) => CampaignTransportationItem.fromJson(t as Map<String, dynamic>))
        .toList();

    // Meals list
    final mealsRaw = (json['meals'] as List<dynamic>?) ?? [];
    final meals = mealsRaw
        .map((m) => CampaignMealItem.fromJson(m as Map<String, dynamic>))
        .toList();

    // Services list
    final servicesRaw = (json['services'] as List<dynamic>?) ?? [];
    final services = servicesRaw
        .map((s) => CampaignServiceItem.fromJson(s as Map<String, dynamic>))
        .toList();

    return CampaignDetailsModel(
      id: json['id'] is int ? json['id'] as int : int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      name: rawName,
      nameAr: nameAr,
      nameEn: nameEn,
      slug: json['slug']?.toString() ?? '',
      seasonYear: json['season_year'] is int
          ? json['season_year'] as int
          : int.tryParse(json['season_year']?.toString() ?? '0') ?? 0,
      featuredImageUrl: json['featured_image_url']?.toString(),
      company: company,
      category: category,
      permit: permit,
      pricing: pricing,
      location: location,
      description: json['description']?.toString(),
      verification: verification,
      externalRegistration: externalRegistration,
      officialContact: officialContact,
      housing: housing,
      transportation: transportation,
      meals: meals,
      services: services,
      lastUpdated: json['last_updated']?.toString(),
    );
  }
}

class CampaignDetailCompany {
  final int id;
  final String name;
  final String nameAr;
  final String nameEn;
  final bool isLicenseVerified;
  final String? licenseNumber;
  final dynamic establishmentYear;
  final String? website;
  final String? city;

  const CampaignDetailCompany({
    required this.id,
    required this.name,
    required this.nameAr,
    required this.nameEn,
    required this.isLicenseVerified,
    this.licenseNumber,
    this.establishmentYear,
    this.website,
    this.city,
  });

  factory CampaignDetailCompany.fromJson(Map<String, dynamic> json) {
    final rawName = json['name']?.toString() ?? '';
    return CampaignDetailCompany(
      id: json['id'] is int ? json['id'] as int : int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      name: rawName,
      nameAr: (json['name_ar'] ?? rawName).toString(),
      nameEn: (json['name_en'] ?? rawName).toString(),
      isLicenseVerified: json['is_license_verified'] == true,
      licenseNumber: json['license_number']?.toString(),
      establishmentYear: json['establishment_year'],
      website: json['website']?.toString(),
      city: json['city']?.toString(),
    );
  }
}

class CampaignDetailCategory {
  final int? id;
  final String? name;
  final String? code;

  const CampaignDetailCategory({
    this.id,
    this.name,
    this.code,
  });

  factory CampaignDetailCategory.fromJson(Map<String, dynamic> json) {
    return CampaignDetailCategory(
      id: json['id'] is int ? json['id'] as int : int.tryParse(json['id']?.toString() ?? ''),
      name: json['name']?.toString(),
      code: json['code']?.toString(),
    );
  }
}

class CampaignDetailPermit {
  final String? number;
  final bool isVerified;

  const CampaignDetailPermit({
    this.number,
    required this.isVerified,
  });

  factory CampaignDetailPermit.fromJson(Map<String, dynamic> json) {
    return CampaignDetailPermit(
      number: json['number']?.toString(),
      isVerified: json['is_verified'] == true,
    );
  }
}

class CampaignDetailPricing {
  final double? amount;
  final String currency;
  final String? status;
  final bool isVerified;
  final String? formatted;

  const CampaignDetailPricing({
    this.amount,
    required this.currency,
    this.status,
    required this.isVerified,
    this.formatted,
  });

  factory CampaignDetailPricing.fromJson(Map<String, dynamic> json) {
    return CampaignDetailPricing(
      amount: json['amount'] != null ? double.tryParse(json['amount'].toString()) : null,
      currency: (json['currency'] ?? 'SAR').toString(),
      status: json['status']?.toString(),
      isVerified: json['is_verified'] == true,
      formatted: json['formatted']?.toString(),
    );
  }
}

class CampaignDetailLocation {
  final String? city;
  final String? region;

  const CampaignDetailLocation({
    this.city,
    this.region,
  });

  factory CampaignDetailLocation.fromJson(Map<String, dynamic> json) {
    return CampaignDetailLocation(
      city: json['city']?.toString(),
      region: json['region']?.toString(),
    );
  }
}

class CampaignDetailVerification {
  final String summaryStatus;
  final Map<String, dynamic>? fieldMap;

  const CampaignDetailVerification({
    required this.summaryStatus,
    this.fieldMap,
  });

  factory CampaignDetailVerification.fromJson(Map<String, dynamic> json) {
    return CampaignDetailVerification(
      summaryStatus: (json['summary_status'] ?? 'unverified').toString(),
      fieldMap: json['field_map'] as Map<String, dynamic>?,
    );
  }
}

class CampaignDetailExternalRegistration {
  final bool isAvailable;
  final String? url;
  final String? status;

  const CampaignDetailExternalRegistration({
    required this.isAvailable,
    this.url,
    this.status,
  });

  factory CampaignDetailExternalRegistration.fromJson(Map<String, dynamic> json) {
    return CampaignDetailExternalRegistration(
      isAvailable: json['is_available'] == true,
      url: json['url']?.toString(),
      status: json['status']?.toString(),
    );
  }
}

class CampaignDetailContact {
  final String? phone;
  final String? email;

  const CampaignDetailContact({
    this.phone,
    this.email,
  });

  factory CampaignDetailContact.fromJson(Map<String, dynamic> json) {
    return CampaignDetailContact(
      phone: json['phone']?.toString(),
      email: json['email']?.toString(),
    );
  }
}

class CampaignHousingItem {
  final int id;
  final String locationCode;
  final String locationName;
  final String accommodationName;
  final String type;
  final String? roomType;
  final dynamic roomCapacity;
  final String? bathroomType;
  final String? airConditioning;
  final String? distance;
  final String? accessibility;
  final String? notes;

  const CampaignHousingItem({
    required this.id,
    required this.locationCode,
    required this.locationName,
    required this.accommodationName,
    required this.type,
    this.roomType,
    this.roomCapacity,
    this.bathroomType,
    this.airConditioning,
    this.distance,
    this.accessibility,
    this.notes,
  });

  factory CampaignHousingItem.fromJson(Map<String, dynamic> json) {
    return CampaignHousingItem(
      id: json['id'] is int ? json['id'] as int : int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      locationCode: json['location_code']?.toString() ?? '',
      locationName: json['location_name']?.toString() ?? '',
      accommodationName: json['accommodation_name']?.toString() ?? '',
      type: json['type']?.toString() ?? '',
      roomType: json['room_type']?.toString(),
      roomCapacity: json['room_capacity'],
      bathroomType: json['bathroom_type']?.toString(),
      airConditioning: json['air_conditioning']?.toString(),
      distance: json['distance']?.toString(),
      accessibility: json['accessibility']?.toString(),
      notes: json['notes']?.toString(),
    );
  }
}

class CampaignTransportationItem {
  final int id;
  final String modeCode;
  final String modeName;
  final String routeType;
  final String origin;
  final String destination;
  final String? provider;
  final String? vehicleType;
  final String? schedule;
  final bool includedInPrice;

  const CampaignTransportationItem({
    required this.id,
    required this.modeCode,
    required this.modeName,
    required this.routeType,
    required this.origin,
    required this.destination,
    this.provider,
    this.vehicleType,
    this.schedule,
    required this.includedInPrice,
  });

  factory CampaignTransportationItem.fromJson(Map<String, dynamic> json) {
    return CampaignTransportationItem(
      id: json['id'] is int ? json['id'] as int : int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      modeCode: json['mode_code']?.toString() ?? '',
      modeName: json['mode_name']?.toString() ?? '',
      routeType: json['route_type']?.toString() ?? '',
      origin: json['origin']?.toString() ?? '',
      destination: json['destination']?.toString() ?? '',
      provider: json['provider']?.toString(),
      vehicleType: json['vehicle_type']?.toString(),
      schedule: json['schedule']?.toString(),
      includedInPrice: json['included_in_price'] == true,
    );
  }
}

class CampaignMealItem {
  final int id;
  final String typeName;
  final String category;
  final String name;
  final String? servingTime;
  final String? daysAvailable;
  final String? dietaryNotes;
  final bool includedInPrice;

  const CampaignMealItem({
    required this.id,
    required this.typeName,
    required this.category,
    required this.name,
    this.servingTime,
    this.daysAvailable,
    this.dietaryNotes,
    required this.includedInPrice,
  });

  factory CampaignMealItem.fromJson(Map<String, dynamic> json) {
    return CampaignMealItem(
      id: json['id'] is int ? json['id'] as int : int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      typeName: json['type_name']?.toString() ?? '',
      category: json['category']?.toString() ?? '',
      name: json['name']?.toString() ?? '',
      servingTime: json['serving_time']?.toString(),
      daysAvailable: json['days_available']?.toString(),
      dietaryNotes: json['dietary_notes']?.toString(),
      includedInPrice: json['included_in_price'] == true,
    );
  }
}

class CampaignServiceItem {
  final int id;
  final String code;
  final String name;
  final String category;
  final String? icon;
  final bool isIncluded;
  final String? details;

  const CampaignServiceItem({
    required this.id,
    required this.code,
    required this.name,
    required this.category,
    this.icon,
    required this.isIncluded,
    this.details,
  });

  factory CampaignServiceItem.fromJson(Map<String, dynamic> json) {
    return CampaignServiceItem(
      id: json['id'] is int ? json['id'] as int : int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      code: json['code']?.toString() ?? '',
      name: json['name']?.toString() ?? '',
      category: json['category']?.toString() ?? '',
      icon: json['icon']?.toString(),
      isIncluded: json['is_included'] == true,
      details: json['details']?.toString(),
    );
  }
}
