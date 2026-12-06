import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:hajjk_mobile/app/routes/app_routes.dart';
import 'package:hajjk_mobile/features/auth/data/models/user_model.dart';
import 'package:hajjk_mobile/features/auth/presentation/controllers/auth_provider.dart';
import 'package:hajjk_mobile/features/auth/data/auth_repository.dart';
import 'package:hajjk_mobile/features/home/presentation/screens/home_screen.dart';
import 'package:hajjk_mobile/features/home/presentation/widgets/home_bottom_nav_bar.dart';
import 'package:hajjk_mobile/features/representative/presentation/widgets/representative_bottom_nav_bar.dart';
import 'package:hajjk_mobile/features/representative/presentation/screens/representative_account_screen.dart';
import 'package:hajjk_mobile/features/representative/presentation/screens/representative_dashboard_screen.dart';
import 'package:hajjk_mobile/features/representative/presentation/screens/representative_pending_screen.dart';
import 'package:hajjk_mobile/features/profile/presentation/screens/profile_screen.dart';

class MockAuthRepository implements AuthRepository {
  UserModel? userToReturn;
  MockAuthRepository({this.userToReturn});

  @override
  Future<UserModel> login({required String emailOrPhone, required String password}) async {
    if (userToReturn != null) return userToReturn!;
    throw Exception('Login failed');
  }

  @override
  Future<UserModel> getProfile() async {
    if (userToReturn != null) return userToReturn!;
    throw Exception('No profile');
  }

  @override
  Future<bool> hasToken() async => userToReturn != null;

  @override
  Future<UserModel?> getCachedUser() async => userToReturn;

  @override
  dynamic noSuchMethod(Invocation invocation) => null;
}

UserModel createTestUser({
  required String roleCode,
  String approvalStatus = 'approved',
}) {
  return UserModel(
    id: 1,
    roleId: roleCode == 'campaign_representative' ? 2 : 1,
    roleCode: roleCode,
    fullName: 'Test User',
    email: 'test@example.com',
    isActive: true,
    approvalStatus: approvalStatus,
  );
}

