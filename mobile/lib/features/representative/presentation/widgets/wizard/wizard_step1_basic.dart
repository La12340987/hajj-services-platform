import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import '../../../../../app/localization/app_localization.dart';
import '../../../../../app/theme/app_colors.dart';
import '../../controllers/representative_campaign_wizard_provider.dart';
import 'wizard_shared_ui.dart';

class WizardStep1Basic extends StatefulWidget {
  final RepresentativeCampaignWizardProvider provider;

  const WizardStep1Basic({super.key, required this.provider});

  @override
  State<WizardStep1Basic> createState() => _WizardStep1BasicState();
}

class _WizardStep1BasicState extends State<WizardStep1Basic> {
  late TextEditingController _nameArCtrl;
  late TextEditingController _nameEnCtrl;
  late TextEditingController _priceCtrl;
  late TextEditingController _permitCtrl;
  late TextEditingController _urlCtrl;
  late TextEditingController _descArCtrl;
  late TextEditingController _descEnCtrl;

  @override
  void initState() {
    super.initState();
    _initControllers();
  }

  void _initControllers() {
    final p = widget.provider;
    _nameArCtrl = TextEditingController(text: p.nameAr);
    _nameEnCtrl = TextEditingController(text: p.nameEn);
    _priceCtrl = TextEditingController(text: p.priceText);
    _permitCtrl = TextEditingController(text: p.permitNumber);
    _urlCtrl = TextEditingController(text: p.officialUrl);
    _descArCtrl = TextEditingController(text: p.descriptionAr);
    _descEnCtrl = TextEditingController(text: p.descriptionEn);
  }

  @override
  void didUpdateWidget(covariant WizardStep1Basic oldWidget) {
    super.didUpdateWidget(oldWidget);
    final p = widget.provider;
    if (_nameArCtrl.text != p.nameAr && p.nameAr.isNotEmpty) {
      _nameArCtrl.text = p.nameAr;
    }
    if (_nameEnCtrl.text != p.nameEn && p.nameEn.isNotEmpty) {
      _nameEnCtrl.text = p.nameEn;
    }
    if (_priceCtrl.text != p.priceText && p.priceText.isNotEmpty) {
      _priceCtrl.text = p.priceText;
    }
    if (_permitCtrl.text != p.permitNumber && p.permitNumber.isNotEmpty) {
      _permitCtrl.text = p.permitNumber;
    }
    if (_urlCtrl.text != p.officialUrl && p.officialUrl.isNotEmpty) {
      _urlCtrl.text = p.officialUrl;
    }
    if (_descArCtrl.text != p.descriptionAr && p.descriptionAr.isNotEmpty) {
      _descArCtrl.text = p.descriptionAr;
    }
    if (_descEnCtrl.text != p.descriptionEn && p.descriptionEn.isNotEmpty) {
      _descEnCtrl.text = p.descriptionEn;
    }
  }

  @override
  void dispose() {
    _nameArCtrl.dispose();
    _nameEnCtrl.dispose();
    _priceCtrl.dispose();
    _permitCtrl.dispose();
    _urlCtrl.dispose();
    _descArCtrl.dispose();
    _descEnCtrl.dispose();
    super.dispose();
  }

  Future<void> _pickCoverImage() async {
    final isRtl = context.isRtl;
    final picker = ImagePicker();
    final XFile? file = await picker.pickImage(
      source: ImageSource.gallery,
      imageQuality: 85,
      maxWidth: 1800,
    );
    if (file != null) {
      final bytes = await file.readAsBytes();
      await widget.provider.uploadCoverImage(bytes, file.name, isRtl: isRtl);
    }
  }

