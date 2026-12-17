import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:mocktail/mocktail.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:siyanati/core/network/api_exception.dart';
import 'package:siyanati/core/network/cached_api.dart';
import 'package:siyanati/core/storage/prefs.dart';
import 'package:siyanati/features/tickets/data/ticket_repository.dart';

import '../support/test_app.dart';

void main() {
  late MockApi api;
  late Prefs prefs;
  late TicketRepository repo;

  setUp(() async {
    SharedPreferences.setMockInitialValues({});
    prefs = await Prefs.load();
    api = MockApi();
    repo = TicketRepository(api, CachedApi(api, prefs));
  });

  test('falls back to the saved list when offline', () async {
    when(() => api.get('/tech/tickets', query: any(named: 'query'))).thenAnswer((_) async => listJson([ticketJson()]));
    final fresh = await repo.myTickets();
    expect(fresh.stale, isFalse);
    expect(fresh.items.single.number, 'S-2026-00011');

    when(() => api.get('/tech/tickets', query: any(named: 'query'))).thenThrow(ApiException(ApiErrorKind.network));
    final offline = await repo.myTickets();
    expect(offline.stale, isTrue);
    expect(offline.items.single.id, 11);
  });

  test('does not hide permission errors behind the cache', () async {
    await prefs.cache('ticket:11', jsonEncode({'data': ticketJson()}));
    when(() => api.get('/tickets/11', query: any(named: 'query'))).thenThrow(ApiException(ApiErrorKind.forbidden, statusCode: 403));
    expect(() => repo.ticket(11), throwsA(isA<ApiException>()));
  });

  test('never caches the lock code', () async {
    when(() => api.post('/tickets/11/reveal-lock')).thenAnswer((_) async => {'lock_code': '1234'});
    expect(await repo.revealLock(11), '1234');
    final all = SharedPreferences.getInstance().then((p) => p.getKeys().map(p.get).join());
    expect(await all, isNot(contains('1234')));
  });

  test('part additions are idempotent: retry-safe call with a client_uuid', () async {
    when(() => api.postIdempotent(any(), data: any(named: 'data'))).thenAnswer((_) async => {});
    await repo.addPart(11, 5, 2, clientUuid: 'fixed-uuid');
    final sent = verify(() => api.postIdempotent('/tickets/11/parts', data: captureAny(named: 'data'))).captured.single as Map;
    expect(sent, {'part_id': 5, 'quantity': 2, 'client_uuid': 'fixed-uuid'});
  });

  test('omits empty notes from status changes', () async {
    when(() => api.post(any(), data: any(named: 'data')))
        .thenAnswer((_) async => {'data': ticketJson(), 'whatsapp_url': 'https://wa.me/1'});
    final r = await repo.changeStatus(11, 'testing', note: '  ');
    final sent = verify(() => api.post('/tickets/11/status', data: captureAny(named: 'data'))).captured.single as Map;
    expect(sent.containsKey('note'), isFalse);
    expect(r.whatsappUrl, 'https://wa.me/1');
  });
}
