import '../../academy/data/models.dart';

class QrFrame {
  const QrFrame({
    required this.payload,
    required this.expiresAt,
    required this.rotateSeconds,
    required this.ttlSeconds,
    required this.presentCount,
    required this.enrolledCount,
  });

  factory QrFrame.fromJson(Json j) => QrFrame(
    payload: j['payload'] as String,
    expiresAt: DateTime.parse(j['expires_at'] as String),
    rotateSeconds: j['rotate_seconds'] as int? ?? 30,
    ttlSeconds: j['ttl_seconds'] as int? ?? 45,
    presentCount: j['present_count'] as int? ?? 0,
    enrolledCount: j['enrolled_count'] as int? ?? 0,
  );

  final String payload;
  final DateTime expiresAt;
  final int rotateSeconds;
  final int ttlSeconds;
  final int presentCount;
  final int enrolledCount;
}

/// When to ask the server for the next signed payload: every [rotateSeconds] after the last fetch,
/// and never later than 5 s before the current payload expires.
class QrRotation {
  const QrRotation({required this.fetchedAt, required this.rotateSeconds, required this.expiresAt});

  final DateTime fetchedAt;
  final int rotateSeconds;
  final DateTime expiresAt;

  DateTime get nextAt {
    final byRotation = fetchedAt.add(Duration(seconds: rotateSeconds));
    final safety = expiresAt.subtract(const Duration(seconds: 5));
    return byRotation.isBefore(safety) ? byRotation : safety;
  }

  int secondsLeft(DateTime now) {
    final s = nextAt.difference(now).inMilliseconds / 1000;
    return s <= 0 ? 0 : s.ceil();
  }

  bool due(DateTime now) => !now.isBefore(nextAt);

  /// 1.0 right after a fetch, 0.0 when the next fetch is due (drives the progress bar).
  double progress(DateTime now) {
    final total = nextAt.difference(fetchedAt).inMilliseconds;
    if (total <= 0) return 0;
    return (nextAt.difference(now).inMilliseconds / total).clamp(0, 1).toDouble();
  }
}

class RosterRow {
  const RosterRow({required this.studentId, required this.name, this.status, this.statusLabel, this.method, this.methodLabel});

  factory RosterRow.fromJson(Json j) => RosterRow(
    studentId: j['student_id'] as int,
    name: j['name'] as String,
    status: j['status'] as String?,
    statusLabel: j['status_label'] as String?,
    method: j['method'] as String?,
    methodLabel: j['method_label'] as String?,
  );

  final int studentId;
  final String name;
  final String? status;
  final String? statusLabel;
  final String? method;

  /// Localized label from the server (e.g. «مسح رمز QR»); never show [method] raw.
  final String? methodLabel;
}

class StudentProgress {
  const StudentProgress({required this.studentId, required this.name, this.phone, required this.attendancePct, this.gradePct});

  factory StudentProgress.fromJson(Json j) => StudentProgress(
    studentId: j['student_id'] as int,
    name: j['name'] as String,
    phone: j['phone'] as String?,
    attendancePct: (j['attendance_pct'] as num).toDouble(),
    gradePct: (j['grade_pct'] as num?)?.toDouble(),
  );

  final int studentId;
  final String name;
  final String? phone;
  final double attendancePct;
  final double? gradePct;
}
