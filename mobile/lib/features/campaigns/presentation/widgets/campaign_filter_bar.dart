import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/theme/app_colors.dart';
import '../controllers/campaign_catalog_provider.dart';
import 'campaign_sort_sheet.dart';

/// Compact Filter Bar placed directly below the Search Bar
/// Provides quick filter dropdown controls in preferred Arabic RTL order:
/// 1. المدينة (City)
/// 2. السعر (Price)
/// 3. فئة الحملة (Category)
/// 4. التحقق (Verification)
/// 5. الترتيب (Sort)
class CampaignFilterBar extends StatelessWidget {
  final CampaignCatalogProvider provider;

  const CampaignFilterBar({
    super.key,
    required this.provider,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final langCode = Localizations.localeOf(context).languageCode;
    final filters = provider.filters;

    // 1. City label
    final cityLabel = filters.departureCity != null && filters.departureCity!.isNotEmpty
        ? filters.departureCity!
        : (context.isRtl ? 'المدينة' : 'City');
    final isCityActive = filters.departureCity != null && filters.departureCity!.isNotEmpty;

    // 2. Price label
    final isPriceActive = filters.minPrice != null || filters.maxPrice != null;
    final priceLabel = isPriceActive
        ? '${filters.minPrice?.toInt() ?? 0} - ${filters.maxPrice?.toInt() ?? '∞'}'
        : (context.isRtl ? 'السعر' : 'Price');

    // 3. Category label
    String categoryLabel = context.isRtl ? 'فئة الحملة' : 'Category';
    final isCategoryActive = filters.categoryId != null;
    if (isCategoryActive) {
      final categories = (provider.filterOptions['categories'] as List<dynamic>?) ?? [];
      final match = categories.firstWhere(
        (c) => c['id'] == filters.categoryId,
        orElse: () => null,
      );
      if (match != null) {
        categoryLabel = langCode == 'en'
            ? (match['name_en'] ?? match['name_ar']).toString()
            : (match['name_ar'] ?? match['name_en']).toString();
      }
    }

    // 4. Verification label
    final isVerificationActive = filters.verificationSummary != null && filters.verificationSummary!.isNotEmpty;
    final verificationLabel = isVerificationActive
        ? (context.isRtl ? 'موثق رسمياً' : 'Verified')
        : (context.isRtl ? 'التحقق' : 'Verification');

    // 5. Sort label
    final sortLabel = context.isRtl ? 'الترتيب' : 'Sort';

    return Container(
      height: 40,
      margin: const EdgeInsets.only(bottom: 4),
      child: ListView(
        scrollDirection: Axis.horizontal,
        padding: const EdgeInsets.symmetric(horizontal: 16),
        physics: const BouncingScrollPhysics(),
        children: [
          // 1. المدينة (City)
          _buildFilterPill(
            context: context,
            label: cityLabel,
            isActive: isCityActive,
            isDark: isDark,
            onTap: () => _showCityPicker(context),
          ),
          const SizedBox(width: 8),

          // 2. السعر (Price)
          _buildFilterPill(
            context: context,
            label: priceLabel,
            isActive: isPriceActive,
            isDark: isDark,
            onTap: () => _showPriceRangeDialog(context),
          ),
          const SizedBox(width: 8),

          // 3. فئة الحملة (Category)
          _buildFilterPill(
            context: context,
            label: categoryLabel,
            isActive: isCategoryActive,
            isDark: isDark,
            onTap: () => _showCategoryPicker(context, langCode),
          ),
          const SizedBox(width: 8),

          // 4. التحقق (Verification)
          _buildFilterPill(
            context: context,
            label: verificationLabel,
            isActive: isVerificationActive,
            isDark: isDark,
            onTap: () => _showVerificationPicker(context),
          ),
          const SizedBox(width: 8),

          // 5. الترتيب (Sort)
          _buildFilterPill(
            context: context,
            label: sortLabel,
            isActive: provider.sort != 'updated',
            isDark: isDark,
            isSort: true,
            onTap: () => CampaignSortSheet.show(
              context,
              currentSort: provider.sort,
              onSelectSort: provider.setSort,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildFilterPill({
    required BuildContext context,
    required String label,
    required bool isActive,
    required bool isDark,
    required VoidCallback onTap,
    bool isSort = false,
  }) {
    final activeColor = isDark ? AppColors.gold : AppColors.deepEmerald;
    final activeBg = isDark
        ? AppColors.gold.withValues(alpha: 0.18)
        : AppColors.deepEmerald.withValues(alpha: 0.12);
    final inactiveBg = isDark ? AppColors.darkSurfaceSecondary : AppColors.warmCream;
    final inactiveBorder = isDark ? AppColors.darkBorder : AppColors.lightBorder;

    return Material(
      color: Colors.transparent,
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(16),
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
          decoration: BoxDecoration(
            color: isActive ? activeBg : inactiveBg,
            borderRadius: BorderRadius.circular(16),
            border: Border.all(
              color: isActive ? activeColor : inactiveBorder,
              width: isActive ? 1.2 : 0.8,
            ),
          ),
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(
                label,
                style: TextStyle(
                  fontFamily: 'Cairo',
                  fontSize: 11,
                  fontWeight: isActive ? FontWeight.w800 : FontWeight.w600,
                  color: isActive
                      ? activeColor
                      : (isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary),
                ),
              ),
              const SizedBox(width: 3),
              Icon(
                isSort ? Icons.swap_vert_rounded : Icons.keyboard_arrow_down_rounded,
                size: 14,
                color: isActive
                    ? activeColor
                    : (isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted),
              ),
            ],
          ),
        ),
      ),
    );
  }

  void _showCityPicker(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final cities = (provider.filterOptions['departure_cities'] as List<dynamic>?) ?? [];

    showModalBottomSheet<void>(
      context: context,
      backgroundColor: isDark ? AppColors.darkSurface : AppColors.lightSurface,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (sheetCtx) {
        return SafeArea(
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(
                      sheetCtx.isRtl ? 'اختر مدينة المغادرة' : 'Select Departure City',
                      style: TextStyle(
                        fontFamily: 'Cairo',
                        fontSize: 14,
                        fontWeight: FontWeight.w800,
                        color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                      ),
                    ),
                    if (provider.filters.departureCity != null)
                      TextButton(
                        onPressed: () {
                          provider.applyFilters(provider.filters.copyWith(departureCity: () => null));
                          Navigator.of(sheetCtx).pop();
                        },
                        child: Text(
                          sheetCtx.isRtl ? 'إلغاء الفلتر' : 'Clear',
                          style: const TextStyle(fontFamily: 'Cairo', fontSize: 12),
                        ),
                      ),
                  ],
                ),
                const SizedBox(height: 12),
                Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: [
                    ChoiceChip(
                      label: Text(sheetCtx.isRtl ? 'كل المدن' : 'All Cities'),
                      selected: provider.filters.departureCity == null,
                      onSelected: (_) {
                        provider.applyFilters(provider.filters.copyWith(departureCity: () => null));
                        Navigator.of(sheetCtx).pop();
                      },
                      labelStyle: const TextStyle(fontFamily: 'Cairo', fontSize: 11),
                    ),
                    ...cities.map((city) {
                      final cityName = city.toString();
                      final isSelected = provider.filters.departureCity == cityName;
                      return ChoiceChip(
                        label: Text(cityName),
                        selected: isSelected,
                        onSelected: (selected) {
                          provider.applyFilters(
                            provider.filters.copyWith(departureCity: () => selected ? cityName : null),
                          );
                          Navigator.of(sheetCtx).pop();
                        },
                        labelStyle: TextStyle(
                          fontFamily: 'Cairo',
                          fontSize: 11,
                          fontWeight: isSelected ? FontWeight.w700 : FontWeight.w600,
                        ),
                      );
                    }),
                  ],
                ),
                const SizedBox(height: 16),
              ],
            ),
          ),
        );
      },
    );
  }

  void _showPriceRangeDialog(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final minCtrl = TextEditingController(
      text: provider.filters.minPrice != null ? provider.filters.minPrice!.toStringAsFixed(0) : '',
    );
    final maxCtrl = TextEditingController(
      text: provider.filters.maxPrice != null ? provider.filters.maxPrice!.toStringAsFixed(0) : '',
    );

    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: isDark ? AppColors.darkSurface : AppColors.lightSurface,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (sheetCtx) {
        return Padding(
          padding: EdgeInsets.only(
            left: 16,
            right: 16,
            top: 16,
            bottom: MediaQuery.of(sheetCtx).viewInsets.bottom + 16,
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                sheetCtx.isRtl ? 'تحديد نطاق السعر' : 'Price Range',
                style: TextStyle(
                  fontFamily: 'Cairo',
                  fontSize: 14,
                  fontWeight: FontWeight.w800,
                  color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                ),
              ),
              const SizedBox(height: 14),
              Row(
                children: [
                  Expanded(
                    child: TextField(
                      controller: minCtrl,
                      keyboardType: TextInputType.number,
                      style: const TextStyle(fontFamily: 'Cairo', fontSize: 13),
                      decoration: InputDecoration(
                        labelText: sheetCtx.isRtl ? 'الحد الأدنى' : 'Min Price',
                        suffixText: sheetCtx.tr('common.sar'),
                        border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                        contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                      ),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: TextField(
                      controller: maxCtrl,
                      keyboardType: TextInputType.number,
                      style: const TextStyle(fontFamily: 'Cairo', fontSize: 13),
                      decoration: InputDecoration(
                        labelText: sheetCtx.isRtl ? 'الحد الأعلى' : 'Max Price',
                        suffixText: sheetCtx.tr('common.sar'),
                        border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                        contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 16),
              Row(
                mainAxisAlignment: MainAxisAlignment.end,
                children: [
                  if (provider.filters.minPrice != null || provider.filters.maxPrice != null)
                    TextButton(
                      onPressed: () {
                        provider.applyFilters(provider.filters.copyWith(
                          minPrice: () => null,
                          maxPrice: () => null,
                        ));
                        Navigator.of(sheetCtx).pop();
                      },
                      child: Text(sheetCtx.isRtl ? 'إلغاء' : 'Reset'),
                    ),
                  const SizedBox(width: 8),
                  ElevatedButton(
                    onPressed: () {
                      final min = double.tryParse(minCtrl.text.trim());
                      final max = double.tryParse(maxCtrl.text.trim());
                      provider.applyFilters(provider.filters.copyWith(
                        minPrice: () => min,
                        maxPrice: () => max,
                      ));
                      Navigator.of(sheetCtx).pop();
                    },
                    style: ElevatedButton.styleFrom(
                      backgroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                      foregroundColor: isDark ? AppColors.darkSurface : Colors.white,
                    ),
                    child: Text(sheetCtx.isRtl ? 'تطبيق' : 'Apply'),
                  ),
                ],
              ),
            ],
          ),
        );
      },
    );
  }

  void _showCategoryPicker(BuildContext context, String langCode) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final categories = (provider.filterOptions['categories'] as List<dynamic>?) ?? [];

    showModalBottomSheet<void>(
      context: context,
      backgroundColor: isDark ? AppColors.darkSurface : AppColors.lightSurface,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (sheetCtx) {
        return SafeArea(
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(
                      sheetCtx.isRtl ? 'اختر فئة الحملة' : 'Select Category',
                      style: TextStyle(
                        fontFamily: 'Cairo',
                        fontSize: 14,
                        fontWeight: FontWeight.w800,
                        color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                      ),
                    ),
                    if (provider.filters.categoryId != null)
                      TextButton(
                        onPressed: () {
                          provider.applyFilters(provider.filters.copyWith(categoryId: () => null));
                          Navigator.of(sheetCtx).pop();
                        },
                        child: Text(
                          sheetCtx.isRtl ? 'إلغاء الفلتر' : 'Clear',
                          style: const TextStyle(fontFamily: 'Cairo', fontSize: 12),
                        ),
                      ),
                  ],
                ),
                const SizedBox(height: 12),
                Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: [
                    ChoiceChip(
                      label: Text(sheetCtx.isRtl ? 'كل الفئات' : 'All Categories'),
                      selected: provider.filters.categoryId == null,
                      onSelected: (_) {
                        provider.applyFilters(provider.filters.copyWith(categoryId: () => null));
                        Navigator.of(sheetCtx).pop();
                      },
                      labelStyle: const TextStyle(fontFamily: 'Cairo', fontSize: 11),
                    ),
                    ...categories.map((cat) {
                      final id = cat['id'] as int?;
                      final name = langCode == 'en'
                          ? (cat['name_en'] ?? cat['name_ar']).toString()
                          : (cat['name_ar'] ?? cat['name_en']).toString();
                      final isSelected = provider.filters.categoryId == id;
                      return ChoiceChip(
                        label: Text(name),
                        selected: isSelected,
                        onSelected: (selected) {
                          provider.applyFilters(
                            provider.filters.copyWith(categoryId: () => selected ? id : null),
                          );
                          Navigator.of(sheetCtx).pop();
                        },
                        labelStyle: TextStyle(
                          fontFamily: 'Cairo',
                          fontSize: 11,
                          fontWeight: isSelected ? FontWeight.w700 : FontWeight.w600,
                        ),
                      );
                    }),
                  ],
                ),
                const SizedBox(height: 16),
              ],
            ),
          ),
        );
      },
    );
  }

  void _showVerificationPicker(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;

    showModalBottomSheet<void>(
      context: context,
      backgroundColor: isDark ? AppColors.darkSurface : AppColors.lightSurface,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (sheetCtx) {
        return SafeArea(
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  sheetCtx.isRtl ? 'حالة التحقق' : 'Verification Status',
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 14,
                    fontWeight: FontWeight.w800,
                    color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                  ),
                ),
                const SizedBox(height: 12),
                ListTile(
                  leading: const Icon(Icons.apps_rounded, size: 20),
                  title: Text(sheetCtx.isRtl ? 'جميع الحملات' : 'All Campaigns'),
                  selected: provider.filters.verificationSummary == null,
                  onTap: () {
                    provider.applyFilters(provider.filters.copyWith(verificationSummary: () => null));
                    Navigator.of(sheetCtx).pop();
                  },
                ),
                ListTile(
                  leading: const Icon(Icons.verified_rounded, size: 20, color: AppColors.deepEmerald),
                  title: Text(sheetCtx.isRtl ? 'الحملات الموثقة رسمياً فقط' : 'Officially Verified Only'),
                  selected: provider.filters.verificationSummary == 'verified',
                  onTap: () {
                    provider.applyFilters(provider.filters.copyWith(verificationSummary: () => 'verified'));
                    Navigator.of(sheetCtx).pop();
                  },
                ),
                const SizedBox(height: 10),
              ],
            ),
          ),
        );
      },
    );
  }
}

