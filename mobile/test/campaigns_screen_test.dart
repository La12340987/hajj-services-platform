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
import 'package:hajjk_mobile/core/storage/preferences_service.dart';
import 'package:hajjk_mobile/features/auth/data/auth_repository.dart';
import 'package:hajjk_mobile/features/auth/presentation/controllers/auth_provider.dart';
import 'package:hajjk_mobile/features/campaigns/data/campaign_repository.dart';
import 'package:hajjk_mobile/features/campaigns/data/models/campaign_model.dart';
import 'package:hajjk_mobile/features/campaigns/data/models/company_model.dart';
import 'package:hajjk_mobile/features/campaigns/presentation/controllers/campaign_catalog_provider.dart';
import 'package:hajjk_mobile/features/campaigns/presentation/screens/campaigns_screen.dart';
import 'package:hajjk_mobile/features/favorites/data/favorites_repository.dart';
import 'package:hajjk_mobile/features/home/data/home_repository.dart';
import 'package:hajjk_mobile/features/home/presentation/controllers/home_provider.dart';

const Map<String, String> testArTranslations = {
  'catalog.title': 'دليل حملات الحج',
  'catalog.search_placeholder': 'ابحث باسم الحملة أو الشركة...',
  'catalog.filters_title': 'تصفية النتائج',
  'catalog.clear_filters': 'إعادة تعيين',
  'catalog.apply_filters': 'تطبيق الفلترة',
  'catalog.sort_label': 'الترتيب حسب',
  'catalog.sort_updated': 'آخر تحديث',
  'catalog.sort_newest': 'الأحدث إضافة',
  'catalog.sort_price_asc': 'السعر: من الأقل للأعلى',
  'catalog.sort_price_desc': 'السعر: من الأعلى للأقل',
  'catalog.sort_name': 'اسم الحملة (أ - ي)',
  'catalog.filter_category': 'فئة الحملة',
  'catalog.filter_departure_city': 'مدينة المغادرة',
  'catalog.filter_housing_location': 'موقع السكن',
  'catalog.filter_transport_mode': 'وسيلة النقل',
  'catalog.filter_meal_type': 'نوع الوجبة',
  'catalog.filter_price_range': 'نطاق السعر',
  'catalog.filter_min_price': 'الحد الأدنى',
  'catalog.filter_max_price': 'الحد الأعلى',
  'catalog.results_count': ':count حملة منشورة',
  'catalog.add_to_compare': 'مقارنة',
  'catalog.compare_now': 'قارن الآن',
  'catalog.compare_tray_title': 'الحملات المحددة للمقارنة',
  'catalog.compare_min_notice': 'حدد حملتين على الأقل للمقارنة',
  'catalog.compare_max_notice': 'الحد الأقصى للمقارنة هو 3 حملات',
  'catalog.active_filters': 'الفلاتر المطبقة',
  'empty_state.campaigns_title': 'لم يتم نشر حملات موثقة لهذا الموسم حتى الآن.',
  'empty_state.campaigns_desc': 'نعمل على جمع ومراجعة معلومات الحملات من المصادر المتاحة.',
  'empty_state.no_results': 'لا توجد نتائج مطابقة لخيارات التصفية الحالية.',
  'empty_state.no_results_desc': 'جرب تغيير كلمات البحث أو تخفيف قيود التصفية.',
  'home.auth_required_favorites': 'يرجى تسجيل الدخول للوصول إلى قائمة الحملات المفضلة',
  'bottom_nav.home': 'الرئيسية',
  'bottom_nav.campaigns': 'الحملات',
  'bottom_nav.compare': 'المقارنة',
  'bottom_nav.favorites': 'المفضلة',
  'bottom_nav.account': 'الحساب',
  'common.sar': 'ر.س',
  'common.not_available': 'غير متوفر',
  'trust.verified': 'موثق رسمياً',
  'trust.submitted': 'تحت التحقق',
  'trust.unverified': 'غير موثق',
  'errors.unknown': 'حدث خطأ غير متوقع',
  'common.retry': 'إعادة المحاولة',
};

