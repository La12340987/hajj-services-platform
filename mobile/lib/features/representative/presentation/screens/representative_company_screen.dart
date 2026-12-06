import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/errors/app_exception.dart';
import '../../../campaigns/data/models/company_model.dart';
import '../../data/representative_repository.dart';
import '../controllers/representative_dashboard_provider.dart';
import '../widgets/representative_bottom_nav_bar.dart';
import '../widgets/representative_participations_section.dart';

/// Representative Company Screen (بيانات المنشأة)
/// Implements the canonical State-Based Routing Contract:
/// - no company: Company Setup / Data Entry
/// - draft: Edit same company + Submit for review
/// - submitted: Awaiting review status card (read-only)
/// - under_review: Under review status card (read-only)
/// - changes_requested: Shows admin feedback + Edit same company + Resubmit
/// - approved: Approved Company Details / Management
/// - rejected: Rejection status card with admin reasons
///
/// Preserves the Representative Navigation Shell and NEVER redirects to Profile.
class RepresentativeCompanyScreen extends StatefulWidget {
  final RepresentativeRepository? repository;
  final Map<String, dynamic>? initialCompany;
  final bool isFixtureMode;

  const RepresentativeCompanyScreen({
    super.key,
    this.repository,
    this.initialCompany,
    this.isFixtureMode = false,
  });

  @override
  State<RepresentativeCompanyScreen> createState() =>
      _RepresentativeCompanyScreenState();
}

