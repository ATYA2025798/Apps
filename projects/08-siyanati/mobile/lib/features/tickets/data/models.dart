import 'package:material_ui/material_ui.dart';

import '../../../core/network/cached_api.dart' show Json;
import '../../../core/theme/app_tokens.dart';

export '../../../core/network/cached_api.dart' show Json;

/// Money arrives as integer agorot (1 ₪ = 100).
String formatMoney(int? minor, [String currency = 'ILS']) {
  if (minor == null) return '—';
  final symbol = switch (currency) {
    'USD' => r'$',
    'JOD' => 'JD',
    _ => '₪',
  };
  final whole = minor % 100 == 0;
  final v = whole ? (minor ~/ 100).toString() : (minor / 100).toStringAsFixed(2);
  return '$v $symbol';
}

/// "12.5" typed by the technician → 1250 agorot. Accepts Arabic-Indic digits and a comma.
int? parseMoney(String input) {
  const ar = '٠١٢٣٤٥٦٧٨٩';
  final b = StringBuffer();
  for (final ch in input.trim().split('')) {
    final i = ar.indexOf(ch);
    b.write(i >= 0 ? '$i' : (ch == ',' || ch == '٫' ? '.' : ch));
  }
  final v = double.tryParse(b.toString());
  if (v == null || v < 0) return null;
  return (v * 100).round();
}

/// The receipt QR holds the tracking URL (…/s/{token}); older stickers may hold the bare token.
String? extractTrackingToken(String raw) {
  final m = RegExp(r'/s/([A-Za-z0-9]{32})(?:[/?#]|$)').firstMatch(raw.trim());
  if (m != null) return m.group(1);
  final t = raw.trim();
  return RegExp(r'^[A-Za-z0-9]{32}$').hasMatch(t) ? t : null;
}

DateTime? _date(Object? v) => v == null ? null : DateTime.tryParse(v.toString())?.toLocal();

class Labeled {
  const Labeled(this.value, this.label, [this.colorHex]);

  factory Labeled.fromJson(Json j) => Labeled(j['value'].toString(), (j['label'] ?? j['value']).toString(), j['color'] as String?);

  final String value;
  final String label;
  final String? colorHex;

  Color get color {
    final h = colorHex;
    if (h != null && RegExp(r'^#[0-9A-Fa-f]{6}$').hasMatch(h)) return Color(int.parse('FF${h.substring(1)}', radix: 16));
    return AppTokens.ticketStatus[value] ?? AppTokens.muted;
  }
}

class Device {
  const Device({required this.brand, required this.model, this.type = 'phone', this.typeLabel, this.color, this.imei, this.serial});

  factory Device.fromJson(Json j) => Device(
    brand: j['brand'] as String? ?? '',
    model: j['model'] as String? ?? '',
    type: j['type'] as String? ?? 'phone',
    typeLabel: j['type_label'] as String?,
    color: j['color'] as String?,
    imei: j['imei'] as String?,
    serial: j['serial'] as String?,
  );

  final String brand;
  final String model;
  final String type;
  final String? typeLabel;
  final String? color;
  final String? imei;
  final String? serial;

  String get title => '$brand $model'.trim();
}

/// One row of "my tickets".
class TicketSummary {
  const TicketSummary({
    required this.id,
    required this.number,
    required this.status,
    required this.priority,
    required this.problem,
    required this.device,
    required this.customerName,
    this.dueAt,
    this.isOverdue = false,
    this.underWarranty = false,
    this.hasLockCode = false,
    this.lockType,
    this.updatedAt,
  });

  factory TicketSummary.fromJson(Json j) => TicketSummary(
    id: j['id'] as int,
    number: j['number'] as String,
    status: Labeled.fromJson(j['status'] as Json),
    priority: Labeled.fromJson(j['priority'] as Json),
    problem: j['problem'] as String? ?? '',
    device: Device.fromJson(j['device'] as Json),
    customerName: (j['customer'] as Json?)?['name'] as String? ?? '',
    dueAt: _date(j['due_at']),
    isOverdue: j['is_overdue'] == true,
    underWarranty: j['under_warranty'] == true,
    hasLockCode: j['has_lock_code'] == true,
    lockType: j['lock_type'] is Json ? Labeled.fromJson(j['lock_type'] as Json) : null,
    updatedAt: _date(j['updated_at']),
  );

  final int id;
  final String number;
  final Labeled status;
  final Labeled priority;
  final String problem;
  final Device device;
  final String customerName;
  final DateTime? dueAt;
  final bool isOverdue;
  final bool underWarranty;
  final bool hasLockCode;
  final Labeled? lockType;
  final DateTime? updatedAt;

  /// 0 = urgent … 3 = low (the server already sorts; used for grouping).
  int get priorityRank => switch (priority.value) {
    'urgent' => 0,
    'high' => 1,
    'normal' => 2,
    _ => 3,
  };
}

class CheckItem {
  const CheckItem(this.item, this.label, this.result, this.resultLabel);

  factory CheckItem.fromJson(Json j) => CheckItem(
    j['item'] as String,
    j['label'] as String? ?? '',
    j['result'] as String? ?? 'not_checked',
    j['result_label'] as String? ?? '',
  );

  final String item;
  final String label;
  final String result;
  final String resultLabel;
}

class Photo {
  const Photo({required this.id, required this.stage, required this.stageLabel, required this.url, this.caption});

  factory Photo.fromJson(Json j) => Photo(
    id: j['id'] as int,
    stage: j['stage'] as String,
    stageLabel: j['stage_label'] as String? ?? j['stage'] as String,
    url: j['url'] as String,
    caption: j['caption'] as String?,
  );

