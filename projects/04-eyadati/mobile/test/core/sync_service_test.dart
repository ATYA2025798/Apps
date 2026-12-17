import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:halaqat/core/db/app_database.dart';
import 'package:halaqat/core/network/api_exception.dart';
import 'package:halaqat/core/network/cached_api.dart';
import 'package:halaqat/core/storage/prefs.dart';
import 'package:halaqat/core/sync/sync_service.dart';
import 'package:halaqat/features/teacher/data/teacher_repository.dart';
import 'package:mocktail/mocktail.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../support/test_app.dart';

void main() {
  late AppDatabase db;
  late MockApi api;
  late TeacherRepository repo;
  late SyncService sync;

  setUp(() async {
    SharedPreferences.setMockInitialValues({});
    final prefs = await Prefs.load();
    db = memoryDb();
    api = MockApi();
    repo = TeacherRepository(db, CachedApi(api, db));
    sync = SyncService(db: db, api: api, prefs: prefs);
  });

  tearDown(() => db.close());

  Map<String, dynamic> answer(Invocation inv, String Function(Map<String, dynamic> item) status, {String? wa}) {
    final items = ((inv.namedArguments[#data] as Map)['items'] as List).cast<Map<String, dynamic>>();
    return {
      'results': [
        for (final i in items)
          {
            'client_uuid': i['client_uuid'],
            'status': status(i),
            'id': 1,
            'error': status(i) == 'error' ? 'هذا الطالب ليس في حلقتك.' : null,
            'whatsapp_url': wa,
          },
      ],
    };
  }

  test('pushes attendance then recitations, storing each per-item result and the wa.me link', () async {
    await repo.markAttendance(11, 'absent');
    await repo.recordRecitation(studentId: 11, type: 'new', fromSurah: 2, fromAyah: 1, toSurah: 2, toAyah: 141, grade: 4);
    await repo.recordRecitation(studentId: 99, type: 'new', fromSurah: 1, fromAyah: 1, toSurah: 1, toAyah: 7, grade: 5);
    final calls = <String>[];
    when(() => api.post('/teacher/attendance/batch', data: any(named: 'data'))).thenAnswer((inv) async {
      calls.add('attendance');
      return answer(inv, (_) => 'ok', wa: 'https://wa.me/970590000005?text=x');
    });
    when(() => api.post('/teacher/recitations/batch', data: any(named: 'data'))).thenAnswer((inv) async {
      calls.add('recitations');
      final items = ((inv.namedArguments[#data] as Map)['items'] as List).cast<Map<String, dynamic>>();
      expect(items.first, containsPair('from_surah', 2));
      expect(items.first, containsPair('client_uuid', isA<String>()));
      return answer(inv, (i) => i['student_id'] == 99 ? 'error' : 'created');
    });

    expect(await sync.run(), SyncState.idle);
    expect(calls, ['attendance', 'recitations']);
    final rows = await db.select(db.outbox).get();
    expect(rows.where((r) => r.status == 'done'), hasLength(2));
    final err = rows.singleWhere((r) => r.status == 'error');
    expect(err.lastError, 'هذا الطالب ليس في حلقتك.');
    expect(rows.singleWhere((r) => r.kind == 'attendance').whatsappUrl, startsWith('https://wa.me/'));
    expect(await db.watchPendingCount().first, 0);
  });

  test('keeps items pending and counts attempts when offline, then resends the same client_uuid', () async {
    final id = await repo.recordRecitation(studentId: 11, type: 'near_review', fromSurah: 1, fromAyah: 1, toSurah: 1, toAyah: 7, grade: 3);
    when(() => api.post(any(), data: any(named: 'data'))).thenThrow(ApiException(ApiErrorKind.network));

    expect(await sync.run(), SyncState.offline);
    final row = (await db.select(db.outbox).get()).single;
    expect(row.status, 'pending');
    expect(row.attempts, 1);

    String? sent;
    when(() => api.post('/teacher/recitations/batch', data: any(named: 'data'))).thenAnswer((inv) async {
      sent = (((inv.namedArguments[#data] as Map)['items'] as List).single as Map)['client_uuid'] as String;
      return answer(inv, (_) => 'duplicate');
    });
    expect(await sync.run(), SyncState.idle);
    expect(sent, id);
    expect((await db.select(db.outbox).get()).single.status, 'done');
  });

  test('a refused request (422) marks the chunk as error so the queue moves on', () async {
    await repo.markAttendance(11, 'present');
    when(() => api.post('/teacher/attendance/batch', data: any(named: 'data'))).thenThrow(
      ApiException(
        ApiErrorKind.validation,
        statusCode: 422,
        fieldErrors: {
          'items.0.date': ['تاريخ غير صالح'],
        },
      ),
    );
    expect(await sync.run(), SyncState.idle);
    final row = (await db.select(db.outbox).get()).single;
    expect(row.status, 'error');
    expect(row.lastError, 'تاريخ غير صالح');
  });

  test('re-marking the same student before sync rewrites the pending row (one mark per day)', () async {
    await repo.markAttendance(11, 'present');
    await repo.markAttendance(11, 'late');
    final rows = await db.select(db.outbox).get();
    expect(rows, hasLength(1));
    expect(jsonDecode(rows.single.payload), containsPair('status', 'late'));
  });

  test('re-marking after sync queues a new mark and drops the synced one', () async {
    await repo.markAttendance(11, 'present');
    when(() => api.post('/teacher/attendance/batch', data: any(named: 'data'))).thenAnswer((inv) async => answer(inv, (_) => 'ok'));
    await sync.run();
    await repo.markAttendance(11, 'absent');
    final rows = await db.select(db.outbox).get();
    expect(rows, hasLength(1));
    expect(rows.single.status, 'pending');
  });

  test('cached GET falls back to the last answer when offline, rethrows 403', () async {
    final cached = CachedApi(api, db);
    when(() => api.get('/teacher/circle', query: any(named: 'query'))).thenAnswer((_) async => circleJson());
    expect((await cached.get('circle', '/teacher/circle')).stale, isFalse);

    when(() => api.get('/teacher/circle', query: any(named: 'query'))).thenThrow(ApiException(ApiErrorKind.network));
    final r = await cached.get('circle', '/teacher/circle');
    expect(r.stale, isTrue);
    expect((r.data['circles'] as List), hasLength(1));

    when(() => api.get('/students/5', query: any(named: 'query'))).thenThrow(ApiException(ApiErrorKind.forbidden, statusCode: 403));
    expect(() => cached.get('student:5', '/students/5'), throwsA(isA<ApiException>()));
  });
}
