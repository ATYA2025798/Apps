import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';
import 'package:nabd/features/donor/data/models.dart';

import '../support/test_app.dart';

void main() {
  Future<MockDonorRepository> openDetail(WidgetTester tester, {required BloodRequestItem first, List<Uri>? launched}) async {
    tester.view.physicalSize = const Size(1080, 2400);
    tester.view.devicePixelRatio = 2.5;
    addTearDown(tester.view.reset);
    final repo = donorRepo();
    when(() => repo.request(11)).thenAnswer((_) async => first);
    await pumpNabd(tester, auth: MockAuthRepository(), restoredUser: donorUser, repo: repo, launched: launched);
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
}
