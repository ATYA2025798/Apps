import 'package:drift/drift.dart' show DatabaseConnection;
import 'package:drift/native.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:kafala/app.dart';
import 'package:kafala/core/db/app_database.dart';
import 'package:kafala/core/network/api_client.dart';
import 'package:kafala/core/network/api_exception.dart';
import 'package:kafala/core/providers.dart';
import 'package:kafala/core/push/push_service.dart';
import 'package:kafala/core/storage/prefs.dart';
import 'package:kafala/core/sync/sync_service.dart';
import 'package:kafala/features/auth/data/app_user.dart';
import 'package:kafala/features/auth/data/auth_repository.dart';
import 'package:kafala/features/sponsor/data/sponsor_repository.dart';
import 'package:mocktail/mocktail.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'fake_push.dart';

class MockAuthRepository extends Mock implements AuthRepository {}

class MockApi extends Mock implements ApiClient {}

class FakeSponsorRepository implements SponsorRepository {
  FakeSponsorRepository(this.items, {this.delivered = const [], this.news = const []});

  final List<Json> items, delivered, news;
  int asked = 0;
  bool offline = false;

  @override
  Future<List<Json>> sponsorships() async {
    asked++;
    if (offline) throw ApiException(ApiErrorKind.network);
    return items;
  }

  @override
  Future<List<Json>> deliveries(int sponsorshipId) async => delivered;

  @override
  Future<List<Json>> updates(int orphanId) async => news;

  @override
  Future<List<Json>> payments() async => [];

  @override
  Future<List<Json>> reports() async => [];

  @override
  Future<void> markViewed(int deliveryId) async {}

  @override
  Future<void> openPdf(String url, String name) async {}

  @override
  ApiClient get api => throw UnimplementedError();
}

const agentUser = AppUser(id: 3, name: 'الوسيط الميداني', phone: '0590000003', roles: ['agent']);
const sponsorUser = AppUser(id: 4, name: 'كافل تجريبي', phone: '0590000004', roles: ['sponsor'], sponsorId: 1);

/// Like pumpAndSettle but bounded (spinners animate forever) — pumps frames for ~2 seconds.
Future<void> settle(WidgetTester tester) async {
  for (var i = 0; i < 20; i++) {
    await tester.pump(const Duration(milliseconds: 100));
  }
}

/// Pumps the real app with fakes for auth, network and storage. Returns the in-memory database.
Future<AppDatabase> pumpKafala(
  WidgetTester tester, {
  required MockAuthRepository auth,
  AppUser? restoredUser,
  List<Json> sponsorships = const [],
  List<Json> deliveries = const [],
  List<Json> news = const [],
  String locale = 'ar',
  SyncService? sync,
  FakePush? push,
  MockApi? api,
  FakeSponsorRepository? sponsor,
}) async {
  SharedPreferences.setMockInitialValues({'locale': locale});
  final prefs = await Prefs.load();
  final db = AppDatabase(DatabaseConnection(NativeDatabase.memory(), closeStreamsSynchronously: true));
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
        pushServiceProvider.overrideWithValue(push ?? FakePush()),
        if (api != null) apiClientProvider.overrideWithValue(api),
        if (sync != null) syncServiceProvider.overrideWithValue(sync),
        sponsorRepositoryProvider.overrideWithValue(sponsor ?? FakeSponsorRepository(sponsorships, delivered: deliveries, news: news)),
      ],
      child: const KafalaApp(),
    ),
  );
  await settle(tester);
  addTearDown(db.close);
  return db;
}
