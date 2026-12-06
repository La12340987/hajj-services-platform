import '../../../../core/config/api_config.dart';

int _asInt(dynamic v, [int fallback = 0]) {
  if (v is int) return v;
  return int.tryParse(v?.toString() ?? '') ?? fallback;
}

int? _asNullableInt(dynamic v) {
  if (v == null || v.toString().isEmpty) return null;
  if (v is int) return v;
  return int.tryParse(v.toString());
}

double? _asNullableDouble(dynamic v) {
  if (v == null || v.toString().isEmpty) return null;
  if (v is num) return v.toDouble();
  return double.tryParse(v.toString());
}

bool _asBool(dynamic v, [bool fallback = false]) {
  if (v is bool) return v;
  if (v is int) return v == 1;
  final str = v?.toString().toLowerCase();
  if (str == '1' || str == 'true') return true;
  if (str == '0' || str == 'false') return false;
  return fallback;
}

class WizardCategoryModel {
  final int id;
  final String code;
  final String nameAr;
  final String nameEn;
  final bool isActive;

  const WizardCategoryModel({
    required this.id,
    required this.code,
    required this.nameAr,
    required this.nameEn,
    this.isActive = true,
  });

  factory WizardCategoryModel.fromJson(Map<String, dynamic> json) {
    return WizardCategoryModel(
      id: _asInt(json['id']),
      code: (json['code'] ?? '').toString(),
      nameAr: (json['name_ar'] ?? '').toString(),
      nameEn: (json['name_en'] ?? '').toString(),
      isActive: _asBool(json['is_active'], true),
    );
  }

  String localizedName(bool isRtl) {
    final primary = isRtl ? nameAr : (nameEn.isNotEmpty ? nameEn : nameAr);
    if (!isActive) {
      return '$primary (${isRtl ? 'غير نشط حالياً' : 'Inactive'})';
    }
    return primary;
  }
}

class WizardLookupItemModel {
  final int id;
  final String code;
  final String nameAr;
  final String nameEn;
  final String? category;

  const WizardLookupItemModel({
    required this.id,
    required this.code,
    required this.nameAr,
    required this.nameEn,
    this.category,
  });

  factory WizardLookupItemModel.fromJson(Map<String, dynamic> json) {
    return WizardLookupItemModel(
      id: _asInt(json['id']),
      code: (json['code'] ?? '').toString(),
      nameAr: (json['name_ar'] ?? '').toString(),
      nameEn: (json['name_en'] ?? '').toString(),
      category: json['category']?.toString(),
    );
  }

  String localizedName(bool isRtl) {
    return isRtl
        ? (nameAr.isNotEmpty ? nameAr : nameEn)
        : (nameEn.isNotEmpty ? nameEn : nameAr);
  }
}

class WizardDocumentTypeModel {
  final String code;
  final String nameAr;
  final String nameEn;

  const WizardDocumentTypeModel({
    required this.code,
    required this.nameAr,
    required this.nameEn,
  });

  factory WizardDocumentTypeModel.fromJson(Map<String, dynamic> json) {
    return WizardDocumentTypeModel(
      code: (json['code'] ?? '').toString(),
      nameAr: (json['name_ar'] ?? '').toString(),
      nameEn: (json['name_en'] ?? '').toString(),
    );
  }

  String localizedName(bool isRtl) => isRtl ? nameAr : nameEn;
}

class WizardMediaItemModel {
  final int entityMediaId;
  final int mediaId;
  final String? url;
  final String? thumbnailUrl;
  final String? originalName;
  final bool isPrimary;
  final String role;

  const WizardMediaItemModel({
    required this.entityMediaId,
    required this.mediaId,
    this.url,
    this.thumbnailUrl,
    this.originalName,
    this.isPrimary = false,
    this.role = 'cover',
  });

  factory WizardMediaItemModel.fromJson(Map<String, dynamic> json) {
    return WizardMediaItemModel(
      entityMediaId: _asInt(json['entity_media_id'] ?? json['id']),
      mediaId: _asInt(json['media_id']),
      url: ApiConfig.resolveCampaignDetailsMedia(json),
      thumbnailUrl: ApiConfig.resolveCampaignCardMedia(json),
      originalName: json['original_name']?.toString(),
      isPrimary: _asBool(json['is_primary']),
      role: (json['role'] ?? 'cover').toString(),
    );
  }
}

