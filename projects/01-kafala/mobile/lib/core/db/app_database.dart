import 'package:drift/drift.dart';
import 'package:drift_flutter/drift_flutter.dart';

part 'app_database.g.dart';

/// Payments due for delivery (pulled from the server, used offline by the agent).
class DuePayments extends Table {
  IntColumn get paymentId => integer()();
  IntColumn get sponsorshipId => integer()();
  TextColumn get periodMonth => text()();
  TextColumn get periodLabel => text()();
  IntColumn get amountIlsMinor => integer()();
  TextColumn get amountIls => text()();
  BoolColumn get isShared => boolean().withDefault(const Constant(false))();
  IntColumn get orphanId => integer()();
  TextColumn get orphanName => text()();
  TextColumn get orphanCode => text()();
  TextColumn get privacyLevel => text()();
  TextColumn get guardianName => text()();
  TextColumn get guardianPhone => text()();
  TextColumn get region => text()();
  TextColumn get address => text().nullable()();

  @override
  Set<Column> get primaryKey => {paymentId};
}

class Orphans extends Table {
  IntColumn get id => integer()();
  TextColumn get code => text()();
  TextColumn get fullName => text()();
  IntColumn get age => integer()();
  TextColumn get educationStage => text().nullable()();
  TextColumn get healthSummary => text().nullable()();
  TextColumn get privacyLevel => text()();
  TextColumn get guardianName => text().nullable()();
  TextColumn get guardianPhone => text().nullable()();
  TextColumn get region => text().nullable()();

  @override
  Set<Column> get primaryKey => {id};
}

class Sessions extends Table {
  TextColumn get clientUuid => text()();
  TextColumn get date => text()();
  TextColumn get region => text()();
  TextColumn get status => text().withDefault(const Constant('open'))();

  @override
  Set<Column> get primaryKey => {clientUuid};
}

/// Deliveries recorded on this device (source of truth until the server confirms them).
class LocalDeliveries extends Table {
  TextColumn get clientUuid => text()();
  TextColumn get sessionUuid => text()();
  IntColumn get paymentId => integer()();
  TextColumn get orphanName => text()();
  TextColumn get periodMonth => text()();
  DateTimeColumn get deliveredAt => dateTime()();
  TextColumn get signaturePath => text()();
  TextColumn get videoPath => text().nullable()();

  /// local → pending_upload → uploaded → approved | rejected (server statuses after sync)
  TextColumn get status => text().withDefault(const Constant('local'))();
  TextColumn get rejectionReason => text().nullable()();

  @override
  Set<Column> get primaryKey => {clientUuid};
}

/// Outbox: JSON requests to replay in order when online. Server endpoints are idempotent by client_uuid.
class Outbox extends Table {
  IntColumn get id => integer().autoIncrement()();
  TextColumn get clientUuid => text()();
  TextColumn get method => text()();
  TextColumn get endpoint => text()();
  TextColumn get payloadJson => text()();
  IntColumn get attempts => integer().withDefault(const Constant(0))();
  TextColumn get lastError => text().nullable()();

  /// Permanently refused by the server (validation/permission) — kept for the user to see.
  BoolColumn get failed => boolean().withDefault(const Constant(false))();
  DateTimeColumn get createdAt => dateTime().withDefault(currentDateAndTime)();
}

/// Video upload state machine per delivery: queued → compressing → uploading → uploaded → attached (or failed).
class Uploads extends Table {
  TextColumn get deliveryUuid => text()();
  TextColumn get sourcePath => text()();
  TextColumn get compressedPath => text().nullable()();
  TextColumn get uploadUrl => text().nullable()();
  IntColumn get offset => integer().withDefault(const Constant(0))();
  IntColumn get length => integer().withDefault(const Constant(0))();
  TextColumn get state => text().withDefault(const Constant('queued'))();
  IntColumn get attempts => integer().withDefault(const Constant(0))();
  TextColumn get lastError => text().nullable()();
  DateTimeColumn get updatedAt => dateTime().withDefault(currentDateAndTime)();

  @override
  Set<Column> get primaryKey => {deliveryUuid};
}

/// In the browser the data lives in IndexedDB/OPFS through web/sqlite3.wasm and web/drift_worker.js.
QueryExecutor _open(String name) => driftDatabase(
  name: name,
  web: DriftWebOptions(sqlite3Wasm: Uri.parse('sqlite3.wasm'), driftWorker: Uri.parse('drift_worker.js')),
);

@DriftDatabase(tables: [DuePayments, Orphans, Sessions, LocalDeliveries, Outbox, Uploads])
class AppDatabase extends _$AppDatabase {
  AppDatabase([QueryExecutor? executor]) : super(executor ?? _open('kafala'));

