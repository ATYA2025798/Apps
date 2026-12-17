import 'dart:convert';

import '../storage/prefs.dart';
import 'api_client.dart';
import 'api_exception.dart';

typedef Json = Map<String, dynamic>;

/// GET with an offline fallback: a successful answer is kept on the device; on a network/server failure the
/// last kept answer is returned with [CachedResult.stale] = true. Other errors (403, 404…) are rethrown.
class CachedApi {
  CachedApi(this.api, this.prefs);

  final ApiClient api;
  final Prefs prefs;

  Future<CachedResult> get(String key, String path, {Map<String, dynamic>? query}) async {
    try {
      final res = await api.get(path, query: query);
      await prefs.cache(key, jsonEncode(res));
      return CachedResult(res, stale: false);
    } on ApiException catch (e) {
      if (!e.isRetryable) rethrow;
      final c = prefs.cached(key);
      if (c == null) rethrow;
      return CachedResult(jsonDecode(c) as Json, stale: true);
    }
  }
}

class CachedResult {
  const CachedResult(this.data, {required this.stale});

  final Json data;
  final bool stale;
}
