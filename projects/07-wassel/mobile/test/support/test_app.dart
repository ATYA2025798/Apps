import 'dart:convert';
import 'dart:ui' show Size;

import 'package:drift/drift.dart' show DatabaseConnection;
import 'package:drift/native.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mocktail/mocktail.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:wassel/app.dart';
import 'package:wassel/core/db/app_database.dart';
import 'package:wassel/core/location/location_tracker.dart';
import 'package:wassel/core/network/api_client.dart';
import 'package:wassel/core/network/api_exception.dart';
import 'package:wassel/core/providers.dart';
import 'package:wassel/core/push/push_service.dart';
import 'package:wassel/core/storage/prefs.dart';
import 'package:wassel/core/sync/sync_service.dart';
import 'package:wassel/features/auth/data/app_user.dart';
import 'package:wassel/features/auth/data/auth_repository.dart';
import 'package:wassel/features/custody/data/custody_repository.dart';
import 'package:wassel/features/orders/data/driver_order.dart';
import 'package:wassel/features/orders/data/orders_repository.dart';
import 'package:wassel/features/orders/presentation/deliver_screen.dart';

import 'fake_push.dart';

class MockAuthRepository extends Mock implements AuthRepository {}

class MockApi extends Mock implements ApiClient {}

class MockCustodyRepository extends Mock implements CustodyRepository {}

/// Records start/stop and lets tests push positions.
class FakePositionSource implements PositionSource {
  bool started = false;
  bool allow = true;
  void Function(Position2D)? _cb;

  @override
  Future<bool> start(void Function(Position2D) onPosition) async {
    if (!allow) return false;
    started = true;
    _cb = onPosition;
    return true;
  }

  @override
  Future<void> stop() async {
    started = false;
    _cb = null;
  }

  Future<void> emit(double lat, double lng) async => _cb?.call(Position2D(lat, lng, accuracy: 10));
}

const driverUser = AppUser(
  id: 4,
  name: 'سامر أبو شمالة',
  phone: '0590000004',
  roles: ['driver'],
  driver: {'id': 1, 'status': 'available', 'vehicle_type': 'motorcycle', 'vehicle_label': 'دراجة نارية', 'commission_percent': 40},
);

const merchantUser = AppUser(id: 3, name: 'تاجر', phone: '0590000003', roles: ['merchant']);

/// A server-shaped order (as GET /driver/orders returns it).
Json orderJson(
  int id, {
  String status = 'assigned',
  int cod = 5000,
  int fee = 1000,
  String payer = 'customer',
  bool pin = true,
  int attempts = 0,
}) => {
  'id': id,
  'number': 'W-${id.toString().padLeft(6, '0')}',
  'status': status,
  'status_label': status,
  'next_statuses': const [],
  'currency': 'ILS',
  'goods_value': cod,
  'cod_amount': cod,
  'delivery_fee': fee,
  'fee_payer': payer,
  'amount_to_collect': cod + (payer == 'customer' ? fee : 0),
  'collected_amount': null,
  'attempts': attempts,
  'notes': 'اتصل قبل الوصول',
  'merchant': {'id': 1, 'name': 'مطعم السنبلة', 'phone': '0599100001', 'pickup_address': 'شارع النور، الرمال'},
  'customer': {'name': 'هالة الزين', 'phone': '0597555123'},
  'address': {
    'id': 9,
    'description': 'قرب مسجد النور، عمارة الأمل، الطابق الثاني',
    'zone': 'الرمال',
    'lat': pin ? 31.52 : null,
    'lng': pin ? 34.44 : null,
    'maps_url': pin ? 'https://www.google.com/maps/search/?api=1&query=31.52,34.44' : null,
  },
  'events': const [],
  'updated_at': '2026-12-17T08:00:00Z',
};

AppDatabase memoryDb() => AppDatabase(DatabaseConnection(NativeDatabase.memory(), closeStreamsSynchronously: true));

Future<void> seedOrders(AppDatabase db, List<Json> orders) async {
  for (final o in orders) {
    await db.upsertOrder(o['id'] as int, o['status'] as String, jsonEncode(o));
  }
}

