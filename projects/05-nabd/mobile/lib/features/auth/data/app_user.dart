enum UserRole { donor, staff, unknown }

class AppUser {
  const AppUser({required this.id, required this.name, required this.phone, required this.roles, this.hasDonorProfile = false});

  factory AppUser.fromJson(Map<String, dynamic> j) => AppUser(
    id: j['id'] as int,
    name: j['name'] as String,
    phone: j['phone'] as String,
    roles: (j['roles'] as List? ?? const []).map((e) => e.toString()).toList(),
    hasDonorProfile: j['has_donor_profile'] as bool? ?? false,
  );

  final int id;
  final String name;
  final String phone;
  final List<String> roles;

  /// false right after the first OTP sign-in: the app then shows the registration form.
  final bool hasDonorProfile;

  /// The app serves donors; admins and hospital staff use the web dashboard.
  UserRole get role {
    if (roles.contains('donor')) return UserRole.donor;
    if (roles.contains('admin') || roles.contains('hospital_staff')) return UserRole.staff;
    return UserRole.unknown;
  }

  AppUser copyWith({String? name, bool? hasDonorProfile}) =>
      AppUser(id: id, name: name ?? this.name, phone: phone, roles: roles, hasDonorProfile: hasDonorProfile ?? this.hasDonorProfile);

  Map<String, dynamic> toJson() => {'id': id, 'name': name, 'phone': phone, 'roles': roles, 'has_donor_profile': hasDonorProfile};
}
