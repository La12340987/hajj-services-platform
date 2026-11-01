import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/localization/locale_provider.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';

/// Hajjk Welcome / Discovery Screen
/// Reproduces the visual hierarchy and proportions of the approved reference design.
class WelcomeScreen extends StatelessWidget {
  const WelcomeScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final localeProvider = context.watch<LocaleProvider>();
    final isRtl = localeProvider.isRtl;

    final mediaQuery = MediaQuery.of(context);
    final screenHeight = mediaQuery.size.height;

    // Zero-cache & no-network first launch state: display language-neutral technical state
    if (localeProvider.isZeroNetworkZeroCache) {
      return Scaffold(
        backgroundColor: isDark ? AppColors.darkBackground : AppColors.lightBackground,
        body: Center(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                width: 72,
                height: 72,
                decoration: BoxDecoration(
                  color: isDark ? AppColors.darkSurface : const Color(0xFFF6F0E4),
                  borderRadius: BorderRadius.circular(20),
                  border: Border.all(color: AppColors.gold.withValues(alpha: 0.4)),
                ),
                child: const Center(
                  child: Icon(
                    Icons.mosque_rounded,
                    size: 36,
                    color: AppColors.gold,
                  ),
                ),
              ),
              const SizedBox(height: 24),
              Icon(
                Icons.cloud_off_rounded,
                size: 28,
                color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextMuted,
              ),
              const SizedBox(height: 24),
              IconButton.filled(
                onPressed: () => localeProvider.refreshTranslations(),
                style: IconButton.styleFrom(
                  backgroundColor: AppColors.deepEmerald,
                  foregroundColor: Colors.white,
                ),
                icon: const Icon(Icons.refresh_rounded, size: 24),
              ),
            ],
          ),
        ),
      );
    }

    // Responsive hero height: adapts dynamically to portrait & landscape
    final isLandscape = mediaQuery.orientation == Orientation.landscape;
    final heroHeight = isLandscape
        ? (screenHeight * 0.50).clamp(180.0, 320.0)
        : (screenHeight * 0.46).clamp(280.0, 520.0);
    final horizontalPadding = mediaQuery.size.width < 360 ? 12.0 : 20.0;

    return Scaffold(
      backgroundColor: isDark ? AppColors.darkBackground : AppColors.lightBackground,
      body: LayoutBuilder(
        builder: (context, constraints) {
          final isShortScreen = constraints.maxHeight < 560;

          Widget buildContent({required bool useExpanded}) {
            final contentChild = Container(
              width: double.infinity,
              padding: EdgeInsets.symmetric(horizontal: horizontalPadding),
              constraints: const BoxConstraints(maxWidth: 580),
              child: Column(
                mainAxisAlignment: useExpanded
                    ? MainAxisAlignment.spaceBetween
                    : MainAxisAlignment.start,
                children: [
                  const SizedBox(height: 8),

                  // A. Four Feature Items Row
                  _FeaturesRow(isDark: isDark),

                  const SizedBox(height: 24),

                  // B. Primary Action Button: "ابدأ الاستكشاف" / "Start Exploring"
                  _PrimaryActionButton(
                    label: context.tr('welcome.start_exploring'),
                    isRtl: isRtl,
                    isDark: isDark,
                    onPressed: () {
                      Navigator.of(context).pushNamed(AppRoutes.home);
                    },
                  ),

                  const SizedBox(height: 12),

                  // C. Secondary Action Button: "تسجيل الدخول" / "Sign In"
                  _SecondaryActionButton(
                    label: context.tr('welcome.sign_in'),
                    isDark: isDark,
                    onPressed: () {
                      Navigator.of(context).pushNamed(AppRoutes.login);
                    },
                  ),

                  const SizedBox(height: 24),

                  // D. Bottom Footer: ONLY "دليل الحج" & "تواصل معنا"
                  _BottomFooter(isDark: isDark),

                  const SizedBox(height: 16),
                ],
              ),
            );

            return useExpanded ? Expanded(child: contentChild) : contentChild;
          }

          Widget buildHero() {
            return SizedBox(
              height: heroHeight,
              width: double.infinity,
              child: Stack(
                fit: StackFit.expand,
                children: [
                  // A. Photographic Hero with Wave Clipping
                  ClipPath(
                    clipper: const _HeroWaveClipper(),
                    child: Image.asset(
                      'assets/images/makkah_hero.webp',
                      fit: BoxFit.cover,
                      alignment: const Alignment(0.0, -0.15),
                      errorBuilder: (context, error, stackTrace) {
                        return Container(
                          color: isDark ? AppColors.darkSurface : AppColors.deepEmerald,
                          child: const Center(
                            child: Icon(
                              Icons.mosque_rounded,
                              size: 64,
                              color: AppColors.gold,
                            ),
                          ),
                        );
                      },
                    ),
                  ),

                  // B. Elegant Golden Accent Line Along the Wave
                  CustomPaint(
                    painter: _HeroCurveBorderPainter(
                      color: isDark
                          ? AppColors.gold.withValues(alpha: 0.6)
                          : AppColors.gold.withValues(alpha: 0.45),
                      strokeWidth: 2.2,
                    ),
                  ),

                  // C. Language Selector Pill (Top-Right in RTL, Top-Left in LTR)
                  SafeArea(
                    child: Align(
                      alignment: AlignmentDirectional.topStart,
                      child: Padding(
                        padding: const EdgeInsetsDirectional.only(top: 14, start: 18),
                        child: _LanguageSelectorPill(
                          isRtl: isRtl,
                          onTap: () {
                            context.read<LocaleProvider>().toggleLanguage();
                          },
                        ),
                      ),
                    ),
                  ),
                ],
              ),
            );
          }

          return SingleChildScrollView(
            physics: const ClampingScrollPhysics(),
            child: ConstrainedBox(
              constraints: BoxConstraints(minHeight: constraints.maxHeight),
              child: isShortScreen
                  ? Column(
                      children: [
                        buildHero(),
                        buildContent(useExpanded: false),
                      ],
                    )
                  : IntrinsicHeight(
                      child: Column(
                        children: [
                          buildHero(),
                          buildContent(useExpanded: true),
                        ],
                      ),
                    ),
            ),
          );
        },
      ),
    );
  }
}

