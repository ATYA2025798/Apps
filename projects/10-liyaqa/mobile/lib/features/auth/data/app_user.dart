enum UserRole { member, reception, trainer, unknown }

class AppUser {
  const AppUser({
    required this.id,
    required this.name,
    required this.phone,
    required this.roles,
    this.email,
    this.memberId,
    this.trainerId,
  });

  factory AppUser.fromJson(Map<String, dynamic> j) => AppUser(
    id: j['id'] as int,
    name: j['name'] as String,
    phone: j['phone'] as String,
    email: j['email'] as String?,
    roles: (j['roles'] as List? ?? const []).map((e) => e.toString()).toList(),
    memberId: j['member_id'] as int?,
    trainerId: j['trainer_id'] as int?,
  );

  final int id;
  final String name;
  final String phone;
  final String? email;
  final List<String> roles;
  final int? memberId;
  final int? trainerId;

  /// One shell per account: reception (and admin, who can also run the door), trainer, member.
  UserRole get role {
    if (roles.contains('reception') || roles.contains('admin')) return UserRole.reception;
    if (roles.contains('trainer')) return UserRole.trainer;
    if (roles.contains('member')) return UserRole.member;
    return UserRole.unknown;
  }

  Map<String, dynamic> toJson() => {
    'id': id,
    'name': name,
    'phone': phone,
    'email': email,
    'roles': roles,
    'member_id': memberId,
    'trainer_id': trainerId,
  };
}
