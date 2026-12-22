import 'package:eyadati/core/storage/prefs.dart';
import 'package:eyadati/core/storage/secure_store.dart';
import 'package:eyadati/features/auth/data/auth_repository.dart';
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
    when(() => api.post('/auth/login', data: any(named: 'data'))).thenAnswer(
      (_) async => {
        'token': 't',
        'user': {
          'id': id,
          'name': 'مستخدم',
          'phone': '0590000004',
          'roles': ['patient'],
        },
      },
    );
    final repo = AuthRepository(api, secure, prefs);

    await repo.login('0590000004', 'x');
    await prefs.cache('me_queue', '{}');
    await repo.login('0590000004', 'x');
    expect(prefs.cached('me_queue'), '{}'); // same person: kept
    id = 5;
    await repo.login('0590000005', 'x');
    expect(prefs.cached('me_queue'), isNull);
  });
}
