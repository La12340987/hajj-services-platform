import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/theme/app_colors.dart';
import '../../data/models/guide_category_model.dart';

/// Interactive Category Chip for filtering Hajj Guide sections
/// Styled with Ivory/Warm Cream background, Deep Emerald selection, subtle borders, and soft shadows
class GuideCategoryChip extends StatelessWidget {
  final GuideCategoryModel? category;
  final bool isSelected;
  final VoidCallback onTap;

  const GuideCategoryChip({
    super.key,
    required this.category,
    required this.isSelected,
    required this.onTap,
  });

  IconData _mapCategoryIcon(String? iconName) {
    switch (iconName) {
      case 'kaaba':
        return Icons.mosque_rounded;
      case 'heart':
        return Icons.favorite_rounded;
      case 'alert-triangle':
        return Icons.warning_amber_rounded;
      case 'briefcase':
        return Icons.checklist_rounded;
      case 'info':
        return Icons.info_outline_rounded;
      case 'help-circle':
        return Icons.help_outline_rounded;
      default:
        return Icons.menu_book_rounded;
    }
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final langCode = context.languageCode;

    final String label = category != null
        ? category!.localizedTitle(langCode)
        : context.tr('guide.all_categories');

    final IconData icon = category != null
        ? _mapCategoryIcon(category!.icon)
        : Icons.grid_view_rounded;

    return Padding(
      padding: const EdgeInsetsDirectional.only(end: 8.0),
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(20),
          child: AnimatedContainer(
            duration: const Duration(milliseconds: 200),
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 7),
            decoration: BoxDecoration(
              color: isSelected
                  ? (isDark ? AppColors.gold : AppColors.deepEmerald)
                  : (isDark ? AppColors.darkSurface : AppColors.lightSurface),
              borderRadius: BorderRadius.circular(20),
              border: Border.all(
                color: isSelected
                    ? (isDark ? AppColors.gold : AppColors.deepEmerald)
                    : (isDark ? AppColors.darkBorder : AppColors.lightBorder),
                width: isSelected ? 1.4 : 0.8,
              ),
              boxShadow: isSelected
                  ? [
                      BoxShadow(
                        color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.25),
                        blurRadius: 6,
                        offset: const Offset(0, 2),
                      ),
                    ]
                  : [
                      BoxShadow(
                        color: Colors.black.withValues(alpha: isDark ? 0.2 : 0.03),
                        blurRadius: 4,
                        offset: const Offset(0, 1),
                      ),
                    ],
            ),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Icon(
                  icon,
                  size: 14,
                  color: isSelected
                      ? (isDark ? AppColors.darkSurface : Colors.white)
                      : (isDark ? AppColors.gold : AppColors.deepEmerald),
                ),
                const SizedBox(width: 6),
                Text(
                  label,
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 12,
                    fontWeight: isSelected ? FontWeight.w800 : FontWeight.w600,
                    color: isSelected
                        ? (isDark ? AppColors.darkSurface : Colors.white)
                        : (isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
