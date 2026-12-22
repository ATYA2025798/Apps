import 'package:eyadati/core/network/api_exception.dart';
import 'package:eyadati/core/widgets/hall_scene.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';

import '../support/test_app.dart';

void main() {
  testWidgets('my turn: big number, current, people before me, ETA and the "3 before you" alert', (tester) async {
    final api = MockApi();
    when(() => api.get('/me/queue', query: any(named: 'query'))).thenAnswer((_) async => myQueueJson(ahead: 2));
    await pumpEyadati(tester, auth: MockAuthRepository(), restoredUser: patientUser, api: api);

    expect(find.byKey(const Key('myNumber')), findsOneWidget);
    expect(find.text('10'), findsOneWidget);
    expect(find.text('7'), findsOneWidget); // now serving
    expect(find.text('24 دقيقة'), findsOneWidget);
    expect(find.textContaining('اقترب دورك'), findsOneWidget);
    // The people before me, then my own numbered chair.
    expect(tester.widget<HallScene>(find.byType(HallScene)).seats, [(number: null), (number: null), (number: 10)]);
  });

  testWidgets('my turn: no alert with many people ahead; "your turn" when called', (tester) async {
    final api = MockApi();
    var called = false;
    when(() => api.get('/me/queue', query: any(named: 'query')))
        .thenAnswer((_) async => called ? myQueueJson(status: 'called', ahead: null, current: 10) : myQueueJson(ahead: 6));
    await pumpEyadati(tester, auth: MockAuthRepository(), restoredUser: patientUser, api: api);
    expect(find.textContaining('اقترب دورك'), findsNothing);

    called = true;
    await tester.drag(find.byType(ListView).first, const Offset(0, 300));
    await settle(tester, 30);
    expect(find.textContaining('جاء دورك'), findsOneWidget);
  });

  testWidgets('my turn: waiting for check-in and empty states', (tester) async {
    final api = MockApi();
    when(() => api.get('/me/queue', query: any(named: 'query'))).thenAnswer(
      (_) async => {
        'date': '2026-12-19',
        'tickets': <Map<String, dynamic>>[],
        'awaiting_check_in': [
          {
            'id': 1,
            'time': '10:30',
            'doctor': {'id': 1, 'name': 'د. ريم'},
          },
        ],
      },
    );
    await pumpEyadati(tester, auth: MockAuthRepository(), restoredUser: patientUser, api: api);
    expect(find.textContaining('سجّل حضورك عند الاستقبال'), findsOneWidget);
  });

  testWidgets('my turn: a skipped patient is told what happened, not "you have no turn"', (tester) async {
    final api = MockApi();
    when(() => api.get('/me/queue', query: any(named: 'query'))).thenAnswer((_) async => myQueueJson(status: 'skipped', ahead: null));
    await pumpEyadati(tester, auth: MockAuthRepository(), restoredUser: patientUser, api: api);
    expect(find.textContaining('نودي على رقمك 10'), findsOneWidget);
    expect(find.text('لا يوجد لديك دور اليوم.'), findsNothing);
  });

  testWidgets('my turn: network error shows retry', (tester) async {
    final api = MockApi();
    when(() => api.get('/me/queue', query: any(named: 'query'))).thenThrow(ApiException(ApiErrorKind.network));
    await pumpEyadati(tester, auth: MockAuthRepository(), restoredUser: patientUser, api: api);
    expect(find.text('إعادة المحاولة'), findsOneWidget);
  });

  testWidgets('book: doctor → slot → confirm sends one request with a client_uuid', (tester) async {
    final api = MockApi();
    when(() => api.get('/me/queue', query: any(named: 'query'))).thenAnswer((_) async => myQueueJson());
    when(() => api.get('/clinics', query: any(named: 'query'))).thenAnswer(
      (_) async => {
        'data': [
          {'id': 1, 'name': 'عيادة تجريبية', 'address': 'غزة'},
        ],
      },
    );
    when(() => api.get('/clinics/1/doctors', query: any(named: 'query'))).thenAnswer(
      (_) async => {
        'data': [
          {'id': 5, 'name': 'د. ريم النجار', 'specialty': 'أطفال', 'fee': 5000, 'currency': 'ILS', 'room': '2'},
        ],
      },
    );
    when(() => api.get('/doctors/5/slots', query: any(named: 'query'))).thenAnswer(
      (_) async => {
        'data': [
          {'time': '10:00', 'available': false},
          {'time': '10:20', 'available': true},
        ],
      },
    );
    when(() => api.post('/appointments', data: any(named: 'data'))).thenAnswer(
      (_) async => {
        'data': {
          'id': 77,
          'date': '2026-12-19',
          'time': '10:20',
          'status': 'booked',
          'doctor': {'name': 'د. ريم النجار'},
        },
      },
    );
    when(() => api.get('/appointments', query: any(named: 'query'))).thenAnswer((_) async => {'data': <dynamic>[]});
    await pumpEyadati(tester, auth: MockAuthRepository(), restoredUser: patientUser, api: api);

    await tester.tap(find.text('احجز'));
    await settle(tester);
    expect(find.text('د. ريم النجار'), findsOneWidget);
    expect(find.textContaining('50 ₪'), findsOneWidget);
    await tester.tap(find.text('د. ريم النجار'));
    await settle(tester);
    expect(find.byKey(const Key('slot-10:00')), findsNothing); // taken slots are hidden
    await tester.tap(find.byKey(const Key('slot-10:20')));
    await settle(tester);
    await tapKey(tester, 'confirmBooking');

    final captured = verify(() => api.post('/appointments', data: captureAny(named: 'data'))).captured.single as Map;
    expect(captured['doctor_id'], 5);
    expect(captured['time'], '10:20');
    expect((captured['client_uuid'] as String).length, 36);
    expect(find.textContaining('تم الحجز'), findsOneWidget);
  });

  testWidgets('my appointments: cancel a booked appointment', (tester) async {
    final api = MockApi();
    when(() => api.get('/me/queue', query: any(named: 'query'))).thenAnswer((_) async => myQueueJson());
    when(() => api.get('/appointments', query: any(named: 'query'))).thenAnswer(
      (_) async => {
        'data': [
          {
            'id': 3,
            'date': '2026-12-20',
            'time': '09:15',
            'status': 'booked',
            'status_label': 'محجوز',
            'can_cancel': true,
            'notice': 'الطبيب لن يداوم في يوم موعدك.',
            'clinic': {'name': 'عيادة تجريبية', 'phone': '0820000000'},
            'doctor': {'name': 'د. سامي الحلبي'},
          },
        ],
      },
    );
    when(() => api.delete('/appointments/3')).thenAnswer(
      (_) async => {
        'data': {
          'id': 3,
          'date': '2026-12-20',
          'time': '09:15',
          'status': 'cancelled',
          'doctor': {'name': 'د. سامي الحلبي'},
        },
      },
    );
    await pumpEyadati(tester, auth: MockAuthRepository(), restoredUser: patientUser, api: api);
    await tester.tap(find.text('مواعيدي'));
    await settle(tester);
    expect(find.text('محجوز'), findsOneWidget);
    expect(find.text('الطبيب لن يداوم في يوم موعدك.'), findsOneWidget);
    expect(find.byTooltip('اتصل بالعيادة'), findsOneWidget);
    await tester.tap(find.text('إلغاء الموعد'));
    await settle(tester);
    await tester.tap(find.widgetWithText(FilledButton, 'إلغاء الموعد'));
    await settle(tester);
    verify(() => api.delete('/appointments/3')).called(1);
    expect(find.text('أُلغي الموعد'), findsOneWidget);
  });
}
