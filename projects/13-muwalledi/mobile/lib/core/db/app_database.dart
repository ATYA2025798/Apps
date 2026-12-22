import 'package:drift/drift.dart';
import 'package:drift_flutter/drift_flutter.dart';

part 'app_database.g.dart';

/// The collector's route (mirror of GET /collector/route). `balanceMinor` is the server balance;
/// pending local payments are subtracted when shown.
class RouteSubscribers extends Table {
  IntColumn get id => integer()();
  TextColumn get accountNo => text()();
  TextColumn get name => text()();
  TextColumn get phone => text().nullable()();
  TextColumn get address => text().nullable()();
  IntColumn get lineId => integer()();
  TextColumn get lineName => text().withDefault(const Constant(''))();
  IntColumn get lineOrder => integer().withDefault(const Constant(0))();
  IntColumn get routeOrder => integer().withDefault(const Constant(0))();
  TextColumn get category => text()();
  TextColumn get billingType => text()();
  IntColumn get amperes => integer().nullable()();
  TextColumn get status => text()();
  IntColumn get meterId => integer().nullable()();
  TextColumn get meterSerial => text().nullable()();
  IntColumn get meterDigits => integer().withDefault(const Constant(6))();
  IntColumn get lastValue => integer().nullable()();
  DateTimeColumn get lastReadAt => dateTime().nullable()();
  TextColumn get lastFlag => text().nullable()();
  IntColumn get balanceMinor => integer().withDefault(const Constant(0))();
  IntColumn get openBills => integer().withDefault(const Constant(0))();
  TextColumn get pendingOrder => text().nullable()();

  @override
  Set<Column> get primaryKey => {id};
}

/// Disconnect / reconnect orders assigned to me (mirror of GET /collector/service-orders).
class Orders extends Table {
  IntColumn get id => integer()();
  TextColumn get type => text()();
  TextColumn get status => text()();
  TextColumn get reason => text().nullable()();
  IntColumn get subscriberId => integer()();
  TextColumn get subscriberName => text()();
  TextColumn get accountNo => text()();
  TextColumn get address => text().nullable()();
  TextColumn get lineName => text().nullable()();

  /// Marked done on this device, waiting for sync.
  BoolColumn get doneLocally => boolean().withDefault(const Constant(false))();

  @override
  Set<Column> get primaryKey => {id};
}

/// Readings taken on this device (with the local photo path) and their server verdict.
class LocalReadings extends Table {
  TextColumn get clientUuid => text()();
  IntColumn get subscriberId => integer()();
  IntColumn get value => integer()();
  IntColumn get consumption => integer().nullable()();
  TextColumn get photoPath => text()();
  DateTimeColumn get readAt => dateTime()();

  /// Server flag after sync: none | anomaly_high | anomaly_zero | rollover (null = not synced yet).
  TextColumn get flag => text().nullable()();

  @override
  Set<Column> get primaryKey => {clientUuid};
}

/// Payments collected on this device (receipt screen, day close, sharing).
class LocalPayments extends Table {
  TextColumn get clientUuid => text()();
  IntColumn get subscriberId => integer()();
  TextColumn get subscriberName => text()();
  TextColumn get accountNo => text()();
  TextColumn get phone => text().nullable()();
  IntColumn get amountMinor => integer()();
  TextColumn get method => text()();
  TextColumn get reference => text().nullable()();
  DateTimeColumn get paidAt => dateTime()();
  TextColumn get receiptNo => text().nullable()();
  TextColumn get receiptUrl => text().nullable()();
  IntColumn get balanceAfterMinor => integer().nullable()();

  @override
  Set<Column> get primaryKey => {clientUuid};
}

/// The outbox: everything recorded offline, pushed in order (readings → photos → payments → orders → day close).
/// status: pending → done | rejected. The server is idempotent on client_uuid, so re-sending is safe.
class Outbox extends Table {
  IntColumn get id => integer().autoIncrement()();
  TextColumn get clientUuid => text().unique()();

  /// reading | photo | payment | order_done | session_close
  TextColumn get kind => text()();
  TextColumn get payloadJson => text()();
  IntColumn get subscriberId => integer().nullable()();

