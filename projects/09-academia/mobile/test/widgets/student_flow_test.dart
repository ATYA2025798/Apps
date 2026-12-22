import 'package:academia/core/network/api_exception.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';

import '../support/test_app.dart';

void main() {
  testWidgets('home shows today\'s next session and the unpaid total', (tester) async {
    final api = MockApi();
    stubStudentApi(api);
    await pumpAcademia(tester, auth: MockAuthRepository(), restoredUser: studentUser, api: api);
    expect(find.byKey(const Key('nextSession')), findsOneWidget);
    expect(find.text('اليوم'), findsOneWidget);
    expect(find.text('تطوير تطبيقات الجوال باستخدام Flutter'), findsOneWidget);
    expect(find.text('317.00 ₪'), findsOneWidget); // one unpaid installment
  });

  testWidgets('scanning a valid hall QR records attendance and shows the server message', (tester) async {
    final api = MockApi();
    stubStudentApi(api);
    late void Function(String) emit;
    when(() => api.post('/attendance/scan', data: any(named: 'data'))).thenAnswer(
      (_) async => {
        'message': 'تم تسجيل حضورك.',
        'already_recorded': false,
        'attendance': {'status': 'present'},
        'session': sessionJson(status: 'open'),
      },
    );
    await pumpAcademia(
      tester,
      auth: MockAuthRepository(),
      restoredUser: studentUser,
      api: api,
      scanner: (context, onCode) {
        emit = onCode;
        return const SizedBox.expand();
      },
    );
    await tapKey(tester, 'scanButton');
    emit('ACA1.11.1766156145.abcDEF12.c2lnbmF0dXJl');
    await settle(tester);
    expect(find.byKey(const Key('scanResult')), findsOneWidget);
    expect(find.text('تم تسجيل حضورك.'), findsOneWidget);
    verify(() => api.post('/attendance/scan', data: {'payload': 'ACA1.11.1766156145.abcDEF12.c2lnbmF0dXJl'})).called(1);
  });

  testWidgets('a foreign QR is rejected on the device; an expired one shows the server error', (tester) async {
    final api = MockApi();
    stubStudentApi(api);
    late void Function(String) emit;
    when(() => api.post('/attendance/scan', data: any(named: 'data'))).thenThrow(
      ApiException(ApiErrorKind.validation, statusCode: 422, fieldErrors: {'payload': ['انتهت صلاحية الرمز. امسح الرمز الجديد على الشاشة.']}),
    );
    await pumpAcademia(
      tester,
      auth: MockAuthRepository(),
      restoredUser: studentUser,
      api: api,
      scanner: (context, onCode) {
        emit = onCode;
        return const SizedBox.expand();
      },
    );
    await tapKey(tester, 'scanButton');
    emit('https://example.com/menu');
    await settle(tester);
    expect(find.text('هذا ليس رمز حضور أكاديمية.'), findsOneWidget);
    verifyNever(() => api.post(any(), data: any(named: 'data')));

    emit('ACA1.11.1766156145.abcDEF12.c2lnbmF0dXJl');
    await settle(tester);
    expect(find.text('انتهت صلاحية الرمز. امسح الرمز الجديد على الشاشة.'), findsOneWidget);
    expect(find.byKey(const Key('scanResult')), findsNothing);
  });

  testWidgets('my courses shows attendance, grade and why the certificate is not issued yet', (tester) async {
    final api = MockApi();
    stubStudentApi(api);
    await pumpAcademia(tester, auth: MockAuthRepository(), restoredUser: studentUser, api: api);
    await tester.tap(find.text('دوراتي'));
    await settle(tester);
    expect(find.text('الحضور 87.5%'), findsOneWidget);
    expect(find.text('الدرجة 82%'), findsOneWidget);
    expect(find.text('7 من 8 جلسة'), findsOneWidget);
    expect(find.text('توجد أقساط غير مسددة'), findsOneWidget);
    expect(find.text('الدورة لم تنتهِ بعد'), findsOneWidget); // E2E: no certificate while sessions remain
  });

  testWidgets('payments and certificates tabs list the records', (tester) async {
    final api = MockApi();
    stubStudentApi(api);
    await pumpAcademia(tester, auth: MockAuthRepository(), restoredUser: studentUser, api: api);
    await tester.tap(find.text('مدفوعاتي'));
    await settle(tester);
    expect(find.byKey(const Key('totalDue')), findsOneWidget);
    expect(find.textContaining('RC-2026-000045'), findsOneWidget);
    expect(find.text('مستحق قريباً'), findsOneWidget);

    await tester.tap(find.text('شهاداتي'));
    await settle(tester);
    expect(find.text('أساسيات البرمجة بلغة بايثون'), findsOneWidget);
    expect(find.text('صالحة'), findsOneWidget);
    expect(find.textContaining('ACA-2026-000001'), findsOneWidget);
  });

  testWidgets('falls back to the offline copy when the server is unreachable', (tester) async {
    final api = MockApi();
    stubStudentApi(api);
    final prefs = await pumpAcademia(tester, auth: MockAuthRepository(), restoredUser: studentUser, api: api);
    expect(prefs.cached('schedule'), isNotNull);
    when(() => api.get('/me/schedule', query: any(named: 'query'))).thenThrow(ApiException(ApiErrorKind.network));
    await tester.tap(find.text('جدولي'));
    await settle(tester);
    // pull to refresh: the network call fails, the saved copy is shown with a note
    await tester.fling(find.text('2026-12-21'), const Offset(0, 500), 1000);
    await settle(tester, 30);
    expect(find.text('نسخة محفوظة، لا يوجد اتصال'), findsOneWidget);
    expect(find.text('2026-12-21'), findsOneWidget);
  });

  testWidgets('a session cancelled today is said on the home page', (tester) async {
    final api = MockApi();
    stubStudentApi(api, schedule: [sessionJson(status: 'cancelled'), sessionJson(id: 12, date: '2026-12-21', number: 4)]);
    await pumpAcademia(tester, auth: MockAuthRepository(), restoredUser: studentUser, api: api);
    expect(find.byKey(const Key('cancelled-11')), findsOneWidget);
    expect(find.text('ملغاة'), findsOneWidget);
    expect(find.byKey(const Key('nextSession')), findsOneWidget);
  });
}
