import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:takiya/core/router/app_router.dart';
import 'package:takiya/core/providers.dart';

import '../support/test_app.dart';

void main() {
  testWidgets('choosing a point after login opens the distributor home', (tester) async {
    await pumpTakiya(tester, auth: MockAuthRepository(), restoredUser: distributorUser, today: todayWithBatch);
    expect(find.text('اختر نقطة التوزيع'), findsOneWidget);

    await tester.tap(find.byKey(const Key('point-2')));
    await settle(tester);

    expect(find.text('اختر نقطة التوزيع'), findsNothing);
    expect(find.text('طابور المزامنة'), findsOneWidget); // distributor shell (bottom navigation)
    // the new point's /today is fetched by the sync triggered on choice (a no-op here), so home waits for it
    expect(find.textContaining('لا توجد دفعة مفتوحة للتوزيع'), findsOneWidget);
  });

  testWidgets('"change point" from the profile goes back to the picker, and a new choice returns home', (tester) async {
    await pumpTakiya(tester, auth: MockAuthRepository(), restoredUser: distributorUser, pointId: 1, today: todayWithBatch);
    await tester.tap(find.text('حسابي'));
    await settle(tester);
    await tester.tap(find.text('تغيير النقطة'));
    await settle(tester);
    expect(find.text('اختر نقطة التوزيع'), findsOneWidget);

    await tester.tap(find.byKey(const Key('point-2')));
    await settle(tester);
    expect(find.text('اختر نقطة التوزيع'), findsNothing);
    expect(find.text('طابور المزامنة'), findsOneWidget);
  });

  test('a distributor with a chosen point never stays on the picker', () {
    const signedIn = SignedIn(distributorUser);
    expect(redirectFor(signedIn, 1, '/points'), '/distributor');
    expect(redirectFor(signedIn, 1, '/distributor/scan'), isNull);
    expect(redirectFor(signedIn, null, '/distributor'), '/points');
    expect(redirectFor(signedIn, null, '/points'), isNull);
  });
}
