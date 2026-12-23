import 'package:flutter_test/flutter_test.dart';
import 'package:kafala/core/network/api_exception.dart';
import 'package:kafala/core/push/push_service.dart';
import 'package:kafala/features/auth/presentation/login_screen.dart';
import 'package:kafala/features/sponsor/presentation/sponsorship_detail_screen.dart';
import 'package:kafala/features/sponsor/presentation/sponsorships_screen.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';

import '../support/fake_push.dart';
import '../support/test_app.dart';

const _ready = PushMessage(data: {'kind': 'video_ready', 'sponsorship_id': '7'}, title: 'فيديو كفالتك جاهز');

Map<String, dynamic> _sponsorship(int id) => {
  'id': id,
  'amount': '50.00 USD',
  'frequency_label': 'شهري',
  'share_percent': 100,
  'last_delivery_at': '2026-11-15 10:00:00',
  'orphan': {'id': 9, 'name': 'س. ي.', 'age': 9, 'education_stage': 'ابتدائي', 'photo_url': null},
};

void main() {
  late MockApi api;

  setUp(() {
    api = MockApi();
    when(() => api.post(any(), data: any(named: 'data'))).thenAnswer((_) async => {});
  });

  testWidgets('a signed-in sponsor is asked once and the phone is registered, again when the id changes', (tester) async {
    final push = FakePush(available: true);
    await pumpKafala(tester, auth: MockAuthRepository(), restoredUser: sponsorUser, push: push, api: api);
    expect(push.asked, 1);
    push.renewed.add('phone-1'); // Firebase repeats what the server already has
    await settle(tester);
    verify(() => api.post('/push-devices', data: {'installation_id': 'phone-1'})).called(1);

    push.renewed.add('phone-2');
    await settle(tester);
    verify(() => api.post('/push-devices', data: {'installation_id': 'phone-2'})).called(1);
  });

  testWidgets('only sponsors are asked', (tester) async {
    final push = FakePush(available: true);
    await pumpKafala(tester, auth: MockAuthRepository(), restoredUser: agentUser, push: push, api: api);
    expect(push.asked, 0);
    verifyNever(() => api.post('/push-devices', data: any(named: 'data')));
  });

  testWidgets('a server that does not answer breaks nothing', (tester) async {
    when(() => api.post(any(), data: any(named: 'data'))).thenThrow(ApiException(ApiErrorKind.network));
    await pumpKafala(tester, auth: MockAuthRepository(), restoredUser: sponsorUser, push: FakePush(available: true), api: api);
    expect(tester.takeException(), isNull);
    expect(find.byType(SponsorshipsScreen), findsOneWidget);
  });

  testWidgets('a signed-out phone is forgotten once and ignores taps', (tester) async {
    final push = FakePush(available: true);
    await pumpKafala(tester, auth: MockAuthRepository(), push: push, api: api);
    expect(push.forgotten, 1);
    push.tappedNow.add(_ready);
    await settle(tester);
    expect(find.byType(LoginScreen), findsOneWidget);
  });

  testWidgets('the tap that starts the app opens the sponsorship', (tester) async {
    final push = FakePush(available: true, launch: _ready);
    await pumpKafala(tester, auth: MockAuthRepository(), restoredUser: sponsorUser, sponsorships: [_sponsorship(7)], push: push, api: api);
    expect(find.byType(SponsorshipDetailScreen), findsOneWidget);
  });

  testWidgets('a sponsorship that is no longer his opens the list instead', (tester) async {
    final push = FakePush(available: true);
    await pumpKafala(tester, auth: MockAuthRepository(), restoredUser: sponsorUser, sponsorships: [_sponsorship(8)], push: push, api: api);
    push.tappedNow.add(_ready);
    await settle(tester);
    expect(find.byType(SponsorshipDetailScreen), findsNothing);
    expect(find.byType(SponsorshipsScreen), findsOneWidget);
  });

  testWidgets('a tap without a network opens the list and breaks nothing', (tester) async {
    final push = FakePush(available: true);
    final sponsor = FakeSponsorRepository([_sponsorship(7)]);
    await pumpKafala(tester, auth: MockAuthRepository(), restoredUser: sponsorUser, sponsor: sponsor, push: push, api: api);
    sponsor.offline = true;
    push.tappedNow.add(_ready);
    await settle(tester);
    expect(tester.takeException(), isNull);
    expect(find.byType(SponsorshipsScreen), findsOneWidget);
  });

  testWidgets('while the app is open a bar shows the news, the list refreshes, and the bar opens the sponsorship', (tester) async {
    final push = FakePush(available: true);
    final sponsor = FakeSponsorRepository([_sponsorship(7)]);
    await pumpKafala(tester, auth: MockAuthRepository(), restoredUser: sponsorUser, sponsor: sponsor, push: push, api: api);
    final before = sponsor.asked;
    push.receivedNow.add(_ready);
    await settle(tester);
    expect(find.text('فيديو كفالتك جاهز'), findsOneWidget);
    expect(sponsor.asked, greaterThan(before));

    await tester.tap(find.descendant(of: find.byType(SnackBar), matching: find.text('كفالاتي')));
    await settle(tester);
    expect(find.byType(SponsorshipDetailScreen), findsOneWidget);
  });
}
