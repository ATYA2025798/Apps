import 'package:dawai/app.dart';
import 'package:dawai/core/db/app_database.dart';
import 'package:dawai/core/location/location_service.dart';
import 'package:dawai/core/network/api_client.dart';
import 'package:dawai/core/network/api_exception.dart';
import 'package:dawai/core/providers.dart';
import 'package:dawai/core/push/push_service.dart';
import 'package:dawai/core/storage/prefs.dart';
import 'package:dawai/core/sync/sync_service.dart';
import 'package:dawai/core/util/money.dart';
import 'package:dawai/features/auth/data/app_user.dart';
import 'package:dawai/features/auth/data/auth_repository.dart';
import 'package:drift/drift.dart' show DatabaseConnection, Value, driftRuntimeOptions;
import 'package:drift/native.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart' show Size;
import 'package:mocktail/mocktail.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'fake_push.dart';

class MockAuthRepository extends Mock implements AuthRepository {}

class MockApi extends Mock implements ApiClient {}

class NoLocation extends LocationService {
  @override
  Future<(double, double)?> current() async => null;
}

const pharmacy = PharmacyInfo(id: 1, name: 'صيدلية الشفاء', district: 'حي الندى', lat: 31.52, lng: 34.445);
const pharmacistUser = AppUser(id: 2, name: 'د. سامي', phone: '0590000003', roleName: 'pharmacist', pharmacy: pharmacy);
const ownerUser = AppUser(id: 1, name: 'د. ريم', phone: '0590000002', roleName: 'pharmacy_owner', pharmacy: pharmacy);
const patientUser = AppUser(id: 3, name: 'مريض تجريبي', phone: '0590000004', roleName: 'patient');
const adminUser = AppUser(id: 4, name: 'مدير', phone: '0590000001', roleName: 'admin');

AppDatabase memoryDb() {
  driftRuntimeOptions.dontWarnAboutMultipleDatabases = true;
  return _memoryDb();
}

AppDatabase _memoryDb() => AppDatabase(DatabaseConnection(NativeDatabase.memory(), closeStreamsSynchronously: true));

MedicinesCompanion med(int id, String name, {String strength = '500 mg', String? barcode, bool rx = false}) => MedicinesCompanion.insert(
  id: Value(id),
  nameAr: name,
  nameEn: 'Med $id',
  ingredientId: 1,
  ingredientNameAr: const Value('باراسيتامول'),
  strength: strength,
  form: 'tablet',
  formLabel: const Value('أقراص'),
  barcode: Value(barcode),
  prescriptionOnly: Value(rx),
);

BatchesCompanion batch(int id, int medicineId, int qty, int daysToExpiry, {int price = 1500, int cost = 1000, int reserved = 0, String? no}) => BatchesCompanion.insert(
  id: Value(id),
  medicineId: medicineId,
  batchNo: no ?? 'B$id',
  expiryDate: ymd(today().add(Duration(days: daysToExpiry))),
  quantity: qty,
  reservedQty: Value(reserved),
  purchasePriceMinor: Value(cost),
  salePriceMinor: price,
);

/// Two medicines: #1 with two batches (one near expiry), one expired batch; #2 with one batch.
Future<void> seed(AppDatabase db) => db.upsertCatalog(
  [med(1, 'سيفاليكس', barcode: '2000000000017'), med(2, 'أموكسال', rx: true)],
  const [],
  [batch(10, 1, 4, 20, no: 'EARLY'), batch(11, 1, 10, 300, no: 'LATE'), batch(12, 1, 50, -3, no: 'EXPIRED'), batch(20, 2, 6, 120, price: 2000)],
  const [],
);

/// Bounded pump (spinners animate forever).
Future<void> settle(WidgetTester tester, {int frames = 20}) async {
  for (var i = 0; i < frames; i++) {
    await tester.pump(const Duration(milliseconds: 100));
  }
}

/// Pumps the real app with fakes for auth, network, sync, location and storage. Returns the in-memory database.
Future<AppDatabase> pumpDawai(
  WidgetTester tester, {
  required MockAuthRepository auth,
  AppUser? restoredUser,
  bool online = true,
  String locale = 'ar',
  MockApi? api,
  bool seeded = true,
  FakePush? push,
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
        locationProvider.overrideWithValue(NoLocation()),
        connectivityProvider.overrideWith((ref) => Stream.value(online)),
        autoSyncProvider.overrideWithValue(null),
        syncNowProvider.overrideWithValue(() async => SyncState.idle),
        pushServiceProvider.overrideWithValue(push ?? FakePush()),
        if (api != null) apiClientProvider.overrideWithValue(api),
      ],
      child: const DawaiApp(),
    ),
  );
  await settle(tester);
  return db;
}
