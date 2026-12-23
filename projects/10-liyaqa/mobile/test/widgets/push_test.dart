import 'package:flutter_test/flutter_test.dart';
import 'package:liyaqa/core/network/api_exception.dart';
import 'package:liyaqa/core/push/push_service.dart';
import 'package:liyaqa/features/auth/presentation/login_screen.dart';
import 'package:liyaqa/features/member/presentation/bookings_screen.dart';
import 'package:liyaqa/features/member/presentation/card_screen.dart';
import 'package:mocktail/mocktail.dart';

import '../support/fake_push.dart';
import '../support/test_app.dart';

const _renewal = PushMessage(data: {'kind': 'renewal_due'}, title: 'اشتراكك قارب على الانتهاء');
const _soon = PushMessage(data: {'kind': 'class_soon'}, title: 'حصتك بعد قليل');
const _cancelled = PushMessage(data: {'kind': 'class_cancelled'}, title: 'أُلغيت حصتك');

void main() {
  late MockApi api;
  late MockMemberRepository repo;

  setUp(() {
    api = MockApi();
    repo = MockMemberRepository();
    when(() => api.post(any(), data: any(named: 'data'))).thenAnswer((_) async => {});
    when(() => repo.membership()).thenThrow(ApiException(ApiErrorKind.network));
    when(() => repo.bookings(past: any(named: 'past'))).thenAnswer((_) async => []);
  });

  Future<void> pump(WidgetTester tester, FakePush phone, {bool signedIn = true}) => pumpLiyaqa(
    tester,
    auth: MockAuthRepository(),
    restoredUser: signedIn ? memberUser : null,
    memberRepo: repo,
    phone: phone,
    api: api,
  );

  testWidgets('a signed-in member is asked once and the phone is registered, again when the id changes', (tester) async {
    final phone = FakePush(available: true);
    await pump(tester, phone);
    expect(phone.asked, 1);
    phone.renewed.add('phone-1'); // Firebase repeats what the server already has
    await settle(tester);
    verify(() => api.post('/push-devices', data: {'installation_id': 'phone-1'})).called(1);

    phone.renewed.add('phone-2');
    await settle(tester);
    verify(() => api.post('/push-devices', data: {'installation_id': 'phone-2'})).called(1);
  });

  testWidgets('the desk is not asked', (tester) async {
    final phone = FakePush(available: true);
    await pumpLiyaqa(tester, auth: MockAuthRepository(), restoredUser: receptionUser, phone: phone, api: api);
    expect(phone.asked, 0);
    verifyNever(() => api.post('/push-devices', data: any(named: 'data')));
  });

  testWidgets('a server that does not answer breaks nothing', (tester) async {
    when(() => api.post(any(), data: any(named: 'data'))).thenThrow(ApiException(ApiErrorKind.network));
    await pump(tester, FakePush(available: true));
    expect(tester.takeException(), isNull);
    expect(find.byType(CardScreen), findsOneWidget);
  });

  testWidgets('a signed-out phone is forgotten once and ignores taps', (tester) async {
    final phone = FakePush(available: true);
    await pump(tester, phone, signedIn: false);
    expect(phone.forgotten, 1);
    phone.tappedNow.add(_soon);
    await settle(tester);
    expect(find.byType(LoginScreen), findsOneWidget);
  });

  testWidgets('the tap that starts the app opens the bookings', (tester) async {
    await pump(tester, FakePush(available: true, launch: _soon));
    expect(find.byType(BookingsScreen), findsOneWidget);
  });

  testWidgets('a cancelled class opens the bookings, a renewal opens the card', (tester) async {
    final phone = FakePush(available: true);
    await pump(tester, phone);
    phone.tappedNow.add(_cancelled);
    await settle(tester);
    expect(find.byType(BookingsScreen), findsOneWidget);
    phone.tappedNow.add(_renewal);
    await settle(tester);
    expect(find.byType(CardScreen), findsOneWidget);
  });

  testWidgets('while the app is open a bar shows the news and the open screen refreshes', (tester) async {
    final phone = FakePush(available: true);
    await pump(tester, phone);
    phone.tappedNow.add(_soon);
    await settle(tester);
    clearInteractions(repo);
    phone.receivedNow.add(_cancelled);
    await settle(tester);
    expect(find.text('أُلغيت حصتك'), findsOneWidget);
    expect(find.byType(BookingsScreen), findsOneWidget);
    verify(() => repo.bookings()).called(1);

    phone.receivedNow.add(_renewal);
    await settle(tester);
    expect(find.byType(BookingsScreen), findsOneWidget); // news never moves the member by itself
  });
}
