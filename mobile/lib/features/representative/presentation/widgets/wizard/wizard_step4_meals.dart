import 'package:flutter/material.dart';
import '../../../../../app/localization/app_localization.dart';
import '../../../../../app/theme/app_colors.dart';
import '../../controllers/representative_campaign_wizard_provider.dart';
import 'wizard_shared_ui.dart';

class WizardStep4Meals extends StatefulWidget {
  final RepresentativeCampaignWizardProvider provider;

  const WizardStep4Meals({super.key, required this.provider});

  @override
  State<WizardStep4Meals> createState() => _WizardStep4MealsState();
}

class _WizardStep4MealsState extends State<WizardStep4Meals> {
  int? _mealTypeId;
  String _mealCategory = 'fresh_buffet';
  final _nameArCtrl = TextEditingController();
  final _nameEnCtrl = TextEditingController();
  final _servingTimeCtrl = TextEditingController();
  final _dietaryCtrl = TextEditingController();
  bool _includedInPrice = true;
  String? _formError;

  @override
  void dispose() {
    _nameArCtrl.dispose();
    _nameEnCtrl.dispose();
    _servingTimeCtrl.dispose();
    _dietaryCtrl.dispose();
    super.dispose();
  }

  Future<void> _submitMeal() async {
    final isRtl = context.isRtl;
    if (_mealTypeId == null || _nameArCtrl.text.trim().isEmpty) {
      setState(() {
        _formError = isRtl
            ? 'يرجى اختيار نوع الوجبة وإدخال مسمى الوجبة.'
            : 'Please select meal type and enter the meal name.';
      });
      return;
    }

    setState(() => _formError = null);
    final ok = await widget.provider.addMeal(
      {
        'meal_type_id': _mealTypeId,
        'meal_category': _mealCategory,
        'meal_name_ar': _nameArCtrl.text.trim(),
        'meal_name_en': _nameEnCtrl.text.trim(),
        'serving_time': _servingTimeCtrl.text.trim(),
        'dietary_notes': _dietaryCtrl.text.trim(),
        'included_in_price': _includedInPrice,
      },
      isRtl: isRtl,
    );

    if (ok && mounted) {
      setState(() {
        _mealTypeId = null;
        _mealCategory = 'fresh_buffet';
        _nameArCtrl.clear();
        _nameEnCtrl.clear();
        _servingTimeCtrl.clear();
        _dietaryCtrl.clear();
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
    final list = p.wizard?.meals ?? const [];
    final mealTypes = p.meta?.mealTypes ?? const [];

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        WizardSectionCard(
          title: isRtl ? 'الوجبات والإعاشة المضافة' : 'Meals & Catering Services',
          subtitle: isRtl
              ? 'وضح خدمات التغذية والإعاشة المعتمدة للحجاج.'
              : 'Manage approved meals and catering schedules.',
          icon: Icons.restaurant_outlined,
          child: list.isEmpty
              ? WizardEmptyBanner(
                  icon: Icons.restaurant_menu_outlined,
                  message: isRtl
                      ? 'لم يتم إضافة أي وجبات لهذه الحملة حتى الآن.'
                      : 'No meals added yet.',
                )
              : Column(
                  children: list.map((m) {
                    final typeLabel = isRtl ? m.typeNameAr : m.typeNameEn;
                    return Container(
                      key: Key('wizard_meal_item_${m.id}'),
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
                                        typeLabel,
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
                                      isRtl ? m.mealNameAr : (m.mealNameEn?.isNotEmpty == true ? m.mealNameEn! : m.mealNameAr),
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
                                        if (m.servingTime != null && m.servingTime!.isNotEmpty)
                                          Text(
                                            '${isRtl ? 'الوقت:' : 'Time:'} ${m.servingTime}',
                                            style: const TextStyle(fontFamily: 'Cairo', fontSize: 11.5),
                                          ),
                                        Text(
                                          m.includedInPrice
                                              ? (isRtl ? 'مشمول بالسعر' : 'Included')
                                              : (isRtl ? 'برسوم إضافية' : 'Extra cost'),
                                          style: TextStyle(
                                            fontFamily: 'Cairo',
                                            fontSize: 11.5,
                                            fontWeight: FontWeight.w700,
                                            color: m.includedInPrice ? AppColors.deepEmerald : Colors.amber.shade800,
                                          ),
                                        ),
                                      ],
                                    ),
                                  ],
                                ),
                              ),
                              if (canEdit)
                                IconButton(
                                  onPressed: p.isSaving ? null : () => p.deleteMeal(m.id, isRtl: isRtl),
                                  icon: const Icon(Icons.delete_outline_rounded, color: Colors.redAccent, size: 20),
                                ),
                            ],
                          ),
                          const SizedBox(height: 8),
                          WizardMediaStrip(
                            items: m.images,
                            canEdit: canEdit,
                            isRtl: isRtl,
                            isUploading: p.isUploading,
                            addLabel: isRtl ? 'إضافة صور الوجبة' : 'Add Photos',
                            onImagePicked: (bytes, name) => p.uploadMedia(
                              entityType: 'campaign_meal',
                              entityId: m.id,
                              mediaRole: 'meal',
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
            title: isRtl ? 'إضافة وجبة أو خدمة إعاشة' : 'Add Meal / Catering Item',
            icon: Icons.add_circle_outline_rounded,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                if (_formError != null) ...[
                  Text(_formError!, style: const TextStyle(fontFamily: 'Cairo', fontSize: 12, color: Colors.redAccent)),
                  const SizedBox(height: 8),
                ],
                WizardFieldLabel(label: isRtl ? 'نوع الوجبة' : 'Meal Type', required: true),
                DropdownButtonFormField<int?>(
                  key: const Key('wizard_meal_type_dropdown'),
                  isExpanded: true,
                  initialValue: mealTypes.any((mt) => mt.id == _mealTypeId) ? _mealTypeId : null,
                  onChanged: (v) => setState(() => _mealTypeId = v),
                  decoration: wizardInputDecoration(isDark: isDark),
                  dropdownColor: isDark ? AppColors.darkSurface : Colors.white,
                  hint: Text(isRtl ? '-- اختر نوع الوجبة --' : '-- Select Meal Type --', style: const TextStyle(fontFamily: 'Cairo', fontSize: 12)),
                  items: mealTypes
                      .map((mt) => DropdownMenuItem<int?>(
                            value: mt.id,
                            child: Text(mt.localizedName(isRtl), style: const TextStyle(fontFamily: 'Cairo', fontSize: 12.5)),
                          ))
                      .toList(),
                ),
                const SizedBox(height: 10),

                WizardFieldLabel(label: isRtl ? 'مسمى الوجبة / الباقة' : 'Meal Name / Package', required: true),
                TextFormField(
                  key: const Key('wizard_meal_name_ar'),
                  controller: _nameArCtrl,
                  decoration: wizardInputDecoration(
                    isDark: isDark,
                    hintText: isRtl ? 'مثال: بوفيه مفتوح ساخن يوم عرفة وأيام التشريق' : 'e.g. Hot Buffet',
                  ),
                  style: const TextStyle(fontFamily: 'Cairo', fontSize: 12.5),
                ),
                const SizedBox(height: 10),

                WizardFieldLabel(label: isRtl ? 'طريقة التقديم' : 'Presentation Category'),
                DropdownButtonFormField<String>(
                  isExpanded: true,
                  initialValue: _mealCategory,
                  onChanged: (v) => setState(() => _mealCategory = v ?? 'fresh_buffet'),
                  decoration: wizardInputDecoration(isDark: isDark),
                  dropdownColor: isDark ? AppColors.darkSurface : Colors.white,
                  items: [
                    DropdownMenuItem(value: 'fresh_buffet', child: Text(isRtl ? 'بوفيه مفتوح طازج' : 'Fresh Buffet', style: const TextStyle(fontFamily: 'Cairo', fontSize: 12.5))),
                    DropdownMenuItem(value: 'packaged', child: Text(isRtl ? 'وجبة مغلفة ومعقمة' : 'Packaged Meal', style: const TextStyle(fontFamily: 'Cairo', fontSize: 12.5))),
                    DropdownMenuItem(value: 'snack_box', child: Text(isRtl ? 'صندوق وجبات خفيفة' : 'Snack Box', style: const TextStyle(fontFamily: 'Cairo', fontSize: 12.5))),
                    DropdownMenuItem(value: 'other', child: Text(isRtl ? 'أخرى' : 'Other', style: const TextStyle(fontFamily: 'Cairo', fontSize: 12.5))),
                  ],
                ),
                const SizedBox(height: 10),

                WizardFieldLabel(label: isRtl ? 'وقت ومكان التقديم' : 'Serving Time & Location'),
                TextFormField(
                  controller: _servingTimeCtrl,
                  decoration: wizardInputDecoration(isDark: isDark, hintText: isRtl ? 'مخيم منى - 1:00 ظهراً' : 'Mina Camp - 1:00 PM'),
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
                    key: const Key('wizard_add_meal_btn'),
                    onPressed: p.isSaving ? null : _submitMeal,
                    icon: const Icon(Icons.add_rounded, size: 17),
                    label: Text(
                      isRtl ? 'إضافة الوجبة' : 'Add Meal',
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

