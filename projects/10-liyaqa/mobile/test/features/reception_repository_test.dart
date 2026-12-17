import 'package:flutter_test/flutter_test.dart';
import 'package:liyaqa/core/db/app_database.dart';
import 'package:liyaqa/core/storage/prefs.dart';
import 'package:liyaqa/features/reception/data/access_rules.dart';
import 'package:liyaqa/features/reception/data/reception_repository.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../support/test_app.dart';

void main() {
  late AppDatabase db;
  late ReceptionRepository repo;
  var now = saturday10;

  setUp(() async {
    SharedPreferences.setMockInitialValues({'section_id': 1});
    db = memoryDb();
    now = saturday10;
    repo = ReceptionRepository(db, await Prefs.load(), clock: () => now);
    await seedDoor(
      db,
      members: [
        memberJson(1, name: 'سامي'),
        memberJson(2, start: '2026-11-01', end: '2026-12-10'),
        memberJson(
          3,
          freezes: [
            ['2026-12-18', '2026-12-25'],
          ],
          end: '2027-01-08',
        ),
        memberJson(4, section: 2),
      ],
      sections: [
        sectionJson(),
        sectionJson(id: 2, kind: 'women'),
      ],
    );
  });

  tearDown(() => db.close());

  test('decides offline from the local mirror and records every attempt in the outbox', () async {
    final ok = await repo.scan('LYQ-TOKEN-1');
    expect(ok.decision.allowed, isTrue);
    expect(ok.decision.daysLeft, 12);
    expect(ok.member!.name, 'سامي');
    expect((await repo.scan('LYQ-TOKEN-2')).decision.reason, DenyReason.expired);
    expect((await repo.scan('LYQ-TOKEN-3')).decision.reason, DenyReason.frozen);
    expect((await repo.scan('LYQ-TOKEN-4')).decision.reason, DenyReason.wrongSection);
    expect((await repo.scan('NOT-A-CARD')).decision.reason, DenyReason.unknownCard);

    final rows = await db.pendingCheckIns(50);
    expect(rows, hasLength(5));
    expect(rows.where((r) => r.localResult == 'denied'), hasLength(4));
    expect(rows.firstWhere((r) => r.memberId == null).qrToken, 'NOT-A-CARD');
  });

  test('flags a second entry the same day as a repeat', () async {
    expect((await repo.scan('LYQ-TOKEN-1')).repeat, isFalse);
    now = saturday10.add(const Duration(hours: 5));
    expect((await repo.scan('LYQ-TOKEN-1')).repeat, isTrue);
    now = saturday10.add(const Duration(days: 1));
    expect((await repo.scan('LYQ-TOKEN-1')).repeat, isFalse);
  });

  test('outside the section hours is denied', () async {
    now = DateTime(2026, 12, 19, 23, 30);
    expect((await repo.scan('LYQ-TOKEN-1')).decision.reason, DenyReason.outsideHours);
  });

  test('manual check-in uses the same rule; scanning without a chosen section throws', () async {
    final manual = await repo.checkInMember(2);
    expect(manual.decision.reason, DenyReason.expired);
    expect((await db.pendingCheckIns(5)).single.memberId, 2);

    SharedPreferences.setMockInitialValues({});
    final noSection = ReceptionRepository(db, await Prefs.load(), clock: () => now);
    expect(() => noSection.scan('LYQ-TOKEN-1'), throwsA(isA<NoSectionChosen>()));
  });

  test('logout clears the member mirror but keeps unsent scans', () async {
    await repo.scan('LYQ-TOKEN-1');
    await db.clearMirror();
    expect(await db.memberById(1), isNull);
    expect(await db.allSections(), isEmpty);
    expect(await db.pendingCheckIns(5), hasLength(1));
  });
}
