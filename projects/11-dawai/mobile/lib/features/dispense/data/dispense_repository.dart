import 'dart:convert';

import 'package:drift/drift.dart';
import 'package:uuid/uuid.dart';

import '../../../core/db/app_database.dart';
import 'fefo.dart';

/// Offline-first dispensing: FEFO is applied locally, local stock is decremented, the dispense is written to the
/// receipts table and queued in the outbox. The server re-applies FEFO on its real stock when it syncs.
class DispenseRepository {
  DispenseRepository(this.db, {Uuid? uuid}) : _uuid = uuid ?? const Uuid();

  final AppDatabase db;
  final Uuid _uuid;

  /// Builds a cart line for [qty] packs of [medicine] from the local batches.
  Future<CartLine> line(Medicine medicine, int qty) async =>
      CartLine(medicine: medicine, qty: qty, fefo: allocateFefo(await db.batchesFor(medicine.id), qty));

  /// Saves the dispense and returns its client_uuid.
  ///
  /// Every sale goes through the outbox and is sent with `created_offline: true`, even when the device is online:
  /// the packs have already left the counter, so the server must record the sale and flag any stale-stock problem
  /// (shortfall, a batch that expired meanwhile) as a conflict for the owner — never reject it and lose the sale.
  Future<String> checkout(Cart cart, {required String paymentMethod, required bool withPrescription, DateTime? at}) async {
    final uuid = _uuid.v4();
    final when = (at ?? DateTime.now()).toUtc();
    // One wire line per batch slice (pinned to that batch, so the server can refuse an expired one);
    // packs not covered locally are sent unpinned and the server decides (conflict when offline).
    final items = <Map<String, dynamic>>[];
    final receiptItems = <Map<String, dynamic>>[];
    for (final l in cart.lines) {
      for (final a in l.fefo.allocations) {
        items.add({
          'medicine_id': l.medicine.id,
          'quantity': a.qty,
          // goods received on this phone and not confirmed yet have no server batch: the server picks it (receipts go first)
          if (a.batchId > 0) 'batch_id': a.batchId,
          'unit_price_minor': a.unitPriceMinor,
        });
        receiptItems.add({
          'name': '${l.medicine.nameAr} ${l.medicine.strength}',
          'qty': a.qty,
          'batch_no': a.batchNo,
          'expiry': a.expiryDate,
          'price': a.unitPriceMinor,
        });
      }
      if (l.fefo.shortfall > 0) {
        items.add({'medicine_id': l.medicine.id, 'quantity': l.fefo.shortfall, 'unit_price_minor': l.fefo.shortfallPriceMinor});
        receiptItems.add({
          'name': '${l.medicine.nameAr} ${l.medicine.strength}',
          'qty': l.fefo.shortfall,
          'batch_no': null,
          'expiry': null,
          'price': l.fefo.shortfallPriceMinor,
        });
      }
    }
    final payload = {
      'client_uuid': uuid,
      'dispensed_at': when.toIso8601String(),
      'created_offline': true,
      'payment_method': paymentMethod,
      'with_prescription': withPrescription,
      'items': items,
    };
    await db.transaction(() async {
      for (final l in cart.lines) {
        for (final a in l.fefo.allocations) {
          await db.decrementBatch(a.batchId, a.qty);
        }
      }
      await db
          .into(db.receipts)
          .insert(
            ReceiptsCompanion.insert(
              clientUuid: uuid,
              totalMinor: cart.totalMinor,
              paymentMethod: paymentMethod,
              withPrescription: Value(withPrescription),
              itemsJson: jsonEncode(receiptItems),
              dispensedAt: when,
            ),
          );
      await db
          .into(db.outbox)
          .insert(
            OutboxCompanion.insert(
              clientUuid: uuid,
              kind: 'dispense',
              payloadJson: jsonEncode(payload),
              label: Value([for (final l in cart.lines) '${l.medicine.nameAr} × ${l.qty}'].join('، ')),
              createdAt: DateTime.now(),
            ),
          );
    });
    return uuid;
  }
}
