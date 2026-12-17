import 'dart:convert';

import 'package:drift/drift.dart' hide isNull, isNotNull;
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:takiya/core/db/app_database.dart';
import 'package:takiya/core/storage/prefs.dart';
import 'package:takiya/features/distributor/data/distributor_repository.dart';

import '../support/test_app.dart';

void main() {
  late AppDatabase db;
  late DistributorRepository repo;
  var now = DateTime.utc(2026, 12, 17, 9, 0);

  setUp(() async {
    SharedPreferences.setMockInitialValues({'point_id': 1, 'today': jsonEncode(todayWithBatch.toJson())});
    db = memoryDb();
    repo = DistributorRepository(db, await Prefs.load(), clock: () => now);
    await db.upsertHouseholds([
      household(1, members: 2),
      household(2, members: 5),
      household(3, members: 9),
      household(4, status: 'suspended'),
    ]);
  });

  tearDown(() => db.close());

  test('AC1: scanning works fully offline — green with portions from the family size, queued as pending', () async {
    final r = await repo.scan('TK-TOKEN-3');
    expect(r, isA<ScanAccepted>());
    expect((r as ScanAccepted).portions, 3);
    final c = (await db.select(db.claims).get()).single;
    expect(c.syncStatus, 'pending');
    expect(c.batchId, 7);
    expect(c.pointId, 1);
  });

  test('AC1: a second scan of the same card in the same batch is blocked locally with the first time', () async {
    await repo.scan('TK-TOKEN-1');
    now = now.add(const Duration(minutes: 30));
    final r = await repo.scan('TK-TOKEN-1');
    expect(r, isA<ScanAlreadyClaimed>());
    expect((r as ScanAlreadyClaimed).at.toUtc(), DateTime.utc(2026, 12, 17, 9, 0));
    expect(await db.select(db.claims).get(), hasLength(1));
  });

  test('claims pulled from other devices also block (server origin)', () async {
    await db
        .into(db.claims)
        .insert(
          ClaimsCompanion.insert(
            clientUuid: 'other-device',
            householdId: 2,
            batchId: 7,
            pointId: 1,
            portions: 2,
            claimedAt: DateTime.utc(2026, 12, 17, 8, 15),
            origin: const Value('server'),
            syncStatus: const Value('synced'),
          ),
        );
    expect(await repo.scan('TK-TOKEN-2'), isA<ScanAlreadyClaimed>());
  });

  test('a claim the server rejected does not block a new attempt', () async {
    await repo.scan('TK-TOKEN-1');
    await db.update(db.claims).write(const ClaimsCompanion(syncStatus: Value('rejected')));
    expect(await repo.scan('TK-TOKEN-1'), isA<ScanAccepted>());
  });

  test('suspended, unknown and no-batch cases are red and record nothing', () async {
    expect(await repo.scan('TK-TOKEN-4'), isA<ScanSuspended>());
    expect(await repo.scan('NOT-A-CARD'), isA<ScanUnknown>());
    await repo.prefs.setTodayJson(jsonEncode({...todayWithBatch.toJson(), 'batch': null}));
    expect(await repo.scan('TK-TOKEN-1'), isA<ScanNoBatch>());
    expect(await db.select(db.claims).get(), isEmpty);
  });

  test('E2E regression: a card of another point cached on the phone is unknown here and records nothing', () async {
    await db.upsertHouseholds([household(9, point: 2)]);
    expect(await repo.scan('TK-TOKEN-9'), isA<ScanUnknown>());
    expect(await db.select(db.claims).get(), isEmpty);
  });

  test('manual search by name or card number within the point', () async {
    await db.upsertHouseholds([household(9, point: 2, name: 'أسرة نقطة أخرى')]);
    expect((await repo.search('TK00002')).single.id, 2);
    expect(await repo.search('رب الأسرة'), hasLength(4));
    expect(await repo.search('نقطة أخرى'), isEmpty);
    expect(await repo.search('  '), isEmpty);
  });

  test('generates and keeps a device id', () async {
    final a = await repo.deviceId();
    expect(a, startsWith('android-'));
    expect(await repo.deviceId(), a);
  });
}
