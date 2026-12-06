import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:hajjk_mobile/app/localization/app_localization.dart';
import 'package:hajjk_mobile/core/errors/app_exception.dart';
import 'package:hajjk_mobile/features/campaigns/data/campaign_repository.dart';
import 'package:hajjk_mobile/features/campaigns/data/models/campaign_details_model.dart';
import 'package:hajjk_mobile/features/campaigns/data/models/campaign_model.dart';
import 'package:hajjk_mobile/features/campaigns/data/models/company_model.dart';
import 'package:hajjk_mobile/features/campaigns/presentation/controllers/campaign_catalog_provider.dart';
import 'package:hajjk_mobile/features/campaigns/presentation/widgets/campaign_catalog_card.dart';
import 'package:hajjk_mobile/features/campaigns/presentation/widgets/details_bottom_action_bar.dart';
import 'package:hajjk_mobile/features/campaigns/presentation/widgets/details_company_profile_section.dart';
import 'package:hajjk_mobile/features/compare/data/compare_repository.dart';
import 'package:hajjk_mobile/features/compare/presentation/controllers/compare_provider.dart';
import 'package:hajjk_mobile/features/compare/presentation/widgets/compare_campaign_cards.dart';
import 'package:hajjk_mobile/features/compare/presentation/widgets/compare_section.dart';
import 'package:hajjk_mobile/features/representative/data/representative_repository.dart';
import 'package:hajjk_mobile/features/representative/presentation/screens/representative_company_screen.dart';
import 'package:hajjk_mobile/features/representative/presentation/widgets/representative_bottom_nav_bar.dart';
import 'package:hajjk_mobile/features/representative/presentation/widgets/representative_participations_section.dart';

