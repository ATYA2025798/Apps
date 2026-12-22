import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:halaqat/core/network/api_exception.dart';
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
  });

  testWidgets('shows the circle with due/weak badges and today\'s counts', (tester) async {
    await pumpHalaqat(tester, auth: auth, restoredUser: teacherUser, api: api);
    expect(find.text('حلقتي'), findsWidgets);
    expect(find.text('محمد ياسين الشامي'), findsOneWidget);
    expect(find.text('5 مستحقة'), findsOneWidget);
    expect(find.text('1 ضعيفة'), findsOneWidget);
    expect(find.text('لم يُسجَّل 2'), findsOneWidget);
  });

  testWidgets('one tap marks attendance into the offline outbox', (tester) async {
    final db = await pumpHalaqat(tester, auth: auth, restoredUser: teacherUser, api: api);
    final row = find.byKey(const ValueKey('attendance-11'));
    await tester.tap(find.descendant(of: row, matching: find.text('غائب')));
    await settle(tester);

    final rows = await db.select(db.outbox).get();
    expect(rows, hasLength(1));
    expect(jsonDecode(rows.single.payload), allOf(containsPair('student_id', 11), containsPair('status', 'absent')));
    expect(find.text('غائب 1'), findsOneWidget);
    expect(find.text('بانتظار الرفع'), findsOneWidget);
  });

  testWidgets('"mark the rest present" fills every unmarked student', (tester) async {
    final db = await pumpHalaqat(tester, auth: auth, restoredUser: teacherUser, api: api);
    await tester.tap(find.text('تسجيل الباقين حاضرين'));
    await settle(tester);
    expect(await db.select(db.outbox).get(), hasLength(2));
    expect(find.text('حاضر 2'), findsOneWidget);
  });

  testWidgets('opens offline from the cached circle, with a "saved copy" note', (tester) async {
    when(() => api.get('/teacher/circle', query: any(named: 'query'))).thenThrow(ApiException(ApiErrorKind.network));
    await pumpHalaqat(
      tester,
      auth: auth,
      restoredUser: teacherUser,
      api: api,
      online: false,
      seed: (db) => db.cache('circle', jsonEncode(circleJson(today: 'present', date: localDate()))),
    );
    expect(find.textContaining('غير متصل'), findsOneWidget);
    expect(find.textContaining('نسخة محفوظة على الجهاز'), findsOneWidget);
    expect(find.text('محمد ياسين الشامي'), findsOneWidget);
    expect(find.text('حاضر 1'), findsOneWidget);
  });

  testWidgets('offline on a new day, yesterday\'s attendance is not shown as today\'s', (tester) async {
    when(() => api.get('/teacher/circle', query: any(named: 'query'))).thenThrow(ApiException(ApiErrorKind.network));
    final yesterday = localDate(DateTime.now().subtract(const Duration(days: 1)));
    final db = await pumpHalaqat(
      tester,
      auth: auth,
      restoredUser: teacherUser,
      api: api,
      online: false,
      seed: (db) => db.cache('circle', jsonEncode(circleJson(today: 'present', date: yesterday))),
    );
    expect(find.text('لم يُسجَّل 2'), findsOneWidget);
    await tester.tap(find.text('تسجيل الباقين حاضرين'));
    await settle(tester);
    expect(await db.select(db.outbox).get(), hasLength(2));
  });

  testWidgets('shows an error with retry when offline and nothing is cached', (tester) async {
    when(() => api.get('/teacher/circle', query: any(named: 'query'))).thenThrow(ApiException(ApiErrorKind.network));
    await pumpHalaqat(tester, auth: auth, restoredUser: teacherUser, api: api, online: false);
    expect(find.text('تعذر الاتصال بالخادم. تحقق من الإنترنت.'), findsOneWidget);
    expect(find.text('إعادة المحاولة'), findsOneWidget);
  });
}
