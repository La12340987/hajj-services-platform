import '../../../../core/config/api_config.dart';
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
  final bool isHistorical;
  final String? seasonBadge;
  final String? historicalNotice;
  final String? establishmentDate;
  final String? history;
  final String? historyAr;
  final String? historyEn;
  final String? appStoreAndroidUrl;
  final String? appStoreIosUrl;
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
    this.isHistorical = false,
    this.seasonBadge,
    this.historicalNotice,
    this.establishmentDate,
    this.history,
    this.historyAr,
    this.historyEn,
    this.appStoreAndroidUrl,
    this.appStoreIosUrl,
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

  String? localizedHistory(String langCode) =>
      langCode == 'en' ? (historyEn ?? historyAr ?? history) : (historyAr ?? historyEn ?? history);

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
      permitNumberStatus: permit.isVerified ? 'verified' : (permit.status ?? 'under_verification'),
      permitIssuingAuthority: permit.issuingAuthority,
      permitIssueDate: permit.issueDate,
      permitExpiryDate: permit.expiryDate,
      price: pricing.amount,
      priceCurrency: pricing.currency,
      priceStatus: pricing.status,
      priceFormatted: pricing.formatted,
      descriptionAr: description,
      descriptionEn: description,
      establishmentDate: establishmentDate,
      historyAr: historyAr,
      historyEn: historyEn,
      appStoreAndroidUrl: appStoreAndroidUrl,
      appStoreIosUrl: appStoreIosUrl,
      region: location.region,
      city: location.city,
      seasonYear: seasonYear,
      isHistorical: isHistorical,
      seasonBadge: seasonBadge,
      historicalNotice: historicalNotice,
      visibilityStatus: 'published',
      verificationSummary: verification.summaryStatus,
      featuredImageUrl: featuredImageUrl,
      company: CompanyModel(
        id: company.id,
        nameAr: company.nameAr,
        nameEn: company.nameEn,
        licenseNumber: company.licenseNumber,
        licenseStatus: company.isLicenseVerified ? 'verified' : (company.licenseStatus ?? 'unverified'),
        officialWebsiteUrl: company.website,
        headquartersCity: company.city,
        establishmentDate: company.establishmentDate,
        establishmentYear: company.establishmentYear,
        descriptionAr: company.descriptionAr,
        descriptionEn: company.descriptionEn,
        historyAr: company.historyAr,
        historyEn: company.historyEn,
        licenseIssuingAuthority: company.licenseIssuingAuthority,
        licenseIssueDate: company.licenseIssueDate,
        licenseExpiryDate: company.licenseExpiryDate,
        appStoreAndroidUrl: company.appStoreAndroidUrl,
        appStoreIosUrl: company.appStoreIosUrl,
        secondaryPhone: company.secondaryPhone,
        officialEmail: company.officialEmail,
        officialPhone: company.officialPhone,
        participations: company.participations,
      ),
      categoryNameAr: category.nameAr ?? category.name,
      categoryNameEn: category.nameEn ?? category.name,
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

    // Official links
    final linksJson = (json['official_links'] as Map<String, dynamic>?) ?? {};
    final androidUrl = (linksJson['app_store_android_url'] ?? json['app_store_android_url'])?.toString();
    final iosUrl = (linksJson['app_store_ios_url'] ?? json['app_store_ios_url'])?.toString();

    final seasonYear = json['season_year'] is int
        ? json['season_year'] as int
        : int.tryParse(json['season_year']?.toString() ?? '0') ?? 0;

    final isHistorical = json['is_historical'] == true || (seasonYear > 0 && seasonYear < 2027);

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
      seasonYear: seasonYear,
      isHistorical: isHistorical,
      seasonBadge: json['season_badge']?.toString() ?? (isHistorical ? 'موسم سابق' : 'الموسم الحالي'),
      historicalNotice: json['historical_notice']?.toString(),
      establishmentDate: (json['campaign_establishment_date'] ?? json['establishment_date'])?.toString(),
      history: json['history']?.toString(),
      historyAr: (json['campaign_history_ar'] ?? json['history_ar'])?.toString(),
      historyEn: (json['campaign_history_en'] ?? json['history_en'])?.toString(),
      appStoreAndroidUrl: androidUrl,
      appStoreIosUrl: iosUrl,
      featuredImageUrl: ApiConfig.resolveCampaignDetailsMedia(json),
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
  final bool isLicenseExpired;
  final String? licenseNumber;
  final String? licenseStatus;
  final dynamic establishmentYear;
  final String? establishmentDate;
  final String? website;
  final String? city;
  final String? description;
  final String? descriptionAr;
  final String? descriptionEn;
  final String? history;
  final String? historyAr;
  final String? historyEn;
  final String? licenseIssuingAuthority;
  final String? licenseIssueDate;
  final String? licenseExpiryDate;
  final String? appStoreAndroidUrl;
  final String? appStoreIosUrl;
  final String? secondaryPhone;
  final String? officialEmail;
  final String? officialPhone;
  final List<CompanySeasonParticipationModel> participations;
  final List<dynamic> documentedSeasons;
  final int documentedSeasonsCount;

  const CampaignDetailCompany({
    required this.id,
    required this.name,
    required this.nameAr,
    required this.nameEn,
    required this.isLicenseVerified,
    this.isLicenseExpired = false,
    this.licenseNumber,
    this.licenseStatus,
    this.establishmentYear,
    this.establishmentDate,
    this.website,
    this.city,
    this.description,
    this.descriptionAr,
    this.descriptionEn,
    this.history,
    this.historyAr,
    this.historyEn,
    this.licenseIssuingAuthority,
    this.licenseIssueDate,
    this.licenseExpiryDate,
    this.appStoreAndroidUrl,
    this.appStoreIosUrl,
    this.secondaryPhone,
    this.officialEmail,
    this.officialPhone,
    this.participations = const [],
    this.documentedSeasons = const [],
    this.documentedSeasonsCount = 0,
  });

  String? localizedDescription(String langCode) =>
      langCode == 'en' ? (descriptionEn ?? descriptionAr ?? description) : (descriptionAr ?? descriptionEn ?? description);

  String? localizedHistory(String langCode) =>
      langCode == 'en' ? (historyEn ?? historyAr ?? history) : (historyAr ?? historyEn ?? history);

  factory CampaignDetailCompany.fromJson(Map<String, dynamic> json) {
    final rawName = json['name']?.toString() ?? '';
    final partsRaw = (json['participations'] as List<dynamic>?) ??
        (json['season_participations'] as List<dynamic>?) ??
        [];
    final participationsList = partsRaw
        .whereType<Map<String, dynamic>>()
        .map((p) => CompanySeasonParticipationModel.fromJson(p))
        .toList();

    return CampaignDetailCompany(
      id: json['id'] is int ? json['id'] as int : int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      name: rawName,
      nameAr: (json['name_ar'] ?? rawName).toString(),
      nameEn: (json['name_en'] ?? rawName).toString(),
      isLicenseVerified: json['is_license_verified'] == true && json['is_license_expired'] != true,
      isLicenseExpired: json['is_license_expired'] == true || json['license_status']?.toString() == 'expired',
      licenseNumber: json['license_number']?.toString(),
      licenseStatus: json['license_status']?.toString(),
      establishmentYear: json['establishment_year'],
      establishmentDate: json['establishment_date']?.toString(),
      website: (json['website'] ?? json['official_website_url'])?.toString(),
      city: (json['city'] ?? json['headquarters_city'])?.toString(),
      description: json['description']?.toString(),
      descriptionAr: json['description_ar']?.toString(),
      descriptionEn: json['description_en']?.toString(),
      history: json['history']?.toString(),
      historyAr: json['history_ar']?.toString(),
      historyEn: json['history_en']?.toString(),
      licenseIssuingAuthority: json['license_issuing_authority']?.toString(),
      licenseIssueDate: json['license_issue_date']?.toString(),
      licenseExpiryDate: json['license_expiry_date']?.toString(),
      appStoreAndroidUrl: json['app_store_android_url']?.toString(),
      appStoreIosUrl: json['app_store_ios_url']?.toString(),
      secondaryPhone: json['secondary_phone']?.toString(),
      officialEmail: json['official_email']?.toString(),
      officialPhone: json['official_phone']?.toString(),
      participations: participationsList,
      documentedSeasons: (json['documented_seasons'] as List<dynamic>?) ?? [],
      documentedSeasonsCount: json['documented_seasons_count'] is int
          ? json['documented_seasons_count'] as int
          : int.tryParse(json['documented_seasons_count']?.toString() ?? '0') ?? 0,
    );
  }
}

