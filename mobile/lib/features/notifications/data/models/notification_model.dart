/// Notification Item Model strictly reflecting backend `notifications` table
class NotificationModel {
  final int id;
  final int recipientUserId;
  final String type;
  final String title;
  final String message;
  final int? actorUserId;
  final String? entityType;
  final int? entityId;
  final String? actionUrl;
  final DateTime? readAt;
  final DateTime createdAt;

  const NotificationModel({
    required this.id,
    required this.recipientUserId,
    required this.type,
    required this.title,
    required this.message,
    this.actorUserId,
    this.entityType,
    this.entityId,
    this.actionUrl,
    this.readAt,
    required this.createdAt,
  });

  bool get isRead => readAt != null;

  NotificationModel copyWith({
    int? id,
    int? recipientUserId,
    String? type,
    String? title,
    String? message,
    int? actorUserId,
    String? entityType,
    int? entityId,
    String? actionUrl,
    DateTime? readAt,
    DateTime? createdAt,
  }) {
    return NotificationModel(
      id: id ?? this.id,
      recipientUserId: recipientUserId ?? this.recipientUserId,
      type: type ?? this.type,
      title: title ?? this.title,
      message: message ?? this.message,
      actorUserId: actorUserId ?? this.actorUserId,
      entityType: entityType ?? this.entityType,
      entityId: entityId ?? this.entityId,
      actionUrl: actionUrl ?? this.actionUrl,
      readAt: readAt ?? this.readAt,
      createdAt: createdAt ?? this.createdAt,
    );
  }

  factory NotificationModel.fromJson(Map<String, dynamic> json) {
    DateTime? parsedReadAt;
    if (json['read_at'] != null && json['read_at'].toString().isNotEmpty) {
      parsedReadAt = DateTime.tryParse(json['read_at'].toString());
    }

    DateTime parsedCreatedAt;
    if (json['created_at'] != null && json['created_at'].toString().isNotEmpty) {
      parsedCreatedAt = DateTime.tryParse(json['created_at'].toString()) ?? DateTime.now();
    } else {
      parsedCreatedAt = DateTime.now();
    }

    return NotificationModel(
      id: json['id'] is int ? json['id'] as int : int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      recipientUserId: json['recipient_user_id'] is int
          ? json['recipient_user_id'] as int
          : int.tryParse(json['recipient_user_id']?.toString() ?? '0') ?? 0,
      type: (json['type'] ?? 'system').toString(),
      title: (json['title'] ?? '').toString(),
      message: (json['message'] ?? '').toString(),
      actorUserId: json['actor_user_id'] != null ? int.tryParse(json['actor_user_id'].toString()) : null,
      entityType: json['entity_type']?.toString(),
      entityId: json['entity_id'] != null ? int.tryParse(json['entity_id'].toString()) : null,
      actionUrl: json['action_url']?.toString(),
      readAt: parsedReadAt,
      createdAt: parsedCreatedAt,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'recipient_user_id': recipientUserId,
      'type': type,
      'title': title,
      'message': message,
      'actor_user_id': actorUserId,
      'entity_type': entityType,
      'entity_id': entityId,
      'action_url': actionUrl,
      'read_at': readAt?.toIso8601String(),
      'created_at': createdAt.toIso8601String(),
    };
  }
}

