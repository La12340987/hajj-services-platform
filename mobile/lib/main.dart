import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'app/app.dart';
import 'app/localization/data/localization_repository.dart';
import 'app/localization/locale_provider.dart';
import 'app/theme/theme_provider.dart';
import 'core/api/api_client.dart';
import 'core/storage/preferences_service.dart';
import 'core/storage/secure_storage_service.dart';
import 'features/auth/data/auth_repository.dart';
import 'features/auth/presentation/controllers/auth_provider.dart';
import 'features/campaigns/data/campaign_repository.dart';
import 'features/campaigns/presentation/controllers/campaign_catalog_provider.dart';
import 'features/favorites/data/favorites_repository.dart';
import 'features/guide/data/guide_repository.dart';
import 'features/contact/data/contact_repository.dart';
import 'features/compare/data/compare_repository.dart';
import 'features/services/data/services_repository.dart';
import 'features/home/data/home_repository.dart';
import 'features/home/presentation/controllers/home_provider.dart';
import 'features/accommodation/data/accommodation_repository.dart';
import 'features/accommodation/presentation/controllers/accommodation_provider.dart';

void main() async {
  WidgetsFlutterBinding.ensureInitialized();

  // 1. Initialize persistent storage
  final prefsService = await PreferencesService.init();
  final secureStorage = SecureStorageService();

  // 2. Initialize networking
  final apiClient = ApiClient(secureStorage: secureStorage);
  apiClient.updateLanguage(prefsService.getLanguageCode());

  // 3. Initialize repositories
  final localizationRepository = LocalizationRepository(
    apiClient: apiClient,
    prefs: prefsService,
  );
  final authRepository = AuthRepository(
    apiClient: apiClient,
    secureStorage: secureStorage,
  );
  final campaignRepository = CampaignRepository(apiClient: apiClient);
  final favoritesRepository = FavoritesRepository(apiClient: apiClient);
  final guideRepository = GuideRepository(apiClient: apiClient);
  final contactRepository = ContactRepository(apiClient: apiClient);
  final compareRepository = CompareRepository(apiClient: apiClient);
  final servicesRepository = ServicesRepository(apiClient: apiClient);
  final homeRepository = HomeRepository(apiClient: apiClient);
  final accommodationRepository = AccommodationRepository(apiClient: apiClient);

  // 4. Run application wrapped with centralized foundation providers
  runApp(
    MultiProvider(
      providers: [
        // Storage & Clients
        Provider<PreferencesService>.value(value: prefsService),
        Provider<SecureStorageService>.value(value: secureStorage),
        Provider<ApiClient>.value(value: apiClient),
        Provider<LocalizationRepository>.value(value: localizationRepository),
        Provider<AuthRepository>.value(value: authRepository),
        Provider<CampaignRepository>.value(value: campaignRepository),
        Provider<FavoritesRepository>.value(value: favoritesRepository),
        Provider<GuideRepository>.value(value: guideRepository),
        Provider<ContactRepository>.value(value: contactRepository),
        Provider<CompareRepository>.value(value: compareRepository),
        Provider<ServicesRepository>.value(value: servicesRepository),
        Provider<HomeRepository>.value(value: homeRepository),
        Provider<AccommodationRepository>.value(value: accommodationRepository),

        // Presentation State Providers
        ChangeNotifierProvider<ThemeProvider>(
          create: (_) => ThemeProvider(prefsService),
        ),
        ChangeNotifierProvider<LocaleProvider>(
          create: (_) => LocaleProvider(
            prefsService,
            localizationRepo: localizationRepository,
            apiClient: apiClient,
          ),
        ),
        ChangeNotifierProvider<AuthProvider>(
          create: (_) => AuthProvider(authRepository),
        ),
        ChangeNotifierProvider<HomeProvider>(
          create: (_) => HomeProvider(homeRepository),
        ),
        ChangeNotifierProvider<CampaignCatalogProvider>(
          create: (_) => CampaignCatalogProvider(campaignRepository),
        ),
        ChangeNotifierProvider<AccommodationProvider>(
          create: (_) => AccommodationProvider(accommodationRepository),
        ),
      ],
      child: const HajjkApp(),
    ),
  );
}
