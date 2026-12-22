import 'package:drift/drift.dart';
import 'package:drift_flutter/drift_flutter.dart';

import '../util/arabic.dart';
import '../util/money.dart';

part 'app_database.g.dart';

/// Shared catalogue mirror (GET /pharmacy/catalog). Used by the dispensing screen with no network.
class Medicines extends Table {
  IntColumn get id => integer()();
  TextColumn get nameAr => text()();
  TextColumn get nameEn => text()();
  IntColumn get ingredientId => integer()();
  TextColumn get ingredientName => text().nullable()();
  TextColumn get ingredientNameAr => text().nullable()();
  TextColumn get strength => text()();
  TextColumn get form => text()();
  TextColumn get formLabel => text().nullable()();
  TextColumn get packSize => text().nullable()();
  TextColumn get barcode => text().nullable()();
  BoolColumn get prescriptionOnly => boolean().withDefault(const Constant(false))();
  BoolColumn get isChronic => boolean().withDefault(const Constant(false))();

  @override
  Set<Column> get primaryKey => {id};
}

/// This pharmacy's batches (تشغيلات). `quantity` is decremented locally on every offline dispense;
/// the next pull replaces it with the server value.
class Batches extends Table {
  IntColumn get id => integer()();
  IntColumn get medicineId => integer()();
  TextColumn get batchNo => text()();

  /// yyyy-mm-dd
  TextColumn get expiryDate => text()();
  IntColumn get quantity => integer()();
  IntColumn get reservedQty => integer().withDefault(const Constant(0))();
  IntColumn get purchasePriceMinor => integer().withDefault(const Constant(0))();
  IntColumn get salePriceMinor => integer()();
  TextColumn get supplier => text().nullable()();

  @override
  Set<Column> get primaryKey => {id};
}

/// Dispenses made on this device (today's list and the receipt screen).
class Receipts extends Table {
  TextColumn get clientUuid => text()();
  TextColumn get number => text().nullable()();
  IntColumn get totalMinor => integer()();
  TextColumn get paymentMethod => text()();
  BoolColumn get withPrescription => boolean().withDefault(const Constant(false))();
  BoolColumn get hasConflict => boolean().withDefault(const Constant(false))();
  TextColumn get itemsJson => text()();
  DateTimeColumn get dispensedAt => dateTime()();

  @override
  Set<Column> get primaryKey => {clientUuid};
}

/// The outbox: everything recorded on the device, pushed in order (receipts → dispenses).
/// status: pending → done | rejected. The server is idempotent on client_uuid, so re-sending is safe.
class Outbox extends Table {
  IntColumn get id => integer().autoIncrement()();
  TextColumn get clientUuid => text().unique()();

  /// dispense | receipt
  TextColumn get kind => text()();
  TextColumn get payloadJson => text()();

  /// Short human label for the sync queue screen (e.g. "3 أصناف · 45.00 ₪").
  TextColumn get label => text().withDefault(const Constant(''))();
  TextColumn get status => text().withDefault(const Constant('pending'))();
  IntColumn get attempts => integer().withDefault(const Constant(0))();
  TextColumn get lastError => text().nullable()();

  /// The server accepted it but raised a stock conflict (over-sale or expired batch).
  BoolColumn get conflict => boolean().withDefault(const Constant(false))();
  DateTimeColumn get createdAt => dateTime()();
}

/// A medicine with its local sellable stock (unexpired batches minus reserved packs).
class StockedMedicine {
  const StockedMedicine(this.medicine, this.available, this.nearestExpiry);

  final Medicine medicine;
  final int available;
  final String? nearestExpiry;
}

/// In the browser the data lives in IndexedDB/OPFS through web/sqlite3.wasm and web/drift_worker.js.
QueryExecutor _open() => driftDatabase(
  name: 'dawai',
  web: DriftWebOptions(sqlite3Wasm: Uri.parse('sqlite3.wasm'), driftWorker: Uri.parse('drift_worker.js')),
);

