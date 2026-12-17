import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';

import '../support/test_app.dart';

void main() {
  testWidgets('the cashier has no report tab (profit is owner-only)', (tester) async {
    await pumpDukkani(tester, auth: MockAuthRepository(), restoredUser: cashierUser);
    final bar = tester.widget<NavigationBar>(find.byType(NavigationBar));
    expect(bar.destinations, hasLength(4));
    expect(find.text('التقرير'), findsNothing);
  });

  testWidgets('the owner sees today\'s report from the API', (tester) async {
    final api = MockApi();
    when(() => api.get('/reports/daily', query: any(named: 'query'))).thenAnswer(
      (_) async => {
        'summary': {
          'sales_count': 43,
          'revenue_minor': 188730,
          'profit_minor': 43611,
          'cash_minor': 118605,
          'app_minor': 46145,
          'debt_minor': 23980,
          'debt_collected_minor': 58500,
        },
        'top_products': [
          {'name': 'حليب طازج', 'qty_milli': 12000, 'revenue_minor': 7800},
        ],
        'low_stock': [
          {'name': 'صابون', 'stock': '2.000', 'low_stock': '5.000'},
        ],
        'outstanding_debt_minor': 732225,
        'by_hour': List.filled(24, 0),
      },
    );
    await pumpDukkani(tester, auth: MockAuthRepository(), restoredUser: ownerUser, api: api);
    expect(tester.widget<NavigationBar>(find.byType(NavigationBar)).destinations, hasLength(5));
    await tester.tap(find.text('التقرير'));
    await settle(tester);
    expect(find.text('1,887.30 ₪'), findsOneWidget);
    expect(find.text('436.11 ₪'), findsOneWidget);
    expect(find.text('7,322.25 ₪'), findsOneWidget);
    expect(find.text('حليب طازج'), findsOneWidget);
  });

  testWidgets('works in dark mode and English without overflow', (tester) async {
    await pumpDukkani(tester, auth: MockAuthRepository(), restoredUser: ownerUser, locale: 'en', prefs: {'theme': 'dark'});
    expect(find.text('Sell'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });
}
