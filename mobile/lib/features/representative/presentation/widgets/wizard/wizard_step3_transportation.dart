import 'package:flutter/material.dart';
import '../../../../../app/localization/app_localization.dart';
import '../../../../../app/theme/app_colors.dart';
import '../../controllers/representative_campaign_wizard_provider.dart';
import 'wizard_shared_ui.dart';

class WizardStep3Transportation extends StatefulWidget {
  final RepresentativeCampaignWizardProvider provider;

  const WizardStep3Transportation({super.key, required this.provider});

  @override
  State<WizardStep3Transportation> createState() => _WizardStep3TransportationState();
}

class _WizardStep3TransportationState extends State<WizardStep3Transportation> {
  int? _modeId;
  String _routeType = 'city_to_makkah';
  final _originCtrl = TextEditingController();
  final _destinationCtrl = TextEditingController();
  final _providerCtrl = TextEditingController();
  final _vehicleCtrl = TextEditingController();
  bool _includedInPrice = true;
  String? _formError;

  @override
  void dispose() {
    _originCtrl.dispose();
    _destinationCtrl.dispose();
    _providerCtrl.dispose();
    _vehicleCtrl.dispose();
    super.dispose();
  }

  Future<void> _submitTransport() async {
    final isRtl = context.isRtl;
    if (_modeId == null || _originCtrl.text.trim().isEmpty || _destinationCtrl.text.trim().isEmpty) {
      setState(() {
        _formError = isRtl
            ? 'يرجى تحديد وسيلة النقل ونقطتي الانطلاق والوصول.'
            : 'Please select transport mode, origin, and destination.';
      });
      return;
    }

    setState(() => _formError = null);
    final ok = await widget.provider.addTransportation(
      {
        'transport_mode_id': _modeId,
        'route_type': _routeType,
        'origin': _originCtrl.text.trim(),
        'destination': _destinationCtrl.text.trim(),
        'provider_name': _providerCtrl.text.trim(),
        'vehicle_type': _vehicleCtrl.text.trim(),
        'included_in_price': _includedInPrice,
      },
      isRtl: isRtl,
    );

    if (ok && mounted) {
      setState(() {
        _modeId = null;
        _routeType = 'city_to_makkah';
        _originCtrl.clear();
        _destinationCtrl.clear();
        _providerCtrl.clear();
        _vehicleCtrl.clear();
        _includedInPrice = true;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final p = widget.provider;
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final isRtl = context.isRtl;
    final canEdit = p.canEdit;
    final list = p.wizard?.transportation ?? const [];
    final modes = p.meta?.transportModes ?? const [];

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        WizardSectionCard(
          title: isRtl ? 'وسائل النقل وخطوط السير' : 'Transportation Routes',
          subtitle: isRtl
              ? 'حدد وسائل النقل وخطوط السير المعتمدة لحجاج الحملة.'
              : 'Specify approved transportation modes and routes.',
          icon: Icons.directions_bus_outlined,
          child: list.isEmpty
              ? WizardEmptyBanner(
                  icon: Icons.directions_bus_filled_outlined,
                  message: isRtl
                      ? 'لم يتم إضافة أي وسائل نقل لهذه الحملة حتى الآن.'
                      : 'No transportation modes added yet.',
                )
              : Column(
                  children: list.map((t) {
                    final modeLabel = isRtl ? t.modeNameAr : t.modeNameEn;
                    return Container(
                      key: Key('wizard_transport_item_${t.id}'),
                      margin: const EdgeInsets.only(bottom: 12),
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
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Container(
                                      padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                                      decoration: BoxDecoration(
                                        color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.14),
                                        borderRadius: BorderRadius.circular(6),
                                      ),
                                      child: Text(
                                        modeLabel,
                                        style: TextStyle(
                                          fontFamily: 'Cairo',
                                          fontSize: 10.5,
                                          fontWeight: FontWeight.w700,
                                          color: isDark ? AppColors.gold : AppColors.deepEmerald,
                                        ),
                                      ),
                                    ),
                                    const SizedBox(height: 5),
                                    Text(
                                      '${t.origin} ← ${t.destination}',
                                      style: TextStyle(
                                        fontFamily: 'Cairo',
                                        fontSize: 13.5,
                                        fontWeight: FontWeight.w800,
                                        color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                                      ),
                                    ),
                                    const SizedBox(height: 3),
                                    Wrap(
                                      spacing: 10,
                                      runSpacing: 4,
                                      children: [
                                        if (t.providerName != null && t.providerName!.isNotEmpty)
                                          Text(
                                            '${isRtl ? 'الناقل:' : 'Operator:'} ${t.providerName}',
                                            style: const TextStyle(fontFamily: 'Cairo', fontSize: 11.5),
                                          ),
                                        Text(
                                          t.includedInPrice
                                              ? (isRtl ? 'مشمول بالسعر' : 'Included in price')
                                              : (isRtl ? 'برسوم إضافية' : 'Extra cost'),
                                          style: TextStyle(
                                            fontFamily: 'Cairo',
                                            fontSize: 11.5,
                                            fontWeight: FontWeight.w700,
                                            color: t.includedInPrice ? AppColors.deepEmerald : Colors.amber.shade800,
                                          ),
                                        ),
                                      ],
                                    ),
                                  ],
                                ),
                              ),
                              if (canEdit)
                                IconButton(
                                  onPressed: p.isSaving ? null : () => p.deleteTransportation(t.id, isRtl: isRtl),
                                  icon: const Icon(Icons.delete_outline_rounded, color: Colors.redAccent, size: 20),
                                ),
                            ],
                          ),
                          const SizedBox(height: 8),
                          WizardMediaStrip(
                            items: t.images,
                            canEdit: canEdit,
                            isRtl: isRtl,
                            isUploading: p.isUploading,
                            addLabel: isRtl ? 'إضافة صور النقل' : 'Add Photos',
                            onImagePicked: (bytes, name) => p.uploadMedia(
                              entityType: 'campaign_transportation',
                              entityId: t.id,
                              mediaRole: 'transportation',
                              bytes: bytes,
                              filename: name,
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

        if (canEdit)
          WizardSectionCard(
            title: isRtl ? 'إضافة وسيلة نقل أو مسار جديد' : 'Add Transportation Route',
            icon: Icons.add_road_rounded,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                if (_formError != null) ...[
                  Text(_formError!, style: const TextStyle(fontFamily: 'Cairo', fontSize: 12, color: Colors.redAccent)),
                  const SizedBox(height: 8),
                ],
                WizardFieldLabel(label: isRtl ? 'وسيلة النقل' : 'Transport Mode', required: true),
                DropdownButtonFormField<int?>(
                  key: const Key('wizard_transport_mode_dropdown'),
                  isExpanded: true,
                  initialValue: modes.any((m) => m.id == _modeId) ? _modeId : null,
                  onChanged: (v) => setState(() => _modeId = v),
                  decoration: wizardInputDecoration(isDark: isDark),
                  dropdownColor: isDark ? AppColors.darkSurface : Colors.white,
                  hint: Text(isRtl ? '-- اختر وسيلة النقل --' : '-- Select Mode --', style: const TextStyle(fontFamily: 'Cairo', fontSize: 12)),
                  items: modes
                      .map((m) => DropdownMenuItem<int?>(
                            value: m.id,
                            child: Text(m.localizedName(isRtl), style: const TextStyle(fontFamily: 'Cairo', fontSize: 12.5)),
                          ))
                      .toList(),
                ),
                const SizedBox(height: 10),

                WizardFieldLabel(label: isRtl ? 'نوع المسار' : 'Route Type'),
                DropdownButtonFormField<String>(
                  isExpanded: true,
                  initialValue: _routeType,
                  onChanged: (v) => setState(() => _routeType = v ?? 'city_to_makkah'),
                  decoration: wizardInputDecoration(isDark: isDark),
                  dropdownColor: isDark ? AppColors.darkSurface : Colors.white,
                  items: [
                    DropdownMenuItem(value: 'city_to_makkah', child: Text(isRtl ? 'من مدينة الانطلاق إلى مكة المكرمة' : 'City to Makkah', style: const TextStyle(fontFamily: 'Cairo', fontSize: 12))),
                    DropdownMenuItem(value: 'holy_sites_corridor', child: Text(isRtl ? 'تنقلات المشاعر المقدسة' : 'Holy Sites Corridor', style: const TextStyle(fontFamily: 'Cairo', fontSize: 12))),
                    DropdownMenuItem(value: 'internal_shuttle', child: Text(isRtl ? 'ترددي داخلي (فندق إلى الحرم)' : 'Internal Shuttle', style: const TextStyle(fontFamily: 'Cairo', fontSize: 12))),
                    DropdownMenuItem(value: 'other', child: Text(isRtl ? 'أخرى' : 'Other', style: const TextStyle(fontFamily: 'Cairo', fontSize: 12))),
                  ],
                ),
                const SizedBox(height: 10),

                Row(
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          WizardFieldLabel(label: isRtl ? 'نقطة الانطلاق' : 'Origin', required: true),
                          TextFormField(
                            key: const Key('wizard_transport_origin'),
                            controller: _originCtrl,
                            decoration: wizardInputDecoration(isDark: isDark, hintText: isRtl ? 'الرياض / جدة' : 'Riyadh / Jeddah'),
                            style: const TextStyle(fontFamily: 'Cairo', fontSize: 12.5),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          WizardFieldLabel(label: isRtl ? 'نقطة الوصول' : 'Destination', required: true),
                          TextFormField(
                            key: const Key('wizard_transport_destination'),
                            controller: _destinationCtrl,
                            decoration: wizardInputDecoration(isDark: isDark, hintText: isRtl ? 'مكة المكرمة / منى' : 'Makkah / Mina'),
                            style: const TextStyle(fontFamily: 'Cairo', fontSize: 12.5),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),

                WizardFieldLabel(label: isRtl ? 'الجهة الناقلة / الشركة المشغلة' : 'Transport Operator'),
                TextFormField(
                  controller: _providerCtrl,
                  decoration: wizardInputDecoration(isDark: isDark, hintText: isRtl ? 'قطار الحرمين / سابتكو' : 'Haramain Railway / SAPTCO'),
                  style: const TextStyle(fontFamily: 'Cairo', fontSize: 12.5),
                ),
                const SizedBox(height: 8),

                SwitchListTile.adaptive(
                  contentPadding: EdgeInsets.zero,
                  value: _includedInPrice,
                  activeTrackColor: isDark ? AppColors.gold : AppColors.deepEmerald,
                  onChanged: (v) => setState(() => _includedInPrice = v),
                  title: Text(
                    isRtl ? 'مشمول في سعر الحملة المعلن' : 'Included in campaign price',
                    style: const TextStyle(fontFamily: 'Cairo', fontSize: 12.5, fontWeight: FontWeight.w600),
                  ),
                ),
                const SizedBox(height: 8),

                Align(
                  alignment: AlignmentDirectional.centerEnd,
                  child: ElevatedButton.icon(
                    key: const Key('wizard_add_transport_btn'),
                    onPressed: p.isSaving ? null : _submitTransport,
                    icon: const Icon(Icons.add_rounded, size: 17),
                    label: Text(
                      isRtl ? 'إضافة وسيلة النقل' : 'Add Transportation',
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

