import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';

import '../support/test_app.dart';

void main() {
  MockApi api() {
    final a = MockApi();
    when(() => a.get('/medicines/search', query: any(named: 'query'))).thenAnswer((_) async => {
      'data': [
        {'id': 5, 'name_ar': 'سيفاليكس', 'name_en': 'Sifalex', 'strength': '500 mg', 'form': 'tablet', 'form_label': 'أقراص', 'active_ingredient': {'id': 1, 'name': 'Paracetamol', 'name_ar': 'باراسيتامول'}, 'pharmacies_count': 2},
        {'id': 6, 'name_ar': 'باراتيك', 'name_en': 'Paratek', 'strength': '500 mg', 'form': 'tablet', 'form_label': 'أقراص', 'active_ingredient': {'id': 1}, 'pharmacies_count': 0},
      ],
    });
    when(() => a.get('/medicines/5/availability', query: any(named: 'query'))).thenAnswer((_) async => {
      'medicine': {'id': 5, 'name_ar': 'سيفاليكس', 'name_en': 'Sifalex', 'strength': '500 mg', 'form': 'tablet', 'form_label': 'أقراص', 'active_ingredient': {'id': 1, 'name_ar': 'باراسيتامول'}},
      'data': [
        {'id': 1, 'name': 'صيدلية النور', 'district': 'حي الندى', 'availability': 'available', 'phone': '082860000', 'lat': 31.52, 'lng': 34.44},
        {'id': 2, 'name': 'صيدلية البلسم', 'district': 'حي السنابل', 'availability': 'limited'},
      ],
      'found': true,
    });
    when(() => a.get('/medicines/5/alternatives')).thenAnswer((_) async => {
      'data': [
        {'id': 6, 'name_ar': 'باراتيك', 'name_en': 'Paratek', 'strength': '500 mg', 'form': 'syrup', 'form_label': 'شراب', 'same_form': false, 'pharmacies_count': 1},
      ],
    });
    return a;
  }

  testWidgets('search → pharmacies with an indicator only → alternatives', (tester) async {
    await pumpDawai(tester, auth: MockAuthRepository(), restoredUser: patientUser, api: api());
    await tester.enterText(find.byKey(const Key('patientSearch')), 'سيفا');
    await settle(tester);
    expect(find.text('في صيدليتين'), findsOneWidget);
    expect(find.text('غير متوفر'), findsOneWidget);

    await tester.tap(find.byKey(const Key('hit-5')));
    await settle(tester);
    expect(find.text('صيدلية النور'), findsOneWidget);
    expect(find.text('متوفر'), findsOneWidget);
    expect(find.text('كمية محدودة'), findsOneWidget);
    expect(find.text('نعرض مؤشر التوفر فقط، لا الكميات ولا الأسعار.'), findsOneWidget);
    expect(find.byKey(const Key('alt-6')), findsOneWidget);
    expect(find.textContaining('شكل مختلف'), findsOneWidget);
  });

  testWidgets('not available → notify me creates an alert', (tester) async {
    final a = api();
    when(() => a.get('/medicines/5/availability', query: any(named: 'query'))).thenAnswer((_) async => {
      'medicine': {'id': 5, 'name_ar': 'سيفاليكس', 'name_en': 'Sifalex', 'strength': '500 mg', 'form': 'tablet', 'active_ingredient': {'id': 1}},
      'data': [],
      'found': false,
    });
    when(() => a.get('/medicines/5/alternatives')).thenAnswer((_) async => {'data': []});
    when(() => a.post('/availability-alerts', data: any(named: 'data'))).thenAnswer((_) async => {
      'data': {'id': 9, 'active': true, 'medicine': {'id': 5, 'name': 'سيفاليكس 500 mg'}},
    });
    when(() => a.get('/availability-alerts')).thenAnswer((_) async => {'data': []});
    await pumpDawai(tester, auth: MockAuthRepository(), restoredUser: patientUser, api: a);
    await tester.enterText(find.byKey(const Key('patientSearch')), 'سيفا');
    await settle(tester);
    await tester.tap(find.byKey(const Key('hit-5')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('notifyMe')));
    await settle(tester);
    verify(() => a.post('/availability-alerts', data: {'medicine_id': 5})).called(1);
    expect(find.text('سننبّهك عند توفره قريباً منك'), findsOneWidget);
  });

  testWidgets('my alerts list', (tester) async {
    final a = api();
    when(() => a.get('/availability-alerts')).thenAnswer((_) async => {
      'data': [
        {'id': 1, 'active': true, 'medicine': {'id': 5, 'name': 'سيفاليكس 500 mg'}, 'district': 'حي الندى'},
        {'id': 2, 'active': false, 'medicine': {'id': 6, 'name': 'باراتيك 500 mg'}, 'notified_pharmacy': {'id': 1, 'name': 'صيدلية النور', 'phone': '082860000'}},
      ],
    });
    await pumpDawai(tester, auth: MockAuthRepository(), restoredUser: patientUser, api: a);
    await tester.tap(find.text('تنبيهاتي'));
    await settle(tester);
    expect(find.textContaining('سيفاليكس'), findsOneWidget);
    expect(find.text('توفر في صيدلية النور'), findsOneWidget);
  });
}
