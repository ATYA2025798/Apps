import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';
import 'package:wassel/features/custody/data/custody_repository.dart';
import 'package:wassel/features/orders/data/driver_order.dart';

import '../support/test_app.dart';

void main() {
  setUpAll(registerFallbacks);

  testWidgets('my orders: on the way first, amount to collect, location chip', (tester) async {
    final h = await pumpWassel(
      tester,
      auth: MockAuthRepository(),
      restoredUser: driverUser,
      orders: [
        orderJson(1),
        orderJson(2, status: 'on_the_way', cod: 0, payer: 'merchant'),
      ],
    );
    final first = tester.getTopLeft(find.byKey(const Key('order-2'))).dy;
    final second = tester.getTopLeft(find.byKey(const Key('order-1'))).dy;
    expect(first, lessThan(second));
    expect(find.text('60.00 ₪'), findsOneWidget);
    expect(find.text('مدفوع مسبقاً، لا تحصيل'), findsOneWidget);
    // an order is on the way → location sharing is on
    expect(h.source.started, isTrue);
    expect(find.text('مشاركة الموقع مفعّلة، طلب في الطريق'), findsOneWidget);
  });

  testWidgets('no order on the way → location is not shared', (tester) async {
    final h = await pumpWassel(tester, auth: MockAuthRepository(), restoredUser: driverUser, orders: [orderJson(1)]);
    expect(h.source.started, isFalse);
    expect(find.text('لا نشارك موقعك إلا أثناء توصيل طلب'), findsOneWidget);
  });

  testWidgets('order detail shows the description, call and maps buttons, and moves one step (offline-first)', (tester) async {
    final h = await pumpWassel(tester, auth: MockAuthRepository(), restoredUser: driverUser, orders: [orderJson(1)], online: false);
    await tester.tap(find.byKey(const Key('order-1')));
    await settle(tester);

    expect(find.byKey(const Key('addressDescription')), findsOneWidget);
    expect(find.text('قرب مسجد النور، عمارة الأمل، الطابق الثاني'), findsWidgets);
    expect(find.byKey(const Key('callCustomer')), findsOneWidget);
    expect(find.byKey(const Key('openMaps')), findsOneWidget);
    expect(find.byKey(const Key('failButton')), findsNothing); // not before pick-up

    await tester.tap(find.byKey(const Key('nextStep')));
    await settle(tester);
    expect(find.text('حُفظ على الجهاز وسيُرسل عند عودة الاتصال'), findsOneWidget);
    expect(find.text('انطلقت إلى الزبون'), findsOneWidget);
    expect(h.orders.acts.single.to, OrderStatus.pickedUp);
    expect(find.descendant(of: find.byType(Badge), matching: find.text('1')), findsOneWidget); // waiting in the outbox
    expect(h.syncCalls, isNotEmpty);
    await tester.pump(const Duration(seconds: 3)); // let the snack bar go
    await settle(tester);

    await tester.tap(find.byKey(const Key('nextStep')));
    await settle(tester);
    expect(find.text('تم التسليم'), findsWidgets);
    expect(h.source.started, isTrue); // on the way → tracking starts
  });

  testWidgets('without a pin the driver is told to follow the description', (tester) async {
    await pumpWassel(tester, auth: MockAuthRepository(), restoredUser: driverUser, orders: [orderJson(1, pin: false)]);
    await tester.tap(find.byKey(const Key('order-1')));
    await settle(tester);
    expect(find.byKey(const Key('openMaps')), findsNothing);
    expect(find.text('لا يوجد دبوس، اعتمد على الوصف'), findsOneWidget);
  });

  testWidgets('delivery: recipient required; a different amount requires a note; queued with the photo', (tester) async {
    // A tall phone (412×915 dp) so the whole proof form is built.
    tester.view.physicalSize = const Size(1236, 2745);
    tester.view.devicePixelRatio = 3;
    addTearDown(tester.view.reset);
    final h = await pumpWassel(
      tester,
      auth: MockAuthRepository(),
      restoredUser: driverUser,
      orders: [orderJson(1, status: 'on_the_way')],
      photoPath: '/tmp/proof.jpg',
    );
    await tester.tap(find.byKey(const Key('order-1')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('nextStep')));
    await settle(tester);
    expect(find.text('إثبات التسليم'), findsOneWidget);
    expect(find.text('W-000001'), findsWidgets);
    expect(
      tester
          .widget<EditableText>(find.descendant(of: find.byKey(const Key('collectedAmount')), matching: find.byType(EditableText)))
          .controller
          .text,
      '60',
    );

    await tester.tap(find.byKey(const Key('takePhoto')));
    await settle(tester);
    await tester.ensureVisible(find.byKey(const Key('confirmDelivery')));
    await tester.tap(find.byKey(const Key('confirmDelivery')));
    await settle(tester);
    expect(find.text('هذا الحقل مطلوب'), findsOneWidget);

    await tester.enterText(find.byKey(const Key('recipientName')), 'أم محمد');
    await tester.enterText(find.byKey(const Key('collectedAmount')), '55');
    await tester.ensureVisible(find.byKey(const Key('confirmDelivery')));
    await tester.tap(find.byKey(const Key('confirmDelivery')));
    await settle(tester);
    expect(find.text('المبلغ مختلف عن المطلوب، اكتب السبب'), findsWidgets);
    expect(h.orders.acts, isEmpty);

    await tester.enterText(find.byKey(const Key('deliverNote')), 'الزبون دفع 55 فقط');
    await tester.ensureVisible(find.byKey(const Key('confirmDelivery')));
    await tester.tap(find.byKey(const Key('confirmDelivery')));
    await settle(tester);

    final queued = h.orders.acts.single;
    expect(queued.to, OrderStatus.delivered);
    expect(queued.photoPath, '/tmp/proof.jpg');
    expect(queued.payload, {'recipient_name': 'أم محمد', 'collected_amount': 5500, 'note': 'الزبون دفع 55 فقط'});
    // delivered → no longer active, and tracking stops
    expect(find.byKey(const Key('order-1')), findsNothing);
    expect(h.source.started, isFalse);
  });

  testWidgets('failure needs a reason; the second attempt warns about the return', (tester) async {
    tester.view.physicalSize = const Size(1236, 2745);
    tester.view.devicePixelRatio = 3;
    addTearDown(tester.view.reset);
    final h = await pumpWassel(
      tester,
      auth: MockAuthRepository(),
      restoredUser: driverUser,
      orders: [orderJson(1, status: 'on_the_way', attempts: 1)],
    );
    await tester.tap(find.byKey(const Key('order-1')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('failButton')));
    await settle(tester);
    expect(find.text('هذه المحاولة الثانية، سيُعاد الطلب إلى المتجر تلقائياً.'), findsOneWidget);
    expect(tester.widget<FilledButton>(find.byKey(const Key('confirmFail'))).onPressed, isNull);

    await tester.tap(find.byKey(const Key('reason-other')));
    await settle(tester);
    await tester.ensureVisible(find.byKey(const Key('confirmFail')));
    await tester.tap(find.byKey(const Key('confirmFail')));
    await settle(tester);
    expect(find.text('اكتب السبب'), findsOneWidget);

    await tester.tap(find.byKey(const Key('reason-no_answer')));
    await settle(tester);
    await tester.ensureVisible(find.byKey(const Key('confirmFail')));
    await tester.tap(find.byKey(const Key('confirmFail')));
    await settle(tester);
    final queued = h.orders.acts.single;
    expect(queued.to, OrderStatus.failed);
    expect(queued.payload['reason'], 'no_answer');
  });

  testWidgets('custody: to hand over, cash on hand, commission', (tester) async {
    await pumpWassel(
      tester,
      auth: MockAuthRepository(),
      restoredUser: driverUser,
      custody: Custody({
        'cash_on_hand': 12000,
        'commission': 800,
        'to_hand_over': 11200,
        'active_orders': 1,
        'open': {'id': 5, 'date': '2026-12-17', 'status': 'open'},
        'open_orders': [
          {'id': 1, 'number': 'W-000001', 'status': 'delivered', 'collected_amount': 6000, 'driver_commission': 400},
          {'id': 2, 'number': 'W-000002', 'status': 'delivered', 'collected_amount': 6000, 'driver_commission': 400},
        ],
        'closed_today': [],
      }),
    );
    await tester.tap(find.text('عهدتي'));
    await settle(tester);
    expect(find.text('112.00 ₪'), findsOneWidget);
    expect(find.text('120.00 ₪'), findsOneWidget);
    expect(find.text('8.00 ₪'), findsOneWidget);
    expect(find.text('W-000002'), findsOneWidget);
  });

  testWidgets('the availability switch calls the API and updates the label', (tester) async {
    final h = await pumpWassel(tester, auth: MockAuthRepository(), restoredUser: driverUser);
    when(() => h.custody.setAvailable(false)).thenAnswer((_) async => 'offline');
    expect(find.text('متاح لاستلام الطلبات'), findsOneWidget);
    await tester.tap(find.byKey(const Key('availableSwitch')));
    await settle(tester);
    verify(() => h.custody.setAvailable(false)).called(1);
    expect(find.text('غير متصل، لن تصلك طلبات جديدة'), findsOneWidget);
  });

  testWidgets('history and profile tabs open', (tester) async {
    await pumpWassel(tester, auth: MockAuthRepository(), restoredUser: driverUser);
    await tester.tap(find.text('السجل'));
    await settle(tester);
    expect(find.text('التسويات'), findsOneWidget);
    await tester.tap(find.text('حسابي'));
    await settle(tester);
    expect(find.text('دراجة نارية'), findsOneWidget);
    expect(DriverOrder(orderJson(9)).number, 'W-000009');
  });
}
