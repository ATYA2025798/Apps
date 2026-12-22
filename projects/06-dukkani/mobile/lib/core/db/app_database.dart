import 'dart:convert';

import 'package:drift/drift.dart';
import 'package:drift_flutter/drift_flutter.dart';

import '../util/arabic.dart';
import '../util/money.dart';

part 'app_database.g.dart';

/// Catalogue mirror (pulled from GET /sync/catalog). Used by the till with no network.
class Categories extends Table {
  IntColumn get id => integer()();
  TextColumn get name => text()();
  IntColumn get sort => integer().withDefault(const Constant(0))();

  @override
  Set<Column> get primaryKey => {id};
}

class Products extends Table {
  IntColumn get id => integer()();
  IntColumn get categoryId => integer().nullable()();
  TextColumn get name => text()();
  TextColumn get barcode => text().nullable()();
  TextColumn get unit => text().withDefault(const Constant('piece'))();
  BoolColumn get soldByWeight => boolean().withDefault(const Constant(false))();
  IntColumn get priceMinor => integer()();

  /// Only filled for the owner (the API never sends purchase cost to cashiers).
  IntColumn get costMinor => integer().nullable()();
  IntColumn get stockMilli => integer().withDefault(const Constant(0))();
  IntColumn get lowStockMilli => integer().withDefault(const Constant(0))();
  TextColumn get imageUrl => text().nullable()();
  BoolColumn get isActive => boolean().withDefault(const Constant(true))();

  @override
  Set<Column> get primaryKey => {id};
}

/// Customers. `key` is `s:<server id>` for synced customers or `c:<client uuid>` for one added offline
/// (it becomes `s:…` after the next pull; sales keep pointing to it through `clientUuid`).
/// `balanceMinor` is the server balance (Σ ledger); pending local debts/payments are added on top when shown.
class Customers extends Table {
  TextColumn get key => text()();
  IntColumn get serverId => integer().nullable()();
  TextColumn get clientUuid => text().nullable()();
  TextColumn get name => text()();
  TextColumn get phone => text().nullable()();
  IntColumn get balanceMinor => integer().withDefault(const Constant(0))();
  IntColumn get creditLimitMinor => integer().nullable()();
  TextColumn get statementUrl => text().nullable()();
  TextColumn get whatsappUrl => text().nullable()();

  @override
  Set<Column> get primaryKey => {key};
}

/// Receipts made on this device (shown in "today's receipts" and used for the receipt image).
class Receipts extends Table {
  TextColumn get clientUuid => text()();
  TextColumn get number => text().nullable()();
  IntColumn get totalMinor => integer()();
  IntColumn get discountMinor => integer().withDefault(const Constant(0))();
  TextColumn get paymentMethod => text()();
  IntColumn get paidCashMinor => integer().withDefault(const Constant(0))();
  IntColumn get paidAppMinor => integer().withDefault(const Constant(0))();
  IntColumn get debtMinor => integer().withDefault(const Constant(0))();
  TextColumn get customerKey => text().nullable()();
  TextColumn get customerName => text().nullable()();
  TextColumn get itemsJson => text()();
  DateTimeColumn get soldAt => dateTime()();

  @override
  Set<Column> get primaryKey => {clientUuid};
}

/// The outbox: everything recorded offline, pushed in order (customers → sales → payments).
/// status: pending → done | rejected. The server is idempotent on client_uuid, so re-sending is safe.
class Outbox extends Table {
  IntColumn get id => integer().autoIncrement()();
  TextColumn get clientUuid => text().unique()();

  /// customer | sale | payment
  TextColumn get kind => text()();
  TextColumn get payloadJson => text()();

  /// For effects on balances while pending.
  TextColumn get customerKey => text().nullable()();
  IntColumn get amountMinor => integer().withDefault(const Constant(0))();
  TextColumn get status => text().withDefault(const Constant('pending'))();
  IntColumn get attempts => integer().withDefault(const Constant(0))();
  TextColumn get lastError => text().nullable()();
  BoolColumn get needsReview => boolean().withDefault(const Constant(false))();
  DateTimeColumn get createdAt => dateTime()();
}

/// In the browser the data lives in IndexedDB/OPFS through web/sqlite3.wasm and web/drift_worker.js.
QueryExecutor _open() => driftDatabase(
  name: 'dukkani',
  web: DriftWebOptions(sqlite3Wasm: Uri.parse('sqlite3.wasm'), driftWorker: Uri.parse('drift_worker.js')),
);

