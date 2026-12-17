import 'dart:io';

import 'package:dio/dio.dart';
import 'package:drift/native.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:kafala/core/db/app_database.dart';
import 'package:kafala/core/sync/tus_uploader.dart';
import 'package:kafala/core/sync/upload_queue.dart';
import 'package:kafala/core/sync/video_compressor.dart';

import '../support/fake_tus_server.dart';
import 'tus_uploader_test.dart' show randomFile;

class PassThroughCompressor implements VideoCompressor {
  int calls = 0;

  @override
  Future<String> compress720p(String sourcePath) async {
    calls++;
    return sourcePath;
  }
}

void main() {
  late AppDatabase db;
  setUp(() => db = AppDatabase(NativeDatabase.memory()));
  tearDown(() => db.close());

  test('compress → upload → attach, waiting for the delivery JSON to reach the server first', () async {
    final file = await randomFile(200 * 1024);
    final server = FakeTusServer();
    final attached = <String, String>{};
    final queue = UploadQueue(
      db: db,
      tus: TusUploader(Dio(BaseOptions(baseUrl: 'http://test/api/v1'))..httpClientAdapter = server, chunkSize: 64 * 1024),
      compressor: PassThroughCompressor(),
      attach: (d, id) async => attached[d] = id,
    );
    await db.into(db.uploads).insert(UploadsCompanion.insert(deliveryUuid: 'd1', sourcePath: file.path));
    await db.enqueue('POST', '/agent/deliveries', 'd1', '{}');

    expect(await queue.run(), isTrue);
    var u = await db.select(db.uploads).getSingle();
    expect(u.state, 'uploaded'); // uploaded, but not attached while the delivery is still in the outbox
    expect(attached, isEmpty);

    await db.delete(db.outbox).go(); // outbox delivered
    await queue.run();
    u = await db.select(db.uploads).getSingle();
    expect(u.state, 'attached');
    expect(attached['d1'], isNotNull);
    expect(server.files.values.single.toBytes(), await File(file.path).readAsBytes());
  });

  test('a network drop pauses the queue; the next run resumes from the persisted offset', () async {
    final file = await randomFile(256 * 1024);
    final server = FakeTusServer(dropOnPatch: 2);
    final compressor = PassThroughCompressor();
    final queue = UploadQueue(
      db: db,
      tus: TusUploader(Dio(BaseOptions(baseUrl: 'http://test/api/v1'))..httpClientAdapter = server, chunkSize: 64 * 1024),
      compressor: compressor,
      attach: (d, id) async {},
    );
    await db.into(db.uploads).insert(UploadsCompanion.insert(deliveryUuid: 'd1', sourcePath: file.path));

    expect(await queue.run(), isFalse);
    var u = await db.select(db.uploads).getSingle();
    expect(u.state, 'uploading');
    expect(u.offset, 64 * 1024);
    expect(u.lastError, isNotNull);

    expect(await queue.run(), isTrue);
    u = await db.select(db.uploads).getSingle();
    expect(u.state, 'attached');
    expect(compressor.calls, 1, reason: 'the video is not re-compressed when resuming');
    expect(server.created, 1, reason: 'the same tus upload is resumed, not recreated');
    expect(server.files.values.single.toBytes(), await File(file.path).readAsBytes());
  });
}
