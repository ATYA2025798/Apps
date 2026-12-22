import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:liyaqa/core/l10n/app_localizations.dart';
import 'package:liyaqa/core/network/api_exception.dart';
import 'package:liyaqa/core/theme/app_theme.dart';
import 'package:liyaqa/features/trainer/presentation/plan_editor_screen.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';

import '../support/test_app.dart';

Map<String, dynamic> trainee(int id, String name) => {
  'id': id,
  'membership_no': '${1000 + id}',
  'name': name,
  'gender': 'male',
  'section': 'قسم الرجال',
  'photo_url': null,
  'subscription': {'status': 'active'},
  'last_measurement': {'weight_kg': 82.5, 'measured_on': '2026-12-01'},
  'has_plan': true,
};

void main() {
  late MockTrainerRepository repo;

  setUp(() {
    repo = MockTrainerRepository();
    when(() => repo.members()).thenAnswer((_) async => [trainee(1, 'سامي الحلبي'), trainee(2, 'كريم الزين')]);
    when(() => repo.member(1)).thenAnswer(
      (_) async => {
        ...trainee(1, 'سامي الحلبي'),
        'health_notes': 'إصابة سابقة في الركبة',
        'measurements': [
          {'measured_on': '2026-11-01', 'weight_kg': 85.0, 'body_fat_pct': 24.0},
          {'measured_on': '2026-12-01', 'weight_kg': 82.5, 'body_fat_pct': 22.5},
        ],
        'workout_plan': {
          'title': 'برنامج 3 أيام',
          'days': [
            {
              'name': 'اليوم 1',
              'exercises': [
                {'name': 'سكوات', 'sets': 4, 'reps': '8', 'rest_sec': 90},
              ],
            },
          ],
        },
      },
    );
  });

  testWidgets('lists only the trainees returned for me and opens one with health notes and plan', (tester) async {
    await pumpLiyaqa(tester, auth: MockAuthRepository(), restoredUser: trainerUser, trainerRepo: repo);
    expect(find.text('سامي الحلبي'), findsOneWidget);
    expect(find.text('كريم الزين'), findsOneWidget);
    await tester.tap(find.byKey(const Key('trainee-1')));
    await settle(tester);
    expect(find.text('إصابة سابقة في الركبة'), findsOneWidget);
    await tester.scrollUntilVisible(find.text('سكوات'), 300, scrollable: find.byType(Scrollable).first);
    expect(find.text('سكوات'), findsOneWidget);
  });

  testWidgets('the measurement form validates ranges before calling the API', (tester) async {
    when(() => repo.addMeasurement(any(), any())).thenAnswer((_) async => {'id': 5});
    await pumpLiyaqa(tester, auth: MockAuthRepository(), restoredUser: trainerUser, trainerRepo: repo);
    await tester.tap(find.byKey(const Key('trainee-1')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('addMeasurement')));
    await settle(tester);

    await tester.tap(find.byKey(const Key('saveMeasurement')));
    await settle(tester);
    expect(find.text('هذا الحقل مطلوب'), findsOneWidget);
    await tester.enterText(find.byKey(const Key('weight')), '5');
    await tester.tap(find.byKey(const Key('saveMeasurement')));
    await settle(tester);
    expect(find.text('رقم غير صالح'), findsOneWidget);
    verifyNever(() => repo.addMeasurement(any(), any()));

    await tester.enterText(find.byKey(const Key('weight')), '81,4');
    await tester.enterText(find.byKey(const Key('fat')), '21.5');
    await tester.tap(find.byKey(const Key('saveMeasurement')));
    await settle(tester);
    final sent = verify(() => repo.addMeasurement(1, captureAny())).captured.single as Map;
    expect(sent['weight_kg'], 81.4);
    expect(sent['body_fat_pct'], 21.5);
    expect(sent['client_uuid'], isNotEmpty);
  });

  testWidgets('a measurement typed with Arabic digits, sent twice after a lost answer, is one measurement', (tester) async {
    tallPhone(tester);
    when(() => repo.addMeasurement(any(), any())).thenThrow(ApiException(ApiErrorKind.network));
    await pumpLiyaqa(tester, auth: MockAuthRepository(), restoredUser: trainerUser, trainerRepo: repo);
    await tester.tap(find.byKey(const Key('trainee-1')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('addMeasurement')));
    await settle(tester);
    await tester.enterText(find.byKey(const Key('weight')), '٨١٫٥');
    for (var i = 0; i < 2; i++) {
      await tester.tap(find.byKey(const Key('saveMeasurement')));
      await settle(tester);
    }
    final sent = verify(() => repo.addMeasurement(1, captureAny())).captured.cast<Map>();
    expect(sent, hasLength(2));
    expect(sent.first['weight_kg'], 81.5);
    expect(sent.first['client_uuid'], sent.last['client_uuid']);
  });

  testWidgets('attendance follows the list: a cancelled booking is not sent, nobody is absent before he is marked', (tester) async {
    Map<String, dynamic> booking(int id, String status, {bool marked = false}) => {
      'id': id,
      'status': status,
      'marked': marked,
      'member': {'id': id, 'name': 'عضو $id'},
    };
    var bookings = [booking(1, 'booked'), booking(2, 'booked')];
    when(() => repo.sessions(any())).thenAnswer(
      (_) async => [
        {
          'id': 9,
          'class': {'name': 'كروس فت'},
          'local_time': '18:00',
          'booked': 2,
          'capacity': 10,
          'bookings': bookings,
        },
      ],
    );
    when(() => repo.markAttendance(any(), any())).thenAnswer((_) async => []);
    await pumpLiyaqa(tester, auth: MockAuthRepository(), restoredUser: trainerUser, trainerRepo: repo);
    await tester.tap(find.text('حصصي'));
    await settle(tester);
    expect(find.text('لم يُسجَّل بعد'), findsNWidgets(2));

    // The class started: the server closed the bookings by itself; 1 had cancelled, 3 booked at the last minute.
    bookings = [booking(2, 'no_show'), booking(3, 'no_show'), booking(4, 'no_show', marked: true)];
    await tester.drag(find.text('كروس فت'), const Offset(0, 400));
    await settle(tester);
    await tester.tap(find.byKey(const Key('saveAttendance-9')));
    await settle(tester);
    final marks = verify(() => repo.markAttendance(9, captureAny())).captured.single as Map<int, bool>;
    expect(marks, {2: true, 3: true, 4: false});
  });

  testWidgets('marks attendance for a session', (tester) async {
    when(() => repo.sessions(any())).thenAnswer(
      (_) async => [
        {
          'id': 9,
          'class': {'name': 'كروس فت'},
          'local_time': '18:00',
          'booked': 2,
          'capacity': 10,
          'bookings': [
            {
              'id': 1,
              'status': 'booked',
              'member': {'id': 1, 'name': 'سامي'},
            },
            {
              'id': 2,
              'status': 'booked',
              'member': {'id': 2, 'name': 'كريم'},
            },
          ],
        },
      ],
    );
    when(() => repo.markAttendance(any(), any())).thenAnswer((_) async => []);
    await pumpLiyaqa(tester, auth: MockAuthRepository(), restoredUser: trainerUser, trainerRepo: repo);
    await tester.tap(find.text('حصصي'));
    await settle(tester);
    await tester.tap(find.byKey(const Key('attend-2')));
    await settle(tester);
    await tester.tap(find.byKey(const Key('saveAttendance-9')));
    await settle(tester);
    final marks = verify(() => repo.markAttendance(9, captureAny())).captured.single as Map<int, bool>;
    expect(marks, {1: true, 2: false});
  });

  testWidgets('plan editor: the reps field shows rep ranges in full on a narrow phone', (tester) async {
    tester.view.physicalSize = const Size(360, 740);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.reset);
    await tester.pumpWidget(
      ProviderScope(
        child: MaterialApp(
          theme: AppTheme.light(),
          locale: const Locale('ar'),
          supportedLocales: AppLocalizations.supportedLocales,
          localizationsDelegates: AppLocalizations.localizationsDelegates,
          home: const PlanEditorScreen(
            memberId: 1,
            initial: {
              'title': 'برنامج',
              'days': [
                {
                  'name': 'اليوم 1',
                  'exercises': [
                    {'name': 'ضغط صدر بالبار المستوي', 'sets': 4, 'reps': '12-15'},
                  ],
                },
              ],
            },
          ),
        ),
      ),
    );
    await tester.pumpAndSettle();
    final field = find.descendant(of: find.byKey(const Key('reps-0-0')), matching: find.byType(EditableText));
    final editable = tester.widget<EditableText>(field);
    expect(editable.controller.text, '12-15');
    final painter = TextPainter(
      text: TextSpan(text: '12-15', style: editable.style),
      textDirection: TextDirection.ltr,
      textScaler: editable.textScaler ?? TextScaler.noScaling,
    )..layout();
    // The visible text box must be wider than the value, i.e. nothing is cut off or scrolled away.
    expect(tester.getSize(field).width, greaterThan(painter.width));
    painter.dispose();
  });
}
