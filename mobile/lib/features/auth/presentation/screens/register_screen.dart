import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/responsive/responsive_layout.dart';
import '../controllers/auth_provider.dart';

/// Hajjk Register Screen
/// Allows new pilgrims and campaign representatives to create an account
/// strictly authenticated against the canonical PHP backend and MariaDB.
class RegisterScreen extends StatefulWidget {
  const RegisterScreen({super.key});

  @override
  State<RegisterScreen> createState() => _RegisterScreenState();
}

class _RegisterScreenState extends State<RegisterScreen> {
  final _formKey = GlobalKey<FormState>();
  final _fullNameController = TextEditingController();
  final _emailController = TextEditingController();
  final _phoneController = TextEditingController();
  final _passwordController = TextEditingController();
  final _confirmPasswordController = TextEditingController();

  final _fullNameFocus = FocusNode();
  final _emailFocus = FocusNode();
  final _phoneFocus = FocusNode();
  final _passwordFocus = FocusNode();
  final _confirmPasswordFocus = FocusNode();

  String _accountType = 'pilgrim'; // 'pilgrim' or 'campaign_representative'
  bool _obscurePassword = true;
  bool _obscureConfirmPassword = true;
  bool _registrationCompleted = false;

  @override
  void dispose() {
    _fullNameController.dispose();
    _emailController.dispose();
    _phoneController.dispose();
    _passwordController.dispose();
    _confirmPasswordController.dispose();

    _fullNameFocus.dispose();
    _emailFocus.dispose();
    _phoneFocus.dispose();
    _passwordFocus.dispose();
    _confirmPasswordFocus.dispose();
    super.dispose();
  }

