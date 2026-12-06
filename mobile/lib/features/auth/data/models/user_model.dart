import '../../../../core/config/api_config.dart';

/// User Model matching canonical Hajjk backend `users` table
class UserModel {
  final int id;
  final int roleId;
  final String roleCode;
  final String fullName;
  final String email;
  final String? phone;
  final String? nationality;
  final String? nationalId;
  final String? avatarUrl;
  final bool isActive;
  final String approvalStatus;
  final String? rejectionReason;
  final String? adminNotes;
  final String? emailVerifiedAt;
  final String? createdAt;
  final String? updatedAt;

  const UserModel({
    required this.id,
    required this.roleId,
    required this.roleCode,
    required this.fullName,
    required this.email,
    this.phone,
    this.nationality,
    this.nationalId,
    this.avatarUrl,
    required this.isActive,
    required this.approvalStatus,
    this.rejectionReason,
    this.adminNotes,
    this.emailVerifiedAt,
    this.createdAt,
    this.updatedAt,
  });

  // Role Checks
  bool get isPilgrim => roleCode == 'pilgrim';
  bool get isRepresentative => roleCode == 'campaign_representative';
  bool get isAdmin => roleCode == 'admin';

  // Representative Approval Workflow Checks
  bool get isApprovedRepresentative => isRepresentative && approvalStatus == 'approved';
  bool get isPendingApproval => approvalStatus == 'pending_approval';
  bool get isRejected => approvalStatus == 'rejected';
  bool get isChangesRequested => approvalStatus == 'changes_requested';

  /// Resolves relative or fully qualified avatar URL against canonical platform origin
  /// with deterministic version cache-busting based on `updatedAt`.
  String? get resolvedAvatarUrl =>
      ApiConfig.resolveMediaUrl(avatarUrl, cacheVersion: updatedAt);

  factory UserModel.fromJson(Map<String, dynamic> json) {
    return UserModel(
      id: json['id'] is int ? json['id'] as int : int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      roleId: json['role_id'] is int ? json['role_id'] as int : int.tryParse(json['role_id']?.toString() ?? '0') ?? 0,
      roleCode: (json['role_code'] ?? json['role'] ?? 'pilgrim').toString(),
      fullName: (json['full_name'] ?? '').toString(),
      email: (json['email'] ?? '').toString(),
      phone: json['phone']?.toString(),
      nationality: json['nationality']?.toString(),
      nationalId: json['national_id']?.toString(),
      avatarUrl: json['avatar_url']?.toString() ??
          json['avatar']?.toString() ??
          json['profile_image']?.toString() ??
          json['profile_image_url']?.toString(),
      isActive: json['is_active'] == 1 || json['is_active'] == true || json['is_active'] == '1',
      approvalStatus: (json['approval_status'] ?? 'approved').toString(),
      rejectionReason: json['rejection_reason']?.toString(),
      adminNotes: json['admin_notes']?.toString(),
      emailVerifiedAt: json['email_verified_at']?.toString(),
      createdAt: json['created_at']?.toString(),
      updatedAt: json['updated_at']?.toString(),
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'role_id': roleId,
      'role_code': roleCode,
      'full_name': fullName,
      'email': email,
      'phone': phone,
      'nationality': nationality,
      'national_id': nationalId,
      'avatar_url': avatarUrl,
      'is_active': isActive ? 1 : 0,
      'approval_status': approvalStatus,
      'rejection_reason': rejectionReason,
      'admin_notes': adminNotes,
      'email_verified_at': emailVerifiedAt,
      'created_at': createdAt,
      'updated_at': updatedAt,
    };
  }
}

