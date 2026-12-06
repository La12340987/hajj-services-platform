import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:provider/provider.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/localization/locale_provider.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../app/theme/theme_provider.dart';
import '../../../../core/constants/app_constants.dart';
import '../../../../core/responsive/responsive_layout.dart';
import '../../../../core/widgets/hajjk_network_image.dart';
import '../../../auth/data/models/user_model.dart';
import '../../../auth/presentation/controllers/auth_provider.dart';
import '../../../settings/presentation/widgets/change_password_sheet.dart';
import '../../data/models/representative_dashboard_model.dart';
import '../controllers/representative_dashboard_provider.dart';
import '../widgets/representative_bottom_nav_bar.dart';
import '../widgets/representative_header.dart';
import '../widgets/representative_profile_edit_sheet.dart';

/// Campaign Representative — Account Screen (الحساب)
/// Canonical business portal account page sharing the exact Hajjk Representative visual identity.
/// STRICT RULES:
/// - NO HERO SECTION
/// - NO Support & Information section (Support/Help/Terms/Privacy/About/Contact excluded)
/// - Reuses canonical RepresentativeHeader and RepresentativeBottomNavBar (index 4 active)
/// - Shares the SAME canonical user profile, avatar storage, and password change API as the website
class RepresentativeAccountScreen extends StatefulWidget {
  final Future<void> Function()? onPickAvatarOverride;

  const RepresentativeAccountScreen({
    super.key,
    this.onPickAvatarOverride,
  });

  @override
  State<RepresentativeAccountScreen> createState() => _RepresentativeAccountScreenState();
}

