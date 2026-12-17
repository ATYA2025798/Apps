import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';
import 'package:qr_flutter/qr_flutter.dart';

import '../support/test_app.dart';

Map<String, dynamic> membership({String status = 'active', int daysLeft = 12, String end = '2099-12-30'}) => {
  'card': {'id': 1, 'membership_no': '01001', 'name': 'يوسف النجار', 'qr_token': 'LYQ-TOKEN-1', 'photo_url': null},
  'subscription': {
    'id': 10,
    'plan': {'id': 1, 'name': 'شهري + 8 حصص'},
    'status': status,
    'start_date': '2026-12-01',
    'end_date': end,
    'days_left': daysLeft,
    'frozen_days_used': 2,
    'max_freeze_days': 7,
    'freezes': [],
    'class_credits': {'limit': 8, 'used': 3, 'remaining': 5},
    'currency': 'ILS',
    'due_minor': 12000,
    'balance_minor': 2000,
  },
  'upcoming': null,
  'door_now': {'result': 'allowed', 'reason': null, 'days_left': daysLeft},
};

Map<String, dynamic> session(int id, {int left = 4, Map<String, dynamic>? mine}) => {
  'id': id,
  'class': {'id': 1, 'name': 'كروس فت'},
  'trainer': 'كابتن سامي',
  'section': {'id': 1, 'name': 'قسم الرجال'},
  'local_date': '2026-12-20',
  'local_time': '18:00',
  'capacity': 10,
  'booked': 10 - left,
  'seats_left': left,
  'is_cancelled': false,
  'my_booking': mine,
};

void main() {
  late MockMemberRepository repo;

  setUp(() {
    repo = MockMemberRepository();
    when(() => repo.membership()).thenAnswer((_) async => (membership(), false));
  });

  testWidgets('my card shows a big QR, days left, credits and balance', (tester) async {
    await pumpLiyaqa(tester, auth: MockAuthRepository(), restoredUser: memberUser, memberRepo: repo);
    expect(find.byType(QrImageView), findsOneWidget);
    expect(find.text('متبقٍ 12 يوماً'), findsOneWidget);
    expect(find.textContaining('5 من 8'), findsOneWidget);
    expect(find.textContaining('20.00 ILS'), findsOneWidget);
    expect(find.text('ساري'), findsOneWidget);
  });

  testWidgets('my card words the end date by tense: valid until (future) vs ended on (past)', (tester) async {
    await pumpLiyaqa(tester, auth: MockAuthRepository(), restoredUser: memberUser, memberRepo: repo);
    expect(find.textContaining('ساري حتى'), findsOneWidget);
    expect(find.textContaining('انتهى في'), findsNothing);
  });

  testWidgets('an expired card says ended on, never valid until', (tester) async {
    when(() => repo.membership()).thenAnswer((_) async => (membership(status: 'expired', end: '2020-01-31'), false));
    await pumpLiyaqa(tester, auth: MockAuthRepository(), restoredUser: memberUser, memberRepo: repo);
    expect(find.textContaining('انتهى في'), findsOneWidget);
    expect(find.textContaining('ساري حتى'), findsNothing);
  });

  testWidgets('shows the cached card with an offline note', (tester) async {
    when(() => repo.membership()).thenAnswer((_) async => (membership(), true));
    await pumpLiyaqa(tester, auth: MockAuthRepository(), restoredUser: memberUser, memberRepo: repo);
    expect(find.text('غير متصل — تعرض آخر نسخة محفوظة'), findsOneWidget);
    expect(find.byType(QrImageView), findsOneWidget);
  });

  testWidgets('books a class and shows the server message when the class is refused', (tester) async {
    when(() => repo.classes(any(), any())).thenAnswer((_) async => [session(5), session(6, left: 0)]);
    when(() => repo.book(5)).thenAnswer((_) async => {'id': 1, 'status': 'booked'});
    await pumpLiyaqa(tester, auth: MockAuthRepository(), restoredUser: memberUser, memberRepo: repo);
    await tester.tap(find.text('الحصص'));
    await settle(tester);
    expect(find.text('مكتملة'), findsOneWidget);
    await tester.tap(find.byKey(const Key('book-5')));
    await settle(tester);
    verify(() => repo.book(5)).called(1);
    expect(find.text('تم الحجز'), findsOneWidget);
  });

  testWidgets('cancelling a booking says whether the credit came back', (tester) async {
    when(() => repo.classes(any(), any())).thenAnswer(
      (_) async => [
        session(5, mine: {'id': 77, 'status': 'booked', 'client_uuid': 'u'}),
      ],
    );
    when(() => repo.cancel(77)).thenAnswer((_) async => {'id': 77, 'status': 'cancelled', 'credit_refunded': false});
    await pumpLiyaqa(tester, auth: MockAuthRepository(), restoredUser: memberUser, memberRepo: repo);
    await tester.tap(find.text('الحصص'));
    await settle(tester);
    await tester.tap(find.byKey(const Key('cancel-5')));
    await settle(tester);
    expect(find.textContaining('لم يُعد الرصيد'), findsOneWidget);
  });
}
