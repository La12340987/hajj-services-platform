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
          'email': emailOrPhone,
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

  /// Register callback on 401 unauthenticated response from ApiClient
  void setOnUnauthorized(void Function() onUnauthorized) {
    _apiClient.onUnauthorized = onUnauthorized;
  }

  /// Clear stored session and token locally without sending remote request (e.g. on 401 expiration)
  Future<void> clearLocalSession() async {
    await _secureStorage.clearAuthData();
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
    String? nationality,
    String? nationalId,
  }) async {
    try {
      final payload = <String, dynamic>{
        'full_name': fullName,
        'email': email,
        'phone': phone,
      };
      if (nationality != null) {
        payload['nationality'] = nationality;
      }
      if (nationalId != null) {
        payload['national_id'] = nationalId;
      }
      final response = await _apiClient.put(
        ApiEndpoints.authMe,
        body: payload,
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

  /// Upload user profile avatar via POST /api/v1/auth/avatar
  Future<UserModel> uploadAvatar({
    required List<int> fileBytes,
    required String filename,
  }) async {
    try {
      final response = await _apiClient.postMultipart(
        ApiEndpoints.authAvatar,
        fileField: 'avatar',
        fileBytes: fileBytes,
        filename: filename,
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

  /// Change user password via POST /api/v1/auth/change-password
  Future<void> changePassword({
    required String currentPassword,
    required String newPassword,
    required String confirmPassword,
  }) async {
    try {
      await _apiClient.post(
        ApiEndpoints.authChangePassword,
        body: {
          'current_password': currentPassword,
          'new_password': newPassword,
          'password_confirmation': confirmPassword,
        },
      );
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Request password recovery via POST /api/v1/auth/forgot-password
  Future<Map<String, dynamic>> requestPasswordReset({required String email}) async {
    try {
      final response = await _apiClient.post(
        ApiEndpoints.authForgotPassword,
        body: {'email': email.trim()},
      );
      final data = response['data'] is Map<String, dynamic>
          ? response['data'] as Map<String, dynamic>
          : <String, dynamic>{};
      return {
        'message': (response['message'] ?? '').toString(),
        'web_reset_url': data['web_reset_url']?.toString(),
        'expires_in_minutes': data['expires_in_minutes'],
      };
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Complete password reset via POST /api/v1/auth/reset-password
  Future<String> resetPassword({
    required String email,
    required String token,
    required String password,
    required String passwordConfirmation,
  }) async {
    try {
      final response = await _apiClient.post(
        ApiEndpoints.authResetPassword,
        body: {
          'email': email.trim(),
          'token': token.trim(),
          'password': password,
          'password_confirmation': passwordConfirmation,
        },
      );
      return (response['message'] ?? '').toString();
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }
}

