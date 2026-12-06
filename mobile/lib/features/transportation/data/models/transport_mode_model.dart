/// Canonical Transport Mode Model
class TransportModeModel {
  final int id;
  final String code;
  final String nameAr;
  final String nameEn;

  const TransportModeModel({
    required this.id,
    required this.code,
    required this.nameAr,
    required this.nameEn,
  });

  String localizedName(String langCode) =>
      langCode == 'en' ? (nameEn.isNotEmpty ? nameEn : nameAr) : (nameAr.isNotEmpty ? nameAr : nameEn);

  factory TransportModeModel.fromJson(Map<String, dynamic> json) {
    return TransportModeModel(
      id: json['id'] is int ? json['id'] as int : int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      code: json['code']?.toString() ?? '',
      nameAr: json['name_ar']?.toString() ?? '',
      nameEn: json['name_en']?.toString() ?? '',
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'code': code,
      'name_ar': nameAr,
      'name_en': nameEn,
    };
  }
}

