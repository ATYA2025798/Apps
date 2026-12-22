import 'package:flutter_test/flutter_test.dart';
import 'package:kafala/core/sync/sync_service.dart';
import 'package:kafala/features/agent/data/agent_providers.dart';

import '../features/agent_repository_test.dart' show dueJson;
import '../support/test_app.dart';

void main() {
  testWidgets('agent home lists the offline due deliveries of the month', (tester) async {
    final db = await pumpKafala(tester, auth: MockAuthRepository(), restoredUser: agentUser);
    await db.replaceDue([SyncService.duePaymentFromJson(dueJson(1, month: currentMonth()))]);
    await settle(tester);

    expect(find.text('يتيم 1'), findsOneWidget);
    expect(find.text('185.00 ILS'), findsOneWidget);
    expect(find.text('تسليم'), findsOneWidget);
  });

  testWidgets('agent home shows the empty state when nothing is due', (tester) async {
    await pumpKafala(tester, auth: MockAuthRepository(), restoredUser: agentUser);
    expect(find.text('لا توجد كفالات مستحقة التسليم لهذا الشهر'), findsOneWidget);
  });

  testWidgets('sponsor home shows privacy-filtered sponsorship cards', (tester) async {
    await pumpKafala(
      tester,
      auth: MockAuthRepository(),
      restoredUser: sponsorUser,
      sponsorships: [
        {
          'id': 7,
          'amount': '50.00 USD',
          'frequency_label': 'شهري',
          'share_percent': 100,
          'last_delivery_at': '2026-11-15 10:00:00',
          'orphan': {'id': 9, 'name': 'س. ي.', 'age': 9, 'education_stage': 'ابتدائي', 'photo_url': null},
        },
      ],
    );
    expect(find.text('كفالاتي'), findsWidgets);
    expect(find.text('س. ي.'), findsOneWidget);
    expect(find.text('50.00 USD'), findsOneWidget);
    expect(find.text('شهري'), findsOneWidget);
  });

  testWidgets('the app switches to English (LTR)', (tester) async {
    await pumpKafala(tester, auth: MockAuthRepository(), restoredUser: sponsorUser, locale: 'en');
    expect(find.text('My sponsorships'), findsWidgets);
    expect(find.text('No sponsorships are linked to your account yet'), findsOneWidget);
  });
}
