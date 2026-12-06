import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/utils/trust_evaluator.dart';
import '../../../campaigns/data/models/campaign_details_model.dart';
import 'compare_spec_row.dart';

/// Card container for a category of comparison specifications
class CompareSectionCard extends StatelessWidget {
  final String title;
  final IconData icon;
  final List<Widget> children;

  const CompareSectionCard({
    super.key,
    required this.title,
    required this.icon,
    required this.children,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;

    return Container(
      margin: const EdgeInsets.only(bottom: 16),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
          width: 1,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.2 : 0.03),
            blurRadius: 6,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // Section Title Header
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
            decoration: BoxDecoration(
              color: isDark
                  ? AppColors.darkSurfaceSecondary.withValues(alpha: 0.6)
                  : AppColors.warmCream.withValues(alpha: 0.5),
              borderRadius: const BorderRadius.vertical(top: Radius.circular(13)),
              border: Border(
                bottom: BorderSide(
                  color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                  width: 0.8,
                ),
              ),
            ),
            child: Row(
              children: [
                Icon(
                  icon,
                  size: 16,
                  color: isDark ? AppColors.gold : AppColors.deepEmerald,
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    title,
                    style: theme.textTheme.titleSmall?.copyWith(
                      fontWeight: FontWeight.w800,
                      color: isDark ? AppColors.darkTextPrimary : AppColors.deepEmerald,
                    ),
                  ),
                ),
              ],
            ),
          ),

          // Spec rows
          ...children,
        ],
      ),
    );
  }
}

/// Helper builders for each domain specification section
class CompareSectionBuilders {
  CompareSectionBuilders._();

  /// 1. Basic Information Section
  static Widget buildGeneralSection({
    required BuildContext context,
    required List<CampaignDetailsModel> campaigns,
    required bool highlightDifferences,
  }) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final langCode = Localizations.localeOf(context).languageCode;

    // Categories
    final categories = campaigns.map((c) => c.category.localizedName(langCode) ?? c.category.name ?? '-').toList();
    final categoriesDiff = categories.toSet().length > 1;

    // Departure Cities
    final cities = campaigns.map((c) => c.location.city ?? '-').toList();
    final citiesDiff = cities.toSet().length > 1;

    // Seasons
    final seasons = campaigns.map((c) => '${c.seasonYear}').toList();
    final seasonsDiff = seasons.toSet().length > 1;

