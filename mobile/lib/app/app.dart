import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:provider/provider.dart';
import '../core/providers/branding_provider.dart';
import '../features/auth/presentation/controllers/auth_provider.dart';
import '../features/representative/presentation/controllers/representative_dashboard_provider.dart';
import 'localization/app_localization.dart';
import 'localization/locale_provider.dart';
import 'routes/app_routes.dart';
import 'theme/app_theme.dart';
import 'theme/theme_provider.dart';

/// Root Application Widget for Hajjk Platform
/// Refreshes canonical platform branding cleanly when application resumes from background.
class HajjkApp extends StatefulWidget {
  const HajjkApp({super.key});

  @override
  State<HajjkApp> createState() => _HajjkAppState();
}

class _HajjkAppState extends State<HajjkApp> with WidgetsBindingObserver {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      Provider.of<BrandingProvider?>(context, listen: false)?.loadBranding();
      final auth = Provider.of<AuthProvider?>(context, listen: false);
      if (auth != null && auth.isAuthenticated) {
        auth.refreshProfile(silent: true);
        if (auth.currentUser?.isRepresentative == true) {
          Provider.of<RepresentativeDashboardProvider?>(context, listen: false)
              ?.refresh();
        }
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final themeProvider = context.watch<ThemeProvider>();
    final localeProvider = context.watch<LocaleProvider>();

    return MaterialApp(
      title: 'حجك',
      debugShowCheckedModeBanner: false,

      // Theme Integration
      theme: AppTheme.lightTheme(localeProvider.languageCode),
      darkTheme: AppTheme.darkTheme(localeProvider.languageCode),
      themeMode: themeProvider.themeMode,

      // Localization Integration (Arabic default, English supported)
      locale: localeProvider.locale,
      supportedLocales: AppLocalization.supportedLocales,
      localizationsDelegates: const [
        AppLocalization.delegate,
        GlobalMaterialLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
      ],

      // Routing
      initialRoute: AppRoutes.splash,
      onGenerateRoute: AppRoutes.onGenerateRoute,
    );
  }
}
