import 'package:flutter/material.dart';
import '../../../../app/theme/app_colors.dart';

/// Single specification row in comparison table displaying side-by-side cells per campaign
class CompareSpecRow extends StatelessWidget {
  final String label;
  final List<Widget> cells;
  final bool isDifferent;
  final bool highlightDifferences;
  final bool showDivider;

  const CompareSpecRow({
    super.key,
    required this.label,
    required this.cells,
    this.isDifferent = false,
    this.highlightDifferences = false,
    this.showDivider = true,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final shouldHighlight = highlightDifferences && isDifferent;

    return Container(
      decoration: BoxDecoration(
        color: shouldHighlight
            ? (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.08)
            : Colors.transparent,
        border: Border(
          bottom: showDivider
              ? BorderSide(
                  color: isDark
                      ? AppColors.darkBorder.withValues(alpha: 0.5)
                      : AppColors.lightBorder.withValues(alpha: 0.6),
                  width: 0.8,
                )
              : BorderSide.none,
          left: shouldHighlight
              ? BorderSide(
                  color: isDark ? AppColors.gold : AppColors.deepEmerald,
                  width: 3.0,
                )
              : BorderSide.none,
        ),
      ),
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Spec Attribute Label
          Row(
            children: [
              Expanded(
                child: Text(
                  label,
                  style: theme.textTheme.labelMedium?.copyWith(
                    fontWeight: FontWeight.w700,
                    fontSize: 11.5,
                    color: shouldHighlight
                        ? (isDark ? AppColors.gold : AppColors.deepEmerald)
                        : (isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary),
                  ),
                ),
              ),
              if (shouldHighlight)
                Container(
                  width: 6,
                  height: 6,
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    color: isDark ? AppColors.gold : AppColors.deepEmerald,
                  ),
                ),
            ],
          ),
          const SizedBox(height: 6),

          // Side-by-side cells
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              for (int i = 0; i < cells.length; i++) ...[
                if (i > 0) const SizedBox(width: 8),
                Expanded(child: cells[i]),
              ],
            ],
          ),
        ],
      ),
    );
  }
}

