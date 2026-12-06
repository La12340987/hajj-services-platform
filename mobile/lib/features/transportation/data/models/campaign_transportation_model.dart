import 'package:flutter/widgets.dart';
import '../../../../app/localization/app_localization.dart';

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
  final String? campaignSlug;
  final String? campaignNameAr;
  final String? campaignNameEn;
  final String? companyNameAr;
  final String? companyNameEn;
  final String? verificationSummary;
  final String? visibilityStatus;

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
    this.campaignSlug,
    this.campaignNameAr,
    this.campaignNameEn,
    this.companyNameAr,
    this.companyNameEn,
    this.verificationSummary,
    this.visibilityStatus,
  });

  bool get isPublished => visibilityStatus == 'published';

  String localizedModeName(String langCode) =>
      langCode == 'en' ? (modeNameEn ?? '') : (modeNameAr ?? '');

  String localizedCampaignName(String langCode) {
    if (langCode == 'en') {
      return (campaignNameEn != null && campaignNameEn!.isNotEmpty)
          ? campaignNameEn!
          : (campaignNameAr ?? '');
    }
    return (campaignNameAr != null && campaignNameAr!.isNotEmpty)
        ? campaignNameAr!
        : (campaignNameEn ?? '');
  }

  String localizedCompanyName(String langCode) {
    if (langCode == 'en') {
      return (companyNameEn != null && companyNameEn!.isNotEmpty)
          ? companyNameEn!
          : (companyNameAr ?? '');
    }
    return (companyNameAr != null && companyNameAr!.isNotEmpty)
        ? companyNameAr!
        : (companyNameEn ?? '');
  }

  String localizedRouteType(BuildContext context) {
    switch (routeType?.toLowerCase()) {
      case 'city_to_makkah':
        return context.tr('transportation.route_city_to_makkah');
      case 'holy_sites_corridor':
        return context.tr('transportation.route_holy_sites_corridor');
      case 'internal_shuttle':
        return context.tr('transportation.route_internal_shuttle');
      case 'other':
      default:
        return context.tr('transportation.route_other');
    }
  }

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
      campaignSlug: json['campaign_slug']?.toString(),
      campaignNameAr: json['campaign_name_ar']?.toString(),
      campaignNameEn: json['campaign_name_en']?.toString(),
      companyNameAr: json['company_name_ar']?.toString(),
      companyNameEn: json['company_name_en']?.toString(),
      verificationSummary: json['verification_summary']?.toString(),
      visibilityStatus: json['visibility_status']?.toString(),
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
      'campaign_slug': campaignSlug,
      'campaign_name_ar': campaignNameAr,
      'campaign_name_en': campaignNameEn,
      'company_name_ar': companyNameAr,
      'company_name_en': companyNameEn,
      'verification_summary': verificationSummary,
      'visibility_status': visibilityStatus,
    };
  }
}
