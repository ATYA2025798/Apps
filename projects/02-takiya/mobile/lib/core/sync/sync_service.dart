import 'dart:async';

import 'package:drift/drift.dart';

import '../../features/distributor/data/distributor_repository.dart';
import '../../features/distributor/data/today.dart';
import '../config.dart';
import '../db/app_database.dart';
import '../network/api_client.dart';
import '../network/api_exception.dart';
import '../storage/prefs.dart';

enum SyncState { idle, running, offline, error, noPoint }

/// Distributor sync, in this order:
///  1. push pending claims (chunks of [AppConfig.syncChunk]) and store the server result of each item;
///  2. refresh /today (open batch, allocation, portion rule);
///  3. pull households changed since the last cursor;
///  4. pull claims already recorded for the batch by other devices (so the scanner blocks them offline).
class SyncService {
  SyncService({required this.db, required this.api, required this.prefs, required this.repo});

  final AppDatabase db;
  final ApiClient api;
  final Prefs prefs;
  final DistributorRepository repo;
  bool _running = false;

  Future<SyncState> run() async {
    if (_running) return SyncState.running;
    final pointId = prefs.pointId;
    if (pointId == null) return SyncState.noPoint;
    _running = true;
    try {
      await push();
      await refreshToday(pointId);
      await pullHouseholds(pointId);
      final batch = repo.today?.batch;
      if (batch != null) await pullClaims(batch.id, pointId);
      await prefs.setLastSyncAt(DateTime.now());
      return SyncState.idle;
    } on ApiException catch (e) {
      return e.kind == ApiErrorKind.network || e.kind == ApiErrorKind.server ? SyncState.offline : SyncState.error;
    } finally {
      _running = false;
    }
  }

  /// Returns the number of claims the server answered for. Stops at the first retryable failure.
  Future<int> push() async {
    final deviceId = await repo.deviceId();
    var answered = 0;
    while (true) {
      final pending = await db.pendingClaims(AppConfig.syncChunk);
      if (pending.isEmpty) return answered;
      final Map<String, dynamic> res;
      try {
        res = await api.post(
          '/distributor/claims/batch',
          data: {
            'claims': [
              for (final c in pending)
                {
                  'client_uuid': c.clientUuid,
                  'household_id': c.householdId,
                  'batch_id': c.batchId,
                  'point_id': c.pointId,
                  'claimed_at': c.claimedAt.toUtc().toIso8601String(),
                  'device_id': deviceId,
                },
            ],
          },
        );
      } on ApiException catch (e) {
        if (e.isRetryable) {
          await _bump(pending, e.message ?? e.kind.name);
          rethrow;
        }
        // Whole request refused (validation / permission): mark the chunk rejected so the queue can move on.
        final reason = e.fieldErrors.values.expand((v) => v).firstOrNull ?? e.message ?? e.kind.name;
        await _reject(pending, reason);
        answered += pending.length;
        continue;
      }
      await applyResults((res['data'] as List).cast<Map<String, dynamic>>());
      answered += pending.length;
    }
  }

  /// Stores each per-item result: created / exists / conflict / rejected (+ error, first claim time).
  Future<void> applyResults(List<Map<String, dynamic>> results) => db.transaction(() async {
    for (final r in results) {
      final status = r['status'] as String;
      await (db.update(db.claims)..where((c) => c.clientUuid.equals(r['client_uuid'] as String))).write(
        ClaimsCompanion(
          syncStatus: Value(status),
          lastError: Value(r['error'] as String?),
          portions: r['portions'] == null ? const Value.absent() : Value(r['portions'] as int),
          existingClaimedAt: Value(DateTime.tryParse(r['existing_claimed_at'] as String? ?? '')),
        ),
      );
    }
  });

  Future<void> refreshToday(int pointId) async {
    final res = await api.get('/distributor/today', query: {'point': pointId});
    await repo.saveToday(Today.fromJson((res['data'] as Map).cast<String, dynamic>()));
  }

  Future<void> pullHouseholds(int pointId) async {
    final since = prefs.householdsCursor(pointId);
    final started = DateTime.now().toUtc().subtract(const Duration(seconds: 5)).toIso8601String();
    var page = 1;
    while (true) {
      final res = await api.get(
        '/distributor/households',
        query: {'point': pointId, 'per_page': 500, 'page': page, 'updated_since': ?since},
      );
      final rows = (res['data'] as List).cast<Map<String, dynamic>>();
      await db.upsertHouseholds([for (final h in rows.where((h) => h['deleted'] != true)) DistributorRepository.householdFromJson(h)]);
      await db.deleteHouseholds([for (final h in rows.where((h) => h['deleted'] == true)) h['id'] as int]);
      final meta = res['meta'] as Map<String, dynamic>?;
      if (meta == null || (meta['current_page'] as int) >= (meta['last_page'] as int)) break;
      page++;
    }
    await prefs.setHouseholdsCursor(pointId, started);
  }

  Future<void> pullClaims(int batchId, int pointId) async {
    var page = 1;
    while (true) {
      final res = await api.get('/distributor/claims', query: {'batch': batchId, 'point': pointId, 'per_page': 1000, 'page': page});
      final rows = (res['data'] as List).cast<Map<String, dynamic>>();
      await db.batch((b) {
        for (final c in rows.where((c) => c['conflict_status'] != 'voided')) {
          b.insert(
            db.claims,
            ClaimsCompanion.insert(
              clientUuid: c['client_uuid'] as String,
              householdId: c['household_id'] as int,
              batchId: c['batch_id'] as int,
              pointId: c['point_id'] as int,
              portions: c['portions'] as int,
              claimedAt: DateTime.parse(c['claimed_at'] as String),
              origin: const Value('server'),
              syncStatus: const Value('synced'),
            ),
            mode: InsertMode.insertOrIgnore,
          );
        }
      });
      final meta = res['meta'] as Map<String, dynamic>?;
      if (meta == null || (meta['current_page'] as int) >= (meta['last_page'] as int)) break;
      page++;
    }
  }

  Future<void> _bump(List<Claim> items, String error) => db.transaction(() async {
    for (final c in items) {
      await (db.update(
        db.claims,
      )..where((x) => x.clientUuid.equals(c.clientUuid))).write(ClaimsCompanion(attempts: Value(c.attempts + 1), lastError: Value(error)));
    }
  });

  Future<void> _reject(List<Claim> items, String error) => db.transaction(() async {
    for (final c in items) {
      await (db.update(db.claims)..where((x) => x.clientUuid.equals(c.clientUuid))).write(
        ClaimsCompanion(syncStatus: const Value('rejected'), attempts: Value(c.attempts + 1), lastError: Value(error)),
      );
    }
  });
}
