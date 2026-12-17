import 'dart:convert';

import '../db/app_database.dart';
import 'api_client.dart';
import 'api_exception.dart';

typedef Json = Map<String, dynamic>;

/// GET with an offline fallback: a successful answer is cached; on a network/server failure the last cached
/// answer is returned with [CachedResult.stale] = true. Other errors (403, 404…) are rethrown.
class CachedApi {
  CachedApi(this.api, this.db);

  final ApiClient api;
  final AppDatabase db;

  Future<CachedResult> get(String key, String path, {Map<String, dynamic>? query}) async {
    try {
      final res = await api.get(path, query: query);
      await db.cache(key, jsonEncode(res));
      return CachedResult(res, stale: false);
    } on ApiException catch (e) {
      if (!e.isRetryable) rethrow;
      final c = await db.cached(key);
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