  final int id;
  final String stage;
  final String stageLabel;
  final String url;
  final String? caption;
}

class PartLine {
  const PartLine({required this.id, required this.name, required this.quantity, required this.unitPrice, required this.total});

  factory PartLine.fromJson(Json j) => PartLine(
    id: j['id'] as int,
    name: (j['part'] as Json?)?['name'] as String? ?? '',
    quantity: j['quantity'] as int,
    unitPrice: j['unit_price'] as int,
    total: j['total'] as int,
  );

  final int id;
  final String name;
  final int quantity;
  final int unitPrice;
  final int total;
}

class QuoteLine {
  const QuoteLine(this.description, this.qty, this.unitPrice);

  factory QuoteLine.fromJson(Json j) => QuoteLine(j['description'] as String, (j['qty'] as num).toInt(), (j['unit_price'] as num).toInt());

  final String description;
  final int qty;
  final int unitPrice;

  Json toJson() => {'description': description, 'qty': qty, 'unit_price': unitPrice};
}

class Quote {
  const Quote({
    required this.id,
    required this.status,
    required this.statusLabel,
    required this.items,
    required this.total,
    this.note,
    this.decidedAt,
  });

  factory Quote.fromJson(Json j) => Quote(
    id: j['id'] as int,
    status: j['status'] as String,
    statusLabel: j['status_label'] as String? ?? '',
    items: (j['items'] as List? ?? const []).map((e) => QuoteLine.fromJson(e as Json)).toList(),
    total: j['total'] as int,
    note: j['note'] as String?,
    decidedAt: _date(j['decided_at']),
  );

  final int id;
  final String status;
  final String statusLabel;
  final List<QuoteLine> items;
  final int total;
  final String? note;
  final DateTime? decidedAt;
}

class TicketEvent {
  const TicketEvent({required this.status, this.note, this.isPublic = true, this.by, this.actor, this.at});

  factory TicketEvent.fromJson(Json j) => TicketEvent(
    status: Labeled(j['status'] as String, j['status_label'] as String? ?? ''),
    note: j['note'] as String?,
    isPublic: j['is_public'] != false,
    by: j['by'] as String?,
    actor: j['actor'] as String?,
    at: _date(j['at']),
  );

  final Labeled status;
  final String? note;
  final bool isPublic;
  final String? by;
  final String? actor;
  final DateTime? at;
}

class TicketDetail {
  const TicketDetail({
    required this.summary,
    required this.intakeCheck,
    required this.accessories,
    required this.allowedNext,
    required this.photos,
    required this.parts,
    required this.events,
    this.intakeNotes,
    this.estimate,
    this.deposit = 0,
    this.currency = 'ILS',
    this.quote,
    this.trackingUrl,
    this.whatsappUrl,
  });

  factory TicketDetail.fromJson(Json j) => TicketDetail(
    summary: TicketSummary.fromJson(j),
    intakeCheck: (j['intake_check'] as List? ?? const []).map((e) => CheckItem.fromJson(e as Json)).toList(),
    accessories: (j['accessories'] as List? ?? const []).map((e) => e.toString()).toList(),
    intakeNotes: j['intake_notes'] as String?,
    estimate: j['estimate'] as int?,
    deposit: j['deposit'] as int? ?? 0,
    currency: j['currency'] as String? ?? 'ILS',
    allowedNext: (j['allowed_next'] as List? ?? const []).map((e) => Labeled.fromJson(e as Json)).toList(),
    photos: (j['photos'] as List? ?? const []).map((e) => Photo.fromJson(e as Json)).toList(),
    parts: (j['parts'] as List? ?? const []).map((e) => PartLine.fromJson(e as Json)).toList(),
    quote: j['quote'] is Json ? Quote.fromJson(j['quote'] as Json) : null,
    events: (j['events'] as List? ?? const []).map((e) => TicketEvent.fromJson(e as Json)).toList(),
    trackingUrl: j['tracking_url'] as String?,
    whatsappUrl: j['whatsapp_url'] as String?,
  );

  final TicketSummary summary;
  final List<CheckItem> intakeCheck;
  final List<String> accessories;
  final String? intakeNotes;
  final int? estimate;
  final int deposit;
  final String currency;
  final List<Labeled> allowedNext;
  final List<Photo> photos;
  final List<PartLine> parts;
  final Quote? quote;
  final List<TicketEvent> events;
  final String? trackingUrl;

  /// Ready message while the customer must act (approve, or come and collect).
  final String? whatsappUrl;

  int get partsTotal => parts.fold(0, (s, p) => s + p.total);

  /// A quote can be sent while diagnosing (or revised while waiting for the customer).
  bool get canQuote => summary.status.value == 'diagnosing' || summary.status.value == 'waiting_approval';

  bool get isOpen => summary.status.value != 'delivered';
}

class SparePart {
  const SparePart({
    required this.id,
    required this.name,
    required this.sellPrice,
    required this.quantity,
    this.compatibleModels = const [],
    this.isLow = false,
  });

  factory SparePart.fromJson(Json j) => SparePart(
    id: j['id'] as int,
    name: j['name'] as String,
    sellPrice: j['sell_price'] as int,
    quantity: j['quantity'] as int,
    compatibleModels: (j['compatible_models'] as List? ?? const []).map((e) => e.toString()).toList(),
    isLow: j['is_low'] == true,
  );

  final int id;
  final String name;
  final int sellPrice;
  final int quantity;
  final List<String> compatibleModels;
  final bool isLow;
}
