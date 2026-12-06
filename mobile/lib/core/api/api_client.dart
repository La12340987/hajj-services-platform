import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'package:http/http.dart' as http;
import '../config/api_config.dart';
import '../errors/app_exception.dart';
import '../storage/secure_storage_service.dart';

/// Single, Reusable, Production-Grade API Client for Hajjk Platform
class ApiClient {
  final http.Client _httpClient;
  final SecureStorageService _secureStorage;
  String _activeLanguageCode = 'ar';

  /// Centralized callback triggered when any authenticated request receives HTTP 401
  void Function()? onUnauthorized;
  bool _isNotifyingUnauthorized = false;

  ApiClient({
    http.Client? httpClient,
    SecureStorageService? secureStorage,
    this.onUnauthorized,
  })  : _httpClient = httpClient ?? http.Client(),
        _secureStorage = secureStorage ?? SecureStorageService();

  /// Set the active locale for Accept-Language header
  void updateLanguage(String languageCode) {
    _activeLanguageCode = languageCode;
  }

  /// Build request headers
  Future<Map<String, String>> _buildHeaders({Map<String, String>? extraHeaders}) async {
    final token = await _secureStorage.getAuthToken();
    final headers = <String, String>{
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      'Accept-Language': _activeLanguageCode,
      if (token != null && token.isNotEmpty) 'Authorization': 'Bearer $token',
    };
    if (extraHeaders != null) {
      headers.addAll(extraHeaders);
    }
    return headers;
  }

  /// Resolve URI with optional query params
  Uri _buildUri(String path, [Map<String, dynamic>? queryParameters]) {
    final base = ApiConfig.baseUrl.endsWith('/')
        ? ApiConfig.baseUrl.substring(0, ApiConfig.baseUrl.length - 1)
        : ApiConfig.baseUrl;
    final normalizedPath = path.startsWith('/') ? path : '/$path';
    final fullUrl = '$base$normalizedPath';

    final uri = Uri.parse(fullUrl);
    if (queryParameters == null || queryParameters.isEmpty) {
      return uri;
    }

    final queryMap = <String, String>{};
    queryParameters.forEach((key, value) {
      if (value != null && value.toString().isNotEmpty) {
        queryMap[key] = value.toString();
      }
    });

    return uri.replace(queryParameters: queryMap);
  }

  /// GET Request
  Future<dynamic> get(
    String path, {
    Map<String, dynamic>? queryParameters,
    Map<String, String>? headers,
  }) async {
    return _sendRequest(() async {
      final uri = _buildUri(path, queryParameters);
      final reqHeaders = await _buildHeaders(extraHeaders: headers);
      return await _httpClient.get(uri, headers: reqHeaders).timeout(ApiConfig.requestTimeout);
    });
  }

  /// POST Request
  Future<dynamic> post(
    String path, {
    dynamic body,
    Map<String, dynamic>? queryParameters,
    Map<String, String>? headers,
  }) async {
    return _sendRequest(() async {
      final uri = _buildUri(path, queryParameters);
      final reqHeaders = await _buildHeaders(extraHeaders: headers);
      final encodedBody = body != null ? jsonEncode(body) : null;
      return await _httpClient
          .post(uri, headers: reqHeaders, body: encodedBody)
          .timeout(ApiConfig.requestTimeout);
    });
  }

  /// PUT Request
  Future<dynamic> put(
    String path, {
    dynamic body,
    Map<String, dynamic>? queryParameters,
    Map<String, String>? headers,
  }) async {
    return _sendRequest(() async {
      final uri = _buildUri(path, queryParameters);
      final reqHeaders = await _buildHeaders(extraHeaders: headers);
      final encodedBody = body != null ? jsonEncode(body) : null;
      return await _httpClient
          .put(uri, headers: reqHeaders, body: encodedBody)
          .timeout(ApiConfig.requestTimeout);
    });
  }

  /// DELETE Request
  Future<dynamic> delete(
    String path, {
    dynamic body,
    Map<String, dynamic>? queryParameters,
    Map<String, String>? headers,
  }) async {
    return _sendRequest(() async {
      final uri = _buildUri(path, queryParameters);
      final reqHeaders = await _buildHeaders(extraHeaders: headers);
      final encodedBody = body != null ? jsonEncode(body) : null;
      return await _httpClient
          .delete(uri, headers: reqHeaders, body: encodedBody)
          .timeout(ApiConfig.requestTimeout);
    });
  }

