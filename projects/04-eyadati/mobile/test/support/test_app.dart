import 'package:eyadati/app.dart';
import 'package:eyadati/core/network/api_client.dart';
import 'package:eyadati/core/network/api_exception.dart';
import 'package:eyadati/core/providers.dart';
import 'package:eyadati/core/push/push_service.dart';
import 'package:eyadati/core/storage/prefs.dart';
import 'package:eyadati/features/auth/data/app_user.dart';
import 'package:eyadati/features/auth/data/auth_repository.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart' show Key;
import 'package:mocktail/mocktail.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'fake_push.dart';

class MockAuthRepository extends Mock implements AuthRepository {}

class MockApi extends Mock implements ApiClient {}

const patientUser = AppUser(id: 4, name: 'مريض تجريبي', phone: '0590000004', roles: ['patient']);
const doctorUser = AppUser(
  id: 3,
  name: 'د. سامي',
  phone: '0590000003',
  roles: ['doctor'],
  clinicName: 'عيادة تجريبية',
  doctorId: 1,
  doctorName: 'د. سامي الحلبي',
);
const staffUser = AppUser(id: 1, name: 'مديرة', phone: '0590000001', roles: ['clinic_admin']);

/// Scrolls a widget into view, then taps it.
Future<void> tapKey(WidgetTester tester, String key) async {
  await tester.ensureVisible(find.byKey(Key(key)));
  await tester.pump();
  await tester.tap(find.byKey(Key(key)));
  await settle(tester);
}

/// Bounded pump (spinners animate forever).
Future<void> settle(WidgetTester tester, [int frames = 20]) async {
  for (var i = 0; i < frames; i++) {
    await tester.pump(const Duration(milliseconds: 100));
  }
}

Map<String, dynamic> doctorQueueJson({Map<String, dynamic>? current, List<Map<String, dynamic>> waiting = const [], int done = 3}) => {
  'doctor': {'id': 1, 'name': 'د. سامي الحلبي', 'room': '1'},
  'date': '2026-12-19',
  'current_ticket': current,
  'waiting': waiting,
  'waiting_count': waiting.length,
  'done_count': done,
  'avg_visit_minutes': 12,
  'channel': 'queue.1.2026-12-19',
  'poll_seconds': 15,
};

Map<String, dynamic> myQueueJson({int? ahead = 2, String status = 'waiting', int? current = 7}) => {
  'date': '2026-12-19',
  'tickets': [
    {
      'id': 9,
      'number': 10,
      'status': status,
      'doctor': {'id': 1, 'name': 'د. سامي الحلبي', 'room': '1'},
      'current_number': current,
      'ahead': ahead,
      'eta_minutes': ahead == null ? null : ahead * 12,
      'progress': 0.6,
      'channel': 'queue.1.2026-12-19',
    },
  ],
  'awaiting_check_in': <Map<String, dynamic>>[],
  'poll_seconds': 15,
};

/// Pumps the real app with fakes for auth, network, realtime and storage.
Future<Prefs> pumpEyadati(
  WidgetTester tester, {
  required MockAuthRepository auth,
  AppUser? restoredUser,
  MockApi? api,
  String locale = 'ar',
  FakePush? push,
}) async {
  SharedPreferences.setMockInitialValues({'locale': locale});
  final prefs = await Prefs.load();
  when(() => auth.restore()).thenAnswer((_) async => restoredUser);
  when(() => auth.refresh()).thenThrow(ApiException(ApiErrorKind.network));

  await tester.pumpWidget(
    ProviderScope(
      overrides: [
        prefsProvider.overrideWithValue(prefs),
        authRepositoryProvider.overrideWithValue(auth),
        apiClientProvider.overrideWithValue(api ?? MockApi()),
        pushServiceProvider.overrideWithValue(push ?? FakePush()),
        connectivityProvider.overrideWith((ref) => Stream.value(true)),
        queueLiveFactoryProvider.overrideWithValue((channel, onChange) => null),
      ],
      child: const EyadatiApp(),
    ),
  );
  await settle(tester);
  return prefs;
}
