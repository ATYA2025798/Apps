import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';
import 'package:wassel/app.dart';
import 'package:wassel/core/providers.dart';
import 'package:wassel/features/auth/data/app_user.dart';
import 'package:wassel/features/custody/data/custody_repository.dart';
import 'package:wassel/features/orders/data/driver_order.dart';

import '../support/test_app.dart';

const otherDriver = AppUser(id: 8, name: 'سائق آخر', phone: '0590000008', roles: ['driver'], driver: {'id': 2, 'status': 'available'});

void main() {
  setUpAll(registerFallbacks);

  ProviderContainer container(WidgetTester tester) => ProviderScope.containerOf(tester.element(find.byType(WasselApp)));

  Future<void> deliverOffline(TestHarness h) async =>
      h.orders.act((await h.orders.watchOrder(1).first)!, OrderStatus.delivered, payload: {'collected_amount': 6000});

  testWidgets('custody tells the driver about cash of deliveries not sent yet, and reloads after a sync', (tester) async {
    final h = await pumpWassel(tester, auth: MockAuthRepository(), restoredUser: driverUser, orders: [orderJson(1, status: 'on_the_way')]);
    await tester.runAsync(() => deliverOffline(h));
    await tester.tap(find.text('عهدتي').last);
    await settle(tester);
    expect(find.byKey(const Key('unsentCash')), findsOneWidget);
    expect(find.textContaining('60.00'), findsOneWidget);

    clearInteractions(h.custody);
    container(tester).read(syncTickProvider.notifier).bump();
    await settle(tester);
    verify(() => h.custody.today()).called(1);
  });

  testWidgets('a prepaid day: the company pays the driver, no negative amount to hand over', (tester) async {
    await pumpWassel(
      tester,
      auth: MockAuthRepository(),
      restoredUser: driverUser,
      custody: Custody({'cash_on_hand': 0, 'commission': 400, 'to_hand_over': -400}),
    );
    await tester.tap(find.text('عهدتي').last);
    await settle(tester);
    expect(find.text('تدفع لك الشركة'), findsOneWidget);
    expect(find.textContaining('-4.00'), findsNothing);
  });

  testWidgets('logout tries to send first, then says how many would be lost; staying keeps them', (tester) async {
    final auth = MockAuthRepository();
    when(auth.logout).thenAnswer((_) async {});
    final h = await pumpWassel(tester, auth: auth, restoredUser: driverUser, orders: [orderJson(1, status: 'on_the_way')]);
    await tester.runAsync(() => deliverOffline(h));
    await tester.tap(find.byIcon(Icons.person_rounded).last);
    await settle(tester);
    final syncs = h.syncCalls.length;
    await tester.ensureVisible(find.byKey(const Key('logout')));
    await tester.tap(find.byKey(const Key('logout')));
    await settle(tester);
    expect(h.syncCalls.length, syncs + 1);
    expect(find.textContaining('تغيير واحد'), findsOneWidget);

    await tester.tap(find.text('ابقَ حتى تُرسل'));
    await settle(tester);
    verifyNever(auth.logout);
    expect(await tester.runAsync(h.db.pending), hasLength(1));
  });

  testWidgets('another driver signing in never gets the first one\'s queue; it returns with its owner', (tester) async {
    final auth = MockAuthRepository();
    final h = await pumpWassel(tester, auth: auth, restoredUser: driverUser, orders: [orderJson(1, status: 'on_the_way')]);
    await tester.runAsync(() => deliverOffline(h));
    final notifier = container(tester).read(authProvider.notifier);

    notifier.expire();
    when(() => auth.login(any(), any())).thenAnswer((_) async => otherDriver);
    await tester.runAsync(() => notifier.login('0590000008', 'x'));
    expect(await tester.runAsync(h.db.pending), isEmpty);
    expect(await tester.runAsync(() => h.db.order(1)), isNull);

    notifier.expire();
    when(() => auth.login(any(), any())).thenAnswer((_) async => driverUser);
    await tester.runAsync(() => notifier.login('0590000004', 'x'));
    expect((await tester.runAsync(h.db.pending))!.single.orderId, 1);
    await settle(tester);
  });
}
