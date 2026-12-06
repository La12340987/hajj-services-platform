import '../../../../core/utils/trust_evaluator.dart';

/// Historical season participation model aligned with canonical `company_season_participations` table
class CompanySeasonParticipationModel {
  final int id;
  final int companyId;
  final int seasonYear;
  final int? hijriYear;
  final int? campaignId;
  final int? categoryId;
  final String? categoryNameAr;
  final String? categoryNameEn;
  final String? categoryName;
  final String? permitNumber;
  final String? descriptionAr;
  final String? descriptionEn;
  final String? supportingReference;
  final String verificationStatus;
  final String reviewStatus;
  final String? adminFeedback;
  final bool canEdit;
  final bool canSubmit;
  final bool canDelete;
  final bool hasDocument;
  final String? reviewedAt;

  const CompanySeasonParticipationModel({
    required this.id,
    required this.companyId,
    required this.seasonYear,
    this.hijriYear,
    this.campaignId,
    this.categoryId,
    this.categoryNameAr,
    this.categoryNameEn,
    this.categoryName,
    this.permitNumber,
    this.descriptionAr,
    this.descriptionEn,
    this.supportingReference,
    required this.verificationStatus,
    this.reviewStatus = 'draft',
    this.adminFeedback,
    this.canEdit = false,
    this.canSubmit = false,
    this.canDelete = false,
    this.hasDocument = false,
    this.reviewedAt,
  });

  bool get isVerified => verificationStatus == 'verified';

  /// Backward-compatible alias getters
  int? get campaignCategoryId => categoryId;
  String? get historicalNotesAr => descriptionAr;
  String? get historicalNotesEn => descriptionEn;
  String? get sourceDocumentReference => supportingReference;

  String? localizedCategory(String langCode) =>
      langCode == 'en' ? (categoryNameEn ?? categoryNameAr ?? categoryName) : (categoryNameAr ?? categoryNameEn ?? categoryName);

  String? localizedNotes(String langCode) =>
      langCode == 'en' ? (descriptionEn ?? descriptionAr) : (descriptionAr ?? descriptionEn);

  /// Canonical backend translation key for review/verification lifecycle status
  String get statusTranslationKey {
    if (isVerified || reviewStatus == 'approved') return 'historical.status_verified';
    switch (reviewStatus) {
      case 'submitted':
        return 'historical.status_submitted';
      case 'under_review':
        return 'historical.status_under_review';
      case 'changes_requested':
        return 'historical.status_changes_requested';
      case 'rejected':
        return 'historical.status_rejected';
      case 'draft':
      default:
        return 'historical.status_draft';
    }
  }

