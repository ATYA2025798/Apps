import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:halaqat/core/db/app_database.dart';
import 'package:halaqat/core/l10n/app_localizations.dart';
import 'package:halaqat/core/network/cached_api.dart';
import 'package:halaqat/core/providers.dart';
import 'package:halaqat/core/sync/sync_service.dart';
import 'package:halaqat/core/theme/app_theme.dart';
import 'package:halaqat/features/teacher/data/teacher_repository.dart';
import 'package:halaqat/features/teacher/presentation/recitation_screen.dart';
import 'package:material_ui/material_ui.dart';

import '../support/test_app.dart';

var synced = 0;

Future<AppDatabase> pumpRecitation(WidgetTester tester) async {
  final db = memoryDb();
  final meta = loadMeta();
  synced = 0;
  await tester.pumpWidget(
    ProviderScope(
      overrides: [
        quranMetaProvider.overrideWith((ref) async => meta),
        teacherRepositoryProvider.overrideWithValue(TeacherRepository(db, CachedApi(MockApi(), db))),
        syncNowProvider.overrideWithValue(() async {
          synced++;
          return SyncState.idle;
        }),
      ],
      child: MaterialApp(
        theme: AppTheme.light(),
        locale: const Locale('ar'),
        supportedLocales: AppLocalizations.supportedLocales,
        localizationsDelegates: AppLocalizations.localizationsDelegates,
        home: const RecitationScreen(studentId: 11, studentName: 'محمد'),
      ),
    ),
  );
  await settle(tester);
  addTearDown(db.close);
  return db;
}

void main() {
  testWidgets('previews the covered pages and requires a grade before saving', (tester) async {
    final db = await pumpRecitation(tester);
    // default: Al-Fatiha 1–7 → page 1
    expect(find.text('يشمل الصفحة 1'), findsOneWidget);

    await tester.scrollUntilVisible(find.byKey(const ValueKey('save-recitation')), 300, scrollable: find.byType(Scrollable).first);
    await tester.tap(find.byKey(const ValueKey('save-recitation')));
    await settle(tester);
    await tester.scrollUntilVisible(find.text('اختر التقدير'), -300, scrollable: find.byType(Scrollable).first);
    expect(find.text('اختر التقدير'), findsOneWidget);
    expect(await db.select(db.outbox).get(), isEmpty);
  });

  testWidgets('picks Al-Baqarah from the surah picker and shows pages 2–49 for the whole surah', (tester) async {
    await pumpRecitation(tester);
    await tester.tap(find.byKey(const ValueKey('from-surah')));
    await settle(tester);
    await tester.enterText(find.byType(TextField).first, 'البقرة');
    await settle(tester);
    await tester.tap(find.text('البقرة').last);
    await settle(tester);
    expect(find.text('يشمل الصفحات 2–49 (48 صفحة)'), findsOneWidget);
    expect(find.text('من 286'), findsWidgets);
  });

  testWidgets('types an ayah number instead of tapping plus 140 times', (tester) async {
    await pumpRecitation(tester);
    await tester.tap(find.byKey(const ValueKey('from-surah')));
    await settle(tester);
    await tester.enterText(find.byType(TextField).first, 'البقرة');
    await settle(tester);
    await tester.tap(find.text('البقرة').last);
    await settle(tester);

    await tester.tap(find.byKey(const ValueKey('to-ayah')));
    await settle(tester);
    await tester.enterText(find.byKey(const ValueKey('ayah-number')), '٣٠٠');
    await tester.tap(find.byKey(const ValueKey('ayah-ok')));
    await settle(tester);
    expect(find.text('اكتب رقماً من 1 إلى 286'), findsOneWidget);
    await tester.enterText(find.byKey(const ValueKey('ayah-number')), '١٤١');
    await tester.tap(find.byKey(const ValueKey('ayah-ok')));
    await settle(tester);
    expect(find.text('يشمل الصفحات 2–21 (20 صفحة)'), findsOneWidget);
  });

  testWidgets('saves a graded recitation with mistakes into the outbox', (tester) async {
    final db = await pumpRecitation(tester);
    await tester.tap(find.byKey(const ValueKey('star-4')));
    await tester.tap(find.byKey(const ValueKey('mistake-plus')));
    await tester.tap(find.byKey(const ValueKey('mistake-plus')));
    await settle(tester);
    expect(find.text('جيد جداً، مراجعة بعد 7 أيام'), findsOneWidget);
    await tester.scrollUntilVisible(find.byKey(const ValueKey('save-recitation')), 300, scrollable: find.byType(Scrollable).first);
    await tester.tap(find.byKey(const ValueKey('save-recitation')));
    await settle(tester);

    final row = (await db.select(db.outbox).get()).single;
    expect(row.kind, 'recitation');
    expect(row.payload, contains('"grade":4'));
    expect(row.payload, contains('"mistakes":2'));
    expect(row.payload, contains('"to_ayah":7'));
    expect(synced, 1); // a sync is triggered right after saving
  });
}
