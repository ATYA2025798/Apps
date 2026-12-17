import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';
import 'package:muwalledi/core/network/api_exception.dart';

import '../support/test_app.dart';

Map<String, dynamic> bill(String status) => {
  'id': 1,
  'number': 'B00012-S0001',
  'billing_type': 'metered',
  'consumption_kwh': 30,
  'amperes': null,
  'unit_price_minor': 2800,
  'amount_minor': 84000,
  'status': status,
  'due_date': '2026-12-14',
  'receipt_url': 'http://x/b.pdf',
  'period': {'id': 12, 'type': 'weekly', 'starts_on': '2026-12-05', 'ends_on': '2026-12-11'},
};

void main() {
  late MockApi api;

  setUp(() {
    api = MockApi();
    when(() => api.get('/me/account')).thenAnswer(
      (_) async => {
        'data': {
          'id': 1,
          'account_no': 'S0001',
          'name': 'مشترك تجريبي',
          'billing_type': 'metered',
          'status': 'active',
          'power_source': 'مولّد الشارع العام',
          'balance_minor': 54000,
          'last_bill': bill('partial'),
          'last_payment': {'amount_minor': 30000, 'paid_at': '2026-12-15T10:00:00Z', 'receipt_no': 'R26-000100'},
        },
      },
    );
    when(() => api.get('/me/bills')).thenAnswer(
      (_) async => {
        'data': [bill('partial'), bill('paid')],
      },
    );
    when(() => api.get('/me/readings')).thenAnswer(
      (_) async => {
        'data': [
          {
            'id': 1,
            'value': 1230,
            'consumption': 30,
            'flag': 'anomaly_high',
            'read_at': '2026-12-11T09:00:00Z',
            'photo_url': 'http://x/p.jpg',
          },
        ],
      },
    );
    when(() => api.get('/me/schedule')).thenAnswer(
      (_) async => {
        'data': {
          'power_source': 'مولّد الشارع العام',
          'schedules': [
            {
              'days': [0, 1, 2, 3, 4, 5, 6],
              'starts_at': '16:00',
              'ends_at': '23:59',
            },
          ],
          'announcements': [
            {
              'id': 1,
              'title': 'صيانة دورية',
              'body': 'توقف 3 ساعات',
              'type': 'planned_outage',
              'starts_at': '2026-12-19T14:00:00Z',
              'ends_at': '2026-12-19T17:00:00Z',
            },
          ],
        },
      },
    );
  });

  testWidgets('a subscriber sees his balance and last bill, then bills, readings and the schedule', (tester) async {
    await pumpApp(tester, auth: MockAuthRepository(), restoredUser: subscriberAppUser, api: api, seeded: false);
    expect(find.text('المستحق عليك'), findsOneWidget);
    expect(find.byKey(const Key('myBalance')), findsOneWidget);
    expect(find.text('540.00 ₪'), findsOneWidget);
    expect(find.text('مدفوعة جزئياً'), findsOneWidget);

    await tester.tap(find.text('فواتيري'));
    await settle(tester);
    expect(find.text('مدفوعة'), findsOneWidget);

    await tester.tap(find.text('قراءاتي'));
    await settle(tester);
    expect(find.textContaining('استهلاك مرتفع'), findsOneWidget);

    await tester.tap(find.text('الجدول'));
    await settle(tester);
    expect(find.text('كل يوم'), findsOneWidget);
    expect(find.text('صيانة دورية'), findsOneWidget);
  });

  testWidgets('shows an error with retry when offline', (tester) async {
    when(() => api.get('/me/account')).thenThrow(ApiException(ApiErrorKind.network));
    await pumpApp(tester, auth: MockAuthRepository(), restoredUser: subscriberAppUser, api: api, seeded: false);
    expect(find.text('لا يوجد اتصال بالخادم'), findsOneWidget);
    expect(find.text('إعادة المحاولة'), findsOneWidget);
  });
}
