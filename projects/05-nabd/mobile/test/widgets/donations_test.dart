import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';
import 'package:nabd/features/donor/data/models.dart';

import '../support/test_app.dart';

void main() {
  testWidgets('shows the history with the lives badge', (tester) async {
    final repo = donorRepo();
    when(() => repo.donations()).thenAnswer(
      (_) async => (
        items: [
          DonationItem(id: 1, donatedOn: DateTime(2026, 10, 8), component: 'whole', hospitalName: 'مستشفى الأمل التجريبي'),
          DonationItem(id: 2, donatedOn: DateTime(2026, 5, 1), component: 'platelets', hospitalName: 'مجمع النور الطبي التجريبي'),
        ],
        count: 2,
        lives: 6,
        stale: false,
      ),
    );
    await pumpNabd(tester, auth: MockAuthRepository(), restoredUser: donorUser, repo: repo);
    await tester.tap(find.text('تبرعاتي'));
    await settle(tester);

    expect(find.byKey(const Key('livesBadge')), findsOneWidget);
    expect(find.text('حتى 6 أرواح'), findsOneWidget);
    expect(find.text('تبرعان'), findsOneWidget);
    expect(find.text('صفائح'), findsOneWidget);
  });

  testWidgets('empty history encourages the first donation', (tester) async {
    await pumpNabd(tester, auth: MockAuthRepository(), restoredUser: donorUser);
    await tester.tap(find.text('تبرعاتي'));
    await settle(tester);
    expect(find.textContaining('أول تبرع'), findsOneWidget);
  });

  testWidgets('account: edit profile and sign out', (tester) async {
    final auth = MockAuthRepository();
    when(() => auth.logout()).thenAnswer((_) async {});
    await pumpNabd(tester, auth: auth, restoredUser: donorUser);
    await tester.tap(find.text('حسابي'));
    await settle(tester);
    await tapKey(tester, 'editProfile');
    expect(find.text('تعديل ملفي'), findsWidgets);
    expect(find.byKey(const Key('bt-O+')), findsOneWidget);
    await tester.tap(find.byType(BackButton));
    await settle(tester);
    await tapKey(tester, 'logout');
    verify(() => auth.logout()).called(1);
    expect(find.text('أرسل رمز التحقق'), findsOneWidget);
  });
}
