class Clinic {
  const Clinic({required this.id, required this.name, this.address, this.workingHours});

  factory Clinic.fromJson(Map<String, dynamic> j) =>
      Clinic(id: j['id'] as int, name: j['name'] as String, address: j['address'] as String?, workingHours: j['working_hours'] as String?);

  final int id;
  final String name;
  final String? address;
  final String? workingHours;
}

class Doctor {
  const Doctor({required this.id, required this.name, this.specialty, required this.fee, required this.currency, this.room});

  factory Doctor.fromJson(Map<String, dynamic> j) => Doctor(
    id: j['id'] as int,
    name: j['name'] as String,
    specialty: j['specialty'] as String?,
    fee: (j['fee'] as num?)?.toInt() ?? 0,
    currency: (j['currency'] as String?) ?? 'ILS',
    room: j['room'] as String?,
  );

  final int id;
  final String name;
  final String? specialty;

  /// Minor units (agorot).
  final int fee;
  final String currency;
  final String? room;

  String get feeLabel => '${(fee / 100).toStringAsFixed(fee % 100 == 0 ? 0 : 2)} ${currency == 'ILS' ? '₪' : currency}';
}

class Slot {
  const Slot(this.time, this.available);

  factory Slot.fromJson(Map<String, dynamic> j) => Slot(j['time'] as String, j['available'] == true);

  final String time;
  final bool available;
}

class Appointment {
  const Appointment({
    required this.id,
    required this.date,
    required this.time,
    required this.status,
    required this.statusLabel,
    required this.doctorName,
    this.clinicName,
    this.clinicPhone,
    this.notice,
    this.room,
    this.canCancel = false,
    this.ticketNumber,
    this.code,
  });

  factory Appointment.fromJson(Map<String, dynamic> j) => Appointment(
    id: j['id'] as int,
    date: j['date'] as String,
    time: j['time'] as String,
    status: j['status'] as String,
    statusLabel: (j['status_label'] as String?) ?? j['status'] as String,
    doctorName: ((j['doctor'] as Map?)?['name'] as String?) ?? '',
    room: (j['doctor'] as Map?)?['room'] as String?,
    clinicName: (j['clinic'] as Map?)?['name'] as String?,
    clinicPhone: (j['clinic'] as Map?)?['phone'] as String?,
    notice: j['notice'] as String?,
    canCancel: j['can_cancel'] == true,
    ticketNumber: (j['ticket_number'] as num?)?.toInt(),
    code: j['code'] as String?,
  );

  final int id;
  final String date;
  final String time;
  final String status;
  final String statusLabel;
  final String doctorName;
  final String? clinicName;
  final String? clinicPhone;

  /// The doctor's day changed after the booking (day off, late start…).
  final String? notice;
  final String? room;
  final bool canCancel;
  final int? ticketNumber;
  final String? code;
}
