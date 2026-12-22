import 'dart:convert';
import 'dart:io';

import 'package:drift/drift.dart' show DatabaseConnection;
import 'package:drift/native.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:halaqat/app.dart';
import 'package:halaqat/core/db/app_database.dart';
import 'package:halaqat/core/network/api_client.dart';
import 'package:halaqat/core/network/api_exception.dart';
import 'package:halaqat/core/providers.dart';
import 'package:halaqat/core/push/push_service.dart';
import 'package:halaqat/core/quran/quran_meta.dart';
import 'package:halaqat/core/storage/prefs.dart';
import 'package:halaqat/core/sync/sync_service.dart';
import 'package:halaqat/features/auth/data/app_user.dart';
import 'package:halaqat/features/auth/data/auth_repository.dart';
import 'package:mocktail/mocktail.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'fake_push.dart';

class MockAuthRepository extends Mock implements AuthRepository {}

class MockApi extends Mock implements ApiClient {}

const teacherUser = AppUser(id: 4, name: 'معلم تجريبي', phone: '0590000004', roles: ['teacher'], centerName: 'مركز النور');
const parentUser = AppUser(id: 5, name: 'ولي أمر تجريبي', phone: '0590000005', roles: ['parent']);
const staffUser = AppUser(id: 1, name: 'مدير', phone: '0590000001', roles: ['center_manager']);

/// The bundled Tanzil metadata, read from disk (rootBundle is not needed in unit tests).
QuranMeta loadMeta() => QuranMeta.fromJson(jsonDecode(File('assets/data/quran-metadata.json').readAsStringSync()) as Map<String, dynamic>);

AppDatabase memoryDb() => AppDatabase(DatabaseConnection(NativeDatabase.memory(), closeStreamsSynchronously: true));

/// Bounded pump (spinners animate forever).
Future<void> settle(WidgetTester tester, [int frames = 20]) async {
  for (var i = 0; i < frames; i++) {
    await tester.pump(const Duration(milliseconds: 100));
  }
}

String compactMap({Set<int> memorized = const {}, Set<int> due = const {}, Set<int> weak = const {}}) => List.generate(604, (i) {
  final p = i + 1;
  if (weak.contains(p)) return 'w';
  if (due.contains(p)) return 'd';
  if (memorized.contains(p)) return 'm';
  return '-';
}).join();

Map<String, dynamic> circleJson({String? today, String date = '2026-12-17'}) => {
  'date': date,
  'circles': [
    {
      'id': 1,
      'name': 'حلقة أبي بكر الصديق',
      'center': 'مركز النور',
      'starts_at': '15:00',
      'ends_at': '17:00',
      'days': ['sat'],
      'students': [
        {
          'id': 11,
          'name': 'محمد ياسين الشامي',
          'level': 'beginner',
          'level_label': 'مبتدئ',
          'today_attendance': today,
          'last_recitation': {'recited_on': '2026-12-16', 'range_label': 'النبأ 1 – النبأ 30', 'grade': 4, 'type': 'new'},
          'pages': {'memorized': 23, 'due': 5, 'weak': 1},
        },
        {
          'id': 12,
          'name': 'يوسف أحمد الحلبي',
          'level': 'intermediate',
          'level_label': 'متوسط',
          'today_attendance': null,
          'last_recitation': null,
          'pages': {'memorized': 0, 'due': 0, 'weak': 0},
        },
      ],
    },
  ],
};

/// Pumps the real app with fakes for auth, network, sync and storage. Returns the in-memory database.
Future<AppDatabase> pumpHalaqat(
  WidgetTester tester, {
  required MockAuthRepository auth,
  AppUser? restoredUser,
  MockApi? api,
  String locale = 'ar',
  bool online = true,
  bool realSync = false,
  FakePush? push,
  Future<void> Function(AppDatabase db)? seed,
}) async {
  SharedPreferences.setMockInitialValues({'locale': locale});
  final prefs = await Prefs.load();
  final db = memoryDb();
  await seed?.call(db);
  final meta = loadMeta();
  when(() => auth.restore()).thenAnswer((_) async => restoredUser);
  when(() => auth.refresh()).thenThrow(ApiException(ApiErrorKind.network));

  await tester.pumpWidget(
    ProviderScope(
      overrides: [
        prefsProvider.overrideWithValue(prefs),
        dbProvider.overrideWithValue(db),
        authRepositoryProvider.overrideWithValue(auth),
        apiClientProvider.overrideWithValue(api ?? MockApi()),
        pushServiceProvider.overrideWithValue(push ?? FakePush()),
        quranMetaProvider.overrideWith((ref) async => meta),
        connectivityProvider.overrideWith((ref) => Stream.value(online)),
        autoSyncProvider.overrideWithValue(null),
        if (!realSync) syncNowProvider.overrideWithValue(() async => SyncState.idle),
      ],
      child: const HalaqatApp(),
    ),
  );
  await settle(tester);
  addTearDown(db.close);
  return db;
}
