enum UserRole { driver, other }

class AppUser {
  const AppUser({required this.id, required this.name, required this.phone, required this.roles, this.driver});

  factory AppUser.fromJson(Map<String, dynamic> j) => AppUser(
    id: j['id'] as int,
    name: j['name'] as String,
    phone: j['phone'] as String,
    roles: (j['roles'] as List? ?? const []).map((e) => e.toString()).toList(),
    driver: (j['driver'] as Map?)?.cast<String, dynamic>(),
  );

  final int id;
  final String name;
  final String phone;
  final List<String> roles;

  /// {id, status, vehicle_type, vehicle_label, commission_percent}
  final Map<String, dynamic>? driver;

  /// The app is for drivers; merchants and staff use the web dashboard.
  UserRole get role => roles.contains('driver') && driver != null ? UserRole.driver : UserRole.other;

  String get vehicleType => driver?['vehicle_type'] as String? ?? 'motorcycle';
  String get driverStatus => driver?['status'] as String? ?? 'offline';

  AppUser withDriverStatus(String status) =>
      AppUser(id: id, name: name, phone: phone, roles: roles, driver: {...?driver, 'status': status});

  Map<String, dynamic> toJson() => {'id': id, 'name': name, 'phone': phone, 'roles': roles, 'driver': driver};
}
