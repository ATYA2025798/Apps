import 'dart:convert';

import 'package:dawai/core/db/app_database.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';

import '../support/test_app.dart';

void main() {
  Future<AppDatabase> open(WidgetTester tester, {bool online = false}) =>
      pumpDawai(tester, auth: MockAuthRepository(), restoredUser: pharmacistUser, online: online);

  testWidgets('offline: tap to add, FEFO shown at checkout, confirm writes the outbox and decrements local stock', (tester) async {
    final db = await open(tester);
    expect(find.text('أنت غير متصل. الصرف يُحفظ على الجهاز ويُرسل لاحقاً.'), findsOneWidget);
    for (var i = 0; i < 5; i++) {
      await tester.tap(find.byKey(const Key('med-1')));
      await settle(tester, frames: 3);
    }
    await tester.tap(find.byKey(const Key('checkoutFab')));
    await settle(tester);
    expect(find.text('EARLY'), findsNothing); // batch numbers shown with prefix
    expect(find.textContaining('EARLY'), findsOneWidget);
    expect(find.textContaining('LATE'), findsOneWidget);
    expect(find.textContaining('EXPIRED'), findsNothing);
    await tester.tap(find.byKey(const Key('confirmDispense')));
    await settle(tester);

    expect(find.text('تم حفظ عملية الصرف'), findsOneWidget);
    final o = (await db.select(db.outbox).get()).single;
    final p = jsonDecode(o.payloadJson) as Map<String, dynamic>;
    expect(p['created_offline'], isTrue);
    expect((p['items'] as List).map((i) => (i['batch_id'], i['quantity'])).toList(), [(10, 4), (11, 1)]);
    final q = {for (final b in await db.batchesFor(1)) b.batchNo: b.quantity};
    expect(q['EARLY'], 0);
    expect(q['LATE'], 9);
  });

  testWidgets('cannot add more than the local valid stock', (tester) async {
    await open(tester);
    for (var i = 0; i < 15; i++) {
      await tester.tap(find.byKey(const Key('med-1')));
      await settle(tester, frames: 2);
    }
    await settle(tester);
    expect(find.text('المتوفر محلياً 14 فقط'), findsWidgets); // 4 + 10, never the 50 expired
  });

  testWidgets('a prescription-only medicine needs the prescription switch', (tester) async {
    final db = await open(tester);
    await tester.tap(find.byKey(const Key('med-2')));
    await settle(tester, frames: 3);
    await tester.tap(find.byKey(const Key('checkoutFab')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('confirmDispense')));
    await settle(tester, frames: 5);
    expect(find.text('في السلة دواء يحتاج وصفة طبية'), findsWidgets);
    expect(await db.select(db.outbox).get(), isEmpty);
    await tester.pump(const Duration(seconds: 5)); // let the snack bar go away
    await settle(tester);
    await tester.ensureVisible(find.byKey(const Key('prescriptionSwitch')));
    await settle(tester, frames: 3);
    await tester.tap(find.byKey(const Key('prescriptionSwitch')));
    await settle(tester, frames: 3);
    await tester.tap(find.byKey(const Key('confirmDispense')));
    await settle(tester);
    expect(jsonDecode((await db.select(db.outbox).get()).single.payloadJson)['with_prescription'], isTrue);
  });

  testWidgets('expiry tab shows batches near expiry with the value at risk', (tester) async {
    await open(tester);
    await tester.tap(find.text('الصلاحية'));
    await settle(tester);
    expect(find.textContaining('EARLY'), findsOneWidget);
    expect(find.textContaining('LATE'), findsNothing);
    expect(find.text('40.00 ₪'), findsOneWidget); // 4 × 10 ₪ purchase price
  });

  testWidgets('receive form validates before queueing', (tester) async {
    final db = await open(tester);
    await tester.tap(find.text('الاستلام'));
    await settle(tester);
    await tester.tap(find.byKey(const Key('saveReceipt')));
    await settle(tester);
    expect(find.text('هذا الحقل مطلوب'), findsWidgets);
    expect(find.text('كمية غير صالحة'), findsOneWidget);
    expect(await db.select(db.outbox).get(), isEmpty);
  });

  testWidgets('sync queue lists pending dispenses', (tester) async {
    await open(tester);
    await tester.tap(find.byKey(const Key('med-1')));
    await settle(tester, frames: 3);
    await tester.tap(find.byKey(const Key('checkoutFab')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('confirmDispense')));
    await settle(tester);
    await tester.tap(find.text('المزيد'));
    await settle(tester);
    await tester.tap(find.byKey(const Key('syncTile')));
    await settle(tester);
    expect(find.byKey(const Key('pendingCount')), findsOneWidget);
    expect(tester.widget<Text>(find.byKey(const Key('pendingCount'))).data, '1');
  });
}
