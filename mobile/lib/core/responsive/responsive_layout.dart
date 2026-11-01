import 'package:flutter/material.dart';

/// Hajjk Canonical Responsive Breakpoints & Layout Foundation
/// Permanently codifies multi-device responsiveness across compact phones (320dp),
/// standard phones, large phones, and tablets (up to 1024dp+) in portrait and landscape.
class ResponsiveBreakpoints {
  ResponsiveBreakpoints._();

  // Representative Width Tiers (dp)
  static const double compactPhoneMax = 359.0;
  static const double standardPhoneMax = 410.0;
  static const double largePhoneMax = 599.0;
  static const double smallTabletMax = 839.0;
  static const double largeTabletMin = 840.0;

  // Maximum Readable Content Widths (dp)
  /// Constrains linear / informational content so tablets do not stretch awkwardly.
  static const double maxContentWidthPhone = 480.0;
  static const double maxContentWidthMedium = 680.0;
  static const double maxContentWidthWide = 960.0;

  /// Check viewport categorization
  static bool isCompact(BuildContext context) =>
      MediaQuery.of(context).size.width <= compactPhoneMax;

  static bool isPhone(BuildContext context) =>
      MediaQuery.of(context).size.width < 600.0;

  static bool isTablet(BuildContext context) =>
      MediaQuery.of(context).size.width >= 600.0;

  static bool isLandscape(BuildContext context) =>
      MediaQuery.of(context).orientation == Orientation.landscape;

  /// Returns adaptive horizontal screen padding based on device class
  static double horizontalPadding(BuildContext context) {
    final width = MediaQuery.of(context).size.width;
    if (width < 360) return 12.0;
    if (width < 600) return 16.0;
    if (width < 840) return 24.0;
    return 32.0;
  }

  /// Calculates adaptive grid column counts for card grids (e.g. campaigns, quick access)
  static int gridColumns({
    required double availableWidth,
    required double minItemWidth,
    int maxColumns = 4,
  }) {
    final cols = (availableWidth / minItemWidth).floor();
    return cols.clamp(1, maxColumns);
  }
}

/// Adaptive Content Wrapper
/// Centers and constrains layout width on tablets and wide landscape viewports
/// preventing oversized controls, stretched cards, or unreadable line lengths.
class ResponsiveContentWrapper extends StatelessWidget {
  final Widget child;
  final double maxWidth;
  final EdgeInsetsGeometry? padding;

  const ResponsiveContentWrapper({
    super.key,
    required this.child,
    this.maxWidth = ResponsiveBreakpoints.maxContentWidthWide,
    this.padding,
  });

  @override
  Widget build(BuildContext context) {
    return Center(
      child: ConstrainedBox(
        constraints: BoxConstraints(maxWidth: maxWidth),
        child: padding != null ? Padding(padding: padding!, child: child) : child,
      ),
    );
  }
}

