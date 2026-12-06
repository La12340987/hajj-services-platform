import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/routes/app_routes.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/responsive/responsive_layout.dart';
import '../../../../core/widgets/hajjk_error_widget.dart';
import '../../../../core/widgets/hajjk_loader.dart';
import '../../../auth/presentation/controllers/auth_provider.dart';
import '../controllers/notifications_provider.dart';
import '../widgets/notification_item_card.dart';

class NotificationsScreen extends StatefulWidget {
  const NotificationsScreen({super.key});

  @override
  State<NotificationsScreen> createState() => _NotificationsScreenState();
}

class _NotificationsScreenState extends State<NotificationsScreen> {
  final ScrollController _scrollController = ScrollController();

  @override
  void initState() {
    super.initState();
    _scrollController.addListener(_onScroll);

    WidgetsBinding.instance.addPostFrameCallback((_) {
      final authProvider = context.read<AuthProvider>();
      final notifProvider = context.read<NotificationsProvider>();
      if (authProvider.isAuthenticated && !notifProvider.isInitialized) {
        notifProvider.init(isAuthenticated: true);
      }
    });
  }

  @override
  void dispose() {
    _scrollController.removeListener(_onScroll);
    _scrollController.dispose();
    super.dispose();
  }

  void _onScroll() {
    if (!_scrollController.hasClients) return;
    if (_scrollController.position.maxScrollExtent > 0 &&
        _scrollController.position.pixels >= _scrollController.position.maxScrollExtent - 200) {
      context.read<NotificationsProvider>().loadMore();
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final authProvider = context.watch<AuthProvider>();
    final notifProvider = context.watch<NotificationsProvider>();
    final horizontalPad = ResponsiveBreakpoints.horizontalPadding(context);

    return Scaffold(
      backgroundColor: isDark ? AppColors.darkBackground : AppColors.lightBackground,
      appBar: AppBar(
        title: Text(
          context.tr('notifications.title'),
          style: const TextStyle(
            fontFamily: 'Cairo',
            fontWeight: FontWeight.w800,
            fontSize: 18,
          ),
        ),
        centerTitle: true,
        actions: [
          if (authProvider.isAuthenticated && notifProvider.unreadCount > 0)
            TextButton(
              onPressed: () => notifProvider.markAllAsRead(),
              child: Text(
                context.tr('notifications.mark_all_read'),
                style: TextStyle(
                  fontFamily: 'Cairo',
                  fontSize: 12,
                  fontWeight: FontWeight.w700,
                  color: isDark ? AppColors.gold : AppColors.deepEmerald,
                ),
              ),
            ),
        ],
      ),
      body: !authProvider.isAuthenticated
          ? _buildUnauthenticatedState(context, isDark)
          : SafeArea(
              child: Column(
                children: [
                  // Filter Chips (All, Unread, Read)
                  _buildFilterBar(context, notifProvider, isDark, horizontalPad),

                  // Notifications List
                  Expanded(
                    child: notifProvider.isLoading
                        ? const Center(child: HajjkLoader())
                        : notifProvider.hasError
                            ? Center(
                                child: HajjkErrorWidget(
                                  message: context.tr(notifProvider.errorTranslationKey!),
                                  onRetry: () => notifProvider.loadNotifications(),
                                ),
                              )
                            : notifProvider.isEmpty
                                ? _buildEmptyState(context, isDark)
                                : RefreshIndicator(
                                    onRefresh: () => notifProvider.loadNotifications(isRefresh: true),
                                    child: ListView.builder(
                                      controller: _scrollController,
                                      physics: const AlwaysScrollableScrollPhysics(),
                                      padding: EdgeInsets.symmetric(
                                        horizontal: horizontalPad,
                                        vertical: 12,
                                      ),
                                      itemCount: notifProvider.items.length + (notifProvider.hasMore ? 1 : 0),
                                      itemBuilder: (context, index) {
                                        if (index >= notifProvider.items.length) {
                                          return const Padding(
                                            padding: EdgeInsets.symmetric(vertical: 16),
                                            child: Center(
                                              child: SizedBox(
                                                width: 24,
                                                height: 24,
                                                child: CircularProgressIndicator(strokeWidth: 2),
                                              ),
                                            ),
                                          );
                                        }

                                        final item = notifProvider.items[index];
                                        return NotificationItemCard(
                                          notification: item,
                                          onTap: () {
                                            if (!item.isRead) {
                                              notifProvider.markAsRead(item.id);
                                            }
                                          },
                                        );
                                      },
                                    ),
                                  ),
                  ),
                ],
              ),
            ),
    );
  }

  Widget _buildFilterBar(
    BuildContext context,
    NotificationsProvider provider,
    bool isDark,
    double horizontalPad,
  ) {
    final filters = [
      ('all', context.tr('notifications.filter_all')),
      ('unread', context.tr('notifications.filter_unread')),
      ('read', context.tr('notifications.filter_read')),
    ];

    return Container(
      padding: EdgeInsets.symmetric(horizontal: horizontalPad, vertical: 8),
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
        children: filters.map((f) {
          final isSelected = provider.statusFilter == f.$1;
          return Padding(
            padding: const EdgeInsetsDirectional.only(end: 8),
            child: ChoiceChip(
              label: Text(f.$2),
              selected: isSelected,
              onSelected: (_) => provider.setFilter(f.$1),
              selectedColor: isDark ? AppColors.gold : AppColors.deepEmerald,
              backgroundColor: isDark ? AppColors.darkSurfaceSecondary : AppColors.lightSurfaceSecondary,
              labelStyle: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 12,
                fontWeight: isSelected ? FontWeight.w700 : FontWeight.w500,
                color: isSelected
                    ? Colors.white
                    : (isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary),
              ),
              side: BorderSide(
                color: isSelected
                    ? (isDark ? AppColors.gold : AppColors.deepEmerald)
                    : (isDark ? AppColors.darkBorder : AppColors.lightBorder),
                width: 1,
              ),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(20),
              ),
            ),
          );
        }).toList(),
      ),
    );
  }

  Widget _buildEmptyState(BuildContext context, bool isDark) {
    return Center(
      child: SingleChildScrollView(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Container(
              width: 80,
              height: 80,
              decoration: BoxDecoration(
                color: isDark ? AppColors.darkSurfaceSecondary : AppColors.warmCream,
                shape: BoxShape.circle,
              ),
              child: Icon(
                Icons.notifications_none_rounded,
                size: 40,
                color: isDark ? AppColors.gold : AppColors.deepEmerald,
              ),
            ),
            const SizedBox(height: 16),
            Text(
              context.tr('notifications.no_notifications'),
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 16,
                fontWeight: FontWeight.w700,
                color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
              ),
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: 6),
            Text(
              context.tr('notifications.no_notifications_desc'),
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 12,
                color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
              ),
              textAlign: TextAlign.center,
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildUnauthenticatedState(BuildContext context, bool isDark) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24.0),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Container(
              width: 80,
              height: 80,
              decoration: BoxDecoration(
                color: isDark ? AppColors.darkSurfaceSecondary : AppColors.warmCream,
                shape: BoxShape.circle,
              ),
              child: const Icon(
                Icons.lock_outline_rounded,
                size: 40,
                color: AppColors.gold,
              ),
            ),
            const SizedBox(height: 16),
            Text(
              context.tr('notifications.title'),
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 18,
                fontWeight: FontWeight.w800,
                color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
              ),
            ),
            const SizedBox(height: 8),
            Text(
              context.tr('home.auth_required_favorites'),
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 13,
                color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
              ),
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: 20),
            ElevatedButton(
              onPressed: () async {
                final nav = Navigator.of(context);
                final authProvider = context.read<AuthProvider>();
                final notifProvider = context.read<NotificationsProvider>();
                await nav.pushNamed(AppRoutes.login);
                if (authProvider.isAuthenticated) {
                  notifProvider.init(isAuthenticated: true);
                }
              },
              style: ElevatedButton.styleFrom(
                backgroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                foregroundColor: Colors.white,
                padding: const EdgeInsets.symmetric(horizontal: 32, vertical: 12),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
              ),
              child: Text(
                context.tr('nav.login'),
                style: const TextStyle(
                  fontFamily: 'Cairo',
                  fontWeight: FontWeight.w700,
                  fontSize: 14,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
