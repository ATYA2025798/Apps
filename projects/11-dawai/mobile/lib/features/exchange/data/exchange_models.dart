class Offer {
  const Offer({
    required this.id,
    required this.mine,
    required this.pharmacy,
    required this.medicine,
    required this.batchNo,
    required this.expiryDate,
    required this.quantity,
    required this.priceMinor,
    required this.reason,
    required this.status,
    this.district,
    this.phone,
    this.distanceKm,
    this.pendingRequests,
  });

  factory Offer.fromJson(Map<String, dynamic> j) {
    final ph = (j['pharmacy'] as Map?)?.cast<String, dynamic>() ?? const {};
    final med = (j['medicine'] as Map?)?.cast<String, dynamic>();
    return Offer(
      id: j['id'] as int,
      mine: j['mine'] as bool? ?? false,
      pharmacy: ph['name'] as String? ?? '-',
      district: ph['district'] as String?,
      phone: ph['phone'] as String?,
      medicine: med == null ? '-' : '${med['name_ar']} ${med['strength']}',
      batchNo: j['batch_no'] as String? ?? '-',
      expiryDate: j['expiry_date'] as String? ?? '',
      quantity: j['quantity'] as int,
      priceMinor: j['price_minor'] as int,
      reason: j['reason'] as String,
      status: j['status'] as String,
      distanceKm: (j['distance_km'] as num?)?.toDouble(),
      pendingRequests: j['pending_requests'] as int?,
    );
  }

  final int id;
  final bool mine;
  final String pharmacy;
  final String? district;
  final String? phone;
  final String medicine;
  final String batchNo;
  final String expiryDate;
  final int quantity;
  final int priceMinor;
  final String reason;
  final String status;
  final double? distanceKm;
  final int? pendingRequests;
}

class Transfer {
  const Transfer({
    required this.id,
    required this.direction,
    required this.fromPharmacy,
    required this.toPharmacy,
    required this.medicine,
    required this.batchNo,
    required this.expiryDate,
    required this.quantity,
    required this.status,
    this.priceMinor,
    this.otherPhone,
  });

  factory Transfer.fromJson(Map<String, dynamic> j) {
    final out = j['direction'] == 'outgoing';
    final from = (j['from_pharmacy'] as Map?)?.cast<String, dynamic>() ?? const {};
    final to = (j['to_pharmacy'] as Map?)?.cast<String, dynamic>() ?? const {};
    return Transfer(
      id: j['id'] as int,
      direction: j['direction'] as String,
      fromPharmacy: from['name'] as String? ?? '-',
      toPharmacy: to['name'] as String? ?? '-',
      otherPhone: (out ? to : from)['phone'] as String?,
      medicine: j['medicine'] as String? ?? '-',
      batchNo: j['batch_no'] as String? ?? '-',
      expiryDate: j['expiry_date'] as String? ?? '',
      quantity: j['quantity'] as int,
      priceMinor: j['price_minor'] as int?,
      status: j['status'] as String,
    );
  }

  final int id;

  /// outgoing = I am the seller (accept / reject / ship); incoming = I am the buyer (receive / cancel).
  final String direction;
  final String fromPharmacy;
  final String toPharmacy;
  final String? otherPhone;
  final String medicine;
  final String batchNo;
  final String expiryDate;
  final int quantity;
  final int? priceMinor;
  final String status;

  bool get outgoing => direction == 'outgoing';

  /// The life-cycle steps available to me now.
  List<String> get actions => switch ((outgoing, status)) {
    (true, 'requested') => ['accept', 'reject'],
    (true, 'accepted') => ['ship'],
    (false, 'requested') => ['cancel'],
    (false, 'accepted') => ['cancel'],
    (false, 'shipped') => ['receive'],
    _ => const [],
  };
}
