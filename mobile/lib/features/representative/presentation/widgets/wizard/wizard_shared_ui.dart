import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import '../../../../../app/theme/app_colors.dart';
import '../../../../../core/widgets/hajjk_network_image.dart';
import '../../../data/models/campaign_wizard_model.dart';

class WizardSectionCard extends StatelessWidget {
  final String title;
  final String? subtitle;
  final IconData? icon;
  final Widget child;
  final Widget? trailing;

  const WizardSectionCard({
    super.key,
    required this.title,
    this.subtitle,
    this.icon,
    required this.child,
    this.trailing,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;

    return Container(
      margin: const EdgeInsets.only(bottom: 14),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkSurface : Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: isDark ? AppColors.darkBorder : AppColors.lightBorder),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.25 : 0.04),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              if (icon != null) ...[
                Container(
                  padding: const EdgeInsets.all(7),
                  decoration: BoxDecoration(
                    color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(9),
                  ),
                  child: Icon(icon, size: 18, color: isDark ? AppColors.gold : AppColors.deepEmerald),
                ),
                const SizedBox(width: 10),
              ],
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      title,
                      style: TextStyle(
                        fontFamily: 'Cairo',
                        fontSize: 14.5,
                        fontWeight: FontWeight.w800,
                        color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
                      ),
                    ),
                    if (subtitle != null && subtitle!.isNotEmpty) ...[
                      const SizedBox(height: 2),
                      Text(
                        subtitle!,
                        style: TextStyle(
                          fontFamily: 'Cairo',
                          fontSize: 11.5,
                          color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
                        ),
                      ),
                    ],
                  ],
                ),
              ),
              if (trailing != null) ...[
                const SizedBox(width: 8),
                trailing!,
              ],
            ],
          ),
          const SizedBox(height: 12),
          Divider(height: 1, color: isDark ? AppColors.darkBorder : AppColors.lightBorder),
          const SizedBox(height: 12),
          child,
        ],
      ),
    );
  }
}

class WizardFieldLabel extends StatelessWidget {
  final String label;
  final bool required;

  const WizardFieldLabel({
    super.key,
    required this.label,
    this.required = false,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    return Padding(
      padding: const EdgeInsets.only(bottom: 6),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Flexible(
            child: Text(
              label,
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 12.5,
                fontWeight: FontWeight.w700,
                color: isDark ? AppColors.darkTextPrimary : AppColors.lightTextPrimary,
              ),
            ),
          ),
          if (required)
            const Text(
              ' *',
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 13,
                fontWeight: FontWeight.bold,
                color: Colors.redAccent,
              ),
            ),
        ],
      ),
    );
  }
}

InputDecoration wizardInputDecoration({
  required bool isDark,
  String? hintText,
  Widget? prefixIcon,
}) {
  return InputDecoration(
    hintText: hintText,
    hintStyle: TextStyle(
      fontFamily: 'Cairo',
      fontSize: 12,
      color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted,
    ),
    prefixIcon: prefixIcon,
    filled: true,
    fillColor: isDark ? AppColors.darkBackground : const Color(0xFFFAF7F0),
    contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
    border: OutlineInputBorder(
      borderRadius: BorderRadius.circular(10),
      borderSide: BorderSide(color: isDark ? AppColors.darkBorder : AppColors.lightBorder),
    ),
    enabledBorder: OutlineInputBorder(
      borderRadius: BorderRadius.circular(10),
      borderSide: BorderSide(color: isDark ? AppColors.darkBorder : AppColors.lightBorder),
    ),
    focusedBorder: OutlineInputBorder(
      borderRadius: BorderRadius.circular(10),
      borderSide: BorderSide(
        color: isDark ? AppColors.gold : AppColors.deepEmerald,
        width: 1.5,
      ),
    ),
  );
}

class WizardEmptyBanner extends StatelessWidget {
  final IconData icon;
  final String message;

