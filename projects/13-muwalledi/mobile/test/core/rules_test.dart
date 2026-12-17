import 'package:drift/drift.dart' show Value;

import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:muwalledi/core/db/app_database.dart';
import 'package:muwalledi/core/providers.dart';
import 'package:muwalledi/core/router/app_router.dart';
import 'package:muwalledi/core/util/money.dart';
import 'package:muwalledi/features/collector/data/collector_repository.dart';

import '../support/test_app.dart';

void main() {
  group('reading rule (client copy of the server rule)', () {
    test('photo is mandatory', () {
      expect(validateReading(value: 1300, previous: 1200, photoPath: null), ReadingProblem.noPhoto);
      expect(validateReading(value: 1300, previous: 1200, photoPath: ''), ReadingProblem.noPhoto);
    });

    test('a value lower than the previous one is refused; equal or higher is fine', () {
      expect(validateReading(value: 1199, previous: 1200, photoPath: '/p.jpg'), ReadingProblem.lowerThanPrevious);
      expect(validateReading(value: 1200, previous: 1200, photoPath: '/p.jpg'), isNull);
      expect(validateReading(value: 5, previous: null, photoPath: '/p.jpg'), isNull);
      expect(consumptionPreview(1250, 1200), 50);
      expect(consumptionPreview(1250, null), isNull);
    });
  });

  group('money', () {
    test('formats and parses minor units with Arabic digits', () {
      expect(Money.format(123456), '1,234.56 ₪');
      expect(Money.format(-500), '-5.00 ₪');
      expect(Money.parse('١٢٫٥'), 1250);
      expect(Money.parse('12.345'), isNull);
      expect(Money.parse('abc'), isNull);
    });
  });

  test('the billing week starts on Saturday', () {
    expect(weekStart(DateTime(2026, 12, 17)), DateTime(2026, 12, 12)); // Thursday → Saturday before
    expect(weekStart(DateTime(2026, 12, 12, 18)), DateTime(2026, 12, 12)); // Saturday itself
    expect(weekStart(DateTime(2026, 12, 18)), DateTime(2026, 12, 12)); // Friday
  });

  test('routes each role to its own shell and refuses staff roles', () {
    expect(redirectFor(const SignedIn(collectorUser), '/s/account'), '/c/route');
    expect(redirectFor(const SignedIn(subscriberAppUser), '/c/route'), '/s/account');
    expect(redirectFor(const SignedOut(), '/c/route'), '/login');
    expect(redirectFor(const AuthUnknown(), '/login'), '/splash');
    expect(redirectFor(const SignedIn(subscriberAppUser), '/splash'), '/s/account'); // '/splash' must not pass as '/s…'
  });

  group('collector repository (offline outbox)', () {
    late AppDatabase db;
    late CollectorRepository repo;

    setUp(() async {
      db = memoryDb();
      await seed(db);
      repo = CollectorRepository(db);
    });
    tearDown(() => db.close());

    test('a reading goes to the outbox with its photo; the next one must not go below it', () async {
      final sub = (await db.subscriberById(1))!;
      final id = await repo.recordReading(subscriber: sub, value: 1260, photoPath: '/m.jpg');

      final queued = await (db.select(db.outbox)).get();
      expect(queued.map((o) => o.kind), ['reading', 'photo']);
      final payload = jsonDecode(queued.first.payloadJson) as Map<String, dynamic>;
      expect(payload['client_uuid'], id);
      expect(payload['photo_taken'], true);
      expect(payload['value'], 1260);
      expect(await db.lastKnownValue(1), 1260);

      expect(
        () => repo.recordReading(subscriber: sub, value: 1250, photoPath: '/m2.jpg'),
        throwsA(isA<ReadingRuleException>().having((e) => e.previous, 'previous', 1260)),
      );
    });

    test('a pending payment lowers the balance shown on the route', () async {
      final sub = (await db.subscriberById(1))!;
      await repo.recordPayment(subscriber: sub, amountMinor: 5000, method: 'cash');
      final route = await db.watchRoute().first;
      expect(route.firstWhere((r) => r.$1.id == 1).$2, 7000);
      final (count, sum) = await repo.cashForDay(DateTime.now());
      expect((count, sum), (1, 5000));
    });

    test('day close and order completion are queued', () async {
      await db.replacePendingOrders([
        OrdersCompanion.insert(
          id: const Value(7),
          type: 'disconnect',
          status: 'pending',
          subscriberId: 3,
          subscriberName: 'وسيم',
          accountNo: 'S0003',
        ),
      ]);
      final order = (await db.select(db.orders).get()).single;
      await repo.completeOrder(order, notes: 'تم');
      await repo.closeDay(DateTime(2026, 12, 17), 4500);

      final rows = await db.select(db.outbox).get();
      expect(rows.map((o) => o.kind), ['order_done', 'session_close']);
      expect(jsonDecode(rows.last.payloadJson)['day'], '2026-12-17');
      expect((await db.select(db.orders).get()).single.doneLocally, isTrue);
    });
  });
}
