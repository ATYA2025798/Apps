enum UserRole { collector, subscriber, unknown }

class AppUser {
  const AppUser({
    required this.id,
    required this.name,
    required this.phone,
    required this.roleName,
    this.subscriberId,
    this.lines = const [],
  });

  factory AppUser.fromJson(Map<String, dynamic> j) => AppUser(
    id: j['id'] as int,
    name: j['name'] as String,
    phone: j['phone'] as String,
    roleName: j['role'] as String? ?? '',
    subscriberId: j['subscriber_id'] as int?,
    lines: [for (final l in (j['lines'] as List?) ?? const []) (l as Map)['name'] as String],
  );

  final int id;
  final String name;
  final String phone;
  final String roleName;
  final int? subscriberId;

  /// Collector: names of the lines assigned to him.
  final List<String> lines;

  UserRole get role => switch (roleName) {
    'collector' => UserRole.collector,
    'subscriber' => UserRole.subscriber,
    _ => UserRole.unknown,
  };

  bool get isCollector => role == UserRole.collector;

  Map<String, dynamic> toJson() => {
    'id': id,
    'name': name,
    'phone': phone,
    'role': roleName,
    'subscriber_id': subscriberId,
    'lines': [
      for (final l in lines) {'name': l},
    ],
  };
}
