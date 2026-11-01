import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import '../constants/app_constants.dart';

/// Secure Storage Service for sensitive credential handling
/// Encrypts auth tokens, refresh tokens, and session metadata.
class SecureStorageService {
  final FlutterSecureStorage _storage;

  SecureStorageService([FlutterSecureStorage? storage])
      : _storage = storage ??
            const FlutterSecureStorage(
              aOptions: AndroidOptions(),
              iOptions: IOSOptions(accessibility: KeychainAccessibility.first_unlock),
            );

  /// Save Auth Token
  Future<void> saveAuthToken(String token) async {
    await _storage.write(key: AppConstants.keyAuthToken, value: token);
  }

  /// Read Auth Token
  Future<String?> getAuthToken() async {
    return await _storage.read(key: AppConstants.keyAuthToken);
  }

  /// Save Refresh Token
  Future<void> saveRefreshToken(String token) async {
    await _storage.write(key: AppConstants.keyRefreshToken, value: token);
  }

  /// Read Refresh Token
  Future<String?> getRefreshToken() async {
    return await _storage.read(key: AppConstants.keyRefreshToken);
  }

  /// Save Serialized User Session JSON
  Future<void> saveUserSession(String userJson) async {
    await _storage.write(key: AppConstants.keyUserSession, value: userJson);
  }

  /// Read Serialized User Session JSON
  Future<String?> getUserSession() async {
    return await _storage.read(key: AppConstants.keyUserSession);
  }

  /// Clear all sensitive session items (on Logout)
  Future<void> clearAuthData() async {
    await _storage.delete(key: AppConstants.keyAuthToken);
    await _storage.delete(key: AppConstants.keyRefreshToken);
    await _storage.delete(key: AppConstants.keyUserSession);
  }
}