    return CompareSectionCard(
      title: context.tr('compare.section_general'),
      icon: Icons.info_outline_rounded,
      children: [
        CompareSpecRow(
          label: context.tr('compare.category'),
          isDifferent: categoriesDiff,
          highlightDifferences: highlightDifferences,
          cells: [
            for (final cat in categories)
              Text(
                cat,
                style: theme.textTheme.bodySmall?.copyWith(
                  fontWeight: FontWeight.w600,
                  color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                ),
              ),
          ],
        ),
        CompareSpecRow(
          label: context.tr('compare.location'),
          isDifferent: citiesDiff,
          highlightDifferences: highlightDifferences,
          cells: [
            for (final city in cities)
              Text(
                city,
                style: theme.textTheme.bodySmall?.copyWith(
                  color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                ),
              ),
          ],
        ),
        CompareSpecRow(
          label: context.tr('compare.season_context'),
          isDifferent: seasonsDiff,
          highlightDifferences: highlightDifferences,
          showDivider: false,
          cells: [
            for (final c in campaigns)
              Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisSize: MainAxisSize.min,
                children: [
                  Text(
                    '${c.seasonYear}',
                    style: theme.textTheme.bodySmall?.copyWith(
                      fontWeight: FontWeight.w700,
                      color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                    ),
                  ),
                  if (c.isHistorical)
                    Text(
                      context.tr('historical.previous_season_badge'),
                      style: theme.textTheme.labelSmall?.copyWith(
                        fontSize: 9.5,
                        fontWeight: FontWeight.w700,
                        color: isDark ? Colors.amber.shade300 : const Color(0xFFB45309),
                      ),
                    ),
                ],
              ),
          ],
        ),
      ],
    );
  }

  /// 2. Trust & Provenance Section
  static Widget buildTrustSection({
    required BuildContext context,
    required List<CampaignDetailsModel> campaigns,
    required bool highlightDifferences,
  }) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;

    // Verification summaries
    final verifications = campaigns.map((c) => c.summaryTrustStatus).toList();
    final verificationsDiff = verifications.toSet().length > 1;

    // Permit numbers
    final permits = campaigns.map((c) => c.permit.number ?? '-').toList();
    final permitsDiff = permits.toSet().length > 1;

    // Company License Status
    final licenses = campaigns.map((c) => c.company.isLicenseVerified).toList();
    final licensesDiff = licenses.toSet().length > 1;

    return CompareSectionCard(
      title: context.tr('compare.section_trust'),
      icon: Icons.verified_user_outlined,
      children: [
        CompareSpecRow(
          label: context.tr('compare.verification'),
          isDifferent: verificationsDiff,
          highlightDifferences: highlightDifferences,
          cells: [
            for (final status in verifications)
              _buildTrustStatusBadge(context, status, isDark),
          ],
        ),
        CompareSpecRow(
          label: context.tr('compare.permit'),
          isDifferent: permitsDiff,
          highlightDifferences: highlightDifferences,
          cells: [
            for (final c in campaigns)
              Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisSize: MainAxisSize.min,
                children: [
                  Text(
                    c.permit.number ?? '-',
                    style: theme.textTheme.bodySmall?.copyWith(
                      fontWeight: FontWeight.w600,
                      color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                    ),
                  ),
                  if (c.isHistorical || c.permit.isHistorical)
                    Text(
                      context.tr('historical.permit_past_badge'),
                      style: theme.textTheme.labelSmall?.copyWith(
                        fontSize: 9,
                        fontWeight: FontWeight.w700,
                        color: isDark ? Colors.amber.shade300 : const Color(0xFFB45309),
                      ),
                    )
                  else if (c.permit.isExpired)
                    Text(
                      context.tr('historical.permit_expired_badge'),
                      style: theme.textTheme.labelSmall?.copyWith(
                        fontSize: 9,
                        fontWeight: FontWeight.w700,
                        color: Colors.redAccent,
                      ),
                    ),
                ],
              ),
          ],
        ),
        CompareSpecRow(
          label: context.tr('campaigns.company_license'),
          isDifferent: licensesDiff,
          highlightDifferences: highlightDifferences,
          showDivider: false,
          cells: [
            for (final c in campaigns)
              Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Icon(
                    c.company.isLicenseExpired
                        ? Icons.warning_amber_rounded
                        : (c.company.isLicenseVerified ? Icons.check_circle_rounded : Icons.info_outline_rounded),
                    size: 13,
                    color: c.company.isLicenseExpired
                        ? Colors.redAccent
                        : (c.company.isLicenseVerified ? AppColors.statusVerified : AppColors.statusUnverified),
                  ),
                  const SizedBox(width: 4),
                  Flexible(
                    child: Text(
                      context.tr(
                        c.company.isLicenseExpired
                            ? 'historical.license_expired_badge'
                            : (c.company.isLicenseVerified ? 'trust.verified' : 'trust.unverified'),
                      ),
                      style: theme.textTheme.bodySmall?.copyWith(
                        fontSize: 10.5,
                        fontWeight: FontWeight.w600,
                        color: c.company.isLicenseExpired
                            ? Colors.redAccent
                            : (c.company.isLicenseVerified ? AppColors.statusVerified : AppColors.statusUnverified),
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                ],
              ),
          ],
        ),
      ],
    );
  }

  /// 3. Pricing Section
  static Widget buildPricingSection({
    required BuildContext context,
    required List<CampaignDetailsModel> campaigns,
    required bool highlightDifferences,
  }) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;

    final prices = campaigns.map((c) {
      if (c.pricing.formatted != null && c.pricing.formatted!.isNotEmpty) {
        return c.pricing.formatted!;
      }
      if (c.pricing.amount != null) {
        return '${c.pricing.amount} ${c.pricing.currency}';
      }
      return context.tr('common.not_available');
    }).toList();
    final pricesDiff = prices.toSet().length > 1;

    final priceStatuses = campaigns.map((c) => c.priceTrustStatus).toList();
    final priceStatusesDiff = priceStatuses.toSet().length > 1;

    return CompareSectionCard(
      title: context.tr('compare.section_pricing'),
      icon: Icons.payments_outlined,
      children: [
        CompareSpecRow(
          label: context.tr('compare.price'),
          isDifferent: pricesDiff,
          highlightDifferences: highlightDifferences,
          cells: [
            for (int i = 0; i < campaigns.length; i++)
              Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisSize: MainAxisSize.min,
                children: [
                  Text(
                    prices[i],
                    style: theme.textTheme.bodySmall?.copyWith(
                      fontWeight: FontWeight.w800,
                      fontSize: 12,
                      color: isDark ? AppColors.gold : AppColors.deepEmerald,
                    ),
                  ),
                  if (campaigns[i].isHistorical && campaigns[i].pricing.amount != null)
                    Text(
                      context.tr('historical.price_historical_label'),
                      style: theme.textTheme.labelSmall?.copyWith(
                        fontSize: 9,
                        fontWeight: FontWeight.w700,
                        color: isDark ? Colors.amber.shade300 : const Color(0xFFB45309),
                      ),
                    ),
                ],
              ),
          ],
        ),
        CompareSpecRow(
          label: context.tr('campaigns.price_verified'),
          isDifferent: priceStatusesDiff,
          highlightDifferences: highlightDifferences,
          showDivider: false,
          cells: [
            for (final status in priceStatuses)
              _buildTrustStatusBadge(context, status, isDark),
          ],
        ),
      ],
    );
  }

  /// 4. Accommodations / Housing Section
  static Widget buildHousingSection({
    required BuildContext context,
    required List<CampaignDetailsModel> campaigns,
    required bool highlightDifferences,
  }) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;

    // Collect all distinct housing location codes across all compared campaigns
    final allLocationCodes = <String>{};
    final locationNameMap = <String, String>{};

    for (final c in campaigns) {
      for (final h in c.housing) {
        final code = h.locationCode.isNotEmpty ? h.locationCode : h.locationName;
        allLocationCodes.add(code);
        if (h.locationName.isNotEmpty) {
          locationNameMap[code] = h.locationName;
        }
      }
    }

    if (allLocationCodes.isEmpty) {
      return const SizedBox.shrink();
    }

    final rows = <Widget>[];

    for (final code in allLocationCodes) {
      final locDisplayName = locationNameMap[code] ?? code;

      // Extract housing item for each campaign at this location
      final items = campaigns.map((c) {
        try {
          return c.housing.firstWhere((h) =>
              (h.locationCode.isNotEmpty ? h.locationCode : h.locationName) == code);
        } catch (_) {
          return null;
        }
      }).toList();

      final names = items.map((i) => i?.accommodationName ?? '-').toList();
      final namesDiff = names.toSet().length > 1;

      final roomTypes = items.map((i) {
        if (i == null) return '-';
        final type = i.roomType ?? i.type;
        final cap = i.roomCapacity != null ? ' (${i.roomCapacity})' : '';
        return '$type$cap';
      }).toList();
      final roomTypesDiff = roomTypes.toSet().length > 1;

      final acs = items.map((i) => i?.airConditioning ?? '-').toList();
      final acsDiff = acs.toSet().length > 1;

      final distances = items.map((i) => i?.distance ?? '-').toList();
      final distancesDiff = distances.toSet().length > 1;

      rows.add(
        Padding(
          padding: const EdgeInsets.only(top: 8.0, left: 10, right: 10, bottom: 2),
          child: Text(
            locDisplayName,
            style: theme.textTheme.labelMedium?.copyWith(
              fontWeight: FontWeight.w800,
              color: isDark ? AppColors.gold : AppColors.deepEmerald,
            ),
          ),
        ),
      );

      rows.add(
        CompareSpecRow(
          label: '${context.tr('housing.facility_name')} ($locDisplayName)',
          isDifferent: namesDiff,
          highlightDifferences: highlightDifferences,
          cells: [
            for (final n in names)
              Text(
                n,
                style: theme.textTheme.bodySmall?.copyWith(
                  fontWeight: FontWeight.w600,
                  fontSize: 10.5,
                  color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                ),
              ),
          ],
        ),
      );

      rows.add(
        CompareSpecRow(
          label: '${context.tr('compare.room_type')} & ${context.tr('compare.capacity')}',
          isDifferent: roomTypesDiff,
          highlightDifferences: highlightDifferences,
          cells: [
            for (final rt in roomTypes)
              Text(
                rt,
                style: theme.textTheme.bodySmall?.copyWith(
                  fontSize: 10.5,
                  color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                ),
              ),
          ],
        ),
      );

      rows.add(
        CompareSpecRow(
          label: context.tr('compare.ac'),
          isDifferent: acsDiff,
          highlightDifferences: highlightDifferences,
          cells: [
            for (final ac in acs)
              Text(
                ac,
                style: theme.textTheme.bodySmall?.copyWith(
                  fontSize: 10.5,
                  color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                ),
              ),
          ],
        ),
      );

      rows.add(
        CompareSpecRow(
          label: context.tr('compare.distance'),
          isDifferent: distancesDiff,
          highlightDifferences: highlightDifferences,
          showDivider: true,
          cells: [
            for (final d in distances)
              Text(
                d,
                style: theme.textTheme.bodySmall?.copyWith(
                  fontSize: 10.5,
                  color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                ),
              ),
          ],
        ),
      );
    }

    return CompareSectionCard(
      title: context.tr('compare.section_housing'),
      icon: Icons.hotel_rounded,
      children: rows,
    );
  }

  /// 5. Transportation Section
  static Widget buildTransportationSection({
    required BuildContext context,
    required List<CampaignDetailsModel> campaigns,
    required bool highlightDifferences,
  }) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;

    final hasTransports = campaigns.any((c) => c.transportation.isNotEmpty);
    if (!hasTransports) return const SizedBox.shrink();

    // Mode summaries
    final modes = campaigns.map((c) {
      if (c.transportation.isEmpty) return '-';
      return c.transportation.map((t) => t.modeName).toSet().join(' / ');
    }).toList();
    final modesDiff = modes.toSet().length > 1;

    // Routes
    final routes = campaigns.map((c) {
      if (c.transportation.isEmpty) return '-';
      return c.transportation
          .map((t) => '${t.origin} ➔ ${t.destination}')
          .take(2)
          .join('\n');
    }).toList();
    final routesDiff = routes.toSet().length > 1;

    // Carrier / Provider
    final providers = campaigns.map((c) {
      if (c.transportation.isEmpty) return '-';
      final names = c.transportation.map((t) => t.provider ?? '-').toSet();
      return names.join(', ');
    }).toList();
    final providersDiff = providers.toSet().length > 1;

    // Included status
    final includedFlags = campaigns.map((c) {
      if (c.transportation.isEmpty) return false;
      return c.transportation.any((t) => t.includedInPrice);
    }).toList();
    final includedDiff = includedFlags.toSet().length > 1;

    return CompareSectionCard(
      title: context.tr('compare.section_transport'),
      icon: Icons.directions_bus_rounded,
      children: [
        CompareSpecRow(
          label: context.tr('transportation.mode'),
          isDifferent: modesDiff,
          highlightDifferences: highlightDifferences,
          cells: [
            for (final m in modes)
              Text(
                m,
                style: theme.textTheme.bodySmall?.copyWith(
                  fontWeight: FontWeight.w600,
                  fontSize: 10.5,
                  color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                ),
              ),
          ],
        ),
        CompareSpecRow(
          label: context.tr('compare.origin_destination'),
          isDifferent: routesDiff,
          highlightDifferences: highlightDifferences,
          cells: [
            for (final r in routes)
              Text(
                r,
                style: theme.textTheme.bodySmall?.copyWith(
                  fontSize: 10.5,
                  color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                ),
              ),
          ],
        ),
        CompareSpecRow(
          label: context.tr('compare.transit_provider'),
          isDifferent: providersDiff,
          highlightDifferences: highlightDifferences,
          cells: [
            for (final p in providers)
              Text(
                p,
                style: theme.textTheme.bodySmall?.copyWith(
                  fontSize: 10.5,
                  color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                ),
              ),
          ],
        ),
        CompareSpecRow(
          label: context.tr('compare.included'),
          isDifferent: includedDiff,
          highlightDifferences: highlightDifferences,
          showDivider: false,
          cells: [
            for (final inc in includedFlags)
              _buildIncludedBadge(context, inc, isDark),
          ],
        ),
      ],
    );
  }

  /// 6. Meals Section
  static Widget buildMealsSection({
    required BuildContext context,
    required List<CampaignDetailsModel> campaigns,
    required bool highlightDifferences,
  }) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;

    final hasMeals = campaigns.any((c) => c.meals.isNotEmpty);
    if (!hasMeals) return const SizedBox.shrink();

    // Distinct meal categories or types across campaigns
    final mealTypes = campaigns.map((c) {
      if (c.meals.isEmpty) return '-';
      return c.meals.map((m) => m.typeName).toSet().join(', ');
    }).toList();
    final mealTypesDiff = mealTypes.toSet().length > 1;

    final mealNames = campaigns.map((c) {
      if (c.meals.isEmpty) return '-';
      return c.meals.map((m) => m.name).take(2).join('\n');
    }).toList();
    final mealNamesDiff = mealNames.toSet().length > 1;

    final servingTimes = campaigns.map((c) {
      if (c.meals.isEmpty) return '-';
      return c.meals.map((m) => m.servingTime ?? '-').toSet().join(', ');
    }).toList();
    final timesDiff = servingTimes.toSet().length > 1;

    final includedMeals = campaigns.map((c) {
      if (c.meals.isEmpty) return false;
      return c.meals.any((m) => m.includedInPrice);
    }).toList();
    final incDiff = includedMeals.toSet().length > 1;

    return CompareSectionCard(
      title: context.tr('compare.section_meals'),
      icon: Icons.restaurant_rounded,
      children: [
        CompareSpecRow(
          label: context.tr('meals.meal_type'),
          isDifferent: mealTypesDiff,
          highlightDifferences: highlightDifferences,
          cells: [
            for (final mt in mealTypes)
              Text(
                mt,
                style: theme.textTheme.bodySmall?.copyWith(
                  fontWeight: FontWeight.w600,
                  fontSize: 10.5,
                  color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                ),
              ),
          ],
        ),
        CompareSpecRow(
          label: context.tr('meals.name'),
          isDifferent: mealNamesDiff,
          highlightDifferences: highlightDifferences,
          cells: [
            for (final mn in mealNames)
              Text(
                mn,
                style: theme.textTheme.bodySmall?.copyWith(
                  fontSize: 10.5,
                  color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                ),
              ),
          ],
        ),
        CompareSpecRow(
          label: context.tr('compare.serving_time'),
          isDifferent: timesDiff,
          highlightDifferences: highlightDifferences,
          cells: [
            for (final st in servingTimes)
              Text(
                st,
                style: theme.textTheme.bodySmall?.copyWith(
                  fontSize: 10.5,
                  color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                ),
              ),
          ],
        ),
        CompareSpecRow(
          label: context.tr('compare.included'),
          isDifferent: incDiff,
          highlightDifferences: highlightDifferences,
          showDivider: false,
          cells: [
            for (final inc in includedMeals)
              _buildIncludedBadge(context, inc, isDark),
          ],
        ),
      ],
    );
  }

  /// 7. Additional Services Matrix Section
  static Widget buildServicesSection({
    required BuildContext context,
    required List<CampaignDetailsModel> campaigns,
    required bool highlightDifferences,
  }) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;

    // Collect all distinct master services across campaigns
    final allServiceCodes = <String>{};
    final serviceNameMap = <String, String>{};

    for (final c in campaigns) {
      for (final s in c.services) {
        final code = s.code.isNotEmpty ? s.code : s.name;
        allServiceCodes.add(code);
        if (s.name.isNotEmpty) {
          serviceNameMap[code] = s.name;
        }
      }
    }

    if (allServiceCodes.isEmpty) return const SizedBox.shrink();

    final specRows = <Widget>[];

    for (final code in allServiceCodes) {
      final displayName = serviceNameMap[code] ?? code;

      final items = campaigns.map((c) {
        try {
          return c.services.firstWhere(
            (s) => (s.code.isNotEmpty ? s.code : s.name) == code,
          );
        } catch (_) {
          return null;
        }
      }).toList();

      // Check if values differ across campaigns
      final statuses = items.map((i) {
        if (i == null) return 'none';
        if (i.isIncluded) return 'included';
        if (i.additionalCost != null && i.additionalCost! > 0) {
          return 'extra:${i.additionalCost}';
        }
        return 'optional';
      }).toList();
      final isDifferent = statuses.toSet().length > 1;

      specRows.add(
        CompareSpecRow(
          label: displayName,
          isDifferent: isDifferent,
          highlightDifferences: highlightDifferences,
          showDivider: code != allServiceCodes.last,
          cells: [
            for (final item in items)
              _buildServiceMatrixCell(context, item, isDark, theme),
          ],
        ),
      );
    }

    return CompareSectionCard(
      title: context.tr('compare.section_services'),
      icon: Icons.room_service_outlined,
      children: specRows,
    );
  }

  /// 8. Official Registration & Contact Section
  static Widget buildRegistrationSection({
    required BuildContext context,
    required List<CampaignDetailsModel> campaigns,
    required bool highlightDifferences,
  }) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;

    final regFlags = campaigns.map((c) => c.externalRegistration.isAvailable).toList();
    final regDiff = regFlags.toSet().length > 1;

    final phones = campaigns.map((c) => c.officialContact.phone ?? '-').toList();
    final phonesDiff = phones.toSet().length > 1;

    final emails = campaigns.map((c) => c.officialContact.email ?? '-').toList();
    final emailsDiff = emails.toSet().length > 1;

    return CompareSectionCard(
      title: context.tr('compare.section_registration'),
      icon: Icons.how_to_reg_rounded,
      children: [
        CompareSpecRow(
          label: context.tr('compare.registration'),
          isDifferent: regDiff,
          highlightDifferences: highlightDifferences,
          cells: [
            for (final isAvailable in regFlags)
              Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Icon(
                    isAvailable ? Icons.check_circle_rounded : Icons.cancel_outlined,
                    size: 13,
                    color: isAvailable ? AppColors.statusVerified : AppColors.darkTextSecondary,
                  ),
                  const SizedBox(width: 4),
                  Flexible(
                    child: Text(
                      context.tr(isAvailable ? 'compare.reg_available' : 'compare.reg_not_available'),
                      style: theme.textTheme.bodySmall?.copyWith(
                        fontSize: 10,
                        fontWeight: FontWeight.w600,
                        color: isAvailable ? AppColors.statusVerified : AppColors.darkTextSecondary,
                      ),
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                ],
              ),
          ],
        ),
        CompareSpecRow(
          label: context.tr('common.phone'),
          isDifferent: phonesDiff,
          highlightDifferences: highlightDifferences,
          cells: [
            for (final p in phones)
              Text(
                p,
                style: theme.textTheme.bodySmall?.copyWith(
                  fontSize: 10.5,
                  color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                ),
              ),
          ],
        ),
        CompareSpecRow(
          label: context.tr('common.email'),
          isDifferent: emailsDiff,
          highlightDifferences: highlightDifferences,
          showDivider: false,
          cells: [
            for (final e in emails)
              Text(
                e,
                style: theme.textTheme.bodySmall?.copyWith(
                  fontSize: 10.5,
                  color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                ),
              ),
          ],
        ),
      ],
    );
  }

  // --- Helper Badges & Cells ---

  static Widget _buildTrustStatusBadge(BuildContext context, TrustStatus status, bool isDark) {
    final color = TrustEvaluator.getStatusColor(status);
    final key = TrustEvaluator.getTranslationKey(status);

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: color.withValues(alpha: 0.35), width: 0.8),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(
            status == TrustStatus.verified
                ? Icons.verified_rounded
                : Icons.hourglass_top_rounded,
            size: 10,
            color: color,
          ),
          const SizedBox(width: 3),
          Flexible(
            child: Text(
              context.tr(key),
              style: TextStyle(
                fontSize: 9.5,
                fontWeight: FontWeight.bold,
                color: color,
              ),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
          ),
        ],
      ),
    );
  }

  static Widget _buildIncludedBadge(BuildContext context, bool isIncluded, bool isDark) {
    final color = isIncluded ? AppColors.statusVerified : AppColors.darkTextSecondary;

    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(
          isIncluded ? Icons.check_circle_rounded : Icons.remove_circle_outline_rounded,
          size: 13,
          color: color,
        ),
        const SizedBox(width: 4),
        Flexible(
          child: Text(
            context.tr(isIncluded ? 'compare.included' : 'compare.not_provided'),
            style: TextStyle(
              fontSize: 10,
              fontWeight: FontWeight.w600,
              color: color,
            ),
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
          ),
        ),
      ],
    );
  }

  static Widget _buildServiceMatrixCell(
    BuildContext context,
    CampaignServiceItem? item,
    bool isDark,
    ThemeData theme,
  ) {
    if (item == null) {
      return Text(
        context.tr('compare.not_provided'),
        style: theme.textTheme.bodySmall?.copyWith(
          fontSize: 10,
          color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
        ),
      );
    }

    if (item.isIncluded) {
      return Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          const Icon(Icons.check_circle_rounded, size: 12, color: AppColors.statusVerified),
          const SizedBox(width: 3),
          Flexible(
            child: Text(
              context.tr('compare.included'),
              style: const TextStyle(
                fontSize: 10,
                fontWeight: FontWeight.w600,
                color: AppColors.statusVerified,
              ),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
          ),
        ],
      );
    }

    if (item.additionalCost != null && item.additionalCost! > 0) {
      return Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisSize: MainAxisSize.min,
        children: [
          Text(
            context.tr('compare.extra_cost', {'cost': item.additionalCost.toString()}),
            style: TextStyle(
              fontSize: 9.5,
              fontWeight: FontWeight.bold,
              color: isDark ? AppColors.gold : AppColors.deepEmerald,
            ),
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
          ),
        ],
      );
    }

    return Text(
      context.tr('compare.optional'),
      style: TextStyle(
        fontSize: 10,
        fontWeight: FontWeight.w500,
        color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
      ),
    );
  }
}
