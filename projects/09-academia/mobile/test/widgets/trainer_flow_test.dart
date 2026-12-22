import 'package:flutter_test/flutter_test.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';
import 'package:qr_flutter/qr_flutter.dart';

import '../support/test_app.dart';

void main() {
  late MockApi api;

  setUp(() {
    api = MockApi();
    when(() => api.get('/trainer/groups', query: any(named: 'query'))).thenAnswer((_) async => {'data': [groupJson()]});
    when(() => api.get('/trainer/groups/7/sessions', query: any(named: 'query'))).thenAnswer(
      (_) async => {'data': [sessionJson(id: 10, status: 'closed', date: '2026-12-16', number: 2, present: 14), sessionJson()]},
    );
    when(() => api.get('/trainer/groups/7/students', query: any(named: 'query'))).thenAnswer(
      (_) async => {'data': [{'student_id': 1, 'name': 'طالب تجريبي', 'phone': '0590000004', 'attendance_pct': 87.5, 'grade_pct': 82}]},
    );
  });

  Map<String, dynamic> roster(String status, {String? studentStatus}) => {
    'session': sessionJson(status: status),
    'data': [
      {'student_id': 1, 'name': 'طالب تجريبي', 'status': studentStatus, 'status_label': studentStatus == null ? null : 'حاضر', 'method': studentStatus == null ? null : 'qr'},
      {'student_id': 2, 'name': 'سارة الزين', 'status': null, 'status_label': null, 'method': null},
    ],
  };

  testWidgets('opens today\'s session, shows the rotating QR, and closes it', (tester) async {
    var status = 'scheduled';
    when(() => api.get('/sessions/11/attendance', query: any(named: 'query'))).thenAnswer((_) async => roster(status, studentStatus: status == 'open' ? 'present' : null));
    when(() => api.post('/sessions/11/open', data: any(named: 'data'))).thenAnswer((_) async {
      status = 'open';
      return {'data': sessionJson(status: 'open')};
    });
    var n = 0;
    when(() => api.get('/sessions/11/qr', query: any(named: 'query'))).thenAnswer((_) async {
      n++;
      return {
        'payload': 'ACA1.11.1766156145.nonce$n.sig',
        'expires_at': testNow.add(const Duration(seconds: 45)).toUtc().toIso8601String(),
        'rotate_seconds': 30,
        'ttl_seconds': 45,
        'present_count': 1,
        'enrolled_count': 2,
      };
    });
    when(() => api.post('/sessions/11/close', data: any(named: 'data'))).thenAnswer((_) async {
      status = 'closed';
      return {'message': 'تم إغلاق الجلسة وتسجيل 1 غائباً.', 'session': sessionJson(status: 'closed')};
    });

    await pumpAcademia(tester, auth: MockAuthRepository(), restoredUser: trainerUser, api: api);
    await tapKey(tester, 'group-7');
    expect(find.text('الجلسات'), findsOneWidget);
    expect(find.textContaining('14 / 16 حاضر'), findsOneWidget);
    await tapKey(tester, 'session-11');

    await tapKey(tester, 'openSession');
    verify(() => api.post('/sessions/11/open', data: any(named: 'data'))).called(1);
    expect(find.byKey(const Key('presentCount')), findsOneWidget);
    expect(find.text('1'), findsWidgets);

    await tapKey(tester, 'showQr');
    expect(find.byType(QrImageView), findsOneWidget);
    expect(find.text('1 / 2 حاضر'), findsOneWidget);
    expect(find.byKey(const Key('qrCountdown')), findsOneWidget);
    GoRouter.of(tester.element(find.byType(QrImageView))).pop();
    await settle(tester);

    await tapKey(tester, 'closeSession');
    await tapKey(tester, 'confirmClose');
    expect(find.text('تم إغلاق الجلسة وتسجيل 1 غائباً.'), findsOneWidget);
    // dispose timers
    await tester.pumpWidget(const SizedBox.shrink());
  });

  testWidgets('marks a student manually from the roster', (tester) async {
    when(() => api.get('/sessions/11/attendance', query: any(named: 'query'))).thenAnswer((_) async => roster('open'));
    when(() => api.post('/sessions/11/attendance/manual', data: any(named: 'data'))).thenAnswer((_) async => {'data': {}});
    await pumpAcademia(tester, auth: MockAuthRepository(), restoredUser: trainerUser, api: api);
    await tapKey(tester, 'group-7');
    await tapKey(tester, 'session-11');
    await tapKey(tester, 'mark-2');
    await tester.tap(find.text('معذور').last);
    await settle(tester);
    verify(() => api.post('/sessions/11/attendance/manual', data: {'student_id': 2, 'status': 'excused'})).called(1);
  });

  testWidgets('roster shows the attendance method translated, never the raw code', (tester) async {
    final data = roster('open', studentStatus: 'present');
    (data['data'] as List)[1] = {'student_id': 2, 'name': 'سارة الزين', 'status': 'present', 'status_label': 'حاضر', 'method': 'manual', 'method_label': 'يدوي (الخادم)'};
    when(() => api.get('/sessions/11/attendance', query: any(named: 'query'))).thenAnswer((_) async => data);
    await pumpAcademia(tester, auth: MockAuthRepository(), restoredUser: trainerUser, api: api);
    await tapKey(tester, 'group-7');
    await tapKey(tester, 'session-11');
    expect(find.text('qr'), findsNothing);
    expect(find.text('مسح رمز QR'), findsOneWidget); // no method_label → local fallback
    expect(find.text('يدوي (الخادم)'), findsOneWidget); // server label wins
  });

  testWidgets('students tab lists attendance and grade', (tester) async {
    await pumpAcademia(tester, auth: MockAuthRepository(), restoredUser: trainerUser, api: api);
    await tapKey(tester, 'group-7');
    await tester.tap(find.text('الطلاب'));
    await settle(tester);
    expect(find.text('الحضور 88%، الدرجة 82%'), findsOneWidget);
  });

  testWidgets('back from the QR screen the roster and the group page show who came', (tester) async {
    var reads = 0;
    when(() => api.get('/sessions/11/attendance', query: any(named: 'query'))).thenAnswer((_) async {
      reads++;
      return roster('open', studentStatus: reads == 1 ? null : 'present');
    });
    // the phone clock is ten minutes ahead of the server
    var qrCalls = 0;
    when(() => api.get('/sessions/11/qr', query: any(named: 'query'))).thenAnswer((_) async {
      qrCalls++;
      return {
        'payload': 'ACA1.11.1.n$qrCalls.sig',
        'expires_at': testNow.subtract(const Duration(minutes: 10)).toUtc().toIso8601String(),
        'rotate_seconds': 30,
        'ttl_seconds': 45,
        'present_count': 1,
        'enrolled_count': 2,
      };
    });
    await pumpAcademia(tester, auth: MockAuthRepository(), restoredUser: trainerUser, api: api);
    await tapKey(tester, 'group-7');
    await tapKey(tester, 'session-11');
    expect(tester.widget<Text>(find.byKey(const Key('presentCount'))).data, '0');
    clearInteractions(api);

    await tapKey(tester, 'showQr');
    await settle(tester, 40);
    expect(qrCalls, 1, reason: 'one code for 30 seconds, whatever the hour on the phone');
    GoRouter.of(tester.element(find.byType(QrImageView))).pop();
    await settle(tester);
    expect(tester.widget<Text>(find.byKey(const Key('presentCount'))).data, '1');
    verify(() => api.get('/trainer/groups/7/sessions', query: any(named: 'query'))).called(1);
    await tester.pumpWidget(const SizedBox.shrink());
  });

  testWidgets('the trainer can call a student who stopped coming', (tester) async {
    await pumpAcademia(tester, auth: MockAuthRepository(), restoredUser: trainerUser, api: api);
    await tapKey(tester, 'group-7');
    await tester.tap(find.text('الطلاب'));
    await settle(tester);
    expect(find.byKey(const Key('call-1')), findsOneWidget);
    expect(find.byTooltip('0590000004'), findsOneWidget);
  });
}
