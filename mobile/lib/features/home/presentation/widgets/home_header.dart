import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/widgets/hajjk_brand_logo.dart';
import '../../../../core/widgets/hajjk_header_popovers.dart';
import '../../../../core/widgets/hajjk_network_image.dart';
import '../../../auth/presentation/controllers/auth_provider.dart';
import '../../../notifications/presentation/controllers/notifications_provider.dart';

/// Home Header Component
/// Displays brand mark, live season badge from /api/v1/meta/config,
/// notifications bell with anchored popover, and avatar-only profile control with popover.
class HomeHeader extends StatefulWidget {
  final String seasonBadge;
  final AuthProvider authProvider;

  const HomeHeader({
    super.key,
    required this.seasonBadge,
    required this.authProvider,
  });

  @override
  State<HomeHeader> createState() => _HomeHeaderState();
}

class _HomeHeaderState extends State<HomeHeader> {
  final LayerLink _profileLayerLink = LayerLink();
  final LayerLink _notificationLayerLink = LayerLink();

  OverlayEntry? _profileOverlayEntry;
  OverlayEntry? _notificationOverlayEntry;

  @override
  void dispose() {
    _closeAllPopovers();
    super.dispose();
  }

  void _closeProfilePopover() {
    _profileOverlayEntry?.remove();
    _profileOverlayEntry = null;
  }

  void _closeNotificationPopover() {
    _notificationOverlayEntry?.remove();
    _notificationOverlayEntry = null;
  }

  void _closeAllPopovers() {
    _closeProfilePopover();
    _closeNotificationPopover();
  }

  void _toggleProfilePopover() {
    if (_profileOverlayEntry != null) {
      _closeProfilePopover();
      return;
    }
    _closeNotificationPopover();

    final overlay = Overlay.maybeOf(context);
    if (overlay == null) return;

    _profileOverlayEntry = OverlayEntry(
      builder: (ctx) => _buildProfileOverlay(ctx),
    );
    overlay.insert(_profileOverlayEntry!);
  }

  void _toggleNotificationPopover() {
    if (_notificationOverlayEntry != null) {
      _closeNotificationPopover();
      return;
    }
    _closeProfilePopover();

    final overlay = Overlay.maybeOf(context);
    if (overlay == null) return;

    _notificationOverlayEntry = OverlayEntry(
      builder: (ctx) => _buildNotificationOverlay(ctx),
    );
    overlay.insert(_notificationOverlayEntry!);
  }

