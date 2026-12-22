import 'dart:convert';
import 'dart:io';

import 'package:drift/drift.dart' hide isNull, isNotNull;
import 'package:drift/native.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:kafala/core/db/app_database.dart';
import 'package:kafala/core/sync/sync_service.dart';
import 'package:kafala/features/agent/data/agent_repository.dart';

Map<String, dynamic> dueJson(int id, {String month = '2026-12'}) => {
  'payment_id': id,
  'sponsorship_id': 10 + id,
  'period_month': month,
  'period_label': 'كانون الأول 2026',
  'amount_ils_minor': 18500,
  'amount_ils': '185.00 ILS',
  'is_shared': false,
  'orphan': {
    'id': 100 + id,
    'code': 'KF-$id',
    'full_name': 'يتيم $id',
    'privacy_level': 'initials',
    'guardian_name': 'ولي $id',
    'guardian_phone': '0599000000',
    'region': 'غزة',
    'address': null,
  },
};

void main() {
  late AppDatabase db;
  late AgentRepository repo;
  late Directory tmp;

  setUp(() async {
    db = AppDatabase(NativeDatabase.memory());
    tmp = await Directory.systemTemp.createTemp('agent');
    repo = AgentRepository(db, filesDir: () async => tmp);
    await db.replaceDue([SyncService.duePaymentFromJson(dueJson(1)), SyncService.duePaymentFromJson(dueJson(2))]);
  });

  tearDown(() => db.close());

  test('one open session per day, created once in the outbox', () async {
    final a = await repo.ensureSession('غزة', now: DateTime(2026, 12, 17));
    final b = await repo.ensureSession('رفح', now: DateTime(2026, 12, 17));
    expect(a.clientUuid, b.clientUuid);
    final out = await db.pendingOutbox();
    expect(out.where((o) => o.endpoint == '/agent/sessions'), hasLength(1));
  });

  test('recording a delivery stores it locally, queues the JSON and the video upload, and removes it from the due list', () async {
    final due = (await db.watchDue('2026-12').first).firstWhere((d) => d.paymentId == 1);
    final session = await repo.ensureSession('غزة');
    final uuid = await repo.recordDelivery(
      due: due,
      session: session,
      signaturePng: Uint8List.fromList([137, 80, 78, 71]),
      videoPath: '/tmp/v.mp4',
    );

    final out = await db.pendingOutbox();
    final delivery = out.singleWhere((o) => o.endpoint == '/agent/deliveries');
    final payload = jsonDecode(delivery.payloadJson) as Map;
    expect(payload['client_uuid'], uuid);
    expect(payload['session_uuid'], session.clientUuid);
    expect(payload['payment_id'], 1);
    expect(base64Decode(payload['signature_png'] as String), [137, 80, 78, 71]);

    final upload = await (db.select(db.uploads)..where((u) => u.deliveryUuid.equals(uuid))).getSingle();
    expect(upload.state, 'queued');
    expect((await db.watchDue('2026-12').first).map((d) => d.paymentId), [2]);
    expect(await db.watchPendingCount().first, 3); // session + delivery + upload
  });

  test('a delivery rejected by the reviewer makes the payment due again', () async {
    final due = (await db.watchDue('2026-12').first).first;
    final uuid = await repo.recordDelivery(
      due: due,
      session: await repo.ensureSession('غزة'),
      signaturePng: Uint8List(4),
      videoPath: '/tmp/v.mp4',
    );
    await db.setDeliveryStatus(uuid, 'rejected', reason: 'غير واضح');
    expect((await db.watchDue('2026-12').first).map((d) => d.paymentId), containsAll([1, 2]));
  });

  test('orphan updates are queued with their own idempotency key', () async {
    await repo.addOrphanUpdate(orphanId: 101, type: 'academic', body: 'نجح');
    final o = (await db.pendingOutbox()).single;
    expect(o.endpoint, '/agent/orphans/101/updates');
    expect((jsonDecode(o.payloadJson) as Map)['client_uuid'], o.clientUuid);
  });

  test('retry resumes a compressed video and starts over one that never was', () async {
    await db
        .into(db.uploads)
        .insert(
          UploadsCompanion.insert(deliveryUuid: 'x', sourcePath: '/v', compressedPath: const Value('/c'), state: const Value('failed')),
        );
    await db.into(db.uploads).insert(UploadsCompanion.insert(deliveryUuid: 'y', sourcePath: '/v', state: const Value('failed')));
    await repo.retryUpload('x');
    await repo.retryUpload('y');
    final states = {for (final u in await db.select(db.uploads).get()) u.deliveryUuid: u.state};
    expect(states, {'x': 'uploading', 'y': 'queued'});
  });
}