class _RepresentativeAccountScreenState extends State<RepresentativeAccountScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted) return;
      try {
        final auth = context.read<AuthProvider?>();
        if (auth != null && auth.isAuthenticated) {
          auth.refreshProfile(silent: true);
        }
      } catch (_) {}
    });
  }

  Future<void> _handlePickAvatar() async {
    if (widget.onPickAvatarOverride != null) {
      await widget.onPickAvatarOverride!();
      return;
    }

    final isDark = Theme.of(context).brightness == Brightness.dark;
    final isRtl = context.isRtl;

    final source = await showModalBottomSheet<ImageSource>(
      context: context,
      backgroundColor: isDark ? AppColors.darkSurface : Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (bottomSheetCtx) {
        return SafeArea(
          child: Padding(
            padding: const EdgeInsets.symmetric(vertical: 16, horizontal: 16),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Center(
                  child: Container(
                    width: 40,
                    height: 4,
                    decoration: BoxDecoration(
                      color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                      borderRadius: BorderRadius.circular(2),
                    ),
                  ),
                ),
                const SizedBox(height: 16),
                Text(
                  isRtl ? 'تغيير صورة الملف الشخصي' : 'Change Profile Photo',
                  style: const TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 16,
                    fontWeight: FontWeight.bold,
                  ),
                  textAlign: TextAlign.center,
                ),
                const SizedBox(height: 14),
                ListTile(
                  leading: Container(
                    padding: const EdgeInsets.all(8),
                    decoration: BoxDecoration(
                      color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.1),
                      shape: BoxShape.circle,
                    ),
                    child: Icon(
                      Icons.photo_library_outlined,
                      color: isDark ? AppColors.gold : AppColors.deepEmerald,
                    ),
                  ),
                  title: Text(
                    isRtl ? 'اختيار من المعرض' : 'Choose from Gallery',
                    style: const TextStyle(fontFamily: 'Cairo', fontWeight: FontWeight.w600),
                  ),
                  onTap: () => Navigator.of(bottomSheetCtx).pop(ImageSource.gallery),
                ),
                ListTile(
                  leading: Container(
                    padding: const EdgeInsets.all(8),
                    decoration: BoxDecoration(
                      color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.1),
                      shape: BoxShape.circle,
                    ),
                    child: Icon(
                      Icons.camera_alt_outlined,
                      color: isDark ? AppColors.gold : AppColors.deepEmerald,
                    ),
                  ),
                  title: Text(
                    isRtl ? 'التقاط صورة' : 'Take a Photo',
                    style: const TextStyle(fontFamily: 'Cairo', fontWeight: FontWeight.w600),
                  ),
                  onTap: () => Navigator.of(bottomSheetCtx).pop(ImageSource.camera),
                ),
              ],
            ),
          ),
        );
      },
    );

    if (source == null || !mounted) return;

    final messenger = ScaffoldMessenger.of(context);
    final authProvider = context.read<AuthProvider>();

    try {
      final picker = ImagePicker();
      final pickedFile = await picker.pickImage(
        source: source,
        maxWidth: 1024,
        maxHeight: 1024,
        imageQuality: 85,
      );

      if (pickedFile == null || !mounted) return;

      final bytes = await pickedFile.readAsBytes();
      final filename = pickedFile.name.isNotEmpty ? pickedFile.name : 'avatar.jpg';

      final success = await authProvider.uploadAvatar(
        fileBytes: bytes,
        filename: filename,
      );

      if (!mounted) return;

      if (success) {
        messenger.showSnackBar(
          SnackBar(
            content: Text(
              isRtl ? 'تم تحديث صورة الملف الشخصي بنجاح' : 'Profile photo updated successfully',
              style: const TextStyle(fontFamily: 'Cairo'),
            ),
            backgroundColor: AppColors.statusVerified,
            duration: const Duration(seconds: 3),
          ),
        );
      } else {
        final err = authProvider.errorTranslationKey != null
            ? context.tr(authProvider.errorTranslationKey!)
            : (isRtl ? 'فشل في تحديث صورة الملف الشخصي' : 'Failed to update profile photo');
        messenger.showSnackBar(
          SnackBar(
            content: Text(err, style: const TextStyle(fontFamily: 'Cairo')),
            backgroundColor: AppColors.statusRejected,
          ),
        );
      }
    } catch (_) {
      if (mounted) {
        messenger.showSnackBar(
          SnackBar(
            content: Text(
              isRtl ? 'تعذر اختيار الصورة' : 'Unable to select image',
              style: const TextStyle(fontFamily: 'Cairo'),
            ),
            backgroundColor: AppColors.statusRejected,
          ),
        );
      }
    }
  }

  void _showLanguageSheet(BuildContext context, LocaleProvider? localeProvider, bool isDark, bool isRtl) {
    final currentCode = localeProvider?.languageCode ?? (isRtl ? AppConstants.localeArabic : AppConstants.localeEnglish);
    showModalBottomSheet(
      context: context,
      backgroundColor: isDark ? AppColors.darkSurface : Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 18),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Center(
                child: Container(
                  width: 40,
                  height: 4,
                  decoration: BoxDecoration(
                    color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ),
              const SizedBox(height: 14),
              Text(
                isRtl ? 'لغة التطبيق' : 'App Language',
                textAlign: TextAlign.center,
                style: const TextStyle(fontFamily: 'Cairo', fontSize: 16, fontWeight: FontWeight.bold),
              ),
              const SizedBox(height: 14),
              _buildPickerOption(
                key: const Key('rep_account_lang_ar'),
                title: 'العربية',
                isSelected: currentCode == AppConstants.localeArabic,
                isDark: isDark,
                onTap: () async {
                  Navigator.of(ctx).pop();
                  await localeProvider?.setLocale(const Locale(AppConstants.localeArabic));
                },
              ),
              const SizedBox(height: 8),
              _buildPickerOption(
                key: const Key('rep_account_lang_en'),
                title: 'English',
                isSelected: currentCode == AppConstants.localeEnglish,
                isDark: isDark,
                onTap: () async {
                  Navigator.of(ctx).pop();
                  await localeProvider?.setLocale(const Locale(AppConstants.localeEnglish));
                },
              ),
            ],
          ),
        ),
      ),
    );
  }

  void _showAppearanceSheet(BuildContext context, ThemeProvider? themeProvider, bool isDark, bool isRtl) {
    final currentMode = themeProvider?.themeMode ?? ThemeMode.system;
    showModalBottomSheet(
      context: context,
      backgroundColor: isDark ? AppColors.darkSurface : Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 18),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Center(
                child: Container(
                  width: 40,
                  height: 4,
                  decoration: BoxDecoration(
                    color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ),
              const SizedBox(height: 14),
              Text(
                isRtl ? 'المظهر' : 'Appearance',
                textAlign: TextAlign.center,
                style: const TextStyle(fontFamily: 'Cairo', fontSize: 16, fontWeight: FontWeight.bold),
              ),
              const SizedBox(height: 14),
              _buildPickerOption(
                key: const Key('rep_account_theme_system'),
                title: isRtl ? 'تلقائي (حسب النظام)' : 'System Default',
                icon: Icons.brightness_auto_outlined,
                isSelected: currentMode == ThemeMode.system,
                isDark: isDark,
                onTap: () async {
                  Navigator.of(ctx).pop();
                  await themeProvider?.setThemeMode(ThemeMode.system);
                },
              ),
              const SizedBox(height: 8),
              _buildPickerOption(
                key: const Key('rep_account_theme_light'),
                title: isRtl ? 'الوضع الفاتح' : 'Light Mode',
                icon: Icons.light_mode_outlined,
                isSelected: currentMode == ThemeMode.light,
                isDark: isDark,
                onTap: () async {
                  Navigator.of(ctx).pop();
                  await themeProvider?.setThemeMode(ThemeMode.light);
                },
              ),
              const SizedBox(height: 8),
              _buildPickerOption(
                key: const Key('rep_account_theme_dark'),
                title: isRtl ? 'الوضع الداكن' : 'Dark Mode',
                icon: Icons.dark_mode_outlined,
                isSelected: currentMode == ThemeMode.dark,
                isDark: isDark,
                onTap: () async {
                  Navigator.of(ctx).pop();
                  await themeProvider?.setThemeMode(ThemeMode.dark);
                },
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildPickerOption({
    required Key key,
    required String title,
    IconData? icon,
    required bool isSelected,
    required bool isDark,
    required VoidCallback onTap,
  }) {
    final accent = isDark ? AppColors.gold : AppColors.deepEmerald;
    return InkWell(
      key: key,
      onTap: onTap,
      borderRadius: BorderRadius.circular(12),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
        decoration: BoxDecoration(
          color: isSelected ? accent.withValues(alpha: 0.08) : Colors.transparent,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(
            color: isSelected ? accent : (isDark ? AppColors.darkBorder : AppColors.lightBorder),
            width: isSelected ? 1.5 : 1,
          ),
        ),
        child: Row(
          children: [
            if (icon != null) ...[
              Icon(icon, size: 18, color: isSelected ? accent : null),
              const SizedBox(width: 10),
            ],
            Expanded(
              child: Text(
                title,
                style: TextStyle(
                  fontFamily: 'Cairo',
                  fontSize: 14,
                  fontWeight: isSelected ? FontWeight.bold : FontWeight.w600,
                  color: isSelected
                      ? accent
                      : (isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary),
                ),
              ),
            ),
            if (isSelected) Icon(Icons.check_circle_rounded, size: 18, color: accent),
          ],
        ),
      ),
    );
  }

  void _confirmLogout(BuildContext context, AuthProvider authProvider, bool isDark, bool isRtl) {
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        backgroundColor: isDark ? AppColors.darkSurface : Colors.white,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        title: Text(
          isRtl ? 'تسجيل الخروج' : 'Log Out',
          style: const TextStyle(fontFamily: 'Cairo', fontWeight: FontWeight.bold),
        ),
        content: Text(
          isRtl
              ? 'هل أنت متأكد من رغبتك في تسجيل الخروج من حساب ممثل الحملة؟'
              : 'Are you sure you want to log out of your representative account?',
          style: const TextStyle(fontFamily: 'Cairo', fontSize: 13),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(),
            child: Text(
              isRtl ? 'إلغاء' : 'Cancel',
              style: TextStyle(
                fontFamily: 'Cairo',
                color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
              ),
            ),
          ),
          ElevatedButton(
            key: const Key('rep_logout_confirm_button'),
            onPressed: () async {
              Navigator.of(ctx).pop();
              await authProvider.logout();
              if (context.mounted) {
                Navigator.of(context).pushNamedAndRemoveUntil(
                  AppRoutes.login,
                  (route) => false,
                );
              }
            },
            style: ElevatedButton.styleFrom(
              backgroundColor: Colors.redAccent,
              foregroundColor: Colors.white,
              minimumSize: Size.zero,
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
            ),
            child: Text(
              isRtl ? 'تأكيد الخروج' : 'Confirm',
              style: const TextStyle(fontFamily: 'Cairo', fontWeight: FontWeight.bold),
            ),
          ),
        ],
      ),
    );
  }

  String? _formatJoinDate(String? rawDate) {
    if (rawDate == null || rawDate.trim().isEmpty) return null;
    final trimmed = rawDate.trim();
    if (trimmed.length >= 10) {
      return trimmed.substring(0, 10);
    }
    return trimmed;
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final isRtl = context.isRtl;
    final langCode = Localizations.localeOf(context).languageCode;

    final authProvider = context.watch<AuthProvider>();
    final user = authProvider.currentUser;

    // Role Guard: Only authenticated approved representatives permitted
    if (authProvider.isLoading) {
      return const Scaffold(body: Center(child: CircularProgressIndicator()));
    }

    if (user == null) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (!mounted) return;
        Navigator.of(context).pushReplacementNamed(AppRoutes.login);
      });
      return const Scaffold(body: Center(child: CircularProgressIndicator()));
    }

    if (!user.isRepresentative) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (!mounted) return;
        Navigator.of(context).pushReplacementNamed(AppRoutes.home);
      });
      return const Scaffold(body: Center(child: CircularProgressIndicator()));
    }

    if (!user.isApprovedRepresentative) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (!mounted) return;
        Navigator.of(context).pushReplacementNamed(AppRoutes.representativePending);
      });
      return const Scaffold(body: Center(child: CircularProgressIndicator()));
    }

    final repDashProvider = Provider.of<RepresentativeDashboardProvider?>(context, listen: true);
    final localeProvider = Provider.of<LocaleProvider?>(context, listen: true);
    final themeProvider = Provider.of<ThemeProvider?>(context, listen: true);

    final kpis = repDashProvider?.kpis ?? RepresentativeKpiModel.empty();
    final company = repDashProvider?.company;
    final alertCount = repDashProvider?.alertCount ?? 0;

    final double screenPadding = ResponsiveBreakpoints.horizontalPadding(context);
    final currentLangCode = localeProvider?.languageCode ?? langCode;
    final currentThemeMode = themeProvider?.themeMode ?? ThemeMode.system;

    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, _) {
        if (didPop) return;
        Navigator.of(context).pushReplacementNamed(AppRoutes.representativeDashboard);
      },
      child: Scaffold(
      backgroundColor: isDark ? AppColors.darkBackground : AppColors.lightBackground,
      body: SafeArea(
        child: Column(
          children: [
            // 1. Reused Representative Global Header
            RepresentativeHeader(
              authProvider: authProvider,
              alertCount: alertCount,
            ),

            // 2. Scrollable Account Body
            Expanded(
              child: RefreshIndicator(
                onRefresh: () async {
                  await authProvider.refreshProfile();
                  await repDashProvider?.refresh();
                },
                color: isDark ? AppColors.gold : AppColors.deepEmerald,
                child: SingleChildScrollView(
                  physics: const AlwaysScrollableScrollPhysics(),
                  padding: EdgeInsets.symmetric(horizontal: screenPadding, vertical: 14),
                  child: ResponsiveContentWrapper(
                    maxWidth: 800,
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        // 2a. Compact Page Intro (Typography only - NO HERO)
                        Text(
                          isRtl ? 'حسابي' : 'My Account',
                          style: TextStyle(
                            fontFamily: 'Cairo',
                            fontSize: 20,
                            fontWeight: FontWeight.w800,
                            letterSpacing: -0.3,
                            color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          isRtl
                              ? 'إدارة بيانات حسابك وإعدادات التطبيق.'
                              : 'Manage your account details and app settings.',
                          style: TextStyle(
                            fontFamily: 'Cairo',
                            fontSize: 12,
                            color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                          ),
                        ),
                        const SizedBox(height: 16),

                        // 2b. Representative Profile Summary Card
                        _buildProfileSummaryCard(
                          context: context,
                          user: user,
                          companyName: isRtl ? company?.nameAr : (company?.nameEn ?? company?.nameAr),
                          isDark: isDark,
                          isRtl: isRtl,
                        ),
                        const SizedBox(height: 14),

                        // 2c. Representative Summary Metrics (Max 3 cards, real data only)
                        _buildSummaryMetrics(
                          kpis: kpis,
                          joinDate: _formatJoinDate(user.createdAt),
                          isDark: isDark,
                          isRtl: isRtl,
                        ),
                        const SizedBox(height: 16),

                        // 2d. Data & Identity Section
                        _buildDataAndIdentityCard(
                          context: context,
                          user: user,
                          isDark: isDark,
                          isRtl: isRtl,
                        ),
                        const SizedBox(height: 14),

                        // 2e. App Settings Section
                        _buildAppSettingsCard(
                          context: context,
                          localeProvider: localeProvider,
                          themeProvider: themeProvider,
                          currentLangCode: currentLangCode,
                          currentThemeMode: currentThemeMode,
                          isDark: isDark,
                          isRtl: isRtl,
                        ),
                        const SizedBox(height: 18),

                        // 2f. Compact Destructive Logout Button
                        SizedBox(
                          height: 46,
                          child: OutlinedButton.icon(
                            key: const Key('rep_account_logout_btn'),
                            onPressed: () => _confirmLogout(context, authProvider, isDark, isRtl),
                            icon: const Icon(Icons.logout_rounded, size: 18, color: Colors.redAccent),
                            label: Text(
                              isRtl ? 'تسجيل الخروج' : 'Log Out',
                              style: const TextStyle(
                                fontFamily: 'Cairo',
                                fontWeight: FontWeight.w700,
                                fontSize: 14,
                                color: Colors.redAccent,
                              ),
                            ),
                            style: OutlinedButton.styleFrom(
                              side: BorderSide(color: Colors.redAccent.withValues(alpha: 0.7), width: 1.2),
                              backgroundColor: Colors.redAccent.withValues(alpha: isDark ? 0.08 : 0.03),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                            ),
                          ),
                        ),
                        const SizedBox(height: 20),
                      ],
                    ),
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
      // 3. Representative Bottom Navigation (Index 4: الحساب active)
      bottomNavigationBar: const RepresentativeBottomNavBar(currentIndex: 4),
    ),
  );
  }

  Widget _buildProfileSummaryCard({
    required BuildContext context,
    required UserModel user,
    required String? companyName,
    required bool isDark,
    required bool isRtl,
  }) {
    final accent = isDark ? AppColors.gold : AppColors.deepEmerald;
    final avatarUrl = user.resolvedAvatarUrl;
    final initial = user.fullName.isNotEmpty ? user.fullName.substring(0, 1).toUpperCase() : 'م';

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: isDark ? AppColors.darkBorder : AppColors.lightBorder),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.22 : 0.04),
            blurRadius: 10,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          // Circular Avatar + Camera Edit Control
          Stack(
            clipBehavior: Clip.none,
            children: [
              Container(
                width: 68,
                height: 68,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  border: Border.all(color: accent, width: 2),
                  color: isDark ? AppColors.darkSurfaceSecondary : AppColors.lightSurfaceSecondary,
                ),
                clipBehavior: Clip.antiAlias,
                child: HajjkNetworkImage(
                  imageUrl: avatarUrl,
                  width: 68,
                  height: 68,
                  fit: BoxFit.cover,
                  isCircle: true,
                  fallbackWidget: Center(
                    child: Text(
                      initial,
                      style: TextStyle(
                        fontFamily: 'Cairo',
                        fontSize: 24,
                        fontWeight: FontWeight.bold,
                        color: accent,
                      ),
                    ),
                  ),
                ),
              ),
              PositionedDirectional(
                bottom: -2,
                end: -2,
                child: Material(
                  color: accent,
                  shape: const CircleBorder(),
                  elevation: 2,
                  child: InkWell(
                    key: const Key('rep_account_avatar_edit_btn'),
                    onTap: _handlePickAvatar,
                    customBorder: const CircleBorder(),
                    child: Padding(
                      padding: const EdgeInsets.all(5.5),
                      child: Icon(
                        Icons.camera_alt_rounded,
                        size: 13.5,
                        color: isDark ? AppColors.darkSurface : Colors.white,
                      ),
                    ),
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(width: 14),

          // Representative Identity + Company Context + Edit Profile CTA
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  user.fullName,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 15.5,
                    fontWeight: FontWeight.bold,
                    color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                  ),
                ),
                if (companyName != null && companyName.isNotEmpty) ...[
                  const SizedBox(height: 1),
                  Text(
                    companyName,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      fontFamily: 'Cairo',
                      fontSize: 11.5,
                      fontWeight: FontWeight.w600,
                      color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                    ),
                  ),
                ],
                const SizedBox(height: 5),
                Wrap(
                  spacing: 6,
                  runSpacing: 4,
                  crossAxisAlignment: WrapCrossAlignment.center,
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                      decoration: BoxDecoration(
                        color: accent.withValues(alpha: 0.1),
                        borderRadius: BorderRadius.circular(6),
                      ),
                      child: Text(
                        isRtl ? 'ممثل حملة' : 'Campaign Representative',
                        style: TextStyle(
                          fontFamily: 'Cairo',
                          fontSize: 10.5,
                          fontWeight: FontWeight.w700,
                          color: accent,
                        ),
                      ),
                    ),
                    if (user.id > 0)
                      Text(
                        '#${user.id}',
                        style: TextStyle(
                          fontFamily: 'Cairo',
                          fontSize: 10.5,
                          fontWeight: FontWeight.w600,
                          color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                        ),
                      ),
                  ],
                ),
                const SizedBox(height: 10),
                SizedBox(
                  height: 32,
                  child: ElevatedButton.icon(
                    key: const Key('rep_account_edit_profile_btn'),
                    onPressed: () => RepresentativeProfileEditSheet.show(context, user),
                    icon: const Icon(Icons.edit_outlined, size: 14),
                    label: Text(
                      isRtl ? 'تعديل الملف' : 'Edit Profile',
                      style: const TextStyle(
                        fontFamily: 'Cairo',
                        fontSize: 11.5,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: accent,
                      foregroundColor: isDark ? AppColors.darkSurface : Colors.white,
                      minimumSize: Size.zero,
                      tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                      elevation: 0,
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(9)),
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildSummaryMetrics({
    required RepresentativeKpiModel kpis,
    required String? joinDate,
    required bool isDark,
    required bool isRtl,
  }) {
    final List<Widget> metricCards = [
      Expanded(
        child: _buildMetricBox(
          key: const Key('rep_account_metric_total_campaigns'),
          label: isRtl ? 'إجمالي الحملات' : 'Total Campaigns',
          value: '${kpis.total}',
          icon: Icons.campaign_outlined,
          isDark: isDark,
        ),
      ),
    ];

    if (joinDate != null && joinDate.isNotEmpty) {
      metricCards.add(const SizedBox(width: 8));
      metricCards.add(
        Expanded(
          child: _buildMetricBox(
            key: const Key('rep_account_metric_join_date'),
            label: isRtl ? 'تاريخ الانضمام' : 'Joined',
            value: joinDate,
            icon: Icons.calendar_today_outlined,
            isDark: isDark,
          ),
        ),
      );
    }

    if (kpis.total > 0) {
      final ratePercent = ((kpis.approved / kpis.total) * 100).round();
      metricCards.add(const SizedBox(width: 8));
      metricCards.add(
        Expanded(
          child: _buildMetricBox(
            key: const Key('rep_account_metric_approval_rate'),
            label: isRtl ? 'معدل اعتماد الحملات' : 'Approval Rate',
            value: '$ratePercent%',
            icon: Icons.verified_outlined,
            isDark: isDark,
          ),
        ),
      );
    }

    return Row(children: metricCards);
  }

  Widget _buildMetricBox({
    required Key key,
    required String label,
    required String value,
    required IconData icon,
    required bool isDark,
  }) {
    final accent = isDark ? AppColors.gold : AppColors.deepEmerald;

    return Container(
      key: key,
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 10),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: isDark ? AppColors.darkBorder : AppColors.lightBorder),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.18 : 0.03),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, size: 15, color: accent),
          const SizedBox(height: 5),
          FittedBox(
            fit: BoxFit.scaleDown,
            alignment: AlignmentDirectional.centerStart,
            child: Text(
              value,
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 13.5,
                fontWeight: FontWeight.w800,
                color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
              ),
            ),
          ),
          Text(
            label,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: TextStyle(
              fontFamily: 'Cairo',
              fontSize: 10,
              fontWeight: FontWeight.w600,
              color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildDataAndIdentityCard({
    required BuildContext context,
    required UserModel user,
    required bool isDark,
    required bool isRtl,
  }) {
    final contactSummary = (user.phone != null && user.phone!.trim().isNotEmpty)
        ? '${user.phone!.trim()} · ${user.email}'
        : user.email;

    return _buildSectionCard(
      title: isRtl ? 'البيانات والهوية' : 'Data & Identity',
      icon: Icons.badge_outlined,
      isDark: isDark,
      children: [
        _buildActionRow(
          key: const Key('rep_account_my_profile_row'),
          icon: Icons.person_outline_rounded,
          title: isRtl ? 'الملف الشخصي' : 'My Profile',
          subtitle: isRtl ? 'عرض وتحديث بيانات الحساب' : 'View and update account details',
          isDark: isDark,
          isRtl: isRtl,
          onTap: () => RepresentativeProfileEditSheet.show(context, user),
        ),
        _buildDivider(isDark),
        _buildActionRow(
          key: const Key('rep_account_contact_info_row'),
          icon: Icons.contact_mail_outlined,
          title: isRtl ? 'بيانات الاتصال' : 'Contact Information',
          subtitle: contactSummary,
          isDark: isDark,
          isRtl: isRtl,
          onTap: () => RepresentativeProfileEditSheet.show(context, user),
        ),
        _buildDivider(isDark),
        _buildActionRow(
          key: const Key('rep_account_change_password_row'),
          icon: Icons.lock_outline_rounded,
          title: isRtl ? 'تغيير كلمة المرور' : 'Change Password',
          subtitle: isRtl ? 'تحديث كلمة المرور لحسابك' : 'Update your account password',
          isDark: isDark,
          isRtl: isRtl,
          onTap: () => ChangePasswordSheet.show(context),
        ),
      ],
    );
  }

  Widget _buildAppSettingsCard({
    required BuildContext context,
    required LocaleProvider? localeProvider,
    required ThemeProvider? themeProvider,
    required String currentLangCode,
    required ThemeMode currentThemeMode,
    required bool isDark,
    required bool isRtl,
  }) {
    final langValue = currentLangCode == AppConstants.localeArabic ? 'العربية' : 'English';
    final themeValue = switch (currentThemeMode) {
      ThemeMode.light => isRtl ? 'الوضع الفاتح' : 'Light',
      ThemeMode.dark => isRtl ? 'الوضع الداكن' : 'Dark',
      ThemeMode.system => isRtl ? 'تلقائي (حسب النظام)' : 'System',
    };

    return _buildSectionCard(
      title: isRtl ? 'إعدادات التطبيق' : 'App Settings',
      icon: Icons.tune_rounded,
      isDark: isDark,
      children: [
        _buildActionRow(
          key: const Key('rep_account_language_tile'),
          icon: Icons.language_rounded,
          title: isRtl ? 'اللغة' : 'Language',
          subtitle: langValue,
          isDark: isDark,
          isRtl: isRtl,
          onTap: () => _showLanguageSheet(context, localeProvider, isDark, isRtl),
        ),
        _buildDivider(isDark),
        _buildActionRow(
          key: const Key('rep_account_appearance_tile'),
          icon: Icons.palette_outlined,
          title: isRtl ? 'المظهر' : 'Appearance',
          subtitle: themeValue,
          isDark: isDark,
          isRtl: isRtl,
          onTap: () => _showAppearanceSheet(context, themeProvider, isDark, isRtl),
        ),
        _buildDivider(isDark),
        _buildActionRow(
          key: const Key('rep_account_notifications_tile'),
          icon: Icons.notifications_none_rounded,
          title: isRtl ? 'الإشعارات' : 'Notifications',
          subtitle: isRtl ? 'إشعارات المراجعة وحالة الطلبات' : 'Review alerts and status notifications',
          isDark: isDark,
          isRtl: isRtl,
          onTap: () => Navigator.of(context).pushNamed(AppRoutes.notifications),
        ),
      ],
    );
  }

  Widget _buildSectionCard({
    required String title,
    required IconData icon,
    required bool isDark,
    required List<Widget> children,
  }) {
    final accent = isDark ? AppColors.gold : AppColors.deepEmerald;

    return Container(
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: isDark ? AppColors.darkBorder : AppColors.lightBorder),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.2 : 0.04),
            blurRadius: 10,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 14, 16, 8),
            child: Row(
              children: [
                Icon(icon, size: 19, color: accent),
                const SizedBox(width: 8),
                Text(
                  title,
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 14.5,
                    fontWeight: FontWeight.bold,
                    color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                  ),
                ),
              ],
            ),
          ),
          ...children,
          const SizedBox(height: 4),
        ],
      ),
    );
  }

  Widget _buildActionRow({
    required Key key,
    required IconData icon,
    required String title,
    required String subtitle,
    required bool isDark,
    required bool isRtl,
    required VoidCallback onTap,
  }) {
    final accent = isDark ? AppColors.gold : AppColors.deepEmerald;

    return InkWell(
      key: key,
      onTap: onTap,
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 11),
        child: Row(
          children: [
            Container(
              padding: const EdgeInsets.all(7),
              decoration: BoxDecoration(
                color: accent.withValues(alpha: 0.08),
                borderRadius: BorderRadius.circular(9),
              ),
              child: Icon(icon, size: 18, color: accent),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    title,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      fontFamily: 'Cairo',
                      fontSize: 13.5,
                      fontWeight: FontWeight.w700,
                      color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                    ),
                  ),
                  Text(
                    subtitle,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      fontFamily: 'Cairo',
                      fontSize: 11.5,
                      color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(width: 6),
            Icon(
              isRtl ? Icons.chevron_left_rounded : Icons.chevron_right_rounded,
              size: 20,
              color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildDivider(bool isDark) {
    return Divider(
      height: 1,
      indent: 56,
      endIndent: 16,
      color: isDark ? AppColors.darkBorderSubtle : AppColors.lightBorderSubtle,
    );
  }
}

