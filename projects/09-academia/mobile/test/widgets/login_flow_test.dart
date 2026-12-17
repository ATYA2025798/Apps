import 'package:academia/core/network/api_exception.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';

import '../support/test_app.dart';

void main() {
  testWidgets('shows the Arabic RTL login screen when signed out', (tester) async {
    await pumpAcademia(tester, auth: MockAuthRepository());
    expect(find.text('تسجيل الدخول'), findsOneWidget);
    expect(Directionality.of(tester.element(find.byKey(const Key('phone')))), TextDirection.rtl);
  });

  testWidgets('switches to English LTR', (tester) async {
    await pumpAcademia(tester, auth: MockAuthRepository(), locale: 'en');
    expect(find.text('Sign in'), findsWidgets);
    expect(Directionality.of(tester.element(find.byKey(const Key('phone')))), TextDirection.ltr);
  });

  testWidgets('validates phone and password before calling the API', (tester) async {
    final auth = MockAuthRepository();
    await pumpAcademia(tester, auth: auth);
    await tapKey(tester, 'loginButton');
    expect(find.text('هذا الحقل مطلوب'), findsNWidgets(2));
    await tester.enterText(find.byKey(const Key('phone')), '12345');
    await tapKey(tester, 'loginButton');
    expect(find.text('أدخل رقماً بصيغة 05XXXXXXXX أو دولية +970…'), findsOneWidget);
    verifyNever(() => auth.login(any(), any()));
  });

  testWidgets('a student signs in (Arabic-Indic digits normalised) and lands on home with the scan button', (tester) async {
    final auth = MockAuthRepository();
    final api = MockApi();
    stubStudentApi(api);
    when(() => auth.login('0590000004', 'password')).thenAnswer((_) async => studentUser);
    await pumpAcademia(tester, auth: auth, api: api);

    await tester.enterText(find.byKey(const Key('phone')), '٠٥٩٠٠٠٠٠٠٤');
    await tester.enterText(find.byKey(const Key('password')), 'password');
    await tapKey(tester, 'loginButton');
    expect(find.byKey(const Key('scanButton')), findsOneWidget);
    expect(find.text('أهلاً طالب'), findsOneWidget);
  });

  testWidgets('a trainer signs in and lands on "my groups"', (tester) async {
    final auth = MockAuthRepository();
    final api = MockApi();
    when(() => auth.login('0590000003', 'password')).thenAnswer((_) async => trainerUser);
    when(() => api.get('/trainer/groups', query: any(named: 'query'))).thenAnswer((_) async => {'data': [groupJson()]});
    await pumpAcademia(tester, auth: auth, api: api);
    await tester.enterText(find.byKey(const Key('phone')), '0590000003');
    await tester.enterText(find.byKey(const Key('password')), 'password');
    await tapKey(tester, 'loginButton');
    expect(find.text('مجموعاتي'), findsOneWidget);
    expect(find.text('تطوير تطبيقات الجوال باستخدام Flutter'), findsOneWidget);
    expect(find.text('16 طالب'), findsOneWidget);
  });

  testWidgets('shows the server message on wrong credentials', (tester) async {
    final auth = MockAuthRepository();
    when(() => auth.login(any(), any())).thenThrow(
      ApiException(ApiErrorKind.validation, statusCode: 422, fieldErrors: {'phone': ['رقم الهاتف أو كلمة المرور غير صحيحة.']}),
    );
    await pumpAcademia(tester, auth: auth);
    await tester.enterText(find.byKey(const Key('phone')), '0590000004');
    await tester.enterText(find.byKey(const Key('password')), 'bad');
    await tapKey(tester, 'loginButton');
    expect(find.text('رقم الهاتف أو كلمة المرور غير صحيحة.'), findsOneWidget);
  });

  testWidgets('dashboard-only roles see the "use the web dashboard" page', (tester) async {
    await pumpAcademia(tester, auth: MockAuthRepository(), restoredUser: staffUser);
    expect(find.byIcon(Icons.desktop_windows_rounded), findsOneWidget);
  });
}
