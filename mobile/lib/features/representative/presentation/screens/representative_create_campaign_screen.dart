import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../auth/presentation/controllers/auth_provider.dart';
import '../../data/models/campaign_wizard_model.dart';
import '../../data/representative_repository.dart';
import '../controllers/representative_campaign_wizard_provider.dart';
import '../controllers/representative_dashboard_provider.dart';
import '../widgets/representative_bottom_nav_bar.dart';
import '../widgets/representative_header.dart';
import '../widgets/wizard/representative_wizard_stepper.dart';
import '../widgets/wizard/wizard_step1_basic.dart';
import '../widgets/wizard/wizard_step2_accommodation.dart';
import '../widgets/wizard/wizard_step3_transportation.dart';
import '../widgets/wizard/wizard_step4_meals.dart';
import '../widgets/wizard/wizard_step5_services.dart';
import '../widgets/wizard/wizard_step6_documents.dart';
import '../widgets/wizard/wizard_step7_review.dart';

/// Canonical 7-Step Create / Edit Campaign Wizard for Approved Representatives.
/// Strictly reuses RepresentativeHeader, RepresentativeBottomNavBar (index 2 active),
/// Hajjk Ivory/Emerald/Gold visual identity, and canonical backend APIs.
/// NO HERO. NO PILGRIM NAVIGATION.
class RepresentativeCreateCampaignScreen extends StatefulWidget {
  final int? campaignId;
  final int initialStep;
  final RepresentativeRepository? repository;
  final WizardMetaModel? preloadedMeta;
  final CampaignWizardModel? preloadedWizard;

  const RepresentativeCreateCampaignScreen({
    super.key,
    this.campaignId,
    this.initialStep = 0,
    this.repository,
    this.preloadedMeta,
    this.preloadedWizard,
  });

  @override
  State<RepresentativeCreateCampaignScreen> createState() =>
      _RepresentativeCreateCampaignScreenState();
}

