import 'package:drift/drift.dart';
import 'package:drift_flutter/drift_flutter.dart';

part 'app_database.g.dart';

/// Reception mirror of the members (GET /reception/members, delta by updated_since). Used offline by the scanner.
class Members extends Table {
  IntColumn get id => integer()();
  TextColumn get membershipNo => text()();
  TextColumn get name => text()();
  TextColumn get phone => text()();
  TextColumn get gender => text()();
  IntColumn get sectionId => integer()();
  TextColumn get qrToken => text()();
  TextColumn get photoUrl => text().nullable()();
  BoolColumn get isActive => boolean().withDefault(const Constant(true))();

  /// JSON list of subscription snapshots: [{id,status,start_date,end_date,freezes:[[from,to]],plan}]
  TextColumn get subscriptionsJson => text().withDefault(const Constant('[]'))();

  @override
  Set<Column> get primaryKey => {id};
}

/// Sections with their weekly opening hours (JSON as returned by GET /reception/sections).
class Sections extends Table {
  IntColumn get id => integer()();
  TextColumn get name => text()();
  TextColumn get kind => text()();
  TextColumn get hoursJson => text()();

  @override
  Set<Column> get primaryKey => {id};
}

/// Every scan made on this device. Rows with syncStatus = pending are the outbox pushed to
/// POST /reception/check-ins/batch (idempotent by client_uuid); the server's own verdict is stored back.
class CheckIns extends Table {
  TextColumn get clientUuid => text()();
  TextColumn get qrToken => text().nullable()();
  IntColumn get memberId => integer().nullable()();
  TextColumn get memberName => text().nullable()();
  IntColumn get sectionId => integer()();
  DateTimeColumn get checkedAt => dateTime()();

  /// What this device decided offline: allowed | denied (+ reason).
  TextColumn get localResult => text()();
  TextColumn get localReason => text().nullable()();

  /// pending → created | duplicate | error. `held:<user id>` = scanned by a user who is not signed in now.
  TextColumn get syncStatus => text().withDefault(const Constant('pending'))();
  TextColumn get serverResult => text().nullable()();
  TextColumn get serverReason => text().nullable()();
  BoolColumn get counted => boolean().nullable()();
  BoolColumn get mismatch => boolean().withDefault(const Constant(false))();
  IntColumn get attempts => integer().withDefault(const Constant(0))();
  TextColumn get lastError => text().nullable()();

  @override
  Set<Column> get primaryKey => {clientUuid};
}

/// In the browser the data lives in IndexedDB/OPFS through web/sqlite3.wasm and web/drift_worker.js.
QueryExecutor _open() => driftDatabase(
  name: 'liyaqa',
  web: DriftWebOptions(sqlite3Wasm: Uri.parse('sqlite3.wasm'), driftWorker: Uri.parse('drift_worker.js')),
);

@DriftDatabase(tables: [Members, Sections, CheckIns])
class AppDatabase extends _$AppDatabase {
  AppDatabase([QueryExecutor? executor]) : super(executor ?? _open());

  @override
  int get schemaVersion => 1;

  Stream<int> watchPendingCount() => _pendingCount().watchSingle();

  /// Asked once. Not `watchPendingCount().first`: that waits forever while a screen is already watching the same count.
  Future<int> pendingCount() => _pendingCount().getSingle();

  Selectable<int> _pendingCount() {
    final c = checkIns.clientUuid.count(filter: checkIns.syncStatus.equals('pending'));
    return (selectOnly(checkIns)..addColumns([c])).map((r) => r.read(c) ?? 0);
  }

  Stream<int> watchMembersCount() {
    final c = members.id.count();
    return (selectOnly(members)..addColumns([c])).map((r) => r.read(c) ?? 0).watchSingle();
  }

  Future<Member?> memberByToken(String token) => (select(members)..where((m) => m.qrToken.equals(token))).getSingleOrNull();

  Future<Member?> memberById(int id) => (select(members)..where((m) => m.id.equals(id))).getSingleOrNull();

  Future<List<Member>> searchMembers(String q) {
    final like = '%${q.trim()}%';
    return (select(members)
          ..where((m) => m.name.like(like) | m.phone.like(like) | m.membershipNo.like(like))
          ..orderBy([(m) => OrderingTerm.asc(m.name)])
          ..limit(50))
        .get();
  }

  Future<void> upsertMembers(List<MembersCompanion> rows) => batch((b) => b.insertAllOnConflictUpdate(members, rows));

  Future<void> deleteMembers(List<int> ids) => (delete(members)..where((m) => m.id.isIn(ids))).go();

  Future<void> replaceSections(List<SectionsCompanion> rows) => transaction(() async {
    await delete(sections).go();
    await batch((b) => b.insertAll(sections, rows));
  });

  /// On logout: drop the member/section mirror (personal data); unsent check-ins stay in the outbox.
  Future<void> clearMirror() => transaction(() async {
    await delete(members).go();
    await delete(sections).go();
  });

  Future<List<Section>> allSections() => (select(sections)..orderBy([(s) => OrderingTerm.asc(s.id)])).get();

  Future<Section?> sectionById(int id) => (select(sections)..where((s) => s.id.equals(id))).getSingleOrNull();

  Future<List<CheckIn>> pendingCheckIns(int limit) =>
      (select(checkIns)
            ..where((c) => c.syncStatus.equals('pending'))
            ..orderBy([(c) => OrderingTerm.asc(c.checkedAt)])
            ..limit(limit))
          .get();

  /// Has this member already got a counted (allowed) entry on this device since [dayStart]?
  Future<bool> enteredSince(int memberId, DateTime dayStart) async {
    final row =
        await (select(checkIns)
              ..where((c) => c.memberId.equals(memberId) & c.checkedAt.isBiggerOrEqualValue(dayStart) & c.localResult.equals('allowed'))
              ..limit(1))
            .getSingleOrNull();
    return row != null;
  }

  /// Today's scans on this device, newest first (counter + recent list).
  Stream<List<CheckIn>> watchSince(DateTime from) =>
      (select(checkIns)
            ..where((c) => c.checkedAt.isBiggerOrEqualValue(from))
            ..orderBy([(c) => OrderingTerm.desc(c.checkedAt)]))
          .watch();

  /// Unsent scans belong to whoever made them: put them aside until that user signs in again.
  Future<void> holdPending(int userId) => _restatus('pending', 'held:$userId');

  Future<void> releaseHeld(int userId) => _restatus('held:$userId', 'pending');

  Future<void> _restatus(String from, String to) =>
      (update(checkIns)..where((c) => c.syncStatus.equals(from))).write(CheckInsCompanion(syncStatus: Value(to)));

  /// Sync queue screen: pending (mine or put aside) + anything the server disagreed with or refused.
  Stream<List<CheckIn>> watchQueue() =>
      (select(checkIns)
            ..where(
              (c) => c.syncStatus.equals('pending') | c.syncStatus.like('held:%') | c.syncStatus.equals('error') | c.mismatch.equals(true),
            )
            ..orderBy([(c) => OrderingTerm.desc(c.checkedAt)])
            ..limit(300))
          .watch();
}
