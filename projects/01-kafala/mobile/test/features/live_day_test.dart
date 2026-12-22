// Flaws found by living the agent's day: old money, a refused video, a shared phone, a jammed queue.
import 'dart:async';
import 'dart:ui' show Size;

import 'package:dio/dio.dart';
import 'package:drift/drift.dart' show DatabaseConnection, Value;
import 'package:drift/native.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:kafala/core/db/app_database.dart';
import 'package:kafala/core/network/api_client.dart';
import 'package:kafala/core/network/api_exception.dart';
import 'package:kafala/core/providers.dart';
import 'package:kafala/core/storage/prefs.dart';
import 'package:kafala/core/sync/outbox_processor.dart';
import 'package:kafala/core/sync/sync_service.dart';
import 'package:kafala/core/sync/tus_uploader.dart';
import 'package:kafala/core/sync/upload_queue.dart';
import 'package:kafala/features/agent/data/agent_providers.dart';
import 'package:kafala/features/agent/data/agent_repository.dart';
import 'package:kafala/features/auth/data/app_user.dart';
import 'package:mocktail/mocktail.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../core/tus_uploader_test.dart' show randomFile;
import '../core/upload_queue_test.dart' show PassThroughCompressor;
import '../support/fake_tus_server.dart';
import '../support/test_app.dart';
import 'agent_repository_test.dart' show dueJson;

class MockApi extends Mock implements ApiClient {}

class MockSync extends Mock implements SyncService {}

AppDatabase memoryDb() => AppDatabase(DatabaseConnection(NativeDatabase.memory(), closeStreamsSynchronously: true));

String lastMonth() {
  final n = DateTime.now();
  final d = DateTime(n.year, n.month - 1);
  return '${d.year}-${d.month.toString().padLeft(2, '0')}';
}

UploadQueue queueFor(AppDatabase db, FakeTusServer server, {AttachVideo? attach}) => UploadQueue(
  db: db,
  tus: TusUploader(Dio(BaseOptions(baseUrl: 'http://test/api/v1'))..httpClientAdapter = server, chunkSize: 64 * 1024),
  compressor: PassThroughCompressor(),
  attach: attach ?? (d, id) async {},
);