class _RepresentativeCreateCampaignScreenState
    extends State<RepresentativeCreateCampaignScreen> {
  late RepresentativeCampaignWizardProvider _wizardProvider;
  final ScrollController _bodyScrollCtrl = ScrollController();

  @override
  void initState() {
    super.initState();
    _wizardProvider = RepresentativeCampaignWizardProvider(
      repository: widget.repository,
    );
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _wizardProvider.initWizard(
        campaignId: widget.campaignId,
        initialStep: widget.initialStep,
        preloadedMeta: widget.preloadedMeta,
        preloadedWizard: widget.preloadedWizard,
      );
    });
  }

  @override
  void dispose() {
    _bodyScrollCtrl.dispose();
    _wizardProvider.dispose();
    super.dispose();
  }

  void _scrollTop() {
    if (_bodyScrollCtrl.hasClients) {
      _bodyScrollCtrl.animateTo(
        0,
        duration: const Duration(milliseconds: 220),
        curve: Curves.easeOut,
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final isRtl = context.isRtl;
    final authProvider = context.watch<AuthProvider>();
    final user = authProvider.currentUser;

    // Strict Role Guard: Only authenticated approved representatives permitted
    if (authProvider.isLoading) {
      return const Scaffold(body: Center(child: CircularProgressIndicator()));
    }

    if (user == null) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (!mounted) return;
        Navigator.of(context).pushReplacementNamed(AppRoutes.login);
      });
      return const Scaffold(body: Center(child: CircularProgressIndicator()));
    }

    if (!user.isRepresentative) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (!mounted) return;
        Navigator.of(context).pushReplacementNamed(AppRoutes.home);
      });
      return const Scaffold(body: Center(child: CircularProgressIndicator()));
    }

    if (!user.isApprovedRepresentative) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (!mounted) return;
        Navigator.of(context).pushReplacementNamed(AppRoutes.representativePending);
      });
      return const Scaffold(body: Center(child: CircularProgressIndicator()));
    }

    final repDashProvider = context.watch<RepresentativeDashboardProvider?>();
    final alertCount = repDashProvider?.alertCount ?? 0;

    return ChangeNotifierProvider<RepresentativeCampaignWizardProvider>.value(
      value: _wizardProvider,
      child: Consumer<RepresentativeCampaignWizardProvider>(
        builder: (context, p, _) {
          final isEditMode = (widget.campaignId != null && widget.campaignId! > 0) || p.hasDraft;
          final feedbackNotes = p.wizard?.latestFeedback?['notes']?.toString();

          return PopScope(
            canPop: false,
            onPopInvokedWithResult: (didPop, _) {
              if (didPop) return;
              if (p.currentStep > 0) {
                p.previousStep();
                _scrollTop();
              } else {
                Navigator.of(context).pushReplacementNamed(AppRoutes.representativeDashboard);
              }
            },
            child: Scaffold(
            backgroundColor: isDark ? AppColors.darkBackground : AppColors.lightBackground,
            body: SafeArea(
              child: Column(
                children: [
                  // 1. Canonical Representative Global Header
                  RepresentativeHeader(
                    authProvider: authProvider,
                    alertCount: alertCount,
                  ),

                  // 2. Typography-Only Page Intro (NO HERO / NO BANNER)
                  Padding(
                    padding: const EdgeInsets.fromLTRB(14, 10, 14, 8),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Row(
                          children: [
                            Expanded(
                              child: Text(
                                isEditMode && p.wizard != null && p.wizard!.campaignNameAr.isNotEmpty
                                    ? (isRtl ? 'إدارة الحملة: ${p.wizard!.campaignNameAr}' : 'Edit: ${p.wizard!.campaignNameEn.isNotEmpty ? p.wizard!.campaignNameEn : p.wizard!.campaignNameAr}')
                                    : (isRtl ? 'إنشاء حملة جديدة' : 'Create New Campaign'),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: TextStyle(
                                  fontFamily: 'Cairo',
                                  fontSize: 18.5,
                                  fontWeight: FontWeight.w800,
                                  color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                                ),
                              ),
                            ),
                            if (p.wizard != null) ...[
                              const SizedBox(width: 8),
                              _buildStatusChip(p.wizard!.submissionStatus, isDark, isRtl),
                            ],
                          ],
                        ),
                        const SizedBox(height: 2),
                        Text(
                          isRtl
                              ? 'أضف بيانات حملتك خلال 7 خطوات حتى الإرسال للمراجعة.'
                              : 'Complete your campaign details across 7 steps to submit for review.',
                          style: TextStyle(
                            fontFamily: 'Cairo',
                            fontSize: 12,
                            color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                          ),
                        ),
                      ],
                    ),
                  ),

                  // 3. Compact Horizontal Scrollable 7-Step Progress Bar
                  RepresentativeWizardStepper(
                    currentStep: p.currentStep,
                    isCompleted: p.isStepCompleted,
                    hasWarning: p.isStepIncompleteWarning,
                    canNavigateAhead: p.hasDraft,
                    onStepTapped: (idx) async {
                      if (idx > 0 && !p.hasDraft && p.canEdit) {
                        final saved = await p.saveBasicDraft(isRtl: isRtl);
                        if (!saved) return;
                      }
                      p.goToStep(idx);
                      _scrollTop();
                    },
                  ),

                  // 4. Main Step Body
                  Expanded(
                    child: p.isLoading
                        ? Center(
                            child: CircularProgressIndicator(
                              color: isDark ? AppColors.gold : AppColors.deepEmerald,
                            ),
                          )
                        : (!p.isCompanyApproved && !p.hasDraft)
                            ? _buildCompanyBlockedState(isDark, isRtl)
                            : SingleChildScrollView(
                                controller: _bodyScrollCtrl,
                                padding: const EdgeInsets.fromLTRB(14, 12, 14, 18),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.stretch,
                                  children: [
                                    // Changes Requested Admin Feedback Banner
                                    if (p.isChangesRequested && feedbackNotes != null && feedbackNotes.isNotEmpty)
                                      _buildFeedbackBanner(feedbackNotes, isDark, isRtl),

                                    // Inline Error / Success Alerts
                                    if (p.errorMessage != null && p.errorMessage!.isNotEmpty)
                                      _buildAlertBanner(
                                        key: const Key('wizard_error_banner'),
                                        message: p.errorMessage!,
                                        isError: true,
                                        isDark: isDark,
                                      ),
                                    if (p.successMessage != null && p.successMessage!.isNotEmpty)
                                      _buildAlertBanner(
                                        key: const Key('wizard_success_banner'),
                                        message: p.successMessage!,
                                        isError: false,
                                        isDark: isDark,
                                      ),

                                    // Active Step Content (Strict Canonical Order)
                                    _buildCurrentStepContent(p, context),
                                  ],
                                ),
                              ),
                  ),

                  // 5. Wizard Action Bar (Previous / Save Draft / Next)
                  if (!p.isLoading && (p.isCompanyApproved || p.hasDraft))
                    _buildActionFooter(p, isDark, isRtl),
                ],
              ),
            ),
            // 6. Representative Bottom Navigation (Index 2: إنشاء حملة Active)
            bottomNavigationBar: const RepresentativeBottomNavBar(
              currentIndex: 2,
            ),
          ),
        );
        },
      ),
    );
  }

  Widget _buildCurrentStepContent(
    RepresentativeCampaignWizardProvider p,
    BuildContext context,
  ) {
    switch (p.currentStep) {
      case 0:
        return WizardStep1Basic(provider: p);
      case 1:
        return WizardStep2Accommodation(provider: p);
      case 2:
        return WizardStep3Transportation(provider: p);
      case 3:
        return WizardStep4Meals(provider: p);
      case 4:
        return WizardStep5Services(provider: p);
      case 5:
        return WizardStep6Documents(provider: p);
      case 6:
      default:
        return WizardStep7Review(
          provider: p,
          onSubmittedSuccess: () {
            context.read<RepresentativeDashboardProvider?>()?.refresh();
          },
        );
    }
  }

  Widget _buildActionFooter(
    RepresentativeCampaignWizardProvider p,
    bool isDark,
    bool isRtl,
  ) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : Colors.white,
        border: Border(
          top: BorderSide(color: isDark ? AppColors.darkBorder : AppColors.lightBorder),
        ),
      ),
      child: Row(
        children: [
          // Previous Button
          if (p.currentStep > 0) ...[
            OutlinedButton.icon(
              key: const Key('wizard_prev_btn'),
              onPressed: p.isSaving
                  ? null
                  : () {
                      p.previousStep();
                      _scrollTop();
                    },
              icon: Icon(isRtl ? Icons.arrow_forward_ios_rounded : Icons.arrow_back_ios_rounded, size: 13),
              label: Text(
                isRtl ? 'السابق' : 'Previous',
                style: const TextStyle(fontFamily: 'Cairo', fontSize: 12, fontWeight: FontWeight.w700),
              ),
              style: OutlinedButton.styleFrom(
                foregroundColor: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                side: BorderSide(color: isDark ? AppColors.darkBorder : AppColors.lightBorder),
                minimumSize: Size.zero,
                tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(9)),
              ),
            ),
            const SizedBox(width: 6),
          ],

          // Save Draft Button
          if (p.canEdit)
            Expanded(
              child: OutlinedButton.icon(
                key: const Key('wizard_save_draft_btn'),
                onPressed: p.isSaving
                    ? null
                    : () async {
                        final saved = await p.saveBasicDraft(isRtl: isRtl);
                        if (saved && mounted) {
                          context.read<RepresentativeDashboardProvider?>()?.refresh();
                        }
                      },
                icon: p.isSaving
                    ? const SizedBox(width: 13, height: 13, child: CircularProgressIndicator(strokeWidth: 2))
                    : const Icon(Icons.save_outlined, size: 15),
                label: Text(
                  isRtl ? 'حفظ كمسودة' : 'Save as Draft',
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontFamily: 'Cairo', fontSize: 11.5, fontWeight: FontWeight.w700),
                ),
                style: OutlinedButton.styleFrom(
                  foregroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                  side: BorderSide(color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.5)),
                  minimumSize: Size.zero,
                  tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 8),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(9)),
                ),
              ),
            )
          else
            const Spacer(),

          // Next Button (Steps 1..6)
          if (p.currentStep < 6) ...[
            const SizedBox(width: 6),
            ElevatedButton.icon(
              key: const Key('wizard_next_btn'),
              onPressed: p.isSaving
                  ? null
                  : () async {
                      final ok = await p.nextStep(isRtl: isRtl);
                      if (ok) {
                        _scrollTop();
                      }
                    },
              icon: Text(
                isRtl ? 'التالي' : 'Next',
                style: const TextStyle(fontFamily: 'Cairo', fontSize: 12, fontWeight: FontWeight.w800),
              ),
              label: Icon(isRtl ? Icons.arrow_back_ios_rounded : Icons.arrow_forward_ios_rounded, size: 13),
              style: ElevatedButton.styleFrom(
                backgroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                foregroundColor: isDark ? AppColors.darkSurface : Colors.white,
                minimumSize: Size.zero,
                tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(9)),
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildStatusChip(String status, bool isDark, bool isRtl) {
    final s = status.toLowerCase();
    Color color = const Color(0xFF64748B);
    String label = status;

    if (s == 'draft') {
      color = const Color(0xFF64748B);
      label = isRtl ? 'مسودة' : 'Draft';
    } else if (s == 'changes_requested') {
      color = const Color(0xFFDC2626);
      label = isRtl ? 'مطلوب تعديلات' : 'Changes Requested';
    } else if (s == 'submitted' || s == 'under_review') {
      color = const Color(0xFFD97706);
      label = isRtl ? 'قيد المراجعة' : 'Under Review';
    } else if (s == 'published' || s == 'approved') {
      color = const Color(0xFF047857);
      label = isRtl ? 'منشورة' : 'Published';
    }

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.14),
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: color.withValues(alpha: 0.45)),
      ),
      child: Text(
        label,
        style: TextStyle(fontFamily: 'Cairo', fontSize: 10.5, fontWeight: FontWeight.w800, color: color),
      ),
    );
  }

  Widget _buildFeedbackBanner(String notes, bool isDark, bool isRtl) {
    return Container(
      key: const Key('wizard_changes_requested_banner'),
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: const Color(0xFFDC2626).withValues(alpha: isDark ? 0.16 : 0.08),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: const Color(0xFFDC2626).withValues(alpha: 0.5)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Icon(Icons.edit_notifications_outlined, color: Color(0xFFDC2626), size: 20),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  isRtl ? 'ملاحظات الإدارة (مطلوب تعديلات)' : 'Admin Review Notes (Changes Requested)',
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 12.5,
                    fontWeight: FontWeight.w800,
                    color: isDark ? const Color(0xFFFCA5A5) : const Color(0xFF991B1B),
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  notes,
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 12,
                    color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildAlertBanner({
    Key? key,
    required String message,
    required bool isError,
    required bool isDark,
  }) {
    final color = isError ? const Color(0xFFDC2626) : const Color(0xFF047857);
    return Container(
      key: key,
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      decoration: BoxDecoration(
        color: color.withValues(alpha: isDark ? 0.16 : 0.08),
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: color.withValues(alpha: 0.45)),
      ),
      child: Row(
        children: [
          Icon(
            isError ? Icons.error_outline_rounded : Icons.check_circle_outline_rounded,
            size: 18,
            color: color,
          ),
          const SizedBox(width: 8),
          Expanded(
            child: Text(
              message,
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 12,
                fontWeight: FontWeight.w700,
                color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildCompanyBlockedState(bool isDark, bool isRtl) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(Icons.business_center_outlined, size: 48, color: isDark ? AppColors.gold : AppColors.deepEmerald),
            const SizedBox(height: 12),
            Text(
              isRtl ? 'يلزم اعتماد ملف الشركة أولاً' : 'Approved Company Profile Required',
              style: const TextStyle(fontFamily: 'Cairo', fontSize: 16, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 6),
            Text(
              isRtl
                  ? 'حسابك غير مرتبط بشركة حج معتمدة حالياً. يرجى إكمال واعتماد بيانات المنشأة قبل إنشاء مسودة حملة.'
                  : 'Your account is not linked to an approved company yet. Please complete company approval before creating a campaign.',
              textAlign: TextAlign.center,
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 12.5,
                color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

