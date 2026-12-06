import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/widgets/hajjk_network_image.dart';
import '../../data/models/representative_dashboard_model.dart';

/// Campaign Representative — Review Workflow Card
/// Follows the exact visual structure of My Campaigns cards, tailored for review tracking:
/// - Top campaign image (`BoxFit.cover`, AspectRatio 1.55) with status badge overlay
/// - Campaign Name (max 2 lines), Season, Location (when available), Price in strong emerald
/// - Concise `ملاحظات المراجعة متاحة` trigger when real admin review notes exist
/// - Compact emerald `عرض التفاصيل` CTA
/// - Additional `استكمال التعديلات` action when status is `changes_requested`
/// - STRICTLY NO pilgrim controls (NO favorites, NO compare)
class RepresentativeReviewCard extends StatelessWidget {
  final RepresentativeCampaignItemModel campaign;
  final VoidCallback? onViewDetails;
  final VoidCallback? onContinueEditing;
  final VoidCallback? onViewReviewNotes;

  const RepresentativeReviewCard({
    super.key,
    required this.campaign,
    this.onViewDetails,
    this.onContinueEditing,
    this.onViewReviewNotes,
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
    final locationText = campaign.location?.trim();
    final isChangesRequested = campaign.rawStatus == 'changes_requested';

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
          // A. Image at Top + B. Review Status Badge Overlay
          AspectRatio(
            aspectRatio: 1.55,
            child: Stack(
              fit: StackFit.expand,
              children: [
                _buildImage(isDark),
                PositionedDirectional(
                  top: 7,
                  start: 7,
                  child: _buildStatusBadge(isDark, isRtl),
                ),
              ],
            ),
          ),

          // C. Center Content + D. Bottom Actions
          Expanded(
            child: Padding(
              padding: const EdgeInsets.fromLTRB(9, 7, 9, 8),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  // Upper Content: Title, Season, Location, Review Notes Preview
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      // Campaign Name (max 2 lines)
                      Text(
                        title,
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          fontFamily: 'Cairo',
                          fontSize: 12,
                          fontWeight: FontWeight.w700,
                          height: 1.22,
                          color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                        ),
                      ),
                      const SizedBox(height: 3),

                      // Season
                      Row(
                        children: [
                          Icon(
                            Icons.calendar_today_outlined,
                            size: 10,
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

                      // Category (persisted canonical DB category)
                      if (categoryText != null && categoryText.isNotEmpty) ...[
                        const SizedBox(height: 1.5),
                        Row(
                          children: [
                            Icon(
                              Icons.category_outlined,
                              size: 10,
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

                      // Location (real data only when available)
                      if (locationText != null && locationText.isNotEmpty) ...[
                        const SizedBox(height: 1.5),
                        Row(
                          children: [
                            Icon(
                              Icons.location_on_outlined,
                              size: 10,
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

                      // Concise Review Notes Preview Indicator (if real notes exist)
                      if (campaign.hasReviewNotes) ...[
                        const SizedBox(height: 4),
                        InkWell(
                          key: Key('rep_review_notes_trigger_${campaign.id}'),
                          onTap: onViewReviewNotes ?? onViewDetails,
                          borderRadius: BorderRadius.circular(6),
                          child: Container(
                            padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2.5),
                            decoration: BoxDecoration(
                              color: (campaign.rawStatus == 'rejected'
                                      ? AppColors.statusRejected
                                      : const Color(0xFFE11D48))
                                  .withValues(alpha: isDark ? 0.18 : 0.08),
                              borderRadius: BorderRadius.circular(6),
                            ),
                            child: Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Icon(
                                  Icons.rate_review_outlined,
                                  size: 10.5,
                                  color: campaign.rawStatus == 'rejected'
                                      ? AppColors.statusRejected
                                      : const Color(0xFFE11D48),
                                ),
                                const SizedBox(width: 4),
                                Flexible(
                                  child: Text(
                                    isRtl ? 'ملاحظات المراجعة متاحة' : 'Review notes available',
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: TextStyle(
                                      fontFamily: 'Cairo',
                                      fontSize: 9.5,
                                      fontWeight: FontWeight.w700,
                                      color: campaign.rawStatus == 'rejected'
                                          ? AppColors.statusRejected
                                          : const Color(0xFFE11D48),
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                      ],
                    ],
                  ),

                  // Lower Content: Price + Action Buttons
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      if (formattedPrice != null)
                        Text(
                          formattedPrice,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                            fontFamily: 'Cairo',
                            fontSize: 12.5,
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
                            fontSize: 10,
                            color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                          ),
                        ),
                      const SizedBox(height: 5),

                      // Primary CTA: View Details
                      SizedBox(
                        height: 28,
                        child: ElevatedButton(
                          key: Key('rep_review_details_btn_${campaign.id}'),
                          onPressed: onViewDetails,
                          style: ElevatedButton.styleFrom(
                            backgroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                            foregroundColor: isDark ? AppColors.darkSurface : Colors.white,
                            minimumSize: Size.zero,
                            tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                            padding: const EdgeInsets.symmetric(horizontal: 6),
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
                              fontSize: 10.5,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        ),
                      ),

                      // Conditional Action for changes_requested ONLY
                      if (isChangesRequested) ...[
                        const SizedBox(height: 4),
                        SizedBox(
                          height: 27,
                          child: OutlinedButton(
                            key: Key('rep_review_edit_btn_${campaign.id}'),
                            onPressed: onContinueEditing,
                            style: OutlinedButton.styleFrom(
                              foregroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                              side: BorderSide(
                                color: isDark ? AppColors.gold : AppColors.deepEmerald,
                                width: 1,
                              ),
                              minimumSize: Size.zero,
                              tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                              padding: const EdgeInsets.symmetric(horizontal: 6),
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(8),
                              ),
                            ),
                            child: Text(
                              isRtl ? 'استكمال التعديلات' : 'Complete Edits',
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(
                                fontFamily: 'Cairo',
                                fontSize: 10,
                                fontWeight: FontWeight.w700,
                              ),
                            ),
                          ),
                        ),
                      ],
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
                size: 26,
                color: isDark ? AppColors.gold : const Color(0xFFD4AF37),
              ),
              const SizedBox(height: 3),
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
    final s = campaign.rawStatus;
    Color bgColor;

    switch (s) {
      case 'published':
      case 'approved':
        bgColor = const Color(0xFF047857);
        break;
      case 'submitted':
      case 'under_review':
      case 'pending_review':
      case 'pending':
        bgColor = const Color(0xFFD97706);
        break;
      case 'changes_requested':
      case 'modifications_required':
        bgColor = const Color(0xFFE11D48);
        break;
      case 'rejected':
        bgColor = const Color(0xFFB91C1C);
        break;
      default:
        bgColor = isDark ? const Color(0xFF475569) : const Color(0xFF64748B);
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
        campaign.localizedReviewStatus(isRtl),
        style: const TextStyle(
          fontFamily: 'Cairo',
          fontSize: 9.5,
          fontWeight: FontWeight.w700,
          color: Colors.white,
        ),
      ),
    );
  }
}

