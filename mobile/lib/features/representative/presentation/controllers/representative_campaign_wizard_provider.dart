import 'package:flutter/material.dart';
import '../../../../core/errors/app_exception.dart';
import '../../data/models/campaign_wizard_model.dart';
import '../../data/representative_repository.dart';

/// Controller for the canonical 7-Step Representative Create/Edit Campaign Wizard.
/// Uses the backend/database as the single source of truth for categories,
/// seasons, logistics, media, documents, completion checks, and submission.
class RepresentativeCampaignWizardProvider extends ChangeNotifier {
  final RepresentativeRepository _repository;

  RepresentativeCampaignWizardProvider({RepresentativeRepository? repository})
      : _repository = repository ?? RepresentativeRepository();

  bool _isLoading = false;
  bool _isSaving = false;
  bool _isUploading = false;
  int _currentStep = 0; // 0..6 for Steps 1..7
  String? _errorMessage;
  String? _successMessage;

  WizardMetaModel? _meta;
  CampaignWizardModel? _wizard;

  // Step 1 persisted form state across wizard navigation
  String nameAr = '';
  String nameEn = '';
  int? categoryId;
  int? seasonYear;
  String? departureCity;
  String priceText = '';
  String permitNumber = '';
  String officialUrl = '';
  String descriptionAr = '';
  String descriptionEn = '';

  // Staged cover image selected prior to first draft creation
  List<int>? _pendingCoverBytes;
  String? _pendingCoverFilename;

  bool get isLoading => _isLoading;
  bool get isSaving => _isSaving;
  bool get isUploading => _isUploading;
  int get currentStep => _currentStep;
  String? get errorMessage => _errorMessage;
  String? get successMessage => _successMessage;
  WizardMetaModel? get meta => _meta;
  CampaignWizardModel? get wizard => _wizard;

  bool get hasDraft => _wizard != null && _wizard!.campaignId > 0;
  bool get hasPendingCover => _pendingCoverBytes != null && _pendingCoverBytes!.isNotEmpty;
  String? get pendingCoverFilename => _pendingCoverFilename;

  bool get isCompanyApproved => _meta?.isCompanyApproved ?? true;
  bool get canEdit {
    if (!isCompanyApproved) return false;
    if (_wizard == null) return true;
    return _wizard!.canEdit;
  }

  bool get isChangesRequested => _wizard?.submissionStatus == 'changes_requested';

  List<WizardCategoryModel> get availableCategories {
    if (_wizard != null && _wizard!.categories.isNotEmpty) {
      return _wizard!.categories;
    }
    return _meta?.categories ?? const [];
  }

  void clearMessages() {
    _errorMessage = null;
    _successMessage = null;
  }

  bool isStepCompleted(int stepIndex) {
    final stepNum = stepIndex + 1;
    final reviewStep = _wizard?.review?.steps[stepNum];
    if (reviewStep != null) {
      return reviewStep.isComplete;
    }
    if (_wizard == null) return false;
    switch (stepNum) {
      case 1:
        return _wizard!.campaignNameAr.isNotEmpty && _wizard!.hasCover;
      case 2:
        return _wizard!.housing.isNotEmpty;
      case 3:
        return _wizard!.transportation.isNotEmpty;
      case 4:
        return _wizard!.meals.isNotEmpty;
      case 5:
        return _wizard!.services.isNotEmpty;
      case 6:
        return _wizard!.documents.isNotEmpty;
      case 7:
        return _wizard!.submissionStatus == 'submitted' ||
            _wizard!.submissionStatus == 'under_review' ||
            _wizard!.submissionStatus == 'approved' ||
            _wizard!.submissionStatus == 'published';
      default:
        return false;
    }
  }

  bool isStepIncompleteWarning(int stepIndex) {
    final stepNum = stepIndex + 1;
    final reviewStep = _wizard?.review?.steps[stepNum];
    if (reviewStep == null) return false;
    return reviewStep.isRequired && reviewStep.status == 'incomplete';
  }