/// Canonical AR/EN translations mirroring backend/lang/ar.php and backend/lang/en.php
const Map<String, String> _canonicalAr = {
  'common.not_available': 'غير متوفر',
  'common.sar': 'ر.س',
  'common.delete': 'حذف',
  'trust.verified': 'موثق',
  'trust.unverified': 'غير موثق',
  'campaigns.company_license': 'ترخيص المنشأة',
  'campaigns.price_verified': 'توثيق السعر',
  'compare.view_campaign': 'عرض التفاصيل',
  'compare.section_general': 'المعلومات الأساسية',
  'compare.section_pricing': 'التسعير',
  'compare.section_trust': 'الثقة والتوثيق',
  'compare.category': 'التصنيف',
  'compare.location': 'المدينة',
  'compare.season_context': 'موسم الحج',
  'compare.price': 'السعر',
  'compare.verification': 'التحقق',
  'compare.permit': 'التصريح',
  'details.official_registration_cta': 'التسجيل الرسمي',
  'details.official_registration_unavailable': 'رابط التسجيل غير متاح',
  'details.registration_notice': 'التسجيل يتم عبر القنوات الرسمية',
  'historical.season_label': 'موسم الحج',
  'historical.season_all': 'جميع المواسم',
  'historical.season_current': 'الموسم الحالي',
  'historical.season_previous': 'مواسم سابقة',
  'historical.previous_season_badge': 'موسم سابق',
  'historical.campaign_notice_title': 'بيانات حملة من موسم سابق',
  'historical.campaign_notice': 'بيانات حملة من موسم سابق، متاحة لأغراض الاطلاع والمقارنة فقط.',
  'historical.registration_closed_notice': 'انتهى موسم هذه الحملة؛ رابط التسجيل غير متاح للحجز الحالي. البيانات معروضة لأغراض الاطلاع والمقارنة فقط.',
  'historical.price_historical_label': 'سعر موسم سابق (للاطلاع فقط)',
  'historical.permit_past_badge': 'تصريح موسم سابق',
  'historical.permit_expired_badge': 'تصريح منتهي الصلاحية',
  'historical.license_expired_badge': 'ترخيص منتهي الصلاحية',
  'historical.cross_season_notice': 'المقارنة الحالية تتضمن حملات من مواسم مختلفة. يرجى مراعاة اختلاف الأسعار والخدمات بين المواسم.',
  'historical.company_profile_tab': 'عن الشركة وتاريخها',
  'historical.company_overview': 'النبذة التعريفية للمنشأة',
  'historical.company_history': 'تاريخ وخبرة المنشأة',
  'historical.company_licensed': 'مرخصة وموثقة رسمياً',
  'historical.company_apps': 'التطبيقات الرسمية للمنشأة',
  'historical.company_website_info': 'الموقع الإلكتروني التعريفي للمنشأة',
  'historical.participations_title': 'سجل مشاركات مواسم الحج السابقة',
  'historical.participations_empty': 'لا توجد مشاركات مواسم سابقة موثقة لهذه المنشأة حالياً.',
  'historical.participations_add': 'إضافة مشاركة موسم سابق',
  'historical.participations_edit': 'تعديل سجل المشاركة',
  'historical.participations_submit': 'إرسال للمراجعة الإدارية',
  'historical.participations_save_draft': 'حفظ كمسودة',
  'historical.participations_season_year': 'سنة الموسم (ميلادي)',
  'historical.participations_category': 'تصنيف الخدمة',
  'historical.participations_permit': 'رقم التصريح السابق (اختياري)',
  'historical.participations_reference': 'المرجع الداعم / السند',
  'historical.participations_notes': 'نبذة عن الخدمات المقدمة',
  'historical.participations_document': 'مستند إثبات داعم (PDF / صورة)',
  'historical.participations_document_attached': 'تم إرفاق مستند داعم',
  'historical.participations_admin_feedback': 'ملاحظات الإدارة',
  'historical.status_draft': 'مسودة',
  'historical.status_submitted': 'بانتظار المراجعة الإدارية',
  'historical.status_under_review': 'قيد المراجعة',
  'historical.status_changes_requested': 'مطلوب تعديلات',
  'historical.status_approved': 'معتمد وموثق',
  'historical.status_verified': 'موثق رسمياً',
  'historical.status_rejected': 'مرفوض',
  'historical.platform_disclaimer': 'منصة حجك منصة معلوماتية استكشافية محايدة، لا تقدم خدمات الحجز الداخلي أو السداد المالي، ويتم التسجيل الرسمي حصرياً عبر قنوات وزارة الحج والعمرة.',
};

