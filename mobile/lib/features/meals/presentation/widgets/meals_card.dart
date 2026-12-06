import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/utils/trust_evaluator.dart';
import '../../data/models/campaign_meal_model.dart';

/// Premium reusable meal & catering card presenting verified details and campaign attribution
class MealsCard extends StatelessWidget {
  final CampaignMealModel item;

  const MealsCard({
    super.key,
    required this.item,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final langCode = Localizations.localeOf(context).languageCode;

    final mealName = item.localizedMealName(langCode);
    final typeName = item.localizedMealType(context, langCode);
    final categoryName = item.localizedCategory(context);
    final campaignName = item.localizedCampaignName(langCode);
    final companyName = item.localizedCompanyName(langCode);
    final notes = item.localizedNotes(langCode);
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
            color: Colors.black.withValues(alpha: isDark ? 0.25 : 0.04),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      clipBehavior: Clip.antiAlias,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // 1. Top Decorative Bar & Type / Category Header
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
            decoration: BoxDecoration(
              color: isDark ? AppColors.darkSurfaceSecondary : AppColors.lightSurfaceSecondary,
              border: Border(
                bottom: BorderSide(
                  color: isDark ? AppColors.darkBorderSubtle : AppColors.lightBorderSubtle,
                  width: 1,
                ),
              ),
            ),
            child: Wrap(
              spacing: 8,
              runSpacing: 6,
              alignment: WrapAlignment.spaceBetween,
              crossAxisAlignment: WrapCrossAlignment.center,
              children: [
                // Meal Type Chip
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3.5),
                  decoration: BoxDecoration(
                    color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.15),
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(
                      color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.35),
                      width: 1,
                    ),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(
                        _getTypeIcon(item.typeCode),
                        size: 13,
                        color: isDark ? AppColors.gold : AppColors.deepEmerald,
                      ),
                      const SizedBox(width: 4),
                      Text(
                        typeName.isNotEmpty ? typeName : context.tr('common.not_available'),
                        style: TextStyle(
                          fontFamily: 'Cairo',
                          fontSize: 11,
                          fontWeight: FontWeight.w700,
                          color: isDark ? AppColors.gold : AppColors.deepEmerald,
                        ),
                      ),
                    ],
                  ),
                ),

                // Category Badge (if available)
                if (categoryName.isNotEmpty) ...[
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
                      categoryName,
                      style: TextStyle(
                        fontFamily: 'Cairo',
                        fontSize: 11,
                        fontWeight: FontWeight.w600,
                        color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                      ),
                    ),
                  ),
                ],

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
                // 2. Meal Title
                Text(
                  mealName.isNotEmpty ? mealName : context.tr('common.not_available'),
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 15.5,
                    fontWeight: FontWeight.w800,
                    color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                    height: 1.3,
                  ),
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                ),
                const SizedBox(height: 10),

                // 3. Campaign & Company Attribution Box
                Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: isDark ? AppColors.darkSurfaceSecondary : AppColors.lightSurfaceSecondary,
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(
                      color: isDark ? AppColors.darkBorderSubtle : AppColors.lightBorderSubtle,
                      width: 1,
                    ),
                  ),
                  child: Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.all(6),
                        decoration: BoxDecoration(
                          color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.15),
                          shape: BoxShape.circle,
                        ),
                        child: Icon(
                          Icons.campaign_outlined,
                          size: 16,
                          color: isDark ? AppColors.gold : AppColors.deepEmerald,
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              context.tr('meals.card_provided_by'),
                              style: TextStyle(
                                fontFamily: 'Cairo',
                                fontSize: 10.5,
                                fontWeight: FontWeight.w600,
                                color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                              ),
                            ),
                            Text(
                              campaignName.isNotEmpty ? campaignName : context.tr('common.not_available'),
                              style: TextStyle(
                                fontFamily: 'Cairo',
                                fontSize: 12.5,
                                fontWeight: FontWeight.w700,
                                color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                              ),
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                            ),
                            if (companyName.isNotEmpty) ...[
                              Text(
                                companyName,
                                style: TextStyle(
                                  fontFamily: 'Cairo',
                                  fontSize: 11,
                                  fontWeight: FontWeight.w500,
                                  color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                                ),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ],
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 12),

                // 4. Characteristics Metadata Wrap
                Wrap(
                  spacing: 6.0,
                  runSpacing: 6.0,
                  children: [
                    // Included Status Pill
                    if (item.includedInPrice)
                      _buildStatusPill(
                        icon: Icons.check_circle_outline_rounded,
                        label: context.tr('meals.card_included'),
                        color: AppColors.statusVerified,
                      )
                    else
                      _buildStatusPill(
                        icon: Icons.info_outline_rounded,
                        label: context.tr('meals.card_not_included'),
                        color: AppColors.gold,
                      ),

                    // Serving Time
                    if (item.servingTime != null && item.servingTime!.trim().isNotEmpty)
                      _buildPill(
                        icon: Icons.access_time_rounded,
                        label: '${context.tr('meals.card_serving_time')}: ${item.servingTime!.trim()}',
                        isDark: isDark,
                      ),

                    // Days Available
                    if (item.daysAvailable != null && item.daysAvailable!.trim().isNotEmpty)
                      _buildPill(
                        icon: Icons.calendar_today_rounded,
                        label: '${context.tr('meals.card_serving_days')}: ${item.daysAvailable!.trim()}',
                        isDark: isDark,
                      ),

                    // Dietary Notes (Explicitly supplied by backend only)
                    if (item.dietaryNotes != null && item.dietaryNotes!.trim().isNotEmpty)
                      _buildPill(
                        icon: Icons.health_and_safety_outlined,
                        label: '${context.tr('meals.card_dietary_notes')}: ${item.dietaryNotes!.trim()}',
                        isDark: isDark,
                        isHighlight: true,
                      ),

                    // Additional Notes
                    if (notes.isNotEmpty)
                      _buildPill(
                        icon: Icons.notes_rounded,
                        label: notes,
                        isDark: isDark,
                      ),
                  ],
                ),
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
                      context.tr('meals.card_view_campaign'),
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

  Widget _buildPill({
    required IconData icon,
    required String label,
    required bool isDark,
    bool isHighlight = false,
  }) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
      decoration: BoxDecoration(
        color: isHighlight
            ? (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.12)
            : (isDark ? AppColors.darkSurfaceSecondary : AppColors.lightSurfaceSecondary),
        borderRadius: BorderRadius.circular(8),
        border: Border.all(
          color: isHighlight
              ? (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.35)
              : (isDark ? AppColors.darkBorderSubtle : AppColors.lightBorderSubtle),
          width: 0.8,
        ),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(
            icon,
            size: 13,
            color: isHighlight
                ? (isDark ? AppColors.gold : AppColors.deepEmerald)
                : (isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary),
          ),
          const SizedBox(width: 4),
          ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 220),
            child: Text(
              label,
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 11.5,
                fontWeight: isHighlight ? FontWeight.w700 : FontWeight.w600,
                color: isHighlight
                    ? (isDark ? AppColors.gold : AppColors.deepEmerald)
                    : (isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary),
              ),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildStatusPill({
    required IconData icon,
    required String label,
    required Color color,
  }) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: color.withValues(alpha: 0.4), width: 0.8),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 13, color: color),
          const SizedBox(width: 4),
          ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 220),
            child: Text(
              label,
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 11.5,
                fontWeight: FontWeight.w700,
                color: color,
              ),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
          ),
        ],
      ),
    );
  }

  IconData _getTypeIcon(String? code) {
    switch (code?.toLowerCase().trim()) {
      case 'breakfast':
        return Icons.free_breakfast_rounded;
      case 'lunch':
        return Icons.lunch_dining_rounded;
      case 'dinner':
        return Icons.dinner_dining_rounded;
      case 'refreshment':
        return Icons.local_cafe_rounded;
      default:
        return Icons.restaurant_rounded;
    }
  }
}

