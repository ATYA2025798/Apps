import 'package:eyadati/core/push/push_service.dart';
import 'package:eyadati/features/auth/presentation/login_screen.dart';
import 'package:eyadati/features/ticket/presentation/ticket_screen.dart';
import 'package:flutter/widgets.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mocktail/mocktail.dart';

import '../support/fake_push.dart';
import '../support/test_app.dart';

const _near = PushMessage(data: {'type': 'turn_approaching', 'ticket_id': '9'}, title: 'اقترب دورك — رقمك 10');

void main() {
  late MockApi api;

  setUp(() {
    api = MockApi();
    when(() => api.get(any(), query: any(named: 'query'))).thenAnswer((_) async => {'data': <dynamic>[]});
    when(() => api.get('/me/queue', query: any(named: 'query'))).thenAnswer((_) async => myQueueJson());
    when(() => api.get('/doctor/queue', query: any(named: 'query'))).thenAnswer((_) async => doctorQueueJson());
    when(() => api.post(any(), data: any(named: 'data'))).thenAnswer((_) async => {});
  });

  testWidgets('a patient is asked once and the phone is registered; a doctor is not', (tester) async {
    final doctor = FakePush(available: true);
    await pumpEyadati(tester, auth: MockAuthRepository(), restoredUser: doctorUser, push: doctor, api: api);
    expect(doctor.asked, 0);
    verifyNever(() => api.post('/push-devices', data: any(named: 'data')));

    final push = FakePush(available: true);
    await tester.pumpWidget(const SizedBox());
    await pumpEyadati(tester, auth: MockAuthRepository(), restoredUser: patientUser, push: push, api: api);
    expect(push.asked, 1);
    verify(() => api.post('/push-devices', data: {'installation_id': 'phone-1'})).called(1);
  });

  testWidgets('a signed-out phone is forgotten and ignores taps', (tester) async {
    final push = FakePush(available: true);
    await pumpEyadati(tester, auth: MockAuthRepository(), push: push, api: api);
    expect(push.forgotten, 1);
    push.tappedNow.add(_near);
    await settle(tester);
    expect(find.byType(LoginScreen), findsOneWidget);
  });

  testWidgets('the tap that starts the app opens my turn', (tester) async {
    await pumpEyadati(
      tester,
      auth: MockAuthRepository(),
      restoredUser: patientUser,
      push: FakePush(available: true, launch: _near),
      api: api,
    );
    expect(find.byType(TicketScreen), findsOneWidget);
  });

  testWidgets('a tap from another tab comes back to my turn', (tester) async {
    final push = FakePush(available: true);
    await pumpEyadati(tester, auth: MockAuthRepository(), restoredUser: patientUser, push: push, api: api);
    await tester.tap(find.text('حسابي'));
    await settle(tester);
    expect(find.byType(TicketScreen), findsNothing);
    push.tappedNow.add(_near);
    await settle(tester);
    expect(find.byType(TicketScreen), findsOneWidget);
  });

  testWidgets('while the app is open a bar shows the alert and the turn reloads', (tester) async {
    final push = FakePush(available: true);
    await pumpEyadati(tester, auth: MockAuthRepository(), restoredUser: patientUser, push: push, api: api);
    clearInteractions(api);
    push.receivedNow.add(_near);
    await settle(tester);
    expect(find.text('اقترب دورك — رقمك 10'), findsOneWidget);
    verify(() => api.get('/me/queue', query: any(named: 'query'))).called(greaterThan(0));
  });
}