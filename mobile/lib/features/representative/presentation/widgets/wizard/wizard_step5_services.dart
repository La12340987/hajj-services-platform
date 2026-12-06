import 'package:flutter/material.dart';
import '../../../../../app/localization/app_localization.dart';
import '../../../../../app/theme/app_colors.dart';
import '../../controllers/representative_campaign_wizard_provider.dart';
import 'wizard_shared_ui.dart';

class WizardStep5Services extends StatefulWidget {
  final RepresentativeCampaignWizardProvider provider;

  const WizardStep5Services({super.key, required this.provider});

  @override
  State<WizardStep5Services> createState() => _WizardStep5ServicesState();
}

class _WizardStep5ServicesState extends State<WizardStep5Services> {
  final Set<int> _selectedIds = {};
  bool _initialized = false;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    _syncFromWizard();
  }

  @override
  void didUpdateWidget(covariant WizardStep5Services oldWidget) {
    super.didUpdateWidget(oldWidget);
    _syncFromWizard();
  }

  void _syncFromWizard() {
    if (!_initialized && widget.provider.wizard != null) {
      _selectedIds
        ..clear()
        ..addAll(widget.provider.wizard!.services.map((s) => s.serviceId));
      _initialized = true;
    }
  }

  @override
  Widget build(BuildContext context) {
    final p = widget.provider;
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final isRtl = context.isRtl;
    final canEdit = p.canEdit;
    final attached = p.wizard?.services ?? const [];
    final allServices = p.meta?.services ?? const [];

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        // Attached Services & Media
        WizardSectionCard(
          title: isRtl ? 'الخدمات الإضافية المرتبطة بالحملة' : 'Attached Campaign Services',
          subtitle: isRtl
              ? 'هذا القسم اختياري ويمكن إرفاق صور توضيحية لكل خدمة.'
              : 'Optional section. You can attach supporting photos per service.',
          icon: Icons.miscellaneous_services_outlined,
          child: attached.isEmpty
              ? WizardEmptyBanner(
                  icon: Icons.playlist_add_check_outlined,
                  message: isRtl
                      ? 'لم يتم ربط خدمات إضافية بعد. حدد الخدمات المتوفرة من القائمة أدناه.'
                      : 'No additional services attached yet. Select from the catalog below.',
                )
              : Column(
                  children: attached.map((srv) {
                    final name = isRtl
                        ? (srv.serviceNameAr.isNotEmpty ? srv.serviceNameAr : srv.serviceNameEn)
                        : (srv.serviceNameEn.isNotEmpty ? srv.serviceNameEn : srv.serviceNameAr);
                    return Container(
                      key: Key('wizard_attached_service_${srv.id}'),
                      margin: const EdgeInsets.only(bottom: 10),
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: isDark ? AppColors.darkBackground : const Color(0xFFFAF7F0),
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(color: isDark ? AppColors.darkBorder : AppColors.lightBorder),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      name,
                                      style: TextStyle(
                                        fontFamily: 'Cairo',
                                        fontSize: 13.5,
                                        fontWeight: FontWeight.w800,
                                        color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                                      ),
                                    ),
                                    if (srv.serviceCategory != null && srv.serviceCategory!.isNotEmpty)
                                      Text(
                                        srv.serviceCategory!,
                                        style: TextStyle(
                                          fontFamily: 'Cairo',
                                          fontSize: 11,
                                          color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                                        ),
                                      ),
                                  ],
                                ),
                              ),
                              if (canEdit)
                                IconButton(
                                  onPressed: p.isSaving
                                      ? null
                                      : () async {
                                          await p.deleteService(srv.id, isRtl: isRtl);
                                          if (mounted && p.wizard != null) {
                                            setState(() {
                                              _selectedIds
                                                ..clear()
                                                ..addAll(p.wizard!.services.map((s) => s.serviceId));
                                            });
                                          }
                                        },
                                  icon: const Icon(Icons.delete_outline_rounded, color: Colors.redAccent, size: 20),
                                ),
                            ],
                          ),
                          const SizedBox(height: 8),
                          WizardMediaStrip(
                            items: srv.images,
                            canEdit: canEdit,
                            isRtl: isRtl,
                            isUploading: p.isUploading,
                            addLabel: isRtl ? 'إضافة صور الخدمة' : 'Add Service Photos',
                            onImagePicked: (bytes, filename) => p.uploadMedia(
                              entityType: 'campaign_service',
                              entityId: srv.id,
                              mediaRole: 'service',
                              bytes: bytes,
                              filename: filename,
                              isRtl: isRtl,
                            ),
                            onDeleteMedia: (mediaId) => p.deleteMedia(mediaId, isRtl: isRtl),
                          ),
                        ],
                      ),
                    );
                  }).toList(),
                ),
        ),

        // Canonical Services Catalog Selection
        if (canEdit && allServices.isNotEmpty)
          WizardSectionCard(
            title: isRtl ? 'اختيار الخدمات من الدليل المعتمد' : 'Select Services from Catalog',
            icon: Icons.checklist_rounded,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                ...allServices.map((srv) {
                  final checked = _selectedIds.contains(srv.id);
                  return CheckboxListTile(
                    key: Key('wizard_service_checkbox_${srv.id}'),
                    contentPadding: EdgeInsets.zero,
                    dense: true,
                    activeColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                    value: checked,
                    onChanged: (v) {
                      setState(() {
                        if (v == true) {
                          _selectedIds.add(srv.id);
                        } else {
                          _selectedIds.remove(srv.id);
                        }
                      });
                    },
                    title: Text(
                      srv.localizedName(isRtl),
                      style: const TextStyle(fontFamily: 'Cairo', fontSize: 12.5, fontWeight: FontWeight.w700),
                    ),
                    subtitle: srv.category != null && srv.category!.isNotEmpty
                        ? Text(
                            srv.category!,
                            style: TextStyle(
                              fontFamily: 'Cairo',
                              fontSize: 11,
                              color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                            ),
                          )
                        : null,
                  );
                }),
                const SizedBox(height: 10),
                Align(
                  alignment: AlignmentDirectional.centerEnd,
                  child: ElevatedButton.icon(
                    key: const Key('wizard_save_services_btn'),
                    onPressed: p.isSaving
                        ? null
                        : () => p.saveServices(_selectedIds.toList(), isRtl: isRtl),
                    icon: const Icon(Icons.check_rounded, size: 17),
                    label: Text(
                      isRtl ? 'حفظ الخدمات المحددة' : 'Save Selected Services',
                      style: const TextStyle(fontFamily: 'Cairo', fontSize: 12.5, fontWeight: FontWeight.bold),
                    ),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                      foregroundColor: isDark ? AppColors.darkSurface : Colors.white,
                      minimumSize: Size.zero,
                      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 9),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                    ),
                  ),
                ),
              ],
            ),
          ),
      ],
    );
  }
}

