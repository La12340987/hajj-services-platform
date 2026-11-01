import 'dart:convert';
import '../../../core/api/api_client.dart';
import '../../../core/api/api_endpoints.dart';
import '../../../core/errors/app_exception.dart';
import '../../../core/storage/secure_storage_service.dart';
import 'models/user_model.dart';

/// Authentication Repository handling auth lifecycle and persistence
class AuthRepository {
  final ApiClient _apiClient;
  final SecureStorageService _secureStorage;

  AuthRepository({
    ApiClient? apiClient,
    SecureStorageService? secureStorage,
  })  : _apiClient = apiClient ?? ApiClient(),
        _secureStorage = secureStorage ?? SecureStorageService();

  /// Attempt Login with email/phone and password
  /// Note: The backend currently handles auth via Session in web forms.
  /// When mobile auth endpoint /api/v1/auth/login is exposed, this connects directly.
  Future<UserModel> login({
    required String emailOrPhone,
    required String password,
  }) async {
    try {
      final response = await _apiClient.post(
        ApiEndpoints.authLogin,
        body: {
          'login': emailOrPhone,
          'password': password,
        },
      );

      final data = response['data'] as Map<String, dynamic>;
      final user = UserModel.fromJson(data['user'] as Map<String, dynamic>);
      final token = data['token'] as String?;

      if (token != null && token.isNotEmpty) {
        await _secureStorage.saveAuthToken(token);
      }
      await _secureStorage.saveUserSession(jsonEncode(user.toJson()));

      return user;
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Register new Pilgrim or Campaign Representative
  Future<UserModel> register({
    required String fullName,
    required String email,
    required String phone,
    required String password,
    required String passwordConfirmation,
    required String accountType, // 'pilgrim' or 'campaign_representative'
  }) async {
    try {
      final response = await _apiClient.post(
        ApiEndpoints.authRegister,
        body: {
          'full_name': fullName,
          'email': email,
          'phone': phone,
          'password': password,
          'password_confirmation': passwordConfirmation,
          'account_type': accountType,
        },
      );

      final data = response['data'] as Map<String, dynamic>;
      final user = UserModel.fromJson(data['user'] as Map<String, dynamic>);
      final token = data['token'] as String?;

      if (token != null && token.isNotEmpty) {
        await _secureStorage.saveAuthToken(token);
      }
      await _secureStorage.saveUserSession(jsonEncode(user.toJson()));

      return user;
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Restore user session from secure local storage
  Future<UserModel?> getCachedUser() async {
    final sessionString = await _secureStorage.getUserSession();
    if (sessionString == null || sessionString.isEmpty) {
      return null;
    }
    try {
      final map = jsonDecode(sessionString) as Map<String, dynamic>;
      return UserModel.fromJson(map);
    } catch (_) {
      return null;
    }
  }

  /// Logout and clear stored session and token
  Future<void> logout() async {
    try {
      // Best-effort remote notification if endpoint exists
      await _apiClient.post(ApiEndpoints.authLogout);
    } catch (_) {
      // Local clearance proceeds even if remote is unreachable
    } finally {
      await _secureStorage.clearAuthData();
    }
  }

  /// Check if user has an active token
  Future<bool> hasToken() async {
    final token = await _secureStorage.getAuthToken();
    return token != null && token.isNotEmpty;
  }

  /// Fetch fresh authenticated user profile from /api/v1/auth/me
  Future<UserModel> getProfile() async {
    try {
      final response = await _apiClient.get(ApiEndpoints.authMe);
      final data = response['data'] as Map<String, dynamic>;
      final user = UserModel.fromJson(data['user'] as Map<String, dynamic>);
      await _secureStorage.saveUserSession(jsonEncode(user.toJson()));
      return user;
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Update user profile via PUT /api/v1/auth/me
  Future<UserModel> updateProfile({
    required String fullName,
    required String email,
    required String phone,
  }) async {
    try {
      final response = await _apiClient.put(
        ApiEndpoints.authMe,
        body: {
          'full_name': fullName,
          'email': email,
          'phone': phone,
        },
      );
      final data = response['data'] as Map<String, dynamic>;
      final user = UserModel.fromJson(data['user'] as Map<String, dynamic>);
      await _secureStorage.saveUserSession(jsonEncode(user.toJson()));
      return user;
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }
}

