import 'package:drift/drift.dart' show Value;

import 'dart:io';

import 'package:flutter_test/flutter_test.dart';
import 'package:mocktail/mocktail.dart';
import 'package:muwalledi/core/db/app_database.dart';
import 'package:muwalledi/core/network/api_exception.dart';
import 'package:muwalledi/core/storage/prefs.dart';
import 'package:muwalledi/core/sync/sync_service.dart';
import 'package:muwalledi/features/collector/data/collector_repository.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../support/test_app.dart';

Map<String, dynamic> routeJson(int id, {int balance = 0, int? last}) => {
  'id': id,
  'account_no': 'S$id',
  'name': 'مشترك $id',
  'line_id': 1,
  'line_name': 'خط السوق',
  'line_order': 1,
  'route_order': id,
  'category': 'residential',
  'billing_type': 'metered',
  'status': 'active',
  'meter': {'id': id * 10, 'serial': 'M$id', 'digits': 6},
  'last_reading': last == null ? null : {'value': last, 'read_at': '2026-12-15T10:00:00Z', 'flag': 'none'},
  'balance_minor': balance,
  'open_bills': 1,
  'pending_order': null,
};

void main() {
  late AppDatabase db;
  late MockApi api;
  late Prefs prefs;
  late SyncService sync;
  late CollectorRepository repo;
  late File photo;

  setUpAll(() => registerFallbackValue(<String, dynamic>{}));

  setUp(() async {
    SharedPreferences.setMockInitialValues({});
    prefs = await Prefs.load();
    db = memoryDb();
    await seed(db);
    api = MockApi();
    sync = SyncService(db: db, api: api, prefs: prefs);
    repo = CollectorRepository(db);
    photo = File('${Directory.systemTemp.path}/meter-${DateTime.now().microsecondsSinceEpoch}.jpg')..writeAsBytesSync([1, 2, 3]);
    when(() => api.get('/collector/route', query: any(named: 'query'))).thenAnswer(
      (_) async => {
        'data': [routeJson(1, balance: 2000, last: 1300)],
        'meta': {'current_page': 1, 'last_page': 1, 'server_time': '2026-12-17T20:00:00Z'},
      },
    );
    when(() => api.get('/collector/service-orders', query: any(named: 'query'))).thenAnswer((_) async => {'data': <dynamic>[]});
  });
  tearDown(() => db.close());

  test('pushes readings then their photos, stores the server flag, then pulls the route', () async {
    final sub = (await db.subscriberById(1))!;
    final uuid = await repo.recordReading(subscriber: sub, value: 1300, photoPath: photo.path);
    when(() => api.post('/collector/readings/batch', data: any(named: 'data'))).thenAnswer(
      (_) async => {
        'results': [
          {'client_uuid': uuid, 'status': 'created', 'id': 5, 'flag': 'anomaly_high', 'consumption': 100},
        ],
      },
    );
    when(() => api.upload('/collector/readings/$uuid/photo', 'photo', photo.path)).thenAnswer((_) async => {'data': {}});

    expect(await sync.run(), SyncState.idle);

    final local = await db.select(db.localReadings).getSingle();
    expect(local.flag, 'anomaly_high');
    expect((await db.select(db.outbox).get()).every((o) => o.status == 'done'), isTrue);
    verify(() => api.upload('/collector/readings/$uuid/photo', 'photo', photo.path)).called(1);
    expect((await db.subscriberById(1))!.balanceMinor, 2000);
    expect(prefs.routeCursor, '2026-12-17T20:00:00Z');
  });

  test('a reading refused by the server is kept with its reason and its photo is not uploaded', () async {
    final sub = (await db.subscriberById(1))!;
    final uuid = await repo.recordReading(subscriber: sub, value: 1300, photoPath: photo.path);
    when(() => api.post('/collector/readings/batch', data: any(named: 'data'))).thenAnswer(
      (_) async => {
        'results': [
          {'client_uuid': uuid, 'status': 'error', 'id': null, 'error': 'القراءة أقل من السابقة'},
        ],
      },
    );

    await sync.run();

    final rows = await db.select(db.outbox).get();
    expect(rows.every((o) => o.status == 'rejected'), isTrue);
    expect(rows.first.lastError, 'القراءة أقل من السابقة');
    verifyNever(() => api.upload(any(), any(), any()));
  });

  test('payments get their receipt number; a network error keeps everything pending', () async {
    final sub = (await db.subscriberById(1))!;
    final uuid = await repo.recordPayment(subscriber: sub, amountMinor: 3000, method: 'cash');
    when(() => api.post('/collector/payments/batch', data: any(named: 'data'))).thenThrow(ApiException(ApiErrorKind.network));

    expect(await sync.run(), SyncState.offline);
    final o = await db.select(db.outbox).getSingle();
    expect(o.status, 'pending');
    expect(o.attempts, 1);

    when(() => api.post('/collector/payments/batch', data: any(named: 'data'))).thenAnswer(
      (_) async => {
        'results': [
          {
            'client_uuid': uuid,
            'status': 'created',
            'id': 9,
            'receipt_no': 'R26-000009',
            'balance_minor': 9000,
            'receipt_url': 'http://x/r.pdf',
          },
        ],
      },
    );
    expect(await sync.run(), SyncState.idle);
    final p = await db.payment(uuid);
    expect(p!.receiptNo, 'R26-000009');
    expect(p.balanceAfterMinor, 9000);
  });

  test('an expired session refuses nothing: the queue waits for the next sign-in', () async {
    final sub = (await db.subscriberById(1))!;
    await repo.recordReading(subscriber: sub, value: 1300, photoPath: photo.path);
    when(() => api.post('/collector/readings/batch', data: any(named: 'data')))
        .thenThrow(ApiException(ApiErrorKind.unauthorized, statusCode: 401));

    expect(await sync.run(), SyncState.error);
    expect((await db.select(db.outbox).get()).map((o) => o.status), everyElement('pending'));
  });
  test('resending a duplicate is treated as done (server idempotency)', () async {
    final sub = (await db.subscriberById(1))!;
    final uuid = await repo.recordPayment(subscriber: sub, amountMinor: 100, method: 'wallet', reference: 'TRX1');
    when(() => api.post('/collector/payments/batch', data: any(named: 'data'))).thenAnswer(
      (_) async => {
        'results': [
          {'client_uuid': uuid, 'status': 'duplicate', 'id': 9, 'receipt_no': 'R26-000009', 'balance_minor': 0},
        ],
      },
    );
    await sync.run();
    expect((await db.select(db.outbox).getSingle()).status, 'done');
  });

  test('order completions and day close are sent; orders done on the server leave the list', () async {
    await db.replacePendingOrders([]);
    await db
        .into(db.orders)
        .insert(
          OrdersCompanion.insert(
            id: const Value(7),
            type: 'disconnect',
            status: 'pending',
            subscriberId: 1,
            subscriberName: 'x',
            accountNo: 'S1',
          ),
        );
    await repo.completeOrder((await db.select(db.orders).getSingle()), notes: null);
    await repo.closeDay(DateTime(2026, 12, 17), 500);
    when(() => api.post('/collector/service-orders/7/done', data: any(named: 'data'))).thenAnswer((_) async => {'data': {}});
    when(() => api.post('/collector/sessions/close', data: any(named: 'data'))).thenAnswer((_) async => {'data': {}});

    await sync.run();

    verify(() => api.post('/collector/service-orders/7/done', data: any(named: 'data'))).called(1);
    verify(() => api.post('/collector/sessions/close', data: any(named: 'data'))).called(1);
    expect(await db.select(db.orders).get(), isEmpty);
  });
}