class CampaignDetailCategory {
  final int? id;
  final String? name;
  final String? nameAr;
  final String? nameEn;
  final String? code;

  const CampaignDetailCategory({
    this.id,
    this.name,
    this.nameAr,
    this.nameEn,
    this.code,
  });

  String? localizedName(String langCode) {
    if (langCode == 'en') {
      return (nameEn != null && nameEn!.isNotEmpty) ? nameEn : (name ?? nameAr);
    }
    return (nameAr != null && nameAr!.isNotEmpty) ? nameAr : (name ?? nameEn);
  }

  factory CampaignDetailCategory.fromJson(Map<String, dynamic> json) {
    final rawName = json['name']?.toString();
    return CampaignDetailCategory(
      id: json['id'] is int ? json['id'] as int : int.tryParse(json['id']?.toString() ?? ''),
      name: rawName,
      nameAr: (json['name_ar'] ?? rawName)?.toString(),
      nameEn: (json['name_en'] ?? rawName)?.toString(),
      code: json['code']?.toString(),
    );
  }
}

class CampaignDetailPermit {
  final String? number;
  final bool isVerified;
  final bool isHistorical;
  final bool isExpired;
  final String? status;
  final String? issuingAuthority;
  final String? issueDate;
  final String? expiryDate;

  const CampaignDetailPermit({
    this.number,
    required this.isVerified,
    this.isHistorical = false,
    this.isExpired = false,
    this.status,
    this.issuingAuthority,
    this.issueDate,
    this.expiryDate,
  });

