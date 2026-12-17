import 'dart:async';
import 'dart:convert';

import 'package:drift/drift.dart';

import '../db/app_database.dart';
import '../network/api_client.dart';
import '../network/api_exception.dart';
import '../storage/prefs.dart';

enum SyncState { idle, running, offline, error }

/// Pushes the outbox: attendance first (parents get absence alerts sooner), then recitations.
/// Each batch answers per item; "ok/created/duplicate" → done, "error" → error (kept for the queue screen).
/// A retryable failure (no network, 5xx, 429) bumps attempts and stops; the next run resumes.
class SyncService {
  SyncService({required this.db, required this.api, required this.prefs});

  static const chunk = 50;

  final AppDatabase db;
  final ApiClient api;
  final Prefs prefs;
  bool _running = false;

  Future<SyncState> run() async {
    if (_running) return SyncState.running;
    _running = true;
    try {
      await push('attendance', '/teacher/attendance/batch');
      await push('recitation', '/teacher/recitations/batch');
      await db.purgeDone();
      await prefs.setLastSyncAt(DateTime.now());
      return SyncState.idle;
    } on ApiException catch (e) {
      return e.isRetryable ? SyncState.offline : SyncState.error;
    } finally {
      _running = false;
    }
  }

  /// Returns how many items the server answered for.
  Future<int> push(String kind, String path) async {
    var answered = 0;
    while (true) {
      final items = await db.pending(kind, chunk);
      if (items.isEmpty) return answered;
      final Map<String, dynamic> res;
      try {
        res = await api.post(
          path,
          data: {
            'items': [
              for (final o in items) {'client_uuid': o.clientUuid, ...(jsonDecode(o.payload) as Map<String, dynamic>)},
            ],
          },
        );
      } on ApiException catch (e) {
        if (e.isRetryable) {
          await _mark(items, attemptsOnly: true, error: e.message ?? e.kind.name);
          rethrow;
        }
        // Whole request refused (validation / permission): flag the chunk so the queue can move on.
        final reason = e.fieldErrors.values.expand((v) => v).firstOrNull ?? e.message ?? e.kind.name;
        await _mark(items, error: reason);
        answered += items.length;
        continue;
      }
      await applyResults((res['results'] as List).cast<Map<String, dynamic>>());
      answered += items.length;
    }
  }

  Future<void> applyResults(List<Map<String, dynamic>> results) => db.transaction(() async {
    for (final r in results) {
      final ok = r['status'] != 'error';
      await (db.update(db.outbox)..where((o) => o.clientUuid.equals(r['client_uuid'] as String))).write(
        OutboxCompanion(
          status: Value(ok ? 'done' : 'error'),
          lastError: Value(r['error'] as String?),
          whatsappUrl: Value(r['whatsapp_url'] as String?),
        ),
      );
    }
  });

  Future<void> _mark(List<OutboxData> items, {required String error, bool attemptsOnly = false}) => db.transaction(() async {
    for (final o in items) {
      await (db.update(db.outbox)..where((x) => x.clientUuid.equals(o.clientUuid))).write(
        OutboxCompanion(
          status: attemptsOnly ? const Value.absent() : const Value('error'),
          attempts: Value(o.attempts + 1),
          lastError: Value(error),
        ),
      );
    }
  });
}
