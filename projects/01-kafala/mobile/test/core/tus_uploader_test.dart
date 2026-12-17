import 'dart:io';
import 'dart:math';

import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:kafala/core/sync/tus_uploader.dart';

import '../support/fake_tus_server.dart';

Future<File> randomFile(int size) async {
  final dir = await Directory.systemTemp.createTemp('tus');
  final r = Random(7);
  final f = File('${dir.path}/v.mp4');
  await f.writeAsBytes(List<int>.generate(size, (_) => r.nextInt(256)));
  return f;
}

void main() {
  test('uploads a file in chunks to completion', () async {
    final server = FakeTusServer();
    final tus = TusUploader(Dio(BaseOptions(baseUrl: 'http://test/api/v1'))..httpClientAdapter = server, chunkSize: 64 * 1024);
    final file = await randomFile(300 * 1024);

    final url = await tus.create(length: await file.length(), filename: 'v.mp4');
    final progress = <int>[];
    final end = await tus.upload(file, url, startOffset: 0, onProgress: (o, _) => progress.add(o));

    expect(end, 300 * 1024);
    expect(server.files.values.single.toBytes(), await file.readAsBytes());
    expect(progress.length, 5); // 300KB / 64KB chunks
  });

  test('a network drop mid-chunk throws TusInterrupted; resuming asks HEAD and completes byte-exact', () async {
    final server = FakeTusServer(dropOnPatch: 3);
    final tus = TusUploader(Dio(BaseOptions(baseUrl: 'http://test/api/v1'))..httpClientAdapter = server, chunkSize: 64 * 1024);
    final file = await randomFile(500 * 1024);
    final url = await tus.create(length: await file.length(), filename: 'v.mp4');

    int? savedOffset;
    await expectLater(tus.upload(file, url, startOffset: 0, onProgress: (o, _) => savedOffset = o), throwsA(isA<TusInterrupted>()));
    expect(savedOffset, 128 * 1024); // two full chunks confirmed before the drop

    // resume: the client's saved offset is stale (half a chunk reached the server) → HEAD realigns
    final end = await tus.upload(file, url);
    expect(end, 500 * 1024);
    expect(server.files.values.single.toBytes(), await file.readAsBytes());
  });

  test('a stale offset (409) is corrected from the server and the upload continues', () async {
    final server = FakeTusServer(dropOnPatch: 2);
    final tus = TusUploader(Dio(BaseOptions(baseUrl: 'http://test/api/v1'))..httpClientAdapter = server, chunkSize: 32 * 1024);
    final file = await randomFile(100 * 1024);
    final url = await tus.create(length: await file.length(), filename: 'v.mp4');
    await expectLater(tus.upload(file, url, startOffset: 0), throwsA(isA<TusInterrupted>()));

    // restart from the last persisted offset (32KB) although the server has 48KB → 409 → HEAD → continue
    final end = await tus.upload(file, url, startOffset: 32 * 1024);
    expect(end, 100 * 1024);
    expect(server.files.values.single.toBytes(), await file.readAsBytes());
  });
}
