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

/// Campaign Representative Global Header
/// Features Hajjk branding, season badge, notification bell with anchored popover,
/// and circular avatar triggering the anchored Pilgrim-style profile popover.
/// Mutually excludes profile & notification popovers.
class RepresentativeHeader extends StatefulWidget {
  final String? seasonBadge;
  final AuthProvider authProvider;
  final int alertCount;

  const RepresentativeHeader({
    super.key,
    this.seasonBadge,
    required this.authProvider,
    this.alertCount = 0,
  });

  @override
  State<RepresentativeHeader> createState() => _RepresentativeHeaderState();
}

class _RepresentativeHeaderState extends State<RepresentativeHeader> {
  final LayerLink _profileLayerLink = LayerLink();
  final LayerLink _notificationLayerLink = LayerLink();

  OverlayEntry? _profileOverlayEntry;
  OverlayEntry? _notificationOverlayEntry;

  bool get _hasOpenPopover =>
      _profileOverlayEntry != null || _notificationOverlayEntry != null;

  @override
  void dispose() {
    _closeAllPopovers(notify: false);
    super.dispose();
  }

  void _closeProfilePopover({bool notify = true}) {
    if (_profileOverlayEntry != null) {
      _profileOverlayEntry!.remove();
      _profileOverlayEntry = null;
      if (notify && mounted) setState(() {});
    }
  }

  void _closeNotificationPopover({bool notify = true}) {
    if (_notificationOverlayEntry != null) {
      _notificationOverlayEntry!.remove();
      _notificationOverlayEntry = null;
      if (notify && mounted) setState(() {});
    }
  }

  void _closeAllPopovers({bool notify = true}) {
    _closeProfilePopover(notify: false);
    _closeNotificationPopover(notify: false);
    if (notify && mounted) setState(() {});
  }

  void _toggleProfilePopover() {
    if (_profileOverlayEntry != null) {
      _closeProfilePopover();
      return;
    }
    _closeNotificationPopover(notify: false);

    final overlay = Overlay.maybeOf(context);
    if (overlay == null) return;

    _profileOverlayEntry = OverlayEntry(
      builder: (ctx) => _buildProfileOverlay(ctx),
    );
    overlay.insert(_profileOverlayEntry!);
    if (mounted) setState(() {});
  }

  void _toggleNotificationPopover() {
    if (_notificationOverlayEntry != null) {
      _closeNotificationPopover();
      return;
    }
    _closeProfilePopover(notify: false);

    final overlay = Overlay.maybeOf(context);
    if (overlay == null) return;

    _notificationOverlayEntry = OverlayEntry(
      builder: (ctx) => _buildNotificationOverlay(ctx),
    );
    overlay.insert(_notificationOverlayEntry!);
    if (mounted) setState(() {});
  }

  double _getHeaderBottom() {
    final renderBox = context.findRenderObject() as RenderBox?;
    if (renderBox != null && renderBox.hasSize) {
      return renderBox.localToGlobal(Offset.zero).dy + renderBox.size.height;
    }
    return 64.0;
  }

  Widget _buildProfileOverlay(BuildContext overlayContext) {
    final user = widget.authProvider.currentUser;
    final isRtl = context.isRtl;
    final String? roleBadge = (user != null && user.isApprovedRepresentative)
        ? (isRtl ? 'ممثل حملة معتمد' : 'Approved Representative')
        : null;

    return HajjkProfilePopoverOverlay(
      hostContext: context,
      layerLink: _profileLayerLink,
      headerBottom: _getHeaderBottom(),
      user: user,
      showUserSummary: true,
      roleBadgeText: roleBadge,
      cardKey: const Key('rep_profile_popover_card'),
      avatarKey: const Key('rep_profile_popover_avatar'),
      profileItemKey: const Key('rep_profile_popover_my_profile'),
      settingsItemKey: const Key('rep_profile_popover_settings'),
      logoutItemKey: const Key('rep_profile_popover_logout'),
      onClose: () => _closeProfilePopover(),
      onProfileTap: () {
        _closeProfilePopover();
        if (ModalRoute.of(context)?.settings.name != AppRoutes.representativeAccount) {
          Navigator.of(context).pushReplacementNamed(AppRoutes.representativeAccount);
        }
      },
      onSettingsTap: () {
        _closeProfilePopover();
        Navigator.of(context).pushNamed(AppRoutes.settings);
      },
      onLogoutTap: () async {
        _closeProfilePopover();
        await widget.authProvider.logout();
        if (mounted) {
          Navigator.of(context).pushNamedAndRemoveUntil(
            AppRoutes.login,
            (route) => false,
          );
        }
      },
    );
  }

  Widget _buildNotificationOverlay(BuildContext overlayContext) {
    return HajjkNotificationsPopoverOverlay(
      hostContext: context,
      layerLink: _notificationLayerLink,
      headerBottom: _getHeaderBottom(),
      onClose: () => _closeNotificationPopover(),
      cardKey: const Key('rep_notifications_popover_card'),
      viewMoreKey: const Key('rep_notifications_popover_view_more'),
    );
  }

