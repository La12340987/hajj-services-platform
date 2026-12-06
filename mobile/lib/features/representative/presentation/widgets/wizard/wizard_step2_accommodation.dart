import 'package:flutter/material.dart';
import '../../../../../app/localization/app_localization.dart';
import '../../../../../app/theme/app_colors.dart';
import '../../controllers/representative_campaign_wizard_provider.dart';
import 'wizard_shared_ui.dart';

class WizardStep2Accommodation extends StatefulWidget {
  final RepresentativeCampaignWizardProvider provider;

  const WizardStep2Accommodation({super.key, required this.provider});

  @override
  State<WizardStep2Accommodation> createState() => _WizardStep2AccommodationState();
}

class _WizardStep2AccommodationState extends State<WizardStep2Accommodation> {
  int? _locationId;
  String _accType = 'hotel';
  final _nameCtrl = TextEditingController();
  final _roomTypeCtrl = TextEditingController();
  final _capacityCtrl = TextEditingController();
  final _distanceCtrl = TextEditingController();
  final _addressCtrl = TextEditingController();
  final _notesCtrl = TextEditingController();
  String? _formError;

  @override
  void dispose() {
    _nameCtrl.dispose();
    _roomTypeCtrl.dispose();
    _capacityCtrl.dispose();
    _distanceCtrl.dispose();
    _addressCtrl.dispose();
    _notesCtrl.dispose();
    super.dispose();
  }

