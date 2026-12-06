import 'package:flutter/material.dart';
import '../../../../../app/localization/app_localization.dart';
import '../../../../../app/theme/app_colors.dart';
import '../../../data/models/campaign_wizard_model.dart';
import '../../controllers/representative_campaign_wizard_provider.dart';
import 'wizard_shared_ui.dart';

class WizardStep7Review extends StatelessWidget {
  final RepresentativeCampaignWizardProvider provider;
  final VoidCallback? onSubmittedSuccess;

  const WizardStep7Review({
    super.key,
    required this.provider,
    this.onSubmittedSuccess,
  });

  @override
  Widget build(BuildContext context) {
    final p = provider;
    final w = p.wizard;
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final isRtl = context.isRtl;

    if (w == null) {
      return WizardEmptyBanner(
        icon: Icons.info_outline_rounded,
        message: isRtl
            ? 'يرجى حفظ البيانات الأساسية في الخطوة الأولى أولاً للمتابعة.'
            : 'Please save basic information in Step 1 first.',
      );
    }

    final review = w.review;
    final readiness = review?.readinessPercentage ?? 0;
    final missing = review?.missingSections ?? const <WizardReviewStepModel>[];
    final canSubmit = review?.canSubmit ?? false;
    final canEdit = p.canEdit;

    final catName = isRtl
        ? (w.categoryNameAr ?? w.categoryNameEn ?? (isRtl ? 'غير محدد' : 'Not specified'))
        : (w.categoryNameEn ?? w.categoryNameAr ?? 'Not specified');

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        // 1. Regulatory Pre-submission Notice
        Container(
          margin: const EdgeInsets.only(bottom: 12),
          padding: const EdgeInsets.all(12),
          decoration: BoxDecoration(
            color: (isDark ? AppColors.gold : const Color(0xFFD4AF37)).withValues(alpha: 0.14),
            borderRadius: BorderRadius.circular(12),
            border: Border.all(color: (isDark ? AppColors.gold : const Color(0xFFD4AF37)).withValues(alpha: 0.55)),
          ),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Icon(Icons.shield_outlined, size: 22, color: isDark ? AppColors.gold : const Color(0xFF92400E)),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      isRtl ? 'تنبيه نظامي قبل الإرسال' : 'Regulatory Notice Before Submission',
                      style: TextStyle(
                        fontFamily: 'Cairo',
                        fontSize: 12.5,
                        fontWeight: FontWeight.w800,
                        color: isDark ? AppColors.gold : const Color(0xFF78350F),
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      isRtl
                          ? 'سيتم إرسال الحملة إلى إدارة حجك للمراجعة، ولن تظهر في الموقع العام حتى تتم الموافقة عليها.'
                          : 'The campaign will be submitted to Hajjk administration for review, and will not appear publicly until approved.',
                      style: TextStyle(
                        fontFamily: 'Cairo',
                        fontSize: 11.5,
                        color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),

        // 2. Canonical Readiness Progress Card
        WizardSectionCard(
          title: isRtl ? 'جاهزية الحملة للإرسال: $readiness%' : 'Campaign Readiness: $readiness%',
          subtitle: missing.isEmpty
              ? (isRtl ? 'جميع المتطلبات الأساسية مكتملة وجاهزة للإرسال.' : 'All required sections are complete.')
              : (isRtl
                  ? 'أقسام مطلوبة غير مكتملة: ${missing.map((m) => m.titleAr).join('، ')}'
                  : 'Incomplete required sections: ${missing.map((m) => m.titleEn).join(', ')}'),
          icon: Icons.verified_outlined,
          child: ClipRRect(
            borderRadius: BorderRadius.circular(6),
            child: LinearProgressIndicator(
              value: (readiness / 100.0).clamp(0.0, 1.0),
              minHeight: 8,
              backgroundColor: isDark ? AppColors.darkBackground : const Color(0xFFEAE3D2),
              color: missing.isEmpty
                  ? (isDark ? AppColors.gold : AppColors.deepEmerald)
                  : const Color(0xFFD97706),
            ),
          ),
        ),

        // 3. Six Grouped Review Cards
        _ReviewSectionSummaryCard(
          stepIndex: 0,
          title: isRtl ? '1. البيانات الأساسية وصورة الغلاف' : '1. Basic Information & Cover',
          stepStatus: review?.steps[1]?.status ?? ((w.campaignNameAr.isNotEmpty && w.hasCover) ? 'complete' : 'incomplete'),
          isRequired: true,
          canEdit: canEdit,
          isDark: isDark,
          isRtl: isRtl,
          summaryLines: [
            '${isRtl ? 'اسم الحملة:' : 'Name:'} ${w.campaignNameAr}',
            '${isRtl ? 'التصنيف:' : 'Category:'} $catName',
            '${isRtl ? 'الموسم:' : 'Season:'} ${w.seasonYear}',
            '${isRtl ? 'السعر:' : 'Price:'} ${w.price != null ? '${w.price} ${w.priceCurrency}' : (isRtl ? 'غير محدد' : 'Not set')}',
            '${isRtl ? 'صورة الغلاف:' : 'Cover Image:'} ${w.hasCover ? (isRtl ? 'مرفوعة' : 'Uploaded') : (isRtl ? 'مفقودة' : 'Missing')}',
          ],
          onEdit: () => p.goToStep(0),
        ),
        _ReviewSectionSummaryCard(
          stepIndex: 1,
          title: isRtl ? '2. السكن والإقامة' : '2. Accommodation',
          stepStatus: review?.steps[2]?.status ?? (w.housing.isNotEmpty ? 'complete' : 'incomplete'),
          isRequired: true,
          canEdit: canEdit,
          isDark: isDark,
          isRtl: isRtl,
          summaryLines: w.housing.isEmpty
              ? [isRtl ? 'لم يتم إضافة مقرات سكن بعد.' : 'No accommodation added yet.']
              : w.housing
                  .map((h) => '${h.accommodationName} (${isRtl ? h.locationNameAr : h.locationNameEn})')
                  .toList(),
          onEdit: () => p.goToStep(1),
        ),
        _ReviewSectionSummaryCard(
          stepIndex: 2,
          title: isRtl ? '3. النقل والتفويج' : '3. Transportation',
          stepStatus: review?.steps[3]?.status ?? (w.transportation.isNotEmpty ? 'complete' : 'incomplete'),
          isRequired: true,
          canEdit: canEdit,
          isDark: isDark,
          isRtl: isRtl,
          summaryLines: w.transportation.isEmpty
              ? [isRtl ? 'لم يتم إضافة مسارات نقل بعد.' : 'No transportation routes added yet.']
              : w.transportation
                  .map((t) => '${t.origin} ← ${t.destination} (${isRtl ? t.modeNameAr : t.modeNameEn})')
                  .toList(),
          onEdit: () => p.goToStep(2),
        ),
        _ReviewSectionSummaryCard(
          stepIndex: 3,
          title: isRtl ? '4. الوجبات والإعاشة' : '4. Meals & Catering',
          stepStatus: review?.steps[4]?.status ?? (w.meals.isNotEmpty ? 'complete' : 'incomplete'),
          isRequired: true,
          canEdit: canEdit,
          isDark: isDark,
          isRtl: isRtl,
          summaryLines: w.meals.isEmpty
              ? [isRtl ? 'لم يتم إضافة وجبات بعد.' : 'No meals added yet.']
              : w.meals.map((m) => '${m.mealNameAr} (${isRtl ? m.typeNameAr : m.typeNameEn})').toList(),
          onEdit: () => p.goToStep(3),
        ),
        _ReviewSectionSummaryCard(
          stepIndex: 4,
          title: isRtl ? '5. الخدمات الإضافية' : '5. Additional Services',
          stepStatus: review?.steps[5]?.status ?? (w.services.isNotEmpty ? 'complete' : 'not_required'),
          isRequired: false,
          canEdit: canEdit,
          isDark: isDark,
          isRtl: isRtl,
          summaryLines: w.services.isEmpty
              ? [isRtl ? 'اختياري · لم يتم تحديد خدمات إضافية.' : 'Optional · No extra services selected.']
              : [
                  w.services
                      .map((s) => isRtl ? s.serviceNameAr : s.serviceNameEn)
                      .join(' · '),
                ],
          onEdit: () => p.goToStep(4),
        ),
        _ReviewSectionSummaryCard(
          stepIndex: 5,
          title: isRtl ? '6. المستندات والتراخيص' : '6. Documents',
          stepStatus: review?.steps[6]?.status ?? (w.documents.isNotEmpty ? 'complete' : 'incomplete'),
          isRequired: true,
          canEdit: canEdit,
          isDark: isDark,
          isRtl: isRtl,
          summaryLines: w.documents.isEmpty
              ? [isRtl ? 'لم يتم رفع أي مستند رسمي بعد.' : 'No official documents uploaded yet.']
              : w.documents.map((d) => '${d.originalFilename} (${d.documentType})').toList(),
          onEdit: () => p.goToStep(5),
        ),

        const SizedBox(height: 8),

        // 4. Final Submission CTA
        if (canEdit)
          SizedBox(
            height: 46,
            child: ElevatedButton.icon(
              key: const Key('wizard_submit_review_btn'),
              onPressed: (canSubmit && !p.isSaving)
                  ? () async {
                      final ok = await p.submitForReview(isRtl: isRtl);
                      if (ok) {
                        onSubmittedSuccess?.call();
                      }
                    }
                  : null,
              icon: p.isSaving
                  ? const SizedBox(
                      width: 16,
                      height: 16,
                      child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                    )
                  : const Icon(Icons.send_rounded, size: 18),
              label: Text(
                isRtl ? 'إرسال للمراجعة' : 'Submit for Review',
                style: const TextStyle(fontFamily: 'Cairo', fontSize: 14, fontWeight: FontWeight.w800),
              ),
              style: ElevatedButton.styleFrom(
                backgroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                foregroundColor: isDark ? AppColors.darkSurface : Colors.white,
                disabledBackgroundColor: isDark ? Colors.white12 : Colors.grey.shade300,
                disabledForegroundColor: isDark ? Colors.white38 : Colors.grey.shade600,
                minimumSize: Size.zero,
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
              ),
            ),
          )
        else
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: AppColors.deepEmerald.withValues(alpha: 0.1),
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: AppColors.deepEmerald.withValues(alpha: 0.3)),
            ),
            child: Row(
              children: [
                const Icon(Icons.lock_outline_rounded, color: AppColors.deepEmerald),
                const SizedBox(width: 10),
                Expanded(
                  child: Text(
                    isRtl
                        ? 'الحملة في حالة "${w.submissionStatus}" ولا يمكن تعديلها حالياً.'
                        : 'Campaign status is "${w.submissionStatus}" and cannot be edited right now.',
                    style: const TextStyle(fontFamily: 'Cairo', fontSize: 12.5, fontWeight: FontWeight.w700),
                  ),
                ),
              ],
            ),
          ),
      ],
    );
  }
}

