enum UserRole { technician, frontDesk, unknown }

class AppUser {
  const AppUser({required this.id, required this.name, required this.phone, required this.role});

  factory AppUser.fromJson(Map<String, dynamic> j) =>
      AppUser(id: j['id'] as int, name: j['name'] as String, phone: j['phone'] as String, role: j['role']?.toString() ?? '');

  final int id;
  final String name;
  final String phone;
  final String role;

  /// The app is the technician's tool; owner and reception work in the web dashboard.
  UserRole get userRole => switch (role) {
    'technician' => UserRole.technician,
    'owner' || 'receptionist' => UserRole.frontDesk,
    _ => UserRole.unknown,
  };

  Map<String, dynamic> toJson() => {'id': id, 'name': name, 'phone': phone, 'role': role};
}