@DriftDatabase(tables: [Categories, Products, Customers, Receipts, Outbox])
class AppDatabase extends _$AppDatabase {
  AppDatabase([QueryExecutor? executor]) : super(executor ?? _open());

  @override
  int get schemaVersion => 1;

  // ---------- catalogue ----------
  Stream<List<Category>> watchCategories() => (select(categories)..orderBy([(c) => OrderingTerm.asc(c.sort)])).watch();

  Stream<List<Product>> watchProducts({String query = '', int? categoryId, bool lowOnly = false}) {
    final q = select(products)..where((p) => p.isActive.equals(true));
    if (query.trim().isNotEmpty) {
      final like = '%${foldArabic(query.trim())}%';
      q.where((p) => foldedColumn(p.name).like(like) | p.barcode.equals(query.trim()));
    }
    if (categoryId != null) q.where((p) => p.categoryId.equals(categoryId));
    if (lowOnly) q.where((p) => p.stockMilli.isSmallerOrEqual(p.lowStockMilli));
    q.orderBy([(p) => OrderingTerm.asc(p.name)]);
    return q.watch();
  }

  Future<Product?> productByBarcode(String code) =>
      (select(products)..where((p) => p.barcode.equals(code.trim()) & p.isActive.equals(true))).getSingleOrNull();

  Future<int> productsCount() async {
    final c = products.id.count();
    return (await (selectOnly(products)..addColumns([c])).map((r) => r.read(c) ?? 0).getSingle());
  }

  Future<void> upsertCatalog(List<CategoriesCompanion> cats, List<int> deletedCats, List<ProductsCompanion> rows, List<int> deleted) =>
      transaction(() async {
        await batch((b) {
          b.insertAllOnConflictUpdate(categories, cats);
          b.insertAllOnConflictUpdate(products, rows);
        });
        if (deleted.isNotEmpty) await (delete(products)..where((p) => p.id.isIn(deleted))).go();
        if (deletedCats.isNotEmpty) await (delete(categories)..where((c) => c.id.isIn(deletedCats))).go();
      });

  Future<void> decrementStock(int productId, int milli) =>
      customStatement('UPDATE products SET stock_milli = stock_milli - ? WHERE id = ?', [milli, productId]);

  // ---------- customers ----------
  /// Customers with the effective balance = server balance + pending local debts − pending local payments.
  Stream<List<(Customer, int)>> watchCustomers({String query = '', bool inDebtOnly = false}) {
    final q = select(customers);
    if (query.trim().isNotEmpty) {
      final like = '%${foldArabic(query.trim())}%';
      q.where((c) => foldedColumn(c.name).like(like) | c.phone.like('%${normalizeDigits(query)}%'));
    }
    q.orderBy([(c) => OrderingTerm.asc(c.name)]);
    // re-run when either the customers or the outbox (pending debts/payments) change
    final trigger = customSelect('SELECT 1', readsFrom: {customers, outbox}).watch();
    return trigger.asyncMap((_) async {
      final rows = await q.get();
      final pending = await pendingEffects();
      final out = [for (final c in rows) (c, c.balanceMinor + (pending[c.key] ?? 0))];
      return inDebtOnly ? out.where((e) => e.$2 > 0).toList() : out;
    });
  }

  Future<Customer?> customerByKey(String key) => (select(customers)..where((c) => c.key.equals(key))).getSingleOrNull();

  Stream<Customer?> watchCustomer(String key) => (select(customers)..where((c) => c.key.equals(key))).watchSingleOrNull();

  /// Σ pending signed amounts per customer key (+ debt from sales, − payments).
  Future<Map<String, int>> pendingEffects() async {
    final rows = await (select(outbox)..where((o) => o.status.equals('pending') & o.customerKey.isNotNull())).get();
    final m = <String, int>{};
    for (final r in rows) {
      m[r.customerKey!] = (m[r.customerKey!] ?? 0) + r.amountMinor;
    }
    return m;
  }

  Future<int> effectiveBalance(Customer c) async {
    final p = await pendingEffects();
    return c.balanceMinor + (p[c.key] ?? 0);
  }

