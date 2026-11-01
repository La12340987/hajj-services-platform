import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'package:hajjk_mobile/app/localization/app_localization.dart';
import 'package:hajjk_mobile/app/routes/app_routes.dart';
import 'package:hajjk_mobile/app/theme/app_theme.dart';
import 'package:hajjk_mobile/features/accommodation/data/accommodation_repository.dart';
import 'package:hajjk_mobile/features/accommodation/data/models/campaign_housing_model.dart';
import 'package:hajjk_mobile/features/accommodation/data/models/housing_location_model.dart';
import 'package:hajjk_mobile/features/accommodation/presentation/controllers/accommodation_provider.dart';
import 'package:hajjk_mobile/features/accommodation/presentation/screens/accommodation_screen.dart';
import 'package:hajjk_mobile/features/accommodation/presentation/widgets/accommodation_card.dart';
import 'package:hajjk_mobile/features/auth/data/auth_repository.dart';
import 'package:hajjk_mobile/features/auth/presentation/controllers/auth_provider.dart';
import 'package:hajjk_mobile/features/home/data/home_repository.dart';
import 'package:hajjk_mobile/features/home/presentation/controllers/home_provider.dart';

const Map<String, String> testArTranslations = {
  'accommodation.title': 'استكشاف السكن والإقامة',
  'accommodation.subtitle': 'دليل السكن ومخيمات المشاعر للحملات المنشورة والموثقة',
  'accommodation.search_placeholder': 'ابحث عن فندق، مخيم، حملة، أو موقع...',
  'accommodation.all_locations': 'جميع المواقع',
  'accommodation.results_count': 'تم العثور على :count خيار سكن',
  'accommodation.results_count_singular': 'خيار سكن واحد متاح',
  'accommodation.card_location': 'الموقع',
  'accommodation.card_type': 'نوع السكن',
  'accommodation.card_room_type': 'نوع الغرفة',
  'accommodation.card_capacity': 'السعة',
  'accommodation.card_capacity_val': ':count أشخاص',
  'accommodation.card_distance': 'المسافة عن المشاعر',
  'accommodation.card_ac': 'التكييف',
  'accommodation.card_accessibility': 'إمكانية الوصول',
  'accommodation.card_bathrooms': 'دورات المياه',
  'accommodation.card_notes': 'ملاحظات إضافية',
  'accommodation.card_view_campaign': 'عرض تفاصيل الحملة',
  'accommodation.card_provided_by': 'مقدم من حملة',
  'accommodation.filter_title': 'تصفية خيارات السكن',
  'accommodation.filter_all_types': 'جميع أنواع السكن',
  'accommodation.filter_all_locations': 'جميع المواقع',
  'accommodation.type_hotel': 'فندق',
  'accommodation.type_building': 'عمارة سكنية',
  'accommodation.type_tent_camp': 'مخيم',
  'accommodation.type_hospitality_tower': 'أبراج ضيافة',
  'accommodation.type_other': 'أخرى',
  'accommodation.reset_filters': 'إعادة الضبط',
  'accommodation.apply_filters': 'تطبيق التصفية',
  'accommodation.active_filters': 'التصفيات النشطة',
  'accommodation.no_image_placeholder': 'صورة السكن غير متوفرة',
  'accommodation.has_ac': 'متوفر',
  'accommodation.accessible': 'مهيأ لذوي الإعاقة',
  'empty_state.housing_title': 'لا تتوفر بيانات سكن منشورة لهذا الموسم حتى الآن.',
  'empty_state.housing_desc': 'نعمل على جمع ومراجعة مواصفات الفنادق والمخيمات من المصادر المتاحة.',
  'empty_state.no_results': 'لا توجد نتائج مطابقة لخيارات التصفية الحالية.',
  'empty_state.no_results_desc': 'جرب تغيير كلمات البحث أو تخفيف قيود التصفية.',
  'bottom_nav.home': 'الرئيسية',
  'bottom_nav.campaigns': 'الحملات',
  'bottom_nav.compare': 'المقارنة',
  'bottom_nav.favorites': 'المفضلة',
  'bottom_nav.account': 'الحساب',
  'common.sar': 'ر.س',
  'common.not_available': 'غير متوفر',
  'common.back': 'رجوع',
  'trust.verified': 'موثق رسمياً',
  'trust.submitted': 'تحت التحقق',
  'trust.unverified': 'غير موثق',
  'errors.unknown': 'حدث خطأ غير متوقع',
  'common.retry': 'إعادة المحاولة',
};

