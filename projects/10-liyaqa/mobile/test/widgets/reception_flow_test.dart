import 'package:flutter_test/flutter_test.dart';
import 'package:liyaqa/features/reception/data/access_rules.dart';
import 'package:liyaqa/features/reception/data/reception_repository.dart';
import 'package:liyaqa/features/reception/presentation/scan_result_card.dart';
import 'package:liyaqa/core/db/app_database.dart';
import 'package:liyaqa/core/l10n/app_localizations.dart';
import 'package:material_ui/material_ui.dart';

import '../support/test_app.dart';

void main() {
  testWidgets('reception without a section must choose one first', (tester) async {
    await pumpLiyaqa(tester, auth: MockAuthRepository(), restoredUser: receptionUser);
    expect(find.text('اختر قسم هذا الباب'), findsOneWidget);
    expect(tester.widget<FilledButton>(find.byKey(const Key('scanButton'))).onPressed, isNull);
    await tester.tap(find.byKey(const Key('sectionTile')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('section-1')));
    await settle(tester);
    expect(find.text('قسم الرجال'), findsOneWidget);
    expect(tester.widget<FilledButton>(find.byKey(const Key('scanButton'))).onPressed, isNotNull);
  });

  testWidgets('manual search checks a member in offline with the door verdict and counts the visit', (tester) async {
    final db = await pumpLiyaqa(
      tester,
      auth: MockAuthRepository(),
      restoredUser: receptionUser,
      sectionId: 1,
      members: [
        memberJson(1, name: 'سامي الحلبي', end: '2099-12-30', start: '2020-01-01'),
        memberJson(2, name: 'سامر منتهي', start: '2020-01-01', end: '2020-02-01'),
      ],
    );
    expect(find.text('2 عضو على الجهاز'), findsOneWidget);
    await tester.tap(find.text('بحث يدوي'));
    await settle(tester);
    await tester.enterText(find.byKey(const Key('searchField')), 'سام');
    await settle(tester);
    expect(find.text('سامي الحلبي'), findsOneWidget);

    await tester.tap(find.byKey(const Key('checkin-2')));
    await settle(tester);
    expect(find.byKey(const Key('scanBad')), findsOneWidget);
    expect(find.text('الاشتراك منتهٍ'), findsOneWidget);
    await tester.tapAt(const Offset(10, 10));
    await settle(tester);

    final pending = await tester.runAsync(() => db.pendingCheckIns(10));
    expect(pending!.single.memberId, 2);
    expect(pending.single.localReason, 'expired');
  });

  testWidgets('the verdict card: green with days left, red with the reason (and in English)', (tester) async {
    const member = Member(
      id: 1,
      membershipNo: '1001',
      name: 'سامي',
      phone: '0599',
      gender: 'male',
      sectionId: 1,
      qrToken: 't',
      isActive: true,
      subscriptionsJson: '[]',
    );
    Future<void> pump(ScanOutcome o, {String locale = 'ar'}) => tester.pumpWidget(
      MaterialApp(
        locale: Locale(locale),
        supportedLocales: AppLocalizations.supportedLocales,
        localizationsDelegates: AppLocalizations.localizationsDelegates,
        home: Scaffold(body: ScanResultCard(outcome: o)),
      ),
    );
    await pump(
      const ScanOutcome(
        decision: AccessDecision.allowed(subscriptionId: 1, endDate: '2026-12-30', daysLeft: 12),
        member: member,
      ),
    );
    await tester.pump();
    expect(find.text('مرحباً — متبقٍ 12 يوماً'), findsOneWidget);
    expect(find.byKey(const Key('scanOk')), findsOneWidget);

    await pump(
      const ScanOutcome(decision: AccessDecision.denied(DenyReason.outsideHours), member: member, repeat: false),
      locale: 'en',
    );
    await tester.pump();
    expect(find.text('Outside section hours'), findsOneWidget);
    expect(find.byKey(const Key('scanBad')), findsOneWidget);
  });

  testWidgets('the verdict card words the end date by tense: ends on (future) vs ended on (past)', (tester) async {
    Future<void> pump(ScanOutcome o, {String locale = 'ar'}) => tester.pumpWidget(
      MaterialApp(
        locale: Locale(locale),
        supportedLocales: AppLocalizations.supportedLocales,
        localizationsDelegates: AppLocalizations.localizationsDelegates,
        home: Scaffold(body: ScanResultCard(outcome: o)),
      ),
    );
    // Frozen today (2026-12-19) but the subscription runs until 2026-12-30 → future.
    await pump(ScanOutcome(decision: const AccessDecision.denied(DenyReason.frozen, endDate: '2026-12-30'), at: saturday10));
    await tester.pump();
    expect(find.textContaining('ينتهي في'), findsOneWidget);
    expect(find.textContaining('انتهى في'), findsNothing);

    await pump(ScanOutcome(decision: const AccessDecision.denied(DenyReason.expired, endDate: '2026-12-10'), at: saturday10));
    await tester.pump();
    expect(find.textContaining('انتهى في'), findsOneWidget);
    expect(find.textContaining('ينتهي في'), findsNothing);

    await pump(ScanOutcome(decision: const AccessDecision.denied(DenyReason.outsideHours, endDate: '2026-12-19'), at: saturday10), locale: 'en');
    await tester.pump();
    expect(find.textContaining('Ends on'), findsOneWidget); // last day is still today
  });
}
