import 'dart:convert';

import 'package:drift/drift.dart';
import 'package:intl/intl.dart';
import 'package:uuid/uuid.dart';

import '../../../core/db/app_database.dart';
import '../../../core/network/cached_api.dart';
import 'circle.dart';

String localDate([DateTime? d]) => DateFormat('yyyy-MM-dd').format(d ?? DateTime.now());

/// Teacher writes go to the outbox first (work without internet); reads come from the API with a cached fallback.
class TeacherRepository {
  TeacherRepository(this.db, this.api, {Uuid? uuid}) : _uuid = uuid ?? const Uuid();

  final AppDatabase db;
  final CachedApi api;
  final Uuid _uuid;

  Future<CircleData> circle() async {
    final r = await api.get('circle', '/teacher/circle');
    return CircleData.fromJson(r.data, stale: r.stale, today: r.stale ? localDate() : null);
  }

  /// One mark per student per day: re-marking before sync rewrites the pending row; after sync a new row is
  /// queued (the server upserts by student + date, so the last mark wins there too).
  Future<void> markAttendance(int studentId, String status, {DateTime? on}) async {
    final date = localDate(on);
    final existing = await db.attendanceFor(studentId, date);
    final payload = jsonEncode({'student_id': studentId, 'date': date, 'status': status});
    if (existing != null && existing.status == 'pending') {
      await (db.update(db.outbox)..where((o) => o.clientUuid.equals(existing.clientUuid))).write(OutboxCompanion(payload: Value(payload)));
      return;
    }
    if (existing != null) await db.discard(existing.clientUuid);
    await db
        .into(db.outbox)
        .insert(
          OutboxCompanion.insert(
            clientUuid: _uuid.v4(),
            kind: 'attendance',
            studentId: studentId,
            date: date,
            payload: payload,
            createdAt: DateTime.now(),
          ),
        );
  }

  /// Queues a recitation; returns its client_uuid. Pages are recomputed by the server on sync.
  Future<String> recordRecitation({
    required int studentId,
    required String type,
    required int fromSurah,
    required int fromAyah,
    required int toSurah,
    required int toAyah,
    required int grade,
    int mistakes = 0,
    String? note,
    DateTime? on,
  }) async {
    final id = _uuid.v4();
    final date = localDate(on);
    await db
        .into(db.outbox)
        .insert(
          OutboxCompanion.insert(
            clientUuid: id,
            kind: 'recitation',
            studentId: studentId,
            date: date,
            createdAt: DateTime.now(),
            payload: jsonEncode({
              'student_id': studentId,
              'type': type,
              'from_surah': fromSurah,
              'from_ayah': fromAyah,
              'to_surah': toSurah,
              'to_ayah': toAyah,
              'grade': grade,
              'mistakes': mistakes,
              if (note != null && note.trim().isNotEmpty) 'note': note.trim(),
              'recited_on': date,
            }),
          ),
        );
    return id;
  }
}
