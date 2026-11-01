import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/responsive/responsive_layout.dart';
import '../../data/models/housing_location_model.dart';

/// Adaptive location filter chips resolving exclusively from backend data
class AccommodationLocationSelector extends StatelessWidget {
  final List<HousingLocationModel> locations;
  final int? selectedLocationId;
  final ValueChanged<int?> onLocationSelected;

  const AccommodationLocationSelector({
    super.key,
    required this.locations,
    required this.selectedLocationId,
    required this.onLocationSelected,
  });

  @override
  Widget build(BuildContext context) {
    final langCode = Localizations.localeOf(context).languageCode;
    final isTablet = ResponsiveBreakpoints.isTablet(context);

    // Build chip items: "All Locations" + dynamic locations from backend
    final chips = <Widget>[
      _buildChip(
        context: context,
        label: context.tr('accommodation.all_locations'),
        isSelected: selectedLocationId == null,
        onTap: () => onLocationSelected(null),
        icon: Icons.all_inclusive_rounded,
      ),
      ...locations.map((loc) {
        final isSelected = selectedLocationId == loc.id;
        final label = loc.localizedName(langCode);
        return _buildChip(
          context: context,
          label: label,
          isSelected: isSelected,
          onTap: () => onLocationSelected(loc.id),
          icon: _getLocationIcon(loc.code),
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
                  )
                ]
              : null,
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            if (icon != null) ...[
              Icon(
                icon,
                size: 15,
                color: textColor,
              ),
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

  IconData _getLocationIcon(String code) {
    switch (code.toLowerCase()) {
      case 'makkah':
        return Icons.mosque_rounded;
      case 'mina':
        return Icons.holiday_village_rounded;
      case 'arafat':
        return Icons.landscape_rounded;
      case 'muzdalifah':
        return Icons.bedtime_rounded;
      default:
        return Icons.location_on_rounded;
    }
  }
}

