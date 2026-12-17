enum UserRole { agent, sponsor, staff, unknown }

class AppUser {
  const AppUser({required this.id, required this.name, required this.phone, required this.roles, this.email, this.sponsorId});

  factory AppUser.fromJson(Map<String, dynamic> j) => AppUser(
        id: j['id'] as int,
        name: j['name'] as String,
        phone: j['phone'] as String,
        email: j['email'] as String?,
        roles: (j['roles'] as List? ?? const []).map((e) => e.toString()).toList(),
        sponsorId: j['sponsor_id'] as int?,
      );

  final int id;
  final String name;
  final String phone;
  final String? email;
  final List<String> roles;
  final int? sponsorId;

  /// The mobile app serves two roles; staff use the web dashboard.
  UserRole get role {
    if (roles.contains('agent')) return UserRole.agent;
    if (roles.contains('sponsor')) return UserRole.sponsor;
    if (roles.contains('admin') || roles.contains('officer')) return UserRole.staff;
    return UserRole.unknown;
  }

  Map<String, dynamic> toJson() => {'id': id, 'name': name, 'phone': phone, 'email': email, 'roles': roles, 'sponsor_id': sponsorId};
}
