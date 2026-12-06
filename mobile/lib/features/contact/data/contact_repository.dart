import '../../../core/api/api_client.dart';
import '../../../core/api/api_endpoints.dart';
import '../../../core/errors/app_exception.dart';

/// Contact Inquiries Repository connecting to canonical backend /api/v1/contact
class ContactRepository {
  final ApiClient _apiClient;

  ContactRepository({ApiClient? apiClient}) : _apiClient = apiClient ?? ApiClient();

  /// Submit inquiry or feedback to Hajjk platform
  Future<Map<String, dynamic>> submitContactMessage({
    required String name,
    required String email,
    required String subject,
    required String message,
    String? phone,
    String? messageType,
  }) async {
    try {
      final response = await _apiClient.post(
        ApiEndpoints.contact,
        body: {
          'name': name,
          'email': email,
          'subject': subject,
          'message': message,
          if (phone != null && phone.isNotEmpty) 'phone': phone,
          if (messageType != null && messageType.isNotEmpty) 'message_type': messageType,
        },
      );
      return (response['data'] as Map<String, dynamic>?) ?? {};
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }
}

