import 'package:drift/drift.dart';
import 'package:drift_flutter/drift_flutter.dart';

part 'app_database.g.dart';

/// Households of the chosen distribution point (pulled from the server, used offline by the scanner).
class Households extends Table {
  IntColumn get id => integer()();
  TextColumn get cardNumber => text()();
  TextColumn get headName => text()();
  IntColumn get membersCount => integer()();
  IntColumn get pointId => integer()();
  TextColumn get qrToken => text()();
  TextColumn get status => text()();
  TextColumn get specialNeeds => text().nullable()();

  @override
  Set<Column> get primaryKey => {id};
}

/// Every claim known to this device: recorded here (origin = local) or pulled from the server (origin = server,
/// i.e. made by another device). Local rows with syncStatus = pending are the outbox: they are pushed in
/// chunks to POST /distributor/claims/batch, which is idempotent by client_uuid.
/// On a shared phone the rows of the distributor who is not signed in have origin = `user:<id>`: they still block a
/// second meal, but only he uploads them.
class Claims extends Table {
  TextColumn get clientUuid => text()();
  IntColumn get householdId => integer()();
  IntColumn get batchId => integer()();
  IntColumn get pointId => integer()();
  IntColumn get portions => integer()();
  DateTimeColumn get claimedAt => dateTime()();
  TextColumn get origin => text().withDefault(const Constant('local'))();

  /// pending → created | exists | conflict | rejected (server result) → voided (by the manager), or synced for server-origin rows.
  TextColumn get syncStatus => text().withDefault(const Constant('pending'))();
  IntColumn get attempts => integer().withDefault(const Constant(0))();
  TextColumn get lastError => text().nullable()();
  DateTimeColumn get existingClaimedAt => dateTime().nullable()();

  @override
  Set<Column> get primaryKey => {clientUuid};
}

/// In the browser the data lives in IndexedDB/OPFS through web/sqlite3.wasm and web/drift_worker.js.
QueryExecutor _open() => driftDatabase(
  name: 'takiya',
  web: DriftWebOptions(sqlite3Wasm: Uri.parse('sqlite3.wasm'), driftWorker: Uri.parse('drift_worker.js')),
);

@DriftDatabase(tables: [Households, Claims])
class AppDatabase extends _$AppDatabase {
  AppDatabase([QueryExecutor? executor]) : super(executor ?? _open());

  @override
  int get schemaVersion => 1;

  static const _blocking = ['pending', 'created', 'exists', 'conflict', 'synced'];

  Selectable<int> _pendingCount() {
    final c = claims.clientUuid.count(filter: claims.syncStatus.equals('pending') & claims.origin.equals('local'));
    return (selectOnly(claims)..addColumns([c])).map((r) => r.read(c) ?? 0);
  }

  Stream<int> watchPendingCount() => _pendingCount().watchSingle();

  Future<int> pendingCount() => _pendingCount().getSingle();

  Stream<int> watchHouseholdsCount() {
    final c = households.id.count();
    return (selectOnly(households)..addColumns([c])).map((r) => r.read(c) ?? 0).watchSingle();
  }

  Future<Household?> householdByToken(String token) => (select(households)..where((h) => h.qrToken.equals(token))).getSingleOrNull();

  Future<Household?> householdById(int id) => (select(households)..where((h) => h.id.equals(id))).getSingleOrNull();

  /// Earliest claim that blocks another one for this household + batch (rejected ones never block).
  Future<Claim?> blockingClaim(int batchId, int householdId) =>
      (select(claims)
            ..where((c) => c.batchId.equals(batchId) & c.householdId.equals(householdId) & c.syncStatus.isIn(_blocking))
            ..orderBy([(c) => OrderingTerm.asc(c.claimedAt)])
            ..limit(1))
          .getSingleOrNull();

  Future<List<Household>> searchHouseholds(int pointId, String q) {
    final like = '%${q.trim()}%';
    return (select(households)
          ..where((h) => h.pointId.equals(pointId) & (h.headName.like(like) | h.cardNumber.like(like)))
          ..orderBy([(h) => OrderingTerm.asc(h.cardNumber)])
          ..limit(50))
        .get();
  }

  Future<void> upsertHouseholds(List<HouseholdsCompanion> rows) => batch((b) => b.insertAllOnConflictUpdate(households, rows));

  /// Only the rows this phone still keeps under [pointId]: a family that moved may already be stored under its new point.
  Future<void> deleteHouseholds(int pointId, List<int> ids) =>
      (delete(households)..where((h) => h.id.isIn(ids) & h.pointId.equals(pointId))).go();

  /// Another distributor signed in on this phone: the queue of the previous one waits for him.
  Future<void> switchOwner(int? previous, int current) => transaction(() async {
    if (previous == current) return;
    if (previous != null) {
      await (update(claims)..where((c) => c.origin.equals('local'))).write(ClaimsCompanion(origin: Value('user:$previous')));
    }
    await (update(claims)..where((c) => c.origin.equals('user:$current'))).write(const ClaimsCompanion(origin: Value('local')));
  });

  /// Sends a refused claim again, e.g. after the manager fixed the reason.
  Future<void> retryClaim(String clientUuid) => (update(
    claims,
  )..where((c) => c.clientUuid.equals(clientUuid))).write(const ClaimsCompanion(syncStatus: Value('pending'), lastError: Value(null)));

  Future<List<Claim>> pendingClaims(int limit) =>
      (select(claims)
            ..where((c) => c.syncStatus.equals('pending') & c.origin.equals('local'))
            ..orderBy([(c) => OrderingTerm.asc(c.claimedAt)])
            ..limit(limit))
          .get();

  /// Local claims of this batch (session counter + distributed numbers before sync).
  Stream<List<Claim>> watchLocalClaims(int batchId) =>
      (select(claims)
            ..where((c) => c.batchId.equals(batchId) & c.origin.equals('local'))
            ..orderBy([(c) => OrderingTerm.desc(c.claimedAt)]))
          .watch();

  /// Queue screen: everything that is not a clean success.
  Stream<List<Claim>> watchQueue() =>
      (select(claims)
            ..where((c) => c.origin.equals('local') & c.syncStatus.isIn(['pending', 'conflict', 'rejected']))
            ..orderBy([(c) => OrderingTerm.desc(c.claimedAt)]))
          .watch();

  /// Pending local claims not yet counted by the server.
  Future<int> pendingPortions(int batchId) async {
    final sum = claims.portions.sum(filter: claims.batchId.equals(batchId) & claims.syncStatus.equals('pending'));
    return (await (selectOnly(claims)..addColumns([sum])).map((r) => r.read(sum) ?? 0).getSingle());
  }
}
