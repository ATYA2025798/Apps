import 'dart:async';
import 'dart:convert';

import 'package:drift/drift.dart';

import '../config.dart';
import '../db/app_database.dart';
import '../network/api_client.dart';
import '../network/api_exception.dart';
import '../storage/prefs.dart';

enum SyncState { idle, running, offline, error }

/// Push first, then pull:
///  1. customers added offline (POST /customers, idempotent on client_uuid);
///  2. sales in chunks (POST /sales/batch → per-item created | duplicate | rejected);
///  3. debt payments (POST /customers/{id}/payments, idempotent);
///  4. catalogue changes since the last cursor (+ today's USD rate);
///  5. customers (balances) changed since the last cursor.
/// A network/5xx failure stops the run (items stay pending and are retried); a 4xx refusal marks only that item rejected.
class SyncService {
  SyncService({required this.db, required this.api, required this.prefs});

  final AppDatabase db;
  final ApiClient api;
  final Prefs prefs;
  bool _running = false;
  bool _again = false;

  Future<SyncState> run() async {
    if (_running) {
      _again = true; // a sale made during this sync goes out right after it, not at the next periodic one
      return SyncState.running;
    }
    _running = true;
    try {
      do {
        _again = false;
        await pushCustomers();
        await pushSales();
        await pushPayments();
        await pullCatalog();
        await pullCustomers();
        await prefs.setLastSyncAt(DateTime.now());
      } while (_again);
      return SyncState.idle;
    } on ApiException catch (e) {
      return e.isRetryable ? SyncState.offline : SyncState.error;
    } finally {
      _running = false;
    }
  }

  Future<void> pushCustomers() async {
    for (final o in await db.pending('customer', 500)) {
      await _one(o, () async {
        final res = await api.post('/customers', data: jsonDecode(o.payloadJson));
        await db.upsertCustomers([customerFromJson((res['data'] as Map).cast<String, dynamic>())], const []);
      });
    }
  }

  Future<void> pushSales() async {
    while (true) {
      final chunk = await db.pending('sale', AppConfig.salesChunk);
      if (chunk.isEmpty) return;
      final Map<String, dynamic> res;
      try {
        res = await api.post(
          '/sales/batch',
          data: {
            'sales': [for (final o in chunk) jsonDecode(o.payloadJson)],
          },
        );
      } on ApiException catch (e) {
        // The server answers each sale on its own; an error for the whole request (no network, 5xx, expired session)
        // says nothing about the sales in it, so they all wait for the next sync.
        await db.bumpAttempts([for (final o in chunk) o.clientUuid], _reason(e));
        rethrow;
      }
      await applySaleResults((res['results'] as List).cast<Map<String, dynamic>>());
    }
  }

  /// created / duplicate → done (receipt gets its server number); rejected → kept with the server's reason.
  Future<void> applySaleResults(List<Map<String, dynamic>> results) => db.transaction(() async {
    for (final r in results) {
      final uuid = r['client_uuid'] as String?;
      if (uuid == null) continue;
      final ok = r['status'] == 'created' || r['status'] == 'duplicate';
      if (!ok && r['field'] == 'owner_pin' && await db.resendAsOffline(uuid)) continue;
      await db.markOutbox(uuid, status: ok ? 'done' : 'rejected', error: r['error'] as String?, needsReview: r['needs_review'] == true);
      if (ok && r['number'] != null) {
        await (db.update(
          db.receipts,
        )..where((x) => x.clientUuid.equals(uuid))).write(ReceiptsCompanion(number: Value(r['number'] as String)));
      }
    }
  });

  Future<void> pushPayments() async {
    for (final o in await db.pending('payment', 500)) {
      final c = o.customerKey == null ? null : await db.customerByKey(o.customerKey!);
      final serverId = c?.serverId;
      if (serverId == null) continue; // its customer is not on the server yet: next run
      await _one(o, () => api.post('/customers/$serverId/payments', data: jsonDecode(o.payloadJson)));
    }
  }