  double _getHeaderBottom() {
    final renderBox = context.findRenderObject() as RenderBox?;
    if (renderBox != null && renderBox.hasSize) {
      return renderBox.localToGlobal(Offset.zero).dy + renderBox.size.height;
    }
    return 64.0;
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final user = widget.authProvider.currentUser;

    final screenWidth = MediaQuery.sizeOf(context).width;
    final isCompact = screenWidth <= 360;

    return Padding(
      padding: EdgeInsets.symmetric(
        horizontal: isCompact ? 10.0 : 16.0,
        vertical: isCompact ? 6.0 : 8.0,
      ),
      child: Row(
        children: [
          // 1. Canonical Shared Brand Identity / Logo Mark
          HajjkBrandLogo(
            isCompact: isCompact,
            badgeSize: isCompact ? 32 : 38,
          ),

          const SizedBox(width: 4),

          // 2. Canonical Season Badge (Retrieved exclusively from backend /api/v1/meta/config)
          Expanded(
            child: widget.seasonBadge.isNotEmpty
                ? Align(
                    alignment: AlignmentDirectional.centerEnd,
                    child: Container(
                      constraints: BoxConstraints(maxWidth: isCompact ? 115 : 180),
                      padding: EdgeInsets.symmetric(
                        horizontal: isCompact ? 6 : 10,
                        vertical: isCompact ? 3 : 4,
                      ),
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
                          Icon(
                            Icons.stars_rounded,
                            size: isCompact ? 11 : 13,
                            color: AppColors.gold,
                          ),
                          const SizedBox(width: 3),
                          Flexible(
                            child: Text(
                              widget.seasonBadge,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: TextStyle(
                                fontFamily: 'Cairo',
                                fontSize: isCompact ? 9.5 : 11,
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

          // 3. Pilgrim Notifications Bell Action with Anchored LayerLink
          CompositedTransformTarget(
            link: _notificationLayerLink,
            child: _buildNotificationBell(context, isDark, widget.authProvider.isAuthenticated),
          ),

          const SizedBox(width: 2),

          // 4. User Account / Profile Avatar Action with Anchored LayerLink
          // Renders ONLY circular avatar when authenticated (no name, chevron, or role text)
          CompositedTransformTarget(
            link: _profileLayerLink,
            child: IconButton(
              key: const Key('home_header_avatar_button'),
              visualDensity: isCompact ? VisualDensity.compact : VisualDensity.standard,
              constraints: isCompact ? const BoxConstraints(minWidth: 36, minHeight: 36) : null,
              padding: isCompact ? const EdgeInsets.all(4) : const EdgeInsets.all(8),
              onPressed: () {
                if (widget.authProvider.isAuthenticated) {
                  _toggleProfilePopover();
                } else {
                  Navigator.of(context).pushNamed(AppRoutes.login);
                }
              },
              icon: widget.authProvider.isAuthenticated
                  ? Container(
                      width: isCompact ? 28 : 32,
                      height: isCompact ? 28 : 32,
                      decoration: BoxDecoration(
                        shape: BoxShape.circle,
                        color: isDark
                            ? AppColors.gold.withValues(alpha: 0.2)
                            : AppColors.deepEmerald.withValues(alpha: 0.1),
                      ),
                      child: HajjkNetworkImage(
                        imageUrl: user?.resolvedAvatarUrl,
                        width: isCompact ? 28 : 32,
                        height: isCompact ? 28 : 32,
                        fit: BoxFit.cover,
                        isCircle: true,
                        fallbackWidget: Center(
                          child: Text(
                            user != null && user.fullName.isNotEmpty
                                ? user.fullName.characters.first.toUpperCase()
                                : 'U',
                            style: TextStyle(
                              fontFamily: 'Cairo',
                              fontWeight: FontWeight.w700,
                              fontSize: isCompact ? 12 : 14,
                              color: isDark ? AppColors.gold : AppColors.deepEmerald,
                            ),
                          ),
                        ),
                      ),
                    )
                  : Container(
                      width: isCompact ? 28 : 32,
                      height: isCompact ? 28 : 32,
                      decoration: BoxDecoration(
                        shape: BoxShape.circle,
                        border: Border.all(
                          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                          width: 1.2,
                        ),
                      ),
                      child: Icon(
                        Icons.person_outline_rounded,
                        size: isCompact ? 16 : 19,
                        color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                      ),
                    ),
              tooltip: widget.authProvider.isAuthenticated
                  ? context.tr('nav.account')
                  : context.tr('nav.login'),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildNotificationBell(BuildContext context, bool isDark, bool isAuthenticated) {
    NotificationsProvider? notifProvider;
    try {
      notifProvider = context.watch<NotificationsProvider>();
    } catch (_) {
      // Non-blocking fallback for widget tests without NotificationsProvider
    }
    final unreadCount = notifProvider?.unreadCount ?? 0;
    final badgeText = notifProvider?.unreadBadgeText ?? '';

    return Stack(
      alignment: Alignment.center,
      clipBehavior: Clip.none,
      children: [
        IconButton(
          key: const Key('home_header_notification_button'),
          onPressed: () {
            if (isAuthenticated) {
              _toggleNotificationPopover();
            } else {
              Navigator.of(context).pushNamed(AppRoutes.login);
            }
          },
          icon: Icon(
            unreadCount > 0
                ? Icons.notifications_active_rounded
                : Icons.notifications_none_rounded,
            size: 22,
            color: unreadCount > 0
                ? (isDark ? AppColors.gold : AppColors.deepEmerald)
                : (isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary),
          ),
          tooltip: context.tr('notifications.title'),
        ),
        if (unreadCount > 0)
          PositionedDirectional(
            top: 4,
            end: 4,
            child: IgnorePointer(
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 4.5, vertical: 1.5),
                constraints: const BoxConstraints(minWidth: 16, minHeight: 16),
                decoration: BoxDecoration(
                  color: Colors.redAccent,
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(
                    color: isDark ? AppColors.darkBackground : AppColors.lightBackground,
                    width: 1.2,
                  ),
                ),
                child: Center(
                  child: Text(
                    badgeText,
                    style: const TextStyle(
                      fontFamily: 'Cairo',
                      fontSize: 9.0,
                      fontWeight: FontWeight.w800,
                      color: Colors.white,
                      height: 1.0,
                    ),
                  ),
                ),
              ),
            ),
          ),
      ],
    );
  }

  // -------------------------------------------------------------
  // PROFILE POPOVER OVERLAY
  // -------------------------------------------------------------
  Widget _buildProfileOverlay(BuildContext overlayContext) {
    return HajjkProfilePopoverOverlay(
      hostContext: context,
      layerLink: _profileLayerLink,
      headerBottom: _getHeaderBottom(),
      user: widget.authProvider.currentUser,
      onClose: _closeProfilePopover,
      onProfileTap: () {
        _closeProfilePopover();
        if (ModalRoute.of(context)?.settings.name != AppRoutes.profile) {
          Navigator.of(context).pushNamed(AppRoutes.profile);
        }
      },
      onSettingsTap: () {
        _closeProfilePopover();
        Navigator.of(context).pushNamed(AppRoutes.settings);
      },
      onLogoutTap: () async {
        _closeProfilePopover();
        await widget.authProvider.logout();
      },
    );
  }

  // -------------------------------------------------------------
  // NOTIFICATIONS POPOVER OVERLAY
  // -------------------------------------------------------------
  Widget _buildNotificationOverlay(BuildContext overlayContext) {
    return HajjkNotificationsPopoverOverlay(
      hostContext: context,
      layerLink: _notificationLayerLink,
      headerBottom: _getHeaderBottom(),
      onClose: _closeNotificationPopover,
    );
  }
}
