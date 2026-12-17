import 'package:flutter_test/flutter_test.dart';
import 'package:liyaqa/core/network/api_exception.dart';
import 'package:liyaqa/core/storage/prefs.dart';
import 'package:liyaqa/features/member/data/member_repository.dart';
import 'package:mocktail/mocktail.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../support/test_app.dart';

void main() {
  test('the membership card falls back to the cached copy when offline (QR works at the door)', () async {
    SharedPreferences.setMockInitialValues({});
    final api = MockApi();
    final repo = MemberRepository(api, await Prefs.load());
    when(() => api.get('/me/membership')).thenAnswer(
      (_) async => {
        'data': {
          'card': {'qr_token': 'LYQ-1'},
        },
      },
    );
    final (fresh, cached1) = await repo.membership();
    expect(cached1, isFalse);
    expect(fresh['card']['qr_token'], 'LYQ-1');

    when(() => api.get('/me/membership')).thenThrow(ApiException(ApiErrorKind.network));
    final (offline, cached2) = await repo.membership();
    expect(cached2, isTrue);
    expect(offline['card']['qr_token'], 'LYQ-1');

    when(() => api.get('/me/membership')).thenThrow(ApiException(ApiErrorKind.forbidden, statusCode: 403));
    expect(repo.membership(), throwsA(isA<ApiException>()));
  });

  test('booking sends a client_uuid so a retry is idempotent', () async {
    SharedPreferences.setMockInitialValues({});
    final api = MockApi();
    final repo = MemberRepository(api, await Prefs.load());
    when(() => api.post('/bookings', data: any(named: 'data'))).thenAnswer((inv) async {
      final body = inv.namedArguments[#data] as Map;
      expect(body['client_uuid'], 'fixed-uuid');
      return {
        'data': {'id': 9, 'status': 'booked'},
      };
    });
    expect((await repo.book(5, clientUuid: 'fixed-uuid'))['id'], 9);
  });
}
