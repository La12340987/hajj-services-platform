import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/responsive/responsive_layout.dart';

/// Modal bottom sheet (phones) or dialog (tablets) for backend-supported sort modes
class CampaignSortSheet extends StatelessWidget {
  final String currentSort;
  final ValueChanged<String> onSelectSort;

  const CampaignSortSheet({
    super.key,
    required this.currentSort,
    required this.onSelectSort,
  });

  static const List<Map<String, String>> sortOptions = [
    {'key': 'updated', 'translationKey': 'catalog.sort_updated'},
    {'key': 'newest', 'translationKey': 'catalog.sort_newest'},
    {'key': 'price_asc', 'translationKey': 'catalog.sort_price_asc'},
    {'key': 'price_desc', 'translationKey': 'catalog.sort_price_desc'},
    {'key': 'name', 'translationKey': 'catalog.sort_name'},
  ];

  static Future<void> show(
    BuildContext context, {
    required String currentSort,
    required ValueChanged<String> onSelectSort,
  }) {
    final isTablet = ResponsiveBreakpoints.isTablet(context);

    if (isTablet) {
      return showDialog<void>(
        context: context,
        builder: (dialogCtx) => Dialog(
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 400),
            child: CampaignSortSheet(
              currentSort: currentSort,
              onSelectSort: (sort) {
                onSelectSort(sort);
                Navigator.of(dialogCtx).pop();
              },
            ),
          ),
        ),
      );
    } else {
      return showModalBottomSheet<void>(
        context: context,
        backgroundColor: Colors.transparent,
        builder: (sheetCtx) => CampaignSortSheet(
          currentSort: currentSort,
          onSelectSort: (sort) {
            onSelectSort(sort);
            Navigator.of(sheetCtx).pop();
          },
        ),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final isBottomSheet = !ResponsiveBreakpoints.isTablet(context);

    return Container(
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        borderRadius: isBottomSheet
            ? const BorderRadius.vertical(top: Radius.circular(20))
            : BorderRadius.circular(16),
        border: Border.all(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
          width: 1,
        ),
      ),
      child: SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            if (isBottomSheet) ...[
              const SizedBox(height: 10),
              Center(
                child: Container(
                  width: 36,
                  height: 4,
                  decoration: BoxDecoration(
                    color: isDark ? Colors.white24 : Colors.black12,
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ),
            ],
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 14),
              child: Text(
                context.tr('catalog.sort_label'),
                style: TextStyle(
                  fontFamily: 'Cairo',
                  fontSize: 16,
                  fontWeight: FontWeight.w800,
                  color: isDark ? AppColors.gold : AppColors.deepEmerald,
                ),
              ),
            ),
            const Divider(height: 1),
            ...sortOptions.map((opt) {
              final isSelected = currentSort == opt['key'];
              return ListTile(
                title: Text(
                  context.tr(opt['translationKey']!),
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 13,
                    fontWeight: isSelected ? FontWeight.w800 : FontWeight.w600,
                    color: isSelected
                        ? (isDark ? AppColors.gold : AppColors.deepEmerald)
                        : (isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary),
                  ),
                ),
                trailing: isSelected
                    ? Icon(
                        Icons.check_rounded,
                        color: isDark ? AppColors.gold : AppColors.deepEmerald,
                        size: 20,
                      )
                    : null,
                onTap: () => onSelectSort(opt['key']!),
              );
            }),
            const SizedBox(height: 12),
          ],
        ),
      ),
    );
  }
}
