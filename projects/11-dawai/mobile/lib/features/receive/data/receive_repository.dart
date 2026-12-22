import 'dart:convert';

import 'package:drift/drift.dart';
import 'package:uuid/uuid.dart';

import '../../../core/db/app_database.dart';

/// Goods receipt (batch + expiry + quantity + prices). Queued in the outbox (idempotent by client_uuid) so it also
/// works offline; the packs are on the local shelf at once and the server's batch replaces them at the next pull.
class ReceiveRepository {
  ReceiveRepository(this.db, {Uuid? uuid}) : _uuid = uuid ?? const Uuid();

  final AppDatabase db;
  final Uuid _uuid;

  Future<String> enqueue({
    required Medicine medicine,
    required String batchNo,
    required String expiryDate,
    required int quantity,
    required int purchasePriceMinor,
    required int salePriceMinor,
    String? supplier,
    bool mayChangePrice = false,
  }) async {
    final uuid = _uuid.v4();
    await db.receiveLocally(
      OutboxCompanion.insert(
        clientUuid: uuid,
        kind: 'receipt',
        payloadJson: jsonEncode({
          'client_uuid': uuid,
          'medicine_id': medicine.id,
          'batch_no': batchNo.trim(),
          'expiry_date': expiryDate,
          'quantity': quantity,
          'purchase_price_minor': purchasePriceMinor,
          'sale_price_minor': salePriceMinor,
          if (supplier != null && supplier.trim().isNotEmpty) 'supplier': supplier.trim(),
        }),
        label: Value('${medicine.nameAr} ${medicine.strength} × $quantity'),
        createdAt: DateTime.now(),
      ),
      BatchesCompanion.insert(
        medicineId: medicine.id,
        batchNo: batchNo.trim(),
        expiryDate: expiryDate,
        quantity: quantity,
        purchasePriceMinor: Value(purchasePriceMinor),
        salePriceMinor: salePriceMinor,
      ),
      mayChangePrice: mayChangePrice,
    );
    return uuid;
  }
}