  Future<void> _submitHousing() async {
    final isRtl = context.isRtl;
    if (_locationId == null || _nameCtrl.text.trim().isEmpty) {
      setState(() {
        _formError = isRtl
            ? 'يرجى تحديد الموقع وإدخال اسم الفندق أو المخيم.'
            : 'Please select a location and enter the accommodation name.';
      });
      return;
    }

    setState(() => _formError = null);
    final ok = await widget.provider.addHousing(
      {
        'housing_location_id': _locationId,
        'accommodation_name': _nameCtrl.text.trim(),
        'accommodation_type': _accType,
        'room_type': _roomTypeCtrl.text.trim(),
        'room_capacity': _capacityCtrl.text.trim(),
        'distance_from_relevant_site': _distanceCtrl.text.trim(),
        'address': _addressCtrl.text.trim(),
        'notes_ar': _notesCtrl.text.trim(),
      },
      isRtl: isRtl,
    );

    if (ok && mounted) {
      setState(() {
        _locationId = null;
        _accType = 'hotel';
        _nameCtrl.clear();
        _roomTypeCtrl.clear();
        _capacityCtrl.clear();
        _distanceCtrl.clear();
        _addressCtrl.clear();
        _notesCtrl.clear();
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final p = widget.provider;
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final isRtl = context.isRtl;
    final canEdit = p.canEdit;
    final housingList = p.wizard?.housing ?? const [];
    final locations = p.meta?.housingLocations ?? const [];

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        WizardSectionCard(
          title: isRtl ? 'مقرات السكن والإقامة المضافة' : 'Added Accommodation Locations',
          subtitle: isRtl
              ? 'أضف مقرات السكن المعتمدة بمكة المكرمة والمشاعر المقدسة.'
              : 'Manage approved accommodation facilities in Makkah and Holy Sites.',
          icon: Icons.hotel_outlined,
          child: housingList.isEmpty
              ? WizardEmptyBanner(
                  icon: Icons.hotel_class_outlined,
                  message: isRtl
                      ? 'لم يتم إضافة أي مقر سكن لهذه الحملة حتى الآن.'
                      : 'No accommodation added to this campaign yet.',
                )
              : Column(
                  children: housingList.map((h) {
                    final locLabel = isRtl ? h.locationNameAr : h.locationNameEn;
                    return Container(
                      key: Key('wizard_housing_item_${h.id}'),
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
                                        locLabel,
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
                                      h.accommodationName,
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
                                        if (h.roomType != null && h.roomType!.isNotEmpty)
                                          Text(
                                            '${isRtl ? 'الغرفة:' : 'Room:'} ${h.roomType}',
                                            style: const TextStyle(fontFamily: 'Cairo', fontSize: 11.5),
                                          ),
                                        if (h.roomCapacity != null)
                                          Text(
                                            '${isRtl ? 'السعة:' : 'Capacity:'} ${h.roomCapacity}',
                                            style: const TextStyle(fontFamily: 'Cairo', fontSize: 11.5),
                                          ),
                                        if (h.distanceFromRelevantSite != null && h.distanceFromRelevantSite!.isNotEmpty)
                                          Text(
                                            '${isRtl ? 'المسافة:' : 'Distance:'} ${h.distanceFromRelevantSite}',
                                            style: const TextStyle(fontFamily: 'Cairo', fontSize: 11.5),
                                          ),
                                      ],
                                    ),
                                  ],
                                ),
                              ),
                              if (canEdit)
                                IconButton(
                                  onPressed: p.isSaving ? null : () => p.deleteHousing(h.id, isRtl: isRtl),
                                  icon: const Icon(Icons.delete_outline_rounded, color: Colors.redAccent, size: 20),
                                  tooltip: isRtl ? 'حذف المقر' : 'Delete',
                                ),
                            ],
                          ),
                          const SizedBox(height: 8),
                          WizardMediaStrip(
                            items: h.images,
                            canEdit: canEdit,
                            isRtl: isRtl,
                            isUploading: p.isUploading,
                            addLabel: isRtl ? 'إضافة صور السكن' : 'Add Photos',
                            onImagePicked: (bytes, name) => p.uploadMedia(
                              entityType: 'campaign_housing',
                              entityId: h.id,
                              mediaRole: 'housing',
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
            title: isRtl ? 'إضافة مقر سكن جديد' : 'Add New Accommodation',
            icon: Icons.add_home_work_outlined,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                if (_formError != null) ...[
                  Text(
                    _formError!,
                    style: const TextStyle(fontFamily: 'Cairo', fontSize: 12, color: Colors.redAccent),
                  ),
                  const SizedBox(height: 8),
                ],
                WizardFieldLabel(label: isRtl ? 'الموقع' : 'Location', required: true),
                DropdownButtonFormField<int?>(
                  key: const Key('wizard_housing_location_dropdown'),
                  isExpanded: true,
                  initialValue: locations.any((l) => l.id == _locationId) ? _locationId : null,
                  onChanged: (val) => setState(() => _locationId = val),
                  decoration: wizardInputDecoration(isDark: isDark),
                  dropdownColor: isDark ? AppColors.darkSurface : Colors.white,
                  hint: Text(isRtl ? '-- اختر الموقع --' : '-- Select Location --', style: const TextStyle(fontFamily: 'Cairo', fontSize: 12)),
                  items: locations
                      .map((l) => DropdownMenuItem<int?>(
                            value: l.id,
                            child: Text(l.localizedName(isRtl), style: const TextStyle(fontFamily: 'Cairo', fontSize: 12.5)),
                          ))
                      .toList(),
                ),
                const SizedBox(height: 10),

                WizardFieldLabel(label: isRtl ? 'اسم الفندق أو المخيم' : 'Accommodation Name', required: true),
                TextFormField(
                  key: const Key('wizard_housing_name'),
                  controller: _nameCtrl,
                  decoration: wizardInputDecoration(
                    isDark: isDark,
                    hintText: isRtl ? 'مثال: فندق أبراج الساعة أو مخيم منى' : 'e.g. Clock Towers Hotel',
                  ),
                  style: const TextStyle(fontFamily: 'Cairo', fontSize: 12.5),
                ),
                const SizedBox(height: 10),

                WizardFieldLabel(label: isRtl ? 'نوع السكن' : 'Accommodation Type'),
                DropdownButtonFormField<String>(
                  isExpanded: true,
                  initialValue: _accType,
                  onChanged: (v) => setState(() => _accType = v ?? 'hotel'),
                  decoration: wizardInputDecoration(isDark: isDark),
                  dropdownColor: isDark ? AppColors.darkSurface : Colors.white,
                  items: [
                    DropdownMenuItem(value: 'hotel', child: Text(isRtl ? 'فندق' : 'Hotel', style: const TextStyle(fontFamily: 'Cairo', fontSize: 12.5))),
                    DropdownMenuItem(value: 'building', child: Text(isRtl ? 'عمارة سكنية مرخصة' : 'Licensed Residential Building', style: const TextStyle(fontFamily: 'Cairo', fontSize: 12.5))),
                    DropdownMenuItem(value: 'tent_camp', child: Text(isRtl ? 'مخيم مشاعر مطور' : 'Holy Sites Developed Tent', style: const TextStyle(fontFamily: 'Cairo', fontSize: 12.5))),
                    DropdownMenuItem(value: 'hospitality_tower', child: Text(isRtl ? 'أبراج ضيافة' : 'Hospitality Towers', style: const TextStyle(fontFamily: 'Cairo', fontSize: 12.5))),
                    DropdownMenuItem(value: 'other', child: Text(isRtl ? 'أخرى' : 'Other', style: const TextStyle(fontFamily: 'Cairo', fontSize: 12.5))),
                  ],
                ),
                const SizedBox(height: 10),

                Row(
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          WizardFieldLabel(label: isRtl ? 'نوع الغرفة' : 'Room Type'),
                          TextFormField(
                            controller: _roomTypeCtrl,
                            decoration: wizardInputDecoration(isDark: isDark, hintText: isRtl ? 'رباعية / ثنائية' : 'Quad / Double'),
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
                          WizardFieldLabel(label: isRtl ? 'السعة (حجاج)' : 'Capacity'),
                          TextFormField(
                            controller: _capacityCtrl,
                            keyboardType: TextInputType.number,
                            decoration: wizardInputDecoration(isDark: isDark, hintText: '4'),
                            style: const TextStyle(fontFamily: 'Cairo', fontSize: 12.5),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),

                WizardFieldLabel(label: isRtl ? 'المسافة عن الحرم / الجمرات' : 'Distance from Haram / Jamarat'),
                TextFormField(
                  controller: _distanceCtrl,
                  decoration: wizardInputDecoration(isDark: isDark, hintText: isRtl ? 'مثال: 500 متر' : 'e.g. 500m'),
                  style: const TextStyle(fontFamily: 'Cairo', fontSize: 12.5),
                ),
                const SizedBox(height: 10),

                WizardFieldLabel(label: isRtl ? 'العنوان / ملاحظات' : 'Address / Notes'),
                TextFormField(
                  controller: _notesCtrl,
                  maxLines: 2,
                  decoration: wizardInputDecoration(isDark: isDark, hintText: isRtl ? 'مرافق إضافية أو ملاحظات' : 'Amenities or notes'),
                  style: const TextStyle(fontFamily: 'Cairo', fontSize: 12.5),
                ),
                const SizedBox(height: 14),

                Align(
                  alignment: AlignmentDirectional.centerEnd,
                  child: ElevatedButton.icon(
                    key: const Key('wizard_add_housing_btn'),
                    onPressed: p.isSaving ? null : _submitHousing,
                    icon: const Icon(Icons.add_rounded, size: 17),
                    label: Text(
                      isRtl ? 'إضافة السكن' : 'Add Accommodation',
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

