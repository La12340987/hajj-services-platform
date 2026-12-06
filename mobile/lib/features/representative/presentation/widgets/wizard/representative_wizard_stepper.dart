import 'package:flutter/material.dart';
import '../../../../../app/localization/app_localization.dart';
import '../../../../../app/theme/app_colors.dart';

class WizardStepMetadata {
  final int index;
  final String titleAr;
  final String titleEn;
  final IconData icon;

  const WizardStepMetadata({
    required this.index,
    required this.titleAr,
    required this.titleEn,
    required this.icon,
  });
}

const List<WizardStepMetadata> kCanonicalWizardSteps = [
  WizardStepMetadata(
    index: 0,
    titleAr: 'البيانات الأساسية',
    titleEn: 'Basic Information',
    icon: Icons.info_outline_rounded,
  ),
  WizardStepMetadata(
    index: 1,
    titleAr: 'السكن والإقامة',
    titleEn: 'Accommodation',
    icon: Icons.hotel_outlined,
  ),
  WizardStepMetadata(
    index: 2,
    titleAr: 'النقل والتفويج',
    titleEn: 'Transportation',
    icon: Icons.directions_bus_outlined,
  ),
  WizardStepMetadata(
    index: 3,
    titleAr: 'الوجبات والإعاشة',
    titleEn: 'Meals',
    icon: Icons.restaurant_outlined,
  ),
  WizardStepMetadata(
    index: 4,
    titleAr: 'الخدمات الإضافية',
    titleEn: 'Additional Services',
    icon: Icons.miscellaneous_services_outlined,
  ),
  WizardStepMetadata(
    index: 5,
    titleAr: 'المستندات',
    titleEn: 'Documents',
    icon: Icons.folder_copy_outlined,
  ),
  WizardStepMetadata(
    index: 6,
    titleAr: 'المراجعة والإرسال',
    titleEn: 'Review & Submit',
    icon: Icons.verified_outlined,
  ),
];

/// Compact Horizontal/Scrollable 7-Step Progress Bar
/// Keeps current step visible and supports Current, Completed, Future, and Warning states.
class RepresentativeWizardStepper extends StatefulWidget {
  final int currentStep;
  final bool Function(int stepIndex) isCompleted;
  final bool Function(int stepIndex) hasWarning;
  final ValueChanged<int> onStepTapped;
  final bool canNavigateAhead;

  const RepresentativeWizardStepper({
    super.key,
    required this.currentStep,
    required this.isCompleted,
    required this.hasWarning,
    required this.onStepTapped,
    this.canNavigateAhead = true,
  });

  @override
  State<RepresentativeWizardStepper> createState() => _RepresentativeWizardStepperState();
}

class _RepresentativeWizardStepperState extends State<RepresentativeWizardStepper> {
  final ScrollController _scrollController = ScrollController();
  final List<GlobalKey> _stepKeys = List.generate(7, (_) => GlobalKey());

