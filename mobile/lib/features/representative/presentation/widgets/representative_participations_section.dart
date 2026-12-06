import 'dart:typed_data';
import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import '../../../../app/localization/app_localization.dart';
import '../../../../app/theme/app_colors.dart';
import '../../../../core/errors/app_exception.dart';
import '../../../campaigns/data/models/company_model.dart';
import '../../data/representative_repository.dart';

/// Selected supporting document payload (PDF, JPEG, or PNG)
class PickedParticipationFile {
  final String filename;
  final List<int> bytes;

  const PickedParticipationFile({
    required this.filename,
    required this.bytes,
  });
}

/// Representative Historical Season Participations Management Card
/// Allows authorized representatives to:
/// - View their company's participation records, review status, and administrative feedback
/// - Add documented historical participation (season, category, permit, supporting reference, notes)
/// - Edit records when permitted by review state (`draft` / `changes_requested`)
/// - Attach, replace, or remove private supporting documents (PDF, JPEG, PNG <= 5 MB)
/// - Securely preview/download their own uploaded documents via authenticated Bearer endpoint
/// - Submit records for administrative review
/// - Delete editable unverified records
///
/// Strictly enforces anti-self-verification: representatives NEVER see or invoke approval/verification actions.
class RepresentativeParticipationsSection extends StatefulWidget {
  static const int maxDocumentBytes = 5 * 1024 * 1024;
  static const List<String> allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png'];

  final RepresentativeRepository repository;
  final List<CompanySeasonParticipationModel> initialParticipations;
  final List<Map<String, dynamic>> initialCategories;
  final bool isFixtureMode;
  final Future<PickedParticipationFile?> Function()? filePickerOverride;

  const RepresentativeParticipationsSection({
    super.key,
    required this.repository,
    this.initialParticipations = const [],
    this.initialCategories = const [],
    this.isFixtureMode = false,
    this.filePickerOverride,
  });

  @override
  State<RepresentativeParticipationsSection> createState() =>
      _RepresentativeParticipationsSectionState();
}

