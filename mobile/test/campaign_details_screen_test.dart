import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'package:hajjk_mobile/app/localization/app_localization.dart';
import 'package:hajjk_mobile/app/localization/locale_provider.dart';
import 'package:hajjk_mobile/app/routes/app_routes.dart';
import 'package:hajjk_mobile/app/theme/app_theme.dart';
import 'package:hajjk_mobile/app/theme/theme_provider.dart';
import 'package:hajjk_mobile/core/errors/app_exception.dart';
import 'package:hajjk_mobile/core/storage/preferences_service.dart';
import 'package:hajjk_mobile/features/auth/data/auth_repository.dart';
import 'package:hajjk_mobile/features/auth/presentation/controllers/auth_provider.dart';
import 'package:hajjk_mobile/features/campaigns/data/campaign_repository.dart';
import 'package:hajjk_mobile/features/campaigns/data/models/campaign_details_model.dart';
import 'package:hajjk_mobile/features/campaigns/data/models/campaign_model.dart';
import 'package:hajjk_mobile/features/campaigns/presentation/controllers/campaign_catalog_provider.dart';
import 'package:hajjk_mobile/features/campaigns/presentation/screens/campaign_details_screen.dart';
import 'package:hajjk_mobile/features/favorites/data/favorites_repository.dart';
import 'package:hajjk_mobile/features/home/data/home_repository.dart';
import 'package:hajjk_mobile/features/home/presentation/controllers/home_provider.dart';

const Map<String, String> testArTranslations = {
  'details.title': 'تفاصيل الحملة',
  'details.back': 'العودة لدليل الحملات',
  'details.company': 'شركة الحملة',
  'details.permit': 'رقم التصريح',
  'details.category': 'الفئة',
  'details.city': 'المقر / المدينة',
  'details.price_title': 'السعر الإجمالي للباقة',
  'details.price_vat_note': 'الأسعار المعروضة تخضع لسياسة التحقق والمصدر المعلن.',
  'details.overview_tab': 'نظرة عامة',
  'details.housing_tab': 'السكن والإقامة',
  'details.transport_tab': 'التنقل والمواصلات',
  'details.meals_tab': 'الوجبات والإعاشة',
  'details.services_tab': 'الخدمات الإضافية',
  'details.trust_tab': 'التوثيق والمصادر',
  'details.official_registration_cta': 'الانتقال لرابط التسجيل الرسمي',
  'details.official_registration_unavailable': 'رابط التسجيل الرسمي غير متوفر',
  'details.registration_notice': 'ملاحظة: التسجيل الفعلي ودفع الرسوم يتم مباشرة عبر القنوات الرسمية التابعة للحملة.',
  'details.contact_title': 'قنوات التواصل المباشرة',
  'details.contact_phone': 'هاتف الحملة',
  'details.contact_email': 'البريد الإلكتروني',
  'details.no_housing_data': 'بيانات السكن لهذه الحملة غير متوفرة حالياً.',
  'details.no_transport_data': 'بيانات النقل لهذه الحملة غير متوفرة حالياً.',
  'details.no_meals_data': 'بيانات الوجبات لهذه الحملة غير متوفرة حالياً.',
  'details.no_services_data': 'بيانات الخدمات الإضافية غير متوفرة حالياً.',
  'details.license_verified': 'ترخيص موثق',
  'details.room_type': 'نوع الغرفة',
  'details.room_capacity': 'سعة الغرفة',
  'details.bathroom_type': 'دورة المياه',
  'details.air_conditioning': 'التكييف',
  'details.distance': 'المسافة',
  'details.route_type': 'نوع المسار',
  'details.carrier': 'الناقل',
  'details.vehicle_type': 'نوع المركبة',
  'details.schedule': 'الجدول والمواعيد',
  'details.meal_pattern': 'النمط',
  'details.serving_time': 'التوقيت',
  'details.days_available': 'الأيام المتاحة',
  'details.included_in_price': 'مشمول بالسعر',
  'details.not_included_in_price': 'غير مشمول',
  'details.persons': 'أشخاص',
  'details.field_level_notice': 'يتم توثيق كل معلومة وفق سجلات التحقق والمصادر المعلنة.',
  'details.external_channel_disclaimer': 'حجك منصة استكشاف ومقارنة مستقلة، ولا تقدم خدمات الحجز أو الدفع المالي.',
  'details.invalid_url': 'رابط التسجيل الخارجي غير صالح أو غير آمن.',
  'catalog.title': 'دليل حملات الحج',
  'catalog.not_found': 'الحملة غير متوفرة أو لم يتم نشرها بعد.',
  'catalog.compare_max_notice': 'الحد الأقصى للمقارنة هو 3 حملات',
  'empty_state.campaigns_desc': 'نعمل على جمع ومراجعة معلومات الحملات من المصادر المتاحة.',
  'home.auth_required_favorites': 'يرجى تسجيل الدخول للوصول إلى قائمة الحملات المفضلة',
  'common.sar': 'ر.س',
  'common.not_available': 'غير متوفر',
  'trust.verified': 'موثق رسمياً',
  'trust.submitted': 'تحت التحقق',
  'trust.unverified': 'غير موثق',
  'errors.unknown': 'حدث خطأ غير متوقع',
  'common.retry': 'إعادة المحاولة',
};

