import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/widgets/hajjk_network_image.dart';
import '../../data/models/representative_dashboard_model.dart';

/// Campaign Representative Campaign Card
/// Tailored specifically for representatives:
/// - Real campaign image / Hajjk placeholder with status badge overlay
/// - Campaign Name (max 2 lines), Season Year, Location, Price in strong emerald
/// - Compact emerald "عرض التفاصيل" button + 3-dot contextual menu (Edit, Preview, Share, Delete)
/// - STRICTLY NO pilgrim controls (NO favorites hearts, NO compare checkboxes)
class RepresentativeCampaignCard extends StatelessWidget {
  final RepresentativeCampaignItemModel campaign;
  final VoidCallback? onViewDetails;
  final VoidCallback? onEdit;
  final VoidCallback? onPreview;
  final VoidCallback? onShare;
  final VoidCallback? onDeleteDraft;

  const RepresentativeCampaignCard({
    super.key,
    required this.campaign,
    this.onViewDetails,
    this.onEdit,
    this.onPreview,
    this.onShare,
    this.onDeleteDraft,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final isRtl = context.isRtl;
    final langCode = Localizations.localeOf(context).languageCode;

    final formattedPrice = campaign.formattedPrice(isRtl);
    final title = campaign.localizedName(langCode);
    final seasonText = campaign.localizedSeason(isRtl);
    final categoryText = campaign.localizedCategory(isRtl);
    final locationText = campaign.location ?? (isRtl ? 'مكة المكرمة' : 'Makkah');

    return Container(
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
          width: 1,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.28 : 0.04),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      clipBehavior: Clip.antiAlias,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // 1. Top Image with Status Badge Overlay
          AspectRatio(
            aspectRatio: 1.55,
            child: Stack(
              fit: StackFit.expand,
              children: [
                _buildImage(isDark),
                // Status badge overlay
                PositionedDirectional(
                  top: 7,
                  start: 7,
                  child: _buildStatusBadge(isDark, isRtl),
                ),
              ],
            ),
          ),

          // 2. Card Content Area
          Expanded(
            child: Padding(
              padding: const EdgeInsets.fromLTRB(9, 7, 9, 8),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  // Upper Content: Title + Meta
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      // Campaign Title (max 2 lines)
                      Text(
                        title,
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          fontFamily: 'Cairo',
                          fontSize: 12.5,
                          fontWeight: FontWeight.w700,
                          height: 1.22,
                          color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                        ),
                      ),
                      const SizedBox(height: 3),

                      // Season & Location Row
                      Row(
                        children: [
                          Icon(
                            Icons.calendar_today_outlined,
                            size: 10.5,
                            color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                          ),
                          const SizedBox(width: 3.5),
                          Expanded(
                            child: Text(
                              seasonText,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: TextStyle(
                                fontFamily: 'Cairo',
                                fontSize: 10,
                                fontWeight: FontWeight.w500,
                                color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                              ),
                            ),
                          ),
                        ],
                      ),
                      if (categoryText != null && categoryText.isNotEmpty) ...[
                        const SizedBox(height: 1.5),
                        Row(
                          children: [
                            Icon(
                              Icons.category_outlined,
                              size: 10.5,
                              color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                            ),
                            const SizedBox(width: 3.5),
                            Expanded(
                              child: Text(
                                categoryText,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: TextStyle(
                                  fontFamily: 'Cairo',
                                  fontSize: 10,
                                  fontWeight: FontWeight.w600,
                                  color: isDark ? AppColors.gold : AppColors.deepEmerald,
                                ),
                              ),
                            ),
                          ],
                        ),
                      ],
                      const SizedBox(height: 1.5),
                      Row(
                        children: [
                          Icon(
                            Icons.location_on_outlined,
                            size: 10.5,
                            color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                          ),
                          const SizedBox(width: 3.5),
                          Expanded(
                            child: Text(
                              locationText,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: TextStyle(
                                fontFamily: 'Cairo',
                                fontSize: 10,
                                fontWeight: FontWeight.w500,
                                color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                              ),
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),

                  // Middle / Lower Content: Price & Actions
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      // Price
                      if (formattedPrice != null)
                        Text(
                          formattedPrice,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                            fontFamily: 'Cairo',
                            fontSize: 13,
                            fontWeight: FontWeight.w800,
                            color: isDark ? AppColors.gold : AppColors.deepEmerald,
                          ),
                        )
                      else
                        Text(
                          isRtl ? 'السعر قيد التحديد' : 'Price on request',
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                            fontFamily: 'Cairo',
                            fontSize: 10.5,
                            color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                          ),
                        ),
                      const SizedBox(height: 6),

                      // Bottom Actions: Compact Emerald View Details + 3-Dot Menu
                      Row(
                        children: [
                          // View Details Primary Action
                          Expanded(
                            child: SizedBox(
                              height: 30,
                              child: ElevatedButton(
                                onPressed: onViewDetails,
                                style: ElevatedButton.styleFrom(
                                  backgroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                                  foregroundColor: isDark ? AppColors.darkSurface : Colors.white,
                                  minimumSize: Size.zero,
                                  tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                                  padding: const EdgeInsets.symmetric(horizontal: 4),
                                  elevation: 0,
                                  shape: RoundedRectangleBorder(
                                    borderRadius: BorderRadius.circular(8),
                                  ),
                                ),
                                child: Text(
                                  isRtl ? 'عرض التفاصيل' : 'View Details',
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(
                                    fontFamily: 'Cairo',
                                    fontSize: 11,
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                              ),
                            ),
                          ),
                          const SizedBox(width: 4),

                          // Contextual 3-Dot Menu
                          SizedBox(
                            width: 28,
                            height: 30,
                            child: PopupMenuButton<String>(
                              padding: EdgeInsets.zero,
                              icon: Icon(
                                Icons.more_vert_rounded,
                                size: 18,
                                color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                              ),
                              color: isDark ? AppColors.darkSurface : Colors.white,
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(10),
                                side: BorderSide(
                                  color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                                ),
                              ),
                              onSelected: (value) {
                                switch (value) {
                                  case 'edit':
                                    onEdit?.call();
                                    break;
                                  case 'preview':
                                    onPreview?.call();
                                    break;
                                  case 'share':
                                    onShare?.call();
                                    break;
                                  case 'delete':
                                    onDeleteDraft?.call();
                                    break;
                                }
                              },
                              itemBuilder: (ctx) => [
                                if (campaign.canEdit)
                                  PopupMenuItem(
                                    value: 'edit',
                                    height: 36,
                                    child: Row(
                                      children: [
                                        Icon(
                                          Icons.edit_outlined,
                                          size: 16,
                                          color: isDark ? AppColors.gold : AppColors.deepEmerald,
                                        ),
                                        const SizedBox(width: 8),
                                        Text(
                                          isRtl ? 'تعديل الحملة' : 'Edit Campaign',
                                          style: const TextStyle(fontFamily: 'Cairo', fontSize: 11.5),
                                        ),
                                      ],
                                    ),
                                  ),
                                PopupMenuItem(
                                  value: 'preview',
                                  height: 36,
                                  child: Row(
                                    children: [
                                      Icon(
                                        Icons.visibility_outlined,
                                        size: 16,
                                        color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                                      ),
                                      const SizedBox(width: 8),
                                      Text(
                                        isRtl ? 'معاينة' : 'Preview',
                                        style: const TextStyle(fontFamily: 'Cairo', fontSize: 11.5),
                                      ),
                                    ],
                                  ),
                                ),
                                PopupMenuItem(
                                  value: 'share',
                                  height: 36,
                                  child: Row(
                                    children: [
                                      Icon(
                                        Icons.share_outlined,
                                        size: 16,
                                        color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                                      ),
                                      const SizedBox(width: 8),
                                      Text(
                                        isRtl ? 'نسخ الرابط' : 'Copy Link',
                                        style: const TextStyle(fontFamily: 'Cairo', fontSize: 11.5),
                                      ),
                                    ],
                                  ),
                                ),
                                if (campaign.canDelete)
                                  PopupMenuItem(
                                    value: 'delete',
                                    height: 36,
                                    child: Row(
                                      children: [
                                        const Icon(Icons.delete_outline_rounded, size: 16, color: Colors.redAccent),
                                        const SizedBox(width: 8),
                                        Text(
                                          isRtl ? 'حذف المسودة' : 'Delete Draft',
                                          style: const TextStyle(
                                            fontFamily: 'Cairo',
                                            fontSize: 11.5,
                                            color: Colors.redAccent,
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildImage(bool isDark) {
    return HajjkNetworkImage(
      imageUrl: campaign.imageUrl,
      fit: BoxFit.cover,
      fallbackWidget: _buildPlaceholder(isDark),
    );
  }

  Widget _buildPlaceholder(bool isDark) {
    return Container(
      decoration: BoxDecoration(
        gradient: LinearGradient(
          colors: isDark
              ? [const Color(0xFF1E293B), const Color(0xFF0F172A)]
              : [const Color(0xFF00382B), const Color(0xFF0D5C46)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
      ),
      child: Center(
        child: Opacity(
          opacity: 0.75,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Icon(
                Icons.mosque_rounded,
                size: 28,
                color: isDark ? AppColors.gold : const Color(0xFFD4AF37),
              ),
              const SizedBox(height: 4),
              Text(
                'HAJJK · حَجّك',
                style: TextStyle(
                  fontFamily: 'Cairo',
                  fontSize: 8.5,
                  letterSpacing: 1.2,
                  fontWeight: FontWeight.w700,
                  color: isDark ? AppColors.gold : const Color(0xFFD4AF37),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildStatusBadge(bool isDark, bool isRtl) {
    final status = campaign.normalizedStatus;
    Color bgColor;
    Color textColor;

    switch (status) {
      case 'published':
        bgColor = const Color(0xFF047857); // Emerald 700
        textColor = Colors.white;
        break;
      case 'under_review':
        bgColor = const Color(0xFFD97706); // Amber 600
        textColor = Colors.white;
        break;
      case 'changes_requested':
        bgColor = const Color(0xFFDC2626); // Red 600
        textColor = Colors.white;
        break;
      case 'draft':
        bgColor = isDark ? const Color(0xFF475569) : const Color(0xFF64748B); // Slate
        textColor = Colors.white;
        break;
      case 'rejected':
        bgColor = const Color(0xFFB91C1C); // Red 700
        textColor = Colors.white;
        break;
      default:
        bgColor = const Color(0xFF4B5563);
        textColor = Colors.white;
    }

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 6.5, vertical: 2.5),
      decoration: BoxDecoration(
        color: bgColor.withValues(alpha: 0.95),
        borderRadius: BorderRadius.circular(6),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.25),
            blurRadius: 4,
            offset: const Offset(0, 1),
          ),
        ],
      ),
      child: Text(
        campaign.localizedStatus(isRtl),
        style: TextStyle(
          fontFamily: 'Cairo',
          fontSize: 9.5,
          fontWeight: FontWeight.w700,
          color: textColor,
        ),
      ),
    );
  }
}
