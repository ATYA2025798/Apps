import 'package:drift/drift.dart' show Value;
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:liyaqa/app.dart';
import 'package:liyaqa/core/db/app_database.dart';
import 'package:liyaqa/core/providers.dart';
import 'package:liyaqa/core/sync/sync_service.dart';
import 'package:liyaqa/features/auth/data/app_user.dart';
import 'package:liyaqa/features/reception/data/reception_repository.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';

import '../support/test_app.dart';

/// Two receptionists, one phone at the door.
void main() {
  late MockAuthRepository auth;

  setUp(() {
    auth = MockAuthRepository();
    when(() => auth.logout()).thenAnswer((_) async {});
  });

  ProviderContainer scope(WidgetTester tester) => ProviderScope.containerOf(tester.element(find.byType(LiyaqaApp)));

  Future<AppDatabase> open(WidgetTester tester, {Future<SyncState> Function()? push}) async {
    tallPhone(tester);
    final db = await pumpLiyaqa(
      tester,
      auth: auth,
      restoredUser: receptionUser,
      sectionId: 1,
      members: [memberJson(1, start: '2020-01-01', end: '2099-12-30')],
      push: push,
    );
    await ReceptionRepository(db, scope(tester).read(prefsProvider)).checkInMember(1);
    await settle(tester);
    return db;
  }

  Future<void> tapLogout(WidgetTester tester) async {
    await tester.tap(find.text('حسابي'));
    await settle(tester);
    await tester.tap(find.byKey(const Key('logout')));
    await settle(tester);
  }

  testWidgets('signing out offline says how many scans are left, and staying is the easy choice', (tester) async {
    await open(tester);
    await tapLogout(tester);
    expect(find.textContaining('عملية دخول واحدة لم تُرفع بعد'), findsOneWidget);
    await tester.tap(find.byKey(const Key('stay')));
    await settle(tester);
    verifyNever(() => auth.logout());

    await tester.tap(find.byKey(const Key('logout')));
    await settle(tester);
    await tester.tap(find.widgetWithText(TextButton, 'تسجيل الخروج'));
    await settle(tester);
    verify(() => auth.logout()).called(1);
  });

  testWidgets('signing out online uploads first and asks nothing', (tester) async {
    late AppDatabase db;
    db = await open(
      tester,
      push: () async {
        await db.update(db.checkIns).write(const CheckInsCompanion(syncStatus: Value('created')));
        return SyncState.idle;
      },
    );
    await tapLogout(tester);
    expect(find.byKey(const Key('stay')), findsNothing);
    verify(() => auth.logout()).called(1);
  });

  testWidgets('a second user never uploads the first one scans, and does not see his card', (tester) async {
    final db = await open(tester);
    final c = scope(tester);
    await c.read(prefsProvider).setCached('membership', '{"name":"someone else"}');
    c.read(authProvider.notifier).expire();
    await settle(tester);

    const second = AppUser(id: 9, name: 'موظفة المساء', phone: '0590000009', roles: ['reception']);
    when(() => auth.login('0590000009', any())).thenAnswer((_) async => second);
    when(() => auth.login('0590000002', any())).thenAnswer((_) async => receptionUser);
    await c.read(authProvider.notifier).login('0590000009', 'x');
    await settle(tester);
    expect(await db.pendingCheckIns(5), isEmpty);
    expect(c.read(prefsProvider).cached('membership'), isNull);
    await tester.tap(find.byIcon(Icons.cloud_sync_rounded).last);
    await settle(tester);
    expect(find.text('تُرفع عندما يدخل صاحبها'), findsOneWidget);

    await c.read(authProvider.notifier).login('0590000002', 'x');
    expect(await db.pendingCheckIns(5), hasLength(1));
    await settle(tester);
  });
}
