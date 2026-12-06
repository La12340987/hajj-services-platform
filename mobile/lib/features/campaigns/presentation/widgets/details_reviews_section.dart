import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/errors/app_exception.dart';
import '../../data/campaign_review_repository.dart';
import '../../data/models/campaign_review_model.dart';

/// Campaign Approved Reviews & Ratings Section for CampaignDetailsScreen.
/// Displays:
/// - Average rating & approved review count
/// - 1..5 star distribution bars
/// - Approved reviews list (masked names only)
/// - Authenticated pilgrim's own review with moderation status, Edit & Delete
/// - Eligible pilgrim submission modal with clean StatefulWidget controller lifecycle
class DetailsReviewsSection extends StatefulWidget {
  final int campaignId;
  final CampaignReviewRepository? repository;
  final CampaignReviewsPayload? initialPayload;

  const DetailsReviewsSection({
    super.key,
    required this.campaignId,
    this.repository,
    this.initialPayload,
  });

  @override
  State<DetailsReviewsSection> createState() => _DetailsReviewsSectionState();
}

class _DetailsReviewsSectionState extends State<DetailsReviewsSection> {
  late final CampaignReviewRepository _repo;
  CampaignReviewsPayload? _payload;
  bool _isLoading = false;
  bool _isSubmitting = false;
  String? _loadError;

  @override
  void initState() {
    super.initState();
    _repo = widget.repository ?? CampaignReviewRepository();
    if (widget.initialPayload != null) {
      _payload = widget.initialPayload;
    } else {
      _fetchReviews();
    }
  }

  Future<void> _fetchReviews() async {
    setState(() {
      _isLoading = true;
      _loadError = null;
    });
    try {
      final result = await _repo.getCampaignReviews(widget.campaignId);
      if (!mounted) return;
      setState(() {
        _payload = result;
        _isLoading = false;
      });
    } on AppException catch (e) {
      if (!mounted) return;
      setState(() {
        _loadError = e.message;
        _isLoading = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _loadError = null;
        _isLoading = false;
      });
    }
  }

  void _showSnack(String message, {required bool isError}) {
    if (!mounted) return;
    final messenger = ScaffoldMessenger.of(context);
    messenger.clearSnackBars();
    messenger.showSnackBar(
      SnackBar(
        content: Text(message, style: const TextStyle(fontFamily: 'Cairo', fontSize: 12)),
        backgroundColor: isError ? Colors.red.shade700 : AppColors.deepEmerald,
        behavior: SnackBarBehavior.floating,
      ),
    );
  }

  Future<void> _openEditorSheet({CampaignReviewModel? existing}) async {
    final result = await showModalBottomSheet<_ReviewFormResult>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (_) => _ReviewEditorSheet(existing: existing),
    );

    if (result == null || !mounted) return;

