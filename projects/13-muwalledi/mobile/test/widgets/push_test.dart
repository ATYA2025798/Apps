import 'package:flutter_test/flutter_test.dart';
import 'package:mocktail/mocktail.dart';
import 'package:muwalledi/core/network/api_exception.dart';
import 'package:muwalledi/core/push/push_service.dart';
import 'package:muwalledi/features/auth/data/app_user.dart';
import 'package:muwalledi/features/auth/presentation/login_screen.dart';
import 'package:muwalledi/features/collector/presentation/orders_screen.dart';
import 'package:muwalledi/features/collector/presentation/route_screen.dart';
import 'package:muwalledi/features/subscriber/presentation/account_screen.dart';
import 'package:muwalledi/features/subscriber/presentation/bills_screen.dart';

import '../support/fake_push.dart';
import '../support/test_app.dart';

const _bill = PushMessage(data: {'kind': 'bill_issued'}, title: 'صدرت فاتورتك الجديدة');
const _payment = PushMessage(data: {'kind': 'payment_recorded'}, title: 'سُجّلت دفعتك');
const _order = PushMessage(data: {'kind': 'order_assigned'}, title: 'أمر قطع جديد لك');
const _staff = AppUser(id: 1, name: 'المالك', phone: '0590000001', roleName: 'admin');

void main() {
  late MockApi api;

  setUp(() {
    api = MockApi();
    when(() => api.post(any(), data: any(named: 'data'))).thenAnswer((_) async => {});
    when(() => api.get(any())).thenThrow(ApiException(ApiErrorKind.network));
  });

  Future<void> open(WidgetTester tester, FakePush push, {AppUser? user, void Function()? onSync}) =>
      pumpApp(tester, auth: MockAuthRepository(), restoredUser: user, api: api, push: push, onSync: onSync);

  for (final user in [subscriberAppUser, collectorUser]) {
    testWidgets('a signed-in ${user.roleName} is asked once and registered, again when the id changes', (tester) async {
      final push = FakePush(available: true);
      await open(tester, push, user: user);
      expect(push.asked, 1);
      push.renewed.add('phone-1'); // Firebase repeats what the server already has
      await settle(tester);
      verify(() => api.post('/push-devices', data: {'installation_id': 'phone-1'})).called(1);

      push.renewed.add('phone-2');
      await settle(tester);
      verify(() => api.post('/push-devices', data: {'installation_id': 'phone-2'})).called(1);
    });
  }

  testWidgets('other roles are never asked', (tester) async {
    final push = FakePush(available: true);
    await open(tester, push, user: _staff);
    expect(push.asked, 0);
    verifyNever(() => api.post('/push-devices', data: any(named: 'data')));
  });

  testWidgets('a server that does not answer breaks nothing', (tester) async {
    when(() => api.post(any(), data: any(named: 'data'))).thenThrow(ApiException(ApiErrorKind.network));
    await open(tester, FakePush(available: true), user: collectorUser);
    expect(tester.takeException(), isNull);
    expect(find.byType(RouteScreen), findsOneWidget);
  });

  testWidgets('a signed-out phone is forgotten once and ignores taps', (tester) async {
    final push = FakePush(available: true);
    await open(tester, push);
    expect(push.forgotten, 1);
    push.tappedNow.add(_bill);
    await settle(tester);
    expect(find.byType(LoginScreen), findsOneWidget);
  });

  testWidgets('the tap that starts the app opens the bills, a payment opens the account', (tester) async {
    final push = FakePush(available: true, launch: _bill);
    await open(tester, push, user: subscriberAppUser);
    expect(find.byType(BillsScreen), findsOneWidget);
    push.tappedNow.add(_payment);
    await settle(tester);
    expect(find.byType(AccountScreen), findsOneWidget);
    expect(find.byType(BillsScreen), findsNothing);
  });

  testWidgets('an order opens the collector\'s orders and fetches them', (tester) async {
    final push = FakePush(available: true);
    var syncs = 0;
    await open(tester, push, user: collectorUser, onSync: () => syncs++);
    syncs = 0;
    push.tappedNow.add(_order);
    await settle(tester);
    expect(find.byType(OrdersScreen), findsOneWidget);
    expect(syncs, 1);
  });

  testWidgets('while the app is open a bar shows the news and the screen refreshes', (tester) async {
    final push = FakePush(available: true);
    await open(tester, push, user: subscriberAppUser);
    clearInteractions(api);
    push.receivedNow.add(_bill);
    await settle(tester);
    expect(find.text('صدرت فاتورتك الجديدة'), findsOneWidget);
    verify(() => api.get('/me/account')).called(1);

    await tester.tap(find.text('فواتيري').first);
    await settle(tester);
    expect(find.byType(BillsScreen), findsOneWidget);
  });

  testWidgets('while the app is open a new order reaches the collector\'s list', (tester) async {
    final push = FakePush(available: true);
    var syncs = 0;
    await open(tester, push, user: collectorUser, onSync: () => syncs++);
    syncs = 0;
    push.receivedNow.add(_order);
    await settle(tester);
    expect(find.text('أمر قطع جديد لك'), findsOneWidget);
    expect(syncs, 1);
  });
}
