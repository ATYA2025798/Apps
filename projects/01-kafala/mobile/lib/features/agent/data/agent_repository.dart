import 'dart:convert';
import 'dart:io';

import 'package:drift/drift.dart';
import 'package:path/path.dart' as p;
import 'package:path_provider/path_provider.dart';
import 'package:uuid/uuid.dart';

import '../../../core/db/app_database.dart';

/// Offline-first writes for the field agent: everything goes to Drift + outbox, the SyncService delivers it.
class AgentRepository {
  AgentRepository(this.db, {Future<Directory> Function()? filesDir}) : _filesDir = filesDir ?? getApplicationDocumentsDirectory;

  final AppDatabase db;
  final Future<Directory> Function() _filesDir;
  static const _uuid = Uuid();

  /// Today's open session (created locally if needed; the server copy is created through the outbox).
  Future<Session> ensureSession(String region, {DateTime? now}) async {
    final today = (now ?? DateTime.now()).toIso8601String().substring(0, 10);
    final existing = await (db.select(db.sessions)..where((s) => s.date.equals(today) & s.status.equals('open'))).getSingleOrNull();
    if (existing != null) return existing;
    final s = SessionsCompanion.insert(clientUuid: _uuid.v4(), date: today, region: region);
    await db.into(db.sessions).insert(s);
    await db.enqueue(
      'POST',
      '/agent/sessions',
      s.clientUuid.value,
      jsonEncode({'client_uuid': s.clientUuid.value, 'date': today, 'region': region}),
    );
    return (db.select(db.sessions)..where((x) => x.clientUuid.equals(s.clientUuid.value))).getSingle();
  }

  Future<Session?> openSession() =>
      (db.select(db.sessions)
            ..where((s) => s.status.equals('open'))
            ..orderBy([(s) => OrderingTerm.desc(s.date)])
            ..limit(1))
          .getSingleOrNull();

  /// Saves the delivery locally and queues: the JSON (with the signature) and the video upload.
  Future<String> recordDelivery({
    required DuePayment due,
    required Session session,
    required Uint8List signaturePng,
    required String videoPath,
    DateTime? deliveredAt,
  }) async {
    final uuid = _uuid.v4();
    final dir = Directory(p.join((await _filesDir()).path, 'deliveries'));
    await dir.create(recursive: true);
    final sigFile = File(p.join(dir.path, '$uuid-signature.png'));
    await sigFile.writeAsBytes(signaturePng, flush: true);
    final at = (deliveredAt ?? DateTime.now()).toUtc();

    await db.transaction(() async {
      await db
          .into(db.localDeliveries)
          .insert(
            LocalDeliveriesCompanion.insert(
              clientUuid: uuid,
              sessionUuid: session.clientUuid,
              paymentId: due.paymentId,
              orphanName: due.orphanName,
              periodMonth: due.periodMonth,
              deliveredAt: at,
              signaturePath: sigFile.path,
              videoPath: Value(videoPath),
            ),
          );
      await db.enqueue(
        'POST',
        '/agent/deliveries',
        uuid,
        jsonEncode({
          'client_uuid': uuid,
          'session_uuid': session.clientUuid,
          'payment_id': due.paymentId,
          'delivered_at': at.toIso8601String(),
          'signature_png': base64Encode(signaturePng),
        }),
      );
      await db.into(db.uploads).insert(UploadsCompanion.insert(deliveryUuid: uuid, sourcePath: videoPath));
    });
    return uuid;
  }

  Future<void> addOrphanUpdate({required int orphanId, required String type, required String body, bool visibleToSponsor = true}) {
    final uuid = _uuid.v4();
    return db.enqueue(
      'POST',
      '/agent/orphans/$orphanId/updates',
      uuid,
      jsonEncode({'client_uuid': uuid, 'type': type, 'body': body, 'visible_to_sponsor': visibleToSponsor}),
    );
  }

  Stream<List<(Upload, LocalDelivery?)>> watchUploads() {
    final q = db.select(db.uploads).join([
      leftOuterJoin(db.localDeliveries, db.localDeliveries.clientUuid.equalsExp(db.uploads.deliveryUuid)),
    ])..orderBy([OrderingTerm.desc(db.uploads.updatedAt)]);
    return q.watch().map((rows) => [for (final r in rows) (r.readTable(db.uploads), r.readTableOrNull(db.localDeliveries))]);
  }

  /// Manual retry from the queue screen: a video that was never compressed starts over, any other resumes
  /// (keeps the tus URL/offset). A delivery the server refused is sent again too.
  Future<void> retryUpload(String deliveryUuid) => db.transaction(() async {
    await (db.update(
      db.outbox,
    )..where((o) => o.clientUuid.equals(deliveryUuid))).write(const OutboxCompanion(failed: Value(false), lastError: Value(null)));
    final upload = await (db.select(db.uploads)..where((u) => u.deliveryUuid.equals(deliveryUuid))).getSingle();
    await (db.update(db.uploads)..where((u) => u.deliveryUuid.equals(deliveryUuid))).write(
      UploadsCompanion(state: Value(upload.compressedPath == null ? 'queued' : 'uploading'), lastError: const Value(null)),
    );
  });

  Stream<List<Orphan>> watchOrphans() => (db.select(db.orphans)..orderBy([(o) => OrderingTerm.asc(o.fullName)])).watch();
}
