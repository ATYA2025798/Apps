import 'dart:convert';

import 'package:drift/drift.dart' show Value;
import 'package:uuid/uuid.dart';

import '../../../core/db/app_database.dart';
import '../../../core/network/api_client.dart';
import 'driver_order.dart';

/// Local-first access to the driver's orders: the screens read the Drift cache; actions are applied to the cache
/// immediately and queued in the outbox; [SyncService] pushes them and refreshes the cache from the server.
class OrdersRepository {
  OrdersRepository(this.db, this.api, {Uuid? uuid}) : _uuid = uuid ?? const Uuid();

  final AppDatabase db;
  final ApiClient api;
  final Uuid _uuid;

  Stream<List<DriverOrder>> watchActive() => db.watchActive().map((rows) {
    final list = rows.map(_decode).toList();
    // on the way first, then picked up, then assigned (same order as the server).
    const rank = {OrderStatus.onTheWay: 0, OrderStatus.pickedUp: 1, OrderStatus.assigned: 2};
    list.sort((a, b) => (rank[a.status] ?? 9).compareTo(rank[b.status] ?? 9));
    return list;
  });

  Stream<DriverOrder?> watchOrder(int id) => db.watchOrder(id).map((r) => r == null ? null : _decode(r));

  /// GET /driver/orders (all pages) → cache. Returns the active orders.
  Future<List<DriverOrder>> pullActive() async {
    final all = <DriverOrder>[];
    var page = 1;
    while (true) {
      final res = await api.get('/driver/orders', query: {'scope': 'active', 'per_page': 100, 'page': page});
      all.addAll((res['data'] as List).cast<Map>().map((m) => DriverOrder(m.cast<String, dynamic>())));
      final meta = res['meta'] as Map?;
      if (meta == null || (meta['current_page'] as int) >= (meta['last_page'] as int)) break;
      page++;
    }
    final pendingIds = (await db.pending()).map((p) => p.orderId).toSet();
    for (final o in all) {
      // Never overwrite an order with a local change still in the outbox (the push will bring the truth back).
      if (!pendingIds.contains(o.id)) await db.upsertOrder(o.id, o.status.value, jsonEncode(o.json));
    }
    await db.dropInactive(all.map((o) => o.id).toSet());
    return all;
  }

  /// Full details (events) for the detail screen; falls back to the cache offline.
  Future<DriverOrder> fetch(int id) async {
    final res = await api.get('/driver/orders/$id');
    final o = DriverOrder((res['data'] as Map).cast<String, dynamic>());
    final pendingIds = (await db.pending()).map((p) => p.orderId).toSet();
    if (!pendingIds.contains(id)) await db.upsertOrder(o.id, o.status.value, jsonEncode(o.json));
    return o;
  }

  /// Records a step locally and queues it. [payload] carries reason/note/recipient_name/collected_amount.
  /// A repeated tap on the same step is ignored: the server would refuse the second one, and with it the delivery after it.
  Future<String> act(
    DriverOrder order,
    OrderStatus to, {
    Map<String, dynamic> payload = const {},
    String? photoPath,
    String? statusLabel,
    double? lat,
    double? lng,
  }) async {
    final uuid = _uuid.v4();
    final now = DateTime.now();
    await db.transaction(() async {
      if ((await db.order(order.id))?.status == to.value) return;
      await db.enqueue(
        OutboxCompanion.insert(
          clientUuid: uuid,
          orderId: order.id,
          status: to.value,
          payloadJson: jsonEncode({...payload, 'lat': ?lat, 'lng': ?lng, 'happened_at': now.toUtc().toIso8601String()}),
          photoPath: Value(photoPath),
          createdAt: now,
        ),
      );
      final local = order.withStatus(to, label: statusLabel, collected: payload['collected_amount'] as int?);
      await db.upsertOrder(order.id, to.value, jsonEncode(local.json));
    });
    return uuid;
  }

  /// Applies the server's answer for a pushed change (the order as the server now sees it).
  Future<void> applyServerOrder(Map<String, dynamic> json) async {
    final o = DriverOrder(json);
    await db.upsertOrder(o.id, o.status.value, jsonEncode(o.json));
  }

  /// Finished orders (delivered / failed / returned) for the history screen.
  Future<List<DriverOrder>> history({int page = 1}) async {
    final res = await api.get('/driver/orders', query: {'scope': 'history', 'per_page': 30, 'page': page});
    return (res['data'] as List).cast<Map>().map((m) => DriverOrder(m.cast<String, dynamic>())).toList();
  }

  static DriverOrder _decode(CachedOrder r) => DriverOrder((jsonDecode(r.json) as Map).cast<String, dynamic>());
}
