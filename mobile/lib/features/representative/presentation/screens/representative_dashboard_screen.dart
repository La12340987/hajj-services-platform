import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/providers/branding_provider.dart';
import '../../../../core/responsive/responsive_layout.dart';
import '../../../auth/presentation/controllers/auth_provider.dart';
import '../controllers/representative_dashboard_provider.dart';
import '../widgets/representative_bottom_nav_bar.dart';
import '../widgets/representative_header.dart';
import '../widgets/representative_kpi_grid.dart';
import '../widgets/representative_quick_actions.dart';
import '../widgets/representative_recent_activity.dart';
import '../widgets/representative_recent_campaigns.dart';
import '../widgets/representative_review_requests.dart';

/// Campaign Representative Dashboard Screen
/// Executive business portal for managing campaigns, viewing review feedback, and KPIs.
/// STRICT: NO Hero Banner. Uses shared Hajjk palette and compact spacing.
class RepresentativeDashboardScreen extends StatefulWidget {
  const RepresentativeDashboardScreen({super.key});

  @override
  State<RepresentativeDashboardScreen> createState() => _RepresentativeDashboardScreenState();
}

class _RepresentativeDashboardScreenState extends State<RepresentativeDashboardScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _loadDashboard();
    });
  }

  void _loadDashboard() {
    final repProvider = context.read<RepresentativeDashboardProvider?>();
    repProvider?.loadDashboard();
    context.read<AuthProvider?>()?.refreshProfile(silent: true);
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final isRtl = context.isRtl;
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

    final repProvider = context.watch<RepresentativeDashboardProvider?>();
    final kpis = repProvider?.kpis ?? RepresentativeDashboardProvider().kpis;
    final recentCampaigns = repProvider?.recentCampaigns ?? [];
    final recentActivity = repProvider?.recentActivity ?? [];
    final company = repProvider?.company;
    final alertCount = repProvider?.alertCount ?? 0;

    final double screenPadding = ResponsiveBreakpoints.horizontalPadding(context);

    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, _) {
        if (didPop) return;
        SystemNavigator.pop();
      },
      child: Scaffold(
      backgroundColor: isDark ? AppColors.darkBackground : AppColors.lightBackground,
      body: SafeArea(
        child: Column(
          children: [
            // 1. Representative Global Header
            RepresentativeHeader(
              authProvider: authProvider,
              alertCount: alertCount,
            ),

            // 2. Main Scrollable Dashboard Content
            Expanded(
              child: RefreshIndicator(
                onRefresh: () async {
                  await repProvider?.refresh();
                  await authProvider.refreshProfile();
                  if (context.mounted) {
                    await Provider.of<BrandingProvider?>(context, listen: false)?.loadBranding();
                  }
                },
                color: isDark ? AppColors.gold : AppColors.deepEmerald,
                child: SingleChildScrollView(
                  physics: const AlwaysScrollableScrollPhysics(),
                  padding: EdgeInsets.symmetric(horizontal: screenPadding, vertical: 16),
                  child: ResponsiveContentWrapper(
                    maxWidth: 800,
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        // Compact Welcome Area (Typography only - NO HERO)
                        _buildWelcomeArea(user.fullName, company?.nameAr, isDark, isRtl),
                        const SizedBox(height: 18),

                        // Actionable Review Requests Banner (if any)
                        RepresentativeReviewRequests(
                          kpis: kpis,
                          alertCount: alertCount,
                        ),
                        if (kpis.changesRequested > 0 || kpis.underReview > 0 || alertCount > 0)
                          const SizedBox(height: 16),

                        // 3. 4-Card KPI Grid
                        RepresentativeKpiGrid(kpis: kpis),
                        const SizedBox(height: 20),

                        // 4. Quick Actions (New Campaign primary emphasis)
                        const RepresentativeQuickActions(),
                        const SizedBox(height: 20),

                        // 5. Recent Campaigns List
                        RepresentativeRecentCampaigns(campaigns: recentCampaigns),
                        const SizedBox(height: 20),

                        // 6. Recent Activity
                        if (recentActivity.isNotEmpty) ...[
                          RepresentativeRecentActivity(activities: recentActivity),
                          const SizedBox(height: 20),
                        ],
                      ],
                    ),
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
      bottomNavigationBar: const RepresentativeBottomNavBar(currentIndex: 0),
    ),
  );
  }

  Widget _buildWelcomeArea(String userName, String? companyName, bool isDark, bool isRtl) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          isRtl ? 'مرحباً، ممثل الحملة' : 'Welcome, Campaign Representative',
          style: TextStyle(
            fontFamily: 'Cairo',
            fontSize: 20,
            fontWeight: FontWeight.w800,
            color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
          ),
        ),
        const SizedBox(height: 4),
        Text(
          isRtl
              ? 'إدارة الحملات واستكمال البيانات ومتابعة المراجعات.'
              : 'Manage campaigns, complete requirements, and monitor reviews.',
          style: TextStyle(
            fontFamily: 'Cairo',
            fontSize: 12.5,
            color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
          ),
        ),
        if (companyName != null && companyName.isNotEmpty) ...[
          const SizedBox(height: 8),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
            decoration: BoxDecoration(
              color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.08),
              borderRadius: BorderRadius.circular(8),
              border: Border.all(
                color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.2),
              ),
            ),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Icon(
                  Icons.business_outlined,
                  size: 14,
                  color: isDark ? AppColors.gold : AppColors.deepEmerald,
                ),
                const SizedBox(width: 6),
                Text(
                  companyName,
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 11.5,
                    fontWeight: FontWeight.w700,
                    color: isDark ? AppColors.gold : AppColors.deepEmerald,
                  ),
                ),
              ],
            ),
          ),
        ],
      ],
    );
  }
}
