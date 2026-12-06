import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/errors/app_exception.dart';
import '../../../../core/responsive/responsive_layout.dart';
import '../../data/auth_repository.dart';

/// Hajjk Flutter — Functional Password Recovery Screen
///
/// Connects to canonical REST API endpoints:
/// - POST /api/v1/auth/forgot-password (rate-limited, non-enumerating confirmation)
/// - POST /api/v1/auth/reset-password (single-use token completion)
/// Also provides a direct link to the canonical secure web reset page.
class ForgotPasswordScreen extends StatefulWidget {
  final AuthRepository? repository;

  const ForgotPasswordScreen({super.key, this.repository});

  @override
  State<ForgotPasswordScreen> createState() => _ForgotPasswordScreenState();
}

class _ForgotPasswordScreenState extends State<ForgotPasswordScreen> {
  final GlobalKey<FormState> _formKey = GlobalKey<FormState>();
  final GlobalKey<FormState> _resetFormKey = GlobalKey<FormState>();
  final TextEditingController _emailController = TextEditingController();
  final TextEditingController _tokenController = TextEditingController();
  final TextEditingController _newPasswordController = TextEditingController();
  final TextEditingController _confirmPasswordController = TextEditingController();
  final FocusNode _emailFocusNode = FocusNode();

  late final AuthRepository _authRepo;
  bool _isSubmitting = false;
  bool _isResetting = false;
  bool _hasSubmitted = false;
  bool _showTokenResetForm = false;
  bool _resetCompleted = false;
  String? _statusMessage;
  String? _errorMessage;
  String? _webResetUrl;

  static final RegExp _emailRegExp = RegExp(
    r'^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$',
  );

  @override
  void initState() {
    super.initState();
    _authRepo = widget.repository ?? AuthRepository();
  }

  @override
  void dispose() {
    _emailController.dispose();
    _tokenController.dispose();
    _newPasswordController.dispose();
    _confirmPasswordController.dispose();
    _emailFocusNode.dispose();
    super.dispose();
  }

  Future<void> _handleSubmit() async {
    _emailFocusNode.unfocus();
    if (!(_formKey.currentState?.validate() ?? false)) return;

    setState(() {
      _isSubmitting = true;
      _errorMessage = null;
    });

    try {
      final res = await _authRepo.requestPasswordReset(
        email: _emailController.text.trim(),
      );
      if (!mounted) return;
      final msg = (res['message'] ?? '').toString().trim();
      setState(() {
        _isSubmitting = false;
        _hasSubmitted = true;
        _statusMessage = msg.isNotEmpty
            ? msg
            : context.tr('password_recovery.request_sent');
        _webResetUrl = res['web_reset_url']?.toString();
      });
    } on AppException catch (e) {
      if (!mounted) return;
      setState(() {
        _isSubmitting = false;
        _errorMessage = e.technicalMessage?.isNotEmpty == true
            ? e.technicalMessage!
            : context.tr(e.translationKey);
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _isSubmitting = false;
        _errorMessage = context.tr('errors.unknown');
      });
    }
  }

  Future<void> _handleCompleteReset() async {
    if (!(_resetFormKey.currentState?.validate() ?? false)) return;

    setState(() {
      _isResetting = true;
      _errorMessage = null;
    });

    try {
      final msg = await _authRepo.resetPassword(
        email: _emailController.text.trim(),
        token: _tokenController.text.trim(),
        password: _newPasswordController.text,
        passwordConfirmation: _confirmPasswordController.text,
      );
      if (!mounted) return;
      setState(() {
        _isResetting = false;
        _resetCompleted = true;
        _showTokenResetForm = false;
        _statusMessage = msg.isNotEmpty
            ? msg
            : context.tr('password_recovery.reset_success');
      });
    } on AppException catch (e) {
      if (!mounted) return;
      setState(() {
        _isResetting = false;
        _errorMessage = e.technicalMessage?.isNotEmpty == true
            ? e.technicalMessage!
            : context.tr(e.translationKey);
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _isResetting = false;
        _errorMessage = context.tr('errors.unknown');
      });
    }
  }