  AppDatabase.named(String name) : super(_open(name));

  @override
  int get schemaVersion => 1;

  /// Number of items still waiting to reach the server (requests + unfinished uploads).
  Stream<int> watchPendingCount() {
    final outboxCount = outbox.id.count(filter: outbox.failed.equals(false));
    final o = selectOnly(outbox)..addColumns([outboxCount]);
    return o.map((r) => r.read(outboxCount) ?? 0).watchSingle().asyncMap((a) async => a + await _unfinishedUploads());
  }

  /// The same number, asked once (sign-out).
  Future<int> pendingCount() async {
    final outboxCount = outbox.id.count(filter: outbox.failed.equals(false));
    final o = selectOnly(outbox)..addColumns([outboxCount]);
    return await o.map((r) => r.read(outboxCount) ?? 0).getSingle() + await _unfinishedUploads();
  }

  Future<int> _unfinishedUploads() {
    final uploadsCount = uploads.deliveryUuid.count(filter: uploads.state.isNotIn(['attached']));
    final u = selectOnly(uploads)..addColumns([uploadsCount]);
    return u.map((r) => r.read(uploadsCount) ?? 0).getSingle();
  }

  /// Due payments not yet delivered from this device.
  /// Everything owed up to [month]: money that missed its month stays on the list.
  Stream<List<DuePayment>> watchDue(String month) {
    final q = select(duePayments)
      ..where((d) => d.periodMonth.isSmallerOrEqualValue(month))
      ..where(
        (d) => notExistsQuery(select(localDeliveries)..where((l) => l.paymentId.equalsExp(d.paymentId) & l.status.isNotIn(['rejected']))),
      )
      ..orderBy([(d) => OrderingTerm.asc(d.periodMonth), (d) => OrderingTerm.asc(d.orphanName)]);
    return q.watch();
  }

  /// Payments whose last video was refused → the reason. The family already has this money.
  Stream<Map<int, String>> watchRejected() {
    final q = select(localDeliveries)
      ..where((l) => l.status.equals('rejected'))
      ..orderBy([(l) => OrderingTerm.asc(l.deliveredAt)]);
    return q.watch().map((rows) => {for (final r in rows) r.paymentId: r.rejectionReason ?? ''});
  }

  /// A refused delivery that is not on this phone (new phone, app reinstalled): kept so the agent is warned before paying again.
  Future<void> addRejected({
    required String clientUuid,
    required int paymentId,
    required String periodMonth,
    required DateTime at,
    String? reason,
  }) => into(localDeliveries).insert(
    LocalDeliveriesCompanion.insert(
      clientUuid: clientUuid,
      sessionUuid: '',
      paymentId: paymentId,
      orphanName: '',
      periodMonth: periodMonth,
      deliveredAt: at,
      signaturePath: '',
      status: const Value('rejected'),
      rejectionReason: Value(reason),
    ),
    mode: InsertMode.insertOrIgnore,
  );

  /// Why the server refused the request of [clientUuid] for good, or null.
  Future<String?> refusalOf(String clientUuid) async {
    final rows = await (select(outbox)..where((o) => o.clientUuid.equals(clientUuid) & o.failed.equals(true))).get();
    return rows.isEmpty ? null : rows.first.lastError ?? '';
  }

  Future<void> replaceDue(List<DuePaymentsCompanion> rows) => transaction(() async {
    await delete(duePayments).go();
    await batch((b) => b.insertAll(duePayments, rows));
  });

  Future<void> upsertOrphans(List<OrphansCompanion> rows) => batch((b) => b.insertAllOnConflictUpdate(orphans, rows));

  Future<void> enqueue(String method, String endpoint, String clientUuid, String payloadJson) =>
      into(outbox).insert(OutboxCompanion.insert(clientUuid: clientUuid, method: method, endpoint: endpoint, payloadJson: payloadJson));

  Future<List<OutboxData>> pendingOutbox() =>
      (select(outbox)
            ..where((o) => o.failed.equals(false))
            ..orderBy([(o) => OrderingTerm.asc(o.id)]))
          .get();

  Future<bool> hasPendingOutboxFor(String clientUuid) async =>
      (await (select(outbox)..where((o) => o.clientUuid.equals(clientUuid) & o.failed.equals(false))).get()).isNotEmpty;

  Future<void> setDeliveryStatus(String clientUuid, String status, {String? reason}) => (update(
    localDeliveries,
  )..where((l) => l.clientUuid.equals(clientUuid))).write(LocalDeliveriesCompanion(status: Value(status), rejectionReason: Value(reason)));
}
