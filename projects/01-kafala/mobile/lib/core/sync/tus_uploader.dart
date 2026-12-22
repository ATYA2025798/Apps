import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:dio/dio.dart';

import '../config.dart';

/// Thrown when the upload cannot continue right now (offline, server error). The offset is preserved.
class TusInterrupted implements Exception {
  TusInterrupted(this.offset, this.cause);

  final int offset;
  final Object cause;

  /// The server answered and will keep refusing this upload (unknown, too long, not ours): waiting does not help.
  bool get refused {
    final c = cause;
    final status = c is DioException ? c.response?.statusCode : null;
    return status != null && status >= 400 && status < 500 && !const [401, 408, 429].contains(status);
  }

  @override
  String toString() => 'TusInterrupted(offset: $offset, cause: $cause)';
}

/// Minimal tus 1.0.0 client matching the Kafala server (creation + core protocol).
/// Uploads [AppConfig.tusChunkBytes] chunks; after a drop it asks HEAD for the server offset and resumes.
class TusUploader {
  TusUploader(this.dio, {this.chunkSize = AppConfig.tusChunkBytes});

  final Dio dio;
  final int chunkSize;
  static const _v = {'Tus-Resumable': '1.0.0'};

  /// POST /uploads/tus → absolute upload URL.
  Future<String> create({required int length, required String filename, String filetype = 'video/mp4'}) async {
    final meta = 'filename ${base64.encode(utf8.encode(filename))},filetype ${base64.encode(utf8.encode(filetype))}';
    final res = await dio.post<void>(
      '/uploads/tus',
      options: Options(headers: {..._v, 'Upload-Length': '$length', 'Upload-Metadata': meta}),
    );
    final location = res.headers.value('location');
    if (location == null) throw StateError('tus: missing Location header');
    return location;
  }

  /// HEAD → the number of bytes the server already has.
  Future<int> serverOffset(String url) async {
    final res = await dio.head<void>(url, options: Options(headers: _v));
    return int.parse(res.headers.value('upload-offset') ?? '0');
  }

  /// Uploads [file] from [startOffset] (or from the server offset when null) until complete.
  /// [onProgress] receives the confirmed offset after each chunk — persist it to resume after an app restart.
  Future<int> upload(File file, String url, {int? startOffset, FutureOr<void> Function(int offset, int length)? onProgress}) async {
    final length = await file.length();
    var offset = startOffset ?? await _safeHead(url);
    final raf = await file.open();
    try {
      while (offset < length) {
        await raf.setPosition(offset);
        final chunk = await raf.read(chunkSize);
        try {
          final res = await dio.patch<void>(
            url,
            data: Stream.fromIterable([chunk]),
            options: Options(
              headers: {
                ..._v,
                'Upload-Offset': '$offset',
                Headers.contentTypeHeader: 'application/offset+octet-stream',
                Headers.contentLengthHeader: chunk.length,
              },
            ),
          );
          offset = int.parse(res.headers.value('upload-offset') ?? '${offset + chunk.length}');
        } on DioException catch (e) {
          if (e.response?.statusCode == 409) {
            offset = await _safeHead(url); // server has a different offset (partial chunk arrived) → realign
            continue;
          }
          // network drop mid-chunk: part of the bytes may have arrived; the next run re-reads the offset with HEAD
          throw TusInterrupted(offset, e);
        }
        await onProgress?.call(offset, length);
      }
      return offset;
    } finally {
      await raf.close();
    }
  }

  Future<int> _safeHead(String url) async {
    try {
      return await serverOffset(url);
    } on DioException catch (e) {
      throw TusInterrupted(0, e);
    }
  }
}
