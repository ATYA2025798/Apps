import 'dart:async';
import 'dart:convert';
import 'dart:typed_data';

import 'package:dio/dio.dart';

/// In-memory tus 1.0.0 server behaving like the Kafala backend, as a dio adapter.
/// [dropOnPatch] = n → the n-th PATCH only stores half of its body, then fails like a network drop.
class FakeTusServer implements HttpClientAdapter {
  FakeTusServer({this.dropOnPatch});

  final int? dropOnPatch;
  final Map<String, BytesBuilder> files = {};
  final Map<String, int> lengths = {};
  int patchCount = 0;
  int created = 0;

  @override
  Future<ResponseBody> fetch(RequestOptions o, Stream<Uint8List>? body, Future<void>? cancel) async {
    if (o.headers['Tus-Resumable'] != '1.0.0') return _r(412);
    final path = o.uri.path;
    if (o.method == 'POST' && path.endsWith('/uploads/tus')) {
      final id = '00000000-0000-4000-8000-${(++created).toString().padLeft(12, '0')}';
      files[id] = BytesBuilder();
      lengths[id] = int.parse(o.headers['Upload-Length'].toString());
      return _r(201, {'location': 'http://test/api/v1/uploads/tus/$id', 'upload-offset': '0'});
    }
    final id = path.split('/').last;
    final f = files[id];
    if (f == null) return _r(404);
    if (o.method == 'HEAD') return _r(200, {'upload-offset': '${f.length}', 'upload-length': '${lengths[id]}'});
    if (o.method == 'PATCH') {
      patchCount++;
      final bytes = BytesBuilder();
      await for (final c in body!) {
        bytes.add(c);
      }
      final data = bytes.takeBytes();
      if (int.parse(o.headers['Upload-Offset'].toString()) != f.length) return _r(409, {'upload-offset': '${f.length}'});
      if (patchCount == dropOnPatch) {
        f.add(data.sublist(0, data.length ~/ 2));
        throw DioException(requestOptions: o, type: DioExceptionType.connectionError, message: 'network dropped');
      }
      f.add(data);
      return _r(204, {'upload-offset': '${f.length}'});
    }
    return _r(405);
  }

  ResponseBody _r(int status, [Map<String, String> headers = const {}]) => ResponseBody.fromString(
    status >= 400 ? jsonEncode({'message': 'error'}) : '',
    status,
    headers: {
      for (final e in headers.entries) e.key: [e.value],
    },
  );

  @override
  void close({bool force = false}) {}
}
