import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:dio/dio.dart';

import '../../features/orders/data/orders_repository.dart';
import '../config.dart';
import '../db/app_database.dart';
import '../network/api_client.dart';
import '../network/api_exception.dart';
import '../storage/prefs.dart';

enum SyncState { idle, running, offline, error }

/// Driver sync, in this order:
///  1. push the outbox oldest first (one request per change, multipart when a proof photo is attached);
///     a retryable failure (no network, 5xx) stops the push so the order of steps is preserved; it is retried forever;
///     an expired session stops it too, and the changes wait for the driver to sign in again;
///     a refusal (422/403/404) marks that change "rejected" and shows it to the driver;
///  2. pull the active orders.
class SyncService {
  SyncService({required this.db, required this.api, required this.prefs, required this.orders});

  final AppDatabase db;
  final ApiClient api;
  final Prefs prefs;
  final OrdersRepository orders;
  bool _running = false;
  bool _again = false;

  Future<SyncState> run() async {
    if (_running) {
      _again = true; // a step saved during this sync goes out right after it, not at the next periodic one
      return SyncState.running;
    }
    _running = true;
    try {
      do {
        _again = false;
        await push();
        await orders.pullActive();
        await prefs.setLastSyncAt(DateTime.now());
      } while (_again);
      return SyncState.idle;
    } on ApiException catch (e) {
      return e.isRetryable ? SyncState.offline : SyncState.error;
    } finally {
      _running = false;
    }
  }

  /// Returns how many changes the server answered. Throws the first retryable [ApiException].
  Future<int> push() async {
    var answered = 0;
    final blockedOrders = <int>{};
    final waitingOrders = <int>{};
    for (final item in await db.pending()) {
      if (waitingOrders.contains(item.orderId)) continue;
      // A refused step blocks the later steps of the same order (they would fail anyway).
      if (blockedOrders.contains(item.orderId)) {
        await db.markOutbox(item.clientUuid, state: 'rejected', error: 'previous_step_rejected', attempts: item.attempts + 1);
        continue;
      }
      try {
        final res = await api.post('/orders/${item.orderId}/status', data: await _body(item));
        await db.markOutbox(item.clientUuid, state: 'done', attempts: item.attempts + 1);
        final data = res['data'];
        if (data is Map) await orders.applyServerOrder(data.cast<String, dynamic>());
        await _deletePhoto(item.photoPath);
        answered++;
      } on ApiException catch (e) {
        if (e.kind == ApiErrorKind.unauthorized) rethrow;
        if (e.isRetryable) {
          final attempts = item.attempts + 1;
          await db.markOutbox(item.clientUuid, state: 'pending', error: e.message ?? e.kind.name, attempts: attempts);
          if (e.kind == ApiErrorKind.server && attempts >= AppConfig.maxAttempts) {
            waitingOrders.add(item.orderId);
            continue;
          }
          rethrow;
        }
        final reason = e.fieldErrors.values.expand((v) => v).firstOrNull ?? e.message ?? e.kind.name;
        await db.markOutbox(item.clientUuid, state: 'rejected', error: reason, attempts: item.attempts + 1);
        blockedOrders.add(item.orderId);
        answered++;
      }
    }
    if (blockedOrders.isNotEmpty) {
      // Bring the refused orders back to the server's truth.
      for (final id in blockedOrders) {
        try {
          await orders.fetch(id);
        } on ApiException {
          // the order may no longer be ours (403/404) — the next pull drops it
        }
      }
    }
    return answered;
  }

  Future<Object> _body(OutboxData item) async {
    final payload = (jsonDecode(item.payloadJson) as Map).cast<String, dynamic>();
    final fields = <String, dynamic>{'status': item.status, 'client_uuid': item.clientUuid, ...payload}..removeWhere((_, v) => v == null);
    final photo = item.photoPath;
    if (photo == null || !File(photo).existsSync()) return fields;
    return FormData.fromMap({...fields, 'photo': await MultipartFile.fromFile(photo, filename: 'proof.jpg')});
  }

  Future<void> _deletePhoto(String? path) async {
    if (path == null) return;
    try {
      final f = File(path);
      if (f.existsSync()) await f.delete();
    } catch (_) {}
  }
}
