import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/utils/trust_evaluator.dart';
import '../../data/models/campaign_service_model.dart';

/// Card presenting a published campaign's service offering with full provenance, pricing attribution, and trust verification
class CampaignServiceCard extends StatelessWidget {
  final CampaignServiceModel item;

  const CampaignServiceCard({
    super.key,
    required this.item,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final langCode = Localizations.localeOf(context).languageCode;

    final serviceName = item.localizedName(langCode);
    final details = item.localizedDetails(langCode);
    final campaignName = item.localizedCampaignName(langCode);
    final companyName = item.localizedCompanyName(langCode);
    final trustStatus = TrustEvaluator.parseStatus(item.verificationSummary);

    return Container(
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
          width: 1,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.3 : 0.05),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      clipBehavior: Clip.antiAlias,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // 1. Header Bar: Pricing/Inclusion Badge + Category Badge + Trust Badge
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
            color: isDark ? AppColors.darkSurfaceSecondary : AppColors.warmCream.withValues(alpha: 0.5),
            child: Wrap(
              spacing: 8,
              runSpacing: 6,
              alignment: WrapAlignment.spaceBetween,
              crossAxisAlignment: WrapCrossAlignment.center,
              children: [
                // Inclusion / Cost Badge
                _buildInclusionBadge(context),

                // Category Badge (if available)
                if (item.category != null && item.category!.isNotEmpty)
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3.5),
                    decoration: BoxDecoration(
                      color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
                      borderRadius: BorderRadius.circular(8),
                      border: Border.all(
                        color: isDark ? AppColors.darkBorderSubtle : AppColors.lightBorderSubtle,
                        width: 1,
                      ),
                    ),
                    child: Text(
                      _translateCategory(context, item.category!),
                      style: TextStyle(
                        fontFamily: 'Cairo',
                        fontSize: 11,
                        fontWeight: FontWeight.w600,
                        color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                      ),
                    ),
                  ),

                // Trust Status Badge
                _buildTrustBadge(context, trustStatus),
              ],
            ),
          ),

          Padding(
            padding: const EdgeInsets.all(16.0),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // 2. Service Title & Icon
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Container(
                      width: 36,
                      height: 36,
                      decoration: BoxDecoration(
                        color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.12),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Icon(
                        _resolveIcon(item.icon, item.code),
                        size: 20,
                        color: isDark ? AppColors.gold : AppColors.deepEmerald,
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Text(
                        serviceName.isNotEmpty ? serviceName : context.tr('common.not_available'),
                        style: TextStyle(
                          fontFamily: 'Cairo',
                          fontSize: 15,
                          fontWeight: FontWeight.w700,
                          color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                          height: 1.3,
                        ),
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 12),

                // 3. Campaign & Company Provenance
                Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: isDark ? AppColors.darkSurfaceSecondary : AppColors.lightSurfaceSecondary,
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(
                      color: isDark ? AppColors.darkBorderSubtle : AppColors.lightBorderSubtle,
                      width: 0.8,
                    ),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Icon(
                            Icons.campaign_rounded,
                            size: 15,
                            color: isDark ? AppColors.gold : AppColors.deepEmerald,
                          ),
                          const SizedBox(width: 6),
                          Expanded(
                            child: Text(
                              campaignName.isNotEmpty ? campaignName : context.tr('common.not_available'),
                              style: TextStyle(
                                fontFamily: 'Cairo',
                                fontSize: 13,
                                fontWeight: FontWeight.w700,
                                color: isDark ? AppColors.gold : AppColors.deepEmerald,
                              ),
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                            ),
                          ),
                        ],
                      ),
                      if (companyName.isNotEmpty) ...[
                        const SizedBox(height: 4),
                        Row(
                          children: [
                            Icon(
                              Icons.business_rounded,
                              size: 13,
                              color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                            ),
                            const SizedBox(width: 6),
                            Expanded(
                              child: Text(
                                companyName,
                                style: TextStyle(
                                  fontFamily: 'Cairo',
                                  fontSize: 11.5,
                                  color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                                ),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                          ],
                        ),
                      ],
                    ],
                  ),
                ),

                // 4. Details / Notes (if available)
                if (details != null && details.trim().isNotEmpty) ...[
                  const SizedBox(height: 12),
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.all(10),
                    decoration: BoxDecoration(
                      color: isDark ? AppColors.darkSurfaceSecondary : AppColors.warmCream.withValues(alpha: 0.3),
                      borderRadius: BorderRadius.circular(8),
                      border: Border.all(
                        color: isDark ? AppColors.darkBorderSubtle : AppColors.lightBorderSubtle,
                        width: 0.8,
                      ),
                    ),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Icon(
                          Icons.info_outline_rounded,
                          size: 14,
                          color: isDark ? AppColors.gold : AppColors.deepEmerald,
                        ),
                        const SizedBox(width: 6),
                        Expanded(
                          child: Text(
                            details,
                            style: TextStyle(
                              fontFamily: 'Cairo',
                              fontSize: 12,
                              color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                              height: 1.4,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],

                const SizedBox(height: 14),

                // 5. Action Button: View Campaign Details
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton.icon(
                    onPressed: () {
                      Navigator.of(context).pushNamed(
                        AppRoutes.campaignDetails,
                        arguments: {
                          'id': item.campaignId,
                          'slug': item.campaignSlug,
                        },
                      );
                    },
                    icon: const Icon(Icons.arrow_forward_rounded, size: 16),
                    label: Text(
                      context.tr('services.card_view_campaign'),
                      style: const TextStyle(
                        fontFamily: 'Cairo',
                        fontWeight: FontWeight.w700,
                        fontSize: 13,
                      ),
                    ),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                      foregroundColor: isDark ? AppColors.darkSurface : Colors.white,
                      padding: const EdgeInsets.symmetric(vertical: 12),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(10),
                      ),
                      elevation: 0,
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildInclusionBadge(BuildContext context) {
    if (item.isIncluded) {
      return Container(
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3.5),
        decoration: BoxDecoration(
          color: AppColors.deepEmerald.withValues(alpha: 0.12),
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: AppColors.deepEmerald.withValues(alpha: 0.35), width: 1),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(Icons.check_circle_outline_rounded, size: 12, color: AppColors.deepEmerald),
            const SizedBox(width: 4),
            Text(
              context.tr('services.card_included'),
              style: const TextStyle(
                fontFamily: 'Cairo',
                fontSize: 11,
                fontWeight: FontWeight.w700,
                color: AppColors.deepEmerald,
              ),
            ),
          ],
        ),
      );
    }

    if (item.additionalCost != null) {
      final costStr = item.additionalCost! % 1 == 0
          ? item.additionalCost!.toInt().toString()
          : item.additionalCost!.toStringAsFixed(2);
      final label = context.tr('services.card_extra_cost').replaceAll(':cost', costStr);

      return Container(
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3.5),
        decoration: BoxDecoration(
          color: AppColors.gold.withValues(alpha: 0.15),
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: AppColors.gold.withValues(alpha: 0.45), width: 1),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(Icons.payments_outlined, size: 12, color: AppColors.deepEmerald),
            const SizedBox(width: 4),
            Text(
              label,
              style: const TextStyle(
                fontFamily: 'Cairo',
                fontSize: 11,
                fontWeight: FontWeight.w700,
                color: AppColors.deepEmerald,
              ),
            ),
          ],
        ),
      );
    }

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3.5),
      decoration: BoxDecoration(
        color: Colors.blueGrey.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: Colors.blueGrey.withValues(alpha: 0.35), width: 1),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          const Icon(Icons.info_outline_rounded, size: 12, color: Colors.blueGrey),
          const SizedBox(width: 4),
          Text(
            context.tr('services.card_optional'),
            style: const TextStyle(
              fontFamily: 'Cairo',
              fontSize: 11,
              fontWeight: FontWeight.w700,
              color: Colors.blueGrey,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildTrustBadge(BuildContext context, TrustStatus status) {
    final statusColor = TrustEvaluator.getStatusColor(status);
    final statusKey = TrustEvaluator.getTranslationKey(status);

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3.5),
      decoration: BoxDecoration(
        color: statusColor.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: statusColor.withValues(alpha: 0.35), width: 1),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(
            status == TrustStatus.verified ? Icons.verified_rounded : Icons.pending_outlined,
            size: 12,
            color: statusColor,
          ),
          const SizedBox(width: 4),
          Text(
            context.tr(statusKey),
            style: TextStyle(
              fontFamily: 'Cairo',
              fontSize: 11,
              fontWeight: FontWeight.w700,
              color: statusColor,
            ),
          ),
        ],
      ),
    );
  }

  IconData _resolveIcon(String? icon, String? code) {
    final key = (icon ?? code ?? '').toLowerCase();
    if (key.contains('book') || key.contains('guidance')) {
      return Icons.menu_book_rounded;
    } else if (key.contains('activity') || key.contains('medical')) {
      return Icons.medical_services_rounded;
    } else if (key.contains('droplet') || key.contains('water')) {
      return Icons.water_drop_rounded;
    } else if (key.contains('wifi')) {
      return Icons.wifi_rounded;
    } else if (key.contains('package') || key.contains('luggage')) {
      return Icons.inventory_2_rounded;
    } else if (key.contains('heart') || key.contains('accessibility')) {
      return Icons.favorite_rounded;
    }
    return Icons.room_service_rounded;
  }

  String _translateCategory(BuildContext context, String category) {
    switch (category.toLowerCase().trim()) {
      case 'guidance':
        return context.tr('services.cat_guidance');
      case 'medical':
        return context.tr('services.cat_medical');
      case 'amenities':
        return context.tr('services.cat_amenities');
      case 'baggage':
        return context.tr('services.cat_baggage');
      case 'accessibility':
        return context.tr('services.cat_accessibility');
      case 'general':
      default:
        return context.tr('services.cat_general');
    }
  }
}
