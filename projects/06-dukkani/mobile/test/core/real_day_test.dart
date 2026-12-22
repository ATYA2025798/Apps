import 'dart:convert';

import 'package:dukkani/core/db/app_database.dart';
import 'package:dukkani/core/network/api_exception.dart';
import 'package:dukkani/core/storage/prefs.dart';
import 'package:dukkani/core/sync/sync_service.dart';
import 'package:dukkani/features/debts/data/debts_repository.dart';
import 'package:dukkani/features/pos/data/cart.dart';
import 'package:dukkani/features/pos/data/pos_repository.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mocktail/mocktail.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../support/test_app.dart';

/// A rush hour at the till: an expired session, a balance changed on another phone, the network dropping mid-sync.
void main() {
  late AppDatabase db;
  late MockApi api;
  late SyncService sync;
  late PosRepository pos;
  late DebtsRepository debts;

  setUp(() async {
    SharedPreferences.setMockInitialValues({});
    db = memoryDb();
    api = MockApi();
    sync = SyncService(db: db, api: api, prefs: await Prefs.load());
    pos = PosRepository(db, api);
    debts = DebtsRepository(db, api);
    await seed(db);
    when(() => api.get('/sync/catalog', query: any(named: 'query'))).thenAnswer(
      (_) async => {'server_time': '2026-12-17T10:00:00Z', 'full': false, 'categories': [], 'products': [], 'exchange_rate': {'rate': '3.65'}},
    );
    when(() => api.get('/customers', query: any(named: 'query'))).thenAnswer(
      (_) async => {'data': [], 'meta': {'current_page': 1, 'last_page': 1}, 'server_time': '2026-12-17T10:00:00Z'},
    );
  });
  tearDown(() => db.close());

  Future<String> sellOnDebt({bool online = true}) async {
    final milk = await (db.select(db.products)..where((p) => p.id.equals(1))).getSingle();
    final cart = const Cart().add(milk);
    return pos.recordSale(
      cart: cart,
      method: PayMethod.debt,
      split: PaymentSplit.of(PayMethod.debt, cart.totalMinor)!,
      customer: await db.customerByKey('s:10'),
      online: online,
    );
  }

  Future<List<OutboxData>> rows() => db.select(db.outbox).get();

  test('a product and a customer are found without typing the hamza, and a phone in Arabic digits', () async {
    await db.upsertCustomers([customer(12, 'أبو أحمد', phone: '0567777777')], const []);
    expect((await db.watchProducts(query: 'ارز').first).single.id, 2);
    expect((await db.watchCustomers(query: 'ابو احمد').first).single.$1.serverId, 12);
    expect((await db.watchCustomers(query: '٠٥٦٧').first).single.$1.serverId, 12);
  });

  test('an expired session keeps every sale and payment waiting', () async {
    await sellOnDebt();
    await debts.recordPayment((await db.customerByKey('s:10'))!, amountMinor: 500, ilsMinor: 500);
    when(() => api.post(any(), data: any(named: 'data'))).thenThrow(ApiException(ApiErrorKind.unauthorized, statusCode: 401));
    expect(await sync.run(), SyncState.error);
    await expectLater(sync.pushPayments(), throwsA(isA<ApiException>()));
    expect((await rows()).map((o) => o.status), ['pending', 'pending']);
  });

  test('a debt sale refused because the balance rose on another phone is recorded for review, not lost', () async {
    final id = await sellOnDebt();
    when(() => api.post('/sales/batch', data: any(named: 'data'))).thenAnswer((inv) async {
      final sale = ((inv.namedArguments[#data] as Map)['sales'] as List).single as Map;
      return {
        'results': [
          sale['created_offline'] == true
              ? {'client_uuid': id, 'status': 'created', 'number': 'S000300', 'needs_review': true}
              : {'client_uuid': id, 'status': 'rejected', 'error': 'تجاوز حد الائتمان', 'field': 'owner_pin'},
        ],
      };
    });
    await sync.pushSales();
    final o = (await rows()).single;
    expect(o.status, 'done');
    expect(o.needsReview, isTrue);
    expect(jsonDecode(o.payloadJson)['created_offline'], isTrue);
  });

  test('the debt stays in the shown balance when the network drops between sending and pulling', () async {
    final id = await sellOnDebt();
    when(() => api.post('/sales/batch', data: any(named: 'data'))).thenAnswer(
      (_) async => {
        'results': [
          {'client_uuid': id, 'status': 'created', 'number': 'S000301'},
        ],
      },
    );
    when(() => api.get('/sync/catalog', query: any(named: 'query'))).thenThrow(ApiException(ApiErrorKind.network));
    expect(await sync.run(), SyncState.offline);
    expect(await db.effectiveBalance((await db.customerByKey('s:10'))!), 9500 + 650);
  });

  test('a sale made while a sync is running is sent right after it', () async {
    await sellOnDebt();
    var batches = 0;
    when(() => api.post('/sales/batch', data: any(named: 'data'))).thenAnswer((inv) async {
      batches++;
      final sales = ((inv.namedArguments[#data] as Map)['sales'] as List).cast<Map>();
      return {
        'results': [for (final s in sales) {'client_uuid': s['client_uuid'], 'status': 'created', 'number': 'S1'}],
      };
    });
    var pulled = false;
    when(() => api.get('/customers', query: any(named: 'query'))).thenAnswer((_) async {
      if (!pulled) {
        pulled = true;
        await sellOnDebt();
        expect(await sync.run(), SyncState.running);
      }
      return {'data': [], 'meta': {'current_page': 1, 'last_page': 1}, 'server_time': '2026-12-17T10:00:00Z'};
    });
    await sync.run();
    expect(batches, 2);
    expect((await rows()).every((o) => o.status == 'done'), isTrue);
  });
}
