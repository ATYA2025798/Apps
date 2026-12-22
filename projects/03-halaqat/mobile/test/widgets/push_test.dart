import 'package:flutter/widgets.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:halaqat/core/push/push_service.dart';
import 'package:halaqat/features/auth/presentation/login_screen.dart';
import 'package:halaqat/features/parent/presentation/notifications_screen.dart';
import 'package:mocktail/mocktail.dart';

import '../support/fake_push.dart';
import '../support/test_app.dart';

const _absence = PushMessage(data: {'kind': 'absence', 'student_id': '11'}, title: 'غياب محمد');

void main() {
  late MockApi api;

  setUp(() {
    api = MockApi();
    when(() => api.get(any(), query: any(named: 'query'))).thenAnswer((_) async => {'data': <dynamic>[], 'unread': 0});
    when(() => api.post(any(), data: any(named: 'data'))).thenAnswer((_) async => {});
  });

  testWidgets('a parent is asked once and the phone is registered; a teacher is not', (tester) async {
    final teacher = FakePush(available: true);
    await pumpHalaqat(tester, auth: MockAuthRepository(), restoredUser: teacherUser, push: teacher);
    expect(teacher.asked, 0);

    final push = FakePush(available: true);
    await tester.pumpWidget(const SizedBox());
    await pumpHalaqat(tester, auth: MockAuthRepository(), restoredUser: parentUser, push: push, api: api);
    expect(push.asked, 1);
    verify(() => api.post('/push-devices', data: {'installation_id': 'phone-1'})).called(1);
  });

  testWidgets('a signed-out phone is forgotten and ignores taps', (tester) async {
    final push = FakePush(available: true);
    await pumpHalaqat(tester, auth: MockAuthRepository(), push: push, api: api);
    expect(push.forgotten, 1);
    push.tappedNow.add(_absence);
    await settle(tester);
    expect(find.byType(LoginScreen), findsOneWidget);
  });

  testWidgets('the tap that starts the app opens the alerts', (tester) async {
    await pumpHalaqat(
      tester,
      auth: MockAuthRepository(),
      restoredUser: parentUser,
      push: FakePush(available: true, launch: _absence),
      api: api,
    );
    expect(find.byType(NotificationsScreen), findsOneWidget);
  });

  testWidgets('while the app is open a bar shows the alert and the list reloads', (tester) async {
    final push = FakePush(available: true);
    await pumpHalaqat(tester, auth: MockAuthRepository(), restoredUser: parentUser, push: push, api: api);
    clearInteractions(api);
    push.receivedNow.add(_absence);
    await settle(tester);
    expect(find.text('غياب محمد'), findsOneWidget);
    verify(() => api.get('/notifications', query: any(named: 'query'))).called(greaterThan(0));
  });
}
