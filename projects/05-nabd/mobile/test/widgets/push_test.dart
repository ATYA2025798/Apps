import 'package:flutter_test/flutter_test.dart';
import 'package:mocktail/mocktail.dart';
import 'package:nabd/core/network/api_exception.dart';
import 'package:nabd/core/push/push_service.dart';
import 'package:nabd/features/auth/presentation/login_screen.dart';
import 'package:nabd/features/donor/presentation/notifications_screen.dart';
import 'package:nabd/features/donor/presentation/request_detail_screen.dart';

import '../support/fake_push.dart';
import '../support/test_app.dart';

const _request = PushMessage(data: {'kind': 'new_request', 'request_id': '11'}, title: 'مطلوب متبرع');

void main() {
  late MockApi api;

  setUp(() {
    api = MockApi();
    when(() => api.post(any(), data: any(named: 'data'))).thenAnswer((_) async => {});
  });

  testWidgets('a signed-in donor is asked once and the phone is registered, again when the id changes', (tester) async {
    final push = FakePush(available: true);
    await pumpNabd(tester, auth: MockAuthRepository(), restoredUser: donorUser, push: push, api: api);
    expect(push.asked, 1);
    push.renewed.add('phone-1'); // Firebase repeats what the server already has
    await settle(tester);
    verify(() => api.post('/push-devices', data: {'installation_id': 'phone-1'})).called(1);

    push.renewed.add('phone-2');
    await settle(tester);
    verify(() => api.post('/push-devices', data: {'installation_id': 'phone-2'})).called(1);
  });

  testWidgets('nobody is asked before finishing registration', (tester) async {
    final push = FakePush(available: true);
    await pumpNabd(tester, auth: MockAuthRepository(), restoredUser: newDonorUser, push: push, api: api);
    expect(push.asked, 0);
  });

  testWidgets('a server that does not answer breaks nothing', (tester) async {
    when(() => api.post(any(), data: any(named: 'data'))).thenThrow(ApiException(ApiErrorKind.network));
    await pumpNabd(tester, auth: MockAuthRepository(), restoredUser: donorUser, push: FakePush(available: true), api: api);
    expect(tester.takeException(), isNull);
    expect(find.byType(LoginScreen), findsNothing);
  });

  testWidgets('a signed-out phone is forgotten once and ignores taps', (tester) async {
    final push = FakePush(available: true);
    await pumpNabd(tester, auth: MockAuthRepository(), push: push, api: api);
    expect(push.forgotten, 1);
    push.tappedNow.add(_request);
    await settle(tester);
    expect(find.byType(LoginScreen), findsOneWidget);
  });

  testWidgets('the tap that starts the app opens the request', (tester) async {
    final repo = donorRepo();
    when(() => repo.request(11)).thenAnswer((_) async => request());
    final push = FakePush(available: true, launch: _request);
    await pumpNabd(tester, auth: MockAuthRepository(), restoredUser: donorUser, repo: repo, push: push, api: api);
    expect(find.byType(RequestDetailScreen), findsOneWidget);
  });

  testWidgets('while the app is open a bar shows the news and refreshes the screen', (tester) async {
    final repo = donorRepo();
    final push = FakePush(available: true);
    await pumpNabd(tester, auth: MockAuthRepository(), restoredUser: donorUser, repo: repo, push: push, api: api);
    clearInteractions(repo);

    push.receivedNow.add(_request);
    await settle(tester);
    expect(find.text('مطلوب متبرع'), findsOneWidget);
    verify(() => repo.notifications()).called(greaterThan(0));

    push.tappedNow.add(const PushMessage(data: {'kind': 'donation_confirmed', 'request_id': '11'}));
    await settle(tester);
    expect(find.byType(NotificationsScreen), findsOneWidget);
  });
}