  @override
  Widget build(BuildContext context) {
    final p = widget.provider;
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final isRtl = context.isRtl;
    final canEdit = p.canEdit;
    final categories = p.availableCategories;
    final cities = p.meta?.departureCities ?? const <String>[];
    final currentSeason = p.seasonYear ?? p.meta?.currentSeason;
    final currentHijri = p.meta?.currentSeasonHijri ?? '';
    final seasonDisplay = currentSeason != null
        ? (currentHijri.isNotEmpty ? '$currentHijri · $currentSeason' : '$currentSeason')
        : (isRtl ? 'الموسم الحالي' : 'Current Season');

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        // 1A: Canonical Basic Info Form Card
        WizardSectionCard(
          title: isRtl ? 'البيانات الأساسية للحملة' : 'Campaign Basic Information',
          subtitle: isRtl
              ? 'أدخل الاسم الرسمي، التصنيف، وموسم الحج وفق سجلات المنصة.'
              : 'Enter official campaign name, category, and Hajj season.',
          icon: Icons.info_outline_rounded,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              // Campaign Name (Arabic - Required)
              WizardFieldLabel(
                label: isRtl ? 'اسم الحملة (عربي)' : 'Campaign Name (AR)',
                required: true,
              ),
              TextFormField(
                key: const Key('wizard_field_name_ar'),
                controller: _nameArCtrl,
                enabled: canEdit,
                maxLength: 255,
                onChanged: (v) => p.nameAr = v,
                decoration: wizardInputDecoration(
                  isDark: isDark,
                  hintText: isRtl ? 'مثال: حملة اليسر لخدمات الحجاج' : 'Campaign Arabic name',
                ).copyWith(counterText: ''),
                style: const TextStyle(fontFamily: 'Cairo', fontSize: 13),
              ),
              const SizedBox(height: 12),

              // Campaign Name (English)
              WizardFieldLabel(
                label: isRtl ? 'اسم الحملة (إنجليزي)' : 'Campaign Name (EN)',
              ),
              TextFormField(
                key: const Key('wizard_field_name_en'),
                controller: _nameEnCtrl,
                enabled: canEdit,
                maxLength: 255,
                onChanged: (v) => p.nameEn = v,
                decoration: wizardInputDecoration(
                  isDark: isDark,
                  hintText: 'e.g. Al-Yusr Hajj Campaign',
                ).copyWith(counterText: ''),
                style: const TextStyle(fontFamily: 'Cairo', fontSize: 13),
              ),
              const SizedBox(height: 12),

              // Hajj Season (Canonical Read-only Context)
              WizardFieldLabel(
                label: isRtl ? 'موسم الحج' : 'Hajj Season',
              ),
              Container(
                key: const Key('wizard_field_season_context'),
                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 11),
                decoration: BoxDecoration(
                  color: isDark ? AppColors.darkBackground : const Color(0xFFFAF7F0),
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(color: isDark ? AppColors.darkBorder : AppColors.lightBorder),
                ),
                child: Row(
                  children: [
                    Icon(
                      Icons.calendar_month_outlined,
                      size: 16,
                      color: isDark ? AppColors.gold : AppColors.deepEmerald,
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        seasonDisplay,
                        style: TextStyle(
                          fontFamily: 'Cairo',
                          fontSize: 13,
                          fontWeight: FontWeight.w700,
                          color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                        ),
                      ),
                    ),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                      decoration: BoxDecoration(
                        color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.12),
                        borderRadius: BorderRadius.circular(6),
                      ),
                      child: Text(
                        isRtl ? 'موسم معتمد' : 'Active Season',
                        style: TextStyle(
                          fontFamily: 'Cairo',
                          fontSize: 10,
                          fontWeight: FontWeight.w700,
                          color: isDark ? AppColors.gold : AppColors.deepEmerald,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 12),

              // Campaign Category (Canonical DB categories only)
              WizardFieldLabel(
                label: isRtl ? 'تصنيف الحملة' : 'Campaign Category',
                required: true,
              ),
              if (categories.isEmpty)
                Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: Colors.amber.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(color: Colors.amber.shade700.withValues(alpha: 0.4)),
                  ),
                  child: Text(
                    isRtl
                        ? 'لا توجد تصنيفات حملات معرفة حالياً في النظام.'
                        : 'No campaign categories are currently available.',
                    style: TextStyle(
                      fontFamily: 'Cairo',
                      fontSize: 12,
                      color: isDark ? AppColors.gold : const Color(0xFF92400E),
                    ),
                  ),
                )
              else
                DropdownButtonFormField<int?>(
                  key: const Key('wizard_field_category_dropdown'),
                  isExpanded: true,
                  initialValue: categories.any((c) => c.id == p.categoryId) ? p.categoryId : null,
                  onChanged: canEdit ? (val) => p.setCategoryId(val) : null,
                  decoration: wizardInputDecoration(isDark: isDark),
                  dropdownColor: isDark ? AppColors.darkSurface : Colors.white,
                  style: TextStyle(
                    fontFamily: 'Cairo',
                    fontSize: 13,
                    color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                  ),
                  hint: Text(
                    isRtl ? '-- اختر تصنيف الحملة --' : '-- Select Campaign Category --',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontFamily: 'Cairo', fontSize: 12.5),
                  ),
                  items: categories
                      .map(
                        (cat) => DropdownMenuItem<int?>(
                          value: cat.id,
                          child: Text(
                            cat.localizedName(isRtl),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                          ),
                        ),
                      )
                      .toList(),
                ),
              const SizedBox(height: 12),