const Map<String, String> _canonicalEn = {
  'common.not_available': 'Not Available',
  'common.sar': 'SAR',
  'common.delete': 'Delete',
  'trust.verified': 'Verified',
  'trust.unverified': 'Unverified',
  'campaigns.company_license': 'Company License',
  'campaigns.price_verified': 'Price Verification',
  'compare.view_campaign': 'View Details',
  'compare.section_general': 'Basic Information',
  'compare.section_pricing': 'Pricing',
  'compare.section_trust': 'Trust & Verification',
  'compare.category': 'Category',
  'compare.location': 'City',
  'compare.season_context': 'Hajj Season',
  'compare.price': 'Price',
  'compare.verification': 'Verification',
  'compare.permit': 'Permit',
  'details.official_registration_cta': 'Official Registration',
  'details.official_registration_unavailable': 'Registration Unavailable',
  'details.registration_notice': 'Official registration via Ministry portal',
  'historical.season_label': 'Hajj Season',
  'historical.season_all': 'All Seasons',
  'historical.season_current': 'Current Season',
  'historical.season_previous': 'Previous Seasons',
  'historical.previous_season_badge': 'Previous Season',
  'historical.campaign_notice_title': 'Previous Season Campaign',
  'historical.campaign_notice': 'This campaign belongs to a previous Hajj season and is available for informational and comparison purposes only.',
  'historical.registration_closed_notice': 'This campaign season has ended; registration is no longer active. Details are displayed for informational and comparison purposes only.',
  'historical.price_historical_label': 'Previous Season Price (Informational)',
  'historical.permit_past_badge': 'Past Season Permit',
  'historical.permit_expired_badge': 'Expired Permit',
  'historical.license_expired_badge': 'Expired License',
  'historical.cross_season_notice': 'The current comparison includes campaigns from different seasons. Please note potential differences in pricing and services between seasons.',
  'historical.company_profile_tab': 'Company Profile & History',
  'historical.company_overview': 'Company Overview',
  'historical.company_history': 'Experience & History',
  'historical.company_licensed': 'Officially Licensed',
  'historical.company_apps': 'Official Mobile Apps',
  'historical.company_website_info': 'Company Informational Website',
  'historical.participations_title': 'Historical Season Participations',
  'historical.participations_empty': 'No documented previous season participations are currently on file.',
  'historical.participations_add': 'Add Historical Participation',
  'historical.participations_edit': 'Edit Participation Record',
  'historical.participations_submit': 'Submit for Admin Review',
  'historical.participations_save_draft': 'Save as Draft',
  'historical.participations_season_year': 'Season Year (AD)',
  'historical.participations_category': 'Service Category',
  'historical.participations_permit': 'Past Permit Number (Optional)',
  'historical.participations_reference': 'Supporting Reference',
  'historical.participations_notes': 'Services Overview',
  'historical.participations_document': 'Supporting Document (PDF / Image)',
  'historical.participations_document_attached': 'Supporting document attached',
  'historical.participations_admin_feedback': 'Administrative Feedback',
  'historical.status_draft': 'Draft',
  'historical.status_submitted': 'Pending Admin Review',
  'historical.status_under_review': 'Under Review',
  'historical.status_changes_requested': 'Changes Requested',
  'historical.status_approved': 'Approved & Verified',
  'historical.status_verified': 'Officially Verified',
  'historical.status_rejected': 'Rejected',
  'historical.platform_disclaimer': 'Hajjk is an independent informational platform. It does not handle internal bookings or financial transactions; official registration is conducted exclusively through the Ministry of Hajj and Umrah.',
};

Widget _wrapTestApp(Widget child, {Locale locale = const Locale('ar')}) {
  AppLocalization.setTranslationsForLocale('ar', _canonicalAr);
  AppLocalization.setTranslationsForLocale('en', _canonicalEn);
  return MaterialApp(
    locale: locale,
    supportedLocales: AppLocalization.supportedLocales,
    localizationsDelegates: const [
      AppLocalization.delegate,
      GlobalMaterialLocalizations.delegate,
      GlobalWidgetsLocalizations.delegate,
      GlobalCupertinoLocalizations.delegate,
    ],
    home: child,
  );
}