void main() {
  test('1. Role check helpers correctly identify approved representative vs pending vs pilgrim', () {
    final repApproved = createTestUser(roleCode: 'campaign_representative', approvalStatus: 'approved');
    expect(repApproved.isRepresentative, isTrue);
    expect(repApproved.isApprovedRepresentative, isTrue);
    expect(repApproved.isPilgrim, isFalse);

    final repPending = createTestUser(roleCode: 'campaign_representative', approvalStatus: 'pending_approval');
    expect(repPending.isRepresentative, isTrue);
    expect(repPending.isApprovedRepresentative, isFalse);

    final repRejected = createTestUser(roleCode: 'campaign_representative', approvalStatus: 'rejected');
    expect(repRejected.isRepresentative, isTrue);
    expect(repRejected.isApprovedRepresentative, isFalse);

    final pilgrim = createTestUser(roleCode: 'pilgrim', approvalStatus: 'approved');
    expect(pilgrim.isRepresentative, isFalse);
    expect(pilgrim.isApprovedRepresentative, isFalse);
    expect(pilgrim.isPilgrim, isTrue);
  });

  testWidgets('2. HomeBottomNavBar renders RepresentativeBottomNavBar for approved representatives', (tester) async {
    final repUser = createTestUser(roleCode: 'campaign_representative', approvalStatus: 'approved');
    final mockRepo = MockAuthRepository(userToReturn: repUser);
    final authProvider = AuthProvider(mockRepo);
    await authProvider.login('rep@example.com', 'password');

    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          bottomNavigationBar: HomeBottomNavBar(
            currentIndex: 0,
            authProvider: authProvider,
          ),
        ),
      ),
    );

    // Should render RepresentativeBottomNavBar instead of standard BottomNavigationBar
    expect(find.byType(RepresentativeBottomNavBar), findsOneWidget);
    expect(find.byType(BottomNavigationBar), findsNothing);

    // Representative tabs exist
    expect(find.text('الرئيسية'), findsOneWidget);
    expect(find.text('حملاتي'), findsOneWidget);
    expect(find.text('إنشاء حملة'), findsOneWidget);
    expect(find.text('المراجعة'), findsOneWidget);
    expect(find.text('الحساب'), findsOneWidget);
    // Pilgrim-only tabs do NOT exist
    expect(find.text('المقارنة'), findsNothing);
    expect(find.text('المفضلة'), findsNothing);
  });

  testWidgets('3. HomeBottomNavBar renders standard Pilgrim BottomNavigationBar for pilgrims', (tester) async {
    final pilgrimUser = createTestUser(roleCode: 'pilgrim', approvalStatus: 'approved');
    final mockRepo = MockAuthRepository(userToReturn: pilgrimUser);
    final authProvider = AuthProvider(mockRepo);
    await authProvider.login('pilgrim@example.com', 'password');

    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          bottomNavigationBar: HomeBottomNavBar(
            currentIndex: 0,
            authProvider: authProvider,
          ),
        ),
      ),
    );

    expect(find.byType(RepresentativeBottomNavBar), findsNothing);
    expect(find.byType(BottomNavigationBar), findsOneWidget);
  });

  testWidgets('4. RepresentativeBottomNavBar contains all 5 designated navigation keys', (tester) async {
    await tester.pumpWidget(
      const MaterialApp(
        home: Scaffold(
          bottomNavigationBar: RepresentativeBottomNavBar(
            currentIndex: 0,
          ),
        ),
      ),
    );

    // Verify all 5 tabs exist with correct keys
    expect(find.byKey(const Key('rep_bottom_nav_0')), findsOneWidget);
    expect(find.byKey(const Key('rep_bottom_nav_1')), findsOneWidget);
    expect(find.byKey(const Key('rep_bottom_nav_2')), findsOneWidget);
    expect(find.byKey(const Key('rep_bottom_nav_3')), findsOneWidget);
    expect(find.byKey(const Key('rep_bottom_nav_4')), findsOneWidget);
  });

  testWidgets('5. AppRoutes.profile resolves to RepresentativeAccountScreen for approved representative', (tester) async {
    final repUser = createTestUser(roleCode: 'campaign_representative', approvalStatus: 'approved');
    final mockRepo = MockAuthRepository(userToReturn: repUser);
    final authProvider = AuthProvider(mockRepo);
    await authProvider.login('rep@example.com', 'password');

    await tester.pumpWidget(
      MultiProvider(
        providers: [
          ChangeNotifierProvider<AuthProvider>.value(value: authProvider),
        ],
        child: MaterialApp(
          onGenerateRoute: AppRoutes.onGenerateRoute,
          home: Builder(
            builder: (ctx) => ElevatedButton(
              onPressed: () => Navigator.of(ctx).pushNamed(AppRoutes.profile),
              child: const Text('Go Profile'),
            ),
          ),
        ),
      ),
    );

    await tester.tap(find.text('Go Profile'));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 100));

    expect(find.byType(RepresentativeAccountScreen), findsOneWidget);
    expect(find.byType(RepresentativeBottomNavBar), findsOneWidget);
  });

  testWidgets('6. ProfileScreen redirects to RepresentativeAccountScreen for approved representative', (tester) async {
    final repUser = createTestUser(roleCode: 'campaign_representative', approvalStatus: 'approved');
    final mockRepo = MockAuthRepository(userToReturn: repUser);
    final authProvider = AuthProvider(mockRepo);
    await authProvider.login('rep@example.com', 'password');

    await tester.pumpWidget(
      MultiProvider(
        providers: [
          ChangeNotifierProvider<AuthProvider>.value(value: authProvider),
        ],
        child: const MaterialApp(
          home: ProfileScreen(),
        ),
      ),
    );

    await tester.pump();
    await tester.pump(const Duration(milliseconds: 100));

    expect(find.byType(RepresentativeAccountScreen), findsOneWidget);
    expect(find.byType(RepresentativeBottomNavBar), findsOneWidget);
  });

  testWidgets('7. HomeScreen redirects approved representative to Representative Dashboard', (tester) async {
    final repUser = createTestUser(roleCode: 'campaign_representative', approvalStatus: 'approved');
    final mockRepo = MockAuthRepository(userToReturn: repUser);
    final authProvider = AuthProvider(mockRepo);
    await authProvider.login('rep@example.com', 'password');

    await tester.pumpWidget(
      MultiProvider(
        providers: [
          ChangeNotifierProvider<AuthProvider>.value(value: authProvider),
        ],
        child: MaterialApp(
          initialRoute: AppRoutes.home,
          onGenerateRoute: AppRoutes.onGenerateRoute,
        ),
      ),
    );

    // Initial build shows role-guard redirect scaffold
    await tester.pump();
    // Allow post-frame callback and route replacement transition to settle
    await tester.pump(const Duration(milliseconds: 500));

    expect(find.byType(RepresentativeDashboardScreen), findsOneWidget);
    expect(find.byType(RepresentativeBottomNavBar), findsOneWidget);
    expect(find.byType(HomeScreen), findsNothing);

    // Let any pending splash screen timer elapse
    await tester.pump(const Duration(seconds: 2));
  });

  testWidgets('8. HomeScreen redirects pending representative to Pending Status screen', (tester) async {
    final repPendingUser = createTestUser(roleCode: 'campaign_representative', approvalStatus: 'pending_approval');
    final mockRepo = MockAuthRepository(userToReturn: repPendingUser);
    final authProvider = AuthProvider(mockRepo);
    await authProvider.login('rep@example.com', 'password');

    await tester.pumpWidget(
      MultiProvider(
        providers: [
          ChangeNotifierProvider<AuthProvider>.value(value: authProvider),
        ],
        child: MaterialApp(
          initialRoute: AppRoutes.home,
          onGenerateRoute: AppRoutes.onGenerateRoute,
        ),
      ),
    );

    // Initial build shows role-guard redirect scaffold
    await tester.pump();
    // Allow post-frame callback and route replacement transition to settle
    await tester.pump(const Duration(milliseconds: 500));

    expect(find.byType(RepresentativePendingScreen), findsOneWidget);
    expect(find.byType(HomeScreen), findsNothing);

    // Let any pending splash screen timer elapse
    await tester.pump(const Duration(seconds: 2));
  });

  testWidgets('9. Auth state refresh preserves representative role and shell', (tester) async {
    final repUser = createTestUser(roleCode: 'campaign_representative', approvalStatus: 'approved');
    final mockRepo = MockAuthRepository(userToReturn: repUser);
    final authProvider = AuthProvider(mockRepo);
    await authProvider.login('rep@example.com', 'password');

    await tester.pumpWidget(
      MultiProvider(
        providers: [
          ChangeNotifierProvider<AuthProvider>.value(value: authProvider),
        ],
        child: const MaterialApp(
          home: RepresentativeAccountScreen(),
        ),
      ),
    );

    await tester.pump();
    await tester.pump(const Duration(milliseconds: 100));
    expect(find.byType(RepresentativeAccountScreen), findsOneWidget);

    // Refresh profile silently
    await authProvider.refreshProfile(silent: true);
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 100));

    // User is still approved representative and stays in representative shell
    expect(authProvider.currentUser?.isApprovedRepresentative, isTrue);
    expect(find.byType(RepresentativeAccountScreen), findsOneWidget);
    expect(find.byType(RepresentativeBottomNavBar), findsOneWidget);
    expect(find.byType(HomeBottomNavBar), findsNothing);
  });

  testWidgets('10. Representative bottom nav switches tabs cleanly within representative shell', (tester) async {
    final repUser = createTestUser(roleCode: 'campaign_representative', approvalStatus: 'approved');
    final mockRepo = MockAuthRepository(userToReturn: repUser);
    final authProvider = AuthProvider(mockRepo);
    await authProvider.login('rep@example.com', 'password');

    await tester.pumpWidget(
      MultiProvider(
        providers: [
          ChangeNotifierProvider<AuthProvider>.value(value: authProvider),
        ],
        child: MaterialApp(
          initialRoute: AppRoutes.representativeDashboard,
          onGenerateRoute: AppRoutes.onGenerateRoute,
        ),
      ),
    );

    await tester.pump();
    await tester.pump(const Duration(milliseconds: 100));
    expect(find.byType(RepresentativeDashboardScreen), findsOneWidget);

    // Tab 4: Account (الحساب)
    await tester.tap(find.byKey(const Key('rep_bottom_nav_4')));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 500));
    expect(find.byType(RepresentativeAccountScreen), findsOneWidget);
    expect(find.byType(RepresentativeBottomNavBar), findsOneWidget);

    // Tab 0: Dashboard (الرئيسية)
    await tester.tap(find.byKey(const Key('rep_bottom_nav_0')));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 500));
    expect(find.byType(RepresentativeDashboardScreen), findsOneWidget);
    expect(find.byType(RepresentativeBottomNavBar), findsOneWidget);

    // Pilgrim bottom nav was NEVER rendered
    expect(find.byType(BottomNavigationBar), findsNothing);

    // Let any pending splash screen timer elapse
    await tester.pump(const Duration(seconds: 2));
  });
}