    final fallbackUpdatedMsg = context.tr('reviews.updated_pending');
    final fallbackSubmittedMsg = context.tr('reviews.submitted_pending');
    setState(() => _isSubmitting = true);
    try {
      String message;
      if (existing != null) {
        final res = await _repo.updateReview(
          reviewId: existing.id,
          rating: result.rating,
          title: result.title,
          comment: result.comment,
        );
        message = res.message.isNotEmpty ? res.message : fallbackUpdatedMsg;
      } else {
        final res = await _repo.submitReview(
          campaignId: widget.campaignId,
          rating: result.rating,
          title: result.title,
          comment: result.comment,
        );
        message = res.message.isNotEmpty ? res.message : fallbackSubmittedMsg;
      }

      if (!mounted) return;
      setState(() => _isSubmitting = false);
      _showSnack(message, isError: false);
      await _fetchReviews();
    } on AppException catch (e) {
      if (!mounted) return;
      setState(() => _isSubmitting = false);
      _showSnack(
        e.technicalMessage?.isNotEmpty == true ? e.technicalMessage! : context.tr(e.translationKey),
        isError: true,
      );
    } catch (e) {
      if (!mounted) return;
      setState(() => _isSubmitting = false);
      _showSnack(e.toString(), isError: true);
    }
  }

  Future<void> _deleteOwnReview(CampaignReviewModel review) async {
    setState(() => _isSubmitting = true);
    try {
      final msg = await _repo.deleteReview(review.id);
      if (!mounted) return;
      setState(() => _isSubmitting = false);
      _showSnack(
        msg.isNotEmpty ? msg : context.tr('reviews.deleted_ok'),
        isError: false,
      );
      await _fetchReviews();
    } on AppException catch (e) {
      if (!mounted) return;
      setState(() => _isSubmitting = false);
      _showSnack(
        e.technicalMessage?.isNotEmpty == true ? e.technicalMessage! : context.tr(e.translationKey),
        isError: true,
      );
    } catch (e) {
      if (!mounted) return;
      setState(() => _isSubmitting = false);
      _showSnack(e.toString(), isError: true);
    }
  }

  Color _statusColor(String status) {
    switch (status) {
      case 'approved':
        return const Color(0xFF059669);
      case 'rejected':
        return const Color(0xFFDC2626);
      case 'archived':
        return Colors.blueGrey;
      default:
        return const Color(0xFFD97706);
    }
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final payload = _payload;

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
      child: Card(
        key: const Key('details_reviews_section'),
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        elevation: 1,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Row(
                children: [
                  Icon(
                    Icons.star_rate_rounded,
                    color: isDark ? AppColors.gold : AppColors.deepEmerald,
                    size: 22,
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      context.tr('reviews.section_title'),
                      style: TextStyle(
                        fontFamily: 'Cairo',
                        fontSize: 15,
                        fontWeight: FontWeight.w800,
                        color: isDark ? AppColors.gold : AppColors.deepEmerald,
                      ),
                    ),
                  ),
                  if (payload != null && payload.canSubmit && payload.reviewsEnabled)
                    ElevatedButton.icon(
                      key: const Key('write_review_btn'),
                      onPressed: _isSubmitting ? null : () => _openEditorSheet(),
                      icon: const Icon(Icons.rate_review_outlined, size: 15),
                      label: Text(
                        context.tr('reviews.write_review'),
                        style: const TextStyle(fontFamily: 'Cairo', fontSize: 11.5, fontWeight: FontWeight.w700),
                      ),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AppColors.deepEmerald,
                        foregroundColor: Colors.white,
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                      ),
                    ),
                ],
              ),
              const SizedBox(height: 12),
              if (_isLoading && payload == null)
                const Padding(
                  padding: EdgeInsets.symmetric(vertical: 20),
                  child: Center(child: CircularProgressIndicator(strokeWidth: 2)),
                )
              else if (_loadError != null && payload == null)
                Padding(
                  padding: const EdgeInsets.symmetric(vertical: 12),
                  child: Text(
                    _loadError!,
                    style: TextStyle(fontFamily: 'Cairo', fontSize: 12, color: Colors.red.shade700),
                  ),
                )
              else if (payload != null) ...[
                _buildSummaryBox(context, isDark, payload.summary),
                const SizedBox(height: 12),
                if (payload.myReview != null) ...[
                  _buildOwnReviewCard(context, isDark, payload.myReview!, payload.reviewsEnabled),
                  const SizedBox(height: 12),
                ] else if (!payload.reviewsEnabled) ...[
                  _buildInfoBanner(context.tr('reviews.disabled_notice'), isDark),
                  const SizedBox(height: 10),
                ] else if (payload.eligibilityReason == 'login_required') ...[
                  _buildInfoBanner(context.tr('reviews.login_to_review'), isDark),
                  const SizedBox(height: 10),
                ] else if (payload.eligibilityReason == 'pilgrim_only' ||
                    payload.eligibilityReason == 'own_campaign_forbidden') ...[
                  _buildInfoBanner(context.tr('reviews.pilgrim_only_notice'), isDark),
                  const SizedBox(height: 10),
                ],
                if (payload.items.isEmpty)
                  Padding(
                    padding: const EdgeInsets.symmetric(vertical: 12),
                    child: Column(
                      children: [
                        Text(
                          context.tr('reviews.empty_title'),
                          style: const TextStyle(fontFamily: 'Cairo', fontSize: 13, fontWeight: FontWeight.w700),
                        ),
                        const SizedBox(height: 4),
                        Text(
                          context.tr('reviews.empty_desc'),
                          textAlign: TextAlign.center,
                          style: TextStyle(
                            fontFamily: 'Cairo',
                            fontSize: 11.5,
                            color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                          ),
                        ),
                      ],
                    ),
                  )
                else
                  Column(
                    children: payload.items
                        .map((item) => _buildApprovedReviewCard(context, isDark, item))
                        .toList(),
                  ),
              ],
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildSummaryBox(BuildContext context, bool isDark, CampaignReviewsSummaryModel summary) {
    final avgText = summary.averageRating != null ? summary.averageRating!.toStringAsFixed(1) : '—';
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurfaceSecondary : AppColors.warmCream.withValues(alpha: 0.45),
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: isDark ? AppColors.darkBorder : AppColors.lightBorder),
      ),
      child: Row(
        children: [
          Column(
            children: [
              Text(
                avgText,
                key: const Key('reviews_average_rating'),
                style: TextStyle(
                  fontFamily: 'Cairo',
                  fontSize: 26,
                  fontWeight: FontWeight.w800,
                  color: isDark ? AppColors.gold : AppColors.deepEmerald,
                ),
              ),
              Row(
                mainAxisSize: MainAxisSize.min,
                children: List.generate(5, (i) {
                  final filled = summary.averageRating != null && (i + 1) <= summary.averageRating!.round();
                  return Icon(
                    filled ? Icons.star_rounded : Icons.star_border_rounded,
                    color: const Color(0xFFD97706),
                    size: 16,
                  );
                }),
              ),
              const SizedBox(height: 2),
              Text(
                '${summary.approvedCount} ${context.tr('reviews.total_reviews')}',
                style: TextStyle(
                  fontFamily: 'Cairo',
                  fontSize: 10.5,
                  color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                ),
              ),
            ],
          ),
          const SizedBox(width: 16),
          Expanded(
            child: Column(
              children: summary.distribution.map((b) {
                return Padding(
                  padding: const EdgeInsets.symmetric(vertical: 2),
                  child: Row(
                    children: [
                      SizedBox(
                        width: 28,
                        child: Text('${b.stars}★', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700)),
                      ),
                      Expanded(
                        child: ClipRRect(
                          borderRadius: BorderRadius.circular(4),
                          child: LinearProgressIndicator(
                            value: (b.percentage / 100.0).clamp(0.0, 1.0),
                            minHeight: 6,
                            backgroundColor: Colors.grey.withValues(alpha: 0.2),
                            color: AppColors.gold,
                          ),
                        ),
                      ),
                      const SizedBox(width: 6),
                      SizedBox(
                        width: 22,
                        child: Text(
                          '${b.count}',
                          textAlign: TextAlign.end,
                          style: const TextStyle(fontSize: 11),
                        ),
                      ),
                    ],
                  ),
                );
              }).toList(),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildOwnReviewCard(
    BuildContext context,
    bool isDark,
    CampaignReviewModel myReview,
    bool reviewsEnabled,
  ) {
    final badgeColor = _statusColor(myReview.status);
    return Container(
      key: const Key('my_review_card'),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: AppColors.deepEmerald.withValues(alpha: isDark ? 0.16 : 0.05),
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: AppColors.deepEmerald.withValues(alpha: 0.45)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  context.tr('reviews.your_review'),
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 12.5,
                    fontWeight: FontWeight.w800,
                    color: isDark ? AppColors.gold : AppColors.deepEmerald,
                  ),
                ),
              ),
              Container(
                key: const Key('my_review_status_badge'),
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                decoration: BoxDecoration(
                  color: badgeColor.withValues(alpha: 0.14),
                  borderRadius: BorderRadius.circular(6),
                ),
                child: Text(
                  context.tr(myReview.statusTranslationKey),
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 10.5,
                    fontWeight: FontWeight.w700,
                    color: badgeColor,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 4),
          Row(
            children: List.generate(
              5,
              (i) => Icon(
                i < myReview.rating ? Icons.star_rounded : Icons.star_border_rounded,
                color: const Color(0xFFD97706),
                size: 16,
              ),
            ),
          ),
          if (myReview.reviewTitle != null && myReview.reviewTitle!.isNotEmpty) ...[
            const SizedBox(height: 4),
            Text(
              myReview.reviewTitle!,
              style: const TextStyle(fontFamily: 'Cairo', fontSize: 12.5, fontWeight: FontWeight.w700),
            ),
          ],
          const SizedBox(height: 4),
          Text(
            myReview.reviewText,
            style: const TextStyle(fontFamily: 'Cairo', fontSize: 12),
          ),
          const SizedBox(height: 8),
          Wrap(
            spacing: 8,
            children: [
              if (myReview.canEdit && reviewsEnabled)
                OutlinedButton.icon(
                  key: const Key('edit_own_review_btn'),
                  onPressed: _isSubmitting ? null : () => _openEditorSheet(existing: myReview),
                  icon: const Icon(Icons.edit_outlined, size: 14),
                  label: Text(context.tr('reviews.edit_review'), style: const TextStyle(fontSize: 11)),
                ),
              if (myReview.canDelete)
                TextButton.icon(
                  key: const Key('delete_own_review_btn'),
                  onPressed: _isSubmitting ? null : () => _deleteOwnReview(myReview),
                  icon: const Icon(Icons.delete_outline_rounded, size: 15, color: Colors.redAccent),
                  label: Text(
                    context.tr('reviews.delete_btn'),
                    style: const TextStyle(fontSize: 11, color: Colors.redAccent),
                  ),
                ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildApprovedReviewCard(BuildContext context, bool isDark, CampaignReviewModel item) {
    return Container(
      key: Key('approved_review_${item.id}'),
      margin: const EdgeInsets.only(bottom: 8),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurfaceSecondary : Colors.white,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: isDark ? AppColors.darkBorder : AppColors.lightBorder),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  item.reviewerName,
                  style: const TextStyle(fontFamily: 'Cairo', fontSize: 12.5, fontWeight: FontWeight.w700),
                ),
              ),
              Row(
                mainAxisSize: MainAxisSize.min,
                children: List.generate(
                  5,
                  (i) => Icon(
                    i < item.rating ? Icons.star_rounded : Icons.star_border_rounded,
                    color: const Color(0xFFD97706),
                    size: 14,
                  ),
                ),
              ),
            ],
          ),
          if (item.reviewTitle != null && item.reviewTitle!.isNotEmpty) ...[
            const SizedBox(height: 4),
            Text(
              item.reviewTitle!,
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 12,
                fontWeight: FontWeight.w700,
                color: isDark ? AppColors.gold : AppColors.deepEmerald,
              ),
            ),
          ],
          const SizedBox(height: 4),
          Text(
            item.reviewText,
            style: TextStyle(
              fontFamily: 'Cairo',
              fontSize: 12,
              color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildInfoBanner(String text, bool isDark) {
    return Container(
      padding: const EdgeInsets.all(10),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurfaceSecondary : Colors.grey.shade100,
        borderRadius: BorderRadius.circular(8),
      ),
      child: Text(
        text,
        style: TextStyle(
          fontFamily: 'Cairo',
          fontSize: 11.5,
          color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
        ),
      ),
    );
  }
}

class _ReviewFormResult {
  final int rating;
  final String title;
  final String comment;

  const _ReviewFormResult({
    required this.rating,
    required this.title,
    required this.comment,
  });
}

class _ReviewEditorSheet extends StatefulWidget {
  final CampaignReviewModel? existing;

  const _ReviewEditorSheet({this.existing});

  @override
  State<_ReviewEditorSheet> createState() => _ReviewEditorSheetState();
}

class _ReviewEditorSheetState extends State<_ReviewEditorSheet> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _titleCtrl;
  late final TextEditingController _commentCtrl;
  int _rating = 5;

  @override
  void initState() {
    super.initState();
    _rating = widget.existing?.rating ?? 5;
    _titleCtrl = TextEditingController(text: widget.existing?.reviewTitle ?? '');
    _commentCtrl = TextEditingController(text: widget.existing?.reviewText ?? '');
  }

  @override
  void dispose() {
    _titleCtrl.dispose();
    _commentCtrl.dispose();
    super.dispose();
  }

  void _submit() {
    if (!_formKey.currentState!.validate()) return;
    Navigator.of(context).pop(
      _ReviewFormResult(
        rating: _rating,
        title: _titleCtrl.text.trim(),
        comment: _commentCtrl.text.trim(),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    return Container(
      padding: EdgeInsets.only(
        left: 16,
        right: 16,
        top: 16,
        bottom: MediaQuery.of(context).viewInsets.bottom + 20,
      ),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : AppColors.lightSurface,
        borderRadius: const BorderRadius.vertical(top: Radius.circular(20)),
      ),
      child: SingleChildScrollView(
        child: Form(
          key: _formKey,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(
                widget.existing != null
                    ? context.tr('reviews.edit_review')
                    : context.tr('reviews.write_review'),
                style: TextStyle(
                  fontFamily: 'Cairo',
                  fontSize: 16,
                  fontWeight: FontWeight.w800,
                  color: isDark ? AppColors.gold : AppColors.deepEmerald,
                ),
              ),
              const SizedBox(height: 12),
              Text(
                context.tr('reviews.rating_label'),
                style: const TextStyle(fontFamily: 'Cairo', fontSize: 12.5, fontWeight: FontWeight.w700),
              ),
              Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: List.generate(5, (idx) {
                  final star = idx + 1;
                  return IconButton(
                    key: Key('review_star_$star'),
                    onPressed: () => setState(() => _rating = star),
                    icon: Icon(
                      star <= _rating ? Icons.star_rounded : Icons.star_border_rounded,
                      color: const Color(0xFFD97706),
                      size: 32,
                    ),
                  );
                }),
              ),
              const SizedBox(height: 8),
              TextFormField(
                key: const Key('review_title_field'),
                controller: _titleCtrl,
                maxLength: 150,
                decoration: InputDecoration(
                  labelText: context.tr('reviews.title_label'),
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                ),
              ),
              const SizedBox(height: 8),
              TextFormField(
                key: const Key('review_comment_field'),
                controller: _commentCtrl,
                maxLines: 4,
                maxLength: 2000,
                decoration: InputDecoration(
                  labelText: '${context.tr('reviews.comment_label')} *',
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                ),
                validator: (val) {
                  final text = (val ?? '').trim();
                  if (text.length < 10) {
                    return context.tr('reviews.err_text_length');
                  }
                  return null;
                },
              ),
              const SizedBox(height: 6),
              Text(
                context.tr('reviews.moderation_notice'),
                style: TextStyle(
                  fontFamily: 'Cairo',
                  fontSize: 11,
                  color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                ),
              ),
              const SizedBox(height: 14),
              ElevatedButton(
                key: const Key('submit_review_btn'),
                onPressed: _submit,
                style: ElevatedButton.styleFrom(
                  backgroundColor: AppColors.deepEmerald,
                  foregroundColor: Colors.white,
                  padding: const EdgeInsets.symmetric(vertical: 12),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                ),
                child: Text(
                  widget.existing != null
                      ? context.tr('reviews.update_btn')
                      : context.tr('reviews.submit_btn'),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