class _ReviewSectionSummaryCard extends StatelessWidget {
  final int stepIndex;
  final String title;
  final String stepStatus;
  final bool isRequired;
  final bool canEdit;
  final bool isDark;
  final bool isRtl;
  final List<String> summaryLines;
  final VoidCallback onEdit;

  const _ReviewSectionSummaryCard({
    required this.stepIndex,
    required this.title,
    required this.stepStatus,
    required this.isRequired,
    required this.canEdit,
    required this.isDark,
    required this.isRtl,
    required this.summaryLines,
    required this.onEdit,
  });

  @override
  Widget build(BuildContext context) {
    final bool isComplete = stepStatus == 'complete';
    final bool isOptionalPending = !isRequired && !isComplete;

    final Color badgeBg = isComplete
        ? const Color(0xFF047857).withValues(alpha: 0.14)
        : (isOptionalPending
            ? Colors.grey.withValues(alpha: 0.14)
            : const Color(0xFFDC2626).withValues(alpha: 0.14));
    final Color badgeFg = isComplete
        ? (isDark ? const Color(0xFF34D399) : const Color(0xFF047857))
        : (isOptionalPending
            ? (isDark ? AppColors.darkTextMuted : AppColors.lightTextSecondary)
            : (isDark ? const Color(0xFFF87171) : const Color(0xFFB91C1C)));
    final String badgeText = isComplete
        ? (isRtl ? 'مكتمل' : 'Complete')
        : (isOptionalPending ? (isRtl ? 'اختياري' : 'Optional') : (isRtl ? 'مطلوب' : 'Incomplete'));

    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : Colors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: isDark ? AppColors.darkBorder : AppColors.lightBorder),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  title,
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 13,
                    fontWeight: FontWeight.w800,
                    color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                  ),
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                decoration: BoxDecoration(color: badgeBg, borderRadius: BorderRadius.circular(8)),
                child: Text(
                  badgeText,
                  style: TextStyle(fontFamily: 'Cairo', fontSize: 10.5, fontWeight: FontWeight.w700, color: badgeFg),
                ),
              ),
              if (canEdit) ...[
                const SizedBox(width: 6),
                TextButton(
                  key: Key('wizard_review_edit_step_$stepIndex'),
                  onPressed: onEdit,
                  style: TextButton.styleFrom(
                    minimumSize: Size.zero,
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                    tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                  ),
                  child: Text(
                    isRtl ? 'تعديل' : 'Edit',
                    style: TextStyle(
                      fontFamily: 'Cairo',
                      fontSize: 11.5,
                      fontWeight: FontWeight.w700,
                      color: isDark ? AppColors.gold : AppColors.deepEmerald,
                    ),
                  ),
                ),
              ],
            ],
          ),
          const SizedBox(height: 6),
          ...summaryLines.take(4).map(
                (line) => Padding(
                  padding: const EdgeInsets.only(bottom: 2),
                  child: Text(
                    '• $line',
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      fontFamily: 'Cairo',
                      fontSize: 11.5,
                      color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                    ),
                  ),
                ),
              ),
        ],
      ),
    );
  }
}