  factory CompanySeasonParticipationModel.fromJson(Map<String, dynamic> json) {
    final verif = (json['verification_status'] ?? 'unverified').toString();
    final rev = (json['review_status'] ?? (verif == 'verified' ? 'approved' : 'draft')).toString();
    final season = json['season_year'] is int
        ? json['season_year'] as int
        : int.tryParse(json['season_year']?.toString() ?? '0') ?? 0;

    return CompanySeasonParticipationModel(
      id: json['id'] is int ? json['id'] as int : int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      companyId: json['company_id'] is int ? json['company_id'] as int : int.tryParse(json['company_id']?.toString() ?? '0') ?? 0,
      seasonYear: season,
      hijriYear: json['hijri_year'] is int
          ? json['hijri_year'] as int
          : int.tryParse(json['hijri_year']?.toString() ?? '') ?? (season > 579 ? season - 579 : null),
      campaignId: json['campaign_id'] is int
          ? json['campaign_id'] as int
          : int.tryParse(json['campaign_id']?.toString() ?? ''),
      categoryId: json['category_id'] is int
          ? json['category_id'] as int
          : (json['campaign_category_id'] is int
              ? json['campaign_category_id'] as int
              : int.tryParse((json['category_id'] ?? json['campaign_category_id'])?.toString() ?? '')),
      categoryNameAr: json['category_name_ar']?.toString(),
      categoryNameEn: json['category_name_en']?.toString(),
      categoryName: json['category_name']?.toString(),
      permitNumber: json['permit_number']?.toString(),
      descriptionAr: (json['description_ar'] ?? json['historical_notes_ar'])?.toString(),
      descriptionEn: (json['description_en'] ?? json['historical_notes_en'])?.toString(),
      supportingReference: (json['supporting_reference'] ?? json['source_document_reference'] ?? json['document_reference'])?.toString(),
      verificationStatus: verif,
      reviewStatus: rev,
      adminFeedback: json['admin_feedback']?.toString(),
      canEdit: json['can_edit'] == true || (verif != 'verified' && (rev == 'draft' || rev == 'changes_requested')),
      canSubmit: json['can_submit'] == true || (verif != 'verified' && (rev == 'draft' || rev == 'changes_requested')),
      canDelete: json['can_delete'] == true || (verif != 'verified' && (rev == 'draft' || rev == 'changes_requested' || rev == 'rejected')),
      hasDocument: json['has_document'] == true || (json['document_path'] != null && json['document_path'].toString().isNotEmpty),
      reviewedAt: (json['reviewed_at'] ?? json['verified_at'])?.toString(),
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'company_id': companyId,
      'season_year': seasonYear,
      'hijri_year': hijriYear,
      'campaign_id': campaignId,
      'category_id': categoryId,
      'category_name_ar': categoryNameAr,
      'category_name_en': categoryNameEn,
      'permit_number': permitNumber,
      'description_ar': descriptionAr,
      'description_en': descriptionEn,
      'supporting_reference': supportingReference,
      'verification_status': verificationStatus,
      'review_status': reviewStatus,
      'admin_feedback': adminFeedback,
      'can_edit': canEdit,
      'can_submit': canSubmit,
      'can_delete': canDelete,
      'has_document': hasDocument,
      'reviewed_at': reviewedAt,
    };
  }
}

/// Company model representing campaign organizer/provider
class CompanyModel {
  final int id;
  final String nameAr;
  final String nameEn;
  final String? licenseNumber;
  final String? licenseStatus;
  final String? commercialRegistrationNumber;
  final String? officialWebsiteUrl;
  final String? officialEmail;
  final String? officialPhone;
  final String? secondaryPhone;
  final String? headquartersCity;
  final String? establishmentDate;
  final dynamic establishmentYear;
  final String? descriptionAr;
  final String? descriptionEn;
  final String? historyAr;
  final String? historyEn;
  final String? licenseIssuingAuthority;
  final String? licenseIssueDate;
  final String? licenseExpiryDate;
  final String? appStoreAndroidUrl;
  final String? appStoreIosUrl;
  final List<CompanySeasonParticipationModel> participations;

  const CompanyModel({
    required this.id,
    required this.nameAr,
    required this.nameEn,
    this.licenseNumber,
    this.licenseStatus,
    this.commercialRegistrationNumber,
    this.officialWebsiteUrl,
    this.officialEmail,
    this.officialPhone,
    this.secondaryPhone,
    this.headquartersCity,
    this.establishmentDate,
    this.establishmentYear,
    this.descriptionAr,
    this.descriptionEn,
    this.historyAr,
    this.historyEn,
    this.licenseIssuingAuthority,
    this.licenseIssueDate,
    this.licenseExpiryDate,
    this.appStoreAndroidUrl,
    this.appStoreIosUrl,
    this.participations = const [],
  });

  /// Name localized helper
  String localizedName(String langCode) => langCode == 'en' ? nameEn : nameAr;

  /// Localized Description
  String? localizedDescription(String langCode) =>
      langCode == 'en' ? (descriptionEn ?? descriptionAr) : (descriptionAr ?? descriptionEn);

  /// Localized History
  String? localizedHistory(String langCode) =>
      langCode == 'en' ? (historyEn ?? historyAr) : (historyAr ?? historyEn);