void main() {
  setUpAll(() => registerFallbackValue(Uri()));

  test('money of an older month stays on the list, a prepaid month waits', () async {
    final db = memoryDb();
    addTearDown(db.close);
    await db.replaceDue([
      SyncService.duePaymentFromJson(dueJson(1, month: '2026-12')),
      SyncService.duePaymentFromJson(dueJson(2, month: '2026-10')),
      SyncService.duePaymentFromJson(dueJson(3, month: '2027-01')),
    ]);
    expect((await db.watchDue('2026-12').first).map((d) => d.paymentId), [2, 1]);
  });

  testWidgets('a refused video says the family already has the money', (tester) async {
    final db = await pumpKafala(tester, auth: MockAuthRepository(), restoredUser: agentUser);
    await db.replaceDue([SyncService.duePaymentFromJson(dueJson(1, month: lastMonth()))]);
    await db.addRejected(clientUuid: 'r', paymentId: 1, periodMonth: lastMonth(), at: DateTime.now(), reason: 'الصوت غير واضح');
    await settle(tester);

    expect(find.text('أعد التصوير، المبلغ سُلّم'), findsOneWidget);
    expect(find.text('كانون الأول 2026'), findsOneWidget); // whose month it is

    await tester.tap(find.text('تسليم'));
    await settle(tester);
    expect(find.textContaining('ولا تدفع مرة ثانية'), findsOneWidget);
    expect(find.textContaining('الصوت غير واضح'), findsOneWidget);
  });

  test('a new phone learns about refused deliveries from the server', () async {
    SharedPreferences.setMockInitialValues({});
    final db = memoryDb();
    addTearDown(db.close);
    final api = MockApi();
    when(() => api.get('/sync/changes', query: any(named: 'query'))).thenAnswer(
      (_) async => {
        'server_time': '2026-12-22T10:00:00Z',
        'deliveries': [
          {
            'client_uuid': 'r',
            'payment_id': 1,
            'period_month': '2026-12',
            'delivered_at': '2026-12-20T10:00:00Z',
            'status': 'rejected',
            'rejection_reason': 'معتم',
          },
        ],
      },
    );
    await SyncService(db: db, api: api, prefs: await Prefs.load(), uploads: queueFor(db, FakeTusServer())).pull();
    expect(await db.watchRejected().first, {1: 'معتم'});
  });

  test('a delivery the server refused shows its reason on the video and frees the queue', () async {
    final db = memoryDb();
    addTearDown(db.close);
    final file = await randomFile(64 * 1024);
    for (final id in ['bad', 'good']) {
      await db.into(db.uploads).insert(UploadsCompanion.insert(deliveryUuid: id, sourcePath: file.path));
    }
    await db.enqueue('POST', '/agent/deliveries', 'bad', '{}');
    await OutboxProcessor(
      db,
      (method, path, data) async => throw ApiException(
        ApiErrorKind.validation,
        fieldErrors: {
          'payment_id': ['سُلّمت من قبل'],
        },
      ),
    ).run();

    expect(await queueFor(db, FakeTusServer()).run(), isTrue);
    final u = {for (final x in await db.select(db.uploads).get()) x.deliveryUuid: x};
    expect(u['bad']!.state, 'failed');
    expect(u['bad']!.lastError, 'سُلّمت من قبل');
    expect(u['good']!.state, 'attached');
  });

  test('an upload the server has forgotten does not block the other videos and starts again', () async {
    final db = memoryDb();
    addTearDown(db.close);
    final file = await randomFile(64 * 1024);
    await db
        .into(db.uploads)
        .insert(
          UploadsCompanion.insert(
            deliveryUuid: 'lost',
            sourcePath: file.path,
            compressedPath: Value(file.path),
            length: const Value(64 * 1024),
            uploadUrl: const Value('http://test/api/v1/uploads/gone'),
            state: const Value('uploading'),
          ),
        );
    await db.into(db.uploads).insert(UploadsCompanion.insert(deliveryUuid: 'next', sourcePath: file.path));
    final queue = queueFor(db, FakeTusServer());

    expect(await queue.run(), isTrue);
    Future<Map<String, String>> states() async => {for (final x in await db.select(db.uploads).get()) x.deliveryUuid: x.state};
    expect(await states(), {'lost': 'failed', 'next': 'attached'});
    await queue.run();
    expect(await states(), {'lost': 'attached', 'next': 'attached'});
  });

  test('an expired session keeps the records for later instead of failing them', () async {
    final db = memoryDb();
    addTearDown(db.close);
    await db.enqueue('POST', '/agent/deliveries', 'd', '{}');
    await OutboxProcessor(db, (method, path, data) async => throw ApiException(ApiErrorKind.unauthorized, statusCode: 401)).run();
    expect(await db.pendingOutbox(), hasLength(1));
  });

  test('something saved during a sync is sent right after it', () async {
    SharedPreferences.setMockInitialValues({});
    final db = memoryDb();
    addTearDown(db.close);
    final api = MockApi();
    final gate = Completer<void>();
    var pulls = 0;
    when(() => api.get('/sync/changes', query: any(named: 'query'))).thenAnswer((_) async {
      if (pulls++ == 0) await gate.future;
      return {'server_time': '2026-12-22T10:00:00Z'};
    });
    final sent = <String>[];
    when(() => api.send(any(), any(), any())).thenAnswer((i) async {
      sent.add(i.positionalArguments[1] as String);
      return (200, <String, dynamic>{});
    });
    final sync = SyncService(db: db, api: api, prefs: await Prefs.load(), uploads: queueFor(db, FakeTusServer()));
    final first = sync.run();
    await Future<void>.delayed(const Duration(milliseconds: 50));
    await db.enqueue('POST', '/agent/orphans/1/updates', 'u', '{}');
    await sync.run(); // what the screen does after saving
    gate.complete();
    await first;
    expect(sent, ['/agent/orphans/1/updates']);
  });

  test('the next user of the phone never sees nor sends what the first one left', () async {
    SharedPreferences.setMockInitialValues({});
    final prefs = await Prefs.load();
    final auth = MockAuthRepository();
    when(() => auth.restore()).thenAnswer((_) async => null);
    const second = AppUser(id: 8, name: 'وسيط ثان', phone: '0590000005', roles: ['agent']);
    when(() => auth.login('1', any())).thenAnswer((_) async => agentUser);
    when(() => auth.login('2', any())).thenAnswer((_) async => second);
    when(() => auth.logout()).thenAnswer((_) async {});

    final files = <String, AppDatabase>{};
    final c = ProviderContainer(
      overrides: [
        prefsProvider.overrideWithValue(prefs),
        authRepositoryProvider.overrideWithValue(auth),
        // the file outlives the session, as on a real phone
        openDatabaseProvider.overrideWithValue((name) => files.putIfAbsent(name, _Kept.new)),
      ],
    );
    addTearDown(c.dispose);
    c.listen(dbProvider, (_, _) {});
    final login = c.read(authProvider.notifier);
    await Future<void>.delayed(Duration.zero);

    await login.login('1', 'x');
    await c.read(agentRepositoryProvider).addOrphanUpdate(orphanId: 1, type: 'academic', body: 'نجح');
    expect(await c.read(dbProvider).pendingOutbox(), hasLength(1));
    await login.logout();

    await login.login('2', 'x');
    expect(await c.read(dbProvider).pendingOutbox(), isEmpty);
    await login.logout();

    await login.login('1', 'x');
    expect(await c.read(dbProvider).pendingOutbox(), hasLength(1));
  });

  testWidgets('signing out sends first, then says how much is left; staying is the default', (tester) async {
    tester.view.physicalSize = const Size(1290, 2796);
    addTearDown(tester.view.resetPhysicalSize);
    final auth = MockAuthRepository();
    when(auth.logout).thenAnswer((_) async {});
    final sync = MockSync();
    when(sync.run).thenAnswer((_) async => SyncState.offline);
    final db = await pumpKafala(tester, auth: auth, restoredUser: agentUser, sync: sync);
    await AgentRepository(db).addOrphanUpdate(orphanId: 1, type: 'academic', body: 'نجح');
    await tester.tap(find.text('الملف الشخصي'));
    await settle(tester);
    await tester.tap(find.text('تسجيل الخروج'));
    await settle(tester);
    verify(sync.run).called(1);
    expect(find.textContaining('لم يُرفع بعد: 1'), findsOneWidget);
    await tester.tap(find.text('ابقَ هنا'));
    await settle(tester);
    verifyNever(auth.logout);
  });

  testWidgets('leaving after filming asks first, so the video is not lost by the back button', (tester) async {
    final db = await pumpKafala(tester, auth: MockAuthRepository(), restoredUser: agentUser);
    await db.replaceDue([SyncService.duePaymentFromJson(dueJson(1, month: currentMonth()))]);
    await settle(tester);
    await tester.tap(find.text('تسليم'));
    await settle(tester);
    await tester.binding.handlePopRoute(); // nothing filmed yet: leaves freely
    await settle(tester);
    expect(find.text('تسليم'), findsOneWidget);
  });
}

class _Kept extends AppDatabase {
  _Kept() : super(DatabaseConnection(NativeDatabase.memory(), closeStreamsSynchronously: true));

  @override
  Future<void> close() async {}
}
