import 'package:drift/native.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:kafala/core/db/app_database.dart';
import 'package:kafala/core/network/api_exception.dart';
import 'package:kafala/core/sync/outbox_processor.dart';

void main() {
  late AppDatabase db;

  setUp(() async {
    db = AppDatabase(NativeDatabase.memory());
    await db.enqueue('POST', '/agent/sessions', 's1', '{"client_uuid":"s1"}');
    await db.enqueue('POST', '/agent/deliveries', 'd1', '{"client_uuid":"d1"}');
    await db.enqueue('POST', '/agent/deliveries', 'd2', '{"client_uuid":"d2"}');
  });

  tearDown(() => db.close());

  test('sends items in order and removes them on 2xx (200 replay counts as success)', () async {
    final sent = <String>[];
    final r = await OutboxProcessor(db, (m, e, body) async {
      sent.add((body as Map)['client_uuid'] as String);
      return (
        sent.length == 2 ? 200 : 201,
        <String, dynamic>{
          'data': {'status': 'pending_upload'},
        },
      );
    }).run();

    expect(sent, ['s1', 'd1', 'd2']);
    expect(r.sent, 3);
    expect(await db.pendingOutbox(), isEmpty);
  });

  test('stops on a network error and keeps order + attempts for the next run', () async {
    var calls = 0;
    final r = await OutboxProcessor(db, (m, e, b) async {
      calls++;
      if (calls == 2) throw ApiException(ApiErrorKind.network);
      return (201, <String, dynamic>{});
    }).run();

    expect(r.stoppedOnNetwork, isTrue);
    final left = await db.pendingOutbox();
    expect(left.map((o) => o.clientUuid), ['d1', 'd2']);
    expect(left.first.attempts, 1);
  });

  test('marks permanently refused items as failed and continues with the rest', () async {
    final r = await OutboxProcessor(db, (m, e, b) async {
      if ((b as Map)['client_uuid'] == 'd1') {
        throw ApiException(
          ApiErrorKind.validation,
          statusCode: 422,
          fieldErrors: {
            'payment_id': ['تم تسجيل تسليم لهذه الدفعة مسبقاً.'],
          },
        );
      }
      return (201, <String, dynamic>{});
    }).run();

    expect(r.sent, 2);
    expect(r.failed, 1);
    final failed = await (db.select(db.outbox)..where((o) => o.failed.equals(true))).getSingle();
    expect(failed.clientUuid, 'd1');
    expect(failed.lastError, 'تم تسجيل تسليم لهذه الدفعة مسبقاً.');
    expect(await db.pendingOutbox(), isEmpty);
  });

  test('server errors (5xx) are retryable', () async {
    final r = await OutboxProcessor(db, (m, e, b) async => throw ApiException(ApiErrorKind.server, statusCode: 503)).run();
    expect(r.stoppedOnNetwork, isTrue);
    expect((await db.pendingOutbox()).length, 3);
  });
}
