import 'dart:async';

import 'package:drift/drift.dart' show DatabaseConnection;
import 'package:drift/native.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:liyaqa/app.dart';
import 'package:liyaqa/core/db/app_database.dart';
import 'package:liyaqa/core/network/api_client.dart';
import 'package:liyaqa/core/network/api_exception.dart';
import 'package:liyaqa/core/providers.dart';
import 'package:liyaqa/core/push/push_service.dart';
import 'package:liyaqa/core/storage/prefs.dart';
import 'package:liyaqa/core/sync/sync_service.dart';
import 'package:liyaqa/features/auth/data/app_user.dart';
import 'package:liyaqa/features/auth/data/auth_repository.dart';
import 'package:liyaqa/features/member/data/member_repository.dart';
import 'package:liyaqa/features/reception/data/reception_repository.dart';
import 'package:liyaqa/features/trainer/data/trainer_repository.dart';
import 'package:material_ui/material_ui.dart' show Size;
import 'package:mocktail/mocktail.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'fake_push.dart';

class MockAuthRepository extends Mock implements AuthRepository {}

class MockApi extends Mock implements ApiClient {}

class MockMemberRepository extends Mock implements MemberRepository {}

class MockTrainerRepository extends Mock implements TrainerRepository {}

const memberUser = AppUser(id: 4, name: 'يوسف النجار', phone: '0590000004', roles: ['member'], memberId: 1);
const receptionUser = AppUser(id: 2, name: 'موظف الاستقبال', phone: '0590000002', roles: ['reception']);
const trainerUser = AppUser(id: 3, name: 'كابتن سامي', phone: '0590000003', roles: ['trainer'], trainerId: 1);

/// Fixed "now" for door tests: Saturday 2026-12-19 10:00 (local).
final saturday10 = DateTime(2026, 12, 19, 10);

Map<String, dynamic> sectionJson({int id = 1, String kind = 'men', Map<String, dynamic>? hours}) => {
  'id': id,
  'name': kind == 'women' ? 'قسم النساء' : 'قسم الرجال',
  'kind': kind,
  'opening_hours':
      hours ??
      {
        for (final d in ['sat', 'sun', 'mon', 'tue', 'wed', 'thu', 'fri'])
          d: [
            ['06:00', '23:00'],
          ],
      },
};

Map<String, dynamic> memberJson(
  int id, {
  int section = 1,
  String start = '2026-12-01',
  String end = '2026-12-30',
  String status = 'active',
  List<List<String>> freezes = const [],
  bool active = true,
  String? name,
}) => {
  'id': id,
  'membership_no': '${1000 + id}',
  'name': name ?? 'عضو $id',
  'phone': '05990000${id.toString().padLeft(2, '0')}',
  'gender': 'male',
  'section_id': section,
  'qr_token': 'LYQ-TOKEN-$id',
  'photo_url': null,
  'is_active': active,
  'deleted': false,
  'subscriptions': [
    {'id': id * 10, 'status': status, 'start_date': start, 'end_date': end, 'freezes': freezes, 'plan': 'شهري'},
  ],
};

AppDatabase memoryDb() => AppDatabase(DatabaseConnection(NativeDatabase.memory(), closeStreamsSynchronously: true));

Future<void> seedDoor(AppDatabase db, {List<Map<String, dynamic>> members = const [], List<Map<String, dynamic>>? sections}) async {
  await db.replaceSections([
    for (final s in sections ?? [sectionJson()]) ReceptionRepository.sectionFromJson(s),
  ]);
  await db.upsertMembers([for (final m in members) ReceptionRepository.memberFromJson(m)]);
}

/// A phone tall enough to show a whole form without scrolling.
void tallPhone(WidgetTester tester) {
  tester.view.devicePixelRatio = 1;
  tester.view.physicalSize = const Size(400, 1500);
  addTearDown(tester.view.reset);
}

/// Bounded pump (spinners animate forever).
Future<void> settle(WidgetTester tester) async {
  for (var i = 0; i < 20; i++) {
    await tester.pump(const Duration(milliseconds: 100));
  }
}

/// Pumps the real app with fakes for auth, network, sync and storage. Returns the in-memory database.
Future<AppDatabase> pumpLiyaqa(
  WidgetTester tester, {
  required MockAuthRepository auth,
  AppUser? restoredUser,
  int? sectionId,
  List<Map<String, dynamic>> members = const [],
  MemberRepository? memberRepo,
  TrainerRepository? trainerRepo,
  String locale = 'ar',
  Future<SyncState> Function()? push,
  FakePush? phone,
  MockApi? api,
}) async {
  SharedPreferences.setMockInitialValues({'locale': locale, 'section_id': ?sectionId});
  final prefs = await Prefs.load();
  final db = memoryDb();
  await seedDoor(db, members: members);
  when(() => auth.restore()).thenAnswer((_) async => restoredUser);
  when(() => auth.refresh()).thenThrow(ApiException(ApiErrorKind.network));

  await tester.pumpWidget(
    ProviderScope(
      overrides: [
        prefsProvider.overrideWithValue(prefs),
        dbProvider.overrideWithValue(db),
        authRepositoryProvider.overrideWithValue(auth),
        pushServiceProvider.overrideWithValue(phone ?? FakePush()),
        if (api != null) apiClientProvider.overrideWithValue(api),
        connectivityProvider.overrideWith((ref) => Stream.value(true)),
        autoSyncProvider.overrideWithValue(null),
        syncNowProvider.overrideWithValue(() async => SyncState.idle),
        pushNowProvider.overrideWithValue(push ?? () async => SyncState.idle),
        if (memberRepo != null) memberRepositoryProvider.overrideWithValue(memberRepo),
        if (trainerRepo != null) trainerRepositoryProvider.overrideWithValue(trainerRepo),
      ],
      child: const LiyaqaApp(),
    ),
  );
  await settle(tester);
  // Not awaited: drift waits for every listener, and Riverpod pauses the ones on a hidden tab.
  addTearDown(() => unawaited(db.close()));
  return db;
}