  Future<void> initWizard({
    int? campaignId,
    int initialStep = 0,
    WizardMetaModel? preloadedMeta,
    CampaignWizardModel? preloadedWizard,
  }) async {
    _isLoading = true;
    _errorMessage = null;
    _successMessage = null;
    _currentStep = initialStep.clamp(0, 6);
    _pendingCoverBytes = null;
    _pendingCoverFilename = null;
    notifyListeners();

    try {
      if (preloadedMeta != null) {
        _meta = preloadedMeta;
      } else {
        _meta = await _repository.getWizardMeta();
      }

      if (preloadedWizard != null) {
        _wizard = preloadedWizard;
        _hydrateFormFromWizard(_wizard!);
      } else if (campaignId != null && campaignId > 0) {
        _wizard = await _repository.getCampaignWizard(campaignId);
        _hydrateFormFromWizard(_wizard!);
      } else {
        _wizard = null;
        _resetFormForNewCampaign();
      }
    } on AppException catch (e) {
      _errorMessage = e.message.isNotEmpty ? e.message : e.translationKey;
    } catch (_) {
      _errorMessage = 'errors.unknown';
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  void _resetFormForNewCampaign() {
    nameAr = '';
    nameEn = '';
    categoryId = null;
    seasonYear = _meta?.currentSeason;
    departureCity = null;
    priceText = '';
    permitNumber = '';
    officialUrl = '';
    descriptionAr = '';
    descriptionEn = '';
  }

  void _hydrateFormFromWizard(CampaignWizardModel w) {
    nameAr = w.campaignNameAr;
    nameEn = w.campaignNameEn;
    categoryId = w.categoryId;
    seasonYear = w.seasonYear;
    departureCity = (w.city != null && w.city!.isNotEmpty) ? w.city : null;
    priceText = w.price != null ? w.price!.toStringAsFixed(w.price! % 1 == 0 ? 0 : 2) : '';
    permitNumber = w.permitNumber ?? '';
    officialUrl = w.officialExternalRegistrationUrl ?? '';
    descriptionAr = w.descriptionAr ?? '';
    descriptionEn = w.descriptionEn ?? '';
  }

  void setCategoryId(int? value) {
    categoryId = value;
    notifyListeners();
  }

  void setDepartureCity(String? value) {
    departureCity = value;
    notifyListeners();
  }

  void goToStep(int stepIndex) {
    final clamped = stepIndex.clamp(0, 6);
    if (clamped == _currentStep) return;
    clearMessages();
    _currentStep = clamped;
    notifyListeners();
  }

  void setStagedCover(List<int> bytes, String filename) {
    _pendingCoverBytes = bytes;
    _pendingCoverFilename = filename;
    notifyListeners();
  }

  /// Validates Step 1 form inputs and saves (creates or updates) the canonical draft.
  Future<bool> saveBasicDraft({bool isRtl = true}) async {
    clearMessages();

    final trimmedAr = nameAr.trim();
    if (trimmedAr.isEmpty) {
      _errorMessage = isRtl
          ? 'اسم الحملة باللغة العربية مطلوب.'
          : 'Campaign name in Arabic is required.';
      notifyListeners();
      return false;
    }
    if (trimmedAr.length > 255) {
      _errorMessage = isRtl
          ? 'اسم الحملة يجب ألا يتجاوز 255 حرفاً.'
          : 'Campaign name must not exceed 255 characters.';
      notifyListeners();
      return false;
    }

    if (priceText.trim().isNotEmpty) {
      final parsed = double.tryParse(priceText.trim());
      if (parsed == null || parsed < 0) {
        _errorMessage = isRtl
            ? 'يرجى إدخال مبلغ صحيح وموجب للسعر.'
            : 'Please enter a valid positive numeric amount for price.';
        notifyListeners();
        return false;
      }
    }

    final trimmedUrl = officialUrl.trim();
    if (trimmedUrl.isNotEmpty && !trimmedUrl.toLowerCase().startsWith('https://')) {
      _errorMessage = isRtl
          ? 'يرجى إدخال رابط آمن وصحيح يبدأ بـ https://'
          : 'Please enter a valid secure URL starting with https://';
      notifyListeners();
      return false;
    }

    final payload = <String, dynamic>{
      'campaign_name_ar': trimmedAr,
      'campaign_name_en': nameEn.trim(),
      'category_id': categoryId,
      'season_year': seasonYear ?? _meta?.currentSeason,
      'city': departureCity,
      'price': priceText.trim().isNotEmpty ? double.parse(priceText.trim()) : null,
      'permit_number': permitNumber.trim(),
      'official_external_registration_url': trimmedUrl,
      'description_ar': descriptionAr.trim(),
      'description_en': descriptionEn.trim(),
    };

    _isSaving = true;
    notifyListeners();

    try {
      CampaignWizardModel updated;
      if (!hasDraft) {
        updated = await _repository.createCampaignDraft(payload);
      } else {
        updated = await _repository.updateCampaignBasic(_wizard!.campaignId, payload);
      }

      // If a cover image was staged prior to draft creation, upload it cleanly now
      if (hasPendingCover && updated.campaignId > 0) {
        updated = await _repository.uploadCampaignMedia(
          campaignId: updated.campaignId,
          entityType: 'campaign',
          entityId: updated.campaignId,
          mediaRole: 'cover',
          fileBytes: _pendingCoverBytes!,
          filename: _pendingCoverFilename ?? 'cover.jpg',
          setPrimary: true,
        );
        _pendingCoverBytes = null;
        _pendingCoverFilename = null;
      }

      _wizard = updated;
      _hydrateFormFromWizard(updated);
      _successMessage = isRtl
          ? 'تم حفظ مسودة الحملة والمعلومات الأساسية بنجاح.'
          : 'Campaign draft and basic information saved successfully.';
      return true;
    } on AppException catch (e) {
      _errorMessage = e.message.isNotEmpty ? e.message : e.translationKey;
      return false;
    } catch (_) {
      _errorMessage = 'errors.unknown';
      return false;
    } finally {
      _isSaving = false;
      notifyListeners();
    }
  }

  /// Moves to the next step; on Step 1 automatically creates/saves draft first if needed.
  Future<bool> nextStep({bool isRtl = true}) async {
    if (_currentStep == 0 && canEdit) {
      final saved = await saveBasicDraft(isRtl: isRtl);
      if (!saved) return false;
    }
    if (_currentStep < 6) {
      clearMessages();
      _currentStep++;
      notifyListeners();
    }
    return true;
  }

  void previousStep() {
    if (_currentStep > 0) {
      clearMessages();
      _currentStep--;
      notifyListeners();
    }
  }

  Future<bool> _performMutation(
    Future<CampaignWizardModel> Function(int campaignId) action, {
    String? successMsg,
    bool isUpload = false,
  }) async {
    if (!hasDraft) return false;
    clearMessages();
    if (isUpload) {
      _isUploading = true;
    } else {
      _isSaving = true;
    }
    notifyListeners();

    try {
      _wizard = await action(_wizard!.campaignId);
      _successMessage = successMsg;
      return true;
    } on AppException catch (e) {
      _errorMessage = e.message.isNotEmpty ? e.message : e.translationKey;
      return false;
    } catch (_) {
      _errorMessage = 'errors.unknown';
      return false;
    } finally {
      _isUploading = false;
      _isSaving = false;
      notifyListeners();
    }
  }

  Future<bool> uploadCoverImage(List<int> bytes, String filename, {bool isRtl = true}) async {
    if (!hasDraft) {
      setStagedCover(bytes, filename);
      return true;
    }
    return _performMutation(
      (id) => _repository.uploadCampaignMedia(
        campaignId: id,
        entityType: 'campaign',
        entityId: id,
        mediaRole: 'cover',
        fileBytes: bytes,
        filename: filename,
        setPrimary: true,
      ),
      successMsg: isRtl ? 'تم رفع صورة الغلاف الرئيسية بنجاح.' : 'Cover image uploaded.',
      isUpload: true,
    );
  }

  Future<bool> uploadMedia({
    required String entityType,
    required int entityId,
    required String mediaRole,
    required List<int> bytes,
    required String filename,
    bool isRtl = true,
  }) async {
    return _performMutation(
      (id) => _repository.uploadCampaignMedia(
        campaignId: id,
        entityType: entityType,
        entityId: entityId,
        mediaRole: mediaRole,
        fileBytes: bytes,
        filename: filename,
        setPrimary: false,
      ),
      successMsg: isRtl ? 'تم رفع الصورة بنجاح.' : 'Image uploaded.',
      isUpload: true,
    );
  }

  Future<bool> deleteMedia(int entityMediaId, {bool isRtl = true}) {
    return _performMutation(
      (id) => _repository.deleteCampaignMedia(id, entityMediaId),
      successMsg: isRtl ? 'تم حذف الصورة.' : 'Image removed.',
    );
  }

  Future<bool> addHousing(Map<String, dynamic> body, {bool isRtl = true}) {
    return _performMutation(
      (id) => _repository.addHousing(id, body),
      successMsg: isRtl ? 'تمت إضافة مقر السكن بنجاح.' : 'Accommodation added.',
    );
  }

  Future<bool> deleteHousing(int housingId, {bool isRtl = true}) {
    return _performMutation(
      (id) => _repository.deleteHousing(id, housingId),
      successMsg: isRtl ? 'تم حذف مقر السكن.' : 'Accommodation removed.',
    );
  }

  Future<bool> addTransportation(Map<String, dynamic> body, {bool isRtl = true}) {
    return _performMutation(
      (id) => _repository.addTransportation(id, body),
      successMsg: isRtl ? 'تمت إضافة وسيلة النقل بنجاح.' : 'Transportation route added.',
    );
  }

  Future<bool> deleteTransportation(int transId, {bool isRtl = true}) {
    return _performMutation(
      (id) => _repository.deleteTransportation(id, transId),
      successMsg: isRtl ? 'تم حذف وسيلة النقل.' : 'Transportation route removed.',
    );
  }

  Future<bool> addMeal(Map<String, dynamic> body, {bool isRtl = true}) {
    return _performMutation(
      (id) => _repository.addMeal(id, body),
      successMsg: isRtl ? 'تمت إضافة الوجبة بنجاح.' : 'Meal item added.',
    );
  }

  Future<bool> deleteMeal(int mealId, {bool isRtl = true}) {
    return _performMutation(
      (id) => _repository.deleteMeal(id, mealId),
      successMsg: isRtl ? 'تم حذف الوجبة.' : 'Meal item removed.',
    );
  }

  Future<bool> saveServices(List<int> serviceIds, {bool isRtl = true}) {
    return _performMutation(
      (id) => _repository.saveServices(id, serviceIds),
      successMsg: isRtl ? 'تم تحديث الخدمات الإضافية بنجاح.' : 'Services updated.',
    );
  }

  Future<bool> addService(int serviceId, String? detailsAr, {bool isRtl = true}) {
    return _performMutation(
      (id) => _repository.addService(id, serviceId, detailsAr),
      successMsg: isRtl ? 'تمت إضافة الخدمة بنجاح.' : 'Service added.',
    );
  }

  Future<bool> deleteService(int serviceLinkId, {bool isRtl = true}) {
    return _performMutation(
      (id) => _repository.deleteService(id, serviceLinkId),
      successMsg: isRtl ? 'تم حذف الخدمة.' : 'Service removed.',
    );
  }

  Future<bool> uploadDocument({
    required String documentType,
    required List<int> bytes,
    required String filename,
    bool isRtl = true,
  }) {
    return _performMutation(
      (id) => _repository.uploadDocument(
        campaignId: id,
        documentType: documentType,
        fileBytes: bytes,
        filename: filename,
      ),
      successMsg: isRtl ? 'تم رفع المستند بنجاح.' : 'Document uploaded.',
      isUpload: true,
    );
  }

  Future<bool> deleteDocument(int docId, {bool isRtl = true}) {
    return _performMutation(
      (id) => _repository.deleteDocument(id, docId),
      successMsg: isRtl ? 'تم حذف المستند.' : 'Document deleted.',
    );
  }

  Future<bool> submitForReview({bool isRtl = true}) {
    return _performMutation(
      (id) => _repository.submitForReview(id),
      successMsg: isRtl
          ? 'تم إرسال الحملة إلى إدارة حجك للمراجعة والاعتماد بنجاح.'
          : 'Campaign submitted to Hajjk administration for review successfully.',
    );
  }
}

