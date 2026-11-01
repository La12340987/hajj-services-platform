import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../auth/presentation/controllers/auth_provider.dart';

/// Home Header Component
/// Displays brand mark, live season badge from /api/v1/meta/config, and account action
class HomeHeader extends StatelessWidget {
  final String seasonBadge;
  final AuthProvider authProvider;

  const HomeHeader({
    super.key,
    required this.seasonBadge,
    required this.authProvider,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final user = authProvider.currentUser;

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16.0, vertical: 8.0),
      child: Row(
        children: [
          // 1. Brand Identity / Logo Mark
          Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                width: 38,
                height: 38,
                decoration: BoxDecoration(
                  color: AppColors.deepEmerald,
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(
                    color: AppColors.gold.withValues(alpha: 0.4),
                    width: 1.5,
                  ),
                ),
                child: const Center(
                  child: Icon(
                    Icons.mosque,
                    color: AppColors.gold,
                    size: 22,
                  ),
                ),
              ),
              const SizedBox(width: 8),
              Text(
                context.tr('brand.name'),
                style: TextStyle(
                  fontFamily: 'Cairo',
                  fontSize: 18,
                  fontWeight: FontWeight.w800,
                  color: isDark ? AppColors.darkTextPrimary : AppColors.deepEmerald,
                ),
              ),
            ],
          ),

          const SizedBox(width: 6),

          // 2. Canonical Season Badge (Retrieved exclusively from backend /api/v1/meta/config)
          Expanded(
            child: seasonBadge.isNotEmpty
                ? Align(
                    alignment: AlignmentDirectional.centerEnd,
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                      decoration: BoxDecoration(
                        color: isDark
                            ? AppColors.darkSurfaceSecondary
                            : AppColors.deepEmerald.withValues(alpha: 0.08),
                        borderRadius: BorderRadius.circular(20),
                        border: Border.all(
                          color: AppColors.gold.withValues(alpha: 0.35),
                          width: 1,
                        ),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          const Icon(
                            Icons.stars_rounded,
                            size: 13,
                            color: AppColors.gold,
                          ),
                          const SizedBox(width: 4),
                          Flexible(
                            child: Text(
                              seasonBadge,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: TextStyle(
                                fontFamily: 'Cairo',
                                fontSize: 11,
                                fontWeight: FontWeight.w700,
                                color: isDark ? AppColors.gold : AppColors.deepEmerald,
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  )
                : const SizedBox.shrink(),
          ),

          const SizedBox(width: 4),

          // 3. User Account / Profile Action
          IconButton(
            onPressed: () {
              if (authProvider.isAuthenticated) {
                Navigator.of(context).pushNamed(AppRoutes.profile);
              } else {
                Navigator.of(context).pushNamed(AppRoutes.login);
              }
            },
            icon: authProvider.isAuthenticated
                ? CircleAvatar(
                    radius: 16,
                    backgroundColor: AppColors.gold,
                    child: Text(
                      user != null && user.fullName.isNotEmpty
                          ? user.fullName.characters.first.toUpperCase()
                          : 'U',
                      style: const TextStyle(
                        fontFamily: 'Cairo',
                        fontWeight: FontWeight.w700,
                        fontSize: 14,
                        color: Colors.white,
                      ),
                    ),
                  )
                : Container(
                    width: 32,
                    height: 32,
                    decoration: BoxDecoration(
                      shape: BoxShape.circle,
                      border: Border.all(
                        color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                        width: 1.2,
                      ),
                    ),
                    child: Icon(
                      Icons.person_outline_rounded,
                      size: 19,
                      color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                    ),
                  ),
            tooltip: authProvider.isAuthenticated
                ? context.tr('nav.account')
                : context.tr('nav.login'),
          ),
        ],
      ),
    );
  }
}
