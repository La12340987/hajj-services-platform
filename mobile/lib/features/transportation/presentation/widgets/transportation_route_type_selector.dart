import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/responsive/responsive_layout.dart';

/// Adaptive route type selector chips resolving dynamically from backend
class TransportationRouteTypeSelector extends StatelessWidget {
  final List<String> routeTypes;
  final String? selectedRouteType;
  final ValueChanged<String?> onRouteTypeSelected;

  const TransportationRouteTypeSelector({
    super.key,
    required this.routeTypes,
    required this.selectedRouteType,
    required this.onRouteTypeSelected,
  });

  @override
  Widget build(BuildContext context) {
    final isTablet = ResponsiveBreakpoints.isTablet(context);

    final chips = <Widget>[
      _buildChip(
        context: context,
        label: context.tr('transportation.all_routes'),
        isSelected: selectedRouteType == null || selectedRouteType!.isEmpty,
        onTap: () => onRouteTypeSelected(null),
        icon: Icons.all_inclusive_rounded,
      ),
      ...routeTypes.map((rt) {
        final isSelected = selectedRouteType == rt;
        final label = _translateRouteType(context, rt);
        return _buildChip(
          context: context,
          label: label,
          isSelected: isSelected,
          onTap: () => onRouteTypeSelected(rt),
          icon: _getRouteIcon(rt),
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

  String _translateRouteType(BuildContext context, String routeType) {
    switch (routeType.toLowerCase()) {
      case 'city_to_makkah':
        return context.tr('transportation.route_city_to_makkah');
      case 'holy_sites_corridor':
        return context.tr('transportation.route_holy_sites_corridor');
      case 'internal_shuttle':
        return context.tr('transportation.route_internal_shuttle');
      case 'other':
      default:
        return context.tr('transportation.route_other');
    }
  }

  IconData _getRouteIcon(String routeType) {
    switch (routeType.toLowerCase()) {
      case 'city_to_makkah':
        return Icons.alt_route_rounded;
      case 'holy_sites_corridor':
        return Icons.connecting_airports_rounded;
      case 'internal_shuttle':
        return Icons.loop_rounded;
      case 'other':
      default:
        return Icons.commute_rounded;
    }
  }
}