  /// Multipart POST Request for file uploads (e.g. profile avatar)
  Future<dynamic> postMultipart(
    String path, {
    Map<String, String>? fields,
    required String fileField,
    required List<int> fileBytes,
    required String filename,
  }) async {
    try {
      final uri = _buildUri(path);
      final request = http.MultipartRequest('POST', uri);
      final token = await _secureStorage.getAuthToken();
      if (token != null && token.isNotEmpty) {
        request.headers['Authorization'] = 'Bearer $token';
      }
      request.headers['Accept'] = 'application/json';
      request.headers['Accept-Language'] = _activeLanguageCode;

      if (fields != null) {
        request.fields.addAll(fields);
      }

      request.files.add(
        http.MultipartFile.fromBytes(
          fileField,
          fileBytes,
          filename: filename,
        ),
      );

      final streamedResponse = await _httpClient.send(request).timeout(ApiConfig.requestTimeout);
      final response = await http.Response.fromStream(streamedResponse);
      return _handleResponse(response);
    } on SocketException catch (e) {
      throw NetworkUnavailableException(originalError: e);
    } on TimeoutException catch (e) {
      throw RequestTimeoutException(originalError: e);
    } on http.ClientException catch (e) {
      throw NetworkUnavailableException(originalError: e);
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Authenticated Binary GET Request (e.g. private historical participation documents).
  /// Never passes credentials via query parameters; uses Bearer Authorization header only.
  Future<({List<int> bytes, String contentType, String? filename})> getBytes(
    String path, {
    Map<String, dynamic>? queryParameters,
  }) async {
    try {
      final uri = _buildUri(path, queryParameters);
      final reqHeaders = await _buildHeaders(extraHeaders: {
        'Accept': 'application/pdf, image/jpeg, image/png, application/octet-stream, application/json',
      });
      reqHeaders.remove('Content-Type');

      final response = await _httpClient
          .get(uri, headers: reqHeaders)
          .timeout(ApiConfig.requestTimeout);

      if (response.statusCode >= 200 && response.statusCode < 300) {
        final contentType = response.headers['content-type'] ?? 'application/octet-stream';
        String? filename;
        final disposition = response.headers['content-disposition'];
        if (disposition != null) {
          final match = RegExp(r'filename="?([^";]+)"?').firstMatch(disposition);
          if (match != null) {
            filename = match.group(1);
          }
        }
        return (
          bytes: response.bodyBytes,
          contentType: contentType,
          filename: filename,
        );
      }

      // Delegate error status codes to standard JSON error parser
      _handleResponse(response);
      throw UnknownException();
    } on SocketException catch (e) {
      throw NetworkUnavailableException(originalError: e);
    } on TimeoutException catch (e) {
      throw RequestTimeoutException(originalError: e);
    } on http.ClientException catch (e) {
      throw NetworkUnavailableException(originalError: e);
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Internal Dispatcher and Error Normalizer
  Future<dynamic> _sendRequest(Future<http.Response> Function() requestFn) async {
    try {
      final response = await requestFn();
      return _handleResponse(response);
    } on SocketException catch (e) {
      throw NetworkUnavailableException(originalError: e);
    } on TimeoutException catch (e) {
      throw RequestTimeoutException(originalError: e);
    } on http.ClientException catch (e) {
      throw NetworkUnavailableException(originalError: e);
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Parse response and normalize status codes
  dynamic _handleResponse(http.Response response) {
    dynamic decoded;
    try {
      if (response.body.isNotEmpty) {
        decoded = jsonDecode(response.body);
      }
    } catch (_) {
      decoded = null;
    }

    final statusCode = response.statusCode;
    final message = (decoded is Map<String, dynamic>)
        ? (decoded['message'] as String?)
        : null;

    if (statusCode >= 200 && statusCode < 300) {
      return decoded;
    }

    switch (statusCode) {
      case 401:
        _notifyUnauthorized();
        throw UnauthorizedException(
          technicalMessage: message,
          originalError: decoded,
        );
      case 403:
        final lowerMessage = (message ?? '').toLowerCase();
        final isAccountDisabled = lowerMessage.contains('disabled') ||
            lowerMessage.contains('معطل') ||
            lowerMessage.contains('inactive') ||
            lowerMessage.contains('غير نشط');
        throw ForbiddenException(
          translationKey: isAccountDisabled ? 'auth.err_account_disabled' : 'errors.forbidden',
          technicalMessage: message,
          originalError: decoded,
        );
      case 404:
        throw NotFoundException(
          technicalMessage: message,
          originalError: decoded,
        );
      case 422:
        final errors = (decoded is Map<String, dynamic> && decoded['errors'] is Map)
            ? Map<String, dynamic>.from(decoded['errors'] as Map)
            : <String, dynamic>{};
        throw ValidationException(
          errors: errors,
          technicalMessage: message,
          originalError: decoded,
        );
      default:
        if (statusCode >= 500) {
          throw ServerException(
            code: statusCode,
            technicalMessage: message,
            originalError: decoded,
          );
        }
        throw UnknownException(
          technicalMessage: message,
          originalError: decoded,
        );
    }
  }

  /// Triggers centralized onUnauthorized callback safely without repeated execution
  void _notifyUnauthorized() {
    if (_isNotifyingUnauthorized) return;
    _isNotifyingUnauthorized = true;
    try {
      onUnauthorized?.call();
    } finally {
      Future.delayed(const Duration(milliseconds: 500), () {
        _isNotifyingUnauthorized = false;
      });
    }
  }

  /// Redacts sensitive Bearer tokens from headers for safe logging/diagnostics
  static Map<String, String> sanitizeHeadersForLogging(Map<String, String> headers) {
    final sanitized = Map<String, String>.from(headers);
    if (sanitized.containsKey('Authorization')) {
      sanitized['Authorization'] = 'Bearer [REDACTED]';
    }
    return sanitized;
  }

  /// Redacts sensitive authentication tokens and passwords from data payloads for safe logging
  static dynamic sanitizeDataForLogging(dynamic data) {
    if (data is Map<String, dynamic>) {
      final sanitized = Map<String, dynamic>.from(data);
      if (sanitized.containsKey('token')) {
        sanitized['token'] = '[REDACTED]';
      }
      if (sanitized.containsKey('Authorization')) {
        sanitized['Authorization'] = 'Bearer [REDACTED]';
      }
      if (sanitized.containsKey('password')) {
        sanitized['password'] = '[REDACTED]';
      }
      if (sanitized.containsKey('password_confirmation')) {
        sanitized['password_confirmation'] = '[REDACTED]';
      }
      if (sanitized.containsKey('password_confirm')) {
        sanitized['password_confirm'] = '[REDACTED]';
      }
      return sanitized;
    }
    return data;
  }

  void close() {
    _httpClient.close();
  }
}