  /// Payments: amount (subtracted from the shown balance while pending).
  IntColumn get amountMinor => integer().withDefault(const Constant(0))();
  TextColumn get status => text().withDefault(const Constant('pending'))();
  IntColumn get attempts => integer().withDefault(const Constant(0))();
  TextColumn get lastError => text().nullable()();
  DateTimeColumn get createdAt => dateTime()();
}

/// In the browser the data lives in IndexedDB/OPFS through web/sqlite3.wasm and web/drift_worker.js.
QueryExecutor _open() => driftDatabase(
  name: 'muwalledi',
  web: DriftWebOptions(sqlite3Wasm: Uri.parse('sqlite3.wasm'), driftWorker: Uri.parse('drift_worker.js')),
);

@DriftDatabase(tables: [RouteSubscribers, Orders, LocalReadings, LocalPayments, Outbox])
class AppDatabase extends _$AppDatabase {
  AppDatabase([QueryExecutor? executor]) : super(executor ?? _open());

  @override
  int get schemaVersion => 1;

  // ---------- route ----------
  /// Route rows with the effective balance (server balance − pending local payments).
  Stream<List<(RouteSubscriber, int)>> watchRoute({String query = '', int? lineId, bool pendingReadingOnly = false, DateTime? since}) {
    final trigger = customSelect('SELECT 1', readsFrom: {routeSubscribers, outbox, localReadings}).watch();
    return trigger.asyncMap((_) async {
      final q = select(routeSubscribers);
      if (query.trim().isNotEmpty) {
        final like = '%${query.trim()}%';
        q.where((s) => s.name.like(like) | s.accountNo.like(like) | s.phone.like(like) | s.meterSerial.like(like));
      }
      if (lineId != null) q.where((s) => s.lineId.equals(lineId));
      q.orderBy([(s) => OrderingTerm.asc(s.lineOrder), (s) => OrderingTerm.asc(s.lineId), (s) => OrderingTerm.asc(s.routeOrder)]);
      var rows = await q.get();
      if (pendingReadingOnly && since != null) {
        final readIds = await readSince(since);
        rows = rows.where((s) => s.billingType == 'metered' && s.meterId != null && !readIds.contains(s.id)).toList();
      }
      final pending = await pendingPayments();
      return [for (final s in rows) (s, s.balanceMinor - (pending[s.id] ?? 0))];
    });
  }

  Stream<RouteSubscriber?> watchSubscriber(int id) => (select(routeSubscribers)..where((s) => s.id.equals(id))).watchSingleOrNull();

  Future<RouteSubscriber?> subscriberById(int id) => (select(routeSubscribers)..where((s) => s.id.equals(id))).getSingleOrNull();

  /// Distinct lines on my route, in walking order.
  Future<List<(int, String)>> lines() async {
    final rows =
        await (selectOnly(routeSubscribers, distinct: true)
              ..addColumns([routeSubscribers.lineId, routeSubscribers.lineName, routeSubscribers.lineOrder])
              ..orderBy([OrderingTerm.asc(routeSubscribers.lineOrder)]))
            .get();
    return [for (final r in rows) (r.read(routeSubscribers.lineId)!, r.read(routeSubscribers.lineName) ?? '')];
  }

  Future<void> upsertRoute(List<RouteSubscribersCompanion> rows) => batch((b) => b.insertAllOnConflictUpdate(routeSubscribers, rows));

  /// Subscriber ids with a reading (server or local) at or after [since].
  Future<Set<int>> readSince(DateTime since) async {
    final server = await (select(routeSubscribers)..where((s) => s.lastReadAt.isBiggerOrEqualValue(since))).get();
    final local = await (select(localReadings)..where((r) => r.readAt.isBiggerOrEqualValue(since))).get();
    return {...server.map((s) => s.id), ...local.map((r) => r.subscriberId)};
  }

  /// The value a new reading must not go below: the latest of the server's last value and my local readings.
  Future<int?> lastKnownValue(int subscriberId) async {
    final s = await subscriberById(subscriberId);
    final local =
        await (select(localReadings)
              ..where((r) => r.subscriberId.equals(subscriberId))
              ..orderBy([(r) => OrderingTerm.desc(r.readAt)])
              ..limit(1))
            .getSingleOrNull();
    final values = [?s?.lastValue, ?local?.value];
    return values.isEmpty ? null : values.reduce((a, b) => a > b ? a : b);
  }