const Map<String, String> testEnTranslations = {
  'accommodation.title': 'Accommodation Discovery',
  'accommodation.subtitle': 'Explore published hotels and camps across verified Hajj campaigns',
  'accommodation.search_placeholder': 'Search hotel, camp, campaign, or location...',
  'accommodation.all_locations': 'All Locations',
  'accommodation.results_count': ':count accommodation options found',
  'accommodation.results_count_singular': '1 accommodation option available',
  'accommodation.card_location': 'Location',
  'accommodation.card_type': 'Accommodation Type',
  'accommodation.card_room_type': 'Room Type',
  'accommodation.card_capacity': 'Capacity',
  'accommodation.card_capacity_val': ':count persons',
  'accommodation.card_distance': 'Distance to Holy Sites',
  'accommodation.card_ac': 'Air Conditioning',
  'accommodation.card_accessibility': 'Accessibility',
  'accommodation.card_bathrooms': 'Bathrooms',
  'accommodation.card_notes': 'Additional Notes',
  'accommodation.card_view_campaign': 'View Campaign Details',
  'accommodation.card_provided_by': 'Offered by campaign',
  'accommodation.filter_title': 'Filter Accommodation',
  'accommodation.filter_all_types': 'All Accommodation Types',
  'accommodation.filter_all_locations': 'All Locations',
  'accommodation.type_hotel': 'Hotel',
  'accommodation.type_building': 'Residential Building',
  'accommodation.type_tent_camp': 'Tent Camp',
  'accommodation.type_hospitality_tower': 'Hospitality Towers',
  'accommodation.type_other': 'Other',
  'accommodation.reset_filters': 'Reset',
  'accommodation.apply_filters': 'Apply Filters',
  'accommodation.active_filters': 'Active Filters',
  'accommodation.no_image_placeholder': 'Accommodation image unavailable',
  'accommodation.has_ac': 'Available',
  'accommodation.accessible': 'Accessible',
  'empty_state.housing_title': 'No accommodation data published for this season yet.',
  'empty_state.housing_desc': 'We are gathering and reviewing hotel and camp specs.',
  'empty_state.no_results': 'No matching accommodation found.',
  'empty_state.no_results_desc': 'Try clearing filters or changing search keywords.',
  'bottom_nav.home': 'Home',
  'bottom_nav.campaigns': 'Campaigns',
  'bottom_nav.compare': 'Compare',
  'bottom_nav.favorites': 'Favorites',
  'bottom_nav.account': 'Account',
  'common.sar': 'SAR',
  'common.not_available': 'Not Available',
  'common.back': 'Back',
  'trust.verified': 'Officially Verified',
  'trust.submitted': 'Under Verification',
  'trust.unverified': 'Unverified',
  'errors.unknown': 'An unexpected error occurred',
  'common.retry': 'Retry',
};

class MockAccommodationRepository implements AccommodationRepository {
  List<CampaignHousingModel> cannedAccommodations = [];
  List<HousingLocationModel> cannedLocations = [
    const HousingLocationModel(id: 1, code: 'makkah', nameAr: 'مكة المكرمة', nameEn: 'Makkah'),
    const HousingLocationModel(id: 2, code: 'mina', nameAr: 'منى', nameEn: 'Mina'),
    const HousingLocationModel(id: 3, code: 'arafat', nameAr: 'عرفات', nameEn: 'Arafat'),
    const HousingLocationModel(id: 4, code: 'muzdalifah', nameAr: 'مزدلفة', nameEn: 'Muzdalifah'),
  ];
  String cannedSeasonBadge = 'موسم حج 1448هـ - 2027م';
  bool throwError = false;

