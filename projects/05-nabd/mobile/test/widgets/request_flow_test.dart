import 'dart:async';

import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';
import 'package:nabd/features/donor/data/models.dart';

import '../support/test_app.dart';

void main() {
  Future<MockDonorRepository> openDetail(WidgetTester tester, {required BloodRequestItem first, List<Uri>? launched, Stream<void> ticks = const Stream<void>.empty()}) async {
    tester.view.physicalSize = const Size(1080, 2400);
    tester.view.devicePixelRatio = 2.5;
    addTearDown(tester.view.reset);
    final repo = donorRepo();
    when(() => repo.request(11)).thenAnswer((_) async => first);
    await pumpNabd(tester, auth: MockAuthRepository(), restoredUser: donorUser, repo: repo, launched: launched, ticks: ticks);
    await tester.tap(find.text('الطلبات'));
    await settle(tester);
    await tapKey(tester, 'request-11');
    return repo;
  }

  testWidgets('accepting a request shows the next steps', (tester) async {
    var answered = false;
    final repo = await openDetail(tester, first: request());
    when(() => repo.request(11)).thenAnswer((_) async => answered ? request(myResponse: 'accepted') : request());
    when(() => repo.respond(11, 'accept')).thenAnswer((_) async => answered = true);

    expect(find.byKey(const Key('unitsLeft')), findsOneWidget);
    await tapKey(tester, 'accept');
    verify(() => repo.respond(11, 'accept')).called(1);
    expect(find.textContaining('توجّه إلى بنك الدم'), findsOneWidget);
    expect(find.byKey(const Key('accept')), findsNothing);
    expect(find.byKey(const Key('decline')), findsOneWidget);
  });

  testWidgets('an ineligible donor cannot accept', (tester) async {
    await openDetail(tester, first: request(canAccept: false));
    final btn = tester.widget<ButtonStyleButton>(find.byKey(const Key('accept')));
    expect(btn.onPressed, isNull);
    expect(find.byKey(const Key('notEligible')), findsOneWidget);
  });

  testWidgets('calls the blood bank and opens the map', (tester) async {
    final launched = <Uri>[];
    await openDetail(tester, first: request(), launched: launched);
    await tapKey(tester, 'call');
    await tapKey(tester, 'map');
    expect(launched.first.toString(), 'tel:082800000');
    expect(launched.last.scheme, 'geo');
  });

  testWidgets('tells a donor who was on the way that the need is over', (tester) async {
    await openDetail(
      tester,
      first: request(myResponse: 'accepted', status: 'fulfilled', released: true),
    );
    expect(find.textContaining('اكتمل الطلب'), findsOneWidget);
    expect(find.byKey(const Key('accept')), findsNothing);
  });

  testWidgets('says why a request ended instead of always "complete"', (tester) async {
    await openDetail(
      tester,
      first: request(myResponse: 'accepted', status: 'expired', released: true),
    );
    expect(find.textContaining('انتهت مدة الطلب قبل أن يكتمل'), findsOneWidget);
    expect(find.textContaining('اكتمل الطلب'), findsNothing);
  });

  testWidgets('a donor marked as a no-show is told so, not "your waiting period is not over"', (tester) async {
    await openDetail(tester, first: request(myResponse: 'no_show', canAccept: false));
    expect(find.textContaining('سجّل المستشفى أنك لم تحضر'), findsOneWidget);
    expect(find.byKey(const Key('notEligible')), findsNothing);
  });

  testWidgets('warns before travelling when enough donors already promised', (tester) async {
    await openDetail(tester, first: request(coming: 4)); // 2 units are missing
    expect(find.byKey(const Key('enoughComing')), findsOneWidget);
    expect(find.byKey(const Key('accept')), findsOneWidget);
  });

  testWidgets('a donor on the way sees the cancellation without touching the screen', (tester) async {
    final ticks = StreamController<void>.broadcast();
    addTearDown(ticks.close);
    final repo = await openDetail(
      tester,
      first: request(myResponse: 'accepted'),
      ticks: ticks.stream,
    );
    expect(find.textContaining('توجّه إلى بنك الدم'), findsOneWidget);

    when(() => repo.request(11)).thenAnswer((_) async => request(myResponse: 'accepted', status: 'cancelled', released: true));
    when(() => repo.notifications()).thenAnswer((_) async => (items: <NotificationItem>[], unread: 1));
    ticks.add(null);
    await settle(tester);
    expect(find.textContaining('ألغى المستشفى الطلب'), findsOneWidget);
  });
}
