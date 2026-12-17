import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';
import 'package:nabd/core/network/api_exception.dart';

import '../support/test_app.dart';

void main() {
  testWidgets('shows the Arabic RTL login screen with the disclaimer', (tester) async {
    await pumpNabd(tester, auth: MockAuthRepository());
    expect(find.text('أرسل رمز التحقق'), findsOneWidget);
    expect(find.textContaining('القرار النهائي لبنك الدم'), findsOneWidget);
    expect(Directionality.of(tester.element(find.byKey(const Key('phone')))), TextDirection.rtl);
  });

  testWidgets('switches to English LTR', (tester) async {
    await pumpNabd(tester, auth: MockAuthRepository(), locale: 'en');
    expect(find.text('Send code'), findsOneWidget);
    expect(Directionality.of(tester.element(find.byKey(const Key('phone')))), TextDirection.ltr);
  });

  testWidgets('validates the phone before calling the API', (tester) async {
    final auth = MockAuthRepository();
    await pumpNabd(tester, auth: auth);
    await tapKey(tester, 'loginButton');
    expect(find.text('هذا الحقل مطلوب'), findsOneWidget);
    await tester.enterText(find.byKey(const Key('phone')), '12345');
    await tapKey(tester, 'loginButton');
    expect(find.text('رقم جوال غير صالح'), findsOneWidget);
    verifyNever(() => auth.requestOtp(any()));
  });

  testWidgets('a new donor verifies the code and is sent to registration', (tester) async {
    final auth = MockAuthRepository();
    when(() => auth.requestOtp('0599000002')).thenAnswer((_) async => '123456');
    when(() => auth.verifyOtp('0599000002', '123456')).thenAnswer((_) async => newDonorUser);
    await pumpNabd(tester, auth: auth);

    await tester.enterText(find.byKey(const Key('phone')), '٠٥٩٩٠٠٠٠٠٢'); // Arabic-Indic digits are normalised
    await tapKey(tester, 'loginButton');
    expect(find.byKey(const Key('demoCode')), findsOneWidget);

    await tester.enterText(find.byKey(const Key('code')), '12');
    await tapKey(tester, 'loginButton');
    expect(find.text('الرمز 6 أرقام'), findsOneWidget);

    await tester.enterText(find.byKey(const Key('code')), '123456');
    await tapKey(tester, 'loginButton');
    expect(find.text('أكمل ملفك'), findsOneWidget);
    expect(find.byKey(const Key('bt-AB-')), findsOneWidget);
  });

  testWidgets('a registered donor lands on the home screen', (tester) async {
    final auth = MockAuthRepository();
    when(() => auth.requestOtp(any())).thenAnswer((_) async => null);
    when(() => auth.verifyOtp(any(), any())).thenAnswer((_) async => donorUser);
    await pumpNabd(tester, auth: auth);
    await tester.enterText(find.byKey(const Key('phone')), '0599000001');
    await tapKey(tester, 'loginButton');
    expect(find.byKey(const Key('demoCode')), findsNothing);
    await tester.enterText(find.byKey(const Key('code')), '123456');
    await tapKey(tester, 'loginButton');
    expect(find.byKey(const Key('eligibilityCard')), findsOneWidget);
  });

  testWidgets('shows the server message on a wrong code', (tester) async {
    final auth = MockAuthRepository();
    when(() => auth.requestOtp(any())).thenAnswer((_) async => null);
    when(() => auth.verifyOtp(any(), any())).thenThrow(
      ApiException(
        ApiErrorKind.validation,
        statusCode: 422,
        fieldErrors: {
          'code': ['رمز التحقق غير صحيح أو منتهي.'],
        },
      ),
    );
    await pumpNabd(tester, auth: auth);
    await tester.enterText(find.byKey(const Key('phone')), '0599000001');
    await tapKey(tester, 'loginButton');
    await tester.enterText(find.byKey(const Key('code')), '000000');
    await tapKey(tester, 'loginButton');
    expect(find.text('رمز التحقق غير صحيح أو منتهي.'), findsOneWidget);
  });

  testWidgets('dashboard staff get a "use the web dashboard" page', (tester) async {
    await pumpNabd(tester, auth: MockAuthRepository(), restoredUser: staffUser);
    expect(find.textContaining('لوحة التحكم'), findsOneWidget);
  });
}