@DriftDatabase(tables: [Medicines, Batches, Receipts, Outbox])
class AppDatabase extends _$AppDatabase {
  AppDatabase([QueryExecutor? executor]) : super(executor ?? _open());

  @override
  int get schemaVersion => 1;

  // ---------- catalogue ----------
  Future<void> upsertCatalog(List<MedicinesCompanion> meds, List<int> deletedMeds, List<BatchesCompanion> rows, List<int> deletedBatches) =>
      transaction(() async {
        await batch((b) {
          b.insertAllOnConflictUpdate(medicines, meds);
          b.insertAllOnConflictUpdate(batches, rows);
        });
        if (deletedMeds.isNotEmpty) await (delete(medicines)..where((m) => m.id.isIn(deletedMeds))).go();
        if (deletedBatches.isNotEmpty) await (delete(batches)..where((x) => x.id.isIn(deletedBatches))).go();
      });

  Future<int> medicinesCount() async {
    final c = medicines.id.count();
    return (await (selectOnly(medicines)..addColumns([c])).map((r) => r.read(c) ?? 0).getSingle());
  }

  Future<Medicine?> medicineByBarcode(String code) =>
      (select(medicines)..where((m) => m.barcode.equals(normalizeDigits(code)))).getSingleOrNull();

  Future<Medicine?> medicine(int id) => (select(medicines)..where((m) => m.id.equals(id))).getSingleOrNull();

  /// Medicines matching a name / ingredient / barcode, with local sellable stock (stocked first).
  Stream<List<StockedMedicine>> watchStocked({String query = '', bool inStockOnly = false}) {
    final q = query.trim();
    final trigger = customSelect('SELECT 1', readsFrom: {medicines, batches}).watch();
    return trigger.asyncMap((_) async {
      final sel = select(medicines);
      if (q.isNotEmpty) {
        final like = '%$q%';
        final folded = foldArabic(like);
        sel.where(
          (m) =>
              foldedColumn(m.nameAr).like(folded) |
              m.nameEn.like(like) |
              m.ingredientName.like(like) |
              foldedColumn(m.ingredientNameAr).like(folded) |
              m.barcode.equals(normalizeDigits(q)),
        );
      }
      sel.orderBy([(m) => OrderingTerm.asc(m.nameAr)]);
      final meds = await sel.get();
      final stock = await sellableByMedicine();
      final out = [
        for (final m in meds)
          if (!inStockOnly || (stock[m.id]?.$1 ?? 0) > 0) StockedMedicine(m, stock[m.id]?.$1 ?? 0, stock[m.id]?.$2),
      ]..sort((a, b) => (b.available > 0 ? 1 : 0) - (a.available > 0 ? 1 : 0));
      return out.take(200).toList();
    });
  }

  /// medicine_id → (sellable packs, nearest expiry) over unexpired batches.
  Future<Map<int, (int, String)>> sellableByMedicine() async {
    final rows = await (select(batches)..where((b) => b.expiryDate.isBiggerOrEqualValue(ymd(today())))).get();
    final m = <int, (int, String)>{};
    for (final b in rows) {
      final free = b.quantity - b.reservedQty;
      if (free <= 0) continue;
      final prev = m[b.medicineId];
      m[b.medicineId] = ((prev?.$1 ?? 0) + free, prev == null || b.expiryDate.compareTo(prev.$2) < 0 ? b.expiryDate : prev.$2);
    }
    return m;
  }

  Future<List<BatchRow>> batchesFor(int medicineId) =>
      (select(batches)
            ..where((b) => b.medicineId.equals(medicineId))
            ..orderBy([(b) => OrderingTerm.asc(b.expiryDate), (b) => OrderingTerm.asc(b.id)]))
          .get();

  /// Batches with stock that expire within [days] (and expired ones still holding stock), soonest first.
  Stream<List<(BatchRow, Medicine?)>> watchExpiring(int days) {
    final limit = ymd(today().add(Duration(days: days)));
    final q = select(batches).join([leftOuterJoin(medicines, medicines.id.equalsExp(batches.medicineId))])
      ..where(batches.quantity.isBiggerThanValue(0) & batches.expiryDate.isSmallerOrEqualValue(limit))
      ..orderBy([OrderingTerm.asc(batches.expiryDate)]);
    return q.watch().map((rows) => [for (final r in rows) (r.readTable(batches), r.readTableOrNull(medicines))]);
  }

