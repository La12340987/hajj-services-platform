import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../auth/data/models/user_model.dart';
import '../../../auth/presentation/controllers/auth_provider.dart';

/// Modal bottom sheet for editing the canonical Representative personal account
/// Editable: fullName, email, phone (canonical users table)
/// Strictly read-only: account ID, role, approval status
class RepresentativeProfileEditSheet extends StatefulWidget {
  final UserModel user;

  const RepresentativeProfileEditSheet({
    super.key,
    required this.user,
  });

  static Future<void> show(BuildContext context, UserModel user) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    return showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: isDark ? AppColors.darkSurface : Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(22)),
      ),
      builder: (_) => RepresentativeProfileEditSheet(user: user),
    );
  }

  @override
  State<RepresentativeProfileEditSheet> createState() => _RepresentativeProfileEditSheetState();
}

class _RepresentativeProfileEditSheetState extends State<RepresentativeProfileEditSheet> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _nameController;
  late final TextEditingController _emailController;
  late final TextEditingController _phoneController;
  late final TextEditingController _nationalityController;
  late final TextEditingController _nationalIdController;

  bool _isSaving = false;
  String? _errorMessage;

  @override
  void initState() {
    super.initState();
    _nameController = TextEditingController(text: widget.user.fullName);
    _emailController = TextEditingController(text: widget.user.email);
    _phoneController = TextEditingController(text: widget.user.phone ?? '');
    _nationalityController = TextEditingController(text: widget.user.nationality ?? '');
    _nationalIdController = TextEditingController(text: widget.user.nationalId ?? '');
  }

  @override
  void dispose() {
    _nameController.dispose();
    _emailController.dispose();
    _phoneController.dispose();
    _nationalityController.dispose();
    _nationalIdController.dispose();
    super.dispose();
  }

  Future<void> _handleSave() async {
    FocusScope.of(context).unfocus();
    if (_isSaving || !_formKey.currentState!.validate()) return;

    final isRtl = context.isRtl;
    final messenger = ScaffoldMessenger.of(context);
    final authProvider = context.read<AuthProvider>();

    final newName = _nameController.text.trim();
    final newEmail = _emailController.text.trim();
    final newPhone = _phoneController.text.trim();
    final newNationality = _nationalityController.text.trim();
    final newNationalId = _nationalIdController.text.trim();

    if (newName == widget.user.fullName &&
        newEmail == widget.user.email &&
        newPhone == (widget.user.phone ?? '') &&
        newNationality == (widget.user.nationality ?? '') &&
        newNationalId == (widget.user.nationalId ?? '')) {
      Navigator.of(context).pop();
      messenger.showSnackBar(
        SnackBar(
          content: Text(
            isRtl ? 'لم يتم إجراء أي تغييرات على البيانات' : 'No changes were made',
            style: const TextStyle(fontFamily: 'Cairo'),
          ),
          duration: const Duration(seconds: 2),
        ),
      );
      return;
    }

    setState(() {
      _isSaving = true;
      _errorMessage = null;
    });

    final success = await authProvider.updateProfile(
      fullName: newName,
      email: newEmail,
      phone: newPhone,
      nationality: newNationality,
      nationalId: newNationalId,
    );

    if (!mounted) return;

    setState(() => _isSaving = false);

    if (success) {
      Navigator.of(context).pop();
      messenger.showSnackBar(
        SnackBar(
          content: Text(
            isRtl ? 'تم تحديث بيانات الحساب بنجاح' : 'Account details updated successfully',
            style: const TextStyle(fontFamily: 'Cairo'),
          ),
          backgroundColor: AppColors.statusVerified,
          duration: const Duration(seconds: 3),
        ),
      );
    } else {
      final fieldErr = authProvider.fieldErrors.values.firstOrNull;
      setState(() {
        _errorMessage = fieldErr ??
            (authProvider.errorTranslationKey != null
                ? context.tr(authProvider.errorTranslationKey!)
                : (isRtl ? 'تعذر حفظ التعديلات. يرجى التحقق من البيانات.' : 'Unable to save changes.'));
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final isRtl = context.isRtl;
    final bottomInset = MediaQuery.of(context).viewInsets.bottom;

    return Padding(
      padding: EdgeInsets.only(bottom: bottomInset),
      child: SingleChildScrollView(
        padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 18),
        child: Form(
          key: _formKey,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Center(
                child: Container(
                  width: 42,
                  height: 4,
                  decoration: BoxDecoration(
                    color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ),
              const SizedBox(height: 16),

              Row(
                children: [
                  Icon(
                    Icons.manage_accounts_outlined,
                    size: 22,
                    color: isDark ? AppColors.gold : AppColors.deepEmerald,
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      isRtl ? 'تعديل بيانات الحساب' : 'Edit Account Profile',
                      style: TextStyle(
                        fontFamily: 'Cairo',
                        fontSize: 16.5,
                        fontWeight: FontWeight.bold,
                        color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 14),

              if (_errorMessage != null) ...[
                Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: AppColors.statusRejected.withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(
                      color: AppColors.statusRejected.withValues(alpha: 0.3),
                    ),
                  ),
                  child: Row(
                    children: [
                      const Icon(Icons.error_outline, size: 18, color: AppColors.statusRejected),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          _errorMessage!,
                          style: const TextStyle(
                            fontFamily: 'Cairo',
                            fontSize: 12,
                            color: AppColors.statusRejected,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 14),
              ],

              // Full Name
              TextFormField(
                key: const Key('rep_edit_name_field'),
                controller: _nameController,
                textInputAction: TextInputAction.next,
                decoration: _inputDecoration(
                  label: isRtl ? 'الاسم الكامل' : 'Full Name',
                  icon: Icons.person_outline_rounded,
                  isDark: isDark,
                ),
                validator: (val) {
                  final trimmed = val?.trim() ?? '';
                  if (trimmed.isEmpty) {
                    return isRtl ? 'يرجى إدخال الاسم الكامل' : 'Please enter full name';
                  }
                  if (trimmed.length < 3) {
                    return isRtl ? 'يجب أن يكون الاسم 3 أحرف على الأقل' : 'Name must be at least 3 characters';
                  }
                  return null;
                },
              ),
              const SizedBox(height: 12),

              // Email
              TextFormField(
                key: const Key('rep_edit_email_field'),
                controller: _emailController,
                keyboardType: TextInputType.emailAddress,
                textInputAction: TextInputAction.next,
                decoration: _inputDecoration(
                  label: isRtl ? 'البريد الإلكتروني' : 'Email Address',
                  icon: Icons.email_outlined,
                  isDark: isDark,
                ),
                validator: (val) {
                  final trimmed = val?.trim() ?? '';
                  if (trimmed.isEmpty) {
                    return isRtl ? 'يرجى إدخال البريد الإلكتروني' : 'Please enter email address';
                  }
                  if (!trimmed.contains('@') || !trimmed.contains('.')) {
                    return isRtl ? 'البريد الإلكتروني غير صالح' : 'Invalid email address';
                  }
                  return null;
                },
              ),
              const SizedBox(height: 12),

              // Phone
              TextFormField(
                key: const Key('rep_edit_phone_field'),
                controller: _phoneController,
                keyboardType: TextInputType.phone,
                textInputAction: TextInputAction.next,
                decoration: _inputDecoration(
                  label: isRtl ? 'رقم الجوال' : 'Phone Number',
                  icon: Icons.phone_outlined,
                  isDark: isDark,
                ),
                validator: (val) {
                  final trimmed = val?.trim() ?? '';
                  if (trimmed.isEmpty) {
                    return isRtl ? 'يرجى إدخال رقم الجوال' : 'Please enter phone number';
                  }
                  if (trimmed.length < 9) {
                    return isRtl ? 'رقم الجوال غير مكتمل' : 'Phone number is too short';
                  }
                  return null;
                },
              ),
              const SizedBox(height: 12),

              // Nationality
              TextFormField(
                key: const Key('rep_edit_nationality_field'),
                controller: _nationalityController,
                keyboardType: TextInputType.text,
                textInputAction: TextInputAction.next,
                decoration: _inputDecoration(
                  label: isRtl ? 'الجنسية' : 'Nationality',
                  icon: Icons.flag_outlined,
                  isDark: isDark,
                ),
              ),
              const SizedBox(height: 12),

              // National ID / Iqama Number
              TextFormField(
                key: const Key('rep_edit_national_id_field'),
                controller: _nationalIdController,
                keyboardType: TextInputType.text,
                textInputAction: TextInputAction.done,
                decoration: _inputDecoration(
                  label: isRtl ? 'رقم الهوية / الإقامة' : 'National ID / Iqama Number',
                  icon: Icons.badge_outlined,
                  isDark: isDark,
                ),
              ),
              const SizedBox(height: 14),

              // System-controlled read-only metadata
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                decoration: BoxDecoration(
                  color: isDark ? AppColors.darkSurfaceSecondary : AppColors.lightSurfaceSecondary,
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(
                    color: isDark ? AppColors.darkBorderSubtle : AppColors.lightBorderSubtle,
                  ),
                ),
                child: Column(
                  children: [
                    _buildReadOnlyRow(
                      label: isRtl ? 'نوع الحساب' : 'Account Role',
                      value: isRtl ? 'ممثل حملة' : 'Campaign Representative',
                      isDark: isDark,
                    ),
                    const SizedBox(height: 6),
                    _buildReadOnlyRow(
                      label: isRtl ? 'حالة الاعتماد' : 'Approval Status',
                      value: isRtl ? 'حساب معتمد' : 'Approved Account',
                      isDark: isDark,
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 18),

              // Save CTA
              SizedBox(
                height: 46,
                child: ElevatedButton(
                  key: const Key('rep_edit_save_button'),
                  onPressed: _isSaving ? null : _handleSave,
                  style: ElevatedButton.styleFrom(
                    backgroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                    foregroundColor: isDark ? AppColors.darkEmerald : Colors.white,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                  child: _isSaving
                      ? const SizedBox(
                          height: 20,
                          width: 20,
                          child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                        )
                      : Text(
                          isRtl ? 'حفظ التغييرات' : 'Save Changes',
                          style: const TextStyle(
                            fontFamily: 'Cairo',
                            fontWeight: FontWeight.bold,
                            fontSize: 14,
                          ),
                        ),
                ),
              ),
              const SizedBox(height: 6),
            ],
          ),
        ),
      ),
    );
  }

  InputDecoration _inputDecoration({
    required String label,
    required IconData icon,
    required bool isDark,
  }) {
    return InputDecoration(
      labelText: label,
      prefixIcon: Icon(icon, size: 19),
      border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
      filled: true,
      fillColor: isDark ? AppColors.darkSurfaceSecondary : AppColors.lightSurface,
      contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
    );
  }

  Widget _buildReadOnlyRow({
    required String label,
    required String value,
    required bool isDark,
  }) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(
          label,
          style: TextStyle(
            fontFamily: 'Cairo',
            fontSize: 11.5,
            color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
          ),
        ),
        Text(
          value,
          style: TextStyle(
            fontFamily: 'Cairo',
            fontSize: 11.5,
            fontWeight: FontWeight.w700,
            color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
          ),
        ),
      ],
    );
  }
}

