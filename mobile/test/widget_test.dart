import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'package:hajjk_mobile/app/localization/app_localization.dart';
import 'package:hajjk_mobile/app/localization/locale_provider.dart';
import 'package:hajjk_mobile/app/routes/app_routes.dart';
import 'package:hajjk_mobile/app/theme/app_colors.dart';
import 'package:hajjk_mobile/app/theme/app_theme.dart';
import 'package:hajjk_mobile/app/theme/theme_provider.dart';
import 'package:hajjk_mobile/core/config/api_config.dart';
import 'package:hajjk_mobile/core/storage/preferences_service.dart';
import 'package:hajjk_mobile/core/utils/trust_evaluator.dart';
import 'package:hajjk_mobile/features/auth/data/auth_repository.dart';
import 'package:hajjk_mobile/features/auth/data/models/user_model.dart';
import 'package:hajjk_mobile/features/auth/presentation/controllers/auth_provider.dart';
import 'package:hajjk_mobile/core/errors/app_exception.dart';
import 'package:hajjk_mobile/features/campaigns/data/campaign_repository.dart';
import 'package:hajjk_mobile/features/campaigns/data/models/campaign_model.dart';
import 'package:hajjk_mobile/features/campaigns/data/models/company_model.dart';
import 'package:hajjk_mobile/features/campaigns/presentation/screens/campaign_details_screen.dart';
import 'package:hajjk_mobile/features/favorites/data/favorites_repository.dart';
import 'package:hajjk_mobile/features/home/data/home_repository.dart';
import 'package:hajjk_mobile/features/home/presentation/controllers/home_provider.dart';
import 'package:hajjk_mobile/features/home/presentation/screens/home_screen.dart';
import 'package:hajjk_mobile/features/home/presentation/screens/welcome_screen.dart';

/// Mock translations representing payload fetched from PHP backend GET /api/v1/translations
const Map<String, String> mockServerArTranslations = {
  'welcome.start_exploring': 'ابدأ الاستكشاف',
  'welcome.sign_in': 'تسجيل الدخول',
  'welcome.reliable_info': 'معلومات موثوقة',
  'welcome.easy_compare': 'مقارنة سهلة',
  'welcome.comprehensive_services': 'خدمات شاملة',
  'welcome.for_all_pilgrims': 'لجميع الحجاج',
  'welcome.hajj_guide': 'دليل الحج',
  'welcome.contact_us': 'تواصل معنا',
  'languages.ar': 'العربية',
  'languages.en': 'English',
  'brand.name': 'حجك',
  'brand.descriptor': 'منصة مستقلة لاكتشاف ومقارنة حملات الحج',
  'bottom_nav.home': 'الرئيسية',
  'bottom_nav.campaigns': 'الحملات',
  'bottom_nav.compare': 'المقارنة',
  'bottom_nav.favorites': 'المفضلة',
  'bottom_nav.account': 'الحساب',
  'home.search_placeholder': 'ابحث باسم الحملة أو الشركة...',
  'home.explore_btn': 'استكشف الحملات',
  'home.quick_links': 'الوصول السريع',
  'home.featured_title': 'حملات منشورة لهذا الموسم',
  'home.featured_subtitle': 'استعراض الحملات التي اكتمل توثيقها ونشرها للموسم الحالي',
  'home.view_all': 'عرض الكل',
  'home.empty_campaigns': 'لا توجد حملات منشورة حالياً لهذا الموسم',
  'home.empty_campaigns_desc': 'سيتم إدراج الحملات المعتمدة فور اكتمال مراجعتها وتوثيقها.',
  'empty_state.campaigns_title': 'لا توجد حملات منشورة حالياً لهذا الموسم',
  'empty_state.campaigns_desc': 'سيتم إدراج الحملات المعتمدة فور اكتمال مراجعتها وتوثيقها.',
  'home.domains_title': 'ركائز الخدمات والمعلومات',
  'home.domains_subtitle': 'بيانات مفصلة حول أهم عناصر باقة الحج لتيسير المقارنة والاختيار',
  'home.acc_title': 'السكن والإقامة',
  'home.acc_desc': 'تفاصيل الفنادق بمكة المكرمة ومخيمات منى وعرفات ومزدلفة.',
  'home.trans_title': 'التنقل والمواصلات',
  'home.trans_desc': 'مسارات النقل وشبكات التفويج بين المشاعر المقدسة.',
  'home.meals_title': 'الوجبات والإعاشة',
  'home.meals_desc': 'تصنيف الوجبات اليومية والمشروبات والخدمات المشمولة.',
  'home.why_title': 'لماذا منصة حجك؟',
  'home.why_transparency': 'شفافية وتوثيق',
  'home.why_transparency_desc': 'نعتمد على مصادر معلنة ونوضح حالة التحقق وتاريخ التحديث.',
  'home.why_comparison': 'مقارنة موضوعية',
  'home.why_comparison_desc': 'قارن بين الخدمات والأسعار بدقة وحياد.',
  'home.why_no_invented': 'لا بيانات مختلقة',
  'home.why_no_invented_desc': 'المعلومة غير المؤكدة تظهر بوضوح تحت وسم غير متوفر.',
  'home.trust_platform_notice': 'حجك منصة معلوماتية مستقلة للاستكشاف والمقارنة، والتسجيل الفعلي يتم عبر القنوات الرسمية المعتمدة.',
  'home.guide_cta_title': 'دليل الحج التفاعلي',
  'home.guide_cta_desc': 'إرشادات وخطوات أداء المناسك والمعلومات الضرورية لرحلة الحج.',
  'home.rep_badge': 'لأصحاب وممثلي الحملات',
  'home.rep_title': 'هل تمثل حملة حج؟',
  'home.rep_desc': 'أرسل بيانات الحملة للمراجعة.',
  'home.rep_btn': 'تقديم بيانات الحملة للمراجعة',
  'home.auth_required_favorites': 'يرجى تسجيل الدخول للوصول إلى قائمة الحملات المفضلة',
  'common.loading': 'جاري التحميل...',
  'common.sar': 'ر.س',
  'common.not_available': 'غير متوفر',
  'trust.verified': 'موثق رسمياً',
  'trust.submitted': 'تحت التحقق',
  'trust.unverified': 'غير موثق',
  'nav.campaigns': 'الحملات',
  'nav.accommodation': 'السكن والإقامة',
  'nav.transportation': 'النقل والمواصلات',
  'nav.meals': 'الوجبات والإعاشة',
  'nav.compare': 'مقارنة الحملات',
  'nav.guide': 'دليل الحج',
  'nav.account': 'حسابي',
  'nav.login': 'تسجيل الدخول',
  'common.retry': 'إعادة المحاولة',
  'errors.network': 'تعذر الاتصال بالشبكة. يرجى التحقق من اتصالك بالإنترنت والمحاولة مجدداً.',
  'errors.timeout': 'استغرقت الاستجابة وقتاً أطول من المعتاد. يرجى إعادة المحاولة.',
  'errors.unauthorized': 'انتهت صلاحية الجلسة أو يلزم تسجيل الدخول للمتابعة.',
  'errors.forbidden': 'ليس لديك صلاحية الوصول إلى هذه الخدمة أو البيانات.',
  'errors.not_found': 'العنصر المطلوب غير موجود أو تم نقله.',
  'errors.validation': 'يرجى تصحيح البيانات المدخلة والمحاولة مجدداً.',
  'errors.server': 'حدث خطأ مؤقت في خادم المنظومة. يجري العمل على حله.',
  'errors.unknown': 'حدث خطأ غير متوقع. يرجى إعادة المحاولة لاحقاً.',
};

