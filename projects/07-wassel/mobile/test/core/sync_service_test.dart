import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:mocktail/mocktail.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:wassel/core/db/app_database.dart';
import 'package:wassel/core/network/api_exception.dart';
import 'package:wassel/core/storage/prefs.dart';
import 'package:wassel/core/sync/sync_service.dart';
import 'package:wassel/features/orders/data/driver_order.dart';
import 'package:wassel/features/orders/data/orders_repository.dart';

import '../support/test_app.dart';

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
  });
  tearDown(() => db.close());

  void serverActive(List<Json> orders) {
    when(() => api.get('/driver/orders', query: any(named: 'query'))).thenAnswer(
      (_) async => {
        'data': orders,
        'meta': {'current_page': 1, 'last_page': 1},
      },
    );
  }

  test('acting offline updates the cache at once and queues the change', () async {
    await seedOrders(db, [orderJson(1)]);
    final o = (await repo.watchActive().first).single;
    await repo.act(o, OrderStatus.pickedUp, statusLabel: 'استلمته');

    final cached = (await repo.watchActive().first).single;
    expect(cached.status, OrderStatus.pickedUp);
    expect(cached.pending, isTrue);
    expect(await db.watchPendingCount().first, 1);
  });

  test('push sends changes in order with client_uuid and applies the server answer', () async {
    await seedOrders(db, [orderJson(1)]);
    var o = (await repo.watchActive().first).single;
    final u1 = await repo.act(o, OrderStatus.pickedUp);
    o = (await repo.watchActive().first).single;
    final u2 = await repo.act(o, OrderStatus.onTheWay);

    final sent = <Map<String, dynamic>>[];
    when(() => api.post('/orders/1/status', data: any(named: 'data'))).thenAnswer((inv) async {
      final body = (inv.namedArguments[#data] as Map).cast<String, dynamic>();
      sent.add(body);
      return {'data': orderJson(1, status: body['status'] as String), 'replayed': false};
    });
    serverActive([orderJson(1, status: 'on_the_way')]);

    expect(await sync.run(), SyncState.idle);
    expect(sent.map((b) => b['status']), ['picked_up', 'on_the_way']);
    expect(sent.map((b) => b['client_uuid']), [u1, u2]);
    expect(sent.first['happened_at'], isNotNull);
    expect(await db.watchPendingCount().first, 0);
    final cached = (await repo.watchActive().first).single;
    expect(cached.status, OrderStatus.onTheWay);
    expect(cached.pending, isFalse);
  });

  test('a network failure keeps the change pending and stops the push (order preserved)', () async {
    await seedOrders(db, [orderJson(1)]);
    var o = (await repo.watchActive().first).single;
    await repo.act(o, OrderStatus.pickedUp);
    o = (await repo.watchActive().first).single;
    await repo.act(o, OrderStatus.onTheWay);
    var calls = 0;
    when(() => api.post(any(), data: any(named: 'data'))).thenAnswer((_) async {
      calls++;
      throw ApiException(ApiErrorKind.network);
    });

    expect(await sync.run(), SyncState.offline);
    expect(calls, 1);
    final pending = await db.pending();
    expect(pending.length, 2);
    expect(pending.first.attempts, 1);
  });

  test('a refused change is marked rejected, blocks later steps of that order and is shown as a problem', () async {
    await seedOrders(db, [orderJson(1), orderJson(2)]);
    final orders = await repo.watchActive().first;
    final one = orders.firstWhere((o) => o.id == 1);
    final two = orders.firstWhere((o) => o.id == 2);
    await repo.act(one, OrderStatus.pickedUp);
    await repo.act((await repo.watchActive().first).firstWhere((o) => o.id == 1), OrderStatus.onTheWay);
    await repo.act(two, OrderStatus.pickedUp);

    when(() => api.post('/orders/1/status', data: any(named: 'data')))
        .thenThrow(ApiException(ApiErrorKind.forbidden, statusCode: 403, message: 'This action is unauthorized.'));
    when(() => api.post('/orders/2/status', data: any(named: 'data'))).thenAnswer((_) async => {'data': orderJson(2, status: 'picked_up')});
    when(() => api.get('/driver/orders/1')).thenThrow(ApiException(ApiErrorKind.forbidden, statusCode: 403));
    serverActive([orderJson(2, status: 'picked_up')]);

    expect(await sync.run(), SyncState.idle);
    final problems = await db.watchProblems().first;
    expect(problems.map((p) => p.status).toSet(), {'picked_up', 'on_the_way'});
    expect(problems.any((p) => p.lastError == 'previous_step_rejected'), isTrue);
    // order 1 is no longer ours on the server → dropped from the cache; order 2 went through
    final active = await repo.watchActive().first;
    expect(active.map((o) => o.id), [2]);
  });

  test('pull replaces the cache but never overwrites an order with a pending local change', () async {
    await seedOrders(db, [orderJson(1), orderJson(3)]);
    final o = (await repo.watchActive().first).firstWhere((x) => x.id == 1);
    await repo.act(o, OrderStatus.pickedUp);
    serverActive([orderJson(1, status: 'assigned'), orderJson(2)]);

    await repo.pullActive();
    final active = {for (final x in await repo.watchActive().first) x.id: x};
    expect(active.keys.toSet(), {1, 2}); // 3 was finished/taken away
    expect(active[1]!.status, OrderStatus.pickedUp); // local change kept until pushed
  });

  test('replayed answers are harmless (idempotent server)', () async {
    await seedOrders(db, [orderJson(1)]);
    await repo.act((await repo.watchActive().first).single, OrderStatus.pickedUp);
    when(() => api.post(any(), data: any(named: 'data')))
        .thenAnswer((_) async => {'data': orderJson(1, status: 'picked_up'), 'replayed': true});
    serverActive([orderJson(1, status: 'picked_up')]);
    await sync.run();
    expect(await db.watchPendingCount().first, 0);
    expect(jsonDecode((await db.order(1))!.json)['status'], 'picked_up');
  });
}
