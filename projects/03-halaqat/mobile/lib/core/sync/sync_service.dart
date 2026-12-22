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
/// Only a validation error (422) refuses records. Any other failure (no network, 5xx, expired session, disabled
/// account, a Wi-Fi login page) says nothing about them: attempts go up, the run stops and the next one resumes.
class SyncService {
  SyncService({required this.db, required this.api, required this.prefs});

  static const chunk = 50;

  final AppDatabase db;
  final ApiClient api;
  final Prefs prefs;
  bool _running = false;
  bool _again = false;

  Future<SyncState> run() async {
    if (_running) {
      _again = true; // something was saved meanwhile: the running sync takes it too
      return SyncState.running;
    }
    _running = true;
    try {
      do {
        _again = false;
        await push('attendance', '/teacher/attendance/batch');
        await push('recitation', '/teacher/recitations/batch');
      } while (_again);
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
      await _send(path, items);
      answered += items.length;
    }
  }

  Future<void> _send(String path, List<OutboxData> items) async {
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
      if (e.kind != ApiErrorKind.validation) {
        await _mark(items, attemptsOnly: true, error: e.message ?? e.kind.name);
        rethrow;
      }
      if (items.length > 1) {
        // One bad record refuses the whole request: send them one by one so the good ones arrive.
        for (final o in items) {
          await _send(path, [o]);
        }
        return;
      }
      await _mark(items, error: e.fieldErrors.values.expand((v) => v).firstOrNull ?? e.message ?? e.kind.name);
      return;
    }
    final results = (res['results'] as List? ?? const []).cast<Map<String, dynamic>>();
    await applyResults(results, {for (final o in items) o.clientUuid: o.payload});
    // Unanswered records stay pending for the next run; asking again right away could go on forever.
    final answered = {for (final r in results) r['client_uuid']};
    if (items.any((o) => !answered.contains(o.clientUuid))) throw ApiException(ApiErrorKind.unknown, message: 'no results');
  }

  /// [sent] holds what was uploaded per record: one changed meanwhile (absent → present) stays pending and goes again.
  Future<void> applyResults(List<Map<String, dynamic>> results, Map<String, String> sent) => db.transaction(() async {
    for (final r in results) {
      final ok = r['status'] != 'error';
      final id = r['client_uuid'] as String;
      await (db.update(db.outbox)..where((o) => o.clientUuid.equals(id) & o.payload.equals(sent[id] ?? '') & o.status.equals('pending'))).write(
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
