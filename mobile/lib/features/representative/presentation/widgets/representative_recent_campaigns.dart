import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/widgets/hajjk_network_image.dart';
import '../../data/models/representative_dashboard_model.dart';

/// Recent Campaigns Section for Representative Dashboard
/// Shows up to 3-5 latest owned campaigns with status badges and view actions.
class RepresentativeRecentCampaigns extends StatelessWidget {
  final List<RepresentativeCampaignItemModel> campaigns;

  const RepresentativeRecentCampaigns({
    super.key,
    required this.campaigns,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final isRtl = context.isRtl;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        // Section Header
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Row(
              children: [
                Icon(
                  Icons.campaign_outlined,
                  size: 20,
                  color: isDark ? AppColors.gold : AppColors.deepEmerald,
                ),
                const SizedBox(width: 8),
                Text(
                  isRtl ? 'أحدث الحملات' : 'Recent Campaigns',
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 16,
                    fontWeight: FontWeight.bold,
                    color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                  ),
                ),
              ],
            ),
            TextButton(
              onPressed: () {
                Navigator.of(context).pushNamed(AppRoutes.representativeCampaigns);
              },
              child: Text(
                isRtl ? 'عرض الكل' : 'View All',
                style: TextStyle(
                  fontFamily: 'Cairo',
                  fontSize: 12.5,
                  fontWeight: FontWeight.w700,
                  color: isDark ? AppColors.gold : AppColors.deepEmerald,
                ),
              ),
            ),
          ],
        ),
        const SizedBox(height: 10),

        if (campaigns.isEmpty)
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 24),
            decoration: BoxDecoration(
              color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(
                color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
              ),
            ),
            child: Column(
              children: [
                Icon(
                  Icons.inbox_outlined,
                  size: 36,
                  color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                ),
                const SizedBox(height: 10),
                Text(
                  isRtl ? 'لا توجد حملات مسجلة حالياً' : 'No campaigns registered yet',
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 13,
                    color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                  ),
                ),
              ],
            ),
          )
        else
          ListView.separated(
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            itemCount: campaigns.take(3).length,
            separatorBuilder: (context, index) => const SizedBox(height: 10),
            itemBuilder: (context, index) {
              final campaign = campaigns[index];
              return _buildCampaignRow(context, campaign, isDark, isRtl);
            },
          ),
      ],
    );
  }

  Widget _buildCampaignRow(
    BuildContext context,
    RepresentativeCampaignItemModel campaign,
    bool isDark,
    bool isRtl,
  ) {
    final statusColor = _resolveStatusColor(campaign.status, isDark);
    final statusLabel = _resolveStatusLabel(campaign.status, isRtl);

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
        ),
      ),
      child: Row(
        children: [
          // Thumbnail / Cover Image with Hajjk Fallback
          HajjkNetworkImage(
            imageUrl: campaign.imageUrl,
            width: 42,
            height: 42,
            fit: BoxFit.cover,
            borderRadius: BorderRadius.circular(10),
            fallbackIcon: Icons.mosque_outlined,
            fallbackIconSize: 22,
            fallbackBackgroundColor:
                (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.1),
            fallbackIconColor: isDark ? AppColors.gold : AppColors.deepEmerald,
          ),
          const SizedBox(width: 12),

          // Name & Season
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  isRtl ? campaign.nameAr : (campaign.nameEn.isNotEmpty ? campaign.nameEn : campaign.nameAr),
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 13.5,
                    fontWeight: FontWeight.bold,
                    color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
                const SizedBox(height: 2),
                Text(
                  campaign.seasonYear ?? 'موسم حج 1448هـ',
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 11,
                    color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                  ),
                ),
              ],
            ),
          ),

          const SizedBox(width: 8),

          // Canonical Status Badge
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
            decoration: BoxDecoration(
              color: statusColor.withValues(alpha: 0.12),
              borderRadius: BorderRadius.circular(8),
              border: Border.all(color: statusColor.withValues(alpha: 0.3)),
            ),
            child: Text(
              statusLabel,
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 10.5,
                fontWeight: FontWeight.w700,
                color: statusColor,
              ),
            ),
          ),

          const SizedBox(width: 6),

          // Compact View Action
          IconButton(
            icon: const Icon(Icons.arrow_forward_ios_rounded, size: 14),
            color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
            padding: EdgeInsets.zero,
            constraints: const BoxConstraints(),
            onPressed: () {
              Navigator.of(context).pushNamed(
                AppRoutes.campaignDetails,
                arguments: {'id': campaign.id},
              );
            },
          ),
        ],
      ),
    );
  }

  Color _resolveStatusColor(String status, bool isDark) {
    switch (status) {
      case 'approved':
      case 'published':
        return AppColors.statusVerified;
      case 'submitted':
      case 'under_review':
        return Colors.amber.shade700;
      case 'changes_requested':
        return Colors.deepOrange;
      case 'rejected':
        return AppColors.statusRejected;
      case 'draft':
      default:
        return isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted;
    }
  }

  String _resolveStatusLabel(String status, bool isRtl) {
    switch (status) {
      case 'published':
        return isRtl ? 'منشورة' : 'Published';
      case 'approved':
        return isRtl ? 'معتمدة' : 'Approved';
      case 'under_review':
      case 'submitted':
        return isRtl ? 'قيد المراجعة' : 'Under Review';
      case 'changes_requested':
        return isRtl ? 'مطلوب تعديلات' : 'Changes Requested';
      case 'rejected':
        return isRtl ? 'مرفوضة' : 'Rejected';
      case 'draft':
      default:
        return isRtl ? 'مسودة' : 'Draft';
    }
  }
}
