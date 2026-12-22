/// Plain models parsed from the Academia API (see backend API resources).
library;

import '../../../core/network/cached_api.dart' show Json;

export '../../../core/network/cached_api.dart' show Json;

double? _d(Object? v) => v == null ? null : (v as num).toDouble();

/// "60000" minor units + "ILS" → "600.00 ₪" (same format as the dashboard).
String formatMoney(int minor, String currency) {
  final symbol = switch (currency) {
    'ILS' => '₪',
    'USD' => r'$',
    'JOD' => 'JD',
    _ => currency,
  };
  final major = (minor / 100).toStringAsFixed(2);
  return '$major $symbol';
}

class GroupInfo {
  const GroupInfo({
    required this.id,
    required this.code,
    required this.courseTitle,
    required this.startDate,
    required this.endDate,
    required this.days,
    required this.startTime,
    required this.endTime,
    required this.status,
    required this.statusLabel,
    this.trainerName,
    this.roomName,
    this.studentsCount,
    this.sessionsCount,
    this.heldSessionsCount,
    this.nextSession,
  });

  factory GroupInfo.fromJson(Json j) => GroupInfo(
    id: j['id'] as int,
    code: j['code'] as String,
    courseTitle: (j['course'] as Map?)?['title'] as String? ?? '',
    trainerName: (j['trainer'] as Map?)?['name'] as String?,
    roomName: (j['room'] as Map?)?['name'] as String?,
    startDate: j['start_date'] as String,
    endDate: j['end_date'] as String,
    days: (j['days'] as List? ?? const []).map((e) => e as int).toList(),
    startTime: j['start_time'] as String,
    endTime: j['end_time'] as String,
    status: j['status'] as String,
    statusLabel: j['status_label'] as String? ?? j['status'] as String,
    studentsCount: j['students_count'] as int?,
    sessionsCount: j['sessions_count'] as int?,
    heldSessionsCount: j['held_sessions_count'] as int?,
    nextSession: j['next_session'] is Map ? Session.fromJson(j['next_session'] as Json) : null,
  );

  final int id;
  final String code;
  final String courseTitle;
  final String? trainerName;
  final String? roomName;
  final String startDate;
  final String endDate;
  final List<int> days;
  final String startTime;
  final String endTime;
  final String status;
  final String statusLabel;
  final int? studentsCount;
  final int? sessionsCount;
  final int? heldSessionsCount;
  final Session? nextSession;
}

class Session {
  const Session({
    required this.id,
    required this.groupId,
    required this.number,
    required this.date,
    required this.startTime,
    required this.endTime,
    required this.startsAt,
    required this.status,
    required this.statusLabel,
    this.topic,
    this.courseTitle,
    this.groupCode,
    this.room,
    this.trainer,
    this.presentCount,
    this.myStatus,
    this.myStatusLabel,
  });

  factory Session.fromJson(Json j) {
    final g = j['group'] as Map?;
    final mine = j['my_attendance'] as Map?;
    return Session(
      id: j['id'] as int,
      groupId: j['group_id'] as int,
      number: j['number'] as int,
      date: j['date'] as String,
      startTime: j['start_time'] as String,
      endTime: j['end_time'] as String,
      startsAt: DateTime.parse(j['starts_at'] as String),
      topic: j['topic'] as String?,
      status: j['status'] as String,
      statusLabel: j['status_label'] as String? ?? j['status'] as String,
      courseTitle: g?['course_title'] as String?,
      groupCode: g?['code'] as String?,
      room: g?['room'] as String?,
      trainer: g?['trainer'] as String?,
      presentCount: j['present_count'] as int?,
      myStatus: mine?['status'] as String?,
      myStatusLabel: mine?['status_label'] as String?,
    );
  }

  final int id;
  final int groupId;
  final int number;
  final String date;
  final String startTime;
  final String endTime;
  final DateTime startsAt;
  final String? topic;
  final String status;
  final String statusLabel;
  final String? courseTitle;
  final String? groupCode;
  final String? room;
  final String? trainer;
  final int? presentCount;
  final String? myStatus;
  final String? myStatusLabel;

  bool get isOpen => status == 'open';
  bool get isScheduled => status == 'scheduled';
  bool get isClosed => status == 'closed';
}

class Enrollment {
  const Enrollment({
    required this.id,
    required this.status,
    required this.statusLabel,
    required this.group,
    required this.courseTitle,
    required this.durationHours,
    required this.priceMinor,
    required this.paidMinor,
    required this.balanceMinor,
    required this.currency,
    required this.heldSessions,
    required this.attendedSessions,
    required this.attendancePct,
    required this.gradePct,
    required this.minAttendancePct,
    required this.minGradePct,
    required this.eligible,
    required this.blockers,
    required this.hasCertificate,
  });

  factory Enrollment.fromJson(Json j) => Enrollment(
    id: j['id'] as int,
    status: j['status'] as String,
    statusLabel: j['status_label'] as String? ?? j['status'] as String,
    group: GroupInfo.fromJson(j['group'] as Json),
    courseTitle: (j['course'] as Map)['title'] as String,
    durationHours: (j['course'] as Map)['duration_hours'] as int,
    priceMinor: j['price_minor'] as int,
    paidMinor: j['paid_minor'] as int,
    balanceMinor: j['balance_minor'] as int,
    currency: j['currency'] as String,
    heldSessions: j['held_sessions'] as int,
    attendedSessions: j['attended_sessions'] as int,
    attendancePct: _d(j['attendance_pct']) ?? 0,
    gradePct: _d(j['grade_pct']),
    minAttendancePct: j['min_attendance_pct'] as int,
    minGradePct: j['min_grade_pct'] as int,
    eligible: j['certificate_eligible'] as bool? ?? false,
    blockers: (j['certificate_blockers'] as List? ?? const []).map((e) => e.toString()).toList(),
    hasCertificate: j['has_certificate'] as bool? ?? false,
  );