  /// Applies a page of server customers; a server row replaces the local `c:<uuid>` placeholder of the same client_uuid.
  Future<void> upsertCustomers(List<CustomersCompanion> rows, List<int> deleted) => transaction(() async {
    for (final r in rows) {
      final uuid = r.clientUuid.value;
      if (uuid != null) {
        await (delete(customers)..where((c) => c.key.equals('c:$uuid'))).go();
        // pending sales/payments that referenced the placeholder now point to the server key
        await (update(outbox)..where((o) => o.customerKey.equals('c:$uuid'))).write(OutboxCompanion(customerKey: Value(r.key.value)));
        await (update(receipts)..where((o) => o.customerKey.equals('c:$uuid'))).write(ReceiptsCompanion(customerKey: Value(r.key.value)));
      }
    }
    await batch((b) => b.insertAllOnConflictUpdate(customers, rows));
    if (deleted.isNotEmpty) await (delete(customers)..where((c) => c.serverId.isIn(deleted))).go();
  });

  // ---------- outbox ----------
  Stream<int> watchPendingCount() => _pendingCount().watchSingle();

  /// The count right now, for a decision (signing out) rather than a badge.
  Future<int> pendingCount() => _pendingCount().getSingle();

  Selectable<int> _pendingCount() {
    final c = outbox.id.count(filter: outbox.status.equals('pending'));
    return (selectOnly(outbox)..addColumns([c])).map((r) => r.read(c) ?? 0);
  }

  Future<List<OutboxData>> pending(String kind, int limit) =>
      (select(outbox)
            ..where((o) => o.status.equals('pending') & o.kind.equals(kind))
            ..orderBy([(o) => OrderingTerm.asc(o.id)])
            ..limit(limit))
          .get();

  /// Rejected items + those that keep failing, for the "sync problems" list.
  Stream<List<OutboxData>> watchProblems() =>
      (select(outbox)
            ..where(
              (o) =>
                  o.status.equals('rejected') | o.needsReview.equals(true) | (o.status.equals('pending') & o.attempts.isBiggerThanValue(0)),
            )
            ..orderBy([(o) => OrderingTerm.desc(o.id)]))
          .watch();

  Future<void> markOutbox(String uuid, {required String status, String? error, bool needsReview = false}) => transaction(() async {
    if (status == 'done') {
      // The server has it now: keep the debt/payment in the shown balance until the next pull brings the server's figure.
      final o = await (select(outbox)..where((o) => o.clientUuid.equals(uuid))).getSingleOrNull();
      if (o != null && o.status == 'pending' && o.customerKey != null && o.amountMinor != 0) {
        await customUpdate(
          'UPDATE customers SET balance_minor = balance_minor + ? WHERE "key" = ?',
          variables: [Variable.withInt(o.amountMinor), Variable.withString(o.customerKey!)],
          updates: {customers},
        );
      }
    }
    await (update(outbox)..where((o) => o.clientUuid.equals(uuid))).write(
      OutboxCompanion(status: Value(status), lastError: Value(error), needsReview: Value(needsReview)),
    );
  });

  /// A sale the server refused only because the balance there is already over the limit. The goods left the shop, so it
  /// is sent again as an offline sale: the server records it and flags it for the owner. False = it already was one.
  Future<bool> resendAsOffline(String uuid) async {
    final o = await (select(outbox)..where((o) => o.clientUuid.equals(uuid))).getSingleOrNull();
    if (o == null) return false;
    final payload = (jsonDecode(o.payloadJson) as Map).cast<String, dynamic>();
    if (payload['created_offline'] == true) return false;
    await (update(outbox)..where((o) => o.clientUuid.equals(uuid))).write(
      OutboxCompanion(payloadJson: Value(jsonEncode({...payload, 'created_offline': true}))),
    );
    return true;
  }

  /// Everything the server has not accepted, to set aside when another user signs in on this device.
  Future<List<OutboxData>> unfinished() => (select(outbox)..where((o) => o.status.equals('done').not())).get();

  Future<void> restoreOutbox(List<OutboxData> rows) => batch((b) => b.insertAllOnConflictUpdate(outbox, rows));

  Future<void> bumpAttempts(List<String> uuids, String error) => customStatement(
    'UPDATE outbox SET attempts = attempts + 1, last_error = ? WHERE client_uuid IN (${List.filled(uuids.length, '?').join(',')})',
    [error, ...uuids],
  );

  Stream<List<Receipt>> watchReceipts(DateTime since) =>
      (select(receipts)
            ..where((r) => r.soldAt.isBiggerOrEqualValue(since))
            ..orderBy([(r) => OrderingTerm.desc(r.soldAt)]))
          .watch();

  Future<Receipt?> receipt(String uuid) => (select(receipts)..where((r) => r.clientUuid.equals(uuid))).getSingleOrNull();

  Future<void> wipe() => transaction(() async {
    for (final t in allTables) {
      await delete(t).go();
    }
  });
}
