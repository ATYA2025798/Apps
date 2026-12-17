import 'dart:convert';

import 'package:drift/drift.dart';
import 'package:uuid/uuid.dart';

import '../../../core/db/app_database.dart';
import '../../../core/network/api_client.dart';
import 'cart.dart';

/// Records a sale on the device first (receipt + outbox + local stock), so the till never waits for the network.
class PosRepository {
  PosRepository(this.db, this.api, {Uuid? uuid, DateTime Function()? clock}) : _uuid = uuid ?? const Uuid(), _now = clock ?? DateTime.now;

  final AppDatabase db;
  final ApiClient api;
  final Uuid _uuid;
  final DateTime Function() _now;

  /// Returns the client_uuid of the new receipt.
  Future<String> recordSale({
    required Cart cart,
    required PayMethod method,
    required PaymentSplit split,
    Customer? customer,
    bool online = true,
    String? ownerPin,
    String currency = 'ILS',
    double? usdRate,
    int? cashForeignMinor,
  }) async {
    final id = _uuid.v4();
    final now = _now();
    final payload = <String, dynamic>{
      'client_uuid': id,
      'sold_at': now.toUtc().toIso8601String(),
      'created_offline': !online,
      'payment_method': method.name,
      'discount_minor': cart.discountMinor,
      'paid_cash_minor': split.cashMinor,
      'paid_app_minor': split.appMinor,
      if (customer?.serverId != null) 'customer_id': customer!.serverId,
      if (customer != null && customer.serverId == null) 'customer_client_uuid': customer.clientUuid,
      if (currency != 'ILS') ...{'currency': currency, 'exchange_rate': usdRate?.toString(), 'cash_foreign_minor': cashForeignMinor},
      'owner_pin': ?ownerPin,
      'items': [
        for (final l in cart.lines) {'product_id': l.productId, 'qty': l.toJson()['qty'], 'unit_price_minor': l.unitPriceMinor},
      ],
    };
    await db.transaction(() async {
      await db
          .into(db.receipts)
          .insert(
            ReceiptsCompanion.insert(
              clientUuid: id,
              totalMinor: cart.totalMinor,
              discountMinor: Value(cart.discountMinor),
              paymentMethod: method.name,
              paidCashMinor: Value(split.cashMinor),
              paidAppMinor: Value(split.appMinor),
              debtMinor: Value(split.debtMinor),
              customerKey: Value(customer?.key),
              customerName: Value(customer?.name),
              itemsJson: jsonEncode([for (final l in cart.lines) l.toJson()]),
              soldAt: now,
            ),
          );
      await db
          .into(db.outbox)
          .insert(
            OutboxCompanion.insert(
              clientUuid: id,
              kind: 'sale',
              payloadJson: jsonEncode(payload),
              customerKey: Value(split.debtMinor > 0 ? customer?.key : null),
              amountMinor: Value(split.debtMinor),
              createdAt: now,
            ),
          );
      for (final l in cart.lines) {
        await db.decrementStock(l.productId, l.qtyMilli);
      }
    });
    return id;
  }

  /// Online check of the owner PIN (offline, the PIN travels with the sale and the server checks it).
  Future<bool> verifyPin(String pin) async {
    final res = await api.post('/auth/verify-pin', data: {'pin': pin});
    return res['valid'] == true;
  }
}
