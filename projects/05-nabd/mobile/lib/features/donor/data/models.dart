typedef Json = Map<String, dynamic>;

DateTime? _date(Object? v) => v == null ? null : DateTime.tryParse(v.toString());

class Eligibility {
  const Eligibility({
    required this.eligible,
    required this.daysLeft,
    required this.waitingDaysTotal,
    this.nextEligibleAt,
    this.lastDonationOn,
  });

  factory Eligibility.fromJson(Json j) => Eligibility(
    eligible: j['eligible'] as bool? ?? true,
    daysLeft: j['days_left'] as int? ?? 0,
    waitingDaysTotal: j['waiting_days_total'] as int? ?? 0,
    nextEligibleAt: _date(j['next_eligible_at']),
    lastDonationOn: _date(j['last_donation_on']),
  );

  final bool eligible;
  final int daysLeft;
  final int waitingDaysTotal;
  final DateTime? nextEligibleAt;
  final DateTime? lastDonationOn;
}

class DonorProfile {
  const DonorProfile({
    required this.name,
    required this.gender,
    required this.birthYear,
    required this.bloodType,
    required this.city,
    required this.available,
    required this.radiusKm,
    required this.eligibility,
    required this.donations,
    required this.lives,
    this.lat,
    this.lng,
    this.lastDonationAt,
  });

  factory DonorProfile.fromJson(Json j) => DonorProfile(
    name: j['name'] as String,
    gender: j['gender'] as String,
    birthYear: j['birth_year'] as int,
    bloodType: j['blood_type'] as String,
    city: j['city'] as String,
    available: j['available'] as bool? ?? true,
    radiusKm: j['notify_radius_km'] as int? ?? 15,
    lat: (j['lat'] as num?)?.toDouble(),
    lng: (j['lng'] as num?)?.toDouble(),
    lastDonationAt: _date(j['last_donation_at']),
    eligibility: Eligibility.fromJson((j['eligibility'] as Map).cast<String, dynamic>()),
    donations: (j['stats'] as Map?)?['donations'] as int? ?? 0,
    lives: (j['stats'] as Map?)?['lives'] as int? ?? 0,
  );

  final String name;
  final String gender;
  final int birthYear;
  final String bloodType;
  final String city;
  final bool available;
  final int radiusKm;
  final double? lat;
  final double? lng;
  final DateTime? lastDonationAt;
  final Eligibility eligibility;
  final int donations;
  final int lives;
}

class Hospital {
  const Hospital({required this.id, required this.name, required this.city, required this.phone, this.address, this.lat, this.lng});

  factory Hospital.fromJson(Json j) => Hospital(
    id: j['id'] as int,
    name: j['name'] as String,
    city: j['city'] as String? ?? '',
    phone: j['blood_bank_phone'] as String? ?? '',
    address: j['address'] as String?,
    lat: (j['lat'] as num?)?.toDouble(),
    lng: (j['lng'] as num?)?.toDouble(),
  );

  final int id;
  final String name;
  final String city;
  final String phone;
  final String? address;
  final double? lat;
  final double? lng;
}

class BloodRequestItem {
  const BloodRequestItem({
    required this.id,
    required this.bloodType,
    required this.component,
    required this.urgency,
    required this.unitsRemaining,
    required this.unitsNeeded,
    required this.status,
    required this.expiresAt,
    required this.hospital,
    required this.patientInitials,
    this.department,
    this.distanceKm,
    this.myResponse,
    this.released = false,
    this.canAccept = false,
    this.coming = 0,
  });

  factory BloodRequestItem.fromJson(Json j) => BloodRequestItem(
    id: j['id'] as int,
    bloodType: j['blood_type'] as String,
    component: j['component'] as String,
    urgency: j['urgency'] as String,
    unitsRemaining: j['units_remaining'] as int? ?? 0,
    unitsNeeded: j['units_needed'] as int? ?? 0,
    status: j['status'] as String,
    expiresAt: _date(j['expires_at']) ?? DateTime.now(),
    hospital: Hospital.fromJson((j['hospital'] as Map).cast<String, dynamic>()),
    patientInitials: j['patient_initials'] as String? ?? '',
    department: j['department'] as String?,
    distanceKm: (j['distance_km'] as num?)?.toDouble(),
    myResponse: (j['my_response'] as Map?)?['status'] as String?,
    released: (j['my_response'] as Map?)?['released_at'] != null,
    canAccept: j['can_accept'] as bool? ?? false,
    coming: j['coming'] as int? ?? 0,
  );

  final int id;
  final String bloodType;
  final String component;
  final String urgency;
  final int unitsRemaining;
  final int unitsNeeded;
  final String status;
  final DateTime expiresAt;
  final Hospital hospital;
  final String patientInitials;
  final String? department;
  final double? distanceKm;

  /// accepted | arrived | donated | no_show | declined, or null when not answered.
  final String? myResponse;
  final bool released;
  final bool canAccept;

  /// Other donors who promised to come and were not told to stay home.
  final int coming;

  bool get isOpen => status == 'open';
}

class DonationItem {
  const DonationItem({required this.id, required this.donatedOn, required this.component, required this.hospitalName});

  factory DonationItem.fromJson(Json j) => DonationItem(
    id: j['id'] as int,
    donatedOn: _date(j['donated_on']) ?? DateTime.now(),
    component: j['component'] as String,
    hospitalName: (j['hospital'] as Map?)?['name'] as String? ?? '',
  );

  final int id;
  final DateTime donatedOn;
  final String component;
  final String hospitalName;
}

class NotificationItem {
  const NotificationItem({
    required this.id,
    required this.title,
    required this.body,
    required this.kind,
    this.requestId,
    this.read = false,
    this.createdAt,
  });

  factory NotificationItem.fromJson(Json j) {
    final d = (j['data'] as Map?)?.cast<String, dynamic>() ?? const {};
    return NotificationItem(
      id: j['id'] as String,
      title: d['title'] as String? ?? '',
      body: d['body'] as String? ?? '',
      kind: d['kind'] as String? ?? '',
      requestId: d['request_id'] as int?,
      read: j['read_at'] != null,
      createdAt: _date(j['created_at']),
    );
  }

  final String id;
  final String title;
  final String body;
  final String kind;
  final int? requestId;
  final bool read;
  final DateTime? createdAt;
}
