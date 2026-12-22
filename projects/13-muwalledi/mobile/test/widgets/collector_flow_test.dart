import 'package:drift/drift.dart' show Value;
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:muwalledi/core/db/app_database.dart';

import '../support/test_app.dart';

Future<void> openSubscriber(WidgetTester tester, int id) async {
  await tester.tap(find.byKey(Key('sub-$id')));
  await settle(tester);
}

void main() {
  testWidgets('the route lists my subscribers in order with balances, status and a line filter', (tester) async {
    await pumpApp(tester, auth: MockAuthRepository(), restoredUser: collectorUser);

    expect(find.text('سامي الخطيب'), findsOneWidget);
    expect(find.text('ريم النجار'), findsOneWidget);
    expect(find.text('120.00 ₪'), findsOneWidget);
    expect(find.text('مقطوع'), findsOneWidget);

    await tester.ensureVisible(find.text('خط المسجد', skipOffstage: false));
    await settle(tester, frames: 5);
    await tester.tap(find.text('خط المسجد'));
    await settle(tester);
    expect(find.text('سامي الخطيب'), findsNothing);
    expect(find.text('وسيم الحداد'), findsOneWidget);
  });

  testWidgets('"not read this week" keeps only metered subscribers still to read', (tester) async {
    await pumpApp(tester, auth: MockAuthRepository(), restoredUser: collectorUser);
    await tester.tap(find.byKey(const Key('notReadChip')));
    await settle(tester);
    expect(find.text('ريم النجار'), findsNothing); // ampere: no reading needed
    expect(find.text('سامي الخطيب'), findsOneWidget);
  });

  testWidgets('a reading needs the meter photo and cannot go below the previous value', (tester) async {
    final db = await pumpApp(tester, auth: MockAuthRepository(), restoredUser: collectorUser, photoPath: null);
    await openSubscriber(tester, 1);
    await tester.tap(find.byKey(const Key('takeReading')));
    await settle(tester);

    await tester.enterText(find.byKey(const Key('readingValue')), '1150');
    await tester.tap(find.byKey(const Key('saveReading')));
    await settle(tester);
    expect(find.byKey(const Key('photoError')), findsOneWidget);
    expect(find.textContaining('أقل من السابقة'), findsWidgets);
    expect(await db.select(db.outbox).get(), isEmpty);
  });

  testWidgets('a valid reading with a photo is queued offline and shows the consumption', (tester) async {
    final db = await pumpApp(tester, auth: MockAuthRepository(), restoredUser: collectorUser, online: false);
    expect(find.textContaining('أنت غير متصل'), findsOneWidget);
    await openSubscriber(tester, 1);
    await tester.tap(find.byKey(const Key('takeReading')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('photoBox')));
    await settle(tester);
    await tester.enterText(find.byKey(const Key('readingValue')), '1245');
    await settle(tester);
    expect(find.text('الاستهلاك: 45 كيلوواط ساعة'), findsOneWidget);

    await tester.tap(find.byKey(const Key('saveReading')));
    await settle(tester);
    final kinds = (await db.select(db.outbox).get()).map((o) => o.kind).toList();
    expect(kinds, ['reading', 'photo']);
    expect(find.text('سامي الخطيب'), findsWidgets); // back on the card
  });

  testWidgets('collecting a payment shows the receipt and lowers the balance immediately', (tester) async {
    final db = await pumpApp(tester, auth: MockAuthRepository(), restoredUser: collectorUser);
    await openSubscriber(tester, 1);
    await tester.tap(find.byKey(const Key('collectPayment')));
    await settle(tester);

    await tester.tap(find.byKey(const Key('confirmPayment')));
    await settle(tester);
    expect(find.text('هذا الحقل مطلوب'), findsOneWidget);

    await tester.tap(find.byKey(const Key('payFull')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('confirmPayment')));
    await settle(tester);

    expect(find.text('120.00 ₪'), findsOneWidget); // receipt amount
    expect(find.text('رقم الإيصال يصدر بعد المزامنة'), findsOneWidget);
    final route = await db.watchRoute().first;
    expect(route.firstWhere((r) => r.$1.id == 1).$2, 0);
  });

  testWidgets('completing a disconnect order works offline', (tester) async {
    final db = memoryDb();
    await tester.runAsync(() async {});
    final pumped = await pumpApp(tester, auth: MockAuthRepository(), restoredUser: collectorUser);
    await pumped.replacePendingOrders([
      OrdersCompanion.insert(
        id: const Value(7),
        type: 'disconnect',
        status: 'pending',
        subscriberId: 3,
        subscriberName: 'وسيم الحداد',
        accountNo: 'S0003',
        reason: const Value('رصيد مدين'),
      ),
    ]);
    await tester.tap(find.text('الأوامر'));
    await settle(tester);
    expect(find.text('وسيم الحداد'), findsOneWidget);

    await tester.tap(find.byKey(const Key('done-7')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('confirmDone')));
    await settle(tester);
    expect(find.text('نُفذ — بانتظار المزامنة'), findsOneWidget);
    expect((await pumped.select(pumped.outbox).get()).single.kind, 'order_done');
    await db.close();
  });

  testWidgets('day close shows cash collected and the difference', (tester) async {
    final db = await pumpApp(tester, auth: MockAuthRepository(), restoredUser: collectorUser);
    await openSubscriber(tester, 1);
    await tester.tap(find.byKey(const Key('collectPayment')));
    await settle(tester);
    await tester.enterText(find.byKey(const Key('amount')), '50');
    await tester.tap(find.byKey(const Key('confirmPayment')));
    await settle(tester);

    await tester.tap(find.text('اليوم'));
    await settle(tester);
    expect(find.byKey(const Key('cashSum')), findsOneWidget);
    expect(find.text('50.00 ₪'), findsWidgets);
    await tester.enterText(find.byKey(const Key('handedOver')), '45');
    await settle(tester);
    expect(find.text('الفرق: -5.00 ₪'), findsOneWidget);
    await tester.tap(find.byKey(const Key('closeDay')));
    await settle(tester);
    expect((await db.select(db.outbox).get()).map((o) => o.kind), contains('session_close'));
  });

  testWidgets('route, card and payment screens fit at text scale 1.3 in English (LTR)', (tester) async {
    tester.platformDispatcher.textScaleFactorTestValue = 1.3;
    addTearDown(tester.platformDispatcher.clearTextScaleFactorTestValue);
    await pumpApp(tester, auth: MockAuthRepository(), restoredUser: collectorUser, locale: 'en');
    expect(find.text('My route'), findsWidgets);
    await openSubscriber(tester, 1);
    expect(find.text('Take reading'), findsOneWidget);
    await tester.tap(find.byKey(const Key('collectPayment')));
    await settle(tester);
    expect(find.text('Full balance'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });
}
