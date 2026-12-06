import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';

/// Polished view displayed when an unauthenticated guest user opens Favorites
/// Compact design with direct Login and Register CTAs
class FavoritesAuthState extends StatelessWidget {
  const FavoritesAuthState({super.key});

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final isRtl = context.isRtl;

    final authReqKey = context.tr('favorites.auth_required');
    final authDescKey = context.tr('favorites.auth_required_desc');
    final loginBtnKey = context.tr('favorites.login_btn');

    final title = (authReqKey.isNotEmpty && authReqKey != 'favorites.auth_required')
        ? authReqKey
        : (isRtl ? 'تسجيل الدخول مطلوب' : 'Sign In Required');

    final subtitle = (authDescKey.isNotEmpty && authDescKey != 'favorites.auth_required_desc')
        ? authDescKey
        : (isRtl
            ? 'يرجى تسجيل الدخول لحفظ الحملات في قائمتك المفضلة والوصول إليها بسهولة.'
            : 'Please sign in to save campaigns to your favorites list.');

    final loginBtn = (loginBtnKey.isNotEmpty && loginBtnKey != 'favorites.login_btn')
        ? loginBtnKey
        : (isRtl ? 'تسجيل الدخول' : 'Sign In');

    return Center(
      child: SingleChildScrollView(
        padding: const EdgeInsets.symmetric(horizontal: 28, vertical: 36),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          crossAxisAlignment: CrossAxisAlignment.center,
          mainAxisSize: MainAxisSize.min,
          children: [
            // Auth Required Icon
            Container(
              width: 76,
              height: 76,
              decoration: BoxDecoration(
                color: isDark ? AppColors.darkSurfaceSecondary : AppColors.warmCream,
                shape: BoxShape.circle,
                border: Border.all(
                  color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.25),
                  width: 1.5,
                ),
              ),
              child: Icon(
                Icons.lock_outline_rounded,
                size: 36,
                color: isDark ? AppColors.gold : AppColors.deepEmerald,
              ),
            ),
            const SizedBox(height: 20),

            // Title
            Text(
              title,
              style: theme.textTheme.titleMedium?.copyWith(
                fontWeight: FontWeight.bold,
                fontSize: 16,
                color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
              ),
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: 8),

            // Description
            ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 380),
              child: Text(
                subtitle,
                style: theme.textTheme.bodySmall?.copyWith(
                  color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                  height: 1.45,
                  fontSize: 12.5,
                ),
                textAlign: TextAlign.center,
              ),
            ),
            const SizedBox(height: 24),

            // Actions: Login and Register buttons
            Wrap(
              alignment: WrapAlignment.center,
              spacing: 12,
              runSpacing: 10,
              children: [
                ElevatedButton.icon(
                  onPressed: () {
                    Navigator.of(context).pushNamed(AppRoutes.login);
                  },
                  icon: const Icon(Icons.login_rounded, size: 18),
                  label: Text(
                    loginBtn,
                    style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13),
                  ),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                    foregroundColor: isDark ? AppColors.darkEmerald : Colors.white,
                    padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 11),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(10),
                    ),
                    elevation: 1,
                  ),
                ),
                OutlinedButton(
                  onPressed: () {
                    Navigator.of(context).pushNamed(AppRoutes.register);
                  },
                  style: OutlinedButton.styleFrom(
                    foregroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                    side: BorderSide(
                      color: isDark ? AppColors.gold : AppColors.deepEmerald,
                      width: 1.2,
                    ),
                    padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 11),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(10),
                    ),
                  ),
                  child: Text(
                    isRtl ? 'إنشاء حساب جديد' : 'Create Account',
                    style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