  @override
  Future<Map<String, dynamic>> getAccommodations({
    String? search,
    int? locationId,
    String? accommodationType,
    String? roomType,
    int page = 1,
    int perPage = 12,
  }) async {
    if (throwError) {
      throw Exception('Network error');
    }

    var list = List<CampaignHousingModel>.from(cannedAccommodations);

    if (locationId != null) {
      list = list.where((a) => a.housingLocationId == locationId).toList();
    }
    if (accommodationType != null && accommodationType.isNotEmpty) {
      list = list.where((a) => a.accommodationType == accommodationType).toList();
    }
    if (search != null && search.isNotEmpty) {
      final q = search.toLowerCase();
      list = list.where((a) {
        return (a.accommodationName?.toLowerCase().contains(q) ?? false) ||
            (a.campaignNameAr?.toLowerCase().contains(q) ?? false) ||
            (a.campaignNameEn?.toLowerCase().contains(q) ?? false);
      }).toList();
    }

    return {
      'items': list,
      'pagination': {
        'current_page': page,
        'per_page': perPage,
        'total_items': list.length,
        'total_pages': (list.length / perPage).ceil().clamp(1, 100),
      },
      'locations': cannedLocations,
    };
  }

  @override
  Future<Map<String, dynamic>> getMetaConfig() async {
    return {
      'season_badge': cannedSeasonBadge,
      'current_season': 2027,
      'current_season_hijri': '1448هـ',
    };
  }
}

class TestNavigatorObserver extends NavigatorObserver {
  String? pushedRouteName;
  Object? pushedArguments;

  @override
  void didPush(Route<dynamic> route, Route<dynamic>? previousRoute) {
    pushedRouteName = route.settings.name;
    pushedArguments = route.settings.arguments;
    super.didPush(route, previousRoute);
  }
}

class MockHomeRepository implements HomeRepository {
  @override
  Future<Map<String, dynamic>> getMetaConfig() async => {
        'season_badge': 'موسم حج 1448هـ - 2027م',
        'current_season': 2027,
        'current_season_hijri': '1448هـ',
      };

  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
}

class MockAuthRepository implements AuthRepository {
  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
}

CampaignHousingModel createSampleAccommodation({
  int id = 10012,
  int campaignId = 99993,
  int housingLocationId = 1,
  String accommodationName = 'فندق دروب المشاعر – العزيزية',
  String accommodationType = 'hotel',
  String roomType = 'رباعية',
  int roomCapacity = 4,
  String? distanceFromRelevantSite = '3.5 كم عن المسجد الحرام',
  String locationNameAr = 'مكة المكرمة',
  String locationNameEn = 'Makkah',
  String locationCode = 'makkah',
  String campaignNameAr = 'حملة دروب المشاعر للحج 1448هـ',
  String campaignNameEn = 'Dorob Al-Mashaer Hajj Campaign 1448H',
  String companyNameAr = 'شركة دروب المشاعر لخدمات الحج',
  String companyNameEn = 'Dorob Al-Mashaer Hajj Services Co.',
  String verificationSummary = 'unverified',
  String visibilityStatus = 'published',
}) {
  return CampaignHousingModel(
    id: id,
    campaignId: campaignId,
    housingLocationId: housingLocationId,
    accommodationName: accommodationName,
    accommodationType: accommodationType,
    roomType: roomType,
    roomCapacity: roomCapacity,
    distanceFromRelevantSite: distanceFromRelevantSite,
    locationNameAr: locationNameAr,
    locationNameEn: locationNameEn,
    locationCode: locationCode,
    campaignSlug: 'dorob-al-mashaer-hajj-campaign-1448h',
    campaignNameAr: campaignNameAr,
    campaignNameEn: campaignNameEn,
    companyNameAr: companyNameAr,
    companyNameEn: companyNameEn,
    verificationSummary: verificationSummary,
    visibilityStatus: visibilityStatus,
  );
}

