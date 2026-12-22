import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:drift/drift.dart' show Value;
import 'package:takiya/core/db/app_database.dart';

import '../support/test_app.dart';

void main() {
  testWidgets('home shows the open batch, the point allocation and the big scan button', (tester) async {
    await pumpTakiya(
      tester,
      auth: MockAuthRepository(),
      restoredUser: distributorUser,
      pointId: 1,
      today: todayWithBatch,
      households: [household(1)],
    );
    expect(find.text('نقطة مدرسة الرمال'), findsOneWidget);
    expect(find.textContaining('مقلوبة دجاج'), findsOneWidget);
    expect(find.text('240'), findsOneWidget); // allocation
    expect(find.byKey(const Key('scanButton')), findsOneWidget);
    expect(find.text('طابور المزامنة'), findsOneWidget); // bottom navigation
  });

  testWidgets('home explains when no batch is open', (tester) async {
    await pumpTakiya(tester, auth: MockAuthRepository(), restoredUser: distributorUser, pointId: 1, today: null);
    expect(find.textContaining('لا توجد دفعة مفتوحة للتوزيع'), findsOneWidget);
    expect(find.byKey(const Key('scanButton')), findsNothing);
  });

  testWidgets('manual search: first serve is green with portions, the second is red "already received"', (tester) async {
    final db = await pumpTakiya(
      tester,
      auth: MockAuthRepository(),
      restoredUser: distributorUser,
      pointId: 1,
      today: todayWithBatch,
      households: [household(5, members: 5, name: 'سامي الحلبي')],
    );

    await tester.tap(find.byKey(const Key('searchButton')));
    await settle(tester);
    await tester.enterText(find.byKey(const Key('searchField')), 'سامي');
    await settle(tester);
    await tester.tap(find.text('سامي الحلبي'));
    await settle(tester);
    await tester.tap(find.byKey(const Key('confirmServe')));
    await settle(tester);

    expect(find.byKey(const Key('scanOk')), findsOneWidget);
    expect(find.text('استلم 2 حصة'), findsOneWidget);
    expect((await db.select(db.claims).get()).single.syncStatus, 'pending');

    await tester.tap(find.byKey(const Key('scanOk')));
    await settle(tester);
    await tester.tap(find.text('سامي الحلبي'));
    await settle(tester);
    await tester.tap(find.byKey(const Key('confirmServe')));
    await settle(tester);

    expect(find.byKey(const Key('scanBad')), findsOneWidget);
    expect(find.textContaining('استلم سابقاً'), findsOneWidget);
    expect(await db.select(db.claims).get(), hasLength(1));
  });

  testWidgets('the sync queue lists pending and conflicting claims', (tester) async {
    final db = await pumpTakiya(
      tester,
      auth: MockAuthRepository(),
      restoredUser: distributorUser,
      pointId: 1,
      today: todayWithBatch,
      households: [
        household(1, name: 'أسرة أ'),
        household(2, name: 'أسرة ب'),
      ],
    );
    await db
        .into(db.claims)
        .insert(
          ClaimsCompanion.insert(
            clientUuid: 'a',
            householdId: 1,
            batchId: 7,
            pointId: 1,
            portions: 2,
            claimedAt: DateTime.utc(2026, 12, 17, 9),
          ),
        );
    await db
        .into(db.claims)
        .insert(
          ClaimsCompanion.insert(
            clientUuid: 'b',
            householdId: 2,
            batchId: 7,
            pointId: 1,
            portions: 2,
            claimedAt: DateTime.utc(2026, 12, 17, 9, 5),
          ).copyWith(syncStatus: const Value('conflict')),
        );

    await tester.tap(find.text('طابور المزامنة'));
    await settle(tester);
    expect(find.text('أسرة أ'), findsOneWidget);
    expect(find.textContaining('بانتظار الرفع'), findsWidgets);
    expect(find.textContaining('تعارض'), findsOneWidget);
  });
}
