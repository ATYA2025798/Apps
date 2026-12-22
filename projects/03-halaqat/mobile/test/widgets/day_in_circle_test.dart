import 'package:drift/drift.dart' show Value;
import 'package:flutter_test/flutter_test.dart';
import 'package:halaqat/core/db/app_database.dart';
import 'package:halaqat/core/network/cached_api.dart';
import 'package:halaqat/features/teacher/data/teacher_repository.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';

import '../support/test_app.dart';

void main() {
  late MockAuthRepository auth;
  late MockApi api;

  setUp(() {
    auth = MockAuthRepository();
    api = MockApi();
    when(() => api.get('/teacher/circle', query: any(named: 'query'))).thenAnswer((_) async => circleJson());
    when(() => auth.logout()).thenAnswer((_) async {});
  });

  Future<void> seedMark(AppDatabase db) => TeacherRepository(db, CachedApi(api, db)).markAttendance(11, 'absent');

  testWidgets('signing out with unsent records says how many, and staying is the main choice', (tester) async {
    await pumpHalaqat(tester, auth: auth, restoredUser: teacherUser, api: api, seed: seedMark);
    await tester.tap(find.text('حسابي'));
    await settle(tester);
    await tester.tap(find.text('تسجيل الخروج'));
    await settle(tester);
    expect(find.textContaining('لم يُرفع بعد من الحضور والتسميع: 1'), findsOneWidget);

    await tester.tap(find.widgetWithText(FilledButton, 'البقاء'));
    await settle(tester);
    verifyNever(() => auth.logout());

    await tester.tap(find.text('تسجيل الخروج'));
    await settle(tester);
    await tester.tap(find.widgetWithText(TextButton, 'تسجيل الخروج'));
    await settle(tester);
    verify(() => auth.logout()).called(1);
  });

  testWidgets('a refused record shows which student and what, and can be sent again', (tester) async {
    final db = await pumpHalaqat(
      tester,
      auth: auth,
      restoredUser: teacherUser,
      api: api,
      seed: (db) async {
        await TeacherRepository(
          db,
          CachedApi(api, db),
        ).recordRecitation(studentId: 11, type: 'new', fromSurah: 2, fromAyah: 1, toSurah: 2, toAyah: 141, grade: 4);
        await db.update(db.outbox).write(const OutboxCompanion(status: Value('error'), lastError: Value('هذا الطالب ليس في حلقتك.')));
      },
    );
    await tester.tap(find.text('المزامنة'));
    await settle(tester);
    expect(find.text('محمد ياسين الشامي'), findsOneWidget);
    expect(find.textContaining('البقرة 1 – البقرة 141'), findsOneWidget);
    expect(find.textContaining('هذا الطالب ليس في حلقتك.'), findsOneWidget);

    await tester.tap(find.byTooltip('إعادة المحاولة'));
    await settle(tester);
    expect((await db.select(db.outbox).get()).single.status, 'pending');
  });

  testWidgets('the teacher can call the parent from the student page', (tester) async {
    when(() => api.get('/students/11', query: any(named: 'query'))).thenAnswer(
      (_) async => {
        'data': {
          'id': 11,
          'name': 'محمد ياسين الشامي',
          'parent': {'name': 'ياسين', 'phone': '0590000005'},
        },
      },
    );
    await pumpHalaqat(tester, auth: auth, restoredUser: teacherUser, api: api);
    await tester.tap(find.text('محمد ياسين الشامي'));
    await settle(tester);
    expect(find.byTooltip('اتصال بولي الأمر'), findsOneWidget);
  });

  testWidgets('the parent sees an unread absence on the tab bar without opening it', (tester) async {
    when(() => api.get('/parent/children', query: any(named: 'query'))).thenAnswer((_) async => {'data': <Object>[]});
    when(() => api.get('/notifications', query: any(named: 'query'))).thenAnswer((_) async => {'data': <Object>[], 'unread': 2});
    await pumpHalaqat(tester, auth: auth, restoredUser: parentUser, api: api);
    expect(find.descendant(of: find.byType(NavigationBar), matching: find.text('2')), findsOneWidget);
  });

  testWidgets('coming back to the app loads fresh data for the parent', (tester) async {
    var loads = 0;
    when(() => api.get('/parent/children', query: any(named: 'query'))).thenAnswer((_) async {
      loads++;
      return {'data': <Object>[]};
    });
    await pumpHalaqat(tester, auth: auth, restoredUser: parentUser, api: api, realSync: true);
    final before = loads;
    for (final s in [AppLifecycleState.inactive, AppLifecycleState.hidden, AppLifecycleState.paused]) {
      tester.binding.handleAppLifecycleStateChanged(s);
    }
    for (final s in [AppLifecycleState.hidden, AppLifecycleState.inactive, AppLifecycleState.resumed]) {
      tester.binding.handleAppLifecycleStateChanged(s);
    }
    await settle(tester);
    expect(loads, greaterThan(before));
  });
}
