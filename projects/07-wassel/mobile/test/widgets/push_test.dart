import 'package:flutter_test/flutter_test.dart';
import 'package:mocktail/mocktail.dart';
import 'package:wassel/core/network/api_exception.dart';
import 'package:wassel/core/push/push_service.dart';
import 'package:wassel/features/auth/presentation/login_screen.dart';
import 'package:wassel/features/orders/presentation/order_detail_screen.dart';
import 'package:wassel/features/orders/presentation/orders_screen.dart';

import '../support/fake_push.dart';
import '../support/test_app.dart';

const _assigned = PushMessage(data: {'kind': 'order_assigned', 'order_id': '11'}, title: 'طلب جديد لك');
const _cancelled = PushMessage(data: {'kind': 'order_cancelled', 'order_id': '11'}, title: 'أُلغي طلب معك');

void main() {
  late MockApi api;

  setUpAll(registerFallbacks);

  setUp(() {
    api = MockApi();
    when(() => api.post(any(), data: any(named: 'data'))).thenAnswer((_) async => {});
  });

  testWidgets('a signed-in driver is asked once and the phone is registered, again when the id changes', (tester) async {
    final push = FakePush(available: true);
    await pumpWassel(tester, auth: MockAuthRepository(), restoredUser: driverUser, push: push, api: api);
    expect(push.asked, 1);
    push.renewed.add('phone-1'); // Firebase repeats what the server already has
    await settle(tester);
    verify(() => api.post('/push-devices', data: {'installation_id': 'phone-1'})).called(1);

    push.renewed.add('phone-2');
    await settle(tester);
    verify(() => api.post('/push-devices', data: {'installation_id': 'phone-2'})).called(1);
  });

  testWidgets('only drivers are asked', (tester) async {
    final push = FakePush(available: true);
    await pumpWassel(tester, auth: MockAuthRepository(), restoredUser: merchantUser, push: push, api: api);
    expect(push.asked, 0);
    verifyNever(() => api.post('/push-devices', data: any(named: 'data')));
  });

  testWidgets('a server that does not answer breaks nothing', (tester) async {
    when(() => api.post(any(), data: any(named: 'data'))).thenThrow(ApiException(ApiErrorKind.network));
    await pumpWassel(tester, auth: MockAuthRepository(), restoredUser: driverUser, push: FakePush(available: true), api: api);
    expect(tester.takeException(), isNull);
    expect(find.byType(OrdersScreen), findsOneWidget);
  });

  testWidgets('a signed-out phone is forgotten once and ignores taps', (tester) async {
    final push = FakePush(available: true);
    await pumpWassel(tester, auth: MockAuthRepository(), push: push, api: api);
    expect(push.forgotten, 1);
    push.tappedNow.add(_assigned);
    await settle(tester);
    expect(find.byType(LoginScreen), findsOneWidget);
  });

  testWidgets('the tap that starts the app opens the order', (tester) async {
    final push = FakePush(available: true, launch: _assigned);
    await pumpWassel(tester, auth: MockAuthRepository(), restoredUser: driverUser, orders: [orderJson(11)], push: push, api: api);
    expect(find.byType(OrderDetailScreen), findsOneWidget);
  });

  testWidgets('an order that went to someone else opens the list instead', (tester) async {
    final push = FakePush(available: true);
    final h = await pumpWassel(tester, auth: MockAuthRepository(), restoredUser: driverUser, orders: [orderJson(11)], push: push, api: api);
    h.orders.fetchError = ApiErrorKind.forbidden;
    push.tappedNow.add(_assigned);
    await settle(tester);
    expect(find.byType(OrderDetailScreen), findsNothing);
    expect(find.byType(OrdersScreen), findsOneWidget);
  });

  testWidgets('a cancelled order opens the list, also from the order itself', (tester) async {
    final push = FakePush(available: true);
    await pumpWassel(tester, auth: MockAuthRepository(), restoredUser: driverUser, orders: [orderJson(11)], push: push, api: api);
    push.tappedNow.add(_assigned);
    await settle(tester);
    expect(find.byType(OrderDetailScreen), findsOneWidget);
    push.tappedNow.add(_cancelled);
    await settle(tester);
    expect(find.byType(OrderDetailScreen), findsNothing);
  });

  testWidgets('while the app is open a bar shows the news and the list refreshes', (tester) async {
    final push = FakePush(available: true);
    final h = await pumpWassel(tester, auth: MockAuthRepository(), restoredUser: driverUser, push: push, api: api);
    h.syncCalls.clear();
    push.receivedNow.add(_assigned);
    await settle(tester);
    expect(find.text('طلب جديد لك'), findsOneWidget);
    expect(h.syncCalls, isNotEmpty);
  });
}
