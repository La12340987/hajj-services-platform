import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/theme/app_colors.dart';
import '../../data/models/campaign_details_model.dart';

/// Company Profile & Verified Participation History Section
/// Strictly uses canonical backend translation keys via `context.tr(...)`.
class DetailsCompanyProfileSection extends StatelessWidget {
  final CampaignDetailsModel details;

  const DetailsCompanyProfileSection({
    super.key,
    required this.details,
  });

  Future<void> _openSafeExternalUrl(String rawUrl) async {
    final uri = Uri.tryParse(rawUrl.trim());
    if (uri == null || !uri.hasScheme || (uri.scheme != 'https' && uri.scheme != 'http')) {
      return;
    }
    try {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    } catch (_) {
      // Non-blocking fallback
    }
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final langCode = Localizations.localeOf(context).languageCode;
    final company = details.company;

    final hasOverview = company.localizedDescription(langCode) != null &&
        company.localizedDescription(langCode)!.trim().isNotEmpty;
    final hasHistory = company.localizedHistory(langCode) != null &&
        company.localizedHistory(langCode)!.trim().isNotEmpty;
    // Public safety: display only verified participations
    final verifiedParticipations = company.participations.where((p) => p.isVerified).toList();

    return Container(
      margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
          width: 1,
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Section Title
          Row(
            children: [
              Icon(Icons.business_rounded, size: 20, color: isDark ? AppColors.gold : AppColors.deepEmerald),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  context.tr('historical.company_profile_tab'),
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 14.5,
                    fontWeight: FontWeight.w800,
                    color: isDark ? AppColors.gold : AppColors.deepEmerald,
                  ),
                ),
              ),
              if (company.isLicenseExpired)
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: Colors.redAccent.withValues(alpha: 0.14),
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(color: Colors.redAccent, width: 0.8),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      const Icon(Icons.warning_amber_rounded, size: 12, color: Colors.redAccent),
                      const SizedBox(width: 4),
                      Text(
                        context.tr('historical.license_expired_badge'),
                        style: const TextStyle(
                          fontFamily: 'Cairo',
                          fontSize: 10,
                          fontWeight: FontWeight.w700,
                          color: Colors.redAccent,
                        ),
                      ),
                    ],
                  ),
                )
              else if (company.isLicenseVerified)
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: AppColors.deepEmerald.withValues(alpha: 0.15),
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(color: Colors.green.shade600, width: 0.8),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(Icons.verified_rounded, size: 12, color: Colors.green.shade600),
                      const SizedBox(width: 4),
                      Text(
                        context.tr('historical.company_licensed'),
                        style: TextStyle(
                          fontFamily: 'Cairo',
                          fontSize: 10,
                          fontWeight: FontWeight.w700,
                          color: Colors.green.shade700,
                        ),
                      ),
                    ],
                  ),
                ),
            ],
          ),
          const SizedBox(height: 14),

          // Company Name & Key Identity
          Text(
            details.localizedCompanyName(langCode),
            style: TextStyle(
              fontFamily: 'Cairo',
              fontSize: 15,
              fontWeight: FontWeight.w800,
              color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
            ),
          ),
          const SizedBox(height: 8),

          // Identity Grid: License, Establishment, Authority
          Wrap(
            spacing: 12,
            runSpacing: 8,
            children: [
              if (company.licenseNumber != null && company.licenseNumber!.isNotEmpty)
                _buildInfoBadge(
                  icon: Icons.badge_outlined,
                  label: '${context.tr('campaigns.company_license')}: ${company.licenseNumber}',
                  isDark: isDark,
                ),
              if (company.establishmentYear != null || company.establishmentDate != null)
                _buildInfoBadge(
                  icon: Icons.calendar_today_rounded,
                  label: '${company.establishmentYear ?? company.establishmentDate}',
                  isDark: isDark,
                ),
              if (company.licenseIssuingAuthority != null && company.licenseIssuingAuthority!.isNotEmpty)
                _buildInfoBadge(
                  icon: Icons.account_balance_rounded,
                  label: company.licenseIssuingAuthority!,
                  isDark: isDark,
                ),
            ],
          ),
          const SizedBox(height: 14),

          // Company Overview
          if (hasOverview) ...[
            Text(
              context.tr('historical.company_overview'),
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 12.5,
                fontWeight: FontWeight.w700,
                color: isDark ? AppColors.gold : AppColors.deepEmerald,
              ),
            ),
            const SizedBox(height: 4),
            Text(
              company.localizedDescription(langCode)!,
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 12.5,
                fontWeight: FontWeight.w500,
                height: 1.55,
                color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
              ),
            ),
            const SizedBox(height: 12),
          ],

          // Company History
          if (hasHistory) ...[
            Text(
              context.tr('historical.company_history'),
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 12.5,
                fontWeight: FontWeight.w700,
                color: isDark ? AppColors.gold : AppColors.deepEmerald,
              ),
            ),
            const SizedBox(height: 4),
            Text(
              company.localizedHistory(langCode)!,
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 12.5,
                fontWeight: FontWeight.w500,
                height: 1.55,
                color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
              ),
            ),
            const SizedBox(height: 12),
          ],

          // Informational External Company Website & Official Mobile Apps
          if ((company.website != null && company.website!.isNotEmpty) ||
              (company.appStoreAndroidUrl != null && company.appStoreAndroidUrl!.isNotEmpty) ||
              (company.appStoreIosUrl != null && company.appStoreIosUrl!.isNotEmpty)) ...[
            const Divider(height: 1),
            const SizedBox(height: 10),
            Text(
              context.tr('historical.company_apps'),
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 12,
                fontWeight: FontWeight.w700,
                color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
              ),
            ),
            const SizedBox(height: 6),
            Wrap(
              spacing: 8,
              runSpacing: 6,
              children: [
                if (company.website != null && company.website!.isNotEmpty)
                  _buildExternalLinkChip(
                    icon: Icons.language_rounded,
                    label: context.tr('historical.company_website_info'),
                    url: company.website!,
                    isDark: isDark,
                  ),
                if (company.appStoreAndroidUrl != null && company.appStoreAndroidUrl!.isNotEmpty)
                  _buildExternalLinkChip(
                    icon: Icons.android_rounded,
                    label: 'Google Play',
                    url: company.appStoreAndroidUrl!,
                    isDark: isDark,
                  ),
                if (company.appStoreIosUrl != null && company.appStoreIosUrl!.isNotEmpty)
                  _buildExternalLinkChip(
                    icon: Icons.apple_rounded,
                    label: 'App Store',
                    url: company.appStoreIosUrl!,
                    isDark: isDark,
                  ),
              ],
            ),
            const SizedBox(height: 12),
          ],

          // Documented Verified Season Participations Timeline
          const Divider(height: 1),
          const SizedBox(height: 12),
          Row(
            children: [
              Icon(Icons.history_edu_rounded, size: 16, color: isDark ? AppColors.gold : AppColors.deepEmerald),
              const SizedBox(width: 6),
              Expanded(
                child: Text(
                  context.tr('historical.participations_title'),
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 13,
                    fontWeight: FontWeight.w800,
                    color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),
          if (verifiedParticipations.isNotEmpty)
            Column(
              children: verifiedParticipations.map((part) {
                return Container(
                  margin: const EdgeInsets.only(bottom: 8),
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                  decoration: BoxDecoration(
                    color: isDark ? AppColors.darkSurfaceSecondary : AppColors.warmCream.withValues(alpha: 0.5),
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(
                      color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                    ),
                  ),
                  child: Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                        decoration: BoxDecoration(
                          color: isDark ? AppColors.gold.withValues(alpha: 0.2) : AppColors.deepEmerald.withValues(alpha: 0.1),
                          borderRadius: BorderRadius.circular(6),
                        ),
                        child: Text(
                          '${part.seasonYear}',
                          style: TextStyle(
                            fontFamily: 'Cairo',
                            fontSize: 11.5,
                            fontWeight: FontWeight.w800,
                            color: isDark ? AppColors.gold : AppColors.deepEmerald,
                          ),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            if (part.localizedCategory(langCode) != null)
                              Text(
                                part.localizedCategory(langCode)!,
                                style: TextStyle(
                                  fontFamily: 'Cairo',
                                  fontSize: 12,
                                  fontWeight: FontWeight.w700,
                                  color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                                ),
                              ),
                            if (part.localizedNotes(langCode) != null && part.localizedNotes(langCode)!.isNotEmpty)
                              Text(
                                part.localizedNotes(langCode)!,
                                maxLines: 2,
                                overflow: TextOverflow.ellipsis,
                                style: TextStyle(
                                  fontFamily: 'Cairo',
                                  fontSize: 11,
                                  color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                                ),
                              ),
                          ],
                        ),
                      ),
                      Icon(Icons.verified_rounded, size: 16, color: Colors.green.shade600),
                    ],
                  ),
                );
              }).toList(),
            )
          else
            Text(
              context.tr('historical.participations_empty'),
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 11.5,
                color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
              ),
            ),

          // Informational Platform Disclaimer
          const SizedBox(height: 12),
          Container(
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(
              color: isDark ? Colors.white.withValues(alpha: 0.04) : Colors.black.withValues(alpha: 0.02),
              borderRadius: BorderRadius.circular(8),
              border: Border.all(
                color: isDark ? Colors.white12 : Colors.black12,
              ),
            ),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Icon(Icons.shield_outlined, size: 16, color: isDark ? AppColors.gold : AppColors.deepEmerald),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    context.tr('historical.platform_disclaimer'),
                    style: TextStyle(
                      fontFamily: 'Cairo',
                      fontSize: 10.5,
                      height: 1.45,
                      color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildInfoBadge({
    required IconData icon,
    required String label,
    required bool isDark,
  }) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurfaceSecondary : AppColors.warmCream,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(
          color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
          width: 0.8,
        ),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 13, color: isDark ? AppColors.gold : AppColors.deepEmerald),
          const SizedBox(width: 5),
          Text(
            label,
            style: TextStyle(
              fontFamily: 'Cairo',
              fontSize: 11,
              fontWeight: FontWeight.w600,
              color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildExternalLinkChip({
    required IconData icon,
    required String label,
    required String url,
    required bool isDark,
  }) {
    return InkWell(
      onTap: () => _openSafeExternalUrl(url),
      borderRadius: BorderRadius.circular(8),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
        decoration: BoxDecoration(
          color: isDark ? AppColors.darkSurfaceSecondary : Colors.grey.shade100,
          borderRadius: BorderRadius.circular(8),
          border: Border.all(
            color: isDark ? AppColors.darkBorder : Colors.grey.shade300,
            width: 0.8,
          ),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(icon, size: 14, color: isDark ? AppColors.gold : AppColors.deepEmerald),
            const SizedBox(width: 5),
            Text(
              label,
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 11,
                fontWeight: FontWeight.w700,
                color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
              ),
            ),
            const SizedBox(width: 4),
            Icon(Icons.open_in_new_rounded, size: 11, color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted),
          ],
        ),
      ),
    );
  }
}
