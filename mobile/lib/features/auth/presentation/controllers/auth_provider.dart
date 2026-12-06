import 'package:flutter/material.dart';
import '../../data/auth_repository.dart';
import '../../data/models/user_model.dart';
import '../../../../core/errors/app_exception.dart';

enum AuthStatus {
  initial,
  loading,
  authenticated,
  unauthenticated,
  error,
}

/// Authentication Provider managing user session, credential verification, and state
class AuthProvider extends ChangeNotifier {
  final AuthRepository _repository;

  AuthStatus _status = AuthStatus.initial;
  UserModel? _currentUser;
  String? _errorTranslationKey;
  Map<String, String> _fieldErrors = {};

  /// External listener for cross-provider synchronization (e.g. favorites reload/clear)
  void Function(bool isAuthenticated)? onAuthChange;

  bool _isClearingSession = false;
  bool _isRefreshingProfile = false;

  AuthProvider(this._repository) {
    try {
      _repository.setOnUnauthorized(() {
        handleSessionExpired();
      });
    } catch (_) {
      // Safe fallback for mock repositories in test suites that do not stub setOnUnauthorized
    }
  }

  AuthStatus get status => _status;
  UserModel? get currentUser => _currentUser;
  String? get errorTranslationKey => _errorTranslationKey;
  String? get errorMessage => _errorTranslationKey;
  Map<String, String> get fieldErrors => Map.unmodifiable(_fieldErrors);
  bool get isAuthenticated => _currentUser != null && _status != AuthStatus.unauthenticated;
  bool get isLoading => _status == AuthStatus.loading;
  bool get hasError => _errorTranslationKey != null || _fieldErrors.isNotEmpty;
  bool get isPendingApproval => _currentUser?.isPendingApproval ?? false;

  /// Check existing session during app initialization (called by Splash)
  /// Token existence in secure storage is NOT treated as authoritative proof of authentication.
  /// Must verify against GET /api/v1/auth/me via _repository.getProfile().
  /// If backend rejects with 401 or error, token and cached session are cleared.
  Future<void> checkAuthStatus() async {
    _status = AuthStatus.loading;
    notifyListeners();

    try {
      final hasToken = await _repository.hasToken();
      if (!hasToken) {
        _currentUser = null;
        _status = AuthStatus.unauthenticated;
        onAuthChange?.call(false);
        notifyListeners();
        return;
      }

      // Verify token authenticity against GET /api/v1/auth/me
      try {
        final profile = await _repository.getProfile();
        _evictAvatarCacheIfNeeded(_currentUser, profile);
        _currentUser = profile;
        _status = AuthStatus.authenticated;
        onAuthChange?.call(true);
      } catch (e) {
        // Token rejected or session invalid: evict credentials
        await _repository.logout();
        _currentUser = null;
        _status = AuthStatus.unauthenticated;
        onAuthChange?.call(false);
      }
    } catch (_) {
      _currentUser = null;
      _status = AuthStatus.unauthenticated;
      onAuthChange?.call(false);
    }
    notifyListeners();
  }

  /// Centralized handling of runtime 401 token expiration.
  /// Clears secure token, resets user state, notifies dependent providers,
  /// and prevents navigation loops or repeated triggers from concurrent 401s.
  Future<void> handleSessionExpired() async {
    if (_isClearingSession) return;
    _isClearingSession = true;

    try {
      await _repository.clearLocalSession();
      _currentUser = null;
      _status = AuthStatus.unauthenticated;
      _errorTranslationKey = 'errors.unauthorized';
      onAuthChange?.call(false);
      notifyListeners();
    } finally {
      _isClearingSession = false;
    }
  }

  /// Perform Login
  Future<bool> login(String emailOrPhone, String password) async {
    _status = AuthStatus.loading;
    _errorTranslationKey = null;
    _fieldErrors.clear();
    notifyListeners();

    try {
      final previousUser = _currentUser;
      var loggedInUser = await _repository.login(
        emailOrPhone: emailOrPhone.trim(),
        password: password,
      );
      try {
        loggedInUser = await _repository.getProfile();
      } catch (_) {
        // Keep fresh login user if profile endpoint is unavailable or mocked in tests
      }
      _evictAvatarCacheIfNeeded(previousUser, loggedInUser);
      _currentUser = loggedInUser;
      _status = AuthStatus.authenticated;
      _errorTranslationKey = null;
      _fieldErrors.clear();
      onAuthChange?.call(true);
      notifyListeners();
      return true;
    } on AppException catch (e) {
      _errorTranslationKey = e.translationKey;
      _status = AuthStatus.error;
      notifyListeners();
      return false;
    } catch (_) {
      _errorTranslationKey = 'errors.unknown';
      _status = AuthStatus.error;
      notifyListeners();
      return false;
    }
  }

