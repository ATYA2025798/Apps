enum UserRole { teacher, parent, staff, unknown }

class AppUser {
  const AppUser({required this.id, required this.name, required this.phone, required this.roles, this.email, this.centerName});

  factory AppUser.fromJson(Map<String, dynamic> j) => AppUser(
    id: j['id'] as int,
    name: j['name'] as String,
    phone: j['phone'] as String,
    email: j['email'] as String?,
    roles: (j['roles'] as List? ?? const []).map((e) => e.toString()).toList(),
    centerName: (j['center'] as Map?)?['name'] as String?,
  );

  final int id;
  final String name;
  final String phone;
  final String? email;
  final List<String> roles;
  final String? centerName;

  /// The mobile app serves teachers and parents; admins, center managers and supervisors use the web dashboard.
  UserRole get role {
    if (roles.contains('teacher')) return UserRole.teacher;
    if (roles.contains('parent')) return UserRole.parent;
    if (roles.contains('admin') || roles.contains('center_manager') || roles.contains('supervisor')) return UserRole.staff;
    return UserRole.unknown;
  }

  Map<String, dynamic> toJson() => {
    'id': id,
    'name': name,
    'phone': phone,
    'email': email,
    'roles': roles,
    'center': centerName == null ? null : {'name': centerName},
  };
}
