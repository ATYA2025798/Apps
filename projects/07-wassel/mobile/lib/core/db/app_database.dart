import 'package:drift/drift.dart';
import 'package:drift_flutter/drift_flutter.dart';

part 'app_database.g.dart';

/// The driver's orders as last seen (server JSON + local optimistic changes), so the app works offline.
class CachedOrders extends Table {
  IntColumn get id => integer()();
  TextColumn get status => text()();
  TextColumn get json => text()();
  DateTimeColumn get updatedAt => dateTime()();

  @override
  Set<Column> get primaryKey => {id};
}

/// Outbox: status changes made on the device, pushed in order to POST /orders/{id}/status.
/// The server is idempotent by client_uuid, so a retry after a lost answer is safe.
class Outbox extends Table {
  TextColumn get clientUuid => text()();
  IntColumn get orderId => integer()();
  TextColumn get status => text()();
  TextColumn get payloadJson => text()();

  /// Proof photo kept in the app's documents folder until it is uploaded.
  TextColumn get photoPath => text().nullable()();
  DateTimeColumn get createdAt => dateTime()();

  /// pending → done | rejected (server refused: shown to the driver). "failed" exists only in rows of older versions.
  TextColumn get state => text().withDefault(const Constant('pending'))();
  IntColumn get attempts => integer().withDefault(const Constant(0))();
  TextColumn get lastError => text().nullable()();

  @override
  Set<Column> get primaryKey => {clientUuid};
}

/// In the browser the data lives in IndexedDB/OPFS through web/sqlite3.wasm and web/drift_worker.js.
QueryExecutor _open() => driftDatabase(
  name: 'wassel',
  web: DriftWebOptions(sqlite3Wasm: Uri.parse('sqlite3.wasm'), driftWorker: Uri.parse('drift_worker.js')),
);

@DriftDatabase(tables: [CachedOrders, Outbox])
class AppDatabase extends _$AppDatabase {
  AppDatabase([QueryExecutor? executor]) : super(executor ?? _open());

  @override
  int get schemaVersion => 1;

  static const activeStatuses = ['assigned', 'picked_up', 'on_the_way'];

  Stream<List<CachedOrder>> watchActive() =>
      (select(cachedOrders)
            ..where((o) => o.status.isIn(activeStatuses))
            ..orderBy([(o) => OrderingTerm.asc(o.id)]))
          .watch();

  Stream<CachedOrder?> watchOrder(int id) => (select(cachedOrders)..where((o) => o.id.equals(id))).watchSingleOrNull();

  Future<CachedOrder?> order(int id) => (select(cachedOrders)..where((o) => o.id.equals(id))).getSingleOrNull();

  Future<void> upsertOrder(int id, String status, String json) =>
      into(cachedOrders)
          .insertOnConflictUpdate(CachedOrdersCompanion.insert(id: Value(id), status: status, json: json, updatedAt: DateTime.now()));

  /// Orders the server no longer lists as active (finished, re-assigned to someone else, taken back) — unless a
  /// local change for them is still waiting to be pushed.
  Future<void> dropInactive(Set<int> activeIds) async {
    final pendingIds =
        (await (selectOnly(outbox, distinct: true)
                  ..addColumns([outbox.orderId])
                  ..where(outbox.state.equals('pending')))
                .map((r) => r.read(outbox.orderId)!)
                .get())
            .toSet();
    await (delete(cachedOrders)..where((o) => o.id.isNotIn({...activeIds, ...pendingIds}) & o.status.isIn(activeStatuses))).go();
  }

  Stream<int> watchPendingCount() {
    final c = outbox.clientUuid.count(filter: outbox.state.equals('pending'));
    return (selectOnly(outbox)..addColumns([c])).map((r) => r.read(c) ?? 0).watchSingle();
  }

  Future<List<OutboxData>> pending() =>
      (select(outbox)
            ..where((o) => o.state.equals('pending'))
            ..orderBy([(o) => OrderingTerm.asc(o.createdAt)]))
          .get();

  Stream<List<OutboxData>> watchPending() => (select(outbox)..where((o) => o.state.equals('pending'))).watch();

  /// Everything the server has not accepted, to set aside when another user signs in on this device.
  Future<List<OutboxData>> unfinished() => (select(outbox)..where((o) => o.state.equals('done').not())).get();

  Future<void> restoreOutbox(List<OutboxData> rows) => batch((b) => b.insertAllOnConflictUpdate(outbox, rows));

  /// Problems to show the driver: changes the server refused or that never got through.
  Stream<List<OutboxData>> watchProblems() =>
      (select(outbox)
            ..where((o) => o.state.isIn(['rejected', 'failed']))
            ..orderBy([(o) => OrderingTerm.desc(o.createdAt)]))
          .watch();

  Future<void> enqueue(OutboxCompanion row) => into(outbox).insert(row);

  Future<void> markOutbox(String uuid, {required String state, String? error, int? attempts}) =>
      (update(outbox)..where((o) => o.clientUuid.equals(uuid))).write(
        OutboxCompanion(state: Value(state), lastError: Value(error), attempts: attempts == null ? const Value.absent() : Value(attempts)),
      );

  Future<void> dismissProblem(String uuid) => (delete(outbox)..where((o) => o.clientUuid.equals(uuid))).go();

  Future<void> clearAll() => transaction(() async {
    await delete(cachedOrders).go();
    await delete(outbox).go();
  });
}
