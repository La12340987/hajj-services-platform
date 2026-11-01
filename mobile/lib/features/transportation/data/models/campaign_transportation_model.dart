/// Campaign Transportation Model
/// Mirrors fields from `TransportationRepository::getAllPublished` and `TransportationApiController`
class CampaignTransportationModel {
  final int id;
  final int campaignId;
  final int transportModeId;
  final String? routeType;
  final String? origin;
  final String? destination;
  final String? providerName;
  final String? vehicleType;
  final String? scheduleText;
  final String? departureTime;
  final String? arrivalTime;
  final String? routeNotes;
  final bool includedInPrice;
  final double? extraCost;

  // Joined Relational Data
  final String? modeNameAr;
  final String? modeNameEn;
  final String? modeCode;
  final String? campaignNameAr;
  final String? campaignNameEn;
  final String? companyNameAr;
  final String? companyNameEn;

  const CampaignTransportationModel({
    required this.id,
    required this.campaignId,
    required this.transportModeId,
    this.routeType,
    this.origin,
    this.destination,
    this.providerName,
    this.vehicleType,
    this.scheduleText,
    this.departureTime,
    this.arrivalTime,
    this.routeNotes,
    required this.includedInPrice,
    this.extraCost,
    this.modeNameAr,
    this.modeNameEn,
    this.modeCode,
    this.campaignNameAr,
    this.campaignNameEn,
    this.companyNameAr,
    this.companyNameEn,
  });

  String localizedModeName(String langCode) =>
      langCode == 'en' ? (modeNameEn ?? '') : (modeNameAr ?? '');

  factory CampaignTransportationModel.fromJson(Map<String, dynamic> json) {
    return CampaignTransportationModel(
      id: json['id'] is int ? json['id'] as int : int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      campaignId: json['campaign_id'] is int
          ? json['campaign_id'] as int
          : int.tryParse(json['campaign_id']?.toString() ?? '0') ?? 0,
      transportModeId: json['transport_mode_id'] is int
          ? json['transport_mode_id'] as int
          : int.tryParse(json['transport_mode_id']?.toString() ?? '0') ?? 0,
      routeType: json['route_type']?.toString(),
      origin: json['origin']?.toString(),
      destination: json['destination']?.toString(),
      providerName: json['provider_name']?.toString(),
      vehicleType: json['vehicle_type']?.toString(),
      scheduleText: json['schedule_text']?.toString(),
      departureTime: json['departure_time']?.toString(),
      arrivalTime: json['arrival_time']?.toString(),
      routeNotes: json['route_notes']?.toString(),
      includedInPrice: json['included_in_price'] == 1 ||
          json['included_in_price'] == true ||
          json['included_in_price'] == '1',
      extraCost: json['extra_cost'] != null ? double.tryParse(json['extra_cost'].toString()) : null,
      modeNameAr: json['mode_name_ar']?.toString(),
      modeNameEn: json['mode_name_en']?.toString(),
      modeCode: json['mode_code']?.toString(),
      campaignNameAr: json['campaign_name_ar']?.toString(),
      campaignNameEn: json['campaign_name_en']?.toString(),
      companyNameAr: json['company_name_ar']?.toString(),
      companyNameEn: json['company_name_en']?.toString(),
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'campaign_id': campaignId,
      'transport_mode_id': transportModeId,
      'route_type': routeType,
      'origin': origin,
      'destination': destination,
      'provider_name': providerName,
      'vehicle_type': vehicleType,
      'schedule_text': scheduleText,
      'departure_time': departureTime,
      'arrival_time': arrivalTime,
      'route_notes': routeNotes,
      'included_in_price': includedInPrice ? 1 : 0,
      'extra_cost': extraCost,
      'mode_name_ar': modeNameAr,
      'mode_name_en': modeNameEn,
      'mode_code': modeCode,
      'campaign_name_ar': campaignNameAr,
      'campaign_name_en': campaignNameEn,
      'company_name_ar': companyNameAr,
      'company_name_en': companyNameEn,
    };
  }
}

