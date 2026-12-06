import '../../../core/api/api_client.dart';
import '../../../core/api/api_endpoints.dart';
import '../../../core/errors/app_exception.dart';
import '../../campaigns/data/models/company_model.dart';
import 'models/campaign_wizard_model.dart';
import 'models/representative_dashboard_model.dart';

/// Repository handling Campaign Representative data and interactions
class RepresentativeRepository {
  final ApiClient _apiClient;

  RepresentativeRepository({ApiClient? apiClient})
      : _apiClient = apiClient ?? ApiClient();

  /// Fetch dashboard metrics, campaigns, activity, and alerts from canonical endpoint
  Future<RepresentativeDashboardData> getDashboardData() async {
    try {
      final response = await _apiClient.get(ApiEndpoints.representativeDashboard);
      final data = response['data'] as Map<String, dynamic>;
      return RepresentativeDashboardData.fromJson(data);
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Fetch paginated representative review-workflow campaigns with filters and real counts
  Future<RepresentativeReviewPageData> getReviewCampaigns({
    String status = 'all',
    String? season,
    String sort = 'updated_desc',
    int page = 1,
    int perPage = 10,
  }) async {
    try {
      final queryParams = <String, String>{
        'status': status,
        'sort': sort,
        'page': page.toString(),
        'per_page': perPage.toString(),
      };
      if (season != null && season.isNotEmpty) {
        queryParams['season'] = season;
      }

      final response = await _apiClient.get(
        ApiEndpoints.representativeReviews,
        queryParameters: queryParams,
      );
      final data = response['data'] as Map<String, dynamic>;
      return RepresentativeReviewPageData.fromJson(data);
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Fetch representative approval and company status
  Future<Map<String, dynamic>> getStatus() async {
    try {
      final response = await _apiClient.get(ApiEndpoints.representativeStatus);
      return response['data'] as Map<String, dynamic>;
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Fetch canonical company record for authenticated representative
  Future<Map<String, dynamic>?> getCompany() async {
    try {
      final response = await _apiClient.get(ApiEndpoints.representativeCompany);
      return response['data'] as Map<String, dynamic>?;
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Save or update representative company record (enforces ONE company per representative)
  Future<Map<String, dynamic>> saveCompany(Map<String, dynamic> body) async {
    try {
      final response = await _apiClient.post(ApiEndpoints.representativeCompany, body: body);
      return response['data'] as Map<String, dynamic>;
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Submit representative company for administrative review
  Future<Map<String, dynamic>> submitCompany() async {
    try {
      final response = await _apiClient.post(ApiEndpoints.representativeCompanySubmit);
      return response['data'] as Map<String, dynamic>;
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  // ========================================================
  // Canonical Historical Season Participations Methods
  // ========================================================

  /// Fetch company's historical season participations and available categories
  Future<Map<String, dynamic>> getParticipations() async {
    try {
      final response = await _apiClient.get(ApiEndpoints.representativeParticipations);
      final data = response['data'];
      if (data is Map<String, dynamic>) {
        final rawList = (data['participations'] as List<dynamic>?) ?? [];
        final items = rawList
            .whereType<Map<String, dynamic>>()
            .map((e) => CompanySeasonParticipationModel.fromJson(e))
            .toList();
        final categories = ((data['categories'] as List<dynamic>?) ?? [])
            .whereType<Map<String, dynamic>>()
            .toList();
        return {
          'participations': items,
          'categories': categories,
        };
      }
      if (data is List<dynamic>) {
        return {
          'participations': data
              .whereType<Map<String, dynamic>>()
              .map((e) => CompanySeasonParticipationModel.fromJson(e))
              .toList(),
          'categories': <Map<String, dynamic>>[],
        };
      }
      return {
        'participations': <CompanySeasonParticipationModel>[],
        'categories': <Map<String, dynamic>>[],
      };
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Create a new unverified historical participation record (draft or submitted for review)
  Future<List<CompanySeasonParticipationModel>> addParticipation(Map<String, dynamic> body) async {
    try {
      final response = await _apiClient.post(ApiEndpoints.representativeParticipations, body: body);
      return _parseParticipationList(response['data']);
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Update an editable (draft / changes_requested) participation record
  Future<List<CompanySeasonParticipationModel>> updateParticipation(int id, Map<String, dynamic> body) async {
    try {
      final response = await _apiClient.put(ApiEndpoints.representativeParticipationItem(id), body: body);
      return _parseParticipationList(response['data']);
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Submit a draft or changes_requested participation record for administrative review
  Future<List<CompanySeasonParticipationModel>> submitParticipation(int id) async {
    try {
      final response = await _apiClient.post(ApiEndpoints.representativeParticipationSubmit(id));
      return _parseParticipationList(response['data']);
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Upload a private supporting proof document for an editable participation record
  Future<List<CompanySeasonParticipationModel>> uploadParticipationDocument({
    required int participationId,
    required List<int> fileBytes,
    required String filename,
  }) async {
    try {
      final response = await _apiClient.postMultipart(
        ApiEndpoints.representativeParticipationDocument(participationId),
        fields: const {},
        fileField: 'document_file',
        fileBytes: fileBytes,
        filename: filename,
      );
      return _parseParticipationList(response['data']);
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Securely download/fetch private supporting document bytes using Bearer auth
  Future<({List<int> bytes, String contentType, String? filename})> downloadParticipationDocument(
    int participationId,
  ) async {
    try {
      return await _apiClient.getBytes(
        ApiEndpoints.representativeParticipationDocument(participationId),
      );
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Remove supporting document from an editable participation record
  Future<List<CompanySeasonParticipationModel>> removeParticipationDocument(
    int participationId,
  ) async {
    try {
      final response = await _apiClient.delete(
        ApiEndpoints.representativeParticipationDocument(participationId),
      );
      return _parseParticipationList(response['data']);
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Delete an unverified, deletable participation record
  Future<List<CompanySeasonParticipationModel>> deleteParticipation(int id) async {
    try {
      final response = await _apiClient.delete(ApiEndpoints.representativeParticipationItem(id));
      return _parseParticipationList(response['data']);
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  List<CompanySeasonParticipationModel> _parseParticipationList(dynamic data) {
    final rawList = data is Map<String, dynamic>
        ? (data['participations'] as List<dynamic>? ?? [])
        : (data is List<dynamic> ? data : <dynamic>[]);
    return rawList
        .whereType<Map<String, dynamic>>()
        .map((e) => CompanySeasonParticipationModel.fromJson(e))
        .toList();
  }

  // ========================================================
  // Canonical 7-Step Campaign Wizard Methods
  // ========================================================

  Future<CampaignWizardModel> _wrapWizardCall(Future<dynamic> Function() call) async {
    try {
      final response = await call();
      final data = response['data'] as Map<String, dynamic>;
      return CampaignWizardModel.fromJson(data);
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Fetch canonical lookups & company status for the wizard
  Future<WizardMetaModel> getWizardMeta() async {
    try {
      final response = await _apiClient.get(ApiEndpoints.representativeCampaignWizardMeta);
      final data = response['data'] as Map<String, dynamic>;
      return WizardMetaModel.fromJson(data);
    } on AppException {
      rethrow;
    } catch (e) {
      throw UnknownException(originalError: e);
    }
  }

  /// Fetch existing campaign wizard state by campaign ID
  Future<CampaignWizardModel> getCampaignWizard(int campaignId) {
    return _wrapWizardCall(
      () => _apiClient.get(ApiEndpoints.representativeCampaignWizard(campaignId)),
    );
  }

  /// Step 1: Create atomic campaign draft
  Future<CampaignWizardModel> createCampaignDraft(Map<String, dynamic> body) {
    return _wrapWizardCall(
      () => _apiClient.post(ApiEndpoints.representativeCampaigns, body: body),
    );
  }

  /// Step 1: Update basic info of an editable draft / changes_requested campaign
  Future<CampaignWizardModel> updateCampaignBasic(int campaignId, Map<String, dynamic> body) {
    return _wrapWizardCall(
      () => _apiClient.put(ApiEndpoints.representativeCampaignBasic(campaignId), body: body),
    );
  }

  /// Upload media (cover, gallery, housing, transportation, meal, service)
  Future<CampaignWizardModel> uploadCampaignMedia({
    required int campaignId,
    required String entityType,
    required int entityId,
    required String mediaRole,
    required List<int> fileBytes,
    required String filename,
    bool setPrimary = true,
  }) {
    return _wrapWizardCall(
      () => _apiClient.postMultipart(
        ApiEndpoints.representativeCampaignMedia(campaignId),
        fields: {
          'entity_type': entityType,
          'entity_id': entityId.toString(),
          'media_role': mediaRole,
          'set_primary': setPrimary ? '1' : '0',
        },
        fileField: 'file',
        fileBytes: fileBytes,
        filename: filename,
      ),
    );
  }

  /// Delete attached media item
  Future<CampaignWizardModel> deleteCampaignMedia(int campaignId, int entityMediaId) {
    return _wrapWizardCall(
      () => _apiClient.delete(ApiEndpoints.representativeCampaignMediaItem(campaignId, entityMediaId)),
    );
  }

  /// Step 2: Add accommodation item
  Future<CampaignWizardModel> addHousing(int campaignId, Map<String, dynamic> body) {
    return _wrapWizardCall(
      () => _apiClient.post(ApiEndpoints.representativeCampaignHousing(campaignId), body: body),
    );
  }

  /// Step 2: Delete accommodation item
  Future<CampaignWizardModel> deleteHousing(int campaignId, int housingId) {
    return _wrapWizardCall(
      () => _apiClient.delete(ApiEndpoints.representativeCampaignHousingItem(campaignId, housingId)),
    );
  }

  /// Step 3: Add transportation route
  Future<CampaignWizardModel> addTransportation(int campaignId, Map<String, dynamic> body) {
    return _wrapWizardCall(
      () => _apiClient.post(ApiEndpoints.representativeCampaignTransportation(campaignId), body: body),
    );
  }

  /// Step 3: Delete transportation route
  Future<CampaignWizardModel> deleteTransportation(int campaignId, int transId) {
    return _wrapWizardCall(
      () => _apiClient.delete(ApiEndpoints.representativeCampaignTransportationItem(campaignId, transId)),
    );
  }

  /// Step 4: Add meal/catering service
  Future<CampaignWizardModel> addMeal(int campaignId, Map<String, dynamic> body) {
    return _wrapWizardCall(
      () => _apiClient.post(ApiEndpoints.representativeCampaignMeals(campaignId), body: body),
    );
  }

  /// Step 4: Delete meal item
  Future<CampaignWizardModel> deleteMeal(int campaignId, int mealId) {
    return _wrapWizardCall(
      () => _apiClient.delete(ApiEndpoints.representativeCampaignMealItem(campaignId, mealId)),
    );
  }

  /// Step 5: Save bulk selected services
  Future<CampaignWizardModel> saveServices(int campaignId, List<int> serviceIds) {
    return _wrapWizardCall(
      () => _apiClient.post(
        ApiEndpoints.representativeCampaignServices(campaignId),
        body: {'service_ids': serviceIds},
      ),
    );
  }

  /// Step 5: Add single service with notes
  Future<CampaignWizardModel> addService(int campaignId, int serviceId, String? detailsAr) {
    return _wrapWizardCall(
      () => _apiClient.post(
        ApiEndpoints.representativeCampaignServices(campaignId),
        body: {
          'service_id': serviceId,
          'details_ar': detailsAr ?? '',
        },
      ),
    );
  }

  /// Step 5: Delete attached service link
  Future<CampaignWizardModel> deleteService(int campaignId, int serviceLinkId) {
    return _wrapWizardCall(
      () => _apiClient.delete(ApiEndpoints.representativeCampaignServiceItem(campaignId, serviceLinkId)),
    );
  }

  /// Step 6: Upload supporting document
  Future<CampaignWizardModel> uploadDocument({
    required int campaignId,
    required String documentType,
    required List<int> fileBytes,
    required String filename,
  }) {
    return _wrapWizardCall(
      () => _apiClient.postMultipart(
        ApiEndpoints.representativeCampaignDocuments(campaignId),
        fields: {'document_type': documentType},
        fileField: 'document_file',
        fileBytes: fileBytes,
        filename: filename,
      ),
    );
  }

  /// Step 6: Delete document
  Future<CampaignWizardModel> deleteDocument(int campaignId, int docId) {
    return _wrapWizardCall(
      () => _apiClient.delete(ApiEndpoints.representativeCampaignDocumentItem(campaignId, docId)),
    );
  }

  /// Step 7: Submit campaign for administrative review (draft / changes_requested -> submitted)
  Future<CampaignWizardModel> submitForReview(int campaignId) {
    return _wrapWizardCall(
      () => _apiClient.post(ApiEndpoints.representativeCampaignSubmit(campaignId)),
    );
  }
}

