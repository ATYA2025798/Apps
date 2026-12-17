import 'package:flutter_test/flutter_test.dart';
import 'package:mocktail/mocktail.dart';

import '../support/test_app.dart';

void main() {
  testWidgets('parent sees children, opens the map, wird and history tabs', (tester) async {
    final auth = MockAuthRepository();
    final api = MockApi();
    when(() => api.get('/parent/children', query: any(named: 'query'))).thenAnswer(
      (_) async => {
        'data': [
          {
            'id': 11,
            'name': 'محمد ياسين الشامي',
            'circle': {'id': 1, 'name': 'حلقة أبي بكر الصديق', 'teacher': 'الشيخ آدم'},
            'totals': {'memorized': 40, 'review_due': 18, 'weak': 2, 'none': 544},
          },
        ],
      },
    );
    when(() => api.get('/students/11', query: any(named: 'query'))).thenAnswer(
      (_) async => {
        'data': {'id': 11, 'name': 'محمد ياسين الشامي'},
      },
    );
    when(() => api.get('/students/11/mushaf-map', query: any(named: 'query'))).thenAnswer(
      (_) async => {
        'compact': compactMap(memorized: {for (var p = 545; p <= 584; p++) p}, due: {for (var p = 585; p <= 602; p++) p}, weak: {603, 604}),
      },
    );
    when(() => api.get('/students/11/review-today', query: any(named: 'query'))).thenAnswer(
      (_) async => {
        'date': '2026-12-17',
        'limit': 5,
        'due_total': 18,
        'pages': [
          for (final p in [585, 586, 587, 588, 589])
            {'page': p, 'status': 'review_due', 'due_on': '2026-12-15', 'last_grade': 4, 'label': 'x'},
        ],
        'ranges': [
          {'from': 585, 'to': 589, 'label': 'الأعلى 1 (585–589)'},
        ],
      },
    );
    when(() => api.get('/students/11/recitations', query: any(named: 'query'))).thenAnswer(
      (_) async => {
        'data': [
          {
            'id': 1,
            'type_label': 'حفظ جديد',
            'range_label': 'النبأ 1 – النبأ 30',
            'pages': {'from': 582, 'to': 582, 'count': 1},
            'grade': 5,
            'mistakes': 0,
            'note': null,
            'recited_on': '2026-12-16',
          },
        ],
      },
    );
    await pumpHalaqat(tester, auth: auth, restoredUser: parentUser, api: api);

    expect(find.text('أبنائي'), findsWidgets);
    expect(find.text('60 من 604 صفحة'), findsOneWidget);
    expect(find.text('18 مستحقة'), findsOneWidget);

    await tester.tap(find.text('محمد ياسين الشامي'));
    await settle(tester);
    expect(find.text('محفوظ: 40'), findsOneWidget);
    expect(find.text('تسميع'), findsNothing); // parents cannot record

    await tester.tap(find.text('ورد اليوم'));
    await settle(tester);
    expect(find.text('الأعلى 1 (585–589)'), findsOneWidget);
    expect(find.text('5 صفحات لليوم (المستحق كله 18)'), findsOneWidget);

    await tester.tap(find.text('السجل'));
    await settle(tester);
    expect(find.text('النبأ 1 – النبأ 30'), findsOneWidget);
  });
}