class _RepresentativeParticipationsSectionState
    extends State<RepresentativeParticipationsSection> {
  List<CompanySeasonParticipationModel> _participations = [];
  List<Map<String, dynamic>> _categories = [];
  final Map<int, String> _selectedFilenames = {};
  int? _uploadingParticipationId;
  bool _isLoading = false;
  bool _isBusy = false;

  @override
  void initState() {
    super.initState();
    _participations = List.of(widget.initialParticipations);
    _categories = List.of(widget.initialCategories);
    if (!widget.isFixtureMode) {
      _refreshParticipations();
    }
  }

  @override
  void didUpdateWidget(covariant RepresentativeParticipationsSection oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (widget.isFixtureMode &&
        widget.initialParticipations != oldWidget.initialParticipations) {
      _participations = List.of(widget.initialParticipations);
    }
  }

  Future<void> _refreshParticipations() async {
    setState(() => _isLoading = true);
    try {
      final result = await widget.repository.getParticipations();
      if (!mounted) return;
      setState(() {
        _participations =
            (result['participations'] as List<CompanySeasonParticipationModel>?) ?? [];
        _categories =
            (result['categories'] as List<Map<String, dynamic>>?) ?? _categories;
        _isLoading = false;
      });
    } catch (_) {
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
  }

  Future<void> _openEditorSheet({CompanySeasonParticipationModel? existing}) async {
    final result = await showModalBottomSheet<_ParticipationEditorResult>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (_) => _ParticipationEditorSheet(
        existing: existing,
        categories: _categories,
        isBusy: _isBusy,
      ),
    );

    if (result == null || !mounted) return;
    await _saveRecord(
      existing: existing,
      seasonYear: result.seasonYear,
      categoryId: result.categoryId,
      permitNumber: result.permitNumber,
      supportingReference: result.supportingReference,
      descriptionAr: result.descriptionAr,
      descriptionEn: result.descriptionEn,
      submitForReview: result.submitForReview,
    );
  }

  Future<void> _saveRecord({
    CompanySeasonParticipationModel? existing,
    required int seasonYear,
    int? categoryId,
    required String permitNumber,
    required String supportingReference,
    required String descriptionAr,
    required String descriptionEn,
    required bool submitForReview,
  }) async {
    setState(() => _isBusy = true);
    try {
      final payload = <String, dynamic>{
        'season_year': seasonYear,
        'category_id': categoryId,
        'permit_number': permitNumber.isEmpty ? null : permitNumber,
        'supporting_reference':
            supportingReference.isEmpty ? null : supportingReference,
        'description_ar': descriptionAr.isEmpty ? null : descriptionAr,
        'description_en': descriptionEn.isEmpty ? null : descriptionEn,
        'submit_for_review': submitForReview,
      };

      List<CompanySeasonParticipationModel> updated;
      if (existing != null) {
        updated = await widget.repository.updateParticipation(existing.id, payload);
        if (submitForReview) {
          updated = await widget.repository.submitParticipation(existing.id);
        }
      } else {
        updated = await widget.repository.addParticipation(payload);
      }

      if (!mounted) return;
      setState(() {
        _participations = updated;
        _isBusy = false;
      });
      _showSnack(
        submitForReview
            ? context.tr('historical.status_submitted')
            : context.tr('historical.status_draft'),
        isError: false,
      );
    } on AppException catch (e) {
      if (mounted) {
        setState(() => _isBusy = false);
        _showSnack(e.message, isError: true);
      }
    } catch (e) {
      if (mounted) {
        setState(() => _isBusy = false);
        _showSnack(e.toString(), isError: true);
      }
    }
  }

  Future<void> _submitExisting(CompanySeasonParticipationModel item) async {
    setState(() => _isBusy = true);
    try {
      final updated = await widget.repository.submitParticipation(item.id);
      if (!mounted) return;
      setState(() {
        _participations = updated;
        _isBusy = false;
      });
      _showSnack(context.tr('historical.status_submitted'), isError: false);
    } on AppException catch (e) {
      if (mounted) {
        setState(() => _isBusy = false);
        _showSnack(e.message, isError: true);
      }
    } catch (e) {
      if (mounted) {
        setState(() => _isBusy = false);
        _showSnack(e.toString(), isError: true);
      }
    }
  }

  Future<PickedParticipationFile?> _pickSupportingFile() async {
    if (widget.filePickerOverride != null) {
      return await widget.filePickerOverride!();
    }

    final file = await FilePicker.pickFile(
      type: FileType.custom,
      allowedExtensions: RepresentativeParticipationsSection.allowedExtensions,
    );
    if (file == null) {
      return null;
    }

    final bytes = await file.readAsBytes();
    return PickedParticipationFile(
      filename: file.name,
      bytes: bytes,
    );
  }

  Future<void> _attachDocument(CompanySeasonParticipationModel item) async {
    if (!item.canEdit) return;
    try {
      final picked = await _pickSupportingFile();
      if (picked == null) return; // Cancelled safely

      final ext = picked.filename.contains('.')
          ? picked.filename.split('.').last.toLowerCase().trim()
          : '';
      if (!RepresentativeParticipationsSection.allowedExtensions.contains(ext)) {
        if (mounted) {
          _showSnack(context.tr('historical.participations_document_invalid_type'), isError: true);
        }
        return;
      }

      if (picked.bytes.isEmpty ||
          picked.bytes.length > RepresentativeParticipationsSection.maxDocumentBytes) {
        if (mounted) {
          _showSnack(context.tr('historical.participations_document_too_large'), isError: true);
        }
        return;
      }

      setState(() {
        _isBusy = true;
        _uploadingParticipationId = item.id;
        _selectedFilenames[item.id] = picked.filename;
      });

      final updated = await widget.repository.uploadParticipationDocument(
        participationId: item.id,
        fileBytes: picked.bytes,
        filename: picked.filename,
      );

      if (!mounted) return;
      setState(() {
        _participations = updated;
        _isBusy = false;
        _uploadingParticipationId = null;
      });
      _showSnack(
        '${context.tr('historical.participations_document_attached')}: ${picked.filename}',
        isError: false,
      );
    } on AppException catch (e) {
      if (mounted) {
        setState(() {
          _isBusy = false;
          _uploadingParticipationId = null;
        });
        _showSnack(
          e.technicalMessage?.isNotEmpty == true ? e.technicalMessage! : e.message,
          isError: true,
        );
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _isBusy = false;
          _uploadingParticipationId = null;
        });
        _showSnack(e.toString(), isError: true);
      }
    }
  }

  Future<void> _removeDocument(CompanySeasonParticipationModel item) async {
    if (!item.canEdit || !item.hasDocument) return;
    setState(() => _isBusy = true);
    try {
      final updated = await widget.repository.removeParticipationDocument(item.id);
      if (!mounted) return;
      setState(() {
        _participations = updated;
        _selectedFilenames.remove(item.id);
        _isBusy = false;
      });
      _showSnack(context.tr('historical.participations_document_remove'), isError: false);
    } on AppException catch (e) {
      if (mounted) {
        setState(() => _isBusy = false);
        _showSnack(
          e.technicalMessage?.isNotEmpty == true ? e.technicalMessage! : e.message,
          isError: true,
        );
      }
    } catch (e) {
      if (mounted) {
        setState(() => _isBusy = false);
        _showSnack(e.toString(), isError: true);
      }
    }
  }

  Future<void> _previewDocument(CompanySeasonParticipationModel item) async {
    if (!item.hasDocument) return;
    setState(() => _isBusy = true);
    try {
      final doc = await widget.repository.downloadParticipationDocument(item.id);
      if (!mounted) return;
      setState(() => _isBusy = false);

      final isImage = doc.contentType.toLowerCase().startsWith('image/');
      final displayName = doc.filename ?? _selectedFilenames[item.id] ?? 'document';

      await showDialog<void>(
        context: context,
        builder: (dialogCtx) {
          return AlertDialog(
            key: Key('participation_doc_preview_dialog_${item.id}'),
            title: Text(
              displayName,
              style: const TextStyle(fontFamily: 'Cairo', fontSize: 14, fontWeight: FontWeight.w800),
            ),
            content: SingleChildScrollView(
              child: isImage
                  ? ClipRRect(
                      borderRadius: BorderRadius.circular(8),
                      child: Image.memory(
                        Uint8List.fromList(doc.bytes),
                        fit: BoxFit.contain,
                      ),
                    )
                  : Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        const Icon(Icons.picture_as_pdf_rounded, size: 48, color: AppColors.deepEmerald),
                        const SizedBox(height: 10),
                        Text(
                          '${doc.contentType} (${(doc.bytes.length / 1024).toStringAsFixed(1)} KB)',
                          style: const TextStyle(fontFamily: 'Cairo', fontSize: 12),
                        ),
                      ],
                    ),
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.of(dialogCtx).pop(),
                child: Text(context.tr('common.back')),
              ),
            ],
          );
        },
      );
    } on AppException catch (e) {
      if (mounted) {
        setState(() => _isBusy = false);
        _showSnack(
          e.technicalMessage?.isNotEmpty == true ? e.technicalMessage! : e.message,
          isError: true,
        );
      }
    } catch (e) {
      if (mounted) {
        setState(() => _isBusy = false);
        _showSnack(e.toString(), isError: true);
      }
    }
  }

  Future<void> _deleteExisting(CompanySeasonParticipationModel item) async {
    setState(() => _isBusy = true);
    try {
      final updated = await widget.repository.deleteParticipation(item.id);
      if (!mounted) return;
      setState(() {
        _participations = updated;
        _isBusy = false;
      });
    } on AppException catch (e) {
      if (mounted) {
        setState(() => _isBusy = false);
        _showSnack(e.message, isError: true);
      }
    } catch (e) {
      if (mounted) {
        setState(() => _isBusy = false);
        _showSnack(e.toString(), isError: true);
      }
    }
  }

  void _showSnack(String message, {required bool isError}) {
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

  Color _statusColor(CompanySeasonParticipationModel item) {
    if (item.isVerified || item.reviewStatus == 'approved') {
      return const Color(0xFF059669);
    }
    switch (item.reviewStatus) {
      case 'submitted':
      case 'under_review':
        return const Color(0xFF2563EB);
      case 'changes_requested':
        return const Color(0xFFD97706);
      case 'rejected':
        return const Color(0xFFDC2626);
      default:
        return Colors.grey.shade700;
    }
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final langCode = Localizations.localeOf(context).languageCode;

    return Card(
      key: const Key('representative_participations_section'),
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
                  Icons.history_edu_rounded,
                  color: isDark ? AppColors.gold : AppColors.deepEmerald,
                  size: 20,
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    context.tr('historical.participations_title'),
                    style: TextStyle(
                      fontFamily: 'Cairo',
                      fontSize: 14.5,
                      fontWeight: FontWeight.w800,
                      color: isDark ? AppColors.gold : AppColors.deepEmerald,
                    ),
                  ),
                ),
                ElevatedButton.icon(
                  key: const Key('add_participation_btn'),
                  onPressed: _isBusy ? null : () => _openEditorSheet(),
                  icon: const Icon(Icons.add_rounded, size: 16),
                  label: Text(
                    context.tr('historical.participations_add'),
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
            if (_isLoading)
              const Padding(
                padding: EdgeInsets.symmetric(vertical: 16),
                child: Center(child: CircularProgressIndicator(strokeWidth: 2)),
              )
            else if (_participations.isEmpty)
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 12),
                child: Text(
                  context.tr('historical.participations_empty'),
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 12,
                    color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                  ),
                ),
              )
            else
              Column(
                children: _participations.map((item) {
                  final color = _statusColor(item);
                  return Container(
                    key: Key('participation_item_${item.id}'),
                    margin: const EdgeInsets.only(bottom: 10),
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: isDark ? AppColors.darkSurfaceSecondary : AppColors.warmCream.withValues(alpha: 0.45),
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(
                        color: isDark ? AppColors.darkBorder : AppColors.lightBorder,
                      ),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                              decoration: BoxDecoration(
                                color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.14),
                                borderRadius: BorderRadius.circular(6),
                              ),
                              child: Text(
                                '${item.seasonYear}',
                                style: TextStyle(
                                  fontFamily: 'Cairo',
                                  fontSize: 12,
                                  fontWeight: FontWeight.w800,
                                  color: isDark ? AppColors.gold : AppColors.deepEmerald,
                                ),
                              ),
                            ),
                            const SizedBox(width: 8),
                            if (item.localizedCategory(langCode) != null)
                              Expanded(
                                child: Text(
                                  item.localizedCategory(langCode)!,
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(
                                    fontFamily: 'Cairo',
                                    fontSize: 12,
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                              )
                            else
                              const Spacer(),
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                              decoration: BoxDecoration(
                                color: color.withValues(alpha: 0.14),
                                borderRadius: BorderRadius.circular(6),
                              ),
                              child: Text(
                                context.tr(item.statusTranslationKey),
                                style: TextStyle(
                                  fontFamily: 'Cairo',
                                  fontSize: 10.5,
                                  fontWeight: FontWeight.w700,
                                  color: color,
                                ),
                              ),
                            ),
                          ],
                        ),
                        if (item.localizedNotes(langCode) != null &&
                            item.localizedNotes(langCode)!.isNotEmpty) ...[
                          const SizedBox(height: 6),
                          Text(
                            item.localizedNotes(langCode)!,
                            style: TextStyle(
                              fontFamily: 'Cairo',
                              fontSize: 11.5,
                              color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
                            ),
                          ),
                        ],
                        if (item.supportingReference != null &&
                            item.supportingReference!.isNotEmpty) ...[
                          const SizedBox(height: 4),
                          Text(
                            '${context.tr('historical.participations_reference')}: ${item.supportingReference!}',
                            style: TextStyle(
                              fontFamily: 'Cairo',
                              fontSize: 11,
                              color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                            ),
                          ),
                        ],
                        if (_uploadingParticipationId == item.id) ...[
                          const SizedBox(height: 6),
                          Row(
                            children: [
                              const SizedBox(
                                width: 14,
                                height: 14,
                                child: CircularProgressIndicator(strokeWidth: 2),
                              ),
                              const SizedBox(width: 8),
                              Expanded(
                                child: Text(
                                  _selectedFilenames[item.id] ?? context.tr('common.loading'),
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(fontFamily: 'Cairo', fontSize: 11),
                                ),
                              ),
                            ],
                          ),
                        ] else if (item.hasDocument) ...[
                          const SizedBox(height: 6),
                          Wrap(
                            spacing: 6,
                            runSpacing: 4,
                            crossAxisAlignment: WrapCrossAlignment.center,
                            children: [
                              const Icon(Icons.attach_file_rounded, size: 13, color: AppColors.deepEmerald),
                              Text(
                                _selectedFilenames[item.id] ??
                                    context.tr('historical.participations_document_attached'),
                                key: Key('participation_doc_name_${item.id}'),
                                style: const TextStyle(
                                  fontFamily: 'Cairo',
                                  fontSize: 10.5,
                                  fontWeight: FontWeight.w600,
                                  color: AppColors.deepEmerald,
                                ),
                              ),
                              TextButton.icon(
                                key: Key('preview_doc_btn_${item.id}'),
                                onPressed: _isBusy ? null : () => _previewDocument(item),
                                icon: const Icon(Icons.visibility_outlined, size: 14),
                                label: Text(
                                  context.tr('historical.participations_document_preview'),
                                  style: const TextStyle(fontSize: 10.5),
                                ),
                                style: TextButton.styleFrom(
                                  padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                  minimumSize: Size.zero,
                                  tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                                ),
                              ),
                              if (item.canEdit)
                                TextButton.icon(
                                  key: Key('remove_doc_btn_${item.id}'),
                                  onPressed: _isBusy ? null : () => _removeDocument(item),
                                  icon: const Icon(Icons.close_rounded, size: 14, color: Colors.redAccent),
                                  label: Text(
                                    context.tr('historical.participations_document_remove'),
                                    style: const TextStyle(fontSize: 10.5, color: Colors.redAccent),
                                  ),
                                  style: TextButton.styleFrom(
                                    padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                    minimumSize: Size.zero,
                                    tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                                  ),
                                ),
                            ],
                          ),
                        ],
                        if (item.adminFeedback != null &&
                            item.adminFeedback!.trim().isNotEmpty) ...[
                          const SizedBox(height: 8),
                          Container(
                            key: Key('participation_feedback_${item.id}'),
                            padding: const EdgeInsets.all(8),
                            decoration: BoxDecoration(
                              color: const Color(0xFFD97706).withValues(alpha: 0.1),
                              borderRadius: BorderRadius.circular(8),
                              border: Border.all(
                                color: const Color(0xFFD97706).withValues(alpha: 0.35),
                              ),
                            ),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  context.tr('historical.participations_admin_feedback'),
                                  style: const TextStyle(
                                    fontFamily: 'Cairo',
                                    fontSize: 10.5,
                                    fontWeight: FontWeight.w800,
                                    color: Color(0xFFB45309),
                                  ),
                                ),
                                Text(
                                  item.adminFeedback!,
                                  style: const TextStyle(fontFamily: 'Cairo', fontSize: 11),
                                ),
                              ],
                            ),
                          ),
                        ],
                        if (item.canEdit || item.canSubmit || item.canDelete) ...[
                          const SizedBox(height: 8),
                          Wrap(
                            spacing: 6,
                            runSpacing: 6,
                            children: [
                              if (item.canEdit)
                                OutlinedButton.icon(
                                  key: Key('edit_participation_btn_${item.id}'),
                                  onPressed: _isBusy ? null : () => _openEditorSheet(existing: item),
                                  icon: const Icon(Icons.edit_outlined, size: 14),
                                  label: Text(context.tr('historical.participations_edit'),
                                      style: const TextStyle(fontSize: 11)),
                                ),
                              if (item.canEdit)
                                OutlinedButton.icon(
                                  key: Key('doc_participation_btn_${item.id}'),
                                  onPressed: _isBusy ? null : () => _attachDocument(item),
                                  icon: const Icon(Icons.upload_file_rounded, size: 14),
                                  label: Text(context.tr('historical.participations_document'),
                                      style: const TextStyle(fontSize: 11)),
                                ),
                              if (item.canSubmit)
                                ElevatedButton.icon(
                                  key: Key('submit_participation_btn_${item.id}'),
                                  onPressed: _isBusy ? null : () => _submitExisting(item),
                                  icon: const Icon(Icons.send_rounded, size: 14),
                                  label: Text(context.tr('historical.participations_submit'),
                                      style: const TextStyle(fontSize: 11)),
                                  style: ElevatedButton.styleFrom(
                                    backgroundColor: AppColors.deepEmerald,
                                    foregroundColor: Colors.white,
                                  ),
                                ),
                              if (item.canDelete)
                                TextButton.icon(
                                  key: Key('delete_participation_btn_${item.id}'),
                                  onPressed: _isBusy ? null : () => _deleteExisting(item),
                                  icon: const Icon(Icons.delete_outline_rounded, size: 15, color: Colors.redAccent),
                                  label: Text(
                                    context.tr('common.delete'),
                                    style: const TextStyle(fontSize: 11, color: Colors.redAccent),
                                  ),
                                ),
                            ],
                          ),
                        ],
                      ],
                    ),
                  );
                }).toList(),
              ),
          ],
        ),
      ),
    );
  }
}

