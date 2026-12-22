// Flaws found by living a distribution day with the phone in hand.
import 'dart:async';
import 'dart:convert';

import 'package:drift/drift.dart' show Value;
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:takiya/core/db/app_database.dart';
import 'package:takiya/core/network/api_exception.dart';
import 'package:takiya/core/storage/prefs.dart';
import 'package:takiya/core/sync/sync_service.dart';
import 'package:takiya/features/distributor/data/distributor_repository.dart';
import 'package:takiya/features/distributor/data/today.dart';

import '../support/test_app.dart';

Map<String, dynamic> answer(Invocation inv) => {
  'data': [
    for (final c in ((inv.namedArguments[#data] as Map)['claims'] as List).cast<Map<String, dynamic>>())
      {'client_uuid': c['client_uuid'], 'status': 'created', 'id': 1, 'portions': 2, 'error': null, 'existing_claimed_at': null},
  ],
};

void main() {
  group('sync', () {
    late AppDatabase db;
    late MockApi api;
    late Prefs prefs;
    late DistributorRepository repo;
    late SyncService sync;

    setUp(() async {
      SharedPreferences.setMockInitialValues({'point_id': 1, 'today': jsonEncode(todayWithBatch.toJson())});
      prefs = await Prefs.load();
      db = memoryDb();
      api = MockApi();
      repo = DistributorRepository(db, prefs);
      sync = SyncService(db: db, api: api, prefs: prefs, repo: repo);
      await db.upsertHouseholds([household(1), household(2), household(3)]);
    });
    tearDown(() => db.close());

    test('an expired session keeps the meals waiting instead of refusing them', () async {
      await repo.scan('TK-TOKEN-1');
      when(() => api.post(any(), data: any(named: 'data'))).thenThrow(ApiException(ApiErrorKind.unauthorized, statusCode: 401));
      await expectLater(sync.push(), throwsA(isA<ApiException>()));
      expect((await db.select(db.claims).get()).single.syncStatus, 'pending');
      expect(await repo.scan('TK-TOKEN-1'), isA<ScanAlreadyClaimed>());
    });

    test('a second distributor on the phone never uploads the meals of the first, but is still warned of them', () async {
      await db.switchOwner(null, 3);
      await repo.scan('TK-TOKEN-1');
      await db.switchOwner(3, 9);
      expect(await db.pendingClaims(100), isEmpty);
      expect(await db.watchPendingCount().first, 0);
      expect(await repo.scan('TK-TOKEN-1'), isA<ScanAlreadyClaimed>());
      await repo.scan('TK-TOKEN-2');
      await db.switchOwner(9, 3);
      expect((await db.pendingClaims(100)).single.householdId, 1);
    });

    test('a family that moved away is dropped, unless the phone already has it under its new point', () async {
      await db.upsertHouseholds([household(2, point: 5)]);
      when(() => api.get(any(), query: any(named: 'query'))).thenAnswer(
        (_) async => {
          'data': [
            for (final id in [1, 2]) {'id': id, 'deleted': true},
          ],
          'meta': {'current_page': 1, 'last_page': 1},
        },
      );
      await sync.pullHouseholds(1, asOf: DateTime.utc(2026, 12, 17, 9));
      expect(await db.householdById(1), isNull);
      expect(await db.householdById(2), isNotNull);
      expect(prefs.householdsCursor(1), '2026-12-17T08:59:55.000Z', reason: 'server clock, not the phone clock');
    });

    test('a meal voided by the manager no longer blocks the family, and a settled conflict leaves the queue', () async {
      for (final id in [1, 2]) {
        await repo.scan('TK-TOKEN-$id');
      }
      final rows = await db.pendingClaims(10);
      await db.update(db.claims).write(const ClaimsCompanion(syncStatus: Value('conflict')));
      when(() => api.get(any(), query: any(named: 'query'))).thenAnswer(
        (_) async => {
          'data': [
            for (final (i, c) in rows.indexed)
              {
                'client_uuid': c.clientUuid,
                'household_id': c.householdId,
                'batch_id': 7,
                'point_id': 1,
                'portions': 2,
                'claimed_at': '2026-12-17T08:10:00Z',
                'conflict_status': i == 0 ? 'voided' : 'approved',
              },
          ],
          'meta': {'current_page': 1, 'last_page': 1},
        },
      );
      await sync.pullClaims(7, 1);
      expect(await db.watchQueue().first, isEmpty);
      expect(await repo.scan('TK-TOKEN-${rows[0].householdId}'), isA<ScanAccepted>());
      expect(await repo.scan('TK-TOKEN-${rows[1].householdId}'), isA<ScanAlreadyClaimed>());
    });

    test('a meal recorded while a sync is running is sent in the same run', () async {
      final gate = Completer<void>();
      var posts = 0;
      when(() => api.get(any(), query: any(named: 'query'))).thenAnswer((_) async => {'data': todayWithBatch.toJson()});
      when(() => api.post(any(), data: any(named: 'data'))).thenAnswer((inv) async {
        if (posts++ == 0) await gate.future;
        return answer(inv);
      });
      await repo.scan('TK-TOKEN-1');
      final first = sync.pushNow();
      await Future<void>.delayed(const Duration(milliseconds: 20));
      await repo.scan('TK-TOKEN-2');
      final second = sync.pushNow();
      gate.complete();
      await Future.wait([first, second]);
      expect(await db.pendingClaims(10), isEmpty);
    });
  });

  testWidgets('signing out sends first, then says how many meals are left; staying is the default', (tester) async {
    tester.view.physicalSize = const Size(1290, 2796);
    addTearDown(tester.view.resetPhysicalSize);
    final auth = MockAuthRepository();
    when(auth.logout).thenAnswer((_) async {});
    final db = await pumpTakiya(
      tester,
      auth: auth,
      restoredUser: distributorUser,
      pointId: 1,
      today: todayWithBatch,
      households: [household(1)],
    );
    await db
        .into(db.claims)
        .insert(ClaimsCompanion.insert(clientUuid: 'a', householdId: 1, batchId: 7, pointId: 1, portions: 2, claimedAt: DateTime.now()));
    await tester.tap(find.text('حسابي'));
    await settle(tester);
    await tester.tap(find.text('تسجيل الخروج'));
    await settle(tester);
    expect(find.textContaining('استلامات لم تُرفع بعد: 1'), findsOneWidget);
    await tester.tap(find.text('ابقَ هنا'));
    await settle(tester);
    verifyNever(auth.logout);

    // the picker's own sign-out icon warns too
    await tester.tap(find.text('تغيير النقطة'));
    await settle(tester);
    await tester.tap(find.byIcon(Icons.logout_rounded));
    await settle(tester);
    expect(find.textContaining('استلامات لم تُرفع بعد: 1'), findsOneWidget);
    verifyNever(auth.logout);
  });

  testWidgets('home warns when more was served than the share and when the batch is not of today', (tester) async {
    await pumpTakiya(
      tester,
      auth: MockAuthRepository(),
      restoredUser: distributorUser,
      pointId: 1,
      today: Today(
        pointId: 1,
        pointName: 'نقطة',
        batch: const TodayBatch(id: 7, date: '2020-01-01', dish: 'عدس', status: 'distributing', portionsCooked: 50),
        allocation: 40,
        distributed: 43,
        rules: PortionRules.fallback,
      ),
      households: [household(1)],
    );
    expect(find.textContaining('الزيادة: 3 حصة'), findsOneWidget);
    expect(find.textContaining('وليست دفعة اليوم'), findsOneWidget);
  });

  testWidgets('a refused meal can be sent again from the queue', (tester) async {
    final db = await pumpTakiya(
      tester,
      auth: MockAuthRepository(),
      restoredUser: distributorUser,
      pointId: 1,
      today: todayWithBatch,
      households: [household(1)],
    );
    await db
        .into(db.claims)
        .insert(
          ClaimsCompanion.insert(
            clientUuid: 'a',
            householdId: 1,
            batchId: 7,
            pointId: 1,
            portions: 2,
            claimedAt: DateTime.now(),
            syncStatus: const Value('rejected'),
          ),
        );
    await tester.tap(find.text('طابور المزامنة'));
    await settle(tester);
    await tester.tap(find.byKey(const Key('retry-a')));
    await settle(tester);
    expect((await db.select(db.claims).get()).single.syncStatus, 'pending');
  });
}