const Map<String, String> testEnTranslations = {
  'catalog.title': 'Hajj Campaigns Directory',
  'catalog.search_placeholder': 'Search by campaign or company name...',
  'catalog.filters_title': 'Filter Results',
  'catalog.clear_filters': 'Reset Filters',
  'catalog.apply_filters': 'Apply Filters',
  'catalog.sort_label': 'Sort by',
  'catalog.sort_updated': 'Recently Updated',
  'catalog.sort_newest': 'Newest Added',
  'catalog.sort_price_asc': 'Price: Low to High',
  'catalog.sort_price_desc': 'Price: High to Low',
  'catalog.sort_name': 'Campaign Name (A - Z)',
  'catalog.filter_category': 'Campaign Category',
  'catalog.filter_departure_city': 'Departure City',
  'catalog.filter_housing_location': 'Housing Location',
  'catalog.filter_transport_mode': 'Transport Mode',
  'catalog.filter_meal_type': 'Meal Type',
  'catalog.filter_price_range': 'Price Range',
  'catalog.filter_min_price': 'Min Price',
  'catalog.filter_max_price': 'Max Price',
  'catalog.results_count': ':count campaigns published',
  'catalog.add_to_compare': 'Compare',
  'catalog.compare_now': 'Compare Now',
  'catalog.compare_tray_title': 'Selected Campaigns for Comparison',
  'catalog.compare_min_notice': 'Select at least 2 campaigns to compare',
  'catalog.compare_max_notice': 'Maximum 3 campaigns can be compared',
  'catalog.active_filters': 'Applied Filters',
  'empty_state.campaigns_title': 'No verified campaigns published for this season yet.',
  'empty_state.campaigns_desc': 'Campaign information is being collected and reviewed.',
  'empty_state.no_results': 'No campaigns matched your selected filters.',
  'empty_state.no_results_desc': 'Try adjusting your search query or relaxing your filter parameters.',
  'home.auth_required_favorites': 'Please log in to save campaigns to favorites',
  'bottom_nav.home': 'Home',
  'bottom_nav.campaigns': 'Campaigns',
  'bottom_nav.compare': 'Compare',
  'bottom_nav.favorites': 'Favorites',
  'bottom_nav.account': 'Account',
  'common.sar': 'SAR',
  'common.not_available': 'Not Available',
  'trust.verified': 'Verified',
  'trust.submitted': 'Under Verification',
  'trust.unverified': 'Unverified',
  'errors.unknown': 'An unexpected error occurred',
  'common.retry': 'Retry',
};

class MockTestCampaignRepository extends CampaignRepository {
  List<CampaignModel> stubbedCampaigns = [];
  Map<String, dynamic> stubbedPagination = {
    'total_items': 0,
    'total_pages': 1,
    'has_next': false,
    'has_prev': false,
  };
  Map<String, dynamic> lastQueryPassed = {};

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
    lastQueryPassed = {
      'search': search,
      'seasonYear': seasonYear,
      'categoryId': categoryId,
      'city': city,
      'region': region,
      'departureCity': departureCity,
      'minPrice': minPrice,
      'maxPrice': maxPrice,
      'transportModeId': transportModeId,
      'housingLocationId': housingLocationId,
      'mealTypeId': mealTypeId,
      'page': page,
      'perPage': perPage,
      'sort': sort,
    };

    return {
      'campaigns': stubbedCampaigns,
      'pagination': stubbedPagination,
    };
  }

  @override
  Future<Map<String, dynamic>> getFilters() async {
    return {
      'categories': [
        {'id': 1, 'name_ar': 'ضيافة عامة', 'name_en': 'General Hospitality'},
        {'id': 2, 'name_ar': 'ضيافة مميزة', 'name_en': 'Premium Hospitality'},
      ],
      'departure_cities': ['الرياض', 'جدة', 'الدمام'],
      'housing_locations': [
        {'id': 1, 'name_ar': 'مكة المكرمة', 'name_en': 'Makkah'},
        {'id': 2, 'name_ar': 'منى', 'name_en': 'Mina'},
      ],
      'transport_modes': [
        {'id': 1, 'name_ar': 'حافلة', 'name_en': 'Bus'},
        {'id': 2, 'name_ar': 'قطار', 'name_en': 'Train'},
      ],
      'meal_types': [
        {'id': 1, 'name_ar': 'بوفيه مفتوح', 'name_en': 'Open Buffet'},
      ],
    };
  }
}

