import 'package:nabd/core/storage/prefs.dart';
import 'package:nabd/core/storage/secure_store.dart';
import 'package:nabd/features/auth/data/auth_repository.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mocktail/mocktail.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../support/test_app.dart';

class MockSecureStore extends Mock implements SecureStore {}

void main() {
  // The session expired (nothing is wiped then) and another family member signs in on the same phone.
  test('the next person on this phone never sees the previous one\'s offline copies', () async {
    SharedPreferences.setMockInitialValues({});
    final prefs = await Prefs.load();
    final api = MockApi();
    final secure = MockSecureStore();
    when(() => secure.saveToken(any())).thenAnswer((_) async {});
    var id = 4;
    when(() => api.post('/auth/otp/verify', data: any(named: 'data'))).thenAnswer(
      (_) async => {
        'token': 't',
        'user': {
          'id': id,
          'name': 'مستخدم',
          'phone': '0590000004',
          'roles': ['donor'],
        },
      },
    );
    final repo = AuthRepository(api, secure, prefs);

    await repo.verifyOtp('0590000004', '123456');
    await prefs.cache('profile', '{}');
    await repo.verifyOtp('0590000004', '123456');
    expect(prefs.cached('profile'), '{}'); // same person: kept
    id = 5;
    await repo.verifyOtp('0590000005', '123456');
    expect(prefs.cached('profile'), isNull);
  });
}
