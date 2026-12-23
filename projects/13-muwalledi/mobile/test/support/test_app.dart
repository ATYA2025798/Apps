import 'package:drift/drift.dart' show DatabaseConnection, Value;
import 'package:drift/native.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart' show Size;
import 'package:mocktail/mocktail.dart';
import 'package:muwalledi/app.dart';
import 'package:muwalledi/core/db/app_database.dart';
import 'package:muwalledi/core/network/api_client.dart';
import 'package:muwalledi/core/network/api_exception.dart';
import 'package:muwalledi/core/providers.dart';
import 'package:muwalledi/core/push/push_service.dart';
import 'package:muwalledi/core/storage/prefs.dart';
import 'package:muwalledi/core/sync/sync_service.dart';
import 'package:muwalledi/features/auth/data/app_user.dart';
import 'package:muwalledi/features/auth/data/auth_repository.dart';
import 'package:muwalledi/features/collector/presentation/reading_screen.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'fake_push.dart';

class MockAuthRepository extends Mock implements AuthRepository {}

class MockApi extends Mock implements ApiClient {}

const collectorUser = AppUser(id: 3, name: 'محصّل الخط الشرقي', phone: '0590000003', roleName: 'collector', lines: ['خط السوق']);
const subscriberAppUser = AppUser(id: 10, name: 'مشترك تجريبي', phone: '0590000010', roleName: 'subscriber', subscriberId: 1);

AppDatabase memoryDb() => AppDatabase(DatabaseConnection(NativeDatabase.memory(), closeStreamsSynchronously: true));

RouteSubscribersCompanion routeSub(
  int id,
  String name, {
  String billing = 'metered',
  int? last = 1200,
  int balance = 0,
  int line = 1,
  int order = 1,
  String status = 'active',
  DateTime? readAt,
  String? phone = '0591234567',
}) => RouteSubscribersCompanion.insert(
  id: Value(id),
  accountNo: 'S${id.toString().padLeft(4, '0')}',
  name: name,
  phone: Value(phone),
  lineId: line,
  lineName: Value(line == 1 ? 'خط السوق' : 'خط المسجد'),
  lineOrder: Value(line),
  routeOrder: Value(order),
  category: 'residential',
  billingType: billing,
  amperes: Value(billing == 'ampere' ? 5 : null),
  status: status,
  meterId: Value(billing == 'metered' ? id * 10 : null),
  meterSerial: Value(billing == 'metered' ? 'MTR-$id' : null),
  lastValue: Value(billing == 'metered' ? last : null),
  lastReadAt: Value(readAt ?? (billing == 'metered' ? DateTime(2020) : null)),
  balanceMinor: Value(balance),
);

Future<void> seed(AppDatabase db) => db.upsertRoute([
  routeSub(1, 'سامي الخطيب', balance: 12000, order: 1),
  routeSub(2, 'ريم النجار', billing: 'ampere', balance: 0, order: 2),
  routeSub(3, 'وسيم الحداد', line: 2, order: 1, balance: 45000, status: 'disconnected'),
]);

/// Bounded pump (spinners animate forever).
Future<void> settle(WidgetTester tester, {int frames = 20}) async {
  for (var i = 0; i < frames; i++) {
    await tester.pump(const Duration(milliseconds: 100));
  }
}

/// Pumps the real app with fakes for auth, network, sync, camera and storage. Returns the in-memory database.
Future<AppDatabase> pumpApp(
  WidgetTester tester, {
  required MockAuthRepository auth,
  AppUser? restoredUser,
  bool online = true,
  String locale = 'ar',
  MockApi? api,
  bool seeded = true,
  String? photoPath = '/tmp/meter.jpg',
  FakePush? push,
  void Function()? onSync,
}) async {
  SharedPreferences.setMockInitialValues({'locale': locale});
  final p = await Prefs.load();
  final db = memoryDb();
  if (seeded) await seed(db);
  when(() => auth.restore()).thenAnswer((_) async => restoredUser);
  when(() => auth.refresh()).thenThrow(ApiException(ApiErrorKind.network));
  tester.view.physicalSize = const Size(1080, 2340);
  tester.view.devicePixelRatio = 2.6;
  addTearDown(tester.view.reset);

  await tester.pumpWidget(
    ProviderScope(
      retry: (_, _) => null,
      overrides: [
        prefsProvider.overrideWithValue(p),
        dbProvider.overrideWithValue(db),
        authRepositoryProvider.overrideWithValue(auth),
        connectivityProvider.overrideWith((ref) => Stream.value(online)),
        autoSyncProvider.overrideWithValue(null),
        syncNowProvider.overrideWithValue(() async {
          onSync?.call();
          return SyncState.idle;
        }),
        pushServiceProvider.overrideWithValue(push ?? FakePush()),
        photoTakerProvider.overrideWithValue(() async => photoPath),
        if (api != null) apiClientProvider.overrideWithValue(api),
      ],
      child: const MuwallediApp(),
    ),
  );
  await settle(tester);
  return db;
}
