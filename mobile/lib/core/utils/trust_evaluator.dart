import 'package:flutter/material.dart';
import '../../app/theme/app_colors.dart';

/// Hajjk Trust Status Types
enum TrustStatus {
  verified,
  submitted,
  unverified,
  conflicting,
  expired,
  rejected,
}

/// Helper utility for evaluating and displaying Hajjk platform trust indicators
class TrustEvaluator {
  TrustEvaluator._();

  /// Parse string status code from API response into TrustStatus enum
  static TrustStatus parseStatus(String? rawStatus) {
    if (rawStatus == null || rawStatus.isEmpty) {
      return TrustStatus.unverified;
    }
    final normalized = rawStatus.toLowerCase().trim();
    switch (normalized) {
      case 'verified':
      case 'approved':
        return TrustStatus.verified;
      case 'submitted':
      case 'under_verification':
      case 'under_review':
      case 'pending':
      case 'pending_approval':
        return TrustStatus.submitted;
      case 'conflicting':
        return TrustStatus.conflicting;
      case 'expired':
        return TrustStatus.expired;
      case 'rejected':
        return TrustStatus.rejected;
      case 'unverified':
      default:
        return TrustStatus.unverified;
    }
  }

  /// Check whether an item is officially verified
  static bool isOfficiallyVerified(String? rawStatus) {
    return parseStatus(rawStatus) == TrustStatus.verified;
  }

  /// Get status color for badge/pill
  static Color getStatusColor(TrustStatus status) {
    switch (status) {
      case TrustStatus.verified:
        return AppColors.statusVerified;
      case TrustStatus.submitted:
        return AppColors.statusSubmitted;
      case TrustStatus.conflicting:
        return AppColors.statusConflicting;
      case TrustStatus.expired:
        return AppColors.statusExpired;
      case TrustStatus.rejected:
        return AppColors.statusRejected;
      case TrustStatus.unverified:
        return AppColors.statusUnverified;
    }
  }

  /// Get translation key for trust status
  static String getTranslationKey(TrustStatus status) {
    switch (status) {
      case TrustStatus.verified:
        return 'trust.verified';
      case TrustStatus.submitted:
        return 'trust.submitted';
      case TrustStatus.conflicting:
        return 'trust.conflicting';
      case TrustStatus.expired:
        return 'trust.expired';
      case TrustStatus.rejected:
        return 'trust.rejected';
      case TrustStatus.unverified:
        return 'trust.unverified';
    }
  }
}