// ============================================================================
// WIDGET: LANGUAGE SELECTOR PILL
// ============================================================================
class _LanguageSelectorPill extends StatelessWidget {
  final bool isRtl;
  final VoidCallback onTap;

  const _LanguageSelectorPill({
    required this.isRtl,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return Material(
      color: Colors.transparent,
      borderRadius: BorderRadius.circular(24),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(24),
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 7),
          decoration: BoxDecoration(
            color: Colors.black.withValues(alpha: 0.50),
            borderRadius: BorderRadius.circular(24),
            border: Border.all(
              color: Colors.white.withValues(alpha: 0.28),
              width: 1.0,
            ),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withValues(alpha: 0.15),
                blurRadius: 10,
                offset: const Offset(0, 3),
              ),
            ],
          ),
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(
                Icons.language_rounded,
                color: Colors.white,
                size: 16,
              ),
              const SizedBox(width: 6),
              Text(
                context.tr(isRtl ? 'languages.ar' : 'languages.en'),
                style: const TextStyle(
                  fontFamily: 'Cairo',
                  color: Colors.white,
                  fontSize: 13,
                  fontWeight: FontWeight.w600,
                  height: 1.2,
                ),
              ),
              const SizedBox(width: 4),
              const Icon(
                Icons.keyboard_arrow_down_rounded,
                color: Colors.white,
                size: 17,
              ),
            ],
          ),
        ),
      ),
    );
  }
}

// ============================================================================
// WIDGET: FOUR FEATURES ROW
// ============================================================================
class _FeaturesRow extends StatelessWidget {
  final bool isDark;

  const _FeaturesRow({required this.isDark});

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        // 1. معلومات موثوقة / Reliable Info
        Expanded(
          child: _FeatureItem(
            icon: Icons.verified_user_outlined,
            title: context.tr('welcome.reliable_info'),
            isDark: isDark,
          ),
        ),

        const SizedBox(width: 6),

        // 2. مقارنة سهلة / Easy Compare
        Expanded(
          child: _FeatureItem(
            icon: Icons.balance_rounded,
            title: context.tr('welcome.easy_compare'),
            isDark: isDark,
          ),
        ),

        const SizedBox(width: 6),

        // 3. خدمات شاملة / Comprehensive Services
        Expanded(
          child: _FeatureItem(
            icon: Icons.place_outlined,
            title: context.tr('welcome.comprehensive_services'),
            isDark: isDark,
          ),
        ),

        const SizedBox(width: 6),

        // 4. لجميع الحجاج / For All Pilgrims
        Expanded(
          child: _FeatureItem(
            icon: Icons.groups_2_outlined,
            title: context.tr('welcome.for_all_pilgrims'),
            isDark: isDark,
          ),
        ),
      ],
    );
  }
}

class _FeatureItem extends StatelessWidget {
  final IconData icon;
  final String title;
  final bool isDark;

  const _FeatureItem({
    required this.icon,
    required this.title,
    required this.isDark,
  });

