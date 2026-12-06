import '../../../../core/config/api_config.dart';
import '../../../../core/utils/trust_evaluator.dart';
import 'company_model.dart';

/// Campaign Model strictly reflecting fields returned by `CampaignApiController`
/// Preserves Hajjk Trust & Verification rules.
class CampaignModel {
  final int id;
  final int companyId;
  final int? categoryId;
  final String campaignNameAr;
  final String campaignNameEn;
  final String? slug;

  // Permit & Trust
  final String? permitNumber;
  final String? permitNumberStatus;
  final String? permitIssuingAuthority;
  final String? permitIssueDate;
  final String? permitExpiryDate;

  // Price & Trust
  final double? price;
  final String priceCurrency;
  final String? priceStatus;
  final String? priceFormatted;

  // Descriptions & History
  final String? descriptionAr;
  final String? descriptionEn;
  final String? establishmentDate;
  final String? historyAr;
  final String? historyEn;

  // Contact & Official Links
  final String? officialExternalRegistrationUrl;
  final String? officialContactPhone;
  final String? officialContactEmail;
  final String? appStoreAndroidUrl;
  final String? appStoreIosUrl;

  // Logistics & Metadata
  final String? region;
  final String? city;
  final int seasonYear;
  final bool isHistorical;
  final String? seasonBadge;
  final String? historicalNotice;
  final String visibilityStatus;
  final String? verificationSummary;
  final String? featuredImageUrl;
  final String? publishedAt;
  final String? createdAt;
  final String? updatedAt;

  // Embedded Company Data
  final CompanyModel company;

  // Embedded Category Data
  final String? categoryNameAr;
  final String? categoryNameEn;
  final String? categoryCode;

  const CampaignModel({
    required this.id,
    required this.companyId,
    this.categoryId,
    required this.campaignNameAr,
    required this.campaignNameEn,
    this.slug,
    this.permitNumber,
    this.permitNumberStatus,
    this.permitIssuingAuthority,
    this.permitIssueDate,
    this.permitExpiryDate,
    this.price,
    required this.priceCurrency,
    this.priceStatus,
    this.priceFormatted,
    this.descriptionAr,
    this.descriptionEn,
    this.establishmentDate,
    this.historyAr,
    this.historyEn,
    this.officialExternalRegistrationUrl,
    this.officialContactPhone,
    this.officialContactEmail,
    this.appStoreAndroidUrl,
    this.appStoreIosUrl,
    this.region,
    this.city,
    required this.seasonYear,
    this.isHistorical = false,
    this.seasonBadge,
    this.historicalNotice,
    required this.visibilityStatus,
    this.verificationSummary,
    this.featuredImageUrl,
    this.publishedAt,
    this.createdAt,
    this.updatedAt,
    required this.company,
    this.categoryNameAr,
    this.categoryNameEn,
    this.categoryCode,
  });

  /// Localized Title
  String localizedName(String langCode) => langCode == 'en' ? campaignNameEn : campaignNameAr;

  /// Localized Description
  String? localizedDescription(String langCode) =>
      langCode == 'en' ? (descriptionEn ?? descriptionAr) : (descriptionAr ?? descriptionEn);

  /// Localized History
  String? localizedHistory(String langCode) =>
      langCode == 'en' ? (historyEn ?? historyAr) : (historyAr ?? historyEn);

  /// Localized Category
  String? localizedCategory(String langCode) =>
      langCode == 'en' ? (categoryNameEn ?? categoryNameAr) : (categoryNameAr ?? categoryNameEn);

  /// Strict Backend Publication Status
  bool get isPublished => visibilityStatus == 'published';

  // Hajjk Trust Evaluators — NEVER assume verified without explicit backend status
  TrustStatus get priceTrustStatus => TrustEvaluator.parseStatus(priceStatus);
  bool get isPriceVerified => TrustEvaluator.isOfficiallyVerified(priceStatus);

  TrustStatus get permitTrustStatus => TrustEvaluator.parseStatus(permitNumberStatus);
  bool get isPermitVerified => TrustEvaluator.isOfficiallyVerified(permitNumberStatus);

  TrustStatus get summaryTrustStatus => TrustEvaluator.parseStatus(verificationSummary);
  bool get isSummaryVerified => TrustEvaluator.isOfficiallyVerified(verificationSummary);

