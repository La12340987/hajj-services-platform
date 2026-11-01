import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/utils/trust_evaluator.dart';
import '../../data/models/campaign_details_model.dart';

/// Hero header displaying campaign image, title, company, price, and permit
class DetailsHeroHeader extends StatelessWidget {
  final CampaignDetailsModel details;

  const DetailsHeroHeader({
    super.key,
    required this.details,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final langCode = Localizations.localeOf(context).languageCode;
    final priceStatus = details.priceTrustStatus;
    final priceColor = TrustEvaluator.getStatusColor(priceStatus);
    final priceKey = TrustEvaluator.getTranslationKey(priceStatus);

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        // 1. Featured Image or Neutral Brand Hero
        Container(
          height: 220,
          width: double.infinity,
          decoration: BoxDecoration(
            color: isDark ? AppColors.darkSurfaceSecondary : AppColors.warmCream,
            border: Border(
              bottom: BorderSide(
                color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                width: 1,
              ),
            ),
          ),
          child: Stack(
            fit: StackFit.expand,
            children: [
              if (details.featuredImageUrl != null && details.featuredImageUrl!.isNotEmpty)
                Image.network(
                  details.featuredImageUrl!,
                  fit: BoxFit.cover,
                  errorBuilder: (context, error, stackTrace) => _buildPlaceholder(isDark),
                )
              else
                _buildPlaceholder(isDark),

              // Gradient scrim
              DecoratedBox(
                decoration: BoxDecoration(
                  gradient: LinearGradient(
                    begin: Alignment.topCenter,
                    end: Alignment.bottomCenter,
                    colors: [
                      Colors.black.withValues(alpha: 0.25),
                      Colors.black.withValues(alpha: 0.65),
                    ],
                  ),
                ),
              ),

              // Floating Badges on Hero
              PositionedDirectional(
                bottom: 14,
                start: 16,
                end: 16,
                child: Wrap(
                  spacing: 8,
                  runSpacing: 6,
                  children: [
                    // Season Badge
                    if (details.seasonYear > 0)
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                        decoration: BoxDecoration(
                          color: AppColors.deepEmerald.withValues(alpha: 0.9),
                          borderRadius: BorderRadius.circular(8),
                          border: Border.all(color: AppColors.gold, width: 0.8),
                        ),
                        child: Text(
                          '${details.seasonYear}م',
                          style: const TextStyle(
                            fontFamily: 'Cairo',
                            fontSize: 11,
                            fontWeight: FontWeight.w700,
                            color: Colors.white,
                          ),
                        ),
                      ),

                    // Category Badge
                    if (details.category.name != null && details.category.name!.isNotEmpty)
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                        decoration: BoxDecoration(
                          color: AppColors.gold.withValues(alpha: 0.9),
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: Text(
                          details.category.name!,
                          style: const TextStyle(
                            fontFamily: 'Cairo',
                            fontSize: 11,
                            fontWeight: FontWeight.w800,
                            color: AppColors.darkEmerald,
                          ),
                        ),
                      ),

                    // City / Location Badge
                    if (details.location.city != null && details.location.city!.isNotEmpty)
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                        decoration: BoxDecoration(
                          color: Colors.black.withValues(alpha: 0.7),
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            const Icon(Icons.location_on_rounded, size: 12, color: AppColors.gold),
                            const SizedBox(width: 4),
                            Text(
                              details.location.city!,
                              style: const TextStyle(
                                fontFamily: 'Cairo',
                                fontSize: 11,
                                fontWeight: FontWeight.w700,
                                color: Colors.white,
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
        ),

        // 2. Identity & Summary Card
        Padding(
          padding: const EdgeInsets.all(16.0),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Company Name & License
              Row(
                crossAxisAlignment: CrossAxisAlignment.center,
                children: [
                  Flexible(
                    child: Text(
                      details.localizedCompanyName(langCode),
                      style: TextStyle(
                        fontFamily: 'Cairo',
                        fontSize: 13,
                        fontWeight: FontWeight.w700,
                        color: isDark ? AppColors.gold : AppColors.deepEmerald,
                      ),
                    ),
                  ),
                  if (details.company.isLicenseVerified) ...[
                    const SizedBox(width: 6),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                      decoration: BoxDecoration(
                        color: AppColors.success.withValues(alpha: 0.15),
                        borderRadius: BorderRadius.circular(6),
                        border: Border.all(color: AppColors.success, width: 0.8),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          const Icon(Icons.verified_rounded, size: 11, color: AppColors.success),
                          const SizedBox(width: 3),
                          Text(
                            context.tr('details.license_verified'),
                            style: const TextStyle(
                              fontFamily: 'Cairo',
                              fontSize: 9.5,
                              fontWeight: FontWeight.w700,
                              color: AppColors.success,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ],
              ),
              const SizedBox(height: 6),

              // Campaign Name
              Text(
                details.localizedName(langCode),
                style: TextStyle(
                  fontFamily: 'Cairo',
                  fontSize: 20,
                  fontWeight: FontWeight.w800,
                  color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                  height: 1.3,
                ),
              ),
              const SizedBox(height: 16),

              // 3. Price & Permit Highlight Block
              Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(
                    color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                    width: 1,
                  ),
                ),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  crossAxisAlignment: CrossAxisAlignment.center,
                  children: [
                    // Price Block
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            context.tr('details.price_title'),
                            style: TextStyle(
                              fontFamily: 'Cairo',
                              fontSize: 11,
                              fontWeight: FontWeight.w600,
                              color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                            ),
                          ),
                          const SizedBox(height: 2),
                          if (details.pricing.amount != null || (details.pricing.formatted != null && details.pricing.formatted!.isNotEmpty))
                            FittedBox(
                              fit: BoxFit.scaleDown,
                              alignment: AlignmentDirectional.centerStart,
                              child: Row(
                                crossAxisAlignment: CrossAxisAlignment.baseline,
                                textBaseline: TextBaseline.alphabetic,
                                children: [
                                  Text(
                                    details.pricing.formatted ?? details.pricing.amount!.toStringAsFixed(0),
                                    style: TextStyle(
                                      fontFamily: 'Cairo',
                                      fontSize: 22,
                                      fontWeight: FontWeight.w900,
                                      color: isDark ? AppColors.gold : AppColors.deepEmerald,
                                    ),
                                  ),
                                  const SizedBox(width: 4),
                                  Text(
                                    context.tr('common.sar'),
                                    style: TextStyle(
                                      fontFamily: 'Cairo',
                                      fontSize: 11,
                                      fontWeight: FontWeight.w700,
                                      color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                                    ),
                                  ),
                                ],
                              ),
                            )
                          else
                            Text(
                              context.tr('common.not_available'),
                              style: TextStyle(
                                fontFamily: 'Cairo',
                                fontSize: 14,
                                fontWeight: FontWeight.w700,
                                color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                              ),
                            ),
                          const SizedBox(height: 4),
                          // Price trust badge
                          FittedBox(
                            fit: BoxFit.scaleDown,
                            alignment: AlignmentDirectional.centerStart,
                            child: Container(
                              padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2.5),
                              decoration: BoxDecoration(
                                color: priceColor.withValues(alpha: isDark ? 0.2 : 0.12),
                                borderRadius: BorderRadius.circular(6),
                                border: Border.all(color: priceColor.withValues(alpha: 0.5), width: 0.8),
                              ),
                              child: Row(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Icon(
                                    priceStatus == TrustStatus.verified
                                        ? Icons.verified_rounded
                                        : Icons.hourglass_top_rounded,
                                    size: 11,
                                    color: priceColor,
                                  ),
                                  const SizedBox(width: 4),
                                  Text(
                                    context.tr(priceKey),
                                    style: TextStyle(
                                      fontFamily: 'Cairo',
                                      fontSize: 10,
                                      fontWeight: FontWeight.w700,
                                      color: priceColor,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),

                    // Vertical divider
                    Container(
                      height: 50,
                      width: 1,
                      color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                      margin: const EdgeInsets.symmetric(horizontal: 12),
                    ),

                    // Permit Block
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            context.tr('details.permit'),
                            style: TextStyle(
                              fontFamily: 'Cairo',
                              fontSize: 11,
                              fontWeight: FontWeight.w600,
                              color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                            ),
                          ),
                          const SizedBox(height: 3),
                          FittedBox(
                            fit: BoxFit.scaleDown,
                            alignment: AlignmentDirectional.centerStart,
                            child: Text(
                              details.permit.number != null && details.permit.number!.isNotEmpty
                                  ? details.permit.number!
                                  : context.tr('common.not_available'),
                              style: TextStyle(
                                fontFamily: 'Cairo',
                                fontSize: 15,
                                fontWeight: FontWeight.w800,
                                color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                              ),
                            ),
                          ),
                          const SizedBox(height: 4),
                          // Permit trust badge
                          FittedBox(
                            fit: BoxFit.scaleDown,
                            alignment: AlignmentDirectional.centerStart,
                            child: Container(
                              padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2.5),
                              decoration: BoxDecoration(
                                color: details.permit.isVerified
                                    ? AppColors.success.withValues(alpha: isDark ? 0.2 : 0.12)
                                    : AppColors.warning.withValues(alpha: isDark ? 0.2 : 0.12),
                                borderRadius: BorderRadius.circular(6),
                                border: Border.all(
                                  color: details.permit.isVerified ? AppColors.success : AppColors.warning,
                                  width: 0.8,
                                ),
                              ),
                              child: Row(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Icon(
                                    details.permit.isVerified ? Icons.verified_rounded : Icons.hourglass_top_rounded,
                                    size: 11,
                                    color: details.permit.isVerified ? AppColors.success : AppColors.warning,
                                  ),
                                  const SizedBox(width: 4),
                                  Text(
                                    details.permit.isVerified
                                        ? context.tr('trust.verified')
                                        : context.tr('trust.submitted'),
                                    style: TextStyle(
                                      fontFamily: 'Cairo',
                                      fontSize: 10,
                                      fontWeight: FontWeight.w700,
                                      color: details.permit.isVerified ? AppColors.success : AppColors.warning,
                                    ),
                                  ),
                                ],
                              ),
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
        ),
      ],
    );
  }

  Widget _buildPlaceholder(bool isDark) {
    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(
            Icons.mosque_outlined,
            size: 54,
            color: isDark ? AppColors.gold.withValues(alpha: 0.5) : AppColors.deepEmerald.withValues(alpha: 0.4),
          ),
          const SizedBox(height: 6),
          Text(
            'حَجّك',
            style: TextStyle(
              fontFamily: 'Cairo',
              fontSize: 16,
              fontWeight: FontWeight.w800,
              color: isDark ? AppColors.gold.withValues(alpha: 0.5) : AppColors.deepEmerald.withValues(alpha: 0.4),
            ),
          ),
        ],
      ),
    );
  }
}