  Future<void> pullCatalog() async {
    final since = prefs.catalogCursor;
    final res = await api.get('/sync/catalog', query: {'since': ?since});
    final cats = (res['categories'] as List).cast<Map<String, dynamic>>();
    final products = (res['products'] as List).cast<Map<String, dynamic>>();
    if (res['full'] == true) {
      await db.delete(db.products).go();
      await db.delete(db.categories).go();
    }
    await db.upsertCatalog(
      [
        for (final c in cats.where((c) => c['deleted'] != true))
          CategoriesCompanion.insert(id: Value(c['id'] as int), name: c['name'] as String, sort: Value(c['sort'] as int? ?? 0)),
      ],
      [for (final c in cats.where((c) => c['deleted'] == true)) c['id'] as int],
      [for (final p in products.where((p) => p['deleted'] != true)) productFromJson(p)],
      [for (final p in products.where((p) => p['deleted'] == true)) p['id'] as int],
    );
    final rate = (res['exchange_rate'] as Map?)?['rate'];
    await prefs.setUsdRate(rate == null ? null : double.tryParse(rate.toString()));
    await prefs.setCatalogCursor(res['server_time'] as String?);
  }

  Future<void> pullCustomers() async {
    final since = prefs.customersCursor;
    String? serverTime;
    var page = 1;
    while (true) {
      final res = await api.get('/customers', query: {'per_page': 200, 'page': page, 'since': ?since});
      serverTime ??= res['server_time'] as String?;
      final rows = (res['data'] as List).cast<Map<String, dynamic>>();
      await db.upsertCustomers(
        [for (final c in rows.where((c) => c['deleted'] != true)) customerFromJson(c)],
        [for (final c in rows.where((c) => c['deleted'] == true)) c['id'] as int],
      );
      final meta = res['meta'] as Map<String, dynamic>?;
      if (meta == null || (meta['current_page'] as int) >= (meta['last_page'] as int)) break;
      page++;
    }
    await prefs.setCustomersCursor(serverTime);
  }

  Future<void> _one(OutboxData o, Future<void> Function() send) async {
    try {
      await send();
      await db.markOutbox(o.clientUuid, status: 'done');
    } on ApiException catch (e) {
      if (e.isRetryable || e.kind == ApiErrorKind.unauthorized) {
        await db.bumpAttempts([o.clientUuid], e.message ?? e.kind.name);
        rethrow;
      }
      await db.markOutbox(o.clientUuid, status: 'rejected', error: _reason(e));
    }
  }

  static String _reason(ApiException e) => e.fieldErrors.values.expand((v) => v).firstOrNull ?? e.message ?? e.kind.name;

  static ProductsCompanion productFromJson(Map<String, dynamic> p) => ProductsCompanion.insert(
    id: Value(p['id'] as int),
    categoryId: Value(p['category_id'] as int?),
    name: p['name'] as String,
    barcode: Value(p['barcode'] as String?),
    unit: Value(p['unit'] as String? ?? 'piece'),
    soldByWeight: Value(p['sold_by_weight'] as bool? ?? false),
    priceMinor: p['price_minor'] as int,
    costMinor: Value(p['cost_minor'] as int?),
    stockMilli: Value(_milli(p['stock'])),
    lowStockMilli: Value(_milli(p['low_stock'])),
    imageUrl: Value(p['image_url'] as String?),
    isActive: Value(p['is_active'] as bool? ?? true),
  );

  static CustomersCompanion customerFromJson(Map<String, dynamic> c) => CustomersCompanion.insert(
    key: 's:${c['id']}',
    serverId: Value(c['id'] as int),
    clientUuid: Value(c['client_uuid'] as String?),
    name: c['name'] as String,
    phone: Value(c['phone'] as String?),
    balanceMinor: Value(c['balance_minor'] as int? ?? 0),
    creditLimitMinor: Value(c['credit_limit_minor'] as int?),
    statementUrl: Value(c['statement_url'] as String?),
    whatsappUrl: Value(c['whatsapp_url'] as String?),
  );

  /// "12.500" / "-3.000" → thousandths.
  static int _milli(Object? v) {
    final s = (v ?? '0').toString();
    final neg = s.startsWith('-');
    final parts = s.replaceFirst('-', '').split('.');
    final m = int.parse(parts[0]) * 1000 + int.parse((parts.length > 1 ? parts[1] : '').padRight(3, '0').substring(0, 3));
    return neg ? -m : m;
  }
}
