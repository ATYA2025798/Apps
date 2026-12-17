import 'dart:convert';

import 'package:uuid/uuid.dart';

import '../../../core/network/api_client.dart';
import '../../../core/network/api_exception.dart';
import '../../../core/storage/prefs.dart';

typedef Json = Map<String, dynamic>;

/// Member app data. The membership card is cached so the QR still shows at the door without internet.
class MemberRepository {
  MemberRepository(this.api, this.prefs);

  final ApiClient api;
  final Prefs prefs;
  static const _uuid = Uuid();

  /// Network first, cached copy when offline. Returns (data, fromCache).
  Future<(Json, bool)> membership() => _cachedGet('membership', '/me/membership');

  Future<(Json, bool)> progress() => _cachedGet('progress', '/me/progress');

  Future<List<Json>> classes(String from, String to) async {
    final res = await api.get('/classes', query: {'from': from, 'to': to});
    return (res['data'] as List).cast<Json>();
  }

  Future<List<Json>> bookings({bool past = false}) async {
    final res = await api.get('/me/bookings', query: {if (past) 'scope': 'past'});
    return (res['data'] as List).cast<Json>();
  }

  /// Idempotent: the same [clientUuid] can be retried safely after a network drop.
  Future<Json> book(int sessionId, {String? clientUuid}) async {
    final res = await api.post('/bookings', data: {'class_session_id': sessionId, 'client_uuid': clientUuid ?? _uuid.v4()});
    return (res['data'] as Map).cast();
  }

  Future<Json> cancel(int bookingId) async {
    final (_, body) = await api.send('DELETE', '/bookings/$bookingId', null);
    return ((body['data'] as Map?) ?? const {}).cast();
  }

  Future<(Json, bool)> _cachedGet(String key, String path) async {
    try {
      final res = await api.get(path);
      final data = (res['data'] as Map).cast<String, dynamic>();
      await prefs.setCached(key, jsonEncode(data));
      return (data, false);
    } on ApiException catch (e) {
      final cached = prefs.cached(key);
      if (e.isRetryable && cached != null) return ((jsonDecode(cached) as Map).cast<String, dynamic>(), true);
      rethrow;
    }
  }
}
