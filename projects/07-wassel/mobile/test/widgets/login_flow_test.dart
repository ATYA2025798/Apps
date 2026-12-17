import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';
import 'package:wassel/core/network/api_exception.dart';

import '../support/test_app.dart';

void main() {
  setUpAll(registerFallbacks);

  testWidgets('shows the Arabic RTL login screen when signed out', (tester) async {
    await pumpWassel(tester, auth: MockAuthRepository());
    expect(find.text('تسجيل الدخول'), findsWidgets);
    expect(Directionality.of(tester.element(find.byKey(const Key('phone')))), TextDirection.rtl);
  });

  testWidgets('switches to English LTR', (tester) async {
    await pumpWassel(tester, auth: MockAuthRepository(), locale: 'en');
    expect(find.text('Sign in'), findsWidgets);
    expect(Directionality.of(tester.element(find.byKey(const Key('phone')))), TextDirection.ltr);
  });

  testWidgets('validates the form before calling the API', (tester) async {
    final auth = MockAuthRepository();
    await pumpWassel(tester, auth: auth);
    await tester.tap(find.byKey(const Key('loginButton')));
    await settle(tester);
    expect(find.text('هذا الحقل مطلوب'), findsNWidgets(2));

    await tester.enterText(find.byKey(const Key('phone')), '12345');
    await tester.enterText(find.byKey(const Key('password')), 'x');
    await tester.tap(find.byKey(const Key('loginButton')));
    await settle(tester);
    expect(find.text('رقم جوال غير صالح'), findsOneWidget);
    verifyNever(() => auth.login(any(), any()));
  });

  testWidgets('shows the server message on wrong credentials', (tester) async {
    final auth = MockAuthRepository();
    when(() => auth.login(any(), any())).thenThrow(
      ApiException(
        ApiErrorKind.validation,
        statusCode: 422,
        fieldErrors: {
          'phone': ['رقم الجوال أو كلمة المرور غير صحيحة.'],
        },
      ),
    );
    await pumpWassel(tester, auth: auth);
    await tester.enterText(find.byKey(const Key('phone')), '0590000004');
    await tester.enterText(find.byKey(const Key('password')), 'wrong');
    await tester.tap(find.byKey(const Key('loginButton')));
    await settle(tester);
    expect(find.text('رقم الجوال أو كلمة المرور غير صحيحة.'), findsOneWidget);
  });

  testWidgets('a driver lands on "my orders"', (tester) async {
    final auth = MockAuthRepository();
    when(() => auth.login('0590000004', 'password')).thenAnswer((_) async => driverUser);
    await pumpWassel(tester, auth: auth);
    await tester.enterText(
      find.byKey(const Key('phone')),
      '٠٥٩٠٠٠٠٠٠٤'.replaceAll('٠', '0').replaceAll('٥', '5').replaceAll('٩', '9').replaceAll('٤', '4'),
    );
    await tester.enterText(find.byKey(const Key('password')), 'password');
    await tester.tap(find.byKey(const Key('loginButton')));
    await settle(tester);
    expect(find.text('أنا متاح'), findsOneWidget);
    expect(find.text('لا طلبات معك الآن\nعندما يعيّن لك الموزّع طلباً سيظهر هنا.'), findsOneWidget);
  });

  testWidgets('a merchant account is told to use the web dashboard', (tester) async {
    await pumpWassel(tester, auth: MockAuthRepository(), restoredUser: merchantUser);
    expect(find.textContaining('لوحة التحكم على الويب'), findsOneWidget);
  });
}
