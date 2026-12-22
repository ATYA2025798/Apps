import 'dart:io';

import 'package:drift/drift.dart';

import '../db/app_database.dart';
import '../network/api_exception.dart';
import 'tus_uploader.dart';
import 'video_compressor.dart';

typedef AttachVideo = Future<void> Function(String deliveryUuid, String uploadId);

/// Drives each delivery video through: queued → compressing → uploading → uploaded → attached.
/// State and offset are persisted in Drift, so an app restart or a network drop resumes where it stopped.
class UploadQueue {
  UploadQueue({required this.db, required this.tus, required this.compressor, required this.attach});

  final AppDatabase db;
  final TusUploader tus;
  final VideoCompressor compressor;
  final AttachVideo attach;

  /// Processes all unfinished uploads. Returns false if it stopped because of the network.
  Future<bool> run({bool Function()? stopped}) async {
    final items = await (db.select(db.uploads)..where((u) => u.state.isNotIn(['attached']))).get();
    for (final u in items) {
      if (stopped?.call() ?? false) return false;
      final ok = await _process(u);
      if (!ok) return false;
    }
    return true;
  }

  Future<bool> _process(Upload u) async {
    var item = u;
    // The server refused the delivery itself (its reason is on the request): the video has nothing to attach to.
    final refusal = await db.refusalOf(u.deliveryUuid);
    if (refusal != null) {
      if (u.state != 'failed' || u.lastError != refusal) {
        await _save(u.deliveryUuid, UploadsCompanion(state: const Value('failed'), lastError: Value(refusal)));
      }
      return true;
    }
    try {
      if (item.state == 'queued' || item.state == 'compressing' || item.state == 'failed' && item.compressedPath == null) {
        await _save(item.deliveryUuid, const UploadsCompanion(state: Value('compressing')));
        final out = await compressor.compress720p(item.sourcePath);
        final len = await File(out).length();
        item = await _save(
          item.deliveryUuid,
          UploadsCompanion(compressedPath: Value(out), length: Value(len), state: const Value('uploading')),
        );
      }
      if (item.uploadUrl == null) {
        final url = await tus.create(length: item.length, filename: '${item.deliveryUuid}.mp4');
        item = await _save(
          item.deliveryUuid,
          UploadsCompanion(uploadUrl: Value(url), offset: const Value(0), state: const Value('uploading')),
        );
      }
      if (item.state == 'uploading' || item.state == 'failed') {
        await tus.upload(
          File(item.compressedPath!),
          item.uploadUrl!,
          onProgress: (offset, length) => _save(item.deliveryUuid, UploadsCompanion(offset: Value(offset))),
        );
        item = await _save(item.deliveryUuid, UploadsCompanion(offset: Value(item.length), state: const Value('uploaded')));
      }
      if (item.state == 'uploaded') {
        // the delivery JSON must reach the server before its video can be attached
        if (await db.hasPendingOutboxFor(item.deliveryUuid)) return true;
        await attach(item.deliveryUuid, Uri.parse(item.uploadUrl!).pathSegments.last);
        await _save(item.deliveryUuid, const UploadsCompanion(state: Value('attached'), lastError: Value(null)));
        await db.setDeliveryStatus(item.deliveryUuid, 'uploaded');
      }
      return true;
    } on ApiException catch (e) {
      final wait = e.isRetryable;
      await _save(
        item.deliveryUuid,
        UploadsCompanion(
          state: wait ? const Value.absent() : const Value('failed'),
          lastError: Value(e.reason),
          attempts: Value(item.attempts + 1),
        ),
      );
      return !wait;
    } on TusInterrupted catch (e) {
      if (e.refused) {
        // The server does not know this upload any more: start it again next time, and let the other videos through.
        await _save(
          item.deliveryUuid,
          UploadsCompanion(
            state: const Value('failed'),
            uploadUrl: const Value(null),
            offset: const Value(0),
            lastError: Value(e.cause.toString()),
            attempts: Value(item.attempts + 1),
          ),
        );
        return true;
      }
      await _save(item.deliveryUuid, UploadsCompanion(lastError: Value(e.cause.toString()), attempts: Value(item.attempts + 1)));
      return false;
    } catch (e) {
      await _save(
        item.deliveryUuid,
        UploadsCompanion(state: const Value('failed'), lastError: Value(e.toString()), attempts: Value(item.attempts + 1)),
      );
      return true; // other items can still proceed
    }
  }

  Future<Upload> _save(String id, UploadsCompanion c) async {
    await (db.update(db.uploads)..where((u) => u.deliveryUuid.equals(id))).write(c.copyWith(updatedAt: Value(DateTime.now())));
    return (db.select(db.uploads)..where((u) => u.deliveryUuid.equals(id))).getSingle();
  }
}
