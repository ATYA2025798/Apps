import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:halaqat/core/db/app_database.dart';
import 'package:halaqat/core/network/cached_api.dart';
import 'package:halaqat/core/storage/prefs.dart';
import 'package:halaqat/core/storage/secure_store.dart';
import 'package:halaqat/features/auth/data/auth_repository.dart';
import 'package:halaqat/features/teacher/data/teacher_repository.dart';
import 'package:mocktail/mocktail.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../support/test_app.dart';

class _MockStore extends Mock implements SecureStore {}

void main() {
  late AppDatabase db;
  late MockApi api;
  late Prefs prefs;
  late AuthRepository auth;
  late TeacherRepository teacher;

  Future<void> signIn(int id) {
    when(() => api.post('/auth/login', data: any(named: 'data'))).thenAnswer(
      (_) async => {
        'token': 't$id',
        'user': {
          'id': id,
          'name': 'معلم $id',
          'phone': '0590000004',
          'roles': ['teacher'],
        },
      },
    );
    return auth.login('0590000004', 'x');
  }

  setUp(() async {
    SharedPreferences.setMockInitialValues({});
    prefs = await Prefs.load();
    db = memoryDb();
    api = MockApi();
    final store = _MockStore();
    when(() => store.saveToken(any())).thenAnswer((_) async {});
    when(store.clear).thenAnswer((_) async {});
    when(() => api.post('/auth/logout')).thenAnswer((_) async => {});
    auth = AuthRepository(api, store, prefs, db);
    teacher = TeacherRepository(db, CachedApi(api, db));
  });

  tearDown(() => db.close());

  test('after an expired session another teacher never sends the first one\'s records, and the first gets them back', () async {
    await signIn(4);
    await teacher.markAttendance(11, 'absent');
    await db.cache('circle', jsonEncode(circleJson()));

    await signIn(9);
    expect(await db.pendingCount(), 0);
    expect(await db.watchQueue().first, isEmpty);
    expect(await db.watchAttendance(localDate()).first, isEmpty);
    expect(await db.cached('circle'), isNull);
    await teacher.markAttendance(11, 'present'); // his own mark does not overwrite the waiting one
    expect(await db.pendingCount(), 1);

    await signIn(4);
    expect(jsonDecode((await db.pending('attendance', 10)).single.payload), containsPair('status', 'absent'));
  });

  test('the same teacher signing in again keeps the queue as it is', () async {
    await signIn(4);
    await teacher.markAttendance(11, 'absent');
    await signIn(4);
    expect(await db.pendingCount(), 1);
  });

  test('signing out removes saved screens and keeps unsent records for their owner only', () async {
    await signIn(4);
    await teacher.markAttendance(11, 'absent');
    await db.cache('circle', jsonEncode(circleJson()));
    await auth.logout();
    expect(await db.pendingCount(), 0);
    expect(await db.cached('circle'), isNull);

    await signIn(9);
    expect(await db.pendingCount(), 0);
    await signIn(4);
    expect(await db.pendingCount(), 1);
  });
}