  @override
  Widget build(BuildContext context) {
    final cardColor = isDark ? AppColors.darkSurface : const Color(0xFFF6F0E4);
    final borderColor = isDark ? AppColors.darkBorder : const Color(0xFFE9E0CF);
    final iconColor = isDark ? AppColors.gold : AppColors.deepEmerald;
    final textColor = isDark ? AppColors.darkTextPrimary : AppColors.deepEmerald;

    final screenWidth = MediaQuery.of(context).size.width;
    // Derive item width from screen width and horizontal padding
    final contentWidth = screenWidth > 580 ? 580.0 : screenWidth;
    final itemWidth = (contentWidth - 40 - 18) / 4;

    // Word-safe typography: inspect the longest word length to dynamically scale font size
    // and letter spacing, guaranteeing long words like "Comprehensive" (13 chars) never split mid-word.
    final words = title.trim().split(RegExp(r'\s+'));
    int maxWordLength = 0;
    for (final w in words) {
      if (w.length > maxWordLength) maxWordLength = w.length;
    }

    // Bold Latin characters average ~0.66 of font size in width.
    // Ensure the longest word comfortably fits the item column with safety margin:
    const charFactor = 0.66;
    final maxAllowedFontSize = itemWidth / (maxWordLength * charFactor);
    final baseFontSize = itemWidth < 78 ? 10.5 : 11.5;
    final fontSize = maxAllowedFontSize < baseFontSize
        ? maxAllowedFontSize.clamp(8.5, baseFontSize)
        : baseFontSize;
    final letterSpacing = maxWordLength >= 12 ? -0.3 : 0.0;

    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        // Rounded Square Icon Container
        Container(
          width: 58,
          height: 58,
          decoration: BoxDecoration(
            color: cardColor,
            borderRadius: BorderRadius.circular(16),
            border: Border.all(color: borderColor, width: 1.0),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withValues(alpha: isDark ? 0.25 : 0.04),
                blurRadius: 8,
                offset: const Offset(0, 2),
              ),
            ],
          ),
          child: Center(
            child: Icon(
              icon,
              size: 26,
              color: iconColor,
            ),
          ),
        ),

        const SizedBox(height: 8),

        // Text Label with Responsive Sizing to Prevent Mid-Word Splits
        SizedBox(
          width: double.infinity,
          child: Text(
            title,
            textAlign: TextAlign.center,
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
            softWrap: true,
            style: TextStyle(
              fontSize: fontSize,
              fontWeight: FontWeight.w700,
              color: textColor,
              height: 1.2,
              letterSpacing: letterSpacing,
            ),
          ),
        ),
      ],
    );
  }
}

// ============================================================================
// WIDGET: PRIMARY ACTION BUTTON ("ابدأ الاستكشاف" / "Start Exploring")
// ============================================================================
class _PrimaryActionButton extends StatelessWidget {
  final String label;
  final bool isRtl;
  final bool isDark;
  final VoidCallback onPressed;

  const _PrimaryActionButton({
    required this.label,
    required this.isRtl,
    required this.isDark,
    required this.onPressed,
  });

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      height: 54,
      width: double.infinity,
      child: ElevatedButton(
        onPressed: onPressed,
        style: ElevatedButton.styleFrom(
          backgroundColor: isDark ? const Color(0xFF1B4D39) : AppColors.deepEmerald,
          foregroundColor: Colors.white,
          elevation: 0,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(16),
          ),
          padding: const EdgeInsets.symmetric(horizontal: 20),
        ),
        child: Stack(
          alignment: Alignment.center,
          children: [
            // Centered Label
            Center(
              child: Text(
                label,
                style: const TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.bold,
                  color: Colors.white,
                  letterSpacing: 0.2,
                ),
              ),
            ),

            // Directional Chevron Icon on Forward Edge
            Align(
              alignment: AlignmentDirectional.centerEnd,
              child: Icon(
                isRtl ? Icons.chevron_left_rounded : Icons.chevron_right_rounded,
                color: Colors.white,
                size: 24,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

// ============================================================================
// WIDGET: SECONDARY ACTION BUTTON ("تسجيل الدخول" / "Sign In")
// ============================================================================
class _SecondaryActionButton extends StatelessWidget {
  final String label;
  final bool isDark;
  final VoidCallback onPressed;

  const _SecondaryActionButton({
    required this.label,
    required this.isDark,
    required this.onPressed,
  });

  @override
  Widget build(BuildContext context) {
    final borderColor = isDark ? AppColors.gold : const Color(0xFFC5A059);
    final textColor = isDark ? AppColors.gold : const Color(0xFF8A6B2D);

    return SizedBox(
      height: 52,
      width: double.infinity,
      child: OutlinedButton(
        onPressed: onPressed,
        style: OutlinedButton.styleFrom(
          backgroundColor: isDark ? AppColors.darkSurface : const Color(0xFFFAF7F0),
          side: BorderSide(color: borderColor, width: 1.3),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(16),
          ),
          padding: const EdgeInsets.symmetric(horizontal: 20),
        ),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Text(
              label,
              style: TextStyle(
                fontSize: 15,
                fontWeight: FontWeight.w700,
                color: textColor,
              ),
            ),
            const SizedBox(width: 8),
            Icon(
              Icons.person_outline_rounded,
              size: 20,
              color: textColor,
            ),
          ],
        ),
      ),
    );
  }
}

// ============================================================================
// WIDGET: BOTTOM FOOTER (ONLY "دليل الحج" & "تواصل معنا")
// ============================================================================
class _BottomFooter extends StatelessWidget {
  final bool isDark;

