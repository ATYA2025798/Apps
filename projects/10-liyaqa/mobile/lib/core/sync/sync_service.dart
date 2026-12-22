import 'dart:async';

import 'package:drift/drift.dart';

import '../../features/reception/data/reception_repository.dart';
import '../config.dart';
import '../db/app_database.dart';
import '../network/api_client.dart';
import '../network/api_exception.dart';
import '../storage/prefs.dart';

enum SyncState { idle, running, offline, error }

/// Reception sync, in this order (push first so the server sees scans before we overwrite anything):
///  1. push pending check-ins in chunks of [AppConfig.syncChunk] and store the server verdict of each;
///  2. pull sections (opening hours);
///  3. pull members changed since the last cursor (subscription and freeze changes touch the member).
class SyncService {
  SyncService({required this.db, required this.api, required this.prefs, required this.repo});

  final AppDatabase db;
  final ApiClient api;
  final Prefs prefs;
  final ReceptionRepository repo;
  bool _running = false;
  bool _again = false;

  /// [pushOnly] right after a scan: upload it without pulling the members again.
  Future<SyncState> run({bool pushOnly = false}) async {
    if (_running) {
      _again = true; // scanned while a sync was under way: uploaded when it finishes
      return SyncState.running;
    }
    _running = true;
    try {
      _again = false;
      await push();
      if (pushOnly) {
        while (_again) {
          _again = false;
          await push();
        }
        return SyncState.idle;
      }
      await pullSections();
      await pullMembers();
      if (_again) await push();
      await prefs.setLastSyncAt(DateTime.now());
      return SyncState.idle;
    } on ApiException catch (e) {
      return e.isRetryable ? SyncState.offline : SyncState.error;
    } finally {
      _running = false;
    }
  }

  /// Returns how many items the server answered for. Stops (rethrows) at the first failure that is not about the data
  /// itself: a dropped line, a busy server or an expired session leaves the scans pending.
  Future<int> push() async {
    final deviceId = await repo.deviceId();
    var answered = 0;
    while (true) {
      final pending = await db.pendingCheckIns(AppConfig.syncChunk);
      if (pending.isEmpty) return answered;
      await _send(pending, deviceId);
      answered += pending.length;
    }
  }

  Future<void> _send(List<CheckIn> items, String deviceId) async {
    final Map<String, dynamic> res;
    try {
      res = await api.post(
        '/reception/check-ins/batch',
        data: {
          'items': [
            for (final c in items)
              {
                'client_uuid': c.clientUuid,
                if (c.qrToken != null) 'qr_token': c.qrToken else 'member_id': c.memberId,
                'section_id': c.sectionId,
                'checked_at': c.checkedAt.toUtc().toIso8601String(),
                'device_id': deviceId,
                'client_result': c.localResult,
              },
          ],
        },
      );
    } on ApiException catch (e) {
      if (e.kind != ApiErrorKind.validation) {
        await _bump(items, e.message ?? e.kind.name);
        rethrow;
      }
      if (items.length == 1) {
        return _fail(items, e.fieldErrors.values.expand((v) => v).firstOrNull ?? e.message ?? e.kind.name);
      }
      // One bad scan must not take the others down with it: halve until it stands alone.
      final half = items.length ~/ 2;
      await _send(items.sublist(0, half), deviceId);
      return _send(items.sublist(half), deviceId);
    }
    await applyResults((res['data'] as List).cast<Map<String, dynamic>>());
  }
  Future<void> applyResults(List<Map<String, dynamic>> results) => db.transaction(() async {
    for (final r in results) {
      await (db.update(db.checkIns)..where((c) => c.clientUuid.equals(r['client_uuid'] as String))).write(
        CheckInsCompanion(
          syncStatus: Value(r['status'] as String),
          serverResult: Value(r['result'] as String?),
          serverReason: Value(r['reason'] as String?),
          counted: Value(r['counted'] as bool?),
          mismatch: Value(r['mismatch'] as bool? ?? false),
          lastError: Value(r['error'] as String?),
        ),
      );
    }
  });

  Future<void> pullSections() async {
    final res = await api.get('/reception/sections');
    await db.replaceSections([for (final s in (res['data'] as List)) ReceptionRepository.sectionFromJson((s as Map).cast())]);
  }

  /// Full pull the first time, then deltas. The cursor is the server_time of the first page (server clock).
  Future<void> pullMembers() async {
    final since = prefs.membersCursor;
    String? serverTime;
    var page = 1;
    while (true) {
      final res = await api.get('/reception/members', query: {'per_page': 500, 'page': page, 'updated_since': ?since});
      serverTime ??= res['server_time'] as String?;
      final rows = (res['data'] as List).cast<Map<String, dynamic>>();
      await db.upsertMembers([for (final m in rows.where((m) => m['deleted'] != true)) ReceptionRepository.memberFromJson(m)]);
      await db.deleteMembers([for (final m in rows.where((m) => m['deleted'] == true)) m['id'] as int]);
      final meta = res['meta'] as Map<String, dynamic>?;
      if (meta == null || (meta['current_page'] as int) >= (meta['last_page'] as int)) break;
      page++;
    }
    if (serverTime != null) await prefs.setMembersCursor(serverTime);
  }

  Future<void> _bump(List<CheckIn> items, String error) => db.transaction(() async {
    for (final c in items) {
      await (db.update(db.checkIns)..where((x) => x.clientUuid.equals(c.clientUuid))).write(
        CheckInsCompanion(attempts: Value(c.attempts + 1), lastError: Value(error)),
      );
    }
  });

  Future<void> _fail(List<CheckIn> items, String error) => db.transaction(() async {
    for (final c in items) {
      await (db.update(db.checkIns)..where((x) => x.clientUuid.equals(c.clientUuid))).write(
        CheckInsCompanion(syncStatus: const Value('error'), attempts: Value(c.attempts + 1), lastError: Value(error)),
      );
    }
  });
}