  @override
  void didUpdateWidget(covariant RepresentativeWizardStepper oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.currentStep != widget.currentStep) {
      WidgetsBinding.instance.addPostFrameCallback((_) => _scrollToCurrentStep());
    }
  }

  void _scrollToCurrentStep() {
    if (!mounted) return;
    final ctx = _stepKeys[widget.currentStep].currentContext;
    if (ctx != null) {
      Scrollable.ensureVisible(
        ctx,
        alignment: 0.5,
        duration: const Duration(milliseconds: 260),
        curve: Curves.easeOutCubic,
      );
    }
  }

  @override
  void dispose() {
    _scrollController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final isRtl = context.isRtl;

    return Container(
      padding: const EdgeInsets.symmetric(vertical: 8),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : Colors.white,
        border: Border(
          top: BorderSide(color: isDark ? AppColors.darkBorder : AppColors.lightBorder),
          bottom: BorderSide(color: isDark ? AppColors.darkBorder : AppColors.lightBorder),
        ),
      ),
      child: SingleChildScrollView(
        controller: _scrollController,
        scrollDirection: Axis.horizontal,
        physics: const BouncingScrollPhysics(),
        padding: const EdgeInsets.symmetric(horizontal: 12),
        child: Row(
          children: kCanonicalWizardSteps.map((step) {
            final idx = step.index;
            final isCurrent = widget.currentStep == idx;
            final isDone = widget.isCompleted(idx);
            final isWarn = !isCurrent && !isDone && widget.hasWarning(idx);
            final enabled = idx == 0 || widget.canNavigateAhead || isDone || isCurrent;

            final Color bgColor;
            final Color borderColor;
            final Color badgeBg;
            final Color badgeFg;
            final Color textColor;

            if (isCurrent) {
              bgColor = isDark ? AppColors.gold : AppColors.deepEmerald;
              borderColor = bgColor;
              badgeBg = isDark ? AppColors.darkSurface : Colors.white.withValues(alpha: 0.22);
              badgeFg = isDark ? AppColors.gold : Colors.white;
              textColor = isDark ? AppColors.darkSurface : Colors.white;
            } else if (isDone) {
              bgColor = (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.1);
              borderColor = (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.45);
              badgeBg = isDark ? AppColors.gold : AppColors.deepEmerald;
              badgeFg = isDark ? AppColors.darkSurface : Colors.white;
              textColor = isDark ? AppColors.gold : AppColors.deepEmerald;
            } else if (isWarn) {
              bgColor = const Color(0xFFFEF3C7).withValues(alpha: isDark ? 0.12 : 0.7);
              borderColor = const Color(0xFFD97706).withValues(alpha: 0.55);
              badgeBg = const Color(0xFFD97706);
              badgeFg = Colors.white;
              textColor = isDark ? const Color(0xFFFBBF24) : const Color(0xFFB45309);
            } else {
              bgColor = isDark ? AppColors.darkBackground : const Color(0xFFFAF7F0);
              borderColor = isDark ? AppColors.darkBorder : AppColors.lightBorder;
              badgeBg = isDark ? AppColors.darkSurface : const Color(0xFFEAE3D2);
              badgeFg = isDark ? AppColors.darkTextMuted : AppColors.lightTextSecondary;
              textColor = isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary;
            }

            return Padding(
              padding: const EdgeInsetsDirectional.only(end: 8),
              child: InkWell(
                key: _stepKeys[idx],
                onTap: enabled ? () => widget.onStepTapped(idx) : null,
                borderRadius: BorderRadius.circular(12),
                child: AnimatedContainer(
                  key: Key('wizard_step_tab_$idx'),
                  duration: const Duration(milliseconds: 180),
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                  decoration: BoxDecoration(
                    color: bgColor,
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: borderColor, width: isCurrent ? 1.5 : 1),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Container(
                        width: 22,
                        height: 22,
                        decoration: BoxDecoration(
                          color: badgeBg,
                          shape: BoxShape.circle,
                        ),
                        alignment: Alignment.center,
                        child: isDone && !isCurrent
                            ? Icon(Icons.check_rounded, size: 13, color: badgeFg)
                            : Text(
                                '${idx + 1}',
                                style: TextStyle(
                                  fontFamily: 'Cairo',
                                  fontSize: 11,
                                  fontWeight: FontWeight.w800,
                                  color: badgeFg,
                                ),
                              ),
                      ),
                      const SizedBox(width: 6),
                      Icon(step.icon, size: 14, color: textColor),
                      const SizedBox(width: 4),
                      Text(
                        isRtl ? step.titleAr : step.titleEn,
                        style: TextStyle(
                          fontFamily: 'Cairo',
                          fontSize: 11.5,
                          fontWeight: isCurrent ? FontWeight.w800 : FontWeight.w600,
                          color: textColor,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            );
          }).toList(),
        ),
      ),
    );
  }
}