CampaignDetailsModel _makeDetails({
  required int id,
  required int seasonYear,
  required bool isHistorical,
  bool isLicenseExpired = false,
  bool isPermitExpired = false,
  List<CompanySeasonParticipationModel> participations = const [],
}) {
  return CampaignDetailsModel(
    id: id,
    name: isHistorical ? 'حملة موسم 2025' : 'حملة موسم 2027',
    nameAr: isHistorical ? 'حملة موسم 2025' : 'حملة موسم 2027',
    nameEn: isHistorical ? 'Season 2025 Campaign' : 'Season 2027 Campaign',
    slug: 'camp-$id',
    seasonYear: seasonYear,
    isHistorical: isHistorical,
    historicalNotice: isHistorical ? _canonicalAr['historical.campaign_notice'] : null,
    company: CampaignDetailCompany(
      id: 10,
      name: 'شركة الاختبار للحج',
      nameAr: 'شركة الاختبار للحج',
      nameEn: 'Test Hajj Company',
      isLicenseVerified: !isLicenseExpired,
      isLicenseExpired: isLicenseExpired,
      licenseNumber: '10163',
      establishmentYear: 2010,
      website: 'https://company-info.example.sa',
      descriptionAr: 'نبذة تعريفية عن المنشأة',
      descriptionEn: 'Company overview text',
      historyAr: 'سجل خبرة المنشأة في خدمة الحجاج',
      historyEn: 'Company service heritage',
      participations: participations,
    ),
    category: const CampaignDetailCategory(
      id: 1,
      name: 'باقة مميزة',
      nameAr: 'باقة مميزة',
      nameEn: 'Premium Package',
    ),
    permit: CampaignDetailPermit(
      number: 'PRM-$seasonYear',
      isVerified: true,
      isHistorical: isHistorical,
      isExpired: isPermitExpired || isHistorical,
    ),
    pricing: CampaignDetailPricing(
      amount: isHistorical ? 9500 : 12000,
      currency: 'SAR',
      status: 'verified',
      isVerified: true,
      isHistorical: isHistorical,
      formatted: isHistorical ? '9,500.00' : '12,000.00',
    ),
    location: const CampaignDetailLocation(city: 'مكة المكرمة', region: 'مكة'),
    verification: const CampaignDetailVerification(summaryStatus: 'verified'),
    externalRegistration: CampaignDetailExternalRegistration(
      isAvailable: !isHistorical,
      url: isHistorical ? null : 'https://nusuk.sa/register/$id',
      status: isHistorical ? 'historical_closed' : 'verified',
    ),
    officialContact: const CampaignDetailContact(phone: '0500000000', email: 'info@test.sa'),
    housing: const [],
    transportation: const [],
    meals: const [],
    services: const [],
  );
}

class _FakeCampaignRepository extends CampaignRepository {
  String? lastSeasonParam;
  final List<CampaignModel> itemsToReturn;

  _FakeCampaignRepository(this.itemsToReturn);

  @override
  Future<Map<String, dynamic>> getCampaigns({
    String? search,
    dynamic season,
    int? seasonYear,
    int? categoryId,
    String? city,
    String? region,
    String? departureCity,
    double? minPrice,
    double? maxPrice,
    int? transportModeId,
    int? housingLocationId,
    int? mealTypeId,
    String? verificationSummary,
    int page = 1,
    int perPage = 12,
    String sort = 'updated',
  }) async {
    lastSeasonParam = season?.toString();
    final filtered = itemsToReturn.where((c) {
      if (lastSeasonParam == 'current') return !c.isHistorical;
      if (lastSeasonParam == 'previous') return c.isHistorical;
      return true;
    }).toList();
    return {
      'campaigns': filtered,
      'pagination': {'total_items': filtered.length, 'total_pages': 1, 'has_next': false},
    };
  }

  @override
  Future<Map<String, dynamic>> getFilters() async => {
        'available_seasons': [2027, 2025],
        'current_season': 2027,
      };
}

class _FakeCompareRepository extends CompareRepository {
  final CompareCampaignsResult fixture;

  _FakeCompareRepository(this.fixture);

  @override
  Future<CompareCampaignsResult> compareCampaignsWithMeta(List<int> campaignIds) async => fixture;

  @override
  Future<Map<String, dynamic>> getMetaConfig() async => {'season_badge': '2027'};
}

class _FakeRepresentativeRepository extends RepresentativeRepository {
  List<CompanySeasonParticipationModel> records;
  final List<Map<String, dynamic>> categories = const [
    {'id': 1, 'name_ar': 'باقة ضيافة', 'name_en': 'Hospitality Package'},
  ];
  bool shouldFailNextCall = false;
  int uploadedDocCalls = 0;

  _FakeRepresentativeRepository({
    required this.records,
  });

  @override
  Future<Map<String, dynamic>> getParticipations() async => {
        'participations': records,
        'categories': categories,
      };