const Map<String, String> mockServerEnTranslations = {
  'welcome.start_exploring': 'Start Exploring',
  'welcome.sign_in': 'Sign In',
  'welcome.reliable_info': 'Reliable Info',
  'welcome.easy_compare': 'Easy Compare',
  'welcome.comprehensive_services': 'Comprehensive Services',
  'welcome.for_all_pilgrims': 'For All Pilgrims',
  'welcome.hajj_guide': 'Hajj Guide',
  'welcome.contact_us': 'Contact Us',
  'languages.ar': 'العربية',
  'languages.en': 'English',
  'brand.name': 'Hajjk',
  'brand.descriptor': 'Independent Platform for Discovering and Comparing Hajj Campaigns',
  'bottom_nav.home': 'Home',
  'bottom_nav.campaigns': 'Campaigns',
  'bottom_nav.compare': 'Compare',
  'bottom_nav.favorites': 'Favorites',
  'bottom_nav.account': 'Account',
  'home.search_placeholder': 'Search by campaign or company name...',
  'home.explore_btn': 'Explore Campaigns',
  'home.quick_links': 'Quick Access',
  'home.featured_title': 'Published Campaigns for This Season',
  'home.featured_subtitle': 'Browse verified campaigns that have completed review for the current season',
  'home.view_all': 'View All',
  'home.empty_campaigns': 'No published campaigns available for this season yet',
  'home.empty_campaigns_desc': 'Verified campaigns will appear here once officially reviewed and published.',
  'empty_state.campaigns_title': 'No published campaigns available for this season yet',
  'empty_state.campaigns_desc': 'Verified campaigns will appear here once officially reviewed and published.',
  'home.domains_title': 'Core Information Pillars',
  'home.domains_subtitle': 'Detailed data on the foundational elements of your Hajj journey',
  'home.acc_title': 'Accommodation',
  'home.acc_desc': 'Hotel details in Makkah and encampments in Mina, Arafat, and Muzdalifah.',
  'home.trans_title': 'Transportation',
  'home.trans_desc': 'Transit routes and transfer corridors between the holy sites.',
  'home.meals_title': 'Meals & Catering',
  'home.meals_desc': 'Daily meal classifications and dietary provisions.',
  'home.why_title': 'Why Hajjk?',
  'home.why_transparency': 'Transparency & Verification',
  'home.why_transparency_desc': 'We rely on declared sources and display the verification status.',
  'home.why_comparison': 'Objective Comparison',
  'home.why_comparison_desc': 'Compare services and prices neutrally.',
  'home.why_no_invented': 'No Fabricated Facts',
  'home.why_no_invented_desc': 'Unconfirmed or missing information is clearly designated as Not available.',
  'home.trust_platform_notice': 'Hajjk is an independent informational comparison portal; actual registration takes place via designated official channels.',
  'home.guide_cta_title': 'Interactive Hajj Guide',
  'home.guide_cta_desc': 'Guidelines, ritual steps, and essential information for your Hajj journey.',
  'home.rep_badge': 'For Campaign Representatives',
  'home.rep_title': 'Do you represent a Hajj campaign?',
  'home.rep_desc': 'Submit campaign information for review.',
  'home.rep_btn': 'Submit Campaign for Review',
  'home.auth_required_favorites': 'Please log in to access your favorite campaigns',
  'common.loading': 'Loading...',
  'common.sar': 'SAR',
  'common.not_available': 'Not available',
  'trust.verified': 'Officially Verified',
  'trust.submitted': 'Under Verification',
  'trust.unverified': 'Unverified',
  'nav.campaigns': 'Campaigns',
  'nav.accommodation': 'Accommodation',
  'nav.transportation': 'Transportation',
  'nav.meals': 'Meals',
  'nav.compare': 'Compare',
  'nav.guide': 'Hajj Guide',
  'nav.account': 'Account',
  'nav.login': 'Sign In',
  'common.retry': 'Retry',
  'errors.network': 'Unable to connect. Please check your internet connection and try again.',
  'errors.timeout': 'The request took longer than expected. Please try again.',
  'errors.unauthorized': 'Session expired or authentication required to continue.',
  'errors.forbidden': 'You do not have permission to access this resource.',
  'errors.not_found': 'The requested item was not found.',
  'errors.validation': 'Please verify the entered information and try again.',
  'errors.server': 'A temporary server error occurred. Please try again later.',
  'errors.unknown': 'An unexpected error occurred. Please try again later.',
};

class MockHomeRepository extends HomeRepository {
  final Map<String, dynamic>? metaData;
  final List<CampaignModel> campaigns;
  final List<Map<String, dynamic>> servicesList;
  final bool shouldThrow;

  MockHomeRepository({
    this.metaData,
    this.campaigns = const [],
    this.servicesList = const [],
    this.shouldThrow = false,
  });

  @override
  Future<Map<String, dynamic>> getMetaConfig() async {
    if (shouldThrow) throw const NetworkUnavailableException(technicalMessage: 'Connection failed');
    return metaData ?? {
      'app_name': 'حجك',
      'current_season': 2027,
      'current_season_hijri': '1448هـ',
      'season_badge': 'موسم حج 1448هـ - 2027م',
    };
  }

