import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/theme/app_colors.dart';
import '../../data/models/master_service_model.dart';

/// Interactive card for standard master platform services
class MasterServiceCard extends StatelessWidget {
  final MasterServiceModel service;
  final bool isSelected;
  final VoidCallback onTap;
  final int providingCampaignsCount;

  const MasterServiceCard({
    super.key,
    required this.service,
    required this.isSelected,
    required this.onTap,
    this.providingCampaignsCount = 0,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final langCode = Localizations.localeOf(context).languageCode;
    final serviceName = service.localizedName(langCode);

    final primaryAccent = isDark ? AppColors.gold : AppColors.deepEmerald;
    final cardBg = isSelected
        ? (isDark ? AppColors.darkSurfaceSecondary : AppColors.warmCream.withValues(alpha: 0.6))
        : (isDark ? AppColors.darkSurface : AppColors.lightSurface);

    final borderColor = isSelected
        ? primaryAccent
        : (isDark ? AppColors.darkBorder : AppColors.lightBorder);

    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(16),
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 220),
        decoration: BoxDecoration(
          color: cardBg,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(
            color: borderColor,
            width: isSelected ? 2.0 : 1.0,
          ),
          boxShadow: [
            BoxShadow(
              color: isSelected
                  ? primaryAccent.withValues(alpha: 0.22)
                  : Colors.black.withValues(alpha: 0.04),
              blurRadius: isSelected ? 10 : 4,
              offset: const Offset(0, 3),
            ),
          ],
        ),
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            // Top row: Icon + Category Badge + Selection indicator
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Container(
                  width: 40,
                  height: 40,
                  decoration: BoxDecoration(
                    color: isDark
                        ? AppColors.gold.withValues(alpha: 0.15)
                        : AppColors.deepEmerald.withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Icon(
                    _resolveIcon(service.icon, service.code),
                    size: 22,
                    color: primaryAccent,
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                        decoration: BoxDecoration(
                          color: isDark ? AppColors.darkSurface : AppColors.warmCream,
                          borderRadius: BorderRadius.circular(8),
                          border: Border.all(
                            color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                            width: 0.8,
                          ),
                        ),
                        child: Text(
                          _translateCategory(context, service.category),
                          style: TextStyle(
                            fontFamily: 'Cairo',
                            fontSize: 10.5,
                            fontWeight: FontWeight.w700,
                            color: isDark ? AppColors.gold : AppColors.deepEmerald,
                          ),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                    ],
                  ),
                ),
                if (isSelected)
                  Container(
                    padding: const EdgeInsets.all(3),
                    decoration: BoxDecoration(
                      color: primaryAccent,
                      shape: BoxShape.circle,
                    ),
                    child: Icon(
                      Icons.check,
                      size: 14,
                      color: isDark ? AppColors.darkSurface : Colors.white,
                    ),
                  ),
              ],
            ),
            const SizedBox(height: 10),

            // Middle: Service Name
            Text(
              serviceName,
              style: theme.textTheme.titleSmall?.copyWith(
                fontWeight: FontWeight.w700,
                color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                height: 1.3,
              ),
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
            ),
            const SizedBox(height: 8),

            // Bottom: Providing Campaigns Counter / Indicator
            Row(
              children: [
                Icon(
                  Icons.campaign_outlined,
                  size: 14,
                  color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                ),
                const SizedBox(width: 5),
                Expanded(
                  child: Text(
                    providingCampaignsCount > 0
                        ? '$providingCampaignsCount ${context.tr('services.card_provided_by')}'
                        : context.tr('services.select_service_hint'),
                    style: TextStyle(
                      fontFamily: 'Cairo',
                      fontSize: 11,
                      color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  IconData _resolveIcon(String? icon, String code) {
    final key = (icon ?? code).toLowerCase();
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

