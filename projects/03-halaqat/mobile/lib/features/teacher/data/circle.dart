import '../../../core/network/cached_api.dart';

/// GET /teacher/circle — the teacher's circle(s) with today's state per student.
class CircleData {
  const CircleData({required this.date, required this.circles, this.stale = false});

  /// [today] is given for a saved copy: attendance marks of an earlier day are not today's.
  factory CircleData.fromJson(Json j, {bool stale = false, String? today}) {
    final date = j['date'] as String;
    final marks = today == null || today == date;
    return CircleData(
      date: today ?? date,
      circles: [for (final c in (j['circles'] as List).cast<Json>()) CircleInfo.fromJson(c, marks: marks)],
      stale: stale,
    );
  }

  final String date;
  final List<CircleInfo> circles;
  final bool stale;

  List<CircleStudent> get allStudents => [for (final c in circles) ...c.students];
}

class CircleInfo {
  const CircleInfo({required this.id, required this.name, required this.students, this.center, this.startsAt, this.endsAt});

  factory CircleInfo.fromJson(Json j, {bool marks = true}) => CircleInfo(
    id: j['id'] as int,
    name: j['name'] as String,
    center: j['center'] as String?,
    startsAt: j['starts_at'] as String?,
    endsAt: j['ends_at'] as String?,
    students: [for (final s in (j['students'] as List).cast<Json>()) CircleStudent.fromJson(s, marks: marks)],
  );

  final int id;
  final String name;
  final String? center;
  final String? startsAt;
  final String? endsAt;
  final List<CircleStudent> students;
}

class CircleStudent {
  const CircleStudent({
    required this.id,
    required this.name,
    required this.levelLabel,
    required this.memorized,
    required this.due,
    required this.weak,
    this.todayAttendance,
    this.lastRangeLabel,
    this.lastGrade,
    this.lastDate,
  });

  factory CircleStudent.fromJson(Json j, {bool marks = true}) {
    final last = j['last_recitation'] as Json?;
    final pages = (j['pages'] as Json?) ?? const {};
    return CircleStudent(
      id: j['id'] as int,
      name: j['name'] as String,
      levelLabel: j['level_label'] as String? ?? '',
      todayAttendance: marks ? j['today_attendance'] as String? : null,
      lastRangeLabel: last?['range_label'] as String?,
      lastGrade: last?['grade'] as int?,
      lastDate: last?['recited_on'] as String?,
      memorized: pages['memorized'] as int? ?? 0,
      due: pages['due'] as int? ?? 0,
      weak: pages['weak'] as int? ?? 0,
    );
  }

  final int id;
  final String name;
  final String levelLabel;
  final String? todayAttendance;
  final String? lastRangeLabel;
  final int? lastGrade;
  final String? lastDate;
  final int memorized;
  final int due;
  final int weak;
}
