import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../features/auth/presentation/controllers/auth_provider.dart';
import '../../features/home/presentation/screens/home_screen.dart';
import '../../features/home/presentation/screens/splash_screen.dart';
import '../../features/home/presentation/screens/welcome_screen.dart';
import '../../features/campaigns/data/models/campaign_model.dart';
import '../../features/campaigns/presentation/screens/campaign_details_screen.dart';
import '../../features/campaigns/presentation/screens/campaigns_screen.dart';
import '../../features/accommodation/presentation/screens/accommodation_screen.dart';
import '../../features/transportation/presentation/screens/transportation_screen.dart';
import '../../features/meals/presentation/screens/meals_screen.dart';
import '../../features/services/presentation/screens/services_screen.dart';
import '../../features/compare/presentation/screens/compare_screen.dart';
import '../../features/favorites/presentation/screens/favorites_screen.dart';
import '../../features/notifications/presentation/screens/notifications_screen.dart';
import '../../features/guide/data/models/guide_article_model.dart';
import '../../features/guide/presentation/screens/guide_article_details_screen.dart';
import '../../features/guide/presentation/screens/hajj_guide_screen.dart';
import '../../features/auth/presentation/screens/login_screen.dart';
import '../../features/auth/presentation/screens/register_screen.dart';
import '../../features/auth/presentation/screens/forgot_password_screen.dart';
import '../../features/profile/presentation/screens/profile_screen.dart';
import '../../features/settings/presentation/screens/settings_screen.dart';
import '../../features/contact/presentation/screens/contact_screen.dart';
import '../../features/representative/presentation/screens/representative_dashboard_screen.dart';
import '../../features/representative/presentation/screens/representative_pending_screen.dart';
import '../../features/representative/presentation/screens/representative_campaigns_screen.dart';
import '../../features/representative/presentation/screens/representative_review_screen.dart';
import '../../features/representative/presentation/screens/representative_account_screen.dart';
import '../../features/representative/presentation/screens/representative_company_screen.dart';
import '../../features/representative/presentation/screens/representative_create_campaign_screen.dart';

/// Centralized Named Route Constants and Router Configuration
class AppRoutes {
  AppRoutes._();

  static const String splash = '/';
  static const String welcome = '/welcome';
  static const String home = '/home';
  static const String campaigns = '/campaigns';
  static const String campaignDetails = '/campaigns/details';
  static const String accommodation = '/accommodation';
  static const String transportation = '/transportation';
  static const String meals = '/meals';
  static const String services = '/services';
  static const String compare = '/compare';
  static const String favorites = '/favorites';
  static const String notifications = '/notifications';
  static const String guide = '/guide';
  static const String guideArticle = '/guide/article';
  static const String profile = '/profile';
  static const String settings = '/settings';
  static const String login = '/auth/login';
  static const String register = '/auth/register';
  static const String forgotPassword = '/auth/forgot-password';
  static const String contact = '/contact';
  static const String representativeDashboard = '/representative/dashboard';
  static const String representativeCampaigns = '/representative/campaigns';
  static const String representativeCreateCampaign = '/representative/campaigns/create';
  static const String representativeReview = '/representative/review';
  static const String representativeAccount = '/representative/account';
  static const String representativeCompany = '/representative/company';
  static const String representativePending = '/representative/pending';