              // Departure City (Canonical Dropdown)
              WizardFieldLabel(
                label: isRtl ? 'مدينة الانطلاق' : 'Departure City',
              ),
              DropdownButtonFormField<String?>(
                key: const Key('wizard_field_city_dropdown'),
                isExpanded: true,
                initialValue: cities.contains(p.departureCity) ? p.departureCity : null,
                onChanged: canEdit ? (val) => p.setDepartureCity(val) : null,
                decoration: wizardInputDecoration(isDark: isDark),
                dropdownColor: isDark ? AppColors.darkSurface : Colors.white,
                style: TextStyle(
                  fontFamily: 'Cairo',
                  fontSize: 13,
                  color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                ),
                hint: Text(
                  isRtl ? '-- اختر مدينة الانطلاق --' : '-- Select Departure City --',
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontFamily: 'Cairo', fontSize: 12.5),
                ),
                items: cities
                    .map(
                      (c) => DropdownMenuItem<String?>(
                        value: c,
                        child: Text(c, maxLines: 1, overflow: TextOverflow.ellipsis),
                      ),
                    )
                    .toList(),
              ),
              const SizedBox(height: 12),

              // Price & Permit Number
              WizardFieldLabel(
                label: isRtl ? 'السعر التقديري (ر.س)' : 'Declared Price (SAR)',
                required: true,
              ),
              TextFormField(
                key: const Key('wizard_field_price'),
                controller: _priceCtrl,
                enabled: canEdit,
                keyboardType: const TextInputType.numberWithOptions(decimal: true),
                onChanged: (v) => p.priceText = v,
                decoration: wizardInputDecoration(
                  isDark: isDark,
                  hintText: '12500.00',
                ),
                style: const TextStyle(fontFamily: 'Cairo', fontSize: 13),
              ),
              const SizedBox(height: 12),

              WizardFieldLabel(
                label: isRtl ? 'رقم تصريح الحج' : 'Hajj Permit Number',
                required: true,
              ),
              TextFormField(
                key: const Key('wizard_field_permit'),
                controller: _permitCtrl,
                enabled: canEdit,
                maxLength: 100,
                onChanged: (v) => p.permitNumber = v,
                decoration: wizardInputDecoration(
                  isDark: isDark,
                  hintText: 'H-1448-XXXX',
                ).copyWith(counterText: ''),
                style: const TextStyle(fontFamily: 'Cairo', fontSize: 13),
              ),
              const SizedBox(height: 12),

              // Official External Registration URL
              WizardFieldLabel(
                label: isRtl ? 'رابط التسجيل الخارجي الرسمي (نسك / المسار)' : 'Official External URL',
              ),
              TextFormField(
                key: const Key('wizard_field_url'),
                controller: _urlCtrl,
                enabled: canEdit,
                keyboardType: TextInputType.url,
                onChanged: (v) => p.officialUrl = v,
                decoration: wizardInputDecoration(
                  isDark: isDark,
                  hintText: 'https://...',
                ),
                style: const TextStyle(fontFamily: 'Cairo', fontSize: 13),
              ),
              const SizedBox(height: 12),

              // Descriptions (Multiline, no invented arbitrary char counters)
              WizardFieldLabel(
                label: isRtl ? 'الوصف التعريفي (عربي)' : 'Description (AR)',
              ),
              TextFormField(
                key: const Key('wizard_field_desc_ar'),
                controller: _descArCtrl,
                enabled: canEdit,
                maxLines: 3,
                onChanged: (v) => p.descriptionAr = v,
                decoration: wizardInputDecoration(
                  isDark: isDark,
                  hintText: isRtl ? 'أضف نبذة تفصيلية عن مميزات الحملة والبرنامج...' : 'Arabic description...',
                ),
                style: const TextStyle(fontFamily: 'Cairo', fontSize: 13),
              ),
              const SizedBox(height: 12),

              WizardFieldLabel(
                label: isRtl ? 'الوصف التعريفي (إنجليزي)' : 'Description (EN)',
              ),
              TextFormField(
                key: const Key('wizard_field_desc_en'),
                controller: _descEnCtrl,
                enabled: canEdit,
                maxLines: 3,
                onChanged: (v) => p.descriptionEn = v,
                decoration: wizardInputDecoration(
                  isDark: isDark,
                  hintText: 'English description...',
                ),
                style: const TextStyle(fontFamily: 'Cairo', fontSize: 13),
              ),
            ],
          ),
        ),

        // 1B: Campaign Cover Image (Canonical Media System)
        WizardSectionCard(
          title: isRtl ? 'صورة الغلاف الرئيسية للحملة' : 'Campaign Cover Image',
          subtitle: isRtl
              ? 'صورة الغلاف إلزامية قبل إرسال الحملة للمراجعة وتظهر على الموقع والتطبيق.'
              : 'Primary cover image is mandatory before submission and renders across web and mobile.',
          icon: Icons.image_outlined,
          trailing: (p.wizard?.hasCover ?? false) || p.hasPendingCover
              ? Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: AppColors.deepEmerald.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Text(
                    p.hasPendingCover && !(p.wizard?.hasCover ?? false)
                        ? (isRtl ? 'محددة للحفظ' : 'Staged')
                        : (isRtl ? 'مرفوعة' : 'Uploaded'),
                    style: const TextStyle(
                      fontFamily: 'Cairo',
                      fontSize: 10.5,
                      fontWeight: FontWeight.bold,
                      color: AppColors.deepEmerald,
                    ),
                  ),
                )
              : null,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              if (p.wizard != null && p.wizard!.coverMedia.isNotEmpty) ...[
                WizardMediaStrip(
                  items: p.wizard!.coverMedia,
                  canEdit: canEdit,
                  isRtl: isRtl,
                  isUploading: p.isUploading,
                  addLabel: isRtl ? 'تغيير صورة الغلاف' : 'Replace Cover Image',
                  onImagePicked: (bytes, name) => p.uploadCoverImage(bytes, name, isRtl: isRtl),
                  onDeleteMedia: (mediaId) => p.deleteMedia(mediaId, isRtl: isRtl),
                ),
              ] else if (p.hasPendingCover) ...[
                Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: isDark ? AppColors.darkBackground : const Color(0xFFFAF7F0),
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(color: isDark ? AppColors.gold : AppColors.deepEmerald),
                  ),
                  child: Row(
                    children: [
                      Icon(Icons.check_circle_outline, color: isDark ? AppColors.gold : AppColors.deepEmerald),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          p.pendingCoverFilename ?? 'cover.jpg',
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(fontFamily: 'Cairo', fontSize: 12.5, fontWeight: FontWeight.w600),
                        ),
                      ),
                      if (canEdit)
                        TextButton(
                          onPressed: _pickCoverImage,
                          child: Text(
                            isRtl ? 'تغيير' : 'Change',
                            style: const TextStyle(fontFamily: 'Cairo', fontSize: 12),
                          ),
                        ),
                    ],
                  ),
                ),
              ] else ...[
                InkWell(
                  key: const Key('wizard_cover_upload_box'),
                  onTap: canEdit && !p.isUploading ? _pickCoverImage : null,
                  borderRadius: BorderRadius.circular(12),
                  child: Container(
                    padding: const EdgeInsets.symmetric(vertical: 20, horizontal: 14),
                    decoration: BoxDecoration(
                      color: isDark ? AppColors.darkBackground : const Color(0xFFFAF7F0),
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(
                        color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.45),
                      ),
                    ),
                    child: Column(
                      children: [
                        Icon(
                          Icons.cloud_upload_outlined,
                          size: 32,
                          color: isDark ? AppColors.gold : AppColors.deepEmerald,
                        ),
                        const SizedBox(height: 6),
                        Text(
                          isRtl ? 'اضغط لاختيار صورة الغلاف الرئيسية' : 'Tap to Select Cover Image',
                          style: TextStyle(
                            fontFamily: 'Cairo',
                            fontSize: 12.5,
                            fontWeight: FontWeight.bold,
                            color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                          ),
                        ),
                        Text(
                          'JPG, PNG, WEBP (Max 5MB)',
                          style: TextStyle(
                            fontFamily: 'Cairo',
                            fontSize: 10.5,
                            color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ],
            ],
          ),
        ),

        // 1C: Campaign Gallery Images (when draft exists)
        if (p.hasDraft)
          WizardSectionCard(
            title: isRtl ? 'معرض صور الحملة العام' : 'Campaign Gallery Images',
            subtitle: isRtl ? 'صور إضافية لإبراز خدمات الحملة.' : 'Additional photos showcasing the campaign.',
            icon: Icons.collections_outlined,
            child: WizardMediaStrip(
              items: p.wizard!.galleryMedia,
              canEdit: canEdit,
              isRtl: isRtl,
              isUploading: p.isUploading,
              addLabel: isRtl ? 'إضافة صورة للمعرض' : 'Add Gallery Image',
              onImagePicked: (bytes, name) => p.uploadMedia(
                entityType: 'campaign',
                entityId: p.wizard!.campaignId,
                mediaRole: 'gallery',
                bytes: bytes,
                filename: name,
                isRtl: isRtl,
              ),
              onDeleteMedia: (mediaId) => p.deleteMedia(mediaId, isRtl: isRtl),
            ),
          ),
      ],
    );
  }
}

