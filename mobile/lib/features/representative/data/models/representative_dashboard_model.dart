import '../../../../core/config/api_config.dart';

/// Representative Dashboard Models matching canonical Hajjk backend responses
class RepresentativeKpiModel {
  final int total;
  final int underReview;
  final int changesRequested;
  final int approved;
  final int rejected;

  const RepresentativeKpiModel({
    required this.total,
    required this.underReview,
    required this.changesRequested,
    required this.approved,
    this.rejected = 0,
  });

  factory RepresentativeKpiModel.empty() {
    return const RepresentativeKpiModel(
      total: 0,
      underReview: 0,
      changesRequested: 0,
      approved: 0,
      rejected: 0,
    );
  }

  factory RepresentativeKpiModel.fromJson(Map<String, dynamic> json) {
    return RepresentativeKpiModel(
      total: _asInt(json['total']),
      underReview: _asInt(json['under_review']),
      changesRequested: _asInt(json['changes_requested']),
      approved: _asInt(json['approved']),
      rejected: _asInt(json['rejected']),
    );
  }

  static int _asInt(dynamic val) {
    if (val is int) return val;
    return int.tryParse(val?.toString() ?? '0') ?? 0;
  }
}

class RepresentativeCampaignItemModel {
  final int id;
  final int? submissionId;
  final String nameAr;
  final String nameEn;
  final String? permitNumber;
  final String? seasonYear;
  final String status;
  final double? price;
  final String? currency;
  final String? imageUrl;
  final String? location;
  final String? categoryNameAr;
  final String? categoryNameEn;
  final String? reviewNotes;
  final String? reviewAction;
  final String? reviewDate;

  const RepresentativeCampaignItemModel({
    required this.id,
    this.submissionId,
    required this.nameAr,
    required this.nameEn,
    this.permitNumber,
    this.seasonYear,
    required this.status,
    this.price,
    this.currency,
    this.imageUrl,
    this.location,
    this.categoryNameAr,
    this.categoryNameEn,
    this.reviewNotes,
    this.reviewAction,
    this.reviewDate,
  });

  factory RepresentativeCampaignItemModel.fromJson(Map<String, dynamic> json) {
    final resolvedImg = ApiConfig.resolveCampaignCardMedia(json);

    return RepresentativeCampaignItemModel(
      id: json['real_campaign_id'] is int
          ? json['real_campaign_id'] as int
          : (json['id'] is int
              ? json['id'] as int
              : int.tryParse(json['real_campaign_id']?.toString() ?? json['id']?.toString() ?? '0') ?? 0),
      submissionId: json['submission_id'] != null ? int.tryParse(json['submission_id'].toString()) : null,
      nameAr: (json['campaign_name_ar'] ?? json['name_ar'] ?? '').toString(),
      nameEn: (json['campaign_name_en'] ?? json['name_en'] ?? '').toString(),
      permitNumber: json['permit_number']?.toString(),
      seasonYear: json['season_year']?.toString(),
      status: (json['submission_status'] ?? json['campaign_visibility'] ?? json['status'] ?? 'draft').toString(),
      price: json['price'] != null ? double.tryParse(json['price'].toString()) : null,
      currency: json['price_currency']?.toString() ?? 'SAR',
      imageUrl: resolvedImg,
      location: json['location']?.toString() ??
          json['departure_city']?.toString() ??
          json['city']?.toString() ??
          json['region']?.toString() ??
          json['camp_location']?.toString(),
      categoryNameAr: json['category_name_ar']?.toString(),
      categoryNameEn: json['category_name_en']?.toString(),
      reviewNotes: json['latest_feedback_notes']?.toString() ?? json['review_notes']?.toString(),
      reviewAction: json['latest_review_action']?.toString(),
      reviewDate: json['latest_feedback_date']?.toString(),
    );
  }

  bool get hasReviewNotes => reviewNotes != null && reviewNotes!.trim().isNotEmpty;

  String get rawStatus => status.toLowerCase();

  bool get isReviewRelevant {
    final s = rawStatus;
    return s != 'draft' && s != 'archived';
  }

  bool get canEdit {
    final s = status.toLowerCase();
    return s == 'draft' || s == 'changes_requested';
  }

  bool get canDelete {
    final s = status.toLowerCase();
    return s == 'draft';
  }

  String get normalizedStatus {
    final s = status.toLowerCase();
    if (s == 'published' || s == 'approved' || s == 'active') return 'published';
    if (s == 'under_review' || s == 'submitted' || s == 'pending_review' || s == 'pending') return 'under_review';
    if (s == 'changes_requested' || s == 'modifications_required') return 'changes_requested';
    if (s == 'draft') return 'draft';
    if (s == 'rejected') return 'rejected';
    if (s == 'archived') return 'archived';
    return s;
  }

