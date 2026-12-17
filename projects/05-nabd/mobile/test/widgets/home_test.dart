import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';
import 'package:nabd/features/donor/data/models.dart';

import '../support/test_app.dart';

void main() {
  testWidgets('eligible donor: "you can donate now", availability switch and nearby preview', (tester) async {
    final repo = donorRepo();
    when(() => repo.setAvailable(false)).thenAnswer((_) async => profile(available: false));
    await pumpNabd(tester, auth: MockAuthRepository(), restoredUser: donorUser, repo: repo);

    expect(find.text('يمكنك التبرع الآن'), findsWidgets);
    expect(find.byKey(const Key('daysLeft')), findsNothing);
    expect(find.textContaining('فصيلتك تعطي'), findsOneWidget);

    await tapKey(tester, 'availableSwitch');
    verify(() => repo.setAvailable(false)).called(1);

    await tester.scrollUntilVisible(find.byKey(const Key('request-11')), 200);
    expect(find.text('مستشفى الأمل التجريبي'), findsOneWidget);
    expect(find.text('حرج'), findsOneWidget);
  });

  testWidgets('waiting donor sees the countdown in days', (tester) async {
    final repo = donorRepo(
      p: profile(eligible: false, daysLeft: 46, total: 56, next: '2027-02-01'),
      nearby: <BloodRequestItem>[],
    );
    await pumpNabd(tester, auth: MockAuthRepository(), restoredUser: donorUser, repo: repo);

    expect(find.byKey(const Key('daysLeft')), findsOneWidget);
    expect(find.text('46'), findsOneWidget);
    expect(find.text('46 يوماً'), findsOneWidget);
    await tester.scrollUntilVisible(find.textContaining('لا طلبات متوافقة'), 200);
  });

  testWidgets('shows the unread badge and opens notifications', (tester) async {
    final repo = donorRepo();
    when(() => repo.notifications()).thenAnswer(
      (_) async => (
        items: [
          const NotificationItem(id: 'n1', title: 'مطلوب A+ — حرج', body: 'مستشفى الأمل تحتاج 2 وحدة', kind: 'new_request', requestId: 11),
        ],
        unread: 1,
      ),
    );
    await pumpNabd(tester, auth: MockAuthRepository(), restoredUser: donorUser, repo: repo);
    expect(find.text('1'), findsOneWidget);
    await tapKey(tester, 'bell');
    // The blood group is LTR-isolated so the RTL list shows "A+" and not "+A".
    expect(find.text('مطلوب \u2066A+\u2069 — حرج'), findsOneWidget);
  });

  testWidgets('shows an error with retry when the profile cannot load', (tester) async {
    final repo = donorRepo();
    when(() => repo.profile()).thenThrow(Exception('boom'));
    await pumpNabd(tester, auth: MockAuthRepository(), restoredUser: donorUser, repo: repo);
    expect(find.text('إعادة المحاولة'), findsOneWidget);
  });
}
