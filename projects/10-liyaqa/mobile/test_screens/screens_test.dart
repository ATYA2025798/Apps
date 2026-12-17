// Renders app screens to PNG for the README (not part of `flutter test`, which only runs test/).
// Run: flutter test test_screens --update-goldens  → test_screens/goldens/*.png
import 'dart:io';

import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:liyaqa/features/reception/data/access_rules.dart';
import 'package:liyaqa/features/reception/presentation/scan_result_card.dart';
import 'package:liyaqa/core/db/app_database.dart';
import 'package:liyaqa/core/l10n/app_localizations.dart';
import 'package:liyaqa/core/theme/app_theme.dart';
import 'package:liyaqa/features/reception/data/reception_repository.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';

import '../test/support/test_app.dart';
import '../test/widgets/member_flow_test.dart' as mf;

Future<void> loadFonts() async {
  final loader = FontLoader('Cairo');
  for (final w in ['Regular', 'Medium', 'SemiBold', 'Bold', 'ExtraBold']) {
    loader.addFont(Future.value(ByteData.sublistView(File('assets/fonts/Cairo-$w.ttf').readAsBytesSync())));
  }
  await loader.load();
  final icons = FontLoader('MaterialIcons');
  final root = Platform.environment['FLUTTER_ROOT'] ?? '/root/flutter';
  icons.addFont(Future.value(ByteData.sublistView(File('$root/bin/cache/artifacts/material_fonts/MaterialIcons-Regular.otf').readAsBytesSync())));
  await icons.load();
}

Future<void> phone(WidgetTester tester) async {
  tester.view.physicalSize = const Size(1080, 2160);
  tester.view.devicePixelRatio = 2.6;
  addTearDown(tester.view.reset);
}

void main() {
  setUpAll(loadFonts);

  testWidgets('member card', (tester) async {
    await phone(tester);
    final repo = MockMemberRepository();
    when(() => repo.membership()).thenAnswer((_) async => (mf.membership(), false));
    await pumpLiyaqa(tester, auth: MockAuthRepository(), restoredUser: memberUser, memberRepo: repo);
    await expectLater(find.byType(MaterialApp), matchesGoldenFile('goldens/app-member-card.png'));
  });

  testWidgets('member classes', (tester) async {
    await phone(tester);
    final repo = MockMemberRepository();
    when(() => repo.membership()).thenAnswer((_) async => (mf.membership(), false));
    when(() => repo.classes(any(), any())).thenAnswer(
      (_) async => [
        mf.session(5),
        {...mf.session(6, left: 0), 'local_time': '20:00', 'class': {'id': 2, 'name': 'دائري حرق دهون'}},
        {...mf.session(7, mine: {'id': 1, 'status': 'booked', 'client_uuid': 'u'}), 'local_date': '2026-12-21', 'local_time': '07:00', 'class': {'id': 3, 'name': 'تمارين وظيفية'}},
      ],
    );
    await pumpLiyaqa(tester, auth: MockAuthRepository(), restoredUser: memberUser, memberRepo: repo);
    await tester.tap(find.text('الحصص'));
    await settle(tester);
    await expectLater(find.byType(MaterialApp), matchesGoldenFile('goldens/app-member-classes.png'));
  });

  testWidgets('reception home', (tester) async {
    await phone(tester);
    await pumpLiyaqa(
      tester,
      auth: MockAuthRepository(),
      restoredUser: receptionUser,
      sectionId: 1,
      members: [for (var i = 1; i <= 6; i++) memberJson(i, name: ['سامي الحلبي', 'كريم الزين', 'أنس الفرا', 'طارق حمدان', 'زياد السقا', 'بلال شعث'][i - 1], start: '2020-01-01', end: i == 2 ? '2020-02-01' : '2099-01-01')],
    );
    await tester.tap(find.text('بحث يدوي'));
    await settle(tester);
    await tester.enterText(find.byKey(const Key('searchField')), 'ا');
    await tester.enterText(find.byKey(const Key('searchField')), 'ال');
    await settle(tester);
    await expectLater(find.byType(MaterialApp), matchesGoldenFile('goldens/app-reception-search.png'));
  });

  testWidgets('scan verdicts', (tester) async {
    await phone(tester);
    const m = Member(id: 1, membershipNo: '01001', name: 'يوسف النجار', phone: '0590000004', gender: 'male', sectionId: 1, qrToken: 't', isActive: true, subscriptionsJson: '[]');
    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        locale: const Locale('ar'),
        supportedLocales: AppLocalizations.supportedLocales,
        localizationsDelegates: AppLocalizations.localizationsDelegates,
        home: const Scaffold(
          backgroundColor: Colors.black,
          body: Padding(
            padding: EdgeInsets.all(16),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                ScanResultCard(outcome: ScanOutcome(decision: AccessDecision.allowed(subscriptionId: 1, endDate: '2026-12-30', daysLeft: 12), member: m)),
                SizedBox(height: 24),
                ScanResultCard(outcome: ScanOutcome(decision: AccessDecision.denied(DenyReason.frozen, endDate: '2027-01-05'), member: m)),
              ],
            ),
          ),
        ),
      ),
    );
    await tester.pump();
    await expectLater(find.byType(MaterialApp), matchesGoldenFile('goldens/app-scan-verdicts.png'));
    expect(ReceptionRepository, isNotNull);
  });
}