class _ParticipationEditorResult {
  final int seasonYear;
  final int? categoryId;
  final String permitNumber;
  final String supportingReference;
  final String descriptionAr;
  final String descriptionEn;
  final bool submitForReview;

  const _ParticipationEditorResult({
    required this.seasonYear,
    required this.categoryId,
    required this.permitNumber,
    required this.supportingReference,
    required this.descriptionAr,
    required this.descriptionEn,
    required this.submitForReview,
  });
}

class _ParticipationEditorSheet extends StatefulWidget {
  final CompanySeasonParticipationModel? existing;
  final List<Map<String, dynamic>> categories;
  final bool isBusy;

  const _ParticipationEditorSheet({
    required this.existing,
    required this.categories,
    required this.isBusy,
  });

  @override
  State<_ParticipationEditorSheet> createState() =>
      _ParticipationEditorSheetState();
}

class _ParticipationEditorSheetState extends State<_ParticipationEditorSheet> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _seasonCtrl;
  late final TextEditingController _permitCtrl;
  late final TextEditingController _referenceCtrl;
  late final TextEditingController _notesArCtrl;
  late final TextEditingController _notesEnCtrl;
  int? _selectedCategoryId;

  @override
  void initState() {
    super.initState();
    final existing = widget.existing;
    _seasonCtrl = TextEditingController(
      text: existing != null ? existing.seasonYear.toString() : '',
    );
    _permitCtrl = TextEditingController(text: existing?.permitNumber ?? '');
    _referenceCtrl =
        TextEditingController(text: existing?.supportingReference ?? '');
    _notesArCtrl = TextEditingController(text: existing?.descriptionAr ?? '');
    _notesEnCtrl = TextEditingController(text: existing?.descriptionEn ?? '');
    _selectedCategoryId = existing?.categoryId;
  }

  @override
  void dispose() {
    _seasonCtrl.dispose();
    _permitCtrl.dispose();
    _referenceCtrl.dispose();
    _notesArCtrl.dispose();
    _notesEnCtrl.dispose();
    super.dispose();
  }

  void _submit({required bool submitForReview}) {
    if (!_formKey.currentState!.validate()) return;
    Navigator.of(context).pop(
      _ParticipationEditorResult(
        seasonYear: int.parse(_seasonCtrl.text.trim()),
        categoryId: _selectedCategoryId,
        permitNumber: _permitCtrl.text.trim(),
        supportingReference: _referenceCtrl.text.trim(),
        descriptionAr: _notesArCtrl.text.trim(),
        descriptionEn: _notesEnCtrl.text.trim(),
        submitForReview: submitForReview,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final isRtl = context.isRtl;
    final langCode = Localizations.localeOf(context).languageCode;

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
                    ? context.tr('historical.participations_edit')
                    : context.tr('historical.participations_add'),
                style: TextStyle(
                  fontFamily: 'Cairo',
                  fontSize: 16,
                  fontWeight: FontWeight.w800,
                  color: isDark ? AppColors.gold : AppColors.deepEmerald,
                ),
              ),
              const SizedBox(height: 14),
              TextFormField(
                key: const Key('participation_season_field'),
                controller: _seasonCtrl,
                keyboardType: TextInputType.number,
                decoration: InputDecoration(
                  labelText:
                      '${context.tr('historical.participations_season_year')} *',
                  hintText: '2024',
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(10),
                  ),
                ),
                validator: (val) {
                  final yr = int.tryParse((val ?? '').trim());
                  if (yr == null || yr < 1950 || yr > 2100) {
                    return isRtl
                        ? 'يرجى إدخال سنة ميلادية صحيحة (مثل 2024)'
                        : 'Enter a valid year (e.g. 2024)';
                  }
                  return null;
                },
              ),
              const SizedBox(height: 12),
              if (widget.categories.isNotEmpty) ...[
                DropdownButtonFormField<int?>(
                  key: const Key('participation_category_dropdown'),
                  initialValue: widget.categories
                          .any((c) => c['id'] == _selectedCategoryId)
                      ? _selectedCategoryId
                      : null,
                  decoration: InputDecoration(
                    labelText: context.tr('historical.participations_category'),
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(10),
                    ),
                  ),
                  items: [
                    DropdownMenuItem<int?>(
                      value: null,
                      child: Text(isRtl ? '-- اختياري --' : '-- Optional --'),
                    ),
                    ...widget.categories.map((cat) {
                      final id = cat['id'] is int
                          ? cat['id'] as int
                          : int.tryParse(cat['id'].toString());
                      final label = langCode == 'en'
                          ? (cat['name_en'] ?? cat['name_ar'] ?? '').toString()
                          : (cat['name_ar'] ?? cat['name_en'] ?? '').toString();
                      return DropdownMenuItem<int?>(
                        value: id,
                        child: Text(label),
                      );
                    }),
                  ],
                  onChanged: (val) => setState(() => _selectedCategoryId = val),
                ),
                const SizedBox(height: 12),
              ],
              TextFormField(
                key: const Key('participation_permit_field'),
                controller: _permitCtrl,
                decoration: InputDecoration(
                  labelText: context.tr('historical.participations_permit'),
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(10),
                  ),
                ),
              ),
              const SizedBox(height: 12),
              TextFormField(
                key: const Key('participation_reference_field'),
                controller: _referenceCtrl,
                decoration: InputDecoration(
                  labelText: context.tr('historical.participations_reference'),
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(10),
                  ),
                ),
              ),
              const SizedBox(height: 12),
              TextFormField(
                key: const Key('participation_notes_ar_field'),
                controller: _notesArCtrl,
                maxLines: 3,
                decoration: InputDecoration(
                  labelText: context.tr('historical.participations_notes'),
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(10),
                  ),
                ),
              ),
              const SizedBox(height: 16),
              Row(
                children: [
                  Expanded(
                    child: OutlinedButton(
                      key: const Key('participation_save_draft_btn'),
                      onPressed: widget.isBusy
                          ? null
                          : () => _submit(submitForReview: false),
                      style: OutlinedButton.styleFrom(
                        foregroundColor: AppColors.deepEmerald,
                        side: const BorderSide(color: AppColors.deepEmerald),
                        padding: const EdgeInsets.symmetric(vertical: 12),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(10),
                        ),
                      ),
                      child:
                          Text(context.tr('historical.participations_save_draft')),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: ElevatedButton(
                      key: const Key('participation_submit_review_btn'),
                      onPressed: widget.isBusy
                          ? null
                          : () => _submit(submitForReview: true),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AppColors.deepEmerald,
                        foregroundColor: Colors.white,
                        padding: const EdgeInsets.symmetric(vertical: 12),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(10),
                        ),
                      ),
                      child: Text(context.tr('historical.participations_submit')),
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}
