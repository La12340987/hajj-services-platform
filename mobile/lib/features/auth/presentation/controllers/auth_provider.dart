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

/// Authentication Provider managing user session and state
class AuthProvider extends ChangeNotifier {
  final AuthRepository _repository;

  AuthStatus _status = AuthStatus.initial;
  UserModel? _currentUser;
  String? _errorTranslationKey;

  AuthProvider(this._repository);

  AuthStatus get status => _status;
  UserModel? get currentUser => _currentUser;
  String? get errorTranslationKey => _errorTranslationKey;
  String? get errorMessage => _errorTranslationKey;
  bool get isAuthenticated => _status == AuthStatus.authenticated && _currentUser != null;

  /// Check existing session during app initialization (called by Splash)
  Future<void> checkAuthStatus() async {
    _status = AuthStatus.loading;
    notifyListeners();

    try {
      final user = await _repository.getCachedUser();
      if (user != null) {
        _currentUser = user;
        _status = AuthStatus.authenticated;
      } else {
        _currentUser = null;
        _status = AuthStatus.unauthenticated;
      }
    } catch (_) {
      _currentUser = null;
      _status = AuthStatus.unauthenticated;
    }
    notifyListeners();
  }

  /// Perform Login
  Future<bool> login(String emailOrPhone, String password) async {
    _status = AuthStatus.loading;
    _errorTranslationKey = null;
    notifyListeners();

    try {
      _currentUser = await _repository.login(
        emailOrPhone: emailOrPhone,
        password: password,
      );
      _status = AuthStatus.authenticated;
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

  /// Perform Logout
  Future<void> logout() async {
    await _repository.logout();
    _currentUser = null;
    _status = AuthStatus.unauthenticated;
    notifyListeners();
  }
}