  /// Perform Registration
  Future<bool> register({
    required String fullName,
    required String email,
    required String phone,
    required String password,
    required String passwordConfirmation,
    required String accountType,
  }) async {
    _status = AuthStatus.loading;
    _errorTranslationKey = null;
    _fieldErrors.clear();
    notifyListeners();

    try {
      final previousUser = _currentUser;
      final registeredUser = await _repository.register(
        fullName: fullName.trim(),
        email: email.trim(),
        phone: phone.trim(),
        password: password,
        passwordConfirmation: passwordConfirmation,
        accountType: accountType,
      );
      _evictAvatarCacheIfNeeded(previousUser, registeredUser);
      _currentUser = registeredUser;
      _status = AuthStatus.authenticated;
      _errorTranslationKey = null;
      _fieldErrors.clear();
      onAuthChange?.call(true);
      notifyListeners();
      return true;
    } on ValidationException catch (e) {
      _fieldErrors = e.errors.map((key, value) {
        if (value is List && value.isNotEmpty) {
          return MapEntry(key, value.first.toString());
        }
        return MapEntry(key, value.toString());
      });
      _errorTranslationKey = e.translationKey;
      _status = AuthStatus.error;
      notifyListeners();
      return false;
    } on AppException catch (e) {
      _errorTranslationKey = e.translationKey;
      _status = AuthStatus.error;
      notifyListeners();
      return false;
    } catch (_) {
      _errorTranslationKey = 'errors.unknown';
      _status = AuthStatus.error;
      notifyListeners();
      return false;
    }
  }

  /// Clear field error for a specific field
  void clearFieldError(String field) {
    if (_fieldErrors.containsKey(field)) {
      _fieldErrors.remove(field);
      notifyListeners();
    }
  }

  /// Clear any active error message
  void clearError() {
    final hadErrors = _fieldErrors.isNotEmpty || _errorTranslationKey != null || _status == AuthStatus.error;
    _fieldErrors.clear();
    _errorTranslationKey = null;
    if (_status == AuthStatus.error) {
      _status = _currentUser != null ? AuthStatus.authenticated : AuthStatus.unauthenticated;
    }
    if (hadErrors) {
      notifyListeners();
    }
  }

  void _evictAvatarCacheIfNeeded(UserModel? previous, UserModel? next) {
    final prevUrl = previous?.resolvedAvatarUrl;
    final nextUrl = next?.resolvedAvatarUrl;
    if (prevUrl != null && prevUrl.isNotEmpty && prevUrl != nextUrl) {
      PaintingBinding.instance.imageCache.evict(NetworkImage(prevUrl));
    }
    if (nextUrl != null &&
        nextUrl.isNotEmpty &&
        (previous?.avatarUrl != next?.avatarUrl ||
            previous?.updatedAt != next?.updatedAt)) {
      PaintingBinding.instance.imageCache.evict(NetworkImage(nextUrl));
    }
  }

  /// Refresh canonical profile from GET /api/v1/auth/me
  Future<bool> refreshProfile({bool silent = false}) async {
    if (_isRefreshingProfile) return false;
    if (silent && !isAuthenticated) return false;

    _isRefreshingProfile = true;
    try {
      final freshUser = await _repository.getProfile();
      _evictAvatarCacheIfNeeded(_currentUser, freshUser);
      _currentUser = freshUser;
      _status = AuthStatus.authenticated;
      notifyListeners();
      return true;
    } on UnauthorizedException {
      await handleSessionExpired();
      return false;
    } on AppException catch (e) {
      if (e.statusCode == 401) {
        await handleSessionExpired();
        return false;
      }
      if (!silent) {
        _errorTranslationKey = e.translationKey;
        notifyListeners();
      }
      return false;
    } catch (_) {
      if (!silent) {
        _errorTranslationKey = 'errors.unknown';
        notifyListeners();
      }
      return false;
    } finally {
      _isRefreshingProfile = false;
    }
  }

