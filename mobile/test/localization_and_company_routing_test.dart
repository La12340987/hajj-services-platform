import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:hajjk_mobile/app/localization/app_localization.dart';
import 'package:hajjk_mobile/app/routes/app_routes.dart';
import 'package:hajjk_mobile/features/home/presentation/widgets/home_featured_campaigns_section.dart';
import 'package:hajjk_mobile/features/representative/presentation/screens/representative_company_screen.dart';
import 'package:hajjk_mobile/features/representative/presentation/widgets/representative_quick_actions.dart';

Widget createTestApp(
  Widget home, {
  Route<dynamic>? Function(RouteSettings)? onGenerateRoute,
  Locale locale = const Locale('ar'),
}) {
  return MaterialApp(
    locale: locale,
    supportedLocales: AppLocalization.supportedLocales,
    localizationsDelegates: const [
      AppLocalization.delegate,
      GlobalMaterialLocalizations.delegate,
      GlobalWidgetsLocalizations.delegate,
      GlobalCupertinoLocalizations.delegate,
    ],
    onGenerateRoute: onGenerateRoute,
    home: home,
  );
}

void main() {
  group('1. Localization Resolution & Fallback Tests', () {
    test('Arabic home.empty_featured_title resolves to Arabic text', () {
      final loc = AppLocalization(const Locale('ar'));
      expect(loc.tr('home.empty_featured_title'), 'لا توجد حملات مميزة حاليًا');
    });

    test('Arabic home.empty_featured_desc resolves to Arabic text', () {
      final loc = AppLocalization(const Locale('ar'));
      expect(loc.tr('home.empty_featured_desc'), 'ستظهر هنا الحملات الموثقة والمميزة عند توفرها.');
    });

    test('Arabic navigation.compare resolves to المقارنة', () {
      final loc = AppLocalization(const Locale('ar'));
      expect(loc.tr('navigation.compare'), 'المقارنة');
    });

    test('English home.empty_featured_title resolves correctly', () {
      final loc = AppLocalization(const Locale('en'));
      expect(loc.tr('home.empty_featured_title'), 'No featured campaigns available');
    });

    test('English home.empty_featured_desc resolves correctly', () {
      final loc = AppLocalization(const Locale('en'));
      expect(loc.tr('home.empty_featured_desc'), 'Verified featured campaigns will appear here when available.');
    });

    test('English navigation.compare resolves to Compare', () {
      final loc = AppLocalization(const Locale('en'));
      expect(loc.tr('navigation.compare'), 'Compare');
    });

    testWidgets('Home empty-featured widget never renders raw translation key', (tester) async {
      await tester.pumpWidget(
        createTestApp(
          Scaffold(
            body: HomeFeaturedCampaignsSection(
              campaigns: const [],
              favoriteIds: const {},
              onToggleFavorite: (_) {},
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('home.empty_featured_title'), findsNothing);
      expect(find.text('home.empty_featured_desc'), findsNothing);
      expect(find.text('لا توجد حملات مميزة حاليًا'), findsOneWidget);
      expect(find.text('ستظهر هنا الحملات الموثقة والمميزة عند توفرها.'), findsOneWidget);
    });

    testWidgets('Compare header never renders raw navigation.compare key', (tester) async {
      await tester.pumpWidget(
        createTestApp(
          Builder(
            builder: (context) => Scaffold(
              appBar: AppBar(
                title: Text(context.tr('navigation.compare')),
              ),
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('navigation.compare'), findsNothing);
      expect(find.text('المقارنة'), findsOneWidget);
    });
  });

  group('2. Company Routing & State-Based Workflow Tests', () {
    testWidgets('Representative taps بيانات المنشأة and routes to representativeCompany, NOT Profile', (tester) async {
      String? pushedRoute;

      await tester.pumpWidget(
        createTestApp(
          const Scaffold(
            body: RepresentativeQuickActions(),
          ),
          onGenerateRoute: (settings) {
            pushedRoute = settings.name;
            return MaterialPageRoute(builder: (_) => const Scaffold(body: Text('Target')));
          },
        ),
      );
      await tester.pumpAndSettle();

      // Find the "بيانات المنشأة" chip
      final companyChip = find.text('بيانات المنشأة');
      expect(companyChip, findsOneWidget);

      await tester.tap(companyChip);
      await tester.pumpAndSettle();

      expect(pushedRoute, AppRoutes.representativeCompany);
      expect(pushedRoute, isNot(AppRoutes.profile));
      expect(pushedRoute, isNot(AppRoutes.representativeAccount));
    });

    testWidgets('No canonical company -> opens Company Setup form', (tester) async {
      await tester.pumpWidget(
        createTestApp(
          const RepresentativeCompanyScreen(
            initialCompany: null,
            isFixtureMode: true,
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('تسجيل منشأة جديدة'), findsOneWidget);
      expect(find.byKey(const Key('company_save_draft_btn')), findsOneWidget);
      expect(find.byKey(const Key('company_submit_btn')), findsOneWidget);
    });

    testWidgets('draft status -> opens SAME company record for editing', (tester) async {
      final draftCompany = {
        'id': 101,
        'name_ar': 'شركة مناسك التقوى',
        'name_en': 'Manasik Al Taqwa',
        'commercial_registration_number': '1010998877',
        'license_number': '7788',
        'approval_status': 'draft',
      };

      await tester.pumpWidget(
        createTestApp(
          RepresentativeCompanyScreen(
            initialCompany: draftCompany,
            isFixtureMode: true,
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('مسودة المنشأة'), findsOneWidget);
      expect(find.text('شركة مناسك التقوى'), findsOneWidget);
      expect(find.byKey(const Key('company_save_draft_btn')), findsOneWidget);
      expect(find.byKey(const Key('company_submit_btn')), findsOneWidget);
    });

    testWidgets('submitted status -> opens submitted status card (read-only)', (tester) async {
      final submittedCompany = {
        'id': 102,
        'name_ar': 'شركة وفود الإيمان',
        'name_en': 'Wofood Al Iman',
        'license_number': '8899',
        'approval_status': 'submitted',
      };

      await tester.pumpWidget(
        createTestApp(
          RepresentativeCompanyScreen(
            initialCompany: submittedCompany,
            isFixtureMode: true,
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('تم التقديم — بانتظار المراجعة'), findsOneWidget);
      expect(find.byKey(const Key('company_save_draft_btn')), findsNothing);
      expect(find.byKey(const Key('company_submit_btn')), findsNothing);
      expect(find.text('شركة وفود الإيمان'), findsOneWidget);
    });

    testWidgets('under_review status -> opens under-review status card (read-only)', (tester) async {
      final underReviewCompany = {
        'id': 103,
        'name_ar': 'شركة مسار النور',
        'name_en': 'Masar Al Noor',
        'license_number': '9900',
        'approval_status': 'under_review',
      };

      await tester.pumpWidget(
        createTestApp(
          RepresentativeCompanyScreen(
            initialCompany: underReviewCompany,
            isFixtureMode: true,
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('المنشأة قيد المراجعة الإدارية'), findsOneWidget);
      expect(find.byKey(const Key('company_save_draft_btn')), findsNothing);
      expect(find.text('شركة مسار النور'), findsOneWidget);
    });

    testWidgets('changes_requested status -> opens company edit screen with admin feedback', (tester) async {
      final changesCompany = {
        'id': 104,
        'name_ar': 'شركة ضيوف الحرم',
        'name_en': 'Deyof Al Haram',
        'license_number': '1122',
        'approval_status': 'changes_requested',
        'admin_notes': 'يرجى تصحيح رقم السجل التجاري ليتطابق مع رخصة وزارة الحج.',
      };

      await tester.pumpWidget(
        createTestApp(
          RepresentativeCompanyScreen(
            initialCompany: changesCompany,
            isFixtureMode: true,
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('ملاحظات إدارة منصة حجك / Required Changes'), findsOneWidget);
      expect(find.text('يرجى تصحيح رقم السجل التجاري ليتطابق مع رخصة وزارة الحج.'), findsOneWidget);
      expect(find.byKey(const Key('company_save_draft_btn')), findsOneWidget);
      expect(find.byKey(const Key('company_submit_btn')), findsOneWidget);
      expect(find.text('إعادة التقديم'), findsOneWidget);
    });

    testWidgets('approved status -> opens approved company details / management', (tester) async {
      final approvedCompany = {
        'id': 105,
        'name_ar': 'شركة الهدى المعتمدة',
        'name_en': 'Al Huda Approved',
        'license_number': '5566',
        'approval_status': 'approved',
      };

      await tester.pumpWidget(
        createTestApp(
          RepresentativeCompanyScreen(
            initialCompany: approvedCompany,
            isFixtureMode: true,
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('منشأة معتمدة رسمياً'), findsOneWidget);
      expect(find.text('موثق'), findsOneWidget);
      expect(find.text('شركة الهدى المعتمدة'), findsOneWidget);
      expect(find.byKey(const Key('company_save_draft_btn')), findsNothing);
    });

    testWidgets('rejected status -> opens rejection status card with reason', (tester) async {
      final rejectedCompany = {
        'id': 106,
        'name_ar': 'شركة سابقة ملغاة',
        'name_en': 'Cancelled Co',
        'approval_status': 'rejected',
        'rejection_reason': 'الترخيص المدخل غير مسجل ضمن قائمة شركات الحج المعتمدة لهذا الموسم.',
      };

      await tester.pumpWidget(
        createTestApp(
          RepresentativeCompanyScreen(
            initialCompany: rejectedCompany,
            isFixtureMode: true,
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('تم رفض طلب المنشأة'), findsOneWidget);
      expect(find.text('الترخيص المدخل غير مسجل ضمن قائمة شركات الحج المعتمدة لهذا الموسم.'), findsOneWidget);
    });

    testWidgets('Representative shell remains intact with back button and representative bottom nav', (tester) async {
      bool popped = false;

      await tester.pumpWidget(
        MaterialApp(
          locale: const Locale('ar'),
          supportedLocales: AppLocalization.supportedLocales,
          localizationsDelegates: const [
            AppLocalization.delegate,
            GlobalMaterialLocalizations.delegate,
            GlobalWidgetsLocalizations.delegate,
            GlobalCupertinoLocalizations.delegate,
          ],
          home: Navigator(
            onDidRemovePage: (page) {
              popped = true;
            },
            pages: [
              const MaterialPage(child: Scaffold(body: Text('Dashboard'))),
              const MaterialPage(
                child: RepresentativeCompanyScreen(
                  initialCompany: null,
                  isFixtureMode: true,
                ),
              ),
            ],
          ),
        ),
      );
      await tester.pumpAndSettle();

      // Check Representative Bottom Nav bar presence (key rep_bottom_nav_0)
      expect(find.byKey(const Key('rep_bottom_nav_0')), findsOneWidget);
      expect(find.byKey(const Key('rep_bottom_nav_1')), findsOneWidget);
      expect(find.byKey(const Key('rep_bottom_nav_2')), findsOneWidget);
      expect(find.byKey(const Key('rep_bottom_nav_3')), findsOneWidget);
      expect(find.byKey(const Key('rep_bottom_nav_4')), findsOneWidget);

      // Tap back button
      final backBtn = find.byKey(const Key('company_back_btn'));
      expect(backBtn, findsOneWidget);
      await tester.tap(backBtn);
      await tester.pumpAndSettle();

      expect(popped, isTrue);
    });
  });
}
