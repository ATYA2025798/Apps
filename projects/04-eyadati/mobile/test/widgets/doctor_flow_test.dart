import 'package:eyadati/core/network/api_exception.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';

import '../support/test_app.dart';

void main() {
  testWidgets('the big Next button calls the next patient, then start / no-show appear', (tester) async {
    final api = MockApi();
    when(() => api.get('/doctor/queue', query: any(named: 'query'))).thenAnswer(
      (_) async => doctorQueueJson(
        waiting: [
          {'id': 21, 'number': 4, 'kind': 'appointment', 'patient_name': 'سعيد', 'appointment_time': '09:30'},
          {'id': 22, 'number': 5, 'kind': 'walk_in', 'patient_name': null},
        ],
      ),
    );
    when(() => api.post('/doctor/queue/next')).thenAnswer(
      (_) async => doctorQueueJson(
        current: {'id': 21, 'number': 4, 'kind': 'appointment', 'status': 'called', 'patient_name': 'سعيد'},
        waiting: [
          {'id': 22, 'number': 5, 'kind': 'walk_in'},
        ],
      ),
    );
    when(() => api.post('/doctor/queue/tickets/21/start')).thenAnswer(
      (_) async => doctorQueueJson(current: {'id': 21, 'number': 4, 'kind': 'appointment', 'status': 'serving', 'patient_name': 'سعيد'}),
    );
    await pumpEyadati(tester, auth: MockAuthRepository(), restoredUser: doctorUser, api: api);

    expect(find.text('بالانتظار (2)'), findsOneWidget);
    expect(find.text('موعد 09:30'), findsOneWidget);
    await tapKey(tester, 'nextButton');
    expect(tester.widget<Text>(find.byKey(const Key('currentNumber'))).data, '4');
    expect(find.byKey(const Key('startButton')), findsOneWidget);
    expect(find.byKey(const Key('noShowButton')), findsOneWidget);

    await tapKey(tester, 'startButton');
    expect(find.text('في الكشف'), findsOneWidget);
    expect(find.byKey(const Key('nextButton')), findsOneWidget);
  });

  testWidgets('before a break the doctor ends the visit without calling anyone, and brings back a skipped patient', (tester) async {
    final api = MockApi();
    when(() => api.get('/doctor/queue', query: any(named: 'query'))).thenAnswer(
      (_) async => {
        ...doctorQueueJson(current: {'id': 21, 'number': 4, 'kind': 'appointment', 'status': 'serving', 'patient_name': 'سعيد'}),
        'skipped': [
          {'id': 20, 'number': 3, 'kind': 'walk_in', 'patient_name': 'هدى'},
        ],
      },
    );
    when(() => api.post('/doctor/queue/tickets/20/restore')).thenAnswer(
      (_) async => doctorQueueJson(
        current: {'id': 21, 'number': 4, 'kind': 'appointment', 'status': 'serving', 'patient_name': 'سعيد'},
        waiting: [
          {'id': 20, 'number': 3, 'kind': 'walk_in', 'patient_name': 'هدى'},
        ],
      ),
    );
    when(() => api.post('/doctor/queue/tickets/21/finish')).thenAnswer((_) async => doctorQueueJson());
    await pumpEyadati(tester, auth: MockAuthRepository(), restoredUser: doctorUser, api: api);

    await tester.scrollUntilVisible(find.byKey(const Key('restore-20')), 200, scrollable: find.byType(Scrollable).first);
    await tapKey(tester, 'restore-20');
    expect(find.text('بالانتظار (1)'), findsOneWidget);
    expect(find.byKey(const Key('restore-20')), findsNothing);

    await tapKey(tester, 'finishButton');
    verify(() => api.post('/doctor/queue/tickets/21/finish')).called(1);
    verifyNever(() => api.post('/doctor/queue/next'));
    expect(find.byKey(const Key('finishButton')), findsNothing);
  });

  testWidgets('a refused Next shows the server message', (tester) async {
    final api = MockApi();
    when(() => api.get('/doctor/queue', query: any(named: 'query'))).thenAnswer((_) async => doctorQueueJson());
    when(() => api.post('/doctor/queue/next'))
        .thenThrow(ApiException(ApiErrorKind.validation, statusCode: 422, message: 'يوجد مريض منادى لم يدخل بعد.'));
    await pumpEyadati(tester, auth: MockAuthRepository(), restoredUser: doctorUser, api: api);
    expect(find.text('لا أحد بالانتظار'), findsOneWidget);
    await tapKey(tester, 'nextButton');
    expect(find.text('يوجد مريض منادى لم يدخل بعد.'), findsOneWidget);
  });
}
