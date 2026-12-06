import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/responsive/responsive_layout.dart';
import '../controllers/campaign_catalog_provider.dart';

/// Modal bottom sheet (phones) or constrained dialog (tablets) for backend-driven campaign filters
class CampaignFilterSheet extends StatefulWidget {
  final CampaignFilterState initialFilters;
  final Map<String, dynamic> filterOptions;
  final ValueChanged<CampaignFilterState> onApply;
  final VoidCallback onReset;

  const CampaignFilterSheet({
    super.key,
    required this.initialFilters,
    required this.filterOptions,
    required this.onApply,
    required this.onReset,
  });

  /// Responsive display entrypoint
  static Future<void> show(
    BuildContext context, {
    required CampaignCatalogProvider provider,
  }) {
    final isTablet = ResponsiveBreakpoints.isTablet(context);

    if (isTablet) {
      return showDialog<void>(
        context: context,
        builder: (dialogCtx) => Dialog(
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 540, maxHeight: 680),
            child: CampaignFilterSheet(
              initialFilters: provider.filters,
              filterOptions: provider.filterOptions,
              onApply: (applied) {
                provider.applyFilters(applied);
                Navigator.of(dialogCtx).pop();
              },
              onReset: () {
                provider.clearFilters();
                Navigator.of(dialogCtx).pop();
              },
            ),
          ),
        ),
      );
    } else {
      return showModalBottomSheet<void>(
        context: context,
        isScrollControlled: true,
        backgroundColor: Colors.transparent,
        builder: (sheetCtx) => CampaignFilterSheet(
          initialFilters: provider.filters,
          filterOptions: provider.filterOptions,
          onApply: (applied) {
            provider.applyFilters(applied);
            Navigator.of(sheetCtx).pop();
          },
          onReset: () {
            provider.clearFilters();
            Navigator.of(sheetCtx).pop();
          },
        ),
      );
    }
  }

  @override
  State<CampaignFilterSheet> createState() => _CampaignFilterSheetState();
}

class _CampaignFilterSheetState extends State<CampaignFilterSheet> {
  late CampaignFilterState _filters;
  late final TextEditingController _minPriceController;
  late final TextEditingController _maxPriceController;

  @override
  void initState() {
    super.initState();
    _filters = widget.initialFilters;
    _minPriceController = TextEditingController(
      text: _filters.minPrice != null ? _filters.minPrice!.toStringAsFixed(0) : '',
    );
    _maxPriceController = TextEditingController(
      text: _filters.maxPrice != null ? _filters.maxPrice!.toStringAsFixed(0) : '',
    );
  }

  @override
  void dispose() {
    _minPriceController.dispose();
    _maxPriceController.dispose();
    super.dispose();
  }

  void _apply() {
    final min = double.tryParse(_minPriceController.text.trim());
    final max = double.tryParse(_maxPriceController.text.trim());
    final finalFilters = _filters.copyWith(
      minPrice: () => min,
      maxPrice: () => max,
    );
    widget.onApply(finalFilters);
  }

