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
  static const String authMe = '/auth/me';

  // ========================================================
  // 3. Pilgrim Favorites Endpoints (Authenticated)
  // ========================================================
  static const String favorites = '/favorites';
  static String favoriteItem(int campaignId) => '/favorites/$campaignId';

  // ========================================================
  // 4. Hajj Guide Endpoints (Public CMS)
  // ========================================================
  static const String guideCategories = '/guide/categories';
  static const String guideArticles = '/guide/articles';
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
}
