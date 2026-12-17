enum UserRole { admin, owner, pharmacist, patient, unknown }

class PharmacyInfo {
  const PharmacyInfo({required this.id, required this.name, this.district, this.lat, this.lng, this.publicListing = true});

  factory PharmacyInfo.fromJson(Map<String, dynamic> j) => PharmacyInfo(
    id: j['id'] as int,
    name: j['name'] as String,
    district: j['district'] as String?,
    lat: (j['lat'] as num?)?.toDouble(),
    lng: (j['lng'] as num?)?.toDouble(),
    publicListing: j['public_listing'] as bool? ?? true,
  );

  final int id;
  final String name;
  final String? district;
  final double? lat;
  final double? lng;
  final bool publicListing;

  Map<String, dynamic> toJson() => {'id': id, 'name': name, 'district': district, 'lat': lat, 'lng': lng, 'public_listing': publicListing};
}

class AppUser {
  const AppUser({required this.id, required this.name, required this.phone, required this.roleName, this.pharmacy});

  factory AppUser.fromJson(Map<String, dynamic> j) => AppUser(
    id: j['id'] as int,
    name: j['name'] as String,
    phone: j['phone'] as String,
    roleName: j['role'] as String? ?? '',
    pharmacy: j['pharmacy'] == null ? null : PharmacyInfo.fromJson((j['pharmacy'] as Map).cast<String, dynamic>()),
  );

  final int id;
  final String name;
  final String phone;
  final String roleName;
  final PharmacyInfo? pharmacy;

  UserRole get role => switch (roleName) {
    'admin' => UserRole.admin,
    'pharmacy_owner' => UserRole.owner,
    'pharmacist' => UserRole.pharmacist,
    'patient' => UserRole.patient,
    _ => UserRole.unknown,
  };

  /// Owner and pharmacist work in the pharmacy shell (dispense, receive, expiry, exchange).
  bool get isStaff => (role == UserRole.owner || role == UserRole.pharmacist) && pharmacy != null;

  bool get isPatient => role == UserRole.patient;

  Map<String, dynamic> toJson() => {'id': id, 'name': name, 'phone': phone, 'role': roleName, 'pharmacy': pharmacy?.toJson()};
}
