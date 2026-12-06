/// Base Normalized Application Exception for Hajjk Platform
/// Language-neutral: stores canonical backend translation key and status code.
/// Never stores localized Arabic or English strings.
abstract class AppException implements Exception {
  final String translationKey;
  final int? statusCode;
  final dynamic originalError;
  final String? technicalMessage;

  const AppException({
    required this.translationKey,
    this.statusCode,
    this.originalError,
    this.technicalMessage,
  });

  String get message => technicalMessage ?? '';

  @override
  String toString() => 'AppException(key: $translationKey, statusCode: $statusCode, technicalMessage: $technicalMessage)';
}

/// No internet connection or host unreachable
class NetworkUnavailableException extends AppException {
  const NetworkUnavailableException({super.technicalMessage, super.originalError})
      : super(
          translationKey: 'errors.network',
          statusCode: null,
        );
}

/// Request timed out
class RequestTimeoutException extends AppException {
  const RequestTimeoutException({super.technicalMessage, super.originalError})
      : super(
          translationKey: 'errors.timeout',
          statusCode: 408,
        );
}

/// 401 Unauthorized / Token expired
class UnauthorizedException extends AppException {
  const UnauthorizedException({String? translationKey, super.technicalMessage, super.originalError})
      : super(
          translationKey: translationKey ?? 'errors.unauthorized',
          statusCode: 401,
        );
}

/// 403 Forbidden / Access denied
class ForbiddenException extends AppException {
  const ForbiddenException({String? translationKey, super.technicalMessage, super.originalError})
      : super(
          translationKey: translationKey ?? 'errors.forbidden',
          statusCode: 403,
        );
}

/// 404 Not Found
class NotFoundException extends AppException {
  const NotFoundException({String? translationKey, super.technicalMessage, super.originalError})
      : super(
          translationKey: translationKey ?? 'errors.not_found',
          statusCode: 404,
        );
}

/// 422 Validation Error
class ValidationException extends AppException {
  final Map<String, dynamic> errors;

  const ValidationException({
    required this.errors,
    String? translationKey,
    super.technicalMessage,
    super.originalError,
  }) : super(
          translationKey: translationKey ?? 'errors.validation',
          statusCode: 422,
        );
}

/// 500+ Server Error
class ServerException extends AppException {
  const ServerException({String? translationKey, int? code, super.technicalMessage, super.originalError})
      : super(
          translationKey: translationKey ?? 'errors.server',
          statusCode: code ?? 500,
        );
}

/// Unknown / Unexpected Error
class UnknownException extends AppException {
  const UnknownException({String? translationKey, super.technicalMessage, super.originalError})
      : super(
          translationKey: translationKey ?? 'errors.unknown',
          statusCode: null,
        );
}