  Widget _buildAvatarWidget({required double size, required bool isDark}) {
    final user = widget.authProvider.currentUser;
    final avatarUrl = user?.resolvedAvatarUrl;

    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        color: isDark
            ? AppColors.gold.withValues(alpha: 0.2)
            : AppColors.deepEmerald.withValues(alpha: 0.1),
      ),
      child: HajjkNetworkImage(
        imageUrl: avatarUrl,
        width: size,
        height: size,
        fit: BoxFit.cover,
        isCircle: true,
        fallbackWidget: Center(
          child: Text(
            user != null && user.fullName.isNotEmpty
                ? user.fullName.characters.first.toUpperCase()
                : 'م',
            style: TextStyle(
              fontFamily: 'Cairo',
              fontWeight: FontWeight.w700,
              fontSize: size * 0.44,
              color: isDark ? AppColors.gold : AppColors.deepEmerald,
            ),
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final isRtl = context.isRtl;
    final screenWidth = MediaQuery.sizeOf(context).width;
    final isCompact = screenWidth <= 360;
    final displaySeason = widget.seasonBadge ??
        (isRtl ? 'موسم حج 1448هـ - 2027م' : 'Hajj Season 1448H - 2027G');

    NotificationsProvider? notifProvider;
    try {
      notifProvider = context.watch<NotificationsProvider>();
    } catch (_) {}

    final int effectiveAlertCount =
        notifProvider != null && notifProvider.unreadCount > 0
            ? notifProvider.unreadCount
            : widget.alertCount;

    return PopScope(
      canPop: !_hasOpenPopover,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop) {
          _closeAllPopovers();
        }
      },
      child: Container(
        padding: EdgeInsets.symmetric(
          horizontal: isCompact ? 10.0 : 16.0,
          vertical: isCompact ? 6.0 : 8.0,
        ),
        decoration: BoxDecoration(
          color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
          border: Border(
            bottom: BorderSide(
              color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
              width: 1,
            ),
          ),
        ),
        child: Row(
          children: [
            // 1. Canonical Shared Branding: Emblem/Logo + Name
            HajjkBrandLogo(
              isCompact: isCompact,
              badgeSize: isCompact ? 32 : 36,
              titleColor: isDark ? AppColors.gold : AppColors.deepEmerald,
              titleFontSize: isCompact ? 16 : 18,
            ),

            const SizedBox(width: 6),

            // 2. Canonical Season Badge
            Expanded(
              child: Align(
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
                          displaySeason,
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
              ),
            ),

            const SizedBox(width: 4),

            // 3. Notification Bell with Anchored LayerLink
            CompositedTransformTarget(
              link: _notificationLayerLink,
              child: Stack(
                alignment: Alignment.center,
                clipBehavior: Clip.none,
                children: [
                  IconButton(
                    key: const Key('rep_notification_bell'),
                    icon: Icon(
                      effectiveAlertCount > 0
                          ? Icons.notifications_active_rounded
                          : Icons.notifications_none_rounded,
                      size: 22,
                    ),
                    color: effectiveAlertCount > 0
                        ? (isDark ? AppColors.gold : AppColors.deepEmerald)
                        : (isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary),
                    onPressed: _toggleNotificationPopover,
                    visualDensity: isCompact ? VisualDensity.compact : VisualDensity.standard,
                    padding: isCompact ? const EdgeInsets.all(4) : const EdgeInsets.all(6),
                    constraints: const BoxConstraints(),
                    tooltip: context.tr('notifications.title'),
                  ),
                  if (effectiveAlertCount > 0)
                    PositionedDirectional(
                      top: 2,
                      end: 2,
                      child: IgnorePointer(
                        child: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 1.5),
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
                              effectiveAlertCount > 9 ? '9+' : effectiveAlertCount.toString(),
                              style: const TextStyle(
                                fontFamily: 'Cairo',
                                fontSize: 9,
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
              ),
            ),

            const SizedBox(width: 2),

            // 4. Circular Profile Avatar Trigger with Anchored LayerLink
            CompositedTransformTarget(
              link: _profileLayerLink,
              child: IconButton(
                key: const Key('rep_header_avatar_button'),
                visualDensity: isCompact ? VisualDensity.compact : VisualDensity.standard,
                constraints: isCompact ? const BoxConstraints(minWidth: 36, minHeight: 36) : null,
                padding: isCompact ? const EdgeInsets.all(4) : const EdgeInsets.all(6),
                onPressed: _toggleProfilePopover,
                icon: _buildAvatarWidget(size: isCompact ? 28 : 32, isDark: isDark),
                tooltip: isRtl ? 'الحساب' : 'Account',
              ),
            ),
          ],
        ),
      ),
    );
  }
}