class _RepresentativeCompanyScreenState
    extends State<RepresentativeCompanyScreen> {
  late final RepresentativeRepository _repository;
  final _formKey = GlobalKey<FormState>();

  bool _isLoading = true;
  bool _isSaving = false;
  bool _isSubmitting = false;
  String? _errorMessage;
  Map<String, dynamic>? _company;

  // Form Controllers
  final _nameArCtrl = TextEditingController();
  final _nameEnCtrl = TextEditingController();
  final _crCtrl = TextEditingController();
  final _licenseCtrl = TextEditingController();
  final _licenseAuthorityCtrl = TextEditingController();
  final _yearCtrl = TextEditingController();
  final _cityCtrl = TextEditingController();
  final _addressCtrl = TextEditingController();
  final _phoneCtrl = TextEditingController();
  final _secondaryPhoneCtrl = TextEditingController();
  final _emailCtrl = TextEditingController();
  final _websiteCtrl = TextEditingController();
  final _descriptionArCtrl = TextEditingController();
  final _descriptionEnCtrl = TextEditingController();
  final _historyArCtrl = TextEditingController();
  final _historyEnCtrl = TextEditingController();
  final _appAndroidCtrl = TextEditingController();
  final _appIosCtrl = TextEditingController();

  @override
  void initState() {
    super.initState();
    _repository = widget.repository ?? RepresentativeRepository();

    if (widget.initialCompany != null || widget.isFixtureMode) {
      _company = widget.initialCompany;
      _isLoading = false;
      _populateControllers();
    } else {
      _loadCompany();
    }
  }

  @override
  void dispose() {
    _nameArCtrl.dispose();
    _nameEnCtrl.dispose();
    _crCtrl.dispose();
    _licenseCtrl.dispose();
    _licenseAuthorityCtrl.dispose();
    _yearCtrl.dispose();
    _cityCtrl.dispose();
    _addressCtrl.dispose();
    _phoneCtrl.dispose();
    _secondaryPhoneCtrl.dispose();
    _emailCtrl.dispose();
    _websiteCtrl.dispose();
    _descriptionArCtrl.dispose();
    _descriptionEnCtrl.dispose();
    _historyArCtrl.dispose();
    _historyEnCtrl.dispose();
    _appAndroidCtrl.dispose();
    _appIosCtrl.dispose();
    super.dispose();
  }

  void _populateControllers() {
    if (_company == null) return;
    _nameArCtrl.text = (_company!['name_ar'] ?? '').toString();
    _nameEnCtrl.text = (_company!['name_en'] ?? '').toString();
    _crCtrl.text = (_company!['commercial_registration_number'] ?? _company!['commercial_reg'] ?? '').toString();
    _licenseCtrl.text = (_company!['license_number'] ?? '').toString();
    _licenseAuthorityCtrl.text = (_company!['license_issuing_authority'] ?? '').toString();
    _yearCtrl.text = (_company!['establishment_year'] ?? '').toString();
    _cityCtrl.text = (_company!['headquarters_city'] ?? '').toString();
    _addressCtrl.text = (_company!['address'] ?? '').toString();
    _phoneCtrl.text = (_company!['official_phone'] ?? '').toString();
    _secondaryPhoneCtrl.text = (_company!['secondary_phone'] ?? '').toString();
    _emailCtrl.text = (_company!['official_email'] ?? '').toString();
    _websiteCtrl.text = (_company!['official_website_url'] ?? '').toString();
    _descriptionArCtrl.text = (_company!['description_ar'] ?? '').toString();
    _descriptionEnCtrl.text = (_company!['description_en'] ?? '').toString();
    _historyArCtrl.text = (_company!['history_ar'] ?? '').toString();
    _historyEnCtrl.text = (_company!['history_en'] ?? '').toString();
    _appAndroidCtrl.text = (_company!['app_store_android_url'] ?? '').toString();
    _appIosCtrl.text = (_company!['app_store_ios_url'] ?? '').toString();
  }

  Future<void> _loadCompany() async {
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final res = await _repository.getCompany();
      if (mounted) {
        setState(() {
          _company = res;
          _isLoading = false;
          _errorMessage = null;
        });
        _populateControllers();
      }
    } on AppException catch (e) {
      if (mounted) {
        setState(() {
          _isLoading = false;
          _errorMessage = e.message;
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _isLoading = false;
          _errorMessage = e.toString();
        });
      }
    }
  }

  Future<void> _saveDraft() async {
    if (!_formKey.currentState!.validate()) return;

    setState(() => _isSaving = true);
    final body = _buildPayload();

    try {
      final updated = await _repository.saveCompany(body);
      if (mounted) {
        setState(() {
          _company = updated;
          _isSaving = false;
        });
        _populateControllers();
        _refreshDashboard();
        _showSuccessSnackBar(
          context.isRtl ? 'تم حفظ بيانات المنشأة بنجاح' : 'Company saved successfully',
        );
      }
    } on AppException catch (e) {
      if (mounted) {
        setState(() => _isSaving = false);
        _showErrorSnackBar(e.message);
      }
    } catch (e) {
      if (mounted) {
        setState(() => _isSaving = false);
        _showErrorSnackBar(e.toString());
      }
    }
  }

  Future<void> _submitForReview() async {
    if (!_formKey.currentState!.validate()) return;

    setState(() => _isSubmitting = true);
    final body = _buildPayload();

    try {
      // First save latest data
      await _repository.saveCompany(body);
      // Then submit for review
      final updated = await _repository.submitCompany();

      if (mounted) {
        setState(() {
          _company = updated;
          _isSubmitting = false;
        });
        _populateControllers();
        _refreshDashboard();
        _showSuccessSnackBar(
          context.isRtl
              ? 'تم إرسال المنشأة للمراجعة والاعتماد بنجاح'
              : 'Company submitted for review successfully',
        );
      }
    } on AppException catch (e) {
      if (mounted) {
        setState(() => _isSubmitting = false);
        _showErrorSnackBar(e.message);
      }
    } catch (e) {
      if (mounted) {
        setState(() => _isSubmitting = false);
        _showErrorSnackBar(e.toString());
      }
    }
  }

  Map<String, dynamic> _buildPayload() {
    final payload = <String, dynamic>{
      'name_ar': _nameArCtrl.text.trim(),
      'name_en': _nameEnCtrl.text.trim(),
    };
    if (_crCtrl.text.trim().isNotEmpty) {
      payload['commercial_registration_number'] = _crCtrl.text.trim();
    }
    if (_licenseCtrl.text.trim().isNotEmpty) {
      payload['license_number'] = _licenseCtrl.text.trim();
    }
    if (_licenseAuthorityCtrl.text.trim().isNotEmpty) {
      payload['license_issuing_authority'] = _licenseAuthorityCtrl.text.trim();
    }
    if (_yearCtrl.text.trim().isNotEmpty) {
      payload['establishment_year'] = int.tryParse(_yearCtrl.text.trim());
    }
    if (_cityCtrl.text.trim().isNotEmpty) {
      payload['headquarters_city'] = _cityCtrl.text.trim();
    }
    if (_addressCtrl.text.trim().isNotEmpty) {
      payload['address'] = _addressCtrl.text.trim();
    }
    if (_phoneCtrl.text.trim().isNotEmpty) {
      payload['official_phone'] = _phoneCtrl.text.trim();
    }
    if (_secondaryPhoneCtrl.text.trim().isNotEmpty) {
      payload['secondary_phone'] = _secondaryPhoneCtrl.text.trim();
    }
    if (_emailCtrl.text.trim().isNotEmpty) {
      payload['official_email'] = _emailCtrl.text.trim();
    }
    if (_websiteCtrl.text.trim().isNotEmpty) {
      payload['official_website_url'] = _websiteCtrl.text.trim();
    }
    if (_descriptionArCtrl.text.trim().isNotEmpty) {
      payload['description_ar'] = _descriptionArCtrl.text.trim();
    }
    if (_descriptionEnCtrl.text.trim().isNotEmpty) {
      payload['description_en'] = _descriptionEnCtrl.text.trim();
    }
    if (_historyArCtrl.text.trim().isNotEmpty) {
      payload['history_ar'] = _historyArCtrl.text.trim();
    }
    if (_historyEnCtrl.text.trim().isNotEmpty) {
      payload['history_en'] = _historyEnCtrl.text.trim();
    }
    if (_appAndroidCtrl.text.trim().isNotEmpty) {
      payload['app_store_android_url'] = _appAndroidCtrl.text.trim();
    }
    if (_appIosCtrl.text.trim().isNotEmpty) {
      payload['app_store_ios_url'] = _appIosCtrl.text.trim();
    }
    return payload;
  }

  void _refreshDashboard() {
    try {
      context.read<RepresentativeDashboardProvider?>()?.refresh();
    } catch (_) {}
  }

  void _showSuccessSnackBar(String msg) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(msg),
        backgroundColor: AppColors.deepEmerald,
        behavior: SnackBarBehavior.floating,
      ),
    );
  }

  void _showErrorSnackBar(String msg) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(msg),
        backgroundColor: AppColors.error,
        behavior: SnackBarBehavior.floating,
      ),
    );
  }

  String get _approvalStatus {
    if (_company == null) return 'no_company';
    return (_company!['approval_status'] ?? 'draft').toString().toLowerCase();
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final isRtl = context.isRtl;

    return Scaffold(
      backgroundColor: isDark ? AppColors.darkBackground : AppColors.lightBackground,
      appBar: AppBar(
        backgroundColor: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        elevation: 0,
        centerTitle: true,
        leading: IconButton(
          key: const Key('company_back_btn'),
          icon: Icon(
            isRtl ? Icons.arrow_forward_ios_rounded : Icons.arrow_back_ios_rounded,
            color: isDark ? AppColors.darkTextPrimary : AppColors.deepEmerald,
            size: 20,
          ),
          onPressed: () => Navigator.of(context).pop(),
        ),
        title: Text(
          isRtl ? 'بيانات المنشأة' : 'Company Data',
          style: TextStyle(
            color: isDark ? AppColors.darkTextPrimary : AppColors.deepEmerald,
            fontWeight: FontWeight.w800,
            fontSize: 18,
          ),
        ),
        actions: [
          IconButton(
            key: const Key('company_refresh_btn'),
            icon: Icon(
              Icons.refresh_rounded,
              color: isDark ? AppColors.gold : AppColors.deepEmerald,
            ),
            onPressed: _loadCompany,
          ),
        ],
      ),
      bottomNavigationBar: const RepresentativeBottomNavBar(
        currentIndex: 0,
      ),
      body: _buildBody(isDark, isRtl),
    );
  }

  Widget _buildBody(bool isDark, bool isRtl) {
    if (_isLoading) {
      return const Center(
        child: CircularProgressIndicator(
          key: Key('company_loading_indicator'),
          color: AppColors.deepEmerald,
        ),
      );
    }

    if (_errorMessage != null && _company == null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24.0),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(Icons.error_outline_rounded, size: 48, color: AppColors.error),
              const SizedBox(height: 12),
              Text(
                _errorMessage!,
                textAlign: TextAlign.center,
                style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w600),
              ),
              const SizedBox(height: 20),
              ElevatedButton.icon(
                key: const Key('company_retry_btn'),
                onPressed: _loadCompany,
                icon: const Icon(Icons.refresh_rounded),
                label: Text(isRtl ? 'إعادة المحاولة' : 'Retry'),
                style: ElevatedButton.styleFrom(
                  backgroundColor: AppColors.deepEmerald,
                  foregroundColor: Colors.white,
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                ),
              ),
            ],
          ),
        ),
      );
    }

    final status = _approvalStatus;

    switch (status) {
      case 'no_company':
      case 'draft':
      case 'changes_requested':
        return _buildEditableCompanyView(isDark, isRtl, status);
      case 'submitted':
        return _buildSubmittedView(isDark, isRtl);
      case 'under_review':
        return _buildUnderReviewView(isDark, isRtl);
      case 'approved':
        return _buildApprovedView(isDark, isRtl);
      case 'rejected':
        return _buildRejectedView(isDark, isRtl);
      default:
        return _buildEditableCompanyView(isDark, isRtl, status);
    }
  }

  // =========================================================================
  // State 1, 2, 5: Form View (No Company / Draft / Changes Requested)
  // =========================================================================
  Widget _buildEditableCompanyView(bool isDark, bool isRtl, String status) {
    final feedback = _company?['rejection_reason'] ?? _company?['admin_notes'];

    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      child: Form(
        key: _formKey,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // Status/Feedback Banner
            if (status == 'no_company')
              _buildInfoBanner(
                isDark: isDark,
                icon: Icons.add_business_rounded,
                color: AppColors.deepEmerald,
                title: isRtl ? 'تسجيل منشأة جديدة' : 'New Company Registration',
                subtitle: isRtl
                    ? 'يرجى إدخال البيانات الرسمية لحفظ ملف المنشأة الكانوني بالمنصة.'
                    : 'Please enter company information to create canonical record.',
              )
            else if (status == 'changes_requested')
              _buildFeedbackBanner(
                isDark: isDark,
                feedback: feedback?.toString() ??
                    (isRtl ? 'يرجى مراجعة وتعديل البيانات المطلوبة أدناه.' : 'Please update requested fields below.'),
              )
            else
              _buildInfoBanner(
                isDark: isDark,
                icon: Icons.edit_note_rounded,
                color: AppColors.gold,
                title: isRtl ? 'مسودة المنشأة' : 'Company Draft',
                subtitle: isRtl
                    ? 'يمكنك تعديل البيانات وحفظها أو تقديمها للمراجعة والاعتماد.'
                    : 'You can update information and submit for review.',
              ),

            const SizedBox(height: 16),

            // Form Card
            Card(
              color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
              elevation: 1,
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    _buildTextField(
                      controller: _nameArCtrl,
                      label: isRtl ? 'اسم المنشأة بالعربية *' : 'Company Name (Arabic) *',
                      icon: Icons.business_rounded,
                      validator: (v) => v == null || v.trim().isEmpty
                          ? (isRtl ? 'اسم المنشأة بالعربية مطلوب' : 'Arabic name required')
                          : null,
                    ),
                    const SizedBox(height: 14),
                    _buildTextField(
                      controller: _nameEnCtrl,
                      label: isRtl ? 'اسم المنشأة بالإنجليزية *' : 'Company Name (English) *',
                      icon: Icons.translate_rounded,
                      validator: (v) => v == null || v.trim().isEmpty
                          ? (isRtl ? 'اسم المنشأة بالإنجليزية مطلوب' : 'English name required')
                          : null,
                    ),
                    const SizedBox(height: 14),
                    _buildTextField(
                      controller: _licenseCtrl,
                      label: isRtl ? 'رقم ترخيص الحج' : 'Hajj License Number',
                      icon: Icons.badge_rounded,
                    ),
                    const SizedBox(height: 14),
                    _buildTextField(
                      controller: _crCtrl,
                      label: isRtl ? 'رقم السجل التجاري' : 'Commercial Registration No.',
                      icon: Icons.confirmation_number_rounded,
                    ),
                    const SizedBox(height: 14),
                    Row(
                      children: [
                        Expanded(
                          child: _buildTextField(
                            controller: _yearCtrl,
                            label: isRtl ? 'سنة التأسيس' : 'Est. Year',
                            icon: Icons.calendar_today_rounded,
                            keyboardType: TextInputType.number,
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: _buildTextField(
                            controller: _cityCtrl,
                            label: isRtl ? 'مدينة المقر' : 'HQ City',
                            icon: Icons.location_city_rounded,
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 14),
                    _buildTextField(
                      controller: _addressCtrl,
                      label: isRtl ? 'العنوان' : 'Address',
                      icon: Icons.place_rounded,
                    ),
                    const SizedBox(height: 14),
                    _buildTextField(
                      controller: _phoneCtrl,
                      label: isRtl ? 'الهاتف الرسمي' : 'Official Phone',
                      icon: Icons.phone_rounded,
                      keyboardType: TextInputType.phone,
                    ),
                    const SizedBox(height: 14),
                    _buildTextField(
                      controller: _emailCtrl,
                      label: isRtl ? 'البريد الرسمي' : 'Official Email',
                      icon: Icons.email_rounded,
                      keyboardType: TextInputType.emailAddress,
                    ),
                    const SizedBox(height: 14),
                    _buildTextField(
                      controller: _websiteCtrl,
                      label: isRtl ? 'الموقع الإلكتروني' : 'Official Website',
                      icon: Icons.language_rounded,
                      keyboardType: TextInputType.url,
                    ),
                    const SizedBox(height: 14),
                    _buildTextField(
                      controller: _licenseAuthorityCtrl,
                      label: isRtl ? 'جهة إصدار الترخيص' : 'License Issuing Authority',
                      icon: Icons.account_balance_rounded,
                    ),
                    const SizedBox(height: 14),
                    _buildTextField(
                      controller: _secondaryPhoneCtrl,
                      label: isRtl ? 'هاتف إضافي / طوارئ' : 'Secondary Phone',
                      icon: Icons.phone_android_rounded,
                      keyboardType: TextInputType.phone,
                    ),
                    const SizedBox(height: 14),
                    _buildTextField(
                      controller: _descriptionArCtrl,
                      label: isRtl ? 'نبذة عن المنشأة (عربي)' : 'Company Overview (Arabic)',
                      icon: Icons.description_rounded,
                      maxLines: 3,
                    ),
                    const SizedBox(height: 14),
                    _buildTextField(
                      controller: _descriptionEnCtrl,
                      label: isRtl ? 'نبذة عن المنشأة (إنجليزي)' : 'Company Overview (English)',
                      icon: Icons.description_outlined,
                      maxLines: 3,
                    ),
                    const SizedBox(height: 14),
                    _buildTextField(
                      controller: _historyArCtrl,
                      label: isRtl ? 'تاريخ وخبرة المنشأة (عربي)' : 'Company History (Arabic)',
                      icon: Icons.history_edu_rounded,
                      maxLines: 3,
                    ),
                    const SizedBox(height: 14),
                    _buildTextField(
                      controller: _historyEnCtrl,
                      label: isRtl ? 'تاريخ وخبرة المنشأة (إنجليزي)' : 'Company History (English)',
                      icon: Icons.history_edu_outlined,
                      maxLines: 3,
                    ),
                    const SizedBox(height: 14),
                    _buildTextField(
                      controller: _appAndroidCtrl,
                      label: isRtl ? 'رابط تطبيق أندرويد الرسمي' : 'Official Android App URL',
                      icon: Icons.android_rounded,
                      keyboardType: TextInputType.url,
                    ),
                    const SizedBox(height: 14),
                    _buildTextField(
                      controller: _appIosCtrl,
                      label: isRtl ? 'رابط تطبيق آيفون الرسمي' : 'Official iOS App URL',
                      icon: Icons.apple_rounded,
                      keyboardType: TextInputType.url,
                    ),
                  ],
                ),
              ),
            ),

            const SizedBox(height: 20),

            // Actions
            Row(
              children: [
                Expanded(
                  child: OutlinedButton.icon(
                    key: const Key('company_save_draft_btn'),
                    onPressed: _isSaving || _isSubmitting ? null : _saveDraft,
                    icon: _isSaving
                        ? const SizedBox(
                            width: 18,
                            height: 18,
                            child: CircularProgressIndicator(strokeWidth: 2),
                          )
                        : const Icon(Icons.save_outlined),
                    label: Text(isRtl ? 'حفظ كمسودة' : 'Save Draft'),
                    style: OutlinedButton.styleFrom(
                      foregroundColor: AppColors.deepEmerald,
                      side: const BorderSide(color: AppColors.deepEmerald, width: 1.5),
                      padding: const EdgeInsets.symmetric(vertical: 14),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    ),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: ElevatedButton.icon(
                    key: const Key('company_submit_btn'),
                    onPressed: _isSaving || _isSubmitting ? null : _submitForReview,
                    icon: _isSubmitting
                        ? const SizedBox(
                            width: 18,
                            height: 18,
                            child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                          )
                        : const Icon(Icons.send_rounded),
                    label: Text(
                      status == 'changes_requested'
                          ? (isRtl ? 'إعادة التقديم' : 'Resubmit')
                          : (isRtl ? 'تقديم للاعتماد' : 'Submit Review'),
                    ),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: AppColors.deepEmerald,
                      foregroundColor: Colors.white,
                      padding: const EdgeInsets.symmetric(vertical: 14),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    ),
                  ),
                ),
              ],
            ),
            if (_company != null) ...[
              const SizedBox(height: 20),
              _buildParticipationsCard(),
            ],
            const SizedBox(height: 24),
          ],
        ),
      ),
    );
  }

  Widget _buildParticipationsCard() {
    final raw = (_company?['participations'] as List<dynamic>?) ??
        (_company?['season_participations'] as List<dynamic>?) ??
        [];
    final parsed = raw
        .whereType<Map<String, dynamic>>()
        .map((e) => CompanySeasonParticipationModel.fromJson(e))
        .toList();
    final rawCats = (_company?['available_categories'] as List<dynamic>?) ?? [];
    final parsedCats = rawCats.whereType<Map<String, dynamic>>().toList();

    return RepresentativeParticipationsSection(
      repository: _repository,
      initialParticipations: parsed,
      initialCategories: parsedCats,
      isFixtureMode: widget.isFixtureMode,
    );
  }

  // =========================================================================
  // State 3: Submitted View (Read-Only Awaiting Review)
  // =========================================================================
  Widget _buildSubmittedView(bool isDark, bool isRtl) {
    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          _buildStatusHeaderCard(
            isDark: isDark,
            icon: Icons.hourglass_top_rounded,
            color: const Color(0xFF2563EB),
            statusText: isRtl ? 'تم التقديم — بانتظار المراجعة' : 'Submitted — Awaiting Review',
            description: isRtl
                ? 'تم استلام طلب اعتماد المنشأة وهو بانتظار بدء التدقيق والمراجعة من إدارة منصة حجك.'
                : 'Company submission received and awaiting administrative review.',
          ),
          const SizedBox(height: 16),
          _buildCompanySummaryCard(isDark, isRtl),
          const SizedBox(height: 16),
          _buildParticipationsCard(),
        ],
      ),
    );
  }

  // =========================================================================
  // State 4: Under Review View (Read-Only)
  // =========================================================================
  Widget _buildUnderReviewView(bool isDark, bool isRtl) {
    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          _buildStatusHeaderCard(
            isDark: isDark,
            icon: Icons.rate_review_rounded,
            color: const Color(0xFFD97706),
            statusText: isRtl ? 'المنشأة قيد المراجعة الإدارية' : 'Under Review',
            description: isRtl
                ? 'يجري حالياً مراجعة وتدقيق بيانات المنشأة والتراخيص الرسمية من قبل إدارة منصة حجك.'
                : 'Your company details are currently under administrative review.',
          ),
          const SizedBox(height: 16),
          _buildCompanySummaryCard(isDark, isRtl),
          const SizedBox(height: 16),
          _buildParticipationsCard(),
        ],
      ),
    );
  }

  // =========================================================================
  // State 6: Approved View (Company Details / Management)
  // =========================================================================
  Widget _buildApprovedView(bool isDark, bool isRtl) {
    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          _buildStatusHeaderCard(
            isDark: isDark,
            icon: Icons.verified_rounded,
            color: const Color(0xFF059669),
            statusText: isRtl ? 'منشأة معتمدة رسمياً' : 'Officially Approved Company',
            description: isRtl
                ? 'تم التحقق من المنشأة واعتمادها في منصة حجك. يمكنك إدارة ونشر حملات الحج التابعة لها.'
                : 'Company is officially verified. You may create and publish Hajj campaigns.',
          ),
          const SizedBox(height: 16),
          _buildCompanySummaryCard(isDark, isRtl, isApproved: true),
          const SizedBox(height: 16),
          _buildParticipationsCard(),
        ],
      ),
    );
  }

  // =========================================================================
  // State 7: Rejected View (Status + Feedback)
  // =========================================================================
  Widget _buildRejectedView(bool isDark, bool isRtl) {
    final reason = _company?['rejection_reason'] ?? _company?['admin_notes'];

    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          _buildStatusHeaderCard(
            isDark: isDark,
            icon: Icons.cancel_rounded,
            color: const Color(0xFFDC2626),
            statusText: isRtl ? 'تم رفض طلب المنشأة' : 'Company Registration Rejected',
            description: reason?.toString() ??
                (isRtl
                    ? 'تعذر قبول طلب تسجيل المنشأة من قبل إدارة النظام.'
                    : 'Company registration was rejected by administrators.'),
          ),
          const SizedBox(height: 16),
          _buildCompanySummaryCard(isDark, isRtl),
        ],
      ),
    );
  }

  // =========================================================================
  // Shared Sub-Widgets
  // =========================================================================
  Widget _buildStatusHeaderCard({
    required bool isDark,
    required IconData icon,
    required Color color,
    required String statusText,
    required String description,
  }) {
    return Card(
      color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
      elevation: 2,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
      child: Padding(
        padding: const EdgeInsets.all(20),
        child: Column(
          children: [
            Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: color.withValues(alpha: 0.12),
                shape: BoxShape.circle,
              ),
              child: Icon(icon, color: color, size: 36),
            ),
            const SizedBox(height: 14),
            Text(
              statusText,
              textAlign: TextAlign.center,
              style: TextStyle(
                color: color,
                fontSize: 18,
                fontWeight: FontWeight.w800,
              ),
            ),
            const SizedBox(height: 8),
            Text(
              description,
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: 14,
                color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                height: 1.5,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildCompanySummaryCard(bool isDark, bool isRtl, {bool isApproved = false}) {
    return Card(
      color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
      elevation: 1,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Icon(
                  Icons.business_rounded,
                  color: isDark ? AppColors.gold : AppColors.deepEmerald,
                  size: 22,
                ),
                const SizedBox(width: 8),
                Text(
                  isRtl ? 'بيانات المنشأة المسجلة' : 'Registered Company Info',
                  style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16),
                ),
                const Spacer(),
                if (isApproved)
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                    decoration: BoxDecoration(
                      color: const Color(0xFF059669).withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(6),
                    ),
                    child: Text(
                      isRtl ? 'موثق' : 'Verified',
                      style: const TextStyle(
                        color: Color(0xFF059669),
                        fontSize: 11,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ),
              ],
            ),
            const Divider(height: 24),
            _buildSummaryRow(isRtl ? 'اسم المنشأة بالعربية' : 'Arabic Name', _nameArCtrl.text),
            _buildSummaryRow(isRtl ? 'اسم المنشأة بالإنجليزية' : 'English Name', _nameEnCtrl.text),
            _buildSummaryRow(isRtl ? 'رقم ترخيص الحج' : 'License Number', _licenseCtrl.text),
            _buildSummaryRow(isRtl ? 'رقم السجل التجاري' : 'CR Number', _crCtrl.text),
            _buildSummaryRow(isRtl ? 'سنة التأسيس' : 'Est. Year', _yearCtrl.text),
            _buildSummaryRow(isRtl ? 'مدينة المقر' : 'HQ City', _cityCtrl.text),
            _buildSummaryRow(isRtl ? 'العنوان' : 'Address', _addressCtrl.text),
            _buildSummaryRow(isRtl ? 'الهاتف' : 'Phone', _phoneCtrl.text),
            _buildSummaryRow(isRtl ? 'البريد الإلكتروني' : 'Email', _emailCtrl.text),
            _buildSummaryRow(isRtl ? 'الموقع الإلكتروني' : 'Website', _websiteCtrl.text),
          ],
        ),
      ),
    );
  }

  Widget _buildSummaryRow(String label, String value) {
    if (value.trim().isEmpty) return const SizedBox.shrink();
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 6),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 140,
            child: Text(
              label,
              style: const TextStyle(fontSize: 13, color: Colors.grey, fontWeight: FontWeight.w500),
            ),
          ),
          Expanded(
            child: Text(
              value,
              style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w600),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildInfoBanner({
    required bool isDark,
    required IconData icon,
    required Color color,
    required String title,
    required String subtitle,
  }) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.08),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: color.withValues(alpha: 0.25)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, color: color, size: 24),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: TextStyle(fontWeight: FontWeight.w700, fontSize: 14, color: color),
                ),
                const SizedBox(height: 4),
                Text(
                  subtitle,
                  style: TextStyle(fontSize: 12, color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildFeedbackBanner({required bool isDark, required String feedback}) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: const Color(0xFFEA580C).withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: const Color(0xFFEA580C).withValues(alpha: 0.3)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Icon(Icons.feedback_rounded, color: Color(0xFFEA580C), size: 24),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'ملاحظات إدارة منصة حجك / Required Changes',
                  style: TextStyle(fontWeight: FontWeight.w700, fontSize: 13, color: Color(0xFFEA580C)),
                ),
                const SizedBox(height: 4),
                Text(
                  feedback,
                  style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600, height: 1.4),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildTextField({
    required TextEditingController controller,
    required String label,
    required IconData icon,
    String? Function(String?)? validator,
    TextInputType keyboardType = TextInputType.text,
    int maxLines = 1,
  }) {
    return TextFormField(
      controller: controller,
      validator: validator,
      keyboardType: keyboardType,
      maxLines: maxLines,
      decoration: InputDecoration(
        labelText: label,
        prefixIcon: Icon(icon, size: 20),
        border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
        contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      ),
    );
  }
}
