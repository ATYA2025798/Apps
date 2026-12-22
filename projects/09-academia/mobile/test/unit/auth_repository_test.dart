import 'package:academia/core/storage/prefs.dart';
import 'package:academia/core/storage/secure_store.dart';
import 'package:academia/features/auth/data/auth_repository.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mocktail/mocktail.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../support/test_app.dart';

class MockSecureStore extends Mock implements SecureStore {}

void main() {
  test('another student on the same phone never sees the saved courses and payments of the first', () async {
    SharedPreferences.setMockInitialValues({});
    final prefs = await Prefs.load();
    final api = MockApi();
    final secure = MockSecureStore();
    when(() => secure.saveToken(any())).thenAnswer((_) async {});
    var id = 4;
    when(() => api.post('/auth/login', data: any(named: 'data'))).thenAnswer(
      (_) async => {
        'token': 't$id',
        'user': {'id': id, 'name': 'طالب', 'phone': '059000000$id', 'roles': ['student'], 'student_id': id},
      },
    );
    final auth = AuthRepository(api, secure, prefs);
    await auth.login('0590000004', 'x');
    await prefs.cache('installments', '{"data":[]}');

    await auth.login('0590000004', 'x'); // same student after an expired session: the offline copy stays
    expect(prefs.cached('installments'), isNotNull);

    id = 5;
    await auth.login('0590000005', 'x');
    expect(prefs.cached('installments'), isNull);
  });
}