Widget buildTestWidget({
  required MockAccommodationRepository accommodationRepo,
  Locale locale = const Locale('ar', ''),
  ThemeMode themeMode = ThemeMode.light,
  Size size = const Size(393, 852),
  NavigatorObserver? navObserver,
}) {
  AppLocalization.setTranslationsForLocale('ar', testArTranslations);
  AppLocalization.setTranslationsForLocale('en', testEnTranslations);

  return MultiProvider(
    providers: [
      ChangeNotifierProvider<AuthProvider>(
        create: (_) => AuthProvider(MockAuthRepository()),
      ),
      ChangeNotifierProvider<HomeProvider>(
        create: (_) => HomeProvider(MockHomeRepository()),
      ),
      ChangeNotifierProvider<AccommodationProvider>(
        create: (_) => AccommodationProvider(accommodationRepo),
      ),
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
      theme: AppTheme.lightTheme(),
      darkTheme: AppTheme.darkTheme(),
      themeMode: themeMode,
      navigatorObservers: navObserver != null ? [navObserver] : [],
      onGenerateRoute: (settings) {
        if (settings.name == AppRoutes.campaignDetails) {
          return MaterialPageRoute(
            settings: settings,
            builder: (_) => Scaffold(
              body: Text('CampaignDetails: ${settings.arguments}'),
            ),
          );
        }
        return AppRoutes.onGenerateRoute(settings);
      },
      home: MediaQuery(
        data: MediaQueryData(size: size),
        child: const AccommodationScreen(),
      ),
    ),
  );
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  setUp(() {
    SharedPreferences.setMockInitialValues({});
  });

  group('Accommodation Screen Discovery & Characteristics', () {
    testWidgets('renders real published accommodation card with canonical details', (tester) async {
      final repo = MockAccommodationRepository();
      repo.cannedAccommodations = [createSampleAccommodation()];

      await tester.pumpWidget(buildTestWidget(accommodationRepo: repo));
      await tester.pumpAndSettle();

      // Screen title and subtitle
      expect(find.text('استكشاف السكن والإقامة'), findsOneWidget);
      expect(find.text('دليل السكن ومخيمات المشاعر للحملات المنشورة والموثقة'), findsOneWidget);

      // Season badge
      expect(find.text('موسم حج 1448هـ - 2027م'), findsOneWidget);

      // Accommodation name
      expect(find.text('فندق دروب المشاعر – العزيزية'), findsOneWidget);

      // Location badge
      expect(find.text('مكة المكرمة'), findsWidgets);

      // Campaign identity
      expect(find.text('حملة دروب المشاعر للحج 1448هـ'), findsOneWidget);
      expect(find.text('شركة دروب المشاعر لخدمات الحج'), findsOneWidget);

      // Characteristics
      expect(find.text('رباعية'), findsOneWidget);
      expect(find.text('4 أشخاص'), findsOneWidget);
      expect(find.text('3.5 كم عن المسجد الحرام'), findsOneWidget);

      // Trust badge
      expect(find.text('غير موثق'), findsOneWidget);

      // Action button
      expect(find.text('عرض تفاصيل الحملة'), findsOneWidget);
    });

    testWidgets('navigates to authentic Campaign Details on action button tap', (tester) async {
      final repo = MockAccommodationRepository();
      repo.cannedAccommodations = [createSampleAccommodation()];
      final navObserver = TestNavigatorObserver();

      await tester.pumpWidget(buildTestWidget(
        accommodationRepo: repo,
        navObserver: navObserver,
      ));
      await tester.pumpAndSettle();

      final button = find.text('عرض تفاصيل الحملة');
      expect(button, findsOneWidget);

      await tester.drag(find.byType(CustomScrollView), const Offset(0, -300));
      await tester.pumpAndSettle();
      await tester.tap(button);
      await tester.pump();

      expect(navObserver.pushedRouteName, AppRoutes.campaignDetails);
      expect(navObserver.pushedArguments, {
        'id': 99993,
        'slug': 'dorob-al-mashaer-hajj-campaign-1448h',
      });
    });

    testWidgets('filters by location chips dynamically from backend', (tester) async {
      final repo = MockAccommodationRepository();
      repo.cannedAccommodations = [
        createSampleAccommodation(id: 10012, housingLocationId: 1, accommodationName: 'فندق مكة'),
        createSampleAccommodation(id: 10013, housingLocationId: 2, accommodationName: 'مخيم منى'),
      ];

      await tester.pumpWidget(buildTestWidget(accommodationRepo: repo));
      await tester.pumpAndSettle();

      // Initially shows all 2
      expect(find.text('فندق مكة'), findsOneWidget);
      expect(find.text('مخيم منى'), findsOneWidget);

      // Tap Mina location chip
      final minaChip = find.text('منى');
      expect(minaChip, findsOneWidget);
      await tester.tap(minaChip);
      await tester.pumpAndSettle();

      // Only Mina remains
      expect(find.text('مخيم منى'), findsOneWidget);
      expect(find.text('فندق مكة'), findsNothing);

      // Tap All Locations chip to reset
      final allChip = find.text('جميع المواقع');
      await tester.tap(allChip);
      await tester.pumpAndSettle();

      // Both visible again
      expect(find.text('فندق مكة'), findsOneWidget);
      expect(find.text('مخيم منى'), findsOneWidget);
    });

    testWidgets('shows platform empty state when no accommodation exists', (tester) async {
      final repo = MockAccommodationRepository();
      repo.cannedAccommodations = []; // Empty catalog

      await tester.pumpWidget(buildTestWidget(accommodationRepo: repo));
      await tester.pumpAndSettle();

      expect(find.text('لا تتوفر بيانات سكن منشورة لهذا الموسم حتى الآن.'), findsOneWidget);
      expect(find.text('نعمل على جمع ومراجعة مواصفات الفنادق والمخيمات من المصادر المتاحة.'), findsOneWidget);
    });

    testWidgets('shows no-results state with reset button when filter finds no match', (tester) async {
      final repo = MockAccommodationRepository();
      repo.cannedAccommodations = [createSampleAccommodation(housingLocationId: 1)];

      await tester.pumpWidget(buildTestWidget(accommodationRepo: repo));
      await tester.pumpAndSettle();

      // Filter by Muzdalifah (id 4)
      final muzdalifahChip = find.text('مزدلفة');
      await tester.tap(muzdalifahChip);
      await tester.pumpAndSettle();

      expect(find.text('لا توجد نتائج مطابقة لخيارات التصفية الحالية.'), findsOneWidget);
      expect(find.text('إعادة الضبط'), findsWidgets);

      // Tap reset
      await tester.tap(find.text('إعادة الضبط').first);
      await tester.pumpAndSettle();

      // Original item restored
      expect(find.text('فندق دروب المشاعر – العزيزية'), findsOneWidget);
    });

    testWidgets('supports English LTR localization', (tester) async {
      final repo = MockAccommodationRepository();
      repo.cannedAccommodations = [createSampleAccommodation()];

      await tester.pumpWidget(buildTestWidget(
        accommodationRepo: repo,
        locale: const Locale('en', ''),
      ));
      await tester.pumpAndSettle();

      expect(find.text('Accommodation Discovery'), findsOneWidget);
      expect(find.text('All Locations'), findsOneWidget);
      expect(find.text('View Campaign Details'), findsOneWidget);
      expect(find.text('Dorob Al-Mashaer Hajj Campaign 1448H'), findsOneWidget);
    });

    testWidgets('supports Dark theme without visual regressions', (tester) async {
      final repo = MockAccommodationRepository();
      repo.cannedAccommodations = [createSampleAccommodation()];

      await tester.pumpWidget(buildTestWidget(
        accommodationRepo: repo,
        themeMode: ThemeMode.dark,
      ));
      await tester.pumpAndSettle();

      expect(find.text('فندق دروب المشاعر – العزيزية'), findsOneWidget);
    });
  });

  group('Responsive Breakpoints Matrix (Zero Overflow)', () {
    final widths = [320.0, 360.0, 375.0, 393.0, 411.0, 480.0, 600.0, 768.0, 820.0, 1024.0];

    for (final width in widths) {
      testWidgets('renders cleanly on ${width.toInt()}dp width without overflow', (tester) async {
        final repo = MockAccommodationRepository();
        repo.cannedAccommodations = [
          createSampleAccommodation(id: 1, accommodationName: 'فندق مكة الحرم الأول'),
          createSampleAccommodation(id: 2, accommodationName: 'مخيم منى المطور لخدمات الحجاج'),
        ];

        await tester.pumpWidget(buildTestWidget(
          accommodationRepo: repo,
          size: Size(width, 850),
        ));
        await tester.pumpAndSettle();

        expect(tester.takeException(), isNull);
        expect(find.byType(AccommodationCard), findsNWidgets(2));
      });
    }

    testWidgets('renders cleanly in landscape orientation without overflow', (tester) async {
      final repo = MockAccommodationRepository();
      repo.cannedAccommodations = [createSampleAccommodation()];

      await tester.pumpWidget(buildTestWidget(
        accommodationRepo: repo,
        size: const Size(850, 393), // Landscape
      ));
      await tester.pumpAndSettle();

      expect(tester.takeException(), isNull);
      expect(find.byType(AccommodationCard), findsOneWidget);
    });
  });
}
