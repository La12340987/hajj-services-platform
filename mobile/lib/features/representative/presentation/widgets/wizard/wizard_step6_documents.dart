import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import '../../../../../app/localization/app_localization.dart';
import '../../../../../app/theme/app_colors.dart';
import '../../../data/models/campaign_wizard_model.dart';
import '../../controllers/representative_campaign_wizard_provider.dart';
import 'wizard_shared_ui.dart';

class WizardStep6Documents extends StatefulWidget {
  final RepresentativeCampaignWizardProvider provider;

  const WizardStep6Documents({super.key, required this.provider});

  @override
  State<WizardStep6Documents> createState() => _WizardStep6DocumentsState();
}

class _WizardStep6DocumentsState extends State<WizardStep6Documents> {
  String _docType = 'hajj_permit_copy';

  Future<void> _pickAndUploadDocument(String docType) async {
    final isRtl = context.isRtl;
    final picker = ImagePicker();
    final XFile? file = await picker.pickImage(
      source: ImageSource.gallery,
      imageQuality: 90,
      maxWidth: 2200,
    );
    if (file != null) {
      final bytes = await file.readAsBytes();
      await widget.provider.uploadDocument(
        documentType: docType,
        bytes: bytes,
        filename: file.name,
        isRtl: isRtl,
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final p = widget.provider;
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final isRtl = context.isRtl;
    final canEdit = p.canEdit;
    final uploadedDocs = p.wizard?.documents ?? const [];
    final docTypes = (p.meta?.documentTypes ?? const []).isNotEmpty
        ? p.meta!.documentTypes
        : const [
            WizardDocumentTypeModel(code: 'hajj_permit_copy', nameAr: 'تصريح الحج السنوي', nameEn: 'Hajj Permit Copy'),
            WizardDocumentTypeModel(code: 'commercial_registration', nameAr: 'السجل التجاري', nameEn: 'Commercial Registration'),
            WizardDocumentTypeModel(code: 'housing_contract', nameAr: 'عقد إسكان المشاعر', nameEn: 'Holy Sites Housing Contract'),
            WizardDocumentTypeModel(code: 'transport_contract', nameAr: 'عقد النقل المعتمد', nameEn: 'Transportation Contract'),
            WizardDocumentTypeModel(code: 'catering_contract', nameAr: 'عقد الإعاشة والنقابة', nameEn: 'Catering Contract'),
            WizardDocumentTypeModel(code: 'other', nameAr: 'مستند إضافي آخر', nameEn: 'Other Supporting Document'),
          ];

    if (!docTypes.any((t) => t.code == _docType)) {
      _docType = docTypes.first.code;
    }

    String labelForType(String code) {
      final match = docTypes.where((t) => t.code == code);
      return match.isNotEmpty ? match.first.localizedName(isRtl) : code;
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        // Canonical Documents List
        WizardSectionCard(
          title: isRtl ? 'المستندات والتراخيص الثبوتية' : 'Official Documents & Licenses',
          subtitle: isRtl
              ? 'يلزم رفع وثيقة رسمية واحدة على الأقل (مثل تصريح الحج أو السجل التجاري) لإرسال الحملة.'
              : 'At least one official document (such as Hajj permit or commercial reg) is required before submission.',
          icon: Icons.folder_copy_outlined,
          child: uploadedDocs.isEmpty
              ? WizardEmptyBanner(
                  icon: Icons.description_outlined,
                  message: isRtl
                      ? 'لم يتم إرفاق أي مستندات حتى الآن.'
                      : 'No supporting documents uploaded yet.',
                )
              : Column(
                  children: uploadedDocs.map((doc) {
                    final sizeKb = (doc.fileSizeBytes / 1024).toStringAsFixed(1);
                    return Container(
                      key: Key('wizard_document_item_${doc.id}'),
                      margin: const EdgeInsets.only(bottom: 10),
                      padding: const EdgeInsets.all(11),
                      decoration: BoxDecoration(
                        color: isDark ? AppColors.darkBackground : const Color(0xFFFAF7F0),
                        borderRadius: BorderRadius.circular(11),
                        border: Border.all(color: isDark ? AppColors.darkBorder : AppColors.lightBorder),
                      ),
                      child: Row(
                        children: [
                          Container(
                            padding: const EdgeInsets.all(8),
                            decoration: BoxDecoration(
                              color: AppColors.deepEmerald.withValues(alpha: 0.12),
                              borderRadius: BorderRadius.circular(8),
                            ),
                            child: Icon(
                              Icons.file_present_rounded,
                              size: 20,
                              color: isDark ? AppColors.gold : AppColors.deepEmerald,
                            ),
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  labelForType(doc.documentType),
                                  style: TextStyle(
                                    fontFamily: 'Cairo',
                                    fontSize: 12,
                                    fontWeight: FontWeight.w800,
                                    color: isDark ? AppColors.gold : AppColors.deepEmerald,
                                  ),
                                ),
                                Text(
                                  doc.originalFilename,
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(fontFamily: 'Cairo', fontSize: 12, fontWeight: FontWeight.w600),
                                ),
                                Text(
                                  '$sizeKb KB · ${isRtl ? 'مرفوع' : 'Uploaded'}',
                                  style: TextStyle(
                                    fontFamily: 'Cairo',
                                    fontSize: 10.5,
                                    color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                                  ),
                                ),
                              ],
                            ),
                          ),
                          if (canEdit)
                            IconButton(
                              onPressed: p.isSaving ? null : () => p.deleteDocument(doc.id, isRtl: isRtl),
                              icon: const Icon(Icons.delete_outline_rounded, color: Colors.redAccent, size: 20),
                              tooltip: isRtl ? 'حذف' : 'Delete',
                            ),
                        ],
                      ),
                    );
                  }).toList(),
                ),
        ),

        // Upload Document Form Card
        if (canEdit)
          WizardSectionCard(
            title: isRtl ? 'رفع مستند جديد' : 'Upload New Document',
            icon: Icons.upload_file_rounded,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                WizardFieldLabel(label: isRtl ? 'نوع المستند' : 'Document Type', required: true),
                DropdownButtonFormField<String>(
                  key: const Key('wizard_document_type_dropdown'),
                  isExpanded: true,
                  initialValue: _docType,
                  onChanged: (v) => setState(() => _docType = v ?? _docType),
                  decoration: wizardInputDecoration(isDark: isDark),
                  dropdownColor: isDark ? AppColors.darkSurface : Colors.white,
                  items: docTypes
                      .map((dt) => DropdownMenuItem<String>(
                            value: dt.code,
                            child: Text(dt.localizedName(isRtl), style: const TextStyle(fontFamily: 'Cairo', fontSize: 12.5)),
                          ))
                      .toList(),
                ),
                const SizedBox(height: 12),

                ElevatedButton.icon(
                  key: const Key('wizard_upload_document_btn'),
                  onPressed: p.isUploading ? null : () => _pickAndUploadDocument(_docType),
                  icon: p.isUploading
                      ? const SizedBox(width: 15, height: 15, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                      : const Icon(Icons.upload_rounded, size: 18),
                  label: Text(
                    isRtl ? 'اختيار ورفع المستند (JPG, PNG)' : 'Select & Upload Document (JPG, PNG)',
                    style: const TextStyle(fontFamily: 'Cairo', fontSize: 12.5, fontWeight: FontWeight.bold),
                  ),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                    foregroundColor: isDark ? AppColors.darkSurface : Colors.white,
                    minimumSize: Size.zero,
                    padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 11),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                ),
              ],
            ),
          ),
      ],
    );
  }
}