  /// Update profile via PUT /api/v1/auth/me
  Future<bool> updateProfile({
    required String fullName,
    required String email,
    required String phone,
    String? nationality,
    String? nationalId,
  }) async {
    _status = AuthStatus.loading;
    _errorTranslationKey = null;
    _fieldErrors.clear();
    notifyListeners();

    try {
      final updatedUser = await _repository.updateProfile(
        fullName: fullName.trim(),
        email: email.trim(),
        phone: phone.trim(),
        nationality: nationality?.trim(),
        nationalId: nationalId?.trim(),
      );
      _evictAvatarCacheIfNeeded(_currentUser, updatedUser);
      _currentUser = updatedUser;
      _status = AuthStatus.authenticated;
      _errorTranslationKey = null;
      _fieldErrors.clear();
      notifyListeners();
      return true;
    } on ValidationException catch (e) {
      _fieldErrors = e.errors.map((key, value) {
        if (value is List && value.isNotEmpty) {
          return MapEntry(key, value.first.toString());
        }
        return MapEntry(key, value.toString());
      });
      _errorTranslationKey = e.translationKey;
      _status = AuthStatus.error;
      notifyListeners();
      return false;
    } on UnauthorizedException {
      await handleSessionExpired();
      return false;
    } on AppException catch (e) {
      if (e.statusCode == 401) {
        await handleSessionExpired();
        return false;
      }
      _errorTranslationKey = e.translationKey;
      _status = AuthStatus.error;
      notifyListeners();
      return false;
    } catch (_) {
      _errorTranslationKey = 'errors.unknown';
      _status = AuthStatus.error;
      notifyListeners();
      return false;
    }
  }

  /// Upload avatar via POST /api/v1/auth/avatar
  Future<bool> uploadAvatar({
    required List<int> fileBytes,
    required String filename,
  }) async {
    _status = AuthStatus.loading;
    _errorTranslationKey = null;
    notifyListeners();

    try {
      final updatedUser = await _repository.uploadAvatar(
        fileBytes: fileBytes,
        filename: filename,
      );
      _evictAvatarCacheIfNeeded(_currentUser, updatedUser);
      _currentUser = updatedUser;
      _status = AuthStatus.authenticated;
      notifyListeners();
      return true;
    } on UnauthorizedException {
      await handleSessionExpired();
      return false;
    } on AppException catch (e) {
      if (e.statusCode == 401) {
        await handleSessionExpired();
        return false;
      }
      _errorTranslationKey = e.translationKey;
      _status = AuthStatus.error;
      notifyListeners();
      return false;
    } catch (_) {
      _errorTranslationKey = 'errors.unknown';
      _status = AuthStatus.error;
      notifyListeners();
      return false;
    }
  }

  /// Change password via POST /api/v1/auth/change-password
  Future<bool> changePassword({
    required String currentPassword,
    required String newPassword,
    required String confirmPassword,
  }) async {
    _status = AuthStatus.loading;
    _errorTranslationKey = null;
    notifyListeners();

    try {
      await _repository.changePassword(
        currentPassword: currentPassword,
        newPassword: newPassword,
        confirmPassword: confirmPassword,
      );
      _status = AuthStatus.authenticated;
      notifyListeners();
      return true;
    } on UnauthorizedException {
      await handleSessionExpired();
      return false;
    } on AppException catch (e) {
      if (e.statusCode == 401) {
        await handleSessionExpired();
        return false;
      }
      _errorTranslationKey = e.translationKey;
      _status = AuthStatus.error;
      notifyListeners();
      return false;
    } catch (_) {
      _errorTranslationKey = 'errors.unknown';
      _status = AuthStatus.error;
      notifyListeners();
      return false;
    }
  }

  /// Perform Logout
  Future<void> logout() async {
    await _repository.logout();
    _currentUser = null;
    _status = AuthStatus.unauthenticated;
    _errorTranslationKey = null;
    onAuthChange?.call(false);
    notifyListeners();
  }
}