  void _reset() {
    setState(() {
      _filters = CampaignFilterState(seasonYear: widget.initialFilters.seasonYear);
      _minPriceController.clear();
      _maxPriceController.clear();
    });
    widget.onReset();
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final langCode = Localizations.localeOf(context).languageCode;
    final mediaQuery = MediaQuery.of(context);
    final isBottomSheet = !ResponsiveBreakpoints.isTablet(context);

    final categories = (widget.filterOptions['categories'] as List<dynamic>?) ?? [];
    final departureCities = (widget.filterOptions['departure_cities'] as List<dynamic>?) ?? [];
    final housingLocations = (widget.filterOptions['housing_locations'] as List<dynamic>?) ?? [];
    final transportModes = (widget.filterOptions['transport_modes'] as List<dynamic>?) ?? [];
    final mealTypes = (widget.filterOptions['meal_types'] as List<dynamic>?) ?? [];

    return Container(
      constraints: BoxConstraints(
        maxHeight: isBottomSheet ? mediaQuery.size.height * 0.85 : 680,
      ),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        borderRadius: isBottomSheet
            ? const BorderRadius.vertical(top: Radius.circular(24))
            : BorderRadius.circular(20),
        border: Border.all(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
          width: 1,
        ),
      ),
      child: SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            // Handle bar (for bottom sheet)
            if (isBottomSheet) ...[
              const SizedBox(height: 10),
              Container(
                width: 40,
                height: 4,
                decoration: BoxDecoration(
                  color: isDark ? Colors.white24 : Colors.black12,
                  borderRadius: BorderRadius.circular(2),
                ),
              ),
            ],

            // Sheet Header
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 14),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    context.tr('catalog.filters_title'),
                    style: TextStyle(
                      fontFamily: 'Cairo',
                      fontSize: 17,
                      fontWeight: FontWeight.w800,
                      color: isDark ? AppColors.gold : AppColors.deepEmerald,
                    ),
                  ),
                  TextButton.icon(
                    onPressed: _reset,
                    icon: const Icon(Icons.refresh_rounded, size: 16, color: Colors.redAccent),
                    label: Text(
                      context.tr('catalog.clear_filters'),
                      style: const TextStyle(
                        fontFamily: 'Cairo',
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                        color: Colors.redAccent,
                      ),
                    ),
                  ),
                ],
              ),
            ),
            const Divider(height: 1),

            // Filter Options Scrollable Body
            Flexible(
              child: ListView(
                padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 12),
                children: [
                  // 0. Season Filter
                  _buildSectionHeader(context.tr('historical.season_label'), isDark),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: [
                      _buildSeasonChoiceChip(
                        label: context.tr('historical.season_all'),
                        value: 'all',
                        isSelected: _filters.seasonFilter == null || _filters.seasonFilter == 'all',
                        isDark: isDark,
                      ),
                      _buildSeasonChoiceChip(
                        label: context.tr('historical.season_current'),
                        value: 'current',
                        isSelected: _filters.seasonFilter == 'current',
                        isDark: isDark,
                      ),
                      _buildSeasonChoiceChip(
                        label: context.tr('historical.season_previous'),
                        value: 'previous',
                        isSelected: _filters.seasonFilter == 'previous',
                        isDark: isDark,
                      ),
                    ],
                  ),
                  const SizedBox(height: 16),

                  // 1. Categories Filter
                  if (categories.isNotEmpty) ...[
                    _buildSectionHeader(context.tr('catalog.filter_category'), isDark),
                    _buildChipWrap(
                      items: categories,
                      selectedId: _filters.categoryId,
                      getId: (item) => item['id'] as int?,
                      getLabel: (item) => langCode == 'en'
                          ? (item['name_en'] ?? item['name_ar']).toString()
                          : (item['name_ar'] ?? item['name_en']).toString(),
                      onSelected: (id) {
                        setState(() {
                          _filters = _filters.copyWith(categoryId: () => id == _filters.categoryId ? null : id);
                        });
                      },
                      isDark: isDark,
                      context: context,
                    ),
                    const SizedBox(height: 16),
                  ],

                  // 2. Departure City Filter
                  if (departureCities.isNotEmpty) ...[
                    _buildSectionHeader(context.tr('catalog.filter_departure_city'), isDark),
                    Wrap(
                      spacing: 8,
                      runSpacing: 8,
                      children: departureCities.map((city) {
                        final cityName = city.toString();
                        final isSelected = _filters.departureCity == cityName;
                        return ChoiceChip(
                          label: Text(cityName),
                          selected: isSelected,
                          onSelected: (selected) {
                            setState(() {
                              _filters = _filters.copyWith(departureCity: () => selected ? cityName : null);
                            });
                          },
                          labelStyle: TextStyle(
                            fontFamily: 'Cairo',
                            fontSize: 11.5,
                            fontWeight: isSelected ? FontWeight.w700 : FontWeight.w600,
                            color: isSelected
                                ? (isDark ? AppColors.darkSurface : Colors.white)
                                : (isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary),
                          ),
                          selectedColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                          backgroundColor: isDark ? AppColors.darkSurfaceSecondary : AppColors.warmCream,
                        );
                      }).toList(),
                    ),
                    const SizedBox(height: 16),
                  ],

                  // 3. Housing Locations Filter
                  if (housingLocations.isNotEmpty) ...[
                    _buildSectionHeader(context.tr('catalog.filter_housing_location'), isDark),
                    _buildChipWrap(
                      items: housingLocations,
                      selectedId: _filters.housingLocationId,
                      getId: (item) => item['id'] as int?,
                      getLabel: (item) => langCode == 'en'
                          ? (item['name_en'] ?? item['name_ar']).toString()
                          : (item['name_ar'] ?? item['name_en']).toString(),
                      onSelected: (id) {
                        setState(() {
                          _filters = _filters.copyWith(
                            housingLocationId: () => id == _filters.housingLocationId ? null : id,
                          );
                        });
                      },
                      isDark: isDark,
                      context: context,
                    ),
                    const SizedBox(height: 16),
                  ],

                  // 4. Transport Modes Filter
                  if (transportModes.isNotEmpty) ...[
                    _buildSectionHeader(context.tr('catalog.filter_transport_mode'), isDark),
                    _buildChipWrap(
                      items: transportModes,
                      selectedId: _filters.transportModeId,
                      getId: (item) => item['id'] as int?,
                      getLabel: (item) => langCode == 'en'
                          ? (item['name_en'] ?? item['name_ar']).toString()
                          : (item['name_ar'] ?? item['name_en']).toString(),
                      onSelected: (id) {
                        setState(() {
                          _filters = _filters.copyWith(
                            transportModeId: () => id == _filters.transportModeId ? null : id,
                          );
                        });
                      },
                      isDark: isDark,
                      context: context,
                    ),
                    const SizedBox(height: 16),
                  ],

                  // 5. Meal Types Filter
                  if (mealTypes.isNotEmpty) ...[
                    _buildSectionHeader(context.tr('catalog.filter_meal_type'), isDark),
                    _buildChipWrap(
                      items: mealTypes,
                      selectedId: _filters.mealTypeId,
                      getId: (item) => item['id'] as int?,
                      getLabel: (item) => langCode == 'en'
                          ? (item['name_en'] ?? item['name_ar']).toString()
                          : (item['name_ar'] ?? item['name_en']).toString(),
                      onSelected: (id) {
                        setState(() {
                          _filters = _filters.copyWith(mealTypeId: () => id == _filters.mealTypeId ? null : id);
                        });
                      },
                      isDark: isDark,
                      context: context,
                    ),
                    const SizedBox(height: 16),
                  ],

                  // 6. Price Range Inputs
                  _buildSectionHeader(context.tr('catalog.filter_price_range'), isDark),
                  Row(
                    children: [
                      Expanded(
                        child: TextField(
                          controller: _minPriceController,
                          keyboardType: TextInputType.number,
                          style: const TextStyle(fontFamily: 'Cairo', fontSize: 13),
                          decoration: InputDecoration(
                            labelText: context.tr('catalog.filter_min_price'),
                            labelStyle: const TextStyle(fontFamily: 'Cairo', fontSize: 11),
                            suffixText: context.tr('common.sar'),
                            border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                            contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                          ),
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: TextField(
                          controller: _maxPriceController,
                          keyboardType: TextInputType.number,
                          style: const TextStyle(fontFamily: 'Cairo', fontSize: 13),
                          decoration: InputDecoration(
                            labelText: context.tr('catalog.filter_max_price'),
                            labelStyle: const TextStyle(fontFamily: 'Cairo', fontSize: 11),
                            suffixText: context.tr('common.sar'),
                            border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                            contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 20),
                ],
              ),
            ),

            // Bottom Apply Action
            Padding(
              padding: const EdgeInsets.all(16.0),
              child: SizedBox(
                width: double.infinity,
                height: 48,
                child: ElevatedButton(
                  onPressed: _apply,
                  style: ElevatedButton.styleFrom(
                    backgroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                    foregroundColor: isDark ? AppColors.darkSurface : Colors.white,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    elevation: 0,
                  ),
                  child: Text(
                    context.tr('catalog.apply_filters'),
                    style: const TextStyle(
                      fontFamily: 'Cairo',
                      fontSize: 14,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildSeasonChoiceChip({
    required String label,
    required String value,
    required bool isSelected,
    required bool isDark,
  }) {
    return ChoiceChip(
      label: Text(label),
      selected: isSelected,
      onSelected: (selected) {
        if (selected) {
          setState(() {
            _filters = _filters.copyWith(seasonFilter: () => value);
          });
        }
      },
      labelStyle: TextStyle(
        fontFamily: 'Cairo',
        fontSize: 11.5,
        fontWeight: isSelected ? FontWeight.w700 : FontWeight.w600,
        color: isSelected
            ? (isDark ? AppColors.darkSurface : Colors.white)
            : (isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary),
      ),
      selectedColor: isDark ? AppColors.gold : AppColors.deepEmerald,
      backgroundColor: isDark ? AppColors.darkSurfaceSecondary : AppColors.warmCream,
    );
  }

  Widget _buildSectionHeader(String title, bool isDark) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8.0),
      child: Text(
        title,
        style: TextStyle(
          fontFamily: 'Cairo',
          fontSize: 13,
          fontWeight: FontWeight.w700,
          color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
        ),
      ),
    );
  }

  Widget _buildChipWrap({
    required List<dynamic> items,
    required int? selectedId,
    required int? Function(dynamic item) getId,
    required String Function(dynamic item) getLabel,
    required ValueChanged<int?> onSelected,
    required bool isDark,
    required BuildContext context,
  }) {
    return Wrap(
      spacing: 8,
      runSpacing: 8,
      children: items.map((item) {
        final id = getId(item);
        final label = getLabel(item);
        final isSelected = selectedId == id;

        return ChoiceChip(
          label: Text(label),
          selected: isSelected,
          onSelected: (selected) => onSelected(selected ? id : null),
          labelStyle: TextStyle(
            fontFamily: 'Cairo',
            fontSize: 11.5,
            fontWeight: isSelected ? FontWeight.w700 : FontWeight.w600,
            color: isSelected
                ? (isDark ? AppColors.darkSurface : Colors.white)
                : (isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary),
          ),
          selectedColor: isDark ? AppColors.gold : AppColors.deepEmerald,
          backgroundColor: isDark ? AppColors.darkSurfaceSecondary : AppColors.warmCream,
        );
      }).toList(),
    );
  }
}
