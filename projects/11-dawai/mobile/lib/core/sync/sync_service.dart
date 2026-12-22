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
///  1. goods receipts (POST /pharmacy/receipts, idempotent on client_uuid);
///  2. dispenses in chunks (POST /pharmacy/dispenses/batch → per-item created | duplicate | rejected, + conflicts);
///  3. catalogue + this pharmacy's batches changed since the last cursor (GET /pharmacy/catalog, paged by next_since).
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
        await pushReceipts();
        await pushDispenses();
        await pullCatalog();
        await prefs.setLastSyncAt(DateTime.now());
      } while (_again);
      return SyncState.idle;
    } on ApiException catch (e) {
      return e.isRetryable ? SyncState.offline : SyncState.error;
    } finally {
      _running = false;
    }
  }

  Future<void> pushReceipts() async {
    for (final o in await db.pending('receipt', 500)) {
      try {
        await api.post('/pharmacy/receipts', data: jsonDecode(o.payloadJson));
        await db.markOutbox(o.clientUuid, status: 'done');
      } on ApiException catch (e) {
        if (e.isRetryable) {
          await db.bumpAttempts([o.clientUuid], e.message ?? e.kind.name);
          rethrow;
        }
        // Only a validation answer (422) is about this receipt. 401/403/404 etc. are about the session or the
        // account: stop the run and keep the item pending, never throw away stock the pharmacist entered.
        if (e.kind != ApiErrorKind.validation) rethrow;
        await db.markOutbox(o.clientUuid, status: 'rejected', error: reason(e));
      }
    }
  }

  Future<void> pushDispenses() async {
    while (true) {
      final chunk = await db.pending('dispense', AppConfig.dispenseChunk);
      if (chunk.isEmpty) return;
      final Map<String, dynamic> res;
      try {
        res = await api.post(
          '/pharmacy/dispenses/batch',
          data: {
            'dispenses': [for (final o in chunk) jsonDecode(o.payloadJson)],
          },
        );
      } on ApiException catch (e) {
        if (e.isRetryable) {
          await db.bumpAttempts([for (final o in chunk) o.clientUuid], e.message ?? e.kind.name);
          rethrow;
        }
        // A whole-request failure (expired token, account switched off, server refusing the batch) says nothing
        // about the sales themselves: stop and keep them pending. Only per-item `results` can reject a sale.
        rethrow;
      }
      await applyDispenseResults((res['results'] as List).cast<Map<String, dynamic>>());
    }
  }

  /// created / duplicate → done (receipt gets its server number; conflicts flagged); rejected → kept with the reason.
  Future<void> applyDispenseResults(List<Map<String, dynamic>> results) => db.transaction(() async {
    for (final r in results) {
      final uuid = r['client_uuid'] as String?;
      if (uuid == null) continue;
      final ok = r['status'] == 'created' || r['status'] == 'duplicate';
      final conflict = r['has_conflict'] == true;
      await db.markOutbox(uuid, status: ok ? 'done' : 'rejected', error: r['error'] as String?, conflict: ok && conflict);
      if (ok) {
        await (db.update(db.receipts)..where((x) => x.clientUuid.equals(uuid))).write(
          ReceiptsCompanion(number: Value(r['number'] as String?), hasConflict: Value(conflict)),
        );
      }
    }
  });

  Future<void> pullCatalog() async {
    var since = prefs.catalogCursor;
    while (true) {
      // The server pages with an opaque keyset cursor; a value saved by an older build is an ISO date.
      final query = since == null ? null : (DateTime.tryParse(since) != null ? {'updated_since': since} : {'cursor': since});
      final res = await api.get('/pharmacy/catalog', query: query);
      final meds = (res['medicines'] as List).cast<Map<String, dynamic>>();
      final batches = (res['batches'] as List).cast<Map<String, dynamic>>();
      await db.upsertCatalog(
        [for (final m in meds.where((m) => m['deleted'] != true)) medicineFromJson(m)],
        [for (final m in meds.where((m) => m['deleted'] == true)) m['id'] as int],
        [for (final b in batches.where((b) => b['deleted'] != true)) batchFromJson(b)],
        [for (final b in batches.where((b) => b['deleted'] == true)) b['id'] as int],
      );
      final next = (res['next_cursor'] ?? res['next_since']) as String?;
      await prefs.setCatalogCursor(next);
      // Safety net: never spin on a cursor that did not move.
      if (res['has_more'] != true || next == null || next == since) break;
      since = next;
    }
    await db.dropReceivedLocally();
  }

  static String reason(ApiException e) => e.fieldErrors.values.expand((v) => v).firstOrNull ?? e.message ?? e.kind.name;

  static MedicinesCompanion medicineFromJson(Map<String, dynamic> m) {
    final ing = (m['active_ingredient'] as Map?)?.cast<String, dynamic>() ?? const {};
    return MedicinesCompanion.insert(
      id: Value(m['id'] as int),
      nameAr: m['name_ar'] as String,
      nameEn: m['name_en'] as String,
      ingredientId: ing['id'] as int? ?? 0,
      ingredientName: Value(ing['name'] as String?),
      ingredientNameAr: Value(ing['name_ar'] as String?),
      strength: m['strength'] as String,
      form: m['form'] as String,
      formLabel: Value(m['form_label'] as String?),
      packSize: Value(m['pack_size'] as String?),
      barcode: Value(m['barcode'] as String?),
      prescriptionOnly: Value(m['prescription_only'] as bool? ?? false),
      isChronic: Value(m['is_chronic'] as bool? ?? false),
    );
  }

  static BatchesCompanion batchFromJson(Map<String, dynamic> b) => BatchesCompanion.insert(
    id: Value(b['id'] as int),
    medicineId: b['medicine_id'] as int,
    batchNo: b['batch_no'] as String,
    expiryDate: b['expiry_date'] as String,
    quantity: b['quantity'] as int,
    reservedQty: Value(b['reserved_qty'] as int? ?? 0),
    purchasePriceMinor: Value(b['purchase_price_minor'] as int? ?? 0),
    salePriceMinor: b['sale_price_minor'] as int,
    supplier: Value(b['supplier'] as String?),
  );
}
