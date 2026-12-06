import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';
import '../../data/models/representative_dashboard_model.dart';

/// Review Requests / Action Required Banner Widget
/// Displays actionable feedback if campaigns require changes or are under review.
class RepresentativeReviewRequests extends StatelessWidget {
  final RepresentativeKpiModel kpis;
  final int alertCount;

  const RepresentativeReviewRequests({
    super.key,
    required this.kpis,
    this.alertCount = 0,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final isRtl = context.isRtl;

    final hasChanges = kpis.changesRequested > 0;
    final hasPending = kpis.underReview > 0;

    if (!hasChanges && !hasPending && alertCount == 0) {
      return const SizedBox.shrink();
    }

    final bannerColor = hasChanges
        ? Colors.deepOrange
        : (isDark ? AppColors.gold : AppColors.deepEmerald);

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: bannerColor.withValues(alpha: 0.35),
          width: 1.2,
        ),
        boxShadow: [
          BoxShadow(
            color: bannerColor.withValues(alpha: isDark ? 0.2 : 0.06),
            blurRadius: 10,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Row(
        children: [
          Container(
            padding: const EdgeInsets.all(9),
            decoration: BoxDecoration(
              color: bannerColor.withValues(alpha: 0.12),
              borderRadius: BorderRadius.circular(12),
            ),
            child: Icon(
              hasChanges ? Icons.warning_amber_rounded : Icons.pending_actions_rounded,
              size: 22,
              color: bannerColor,
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  hasChanges
                      ? (isRtl ? 'ملاحظات وتعديلات مطلوبة' : 'Action Required / Changes Requested')
                      : (isRtl ? 'طلبات قيد المراجعة الإدارية' : 'Submissions Under Review'),
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 13.5,
                    fontWeight: FontWeight.bold,
                    color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  hasChanges
                      ? (isRtl
                          ? 'لديك ${kpis.changesRequested} حملة تتطلب مراجعة الملاحظات وإعادة الإرسال.'
                          : '${kpis.changesRequested} campaign(s) require modifications.')
                      : (isRtl
                          ? 'لديك ${kpis.underReview} حملة قيد المراجعة من الإدارة العامة.'
                          : '${kpis.underReview} campaign(s) are currently under admin review.'),
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 11,
                    color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(width: 8),
          ElevatedButton(
            key: const Key('rep_review_follow_up_btn'),
            onPressed: () {
              Navigator.of(context).pushNamed(AppRoutes.representativeReview);
            },
            style: ElevatedButton.styleFrom(
              backgroundColor: bannerColor,
              foregroundColor: Colors.white,
              minimumSize: Size.zero,
              tapTargetSize: MaterialTapTargetSize.shrinkWrap,
              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
              elevation: 0,
            ),
            child: Text(
              isRtl ? 'متابعة الآن' : 'Review Now',
              style: const TextStyle(
                fontFamily: 'Cairo',
                fontSize: 11.5,
                fontWeight: FontWeight.bold,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
