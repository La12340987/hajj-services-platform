import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/responsive/responsive_layout.dart';
import '../../../auth/presentation/controllers/auth_provider.dart';

/// Representative Pending / Account Status Screen
/// Shown to campaign representatives when their request is pending admin review or rejected.
/// Strictly enforces that unapproved representatives CANNOT access the Representative Dashboard.
class RepresentativePendingScreen extends StatefulWidget {
  const RepresentativePendingScreen({super.key});

  @override
  State<RepresentativePendingScreen> createState() => _RepresentativePendingScreenState();
}

class _RepresentativePendingScreenState extends State<RepresentativePendingScreen> {
  bool _isRefreshing = false;

  Future<void> _handleRefresh() async {
    if (_isRefreshing) return;

    setState(() => _isRefreshing = true);

    final authProvider = context.read<AuthProvider>();
    final success = await authProvider.refreshProfile();

    if (!mounted) return;

    setState(() => _isRefreshing = false);

    String localizedStatus(String? status) {
      final s = status ?? 'pending_approval';
      switch (s) {
        case 'approved':
          return context.isRtl ? 'معتمد ومفعل' : 'Approved & Active';
        case 'rejected':
          return context.isRtl ? 'مرفوض' : 'Rejected';
        case 'under_review':
          return context.isRtl ? 'قيد المراجعة' : 'Under Review';
        case 'changes_requested':
          return context.isRtl ? 'مطلوب تعديلات' : 'Changes Requested';
        case 'submitted':
          return context.isRtl ? 'تم التقديم' : 'Submitted';
        case 'draft':
          return context.isRtl ? 'مسودة' : 'Draft';
        case 'pending_approval':
        default:
          return context.isRtl ? 'قيد الاعتماد' : 'Pending Approval';
      }
    }

    if (success && authProvider.currentUser?.isApprovedRepresentative == true) {
      // General Admin has approved the account!
      Navigator.of(context).pushReplacementNamed(AppRoutes.representativeDashboard);
    } else {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            context.isRtl
                ? 'حالة الحساب الحالية: ${localizedStatus(authProvider.currentUser?.approvalStatus)}'
                : 'Current account status: ${localizedStatus(authProvider.currentUser?.approvalStatus)}',
            style: const TextStyle(fontFamily: 'Cairo'),
          ),
          duration: const Duration(seconds: 2),
        ),
      );
    }
  }

  Future<void> _handleLogout() async {
    final authProvider = context.read<AuthProvider>();
    await authProvider.logout();
    if (mounted) {
      Navigator.of(context).pushNamedAndRemoveUntil(
        AppRoutes.login,
        (route) => false,
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final isRtl = context.isRtl;
    final authProvider = context.watch<AuthProvider>();
    final user = authProvider.currentUser;

    final isRejected = user?.isRejected ?? false;
    final isChangesRequested = user?.isChangesRequested ?? false;

    final statusColor = isRejected
        ? AppColors.statusRejected
        : (isChangesRequested ? Colors.deepOrange : (isDark ? AppColors.gold : AppColors.deepEmerald));

    final title = isRejected
        ? (isRtl ? 'تم رفض طلب تمثيل الحملة' : 'Representative Request Rejected')
        : (isChangesRequested
            ? (isRtl ? 'مطلوب تعديل بيانات الطلب' : 'Changes Requested')
            : (isRtl ? 'طلب تمثيل الحملة قيد المراجعة' : 'Campaign Representative Request Under Review'));

    final description = isRejected
        ? (isRtl
            ? 'نأسف لإبلاغك بأنه تعذر اعتماد طلب تمثيل الحملة من قبل إدارة منصة حجك.'
            : 'We regret to inform you that your campaign representative request was rejected by Hajjk administration.')
        : (isChangesRequested
            ? (isRtl
                ? 'طلبت إدارة المنصة استكمال بعض البيانات والمستندات الإضافية لمراجعة طلبك.'
                : 'The administration has requested additional details before approval.')
            : (isRtl
                ? 'سيتم إشعارك عند اكتمال مراجعة واعتماد طلبك من قِبل إدارة منصة حجك.'
                : 'You will be notified once your application is reviewed and approved by Hajjk administration.'));

    final double screenPadding = ResponsiveBreakpoints.horizontalPadding(context);

    return Scaffold(
      backgroundColor: isDark ? AppColors.darkBackground : AppColors.lightBackground,
      appBar: AppBar(
        title: Text(
          isRtl ? 'حالة الحساب' : 'Account Status',
          style: const TextStyle(fontWeight: FontWeight.bold),
        ),
        centerTitle: true,
        elevation: 0,
        backgroundColor: Colors.transparent,
        automaticallyImplyLeading: false,
        actions: [
          IconButton(
            icon: const Icon(Icons.logout_rounded),
            tooltip: isRtl ? 'تسجيل الخروج' : 'Logout',
            onPressed: _handleLogout,
          ),
        ],
      ),
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: EdgeInsets.symmetric(horizontal: screenPadding, vertical: 24),
            child: ResponsiveContentWrapper(
              maxWidth: ResponsiveBreakpoints.maxContentWidthPhone,
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  // 1. Status Icon Box
                  Center(
                    child: Container(
                      width: 88,
                      height: 88,
                      decoration: BoxDecoration(
                        color: statusColor.withValues(alpha: 0.12),
                        shape: BoxShape.circle,
                        border: Border.all(color: statusColor, width: 2),
                      ),
                      child: Icon(
                        isRejected
                            ? Icons.cancel_outlined
                            : (isChangesRequested ? Icons.edit_note_rounded : Icons.hourglass_top_rounded),
                        size: 44,
                        color: statusColor,
                      ),
                    ),
                  ),
                  const SizedBox(height: 24),

                  // 2. Status Title
                  Text(
                    title,
                    textAlign: TextAlign.center,
                    style: TextStyle(
                      fontFamily: 'Cairo',
                      fontSize: 19,
                      fontWeight: FontWeight.w800,
                      color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                    ),
                  ),
                  const SizedBox(height: 10),

                  // 3. Status Description
                  Text(
                    description,
                    textAlign: TextAlign.center,
                    style: TextStyle(
                      fontFamily: 'Cairo',
                      fontSize: 13.5,
                      height: 1.6,
                      color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                    ),
                  ),
                  const SizedBox(height: 24),

                  // 4. Rejection or Feedback Box (if rejected or changes requested)
                  if ((isRejected || isChangesRequested) &&
                      (user?.rejectionReason != null || user?.adminNotes != null)) ...[
                    Container(
                      padding: const EdgeInsets.all(16),
                      decoration: BoxDecoration(
                        color: statusColor.withValues(alpha: 0.08),
                        borderRadius: BorderRadius.circular(14),
                        border: Border.all(color: statusColor.withValues(alpha: 0.3)),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              Icon(Icons.info_outline, size: 18, color: statusColor),
                              const SizedBox(width: 8),
                              Text(
                                isRtl ? 'ملاحظات الإدارة:' : 'Admin Notes:',
                                style: TextStyle(
                                  fontFamily: 'Cairo',
                                  fontSize: 13,
                                  fontWeight: FontWeight.bold,
                                  color: statusColor,
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 8),
                          Text(
                            user?.rejectionReason ?? user?.adminNotes ?? '',
                            style: TextStyle(
                              fontFamily: 'Cairo',
                              fontSize: 12.5,
                              color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 24),
                  ],

                  // 5. Account Details Card
                  Container(
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(
                        color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                      ),
                    ),
                    child: Column(
                      children: [
                        _buildDetailRow(
                          label: isRtl ? 'اسم الممثل' : 'Representative Name',
                          value: user?.fullName ?? '-',
                          isDark: isDark,
                        ),
                        const SizedBox(height: 10),
                        _buildDetailRow(
                          label: isRtl ? 'البريد الإلكتروني' : 'Email Address',
                          value: user?.email ?? '-',
                          isDark: isDark,
                        ),
                        const SizedBox(height: 10),
                        _buildDetailRow(
                          label: isRtl ? 'نوع الحساب' : 'Account Type',
                          value: isRtl ? 'ممثل حملة' : 'Campaign Representative',
                          isDark: isDark,
                        ),
                        const SizedBox(height: 10),
                        _buildDetailRow(
                          label: isRtl ? 'حالة الاعتماد' : 'Approval Status',
                          value: isRtl ? 'قيد الاعتماد' : 'Pending Approval',
                          isDark: isDark,
                          valueColor: statusColor,
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 28),

                  // 6. Action: Refresh Status
                  SizedBox(
                    height: 48,
                    child: ElevatedButton.icon(
                      key: const Key('rep_refresh_status_button'),
                      onPressed: _isRefreshing ? null : _handleRefresh,
                      icon: _isRefreshing
                          ? const SizedBox(
                              width: 20,
                              height: 20,
                              child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                            )
                          : const Icon(Icons.refresh_rounded, size: 20),
                      label: Text(
                        isRtl ? 'تحديث الحالة' : 'Refresh Status',
                        style: const TextStyle(
                          fontFamily: 'Cairo',
                          fontWeight: FontWeight.bold,
                          fontSize: 14,
                        ),
                      ),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                        foregroundColor: isDark ? AppColors.darkEmerald : Colors.white,
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      ),
                    ),
                  ),
                  const SizedBox(height: 12),

                  // 7. Action: Logout
                  SizedBox(
                    height: 48,
                    child: OutlinedButton.icon(
                      key: const Key('rep_pending_logout_button'),
                      onPressed: _handleLogout,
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
                        side: const BorderSide(color: Colors.redAccent, width: 1.2),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildDetailRow({
    required String label,
    required String value,
    required bool isDark,
    Color? valueColor,
  }) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Flexible(
          child: Text(
            label,
            style: TextStyle(
              fontFamily: 'Cairo',
              fontSize: 12,
              color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
            ),
          ),
        ),
        const SizedBox(width: 8),
        Flexible(
          child: Text(
            value,
            textAlign: TextAlign.end,
            style: TextStyle(
              fontFamily: 'Cairo',
              fontSize: 12.5,
              fontWeight: FontWeight.bold,
              color: valueColor ?? (isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary),
            ),
            overflow: TextOverflow.ellipsis,
          ),
        ),
      ],
    );
  }
}