  Future<void> _handleRegister() async {
    FocusScope.of(context).unfocus();

    final authProvider = context.read<AuthProvider>();
    if (authProvider.isLoading) return;

    authProvider.clearError();

    if (!_formKey.currentState!.validate()) {
      return;
    }

    final success = await authProvider.register(
      fullName: _fullNameController.text,
      email: _emailController.text,
      phone: _phoneController.text,
      password: _passwordController.text,
      passwordConfirmation: _confirmPasswordController.text,
      accountType: _accountType,
    );

    if (!mounted) return;

    if (success) {
      final user = authProvider.currentUser;
      if (user != null && user.isPendingApproval) {
        // Representative pending administrator approval:
        // Do not navigate into unauthorized management dashboard;
        // switch to authoritative pending success state.
        setState(() {
          _registrationCompleted = true;
        });
        return;
      }

      // Immediately authenticated pilgrim:
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(context.tr('auth.registered_success')),
          backgroundColor: AppColors.statusVerified,
          duration: const Duration(seconds: 3),
        ),
      );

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
          context.tr('auth.register_title'),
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
              child: _registrationCompleted && authProvider.isPendingApproval
                  ? _buildPendingSuccessView(isDark, theme)
                  : _buildRegisterForm(authProvider, isDark, theme),
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildRegisterForm(AuthProvider authProvider, bool isDark, ThemeData theme) {
    return Form(
      key: _formKey,
      child: AutofillGroup(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // 1. Header Emblem & Branding
            _buildHeader(isDark, theme),

            const SizedBox(height: 24),

            // 2. Error Banner (if general error occurred)
            if (authProvider.hasError && authProvider.errorTranslationKey != null) ...[
              _buildErrorBanner(authProvider.errorTranslationKey!, isDark, theme),
              const SizedBox(height: 18),
            ],

            // 3. Account Type Selector
            _buildAccountTypeSelector(isDark, theme),

            const SizedBox(height: 20),

            // 4. Full Name Field
            _buildFullNameField(authProvider, isDark, theme),

            const SizedBox(height: 16),

            // 5. Email Field
            _buildEmailField(authProvider, isDark, theme),

            const SizedBox(height: 16),

            // 6. Phone Field
            _buildPhoneField(authProvider, isDark, theme),

            const SizedBox(height: 16),

            // 7. Password Field
            _buildPasswordField(authProvider, isDark, theme),

            const SizedBox(height: 16),

            // 8. Confirm Password Field
            _buildConfirmPasswordField(authProvider, isDark, theme),

            const SizedBox(height: 24),

            // 9. Submit Button
            _buildSubmitButton(authProvider, isDark),

            const SizedBox(height: 24),

            // 11. Sign In Secondary Link
            _buildSignInPrompt(isDark, theme),

            const SizedBox(height: 24),

            // 12. Security Note
            _buildSecurityNote(isDark, theme),
          ],
        ),
      ),
    );
  }

  Widget _buildHeader(bool isDark, ThemeData theme) {
    return Column(
      children: [
        Container(
          width: 72,
          height: 72,
          decoration: BoxDecoration(
            color: isDark ? AppColors.darkSurfaceSecondary : AppColors.warmCream,
            shape: BoxShape.circle,
            border: Border.all(
              color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.3),
              width: 1.5,
            ),
          ),
          child: Center(
            child: Icon(
              Icons.person_add_outlined,
              size: 34,
              color: isDark ? AppColors.gold : AppColors.deepEmerald,
            ),
          ),
        ),
        const SizedBox(height: 14),
        Text(
          context.tr('auth.register_title'),
          textAlign: TextAlign.center,
          style: theme.textTheme.headlineSmall?.copyWith(
            fontWeight: FontWeight.w800,
            color: isDark ? AppColors.darkTextPrimary : AppColors.deepEmerald,
            letterSpacing: -0.3,
          ),
        ),
        const SizedBox(height: 6),
        Text(
          context.tr('auth.register_subtitle'),
          textAlign: TextAlign.center,
          style: theme.textTheme.bodyMedium?.copyWith(
            color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
            height: 1.4,
          ),
        ),
      ],
    );
  }

  Widget _buildAccountTypeSelector(bool isDark, ThemeData theme) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          context.tr('auth.account_type'),
          style: theme.textTheme.bodyMedium?.copyWith(
            fontWeight: FontWeight.w700,
            color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
          ),
        ),
        const SizedBox(height: 10),
        Row(
          children: [
            Expanded(
              child: _buildAccountTypeCard(
                key: const Key('register_type_pilgrim'),
                type: 'pilgrim',
                icon: Icons.person_outline,
                title: context.tr('auth.type_pilgrim'),
                subtitle: context.tr('auth.type_pilgrim_desc'),
                isDark: isDark,
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: _buildAccountTypeCard(
                key: const Key('register_type_representative'),
                type: 'campaign_representative',
                icon: Icons.business_outlined,
                title: context.tr('auth.type_representative'),
                subtitle: context.tr('auth.type_representative_desc'),
                isDark: isDark,
              ),
            ),
          ],
        ),
      ],
    );
  }

  Widget _buildAccountTypeCard({
    Key? key,
    required String type,
    required IconData icon,
    required String title,
    required String subtitle,
    required bool isDark,
  }) {
    final isSelected = _accountType == type;
    final primaryColor = isDark ? AppColors.gold : AppColors.deepEmerald;

    return Semantics(
      button: true,
      selected: isSelected,
      label: title,
      child: InkWell(
        key: key,
        onTap: () {
          setState(() {
            _accountType = type;
          });
        },
        borderRadius: BorderRadius.circular(12),
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 200),
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
          decoration: BoxDecoration(
            color: isSelected
                ? (isDark ? AppColors.darkSurfaceSecondary : AppColors.warmCream)
                : (isDark ? AppColors.darkSurface : AppColors.lightSurface),
            borderRadius: BorderRadius.circular(12),
            border: Border.all(
              color: isSelected ? primaryColor : (isDark ? AppColors.darkBorder : AppColors.lightBorder),
              width: isSelected ? 2 : 1,
            ),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Icon(
                    icon,
                    size: 20,
                    color: isSelected ? primaryColor : (isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary),
                  ),
                  const Spacer(),
                  if (isSelected)
                    Icon(
                      Icons.check_circle,
                      size: 18,
                      color: primaryColor,
                    ),
                ],
              ),
              const SizedBox(height: 8),
              Text(
                title,
                style: TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w700,
                  color: isSelected ? primaryColor : (isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary),
                ),
              ),
              const SizedBox(height: 4),
              Text(
                subtitle,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: TextStyle(
                  fontSize: 11,
                  height: 1.3,
                  color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildFullNameField(AuthProvider authProvider, bool isDark, ThemeData theme) {
    final serverError = authProvider.fieldErrors['full_name'];

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        TextFormField(
          key: const Key('register_full_name_field'),
          controller: _fullNameController,
          focusNode: _fullNameFocus,
          keyboardType: TextInputType.name,
          textInputAction: TextInputAction.next,
          textCapitalization: TextCapitalization.words,
          autofillHints: const [AutofillHints.name],
          onChanged: (_) => authProvider.clearFieldError('full_name'),
          onFieldSubmitted: (_) {
            FocusScope.of(context).requestFocus(_emailFocus);
          },
          decoration: _inputDecoration(
            labelKey: 'auth.full_name',
            prefixIcon: Icons.badge_outlined,
            isDark: isDark,
            serverError: serverError != null ? context.tr(serverError) : null,
          ),
          validator: (value) {
            final v = value?.trim() ?? '';
            if (v.isEmpty) {
              return context.tr('auth.err_name_required');
            }
            if (v.length < 3 || v.length > 100) {
              return context.tr('auth.err_name_length');
            }
            return null;
          },
        ),
      ],
    );
  }

  Widget _buildEmailField(AuthProvider authProvider, bool isDark, ThemeData theme) {
    final serverError = authProvider.fieldErrors['email'];

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        TextFormField(
          key: const Key('register_email_field'),
          controller: _emailController,
          focusNode: _emailFocus,
          keyboardType: TextInputType.emailAddress,
          textInputAction: TextInputAction.next,
          autofillHints: const [AutofillHints.email],
          onChanged: (_) => authProvider.clearFieldError('email'),
          onFieldSubmitted: (_) {
            FocusScope.of(context).requestFocus(_phoneFocus);
          },
          decoration: _inputDecoration(
            labelKey: 'auth.email',
            prefixIcon: Icons.email_outlined,
            isDark: isDark,
            serverError: serverError != null ? context.tr(serverError) : null,
          ),
          validator: (value) {
            final v = value?.trim() ?? '';
            if (v.isEmpty) {
              return context.tr('auth.err_email_required');
            }
            if (!v.contains('@') || !v.contains('.')) {
              return context.tr('auth.err_email_invalid');
            }
            return null;
          },
        ),
      ],
    );
  }

  Widget _buildPhoneField(AuthProvider authProvider, bool isDark, ThemeData theme) {
    final serverError = authProvider.fieldErrors['phone'];

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        TextFormField(
          key: const Key('register_phone_field'),
          controller: _phoneController,
          focusNode: _phoneFocus,
          keyboardType: TextInputType.phone,
          textInputAction: TextInputAction.next,
          autofillHints: const [AutofillHints.telephoneNumber],
          onChanged: (_) => authProvider.clearFieldError('phone'),
          onFieldSubmitted: (_) {
            FocusScope.of(context).requestFocus(_passwordFocus);
          },
          decoration: _inputDecoration(
            labelKey: 'auth.phone',
            prefixIcon: Icons.phone_outlined,
            isDark: isDark,
            serverError: serverError != null ? context.tr(serverError) : null,
          ),
          validator: (value) {
            final v = value?.trim() ?? '';
            if (v.isEmpty) {
              return context.tr('auth.err_phone_required');
            }
            final sanitized = v.replaceAll(RegExp(r'[\s\-()]'), '');
            final validPattern = RegExp(r'^(\+?[0-9]{9,15}|05[0-9]{8})$');
            if (!validPattern.hasMatch(sanitized)) {
              return context.tr('auth.err_phone_invalid');
            }
            return null;
          },
        ),
      ],
    );
  }

  Widget _buildPasswordField(AuthProvider authProvider, bool isDark, ThemeData theme) {
    final serverError = authProvider.fieldErrors['password'];

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        TextFormField(
          key: const Key('register_password_field'),
          controller: _passwordController,
          focusNode: _passwordFocus,
          obscureText: _obscurePassword,
          textInputAction: TextInputAction.next,
          autofillHints: const [AutofillHints.newPassword],
          onChanged: (_) => authProvider.clearFieldError('password'),
          onFieldSubmitted: (_) {
            FocusScope.of(context).requestFocus(_confirmPasswordFocus);
          },
          decoration: _inputDecoration(
            labelKey: 'auth.password',
            prefixIcon: Icons.lock_outline,
            isDark: isDark,
            serverError: serverError != null ? context.tr(serverError) : null,
            suffixIcon: IconButton(
              icon: Icon(
                _obscurePassword ? Icons.visibility_outlined : Icons.visibility_off_outlined,
                color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                size: 20,
              ),
              tooltip: context.tr(
                _obscurePassword ? 'auth.show_password' : 'auth.hide_password',
              ),
              onPressed: () {
                setState(() {
                  _obscurePassword = !_obscurePassword;
                });
              },
            ),
          ),
          validator: (value) {
            final v = value ?? '';
            if (v.isEmpty) {
              return context.tr('auth.err_password_required');
            }
            if (v.length < 8) {
              return context.tr('auth.err_password_min');
            }
            if (!RegExp(r'[A-Za-z]').hasMatch(v) || !RegExp(r'[0-9]').hasMatch(v)) {
              return context.tr('auth.err_password_complexity');
            }
            return null;
          },
        ),
      ],
    );
  }

  Widget _buildConfirmPasswordField(AuthProvider authProvider, bool isDark, ThemeData theme) {
    final serverError = authProvider.fieldErrors['password_confirmation'];

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        TextFormField(
          key: const Key('register_confirm_password_field'),
          controller: _confirmPasswordController,
          focusNode: _confirmPasswordFocus,
          obscureText: _obscureConfirmPassword,
          textInputAction: TextInputAction.done,
          autofillHints: const [AutofillHints.newPassword],
          onChanged: (_) => authProvider.clearFieldError('password_confirmation'),
          onFieldSubmitted: (_) => _handleRegister(),
          decoration: _inputDecoration(
            labelKey: 'auth.password_confirm',
            prefixIcon: Icons.lock_reset_outlined,
            isDark: isDark,
            serverError: serverError != null ? context.tr(serverError) : null,
            suffixIcon: IconButton(
              icon: Icon(
                _obscureConfirmPassword ? Icons.visibility_outlined : Icons.visibility_off_outlined,
                color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                size: 20,
              ),
              tooltip: context.tr(
                _obscureConfirmPassword ? 'auth.show_password' : 'auth.hide_password',
              ),
              onPressed: () {
                setState(() {
                  _obscureConfirmPassword = !_obscureConfirmPassword;
                });
              },
            ),
          ),
          validator: (value) {
            final v = value ?? '';
            if (v.isEmpty) {
              return context.tr('auth.err_password_required');
            }
            if (v != _passwordController.text) {
              return context.tr('auth.err_password_mismatch');
            }
            return null;
          },
        ),
      ],
    );
  }

  InputDecoration _inputDecoration({
    required String labelKey,
    required IconData prefixIcon,
    required bool isDark,
    Widget? suffixIcon,
    String? serverError,
  }) {
    return InputDecoration(
      labelText: context.tr(labelKey),
      errorText: serverError,
      prefixIcon: Icon(
        prefixIcon,
        color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
        size: 20,
      ),
      suffixIcon: suffixIcon,
      border: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: BorderSide(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
        ),
      ),
      enabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: BorderSide(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
        ),
      ),
      focusedBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: BorderSide(
          color: isDark ? AppColors.gold : AppColors.deepEmerald,
          width: 2,
        ),
      ),
      errorBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(
          color: AppColors.statusRejected,
          width: 1.5,
        ),
      ),
      focusedErrorBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(
          color: AppColors.statusRejected,
          width: 2,
        ),
      ),
      filled: true,
      fillColor: isDark ? AppColors.darkSurface : AppColors.lightSurface,
      contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
    );
  }

  Widget _buildSubmitButton(AuthProvider authProvider, bool isDark) {
    final isLoading = authProvider.isLoading;

    return SizedBox(
      height: 50,
      child: ElevatedButton(
        key: const Key('register_submit_button'),
        onPressed: isLoading ? null : _handleRegister,
        style: ElevatedButton.styleFrom(
          backgroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
          foregroundColor: isDark ? AppColors.darkBackground : Colors.white,
          disabledBackgroundColor: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.5),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(12),
          ),
          elevation: 0,
        ),
        child: isLoading
            ? Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  SizedBox(
                    width: 20,
                    height: 20,
                    child: CircularProgressIndicator(
                      strokeWidth: 2,
                      valueColor: AlwaysStoppedAnimation<Color>(
                        isDark ? AppColors.darkBackground : Colors.white,
                      ),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Text(
                    context.tr('auth.registering'),
                    style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 15),
                  ),
                ],
              )
            : Text(
                context.tr('auth.btn_register'),
                style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 15),
              ),
      ),
    );
  }

  Widget _buildSignInPrompt(bool isDark, ThemeData theme) {
    return Wrap(
      alignment: WrapAlignment.center,
      crossAxisAlignment: WrapCrossAlignment.center,
      spacing: 6,
      runSpacing: 4,
      children: [
        Text(
          context.tr('auth.have_account'),
          style: theme.textTheme.bodyMedium?.copyWith(
            color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
          ),
        ),
        GestureDetector(
          key: const Key('register_sign_in_link'),
          onTap: () {
            if (Navigator.of(context).canPop()) {
              Navigator.of(context).pop();
            } else {
              Navigator.of(context).pushReplacementNamed(AppRoutes.login);
            }
          },
          child: Text(
            context.tr('auth.btn_login'),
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

  Widget _buildErrorBanner(String errorKeyOrText, bool isDark, ThemeData theme) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      decoration: BoxDecoration(
        color: AppColors.statusRejected.withValues(alpha: isDark ? 0.2 : 0.1),
        borderRadius: BorderRadius.circular(10),
        border: Border.all(
          color: AppColors.statusRejected.withValues(alpha: 0.4),
          width: 1,
        ),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Icon(
            Icons.error_outline,
            size: 20,
            color: AppColors.statusRejected,
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              context.tr(errorKeyOrText),
              style: const TextStyle(
                color: AppColors.statusRejected,
                fontSize: 13,
                height: 1.4,
                fontWeight: FontWeight.w500,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildPendingSuccessView(bool isDark, ThemeData theme) {
    final primaryColor = isDark ? AppColors.gold : AppColors.deepEmerald;

    return Column(
      mainAxisAlignment: MainAxisAlignment.center,
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Container(
          width: 80,
          height: 80,
          decoration: BoxDecoration(
            color: AppColors.statusSubmitted.withValues(alpha: isDark ? 0.25 : 0.15),
            shape: BoxShape.circle,
            border: Border.all(
              color: AppColors.statusSubmitted.withValues(alpha: 0.5),
              width: 2,
            ),
          ),
          child: const Center(
            child: Icon(
              Icons.pending_actions_outlined,
              size: 40,
              color: AppColors.statusSubmitted,
            ),
          ),
        ),
        const SizedBox(height: 20),
        Text(
          context.tr('auth.register_title'),
          textAlign: TextAlign.center,
          style: theme.textTheme.headlineSmall?.copyWith(
            fontWeight: FontWeight.w800,
            color: isDark ? AppColors.darkTextPrimary : AppColors.deepEmerald,
          ),
        ),
        const SizedBox(height: 12),
        Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
            borderRadius: BorderRadius.circular(12),
            border: Border.all(
              color: AppColors.statusSubmitted.withValues(alpha: 0.4),
              width: 1.5,
            ),
          ),
          child: Column(
            children: [
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Icon(
                    Icons.access_time_rounded,
                    size: 20,
                    color: AppColors.statusSubmitted,
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Text(
                      context.tr('auth.rep_registered_pending'),
                      style: TextStyle(
                        fontSize: 13.5,
                        height: 1.5,
                        color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
        const SizedBox(height: 24),
        SizedBox(
          height: 48,
          child: ElevatedButton.icon(
            key: const Key('register_view_pending_status_btn'),
            onPressed: () {
              Navigator.of(context).pushNamedAndRemoveUntil(
                AppRoutes.representativePending,
                (route) => false,
              );
            },
            icon: const Icon(Icons.hourglass_top_rounded, size: 18),
            label: Text(
              context.isRtl ? 'متابعة حالة الطلب' : 'Track Request Status',
              style: const TextStyle(
                fontFamily: 'Cairo',
                fontWeight: FontWeight.w700,
                fontSize: 14.5,
              ),
            ),
            style: ElevatedButton.styleFrom(
              backgroundColor: primaryColor,
              foregroundColor: isDark ? AppColors.darkBackground : Colors.white,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(12),
              ),
              elevation: 0,
            ),
          ),
        ),
        const SizedBox(height: 12),
        SizedBox(
          height: 48,
          child: OutlinedButton(
            onPressed: () {
              Navigator.of(context).pushNamedAndRemoveUntil(AppRoutes.home, (route) => false);
            },
            style: OutlinedButton.styleFrom(
              foregroundColor: primaryColor,
              side: BorderSide(color: primaryColor, width: 1.5),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(12),
              ),
            ),
            child: Text(
              context.tr('home.explore_campaigns'),
              style: const TextStyle(
                fontFamily: 'Cairo',
                fontWeight: FontWeight.w700,
                fontSize: 14.5,
              ),
            ),
          ),
        ),
      ],
    );
  }
}
