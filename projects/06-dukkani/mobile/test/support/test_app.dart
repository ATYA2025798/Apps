import 'package:drift/drift.dart' show DatabaseConnection, Value;
import 'package:drift/native.dart';
import 'package:dukkani/app.dart';
import 'package:dukkani/core/db/app_database.dart';
import 'package:dukkani/core/network/api_client.dart';
import 'package:dukkani/core/network/api_exception.dart';
import 'package:dukkani/core/providers.dart';
import 'package:dukkani/core/storage/prefs.dart';
import 'package:dukkani/core/sync/sync_service.dart';
import 'package:dukkani/features/auth/data/app_user.dart';
import 'package:dukkani/features/auth/data/auth_repository.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart' show Size;
import 'package:mocktail/mocktail.dart';
import 'package:shared_preferences/shared_preferences.dart';

class MockAuthRepository extends Mock implements AuthRepository {}

class MockApi extends Mock implements ApiClient {}

const shop = ShopInfo(id: 1, name: 'بقالة الحارة', phone: '0599000000', hasOwnerPin: true);
const ownerUser = AppUser(
  id: 1,
  name: 'صاحب الدكان',
  phone: '0590000001',
  roleName: 'owner',
  shop: shop,
  permissions: {'view_reports': true},
);
const cashierUser = AppUser(
  id: 2,
  name: 'كاشير',
  phone: '0590000002',
  roleName: 'cashier',
  shop: shop,
  permissions: {'view_reports': false},
);

AppDatabase memoryDb() => AppDatabase(DatabaseConnection(NativeDatabase.memory(), closeStreamsSynchronously: true));

ProductsCompanion product(
  int id,
  String name,
  int price, {
  String? barcode,
  bool weight = false,
  int stock = 20000,
  int low = 5000,
  int? category,
}) => ProductsCompanion.insert(
  id: Value(id),
  name: name,
  priceMinor: price,
  barcode: Value(barcode),
  soldByWeight: Value(weight),
  unit: Value(weight ? 'kg' : 'piece'),
  stockMilli: Value(stock),
  lowStockMilli: Value(low),
  categoryId: Value(category),
);

CustomersCompanion customer(int id, String name, {int balance = 0, int? limit = 10000, String? phone = '0591234567'}) =>
    CustomersCompanion.insert(
      key: 's:$id',
      serverId: Value(id),
      name: name,
      phone: Value(phone),
      balanceMinor: Value(balance),
      creditLimitMinor: Value(limit),
      whatsappUrl: Value(phone == null ? null : 'https://wa.me/970${phone.substring(1)}'),
    );

Future<void> seed(AppDatabase db) async {
  await db.upsertCatalog(
    [CategoriesCompanion.insert(id: const Value(1), name: 'ألبان')],
    const [],
    [
      product(1, 'حليب طازج', 650, barcode: '2000000000008', category: 1),
      product(2, 'أرز (بالكيلو)', 800, weight: true),
      product(3, 'صابون', 400, stock: 2000),
    ],
    const [],
  );
  await db.upsertCustomers([customer(10, 'سامي الخطيب', balance: 9500), customer(11, 'ريم النجار', limit: null)], const []);
}

/// Bounded pump (spinners animate forever).
Future<void> settle(WidgetTester tester, {int frames = 20}) async {
  for (var i = 0; i < frames; i++) {
    await tester.pump(const Duration(milliseconds: 100));
  }
}

/// Pumps the real app with fakes for auth, network, sync and storage. Returns the in-memory database.
Future<AppDatabase> pumpDukkani(
  WidgetTester tester, {
  required MockAuthRepository auth,
  AppUser? restoredUser,
  bool online = true,
  String locale = 'ar',
  MockApi? api,
  bool seeded = true,
  Map<String, Object> prefs = const {},
}) async {
  SharedPreferences.setMockInitialValues({'locale': locale, ...prefs});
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
        syncNowProvider.overrideWithValue(() async => SyncState.idle),
        if (api != null) apiClientProvider.overrideWithValue(api),
      ],
      child: const DukkaniApp(),
    ),
  );
  await settle(tester);
  // The in-memory database is not closed here: closing it while the widget tree still listens hangs the
  // fake-async test zone after a failure. It is garbage-collected with the test.
  return db;
}