  const WizardEmptyBanner({
    super.key,
    required this.icon,
    required this.message,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 18),
      decoration: BoxDecoration(
        color: isDark ? AppColors.darkBackground : const Color(0xFFFAF7F0),
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: isDark ? AppColors.darkBorder : AppColors.lightBorder),
      ),
      child: Row(
        children: [
          Icon(icon, size: 22, color: isDark ? AppColors.darkTextMuted : AppColors.lightTextMuted),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              message,
              style: TextStyle(
                fontFamily: 'Cairo',
                fontSize: 12.5,
                color: isDark ? AppColors.darkTextSecondary : AppColors.lightTextSecondary,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class WizardMediaStrip extends StatelessWidget {
  final List<WizardMediaItemModel> items;
  final bool canEdit;
  final bool isRtl;
  final bool isUploading;
  final void Function(List<int> bytes, String filename)? onImagePicked;
  final void Function(int entityMediaId)? onDeleteMedia;
  final String addLabel;

  const WizardMediaStrip({
    super.key,
    required this.items,
    required this.canEdit,
    required this.isRtl,
    required this.addLabel,
    this.isUploading = false,
    this.onImagePicked,
    this.onDeleteMedia,
  });

  Future<void> _pickImage(BuildContext context) async {
    if (onImagePicked == null) return;
    final picker = ImagePicker();
    final XFile? file = await picker.pickImage(
      source: ImageSource.gallery,
      imageQuality: 85,
      maxWidth: 1800,
    );
    if (file != null) {
      final bytes = await file.readAsBytes();
      onImagePicked!(bytes, file.name);
    }
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        if (items.isNotEmpty)
          SizedBox(
            height: 76,
            child: ListView.separated(
              scrollDirection: Axis.horizontal,
              itemCount: items.length,
              separatorBuilder: (_, _) => const SizedBox(width: 8),
              itemBuilder: (ctx, i) {
                final item = items[i];
                final imgUrl = item.thumbnailUrl ?? item.url;
                return Stack(
                  children: [
                    HajjkNetworkImage(
                      imageUrl: imgUrl,
                      width: 92,
                      height: 76,
                      fit: BoxFit.cover,
                      borderRadius: BorderRadius.circular(8),
                      fallbackBackgroundColor:
                          isDark ? AppColors.darkBackground : const Color(0xFFEAE3D2),
                      fallbackIcon: Icons.mosque_outlined,
                      fallbackIconSize: 24,
                    ),
                    if (canEdit && onDeleteMedia != null)
                      PositionedDirectional(
                        top: 3,
                        end: 3,
                        child: GestureDetector(
                          onTap: () => onDeleteMedia!(item.entityMediaId),
                          child: Container(
                            padding: const EdgeInsets.all(3),
                            decoration: const BoxDecoration(
                              color: Colors.black54,
                              shape: BoxShape.circle,
                            ),
                            child: const Icon(Icons.close, size: 12, color: Colors.white),
                          ),
                        ),
                      ),
                  ],
                );
              },
            ),
          ),
        if (canEdit && onImagePicked != null) ...[
          if (items.isNotEmpty) const SizedBox(height: 8),
          OutlinedButton.icon(
            onPressed: isUploading ? null : () => _pickImage(context),
            icon: isUploading
                ? const SizedBox(width: 14, height: 14, child: CircularProgressIndicator(strokeWidth: 2))
                : const Icon(Icons.add_photo_alternate_outlined, size: 16),
            label: Text(
              addLabel,
              style: const TextStyle(fontFamily: 'Cairo', fontSize: 11.5, fontWeight: FontWeight.w700),
            ),
            style: OutlinedButton.styleFrom(
              foregroundColor: isDark ? AppColors.gold : AppColors.deepEmerald,
              side: BorderSide(color: (isDark ? AppColors.gold : AppColors.deepEmerald).withValues(alpha: 0.45)),
              minimumSize: Size.zero,
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 7),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
            ),
          ),
        ],
      ],
    );
  }
}

