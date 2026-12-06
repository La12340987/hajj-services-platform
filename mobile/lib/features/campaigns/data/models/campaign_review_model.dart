/// Campaign Review & Rating Models (aligned with canonical `/api/v1/campaigns/{id}/reviews`)
class CampaignReviewModel {
  final int id;
  final int campaignId;
  final String reviewerName;
  final int rating;
  final String? reviewTitle;
  final String reviewText;
  final String status;
  final bool isVerifiedExperience;
  final String verificationStatus;
  final bool canEdit;
  final bool canDelete;
  final String? createdAt;
  final String? updatedAt;

  const CampaignReviewModel({
    required this.id,
    required this.campaignId,
    required this.reviewerName,
    required this.rating,
    this.reviewTitle,
    required this.reviewText,
    required this.status,
    this.isVerifiedExperience = false,
    this.verificationStatus = 'unverified',
    this.canEdit = false,
    this.canDelete = false,
    this.createdAt,
    this.updatedAt,
  });

  String get statusTranslationKey {
    switch (status) {
      case 'approved':
        return 'reviews.status_approved';
      case 'rejected':
        return 'reviews.status_rejected';
      case 'archived':
        return 'reviews.status_archived';
      default:
        return 'reviews.status_pending_moderation';
    }
  }

  factory CampaignReviewModel.fromJson(Map<String, dynamic> json) {
    return CampaignReviewModel(
      id: _parseInt(json['id']),
      campaignId: _parseInt(json['campaign_id']),
      reviewerName: (json['reviewer_name'] ?? '').toString(),
      rating: _parseInt(json['rating']).clamp(1, 5),
      reviewTitle: json['review_title']?.toString(),
      reviewText: (json['review_text'] ?? '').toString(),
      status: (json['status'] ?? 'pending_moderation').toString(),
      isVerifiedExperience: json['is_verified_experience'] == true || json['is_verified_experience'] == 1,
      verificationStatus: (json['verification_status'] ?? 'unverified').toString(),
      canEdit: json['can_edit'] == true || json['can_edit'] == 1,
      canDelete: json['can_delete'] == true || json['can_delete'] == 1,
      createdAt: json['created_at']?.toString(),
      updatedAt: json['updated_at']?.toString(),
    );
  }

  static int _parseInt(dynamic v) {
    if (v is int) return v;
    return int.tryParse(v?.toString() ?? '') ?? 0;
  }
}

class RatingDistributionBucket {
  final int stars;
  final int count;
  final double percentage;

  const RatingDistributionBucket({
    required this.stars,
    required this.count,
    required this.percentage,
  });

  factory RatingDistributionBucket.fromJson(Map<String, dynamic> json) {
    return RatingDistributionBucket(
      stars: int.tryParse(json['stars']?.toString() ?? '') ?? 0,
      count: int.tryParse(json['count']?.toString() ?? '') ?? 0,
      percentage: double.tryParse(json['percentage']?.toString() ?? '') ?? 0.0,
    );
  }
}

class CampaignReviewsSummaryModel {
  final double? averageRating;
  final int approvedCount;
  final List<RatingDistributionBucket> distribution;

  const CampaignReviewsSummaryModel({
    this.averageRating,
    this.approvedCount = 0,
    this.distribution = const [],
  });

  factory CampaignReviewsSummaryModel.fromJson(Map<String, dynamic> json) {
    final rawDist = json['distribution'];
    final buckets = <RatingDistributionBucket>[];
    if (rawDist is Map) {
      for (int s = 5; s >= 1; s--) {
        final item = rawDist[s.toString()] ?? rawDist[s];
        if (item is Map<String, dynamic>) {
          buckets.add(RatingDistributionBucket.fromJson(item));
        } else if (item is Map) {
          buckets.add(RatingDistributionBucket.fromJson(
            item.map((k, v) => MapEntry(k.toString(), v)),
          ));
        }
      }
    } else if (rawDist is List) {
      for (final item in rawDist) {
        if (item is Map<String, dynamic>) {
          buckets.add(RatingDistributionBucket.fromJson(item));
        }
      }
    }

    return CampaignReviewsSummaryModel(
      averageRating: json['average_rating'] != null
          ? double.tryParse(json['average_rating'].toString())
          : null,
      approvedCount: int.tryParse(json['approved_count']?.toString() ?? '') ?? 0,
      distribution: buckets,
    );
  }
}

class CampaignReviewsPayload {
  final int campaignId;
  final bool reviewsEnabled;
  final CampaignReviewsSummaryModel summary;
  final List<CampaignReviewModel> items;
  final CampaignReviewModel? myReview;
  final bool canSubmit;
  final String? eligibilityReason;

  const CampaignReviewsPayload({
    required this.campaignId,
    this.reviewsEnabled = true,
    this.summary = const CampaignReviewsSummaryModel(),
    this.items = const [],
    this.myReview,
    this.canSubmit = false,
    this.eligibilityReason,
  });

  factory CampaignReviewsPayload.fromJson(Map<String, dynamic> json) {
    final summaryRaw = json['summary'];
    final summary = summaryRaw is Map<String, dynamic>
        ? CampaignReviewsSummaryModel.fromJson(summaryRaw)
        : const CampaignReviewsSummaryModel();

    final itemsRaw = json['items'] as List<dynamic>? ?? const [];
    final items = itemsRaw
        .whereType<Map<String, dynamic>>()
        .map(CampaignReviewModel.fromJson)
        .toList();

    final myRevRaw = json['my_review'];
    final myReview = myRevRaw is Map<String, dynamic>
        ? CampaignReviewModel.fromJson(myRevRaw)
        : null;

    return CampaignReviewsPayload(
      campaignId: int.tryParse(json['campaign_id']?.toString() ?? '') ?? 0,
      reviewsEnabled: json['reviews_enabled'] != false,
      summary: summary,
      items: items,
      myReview: myReview,
      canSubmit: json['can_submit'] == true,
      eligibilityReason: json['eligibility_reason']?.toString(),
    );
  }
}
