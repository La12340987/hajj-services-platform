import 'dart:async';
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/constants/app_constants.dart';
import '../../../auth/presentation/controllers/auth_provider.dart';

/// Minimal Functional Splash Screen for Hajjk Platform
/// Initializes application state, checks session validity, and routes forward.
class SplashScreen extends StatefulWidget {
  const SplashScreen({super.key});

  @override
  State<SplashScreen> createState() => _SplashScreenState();
}

class _SplashScreenState extends State<SplashScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _initializeApp();
    });
  }

  Future<void> _initializeApp() async {
    // 1. Minimum display duration for visual continuity
    final stopwatch = Stopwatch()..start();

    // 2. Check stored session credentials if AuthProvider is present
    try {
      final authProvider = Provider.of<AuthProvider?>(context, listen: false);
      if (authProvider != null) {
        await authProvider.checkAuthStatus();
      }
    } catch (_) {
      // Safe fallback if auth provider is unavailable in test harness
    }

    // 3. Ensure splash displays for at least 1.2 seconds for brand recognition
    final elapsed = stopwatch.elapsedMilliseconds;
    if (elapsed < 1200) {
      await Future.delayed(Duration(milliseconds: 1200 - elapsed));
    }

    if (!mounted) return;

    // 4. Decide initial navigation destination based on canonical session restoration and role
    final auth = Provider.of<AuthProvider?>(context, listen: false);
    final user = auth?.currentUser;

    if (auth?.isAuthenticated == true && user != null) {
      if (user.isRepresentative) {
        if (user.isApprovedRepresentative) {
          Navigator.of(context).pushReplacementNamed(AppRoutes.representativeDashboard);
        } else {
          Navigator.of(context).pushReplacementNamed(AppRoutes.representativePending);
        }
      } else {
        // Pilgrim / default user
        Navigator.of(context).pushReplacementNamed(AppRoutes.home);
      }
    } else {
      // Unauthenticated / fresh launch
      Navigator.of(context).pushReplacementNamed(AppRoutes.welcome);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.deepEmerald,
      body: SafeArea(
        child: Center(
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              // Logo / Emblem Container
              Container(
                width: 96,
                height: 96,
                decoration: BoxDecoration(
                  color: AppColors.darkEmerald,
                  shape: BoxShape.circle,
                  border: Border.all(color: AppColors.gold, width: 2),
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withValues(alpha: 0.2),
                      blurRadius: 16,
                      offset: const Offset(0, 4),
                    ),
                  ],
                ),
                child: const Icon(
                  Icons.mosque_rounded,
                  size: 48,
                  color: AppColors.gold,
                ),
              ),
              const SizedBox(height: 24),

              // Title
              const Text(
                AppConstants.appName,
                style: TextStyle(
                  fontFamily: 'Cairo',
                  fontSize: 34,
                  fontWeight: FontWeight.bold,
                  color: Colors.white,
                  letterSpacing: 1.0,
                ),
              ),
              const SizedBox(height: 6),

              // Tagline
              const Text(
                AppConstants.appTaglineAr,
                style: TextStyle(
                  fontFamily: 'Cairo',
                  fontSize: 13,
                  fontWeight: FontWeight.w500,
                  color: AppColors.beige,
                ),
              ),
              const SizedBox(height: 48),

              // Minimal Brand Indicator
              const SizedBox(
                width: 24,
                height: 24,
                child: CircularProgressIndicator(
                  strokeWidth: 2.2,
                  valueColor: AlwaysStoppedAnimation<Color>(AppColors.gold),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