  final int id;
  final String status;
  final String statusLabel;
  final GroupInfo group;
  final String courseTitle;
  final int durationHours;
  final int priceMinor;
  final int paidMinor;
  final int balanceMinor;
  final String currency;
  final int heldSessions;
  final int attendedSessions;
  final double attendancePct;
  final double? gradePct;
  final int minAttendancePct;
  final int minGradePct;
  final bool eligible;
  final List<String> blockers;
  final bool hasCertificate;

  bool get attendanceOk => attendancePct >= minAttendancePct;
  bool get gradeOk => gradePct == null || gradePct! >= minGradePct;
}

class Installment {
  const Installment({
    required this.id,
    required this.sequence,
    required this.amountMinor,
    required this.currency,
    required this.amountLabel,
    required this.dueDate,
    required this.state,
    required this.stateLabel,
    this.courseTitle,
    this.paidAt,
    this.receiptNo,
    this.methodLabel,
  });

  factory Installment.fromJson(Json j) => Installment(
    id: j['id'] as int,
    sequence: j['sequence'] as int,
    amountMinor: j['amount_minor'] as int,
    currency: j['currency'] as String,
    amountLabel: j['amount_label'] as String,
    dueDate: j['due_date'] as String,
    state: j['state'] as String,
    stateLabel: j['state_label'] as String? ?? j['state'] as String,
    courseTitle: j['course_title'] as String?,
    paidAt: j['paid_at'] == null ? null : DateTime.parse(j['paid_at'] as String),
    receiptNo: j['receipt_no'] as String?,
    methodLabel: j['payment_method_label'] as String?,
  );

  final int id;
  final int sequence;
  final int amountMinor;
  final String currency;
  final String amountLabel;
  final String dueDate;
  final String state; // paid | upcoming | due_soon | overdue
  final String stateLabel;
  final String? courseTitle;
  final DateTime? paidAt;
  final String? receiptNo;
  final String? methodLabel;

  bool get isPaid => state == 'paid';
}

/// Sum of unpaid installments per currency, e.g. {"ILS": 30000}.
Map<String, int> unpaidTotals(List<Installment> items) {
  final out = <String, int>{};
  for (final i in items.where((i) => !i.isPaid)) {
    out[i.currency] = (out[i.currency] ?? 0) + i.amountMinor;
  }
  return out;
}

class Certificate {
  const Certificate({
    required this.id,
    required this.serial,
    required this.courseTitle,
    required this.durationHours,
    required this.issuedAt,
    required this.revoked,
    required this.verifyUrl,
    required this.pdfUrl,
    this.attendancePct,
    this.gradePct,
  });

  factory Certificate.fromJson(Json j) => Certificate(
    id: j['id'] as int,
    serial: j['serial'] as String,
    courseTitle: j['course_title'] as String,
    durationHours: j['duration_hours'] as int,
    issuedAt: DateTime.parse(j['issued_at'] as String),
    revoked: j['revoked'] as bool,
    verifyUrl: j['verify_url'] as String,
    pdfUrl: j['pdf_url'] as String,
    attendancePct: _d(j['attendance_pct']),
    gradePct: _d(j['grade_pct']),
  );

  final int id;
  final String serial;
  final String courseTitle;
  final int durationHours;
  final DateTime issuedAt;
  final bool revoked;
  final String verifyUrl;
  final String pdfUrl;
  final double? attendancePct;
  final double? gradePct;

  /// The secret part of the public link; the tiles on the paper are laid out from it.
  String get token => Uri.parse(verifyUrl).pathSegments.lastOrNull ?? serial;
}

class Course {
  const Course({
    required this.id,
    required this.title,
    required this.slug,
    required this.durationHours,
    required this.priceLabel,
    required this.openGroups,
    this.description,
    this.category,
  });

  factory Course.fromJson(Json j) => Course(
    id: j['id'] as int,
    title: j['title'] as String,
    slug: j['slug'] as String,
    description: j['description'] as String?,
    category: j['category'] as String?,
    durationHours: j['duration_hours'] as int,
    priceLabel: j['price_label'] as String,
    openGroups: (j['open_groups'] as List? ?? const []).map((g) => GroupInfo.fromJson(g as Json)).toList(),
  );

  final int id;
  final String title;
  final String slug;
  final String? description;
  final String? category;
  final int durationHours;
  final String priceLabel;
  final List<GroupInfo> openGroups;
}

class ScanResult {
  const ScanResult({required this.message, required this.alreadyRecorded, required this.status, this.courseTitle});

  factory ScanResult.fromJson(Json j) => ScanResult(
    message: j['message'] as String,
    alreadyRecorded: j['already_recorded'] as bool? ?? false,
    status: (j['attendance'] as Map)['status'] as String,
    courseTitle: ((j['session'] as Map?)?['group'] as Map?)?['course_title'] as String?,
  );

  final String message;
  final bool alreadyRecorded;
  final String status;
  final String? courseTitle;
}

/// Attendance payloads are `ACA1.<session>.<exp>.<nonce>.<sig>` (backend QrToken). Anything else is rejected
/// on the device before calling the server (e.g. a shop's QR code).
bool looksLikeAttendanceQr(String raw) {
  final parts = raw.trim().split('.');
  return parts.length == 5 && parts[0] == 'ACA1' && int.tryParse(parts[1]) != null && int.tryParse(parts[2]) != null;
}
