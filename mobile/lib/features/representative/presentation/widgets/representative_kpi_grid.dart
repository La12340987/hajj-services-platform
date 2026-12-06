import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/theme/app_colors.dart';
import '../../data/models/representative_dashboard_model.dart';

/// 4-Card Responsive KPI Grid for Representative Dashboard
/// 1. إجمالي حملاتي
/// 2. معتمدة
/// 3. قيد المراجعة
/// 4. مطلوب تعديلات
class RepresentativeKpiGrid extends StatelessWidget {
  final RepresentativeKpiModel kpis;

  const RepresentativeKpiGrid({
    super.key,
    required this.kpis,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final isRtl = context.isRtl;

    return Column(
      children: [
        Row(
          children: [
            Expanded(
              child: _buildKpiCard(
                title: isRtl ? 'إجمالي حملاتي' : 'Total Campaigns',
                value: kpis.total.toString(),
                icon: Icons.campaign_rounded,
                iconColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                accentColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                isDark: isDark,
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: _buildKpiCard(
                title: isRtl ? 'معتمدة' : 'Approved',
                value: kpis.approved.toString(),
                icon: Icons.check_circle_outline_rounded,
                iconColor: AppColors.statusVerified,
                accentColor: AppColors.statusVerified,
                isDark: isDark,
              ),
            ),
          ],
        ),
        const SizedBox(height: 12),
        Row(
          children: [
            Expanded(
              child: _buildKpiCard(
                title: isRtl ? 'قيد المراجعة' : 'Under Review',
                value: kpis.underReview.toString(),
                icon: Icons.hourglass_top_rounded,
                iconColor: Colors.amber.shade700,
                accentColor: Colors.amber.shade700,
                isDark: isDark,
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: _buildKpiCard(
                title: isRtl ? 'مطلوب تعديلات' : 'Changes Requested',
                value: kpis.changesRequested.toString(),
                icon: Icons.edit_note_rounded,
                iconColor: Colors.deepOrange,
                accentColor: Colors.deepOrange,
                isDark: isDark,
              ),
            ),
          ],
        ),
      ],
    );
  }

  Widget _buildKpiCard({
    required String title,
    required String value,
    required IconData icon,
    required Color iconColor,
    required Color accentColor,
    required bool isDark,
  }) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
          width: 1,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.2 : 0.04),
            blurRadius: 10,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Container(
                padding: const EdgeInsets.all(7),
                decoration: BoxDecoration(
                  color: iconColor.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Icon(icon, size: 20, color: iconColor),
              ),
              Text(
                value,
                style: TextStyle(
                  fontFamily: 'Cairo',
                  fontSize: 22,
                  fontWeight: FontWeight.w800,
                  color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Text(
            title,
            style: TextStyle(
              fontFamily: 'Cairo',
              fontSize: 12,
              fontWeight: FontWeight.w600,
              color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
            ),
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
          ),
        ],
      ),
    );
  }
}

