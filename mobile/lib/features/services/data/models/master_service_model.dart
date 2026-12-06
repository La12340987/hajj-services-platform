/// Master Service Model representing standard platform service definitions
/// Mirrors the canonical MariaDB `services` schema
class MasterServiceModel {
  final int id;
  final String code;
  final String nameAr;
  final String nameEn;
  final String category;
  final String? icon;
  final String? createdAt;

  const MasterServiceModel({
    required this.id,
    required this.code,
    required this.nameAr,
    required this.nameEn,
    required this.category,
    this.icon,
    this.createdAt,
  });

  String localizedName(String langCode) => langCode == 'en' ? nameEn : nameAr;

  factory MasterServiceModel.fromJson(Map<String, dynamic> json) {
    return MasterServiceModel(
      id: json['id'] is int ? json['id'] as int : int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      code: json['code']?.toString() ?? '',
      nameAr: json['name_ar']?.toString() ?? '',
      nameEn: json['name_en']?.toString() ?? '',
      category: json['category']?.toString() ?? 'general',
      icon: json['icon']?.toString(),
      createdAt: json['created_at']?.toString(),
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'code': code,
      'name_ar': nameAr,
      'name_en': nameEn,
      'category': category,
      'icon': icon,
      'created_at': createdAt,
    };
  }
}

