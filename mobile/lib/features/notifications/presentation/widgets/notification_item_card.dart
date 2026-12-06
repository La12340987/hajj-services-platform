import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/theme/app_colors.dart';
import '../../data/models/notification_model.dart';

class NotificationItemCard extends StatelessWidget {
  final NotificationModel notification;
  final VoidCallback onTap;

  const NotificationItemCard({
    super.key,
    required this.notification,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final isRead = notification.isRead;

    final (icon, iconBgColor, iconColor) = _resolveIcon(notification.type, isDark);

    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      decoration: BoxDecoration(
        color: isRead
            ? (isDark ? AppColors.darkSurface : AppColors.lightSurface)
            : (isDark
                ? AppColors.darkSurfaceSecondary.withValues(alpha: 0.85)
                : AppColors.warmCream.withValues(alpha: 0.65)),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: isRead
              ? (isDark ? AppColors.darkBorder : AppColors.lightBorder)
              : (isDark ? AppColors.gold.withValues(alpha: 0.5) : AppColors.deepEmerald.withValues(alpha: 0.4)),
          width: isRead ? 1 : 1.4,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.2 : 0.04),
            blurRadius: 6,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(14),
          child: Padding(
            padding: const EdgeInsets.all(14),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // Type Icon Container
                Container(
                  width: 42,
                  height: 42,
                  decoration: BoxDecoration(
                    color: iconBgColor,
                    shape: BoxShape.circle,
                  ),
                  child: Icon(
                    icon,
                    size: 20,
                    color: iconColor,
                  ),
                ),

                const SizedBox(width: 12),

                // Content
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        crossAxisAlignment: CrossAxisAlignment.center,
                        children: [
                          Expanded(
                            child: Text(
                              notification.title,
                              style: TextStyle(
                                fontFamily: 'Cairo',
                                fontSize: 13.5,
                                fontWeight: isRead ? FontWeight.w600 : FontWeight.w800,
                                color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                              ),
                            ),
                          ),
                          if (!isRead) ...[
                            const SizedBox(width: 6),
                            Container(
                              width: 8,
                              height: 8,
                              decoration: const BoxDecoration(
                                color: AppColors.gold,
                                shape: BoxShape.circle,
                              ),
                            ),
                          ],
                        ],
                      ),
                      const SizedBox(height: 4),
                      Text(
                        notification.message,
                        style: TextStyle(
                          fontFamily: 'Cairo',
                          fontSize: 12,
                          height: 1.4,
                          fontWeight: FontWeight.normal,
                          color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                        ),
                      ),
                      const SizedBox(height: 6),
                      Text(
                        _formatTimestamp(context, notification.createdAt),
                        style: TextStyle(
                          fontFamily: 'Cairo',
                          fontSize: 10.5,
                          color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  (IconData, Color, Color) _resolveIcon(String type, bool isDark) {
    switch (type) {
      case 'campaign_update':
      case 'campaign':
        return (
          Icons.campaign_rounded,
          isDark ? AppColors.gold.withValues(alpha: 0.15) : AppColors.gold.withValues(alpha: 0.15),
          AppColors.gold,
        );
      case 'reservation':
      case 'booking':
        return (
          Icons.confirmation_number_rounded,
          isDark ? AppColors.deepEmerald.withValues(alpha: 0.25) : AppColors.deepEmerald.withValues(alpha: 0.12),
          AppColors.deepEmerald,
        );
      case 'message':
      case 'contact':
        return (
          Icons.mail_rounded,
          isDark ? Colors.blue.withValues(alpha: 0.2) : Colors.blue.withValues(alpha: 0.12),
          Colors.blueAccent,
        );
      case 'security':
      case 'auth':
        return (
          Icons.security_rounded,
          isDark ? Colors.red.withValues(alpha: 0.2) : Colors.red.withValues(alpha: 0.12),
          Colors.redAccent,
        );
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

