import 'package:flutter/material.dart';
import '../../../../core/errors/app_exception.dart';
import '../../data/contact_repository.dart';

/// Presentation state provider for Contact Us inquiries
class ContactProvider extends ChangeNotifier {
  final ContactRepository _repository;

  bool _isSubmitting = false;
  bool _isSuccess = false;
  String? _errorTranslationKey;
  String? _errorMessage;

  ContactProvider(this._repository);

  bool get isSubmitting => _isSubmitting;
  bool get isSuccess => _isSuccess;
  String? get errorTranslationKey => _errorTranslationKey;
  String? get errorMessage => _errorMessage;

  void reset() {
    _isSubmitting = false;
    _isSuccess = false;
    _errorTranslationKey = null;
    _errorMessage = null;
    notifyListeners();
  }

  Future<bool> submitMessage({
    required String name,
    required String email,
    required String subject,
    required String message,
    String? phone,
    String? messageType,
  }) async {
    _isSubmitting = true;
    _isSuccess = false;
    _errorTranslationKey = null;
    _errorMessage = null;
    notifyListeners();

    try {
      // Compose enriched subject with message type if present
      final fullSubject = (messageType != null && messageType.isNotEmpty)
          ? '[$messageType] $subject'
          : subject;

      await _repository.submitContactMessage(
        name: name.trim(),
        email: email.trim(),
        subject: fullSubject.trim(),
        message: message.trim(),
        phone: phone?.trim(),
        messageType: messageType,
      );

      _isSuccess = true;
      _errorTranslationKey = null;
      _errorMessage = null;
      notifyListeners();
      return true;
    } on AppException catch (e) {
      _isSuccess = false;
      _errorTranslationKey = e.translationKey;
      _errorMessage = e.technicalMessage;
      notifyListeners();
      return false;
    } catch (_) {
      _isSuccess = false;
      _errorTranslationKey = 'contact.err_general';
      notifyListeners();
      return false;
    } finally {
      _isSubmitting = false;
      notifyListeners();
    }
  }
}