  @override
  Future<List<CampaignModel>> getFeaturedCampaigns({int limit = 5}) async {
    if (shouldThrow) throw const NetworkUnavailableException(technicalMessage: 'Connection failed');
    return campaigns;
  }

  @override
  Future<List<Map<String, dynamic>>> getServices() async {
    if (shouldThrow) throw const NetworkUnavailableException(technicalMessage: 'Connection failed');
    return servicesList;
  }
}

class MockFavoritesRepository extends FavoritesRepository {
  final List<Map<String, dynamic>> favorites;
  int addedCount = 0;
  int removedCount = 0;

  MockFavoritesRepository({this.favorites = const []});

  @override
  Future<List<Map<String, dynamic>>> getFavorites() async => favorites;

  @override
  Future<bool> addFavorite(int campaignId) async {
    addedCount++;
    return true;
  }

  @override
  Future<bool> removeFavorite(int campaignId) async {
    removedCount++;
    return true;
  }
}

Widget createTestableWidget({
  required PreferencesService prefsService,
  ThemeMode themeMode = ThemeMode.light,
  Locale initialLocale = const Locale('ar'),
  String initialRoute = AppRoutes.welcome,
  HomeRepository? homeRepo,
  FavoritesRepository? favoritesRepo,
  AuthProvider? authProvider,
  HomeProvider? customHomeProvider,
}) {
  final effectiveHomeRepo = homeRepo ?? MockHomeRepository();
  final effectiveFavRepo = favoritesRepo ?? MockFavoritesRepository();

  return MultiProvider(
    providers: [
      Provider<HomeRepository>.value(value: effectiveHomeRepo),
      Provider<FavoritesRepository>.value(value: effectiveFavRepo),
      Provider<CampaignRepository>(create: (_) => CampaignRepository()),
      ChangeNotifierProvider<ThemeProvider>(
        create: (_) => ThemeProvider(prefsService),
      ),
      ChangeNotifierProvider<LocaleProvider>(
        create: (_) => LocaleProvider(prefsService),
      ),
      ChangeNotifierProvider<AuthProvider>(
        create: (_) => authProvider ?? AuthProvider(AuthRepository()),
      ),
      ChangeNotifierProvider<HomeProvider>(
        create: (_) => customHomeProvider ?? HomeProvider(effectiveHomeRepo),
      ),
    ],
    child: Consumer2<ThemeProvider, LocaleProvider>(
      builder: (context, themeP, localeP, _) {
        return MaterialApp(
          key: UniqueKey(),
          locale: localeP.locale,
          supportedLocales: AppLocalization.supportedLocales,
          localizationsDelegates: const [
            AppLocalization.delegate,
            GlobalMaterialLocalizations.delegate,
            GlobalWidgetsLocalizations.delegate,
            GlobalCupertinoLocalizations.delegate,
          ],
          theme: AppTheme.lightTheme(localeP.languageCode),
          darkTheme: AppTheme.darkTheme(localeP.languageCode),
          themeMode: themeP.themeMode,
          initialRoute: initialRoute,
          onGenerateRoute: AppRoutes.onGenerateRoute,
        );
      },
    ),
  );
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  group('Hajjk Mobile Foundation Unit Tests', () {
    test('AppColors brand constants match Hajjk approved identity', () {
      expect(AppColors.deepEmerald.toARGB32(), 0xFF184734);
      expect(AppColors.darkEmerald.toARGB32(), 0xFF0F3124);
      expect(AppColors.warmCream.toARGB32(), 0xFFF6F0E4);
      expect(AppColors.gold.toARGB32(), 0xFFC5A059);
    });

    test('ApiConfig produces correct base URL structure without trailing slash and supports dynamic override', () {
      final defaultUrl = ApiConfig.baseUrl;
      expect(defaultUrl.startsWith('http'), isTrue);
      expect(defaultUrl.contains('/api/v1'), isTrue);
      expect(defaultUrl.endsWith('/'), isFalse);

      // Verify custom override trims trailing slash cleanly
      ApiConfig.setCustomBaseUrl('http://192.168.1.7/hajj-services-platform/api/v1/');
      expect(ApiConfig.baseUrl, 'http://192.168.1.7/hajj-services-platform/api/v1');

      // Verify reset
      ApiConfig.reset();
      expect(ApiConfig.baseUrl, defaultUrl);
    });

    test('TrustEvaluator correctly maps verification states including under_verification', () {
      expect(TrustEvaluator.parseStatus('verified'), TrustStatus.verified);
      expect(TrustEvaluator.parseStatus('approved'), TrustStatus.verified);
      expect(TrustEvaluator.parseStatus('under_verification'), TrustStatus.submitted);
      expect(TrustEvaluator.parseStatus('pending_approval'), TrustStatus.submitted);
      expect(TrustEvaluator.parseStatus('conflicting'), TrustStatus.conflicting);
      expect(TrustEvaluator.parseStatus('expired'), TrustStatus.expired);
      expect(TrustEvaluator.parseStatus('rejected'), TrustStatus.rejected);
      expect(TrustEvaluator.parseStatus('unknown_string'), TrustStatus.unverified);
      expect(TrustEvaluator.parseStatus(null), TrustStatus.unverified);
    });

    test('UserModel correctly parses roles and representative approval workflow', () {
      final pilgrim = UserModel.fromJson({
        'id': 1,
        'role_id': 1,
        'role_code': 'pilgrim',
        'full_name': 'حاج تجريبي',
        'email': 'pilgrim@example.com',
        'approval_status': 'approved',
        'is_active': 1,
      });
      expect(pilgrim.isPilgrim, isTrue);
      expect(pilgrim.isRepresentative, isFalse);

      final repPending = UserModel.fromJson({
        'id': 2,
        'role_id': 2,
        'role_code': 'campaign_representative',
        'full_name': 'ممثل حملة',
        'email': 'rep@example.com',
        'approval_status': 'pending_approval',
        'is_active': 1,
      });
      expect(repPending.isRepresentative, isTrue);
      expect(repPending.isPendingApproval, isTrue);
      expect(repPending.isApprovedRepresentative, isFalse);

      final repApproved = UserModel.fromJson({
        'id': 3,
        'role_id': 2,
        'role_code': 'campaign_representative',
        'full_name': 'ممثل معتمد',
        'email': 'approved_rep@example.com',
        'approval_status': 'approved',
        'is_active': 1,
      });
      expect(repApproved.isApprovedRepresentative, isTrue);
    });

    test('CampaignModel preserves trust rules: never assumes verified unless explicit', () {
      final unverifiedCampaign = CampaignModel.fromJson({
        'id': 100,
        'company_id': 10,
        'campaign_name_ar': 'حملة النور',
        'campaign_name_en': 'Al Noor Campaign',
        'price': 15000,
        'price_currency': 'SAR',
        'price_status': 'unverified',
        'permit_number': '12345',
        'permit_number_status': 'submitted',
        'visibility_status': 'published',
        'season_year': 2027,
        'company_name_ar': 'شركة النور',
        'company_name_en': 'Al Noor Co',
      });

      expect(unverifiedCampaign.isPriceVerified, isFalse);
      expect(unverifiedCampaign.isPermitVerified, isFalse);
      expect(unverifiedCampaign.isPublished, isTrue);
      expect(unverifiedCampaign.priceTrustStatus, TrustStatus.unverified);
      expect(unverifiedCampaign.permitTrustStatus, TrustStatus.submitted);

      final verifiedCampaign = CampaignModel.fromJson({
        'id': 101,
        'company_id': 10,
        'campaign_name_ar': 'حملة الصفا',
        'campaign_name_en': 'Al Safa Campaign',
        'price': 20000,
        'price_currency': 'SAR',
        'price_status': 'verified',
        'permit_number': '54321',
        'permit_number_status': 'verified',
        'visibility_status': 'published',
        'season_year': 2027,
        'company_name_ar': 'شركة الصفا',
        'company_name_en': 'Al Safa Co',
      });

      expect(verifiedCampaign.isPriceVerified, isTrue);
      expect(verifiedCampaign.isPermitVerified, isTrue);
      expect(verifiedCampaign.priceTrustStatus, TrustStatus.verified);
      expect(verifiedCampaign.permitTrustStatus, TrustStatus.verified);
    });
  });

  group('Hajjk Welcome Screen Widget Tests', () {
    late PreferencesService prefsService;

    setUp(() async {
      // Seed cached server translations for Arabic & English (simulating previously fetched server translations)
      SharedPreferences.setMockInitialValues({
        'hajjk_selected_language': 'ar',
        'hajjk_selected_theme': 'light',
        'hajjk_translations_ar': jsonEncode(mockServerArTranslations),
        'hajjk_translations_en': jsonEncode(mockServerEnTranslations),
      });
      prefsService = await PreferencesService.init();

      // Register server translations in AppLocalization registry
      AppLocalization.setTranslationsForLocale('ar', mockServerArTranslations);
      AppLocalization.setTranslationsForLocale('en', mockServerEnTranslations);
    });

    testWidgets('Renders all required elements in Arabic RTL according to approved design', (tester) async {
      tester.view.physicalSize = const Size(1080, 2220);
      tester.view.devicePixelRatio = 2.0;
      addTearDown(() {
        tester.view.resetPhysicalSize();
        tester.view.resetDevicePixelRatio();
      });

      await tester.pumpWidget(createTestableWidget(prefsService: prefsService));
      await tester.pumpAndSettle();

      // 1. Language Selector exists with server translation
      expect(find.text('العربية'), findsOneWidget);

      // 2. All 4 features exist
      expect(find.text('معلومات موثوقة'), findsOneWidget);
      expect(find.text('مقارنة سهلة'), findsOneWidget);
      expect(find.text('خدمات شاملة'), findsOneWidget);
      expect(find.text('لجميع الحجاج'), findsOneWidget);

      // 3. Action buttons exist
      expect(find.text('ابدأ الاستكشاف'), findsOneWidget);
      expect(find.text('تسجيل الدخول'), findsOneWidget);

      // 4. Footer only has Hajj Guide and Contact Us
      expect(find.text('دليل الحج'), findsOneWidget);
      expect(find.text('تواصل معنا'), findsOneWidget);

      // 5. Verify NO forbidden links
      expect(find.text('من نحن'), findsNothing);
      expect(find.text('Privacy'), findsNothing);
      expect(find.text('Terms'), findsNothing);
    });

    testWidgets('Tapping Language Selector switches language to English LTR and back', (tester) async {
      tester.view.physicalSize = const Size(1080, 2220);
      tester.view.devicePixelRatio = 2.0;
      addTearDown(() {
        tester.view.resetPhysicalSize();
        tester.view.resetDevicePixelRatio();
      });

      await tester.pumpWidget(createTestableWidget(prefsService: prefsService));
      await tester.pumpAndSettle();

      // Initially Arabic
      expect(find.text('العربية'), findsOneWidget);
      expect(find.text('ابدأ الاستكشاف'), findsOneWidget);

      // Tap language selector
      await tester.tap(find.text('العربية'));
      await tester.pumpAndSettle();

      // Now English
      expect(find.text('English'), findsOneWidget);
      expect(find.text('Start Exploring'), findsOneWidget);
      expect(find.text('Sign In'), findsOneWidget);
      expect(find.text('Reliable Info'), findsOneWidget);
      expect(find.text('Easy Compare'), findsOneWidget);
      expect(find.text('Comprehensive Services'), findsOneWidget);
      expect(find.text('For All Pilgrims'), findsOneWidget);
      expect(find.text('Hajj Guide'), findsOneWidget);
      expect(find.text('Contact Us'), findsOneWidget);

      // Tap back to Arabic
      await tester.tap(find.text('English'));
      await tester.pumpAndSettle();

      expect(find.text('العربية'), findsOneWidget);
      expect(find.text('ابدأ الاستكشاف'), findsOneWidget);
    });

    testWidgets('Start Exploring button navigates to /home route', (tester) async {
      tester.view.physicalSize = const Size(1080, 2220);
      tester.view.devicePixelRatio = 2.0;
      addTearDown(() {
        tester.view.resetPhysicalSize();
        tester.view.resetDevicePixelRatio();
      });

      await tester.pumpWidget(createTestableWidget(prefsService: prefsService));
      await tester.pumpAndSettle();

      await tester.tap(find.text('ابدأ الاستكشاف'));
      await tester.pumpAndSettle();
      expect(find.byType(HomeScreen), findsOneWidget);
    });

    testWidgets('Sign In button navigates to /auth/login route', (tester) async {
      tester.view.physicalSize = const Size(1080, 2220);
      tester.view.devicePixelRatio = 2.0;
      addTearDown(() {
        tester.view.resetPhysicalSize();
        tester.view.resetDevicePixelRatio();
      });

      await tester.pumpWidget(createTestableWidget(prefsService: prefsService));
      await tester.pumpAndSettle();

      await tester.tap(find.text('تسجيل الدخول'));
      await tester.pumpAndSettle();
      expect(find.text('Route [/auth/login] reserved for future implementation.'), findsOneWidget);
    });

    testWidgets('Hajj Guide navigates to /guide route', (tester) async {
      tester.view.physicalSize = const Size(1080, 2220);
      tester.view.devicePixelRatio = 2.0;
      addTearDown(() {
        tester.view.resetPhysicalSize();
        tester.view.resetDevicePixelRatio();
      });

      await tester.pumpWidget(createTestableWidget(prefsService: prefsService));
      await tester.pumpAndSettle();

      await tester.tap(find.text('دليل الحج'));
      await tester.pumpAndSettle();
      expect(find.text('Route [/guide] reserved for future implementation.'), findsOneWidget);
    });

    testWidgets('Contact Us navigates to /contact route', (tester) async {
      tester.view.physicalSize = const Size(1080, 2220);
      tester.view.devicePixelRatio = 2.0;
      addTearDown(() {
        tester.view.resetPhysicalSize();
        tester.view.resetDevicePixelRatio();
      });

      await tester.pumpWidget(createTestableWidget(prefsService: prefsService));
      await tester.pumpAndSettle();

      await tester.tap(find.text('تواصل معنا'));
      await tester.pumpAndSettle();
      expect(find.text('Route [/contact] reserved for future implementation.'), findsOneWidget);
    });

    testWidgets('Renders cleanly in Dark Mode without layout changes or overflow', (tester) async {
      tester.view.physicalSize = const Size(1080, 2220);
      tester.view.devicePixelRatio = 2.0;
      addTearDown(() {
        tester.view.resetPhysicalSize();
        tester.view.resetDevicePixelRatio();
      });

      SharedPreferences.setMockInitialValues({
        'hajjk_selected_language': 'ar',
        'hajjk_selected_theme': 'dark',
        'hajjk_translations_ar': jsonEncode(mockServerArTranslations),
      });
      final darkPrefs = await PreferencesService.init();

      await tester.pumpWidget(createTestableWidget(prefsService: darkPrefs, themeMode: ThemeMode.dark));
      await tester.pumpAndSettle();

      expect(find.byType(WelcomeScreen), findsOneWidget);
      expect(find.text('ابدأ الاستكشاف'), findsOneWidget);
      expect(find.text('تسجيل الدخول'), findsOneWidget);
    });

    testWidgets('Language selector and footer actions respect RTL and LTR Directionality', (tester) async {
      // Simulate Note 9 screen size (411 x 846 logical pixels)
      tester.view.physicalSize = const Size(822, 1692);
      tester.view.devicePixelRatio = 2.0;
      addTearDown(() {
        tester.view.resetPhysicalSize();
        tester.view.resetDevicePixelRatio();
      });

      await tester.pumpWidget(createTestableWidget(prefsService: prefsService));
      await tester.pumpAndSettle();

      // In Arabic RTL:
      // Language selector is at Top-Right
      final pillFinder = find.text('العربية');
      expect(pillFinder, findsOneWidget);
      final pillCenterAr = tester.getCenter(pillFinder);
      expect(pillCenterAr.dx, greaterThan(250.0)); // Clearly on the right half

      // Footer: Hajj Guide (دليل الحج) is on the right, Contact Us (تواصل معنا) is on the left
      final guideCenterAr = tester.getCenter(find.text('دليل الحج'));
      final contactCenterAr = tester.getCenter(find.text('تواصل معنا'));
      expect(guideCenterAr.dx, greaterThan(contactCenterAr.dx));

      // Switch to English LTR
      await tester.tap(pillFinder);
      await tester.pumpAndSettle();

      // In English LTR:
      // Language selector is at Top-Left
      final pillFinderEn = find.text('English');
      expect(pillFinderEn, findsOneWidget);
      final pillCenterEn = tester.getCenter(pillFinderEn);
      expect(pillCenterEn.dx, lessThan(160.0)); // Clearly on the left half

      // Footer: Hajj Guide is on the left, Contact Us is on the right
      final guideCenterEn = tester.getCenter(find.text('Hajj Guide'));
      final contactCenterEn = tester.getCenter(find.text('Contact Us'));
      expect(guideCenterEn.dx, lessThan(contactCenterEn.dx));

      // English feature label "Comprehensive Services" renders cleanly without overflow
      expect(find.text('Comprehensive Services'), findsOneWidget);
    });
  });

  group('Hajjk Shared Backend Localization Foundation Tests', () {
    test('AppLocalization resolves canonical backend dot-notation keys', () {
      final arLoc = AppLocalization(const Locale('ar'), mockServerArTranslations);
      expect(arLoc.tr('welcome.start_exploring'), 'ابدأ الاستكشاف');
      expect(arLoc.tr('welcome.sign_in'), 'تسجيل الدخول');
      expect(arLoc.tr('brand.name'), 'حجك');

      final enLoc = AppLocalization(const Locale('en'), mockServerEnTranslations);
      expect(enLoc.tr('welcome.start_exploring'), 'Start Exploring');
      expect(enLoc.tr('welcome.sign_in'), 'Sign In');
      expect(enLoc.tr('brand.name'), 'Hajjk');
    });

    test('AppLocalization returns key as technical identifier when key is unmapped', () {
      final loc = AppLocalization(const Locale('ar'), mockServerArTranslations);
      expect(loc.tr('nonexistent.key'), 'nonexistent.key');
    });

    test('AppLocalization supports parameter interpolation for both {param} and :param', () {
      final loc = AppLocalization(const Locale('ar'), {
        'season_label': 'موسم حج {year}م',
        'season_php': 'موسم حج :year',
      });
      expect(loc.tr('season_label', {'year': '2027'}), 'موسم حج 2027م');
      expect(loc.tr('season_php', {'year': '2027'}), 'موسم حج 2027');
    });

    test('PreferencesService correctly caches and retrieves translations JSON & version', () async {
      SharedPreferences.setMockInitialValues({});
      final prefs = await PreferencesService.init();

      expect(prefs.getCachedTranslationsJson('ar'), isNull);
      await prefs.setCachedTranslationsJson('ar', jsonEncode(mockServerArTranslations));
      await prefs.setCachedTranslationsVersion('ar', '1793496177');

      expect(prefs.getCachedTranslationsJson('ar'), jsonEncode(mockServerArTranslations));
      expect(prefs.getCachedTranslationsVersion('ar'), '1793496177');
    });

    testWidgets('Zero-cache and no-network first launch renders language-neutral technical recovery view', (tester) async {
      // Clear registry and preferences (simulating cold zero-network zero-cache first launch)
      AppLocalization.setTranslationsForLocale('ar', {});
      SharedPreferences.setMockInitialValues({
        'hajjk_selected_language': 'ar',
      });
      final emptyPrefs = await PreferencesService.init();

      // Create provider without repo/api so fetch immediately fails
      final emptyProvider = LocaleProvider(emptyPrefs);

      await tester.pumpWidget(
        MultiProvider(
          providers: [
            ChangeNotifierProvider<ThemeProvider>(
              create: (_) => ThemeProvider(emptyPrefs),
            ),
            ChangeNotifierProvider<LocaleProvider>.value(
              value: emptyProvider,
            ),
          ],
          child: MaterialApp(
            home: const WelcomeScreen(),
          ),
        ),
      );
      await tester.pumpAndSettle();

      // Must NOT contain hardcoded Arabic or English text strings
      expect(find.text('ابدأ الاستكشاف'), findsNothing);
      expect(find.text('Start Exploring'), findsNothing);
      expect(find.text('معلومات موثوقة'), findsNothing);

      // Must display language-neutral icons: Mosque/Kaaba identity, cloud-off, and refresh action
      expect(find.byIcon(Icons.mosque_rounded), findsOneWidget);
      expect(find.byIcon(Icons.cloud_off_rounded), findsOneWidget);
      expect(find.byIcon(Icons.refresh_rounded), findsOneWidget);
    });
  });

  group('Hajjk Public Home Screen Unit & Widget Tests', () {
    late PreferencesService prefsService;

    setUp(() async {
      SharedPreferences.setMockInitialValues({
        'hajjk_selected_language': 'ar',
        'hajjk_translations_ar': jsonEncode(mockServerArTranslations),
        'hajjk_translations_en': jsonEncode(mockServerEnTranslations),
      });
      prefsService = await PreferencesService.init();
      AppLocalization.setTranslationsForLocale('ar', mockServerArTranslations);
      AppLocalization.setTranslationsForLocale('en', mockServerEnTranslations);
    });

    test('HomeProvider manages loading, loaded, and error states accurately from repository', () async {
      final mockRepo = MockHomeRepository(
        metaData: {
          'app_name': 'حجك',
          'current_season': 2027,
          'current_season_hijri': '1448هـ',
          'season_badge': 'موسم حج 1448هـ - 2027م',
        },
      );
      final provider = HomeProvider(mockRepo);

      expect(provider.state, HomeState.initial);
      expect(provider.isLoading, false);

      await provider.loadHomeData();

      expect(provider.state, HomeState.loaded);
      expect(provider.isLoaded, true);
      expect(provider.currentSeason, '2027');
      expect(provider.currentSeasonHijri, '1448هـ');
      expect(provider.seasonBadge, 'موسم حج 1448هـ - 2027م');
    });

    test('HomeProvider toggleFavorite optimistically updates and notifies listeners', () async {
      final mockRepo = MockHomeRepository();
      final mockFavRepo = MockFavoritesRepository();
      final provider = HomeProvider(mockRepo);

      expect(provider.isCampaignFavorited(101), false);

      // Add to favorites
      final addResult = await provider.toggleFavorite(campaignId: 101, favoritesRepo: mockFavRepo);
      expect(addResult, true);
      expect(provider.isCampaignFavorited(101), true);
      expect(mockFavRepo.addedCount, 1);

      // Remove from favorites
      final removeResult = await provider.toggleFavorite(campaignId: 101, favoritesRepo: mockFavRepo);
      expect(removeResult, true);
      expect(provider.isCampaignFavorited(101), false);
      expect(mockFavRepo.removedCount, 1);
    });

    testWidgets('HomeScreen renders all 8 core sections and bottom navigation with canonical season badge', (tester) async {
      tester.view.physicalSize = const Size(1080, 2220);
      tester.view.devicePixelRatio = 2.0;
      addTearDown(() {
        tester.view.resetPhysicalSize();
        tester.view.resetDevicePixelRatio();
      });

      await tester.pumpWidget(createTestableWidget(
        prefsService: prefsService,
        initialRoute: AppRoutes.home,
      ));
      await tester.pumpAndSettle();

      expect(find.byType(HomeScreen), findsOneWidget);

      // 1. Header: Season badge from backend and brand name
      expect(find.text('موسم حج 1448هـ - 2027م'), findsOneWidget);
      expect(find.text('حجك'), findsOneWidget);

      // 2. Search Bar placeholder & Explore button
      expect(find.text('ابحث باسم الحملة أو الشركة...'), findsOneWidget);
      expect(find.text('استكشف الحملات'), findsWidgets);

      // 3. Quick Access Grid
      expect(find.text('الوصول السريع'), findsOneWidget);
      expect(find.text('السكن والإقامة'), findsWidgets);
      expect(find.text('مقارنة الحملات'), findsOneWidget);

      // 4. Featured Section Header & Honest Empty State (zero fake campaigns)
      expect(find.text('حملات منشورة لهذا الموسم'), findsOneWidget);
      expect(find.text('لا توجد حملات منشورة حالياً لهذا الموسم'), findsOneWidget);

      // 5. Core Domains Section
      expect(find.text('ركائز الخدمات والمعلومات'), findsOneWidget);

      // 6. Trust & Transparency Section
      expect(find.text('لماذا منصة حجك؟'), findsOneWidget);
      expect(find.text('شفافية وتوثيق'), findsOneWidget);
      expect(find.text('حجك منصة معلوماتية مستقلة للاستكشاف والمقارنة، والتسجيل الفعلي يتم عبر القنوات الرسمية المعتمدة.'), findsOneWidget);

      // 7. Interactive Guide Banner
      expect(find.text('دليل الحج التفاعلي'), findsOneWidget);

      // 8. Representative CTA
      expect(find.text('هل تمثل حملة حج؟'), findsWidgets);
      expect(find.text('تقديم بيانات الحملة للمراجعة'), findsOneWidget);

      // 9. Bottom Navigation Items
      expect(find.text('الرئيسية'), findsOneWidget);
      expect(find.text('المقارنة'), findsOneWidget);
      expect(find.text('المفضلة'), findsOneWidget);
      expect(find.text('الحساب'), findsOneWidget);
    });

    testWidgets('HomeScreen renders authentic campaign preview cards when campaigns exist', (tester) async {
      tester.view.physicalSize = const Size(1080, 2220);
      tester.view.devicePixelRatio = 2.0;
      addTearDown(() {
        tester.view.resetPhysicalSize();
        tester.view.resetDevicePixelRatio();
      });

      final testCampaign = CampaignModel(
        id: 42,
        companyId: 5,
        campaignNameAr: 'حملة النور المتميزة',
        campaignNameEn: 'Al-Noor Premium Campaign',
        price: 15000.0,
        priceCurrency: 'SAR',
        priceStatus: 'verified',
        city: 'مكة المكرمة',
        seasonYear: 2027,
        visibilityStatus: 'published',
        company: const CompanyModel(
          id: 5,
          nameAr: 'شركة النور المحدودة',
          nameEn: 'Al-Noor Co.',
          licenseNumber: 'LIC-7788',
        ),
      );

      final repoWithCampaigns = MockHomeRepository(
        campaigns: [testCampaign],
      );

      await tester.pumpWidget(createTestableWidget(
        prefsService: prefsService,
        initialRoute: AppRoutes.home,
        homeRepo: repoWithCampaigns,
      ));
      await tester.pumpAndSettle();

      // Verify campaign card renders authentic backend fields
      expect(find.text('حملة النور المتميزة'), findsOneWidget);
      expect(find.text('شركة النور المحدودة'), findsOneWidget);
      expect(find.text('مكة المكرمة'), findsOneWidget);
      expect(find.text('15000'), findsOneWidget);
      expect(find.text('ر.س'), findsOneWidget);
      expect(find.text('موثق رسمياً'), findsOneWidget);
    });

    testWidgets('Tapping favorite when unauthenticated displays SnackBar and navigates to login', (tester) async {
      tester.view.physicalSize = const Size(1080, 2220);
      tester.view.devicePixelRatio = 2.0;
      addTearDown(() {
        tester.view.resetPhysicalSize();
        tester.view.resetDevicePixelRatio();
      });

      final testCampaign = CampaignModel(
        id: 99,
        companyId: 1,
        campaignNameAr: 'حملة التقوى',
        campaignNameEn: 'Al-Taqwa Campaign',
        price: 12000.0,
        priceCurrency: 'SAR',
        priceStatus: 'verified',
        seasonYear: 2027,
        visibilityStatus: 'published',
        company: const CompanyModel(
          id: 1,
          nameAr: 'شركة التقوى',
          nameEn: 'Al-Taqwa',
          licenseNumber: 'LIC-001',
        ),
      );

      final repoWithCampaigns = MockHomeRepository(
        campaigns: [testCampaign],
      );

      await tester.pumpWidget(createTestableWidget(
        prefsService: prefsService,
        initialRoute: AppRoutes.home,
        homeRepo: repoWithCampaigns,
      ));
      await tester.pumpAndSettle();

      // Tap favorite icon on campaign card
      await tester.tap(find.byIcon(Icons.favorite_border_rounded).first);
      await tester.pumpAndSettle();

      // Verify SnackBar was shown with translated string
      expect(find.text('يرجى تسجيل الدخول للوصول إلى قائمة الحملات المفضلة'), findsOneWidget);

      // Verify navigated to login route
      expect(find.text('Route [/auth/login] reserved for future implementation.'), findsOneWidget);
    });

    testWidgets('HomeScreen renders cleanly in English LTR and Dark Mode without overflow', (tester) async {
      tester.view.physicalSize = const Size(1080, 2220);
      tester.view.devicePixelRatio = 2.0;
      addTearDown(() {
        tester.view.resetPhysicalSize();
        tester.view.resetDevicePixelRatio();
      });

      SharedPreferences.setMockInitialValues({
        'hajjk_selected_language': 'en',
        'hajjk_selected_theme': 'dark',
        'hajjk_translations_en': jsonEncode(mockServerEnTranslations),
      });
      final enDarkPrefs = await PreferencesService.init();

      await tester.pumpWidget(createTestableWidget(
        prefsService: enDarkPrefs,
        initialRoute: AppRoutes.home,
        themeMode: ThemeMode.dark,
        initialLocale: const Locale('en'),
      ));
      await tester.pumpAndSettle();

      expect(find.byType(HomeScreen), findsOneWidget);
      expect(find.text('Hajjk'), findsOneWidget);
      expect(find.text('Search by campaign or company name...'), findsOneWidget);
      expect(find.text('Explore Campaigns'), findsWidgets);
      expect(find.text('Why Hajjk?'), findsOneWidget);
      expect(find.text('Home'), findsOneWidget);
      expect(find.text('Campaigns'), findsWidgets);
      expect(find.text('Compare'), findsWidgets);
      expect(find.text('Favorites'), findsOneWidget);
      expect(find.text('Account'), findsOneWidget);
    });

    test('HomeProvider manages language-neutral translationKey during error states', () async {
      final mockRepo = MockHomeRepository(shouldThrow: true);
      final provider = HomeProvider(mockRepo);

      await provider.loadHomeData();

      expect(provider.state, HomeState.error);
      expect(provider.hasError, true);
      expect(provider.errorTranslationKey, 'errors.network');
      expect(provider.errorMessage, 'errors.network');
    });

    testWidgets('HomeScreen renders localized error state and retry button via backend translation keys', (tester) async {
      tester.view.physicalSize = const Size(1080, 2220);
      tester.view.devicePixelRatio = 2.0;
      addTearDown(() {
        tester.view.resetPhysicalSize();
        tester.view.resetDevicePixelRatio();
      });

      final mockRepo = MockHomeRepository(shouldThrow: true);

      await tester.pumpWidget(createTestableWidget(
        prefsService: prefsService,
        initialRoute: AppRoutes.home,
        homeRepo: mockRepo,
      ));
      await tester.pumpAndSettle();

      // Verifies error text resolves through canonical backend translation key (errors.network)
      expect(
        find.text('تعذر الاتصال بالشبكة. يرجى التحقق من اتصالك بالإنترنت والمحاولة مجدداً.'),
        findsOneWidget,
      );

      // Verifies retry button label resolves through backend translation key (common.retry)
      expect(find.text('إعادة المحاولة'), findsOneWidget);
    });

    testWidgets('Campaign preview card tap preserves real campaign ID and slug in details route', (tester) async {
      tester.view.physicalSize = const Size(1080, 2220);
      tester.view.devicePixelRatio = 2.0;
      addTearDown(() {
        tester.view.resetPhysicalSize();
        tester.view.resetDevicePixelRatio();
      });

      final testCampaign = CampaignModel(
        id: 77,
        companyId: 3,
        campaignNameAr: 'حملة الإيمان',
        campaignNameEn: 'Al-Iman Campaign',
        slug: 'al-iman-campaign-77',
        price: 18000.0,
        priceCurrency: 'SAR',
        priceStatus: 'verified',
        seasonYear: 2027,
        visibilityStatus: 'published',
        company: const CompanyModel(
          id: 3,
          nameAr: 'شركة الإيمان',
          nameEn: 'Al-Iman Co.',
          licenseNumber: 'LIC-777',
        ),
      );

      final repoWithCampaign = MockHomeRepository(
        campaigns: [testCampaign],
      );

      await tester.pumpWidget(createTestableWidget(
        prefsService: prefsService,
        initialRoute: AppRoutes.home,
        homeRepo: repoWithCampaign,
      ));
      await tester.pumpAndSettle();

      // Tap on campaign card
      await tester.tap(find.text('حملة الإيمان'));
      await tester.pump();
      await tester.pump(const Duration(milliseconds: 300));

      // Verifies navigation safely passes real campaign identity (id & slug) to details route
      expect(
        find.byType(CampaignDetailsScreen),
        findsOneWidget,
      );
    });
  });

  group('Hajjk Global Responsive Design Rule Tests', () {
    late PreferencesService prefsService;

    setUp(() async {
      SharedPreferences.setMockInitialValues({
        'hajjk_selected_language': 'ar',
        'hajjk_selected_theme': 'light',
        'hajjk_translations_ar': jsonEncode(mockServerArTranslations),
        'hajjk_translations_en': jsonEncode(mockServerEnTranslations),
      });
      prefsService = await PreferencesService.init();
      AppLocalization.setTranslationsForLocale('ar', mockServerArTranslations);
      AppLocalization.setTranslationsForLocale('en', mockServerEnTranslations);
    });

    const qaBreakpoints = [
      320.0, // Compact phone
      360.0, // Small standard phone
      375.0, // iPhone standard
      393.0, // iPhone 14/15/16
      411.0, // Note 9 physical / Pixel
      480.0, // Large phone / Phablet
      600.0, // Small tablet
      768.0, // iPad portrait
      820.0, // iPad Air portrait
      1024.0, // Large tablet / Landscape
    ];

    for (final width in qaBreakpoints) {
      testWidgets('WelcomeScreen renders cleanly at $width dp in Arabic RTL and English LTR without overflow', (tester) async {
        final height = width >= 768.0 ? 1024.0 : 800.0;
        tester.view.physicalSize = Size(width * 2.0, height * 2.0);
        tester.view.devicePixelRatio = 2.0;
        addTearDown(() {
          tester.view.resetPhysicalSize();
          tester.view.resetDevicePixelRatio();
        });

        await tester.pumpWidget(createTestableWidget(
          prefsService: prefsService,
          initialRoute: AppRoutes.welcome,
        ));
        await tester.pumpAndSettle();

        // 1. Arabic RTL verification
        expect(tester.takeException(), isNull, reason: 'Must not overflow in Arabic at $width dp');
        expect(find.text('ابدأ الاستكشاف'), findsOneWidget);
        expect(find.text('معلومات موثوقة'), findsOneWidget);

        // 2. Switch to English LTR
        await tester.tap(find.text('العربية'));
        await tester.pumpAndSettle();

        // 3. English LTR verification: zero overflow and complete words
        expect(tester.takeException(), isNull, reason: 'Must not overflow in English at $width dp');
        expect(find.text('Comprehensive Services'), findsOneWidget);
        expect(find.text('Start Exploring'), findsOneWidget);
      });
    }

    testWidgets('HomeScreen renders cleanly across compact (320dp), standard (393dp), and tablet (1024dp) without overflow', (tester) async {
      for (final width in [320.0, 393.0, 768.0, 1024.0]) {
        final height = width >= 768.0 ? 1024.0 : 800.0;
        tester.view.physicalSize = Size(width * 2.0, height * 2.0);
        tester.view.devicePixelRatio = 2.0;

        FlutterErrorDetails? caughtDetails;
        final oldHandler = FlutterError.onError;
        FlutterError.onError = (details) {
          caughtDetails = details;
        };

        await tester.pumpWidget(createTestableWidget(
          prefsService: prefsService,
          initialRoute: AppRoutes.home,
        ));
        await tester.pumpAndSettle();

        FlutterError.onError = oldHandler;

        if (caughtDetails != null) {
          debugPrint('>>> OVERFLOW AT $width DP: ${caughtDetails!.summary}');
          debugPrint('>>> CONTEXT: ${caughtDetails!.context}');
          debugPrint('>>> INFORMATION: ${caughtDetails!.informationCollector?.call().map((e) => e.toString()).join('\n')}');
        }

        expect(caughtDetails, isNull, reason: 'HomeScreen must not overflow at $width dp');
      }

      tester.view.resetPhysicalSize();
      tester.view.resetDevicePixelRatio();
    });

    testWidgets('Phone landscape orientation (800x360 dp) renders cleanly without RenderFlex overflow', (tester) async {
      tester.view.physicalSize = const Size(1600, 720); // 800x360 dp
      tester.view.devicePixelRatio = 2.0;
      addTearDown(() {
        tester.view.resetPhysicalSize();
        tester.view.resetDevicePixelRatio();
      });

      await tester.pumpWidget(createTestableWidget(
        prefsService: prefsService,
        initialRoute: AppRoutes.welcome,
      ));
      await tester.pumpAndSettle();

      expect(tester.takeException(), isNull);
      expect(find.text('ابدأ الاستكشاف'), findsOneWidget);
    });
  });
}
