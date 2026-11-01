import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:provider/provider.dart';
import 'localization/app_localization.dart';
import 'localization/locale_provider.dart';
import 'routes/app_routes.dart';
import 'theme/app_theme.dart';
import 'theme/theme_provider.dart';

/// Root Application Widget for Hajjk Platform
class HajjkApp extends StatelessWidget {
  const HajjkApp({super.key});

  @override
  Widget build(BuildContext context) {
    final themeProvider = context.watch<ThemeProvider>();
    final localeProvider = context.watch<LocaleProvider>();

    return MaterialApp(
      title: 'حجك | Hajjk',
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