class MockTestFavoritesRepository extends FavoritesRepository {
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

class MockTestHomeRepository extends HomeRepository {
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

CampaignModel createTestCampaign({
  required int id,
  required String nameAr,
  required String nameEn,
  required String companyAr,
  required String companyEn,
  double? price,
  String? city = 'مكة المكرمة',
  String priceStatus = 'verified',
}) {
  return CampaignModel(
    id: id,
    companyId: 10 + id,
    campaignNameAr: nameAr,
    campaignNameEn: nameEn,
    slug: 'camp-$id',
    price: price,
    priceCurrency: 'SAR',
    priceStatus: priceStatus,
    priceFormatted: price?.toStringAsFixed(0),
    city: city,
    seasonYear: 2027,
    visibilityStatus: 'published',
    verificationSummary: 'verified',
    company: CompanyModel(
      id: 10 + id,
      nameAr: companyAr,
      nameEn: companyEn,
      licenseStatus: 'verified',
    ),
  );
}

Widget buildTestApp({
  required Widget child,
  required PreferencesService prefsService,
  required MockTestCampaignRepository campaignRepo,
  required MockTestFavoritesRepository favoritesRepo,
  required MockTestHomeRepository homeRepo,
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

  group('Campaigns Directory Screen — Architecture & State Verification', () {
    testWidgets('1. Empty catalog displays canonical season empty state', (tester) async {
      final campaignRepo = MockTestCampaignRepository()..stubbedCampaigns = [];
      final favRepo = MockTestFavoritesRepository();
      final homeRepo = MockTestHomeRepository();

      await tester.pumpWidget(
        buildTestApp(
          child: const CampaignsScreen(),
          prefsService: prefsService,
          campaignRepo: campaignRepo,
          favoritesRepo: favRepo,
          homeRepo: homeRepo,
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('دليل حملات الحج'), findsOneWidget);
      expect(find.text('لم يتم نشر حملات موثقة لهذا الموسم حتى الآن.'), findsOneWidget);
    });

    testWidgets('2. Populated catalog displays campaign cards with real fields and count', (tester) async {
      final campaignRepo = MockTestCampaignRepository()
        ..stubbedCampaigns = [
          createTestCampaign(
            id: 1,
            nameAr: 'حملة التقوى المباركة',
            nameEn: 'Al-Taqwa Campaign',
            companyAr: 'شركة التقوى للحج',
            companyEn: 'Al-Taqwa Co.',
            price: 15500.0,
          ),
          createTestCampaign(
            id: 2,
            nameAr: 'حملة الإيمان الميسرة',
            nameEn: 'Al-Iman Campaign',
            companyAr: 'شركة الإيمان',
            companyEn: 'Al-Iman Co.',
            price: 12000.0,
          ),
        ]
        ..stubbedPagination = {
          'total_items': 2,
          'total_pages': 1,
          'has_next': false,
        };

      final favRepo = MockTestFavoritesRepository();
      final homeRepo = MockTestHomeRepository();

      await tester.pumpWidget(
        buildTestApp(
          child: const CampaignsScreen(),
          prefsService: prefsService,
          campaignRepo: campaignRepo,
          favoritesRepo: favRepo,
          homeRepo: homeRepo,
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('حملة التقوى المباركة'), findsOneWidget);
      expect(find.text('شركة التقوى للحج'), findsOneWidget);
      expect(find.text('15500'), findsOneWidget);
      expect(find.text('حملة الإيمان الميسرة'), findsOneWidget);
      expect(find.text('2 حملة منشورة'), findsOneWidget);
    });

    testWidgets('3. Server-side debounced search triggers backend query', (tester) async {
      final campaignRepo = MockTestCampaignRepository()..stubbedCampaigns = [];
      final favRepo = MockTestFavoritesRepository();
      final homeRepo = MockTestHomeRepository();

      await tester.pumpWidget(
        buildTestApp(
          child: const CampaignsScreen(),
          prefsService: prefsService,
          campaignRepo: campaignRepo,
          favoritesRepo: favRepo,
          homeRepo: homeRepo,
        ),
      );
      await tester.pumpAndSettle();

      // Enter search term
      await tester.enterText(find.byType(TextField).first, 'التقوى');
      // Before debounce completes
      await tester.pump(const Duration(milliseconds: 100));
      // After debounce (400ms)
      await tester.pump(const Duration(milliseconds: 400));
      await tester.pumpAndSettle();

      expect(campaignRepo.lastQueryPassed['search'], 'التقوى');
    });

    testWidgets('4. Compare selection rules (2-3 items triggers CTA, 4th rejected)', (tester) async {
      tester.view.physicalSize = const Size(800, 1600);
      tester.view.devicePixelRatio = 1.0;
      addTearDown(() => tester.view.resetPhysicalSize());

      final campaignRepo = MockTestCampaignRepository()
        ..stubbedCampaigns = [
          createTestCampaign(id: 1, nameAr: 'حملة 1', nameEn: 'Camp 1', companyAr: 'شر 1', companyEn: 'Co 1'),
          createTestCampaign(id: 2, nameAr: 'حملة 2', nameEn: 'Camp 2', companyAr: 'شر 2', companyEn: 'Co 2'),
          createTestCampaign(id: 3, nameAr: 'حملة 3', nameEn: 'Camp 3', companyAr: 'شر 3', companyEn: 'Co 3'),
          createTestCampaign(id: 4, nameAr: 'حملة 4', nameEn: 'Camp 4', companyAr: 'شر 4', companyEn: 'Co 4'),
        ]
        ..stubbedPagination = {'total_items': 4, 'total_pages': 1, 'has_next': false};

      final favRepo = MockTestFavoritesRepository();
      final homeRepo = MockTestHomeRepository();

      await tester.pumpWidget(
        buildTestApp(
          child: const CampaignsScreen(),
          prefsService: prefsService,
          campaignRepo: campaignRepo,
          favoritesRepo: favRepo,
          homeRepo: homeRepo,
        ),
      );
      await tester.pumpAndSettle();

      // 1. Select first campaign
      await tester.tap(find.text('مقارنة').first);
      await tester.pumpAndSettle();
      // Only 1 selected -> compare bar not visible yet
      expect(find.text('قارن الآن'), findsNothing);

      // 2. Select second campaign
      await tester.tap(find.text('مقارنة').at(1));
      await tester.pumpAndSettle();
      // 2 selected -> compare bar visible!
      expect(find.text('قارن الآن'), findsOneWidget);

      // 3. Select third campaign
      await tester.tap(find.text('مقارنة').at(2));
      await tester.pumpAndSettle();
      expect(find.text('قارن الآن'), findsOneWidget);

      // 4. Try selecting 4th campaign -> must be rejected with SnackBar
      await tester.tap(find.text('مقارنة').at(3));
      await tester.pumpAndSettle();
      expect(find.text('الحد الأقصى للمقارنة هو 3 حملات'), findsOneWidget);
    });

    testWidgets('5. Unauthenticated favorites tap shows SnackBar requirement', (tester) async {
      final campaignRepo = MockTestCampaignRepository()
        ..stubbedCampaigns = [
          createTestCampaign(id: 1, nameAr: 'حملة 1', nameEn: 'Camp 1', companyAr: 'شر 1', companyEn: 'Co 1'),
        ]
        ..stubbedPagination = {'total_items': 1, 'total_pages': 1, 'has_next': false};

      final favRepo = MockTestFavoritesRepository();
      final homeRepo = MockTestHomeRepository();

      await tester.pumpWidget(
        buildTestApp(
          child: const CampaignsScreen(),
          prefsService: prefsService,
          campaignRepo: campaignRepo,
          favoritesRepo: favRepo,
          homeRepo: homeRepo,
          isAuthenticated: false,
        ),
      );
      await tester.pumpAndSettle();

      // Tap favorite icon
      await tester.tap(find.byIcon(Icons.favorite_border_rounded).first);
      await tester.pumpAndSettle();

      expect(find.text('يرجى تسجيل الدخول للوصول إلى قائمة الحملات المفضلة'), findsOneWidget);
    });

    testWidgets('6. No matching results displays search_off empty state with reset button', (tester) async {
      final campaignRepo = MockTestCampaignRepository()..stubbedCampaigns = [];
      final favRepo = MockTestFavoritesRepository();
      final homeRepo = MockTestHomeRepository();

      await tester.pumpWidget(
        buildTestApp(
          child: const CampaignsScreen(),
          prefsService: prefsService,
          campaignRepo: campaignRepo,
          favoritesRepo: favRepo,
          homeRepo: homeRepo,
        ),
      );
      await tester.pumpAndSettle();

      // Enter search that returns empty
      await tester.enterText(find.byType(TextField).first, 'بحث غير موجود');
      await tester.pump(const Duration(milliseconds: 450));
      await tester.pumpAndSettle();

      expect(find.text('لا توجد نتائج مطابقة لخيارات التصفية الحالية.'), findsOneWidget);
      expect(find.text('إعادة تعيين'), findsWidgets);
    });
  });

  group('Campaigns Directory — Responsive Multi-Device Test Matrix (320dp to 1024dp)', () {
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

        final campaignRepo = MockTestCampaignRepository()
          ..stubbedCampaigns = [
            createTestCampaign(
              id: 1,
              nameAr: 'حملة الفرقان لخدمات حجاج الداخل المتميزة',
              nameEn: 'Al-Furqan Premium Domestic Hajj Campaign',
              companyAr: 'شركة الفرقان المحدودة لحجاج الداخل',
              companyEn: 'Al-Furqan Domestic Pilgrims Co. Ltd.',
              price: 18500.0,
            ),
            createTestCampaign(
              id: 2,
              nameAr: 'حملة الضيافة الميسرة الاقتصادية',
              nameEn: 'Affordable Hospitality Economy Campaign',
              companyAr: 'شركة ضيوف الرحمن لخدمات الحج',
              companyEn: 'Guests of Rahman Hajj Services',
              price: null, // Test not available price
            ),
          ]
          ..stubbedPagination = {'total_items': 2, 'total_pages': 1, 'has_next': false};

        await tester.pumpWidget(
          buildTestApp(
            child: const CampaignsScreen(),
            prefsService: prefsService,
            campaignRepo: campaignRepo,
            favoritesRepo: MockTestFavoritesRepository(),
            homeRepo: MockTestHomeRepository(),
            locale: const Locale('ar'),
            themeMode: ThemeMode.light,
          ),
        );
        await tester.pumpAndSettle();

        expect(tester.takeException(), isNull);
        expect(find.text('دليل حملات الحج'), findsOneWidget);
      });

      testWidgets('LTR English Dark viewport: ${size.width.toInt()}x${size.height.toInt()}dp renders without overflow', (tester) async {
        tester.view.physicalSize = size;
        tester.view.devicePixelRatio = 1.0;
        addTearDown(() => tester.view.resetPhysicalSize());

        final campaignRepo = MockTestCampaignRepository()
          ..stubbedCampaigns = [
            createTestCampaign(
              id: 1,
              nameAr: 'حملة الفرقان لخدمات حجاج الداخل المتميزة',
              nameEn: 'Al-Furqan Premium Domestic Hajj Campaign',
              companyAr: 'شركة الفرقان المحدودة لحجاج الداخل',
              companyEn: 'Al-Furqan Domestic Pilgrims Co. Ltd.',
              price: 18500.0,
            ),
          ]
          ..stubbedPagination = {'total_items': 1, 'total_pages': 1, 'has_next': false};

        await tester.pumpWidget(
          buildTestApp(
            child: const CampaignsScreen(),
            prefsService: prefsService,
            campaignRepo: campaignRepo,
            favoritesRepo: MockTestFavoritesRepository(),
            homeRepo: MockTestHomeRepository(),
            locale: const Locale('en'),
            themeMode: ThemeMode.dark,
          ),
        );
        await tester.pumpAndSettle();

        expect(tester.takeException(), isNull);
        expect(find.text('Hajj Campaigns Directory'), findsOneWidget);
      });
    }
  });
}
