import 'package:flutter_test/flutter_test.dart';

import '../support/test_app.dart';

void main() {
  final reports = [
    {
      'id': 1,
      'title': 'تقرير الأسبوع الماضي',
      'period_from': '2026-12-10',
      'period_to': '2026-12-16',
      'url': 'http://localhost/r/abc',
      'personal': false,
      'summary': {
        'portions_cooked': 4200,
        'portions_distributed': 3900,
        'households_served': 370,
        'batches': 7,
        'points': 3,
        'cost_per_portion_minor': 455,
      },
    },
  ];

  testWidgets('donor sees totals and reports, then the anonymous numbers of a report', (tester) async {
    await pumpTakiya(
      tester,
      auth: MockAuthRepository(),
      restoredUser: donorUser,
      donor: FakeDonorRepository(me: {'cash_total_ils_minor': 125000, 'donations_count': 4, 'funded_batches': 2}, items: reports),
    );
    expect(find.text('1250.00 ₪'), findsOneWidget);
    expect(find.text('تقرير الأسبوع الماضي'), findsOneWidget);

    await tester.tap(find.text('تقرير الأسبوع الماضي'));
    await settle(tester);
    expect(find.text('3900'), findsOneWidget);
    expect(find.text('370'), findsOneWidget);
    expect(find.text('4.55 ₪'), findsOneWidget);
  });

  testWidgets('donor with no reports sees an empty state', (tester) async {
    await pumpTakiya(
      tester,
      auth: MockAuthRepository(),
      restoredUser: donorUser,
      donor: FakeDonorRepository(me: {'cash_total_ils_minor': 0, 'donations_count': 0, 'funded_batches': 0}),
    );
    expect(find.text('لا توجد تقارير منشورة بعد'), findsOneWidget);
  });
}
