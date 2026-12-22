import 'package:dukkani/app.dart';
import 'package:dukkani/core/network/api_exception.dart';
import 'package:dukkani/core/providers.dart';
import 'package:dukkani/features/debts/data/debts_repository.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';

import '../support/test_app.dart';

void main() {
  ProviderContainer container(WidgetTester tester) => ProviderScope.containerOf(tester.element(find.byType(DukkaniApp)));

  MockApi offlineApi() {
    final api = MockApi();
    when(() => api.get(any(), query: any(named: 'query'))).thenThrow(ApiException(ApiErrorKind.network));
    when(() => api.get(any())).thenThrow(ApiException(ApiErrorKind.network));
    return api;
  }

  testWidgets('fewer dollars than the total are not accepted as a full payment', (tester) async {
    final db = await pumpDukkani(tester, auth: MockAuthRepository(), restoredUser: cashierUser, online: false, prefs: {'usd_rate': 3.65});
    await tester.tap(find.byKey(const Key('product-1')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('cartBar')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('payButton')));
    await settle(tester);
    await tester.ensureVisible(find.byKey(const Key('usdSwitch')));
    await tester.tap(find.byKey(const Key('usdSwitch')));
    await settle(tester);
    await tester.enterText(find.byKey(const Key('usdTendered')), '1');
    await tester.tap(find.byKey(const Key('confirmSale')));
    await settle(tester);
    expect(await db.select(db.outbox).get(), isEmpty);
    expect(find.text('المبلغ لا يكفي'), findsWidgets);
  });

  testWidgets('a payment above the debt is shown before saving (one zero too many)', (tester) async {
    await pumpDukkani(tester, auth: MockAuthRepository(), restoredUser: cashierUser, online: false, api: offlineApi());
    await tester.tap(find.text('الديون'));
    await settle(tester);
    await tester.tap(find.byKey(const Key('customer-s:10')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('recordPayment')));
    await settle(tester);
    await tester.enterText(find.byKey(const Key('paymentAmount')), '950');
    await settle(tester, frames: 3);
    expect(find.textContaining('المبلغ أكبر من دينه'), findsOneWidget);
    await tester.enterText(find.byKey(const Key('paymentAmount')), '95');
    await settle(tester, frames: 3);
    expect(find.textContaining('المبلغ أكبر من دينه'), findsNothing);
  });

  testWidgets('a search that finds nobody does not claim that nobody owes money', (tester) async {
    await pumpDukkani(tester, auth: MockAuthRepository(), restoredUser: cashierUser, online: false, api: offlineApi());
    await tester.tap(find.text('الديون'));
    await settle(tester);
    await tester.enterText(find.byType(TextField).hitTestable().first, 'سسسس');
    await settle(tester);
    expect(find.text('لا نتائج.'), findsOneWidget);
    expect(find.text('لا أحد عليه دين.'), findsNothing);
  });

  testWidgets('WhatsApp does not open with the old balance while a payment waits to be sent', (tester) async {
    final db = await pumpDukkani(tester, auth: MockAuthRepository(), restoredUser: cashierUser, online: false, api: offlineApi());
    await DebtsRepository(db, MockApi()).recordPayment((await db.customerByKey('s:10'))!, amountMinor: 2000, ilsMinor: 2000);
    await tester.tap(find.text('الديون'));
    await settle(tester);
    await tester.tap(find.byKey(const Key('customer-s:10')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('whatsapp')));
    await settle(tester);
    expect(find.textContaining('الرصيد القديم'), findsOneWidget);
  });

  testWidgets('signing out with unsent records says how many; staying keeps them', (tester) async {
    final auth = MockAuthRepository();
    final db = await pumpDukkani(tester, auth: auth, restoredUser: cashierUser, online: false, api: offlineApi());
    await DebtsRepository(db, MockApi()).recordPayment((await db.customerByKey('s:10'))!, amountMinor: 2000, ilsMinor: 2000);
    await tester.tap(find.text('المزيد'));
    await settle(tester);
    await tester.ensureVisible(find.byKey(const Key('logout')));
    await settle(tester, frames: 3);
    await tester.tap(find.byKey(const Key('logout')));
    await settle(tester);
    expect(find.textContaining('عملية واحدة'), findsOneWidget);
    await tester.tap(find.text('ابقَ حتى تُرفع'));
    await settle(tester);
    verifyNever(auth.logout);
    expect(await db.select(db.outbox).get(), hasLength(1));
  });

  testWidgets('another cashier signing in never gets the first one\'s sales; they return with him', (tester) async {
    final auth = MockAuthRepository();
    final db = await pumpDukkani(tester, auth: auth, restoredUser: cashierUser, online: false, api: offlineApi());
    await DebtsRepository(db, MockApi()).recordPayment((await db.customerByKey('s:10'))!, amountMinor: 2000, ilsMinor: 2000);
    final notifier = container(tester).read(authProvider.notifier);

    notifier.expire();
    when(() => auth.login(any(), any())).thenAnswer((_) async => ownerUser);
    await notifier.login('0590000001', 'x');
    await settle(tester);
    expect(await db.select(db.outbox).get(), isEmpty);
    expect(await db.select(db.customers).get(), isEmpty);

    notifier.expire();
    when(() => auth.login(any(), any())).thenAnswer((_) async => cashierUser);
    await notifier.login('0590000002', 'x');
    await settle(tester);
    expect((await db.select(db.outbox).get()).single.kind, 'payment');
  });
}
