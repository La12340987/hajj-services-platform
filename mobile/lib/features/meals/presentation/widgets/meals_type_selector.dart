import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/responsive/responsive_layout.dart';
import '../../data/models/meal_type_model.dart';

/// Adaptive meal type selector chips resolving dynamically from backend
class MealsTypeSelector extends StatelessWidget {
  final List<MealTypeModel> types;
  final int? selectedTypeId;
  final ValueChanged<int?> onTypeSelected;

  const MealsTypeSelector({
    super.key,
    required this.types,
    required this.selectedTypeId,
    required this.onTypeSelected,
  });

  @override
  Widget build(BuildContext context) {
    final langCode = Localizations.localeOf(context).languageCode;
    final isTablet = ResponsiveBreakpoints.isTablet(context);

    final chips = <Widget>[
      _buildChip(
        context: context,
        label: context.tr('meals.all_types'),
        isSelected: selectedTypeId == null,
        onTap: () => onTypeSelected(null),
        icon: Icons.all_inclusive_rounded,
      ),
      ...types.map((type) {
        final isSelected = selectedTypeId == type.id;
        final label = type.localizedName(langCode);
        return _buildChip(
          context: context,
          label: label,
          isSelected: isSelected,
          onTap: () => onTypeSelected(type.id),
          icon: _getTypeIcon(type.code),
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
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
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
              Icon(icon, size: 16, color: textColor),
              const SizedBox(width: 6),
            ],
            Text(
              label,
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 12.5,
                fontWeight: isSelected ? FontWeight.w700 : FontWeight.w600,
                color: textColor,
              ),
            ),
          ],
        ),
      ),
    );
  }

  IconData _getTypeIcon(String code) {
    switch (code.toLowerCase()) {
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

