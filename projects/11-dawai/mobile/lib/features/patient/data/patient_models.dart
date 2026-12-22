/// Public search result. Deliberately has no quantity or price — the API never sends them.
class MedicineHit {
  const MedicineHit({
    required this.id,
    required this.nameAr,
    required this.nameEn,
    required this.strength,
    required this.form,
    required this.formLabel,
    this.ingredientId,
    this.ingredient,
    this.ingredientAr,
    this.packSize,
    this.prescriptionOnly = false,
    this.isChronic = false,
    this.pharmaciesCount,
    this.sameForm,
  });

  factory MedicineHit.fromJson(Map<String, dynamic> j) {
    final ing = (j['active_ingredient'] as Map?)?.cast<String, dynamic>() ?? const {};
    return MedicineHit(
      id: j['id'] as int,
      nameAr: j['name_ar'] as String,
      nameEn: j['name_en'] as String,
      strength: j['strength'] as String,
      form: j['form'] as String,
      formLabel: j['form_label'] as String? ?? j['form'] as String,
      ingredientId: ing['id'] as int?,
      ingredient: ing['name'] as String?,
      ingredientAr: ing['name_ar'] as String?,
      packSize: j['pack_size'] as String?,
      prescriptionOnly: j['prescription_only'] as bool? ?? false,
      isChronic: j['is_chronic'] as bool? ?? false,
      pharmaciesCount: j['pharmacies_count'] as int?,
      sameForm: j['same_form'] as bool?,
    );
  }

  final int id;
  final String nameAr;
  final String nameEn;
  final String strength;
  final String form;
  final String formLabel;
  final int? ingredientId;
  final String? ingredient;
  final String? ingredientAr;
  final String? packSize;
  final bool prescriptionOnly;
  final bool isChronic;
  final int? pharmaciesCount;
  final bool? sameForm;

  String title(String lang) => '${lang == 'ar' ? nameAr : nameEn} $strength';
  String? ingredientName(String lang) => lang == 'ar' ? (ingredientAr ?? ingredient) : (ingredient ?? ingredientAr);
}

enum Availability { available, limited, none }

/// A pharmacy that has the medicine, with an indicator only.
class PharmacyHit {
  const PharmacyHit({
    required this.id,
    required this.name,
    required this.availability,
    this.district,
    this.address,
    this.phone,
    this.lat,
    this.lng,
    this.workingHours,
    this.nightShift = false,
    this.distanceKm,
  });

  factory PharmacyHit.fromJson(Map<String, dynamic> j) => PharmacyHit(
    id: j['id'] as int,
    name: j['name'] as String,
    availability: Availability.values.asNameMap()[j['availability']] ?? Availability.none,
    district: j['district'] as String?,
    address: j['address'] as String?,
    phone: j['phone'] as String?,
    lat: (j['lat'] as num?)?.toDouble(),
    lng: (j['lng'] as num?)?.toDouble(),
    workingHours: j['working_hours'] as String?,
    nightShift: j['night_shift'] as bool? ?? false,
    distanceKm: (j['distance_km'] as num?)?.toDouble(),
  );

  final int id;
  final String name;
  final Availability availability;
  final String? district;
  final String? address;
  final String? phone;
  final double? lat;
  final double? lng;
  final String? workingHours;
  final bool nightShift;
  final double? distanceKm;
}

class AlertItem {
  const AlertItem({
    required this.id,
    required this.active,
    this.medicine,
    this.ingredient,
    this.district,
    this.radiusKm,
    this.notifiedAt,
    this.pharmacy,
    this.pharmacyPhone,
  });

  factory AlertItem.fromJson(Map<String, dynamic> j) => AlertItem(
    id: j['id'] as int,
    active: j['active'] as bool? ?? true,
    medicine: (j['medicine'] as Map?)?['name'] as String?,
    ingredient: (j['active_ingredient'] as Map?)?['name'] as String?,
    district: j['district'] as String?,
    radiusKm: j['radius_km'] as int?,
    notifiedAt: DateTime.tryParse(j['notified_at'] as String? ?? ''),
    pharmacy: (j['notified_pharmacy'] as Map?)?['name'] as String?,
    pharmacyPhone: (j['notified_pharmacy'] as Map?)?['phone'] as String?,
  );

  final int id;
  final bool active;
  final String? medicine;
  final String? ingredient;
  final String? district;
  final int? radiusKm;
  final DateTime? notifiedAt;
  final String? pharmacy;
  final String? pharmacyPhone;

  String get target => medicine ?? ingredient ?? '-';
}

class InboxItem {
  const InboxItem({
    required this.id,
    required this.title,
    required this.body,
    required this.read,
    required this.kind,
    this.createdAt,
    this.phone,
  });

  factory InboxItem.fromJson(Map<String, dynamic> j) {
    final d = (j['data'] as Map?)?.cast<String, dynamic>() ?? const {};
    return InboxItem(
      id: j['id'] as String,
      title: d['title'] as String? ?? '',
      body: d['body'] as String? ?? '',
      kind: d['kind'] as String? ?? '',
      phone: d['phone'] as String?,
      read: j['read'] as bool? ?? false,
      createdAt: DateTime.tryParse(j['created_at'] as String? ?? ''),
    );
  }

  final String id;
  final String title;
  final String body;
  final String kind;
  final String? phone;
  final bool read;
  final DateTime? createdAt;
}
