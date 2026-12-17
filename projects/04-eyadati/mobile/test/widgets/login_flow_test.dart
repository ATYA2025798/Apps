import 'package:eyadati/core/network/api_exception.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';

import '../support/test_app.dart';

void main() {
  testWidgets('shows the Arabic RTL login screen when signed out', (tester) async {
    await pumpEyadati(tester, auth: MockAuthRepository());
    expect(find.text('أرسل رمز التحقق'), findsOneWidget);
    expect(Directionality.of(tester.element(find.byKey(const Key('phone')))), TextDirection.rtl);
  });

  testWidgets('switches to English LTR', (tester) async {
    await pumpEyadati(tester, auth: MockAuthRepository(), locale: 'en');
    expect(find.text('Send verification code'), findsOneWidget);
    expect(Directionality.of(tester.element(find.byKey(const Key('phone')))), TextDirection.ltr);
  });

  testWidgets('validates the phone before calling the API', (tester) async {
    final auth = MockAuthRepository();
    await pumpEyadati(tester, auth: auth);
    await tapKey(tester, 'loginButton');
    expect(find.text('هذا الحقل مطلوب'), findsOneWidget);
    await tester.enterText(find.byKey(const Key('phone')), '12345');
    await tapKey(tester, 'loginButton');
    expect(find.text('رقم جوال غير صالح'), findsOneWidget);
    verifyNever(() => auth.requestOtp(any()));
  });

  testWidgets('patient OTP flow: code shown in demo, then lands on "my turn"', (tester) async {
    final auth = MockAuthRepository();
    final api = MockApi();
    when(() => auth.requestOtp('0590000004')).thenAnswer((_) async => '123456');
    when(() => auth.verifyOtp('0590000004', '123456', name: any(named: 'name'))).thenAnswer((_) async => patientUser);
    when(() => api.get('/me/queue', query: any(named: 'query'))).thenAnswer((_) async => myQueueJson());
    await pumpEyadati(tester, auth: auth, api: api);

    await tester.enterText(find.byKey(const Key('phone')), '٠٥٩٠٠٠٠٠٠٤'); // Arabic-Indic digits are normalised
    await tapKey(tester, 'loginButton');
    expect(find.byKey(const Key('demoCode')), findsOneWidget);
    expect(find.textContaining('123456'), findsOneWidget);

    await tester.enterText(find.byKey(const Key('code')), '12');
    await tapKey(tester, 'loginButton');
    expect(find.text('الرمز 6 أرقام'), findsOneWidget);

    await tester.enterText(find.byKey(const Key('code')), '123456');
    await tapKey(tester, 'loginButton');
    expect(find.byKey(const Key('myNumber')), findsOneWidget);
  });

  testWidgets('shows the server message on a wrong code', (tester) async {
    final auth = MockAuthRepository();
    when(() => auth.requestOtp(any())).thenAnswer((_) async => null);
    when(() => auth.verifyOtp(any(), any(), name: any(named: 'name'))).thenThrow(
      ApiException(
        ApiErrorKind.validation,
        statusCode: 422,
        fieldErrors: {
          'code': ['رمز التحقق غير صحيح أو منتهي الصلاحية.'],
        },
      ),
    );
    await pumpEyadati(tester, auth: auth);
    await tester.enterText(find.byKey(const Key('phone')), '0590000004');
    await tapKey(tester, 'loginButton');
    expect(find.byKey(const Key('demoCode')), findsNothing);
    await tester.enterText(find.byKey(const Key('code')), '000000');
    await tapKey(tester, 'loginButton');
    expect(find.text('رمز التحقق غير صحيح أو منتهي الصلاحية.'), findsOneWidget);
  });

  testWidgets('doctor signs in with a password and lands on the queue', (tester) async {
    final auth = MockAuthRepository();
    final api = MockApi();
    when(() => auth.login('0590000003', 'password')).thenAnswer((_) async => doctorUser);
    when(() => api.get('/doctor/queue', query: any(named: 'query'))).thenAnswer((_) async => doctorQueueJson());
    await pumpEyadati(tester, auth: auth, api: api);

    await tester.tap(find.text('طبيب'));
    await settle(tester);
    await tester.enterText(find.byKey(const Key('phone')), '0590000003');
    await tester.enterText(find.byKey(const Key('password')), 'password');
    await tapKey(tester, 'loginButton');
    expect(find.byKey(const Key('nextButton')), findsOneWidget);
  });

  testWidgets('dashboard-only staff get a "use the web dashboard" page', (tester) async {
    final auth = MockAuthRepository();
    when(() => auth.login(any(), any())).thenAnswer((_) async => staffUser);
    await pumpEyadati(tester, auth: auth);
    await tester.tap(find.text('طبيب'));
    await settle(tester);
    await tester.enterText(find.byKey(const Key('phone')), '0590000001');
    await tester.enterText(find.byKey(const Key('password')), 'password');
    await tapKey(tester, 'loginButton');
    expect(find.textContaining('لوحة التحكم'), findsOneWidget);
  });
}
