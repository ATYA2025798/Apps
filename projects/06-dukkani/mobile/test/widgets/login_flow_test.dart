import 'package:dukkani/core/network/api_exception.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';

import '../support/test_app.dart';

void main() {
  testWidgets('shows the Arabic RTL login screen when signed out', (tester) async {
    await pumpDukkani(tester, auth: MockAuthRepository());
    expect(find.text('تسجيل الدخول'), findsWidgets);
    expect(find.text('دكاني'), findsWidgets);
    expect(Directionality.of(tester.element(find.byKey(const Key('phone')))), TextDirection.rtl);
  });

  testWidgets('switches to English LTR', (tester) async {
    await pumpDukkani(tester, auth: MockAuthRepository(), locale: 'en');
    expect(find.text('Sign in'), findsWidgets);
    expect(Directionality.of(tester.element(find.byKey(const Key('phone')))), TextDirection.ltr);
  });

  testWidgets('validates the form before calling the API', (tester) async {
    final auth = MockAuthRepository();
    await pumpDukkani(tester, auth: auth);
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
    await pumpDukkani(tester, auth: auth);
    await tester.enterText(find.byKey(const Key('phone')), '0590000002');
    await tester.enterText(find.byKey(const Key('password')), 'wrong');
    await tester.tap(find.byKey(const Key('loginButton')));
    await settle(tester);
    expect(find.text('رقم الجوال أو كلمة المرور غير صحيحة.'), findsOneWidget);
  });

  testWidgets('a cashier lands on the till; Arabic-Indic digits in the phone are accepted', (tester) async {
    final auth = MockAuthRepository();
    when(() => auth.login(any(), any())).thenAnswer((_) async => cashierUser);
    await pumpDukkani(tester, auth: auth);
    await tester.enterText(find.byKey(const Key('phone')), '٠٥٩٠٠٠٠٠٠٢');
    await tester.enterText(find.byKey(const Key('password')), 'password');
    await tester.tap(find.byKey(const Key('loginButton')));
    await settle(tester);
    verify(() => auth.login('٠٥٩٠٠٠٠٠٠٢', 'password')).called(1);
    expect(find.text('بقالة الحارة'), findsOneWidget);
    expect(find.byKey(const Key('product-1')), findsOneWidget);
  });
}