  /// Route generator mapping route names to screens
  static Route<dynamic> onGenerateRoute(RouteSettings settings) {
    switch (settings.name) {
      case splash:
        return MaterialPageRoute(builder: (_) => const SplashScreen());

      case welcome:
        return MaterialPageRoute(builder: (_) => const WelcomeScreen());

      case home:
        return MaterialPageRoute(builder: (_) => const HomeScreen());

      case campaigns:
        return MaterialPageRoute(builder: (_) => const CampaignsScreen());

      case campaignDetails:
        final args = settings.arguments;
        final int campaignId = args is Map
            ? (args['id'] as int? ?? 0)
            : (args is int ? args : 0);
        final String? slug = args is Map ? (args['slug'] as String?) : (args is String ? args : null);
        final CampaignModel? initialCampaign = args is Map ? (args['campaign'] as CampaignModel?) : null;

        return MaterialPageRoute(
          settings: settings,
          builder: (_) => CampaignDetailsScreen(
            campaignId: campaignId,
            slug: slug,
            initialPlaceholder: initialCampaign,
          ),
        );

      case accommodation:
        return MaterialPageRoute(builder: (_) => const AccommodationScreen());

      case transportation:
        return MaterialPageRoute(builder: (_) => const TransportationScreen());

      case meals:
        return MaterialPageRoute(builder: (_) => const MealsScreen());

      case services:
        return MaterialPageRoute(builder: (_) => const ServicesScreen());

      case compare:
        final args = settings.arguments as Map<String, dynamic>?;
        final initialIds = args?['ids'] as List<int>?;
        return MaterialPageRoute(
          builder: (_) => CompareScreen(initialIds: initialIds),
        );

      case favorites:
        return MaterialPageRoute(builder: (_) => const FavoritesScreen());

      case notifications:
        return MaterialPageRoute(builder: (_) => const NotificationsScreen());

      case guide:
        return MaterialPageRoute(
          settings: settings,
          builder: (_) => const HajjGuideScreen(),
        );

      case guideArticle:
        final args = settings.arguments;
        final String slug = args is Map
            ? (args['slug'] as String? ?? '')
            : (args is String ? args : '');
        final GuideArticleModel? initialArticle = args is Map
            ? (args['article'] as GuideArticleModel?)
            : null;

        return MaterialPageRoute(
          settings: settings,
          builder: (_) => GuideArticleDetailsScreen(
            slug: slug,
            initialPlaceholder: initialArticle,
          ),
        );

      case login:
        return MaterialPageRoute(builder: (_) => const LoginScreen());

      case register:
        return MaterialPageRoute(builder: (_) => const RegisterScreen());

      case forgotPassword:
        return MaterialPageRoute(builder: (_) => const ForgotPasswordScreen());

      case profile:
        return MaterialPageRoute(
          settings: settings,
          builder: (context) {
            final auth = Provider.of<AuthProvider?>(context, listen: false);
            final user = auth?.currentUser;
            if (user != null && user.isApprovedRepresentative) {
              return const RepresentativeAccountScreen();
            }
            return const ProfileScreen();
          },
        );

      case AppRoutes.settings:
        return MaterialPageRoute(builder: (_) => const SettingsScreen());

      case contact:
        return MaterialPageRoute(builder: (_) => const ContactScreen());

      case representativeDashboard:
        return MaterialPageRoute(
          settings: settings,
          builder: (_) => const RepresentativeDashboardScreen(),
        );

      case representativeCampaigns:
        return MaterialPageRoute(
          settings: settings,
          builder: (_) => const RepresentativeCampaignsScreen(),
        );

      case representativeCreateCampaign:
        final args = settings.arguments;
        final int? campaignId = args is Map
            ? (args['campaignId'] as int? ?? args['id'] as int?)
            : (args is int ? args : null);
        final int initialStep = args is Map ? (args['initialStep'] as int? ?? 0) : 0;
        return MaterialPageRoute(
          settings: settings,
          builder: (_) => RepresentativeCreateCampaignScreen(
            campaignId: campaignId,
            initialStep: initialStep,
          ),
        );

      case representativeReview:
        return MaterialPageRoute(
          settings: settings,
          builder: (_) => const RepresentativeReviewScreen(),
        );

      case representativeAccount:
        return MaterialPageRoute(
          settings: settings,
          builder: (_) => const RepresentativeAccountScreen(),
        );

      case representativeCompany:
        final args = settings.arguments;
        final Map<String, dynamic>? initialCompany =
            args is Map<String, dynamic> ? args : null;
        return MaterialPageRoute(
          settings: settings,
          builder: (_) => RepresentativeCompanyScreen(
            initialCompany: initialCompany,
          ),
        );

      case representativePending:
        return MaterialPageRoute(
          settings: settings,
          builder: (_) => const RepresentativePendingScreen(),
        );

      default:
        return MaterialPageRoute(
          builder: (_) => Scaffold(
            appBar: AppBar(title: Text(settings.name ?? 'Hajjk')),
            body: Center(
              child: Text(
                'Route [${settings.name}] reserved for future implementation.',
                style: const TextStyle(fontSize: 14),
              ),
            ),
          ),
        );
    }
  }
}
