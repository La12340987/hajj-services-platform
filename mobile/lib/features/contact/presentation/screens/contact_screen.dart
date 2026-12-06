import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/responsive/responsive_layout.dart';
import '../../../auth/presentation/controllers/auth_provider.dart';
import '../controllers/contact_provider.dart';

/// Professional Contact Us Screen for Hajjk Pilgrim Mobile Experience
class ContactScreen extends StatefulWidget {
  const ContactScreen({super.key});

  @override
  State<ContactScreen> createState() => _ContactScreenState();
}

class _ContactScreenState extends State<ContactScreen> {
  final _formKey = GlobalKey<FormState>();

  final _nameController = TextEditingController();
  final _emailController = TextEditingController();
  final _phoneController = TextEditingController();
  final _subjectController = TextEditingController();
  final _messageController = TextEditingController();

  String? _selectedMessageType;
  bool _privacyConsent = false;
  bool _hasAttemptedSubmit = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final authProvider = context.read<AuthProvider>();
      if (authProvider.isAuthenticated && authProvider.currentUser != null) {
        final user = authProvider.currentUser!;
        if (_nameController.text.isEmpty) {
          _nameController.text = user.fullName;
        }
        if (_emailController.text.isEmpty) {
          _emailController.text = user.email;
        }
        if (_phoneController.text.isEmpty && user.phone != null) {
          _phoneController.text = user.phone!;
        }
      }
    });

    _messageController.addListener(() {
      setState(() {});
    });
  }

  @override
  void dispose() {
    _nameController.dispose();
    _emailController.dispose();
    _phoneController.dispose();
    _subjectController.dispose();
    _messageController.dispose();
    super.dispose();
  }

  void _resetForm() {
    context.read<ContactProvider>().reset();
    _subjectController.clear();
    _messageController.clear();
    setState(() {
      _privacyConsent = false;
      _hasAttemptedSubmit = false;
      _selectedMessageType = null;
    });
  }

  Future<void> _submit() async {
    setState(() {
      _hasAttemptedSubmit = true;
    });

    if (!_formKey.currentState!.validate()) {
      return;
    }

    if (!_privacyConsent) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            context.tr('contact.err_privacy_required'),
            style: const TextStyle(fontFamily: 'Cairo', fontSize: 13),
          ),
          backgroundColor: Colors.redAccent,
          behavior: SnackBarBehavior.floating,
        ),
      );
      return;
    }

    final provider = context.read<ContactProvider>();
    final typeLabel = _resolveMessageTypeLabel(context, _selectedMessageType);

    await provider.submitMessage(
      name: _nameController.text,
      email: _emailController.text,
      subject: _subjectController.text,
      message: _messageController.text,
      phone: _phoneController.text.isNotEmpty ? _phoneController.text : null,
      messageType: typeLabel,
    );
  }

  String _resolveMessageTypeLabel(BuildContext context, String? code) {
    switch (code) {
      case 'campaign_info':
      case 'campaign':
        return context.isRtl ? 'استفسار عن حملة' : 'Campaign Inquiry';
      case 'tech_issue':
      case 'technical':
        return context.isRtl ? 'مشكلة تقنية' : 'Technical Issue';
      case 'suggestion':
        return context.isRtl ? 'اقتراح' : 'Suggestion';
      case 'complaint':
        return context.isRtl ? 'شكوى' : 'Complaint';
      case 'other':
        return context.isRtl ? 'أخرى' : 'Other';
      case 'general':
      default:
        return context.isRtl ? 'عام' : 'General';
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final horizontalPad = ResponsiveBreakpoints.horizontalPadding(context);
    final provider = context.watch<ContactProvider>();

    return Scaffold(
      backgroundColor: isDark ? AppColors.darkBackground : AppColors.lightBackground,
      appBar: AppBar(
        title: Text(
          context.tr('contact.title'),
          style: const TextStyle(
            fontFamily: 'Cairo',
            fontWeight: FontWeight.w800,
            fontSize: 18,
          ),
        ),
        centerTitle: true,
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: EdgeInsets.symmetric(horizontal: horizontalPad, vertical: 16),
          child: ResponsiveContentWrapper(
            maxWidth: 720,
            child: provider.isSuccess
                ? _buildSuccessCard(context, isDark)
                : _buildFormCard(context, provider, isDark),
          ),
        ),
      ),
    );
  }

  Widget _buildSuccessCard(BuildContext context, bool isDark) {
    return Container(
      padding: const EdgeInsets.all(28),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.25 : 0.05),
            blurRadius: 12,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(
            width: 72,
            height: 72,
            decoration: BoxDecoration(
              color: isDark
                  ? AppColors.gold.withValues(alpha: 0.15)
                  : AppColors.deepEmerald.withValues(alpha: 0.12),
              shape: BoxShape.circle,
            ),
            child: Icon(
              Icons.check_circle_rounded,
              size: 44,
              color: isDark ? AppColors.gold : AppColors.deepEmerald,
            ),
          ),
          const SizedBox(height: 20),
          Text(
            context.tr('contact.success_title'),
            style: TextStyle(
              fontFamily: 'Cairo',
              fontSize: 18,
              fontWeight: FontWeight.w800,
              color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
            ),
            textAlign: TextAlign.center,
          ),
          const SizedBox(height: 10),
          Text(
            context.tr('contact.success_desc'),
            style: TextStyle(
              fontFamily: 'Cairo',
              fontSize: 13,
              height: 1.5,
              color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
            ),
            textAlign: TextAlign.center,
          ),
          const SizedBox(height: 28),
          SizedBox(
            width: double.infinity,
            child: ElevatedButton.icon(
              onPressed: _resetForm,
              icon: const Icon(Icons.refresh_rounded, size: 18),
              label: Text(
                context.tr('contact.send_another'),
                style: const TextStyle(
                  fontFamily: 'Cairo',
                  fontWeight: FontWeight.w700,
                  fontSize: 14,
                ),
              ),
              style: ElevatedButton.styleFrom(
                backgroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                foregroundColor: Colors.white,
                padding: const EdgeInsets.symmetric(vertical: 14),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildFormCard(BuildContext context, ContactProvider provider, bool isDark) {
    final messageLength = _messageController.text.length;

    return Container(
      padding: const EdgeInsets.all(22),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.25 : 0.05),
            blurRadius: 12,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Form(
        key: _formKey,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // Heading & Subtitle
            Text(
              context.tr('contact.form_heading'),
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 16,
                fontWeight: FontWeight.w800,
                color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
              ),
            ),
            const SizedBox(height: 4),
            Text(
              context.tr('contact.subtitle'),
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 12,
                color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
              ),
            ),
            const SizedBox(height: 20),

            // Error banner if any
            if (provider.errorTranslationKey != null) ...[
              Container(
                padding: const EdgeInsets.all(12),
                margin: const EdgeInsets.only(bottom: 16),
                decoration: BoxDecoration(
                  color: Colors.redAccent.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(color: Colors.redAccent.withValues(alpha: 0.35)),
                ),
                child: Row(
                  children: [
                    const Icon(Icons.error_outline_rounded, color: Colors.redAccent, size: 20),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        context.tr(provider.errorTranslationKey!),
                        style: const TextStyle(
                          fontFamily: 'Cairo',
                          fontSize: 12.5,
                          color: Colors.redAccent,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ],

            // 1. Full Name
            _buildFieldLabel(context.tr('contact.name_label'), isDark, required: true),
            const SizedBox(height: 6),
            TextFormField(
              controller: _nameController,
              decoration: _buildInputDecoration(
                hint: context.tr('contact.name_placeholder'),
                prefixIcon: Icons.person_outline_rounded,
                isDark: isDark,
              ),
              validator: (val) {
                if (val == null || val.trim().isEmpty) {
                  return context.tr('contact.err_name_required');
                }
                if (val.trim().length < 2 || val.trim().length > 100) {
                  return context.tr('contact.err_name_length');
                }
                return null;
              },
            ),
            const SizedBox(height: 16),

            // 2. Email
            _buildFieldLabel(context.tr('contact.email_label'), isDark, required: true),
            const SizedBox(height: 6),
            TextFormField(
              controller: _emailController,
              keyboardType: TextInputType.emailAddress,
              decoration: _buildInputDecoration(
                hint: context.tr('contact.email_placeholder'),
                prefixIcon: Icons.email_outlined,
                isDark: isDark,
              ),
              validator: (val) {
                if (val == null || val.trim().isEmpty) {
                  return context.tr('contact.err_email_required');
                }
                if (!RegExp(r'^[\w\.-]+@[\w\.-]+\.\w+$').hasMatch(val.trim())) {
                  return context.tr('contact.err_email_invalid');
                }
                return null;
              },
            ),
            const SizedBox(height: 16),

            // 3. Phone (Optional)
            _buildFieldLabel(context.tr('contact.phone_label'), isDark, required: false),
            const SizedBox(height: 6),
            TextFormField(
              controller: _phoneController,
              keyboardType: TextInputType.phone,
              decoration: _buildInputDecoration(
                hint: context.tr('contact.phone_placeholder'),
                prefixIcon: Icons.phone_outlined,
                isDark: isDark,
              ),
            ),
            const SizedBox(height: 16),

            // 4. Message Type Selector (Dropdown)
            _buildFieldLabel(context.isRtl ? 'نوع الرسالة' : 'Message Type', isDark, required: true),
            const SizedBox(height: 6),
            DropdownButtonFormField<String>(
              key: const Key('contact_message_type_dropdown'),
              initialValue: _selectedMessageType,
              isExpanded: true,
              icon: Icon(
                Icons.keyboard_arrow_down_rounded,
                color: isDark ? AppColors.gold : AppColors.deepEmerald,
              ),
              dropdownColor: isDark ? AppColors.darkSurface : AppColors.lightSurface,
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 13,
                color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
              ),
              hint: Text(
                context.isRtl ? 'اختر نوع الرسالة...' : 'Select message type...',
                style: TextStyle(
                  fontFamily: 'Cairo',
                  fontSize: 13,
                  color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                ),
              ),
              decoration: _buildInputDecoration(
                hint: context.isRtl ? 'اختر نوع الرسالة...' : 'Select message type...',
                prefixIcon: Icons.category_outlined,
                isDark: isDark,
              ),
              items: [
                DropdownMenuItem(
                  value: 'general',
                  child: Text(context.isRtl ? 'عام' : 'General'),
                ),
                DropdownMenuItem(
                  value: 'campaign_info',
                  child: Text(context.isRtl ? 'استفسار عن حملة' : 'Campaign Inquiry'),
                ),
                DropdownMenuItem(
                  value: 'tech_issue',
                  child: Text(context.isRtl ? 'مشكلة تقنية' : 'Technical Issue'),
                ),
                DropdownMenuItem(
                  value: 'suggestion',
                  child: Text(context.isRtl ? 'اقتراح' : 'Suggestion'),
                ),
                DropdownMenuItem(
                  value: 'complaint',
                  child: Text(context.isRtl ? 'شكوى' : 'Complaint'),
                ),
                DropdownMenuItem(
                  value: 'other',
                  child: Text(context.isRtl ? 'أخرى' : 'Other'),
                ),
              ],
              onChanged: (val) {
                setState(() {
                  _selectedMessageType = val;
                });
              },
              validator: (val) {
                if (val == null || val.trim().isEmpty) {
                  return context.isRtl ? 'يرجى اختيار نوع الرسالة' : 'Please select a message type';
                }
                return null;
              },
            ),
            const SizedBox(height: 16),

            // 5. Subject
            _buildFieldLabel(context.tr('contact.subject_label'), isDark, required: true),
            const SizedBox(height: 6),
            TextFormField(
              controller: _subjectController,
              decoration: _buildInputDecoration(
                hint: context.tr('contact.subject_placeholder'),
                prefixIcon: Icons.subject_rounded,
                isDark: isDark,
              ),
              validator: (val) {
                if (val == null || val.trim().isEmpty) {
                  return context.tr('contact.err_subject_required');
                }
                if (val.trim().length < 3 || val.trim().length > 200) {
                  return context.tr('contact.err_subject_length');
                }
                return null;
              },
            ),
            const SizedBox(height: 16),

            // 6. Message Content + Character feedback
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                _buildFieldLabel(context.tr('contact.message_label'), isDark, required: true),
                Text(
                  '$messageLength / 3000',
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 11,
                    color: messageLength > 3000
                        ? Colors.redAccent
                        : (isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 6),
            TextFormField(
              controller: _messageController,
              maxLines: 5,
              maxLength: 3000,
              buildCounter: (_, {required currentLength, maxLength, required isFocused}) => const SizedBox.shrink(),
              decoration: _buildInputDecoration(
                hint: context.tr('contact.message_placeholder'),
                prefixIcon: null,
                isDark: isDark,
              ),
              validator: (val) {
                if (val == null || val.trim().isEmpty) {
                  return context.tr('contact.err_message_required');
                }
                if (val.trim().length < 10 || val.trim().length > 3000) {
                  return context.tr('contact.err_message_length');
                }
                return null;
              },
            ),
            const SizedBox(height: 14),

            // 7. Privacy Policy consent checkbox
            InkWell(
              onTap: () {
                setState(() {
                  _privacyConsent = !_privacyConsent;
                });
              },
              borderRadius: BorderRadius.circular(8),
              child: Padding(
                padding: const EdgeInsets.symmetric(vertical: 4),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    SizedBox(
                      width: 24,
                      height: 24,
                      child: Checkbox(
                        value: _privacyConsent,
                        onChanged: (val) {
                          setState(() {
                            _privacyConsent = val ?? false;
                          });
                        },
                        activeColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(4)),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        context.tr('contact.privacy_consent'),
                        style: TextStyle(
                          fontFamily: 'Cairo',
                          fontSize: 12,
                          height: 1.4,
                          color: _hasAttemptedSubmit && !_privacyConsent
                              ? Colors.redAccent
                              : (isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 24),

            // 8. Submit Button
            SizedBox(
              height: 48,
              child: ElevatedButton(
                onPressed: provider.isSubmitting ? null : _submit,
                style: ElevatedButton.styleFrom(
                  backgroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                  foregroundColor: Colors.white,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                ),
                child: provider.isSubmitting
                    ? Row(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          const SizedBox(
                            width: 18,
                            height: 18,
                            child: CircularProgressIndicator(
                              strokeWidth: 2,
                              valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                            ),
                          ),
                          const SizedBox(width: 10),
                          Text(
                            context.tr('contact.submitting'),
                            style: const TextStyle(
                              fontFamily: 'Cairo',
                              fontSize: 14,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        ],
                      )
                    : Text(
                        context.tr('contact.submit_btn'),
                        style: const TextStyle(
                          fontFamily: 'Cairo',
                          fontSize: 14,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildFieldLabel(String label, bool isDark, {required bool required}) {
    return Row(
      children: [
        Text(
          label,
          style: TextStyle(
            fontFamily: 'Cairo',
            fontSize: 12.5,
            fontWeight: FontWeight.w700,
            color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
          ),
        ),
        if (required) ...[
          const SizedBox(width: 3),
          const Text(
            '*',
            style: TextStyle(
              color: Colors.redAccent,
              fontWeight: FontWeight.bold,
              fontSize: 13,
            ),
          ),
        ],
      ],
    );
  }

  InputDecoration _buildInputDecoration({
    required String hint,
    IconData? prefixIcon,
    required bool isDark,
  }) {
    return InputDecoration(
      hintText: hint,
      hintStyle: TextStyle(
        fontFamily: 'Cairo',
        fontSize: 12.5,
        color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
      ),
      prefixIcon: prefixIcon != null
          ? Icon(
              prefixIcon,
              size: 20,
              color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
            )
          : null,
      filled: true,
      fillColor: isDark ? AppColors.darkSurfaceSecondary : AppColors.lightSurfaceSecondary,
      contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      border: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: BorderSide(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
          width: 1,
        ),
      ),
      enabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: BorderSide(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
          width: 1,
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
        borderSide: const BorderSide(color: Colors.redAccent, width: 1.2),
      ),
      focusedErrorBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: Colors.redAccent, width: 1.5),
      ),
    );
  }
}