  Future<void> _openWebResetPage() async {
    final raw = _webResetUrl;
    if (raw == null || raw.isEmpty) return;
    final uri = Uri.tryParse(raw);
    if (uri != null && await canLaunchUrl(uri)) {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    }
  }

  void _handleBackToLogin() {
    if (Navigator.of(context).canPop()) {
      Navigator.of(context).pop();
    } else {
      Navigator.of(context).pushReplacementNamed(AppRoutes.login);
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final double screenPadding = ResponsiveBreakpoints.horizontalPadding(context);

    return Scaffold(
      backgroundColor: isDark ? AppColors.darkBackground : AppColors.lightBackground,
      appBar: AppBar(
        title: Text(
          context.tr('auth.forgot_password_title'),
          style: const TextStyle(fontWeight: FontWeight.bold),
        ),
        centerTitle: true,
        elevation: 0,
        backgroundColor: Colors.transparent,
        leading: BackButton(
          onPressed: _handleBackToLogin,
        ),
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

                      // 2. Status / Error Notices
                      if (_errorMessage != null) ...[
                        Container(
                          key: const Key('forgot_password_error_banner'),
                          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                          decoration: BoxDecoration(
                            color: Colors.red.withValues(alpha: 0.08),
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(color: Colors.red.withValues(alpha: 0.35)),
                          ),
                          child: Row(
                            children: [
                              const Icon(Icons.error_outline_rounded, color: Colors.red, size: 20),
                              const SizedBox(width: 10),
                              Expanded(
                                child: Text(
                                  _errorMessage!,
                                  style: const TextStyle(fontSize: 13, color: Colors.red, fontWeight: FontWeight.w600),
                                ),
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(height: 18),
                      ],
                      if (_hasSubmitted || _resetCompleted) ...[
                        _buildNeutralNotice(isDark, theme),
                        const SizedBox(height: 20),
                      ],

                      // 3. Email Input Field
                      _buildEmailField(isDark, theme),

                      const SizedBox(height: 20),

                      // 4. Primary Submit CTA Button
                      _buildSubmitButton(isDark),

                      if (_hasSubmitted && !_resetCompleted) ...[
                        const SizedBox(height: 14),
                        if (_webResetUrl != null && _webResetUrl!.isNotEmpty)
                          OutlinedButton.icon(
                            key: const Key('open_web_reset_btn'),
                            onPressed: _openWebResetPage,
                            icon: const Icon(Icons.open_in_new_rounded, size: 17),
                            label: Text(context.tr('password_recovery.open_web_reset')),
                          ),
                        const SizedBox(height: 8),
                        TextButton(
                          key: const Key('toggle_token_reset_btn'),
                          onPressed: () => setState(() => _showTokenResetForm = !_showTokenResetForm),
                          child: Text(context.tr('password_recovery.have_token_btn')),
                        ),
                      ],

                      if (_showTokenResetForm && !_resetCompleted) ...[
                        const SizedBox(height: 12),
                        _buildTokenResetCard(isDark),
                      ],

                      const SizedBox(height: 20),

                      // 5. Back to Sign In Secondary Action
                      _buildBackToLoginPrompt(isDark, theme),

                      const SizedBox(height: 24),

                      // 6. Platform Context & Security Footer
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

  // ===========================================================================
  // 1. HEADER EMBLEM & BRANDING
  // ===========================================================================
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
            Icons.lock_reset_rounded,
            size: 38,
            color: isDark ? AppColors.gold : AppColors.deepEmerald,
          ),
        ),
        const SizedBox(height: 18),
        Text(
          context.tr('auth.forgot_password_title'),
          textAlign: TextAlign.center,
          style: theme.textTheme.headlineSmall?.copyWith(
            fontWeight: FontWeight.bold,
            color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
          ),
        ),
        const SizedBox(height: 8),
        Text(
          context.tr('auth.forgot_password_subtitle'),
          textAlign: TextAlign.center,
          style: theme.textTheme.bodyMedium?.copyWith(
            color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
            height: 1.45,
          ),
        ),
      ],
    );
  }

  // ===========================================================================
  // 2. NEUTRAL RECOVERY NOTICE
  // ===========================================================================
  Widget _buildNeutralNotice(bool isDark, ThemeData theme) {
    final borderColor = (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.5);
    final bgColor = isDark
        ? AppColors.gold.withValues(alpha: 0.1)
        : AppColors.deepEmerald.withValues(alpha: 0.06);

    return Container(
      key: const Key('recovery_unavailable_notice'),
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      decoration: BoxDecoration(
        color: bgColor,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: borderColor, width: 1.2),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(
            Icons.info_outline_rounded,
            color: isDark ? AppColors.gold : AppColors.deepEmerald,
            size: 22,
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  _statusMessage ?? context.tr('password_recovery.request_sent'),
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w600,
                    color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                    height: 1.45,
                  ),
                ),
                if (!_resetCompleted) ...[
                  const SizedBox(height: 4),
                  Text(
                    context.tr('password_recovery.email_delivery_notice'),
                    style: TextStyle(
                      fontSize: 11.5,
                      color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                    ),
                  ),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }

  // ===========================================================================
  // 3. EMAIL INPUT FIELD
  // ===========================================================================
  Widget _buildEmailField(bool isDark, ThemeData theme) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          context.tr('auth.email'),
          style: theme.textTheme.bodyMedium?.copyWith(
            fontWeight: FontWeight.w600,
            color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
          ),
        ),
        const SizedBox(height: 8),
        TextFormField(
          key: const Key('forgot_password_email_field'),
          controller: _emailController,
          focusNode: _emailFocusNode,
          keyboardType: TextInputType.emailAddress,
          textInputAction: TextInputAction.done,
          autofillHints: const [AutofillHints.email],
          onFieldSubmitted: (_) => _handleSubmit(),
          decoration: InputDecoration(
            hintText: context.tr('auth.email_hint'),
            prefixIcon: const Icon(Icons.email_outlined, size: 20),
            filled: true,
            fillColor: isDark ? AppColors.darkSurfaceSecondary : AppColors.lightSurfaceSecondary,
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
                width: 1.5,
              ),
            ),
            errorBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(12),
              borderSide: const BorderSide(color: AppColors.error),
            ),
            focusedErrorBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(12),
              borderSide: const BorderSide(color: AppColors.error, width: 1.5),
            ),
          ),
          validator: (value) {
            final trimmed = value?.trim() ?? '';
            if (trimmed.isEmpty) {
              return context.tr('auth.err_email_required');
            }
            if (!_emailRegExp.hasMatch(trimmed)) {
              return context.tr('auth.err_email_invalid');
            }
            return null;
          },
        ),
      ],
    );
  }

  // ===========================================================================
  // 4. PRIMARY SUBMIT CTA BUTTON
  // ===========================================================================
  Widget _buildSubmitButton(bool isDark) {
    return SizedBox(
      height: 52,
      child: ElevatedButton(
        key: const Key('forgot_password_submit_btn'),
        onPressed: _isSubmitting ? null : _handleSubmit,
        style: ElevatedButton.styleFrom(
          backgroundColor: AppColors.deepEmerald,
          foregroundColor: Colors.white,
          elevation: 2,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(14),
            side: isDark
                ? BorderSide(color: AppColors.gold.withValues(alpha: 0.5), width: 1)
                : BorderSide.none,
          ),
        ),
        child: _isSubmitting
            ? const SizedBox(
                width: 22,
                height: 22,
                child: CircularProgressIndicator(strokeWidth: 2.2, color: Colors.white),
              )
            : Text(
                context.tr('auth.recovery_continue'),
                style: const TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.bold,
                  letterSpacing: 0.3,
                ),
              ),
      ),
    );
  }

  Widget _buildTokenResetCard(bool isDark) {
    return Container(
      key: const Key('token_reset_form_card'),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurfaceSecondary : AppColors.lightSurfaceSecondary,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: isDark ? AppColors.darkBorder : AppColors.lightBorder),
      ),
      child: Form(
        key: _resetFormKey,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            TextFormField(
              key: const Key('reset_token_field'),
              controller: _tokenController,
              decoration: InputDecoration(
                labelText: context.tr('password_recovery.token_label'),
                border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
              ),
              validator: (v) => (v ?? '').trim().isEmpty
                  ? context.tr('auth.err_token_invalid_or_expired')
                  : null,
            ),
            const SizedBox(height: 10),
            TextFormField(
              key: const Key('reset_new_password_field'),
              controller: _newPasswordController,
              obscureText: true,
              decoration: InputDecoration(
                labelText: context.tr('password_recovery.new_password_label'),
                border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
              ),
              validator: (v) {
                final val = v ?? '';
                if (val.length < 8) return context.tr('auth.err_password_min');
                if (!RegExp(r'[A-Za-z]').hasMatch(val) || !RegExp(r'[0-9]').hasMatch(val)) {
                  return context.tr('auth.err_password_complexity');
                }
                return null;
              },
            ),
            const SizedBox(height: 10),
            TextFormField(
              key: const Key('reset_confirm_password_field'),
              controller: _confirmPasswordController,
              obscureText: true,
              decoration: InputDecoration(
                labelText: context.tr('password_recovery.confirm_password_label'),
                border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
              ),
              validator: (v) => v != _newPasswordController.text
                  ? context.tr('auth.err_password_mismatch')
                  : null,
            ),
            const SizedBox(height: 14),
            ElevatedButton(
              key: const Key('complete_password_reset_btn'),
              onPressed: _isResetting ? null : _handleCompleteReset,
              style: ElevatedButton.styleFrom(
                backgroundColor: AppColors.deepEmerald,
                foregroundColor: Colors.white,
                padding: const EdgeInsets.symmetric(vertical: 12),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
              ),
              child: _isResetting
                  ? const SizedBox(
                      width: 18,
                      height: 18,
                      child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                    )
                  : Text(context.tr('password_recovery.submit_reset_btn')),
            ),
          ],
        ),
      ),
    );
  }

  // ===========================================================================
  // 5. BACK TO SIGN IN PROMPT
  // ===========================================================================
  Widget _buildBackToLoginPrompt(bool isDark, ThemeData theme) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.center,
      children: [
        TextButton.icon(
          key: const Key('forgot_password_back_to_login_btn'),
          onPressed: _handleBackToLogin,
          icon: Icon(
            Icons.arrow_back_rounded,
            size: 18,
            color: isDark ? AppColors.gold : AppColors.deepEmerald,
          ),
          label: Text(
            context.tr('auth.back_to_login'),
            style: TextStyle(
              fontSize: 14,
              fontWeight: FontWeight.bold,
              color: isDark ? AppColors.gold : AppColors.deepEmerald,
            ),
          ),
          style: TextButton.styleFrom(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
          ),
        ),
      ],
    );
  }

  // ===========================================================================
  // 6. SECURITY / PLATFORM CONTEXT
  // ===========================================================================
  Widget _buildSecurityNote(bool isDark, ThemeData theme) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      decoration: BoxDecoration(
        color: isDark
            ? AppColors.darkSurfaceSecondary.withValues(alpha: 0.4)
            : AppColors.lightSurfaceSecondary.withValues(alpha: 0.5),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: isDark ? AppColors.darkBorderSubtle : AppColors.lightBorderSubtle,
        ),
      ),
      child: Row(
        children: [
          Icon(
            Icons.verified_user_outlined,
            size: 18,
            color: isDark ? AppColors.gold : AppColors.deepEmerald,
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              context.tr('auth.login_secure_note'),
              style: theme.textTheme.bodySmall?.copyWith(
                fontSize: 11,
                color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

