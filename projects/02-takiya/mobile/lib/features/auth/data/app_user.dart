enum UserRole { distributor, donor, staff, unknown }

class AppUser {
  const AppUser({required this.id, required this.name, required this.phone, required this.roles, this.email, this.donorId});

  factory AppUser.fromJson(Map<String, dynamic> j) => AppUser(
    id: j['id'] as int,
    name: j['name'] as String,
    phone: j['phone'] as String,
    email: j['email'] as String?,
    roles: (j['roles'] as List? ?? const []).map((e) => e.toString()).toList(),
    donorId: j['donor_id'] as int?,
  );

  final int id;
  final String name;
  final String phone;
  final String? email;
  final List<String> roles;
  final int? donorId;

  /// The mobile app serves distributors and donors; admins and kitchen managers use the web dashboard.
  UserRole get role {
    if (roles.contains('distributor')) return UserRole.distributor;
    if (roles.contains('donor')) return UserRole.donor;
    if (roles.contains('admin') || roles.contains('kitchen_manager')) return UserRole.staff;
    return UserRole.unknown;
  }

  Map<String, dynamic> toJson() => {'id': id, 'name': name, 'phone': phone, 'email': email, 'roles': roles, 'donor_id': donorId};
}
