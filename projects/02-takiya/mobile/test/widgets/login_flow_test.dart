import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';
import 'package:takiya/core/network/api_exception.dart';

import '../support/test_app.dart';

void main() {
  testWidgets('shows the Arabic RTL login screen when signed out', (tester) async {
    await pumpTakiya(tester, auth: MockAuthRepository());
    expect(find.text('تسجيل الدخول'), findsWidgets);
    expect(Directionality.of(tester.element(find.byKey(const Key('phone')))), TextDirection.rtl);
  });

  testWidgets('switches to English LTR', (tester) async {
    await pumpTakiya(tester, auth: MockAuthRepository(), locale: 'en');
    expect(find.text('Sign in'), findsWidgets);
    expect(Directionality.of(tester.element(find.byKey(const Key('phone')))), TextDirection.ltr);
  });

  testWidgets('validates the form before calling the API', (tester) async {
    final auth = MockAuthRepository();
    await pumpTakiya(tester, auth: auth);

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
    await pumpTakiya(tester, auth: auth);

    await tester.enterText(find.byKey(const Key('phone')), '0590000003');
    await tester.enterText(find.byKey(const Key('password')), 'wrong');
    await tester.tap(find.byKey(const Key('loginButton')));
    await settle(tester);
    expect(find.text('رقم الجوال أو كلمة المرور غير صحيحة.'), findsOneWidget);
  });

  testWidgets('a distributor without a chosen point lands on the point picker', (tester) async {
    final auth = MockAuthRepository();
    when(() => auth.login('0590000003', 'password')).thenAnswer((_) async => distributorUser);
    await pumpTakiya(tester, auth: auth);

    await tester.enterText(find.byKey(const Key('phone')), '0590000003');
    await tester.enterText(find.byKey(const Key('password')), 'password');
    await tester.tap(find.byKey(const Key('loginButton')));
    await settle(tester);

    expect(find.text('اختر نقطة التوزيع'), findsOneWidget);
  });

  testWidgets('dashboard-only staff get a "use the web dashboard" page', (tester) async {
    final auth = MockAuthRepository();
    when(() => auth.login(any(), any())).thenAnswer((_) async => const AppUserFixture().staff);
    await pumpTakiya(tester, auth: auth);
    await tester.enterText(find.byKey(const Key('phone')), '0590000001');
    await tester.enterText(find.byKey(const Key('password')), 'password');
    await tester.tap(find.byKey(const Key('loginButton')));
    await settle(tester);
    expect(find.textContaining('لوحة التحكم'), findsOneWidget);
  });
}
