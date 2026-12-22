import 'dart:convert';

import 'package:dawai/core/db/app_database.dart';
import 'package:dawai/core/network/api_exception.dart';
import 'package:dawai/core/storage/prefs.dart';
import 'package:dawai/core/sync/sync_service.dart';
import 'package:dawai/features/dispense/data/dispense_repository.dart';
import 'package:dawai/features/dispense/data/fefo.dart';
import 'package:dawai/features/receive/data/receive_repository.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mocktail/mocktail.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../support/test_app.dart';

void main() {
  late AppDatabase db;
  late MockApi api;
  late Prefs prefs;
  late SyncService sync;
  late DispenseRepository repo;

  setUp(() async {
    SharedPreferences.setMockInitialValues({});
    prefs = await Prefs.load();
    db = memoryDb();
    api = MockApi();
    sync = SyncService(db: db, api: api, prefs: prefs);
    repo = DispenseRepository(db);
    await seed(db);
  });

  tearDown(() => db.close());

  Future<String> dispense(int qty) async {
    final m = (await db.medicine(1))!;
    final cart = const Cart().put(await repo.line(m, qty));
    return repo.checkout(cart, paymentMethod: 'cash', withPrescription: false);
  }

  void stubPull({List<Map<String, dynamic>> batches = const [], bool more = false}) {
    when(() => api.get('/pharmacy/catalog', query: any(named: 'query'))).thenAnswer(
      (_) async => {'medicines': [], 'batches': batches, 'has_more': more, 'next_since': '2026-12-17T10:00:00Z'},
    );
  }

  test('a dispense is recorded locally first: FEFO lines pinned to batches, local stock decremented, outbox', () async {
    final id = await dispense(6);
    final o = (await db.select(db.outbox).get()).single;
    final p = jsonDecode(o.payloadJson) as Map<String, dynamic>;
    expect(o.kind, 'dispense');
    expect(p['client_uuid'], id);
    expect(p['created_offline'], isTrue);
    expect(p['items'], [
      {'medicine_id': 1, 'quantity': 4, 'batch_id': 10, 'unit_price_minor': 1500},
      {'medicine_id': 1, 'quantity': 2, 'batch_id': 11, 'unit_price_minor': 1500},
    ]);
    final b = {for (final x in await db.batchesFor(1)) x.batchNo: x.quantity};
    expect(b, {'EXPIRED': 50, 'EARLY': 0, 'LATE': 8});
    expect((await db.receipt(id))!.totalMinor, 9000);
  });

  test('push sends dispenses in one batch and applies created / conflict / rejected results', () async {
    final a = await dispense(1);
    final b = await dispense(1);
    final c = await dispense(1);
    when(() => api.post('/pharmacy/dispenses/batch', data: any(named: 'data'))).thenAnswer(
      (_) async => {
        'results': [
          {'client_uuid': a, 'status': 'created', 'number': 'D1-000001', 'has_conflict': false},
          {'client_uuid': b, 'status': 'duplicate', 'number': 'D1-000002', 'has_conflict': true},
          {'client_uuid': c, 'status': 'rejected', 'error': 'الدفعة منتهية'},
        ],
      },
    );
    stubPull();

    expect(await sync.run(), SyncState.idle);
    final rows = {for (final o in await db.select(db.outbox).get()) o.clientUuid: o};
    expect(rows[a]!.status, 'done');
    expect(rows[b]!.conflict, isTrue);
    expect(rows[c]!.status, 'rejected');
    expect(rows[c]!.lastError, 'الدفعة منتهية');
    expect((await db.receipt(a))!.number, 'D1-000001');
    expect((await db.receipt(b))!.hasConflict, isTrue);
    expect(await db.watchPendingCount().first, 0);
  });

  test('a network failure keeps items pending, bumps attempts and skips the pull (local stock not overwritten)', () async {
    await dispense(2);
    when(() => api.post('/pharmacy/dispenses/batch', data: any(named: 'data'))).thenThrow(ApiException(ApiErrorKind.network));
    stubPull(batches: [
      {'id': 10, 'medicine_id': 1, 'batch_no': 'EARLY', 'expiry_date': '2030-01-01', 'quantity': 4, 'reserved_qty': 0, 'purchase_price_minor': 1000, 'sale_price_minor': 1500},
    ]);

    expect(await sync.run(), SyncState.offline);
    final o = (await db.select(db.outbox).get()).single;
    expect(o.status, 'pending');
    expect(o.attempts, 1);
    verifyNever(() => api.get('/pharmacy/catalog', query: any(named: 'query')));
    expect((await db.batchesFor(1)).firstWhere((b) => b.id == 10).quantity, 2);
  });

  test('re-sending after a failure is safe: same client_uuid in the next payload', () async {
    final id = await dispense(1);
    var calls = 0;
    when(() => api.post('/pharmacy/dispenses/batch', data: any(named: 'data'))).thenAnswer((inv) async {
      calls++;
      final sent = ((inv.namedArguments[#data] as Map)['dispenses'] as List).single as Map;
      expect(sent['client_uuid'], id);
      if (calls == 1) throw ApiException(ApiErrorKind.server, statusCode: 503);
      return {
        'results': [
          {'client_uuid': id, 'status': 'duplicate', 'number': 'D1-000009'},
        ],
      };
    });
    stubPull();
    expect(await sync.run(), SyncState.offline);
    expect(await sync.run(), SyncState.idle);
    expect(calls, 2);
  });

  test('receipts are pushed before dispenses; a 422 marks only that receipt rejected', () async {
    final rr = ReceiveRepository(db);
    final m = (await db.medicine(2))!;
    await rr.enqueue(medicine: m, batchNo: 'R-1', expiryDate: '2030-01-01', quantity: 10, purchasePriceMinor: 500, salePriceMinor: 800);
    when(() => api.post('/pharmacy/receipts', data: any(named: 'data'))).thenThrow(
      ApiException(ApiErrorKind.validation, statusCode: 422, fieldErrors: {'expiry_date': ['لا يمكن استلام دفعة منتهية الصلاحية.']}),
    );
    stubPull();
    expect(await sync.run(), SyncState.idle);
    final o = (await db.select(db.outbox).get()).single;
    expect(o.status, 'rejected');
    expect(o.lastError, 'لا يمكن استلام دفعة منتهية الصلاحية.');
  });

  test('pull replaces local batches with server values and pages with next_since', () async {
    var page = 0;
    when(() => api.get('/pharmacy/catalog', query: any(named: 'query'))).thenAnswer((inv) async {
      page++;
      return {
        'medicines': page == 1
            ? [
                {'id': 3, 'name_ar': 'جديد', 'name_en': 'New', 'active_ingredient': {'id': 9, 'name': 'X'}, 'strength': '5 mg', 'form': 'tablet'},
              ]
            : [],
        'batches': page == 2
            ? [
                {'id': 12, 'deleted': true},
                {'id': 30, 'medicine_id': 3, 'batch_no': 'N1', 'expiry_date': '2031-01-01', 'quantity': 7, 'reserved_qty': 0, 'purchase_price_minor': 1, 'sale_price_minor': 2},
              ]
            : [],
        'has_more': page == 1,
        'next_cursor': 'cursor-$page',
        'next_since': '2026-12-17T10:0$page:00Z',
      };
    });
    await sync.pullCatalog();
    expect(page, 2);
    expect(prefs.catalogCursor, 'cursor-2');
    // the second page was asked for with the opaque cursor from the first
    verify(() => api.get('/pharmacy/catalog', query: {'cursor': 'cursor-1'})).called(1);
    expect((await db.medicine(3))!.nameAr, 'جديد');
    expect((await db.batchesFor(1)).map((b) => b.id), isNot(contains(12)));
    expect((await db.batchesFor(3)).single.quantity, 7);
  });

  test('an expired token (401) stops the run and keeps every sale pending — nothing is marked rejected', () async {
    await dispense(1);
    await dispense(1);
    when(() => api.post('/pharmacy/dispenses/batch', data: any(named: 'data'))).thenThrow(
      ApiException(ApiErrorKind.unauthorized, statusCode: 401),
    );
    stubPull();
    expect(await sync.run(), SyncState.error);
    final rows = await db.select(db.outbox).get();
    expect(rows.map((o) => o.status), everyElement('pending'));
    expect(await db.watchPendingCount().first, 2);
    verifyNever(() => api.get('/pharmacy/catalog', query: any(named: 'query')));
  });

  test('a sale made while online is still queued as created_offline, so the server records it instead of rejecting it', () async {
    await dispense(1);
    final p = jsonDecode((await db.select(db.outbox).get()).single.payloadJson) as Map<String, dynamic>;
    expect(p['created_offline'], isTrue);
  });

  test('pull stops if the server repeats the same cursor (no endless loop)', () async {
    var calls = 0;
    when(() => api.get('/pharmacy/catalog', query: any(named: 'query'))).thenAnswer((_) async {
      calls++;
      return {'medicines': [], 'batches': [], 'has_more': true, 'next_cursor': 'same'};
    });
    await prefs.setCatalogCursor('same');
    await sync.pullCatalog();
    expect(calls, 1);
  });
}
