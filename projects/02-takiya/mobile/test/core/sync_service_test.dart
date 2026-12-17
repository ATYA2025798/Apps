import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:mocktail/mocktail.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:takiya/core/db/app_database.dart';
import 'package:takiya/core/network/api_exception.dart';
import 'package:takiya/core/storage/prefs.dart';
import 'package:takiya/core/sync/sync_service.dart';
import 'package:takiya/features/distributor/data/distributor_repository.dart';

import '../support/test_app.dart';

void main() {
  late AppDatabase db;
  late MockApi api;
  late DistributorRepository repo;
  late SyncService sync;

  setUp(() async {
    SharedPreferences.setMockInitialValues({'point_id': 1, 'today': jsonEncode(todayWithBatch.toJson())});
    final prefs = await Prefs.load();
    db = memoryDb();
    api = MockApi();
    repo = DistributorRepository(db, prefs);
    sync = SyncService(db: db, api: api, prefs: prefs, repo: repo);
    await db.upsertHouseholds([household(1, members: 2), household(2, members: 5), household(3, members: 8)]);
  });

  tearDown(() => db.close());

  Map<String, dynamic> results(List<Map<String, dynamic>> sent, String Function(int i) status) => {
    'data': [
      for (var i = 0; i < sent.length; i++)
        {
          'client_uuid': sent[i]['client_uuid'],
          'status': status(i),
          'id': i + 1,
          'portions': 2,
          'error': status(i) == 'rejected' ? 'الأسرة موقوفة' : null,
          'existing_claimed_at': status(i) == 'conflict' ? '2026-12-17T08:00:00Z' : null,
        },
    ],
  };

  test('pushes pending claims with device id and stores each per-item result', () async {
    for (final t in ['TK-TOKEN-1', 'TK-TOKEN-2', 'TK-TOKEN-3']) {
      await repo.scan(t);
    }
    when(() => api.post('/distributor/claims/batch', data: any(named: 'data'))).thenAnswer((inv) async {
      final sent = ((inv.namedArguments[#data] as Map)['claims'] as List).cast<Map<String, dynamic>>();
      expect(sent.first['device_id'], startsWith('android-'));
      return results(sent, (i) => ['created', 'conflict', 'rejected'][i]);
    });

    expect(await sync.push(), 3);

    final rows = await db.select(db.claims).get();
    expect(rows.map((r) => r.syncStatus).toSet(), {'created', 'conflict', 'rejected'});
    expect(rows.firstWhere((r) => r.syncStatus == 'conflict').existingClaimedAt!.toUtc(), DateTime.utc(2026, 12, 17, 8));
    expect(rows.firstWhere((r) => r.syncStatus == 'rejected').lastError, 'الأسرة موقوفة');
    expect(await db.pendingClaims(100), isEmpty);
  });

  test('keeps claims pending and counts the attempt when offline', () async {
    await repo.scan('TK-TOKEN-1');
    when(() => api.post(any(), data: any(named: 'data'))).thenThrow(ApiException(ApiErrorKind.network));

    await expectLater(sync.push(), throwsA(isA<ApiException>()));
    final c = (await db.select(db.claims).get()).single;
    expect(c.syncStatus, 'pending');
    expect(c.attempts, 1);
  });

  test('re-sending after a lost response is safe: the server answers "exists"', () async {
    await repo.scan('TK-TOKEN-1');
    when(() => api.post(any(), data: any(named: 'data'))).thenAnswer((inv) async {
      final sent = ((inv.namedArguments[#data] as Map)['claims'] as List).cast<Map<String, dynamic>>();
      return results(sent, (_) => 'exists');
    });
    await sync.push();
    expect((await db.select(db.claims).get()).single.syncStatus, 'exists');
  });

  test('marks a whole chunk rejected on a validation error so the queue does not get stuck', () async {
    await repo.scan('TK-TOKEN-1');
    when(() => api.post(any(), data: any(named: 'data'))).thenThrow(
      ApiException(
        ApiErrorKind.validation,
        statusCode: 422,
        fieldErrors: {
          'claims.0.claimed_at': ['تاريخ غير صالح'],
        },
      ),
    );
    expect(await sync.push(), 1);
    expect((await db.select(db.claims).get()).single.syncStatus, 'rejected');
  });

  test('pulls households (upsert + deletions) and remembers the cursor', () async {
    when(() => api.get('/distributor/households', query: any(named: 'query'))).thenAnswer(
      (_) async => {
        'data': [
          {
            'id': 1,
            'card_number': 'TK00001',
            'head_name': 'اسم معدّل',
            'members_count': 7,
            'default_point_id': 1,
            'qr_token': 'TK-TOKEN-1',
            'status': 'active',
            'special_needs': null,
            'deleted': false,
          },
          {
            'id': 2,
            'card_number': 'TK00002',
            'head_name': 'x',
            'members_count': 1,
            'default_point_id': 1,
            'qr_token': 'TK-TOKEN-2',
            'status': 'active',
            'special_needs': null,
            'deleted': true,
          },
        ],
        'meta': {'current_page': 1, 'last_page': 1},
      },
    );
    await sync.pullHouseholds(1);
    expect((await db.householdById(1))!.headName, 'اسم معدّل');
    expect(await db.householdById(2), isNull);
    expect(repo.prefs.householdsCursor(1), isNotNull);
  });

  test('pulls claims of other devices so the scanner blocks them offline (voided ones are ignored)', () async {
    when(() => api.get('/distributor/claims', query: any(named: 'query'))).thenAnswer(
      (_) async => {
        'data': [
          {
            'client_uuid': 'srv-1',
            'household_id': 3,
            'batch_id': 7,
            'point_id': 1,
            'portions': 3,
            'claimed_at': '2026-12-17T08:10:00Z',
            'conflict_flag': false,
            'conflict_status': null,
          },
          {
            'client_uuid': 'srv-2',
            'household_id': 2,
            'batch_id': 7,
            'point_id': 1,
            'portions': 2,
            'claimed_at': '2026-12-17T08:20:00Z',
            'conflict_flag': true,
            'conflict_status': 'voided',
          },
        ],
        'meta': {'current_page': 1, 'last_page': 1},
      },
    );
    await sync.pullClaims(7, 1);
    expect(await repo.scan('TK-TOKEN-3'), isA<ScanAlreadyClaimed>());
    expect(await repo.scan('TK-TOKEN-2'), isA<ScanAccepted>());
  });

  test('run() returns noPoint before a point is chosen', () async {
    await repo.prefs.setPointId(null);
    expect(await sync.run(), SyncState.noPoint);
  });
}
