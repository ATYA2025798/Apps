import 'dart:async';
import 'dart:convert';

import 'package:drift/drift.dart';

import '../db/app_database.dart';
import '../network/api_client.dart';
import '../network/api_exception.dart';
import '../storage/prefs.dart';
import 'outbox_processor.dart';
import 'upload_queue.dart';

enum SyncState { idle, running, offline, error }

/// Agent sync: push the outbox first (sessions, deliveries, updates), then video uploads, then pull changes.
class SyncService {
  SyncService({required this.db, required this.api, required this.prefs, required this.uploads});

  final AppDatabase db;
  final ApiClient api;
  final Prefs prefs;
  final UploadQueue uploads;
  bool _running = false;
  bool _again = false;
  bool _stopped = false;

  /// Called when the signed-in user changes: nothing of his may be sent any more.
  void stop() => _stopped = true;

  Future<SyncState> run() async {
    if (_running) {
      _again = true; // something was saved meanwhile: send it right after this round, not at the next timer
      return SyncState.running;
    }
    _running = true;
    try {
      SyncState state;
      do {
        _again = false;
        state = await _once();
      } while (_again && !_stopped && state == SyncState.idle);
      return state;
    } finally {
      _running = false;
    }
  }

  Future<SyncState> _once() async {
    try {
      final push = await OutboxProcessor(db, api.send, onAccepted: _onAccepted, stopped: () => _stopped).run();
      if (push.stoppedOnNetwork) return SyncState.offline;
      final uploadsOk = await uploads.run(stopped: () => _stopped);
      if (_stopped) return SyncState.offline;
      await pull();
      await prefs.setLastSyncAt(DateTime.now());
      return uploadsOk ? SyncState.idle : SyncState.offline;
    } on ApiException catch (e) {
      return e.kind == ApiErrorKind.network ? SyncState.offline : SyncState.error;
    } catch (_) {
      if (_stopped) return SyncState.offline; // the database was closed with the session
      rethrow;
    }
  }

  Future<void> _onAccepted(OutboxData item, Map<String, dynamic> body) async {
    if (item.endpoint == '/agent/deliveries') {
      final status = (body['data'] as Map?)?['status'] as String?;
      if (status != null) await db.setDeliveryStatus(item.clientUuid, status);
    }
  }

  /// GET /sync/changes?since= → refresh orphans, due payments and server statuses of our deliveries.
  Future<void> pull() async {
    final res = await api.get('/sync/changes', query: {if (prefs.syncCursor != null) 'since': prefs.syncCursor});
    await db.upsertOrphans([
      for (final o in (res['orphans'] as List? ?? const []).cast<Map<String, dynamic>>())
        OrphansCompanion.insert(
          id: Value(o['id'] as int),
          code: o['code'] as String,
          fullName: o['full_name'] as String,
          age: o['age'] as int,
          educationStage: Value(o['education_stage'] as String?),
          healthSummary: Value(o['health_summary'] as String?),
          privacyLevel: o['privacy_level'] as String,
          guardianName: Value((o['guardian'] as Map?)?['name'] as String?),
          guardianPhone: Value((o['guardian'] as Map?)?['phone'] as String?),
          region: Value((o['guardian'] as Map?)?['region'] as String?),
        ),
    ]);
    await db.replaceDue([for (final d in (res['due_payments'] as List? ?? const []).cast<Map<String, dynamic>>()) duePaymentFromJson(d)]);
    for (final d in (res['deliveries'] as List? ?? const []).cast<Map<String, dynamic>>()) {
      final uuid = d['client_uuid'] as String, reason = d['rejection_reason'] as String?;
      if (d['status'] == 'rejected' && d['payment_id'] != null) {
        await db.addRejected(
          clientUuid: uuid,
          paymentId: d['payment_id'] as int,
          periodMonth: d['period_month'] as String,
          at: DateTime.tryParse(d['delivered_at'] as String? ?? '') ?? DateTime.now(),
          reason: reason,
        );
      }
      await db.setDeliveryStatus(uuid, d['status'] as String, reason: reason);
    }
    await prefs.setSyncCursor(res['server_time'] as String?);
  }

  static DuePaymentsCompanion duePaymentFromJson(Map<String, dynamic> d) {
    final o = d['orphan'] as Map<String, dynamic>;
    return DuePaymentsCompanion.insert(
      paymentId: Value(d['payment_id'] as int),
      sponsorshipId: d['sponsorship_id'] as int,
      periodMonth: d['period_month'] as String,
      periodLabel: d['period_label'] as String,
      amountIlsMinor: d['amount_ils_minor'] as int,
      amountIls: d['amount_ils'] as String,
      isShared: Value(d['is_shared'] as bool? ?? false),
      orphanId: o['id'] as int,
      orphanName: o['full_name'] as String,
      orphanCode: o['code'] as String,
      privacyLevel: o['privacy_level'] as String,
      guardianName: o['guardian_name'] as String,
      guardianPhone: o['guardian_phone'] as String,
      region: o['region'] as String,
      address: Value(o['address'] as String?),
    );
  }

  static String encode(Map<String, dynamic> m) => jsonEncode(m);
}
