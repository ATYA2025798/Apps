import 'dart:convert';

import 'package:drift/drift.dart' show OrderingTerm;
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

void main() {
  late AppDatabase db;
  late MockApi api;
  late Prefs prefs;
  late SyncService sync;
  late PosRepository pos;
  late DebtsRepository debts;

  setUp(() async {
    SharedPreferences.setMockInitialValues({});
    prefs = await Prefs.load();
    db = memoryDb();
    api = MockApi();
    sync = SyncService(db: db, api: api, prefs: prefs);
    pos = PosRepository(db, api);
    debts = DebtsRepository(db, api);
    await seed(db);
  });

  tearDown(() => db.close());

  Future<Product> prod(int id) => (db.select(db.products)..where((p) => p.id.equals(id))).getSingle();
  Future<Customer> cust(String key) async => (await db.customerByKey(key))!;

  Future<String> sell({int qty = 1, PayMethod m = PayMethod.cash, Customer? c, bool online = true}) async {
    final cart = const Cart().add(await prod(1)).setQty(1, qty * 1000);
    return pos.recordSale(cart: cart, method: m, split: PaymentSplit.of(m, cart.totalMinor)!, customer: c, online: online);
  }

  void stubPulls() {
    when(() => api.get('/sync/catalog', query: any(named: 'query'))).thenAnswer(
      (_) async => {
        'server_time': '2026-12-17T10:00:00Z',
        'full': false,
        'categories': [],
        'products': [],
        'exchange_rate': {'rate': '3.65'},
      },
    );
    when(() => api.get('/customers', query: any(named: 'query'))).thenAnswer(
      (_) async => {
        'data': [],
        'meta': {'current_page': 1, 'last_page': 1},
        'server_time': '2026-12-17T10:00:00Z',
      },
    );
  }

  test('a sale is recorded locally first: receipt, outbox payload, local stock', () async {
    final id = await sell(qty: 3, online: false);
    final o = (await db.select(db.outbox).get()).single;
    final payload = jsonDecode(o.payloadJson) as Map<String, dynamic>;

    expect(o.kind, 'sale');
    expect(payload['client_uuid'], id);
    expect(payload['created_offline'], isTrue);
    expect(payload['items'], [
      {'product_id': 1, 'qty': '3.000', 'unit_price_minor': 650},
    ]);
    expect((await db.receipt(id))!.totalMinor, 1950);
    expect((await prod(1)).stockMilli, 17000);
  });

  test('pending debts and payments change the shown balance until synced', () async {
    final c = await cust('s:10');
    await sell(qty: 2, m: PayMethod.debt, c: c);
    await debts.recordPayment(c, amountMinor: 1000, ilsMinor: 1000);
    expect(await db.effectiveBalance(c), 9500 + 1300 - 1000);
  });

  test('pushes sales in a batch and applies per-item results (created, duplicate, rejected)', () async {
    final a = await sell();
    final b = await sell();
    final c = await sell();
    when(() => api.post('/sales/batch', data: any(named: 'data'))).thenAnswer((inv) async {
      final sent = ((inv.namedArguments[#data] as Map)['sales'] as List).cast<Map<String, dynamic>>();
      expect(sent.map((s) => s['client_uuid']), [a, b, c]);
      return {
        'results': [
          {'client_uuid': a, 'status': 'created', 'number': 'S000101', 'needs_review': false},
          {'client_uuid': b, 'status': 'duplicate', 'number': 'S000099', 'needs_review': false},
          {'client_uuid': c, 'status': 'rejected', 'error': 'صنف غير موجود في هذا الدكان.'},
        ],
      };
    });

    await sync.pushSales();

    final rows = {for (final o in await db.select(db.outbox).get()) o.clientUuid: o};
    expect(rows[a]!.status, 'done');
    expect(rows[b]!.status, 'done');
    expect(rows[c]!.status, 'rejected');
    expect(rows[c]!.lastError, contains('صنف'));
    expect((await db.receipt(a))!.number, 'S000101');
    expect(await db.watchPendingCount().first, 0);
  });

  test('keeps sales pending when the network drops and retries them next time (no duplicates)', () async {
    final a = await sell();
    when(() => api.post('/sales/batch', data: any(named: 'data'))).thenThrow(ApiException(ApiErrorKind.network));
    stubPulls();

    expect(await sync.run(), SyncState.offline);
    final o = (await db.select(db.outbox).get()).single;
    expect(o.status, 'pending');
    expect(o.attempts, 1);

    when(() => api.post('/sales/batch', data: any(named: 'data'))).thenAnswer(
      (_) async => {
        'results': [
          {'client_uuid': a, 'status': 'duplicate', 'number': 'S000001'},
        ],
      },
    );
    expect(await sync.run(), SyncState.idle);
    expect((await db.select(db.outbox).getSingle()).status, 'done');
  });

  test('flags sales the server accepted but marked for owner review', () async {
    final a = await sell(m: PayMethod.debt, c: await cust('s:10'), online: false);
    await sync.applySaleResults([
      {'client_uuid': a, 'status': 'created', 'number': 'S000005', 'needs_review': true},
    ]);
    final o = await db.select(db.outbox).getSingle();
    expect(o.needsReview, isTrue);
    expect((await db.watchProblems().first).single.clientUuid, a);
  });

  test('a customer added offline is pushed first; his sale and payment follow him to the server id', () async {
    final c = await debts.addCustomer(name: 'زبون جديد', phone: '0597777777');
    final saleId = await sell(m: PayMethod.debt, c: c, online: false);
    await debts.recordPayment(c, amountMinor: 300, ilsMinor: 300);
    expect(
      jsonDecode((await db.select(db.outbox).get()).firstWhere((o) => o.clientUuid == saleId).payloadJson)['customer_client_uuid'],
      c.clientUuid,
    );

    when(() => api.post('/customers', data: any(named: 'data'))).thenAnswer(
      (_) async => {
        'data': {
          'id': 77,
          'client_uuid': c.clientUuid,
          'name': 'زبون جديد',
          'phone': '0597777777',
          'balance_minor': 0,
          'credit_limit_minor': 30000,
        },
      },
    );
    when(() => api.post('/sales/batch', data: any(named: 'data'))).thenAnswer(
      (_) async => {
        'results': [
          {'client_uuid': saleId, 'status': 'created', 'number': 'S000200'},
        ],
      },
    );
    when(() => api.post('/customers/77/payments', data: any(named: 'data'))).thenAnswer((_) async => {'balance_minor': 350});
    stubPulls();

    expect(await sync.run(), SyncState.idle);
    expect(await db.customerByKey('c:${c.clientUuid}'), isNull);
    expect((await cust('s:77')).clientUuid, c.clientUuid);
    expect((await db.select(db.outbox).get()).every((o) => o.status == 'done'), isTrue);
    verify(() => api.post('/customers/77/payments', data: any(named: 'data'))).called(1);
  });

  test('a refused payment is marked rejected with the server reason and does not block the rest', () async {
    final c = await cust('s:10');
    await debts.recordPayment(c, amountMinor: 0, ilsMinor: 0);
    await debts.recordPayment(c, amountMinor: 200, ilsMinor: 200);
    var call = 0;
    when(() => api.post('/customers/10/payments', data: any(named: 'data'))).thenAnswer((_) async {
      if (call++ == 0) {
        throw ApiException(
          ApiErrorKind.validation,
          statusCode: 422,
          fieldErrors: {
            'amount_minor': ['المبلغ يجب أن يكون أكبر من صفر.'],
          },
        );
      }
      return {'balance_minor': 9300};
    });
    await sync.pushPayments();
    final rows = await (db.select(db.outbox)..orderBy([(o) => OrderingTerm.asc(o.id)])).get();
    expect(rows.map((r) => r.status), ['rejected', 'done']);
    expect(rows.first.lastError, contains('صفر'));
  });

  test('pulls the catalogue delta: upserts, deletes and stores the USD rate and cursor', () async {
    when(() => api.get('/sync/catalog', query: any(named: 'query'))).thenAnswer(
      (_) async => {
        'server_time': '2026-12-17T10:00:00Z',
        'full': false,
        'categories': [],
        'products': [
          {
            'id': 1,
            'name': 'حليب طازج',
            'price_minor': 700,
            'stock': '18.000',
            'low_stock': '5.000',
            'unit': 'piece',
            'sold_by_weight': false,
            'is_active': true,
            'deleted': false,
          },
          {'id': 3, 'name': 'صابون', 'price_minor': 400, 'stock': '0.000', 'low_stock': '0.000', 'deleted': true},
          {
            'id': 9,
            'name': 'جديد',
            'price_minor': 100,
            'stock': '-2.500',
            'low_stock': '1.000',
            'barcode': '2000000000015',
            'deleted': false,
          },
        ],
        'exchange_rate': {'currency': 'USD', 'rate': '3.61'},
      },
    );
    await sync.pullCatalog();

    expect((await prod(1)).priceMinor, 700);
    expect((await prod(9)).stockMilli, -2500);
    expect(await db.productsCount(), 3);
    expect(prefs.usdRate, 3.61);
    expect(prefs.catalogCursor, '2026-12-17T10:00:00Z');
    expect((await db.productByBarcode('2000000000015'))!.name, 'جديد');
  });

  test('pulls customers page by page with balances and statement links', () async {
    when(() => api.get('/customers', query: any(named: 'query'))).thenAnswer((inv) async {
      final page = (inv.namedArguments[#query] as Map)['page'] as int;
      return {
        'data': [
          {
            'id': 10 + page,
            'name': 'زبون $page',
            'balance_minor': page * 1000,
            'credit_limit_minor': null,
            'statement_url': 'http://x/s/abc',
            'whatsapp_url': null,
          },
        ],
        'meta': {'current_page': page, 'last_page': 2},
        'server_time': '2026-12-17T11:00:00Z',
      };
    });
    await sync.pullCustomers();
    expect((await cust('s:12')).balanceMinor, 2000);
    expect(prefs.customersCursor, '2026-12-17T11:00:00Z');
  });
}