class WizardHousingItemModel {
  final int id;
  final int housingLocationId;
  final String locationNameAr;
  final String locationNameEn;
  final String accommodationName;
  final String accommodationType;
  final String? address;
  final String? roomType;
  final int? roomCapacity;
  final String? distanceFromRelevantSite;
  final String? notesAr;
  final List<WizardMediaItemModel> images;

  const WizardHousingItemModel({
    required this.id,
    required this.housingLocationId,
    required this.locationNameAr,
    required this.locationNameEn,
    required this.accommodationName,
    required this.accommodationType,
    this.address,
    this.roomType,
    this.roomCapacity,
    this.distanceFromRelevantSite,
    this.notesAr,
    this.images = const [],
  });

  factory WizardHousingItemModel.fromJson(Map<String, dynamic> json) {
    return WizardHousingItemModel(
      id: _asInt(json['id']),
      housingLocationId: _asInt(json['housing_location_id']),
      locationNameAr: (json['location_name_ar'] ?? json['location_code'] ?? '').toString(),
      locationNameEn: (json['location_name_en'] ?? json['location_code'] ?? '').toString(),
      accommodationName: (json['accommodation_name'] ?? '').toString(),
      accommodationType: (json['accommodation_type'] ?? 'hotel').toString(),
      address: json['address']?.toString(),
      roomType: json['room_type']?.toString(),
      roomCapacity: _asNullableInt(json['room_capacity']),
      distanceFromRelevantSite: json['distance_from_relevant_site']?.toString(),
      notesAr: json['notes_ar']?.toString(),
      images: (json['images'] as List<dynamic>? ?? [])
          .map((e) => WizardMediaItemModel.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class WizardTransportItemModel {
  final int id;
  final int transportModeId;
  final String modeNameAr;
  final String modeNameEn;
  final String routeType;
  final String origin;
  final String destination;
  final String? providerName;
  final String? vehicleType;
  final String? routeNotes;
  final bool includedInPrice;
  final List<WizardMediaItemModel> images;

  const WizardTransportItemModel({
    required this.id,
    required this.transportModeId,
    required this.modeNameAr,
    required this.modeNameEn,
    required this.routeType,
    required this.origin,
    required this.destination,
    this.providerName,
    this.vehicleType,
    this.routeNotes,
    this.includedInPrice = true,
    this.images = const [],
  });

  factory WizardTransportItemModel.fromJson(Map<String, dynamic> json) {
    return WizardTransportItemModel(
      id: _asInt(json['id']),
      transportModeId: _asInt(json['transport_mode_id']),
      modeNameAr: (json['mode_name_ar'] ?? json['mode_code'] ?? '').toString(),
      modeNameEn: (json['mode_name_en'] ?? json['mode_code'] ?? '').toString(),
      routeType: (json['route_type'] ?? 'city_to_makkah').toString(),
      origin: (json['origin'] ?? '').toString(),
      destination: (json['destination'] ?? '').toString(),
      providerName: json['provider_name']?.toString(),
      vehicleType: json['vehicle_type']?.toString(),
      routeNotes: json['route_notes']?.toString(),
      includedInPrice: _asBool(json['included_in_price'], true),
      images: (json['images'] as List<dynamic>? ?? [])
          .map((e) => WizardMediaItemModel.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class WizardMealItemModel {
  final int id;
  final int mealTypeId;
  final String typeNameAr;
  final String typeNameEn;
  final String mealCategory;
  final String mealNameAr;
  final String? mealNameEn;
  final String? servingTime;
  final String? dietaryNotes;
  final String? notesAr;
  final bool includedInPrice;
  final List<WizardMediaItemModel> images;

  const WizardMealItemModel({
    required this.id,
    required this.mealTypeId,
    required this.typeNameAr,
    required this.typeNameEn,
    required this.mealCategory,
    required this.mealNameAr,
    this.mealNameEn,
    this.servingTime,
    this.dietaryNotes,
    this.notesAr,
    this.includedInPrice = true,
    this.images = const [],
  });

  factory WizardMealItemModel.fromJson(Map<String, dynamic> json) {
    return WizardMealItemModel(
      id: _asInt(json['id']),
      mealTypeId: _asInt(json['meal_type_id']),
      typeNameAr: (json['type_name_ar'] ?? json['type_code'] ?? '').toString(),
      typeNameEn: (json['type_name_en'] ?? json['type_code'] ?? '').toString(),
      mealCategory: (json['meal_category'] ?? 'fresh_buffet').toString(),
      mealNameAr: (json['meal_name_ar'] ?? '').toString(),
      mealNameEn: json['meal_name_en']?.toString(),
      servingTime: json['serving_time']?.toString(),
      dietaryNotes: json['dietary_notes']?.toString(),
      notesAr: json['notes_ar']?.toString(),
      includedInPrice: _asBool(json['included_in_price'], true),
      images: (json['images'] as List<dynamic>? ?? [])
          .map((e) => WizardMediaItemModel.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class WizardServiceItemModel {
  final int id;
  final int serviceId;
  final String serviceNameAr;
  final String serviceNameEn;
  final String? serviceCategory;
  final String? detailsAr;
  final List<WizardMediaItemModel> images;

  const WizardServiceItemModel({
    required this.id,
    required this.serviceId,
    required this.serviceNameAr,
    required this.serviceNameEn,
    this.serviceCategory,
    this.detailsAr,
    this.images = const [],
  });

  factory WizardServiceItemModel.fromJson(Map<String, dynamic> json) {
    return WizardServiceItemModel(
      id: _asInt(json['id']),
      serviceId: _asInt(json['service_id']),
      serviceNameAr: (json['service_name_ar'] ?? '').toString(),
      serviceNameEn: (json['service_name_en'] ?? '').toString(),
      serviceCategory: json['service_category']?.toString() ?? json['category']?.toString(),
      detailsAr: json['details_ar']?.toString(),
      images: (json['images'] as List<dynamic>? ?? [])
          .map((e) => WizardMediaItemModel.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class WizardDocumentItemModel {
  final int id;
  final String documentType;
  final String originalFilename;
  final String? mimeType;
  final int fileSizeBytes;
  final String? uploadedAt;

  const WizardDocumentItemModel({
    required this.id,
    required this.documentType,
    required this.originalFilename,
    this.mimeType,
    required this.fileSizeBytes,
    this.uploadedAt,
  });

  factory WizardDocumentItemModel.fromJson(Map<String, dynamic> json) {
    return WizardDocumentItemModel(
      id: _asInt(json['id']),
      documentType: (json['document_type'] ?? 'other').toString(),
      originalFilename: (json['original_filename'] ?? '').toString(),
      mimeType: json['mime_type']?.toString(),
      fileSizeBytes: _asInt(json['file_size_bytes']),
      uploadedAt: json['uploaded_at']?.toString(),
    );
  }
}

class WizardReviewStepModel {
  final int stepNum;
  final String key;
  final String titleAr;
  final String titleEn;
  final bool isRequired;
  final String status; // 'complete' | 'incomplete' | 'not_required' | 'pending'
  final int count;

  const WizardReviewStepModel({
    required this.stepNum,
    required this.key,
    required this.titleAr,
    required this.titleEn,
    required this.isRequired,
    required this.status,
    required this.count,
  });

  bool get isComplete => status == 'complete';

  factory WizardReviewStepModel.fromJson(int stepNum, Map<String, dynamic> json) {
    return WizardReviewStepModel(
      stepNum: _asInt(json['step_num'], stepNum),
      key: (json['key'] ?? '').toString(),
      titleAr: (json['title_ar'] ?? '').toString(),
      titleEn: (json['title_en'] ?? '').toString(),
      isRequired: _asBool(json['is_required'], true),
      status: (json['status'] ?? 'incomplete').toString(),
      count: _asInt(json['count']),
    );
  }
}

class WizardReviewSummaryModel {
  final Map<int, WizardReviewStepModel> steps;
  final List<WizardReviewStepModel> missingSections;
  final int readinessPercentage;
  final bool canSubmit;
  final bool isCompanyEligible;
  final List<Map<String, dynamic>> adminFeedback;

  const WizardReviewSummaryModel({
    this.steps = const {},
    this.missingSections = const [],
    this.readinessPercentage = 0,
    this.canSubmit = false,
    this.isCompanyEligible = true,
    this.adminFeedback = const [],
  });

  factory WizardReviewSummaryModel.fromJson(Map<String, dynamic> json) {
    final rawSteps = json['steps'] as Map<String, dynamic>? ?? {};
    final parsedSteps = <int, WizardReviewStepModel>{};
    rawSteps.forEach((key, value) {
      final numKey = int.tryParse(key) ?? 0;
      if (numKey > 0 && value is Map<String, dynamic>) {
        parsedSteps[numKey] = WizardReviewStepModel.fromJson(numKey, value);
      }
    });

    final rawMissing = json['missing_sections'] as List<dynamic>? ?? [];
    final missing = rawMissing
        .map((e) => WizardReviewStepModel.fromJson(_asInt((e as Map)['step_num']), e as Map<String, dynamic>))
        .toList();

    final rawFeedback = json['admin_feedback'] as List<dynamic>? ?? [];

    return WizardReviewSummaryModel(
      steps: parsedSteps,
      missingSections: missing,
      readinessPercentage: _asInt(json['readiness_percentage']),
      canSubmit: _asBool(json['can_submit']),
      isCompanyEligible: _asBool(json['is_company_eligible'], true),
      adminFeedback: rawFeedback.map((e) => Map<String, dynamic>.from(e as Map)).toList(),
    );
  }
}

class WizardMetaModel {
  final bool isCompanyApproved;
  final String companyApprovalStatus;
  final String? companyNameAr;
  final String? companyNameEn;
  final int currentSeason;
  final String currentSeasonHijri;
  final List<WizardCategoryModel> categories;
  final List<String> departureCities;
  final List<WizardLookupItemModel> housingLocations;
  final List<WizardLookupItemModel> transportModes;
  final List<WizardLookupItemModel> mealTypes;
  final List<WizardLookupItemModel> services;
  final List<WizardDocumentTypeModel> documentTypes;

  const WizardMetaModel({
    this.isCompanyApproved = true,
    this.companyApprovalStatus = 'approved',
    this.companyNameAr,
    this.companyNameEn,
    this.currentSeason = 2027,
    this.currentSeasonHijri = '1448',
    this.categories = const [],
    this.departureCities = const [],
    this.housingLocations = const [],
    this.transportModes = const [],
    this.mealTypes = const [],
    this.services = const [],
    this.documentTypes = const [],
  });

  factory WizardMetaModel.fromJson(Map<String, dynamic> json) {
    final comp = json['company'] as Map<String, dynamic>?;
    return WizardMetaModel(
      isCompanyApproved: _asBool(json['is_company_approved'], false),
      companyApprovalStatus: (comp?['approval_status'] ?? 'no_company').toString(),
      companyNameAr: comp?['name_ar']?.toString(),
      companyNameEn: comp?['name_en']?.toString(),
      currentSeason: _asInt(json['current_season'], 2027),
      currentSeasonHijri: (json['current_season_hijri'] ?? '1448').toString(),
      categories: (json['categories'] as List<dynamic>? ?? [])
          .map((e) => WizardCategoryModel.fromJson(e as Map<String, dynamic>))
          .toList(),
      departureCities: (json['departure_cities'] as List<dynamic>? ?? [])
          .map((e) => e.toString())
          .where((s) => s.isNotEmpty)
          .toList(),
      housingLocations: (json['housing_locations'] as List<dynamic>? ?? [])
          .map((e) => WizardLookupItemModel.fromJson(e as Map<String, dynamic>))
          .toList(),
      transportModes: (json['transport_modes'] as List<dynamic>? ?? [])
          .map((e) => WizardLookupItemModel.fromJson(e as Map<String, dynamic>))
          .toList(),
      mealTypes: (json['meal_types'] as List<dynamic>? ?? [])
          .map((e) => WizardLookupItemModel.fromJson(e as Map<String, dynamic>))
          .toList(),
      services: (json['services'] as List<dynamic>? ?? [])
          .map((e) => WizardLookupItemModel.fromJson(e as Map<String, dynamic>))
          .toList(),
      documentTypes: (json['document_types'] as List<dynamic>? ?? [])
          .map((e) => WizardDocumentTypeModel.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class CampaignWizardModel {
  final int campaignId;
  final int submissionId;
  final int companyId;
  final String companyNameAr;
  final String companyNameEn;
  final int? categoryId;
  final String? categoryNameAr;
  final String? categoryNameEn;
  final String campaignNameAr;
  final String campaignNameEn;
  final String? city;
  final int seasonYear;
  final double? price;
  final String priceCurrency;
  final String? permitNumber;
  final String? officialExternalRegistrationUrl;
  final String? descriptionAr;
  final String? descriptionEn;
  final String submissionStatus;
  final String visibilityStatus;
  final int currentStep;
  final bool canEdit;
  final bool hasCover;
  final List<WizardMediaItemModel> coverMedia;
  final List<WizardMediaItemModel> galleryMedia;
  final List<WizardHousingItemModel> housing;
  final List<WizardTransportItemModel> transportation;
  final List<WizardMealItemModel> meals;
  final List<WizardServiceItemModel> services;
  final List<WizardDocumentItemModel> documents;
  final List<WizardCategoryModel> categories;
  final Map<String, dynamic>? latestFeedback;
  final WizardReviewSummaryModel? review;

  const CampaignWizardModel({
    required this.campaignId,
    required this.submissionId,
    required this.companyId,
    this.companyNameAr = '',
    this.companyNameEn = '',
    this.categoryId,
    this.categoryNameAr,
    this.categoryNameEn,
    this.campaignNameAr = '',
    this.campaignNameEn = '',
    this.city,
    this.seasonYear = 2027,
    this.price,
    this.priceCurrency = 'SAR',
    this.permitNumber,
    this.officialExternalRegistrationUrl,
    this.descriptionAr,
    this.descriptionEn,
    this.submissionStatus = 'draft',
    this.visibilityStatus = 'draft',
    this.currentStep = 1,
    this.canEdit = true,
    this.hasCover = false,
    this.coverMedia = const [],
    this.galleryMedia = const [],
    this.housing = const [],
    this.transportation = const [],
    this.meals = const [],
    this.services = const [],
    this.documents = const [],
    this.categories = const [],
    this.latestFeedback,
    this.review,
  });

  factory CampaignWizardModel.fromJson(Map<String, dynamic> json) {
    return CampaignWizardModel(
      campaignId: _asInt(json['campaign_id']),
      submissionId: _asInt(json['submission_id']),
      companyId: _asInt(json['company_id']),
      companyNameAr: (json['company_name_ar'] ?? '').toString(),
      companyNameEn: (json['company_name_en'] ?? '').toString(),
      categoryId: _asNullableInt(json['category_id']),
      categoryNameAr: json['category_name_ar']?.toString(),
      categoryNameEn: json['category_name_en']?.toString(),
      campaignNameAr: (json['campaign_name_ar'] ?? '').toString(),
      campaignNameEn: (json['campaign_name_en'] ?? '').toString(),
      city: json['city']?.toString(),
      seasonYear: _asInt(json['season_year'], 2027),
      price: _asNullableDouble(json['price']),
      priceCurrency: (json['price_currency'] ?? 'SAR').toString(),
      permitNumber: json['permit_number']?.toString(),
      officialExternalRegistrationUrl: json['official_external_registration_url']?.toString(),
      descriptionAr: json['description_ar']?.toString(),
      descriptionEn: json['description_en']?.toString(),
      submissionStatus: (json['submission_status'] ?? 'draft').toString(),
      visibilityStatus: (json['visibility_status'] ?? 'draft').toString(),
      currentStep: _asInt(json['current_step'], 1),
      canEdit: _asBool(json['can_edit'], true),
      hasCover: _asBool(json['has_cover'], false),
      coverMedia: (json['cover_media'] as List<dynamic>? ?? [])
          .map((e) => WizardMediaItemModel.fromJson(e as Map<String, dynamic>))
          .toList(),
      galleryMedia: (json['gallery_media'] as List<dynamic>? ?? [])
          .map((e) => WizardMediaItemModel.fromJson(e as Map<String, dynamic>))
          .toList(),
      housing: (json['housing'] as List<dynamic>? ?? [])
          .map((e) => WizardHousingItemModel.fromJson(e as Map<String, dynamic>))
          .toList(),
      transportation: (json['transportation'] as List<dynamic>? ?? [])
          .map((e) => WizardTransportItemModel.fromJson(e as Map<String, dynamic>))
          .toList(),
      meals: (json['meals'] as List<dynamic>? ?? [])
          .map((e) => WizardMealItemModel.fromJson(e as Map<String, dynamic>))
          .toList(),
      services: (json['services'] as List<dynamic>? ?? [])
          .map((e) => WizardServiceItemModel.fromJson(e as Map<String, dynamic>))
          .toList(),
      documents: (json['documents'] as List<dynamic>? ?? [])
          .map((e) => WizardDocumentItemModel.fromJson(e as Map<String, dynamic>))
          .toList(),
      categories: (json['categories'] as List<dynamic>? ?? [])
          .map((e) => WizardCategoryModel.fromJson(e as Map<String, dynamic>))
          .toList(),
      latestFeedback: json['latest_feedback'] is Map
          ? Map<String, dynamic>.from(json['latest_feedback'] as Map)
          : null,
      review: json['review'] is Map
          ? WizardReviewSummaryModel.fromJson(Map<String, dynamic>.from(json['review'] as Map))
          : null,
    );
  }
}

