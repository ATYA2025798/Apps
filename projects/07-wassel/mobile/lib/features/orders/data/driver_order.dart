typedef Json = Map<String, dynamic>;

/// Order statuses (same values as the API).
enum OrderStatus {
  newOrder('new'),
  assigned('assigned'),
  pickedUp('picked_up'),
  onTheWay('on_the_way'),
  delivered('delivered'),
  failed('failed'),
  returned('returned');

  const OrderStatus(this.value);

  final String value;

  static OrderStatus from(String v) => values.firstWhere((s) => s.value == v, orElse: () => OrderStatus.newOrder);

  bool get isActive => this == assigned || this == pickedUp || this == onTheWay;

  /// The single "forward" step the driver can take from here (failure is offered separately).
  OrderStatus? get nextStep => switch (this) {
    assigned => pickedUp,
    pickedUp => onTheWay,
    onTheWay => delivered,
    _ => null,
  };

  bool get canFail => isActive;
}

const failureReasons = ['no_answer', 'wrong_address', 'refused', 'postponed', 'not_enough_cash', 'other'];

/// An order as the driver app sees it (GET /driver/orders). Amounts are integer agorot.
class DriverOrder {
  DriverOrder(this.json);

  factory DriverOrder.fromJson(Json j) => DriverOrder(j);

  final Json json;

  int get id => json['id'] as int;
  String get number => json['number'] as String;
  OrderStatus get status => OrderStatus.from(json['status'] as String);
  String get statusLabel => json['status_label'] as String? ?? status.value;
  int get codAmount => json['cod_amount'] as int? ?? 0;
  int get deliveryFee => json['delivery_fee'] as int? ?? 0;
  String get feePayer => json['fee_payer'] as String? ?? 'customer';
  int get amountToCollect => json['amount_to_collect'] as int? ?? 0;
  int? get collectedAmount => json['collected_amount'] as int?;
  int get attempts => json['attempts'] as int? ?? 0;
  String? get notes => json['notes'] as String?;
  String? get failureReasonLabel => json['failure_reason_label'] as String?;

  Json get _merchant => (json['merchant'] as Map?)?.cast<String, dynamic>() ?? const {};
  Json get _customer => (json['customer'] as Map?)?.cast<String, dynamic>() ?? const {};
  Json get _address => (json['address'] as Map?)?.cast<String, dynamic>() ?? const {};

  String get merchantName => _merchant['name'] as String? ?? '';
  String? get merchantPhone => _merchant['phone'] as String?;
  String? get pickupAddress => _merchant['pickup_address'] as String?;
  String get customerName => _customer['name'] as String? ?? '';
  String? get customerPhone => _customer['phone'] as String?;
  String get addressDescription => _address['description'] as String? ?? '';
  String get zone => _address['zone'] as String? ?? '';
  double? get lat => (_address['lat'] as num?)?.toDouble();
  double? get lng => (_address['lng'] as num?)?.toDouble();
  String? get mapsUrl => _address['maps_url'] as String?;
  bool get hasPin => lat != null && lng != null;

  List<Json> get events => ((json['events'] as List?) ?? const []).cast<Map>().map((e) => e.cast<String, dynamic>()).toList();

  DateTime? get updatedAt => DateTime.tryParse(json['updated_at'] as String? ?? '');

  /// Optimistic local copy after the driver acted offline (the server answer replaces it after sync).
  DriverOrder withStatus(OrderStatus s, {String? label, int? collected}) {
    final next = s.nextStep;
    return DriverOrder({
      ...json,
      'status': s.value,
      'status_label': label ?? s.value,
      'next_statuses': [?next?.value, if (s.canFail) 'failed'],
      'collected_amount': ?collected,
      'pending': true,
    });
  }

  /// True while a local change for this order has not reached the server yet.
  bool get pending => json['pending'] == true;
}

/// "12.50 ₪" — Western digits for money (easier to compare with cash).
String money(int agorot) {
  final neg = agorot < 0;
  final a = agorot.abs();
  final whole = (a ~/ 100).toString().replaceAllMapped(RegExp(r'\B(?=(\d{3})+(?!\d))'), (_) => ',');
  final frac = (a % 100).toString().padLeft(2, '0');
  return '${neg ? '-' : ''}$whole.$frac ₪';
}

/// Shekels typed by the driver ("55" or "55.5" or Arabic digits) → agorot.
int? parseShekels(String input) {
  const ar = '٠١٢٣٤٥٦٧٨٩';
  final b = StringBuffer();
  for (final ch in input.trim().split('')) {
    final i = ar.indexOf(ch);
    b.write(i >= 0 ? '$i' : (ch == '٫' || ch == ',' ? '.' : ch));
  }
  final v = double.tryParse(b.toString());
  if (v == null || v < 0) return null;
  return (v * 100).round();
}
