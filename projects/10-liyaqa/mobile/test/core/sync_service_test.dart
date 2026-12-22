import 'dart:async';

import 'package:flutter_test/flutter_test.dart';
import 'package:liyaqa/core/db/app_database.dart';
import 'package:liyaqa/core/network/api_exception.dart';
import 'package:liyaqa/core/storage/prefs.dart';
import 'package:liyaqa/core/sync/sync_service.dart';
import 'package:liyaqa/features/reception/data/reception_repository.dart';
import 'package:mocktail/mocktail.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../support/test_app.dart';

void main() {
  late AppDatabase db;
  late MockApi api;
  late Prefs prefs;
  late ReceptionRepository repo;
  late SyncService sync;

  setUp(() async {
    SharedPreferences.setMockInitialValues({'section_id': 1});
    prefs = await Prefs.load();
    db = memoryDb();
    api = MockApi();
    repo = ReceptionRepository(db, prefs, clock: () => saturday10);
    sync = SyncService(db: db, api: api, prefs: prefs, repo: repo);
    await seedDoor(
      db,
      members: [
        memberJson(1),
        memberJson(2, end: '2026-12-10'),
      ],
    );
  });

  tearDown(() => db.close());

  Map<String, dynamic> answer(List<Map<String, dynamic>> sent, Map<String, dynamic> Function(int i) item) => {
    'data': [
      for (var i = 0; i < sent.length; i++) {'client_uuid': sent[i]['client_uuid'], 'id': i + 1, ...item(i)},
    ],
  };

  test('pushes pending scans with device id + offline verdict, and stores the server verdict per item', () async {
    await repo.scan('LYQ-TOKEN-1');
    await repo.scan('LYQ-TOKEN-2');
    await repo.checkInMember(1);
    when(() => api.post('/reception/check-ins/batch', data: any(named: 'data'))).thenAnswer((inv) async {
      final sent = ((inv.namedArguments[#data] as Map)['items'] as List).cast<Map<String, dynamic>>();
      expect(sent.first['device_id'], startsWith('android-'));
      expect(sent.map((s) => s['client_result']), ['allowed', 'denied', 'allowed']);
      expect(sent.first['qr_token'], 'LYQ-TOKEN-1');
      return answer(
        sent,
        (i) => [
          {'status': 'created', 'result': 'allowed', 'reason': null, 'counted': true, 'mismatch': false},
          {'status': 'created', 'result': 'allowed', 'reason': null, 'counted': true, 'mismatch': true}, // renewed meanwhile
          {'status': 'duplicate', 'result': 'allowed', 'reason': null, 'counted': false, 'mismatch': false},
        ][i],
      );
    });

    expect(await sync.push(), 3);
    final rows = await db.select(db.checkIns).get();
    expect(rows.where((r) => r.syncStatus == 'pending'), isEmpty);
    expect(rows.where((r) => r.mismatch).single.serverResult, 'allowed');
    expect(await db.watchPendingCount().first, 0);
  });

  test('a network failure keeps scans pending and counts the attempt', () async {
    await repo.scan('LYQ-TOKEN-1');
    when(() => api.post(any(), data: any(named: 'data'))).thenThrow(ApiException(ApiErrorKind.network));
    await expectLater(sync.push(), throwsA(isA<ApiException>()));
    final row = (await db.select(db.checkIns).get()).single;
    expect(row.syncStatus, 'pending');
    expect(row.attempts, 1);
    when(() => api.get(any(), query: any(named: 'query'))).thenThrow(ApiException(ApiErrorKind.network));
    expect(await sync.run(), SyncState.offline);
  });

  test('a refused chunk (validation) is marked error so the queue moves on', () async {
    await repo.scan('LYQ-TOKEN-1');
    when(() => api.post(any(), data: any(named: 'data'))).thenThrow(
      ApiException(
        ApiErrorKind.validation,
        statusCode: 422,
        fieldErrors: {
          'items.0.section_id': ['القسم غير معروف.'],
        },
      ),
    );
    expect(await sync.push(), 1);
    final row = (await db.select(db.checkIns).get()).single;
    expect(row.syncStatus, 'error');
    expect(row.lastError, 'القسم غير معروف.');
  });

  test('one bad scan does not take the other scans of its chunk down with it', () async {
    for (var i = 0; i < 5; i++) {
      await repo.scan('LYQ-TOKEN-1');
    }
    await repo.scan('BAD-CARD');
    await repo.scan('LYQ-TOKEN-2');
    when(() => api.post(any(), data: any(named: 'data'))).thenAnswer((inv) async {
      final sent = ((inv.namedArguments[#data] as Map)['items'] as List).cast<Map<String, dynamic>>();
      if (sent.any((s) => s['qr_token'] == 'BAD-CARD')) throw ApiException(ApiErrorKind.validation, statusCode: 422, message: 'x');
      return answer(sent, (_) => {'status': 'created', 'result': 'allowed', 'reason': null, 'counted': true, 'mismatch': false});
    });
    expect(await sync.push(), 7);
    final rows = await db.select(db.checkIns).get();
    expect(rows.where((r) => r.syncStatus == 'created'), hasLength(6));
    expect(rows.singleWhere((r) => r.syncStatus == 'error').qrToken, 'BAD-CARD');
  });

  test('an expired session or a stopped account never throws scans away', () async {
    await repo.scan('LYQ-TOKEN-1');
    for (final kind in [ApiErrorKind.unauthorized, ApiErrorKind.forbidden, ApiErrorKind.unknown]) {
      when(() => api.post(any(), data: any(named: 'data'))).thenThrow(ApiException(kind));
      expect(await sync.run(), SyncState.error);
      expect(await db.pendingCheckIns(5), hasLength(1));
    }
  });

  test('a scan made while an upload is running goes up right after it', () async {
    final gate = Completer<void>();
    var calls = 0;
    when(() => api.post(any(), data: any(named: 'data'))).thenAnswer((inv) async {
      if (++calls == 1) await gate.future;
      final sent = ((inv.namedArguments[#data] as Map)['items'] as List).cast<Map<String, dynamic>>();
      return answer(sent, (_) => {'status': 'created', 'result': 'allowed', 'reason': null, 'counted': true, 'mismatch': false});
    });
    await repo.scan('LYQ-TOKEN-1');
    final first = sync.run(pushOnly: true);
    await Future<void>.delayed(const Duration(milliseconds: 50));
    await repo.scan('LYQ-TOKEN-2');
    expect(await sync.run(pushOnly: true), SyncState.running);
    gate.complete();
    expect(await first, SyncState.idle);
    expect(await db.pendingCheckIns(5), isEmpty);
    verifyNever(() => api.get(any(), query: any(named: 'query')));
  });

  test('a foreign QR longer than our cards is recorded cut to 64 characters', () async {
    await repo.scan('https://menu.example.test/${'x' * 200}');
    expect((await db.pendingCheckIns(5)).single.qrToken, hasLength(64));
  });

  test('pulls sections and member deltas (upsert + delete) and keeps the server cursor', () async {
    when(() => api.get('/reception/sections')).thenAnswer(
      (_) async => {
        'data': [sectionJson(), sectionJson(id: 2, kind: 'women')],
      },
    );
    when(() => api.get('/reception/members', query: any(named: 'query'))).thenAnswer((inv) async {
      final q = inv.namedArguments[#query] as Map<String, dynamic>;
      expect(q.containsKey('updated_since'), prefs.membersCursor != null);
      return {
        'data': [
          memberJson(1, end: '2027-02-01'),
          {...memberJson(2), 'deleted': true},
          memberJson(3, name: 'جديد'),
        ],
        'meta': {'current_page': 1, 'last_page': 1},
        'server_time': '2026-12-19T08:00:00+00:00',
      };
    });

    expect(await sync.run(), SyncState.idle);
    expect((await db.allSections()).length, 2);
    expect(ReceptionRepository.subscriptionsOf((await db.memberById(1))!).single.endDate, '2027-02-01');
    expect(await db.memberById(2), isNull);
    expect((await db.memberByToken('LYQ-TOKEN-3'))!.name, 'جديد');
    expect(prefs.membersCursor, '2026-12-19T08:00:00+00:00');
    expect(prefs.lastSyncAt, isNotNull);

    await sync.pullMembers(); // second pull sends updated_since (asserted inside the stub)
  });
}