  factory CampaignDetailPermit.fromJson(Map<String, dynamic> json) {
    return CampaignDetailPermit(
      number: json['number']?.toString(),
      isVerified: json['is_verified'] == true,
      isHistorical: json['is_historical'] == true,
      isExpired: json['is_expired'] == true,
      status: json['status']?.toString(),
      issuingAuthority: json['issuing_authority']?.toString(),
      issueDate: json['issue_date']?.toString(),
      expiryDate: json['expiry_date']?.toString(),
    );
  }
}

class CampaignDetailPricing {
  final double? amount;
  final String currency;
  final String? status;
  final bool isVerified;
  final bool isHistorical;
  final String? formatted;

  const CampaignDetailPricing({
    this.amount,
    required this.currency,
    this.status,
    required this.isVerified,
    this.isHistorical = false,
    this.formatted,
  });

  factory CampaignDetailPricing.fromJson(Map<String, dynamic> json) {
    return CampaignDetailPricing(
      amount: json['amount'] != null ? double.tryParse(json['amount'].toString()) : null,
      currency: (json['currency'] ?? 'SAR').toString(),
      status: json['status']?.toString(),
      isVerified: json['is_verified'] == true,
      isHistorical: json['is_historical'] == true,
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
    Map<String, dynamic>? resolvedFieldMap;
    final rawFieldMap = json['field_map'];
    if (rawFieldMap is Map<String, dynamic>) {
      resolvedFieldMap = rawFieldMap;
    } else if (rawFieldMap is Map) {
      resolvedFieldMap = rawFieldMap.map((k, v) => MapEntry(k.toString(), v));
    } else {
      resolvedFieldMap = null;
    }
    return CampaignDetailVerification(
      summaryStatus: (json['summary_status'] ?? 'unverified').toString(),
      fieldMap: resolvedFieldMap,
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
      includedInPrice: json['included_in_price'] == true ||
          json['included_in_price'] == 1 ||
          json['included_in_price'] == '1',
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
      includedInPrice: json['included_in_price'] == true ||
          json['included_in_price'] == 1 ||
          json['included_in_price'] == '1',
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
  final double? additionalCost;
  final String? details;

  const CampaignServiceItem({
    required this.id,
    required this.code,
    required this.name,
    required this.category,
    this.icon,
    required this.isIncluded,
    this.additionalCost,
    this.details,
  });

  factory CampaignServiceItem.fromJson(Map<String, dynamic> json) {
    return CampaignServiceItem(
      id: json['id'] is int ? json['id'] as int : int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      code: json['code']?.toString() ?? '',
      name: json['name']?.toString() ?? '',
      category: json['category']?.toString() ?? '',
      icon: json['icon']?.toString(),
      isIncluded: json['is_included'] == true || json['is_included'] == 1 || json['is_included'] == '1',
      additionalCost: json['additional_cost'] != null ? double.tryParse(json['additional_cost'].toString()) : null,
      details: json['details']?.toString(),
    );
  }
}