  /// Review workflow normalization grouping submitted/under_review and approved/published
  String get normalizedReviewStatus {
    final s = status.toLowerCase();
    if (s == 'approved' || s == 'published' || s == 'active') return 'approved';
    if (s == 'submitted' || s == 'under_review' || s == 'pending_review' || s == 'pending') return 'under_review';
    if (s == 'changes_requested' || s == 'modifications_required') return 'changes_requested';
    if (s == 'rejected') return 'rejected';
    if (s == 'draft') return 'draft';
    if (s == 'archived') return 'archived';
    return s;
  }

  String localizedStatus(bool isRtl) {
    switch (normalizedStatus) {
      case 'published':
        return isRtl ? 'منشورة' : 'Published';
      case 'under_review':
        return isRtl ? 'قيد المراجعة' : 'Under Review';
      case 'changes_requested':
        return isRtl ? 'مطلوب تعديلات' : 'Changes Requested';
      case 'draft':
        return isRtl ? 'مسودة' : 'Draft';
      case 'rejected':
        return isRtl ? 'مرفوضة' : 'Rejected';
      case 'archived':
        return isRtl ? 'مؤرشفة' : 'Archived';
      default:
        return status;
    }
  }

  /// Exact canonical review status label for badges on Review screen
  String localizedReviewStatus(bool isRtl) {
    switch (rawStatus) {
      case 'published':
        return isRtl ? 'منشورة' : 'Published';
      case 'approved':
        return isRtl ? 'معتمدة' : 'Approved';
      case 'submitted':
      case 'under_review':
      case 'pending_review':
      case 'pending':
        return isRtl ? 'قيد المراجعة' : 'Under Review';
      case 'changes_requested':
      case 'modifications_required':
        return isRtl ? 'مطلوب تعديلات' : 'Changes Requested';
      case 'rejected':
        return isRtl ? 'مرفوضة' : 'Rejected';
      case 'draft':
        return isRtl ? 'مسودة' : 'Draft';
      case 'archived':
        return isRtl ? 'مؤرشفة' : 'Archived';
      default:
        return status;
    }
  }

  String localizedName(String langCode) {
    if (langCode == 'ar') {
      return nameAr.isNotEmpty ? nameAr : (nameEn.isNotEmpty ? nameEn : 'حملة بدون عنوان');
    }
    return nameEn.isNotEmpty ? nameEn : (nameAr.isNotEmpty ? nameAr : 'Untitled Campaign');
  }

  String localizedSeason(bool isRtl) {
    final year = seasonYear ?? '1448';
    return isRtl ? 'موسم حج $yearهـ' : 'Hajj Season $year';
  }

  String? localizedCategory(bool isRtl) {
    if (isRtl) {
      if (categoryNameAr != null && categoryNameAr!.trim().isNotEmpty) {
        return categoryNameAr!.trim();
      }
      if (categoryNameEn != null && categoryNameEn!.trim().isNotEmpty) {
        return categoryNameEn!.trim();
      }
    } else {
      if (categoryNameEn != null && categoryNameEn!.trim().isNotEmpty) {
        return categoryNameEn!.trim();
      }
      if (categoryNameAr != null && categoryNameAr!.trim().isNotEmpty) {
        return categoryNameAr!.trim();
      }
    }
    return null;
  }

  String? formattedPrice(bool isRtl) {
    if (price == null) return null;
    final formatted = price! >= 1000
        ? '${(price! ~/ 1000)},${(price! % 1000).toInt().toString().padLeft(3, '0')}'
        : price!.toStringAsFixed(price! % 1 == 0 ? 0 : 2);
    final curr = currency ?? (isRtl ? 'ر.س' : 'SAR');
    return isRtl ? '$formatted $curr' : '$curr $formatted';
  }
}

class RepresentativeActivityItemModel {
  final int id;
  final String action;
  final String entityType;
  final int? entityId;
  final String? createdAt;
  final String? actorName;

  const RepresentativeActivityItemModel({
    required this.id,
    required this.action,
    required this.entityType,
    this.entityId,
    this.createdAt,
    this.actorName,
  });

  factory RepresentativeActivityItemModel.fromJson(Map<String, dynamic> json) {
    return RepresentativeActivityItemModel(
      id: json['id'] is int ? json['id'] as int : int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      action: (json['action'] ?? '').toString(),
      entityType: (json['entity_type'] ?? '').toString(),
      entityId: json['entity_id'] != null ? int.tryParse(json['entity_id'].toString()) : null,
      createdAt: json['created_at']?.toString(),
      actorName: json['actor_name']?.toString(),
    );
  }
}

class RepresentativeCompanyModel {
  final int id;
  final String nameAr;
  final String nameEn;
  final String? commercialReg;
  final String? licenseNumber;
  final String approvalStatus;