/// Bounded pump (spinners animate forever).
Future<void> settle(WidgetTester tester) async {
  for (var i = 0; i < 20; i++) {
    await tester.pump(const Duration(milliseconds: 100));
  }
}

/// Records every step the UI queues (the real repository still writes the cache + outbox).
class SpyOrdersRepository extends OrdersRepository {
  SpyOrdersRepository(super.db, super.api);

  final acts = <({int orderId, OrderStatus to, Map<String, dynamic> payload, String? photoPath})>[];

  @override
  Future<String> act(
    DriverOrder order,
    OrderStatus to, {
    Map<String, dynamic> payload = const {},
    String? photoPath,
    String? statusLabel,
    double? lat,
    double? lng,
  }) {
    acts.add((orderId: order.id, to: to, payload: payload, photoPath: photoPath));
    return super.act(order, to, payload: payload, photoPath: photoPath, statusLabel: statusLabel, lat: lat, lng: lng);
  }

  /// Offline in widget tests: details come from the cache.
  ApiErrorKind fetchError = ApiErrorKind.network;

  @override
  Future<DriverOrder> fetch(int id) async => throw ApiException(fetchError);
}

class TestHarness {
  TestHarness(this.db, this.custody, this.source, this.syncCalls, this.orders);

  final AppDatabase db;
  final SpyOrdersRepository orders;
  final MockCustodyRepository custody;
  final FakePositionSource source;
  final List<DateTime> syncCalls;
}

/// Pumps the real app with fakes for auth, network, sync, GPS and storage.
Future<TestHarness> pumpWassel(
  WidgetTester tester, {
  required MockAuthRepository auth,
  AppUser? restoredUser,
  List<Json> orders = const [],
  String locale = 'ar',
  bool online = true,
  Custody? custody,
  String? photoPath,
  FakePush? push,
  MockApi? api,
}) async {
  // The size of the phone in a driver's hand (412×915 dp), not the 800×600 test default.
  tester.view.physicalSize = const Size(1236, 2745);
  tester.view.devicePixelRatio = 3;
  addTearDown(tester.view.reset);
  SharedPreferences.setMockInitialValues({'locale': locale});
  final prefs = await Prefs.load();
  final db = memoryDb();
  await seedOrders(db, orders);
  final custodyRepo = MockCustodyRepository();
  final source = FakePositionSource();
  final syncCalls = <DateTime>[];
  final spy = SpyOrdersRepository(db, MockApi());
  when(() => auth.restore()).thenAnswer((_) async => restoredUser);
  when(() => auth.refresh()).thenThrow(ApiException(ApiErrorKind.network));
  when(() => auth.cache(any())).thenAnswer((_) async {});
  when(() => custodyRepo.today()).thenAnswer((_) async => custody ?? Custody({'cash_on_hand': 0, 'commission': 0, 'to_hand_over': 0}));
  when(() => custodyRepo.cached).thenReturn(null);
  when(() => custodyRepo.settlements()).thenAnswer((_) async => const []);

  await tester.pumpWidget(
    ProviderScope(
      overrides: [
        prefsProvider.overrideWithValue(prefs),
        dbProvider.overrideWithValue(db),
        authRepositoryProvider.overrideWithValue(auth),
        custodyRepositoryProvider.overrideWithValue(custodyRepo),
        ordersRepositoryProvider.overrideWithValue(spy),
        pushServiceProvider.overrideWithValue(push ?? FakePush()),
        if (api != null) apiClientProvider.overrideWithValue(api),
        connectivityProvider.overrideWith((ref) => Stream.value(online)),
        positionSourceProvider.overrideWithValue(source),
        locationTrackerProvider.overrideWith((ref) => LocationTracker(api: MockApi(), source: source)),
        syncNowProvider.overrideWithValue(() async {
          syncCalls.add(DateTime.now());
          return SyncState.idle;
        }),
        proofPhotoTakerProvider.overrideWithValue(() async => photoPath),
      ],
      child: const WasselApp(),
    ),
  );
  await settle(tester);
  addTearDown(db.close);
  return TestHarness(db, custodyRepo, source, syncCalls, spy);
}

void registerFallbacks() {
  registerFallbackValue(driverUser);
}
