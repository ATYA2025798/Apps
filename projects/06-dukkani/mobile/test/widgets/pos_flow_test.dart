import 'dart:convert';

import 'package:dukkani/core/db/app_database.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';

import '../support/test_app.dart';

void main() {
  Future<List<OutboxData>> outbox(AppDatabase db) => db.select(db.outbox).get();

  testWidgets('cash sale offline: tap products → cart → pay → receipt, saved in the outbox', (tester) async {
    final db = await pumpDukkani(tester, auth: MockAuthRepository(), restoredUser: cashierUser, online: false);
    expect(find.textContaining('أنت غير متصل'), findsOneWidget);

    await tester.tap(find.byKey(const Key('product-1')));
    await tester.tap(find.byKey(const Key('product-1')));
    await settle(tester);
    expect(find.text('13.00 ₪'), findsWidgets);

    await tester.tap(find.byKey(const Key('cartBar')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('payButton')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('confirmSale')));
    await settle(tester);

    expect(find.text('الإيصال'), findsOneWidget);
    expect(find.textContaining('يُرقّم بعد المزامنة'), findsOneWidget);
    final o = (await outbox(db)).single;
    final p = jsonDecode(o.payloadJson) as Map<String, dynamic>;
    expect(p['payment_method'], 'cash');
    expect(p['created_offline'], isTrue);
    expect(p['paid_cash_minor'], 1300);
    expect((await (db.select(db.products)..where((x) => x.id.equals(1))).getSingle()).stockMilli, 18000);
  });

  testWidgets('weighed products ask for the weight', (tester) async {
    await pumpDukkani(tester, auth: MockAuthRepository(), restoredUser: cashierUser);
    await tester.tap(find.byKey(const Key('product-2')));
    await settle(tester);
    await tester.enterText(find.byKey(const Key('weightField')), '1.25');
    await settle(tester, frames: 3);
    await tester.tap(find.byKey(const Key('weightOk')));
    await settle(tester);
    expect(find.text('10.00 ₪'), findsWidgets);
  });

  testWidgets('a credit sale needs a customer', (tester) async {
    await pumpDukkani(tester, auth: MockAuthRepository(), restoredUser: cashierUser);
    await tester.tap(find.byKey(const Key('product-1')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('cartBar')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('payButton')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('method-debt')));
    await settle(tester, frames: 3);
    await tester.tap(find.byKey(const Key('confirmSale')));
    await settle(tester);
    expect(find.text('البيع بالدين يحتاج اختيار زبون.'), findsOneWidget);
  });

  testWidgets('cashier over the credit limit must enter the owner PIN (offline: sent with the sale)', (tester) async {
    final db = await pumpDukkani(tester, auth: MockAuthRepository(), restoredUser: cashierUser, online: false);
    await tester.tap(find.byKey(const Key('product-1')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('cartBar')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('payButton')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('method-debt')));
    await tester.tap(find.byKey(const Key('chooseCustomer')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('pick-s:10'))); // balance 95.00, limit 100.00
    await settle(tester);
    await tester.tap(find.byKey(const Key('confirmSale')));
    await settle(tester);

    expect(find.text('تجاوز حد الائتمان'), findsOneWidget);
    await tester.enterText(find.byKey(const Key('pinField')), '1234');
    await tester.tap(find.byKey(const Key('pinOk')));
    await settle(tester);

    final p = jsonDecode((await outbox(db)).single.payloadJson) as Map<String, dynamic>;
    expect(p['owner_pin'], '1234');
    expect(p['customer_id'], 10);
    expect((await outbox(db)).single.amountMinor, 650);
  });

  testWidgets('online: a wrong PIN is refused before the sale is recorded', (tester) async {
    final api = MockApi();
    when(() => api.post('/auth/verify-pin', data: any(named: 'data'))).thenAnswer((_) async => {'valid': false});
    final db = await pumpDukkani(tester, auth: MockAuthRepository(), restoredUser: cashierUser, api: api);
    await tester.tap(find.byKey(const Key('product-1')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('cartBar')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('payButton')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('method-debt')));
    await tester.tap(find.byKey(const Key('chooseCustomer')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('pick-s:10')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('confirmSale')));
    await settle(tester);
    await tester.enterText(find.byKey(const Key('pinField')), '9999');
    await tester.tap(find.byKey(const Key('pinOk')));
    await settle(tester);

    expect(find.text('الرمز غير صحيح'), findsOneWidget);
    expect(await outbox(db), isEmpty);
  });

  testWidgets('the owner sells over the limit without a PIN', (tester) async {
    final db = await pumpDukkani(tester, auth: MockAuthRepository(), restoredUser: ownerUser, online: false);
    await tester.tap(find.byKey(const Key('product-1')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('cartBar')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('payButton')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('method-debt')));
    await tester.tap(find.byKey(const Key('chooseCustomer')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('pick-s:10')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('confirmSale')));
    await settle(tester);
    expect(find.text('تجاوز حد الائتمان'), findsNothing);
    expect(await outbox(db), hasLength(1));
  });
}
