import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:mocktail/mocktail.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:wassel/core/config.dart';
import 'package:wassel/core/db/app_database.dart';
import 'package:wassel/core/network/api_exception.dart';
import 'package:wassel/core/storage/prefs.dart';
import 'package:wassel/core/sync/sync_service.dart';
import 'package:wassel/features/orders/data/driver_order.dart';
import 'package:wassel/features/orders/data/orders_repository.dart';

import '../support/test_app.dart';

/// A courier's bad moments: hours without a signal, an expired session, a double tap.
void main() {
  late AppDatabase db;
  late MockApi api;
  late OrdersRepository repo;
  late SyncService sync;

  setUp(() async {
    SharedPreferences.setMockInitialValues({});
    db = memoryDb();
    api = MockApi();
    repo = OrdersRepository(db, api);
    sync = SyncService(db: db, api: api, prefs: await Prefs.load(), orders: repo);
    when(() => api.get('/driver/orders', query: any(named: 'query'))).thenAnswer((_) async => {'data': <Json>[]});
    await seedOrders(db, [orderJson(1, status: 'on_the_way'), orderJson(2)]);
  });
  tearDown(() => db.close());

  Future<DriverOrder> order(int id) async => (await repo.watchOrder(id).first)!;

  test('an afternoon without a signal never gives up a delivery', () async {
    await repo.act(await order(1), OrderStatus.delivered, payload: {'collected_amount': 6000});
    when(() => api.post(any(), data: any(named: 'data'))).thenThrow(ApiException(ApiErrorKind.network));
    for (var i = 0; i < 60; i++) {
      await sync.run();
    }
    expect(await db.pending(), hasLength(1));
    expect(await db.watchProblems().first, isEmpty);
  });

  test('an expired session keeps the step waiting instead of marking it refused', () async {
    await repo.act(await order(1), OrderStatus.delivered, payload: {'collected_amount': 6000});
    when(() => api.post(any(), data: any(named: 'data'))).thenThrow(ApiException(ApiErrorKind.unauthorized, statusCode: 401));
    expect(await sync.run(), SyncState.error);
    expect(await db.pending(), hasLength(1));
  });

  test('one order the server keeps failing on does not hold back the others', () async {
    await repo.act(await order(1), OrderStatus.delivered);
    await repo.act(await order(2), OrderStatus.pickedUp);
    when(() => api.post('/orders/1/status', data: any(named: 'data'))).thenThrow(ApiException(ApiErrorKind.server, statusCode: 500));
    when(() => api.post('/orders/2/status', data: any(named: 'data'))).thenAnswer((_) async => {'data': orderJson(2, status: 'picked_up')});
    for (var i = 0; i < AppConfig.maxAttempts; i++) {
      await sync.run();
    }
    expect((await db.pending()).map((p) => p.orderId), [1]); // still kept and retried
  });

  test('a double tap queues the step once', () async {
    final o = await order(2);
    await Future.wait([repo.act(o, OrderStatus.pickedUp), repo.act(o, OrderStatus.pickedUp)]);
    expect(await db.pending(), hasLength(1));
  });

  test('a step saved while a sync is running is sent right after it', () async {
    await repo.act(await order(1), OrderStatus.delivered);
    final sent = <String>[];
    when(() => api.post(any(), data: any(named: 'data'))).thenAnswer((inv) async {
      sent.add(inv.positionalArguments.first as String);
      if (sent.length == 1) {
        await repo.act(await order(2), OrderStatus.pickedUp);
        expect(await sync.run(), SyncState.running);
        return {'data': orderJson(1, status: 'delivered')};
      }
      return {'data': orderJson(2, status: 'picked_up')};
    });
    await sync.run();
    expect(sent, ['/orders/1/status', '/orders/2/status']);
    expect(jsonDecode((await db.order(2))?.json ?? '{}'), isNotNull);
  });
}
