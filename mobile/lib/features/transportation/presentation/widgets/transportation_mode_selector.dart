import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/responsive/responsive_layout.dart';
import '../../data/models/transport_mode_model.dart';

/// Adaptive transport mode filter chips resolving dynamically from backend
class TransportationModeSelector extends StatelessWidget {
  final List<TransportModeModel> modes;
  final int? selectedModeId;
  final ValueChanged<int?> onModeSelected;

  const TransportationModeSelector({
    super.key,
    required this.modes,
    required this.selectedModeId,
    required this.onModeSelected,
  });

  @override
  Widget build(BuildContext context) {
    final langCode = Localizations.localeOf(context).languageCode;
    final isTablet = ResponsiveBreakpoints.isTablet(context);

    final chips = <Widget>[
      _buildChip(
        context: context,
        label: context.tr('transportation.all_modes'),
        isSelected: selectedModeId == null,
        onTap: () => onModeSelected(null),
        icon: Icons.all_inclusive_rounded,
      ),
      ...modes.map((mode) {
        final isSelected = selectedModeId == mode.id;
        final label = mode.localizedName(langCode);
        return _buildChip(
          context: context,
          label: label,
          isSelected: isSelected,
          onTap: () => onModeSelected(mode.id),
          icon: _getModeIcon(mode.code),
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

  IconData _getModeIcon(String code) {
    switch (code.toLowerCase()) {
      case 'bus':
        return Icons.directions_bus_rounded;
      case 'shuttle_bus':
        return Icons.airport_shuttle_rounded;
      case 'train':
        return Icons.train_rounded;
      case 'coach':
        return Icons.directions_bus_filled_rounded;
      case 'other':
      default:
        return Icons.commute_rounded;
    }
  }
}

