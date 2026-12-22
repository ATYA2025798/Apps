import 'package:drift/drift.dart';
import 'package:drift_flutter/drift_flutter.dart';

part 'app_database.g.dart';

/// Offline outbox: attendance marks and recitations recorded on the device, pushed in batches to
/// POST /teacher/attendance/batch and /teacher/recitations/batch (both idempotent by client_uuid).
class Outbox extends Table {
  TextColumn get clientUuid => text()();

  /// attendance | recitation
  TextColumn get kind => text()();
  IntColumn get studentId => integer()();

  /// Local calendar date (Y-m-d) of the mark / recitation.
  TextColumn get date => text()();
  TextColumn get payload => text()();

  /// pending → done | error (server answer). Errors stay visible in the queue until retried or discarded.
  /// `held:<user id>` = waits for its owner to sign in again (see [AppDatabase.setAside]).
  TextColumn get status => text().withDefault(const Constant('pending'))();
  IntColumn get attempts => integer().withDefault(const Constant(0))();
  TextColumn get lastError => text().nullable()();

  /// For absences: the ready wa.me link returned by the server.
  TextColumn get whatsappUrl => text().nullable()();
  DateTimeColumn get createdAt => dateTime()();

  @override
  Set<Column> get primaryKey => {clientUuid};
}

/// Last good server answer per screen (circle, student map, wird, history…) so the app opens offline.
class CachedJson extends Table {
  TextColumn get key => text()();
  TextColumn get json => text()();
  DateTimeColumn get savedAt => dateTime()();

  @override
  Set<Column> get primaryKey => {key};
}

/// In the browser the data lives in IndexedDB/OPFS through web/sqlite3.wasm and web/drift_worker.js.
QueryExecutor _open() => driftDatabase(
  name: 'halaqat',
  web: DriftWebOptions(sqlite3Wasm: Uri.parse('sqlite3.wasm'), driftWorker: Uri.parse('drift_worker.js')),
);

@DriftDatabase(tables: [Outbox, CachedJson])
class AppDatabase extends _$AppDatabase {
  AppDatabase([QueryExecutor? executor]) : super(executor ?? _open());

  @override
  int get schemaVersion => 1;

  Selectable<int> _pendingCount() {
    final c = outbox.clientUuid.count(filter: outbox.status.equals('pending'));
    return (selectOnly(outbox)..addColumns([c])).map((r) => r.read(c) ?? 0);
  }

  Stream<int> watchPendingCount() => _pendingCount().watchSingle();

  Future<int> pendingCount() => _pendingCount().getSingle();

  Future<List<OutboxData>> pending(String kind, int limit) =>
      (select(outbox)
            ..where((o) => o.kind.equals(kind) & o.status.equals('pending'))
            ..orderBy([(o) => OrderingTerm.asc(o.createdAt)])
            ..limit(limit))
          .get();

  static String _heldFor(int userId) => 'held:$userId';

  /// The phone changes hands: what [userId] has not uploaded yet is set aside under his name (no query above or
  /// below sees it, so it is never sent by someone else), and the saved copies of his screens are removed.
  Future<void> setAside(int userId) => transaction(() async {
    await (update(outbox)..where((o) => o.status.isIn(['pending', 'error']))).write(OutboxCompanion(status: Value(_heldFor(userId))));
    await (delete(outbox)..where((o) => o.status.equals('done'))).go();
    await delete(cachedJson).go();
  });

  /// He signed in again: his records go back to the queue.
  Future<void> takeBack(int userId) => (update(
    outbox,
  )..where((o) => o.status.equals(_heldFor(userId)))).write(const OutboxCompanion(status: Value('pending'), lastError: Value(null)));

  /// Try a refused record again (e.g. the student was moved back to this circle).
  Future<void> retry(String clientUuid) => (update(
    outbox,
  )..where((o) => o.clientUuid.equals(clientUuid))).write(const OutboxCompanion(status: Value('pending'), lastError: Value(null)));

  static const _mine = ['pending', 'done', 'error'];

  /// Today's attendance marks made on this device (pending or synced) — overlay on the cached circle.
  Stream<List<OutboxData>> watchAttendance(String date) =>
      (select(outbox)..where((o) => o.kind.equals('attendance') & o.date.equals(date) & o.status.isIn(_mine))).watch();

  Future<OutboxData?> attendanceFor(int studentId, String date) =>
      (select(outbox)
            ..where((o) => o.kind.equals('attendance') & o.studentId.equals(studentId) & o.date.equals(date) & o.status.isIn(_mine))
            ..limit(1))
          .getSingleOrNull();

  /// Queue screen: what is not cleanly synced (pending + errors), newest first.
  Stream<List<OutboxData>> watchQueue() =>
      (select(outbox)
            ..where((o) => o.status.isIn(['pending', 'error']))
            ..orderBy([(o) => OrderingTerm.desc(o.createdAt)]))
          .watch();

  /// Recitations of a student still on the device (shown at the top of the history).
  Stream<List<OutboxData>> watchLocalRecitations(int studentId) =>
      (select(outbox)
            ..where((o) => o.kind.equals('recitation') & o.studentId.equals(studentId) & o.status.isIn(['pending', 'error']))
            ..orderBy([(o) => OrderingTerm.desc(o.createdAt)]))
          .watch();

  Future<void> discard(String clientUuid) => (delete(outbox)..where((o) => o.clientUuid.equals(clientUuid))).go();

  /// Housekeeping: synced rows older than [days] are removed.
  Future<int> purgeDone({int days = 3}) => (delete(
    outbox,
  )..where((o) => o.status.equals('done') & o.createdAt.isSmallerThanValue(DateTime.now().subtract(Duration(days: days))))).go();

  Future<String?> cached(String key) async => (await (select(cachedJson)..where((c) => c.key.equals(key))).getSingleOrNull())?.json;

  Future<void> cache(String key, String json) =>
      into(cachedJson).insertOnConflictUpdate(CachedJsonCompanion.insert(key: key, json: json, savedAt: DateTime.now()));
}
