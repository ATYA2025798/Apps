enum UserRole { patient, doctor, staff, unknown }

class AppUser {
  const AppUser({
    required this.id,
    required this.name,
    required this.phone,
    required this.roles,
    this.clinicName,
    this.doctorId,
    this.doctorName,
  });

  factory AppUser.fromJson(Map<String, dynamic> j) => AppUser(
    id: j['id'] as int,
    name: j['name'] as String,
    phone: j['phone'] as String,
    roles: (j['roles'] as List? ?? const []).map((e) => e.toString()).toList(),
    clinicName: (j['clinic'] as Map?)?['name'] as String?,
    doctorId: (j['doctor'] as Map?)?['id'] as int?,
    doctorName: (j['doctor'] as Map?)?['name'] as String?,
  );

  final int id;
  final String name;
  final String phone;
  final List<String> roles;
  final String? clinicName;
  final int? doctorId;
  final String? doctorName;

  /// The app serves patients (booking + my turn) and doctors (the "Next" screen);
  /// clinic admins and reception use the web dashboard.
  UserRole get role {
    if (roles.contains('doctor')) return UserRole.doctor;
    if (roles.contains('patient')) return UserRole.patient;
    if (roles.contains('clinic_admin') || roles.contains('receptionist')) return UserRole.staff;
    return UserRole.unknown;
  }

  Map<String, dynamic> toJson() => {
    'id': id,
    'name': name,
    'phone': phone,
    'roles': roles,
    'clinic': clinicName == null ? null : {'name': clinicName},
    'doctor': doctorId == null ? null : {'id': doctorId, 'name': doctorName},
  };
}
