import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:takiya/core/db/app_database.dart';
import 'package:takiya/core/l10n/app_localizations.dart';
import 'package:takiya/features/distributor/data/distributor_repository.dart';
import 'package:takiya/features/distributor/presentation/scan_result_card.dart';

void main() {
  const h = Household(
    id: 1,
    cardNumber: 'TK00001',
    headName: 'أم محمد',
    membersCount: 6,
    pointId: 1,
    qrToken: 't',
    status: 'active',
    specialNeeds: 'طفل رضيع',
  );

  Future<void> pump(WidgetTester tester, ScanOutcome o) => tester.pumpWidget(
    MaterialApp(
      locale: const Locale('ar'),
      supportedLocales: AppLocalizations.supportedLocales,
      localizationsDelegates: AppLocalizations.localizationsDelegates,
      home: Scaffold(body: ScanResultCard(outcome: o)),
    ),
  );

  testWidgets('green card with portions and special needs', (tester) async {
    await pump(tester, const ScanAccepted(h, 2));
    expect(find.byKey(const Key('scanOk')), findsOneWidget);
    expect(find.text('استلم 2 حصة'), findsOneWidget);
    expect(find.textContaining('طفل رضيع'), findsOneWidget);
  });

  testWidgets('red cards for already claimed, suspended and unknown', (tester) async {
    final now = DateTime.now();
    await pump(tester, ScanAlreadyClaimed(h, DateTime(now.year, now.month, now.day, 10, 42)));
    expect(find.text('استلم سابقاً 10:42'), findsOneWidget);
    // another day: the date is shown, the time alone would read as this morning
    await pump(tester, ScanAlreadyClaimed(h, DateTime(2020, 1, 2, 10, 42)));
    expect(find.textContaining('2020-01-02 10:42'), findsOneWidget);
    await pump(tester, const ScanSuspended(h));
    expect(find.byKey(const Key('scanBad')), findsOneWidget);
    await pump(tester, const ScanUnknown());
    expect(find.text('بطاقة غير معروفة لهذه النقطة'), findsOneWidget);
  });
}
