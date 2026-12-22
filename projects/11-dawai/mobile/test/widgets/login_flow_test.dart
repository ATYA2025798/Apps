import 'package:dawai/core/network/api_exception.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';

import '../support/test_app.dart';

void main() {
  testWidgets('shows the Arabic RTL login screen when signed out', (tester) async {
    await pumpDawai(tester, auth: MockAuthRepository());
    expect(find.text('تسجيل الدخول'), findsWidgets);
    expect(find.text('دوائي'), findsWidgets);
    expect(Directionality.of(tester.element(find.byKey(const Key('phone')))), TextDirection.rtl);
  });

  testWidgets('switches to English LTR', (tester) async {
    await pumpDawai(tester, auth: MockAuthRepository(), locale: 'en');
    expect(find.text('Sign in'), findsWidgets);
    expect(Directionality.of(tester.element(find.byKey(const Key('phone')))), TextDirection.ltr);
  });

  testWidgets('validates the form before calling the API', (tester) async {
    final auth = MockAuthRepository();
    await pumpDawai(tester, auth: auth);
    await tester.tap(find.byKey(const Key('loginButton')));
    await settle(tester);
    expect(find.text('هذا الحقل مطلوب'), findsNWidgets(2));
    await tester.enterText(find.byKey(const Key('phone')), '12345');
    await tester.enterText(find.byKey(const Key('password')), 'x');
    await tester.tap(find.byKey(const Key('loginButton')));
    await settle(tester);
    expect(find.text('رقم الجوال يجب أن يكون 05XXXXXXXX أو +970…'), findsOneWidget);
    verifyNever(() => auth.login(any(), any()));
  });

  testWidgets('shows the server message on wrong credentials', (tester) async {
    final auth = MockAuthRepository();
    when(() => auth.login(any(), any())).thenThrow(
      ApiException(ApiErrorKind.validation, statusCode: 422, fieldErrors: {'phone': ['رقم الجوال أو كلمة المرور غير صحيحة.']}),
    );
    await pumpDawai(tester, auth: auth);
    await tester.enterText(find.byKey(const Key('phone')), '0590000003');
    await tester.enterText(find.byKey(const Key('password')), 'wrong');
    await tester.tap(find.byKey(const Key('loginButton')));
    await settle(tester);
    expect(find.text('رقم الجوال أو كلمة المرور غير صحيحة.'), findsOneWidget);
  });

  testWidgets('a pharmacist lands on the dispensing screen with the local catalogue', (tester) async {
    final auth = MockAuthRepository();
    when(() => auth.login(any(), any())).thenAnswer((_) async => pharmacistUser);
    await pumpDawai(tester, auth: auth);
    await tester.enterText(find.byKey(const Key('phone')), '٠٥٩٠٠٠٠٠٠٣');
    await tester.enterText(find.byKey(const Key('password')), 'password');
    await tester.tap(find.byKey(const Key('loginButton')));
    await settle(tester);
    verify(() => auth.login('٠٥٩٠٠٠٠٠٠٣', 'password')).called(1);
    expect(find.byKey(const Key('med-1')), findsOneWidget);
    expect(find.text('الصرف'), findsWidgets);
    expect(find.text('التبادل'), findsOneWidget);
  });

  testWidgets('a patient lands on the search screen', (tester) async {
    await pumpDawai(tester, auth: MockAuthRepository(), restoredUser: patientUser);
    expect(find.text('وين ألاقيه؟'), findsOneWidget);
    expect(find.text('تنبيهاتي'), findsOneWidget);
    expect(find.text('الصرف'), findsNothing);
  });

  testWidgets('guest mode: search without an account; alerts ask to sign in', (tester) async {
    await pumpDawai(tester, auth: MockAuthRepository());
    await tester.tap(find.byKey(const Key('guestButton')));
    await settle(tester);
    expect(find.byKey(const Key('patientSearch')), findsOneWidget);
    await tester.tap(find.text('تنبيهاتي'));
    await settle(tester);
    expect(find.byKey(const Key('promptLogin')), findsOneWidget);
    await tester.tap(find.byKey(const Key('promptLogin')));
    await settle(tester);
    expect(find.byKey(const Key('loginButton')), findsOneWidget);
  });

  testWidgets('the admin account is sent to the dashboard', (tester) async {
    await pumpDawai(tester, auth: MockAuthRepository(), restoredUser: adminUser);
    expect(find.text('حساب مدير الشبكة يعمل من لوحة الإدارة على الويب.'), findsOneWidget);
  });
}
