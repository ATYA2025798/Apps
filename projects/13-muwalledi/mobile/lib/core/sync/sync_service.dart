import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:drift/drift.dart';

import '../config.dart';
import '../db/app_database.dart';
import '../network/api_client.dart';
import '../network/api_exception.dart';
import '../storage/prefs.dart';

enum SyncState { idle, running, offline, error }

/// Push first, then pull:
///  1. readings in chunks (POST /collector/readings/batch → per-item created | duplicate | error, with the server's flag);
///  2. meter photos of synced readings (POST /collector/readings/{uuid}/photo);
///  3. payments in chunks (POST /collector/payments/batch → receipt number + new balance);
///  4. service-order completions (POST /collector/service-orders/{id}/done, idempotent);
///  5. day close (POST /collector/sessions/close, idempotent by client_uuid);
///  6. route changes since the last cursor, then my pending orders.
/// A network/5xx failure or an expired session stops the run (items stay pending and are retried); a 4xx refusal marks only that item rejected.
class SyncService {
  SyncService({required this.db, required this.api, required this.prefs});

  final AppDatabase db;
  final ApiClient api;
  final Prefs prefs;
  bool _running = false;

  Future<SyncState> run() async {
    if (_running) return SyncState.running;
    _running = true;
    try {
      await pushReadings();
      await pushPhotos();
      await pushPayments();
      await pushOne('order_done', (o, p) => api.post('/collector/service-orders/${p['order_id']}/done', data: p));
      await pushOne('session_close', (o, p) => api.post('/collector/sessions/close', data: p));
      await pullRoute();
      await pullOrders();
      await prefs.setLastSyncAt(DateTime.now());
      return SyncState.idle;
    } on ApiException catch (e) {
      return e.isRetryable ? SyncState.offline : SyncState.error;
    } finally {
      _running = false;
    }
  }

  Future<void> pushReadings() => _pushBatches('reading', '/collector/readings/batch', applyReadingResults);

  Future<void> pushPayments() => _pushBatches('payment', '/collector/payments/batch', applyPaymentResults);

  Future<void> _pushBatches(String kind, String path, Future<void> Function(List<Map<String, dynamic>>) apply) async {
    while (true) {
      final chunk = await db.pending(kind, AppConfig.batchChunk);
      if (chunk.isEmpty) return;
      final Map<String, dynamic> res;
      try {
        res = await api.post(
          path,
          data: {
            'items': [for (final o in chunk) jsonDecode(o.payloadJson)],
          },
        );
      } on ApiException catch (e) {
        if (e.keepsQueued) {
          await db.bumpAttempts([for (final o in chunk) o.clientUuid], e.message ?? e.kind.name);
          rethrow;
        }
        for (final o in chunk) {
          await db.markOutbox(o.clientUuid, status: 'rejected', error: _reason(e));
        }
        continue;
      }
      await apply((res['results'] as List).cast<Map<String, dynamic>>());
    }
  }

  /// created / duplicate → done (+ the server's flag and consumption); error → rejected with the server's reason,
  /// and its photo is dropped from the queue (nothing to attach it to).
  Future<void> applyReadingResults(List<Map<String, dynamic>> results) => db.transaction(() async {
    for (final r in results) {
      final uuid = r['client_uuid'] as String?;
      if (uuid == null) continue;
      final ok = r['status'] == 'created' || r['status'] == 'duplicate';
      await db.markOutbox(uuid, status: ok ? 'done' : 'rejected', error: r['error'] as String?);
      if (ok) {
        await (db.update(db.localReadings)..where((x) => x.clientUuid.equals(uuid))).write(
          LocalReadingsCompanion(flag: Value(r['flag'] as String?), consumption: Value(r['consumption'] as int?)),
        );
      } else {
        await db.markOutbox('photo:$uuid', status: 'rejected', error: r['error'] as String?);
      }
    }
  });

  /// Photos go only after their reading is on the server.
  Future<void> pushPhotos() async {
    for (final o in await db.pending('photo', 500)) {
      final p = jsonDecode(o.payloadJson) as Map<String, dynamic>;
      final readingUuid = p['reading_uuid'] as String;
      final reading = await (db.select(db.outbox)..where((x) => x.clientUuid.equals(readingUuid))).getSingleOrNull();
      if (reading != null && reading.status == 'pending') continue;
      final path = p['path'] as String;
      if (!File(path).existsSync()) {
        await db.markOutbox(o.clientUuid, status: 'rejected', error: 'photo file missing');
        continue;
      }
      await _send(o, () => api.upload('/collector/readings/$readingUuid/photo', 'photo', path));
    }
  }

