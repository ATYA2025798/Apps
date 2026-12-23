import 'package:academia/app.dart';
import 'package:academia/core/network/api_client.dart';
import 'package:academia/core/network/api_exception.dart';
import 'package:academia/core/providers.dart';
import 'package:academia/core/push/push_service.dart';
import 'package:academia/core/storage/prefs.dart';
import 'package:academia/features/auth/data/app_user.dart';
import 'package:academia/features/auth/data/auth_repository.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'fake_push.dart';

class MockAuthRepository extends Mock implements AuthRepository {}

class MockApi extends Mock implements ApiClient {}

const studentUser = AppUser(id: 4, name: 'طالب تجريبي', phone: '0590000004', roles: ['student'], studentId: 1);
const trainerUser = AppUser(id: 3, name: 'م. سامي الحلبي', phone: '0590000003', roles: ['trainer'], trainerId: 1);
const staffUser = AppUser(id: 1, name: 'مدير', phone: '0590000001', roles: ['admin']);

/// Fixed "now" for widget tests: Saturday 2026-12-19 15:55 (local).
final testNow = DateTime(2026, 12, 19, 15, 55);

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

Map<String, dynamic> sessionJson({int id = 11, String status = 'scheduled', String date = '2026-12-19', String? myStatus, int number = 3, int? present}) => {
  'id': id,
  'group_id': 7,
  'number': number,
  'date': date,
  'start_time': '16:00',
  'end_time': '18:00',
  'starts_at': '${date}T14:00:00+00:00',
  'ends_at': '${date}T16:00:00+00:00',
  'topic': 'الوحدة 3: الواجهات',
  'status': status,
  'status_label': {'scheduled': 'مجدولة', 'open': 'مفتوحة', 'closed': 'مغلقة', 'cancelled': 'ملغاة'}[status] ?? status,
  'group': {'id': 7, 'code': 'G-2611-07', 'course_title': 'تطوير تطبيقات الجوال باستخدام Flutter', 'room': 'قاعة الخوارزمي', 'trainer': 'م. سامي الحلبي'},
  'present_count': ?present,
  'my_attendance': myStatus == null ? null : {'status': myStatus, 'status_label': myStatus == 'present' ? 'حاضر' : 'غائب'},
};

Map<String, dynamic> groupJson() => {
  'id': 7,
  'code': 'G-2611-07',
  'course': {'id': 3, 'title': 'تطوير تطبيقات الجوال باستخدام Flutter'},
  'trainer': {'id': 1, 'name': 'م. سامي الحلبي'},
  'room': {'id': 2, 'name': 'قاعة الخوارزمي'},
  'start_date': '2026-11-21',
  'end_date': '2027-01-15',
  'days': [6, 1],
  'start_time': '16:00',
  'end_time': '18:00',
  'capacity': 20,
  'status': 'running',
  'status_label': 'جارية',
  'students_count': 16,
  'sessions_count': 16,
  'held_sessions_count': 8,
  'next_session': sessionJson(),
};

Map<String, dynamic> enrollmentJson({double attendance = 87.5, double? grade = 82, List<String> blockers = const ['in_progress', 'payment']}) => {
  'id': 5,
  'status': 'active',
  'status_label': 'نشط',
  'payment_plan': 'installments',
  'group': groupJson(),
  'course': {'id': 3, 'title': 'تطوير تطبيقات الجوال باستخدام Flutter', 'duration_hours': 60},
  'price_minor': 95000,
  'paid_minor': 31700,
  'balance_minor': 63300,
  'currency': 'ILS',
  'held_sessions': 8,
  'attended_sessions': 7,
  'attendance_pct': attendance,
  'grade_pct': grade,
  'min_attendance_pct': 80,
  'min_grade_pct': 65,
  'certificate_eligible': blockers.isEmpty,
  'certificate_blockers': blockers,
  'has_certificate': false,
};

Map<String, dynamic> installmentJson({int id = 1, String state = 'due_soon', String? receipt}) => {
  'id': id,
  'enrollment_id': 5,
  'course_title': 'تطوير تطبيقات الجوال باستخدام Flutter',
  'sequence': id,
  'amount_minor': 31700,
  'currency': 'ILS',
  'amount_label': '317.00 ₪',
  'due_date': '2026-12-21',
  'paid_at': state == 'paid' ? '2026-11-21T09:00:00+00:00' : null,
  'receipt_no': receipt,
  'state': state,
  'state_label': {'paid': 'مدفوع', 'due_soon': 'مستحق قريباً', 'overdue': 'متأخر'}[state] ?? state,
};

Map<String, dynamic> certificateJson({bool revoked = false}) => {
  'id': 9,
  'serial': 'ACA-2026-000001',
  'course_title': 'أساسيات البرمجة بلغة بايثون',
  'group_code': 'G-2607-01',
  'duration_hours': 40,
  'attendance_pct': 95.0,
  'grade_pct': 88.0,
  'issued_at': '2026-09-08T07:00:00+00:00',
  'revoked': revoked,
  'revoked_at': null,
  'verify_url': 'http://localhost/verify/abc',
  'pdf_url': 'http://localhost/api/v1/me/certificates/9/pdf',
};

/// Stubs every student read endpoint with sensible data.
void stubStudentApi(MockApi api, {List<Map<String, dynamic>>? schedule}) {
  when(() => api.get('/me/schedule', query: any(named: 'query'))).thenAnswer(
    (_) async => {'data': schedule ?? [sessionJson(), sessionJson(id: 12, date: '2026-12-21', number: 4)]},
  );
  when(() => api.get('/me/installments', query: any(named: 'query'))).thenAnswer(
    (_) async => {'data': [installmentJson(id: 1, state: 'paid', receipt: 'RC-2026-000045'), installmentJson(id: 2)]},
  );
  when(() => api.get('/me/enrollments', query: any(named: 'query'))).thenAnswer((_) async => {'data': [enrollmentJson()]});
  when(() => api.get('/me/certificates', query: any(named: 'query'))).thenAnswer((_) async => {'data': [certificateJson()]});
  when(() => api.get('/courses', query: any(named: 'query'))).thenAnswer((_) async => {'data': <Map<String, dynamic>>[]});
}

/// Pumps the real app with fakes for auth, network, camera, clock and storage.
Future<Prefs> pumpAcademia(
  WidgetTester tester, {
  required MockAuthRepository auth,
  AppUser? restoredUser,
  MockApi? api,
  String locale = 'ar',
  ScannerBuilder? scanner,
  DateTime Function()? clock,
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
        clockProvider.overrideWithValue(clock ?? () => testNow),
        scannerBuilderProvider.overrideWithValue(scanner ?? (context, onCode) => const ColoredBox(color: Colors.black)),
      ],
      child: const AcademiaApp(),
    ),
  );
  await settle(tester);
  return prefs;
}
