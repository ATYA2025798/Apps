import 'dart:convert';

import 'package:drift/drift.dart';
import 'package:uuid/uuid.dart';

import '../../../core/db/app_database.dart';
import '../../../core/network/api_client.dart';

class StatementEntry {
  const StatementEntry({
    required this.type,
    required this.amountMinor,
    required this.balanceAfterMinor,
    required this.occurredAt,
    this.saleNumber,
    this.note,
    this.isReversal = false,
    this.foreignMinor,
    this.currency = 'ILS',
  });

  factory StatementEntry.fromJson(Map<String, dynamic> j) => StatementEntry(
    type: j['type'] as String,
    amountMinor: j['amount_minor'] as int,
    balanceAfterMinor: j['balance_after_minor'] as int,
    occurredAt: DateTime.parse(j['occurred_at'] as String),
    saleNumber: j['sale_number'] as String?,
    note: j['note'] as String?,
    isReversal: j['reverses_id'] != null,
    foreignMinor: j['foreign_amount_minor'] as int?,
    currency: j['currency'] as String? ?? 'ILS',
  );

  final String type;
  final int amountMinor;
  final int balanceAfterMinor;
  final DateTime occurredAt;
  final String? saleNumber;
  final String? note;
  final bool isReversal;
  final int? foreignMinor;
  final String currency;
}

/// Customers & the credit book on the device. Adding a customer and taking a payment work offline (outbox);
/// the full statement is read from the server when online.
class DebtsRepository {
  DebtsRepository(this.db, this.api, {Uuid? uuid, DateTime Function()? clock}) : _uuid = uuid ?? const Uuid(), _now = clock ?? DateTime.now;

  final AppDatabase db;
  final ApiClient api;
  final Uuid _uuid;
  final DateTime Function() _now;

  Future<Customer> addCustomer({required String name, String? phone}) async {
    final id = _uuid.v4();
    final key = 'c:$id';
    await db.transaction(() async {
      await db.into(db.customers).insert(CustomersCompanion.insert(key: key, clientUuid: Value(id), name: name, phone: Value(phone)));
      await db
          .into(db.outbox)
          .insert(
            OutboxCompanion.insert(
              clientUuid: id,
              kind: 'customer',
              payloadJson: jsonEncode({'client_uuid': id, 'name': name, 'phone': ?phone}),
              createdAt: _now(),
            ),
          );
    });
    return (await db.customerByKey(key))!;
  }

  /// [amountMinor] is in the payment currency (agorot or US cents); [ilsMinor] is its ILS value for the local balance.
  Future<String> recordPayment(
    Customer c, {
    required int amountMinor,
    required int ilsMinor,
    String currency = 'ILS',
    double? rate,
    String? note,
  }) async {
    final id = _uuid.v4();
    await db
        .into(db.outbox)
        .insert(
          OutboxCompanion.insert(
            clientUuid: id,
            kind: 'payment',
            customerKey: Value(c.key),
            amountMinor: Value(-ilsMinor),
            payloadJson: jsonEncode({
              'client_uuid': id,
              'amount_minor': amountMinor,
              'currency': currency,
              if (currency != 'ILS') 'exchange_rate': rate?.toString(),
              'note': ?note,
              'occurred_at': _now().toUtc().toIso8601String(),
            }),
            createdAt: _now(),
          ),
        );
    return id;
  }

  Future<({int balance, List<StatementEntry> entries})> statement(int serverId) async {
    final res = await api.get('/customers/$serverId/statement');
    return (
      balance: res['balance_minor'] as int,
      entries: [for (final e in (res['entries'] as List)) StatementEntry.fromJson((e as Map).cast<String, dynamic>())],
    );
  }
}
