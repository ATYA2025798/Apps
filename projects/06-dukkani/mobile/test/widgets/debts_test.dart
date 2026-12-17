import 'dart:convert';

import 'package:dukkani/core/network/api_exception.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';

import '../support/test_app.dart';

MockApi offlineApi() {
  final api = MockApi();
  when(() => api.get(any(), query: any(named: 'query'))).thenThrow(ApiException(ApiErrorKind.network));
  return api;
}

void main() {
  testWidgets('lists customers in debt with their balance', (tester) async {
    await pumpDukkani(tester, auth: MockAuthRepository(), restoredUser: cashierUser, online: false, api: offlineApi());
    await tester.tap(find.text('الديون'));
    await settle(tester);
    expect(find.text('سامي الخطيب'), findsOneWidget);
    expect(find.text('95.00 ₪'), findsWidgets);
    expect(find.text('ريم النجار'), findsNothing); // no balance → hidden by the "in debt" filter
    await tester.tap(find.byKey(const Key('debtOnlyChip')));
    await settle(tester);
    expect(find.text('ريم النجار'), findsOneWidget);
  });

  testWidgets('a payment taken offline lowers the shown balance immediately and waits in the outbox', (tester) async {
    final db = await pumpDukkani(tester, auth: MockAuthRepository(), restoredUser: cashierUser, online: false, api: offlineApi());
    await tester.tap(find.text('الديون'));
    await settle(tester);
    await tester.tap(find.byKey(const Key('customer-s:10')));
    await settle(tester);
    expect(find.textContaining('كشف الحساب يحتاج اتصالاً'), findsOneWidget);

    await tester.tap(find.byKey(const Key('recordPayment')));
    await settle(tester);
    await tester.enterText(find.byKey(const Key('paymentAmount')), '20');
    await settle(tester, frames: 3);
    await tester.tap(find.byKey(const Key('paymentOk')));
    await settle(tester);

    expect(find.text('75.00 ₪'), findsWidgets);
    final o = await db.select(db.outbox).getSingle();
    expect(o.kind, 'payment');
    expect((jsonDecode(o.payloadJson) as Map)['amount_minor'], 2000);
  });

  testWidgets('adds a new customer offline', (tester) async {
    final db = await pumpDukkani(tester, auth: MockAuthRepository(), restoredUser: cashierUser, online: false, api: offlineApi());
    await tester.tap(find.text('الديون'));
    await settle(tester);
    await tester.tap(find.byKey(const Key('addCustomer')));
    await settle(tester);
    await tester.enterText(find.byKey(const Key('newCustomerName')), 'أمل الشريف');
    await tester.tap(find.byKey(const Key('saveCustomer')));
    await settle(tester);
    expect(find.text('أمل الشريف'), findsWidgets);
    expect((await db.select(db.outbox).getSingle()).kind, 'customer');
  });
}
