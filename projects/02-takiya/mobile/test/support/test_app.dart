import 'dart:convert';

import 'package:drift/drift.dart' show DatabaseConnection;
import 'package:drift/native.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mocktail/mocktail.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:takiya/app.dart';
import 'package:takiya/core/db/app_database.dart';
import 'package:takiya/core/network/api_client.dart';
import 'package:takiya/core/network/api_exception.dart';
import 'package:takiya/core/providers.dart';
import 'package:takiya/core/storage/prefs.dart';
import 'package:takiya/core/sync/sync_service.dart';
import 'package:takiya/features/auth/data/app_user.dart';
import 'package:takiya/features/auth/data/auth_repository.dart';
import 'package:takiya/features/distributor/data/distributor_repository.dart';
import 'package:takiya/features/distributor/data/today.dart';
import 'package:takiya/features/donor/data/donor_repository.dart';

class MockAuthRepository extends Mock implements AuthRepository {}

/// The distributor's assigned points, served without the network.
class FakePointsApi extends PointsApi {
  FakePointsApi(this.items) : super(MockApi());

  final List<Json> items;

  @override
  Future<List<Map<String, dynamic>>> points() async => items;
}

const pointsFixture = <Json>[
  {'id': 1, 'name': 'نقطة مدرسة الرمال', 'area': 'الرمال', 'households_count': 120},
  {'id': 2, 'name': 'نقطة مخيم الشاطئ', 'area': 'الشاطئ', 'households_count': 80},
];

class MockApi extends Mock implements ApiClient {}

class FakeDonorRepository implements DonorRepository {
  FakeDonorRepository({this.me = const {}, this.items = const []});

  final Json me;
  final List<Json> items;

  @override
  Future<({Json me, List<Json> reports})> reports() async => (me: me, reports: items);

  @override
  Future<Json> report(int id) async => items.firstWhere((r) => r['id'] == id);

  @override
  ApiClient get api => throw UnimplementedError();
}

const distributorUser = AppUser(id: 3, name: 'موزّع تجريبي', phone: '0590000003', roles: ['distributor']);
const donorUser = AppUser(id: 4, name: 'مانح تجريبي', phone: '0590000004', roles: ['donor'], donorId: 1);

final todayWithBatch = Today(
  pointId: 1,
  pointName: 'نقطة مدرسة الرمال',
  batch: const TodayBatch(id: 7, date: '2026-12-17', dish: 'مقلوبة دجاج', status: 'distributing', portionsCooked: 600),
  allocation: 240,
  distributed: 10,
  rules: PortionRules.fallback,
);

HouseholdsCompanion household(int id, {int members = 4, String status = 'active', int point = 1, String? name}) =>
    DistributorRepository.householdFromJson({
      'id': id,
      'card_number': 'TK${id.toString().padLeft(5, '0')}',
      'head_name': name ?? 'رب الأسرة $id',
      'members_count': members,
      'default_point_id': point,
      'qr_token': 'TK-TOKEN-$id',
      'status': status,
      'special_needs': null,
    });

AppDatabase memoryDb() => AppDatabase(DatabaseConnection(NativeDatabase.memory(), closeStreamsSynchronously: true));

/// Bounded pump (spinners animate forever).
Future<void> settle(WidgetTester tester) async {
  for (var i = 0; i < 20; i++) {
    await tester.pump(const Duration(milliseconds: 100));
  }
}

/// Pumps the real app with fakes for auth, network, sync and storage. Returns the in-memory database.
Future<AppDatabase> pumpTakiya(
  WidgetTester tester, {
  required MockAuthRepository auth,
  AppUser? restoredUser,
  int? pointId,
  Today? today,
  List<HouseholdsCompanion> households = const [],
  FakeDonorRepository? donor,
  List<Json> points = pointsFixture,
  String locale = 'ar',
}) async {
  SharedPreferences.setMockInitialValues({'locale': locale, 'point_id': ?pointId, if (today != null) 'today': jsonEncode(today.toJson())});
  final prefs = await Prefs.load();
  final db = memoryDb();
  await db.upsertHouseholds(households);
  when(() => auth.restore()).thenAnswer((_) async => restoredUser);
  when(() => auth.refresh()).thenThrow(ApiException(ApiErrorKind.network));

  await tester.pumpWidget(
    ProviderScope(
      overrides: [
        prefsProvider.overrideWithValue(prefs),
        dbProvider.overrideWithValue(db),
        authRepositoryProvider.overrideWithValue(auth),
        connectivityProvider.overrideWith((ref) => Stream.value(true)),
        autoSyncProvider.overrideWithValue(null),
        syncNowProvider.overrideWithValue(() async => SyncState.idle),
        pushNowProvider.overrideWithValue(() async {}),
        donorRepositoryProvider.overrideWithValue(donor ?? FakeDonorRepository()),
        pointsApiProvider.overrideWithValue(FakePointsApi(points)),
      ],
      child: const TakiyaApp(),
    ),
  );
  await settle(tester);
  addTearDown(db.close);
  return db;
}

class AppUserFixture {
  const AppUserFixture();

  AppUser get staff => const AppUser(id: 1, name: 'مدير', phone: '0590000001', roles: ['kitchen_manager']);
}
