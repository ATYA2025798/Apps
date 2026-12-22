import 'dart:convert';

import 'package:drift/drift.dart';

import '../db/app_database.dart';
import '../network/api_exception.dart';

/// Sends one outbox request. Implemented by ApiClient.send in the app, by fakes in tests.
typedef OutboxTransport = Future<(int, Map<String, dynamic>)> Function(String method, String endpoint, Object? body);

/// Called after the server accepted an item (e.g. to store the server status of a delivery).
typedef OutboxAccepted = Future<void> Function(OutboxData item, Map<String, dynamic> response);

class OutboxResult {
  OutboxResult({this.sent = 0, this.failed = 0, this.stoppedOnNetwork = false});

  int sent;
  int failed;
  bool stoppedOnNetwork;
}

/// Replays queued requests strictly in order:
///  - 2xx → removed from the outbox (200 on a repeated client_uuid counts as success: endpoints are idempotent);
///  - retryable failure (offline, 5xx, 429) → attempts+1 and STOP, so later items never overtake earlier ones;
///  - permanent failure (422/403/404) → marked failed with the server message and the queue continues.
class OutboxProcessor {
  OutboxProcessor(this.db, this.transport, {this.onAccepted, this.stopped});

  final AppDatabase db;
  final OutboxTransport transport;
  final OutboxAccepted? onAccepted;

  /// True once the user signed out: his requests must not go out under the next user.
  final bool Function()? stopped;

  Future<OutboxResult> run() async {
    final result = OutboxResult();
    for (final item in await db.pendingOutbox()) {
      if (stopped?.call() ?? false) {
        result.stoppedOnNetwork = true;
        break;
      }
      try {
        final (status, body) = await transport(item.method, item.endpoint, jsonDecode(item.payloadJson));
        if (status >= 200 && status < 300) {
          await (db.delete(db.outbox)..where((o) => o.id.equals(item.id))).go();
          await onAccepted?.call(item, body);
          result.sent++;
        }
      } on ApiException catch (e) {
        if (e.isRetryable) {
          await _bump(item, e.message ?? e.kind.name);
          result.stoppedOnNetwork = true;
          break;
        }
        await (db.update(db.outbox)..where((o) => o.id.equals(item.id))).write(
          OutboxCompanion(failed: const Value(true), attempts: Value(item.attempts + 1), lastError: Value(e.reason)),
        );
        result.failed++;
      }
    }
    return result;
  }

  Future<void> _bump(OutboxData item, String error) => (db.update(
    db.outbox,
  )..where((o) => o.id.equals(item.id))).write(OutboxCompanion(attempts: Value(item.attempts + 1), lastError: Value(error)));
}
