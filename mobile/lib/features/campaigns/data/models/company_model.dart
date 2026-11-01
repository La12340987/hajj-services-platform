import '../../../../core/utils/trust_evaluator.dart';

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
  final String? headquartersCity;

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
    this.headquartersCity,
  });

  /// Name localized helper
  String localizedName(String langCode) => langCode == 'en' ? nameEn : nameAr;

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

    return CompanyModel(
      id: json['company_id'] is int
          ? json['company_id'] as int
          : (json['id'] is int ? json['id'] as int : int.tryParse(json['company_id']?.toString() ?? '0') ?? 0),
      nameAr: nameAr,
      nameEn: nameEn,
      licenseNumber: json['license_number']?.toString(),
      licenseStatus: licenseStatus,
      commercialRegistrationNumber: json['commercial_registration_number']?.toString(),
      officialWebsiteUrl: (json['company_website'] ?? json['official_website_url'])?.toString(),
      officialEmail: json['company_email']?.toString(),
      officialPhone: json['company_phone']?.toString(),
      headquartersCity: json['headquarters_city']?.toString(),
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
      'headquarters_city': headquartersCity,
    };
  }
}