  Future<void> applyPaymentResults(List<Map<String, dynamic>> results) => db.transaction(() async {
    for (final r in results) {
      final uuid = r['client_uuid'] as String?;
      if (uuid == null) continue;
      final ok = r['status'] == 'created' || r['status'] == 'duplicate';
      await db.markOutbox(uuid, status: ok ? 'done' : 'rejected', error: r['error'] as String?);
      if (ok) {
        await (db.update(db.localPayments)..where((x) => x.clientUuid.equals(uuid))).write(
          LocalPaymentsCompanion(
            receiptNo: Value(r['receipt_no'] as String?),
            receiptUrl: Value(r['receipt_url'] as String?),
            balanceAfterMinor: Value(r['balance_minor'] as int?),
          ),
        );
      }
    }
  });

  Future<void> pushOne(String kind, Future<Object?> Function(OutboxData o, Map<String, dynamic> payload) send) async {
    for (final o in await db.pending(kind, 200)) {
      await _send(o, () => send(o, jsonDecode(o.payloadJson) as Map<String, dynamic>));
    }
  }

  Future<void> pullRoute() async {
    final since = prefs.routeCursor;
    String? serverTime;
    var page = 1;
    while (true) {
      final res = await api.get('/collector/route', query: {'per_page': 200, 'page': page, 'updated_since': ?since});
      final meta = (res['meta'] as Map?)?.cast<String, dynamic>() ?? const {};
      serverTime ??= meta['server_time'] as String?;
      final rows = (res['data'] as List).cast<Map<String, dynamic>>();
      await db.upsertRoute([for (final s in rows) subscriberFromJson(s)]);
      if (meta['current_page'] == null || (meta['current_page'] as int) >= (meta['last_page'] as int)) break;
      page++;
    }
    await prefs.setRouteCursor(serverTime);
  }

  Future<void> pullOrders() async {
    final res = await api.get('/collector/service-orders', query: {'status': 'pending'});
    final rows = (res['data'] as List).cast<Map<String, dynamic>>();
    await db.replacePendingOrders([for (final o in rows) orderFromJson(o)]);
    // completions that reached the server are no longer pending there
    await (db.delete(db.orders)..where((o) => o.doneLocally.equals(true) & o.id.isNotIn(rows.map((r) => r['id'] as int)))).go();
  }

  Future<void> _send(OutboxData o, Future<Object?> Function() send) async {
    try {
      await send();
      await db.markOutbox(o.clientUuid, status: 'done');
    } on ApiException catch (e) {
      if (e.keepsQueued) {
        await db.bumpAttempts([o.clientUuid], e.message ?? e.kind.name);
        rethrow;
      }
      await db.markOutbox(o.clientUuid, status: 'rejected', error: _reason(e));
    }
  }

  static String _reason(ApiException e) => e.fieldErrors.values.expand((v) => v).firstOrNull ?? e.message ?? e.kind.name;

  static RouteSubscribersCompanion subscriberFromJson(Map<String, dynamic> s) {
    final meter = (s['meter'] as Map?)?.cast<String, dynamic>();
    final last = (s['last_reading'] as Map?)?.cast<String, dynamic>();
    return RouteSubscribersCompanion.insert(
      id: Value(s['id'] as int),
      accountNo: s['account_no'] as String,
      name: s['name'] as String,
      phone: Value(s['phone'] as String?),
      address: Value(s['address'] as String?),
      lineId: s['line_id'] as int,
      lineName: Value(s['line_name'] as String? ?? ''),
      lineOrder: Value(s['line_order'] as int? ?? 0),
      routeOrder: Value(s['route_order'] as int? ?? 0),
      category: s['category'] as String,
      billingType: s['billing_type'] as String,
      amperes: Value(s['contracted_amperes'] as int?),
      status: s['status'] as String,
      meterId: Value(meter?['id'] as int?),
      meterSerial: Value(meter?['serial'] as String?),
      meterDigits: Value(meter?['digits'] as int? ?? 6),
      lastValue: Value(last?['value'] as int?),
      lastReadAt: Value(last == null ? null : DateTime.parse(last['read_at'] as String)),
      lastFlag: Value(last?['flag'] as String?),
      balanceMinor: Value(s['balance_minor'] as int? ?? 0),
      openBills: Value(s['open_bills'] as int? ?? 0),
      pendingOrder: Value(s['pending_order'] as String?),
    );
  }

  static OrdersCompanion orderFromJson(Map<String, dynamic> o) {
    final s = (o['subscriber'] as Map).cast<String, dynamic>();
    return OrdersCompanion.insert(
      id: Value(o['id'] as int),
      type: o['type'] as String,
      status: o['status'] as String,
      reason: Value(o['reason'] as String?),
      subscriberId: s['id'] as int,
      subscriberName: s['name'] as String,
      accountNo: s['account_no'] as String,
      address: Value(s['address'] as String?),
      lineName: Value(s['line'] as String?),
    );
  }
}
