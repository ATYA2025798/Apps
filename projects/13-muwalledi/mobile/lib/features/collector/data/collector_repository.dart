import 'dart:convert';

import 'package:drift/drift.dart';
import 'package:uuid/uuid.dart';

import '../../../core/db/app_database.dart';

/// Why a reading cannot be saved on the device (the server checks the same rules again).
enum ReadingProblem { noPhoto, lowerThanPrevious }

/// Client-side copy of the server rule «القراءة ≥ السابقة» + «صورة العداد إلزامية» (rollover is the owner's, from the dashboard).
ReadingProblem? validateReading({required int value, required int? previous, required String? photoPath}) {
  if (photoPath == null || photoPath.isEmpty) return ReadingProblem.noPhoto;
  if (previous != null && value < previous) return ReadingProblem.lowerThanPrevious;
  return null;
}

/// Consumption preview + a local hint when it looks abnormal (the server's flag is authoritative).
int? consumptionPreview(int value, int? previous) => previous == null ? null : value - previous;

/// Everything the collector records works offline: written locally + queued in the outbox.
class CollectorRepository {
  CollectorRepository(this.db, {Uuid? uuid}) : _uuid = uuid ?? const Uuid();

  final AppDatabase db;
  final Uuid _uuid;

  Future<String> recordReading({required RouteSubscriber subscriber, required int value, required String photoPath, DateTime? at}) async {
    final previous = await db.lastKnownValue(subscriber.id);
    final problem = validateReading(value: value, previous: previous, photoPath: photoPath);
    if (problem != null) throw ReadingRuleException(problem, previous);

    final id = _uuid.v4();
    final readAt = (at ?? DateTime.now()).toUtc();
    await db.transaction(() async {
      await db
          .into(db.localReadings)
          .insert(
            LocalReadingsCompanion.insert(
              clientUuid: id,
              subscriberId: subscriber.id,
              value: value,
              consumption: Value(consumptionPreview(value, previous)),
              photoPath: photoPath,
              readAt: readAt,
            ),
          );
      await _enqueue('reading', id, subscriber.id, {
        'client_uuid': id,
        'subscriber_id': subscriber.id,
        'value': value,
        'read_at': readAt.toIso8601String(),
        'photo_taken': true,
      });
      await _enqueue('photo', 'photo:$id', subscriber.id, {'reading_uuid': id, 'path': photoPath});
    });
    return id;
  }

  Future<String> recordPayment({
    required RouteSubscriber subscriber,
    required int amountMinor,
    required String method,
    String? reference,
  }) async {
    final id = _uuid.v4();
    final now = DateTime.now().toUtc();
    await db.transaction(() async {
      await db
          .into(db.localPayments)
          .insert(
            LocalPaymentsCompanion.insert(
              clientUuid: id,
              subscriberId: subscriber.id,
              subscriberName: subscriber.name,
              accountNo: subscriber.accountNo,
              phone: Value(subscriber.phone),
              amountMinor: amountMinor,
              method: method,
              reference: Value(reference),
              paidAt: now,
            ),
          );
      await _enqueue('payment', id, subscriber.id, {
        'client_uuid': id,
        'subscriber_id': subscriber.id,
        'amount_minor': amountMinor,
        'method': method,
        'reference': ?reference,
        'paid_at': now.toIso8601String(),
      }, amount: amountMinor);
    });
    return id;
  }

  Future<void> completeOrder(Order order, {String? notes}) => db.transaction(() async {
    final id = _uuid.v4();
    await _enqueue('order_done', id, order.subscriberId, {
      'order_id': order.id,
      'done_at': DateTime.now().toUtc().toIso8601String(),
      'notes': ?notes,
    });
    await (db.update(db.orders)..where((o) => o.id.equals(order.id))).write(const OrdersCompanion(doneLocally: Value(true)));
  });

  /// Cash collected on this device for a local day (what the collector should hand over).
  Future<(int count, int sum)> cashForDay(DateTime localDay) async {
    final from = DateTime(localDay.year, localDay.month, localDay.day).toUtc();
    final to = from.add(const Duration(days: 1));
    final rows = await (db.select(
      db.localPayments,
    )..where((p) => p.method.equals('cash') & p.paidAt.isBiggerOrEqualValue(from) & p.paidAt.isSmallerThanValue(to))).get();
    return (rows.length, rows.fold<int>(0, (a, p) => a + p.amountMinor));
  }

  Future<void> closeDay(DateTime localDay, int handedOverMinor, {String? notes}) {
    final id = _uuid.v4();
    final day =
        '${localDay.year.toString().padLeft(4, '0')}-${localDay.month.toString().padLeft(2, '0')}-${localDay.day.toString().padLeft(2, '0')}';
    return _enqueue('session_close', id, null, {'client_uuid': id, 'day': day, 'handed_over_minor': handedOverMinor, 'notes': ?notes});
  }

  Future<void> _enqueue(String kind, String id, int? subscriberId, Map<String, dynamic> payload, {int amount = 0}) => db
      .into(db.outbox)
      .insert(
        OutboxCompanion.insert(
          clientUuid: id,
          kind: kind,
          payloadJson: jsonEncode(payload),
          subscriberId: Value(subscriberId),
          amountMinor: Value(amount),
          createdAt: DateTime.now(),
        ),
      );
}

class ReadingRuleException implements Exception {
  ReadingRuleException(this.problem, this.previous);

  final ReadingProblem problem;
  final int? previous;
}
