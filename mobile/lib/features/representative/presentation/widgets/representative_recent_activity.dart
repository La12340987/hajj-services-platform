import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/theme/app_colors.dart';
import '../../data/models/representative_dashboard_model.dart';

/// Recent Activity Section for Representative Dashboard
/// Shows authentic activity logs or a lightweight supported empty state.
class RepresentativeRecentActivity extends StatelessWidget {
  final List<RepresentativeActivityItemModel> activities;

  const RepresentativeRecentActivity({
    super.key,
    required this.activities,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final isRtl = context.isRtl;

    if (activities.isEmpty) {
      return const SizedBox.shrink();
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Row(
          children: [
            Icon(
              Icons.history_rounded,
              size: 20,
              color: isDark ? AppColors.gold : AppColors.deepEmerald,
            ),
            const SizedBox(width: 8),
            Text(
              isRtl ? 'آخر العمليات والتحديثات' : 'Recent Activity',
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 16,
                fontWeight: FontWeight.bold,
                color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
              ),
            ),
          ],
        ),
        const SizedBox(height: 10),
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
          decoration: BoxDecoration(
            color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
            borderRadius: BorderRadius.circular(16),
            border: Border.all(
              color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
            ),
          ),
          child: ListView.separated(
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            itemCount: activities.take(4).length,
            separatorBuilder: (context, index) => Divider(
              color: isDark ? AppColors.darkBorderSubtle : AppColors.lightBorderSubtle,
              height: 16,
            ),
            itemBuilder: (context, index) {
              final act = activities[index];
              return Row(
                children: [
                  Container(
                    padding: const EdgeInsets.all(6),
                    decoration: BoxDecoration(
                      color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.1),
                      shape: BoxShape.circle,
                    ),
                    child: Icon(
                      Icons.check_circle_outline_rounded,
                      size: 16,
                      color: isDark ? AppColors.gold : AppColors.deepEmerald,
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          _formatAction(act.action, isRtl),
                          style: TextStyle(
                            fontFamily: 'Cairo',
                            fontSize: 12.5,
                            fontWeight: FontWeight.w600,
                            color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                          ),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                        if (act.createdAt != null) ...[
                          const SizedBox(height: 1),
                          Text(
                            act.createdAt!,
                            style: TextStyle(
                              fontFamily: 'Cairo',
                              fontSize: 10.5,
                              color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                            ),
                          ),
                        ],
                      ],
                    ),
                  ),
                ],
              );
            },
          ),
        ),
      ],
    );
  }

  String _formatAction(String action, bool isRtl) {
    if (isRtl) {
      if (action.contains('submit')) return 'تم تقديم الحملة للمراجعة';
      if (action.contains('approved')) return 'تم اعتماد الحملة رسمياً';
      if (action.contains('changes')) return 'طلب تعديلات على بيانات الحملة';
      if (action.contains('create')) return 'إنشاء مسودة حملة جديدة';
      if (action.contains('update')) return 'تحديث بيانات الحملة';
      return action;
    }
    return action.replaceAll('_', ' ').toUpperCase();
  }
}
