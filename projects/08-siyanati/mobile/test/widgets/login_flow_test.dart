import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';
import 'package:siyanati/core/network/api_exception.dart';

import '../support/test_app.dart';

void main() {
  testWidgets('shows the Arabic RTL login screen when signed out', (tester) async {
    await pumpSiyanati(tester, auth: MockAuthRepository());
    expect(find.text('تسجيل الدخول'), findsOneWidget);
    expect(find.text('صيانتي'), findsOneWidget);
    expect(Directionality.of(tester.element(find.byKey(const Key('phone')))), TextDirection.rtl);
  });

  testWidgets('switches to English LTR', (tester) async {
    await pumpSiyanati(tester, auth: MockAuthRepository(), locale: 'en');
    expect(find.text('Sign in'), findsOneWidget);
    expect(Directionality.of(tester.element(find.byKey(const Key('phone')))), TextDirection.ltr);
  });

  testWidgets('validates phone and password before calling the API', (tester) async {
    final auth = MockAuthRepository();
    await pumpSiyanati(tester, auth: auth);
    await tapKey(tester, 'loginButton');
    expect(find.text('هذا الحقل مطلوب'), findsNWidgets(2));
    await tester.enterText(find.byKey(const Key('phone')), '12345');
    await tapKey(tester, 'loginButton');
    expect(find.text('رقم جوال غير صالح'), findsOneWidget);
    verifyNever(() => auth.login(any(), any()));
  });

  testWidgets('technician signs in (Arabic-Indic digits normalised) and lands on his tickets', (tester) async {
    final auth = MockAuthRepository();
    final api = MockApi();
    when(() => auth.login('0590000003', 'password')).thenAnswer((_) async => techUser);
    when(() => api.get('/tech/tickets', query: any(named: 'query'))).thenAnswer((_) async => listJson([ticketJson()]));
    await pumpSiyanati(tester, auth: auth, api: api);

    await tester.enterText(find.byKey(const Key('phone')), '٠٥٩٠٠٠٠٠٠٣');
    await tester.enterText(find.byKey(const Key('password')), 'password');
    await tapKey(tester, 'loginButton');
    expect(find.text('تذاكري'), findsWidgets);
    expect(find.text('S-2026-00011'), findsOneWidget);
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
    await pumpSiyanati(tester, auth: auth);
    await tester.enterText(find.byKey(const Key('phone')), '0590000003');
    await tester.enterText(find.byKey(const Key('password')), 'nope');
    await tapKey(tester, 'loginButton');
    expect(find.text('رقم الجوال أو كلمة المرور غير صحيحة.'), findsOneWidget);
  });

  testWidgets('front-desk accounts are sent to the web dashboard', (tester) async {
    await pumpSiyanati(tester, auth: MockAuthRepository(), restoredUser: receptionUser);
    expect(find.textContaining('لوحة التحكم'), findsOneWidget);
  });
}
