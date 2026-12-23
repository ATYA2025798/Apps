import 'package:academia/core/network/api_exception.dart';
import 'package:academia/core/push/push_service.dart';
import 'package:academia/features/auth/presentation/login_screen.dart';
import 'package:academia/features/student/presentation/home_screen.dart';
import 'package:academia/features/student/presentation/payments_screen.dart';
import 'package:academia/features/student/presentation/schedule_screen.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';

import '../support/fake_push.dart';
import '../support/test_app.dart';

const _soon = PushMessage(data: {'kind': 'session_soon'}, title: 'جلستك الساعة 16:00');
const _installment = PushMessage(data: {'kind': 'installment_due'}, title: 'تذكير بموعد القسط');

void main() {
  late MockApi api;

  setUp(() {
    api = MockApi();
    stubStudentApi(api);
    when(() => api.post(any(), data: any(named: 'data'))).thenAnswer((_) async => {});
  });

  testWidgets('a signed-in student is asked once and the phone is registered, again when the id changes', (tester) async {
    final push = FakePush(available: true);
    await pumpAcademia(tester, auth: MockAuthRepository(), restoredUser: studentUser, push: push, api: api);
    expect(push.asked, 1);
    push.renewed.add('phone-1'); // Firebase repeats what the server already has
    await settle(tester);
    verify(() => api.post('/push-devices', data: {'installation_id': 'phone-1'})).called(1);

    push.renewed.add('phone-2');
    await settle(tester);
    verify(() => api.post('/push-devices', data: {'installation_id': 'phone-2'})).called(1);
  });

  testWidgets('trainers are not asked', (tester) async {
    when(() => api.get('/trainer/groups', query: any(named: 'query'))).thenAnswer((_) async => {'data': [groupJson()]});
    final push = FakePush(available: true);
    await pumpAcademia(tester, auth: MockAuthRepository(), restoredUser: trainerUser, push: push, api: api);
    expect(push.asked, 0);
    verifyNever(() => api.post('/push-devices', data: any(named: 'data')));
  });

  testWidgets('a server that does not answer breaks nothing', (tester) async {
    when(() => api.post(any(), data: any(named: 'data'))).thenThrow(ApiException(ApiErrorKind.network));
    await pumpAcademia(tester, auth: MockAuthRepository(), restoredUser: studentUser, push: FakePush(available: true), api: api);
    expect(tester.takeException(), isNull);
    expect(find.byType(HomeScreen), findsOneWidget);
  });

  testWidgets('a signed-out phone is forgotten once and ignores taps', (tester) async {
    final push = FakePush(available: true);
    await pumpAcademia(tester, auth: MockAuthRepository(), push: push, api: api);
    expect(push.forgotten, 1);
    push.tappedNow.add(_soon);
    await settle(tester);
    expect(find.byType(LoginScreen), findsOneWidget);
  });

  testWidgets('the tap that starts the app opens the schedule', (tester) async {
    final push = FakePush(available: true, launch: _soon);
    await pumpAcademia(tester, auth: MockAuthRepository(), restoredUser: studentUser, push: push, api: api);
    expect(find.byType(ScheduleScreen), findsOneWidget);
  });

  testWidgets('an installment reminder opens the payments', (tester) async {
    final push = FakePush(available: true);
    await pumpAcademia(tester, auth: MockAuthRepository(), restoredUser: studentUser, push: push, api: api);
    push.tappedNow.add(_installment);
    await settle(tester);
    expect(find.byType(PaymentsScreen), findsOneWidget);
  });

  testWidgets('while the app is open a bar shows the news, the page refreshes, and the bar opens the schedule', (tester) async {
    final push = FakePush(available: true);
    await pumpAcademia(tester, auth: MockAuthRepository(), restoredUser: studentUser, push: push, api: api);
    clearInteractions(api);
    push.receivedNow.add(_soon);
    await settle(tester);
    expect(find.text('جلستك الساعة 16:00'), findsOneWidget);
    verify(() => api.get('/me/schedule', query: any(named: 'query'))).called(1);
    verify(() => api.get('/me/installments', query: any(named: 'query'))).called(1);

    tester.widget<SnackBarAction>(find.byType(SnackBarAction)).onPressed();
    await settle(tester);
    expect(find.byType(ScheduleScreen), findsOneWidget);
  });
}