  Future<void> decrementBatch(int batchId, int qty) =>
      customStatement('UPDATE batches SET quantity = MAX(0, quantity - ?) WHERE id = ?', [qty, batchId]);

  /// Goods received on this phone go on the local shelf at once, so they can be dispensed before the internet is back.
  /// The row has a negative id (minus the outbox id) until the server's own batch arrives with the next pull.
  Future<void> receiveLocally(OutboxCompanion receipt, BatchesCompanion goods, {required bool mayChangePrice}) => transaction(() async {
    final id = await into(outbox).insert(receipt);
    // Topping up a known lot: the server keeps its price unless the owner receives it.
    final known =
        await (select(batches)
              ..where(
                (b) =>
                    b.medicineId.equals(goods.medicineId.value) &
                    b.batchNo.equals(goods.batchNo.value) &
                    b.expiryDate.equals(goods.expiryDate.value),
              )
              ..limit(1))
            .getSingleOrNull();
    await into(batches).insert(
      goods.copyWith(id: Value(-id), salePriceMinor: known == null || mayChangePrice ? null : Value(known.salePriceMinor)),
    );
  });

  /// After a full pull: the server's batches include every receipt it accepted.
  Future<void> dropReceivedLocally() => customUpdate(
    "DELETE FROM batches WHERE id < 0 AND -id NOT IN (SELECT id FROM outbox WHERE kind = 'receipt' AND status = 'pending')",
    updates: {batches},
    updateKind: UpdateKind.delete,
  );

  // ---------- outbox ----------
  /// Everything the server has not accepted, to set aside when another user signs in on this device.
  Future<List<OutboxData>> unfinished() => (select(outbox)..where((o) => o.status.equals('done').not())).get();

  Future<void> restoreOutbox(List<OutboxData> rows) => batch((b) => b.insertAllOnConflictUpdate(outbox, rows));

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

  /// Pending, rejected and conflicting items for the sync queue screen (newest first).
  Stream<List<OutboxData>> watchQueue() =>
      (select(outbox)
            ..where((o) => o.status.equals('pending') | o.status.equals('rejected') | o.conflict.equals(true))
            ..orderBy([(o) => OrderingTerm.desc(o.id)])
            ..limit(300))
          .watch();

  Future<void> markOutbox(String uuid, {required String status, String? error, bool conflict = false}) =>
      (update(outbox)..where((o) => o.clientUuid.equals(uuid))).write(
        OutboxCompanion(status: Value(status), lastError: Value(error), conflict: Value(conflict)),
      );

  Future<void> bumpAttempts(List<String> uuids, String error) => customStatement(
    'UPDATE outbox SET attempts = attempts + 1, last_error = ? WHERE client_uuid IN (${List.filled(uuids.length, '?').join(',')})',
    [error, ...uuids],
  );

  Future<void> retryRejected(String uuid) =>
      (update(outbox)..where((o) => o.clientUuid.equals(uuid))).write(const OutboxCompanion(status: Value('pending'), attempts: Value(0)));

  Future<void> discard(String uuid) => (delete(outbox)..where((o) => o.clientUuid.equals(uuid))).go();

  // ---------- receipts ----------
  Stream<List<Receipt>> watchReceipts(DateTime since) =>
      (select(receipts)
            ..where((r) => r.dispensedAt.isBiggerOrEqualValue(since))
            ..orderBy([(r) => OrderingTerm.desc(r.dispensedAt)]))
          .watch();

  Future<Receipt?> receipt(String uuid) => (select(receipts)..where((r) => r.clientUuid.equals(uuid))).getSingleOrNull();

  Future<void> wipe() => transaction(() async {
    for (final t in allTables) {
      await delete(t).go();
    }
  });
}

/// Drift names the data class of `Batches` "Batche"; alias it to something readable.
typedef BatchRow = Batche;
