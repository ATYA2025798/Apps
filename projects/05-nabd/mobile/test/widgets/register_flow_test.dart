import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';

import '../support/test_app.dart';

void main() {
  testWidgets('registration: 8-button blood type grid, validation, then home', (tester) async {
    tester.view.physicalSize = const Size(1080, 2400);
    tester.view.devicePixelRatio = 2.5;
    addTearDown(tester.view.reset);

    final repo = donorRepo();
    when(() => repo.saveProfile(any())).thenAnswer((_) async => profile());
    await pumpNabd(tester, auth: MockAuthRepository(), restoredUser: newDonorUser, repo: repo);

    expect(find.text('أكمل ملفك'), findsOneWidget);
    for (final t in ['O-', 'O+', 'A-', 'A+', 'B-', 'B+', 'AB-', 'AB+']) {
      expect(find.byKey(Key('bt-$t')), findsOneWidget);
    }

    // nothing chosen → error, no API call
    await tapKey(tester, 'saveProfile');
    expect(find.byKey(const Key('formError')), findsOneWidget);
    verifyNever(() => repo.saveProfile(any()));

    await tapKey(tester, 'bt-B-');
    await tester.enterText(find.byKey(const Key('name')), 'هالة الاختبار');
    await tapKey(tester, 'gender');
    await tester.tap(find.text('أنثى'));
    await settle(tester);
    await tester.enterText(find.byKey(const Key('birthYear')), '2015');
    await tapKey(tester, 'city');
    await tester.tap(find.text('خانيونس').last);
    await settle(tester);
    await tapKey(tester, 'locate');
    expect(find.text('تم تحديد الموقع التقريبي'), findsOneWidget);

    await tapKey(tester, 'saveProfile');
    expect(find.text('العمر المسموح 17–70 سنة (استرشادي)'), findsOneWidget);
    verifyNever(() => repo.saveProfile(any()));

    await tester.enterText(find.byKey(const Key('birthYear')), '1995');
    await tapKey(tester, 'saveProfile');

    final sent = verify(() => repo.saveProfile(captureAny())).captured.single as Map<String, dynamic>;
    expect(sent['blood_type'], 'B-');
    expect(sent['gender'], 'female');
    expect(sent['birth_year'], 1995);
    expect(sent['city'], 'خانيونس');
    expect(sent['lat'], 31.52);
    expect(sent['last_donation_at'], isNull);
    expect(find.byKey(const Key('eligibilityCard')), findsOneWidget);
  });
}