  @override
  Future<List<CompanySeasonParticipationModel>> addParticipation(Map<String, dynamic> body) async {
    if (shouldFailNextCall) {
      shouldFailNextCall = false;
      throw const ValidationException(
        errors: {'season_year': 'Duplicate record'},
        translationKey: 'errors.validation',
        technicalMessage: 'سجل المشاركة مسجل مسبقاً للمنشأة.',
      );
    }
    final newId = records.length + 100;
    final submit = body['submit_for_review'] == true;
    final added = CompanySeasonParticipationModel(
      id: newId,
      companyId: 10,
      seasonYear: body['season_year'] as int,
      categoryId: body['category_id'] as int?,
      categoryNameAr: 'باقة ضيافة',
      descriptionAr: body['description_ar']?.toString(),
      supportingReference: body['supporting_reference']?.toString(),
      verificationStatus: 'unverified',
      reviewStatus: submit ? 'submitted' : 'draft',
      canEdit: !submit,
      canSubmit: !submit,
      canDelete: !submit,
    );
    records = [...records, added];
    return records;
  }

  @override
  Future<List<CompanySeasonParticipationModel>> updateParticipation(int id, Map<String, dynamic> body) async {
    records = records.map((r) {
      if (r.id != id) return r;
      return CompanySeasonParticipationModel(
        id: r.id,
        companyId: r.companyId,
        seasonYear: body['season_year'] as int? ?? r.seasonYear,
        categoryId: body['category_id'] as int?,
        categoryNameAr: r.categoryNameAr,
        descriptionAr: body['description_ar']?.toString() ?? r.descriptionAr,
        supportingReference: body['supporting_reference']?.toString() ?? r.supportingReference,
        verificationStatus: 'unverified',
        reviewStatus: r.reviewStatus,
        adminFeedback: r.adminFeedback,
        canEdit: true,
        canSubmit: true,
        canDelete: true,
      );
    }).toList();
    return records;
  }

  @override
  Future<List<CompanySeasonParticipationModel>> submitParticipation(int id) async {
    records = records.map((r) {
      if (r.id != id) return r;
      return CompanySeasonParticipationModel(
        id: r.id,
        companyId: r.companyId,
        seasonYear: r.seasonYear,
        categoryId: r.categoryId,
        categoryNameAr: r.categoryNameAr,
        descriptionAr: r.descriptionAr,
        supportingReference: r.supportingReference,
        verificationStatus: 'unverified',
        reviewStatus: 'submitted',
        canEdit: false,
        canSubmit: false,
        canDelete: false,
      );
    }).toList();
    return records;
  }

  @override
  Future<List<CompanySeasonParticipationModel>> uploadParticipationDocument({
    required int participationId,
    required List<int> fileBytes,
    required String filename,
  }) async {
    uploadedDocCalls++;
    records = records.map((r) {
      if (r.id != participationId) return r;
      return CompanySeasonParticipationModel(
        id: r.id,
        companyId: r.companyId,
        seasonYear: r.seasonYear,
        verificationStatus: r.verificationStatus,
        reviewStatus: r.reviewStatus,
        hasDocument: true,
        canEdit: r.canEdit,
        canSubmit: r.canSubmit,
        canDelete: r.canDelete,
      );
    }).toList();
    return records;
  }

  @override
  Future<List<CompanySeasonParticipationModel>> deleteParticipation(int id) async {
    records = records.where((r) => r.id != id).toList();
    return records;
  }
}