const Map<String, String> testEnTranslations = {
  'details.title': 'Campaign Details',
  'details.back': 'Back to Campaigns',
  'details.company': 'Campaign Company',
  'details.permit': 'Permit Number',
  'details.category': 'Category',
  'details.city': 'City / Location',
  'details.price_title': 'Total Package Price',
  'details.price_vat_note': 'Displayed prices are governed by the stated provenance source and verification status.',
  'details.overview_tab': 'Overview',
  'details.housing_tab': 'Accommodation',
  'details.transport_tab': 'Transportation',
  'details.meals_tab': 'Meals & Catering',
  'details.services_tab': 'Services',
  'details.trust_tab': 'Trust & Sources',
  'details.official_registration_cta': 'Proceed to Official Registration Link',
  'details.official_registration_unavailable': 'Official registration link not available',
  'details.registration_notice': 'Note: Actual booking and registration are completed directly via the official channels of the campaign.',
  'details.contact_title': 'Direct Contact Channels',
  'details.contact_phone': 'Phone',
  'details.contact_email': 'Email',
  'details.no_housing_data': 'Accommodation data for this campaign is not available yet.',
  'details.no_transport_data': 'Transportation data for this campaign is not available yet.',
  'details.no_meals_data': 'Meal details for this campaign are not available yet.',
  'details.no_services_data': 'Additional service details are not available yet.',
  'details.license_verified': 'Verified License',
  'details.room_type': 'Room Type',
  'details.room_capacity': 'Room Capacity',
  'details.bathroom_type': 'Bathroom',
  'details.air_conditioning': 'Air Conditioning',
  'details.distance': 'Distance',
  'details.route_type': 'Route Type',
  'details.carrier': 'Carrier',
  'details.vehicle_type': 'Vehicle Type',
  'details.schedule': 'Schedule & Timing',
  'details.meal_pattern': 'Pattern',
  'details.serving_time': 'Serving Time',
  'details.days_available': 'Available Days',
  'details.included_in_price': 'Included in Price',
  'details.not_included_in_price': 'Not Included',
  'details.persons': 'Persons',
  'details.field_level_notice': 'Each data point is independently verified against official records and sources.',
  'details.external_channel_disclaimer': 'Hajjk is an independent discovery and comparison platform and does not process bookings or payments.',
  'details.invalid_url': 'The external registration URL is invalid or unsafe.',
  'catalog.title': 'Hajj Campaigns Directory',
  'catalog.not_found': 'Campaign not found or not published yet.',
  'catalog.compare_max_notice': 'Maximum 3 campaigns can be compared',
  'empty_state.campaigns_desc': 'Campaign information is being collected and reviewed.',
  'home.auth_required_favorites': 'Please log in to save campaigns to favorites',
  'common.sar': 'SAR',
  'common.not_available': 'Not Available',
  'trust.verified': 'Verified',
  'trust.submitted': 'Under Verification',
  'trust.unverified': 'Unverified',
  'errors.unknown': 'An unexpected error occurred',
  'common.retry': 'Retry',
};

class MockDetailsCampaignRepository extends CampaignRepository {
  CampaignDetailsModel? stubbedDetails;
  bool shouldThrowNotFound = false;
  bool shouldThrowNetworkError = false;

  @override
  Future<CampaignDetailsModel> getCampaignDetails(int id) async {
    if (shouldThrowNotFound) {
      throw const NotFoundException(technicalMessage: 'Campaign not found');
    }
    if (shouldThrowNetworkError) {
      throw const NetworkUnavailableException(technicalMessage: 'Connection failed');
    }
    if (stubbedDetails != null) {
      return stubbedDetails!;
    }
    throw const NotFoundException(technicalMessage: 'Not found');
  }