  /// License Trust Status
  TrustStatus get licenseTrustStatus => TrustEvaluator.parseStatus(licenseStatus);
  bool get isLicenseVerified => TrustEvaluator.isOfficiallyVerified(licenseStatus);

  factory CompanyModel.fromJson(Map<String, dynamic> json) {
    if (json.containsKey('company') && json['company'] is Map<String, dynamic>) {
      return CompanyModel.fromJson(json['company'] as Map<String, dynamic>);
    }

    final rawName = json['company_name']?.toString() ?? '';
    final nameAr = (json['company_name_ar'] ?? json['name_ar'] ?? (rawName.isNotEmpty ? rawName : '')).toString();
    final nameEn = (json['company_name_en'] ?? json['name_en'] ?? (rawName.isNotEmpty ? rawName : '')).toString();

    final isVerified = json['is_company_license_verified'] == true;
    final licenseStatus = json['license_status']?.toString() ?? (isVerified ? 'verified' : null);

    final partsRaw = (json['participations'] as List<dynamic>?) ?? [];
    final participationsList = partsRaw
        .whereType<Map<String, dynamic>>()
        .map((p) => CompanySeasonParticipationModel.fromJson(p))
        .toList();

    return CompanyModel(
      id: json['company_id'] is int
          ? json['company_id'] as int
          : (json['id'] is int ? json['id'] as int : int.tryParse(json['company_id']?.toString() ?? '0') ?? 0),
      nameAr: nameAr,
      nameEn: nameEn,
      licenseNumber: json['license_number']?.toString(),
      licenseStatus: licenseStatus,
      commercialRegistrationNumber: json['commercial_registration_number']?.toString(),
      officialWebsiteUrl: (json['company_website'] ?? json['official_website_url'] ?? json['website'])?.toString(),
      officialEmail: (json['company_email'] ?? json['official_email'])?.toString(),
      officialPhone: (json['company_phone'] ?? json['official_phone'])?.toString(),
      secondaryPhone: (json['company_secondary_phone'] ?? json['secondary_phone'])?.toString(),
      headquartersCity: (json['headquarters_city'] ?? json['city'])?.toString(),
      establishmentDate: (json['company_establishment_date'] ?? json['establishment_date'])?.toString(),
      establishmentYear: json['establishment_year'],
      descriptionAr: (json['company_description_ar'] ?? json['description_ar'])?.toString(),
      descriptionEn: (json['company_description_en'] ?? json['description_en'])?.toString(),
      historyAr: (json['company_history_ar'] ?? json['history_ar'])?.toString(),
      historyEn: (json['company_history_en'] ?? json['history_en'])?.toString(),
      licenseIssuingAuthority: json['license_issuing_authority']?.toString(),
      licenseIssueDate: json['license_issue_date']?.toString(),
      licenseExpiryDate: json['license_expiry_date']?.toString(),
      appStoreAndroidUrl: (json['company_app_android'] ?? json['app_store_android_url'])?.toString(),
      appStoreIosUrl: (json['company_app_ios'] ?? json['app_store_ios_url'])?.toString(),
      participations: participationsList,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'name_ar': nameAr,
      'name_en': nameEn,
      'license_number': licenseNumber,
      'license_status': licenseStatus,
      'commercial_registration_number': commercialRegistrationNumber,
      'official_website_url': officialWebsiteUrl,
      'official_email': officialEmail,
      'official_phone': officialPhone,
      'secondary_phone': secondaryPhone,
      'headquarters_city': headquartersCity,
      'establishment_date': establishmentDate,
      'establishment_year': establishmentYear,
      'description_ar': descriptionAr,
      'description_en': descriptionEn,
      'history_ar': historyAr,
      'history_en': historyEn,
      'license_issuing_authority': licenseIssuingAuthority,
      'license_issue_date': licenseIssueDate,
      'license_expiry_date': licenseExpiryDate,
      'app_store_android_url': appStoreAndroidUrl,
      'app_store_ios_url': appStoreIosUrl,
      'participations': participations.map((p) => p.toJson()).toList(),
    };
  }
}