  // ---------- payments ----------
  /// Σ pending local payments per subscriber.
  Future<Map<int, int>> pendingPayments() async {
    final rows = await (select(outbox)..where((o) => o.status.equals('pending') & o.kind.equals('payment'))).get();
    final m = <int, int>{};
    for (final r in rows) {
      if (r.subscriberId != null) m[r.subscriberId!] = (m[r.subscriberId!] ?? 0) + r.amountMinor;
    }
    return m;
  }

  Future<LocalPayment?> payment(String uuid) => (select(localPayments)..where((p) => p.clientUuid.equals(uuid))).getSingleOrNull();

  Stream<List<LocalPayment>> watchPayments(DateTime since) =>
      (select(localPayments)
            ..where((p) => p.paidAt.isBiggerOrEqualValue(since))
            ..orderBy([(p) => OrderingTerm.desc(p.paidAt)]))
          .watch();

  // ---------- orders ----------
  Stream<List<Order>> watchOrders() =>
      (select(orders)
            ..where((o) => o.status.equals('pending'))
            ..orderBy([(o) => OrderingTerm.asc(o.doneLocally), (o) => OrderingTerm.desc(o.id)]))
          .watch();

  Future<void> replacePendingOrders(List<OrdersCompanion> rows) => transaction(() async {
    // keep the ones I completed offline until their completion is synced
    await (delete(orders)..where((o) => o.doneLocally.equals(false))).go();
    await batch((b) => b.insertAllOnConflictUpdate(orders, rows));
  });

  // ---------- outbox ----------
  Stream<int> watchPendingCount() {
    final c = outbox.id.count(filter: outbox.status.equals('pending'));
    return (selectOnly(outbox)..addColumns([c])).map((r) => r.read(c) ?? 0).watchSingle();
  }

  /// What exists on this phone only and would be lost by wiping it: everything the server has not accepted
  /// (refused items too: a refused payment is still cash in the pocket). Photos are counted with their reading.
  Future<int> unsentCount() async {
    final rows = await (select(outbox)..where((o) => o.status.equals('done').not() & o.kind.equals('photo').not())).get();
    return rows.length;
  }

  Future<List<OutboxData>> pending(String kind, int limit) =>
      (select(outbox)
            ..where((o) => o.status.equals('pending') & o.kind.equals(kind))
            ..orderBy([(o) => OrderingTerm.asc(o.id)])
            ..limit(limit))
          .get();

  /// Rejected items + those that keep failing, for the sync screen.
  Stream<List<OutboxData>> watchProblems() =>
      (select(outbox)
            ..where((o) => o.status.equals('rejected') | (o.status.equals('pending') & o.attempts.isBiggerThanValue(0)))
            ..orderBy([(o) => OrderingTerm.desc(o.id)]))
          .watch();

  Stream<List<OutboxData>> watchPendingItems() =>
      (select(outbox)
            ..where((o) => o.status.equals('pending'))
            ..orderBy([(o) => OrderingTerm.asc(o.id)]))
          .watch();

  Future<void> markOutbox(String uuid, {required String status, String? error}) =>
      (update(outbox)..where((o) => o.clientUuid.equals(uuid))).write(OutboxCompanion(status: Value(status), lastError: Value(error)));

  Future<void> bumpAttempts(List<String> uuids, String error) => customStatement(
    'UPDATE outbox SET attempts = attempts + 1, last_error = ? WHERE client_uuid IN (${List.filled(uuids.length, '?').join(',')})',
    [error, ...uuids],
  );

  /// Puts a rejected item back in the queue (after the user fixed the cause, e.g. a line reassigned).
  Future<void> retry(String uuid) =>
      (update(outbox)..where((o) => o.clientUuid.equals(uuid))).write(const OutboxCompanion(status: Value('pending'), attempts: Value(0)));

  Future<void> wipe() => transaction(() async {
    for (final t in allTables) {
      await delete(t).go();
    }
  });
}