void main() {
  group('1. Season Filtering (Current, Previous, All)', () {
    final currentCamp = _makeDetails(id: 1, seasonYear: 2027, isHistorical: false).toCampaignModel();
    final histCamp = _makeDetails(id: 2, seasonYear: 2025, isHistorical: true).toCampaignModel();

    test('Current, previous, and all season filters dispatch canonical season params and filter results', () async {
      final repo = _FakeCampaignRepository([currentCamp, histCamp]);
      final provider = CampaignCatalogProvider(repo);

      provider.setSeasonFilter('all');
      await Future<void>.delayed(Duration.zero);
      expect(repo.lastSeasonParam, 'all');
      expect(provider.campaigns.length, 2);

      provider.setSeasonFilter('current');
      await Future<void>.delayed(Duration.zero);
      expect(repo.lastSeasonParam, 'current');
      expect(provider.campaigns.length, 1);
      expect(provider.campaigns.first.isHistorical, isFalse);

      provider.setSeasonFilter('previous');
      await Future<void>.delayed(Duration.zero);
      expect(repo.lastSeasonParam, 'previous');
      expect(provider.campaigns.length, 1);
      expect(provider.campaigns.first.isHistorical, isTrue);
    });
  });

  group('2. Historical Campaign Badges, Registration Restrictions & Company Profile', () {
    testWidgets('Historical catalog card shows localized previous-season badge without raw keys (AR & EN)', (tester) async {
      final histCamp = _makeDetails(id: 2, seasonYear: 2025, isHistorical: true).toCampaignModel();

      await tester.pumpWidget(
        _wrapTestApp(
          Scaffold(
            body: SizedBox(
              width: 220,
              child: CampaignCatalogCard(
                campaign: histCamp,
                isFavorited: false,
                isCompared: false,
                onFavoriteTap: () {},
                onCompareTap: () {},
              ),
            ),
          ),
          locale: const Locale('ar'),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('موسم سابق'), findsOneWidget);
      expect(find.text('historical.previous_season_badge'), findsNothing);

      await tester.pumpWidget(
        _wrapTestApp(
          Scaffold(
            body: SizedBox(
              width: 220,
              child: CampaignCatalogCard(
                campaign: histCamp,
                isFavorited: false,
                isCompared: false,
                onFavoriteTap: () {},
                onCompareTap: () {},
              ),
            ),
          ),
          locale: const Locale('en'),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('Previous Season'), findsOneWidget);
      expect(find.text('historical.previous_season_badge'), findsNothing);
    });

    testWidgets('DetailsBottomActionBar disables active registration CTA for historical campaigns', (tester) async {
      final histDetails = _makeDetails(id: 2, seasonYear: 2025, isHistorical: true);

      await tester.pumpWidget(
        _wrapTestApp(
          Scaffold(
            bottomNavigationBar: DetailsBottomActionBar(
              details: histDetails,
              isFavorited: false,
              isCompared: false,
              onFavoriteTap: () {},
              onCompareTap: () {},
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();

      final btn = tester.widget<ElevatedButton>(find.byKey(const Key('details_registration_cta_btn')));
      expect(btn.onPressed, isNull);
      expect(find.text(_canonicalAr['historical.registration_closed_notice']!), findsOneWidget);
      expect(find.text('التسجيل الرسمي'), findsNothing);
    });

    testWidgets('DetailsCompanyProfileSection displays company history, expired license warning, and ONLY verified participations', (tester) async {
      final verifiedPart = const CompanySeasonParticipationModel(
        id: 1,
        companyId: 10,
        seasonYear: 2024,
        categoryNameAr: 'باقة منى الموثقة',
        descriptionAr: 'مشاركة رسمية موثقة',
        verificationStatus: 'verified',
        reviewStatus: 'approved',
      );
      final unverifiedPart = const CompanySeasonParticipationModel(
        id: 2,
        companyId: 10,
        seasonYear: 2023,
        categoryNameAr: 'مشاركة غير موثقة سرية',
        descriptionAr: 'لا يجب أن تظهر للعامة',
        verificationStatus: 'unverified',
        reviewStatus: 'submitted',
      );

      final details = _makeDetails(
        id: 3,
        seasonYear: 2025,
        isHistorical: true,
        isLicenseExpired: true,
        participations: [verifiedPart, unverifiedPart],
      );

      await tester.pumpWidget(
        _wrapTestApp(
          Scaffold(
            body: SingleChildScrollView(
              child: DetailsCompanyProfileSection(details: details),
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('عن الشركة وتاريخها'), findsOneWidget);
      expect(find.text('ترخيص منتهي الصلاحية'), findsOneWidget);
      expect(find.text('مرخصة وموثقة رسمياً'), findsNothing);
      expect(find.text('نبذة تعريفية عن المنشأة'), findsOneWidget);
      expect(find.text('سجل خبرة المنشأة في خدمة الحجاج'), findsOneWidget);
      expect(find.text('باقة منى الموثقة'), findsOneWidget);
      expect(find.text('مشاركة غير موثقة سرية'), findsNothing);
    });
  });

  group('3. Cross-Season Comparison & Historical Price/Permit Indicators', () {
    testWidgets('Cross-season comparison detects multiple seasons, labels historical prices and past permits', (tester) async {
      final curr = _makeDetails(id: 1, seasonYear: 2027, isHistorical: false);
      final hist = _makeDetails(id: 2, seasonYear: 2025, isHistorical: true, isPermitExpired: true);
      final fakeRepo = _FakeCompareRepository(
        CompareCampaignsResult(
          campaigns: [curr, hist],
          isCrossSeason: true,
          seasons: const [2027, 2025],
          crossSeasonNoticeAr: _canonicalAr['historical.cross_season_notice'],
          crossSeasonNoticeEn: _canonicalEn['historical.cross_season_notice'],
        ),
      );
      final provider = CompareProvider(fakeRepo);
      await provider.init(initialIds: [1, 2]);

      expect(provider.isCrossSeason, isTrue);
      expect(provider.crossSeasonNotice('ar'), _canonicalAr['historical.cross_season_notice']);
      expect(provider.crossSeasonNotice('en'), _canonicalEn['historical.cross_season_notice']);

      await tester.pumpWidget(
        _wrapTestApp(
          Scaffold(
            body: SingleChildScrollView(
              child: Builder(
                builder: (context) => Column(
                  children: [
                    CompareCampaignCards(campaigns: provider.campaigns, provider: provider),
                    CompareSectionBuilders.buildGeneralSection(
                      context: context,
                      campaigns: provider.campaigns,
                      highlightDifferences: true,
                    ),
                    CompareSectionBuilders.buildPricingSection(
                      context: context,
                      campaigns: provider.campaigns,
                      highlightDifferences: true,
                    ),
                    CompareSectionBuilders.buildTrustSection(
                      context: context,
                      campaigns: provider.campaigns,
                      highlightDifferences: true,
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('2027'), findsWidgets);
      expect(find.text('2025'), findsWidgets);
      expect(find.text('موسم سابق'), findsWidgets);
      expect(find.text('سعر موسم سابق (للاطلاع فقط)'), findsWidgets);
      expect(find.text('تصريح موسم سابق'), findsOneWidget);
    });
  });

  group('4. Representative Historical Participation Workflow, Feedback, Docs & Error Handling', () {
    testWidgets('RepresentativeCompanyScreen embeds participations section while preserving RepresentativeBottomNavBar', (tester) async {
      final fakeRepo = _FakeRepresentativeRepository(records: [
        const CompanySeasonParticipationModel(
          id: 50,
          companyId: 10,
          seasonYear: 2024,
          categoryNameAr: 'باقة ضيافة',
          descriptionAr: 'تجهيز مخيمات منى',
          verificationStatus: 'unverified',
          reviewStatus: 'changes_requested',
          adminFeedback: 'يرجى إرفاق رقم التصريح السابق',
          canEdit: true,
          canSubmit: true,
          canDelete: true,
        ),
      ]);

      await tester.pumpWidget(
        _wrapTestApp(
          RepresentativeCompanyScreen(
            repository: fakeRepo,
            isFixtureMode: true,
            initialCompany: {
              'id': 10,
              'name_ar': 'شركة اختبار',
              'name_en': 'Test Co',
              'approval_status': 'approved',
              'participations': fakeRepo.records.map((e) => e.toJson()).toList(),
            },
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.byType(RepresentativeBottomNavBar), findsOneWidget);
      expect(find.byKey(const Key('representative_participations_section')), findsOneWidget);
      expect(find.text('يرجى إرفاق رقم التصريح السابق'), findsOneWidget);
      expect(find.byKey(const Key('edit_participation_btn_50')), findsOneWidget);
      expect(find.byKey(const Key('submit_participation_btn_50')), findsOneWidget);
      // Anti-self-verification: NO verify/approve button exists
      expect(find.text('توثيق المشاركة'), findsNothing);
      expect(find.text('اعتماد'), findsNothing);
    });

    testWidgets('Representative creates, edits, submits participation, and handles API errors gracefully', (tester) async {
      final fakeRepo = _FakeRepresentativeRepository(records: const []);

      await tester.pumpWidget(
        _wrapTestApp(
          Scaffold(
            body: SingleChildScrollView(
              child: RepresentativeParticipationsSection(
                repository: fakeRepo,
                initialParticipations: const [],
                initialCategories: fakeRepo.categories,
                isFixtureMode: true,
              ),
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();

      // 1. Add draft participation
      await tester.tap(find.byKey(const Key('add_participation_btn')));
      await tester.pumpAndSettle();
      await tester.enterText(find.byKey(const Key('participation_season_field')), '2024');
      await tester.enterText(find.byKey(const Key('participation_reference_field')), 'REF-2024-01');
      await tester.enterText(find.byKey(const Key('participation_notes_ar_field')), 'خدمات مخيمات منى');
      await tester.tap(find.byKey(const Key('participation_save_draft_btn')));
      await tester.pumpAndSettle();

      expect(fakeRepo.records.length, 1);
      expect(fakeRepo.records.first.verificationStatus, 'unverified');
      expect(fakeRepo.records.first.reviewStatus, 'draft');
      expect(find.text('2024'), findsOneWidget);

      // 2. Edit eligible draft participation
      final createdId = fakeRepo.records.first.id;
      await tester.tap(find.byKey(Key('edit_participation_btn_$createdId')));
      await tester.pumpAndSettle();
      await tester.enterText(find.byKey(const Key('participation_notes_ar_field')), 'خدمات مخيمات منى وعرفات');
      await tester.tap(find.byKey(const Key('participation_save_draft_btn')));
      await tester.pumpAndSettle();
      expect(fakeRepo.records.first.descriptionAr, 'خدمات مخيمات منى وعرفات');

      // 3. Submit participation for administrative review
      await tester.tap(find.byKey(Key('submit_participation_btn_$createdId')));
      await tester.pumpAndSettle();
      expect(fakeRepo.records.first.reviewStatus, 'submitted');
      expect(fakeRepo.records.first.verificationStatus, 'unverified');
      expect(find.byKey(Key('edit_participation_btn_$createdId')), findsNothing);

      // 4. Document upload repository behavior
      await fakeRepo.uploadParticipationDocument(
        participationId: createdId,
        fileBytes: [1, 2, 3, 4],
        filename: 'proof.pdf',
      );
      expect(fakeRepo.uploadedDocCalls, 1);
      expect(fakeRepo.records.first.hasDocument, isTrue);

      // 5. API error handling displays error snackbar cleanly
      fakeRepo.shouldFailNextCall = true;
      await tester.tap(find.byKey(const Key('add_participation_btn')));
      await tester.pumpAndSettle();
      await tester.enterText(find.byKey(const Key('participation_season_field')), '2024');
      await tester.tap(find.byKey(const Key('participation_save_draft_btn')));
      await tester.pumpAndSettle();
      expect(find.text('سجل المشاركة مسجل مسبقاً للمنشأة.'), findsOneWidget);
    });
  });

  group('5. Canonical Arabic & English Localization Parity (Zero Raw Keys)', () {
    test('Every historical.* key resolves to non-raw text in both AR and EN', () {
      AppLocalization.setTranslationsForLocale('ar', _canonicalAr);
      AppLocalization.setTranslationsForLocale('en', _canonicalEn);
      final arLoc = AppLocalization(const Locale('ar'));
      final enLoc = AppLocalization(const Locale('en'));

      for (final key in _canonicalAr.keys) {
        expect(arLoc.tr(key), isNot(key));
        expect(enLoc.tr(key), isNot(key));
      }
    });
  });
}
