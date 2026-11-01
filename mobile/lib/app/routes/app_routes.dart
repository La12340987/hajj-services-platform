import 'package:flutter/material.dart';
import '../../features/home/presentation/screens/home_screen.dart';
import '../../features/home/presentation/screens/splash_screen.dart';
import '../../features/home/presentation/screens/welcome_screen.dart';
import '../../features/campaigns/data/models/campaign_model.dart';
import '../../features/campaigns/presentation/screens/campaign_details_screen.dart';
import '../../features/campaigns/presentation/screens/campaigns_screen.dart';
import '../../features/accommodation/presentation/screens/accommodation_screen.dart';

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
  static const String compare = '/compare';
  static const String favorites = '/favorites';
  static const String guide = '/guide';
  static const String profile = '/profile';
  static const String settings = '/settings';
  static const String login = '/auth/login';
  static const String register = '/auth/register';
  static const String contact = '/contact';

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

      // Reserved future routes (clean placeholder builder preventing compilation errors)
      case transportation:
      case meals:
      case compare:
      case favorites:
      case guide:
      case profile:
      case AppRoutes.settings:
      case login:
      case register:
      case contact:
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
