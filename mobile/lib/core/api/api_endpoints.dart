/// Canonical API Endpoint definitions matching Hajjk backend router
/// (backend: api/v1/index.php)
class ApiEndpoints {
  ApiEndpoints._();

  // ========================================================
  // 1. Foundation & Meta Endpoints
  // ========================================================
  static const String health = '/health';
  static const String metaConfig = '/meta/config';
  static const String translations = '/translations';
  static const String languages = '/languages';

  // ========================================================
  // 2. Authentication & Profile Endpoints
  // ========================================================
  static const String authLogin = '/auth/login';
  static const String authRegister = '/auth/register';
  static const String authLogout = '/auth/logout';
  static const String authForgotPassword = '/auth/forgot-password';
  static const String authResetPassword = '/auth/reset-password';
  static const String authMe = '/auth/me';
  static const String authAvatar = '/auth/avatar';
  static const String authChangePassword = '/auth/change-password';

  // ========================================================
  // 3. Pilgrim Favorites Endpoints (Authenticated)
  // ========================================================
  static const String favorites = '/favorites';
  static String favoriteItem(int campaignId) => '/favorites/$campaignId';

  // ========================================================
  // 3b. Pilgrim Notifications Endpoints (Authenticated)
  // ========================================================
  static const String notifications = '/notifications';
  static const String notificationsUnreadCount = '/notifications/unread-count';
  static const String notificationsReadAll = '/notifications/read-all';
  static String notificationRead(int id) => '/notifications/$id/read';

  // ========================================================
  // 4. Hajj Guide Endpoints (Public CMS)
  // ========================================================
  static const String guideCategories = '/guide/categories';
  static const String guideArticles = '/guide/articles';
  static const String guideFaqs = '/guide/faqs';
  static String guideArticleDetail(String slug) => '/guide/articles/$slug';

  // ========================================================
  // 5. Contact Inquiries Endpoint
  // ========================================================
  static const String contact = '/contact';

  // ========================================================
  // 6. Public Catalog, Comparison & Logistics Endpoints
  // ========================================================
  static const String campaigns = '/campaigns';
  static const String campaignFilters = '/campaigns/filters';
  static String campaignDetails(int id) => '/campaigns/$id';
  static const String campaignsCompare = '/campaigns/compare';
  static const String accommodations = '/accommodations';
  static const String transportation = '/transportation';
  static const String meals = '/meals';
  static const String services = '/services';
  static String campaignServices(int id) => '/campaigns/$id/services';
  static String campaignReviews(int id) => '/campaigns/$id/reviews';
  static String reviewItem(int id) => '/reviews/$id';

  // ========================================================
  // 7. Representative Dashboard & Campaign Wizard Endpoints
  // ========================================================
  static const String representativeDashboard = '/representative/dashboard';
  static const String representativeReviews = '/representative/reviews';
  static const String representativeStatus = '/representative/status';
  static const String representativeCompany = '/representative/company';
  static const String representativeCompanySubmit = '/representative/company/submit';
  static const String representativeParticipations = '/representative/participations';
  static String representativeParticipationItem(int id) => '/representative/participations/$id';
  static String representativeParticipationSubmit(int id) => '/representative/participations/$id/submit';
  static String representativeParticipationDocument(int id) => '/representative/participations/$id/document';
  static const String representativeCampaignWizardMeta = '/representative/campaigns/meta';
  static const String representativeCampaigns = '/representative/campaigns';
  static String representativeCampaignWizard(int id) => '/representative/campaigns/$id/wizard';
  static String representativeCampaignBasic(int id) => '/representative/campaigns/$id/basic';
  static String representativeCampaignMedia(int id) => '/representative/campaigns/$id/media';
  static String representativeCampaignMediaItem(int id, int mediaId) => '/representative/campaigns/$id/media/$mediaId';
  static String representativeCampaignHousing(int id) => '/representative/campaigns/$id/housing';
  static String representativeCampaignHousingItem(int id, int housingId) => '/representative/campaigns/$id/housing/$housingId';
  static String representativeCampaignTransportation(int id) => '/representative/campaigns/$id/transportation';
  static String representativeCampaignTransportationItem(int id, int transId) => '/representative/campaigns/$id/transportation/$transId';
  static String representativeCampaignMeals(int id) => '/representative/campaigns/$id/meals';
  static String representativeCampaignMealItem(int id, int mealId) => '/representative/campaigns/$id/meals/$mealId';
  static String representativeCampaignServices(int id) => '/representative/campaigns/$id/services';
  static String representativeCampaignServiceItem(int id, int linkId) => '/representative/campaigns/$id/services/$linkId';
  static String representativeCampaignDocuments(int id) => '/representative/campaigns/$id/documents';
  static String representativeCampaignDocumentItem(int id, int docId) => '/representative/campaigns/$id/documents/$docId';
  static String representativeCampaignSubmit(int id) => '/representative/campaigns/$id/submit';
}
