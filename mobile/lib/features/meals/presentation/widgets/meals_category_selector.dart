import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/responsive/responsive_layout.dart';

/// Adaptive meal category filter chips resolving dynamically from backend
class MealsCategorySelector extends StatelessWidget {
  final List<String> categories;
  final String? selectedCategory;
  final ValueChanged<String?> onCategorySelected;

  const MealsCategorySelector({
    super.key,
    required this.categories,
    required this.selectedCategory,
    required this.onCategorySelected,
  });

  @override
  Widget build(BuildContext context) {
    final isTablet = ResponsiveBreakpoints.isTablet(context);

    final chips = <Widget>[
      _buildChip(
        context: context,
        label: context.tr('meals.all_categories'),
        isSelected: selectedCategory == null || selectedCategory!.isEmpty,
        onTap: () => onCategorySelected(null),
        icon: Icons.all_inclusive_rounded,
      ),
      ...categories.map((cat) {
        final isSelected = selectedCategory == cat;
        final label = _translateCategory(context, cat);
        return _buildChip(
          context: context,
          label: label,
          isSelected: isSelected,
          onTap: () => onCategorySelected(cat),
          icon: _getCategoryIcon(cat),
        );
      }),
    ];

    if (isTablet) {
      return Center(
        child: Wrap(
          spacing: 8.0,
          runSpacing: 8.0,
          alignment: WrapAlignment.center,
          children: chips,
        ),
      );
    }

    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      physics: const BouncingScrollPhysics(),
      child: Row(
        children: chips.map((chip) => Padding(
          padding: const EdgeInsetsDirectional.only(end: 8.0),
          child: chip,
        )).toList(),
      ),
    );
  }

  Widget _buildChip({
    required BuildContext context,
    required String label,
    required bool isSelected,
    required VoidCallback onTap,
    IconData? icon,
  }) {
    final isDark = Theme.of(context).brightness == Brightness.dark;

    final bgColor = isSelected
        ? (isDark ? AppColors.gold : AppColors.deepEmerald)
        : (isDark ? AppColors.darkSurface : AppColors.lightSurface);

    final textColor = isSelected
        ? (isDark ? AppColors.darkSurface : Colors.white)
        : (isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary);

    final borderColor = isSelected
        ? (isDark ? AppColors.gold : AppColors.deepEmerald)
        : (isDark ? AppColors.darkBorder : AppColors.lightBorder);

    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(20),
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 200),
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 7),
        decoration: BoxDecoration(
          color: bgColor,
          borderRadius: BorderRadius.circular(20),
          border: Border.all(color: borderColor, width: 1.2),
          boxShadow: isSelected
              ? [
                  BoxShadow(
                    color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.25),
                    blurRadius: 6,
                    offset: const Offset(0, 2),
                  ),
                ]
              : null,
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            if (icon != null) ...[
              Icon(icon, size: 15, color: textColor),
              const SizedBox(width: 5),
            ],
            Text(
              label,
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 12,
                fontWeight: isSelected ? FontWeight.w700 : FontWeight.w600,
                color: textColor,
              ),
            ),
          ],
        ),
      ),
    );
  }

  String _translateCategory(BuildContext context, String category) {
    switch (category.toLowerCase().trim()) {
      case 'packaged':
        return context.tr('meals.cat_packaged');
      case 'fresh_buffet':
        return context.tr('meals.cat_fresh_buffet');
      case 'snack_box':
        return context.tr('meals.cat_snack_box');
      case 'other':
      default:
        return context.tr('meals.cat_other');
    }
  }

  IconData _getCategoryIcon(String category) {
    switch (category.toLowerCase().trim()) {
      case 'packaged':
        return Icons.inventory_2_rounded;
      case 'fresh_buffet':
        return Icons.room_service_rounded;
      case 'snack_box':
        return Icons.takeout_dining_rounded;
      case 'other':
      default:
        return Icons.category_rounded;
    }
  }
}

