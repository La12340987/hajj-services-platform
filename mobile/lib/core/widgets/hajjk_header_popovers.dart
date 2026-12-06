import 'dart:math';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import '../../app/localization/app_localization.dart';
import '../../app/routes/app_routes.dart';
import '../../app/theme/app_colors.dart';
import '../../features/auth/data/models/user_model.dart';
import '../../features/notifications/data/models/notification_model.dart';
import '../../features/notifications/presentation/controllers/notifications_provider.dart';
import 'hajjk_network_image.dart';

/// Shared Anchored Profile Popover Overlay
/// Reused by both Pilgrim HomeHeader and Campaign RepresentativeHeader
/// to guarantee identical geometry, shadows, spacing, Light/Dark, and RTL/LTR behavior.
class HajjkProfilePopoverOverlay extends StatelessWidget {
  final BuildContext hostContext;
  final LayerLink layerLink;
  final double headerBottom;
  final UserModel? user;
  final VoidCallback onClose;
  final VoidCallback onProfileTap;
  final VoidCallback onSettingsTap;
  final VoidCallback onLogoutTap;
  final bool showUserSummary;
  final String? roleBadgeText;
  final Key? cardKey;
  final Key? avatarKey;
  final Key? profileItemKey;
  final Key? settingsItemKey;
  final Key? logoutItemKey;