  const _BottomFooter({required this.isDark});

  @override
  Widget build(BuildContext context) {
    final dividerColor = isDark ? AppColors.darkBorder : const Color(0xFFE5DECE);
    final iconColor = isDark ? AppColors.gold : AppColors.deepEmerald;
    final textColor = isDark ? AppColors.darkTextSecondary : AppColors.deepEmerald;

    return Row(
      mainAxisAlignment: MainAxisAlignment.center,
      children: [
        // Item 1: دليل الحج / Hajj Guide (Primary guide item: Right in RTL, Left in LTR)
        Expanded(
          child: _FooterItem(
            icon: Icons.menu_book_outlined,
            label: context.tr('welcome.hajj_guide'),
            iconColor: iconColor,
            textColor: textColor,
            onTap: () {
              Navigator.of(context).pushNamed(AppRoutes.guide);
            },
          ),
        ),

        // Vertical Subtle Divider
        Container(
          width: 1.0,
          height: 28,
          color: dividerColor,
        ),

        // Item 2: تواصل معنا / Contact Us (Secondary contact item: Left in RTL, Right in LTR)
        Expanded(
          child: _FooterItem(
            icon: Icons.headset_mic_outlined,
            label: context.tr('welcome.contact_us'),
            iconColor: iconColor,
            textColor: textColor,
            onTap: () {
              Navigator.of(context).pushNamed(AppRoutes.contact);
            },
          ),
        ),
      ],
    );
  }
}

class _FooterItem extends StatelessWidget {
  final IconData icon;
  final String label;
  final Color iconColor;
  final Color textColor;
  final VoidCallback onTap;

  const _FooterItem({
    required this.icon,
    required this.label,
    required this.iconColor,
    required this.textColor,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(12),
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 8),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(
              icon,
              size: 24,
              color: iconColor,
            ),
            const SizedBox(height: 6),
            Text(
              label,
              style: TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w600,
                color: textColor,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

// ============================================================================
// CLIPPER: ELEGANT WAVE CLIPPER FOR HERO IMAGE
// ============================================================================
class _HeroWaveClipper extends CustomClipper<Path> {
  const _HeroWaveClipper();

  @override
  Path getClip(Size size) {
    final path = Path();
    path.lineTo(0, size.height * 0.86);

    // Smooth bezier curve dipping to the center-right and swooping back up
    path.cubicTo(
      size.width * 0.32,
      size.height * 0.90,
      size.width * 0.58,
      size.height * 1.00,
      size.width * 0.72,
      size.height * 0.98,
    );
    path.cubicTo(
      size.width * 0.86,
      size.height * 0.96,
      size.width * 0.94,
      size.height * 0.89,
      size.width,
      size.height * 0.86,
    );

    path.lineTo(size.width, 0);
    path.close();
    return path;
  }

  @override
  bool shouldReclip(covariant CustomClipper<Path> oldClipper) => false;
}

// ============================================================================
// PAINTER: GOLDEN WAVE ACCENT BORDER
// ============================================================================
class _HeroCurveBorderPainter extends CustomPainter {
  final Color color;
  final double strokeWidth;

  const _HeroCurveBorderPainter({
    required this.color,
    this.strokeWidth = 2.2,
  });

  @override
  void paint(Canvas canvas, Size size) {
    final paint = Paint()
      ..color = color
      ..style = PaintingStyle.stroke
      ..strokeCap = StrokeCap.round
      ..strokeWidth = strokeWidth;

    final path = Path();
    path.moveTo(0, size.height * 0.86);

    path.cubicTo(
      size.width * 0.32,
      size.height * 0.90,
      size.width * 0.58,
      size.height * 1.00,
      size.width * 0.72,
      size.height * 0.98,
    );
    path.cubicTo(
      size.width * 0.86,
      size.height * 0.96,
      size.width * 0.94,
      size.height * 0.89,
      size.width,
      size.height * 0.86,
    );

    canvas.drawPath(path, paint);
  }

  @override
  bool shouldRepaint(covariant _HeroCurveBorderPainter oldDelegate) =>
      oldDelegate.color != color || oldDelegate.strokeWidth != strokeWidth;
}
