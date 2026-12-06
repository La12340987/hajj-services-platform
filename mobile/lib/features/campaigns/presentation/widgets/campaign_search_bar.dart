import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/theme/app_colors.dart';

/// Server-side debounced Search Bar with integrated Filter & Sort actions
class CampaignSearchBar extends StatefulWidget {
  final String initialQuery;
  final ValueChanged<String> onQueryChanged;
  final VoidCallback onClear;
  final VoidCallback onFilterTap;
  final VoidCallback? onSortTap;
  final int activeFilterCount;
  final String currentSort;

  const CampaignSearchBar({
    super.key,
    required this.initialQuery,
    required this.onQueryChanged,
    required this.onClear,
    required this.onFilterTap,
    this.onSortTap,
    required this.activeFilterCount,
    required this.currentSort,
  });

  @override
  State<CampaignSearchBar> createState() => _CampaignSearchBarState();
}

class _CampaignSearchBarState extends State<CampaignSearchBar> {
  late final TextEditingController _controller;

  @override
  void initState() {
    super.initState();
    _controller = TextEditingController(text: widget.initialQuery);
  }

  @override
  void didUpdateWidget(covariant CampaignSearchBar oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.initialQuery != widget.initialQuery && _controller.text != widget.initialQuery) {
      _controller.text = widget.initialQuery;
    }
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
      child: Row(
        children: [
          // 1. Text Field
          Expanded(
            child: Container(
              height: 48,
              decoration: BoxDecoration(
                color: isDark ? AppColors.darkSurfaceSecondary : AppColors.warmCream,
                borderRadius: BorderRadius.circular(12),
                border: Border.all(
                  color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                  width: 1,
                ),
              ),
              child: TextField(
                controller: _controller,
                onChanged: widget.onQueryChanged,
                textInputAction: TextInputAction.search,
                style: TextStyle(
                  fontFamily: 'Cairo',
                  fontSize: 13.5,
                  fontWeight: FontWeight.w600,
                  color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                ),
                decoration: InputDecoration(
                  hintText: context.isRtl
                      ? 'ابحث باسم الحملة أو الشركة...'
                      : 'Search by campaign or company...',
                  hintStyle: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 12.5,
                    color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                  ),
                  prefixIcon: Icon(
                    Icons.search_rounded,
                    size: 20,
                    color: isDark ? AppColors.gold : AppColors.deepEmerald,
                  ),
                  suffixIcon: _controller.text.isNotEmpty
                      ? IconButton(
                          icon: const Icon(Icons.clear_rounded, size: 18),
                          color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                          onPressed: () {
                            _controller.clear();
                            widget.onClear();
                          },
                        )
                      : null,
                  border: InputBorder.none,
                  contentPadding: const EdgeInsets.symmetric(vertical: 12, horizontal: 8),
                ),
              ),
            ),
          ),
          const SizedBox(width: 8),

          // 2. Filter Action Button with badge
          Material(
            color: widget.activeFilterCount > 0
                ? (isDark ? AppColors.gold : AppColors.deepEmerald)
                : (isDark ? AppColors.darkSurfaceSecondary : AppColors.warmCream),
            borderRadius: BorderRadius.circular(12),
            child: InkWell(
              onTap: widget.onFilterTap,
              borderRadius: BorderRadius.circular(12),
              child: Container(
                height: 48,
                padding: const EdgeInsets.symmetric(horizontal: 12),
                decoration: BoxDecoration(
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(
                    color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                    width: 1,
                  ),
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(
                      Icons.tune_rounded,
                      size: 20,
                      color: widget.activeFilterCount > 0
                          ? (isDark ? AppColors.darkSurface : Colors.white)
                          : (isDark ? AppColors.gold : AppColors.deepEmerald),
                    ),
                    if (widget.activeFilterCount > 0) ...[
                      const SizedBox(width: 6),
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                        decoration: BoxDecoration(
                          color: isDark ? AppColors.deepEmerald : AppColors.gold,
                          shape: BoxShape.circle,
                        ),
                        child: Text(
                          '${widget.activeFilterCount}',
                          style: TextStyle(
                            fontFamily: 'Cairo',
                            fontSize: 11,
                            fontWeight: FontWeight.w800,
                            color: isDark ? Colors.white : AppColors.darkEmerald,
                          ),
                        ),
                      ),
                    ],
                  ],
                ),
              ),
            ),
          ),
          // 3. Optional Sort Action Button
          if (widget.onSortTap != null) ...[
            const SizedBox(width: 8),
            Material(
              color: isDark ? AppColors.darkSurfaceSecondary : AppColors.warmCream,
              borderRadius: BorderRadius.circular(12),
              child: InkWell(
                onTap: widget.onSortTap,
                borderRadius: BorderRadius.circular(12),
                child: Container(
                  height: 48,
                  width: 48,
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(
                      color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                      width: 1,
                    ),
                  ),
                  child: Icon(
                    Icons.swap_vert_rounded,
                    size: 22,
                    color: isDark ? AppColors.gold : AppColors.deepEmerald,
                  ),
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }
}