  const HajjkProfilePopoverOverlay({
    super.key,
    required this.hostContext,
    required this.layerLink,
    required this.headerBottom,
    required this.user,
    required this.onClose,
    required this.onProfileTap,
    required this.onSettingsTap,
    required this.onLogoutTap,
    this.showUserSummary = false,
    this.roleBadgeText,
    this.cardKey,
    this.avatarKey,
    this.profileItemKey,
    this.settingsItemKey,
    this.logoutItemKey,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(hostContext);
    final isDark = theme.brightness == Brightness.dark;
    final isRtl = Directionality.of(hostContext) == TextDirection.rtl;
    final screenWidth = MediaQuery.sizeOf(hostContext).width;
    final popoverWidth = min(showUserSummary ? 236.0 : 220.0, screenWidth - 32.0);
    final avatarUrl = user?.resolvedAvatarUrl;

    return CallbackShortcuts(
      bindings: {
        const SingleActivator(LogicalKeyboardKey.escape): onClose,
      },
      child: Focus(
        autofocus: true,
        child: Stack(
          children: [
            // Full screen backdrop below header to dismiss on tap outside
            Positioned(
              top: headerBottom,
              left: 0,
              right: 0,
              bottom: 0,
              child: GestureDetector(
                behavior: HitTestBehavior.translucent,
                onTap: onClose,
                child: const SizedBox.expand(),
              ),
            ),

            // Backdrop on rest of header (logo / badge area, leaving bell & avatar 1-tap clickable)
            PositionedDirectional(
              top: 0,
              start: 0,
              end: 105,
              height: headerBottom,
              child: GestureDetector(
                behavior: HitTestBehavior.translucent,
                onTap: onClose,
                child: const SizedBox.expand(),
              ),
            ),

            // Anchored Profile Menu directly beneath avatar
            PositionedDirectional(
              top: 0,
              end: 0,
              child: CompositedTransformFollower(
                link: layerLink,
                showWhenUnlinked: false,
                targetAnchor: isRtl ? Alignment.bottomLeft : Alignment.bottomRight,
                followerAnchor: isRtl ? Alignment.topLeft : Alignment.topRight,
                offset: const Offset(0, 8),
                child: Material(
                  color: Colors.transparent,
                  child: Container(
                    key: cardKey ?? const Key('home_profile_popover_card'),
                    width: popoverWidth,
                    decoration: BoxDecoration(
                      color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(
                        color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                        width: 1.2,
                      ),
                      boxShadow: [
                        BoxShadow(
                          color: Colors.black.withValues(alpha: isDark ? 0.45 : 0.12),
                          blurRadius: 18,
                          offset: const Offset(0, 8),
                        ),
                      ],
                    ),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        const SizedBox(height: 18),

                        // Centered circular profile avatar at top
                        Center(
                          child: Container(
                            key: avatarKey ?? const Key('home_profile_popover_avatar'),
                            width: 64,
                            height: 64,
                            decoration: BoxDecoration(
                              shape: BoxShape.circle,
                              color: isDark
                                  ? AppColors.gold.withValues(alpha: 0.2)
                                  : AppColors.deepEmerald.withValues(alpha: 0.1),
                            ),
                            child: HajjkNetworkImage(
                              imageUrl: avatarUrl,
                              width: 64,
                              height: 64,
                              fit: BoxFit.cover,
                              isCircle: true,
                              fallbackWidget: Center(
                                child: Text(
                                  user != null && user!.fullName.isNotEmpty
                                      ? user!.fullName.characters.first.toUpperCase()
                                      : 'U',
                                  style: TextStyle(
                                    fontFamily: 'Cairo',
                                    fontWeight: FontWeight.w800,
                                    fontSize: 24,
                                    color: isDark ? AppColors.gold : AppColors.deepEmerald,
                                  ),
                                ),
                              ),
                            ),
                          ),
                        ),

                        // Optional Centered Identity Block (Name, Email, Canonical Role Badge)
                        if (showUserSummary) ...[
                          const SizedBox(height: 10),
                          Padding(
                            padding: const EdgeInsets.symmetric(horizontal: 14),
                            child: Column(
                              children: [
                                if (user != null && user!.fullName.isNotEmpty)
                                  Text(
                                    user!.fullName,
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    textAlign: TextAlign.center,
                                    style: TextStyle(
                                      fontFamily: 'Cairo',
                                      fontSize: 13.5,
                                      fontWeight: FontWeight.w800,
                                      color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                                    ),
                                  ),
                                if (user != null && user!.email.isNotEmpty) ...[
                                  const SizedBox(height: 2),
                                  Text(
                                    user!.email,
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    textAlign: TextAlign.center,
                                    style: TextStyle(
                                      fontFamily: 'Cairo',
                                      fontSize: 11,
                                      color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                                    ),
                                  ),
                                ],
                                if (roleBadgeText != null && roleBadgeText!.isNotEmpty) ...[
                                  const SizedBox(height: 6),
                                  Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                                    decoration: BoxDecoration(
                                      color: (isDark ? AppColors.gold : AppColors.deepEmerald)
                                          .withValues(alpha: 0.12),
                                      borderRadius: BorderRadius.circular(8),
                                      border: Border.all(
                                        color: (isDark ? AppColors.gold : AppColors.deepEmerald)
                                            .withValues(alpha: 0.3),
                                      ),
                                    ),
                                    child: Text(
                                      roleBadgeText!,
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                      style: TextStyle(
                                        fontFamily: 'Cairo',
                                        fontSize: 10,
                                        fontWeight: FontWeight.w700,
                                        color: isDark ? AppColors.gold : AppColors.deepEmerald,
                                      ),
                                    ),
                                  ),
                                ],
                              ],
                            ),
                          ),
                        ],

                        const SizedBox(height: 14),
                        Divider(
                          height: 1,
                          thickness: 1,
                          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                        ),

                        // Action 1: "ملفي الشخصي / My Profile"
                        _buildMenuItem(
                          key: profileItemKey ?? const Key('home_profile_popover_my_profile'),
                          icon: Icons.person_outline_rounded,
                          label: isRtl ? 'ملفي الشخصي' : 'My Profile',
                          color: isDark ? AppColors.gold : AppColors.deepEmerald,
                          textColor: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                          onTap: onProfileTap,
                        ),

                        Divider(
                          height: 1,
                          thickness: 1,
                          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                        ),

                        // Action 2: "الإعدادات / Settings"
                        _buildMenuItem(
                          key: settingsItemKey ?? const Key('home_profile_popover_settings'),
                          icon: Icons.settings_outlined,
                          label: isRtl ? 'الإعدادات' : 'Settings',
                          color: isDark ? AppColors.gold : AppColors.deepEmerald,
                          textColor: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                          onTap: onSettingsTap,
                        ),

                        Divider(
                          height: 1,
                          thickness: 1,
                          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                        ),

                        // Action 3: "تسجيل الخروج / Logout"
                        _buildMenuItem(
                          key: logoutItemKey ?? const Key('home_profile_popover_logout'),
                          icon: Icons.logout_rounded,
                          label: isRtl ? 'تسجيل الخروج' : 'Logout',
                          color: Colors.redAccent,
                          textColor: Colors.redAccent,
                          borderRadius: const BorderRadius.vertical(bottom: Radius.circular(16)),
                          onTap: onLogoutTap,
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildMenuItem({
    required Key key,
    required IconData icon,
    required String label,
    required Color color,
    required Color textColor,
    required VoidCallback onTap,
    BorderRadius? borderRadius,
  }) {
    return InkWell(
      key: key,
      onTap: onTap,
      borderRadius: borderRadius,
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
        child: Row(
          children: [
            Icon(icon, size: 19, color: color),
            const SizedBox(width: 12),
            Expanded(
              child: Text(
                label,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: TextStyle(
                  fontFamily: 'Cairo',
                  fontSize: 13.5,
                  fontWeight: FontWeight.w700,
                  color: textColor,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

/// Shared Anchored Notifications Popover Overlay
/// Reused by both HomeHeader and RepresentativeHeader with mutual exclusion.
class HajjkNotificationsPopoverOverlay extends StatelessWidget {
  final BuildContext hostContext;
  final LayerLink layerLink;
  final double headerBottom;
  final VoidCallback onClose;
  final Key? cardKey;
  final Key? viewMoreKey;

  const HajjkNotificationsPopoverOverlay({
    super.key,
    required this.hostContext,
    required this.layerLink,
    required this.headerBottom,
    required this.onClose,
    this.cardKey,
    this.viewMoreKey,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(hostContext);
    final isDark = theme.brightness == Brightness.dark;
    final isRtl = hostContext.isRtl;
    final screenWidth = MediaQuery.sizeOf(hostContext).width;
    final popoverWidth = min(320.0, screenWidth - 32.0);

    NotificationsProvider? notifProvider;
    try {
      notifProvider = hostContext.read<NotificationsProvider>();
    } catch (_) {}

    return CallbackShortcuts(
      bindings: {
        const SingleActivator(LogicalKeyboardKey.escape): onClose,
      },
      child: Focus(
        autofocus: true,
        child: Stack(
          children: [
            // Full screen backdrop below header to dismiss on click outside
            Positioned(
              top: headerBottom,
              left: 0,
              right: 0,
              bottom: 0,
              child: GestureDetector(
                behavior: HitTestBehavior.translucent,
                onTap: onClose,
                child: const SizedBox.expand(),
              ),
            ),

            // Backdrop on rest of header (logo / badge / avatar area)
            PositionedDirectional(
              top: 0,
              start: 0,
              end: 115,
              height: headerBottom,
              child: GestureDetector(
                behavior: HitTestBehavior.translucent,
                onTap: onClose,
                child: const SizedBox.expand(),
              ),
            ),

            // Anchored Notifications Menu
            PositionedDirectional(
              top: 0,
              end: 0,
              child: CompositedTransformFollower(
                link: layerLink,
                showWhenUnlinked: false,
                targetAnchor: isRtl ? Alignment.bottomLeft : Alignment.bottomRight,
                followerAnchor: isRtl ? Alignment.topLeft : Alignment.topRight,
                offset: const Offset(0, 8),
                child: Material(
                  color: Colors.transparent,
                  child: Container(
                    key: cardKey ?? const Key('home_notifications_popover_card'),
                    width: popoverWidth,
                    decoration: BoxDecoration(
                      color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(
                        color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                        width: 1.2,
                      ),
                      boxShadow: [
                        BoxShadow(
                          color: Colors.black.withValues(alpha: isDark ? 0.45 : 0.12),
                          blurRadius: 18,
                          offset: const Offset(0, 8),
                        ),
                      ],
                    ),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        // Header
                        Padding(
                          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                          child: Row(
                            children: [
                              Icon(
                                Icons.notifications_active_rounded,
                                size: 18,
                                color: isDark ? AppColors.gold : AppColors.deepEmerald,
                              ),
                              const SizedBox(width: 8),
                              Expanded(
                                child: Text(
                                  isRtl ? 'الإشعارات' : 'Notifications',
                                  style: TextStyle(
                                    fontFamily: 'Cairo',
                                    fontSize: 13.5,
                                    fontWeight: FontWeight.w800,
                                    color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                                  ),
                                ),
                              ),
                              if (notifProvider != null && notifProvider.unreadCount > 0)
                                Container(
                                  padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                  decoration: BoxDecoration(
                                    color: Colors.redAccent,
                                    borderRadius: BorderRadius.circular(10),
                                  ),
                                  child: Text(
                                    notifProvider.unreadBadgeText,
                                    style: const TextStyle(
                                      fontFamily: 'Cairo',
                                      fontSize: 10,
                                      fontWeight: FontWeight.w800,
                                      color: Colors.white,
                                    ),
                                  ),
                                ),
                            ],
                          ),
                        ),

                        Divider(
                          height: 1,
                          thickness: 1,
                          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                        ),

                        // Body: List of latest 5 notifications or Empty State
                        Builder(
                          builder: (context) {
                            final items = notifProvider?.items ?? const <NotificationModel>[];
                            final displayItems = items.take(5).toList();

                            if (displayItems.isEmpty) {
                              return Padding(
                                padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 24),
                                child: Column(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    Icon(
                                      Icons.notifications_none_rounded,
                                      size: 36,
                                      color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                                    ),
                                    const SizedBox(height: 8),
                                    Text(
                                      isRtl ? 'لا توجد إشعارات حالياً' : 'No notifications yet',
                                      style: TextStyle(
                                        fontFamily: 'Cairo',
                                        fontSize: 12,
                                        color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                                      ),
                                      textAlign: TextAlign.center,
                                    ),
                                  ],
                                ),
                              );
                            }

                            return ConstrainedBox(
                              constraints: const BoxConstraints(maxHeight: 280),
                              child: ListView.separated(
                                shrinkWrap: true,
                                padding: EdgeInsets.zero,
                                itemCount: displayItems.length,
                                separatorBuilder: (_, _) => Divider(
                                  height: 1,
                                  thickness: 1,
                                  color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                                ),
                                itemBuilder: (_, index) => _buildNotificationListItem(
                                  hostContext,
                                  displayItems[index],
                                  isDark,
                                  notifProvider,
                                ),
                              ),
                            );
                          },
                        ),

                        Divider(
                          height: 1,
                          thickness: 1,
                          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                        ),

                        // Bottom CTA: "عرض المزيد / View More"
                        InkWell(
                          key: viewMoreKey ?? const Key('home_notifications_popover_view_more'),
                          onTap: () {
                            onClose();
                            Navigator.of(hostContext).pushNamed(AppRoutes.notifications);
                          },
                          borderRadius: const BorderRadius.vertical(bottom: Radius.circular(16)),
                          child: Padding(
                            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                            child: Row(
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                Text(
                                  isRtl ? 'عرض المزيد' : 'View More',
                                  style: TextStyle(
                                    fontFamily: 'Cairo',
                                    fontSize: 12.5,
                                    fontWeight: FontWeight.w700,
                                    color: isDark ? AppColors.gold : AppColors.deepEmerald,
                                  ),
                                ),
                                const SizedBox(width: 6),
                                Icon(
                                  isRtl ? Icons.arrow_back_rounded : Icons.arrow_forward_rounded,
                                  size: 14,
                                  color: isDark ? AppColors.gold : AppColors.deepEmerald,
                                ),
                              ],
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildNotificationListItem(
    BuildContext context,
    NotificationModel item,
    bool isDark,
    NotificationsProvider? notifProvider,
  ) {
    final isRead = item.isRead;
    final (icon, iconBgColor, iconColor) = _resolveNotificationIcon(item.type, isDark);

    return InkWell(
      onTap: () async {
        onClose();
        if (!isRead && notifProvider != null) {
          await notifProvider.markAsRead(item.id);
        }
        if (context.mounted) {
          Navigator.of(context).pushNamed(AppRoutes.notifications);
        }
      },
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
        color: isRead
            ? Colors.transparent
            : (isDark
                ? AppColors.darkSurfaceSecondary.withValues(alpha: 0.6)
                : AppColors.warmCream.withValues(alpha: 0.5)),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Container(
              width: 32,
              height: 32,
              decoration: BoxDecoration(
                color: iconBgColor,
                shape: BoxShape.circle,
              ),
              child: Icon(icon, size: 16, color: iconColor),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          item.title,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                            fontFamily: 'Cairo',
                            fontSize: 12.5,
                            fontWeight: isRead ? FontWeight.w600 : FontWeight.w800,
                            color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                          ),
                        ),
                      ),
                      if (!isRead) ...[
                        const SizedBox(width: 4),
                        Container(
                          width: 6,
                          height: 6,
                          decoration: const BoxDecoration(
                            color: AppColors.gold,
                            shape: BoxShape.circle,
                          ),
                        ),
                      ],
                    ],
                  ),
                  const SizedBox(height: 2),
                  Text(
                    item.message,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      fontFamily: 'Cairo',
                      fontSize: 11,
                      color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                    ),
                  ),
                  const SizedBox(height: 3),
                  Text(
                    _formatTimestamp(context, item.createdAt),
                    style: TextStyle(
                      fontFamily: 'Cairo',
                      fontSize: 9.5,
                      color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  (IconData, Color, Color) _resolveNotificationIcon(String type, bool isDark) {
    switch (type) {
      case 'campaign_update':
      case 'campaign':
        return (Icons.campaign_rounded, AppColors.gold.withValues(alpha: 0.15), AppColors.gold);
      case 'reservation':
      case 'booking':
        return (
          Icons.confirmation_number_rounded,
          isDark ? AppColors.deepEmerald.withValues(alpha: 0.25) : AppColors.deepEmerald.withValues(alpha: 0.12),
          AppColors.deepEmerald,
        );
      case 'message':
      case 'contact':
        return (Icons.mail_rounded, Colors.blue.withValues(alpha: 0.15), Colors.blueAccent);
      case 'security':
      case 'auth':
        return (Icons.security_rounded, Colors.red.withValues(alpha: 0.15), Colors.redAccent);
      default:
        return (
          Icons.notifications_rounded,
          isDark ? AppColors.gold.withValues(alpha: 0.15) : AppColors.deepEmerald.withValues(alpha: 0.1),
          isDark ? AppColors.gold : AppColors.deepEmerald,
        );
    }
  }

  String _formatTimestamp(BuildContext context, DateTime dt) {
    final now = DateTime.now();
    final diff = now.difference(dt);

    if (diff.inMinutes < 1) {
      return context.isRtl ? 'الآن' : 'Just now';
    } else if (diff.inMinutes < 60) {
      final mins = diff.inMinutes;
      return context.isRtl ? 'منذ $mins دقيقة' : '${mins}m ago';
    } else if (diff.inHours < 24) {
      final hours = diff.inHours;
      return context.isRtl ? 'منذ $hours ساعة' : '${hours}h ago';
    } else if (diff.inDays < 7) {
      final days = diff.inDays;
      return context.isRtl ? 'منذ $days يوم' : '${days}d ago';
    } else {
      return '${dt.year}-${dt.month.toString().padLeft(2, '0')}-${dt.day.toString().padLeft(2, '0')}';
    }
  }
}
