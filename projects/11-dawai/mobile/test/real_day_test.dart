import 'dart:convert';

import 'package:dawai/app.dart';
import 'package:dawai/core/db/app_database.dart';
import 'package:dawai/core/network/api_exception.dart';
import 'package:dawai/core/providers.dart';
import 'package:dawai/core/storage/prefs.dart';
import 'package:dawai/core/sync/sync_service.dart';
import 'package:dawai/core/util/money.dart';
import 'package:dawai/features/dispense/data/dispense_repository.dart';
import 'package:dawai/features/dispense/data/fefo.dart';
import 'package:dawai/features/receive/data/receive_repository.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'support/test_app.dart';

/// Days in a pharmacy with no internet, a shared phone and a queue at the counter.
void main() {
  final inAYear = ymd(today().add(const Duration(days: 365)));

  group('data', () {
    late AppDatabase db;
    late MockApi api;
    late SyncService sync;

    setUp(() async {
      SharedPreferences.setMockInitialValues({});
      db = memoryDb();
      api = MockApi();
      sync = SyncService(db: db, api: api, prefs: await Prefs.load());
      await seed(db);
    });
    tearDown(() => db.close());

    Future<void> receive({String no = 'NEW', int price = 3000, String? expiry}) async => ReceiveRepository(db).enqueue(
      medicine: (await db.medicine(2))!,
      batchNo: no,
      expiryDate: expiry ?? inAYear,
      quantity: 10,
      purchasePriceMinor: 1000,
      salePriceMinor: price,
    );

    Future<int> stock(int id) async => (await db.sellableByMedicine())[id]?.$1 ?? 0;

    test('a medicine is found without typing the hamza', () async {
      final found = await db.watchStocked(query: 'اموكسال').first;
      expect(found.map((s) => s.medicine.id), [2]);
    });

    test('goods received without internet can be dispensed at once, and are not counted twice after the sync', () async {
      await receive();
      expect(await stock(2), 16);

      final cart = const Cart().put(await DispenseRepository(db).line((await db.medicine(2))!, 8));
      final id = await DispenseRepository(db).checkout(cart, paymentMethod: 'cash', withPrescription: true);
      expect(await stock(2), 8);
      final sale = (await db.pending('dispense', 5)).single;
      final items = (jsonDecode(sale.payloadJson)['items'] as List).cast<Map<String, dynamic>>();
      expect(items.map((i) => i['batch_id']), [20, null]);

      when(() => api.post('/pharmacy/receipts', data: any(named: 'data'))).thenAnswer((_) async => {});
      when(() => api.post('/pharmacy/dispenses/batch', data: any(named: 'data'))).thenAnswer(
        (_) async => {
          'results': [
            {'client_uuid': id, 'status': 'created', 'number': 'D1-1'},
          ],
        },
      );
      Map<String, dynamic> server(int id, String no, int qty, String expiry) => {
        'id': id, 'medicine_id': 2, 'batch_no': no, 'expiry_date': expiry, 'quantity': qty, 'sale_price_minor': 3000,
      };
      when(() => api.get('/pharmacy/catalog', query: any(named: 'query'))).thenAnswer(
        (_) async => {
          'medicines': [],
          'batches': [server(20, 'B20', 0, inAYear), server(99, 'NEW', 8, inAYear)],
          'has_more': false,
          'next_cursor': 'c1',
        },
      );
      expect(await sync.run(), SyncState.idle);
      expect(await stock(2), 8);
      expect((await db.batchesFor(2)).every((b) => b.id > 0), isTrue);
    });

    test('an expired session keeps received goods waiting and stops before the sales', () async {
      await receive();
      when(() => api.post('/pharmacy/receipts', data: any(named: 'data'))).thenThrow(
        ApiException(ApiErrorKind.unauthorized, statusCode: 401),
      );
      expect(await sync.run(), SyncState.error);
      expect((await db.select(db.outbox).get()).single.status, 'pending');
      expect(await stock(2), 16);
      verifyNever(() => api.get(any(), query: any(named: 'query')));
    });

    test('topping up a known lot keeps its price unless the owner receives it', () async {
      final b = (await db.batchesFor(2)).single;
      await receive(no: b.batchNo, expiry: b.expiryDate, price: 9900);
      expect((await db.batchesFor(2)).map((x) => x.salePriceMinor), [2000, 2000]);
    });

    test('a sale made while a sync is running is sent right after it', () async {
      Future<void> sell() async => DispenseRepository(db).checkout(
        const Cart().put(await DispenseRepository(db).line((await db.medicine(1))!, 1)),
        paymentMethod: 'cash',
        withPrescription: false,
      );
      var pulls = 0;
      when(() => api.post('/pharmacy/dispenses/batch', data: any(named: 'data'))).thenAnswer((inv) async {
        final sent = ((inv.namedArguments[#data] as Map)['dispenses'] as List).cast<Map>();
        return {
          'results': [
            for (final s in sent) {'client_uuid': s['client_uuid'], 'status': 'created'},
          ],
        };
      });
      when(() => api.get('/pharmacy/catalog', query: any(named: 'query'))).thenAnswer((_) async {
        if (++pulls == 1) {
          await sell();
          expect(await sync.run(), SyncState.running);
        }
        return {'medicines': [], 'batches': [], 'has_more': false, 'next_cursor': 'c$pulls'};
      });
      await sync.run();
      expect(await db.pendingCount(), 0);
    });
  });

  Future<void> sellOne(AppDatabase db) async => DispenseRepository(db).checkout(
    const Cart().put(await DispenseRepository(db).line((await db.medicine(1))!, 1)),
    paymentMethod: 'cash',
    withPrescription: false,
  );

  ProviderContainer container(WidgetTester tester) => ProviderScope.containerOf(tester.element(find.byType(DawaiApp)));

  MockApi offlineApi() {
    final api = MockApi();
    when(() => api.get(any(), query: any(named: 'query'))).thenThrow(ApiException(ApiErrorKind.network));
    when(() => api.get(any())).thenThrow(ApiException(ApiErrorKind.network));
    return api;
  }

  testWidgets('checkout shows the batches of now when a colleague sold the first one meanwhile', (tester) async {
    final db = await pumpDawai(tester, auth: MockAuthRepository(), restoredUser: pharmacistUser, online: false);
    await tester.tap(find.byKey(const Key('med-1')));
    await settle(tester);
    await db.decrementBatch(10, 4);
    await tester.tap(find.byKey(const Key('checkoutFab')));
    await settle(tester);
    expect(find.textContaining('EARLY'), findsNothing);
    expect(find.textContaining('LATE'), findsOneWidget);
  });

  testWidgets('a search that finds nothing does not claim the phone has no medicines', (tester) async {
    await pumpDawai(tester, auth: MockAuthRepository(), restoredUser: pharmacistUser, online: false);
    await tester.enterText(find.byType(TextField).first, 'سسسس');
    await settle(tester);
    expect(find.textContaining('لا نتائج'), findsOneWidget);
    expect(find.textContaining('المزامنة الأولى'), findsNothing);
  });

  testWidgets('signing out with unsent sales says how many; staying keeps them', (tester) async {
    final auth = MockAuthRepository();
    final db = await pumpDawai(tester, auth: auth, restoredUser: pharmacistUser, online: false, api: offlineApi());
    await sellOne(db);
    await tester.tap(find.text('المزيد'));
    await settle(tester);
    await tester.ensureVisible(find.byKey(const Key('logout')));
    await settle(tester, frames: 3);
    await tester.tap(find.byKey(const Key('logout')));
    await settle(tester);
    expect(find.textContaining('عملية واحدة'), findsOneWidget);
    await tester.tap(find.text('ابقَ حتى تُرسل'));
    await settle(tester);
    verifyNever(auth.logout);
    expect(await db.pendingCount(), 1);
  });

  testWidgets('a second pharmacist signing in never gets the first one\'s sales; they return with her', (tester) async {
    final auth = MockAuthRepository();
    final db = await pumpDawai(tester, auth: auth, restoredUser: pharmacistUser, online: false, api: offlineApi());
    await sellOne(db);
    final notifier = container(tester).read(authProvider.notifier);

    notifier.expire();
    when(() => auth.login(any(), any())).thenAnswer((_) async => ownerUser);
    await notifier.login('0590000002', 'x');
    await settle(tester);
    expect(await db.select(db.outbox).get(), isEmpty);
    expect(await db.select(db.batches).get(), isEmpty);

    notifier.expire();
    when(() => auth.login(any(), any())).thenAnswer((_) async => pharmacistUser);
    await notifier.login('0590000003', 'x');
    await settle(tester);
    expect((await db.select(db.outbox).get()).single.kind, 'dispense');
  });
}
