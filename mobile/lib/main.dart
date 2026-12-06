import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'app/app.dart';
import 'app/localization/data/localization_repository.dart';
import 'app/localization/locale_provider.dart';
import 'app/theme/theme_provider.dart';
import 'core/api/api_client.dart';
import 'core/providers/branding_provider.dart';
import 'core/storage/preferences_service.dart';
import 'core/storage/secure_storage_service.dart';
import 'features/auth/data/auth_repository.dart';
import 'features/auth/presentation/controllers/auth_provider.dart';
import 'features/campaigns/data/campaign_repository.dart';
import 'features/campaigns/presentation/controllers/campaign_catalog_provider.dart';
import 'features/favorites/data/favorites_repository.dart';
import 'features/favorites/presentation/controllers/favorites_provider.dart';
import 'features/guide/data/guide_repository.dart';
import 'features/guide/presentation/controllers/guide_provider.dart';
import 'features/contact/data/contact_repository.dart';
import 'features/contact/presentation/controllers/contact_provider.dart';
import 'features/compare/data/compare_repository.dart';
import 'features/compare/presentation/controllers/compare_provider.dart';
import 'features/services/data/services_repository.dart';
import 'features/home/data/home_repository.dart';
import 'features/home/presentation/controllers/home_provider.dart';
import 'features/accommodation/data/accommodation_repository.dart';
import 'features/accommodation/presentation/controllers/accommodation_provider.dart';
import 'features/transportation/data/transportation_repository.dart';
import 'features/transportation/presentation/controllers/transportation_provider.dart';
import 'features/meals/data/meals_repository.dart';
import 'features/meals/presentation/controllers/meals_provider.dart';
import 'features/services/presentation/controllers/services_provider.dart';
import 'features/notifications/data/notifications_repository.dart';
import 'features/notifications/presentation/controllers/notifications_provider.dart';
import 'features/representative/data/representative_repository.dart';
import 'features/representative/presentation/controllers/representative_dashboard_provider.dart';
import 'features/representative/presentation/controllers/representative_review_provider.dart';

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
  final transportationRepository = TransportationRepository(apiClient: apiClient);
  final mealsRepository = MealsRepository(apiClient: apiClient);
  final notificationsRepository = NotificationsRepository(apiClient: apiClient);
  final representativeRepository = RepresentativeRepository(apiClient: apiClient);

  // 4. Initialize interconnected presentation providers
  final brandingProvider = BrandingProvider(apiClient: apiClient);
  brandingProvider.loadBranding();
  final authProvider = AuthProvider(authRepository);
  final favoritesProvider = FavoritesProvider(favoritesRepository);
  final notificationsProvider = NotificationsProvider(notificationsRepository);
  final representativeDashboardProvider = RepresentativeDashboardProvider(repository: representativeRepository);
  final representativeReviewProvider = RepresentativeReviewProvider(repository: representativeRepository);
  final homeProvider = HomeProvider(homeRepository);
  homeProvider.attachFavoritesProvider(favoritesProvider);
  homeProvider.onMetaConfigUpdated = brandingProvider.applyMetaConfig;

  // Cross-provider synchronization for seamless login/logout/401 transitions
  authProvider.onAuthChange = (isAuthenticated) {
    if (isAuthenticated) {
      favoritesProvider.loadFavorites(isRefresh: true);
      notificationsProvider.init(isAuthenticated: true);
      if (authProvider.currentUser?.isApprovedRepresentative == true) {
        representativeDashboardProvider.loadDashboard();
      }
    } else {
      favoritesProvider.clear();
      notificationsProvider.clear();
      representativeDashboardProvider.reset();
      representativeReviewProvider.reset();
    }
  };

  // 5. Run application wrapped with centralized foundation providers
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
        Provider<TransportationRepository>.value(value: transportationRepository),
        Provider<MealsRepository>.value(value: mealsRepository),
        Provider<NotificationsRepository>.value(value: notificationsRepository),
        Provider<RepresentativeRepository>.value(value: representativeRepository),

        // Presentation State Providers
        ChangeNotifierProvider<BrandingProvider>.value(
          value: brandingProvider,
        ),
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
        ChangeNotifierProvider<AuthProvider>.value(
          value: authProvider,
        ),
        ChangeNotifierProvider<HomeProvider>.value(
          value: homeProvider,
        ),
        ChangeNotifierProvider<CampaignCatalogProvider>(
          create: (_) => CampaignCatalogProvider(campaignRepository),
        ),
        ChangeNotifierProvider<AccommodationProvider>(
          create: (_) => AccommodationProvider(accommodationRepository),
        ),
        ChangeNotifierProvider<TransportationProvider>(
          create: (_) => TransportationProvider(transportationRepository),
        ),
        ChangeNotifierProvider<MealsProvider>(
          create: (_) => MealsProvider(mealsRepository),
        ),
        ChangeNotifierProvider<ServicesProvider>(
          create: (_) => ServicesProvider(servicesRepository),
        ),
        ChangeNotifierProvider<CompareProvider>(
          create: (_) => CompareProvider(compareRepository),
        ),
        ChangeNotifierProvider<FavoritesProvider>.value(
          value: favoritesProvider,
        ),
        ChangeNotifierProvider<NotificationsProvider>.value(
          value: notificationsProvider,
        ),
        ChangeNotifierProvider<RepresentativeDashboardProvider>.value(
          value: representativeDashboardProvider,
        ),
        ChangeNotifierProvider<RepresentativeReviewProvider>.value(
          value: representativeReviewProvider,
        ),
        ChangeNotifierProvider<GuideProvider>(
          create: (_) => GuideProvider(guideRepository),
        ),
        ChangeNotifierProvider<ContactProvider>(
          create: (_) => ContactProvider(contactRepository),
        ),
      ],
      child: const HajjkApp(),
    ),
  );
}
