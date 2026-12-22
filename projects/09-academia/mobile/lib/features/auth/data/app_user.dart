enum UserRole { student, trainer, staff, unknown }

class AppUser {
  const AppUser({required this.id, required this.name, required this.phone, required this.roles, this.studentId, this.trainerId});

  factory AppUser.fromJson(Map<String, dynamic> j) => AppUser(
    id: j['id'] as int,
    name: j['name'] as String,
    phone: j['phone'] as String,
    roles: (j['roles'] as List? ?? const []).map((e) => e.toString()).toList(),
    studentId: j['student_id'] as int?,
    trainerId: j['trainer_id'] as int?,
  );

  final int id;
  final String name;
  final String phone;
  final List<String> roles;
  final int? studentId;
  final int? trainerId;

  /// The app serves students (scan, schedule, payments, certificates) and trainers (sessions + QR);
  /// admin and registrar use the web dashboard.
  UserRole get role {
    if (roles.contains('trainer')) return UserRole.trainer;
    if (roles.contains('student')) return UserRole.student;
    if (roles.contains('admin') || roles.contains('registrar')) return UserRole.staff;
    return UserRole.unknown;
  }

  Map<String, dynamic> toJson() => {
    'id': id,
    'name': name,
    'phone': phone,
    'roles': roles,
    'student_id': studentId,
    'trainer_id': trainerId,
  };
}
