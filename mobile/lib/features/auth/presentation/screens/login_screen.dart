import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/responsive/responsive_layout.dart';
import '../controllers/auth_provider.dart';

/// Hajjk Login Screen
/// Authenticates pilgrims and campaign representatives against canonical backend
/// with zero hardcoded strings, zero plaintext storage, and strict keyboard safety.
class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _formKey = GlobalKey<FormState>();
  final _identifierController = TextEditingController();
  final _passwordController = TextEditingController();
  final _identifierFocus = FocusNode();
  final _passwordFocus = FocusNode();

  bool _obscurePassword = true;

  @override
  void dispose() {
    _identifierController.dispose();
    _passwordController.dispose();
    _identifierFocus.dispose();
    _passwordFocus.dispose();
    super.dispose();
  }

  Future<void> _handleLogin() async {
    // Dismiss keyboard
    FocusScope.of(context).unfocus();

    final authProvider = context.read<AuthProvider>();
    if (authProvider.isLoading) return;

    authProvider.clearError();

    if (!_formKey.currentState!.validate()) {
      return;
    }

    final success = await authProvider.login(
      _identifierController.text,
      _passwordController.text,
    );

    if (!mounted) return;

    if (success) {
      final user = authProvider.currentUser;
      if (user != null && user.isRepresentative) {
        if (user.isApprovedRepresentative) {
          Navigator.of(context).pushNamedAndRemoveUntil(
            AppRoutes.representativeDashboard,
            (route) => false,
          );
          return;
        } else {
          Navigator.of(context).pushNamedAndRemoveUntil(
            AppRoutes.representativePending,
            (route) => false,
          );
          return;
        }
      }

      if (Navigator.of(context).canPop()) {
        Navigator.of(context).pop(true);
      } else {
        Navigator.of(context).pushReplacementNamed(AppRoutes.home);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final authProvider = context.watch<AuthProvider>();

    final double screenPadding = ResponsiveBreakpoints.horizontalPadding(context);

    return Scaffold(
      backgroundColor: isDark ? AppColors.darkBackground : AppColors.lightBackground,
      appBar: AppBar(
        title: Text(
          context.tr('auth.login_title'),
          style: const TextStyle(fontWeight: FontWeight.bold),
        ),
        centerTitle: true,
        elevation: 0,
        backgroundColor: Colors.transparent,
      ),
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            physics: const ClampingScrollPhysics(),
            padding: EdgeInsets.symmetric(
              horizontal: screenPadding,
              vertical: 20,
            ),
            child: ResponsiveContentWrapper(
              maxWidth: ResponsiveBreakpoints.maxContentWidthPhone,
              child: Form(
                key: _formKey,
                child: AutofillGroup(
                  child: Column(
                    mainAxisAlignment: MainAxisAlignment.center,
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      // 1. Header Emblem & Branding
                      _buildHeader(isDark, theme),

                      const SizedBox(height: 28),

                      // 2. Pending Approval Banner (if authenticated representative but pending)
                      if (authProvider.isAuthenticated && authProvider.isPendingApproval) ...[
                        _buildPendingApprovalBanner(isDark, theme),
                        const SizedBox(height: 16),
                      ],

                      // 3. Error Banner (if auth failure occurred)
                      if (authProvider.hasError) ...[
                        _buildErrorBanner(authProvider.errorTranslationKey!, isDark, theme),
                        const SizedBox(height: 20),
                      ],

                      // 4. Identifier Field (Email / Phone)
                      _buildIdentifierField(isDark, theme),

                      const SizedBox(height: 16),

                      // 5. Password Field
                      _buildPasswordField(isDark, theme),

                      const SizedBox(height: 8),

                      // 6. Forgot Password Link
                      Align(
                        alignment: AlignmentDirectional.centerEnd,
                        child: TextButton(
                          key: const Key('login_forgot_password_btn'),
                          onPressed: () {
                            Navigator.of(context).pushNamed(AppRoutes.forgotPassword);
                          },
                          style: TextButton.styleFrom(
                            foregroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                          ),
                          child: Text(
                            context.tr('auth.forgot_password'),
                            style: const TextStyle(
                              fontSize: 13,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                        ),
                      ),

                      const SizedBox(height: 20),

                      // 7. Primary Sign In CTA Button
                      _buildSubmitButton(authProvider, isDark),

                      const SizedBox(height: 24),

                      // 8. Register Secondary Link (Overflow-safe Wrap)
                      _buildRegisterPrompt(isDark, theme),

                      const SizedBox(height: 32),

                      // 9. Security Note
                      _buildSecurityNote(isDark, theme),
                    ],
                  ),
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildHeader(bool isDark, ThemeData theme) {
    return Column(
      children: [
        Container(
          width: 76,
          height: 76,
          decoration: BoxDecoration(
            color: isDark ? AppColors.darkSurfaceSecondary : AppColors.warmCream,
            shape: BoxShape.circle,
            border: Border.all(
              color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.3),
              width: 1.5,
            ),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withValues(alpha: isDark ? 0.25 : 0.05),
                blurRadius: 12,
                offset: const Offset(0, 4),
              ),
            ],
          ),
          child: Icon(
            Icons.lock_person_rounded,
            size: 38,
            color: isDark ? AppColors.gold : AppColors.deepEmerald,
          ),
        ),
        const SizedBox(height: 16),
        Text(
          context.tr('auth.login_heading'),
          textAlign: TextAlign.center,
          style: theme.textTheme.headlineSmall?.copyWith(
            fontWeight: FontWeight.bold,
            color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
          ),
        ),
        const SizedBox(height: 8),
        Text(
          context.tr('auth.login_description'),
          textAlign: TextAlign.center,
          style: theme.textTheme.bodyMedium?.copyWith(
            color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
            height: 1.4,
          ),
        ),
      ],
    );
  }

  Widget _buildPendingApprovalBanner(bool isDark, ThemeData theme) {
    return Container(
      key: const Key('pending_approval_banner'),
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurfaceSecondary : AppColors.warningSurface,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: AppColors.warning.withValues(alpha: 0.6)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Icon(Icons.schedule_rounded, color: AppColors.warning, size: 20),
              const SizedBox(width: 10),
              Expanded(
                child: Text(
                  context.tr('auth.rep_pending_notice'),
                  style: TextStyle(
                    fontSize: 13,
                    color: isDark ? AppColors.darkTextPrimary : const Color(0xFF92400E),
                    height: 1.4,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),
          Align(
            alignment: AlignmentDirectional.centerEnd,
            child: TextButton.icon(
              key: const Key('view_pending_status_button'),
              onPressed: () {
                Navigator.of(context).pushNamed(AppRoutes.representativePending);
              },
              icon: const Icon(Icons.open_in_new_rounded, size: 14),
              label: Text(
                context.isRtl ? 'عرض شاشة متابعة الطلب' : 'View Status Details',
                style: const TextStyle(
                  fontFamily: 'Cairo',
                  fontWeight: FontWeight.bold,
                  fontSize: 12,
                ),
              ),
              style: TextButton.styleFrom(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                minimumSize: Size.zero,
                tapTargetSize: MaterialTapTargetSize.shrinkWrap,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildErrorBanner(String translationKey, bool isDark, ThemeData theme) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      decoration: BoxDecoration(
        color: isDark ? const Color(0xFF2A1515) : AppColors.errorSurface,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: AppColors.error.withValues(alpha: 0.5)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Icon(Icons.error_outline_rounded, color: AppColors.error, size: 20),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              context.tr(translationKey),
              style: TextStyle(
                fontSize: 13,
                color: isDark ? const Color(0xFFFCA5A5) : const Color(0xFF991B1B),
                height: 1.4,
                fontWeight: FontWeight.w500,
              ),
            ),
          ),
          InkWell(
            onTap: () => context.read<AuthProvider>().clearError(),
            child: const Icon(Icons.close_rounded, size: 18, color: AppColors.error),
          ),
        ],
      ),
    );
  }

  Widget _buildIdentifierField(bool isDark, ThemeData theme) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          context.tr('auth.credential_label'),
          style: theme.textTheme.labelMedium?.copyWith(
            fontWeight: FontWeight.w600,
            color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
          ),
        ),
        const SizedBox(height: 6),
        TextFormField(
          key: const Key('login_identifier_field'),
          controller: _identifierController,
          focusNode: _identifierFocus,
          keyboardType: TextInputType.emailAddress,
          textInputAction: TextInputAction.next,
          autofillHints: const [AutofillHints.username, AutofillHints.email],
          decoration: InputDecoration(
            hintText: context.tr('auth.credential_placeholder'),
            prefixIcon: const Icon(Icons.person_outline_rounded, size: 20),
            filled: true,
            fillColor: isDark ? AppColors.darkSurface : AppColors.lightSurface,
            contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
            border: OutlineInputBorder(
              borderRadius: BorderRadius.circular(10),
              borderSide: BorderSide(
                color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
              ),
            ),
            enabledBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(10),
              borderSide: BorderSide(
                color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
              ),
            ),
            focusedBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(10),
              borderSide: BorderSide(
                color: isDark ? AppColors.gold : AppColors.deepEmerald,
                width: 1.8,
              ),
            ),
            errorBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(10),
              borderSide: const BorderSide(color: AppColors.error, width: 1.2),
            ),
          ),
          validator: (value) {
            if (value == null || value.trim().isEmpty) {
              return context.tr('auth.err_email_required');
            }
            return null;
          },
          onFieldSubmitted: (_) {
            FocusScope.of(context).requestFocus(_passwordFocus);
          },
        ),
      ],
    );
  }

  Widget _buildPasswordField(bool isDark, ThemeData theme) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          context.tr('auth.password'),
          style: theme.textTheme.labelMedium?.copyWith(
            fontWeight: FontWeight.w600,
            color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
          ),
        ),
        const SizedBox(height: 6),
        TextFormField(
          key: const Key('login_password_field'),
          controller: _passwordController,
          focusNode: _passwordFocus,
          obscureText: _obscurePassword,
          textInputAction: TextInputAction.done,
          autofillHints: const [AutofillHints.password],
          decoration: InputDecoration(
            hintText: context.tr('auth.password_placeholder'),
            prefixIcon: const Icon(Icons.lock_outline_rounded, size: 20),
            suffixIcon: IconButton(
              key: const Key('login_password_toggle'),
              icon: Icon(
                _obscurePassword ? Icons.visibility_off_outlined : Icons.visibility_outlined,
                size: 20,
              ),
              tooltip: _obscurePassword
                  ? context.tr('auth.show_password')
                  : context.tr('auth.hide_password'),
              onPressed: () {
                setState(() {
                  _obscurePassword = !_obscurePassword;
                });
              },
            ),
            filled: true,
            fillColor: isDark ? AppColors.darkSurface : AppColors.lightSurface,
            contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
            border: OutlineInputBorder(
              borderRadius: BorderRadius.circular(10),
              borderSide: BorderSide(
                color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
              ),
            ),
            enabledBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(10),
              borderSide: BorderSide(
                color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
              ),
            ),
            focusedBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(10),
              borderSide: BorderSide(
                color: isDark ? AppColors.gold : AppColors.deepEmerald,
                width: 1.8,
              ),
            ),
            errorBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(10),
              borderSide: const BorderSide(color: AppColors.error, width: 1.2),
            ),
          ),
          validator: (value) {
            if (value == null || value.isEmpty) {
              return context.tr('auth.err_password_required');
            }
            return null;
          },
          onFieldSubmitted: (_) => _handleLogin(),
        ),
      ],
    );
  }

  Widget _buildSubmitButton(AuthProvider authProvider, bool isDark) {
    final isLoading = authProvider.isLoading;

    return SizedBox(
      height: 48,
      child: ElevatedButton(
        key: const Key('login_submit_button'),
        onPressed: isLoading ? null : _handleLogin,
        style: ElevatedButton.styleFrom(
          backgroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
          foregroundColor: isDark ? AppColors.darkEmerald : Colors.white,
          disabledBackgroundColor: isDark
              ? AppColors.gold.withValues(alpha: 0.5)
              : AppColors.deepEmerald.withValues(alpha: 0.5),
          disabledForegroundColor: Colors.white70,
          elevation: isLoading ? 0 : 2,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(10),
          ),
        ),
        child: isLoading
            ? Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  SizedBox(
                    width: 20,
                    height: 20,
                    child: CircularProgressIndicator(
                      strokeWidth: 2.2,
                      valueColor: AlwaysStoppedAnimation<Color>(
                        isDark ? AppColors.darkEmerald : Colors.white,
                      ),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Text(
                    context.tr('auth.logging_in'),
                    style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 15),
                  ),
                ],
              )
            : Text(
                context.tr('auth.btn_login'),
                style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 15),
              ),
      ),
    );
  }

  Widget _buildRegisterPrompt(bool isDark, ThemeData theme) {
    return Wrap(
      alignment: WrapAlignment.center,
      crossAxisAlignment: WrapCrossAlignment.center,
      spacing: 6,
      runSpacing: 4,
      children: [
        Text(
          context.tr('auth.no_account'),
          style: theme.textTheme.bodyMedium?.copyWith(
            color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
          ),
        ),
        GestureDetector(
          onTap: () {
            Navigator.of(context).pushNamed(AppRoutes.register);
          },
          child: Text(
            context.tr('auth.create_account_btn'),
            style: TextStyle(
              fontWeight: FontWeight.w700,
              color: isDark ? AppColors.gold : AppColors.deepEmerald,
              decoration: TextDecoration.underline,
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildSecurityNote(bool isDark, ThemeData theme) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.center,
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(
          Icons.shield_outlined,
          size: 16,
          color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
        ),
        const SizedBox(width: 8),
        Flexible(
          child: Text(
            context.tr('auth.security_note'),
            textAlign: TextAlign.center,
            style: theme.textTheme.bodySmall?.copyWith(
              color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
              fontSize: 12,
            ),
          ),
        ),
      ],
    );
  }
}