  @override
  Future<Map<String, dynamic>> getCampaigns({
    String? search,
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
    return {'campaigns': <CampaignModel>[], 'pagination': {'total_items': 0}};
  }

  @override
  Future<Map<String, dynamic>> getFilters() async => {};
}

class MockDetailsFavoritesRepository extends FavoritesRepository {
  final Set<int> favorites = {};

  @override
  Future<List<Map<String, dynamic>>> getFavorites() async {
    return favorites.map((id) => {'campaign_id': id}).toList();
  }

  @override
  Future<bool> addFavorite(int campaignId) async {
    favorites.add(campaignId);
    return true;
  }

  @override
  Future<bool> removeFavorite(int campaignId) async {
    favorites.remove(campaignId);
    return true;
  }
}

class MockDetailsHomeRepository extends HomeRepository {
  @override
  Future<Map<String, dynamic>> getMetaConfig() async {
    return {
      'current_season': 2027,
      'current_season_hijri': '1448هـ',
      'season_badge': 'موسم حج 1448هـ - 2027م',
    };
  }

  @override
  Future<List<CampaignModel>> getFeaturedCampaigns({int limit = 3}) async => [];

  @override
  Future<List<Map<String, dynamic>>> getServices() async => [];
}

CampaignDetailsModel createFullTestDetails({
  int id = 1,
  String nameAr = 'حملة التقوى المباركة لحجاج الداخل',
  String nameEn = 'Al-Taqwa Blessed Domestic Pilgrims Campaign',
  double? price = 15800.0,
  String? priceStatus = 'verified',
  String? permitNumber = 'HAJJ-2027-9941',
  bool isPermitVerified = true,
  String? externalUrl = 'https://example.com/register',
  bool isUrlAvailable = true,
  bool hasHousing = true,
  bool hasTransport = true,
  bool hasMeals = true,
  bool hasServices = true,
}) {
  return CampaignDetailsModel(
    id: id,
    name: nameAr,
    nameAr: nameAr,
    nameEn: nameEn,
    slug: 'al-taqwa-2027',
    seasonYear: 2027,
    featuredImageUrl: 'https://images.unsplash.com/photo-1591604129939-f1efa4d9f7fa',
    company: const CampaignDetailCompany(
      id: 101,
      name: 'شركة التقوى لخدمات الحج المحدودة',
      nameAr: 'شركة التقوى لخدمات الحج المحدودة',
      nameEn: 'Al-Taqwa Hajj Services Co. Ltd.',
      isLicenseVerified: true,
      licenseNumber: 'LIC-7744',
      website: 'https://example.com',
      city: 'مكة المكرمة',
    ),
    category: const CampaignDetailCategory(
      id: 2,
      name: 'ضيافة مميزة',
      code: 'premium',
    ),
    permit: CampaignDetailPermit(
      number: permitNumber,
      isVerified: isPermitVerified,
    ),
    pricing: CampaignDetailPricing(
      amount: price,
      currency: 'SAR',
      status: priceStatus,
      isVerified: priceStatus == 'verified',
      formatted: price?.toStringAsFixed(0),
    ),
    location: const CampaignDetailLocation(
      city: 'مكة المكرمة',
      region: 'منطقة مكة المكرمة',
    ),
    description: 'باقة متميزة توفر السكن الراقي والخدمات اللوجستية المتكاملة وفق أعلى معايير الجودة والراحة.',
    verification: const CampaignDetailVerification(
      summaryStatus: 'verified',
      fieldMap: {
        'price': {'status': 'verified', 'source_organization': 'وزارة الحج والعمرة'},
        'permit_number': {'status': 'verified', 'source_organization': 'المسار الإلكتروني'},
      },
    ),
    externalRegistration: CampaignDetailExternalRegistration(
      isAvailable: isUrlAvailable,
      url: externalUrl,
      status: 'verified',
    ),
    officialContact: const CampaignDetailContact(
      phone: '0501234567',
      email: 'info@altaqwa-hajj.com',
    ),
    housing: hasHousing
        ? [
            const CampaignHousingItem(
              id: 1,
              locationCode: 'makkah',
              locationName: 'مكة المكرمة',
              accommodationName: 'فندق أبراج التقوى',
              type: 'فندق 5 نجوم',
              roomType: 'غرفة ثنائية',
              roomCapacity: 2,
              bathroomType: 'خاصة داخل الغرفة',
              airConditioning: 'مركزي',
              distance: '250 متر من ساحات الحرم',
            ),
          ]
        : [],
    transportation: hasTransport
        ? [
            const CampaignTransportationItem(
              id: 1,
              modeCode: 'train',
              modeName: 'قطار الحرمين والمشاعر',
              routeType: 'بين المشاعر المقدسة',
              origin: 'مكة المكرمة',
              destination: 'منى - عرفات - مزدلفة',
              provider: 'الخطوط الحديدية السعودية',
              vehicleType: 'قطار كهربائي سريع',
              schedule: 'جداول تفويج منظمة على مدار الساعة',
              includedInPrice: true,
            ),
          ]
        : [],
    meals: hasMeals
        ? [
            const CampaignMealItem(
              id: 1,
              typeName: 'وجبات رئيسية بوفيه',
              category: 'بوفيه مفتوح ساخن',
              name: 'إفطار وغداء وعشاء طازج',
              servingTime: 'صباحاً وظهراً ومساءً',
              daysAvailable: 'طيلة أيام المناسك',
              dietaryNotes: 'خيارات صحية ومتنوعة ومشروبات مستمرة',
              includedInPrice: true,
            ),
          ]
        : [],
    services: hasServices
        ? [
            const CampaignServiceItem(
              id: 1,
              code: 'religious_guide',
              name: 'إرشاد ديني ومحاضرات توعوية',
              category: 'إرشاد',
              isIncluded: true,
              details: 'نخبة من المشايخ والدعاة للإجابة على الفتاوى وشرح مناسك الحج.',
            ),
          ]
        : [],
    lastUpdated: '2026-11-01',
  );
}

Widget buildTestApp({
  required Widget child,
  required PreferencesService prefsService,
  required MockDetailsCampaignRepository campaignRepo,
  required MockDetailsFavoritesRepository favoritesRepo,
  required MockDetailsHomeRepository homeRepo,
  bool isAuthenticated = false,
  Locale locale = const Locale('ar'),
  ThemeMode themeMode = ThemeMode.light,
}) {
  final authRepo = AuthRepository();
  final authProvider = AuthProvider(authRepo);
  final homeProvider = HomeProvider(homeRepo);
  final catalogProvider = CampaignCatalogProvider(campaignRepo);

  return MultiProvider(
    providers: [
      Provider<PreferencesService>.value(value: prefsService),
      Provider<CampaignRepository>.value(value: campaignRepo),
      Provider<FavoritesRepository>.value(value: favoritesRepo),
      Provider<HomeRepository>.value(value: homeRepo),
      ChangeNotifierProvider<ThemeProvider>.value(
        value: ThemeProvider(prefsService)..setThemeMode(themeMode),
      ),
      ChangeNotifierProvider<LocaleProvider>.value(
        value: LocaleProvider(prefsService)..setLocale(locale),
      ),
      ChangeNotifierProvider<AuthProvider>.value(value: authProvider),
      ChangeNotifierProvider<HomeProvider>.value(value: homeProvider),
      ChangeNotifierProvider<CampaignCatalogProvider>.value(value: catalogProvider),
    ],
    child: MaterialApp(
      locale: locale,
      supportedLocales: AppLocalization.supportedLocales,
      localizationsDelegates: const [
        AppLocalization.delegate,
        GlobalMaterialLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
      ],
      theme: AppTheme.lightTheme(locale.languageCode),
      darkTheme: AppTheme.darkTheme(locale.languageCode),
      themeMode: themeMode,
      onGenerateRoute: AppRoutes.onGenerateRoute,
      home: child,
    ),
  );
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();
  late PreferencesService prefsService;

  setUp(() async {
    SharedPreferences.setMockInitialValues({
      'hajjk_translations_ar': jsonEncode(testArTranslations),
      'hajjk_translations_en': jsonEncode(testEnTranslations),
    });
    prefsService = await PreferencesService.init();
    AppLocalization.setTranslationsForLocale('ar', testArTranslations);
    AppLocalization.setTranslationsForLocale('en', testEnTranslations);
  });

  group('Campaign Details Screen — Canonical Profile Tests', () {
    testWidgets('1. Valid published campaign renders complete information hub', (tester) async {
      tester.view.physicalSize = const Size(800, 2000);
      tester.view.devicePixelRatio = 1.0;
      addTearDown(() => tester.view.resetPhysicalSize());

      final repo = MockDetailsCampaignRepository()
        ..stubbedDetails = createFullTestDetails();
      final favRepo = MockDetailsFavoritesRepository();
      final homeRepo = MockDetailsHomeRepository();

      await tester.pumpWidget(
        buildTestApp(
          child: const CampaignDetailsScreen(campaignId: 1),
          prefsService: prefsService,
          campaignRepo: repo,
          favoritesRepo: favRepo,
          homeRepo: homeRepo,
        ),
      );
      await tester.pumpAndSettle();

      // Header & Identity
      expect(find.text('حملة التقوى المباركة لحجاج الداخل'), findsOneWidget);
      expect(find.text('شركة التقوى لخدمات الحج المحدودة'), findsOneWidget);
      expect(find.text('ضيافة مميزة'), findsOneWidget);
      expect(find.text('2027م'), findsOneWidget);
      expect(find.text('مكة المكرمة'), findsWidgets);

      // Price & Permit
      expect(find.text('15800'), findsOneWidget);
      expect(find.text('HAJJ-2027-9941'), findsOneWidget);
      expect(find.text('موثق رسمياً'), findsWidgets);

      // Logistics specs
      expect(find.text('فندق أبراج التقوى'), findsOneWidget);
      expect(find.text('مكة المكرمة ➔ منى - عرفات - مزدلفة'), findsOneWidget);
      expect(find.text('إفطار وغداء وعشاء طازج'), findsOneWidget);
      expect(find.text('إرشاد ديني ومحاضرات توعوية'), findsOneWidget);

      // External registration button
      expect(find.text('الانتقال لرابط التسجيل الرسمي'), findsOneWidget);
    });

    testWidgets('2. Invalid ID or unpublished campaign displays 404 empty state', (tester) async {
      final repo = MockDetailsCampaignRepository()..shouldThrowNotFound = true;
      final favRepo = MockDetailsFavoritesRepository();
      final homeRepo = MockDetailsHomeRepository();

      await tester.pumpWidget(
        buildTestApp(
          child: const CampaignDetailsScreen(campaignId: 999),
          prefsService: prefsService,
          campaignRepo: repo,
          favoritesRepo: favRepo,
          homeRepo: homeRepo,
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('الحملة غير متوفرة أو لم يتم نشرها بعد.'), findsOneWidget);
      expect(find.text('العودة لدليل الحملات'), findsOneWidget);
    });

    testWidgets('3. Null price displays common.not_available without converting to 0', (tester) async {
      tester.view.physicalSize = const Size(800, 1400);
      tester.view.devicePixelRatio = 1.0;
      addTearDown(() => tester.view.resetPhysicalSize());

      final repo = MockDetailsCampaignRepository()
        ..stubbedDetails = createFullTestDetails(price: null, priceStatus: null);
      final favRepo = MockDetailsFavoritesRepository();
      final homeRepo = MockDetailsHomeRepository();

      await tester.pumpWidget(
        buildTestApp(
          child: const CampaignDetailsScreen(campaignId: 1),
          prefsService: prefsService,
          campaignRepo: repo,
          favoritesRepo: favRepo,
          homeRepo: homeRepo,
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('غير متوفر'), findsWidgets);
      expect(find.text('0'), findsNothing);
    });

    testWidgets('4. Unauthenticated favorites tap displays localized SnackBar', (tester) async {
      tester.view.physicalSize = const Size(800, 1400);
      tester.view.devicePixelRatio = 1.0;
      addTearDown(() => tester.view.resetPhysicalSize());

      final repo = MockDetailsCampaignRepository()..stubbedDetails = createFullTestDetails();
      final favRepo = MockDetailsFavoritesRepository();
      final homeRepo = MockDetailsHomeRepository();

      await tester.pumpWidget(
        buildTestApp(
          child: const CampaignDetailsScreen(campaignId: 1),
          prefsService: prefsService,
          campaignRepo: repo,
          favoritesRepo: favRepo,
          homeRepo: homeRepo,
          isAuthenticated: false,
        ),
      );
      await tester.pumpAndSettle();

      // Tap favorite button in AppBar
      await tester.tap(find.byIcon(Icons.favorite_border_rounded).first);
      await tester.pumpAndSettle();

      expect(find.text('يرجى تسجيل الدخول للوصول إلى قائمة الحملات المفضلة'), findsOneWidget);
    });

    testWidgets('5. Unavailable external registration displays graceful fallback', (tester) async {
      tester.view.physicalSize = const Size(800, 1400);
      tester.view.devicePixelRatio = 1.0;
      addTearDown(() => tester.view.resetPhysicalSize());

      final repo = MockDetailsCampaignRepository()
        ..stubbedDetails = createFullTestDetails(externalUrl: null, isUrlAvailable: false);
      final favRepo = MockDetailsFavoritesRepository();
      final homeRepo = MockDetailsHomeRepository();

      await tester.pumpWidget(
        buildTestApp(
          child: const CampaignDetailsScreen(campaignId: 1),
          prefsService: prefsService,
          campaignRepo: repo,
          favoritesRepo: favRepo,
          homeRepo: homeRepo,
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('رابط التسجيل الرسمي غير متوفر'), findsOneWidget);
    });

    testWidgets('6. Empty housing/transport/meals displays truthful empty messages', (tester) async {
      tester.view.physicalSize = const Size(800, 1800);
      tester.view.devicePixelRatio = 1.0;
      addTearDown(() => tester.view.resetPhysicalSize());

      final repo = MockDetailsCampaignRepository()
        ..stubbedDetails = createFullTestDetails(
          hasHousing: false,
          hasTransport: false,
          hasMeals: false,
          hasServices: false,
        );
      final favRepo = MockDetailsFavoritesRepository();
      final homeRepo = MockDetailsHomeRepository();

      await tester.pumpWidget(
        buildTestApp(
          child: const CampaignDetailsScreen(campaignId: 1),
          prefsService: prefsService,
          campaignRepo: repo,
          favoritesRepo: favRepo,
          homeRepo: homeRepo,
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('بيانات السكن لهذه الحملة غير متوفرة حالياً.'), findsOneWidget);
      expect(find.text('بيانات النقل لهذه الحملة غير متوفرة حالياً.'), findsOneWidget);
      expect(find.text('بيانات الوجبات لهذه الحملة غير متوفرة حالياً.'), findsOneWidget);
      expect(find.text('بيانات الخدمات الإضافية غير متوفرة حالياً.'), findsOneWidget);
    });
  });

  group('Campaign Details Screen — Responsive Multi-Device Test Matrix (320dp to 1024dp)', () {
    final testSizes = [
      const Size(320, 568),  // Compact Phone
      const Size(360, 640),  // Standard Small Phone
      const Size(375, 667),  // Standard iPhone
      const Size(393, 852),  // Modern Phone
      const Size(411, 823),  // Large Phone (Galaxy Note 9 QA device)
      const Size(480, 854),  // Extra Large Phone
      const Size(600, 960),  // Small Tablet
      const Size(768, 1024), // iPad Mini
      const Size(820, 1180), // iPad Air
      const Size(1024, 768), // Tablet Landscape
    ];

    for (final size in testSizes) {
      testWidgets('RTL Arabic viewport: ${size.width.toInt()}x${size.height.toInt()}dp renders without overflow', (tester) async {
        tester.view.physicalSize = size;
        tester.view.devicePixelRatio = 1.0;
        addTearDown(() => tester.view.resetPhysicalSize());

        final repo = MockDetailsCampaignRepository()..stubbedDetails = createFullTestDetails();

        await tester.pumpWidget(
          buildTestApp(
            child: const CampaignDetailsScreen(campaignId: 1),
            prefsService: prefsService,
            campaignRepo: repo,
            favoritesRepo: MockDetailsFavoritesRepository(),
            homeRepo: MockDetailsHomeRepository(),
            locale: const Locale('ar'),
            themeMode: ThemeMode.light,
          ),
        );
        await tester.pumpAndSettle();

        expect(tester.takeException(), isNull);
        expect(find.text('تفاصيل الحملة'), findsOneWidget);
        expect(find.text('تفاصيل الحملة'), findsOneWidget);
      });

      testWidgets('LTR English Dark viewport: ${size.width.toInt()}x${size.height.toInt()}dp renders without overflow', (tester) async {
        tester.view.physicalSize = size;
        tester.view.devicePixelRatio = 1.0;
        addTearDown(() => tester.view.resetPhysicalSize());

        final repo = MockDetailsCampaignRepository()..stubbedDetails = createFullTestDetails();

        await tester.pumpWidget(
          buildTestApp(
            child: const CampaignDetailsScreen(campaignId: 1),
            prefsService: prefsService,
            campaignRepo: repo,
            favoritesRepo: MockDetailsFavoritesRepository(),
            homeRepo: MockDetailsHomeRepository(),
            locale: const Locale('en'),
            themeMode: ThemeMode.dark,
          ),
        );
        await tester.pumpAndSettle();

        expect(tester.takeException(), isNull);
        expect(find.text('Campaign Details'), findsOneWidget);
      });
    }
  });
}
