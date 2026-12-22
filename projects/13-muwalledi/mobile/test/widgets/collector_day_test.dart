import 'package:drift/drift.dart' show Value;
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';
import 'package:muwalledi/core/db/app_database.dart';
import 'package:muwalledi/core/storage/prefs.dart';
import 'package:muwalledi/core/storage/secure_store.dart';
import 'package:muwalledi/features/auth/data/auth_repository.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../support/test_app.dart';

class MockSecure extends Mock implements SecureStore {}

Future<void> collect(WidgetTester tester, String amount) async {
  await tester.tap(find.byKey(const Key('sub-1')));
  await settle(tester);
  await tester.tap(find.byKey(const Key('collectPayment')));
  await settle(tester);
  await tester.enterText(find.byKey(const Key('amount')), amount);
  await tester.tap(find.byKey(const Key('confirmPayment')));
  await settle(tester);
}

/// Situations met while living a collector's day (2026-12-22).
void main() {
  testWidgets('an amount above the balance asks first; editing records nothing', (tester) async {
    final db = await pumpApp(tester, auth: MockAuthRepository(), restoredUser: collectorUser);
    await collect(tester, '1200'); // owes 120
    expect(find.textContaining('1,080.00'), findsOneWidget);
    await tester.tap(find.byKey(const Key('payExtraEdit')));
    await settle(tester);
    expect(await db.select(db.outbox).get(), isEmpty);

    await tester.tap(find.byKey(const Key('confirmPayment')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('payExtraYes')));
    await settle(tester);
    expect((await db.select(db.outbox).get()).single.amountMinor, 120000);
  });

  testWidgets('signing out with unsent work warns, and staying keeps everything', (tester) async {
    final auth = MockAuthRepository();
    when(auth.logout).thenAnswer((_) async {});
    final db = await pumpApp(tester, auth: auth, restoredUser: collectorUser, online: false);
    await collect(tester, '50');
    await tester.tap(find.text('المزيد'));
    await settle(tester);

    await tester.tap(find.byKey(const Key('logout')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('stay')));
    await settle(tester);
    verifyNever(auth.logout);
    expect(await db.unsentCount(), 1);

    await tester.tap(find.byKey(const Key('logout')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('logoutAnyway')));
    await settle(tester);
    verify(auth.logout).called(1);
  });

  testWidgets('the order card shows the balance of now and opens the subscriber', (tester) async {
    final db = await pumpApp(tester, auth: MockAuthRepository(), restoredUser: collectorUser);
    await db.replacePendingOrders([
      OrdersCompanion.insert(
        id: const Value(7),
        type: 'disconnect',
        status: 'pending',
        subscriberId: 3,
        subscriberName: 'وسيم الحداد',
        accountNo: 'S0003',
        reason: const Value('رصيد مدين 900.00 ₪'),
      ),
    ]);
    await tester.tap(find.text('الأوامر'));
    await settle(tester);
    expect(find.text('الرصيد الآن'), findsOneWidget);
    expect(find.textContaining('450.00'), findsOneWidget);
    await tester.tap(find.byKey(const Key('order-sub-7')));
    await settle(tester);
    expect(find.byKey(const Key('collectPayment')), findsOneWidget);
  });

  testWidgets('a closed day says what was handed over, and the difference counts other devices too', (tester) async {
    final api = MockApi();
    when(() => api.get('/collector/session')).thenAnswer(
      (_) async => {
        'data': {
          'collected_cash_minor': 8000,
          'session': {'handed_over_minor': 5000, 'difference_minor': -3000, 'confirmed': false},
        },
      },
    );
    await pumpApp(tester, auth: MockAuthRepository(), restoredUser: collectorUser, api: api);
    await collect(tester, '20'); // still on this phone only: 80 + 20 = 100
    await tester.tap(find.text('اليوم'));
    await settle(tester);
    expect(find.byKey(const Key('dayClosedState')), findsOneWidget);
    await tester.enterText(find.byKey(const Key('handedOver')), '90');
    await settle(tester);
    expect(find.text('الفرق: -10.00 ₪'), findsOneWidget);
  });

  testWidgets('a payment cancelled by the owner is marked and no longer counted', (tester) async {
    final api = MockApi();
    when(() => api.get('/collector/session')).thenAnswer(
      (_) async => {
        'data': {
          'collected_cash_minor': 0,
          'session': null,
          'reversed_receipts': ['R26-000009'],
        },
      },
    );
    final db = await pumpApp(tester, auth: MockAuthRepository(), restoredUser: collectorUser, api: api);
    await collect(tester, '20');
    await (db.update(db.localPayments)).write(const LocalPaymentsCompanion(receiptNo: Value('R26-000009')));
    await tester.tap(find.text('اليوم'));
    await settle(tester);
    expect(find.textContaining('ملغاة من الإدارة'), findsOneWidget);
    expect(tester.widget<Text>(find.byKey(const Key('cashSum'))).data, contains('0.00'));
  });

  test("another collector cannot sign in over the first one's unsent work", () async {
    SharedPreferences.setMockInitialValues({'user': '{"id":3,"name":"محصّل الشرقي","phone":"0590000003","role":"collector"}'});
    final prefs = await Prefs.load();
    final api = MockApi();
    final secure = MockSecure();
    when(() => secure.saveToken(any())).thenAnswer((_) async {});
    when(() => api.post('/auth/login', data: any(named: 'data'))).thenAnswer(
      (_) async => {
        'token': 't',
        'user': {'id': 4, 'name': 'محصّل الغربي', 'phone': '0590000004', 'role': 'collector'},
      },
    );
    var unsent = 2;
    var wiped = 0;
    final repo = AuthRepository(api, secure, prefs, onLogout: () async => wiped++, unsentCount: () async => unsent);

    await expectLater(repo.login('0590000004', 'x'), throwsA(isA<OtherUserUnsentException>().having((e) => e.count, 'count', 2)));
    verifyNever(() => secure.saveToken(any()));
    expect(wiped, 0);

    unsent = 0; // the first one came back and synced
    expect((await repo.login('0590000004', 'x')).id, 4);
    expect(wiped, 1);
  });
}