  const RepresentativeCompanyModel({
    required this.id,
    required this.nameAr,
    required this.nameEn,
    this.commercialReg,
    this.licenseNumber,
    required this.approvalStatus,
  });

  factory RepresentativeCompanyModel.fromJson(Map<String, dynamic> json) {
    return RepresentativeCompanyModel(
      id: json['id'] is int ? json['id'] as int : int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      nameAr: (json['name_ar'] ?? '').toString(),
      nameEn: (json['name_en'] ?? '').toString(),
      commercialReg: json['commercial_reg']?.toString(),
      licenseNumber: json['license_number']?.toString(),
      approvalStatus: (json['approval_status'] ?? 'draft').toString(),
    );
  }
}

class RepresentativeDashboardData {
  final RepresentativeKpiModel kpis;
  final List<RepresentativeCampaignItemModel> recentCampaigns;
  final List<RepresentativeActivityItemModel> recentActivity;
  final RepresentativeCompanyModel? company;
  final int alertCount;

  const RepresentativeDashboardData({
    required this.kpis,
    required this.recentCampaigns,
    required this.recentActivity,
    this.company,
    required this.alertCount,
  });

  factory RepresentativeDashboardData.empty() {
    return RepresentativeDashboardData(
      kpis: RepresentativeKpiModel.empty(),
      recentCampaigns: const [],
      recentActivity: const [],
      company: null,
      alertCount: 0,
    );
  }

  factory RepresentativeDashboardData.fromJson(Map<String, dynamic> json) {
    final kpiJson = json['kpis'] as Map<String, dynamic>? ?? {};
    final campaignsRaw = json['recent_campaigns'] as List<dynamic>? ?? [];
    final activityRaw = json['recent_activity'] as List<dynamic>? ?? [];
    final companyRaw = json['company'] as Map<String, dynamic>?;
    final alertsRaw = json['alerts'] as Map<String, dynamic>?;

    return RepresentativeDashboardData(
      kpis: RepresentativeKpiModel.fromJson(kpiJson),
      recentCampaigns: campaignsRaw
          .whereType<Map<String, dynamic>>()
          .map((c) => RepresentativeCampaignItemModel.fromJson(c))
          .toList(),
      recentActivity: activityRaw
          .whereType<Map<String, dynamic>>()
          .map((a) => RepresentativeActivityItemModel.fromJson(a))
          .toList(),
      company: companyRaw != null ? RepresentativeCompanyModel.fromJson(companyRaw) : null,
      alertCount: alertsRaw != null
          ? (alertsRaw['count'] is int
              ? alertsRaw['count'] as int
              : int.tryParse(alertsRaw['count']?.toString() ?? '0') ?? 0)
          : 0,
    );
  }
}

/// Paginated response model for GET /api/v1/representative/reviews
class RepresentativeReviewPageData {
  final RepresentativeKpiModel kpis;
  final List<String> seasons;
  final List<RepresentativeCampaignItemModel> items;
  final int total;
  final int page;
  final int perPage;
  final int totalPages;

  const RepresentativeReviewPageData({
    required this.kpis,
    required this.seasons,
    required this.items,
    required this.total,
    required this.page,
    required this.perPage,
    required this.totalPages,
  });

  factory RepresentativeReviewPageData.empty() {
    return RepresentativeReviewPageData(
      kpis: RepresentativeKpiModel.empty(),
      seasons: const [],
      items: const [],
      total: 0,
      page: 1,
      perPage: 10,
      totalPages: 0,
    );
  }

  factory RepresentativeReviewPageData.fromJson(Map<String, dynamic> json) {
    final kpiJson = json['kpis'] as Map<String, dynamic>? ?? {};
    final seasonsRaw = json['seasons'] as List<dynamic>? ?? [];
    final itemsRaw = json['items'] as List<dynamic>? ?? [];
    final pagRaw = json['pagination'] as Map<String, dynamic>? ?? {};

    return RepresentativeReviewPageData(
      kpis: RepresentativeKpiModel.fromJson(kpiJson),
      seasons: seasonsRaw.map((s) => s.toString()).where((s) => s.isNotEmpty).toList(),
      items: itemsRaw
          .whereType<Map<String, dynamic>>()
          .map((item) => RepresentativeCampaignItemModel.fromJson(item))
          .toList(),
      total: int.tryParse(pagRaw['total']?.toString() ?? '0') ?? 0,
      page: int.tryParse(pagRaw['page']?.toString() ?? '1') ?? 1,
      perPage: int.tryParse(pagRaw['per_page']?.toString() ?? '10') ?? 10,
      totalPages: int.tryParse(pagRaw['total_pages']?.toString() ?? '0') ?? 0,
    );
  }
}


