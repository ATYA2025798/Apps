import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';
import 'package:halaqat/core/network/api_exception.dart';

import '../support/test_app.dart';

void main() {
  testWidgets('shows the Arabic RTL login screen when signed out', (tester) async {
    await pumpHalaqat(tester, auth: MockAuthRepository());
    expect(find.text('تسجيل الدخول'), findsWidgets);
    expect(Directionality.of(tester.element(find.byKey(const Key('phone')))), TextDirection.rtl);
  });

  testWidgets('switches to English LTR', (tester) async {
    await pumpHalaqat(tester, auth: MockAuthRepository(), locale: 'en');
    expect(find.text('Sign in'), findsWidgets);
    expect(Directionality.of(tester.element(find.byKey(const Key('phone')))), TextDirection.ltr);
  });

  testWidgets('validates the form before calling the API', (tester) async {
    final auth = MockAuthRepository();
    await pumpHalaqat(tester, auth: auth);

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
    await pumpHalaqat(tester, auth: auth);

    await tester.enterText(find.byKey(const Key('phone')), '0590000004');
    await tester.enterText(find.byKey(const Key('password')), 'wrong');
    await tester.tap(find.byKey(const Key('loginButton')));
    await settle(tester);
    expect(find.text('رقم الجوال أو كلمة المرور غير صحيحة.'), findsOneWidget);
  });

  testWidgets('a teacher lands on the circle screen', (tester) async {
    final auth = MockAuthRepository();
    final api = MockApi();
    when(() => api.get('/teacher/circle', query: any(named: 'query'))).thenAnswer((_) async => circleJson());
    when(() => auth.login('0590000004', 'password')).thenAnswer((_) async => teacherUser);
    await pumpHalaqat(tester, auth: auth, api: api);

    await tester.enterText(find.byKey(const Key('phone')), '0590000004');
    await tester.enterText(find.byKey(const Key('password')), 'password');
    await tester.tap(find.byKey(const Key('loginButton')));
    await settle(tester);

    expect(find.text('حلقة أبي بكر الصديق'), findsOneWidget);
    expect(find.text('محمد ياسين الشامي'), findsOneWidget);
  });

  testWidgets('dashboard-only staff get a "use the web dashboard" page', (tester) async {
    final auth = MockAuthRepository();
    when(() => auth.login(any(), any())).thenAnswer((_) async => staffUser);
    await pumpHalaqat(tester, auth: auth);
    await tester.enterText(find.byKey(const Key('phone')), '0590000001');
    await tester.enterText(find.byKey(const Key('password')), 'password');
    await tester.tap(find.byKey(const Key('loginButton')));
    await settle(tester);
    expect(find.textContaining('لوحة التحكم'), findsOneWidget);
  });
}