  factory CampaignModel.fromJson(Map<String, dynamic> json) {
    // 1. Resolve localized / unified titles
    final rawName = json['name']?.toString() ?? '';
    final nameAr = (json['campaign_name_ar'] ?? json['name_ar'] ?? (rawName.isNotEmpty ? rawName : '')).toString();
    final nameEn = (json['campaign_name_en'] ?? json['name_en'] ?? (rawName.isNotEmpty ? rawName : '')).toString();

    // 2. Resolve price structure (handles both summary map & detail primitive)
    double? parsedPrice;
    String currency = 'SAR';
    String? pStatus;
    String? pFormatted;

    if (json['price'] is Map<String, dynamic>) {
      final pMap = json['price'] as Map<String, dynamic>;
      parsedPrice = pMap['amount'] != null ? double.tryParse(pMap['amount'].toString()) : null;
      currency = (pMap['currency'] ?? 'SAR').toString();
      pStatus = pMap['status']?.toString();
      pFormatted = pMap['formatted']?.toString();
    } else if (json['price'] != null && json['price'] is! Map) {
      parsedPrice = double.tryParse(json['price'].toString());
      currency = (json['price_currency'] ?? 'SAR').toString();
      pStatus = json['price_status']?.toString();
    }

    // 3. Resolve category localized names (handles both object and flat representations)
    final catObj = json['category'] is Map<String, dynamic> ? json['category'] as Map<String, dynamic> : null;
    final catRaw = (json['category_name'] ?? catObj?['name'])?.toString();
    final catAr = (json['category_name_ar'] ?? catObj?['name_ar'] ?? catRaw)?.toString();
    final catEn = (json['category_name_en'] ?? catObj?['name_en'] ?? catRaw)?.toString();
    final catCode = (json['category_code'] ?? catObj?['code'])?.toString();
    final catId = json['category_id'] is int
        ? json['category_id'] as int
        : (catObj?['id'] is int
            ? catObj!['id'] as int
            : int.tryParse(json['category_id']?.toString() ?? catObj?['id']?.toString() ?? ''));

    final seasonYear = json['season_year'] is int
        ? json['season_year'] as int
        : int.tryParse(json['season_year']?.toString() ?? '0') ?? 0;

    final isHistorical = json['is_historical'] == true || (seasonYear > 0 && seasonYear < 2027);

    return CampaignModel(
      id: json['id'] is int ? json['id'] as int : int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      companyId: json['company_id'] is int
          ? json['company_id'] as int
          : int.tryParse(json['company_id']?.toString() ?? '0') ?? 0,
      categoryId: catId,
      campaignNameAr: nameAr,
      campaignNameEn: nameEn,
      slug: json['slug']?.toString(),
      permitNumber: json['permit_number']?.toString(),
      permitNumberStatus: json['permit_number_status']?.toString(),
      permitIssuingAuthority: json['permit_issuing_authority']?.toString(),
      permitIssueDate: json['permit_issue_date']?.toString(),
      permitExpiryDate: json['permit_expiry_date']?.toString(),
      price: parsedPrice,
      priceCurrency: currency,
      priceStatus: pStatus,
      priceFormatted: pFormatted,
      descriptionAr: json['description_ar']?.toString(),
      descriptionEn: json['description_en']?.toString(),
      establishmentDate: (json['campaign_establishment_date'] ?? json['establishment_date'])?.toString(),
      historyAr: (json['campaign_history_ar'] ?? json['history_ar'])?.toString(),
      historyEn: (json['campaign_history_en'] ?? json['history_en'])?.toString(),
      officialExternalRegistrationUrl: json['official_external_registration_url']?.toString(),
      officialContactPhone: json['official_contact_phone']?.toString(),
      officialContactEmail: json['official_contact_email']?.toString(),
      appStoreAndroidUrl: (json['campaign_app_android'] ?? json['app_store_android_url'])?.toString(),
      appStoreIosUrl: (json['campaign_app_ios'] ?? json['app_store_ios_url'])?.toString(),
      region: json['region']?.toString(),
      city: json['city']?.toString(),
      seasonYear: seasonYear,
      isHistorical: isHistorical,
      seasonBadge: json['season_badge']?.toString() ?? (isHistorical ? 'موسم سابق' : 'الموسم الحالي'),
      historicalNotice: json['historical_notice']?.toString(),
      visibilityStatus: (json['visibility_status'] ?? 'published').toString(),
      verificationSummary: json['verification_summary']?.toString(),
      featuredImageUrl: ApiConfig.resolveCampaignCardMedia(json),
      publishedAt: json['published_at']?.toString(),
      createdAt: json['created_at']?.toString(),
      updatedAt: json['updated_at']?.toString(),
      company: CompanyModel.fromJson(json),
      categoryNameAr: catAr,
      categoryNameEn: catEn,
      categoryCode: catCode,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'company_id': companyId,
      'category_id': categoryId,
      'campaign_name_ar': campaignNameAr,
      'campaign_name_en': campaignNameEn,
      'slug': slug,
      'permit_number': permitNumber,
      'permit_number_status': permitNumberStatus,
      'permit_issuing_authority': permitIssuingAuthority,
      'permit_issue_date': permitIssueDate,
      'permit_expiry_date': permitExpiryDate,
      'price': price,
      'price_currency': priceCurrency,
      'price_status': priceStatus,
      'price_formatted': priceFormatted,
      'description_ar': descriptionAr,
      'description_en': descriptionEn,
      'establishment_date': establishmentDate,
      'history_ar': historyAr,
      'history_en': historyEn,
      'official_external_registration_url': officialExternalRegistrationUrl,
      'official_contact_phone': officialContactPhone,
      'official_contact_email': officialContactEmail,
      'app_store_android_url': appStoreAndroidUrl,
      'app_store_ios_url': appStoreIosUrl,
      'region': region,
      'city': city,
      'season_year': seasonYear,
      'is_historical': isHistorical,
      'season_badge': seasonBadge,
      'historical_notice': historicalNotice,
      'visibility_status': visibilityStatus,
      'verification_summary': verificationSummary,
      'featured_image_url': featuredImageUrl,
      'published_at': publishedAt,
      'created_at': createdAt,
      'updated_at': updatedAt,
      ...company.toJson(),
      'category_name_ar': categoryNameAr,
      'category_name_en': categoryNameEn,
      'category_code': categoryCode,
    };
  }
}
