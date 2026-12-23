import 'package:dawai/core/push/push_service.dart';
import 'package:dawai/features/auth/data/app_user.dart';
import 'package:dawai/features/expiry/presentation/expiry_screen.dart';
import 'package:dawai/features/patient/presentation/inbox_screen.dart';
import 'package:flutter/widgets.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mocktail/mocktail.dart';

import '../support/fake_push.dart';
import '../support/test_app.dart';

const _available = PushMessage(data: {'kind': 'medicine_available'}, title: 'دواؤك توفّر');
const _expiry = PushMessage(data: {'kind': 'expiry_warning'}, title: 'دفعات تقترب من انتهاء الصلاحية');

void main() {
  late MockApi api;

  setUp(() {
    api = MockApi();
    when(() => api.get(any(), query: any(named: 'query'))).thenAnswer((_) async => {'data': <dynamic>[], 'unread': 0});
    when(() => api.post(any(), data: any(named: 'data'))).thenAnswer((_) async => {});
  });

  Future<FakePush> open(WidgetTester tester, AppUser? user, {PushMessage? launch}) async {
    final push = FakePush(available: true, launch: launch);
    await tester.pumpWidget(const SizedBox());
    await pumpDawai(tester, auth: MockAuthRepository(), restoredUser: user, push: push, api: api);
    return push;
  }

  testWidgets('patients and pharmacists are asked and registered; the network admin is not', (tester) async {
    expect((await open(tester, adminUser)).asked, 0);
    verifyNever(() => api.post(any(), data: any(named: 'data')));
    for (final user in [patientUser, pharmacistUser, ownerUser]) {
      expect((await open(tester, user)).asked, 1, reason: user.roleName);
      verify(() => api.post('/push-devices', data: {'installation_id': 'phone-1'})).called(1);
    }
  });

  testWidgets('a phone without an account is never asked, is forgotten and ignores taps', (tester) async {
    final push = await open(tester, null);
    expect(push.asked, 0);
    expect(push.forgotten, 1);
    push.tappedNow.add(_available);
    await settle(tester);
    expect(find.byType(InboxScreen), findsNothing);
  });

  testWidgets('the tap that starts the app opens the screen with the details', (tester) async {
    await open(tester, patientUser, launch: _available);
    expect(find.byType(InboxScreen), findsOneWidget);
    await open(tester, pharmacistUser, launch: _expiry);
    expect(find.byType(ExpiryScreen), findsOneWidget);
  });

  testWidgets('while the app is open a bar shows the message, and its button opens the inbox', (tester) async {
    final push = await open(tester, patientUser);
    push.receivedNow.add(_available);
    await settle(tester);
    expect(find.text('دواؤك توفّر'), findsOneWidget);
    await tester.tap(find.text('الإشعارات').last);
    await settle(tester);
    expect(find.byType(InboxScreen), findsOneWidget);
    clearInteractions(api);
    push.receivedNow.add(_available);
    await settle(tester);
    verify(() => api.get('/me/notifications', query: any(named: 'query'))).called(greaterThan(0));
  });
}
