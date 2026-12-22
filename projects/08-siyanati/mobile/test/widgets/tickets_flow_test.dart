import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:mocktail/mocktail.dart';
import 'package:siyanati/core/network/api_exception.dart';

import '../support/test_app.dart';

void main() {
  setUpAll(() => registerFallbackValue(<String, dynamic>{}));

  late MockApi api;

  setUp(() {
    api = MockApi();
    when(() => api.get('/tech/tickets', query: any(named: 'query')))
        .thenAnswer((_) async => listJson([ticketJson(id: 12, number: 'S-2026-00012', priority: 'urgent'), ticketJson()]));
    when(() => api.get('/tickets/11', query: any(named: 'query'))).thenAnswer((_) async => {'data': ticketJson(lock: true)});
  });

  testWidgets('lists my tickets with priority and status, then opens one', (tester) async {
    await pumpSiyanati(tester, auth: MockAuthRepository(), restoredUser: techUser, api: api);
    expect(find.text('S-2026-00012'), findsOneWidget);
    expect(find.text('مستعجلة'), findsOneWidget);
    expect(find.text('قيد الإصلاح'), findsNWidgets(2));

    await tapKey(tester, 'ticket-11');
    expect(find.text('Samsung Galaxy A14'), findsOneWidget);
    expect(find.text('معطوب'), findsOneWidget);
    expect(find.byKey(const Key('revealLock')), findsOneWidget);
    expect(find.byKey(const Key('lockCode')), findsNothing);
  });

  testWidgets('shows an empty state and an error state with retry', (tester) async {
    when(() => api.get('/tech/tickets', query: any(named: 'query'))).thenThrow(ApiException(ApiErrorKind.server, message: 'boom'));
    await pumpSiyanati(tester, auth: MockAuthRepository(), restoredUser: techUser, api: api);
    expect(find.text('إعادة المحاولة'), findsOneWidget);

    when(() => api.get('/tech/tickets', query: any(named: 'query'))).thenAnswer((_) async => listJson([]));
    await tester.tap(find.text('إعادة المحاولة'));
    await settle(tester);
    expect(find.text('لا توجد تذاكر مسندة إليك الآن.'), findsOneWidget);
  });

  testWidgets('changes status with only the allowed moves and an internal note', (tester) async {
    when(() => api.post('/tickets/11/status', data: any(named: 'data')))
        .thenAnswer((_) async => {'data': ticketJson(status: 'testing', statusLabel: 'قيد الاختبار'), 'whatsapp_url': null});
    await pumpSiyanati(tester, auth: MockAuthRepository(), restoredUser: techUser, api: api);
    await tapKey(tester, 'ticket-11');
    await tapKey(tester, 'changeStatus');

    expect(find.byKey(const Key('status-testing')), findsOneWidget);
    expect(find.byKey(const Key('status-delivered')), findsNothing);
    await tapKey(tester, 'status-testing');
    await tester.enterText(find.byKey(const Key('statusNote')), 'تم تبديل الشاشة');
    await tester.tap(find.byType(Switch));
    await tapKey(tester, 'saveStatus');

    final sent = verify(() => api.post('/tickets/11/status', data: captureAny(named: 'data'))).captured.single as Map;
    expect(sent['status'], 'testing');
    expect(sent['note'], 'تم تبديل الشاشة');
    expect(sent['is_public'], false);
    expect(find.text('تم تغيير الحالة'), findsOneWidget);
  });

  testWidgets('shows the server refusal of an illegal move', (tester) async {
    when(() => api.post('/tickets/11/status', data: any(named: 'data'))).thenThrow(
      ApiException(
        ApiErrorKind.validation,
        statusCode: 422,
        fieldErrors: {
          'status': ['لا يمكن نقل التذكرة من «قيد الإصلاح» إلى «قيد الاختبار».'],
        },
      ),
    );
    await pumpSiyanati(tester, auth: MockAuthRepository(), restoredUser: techUser, api: api);
    await tapKey(tester, 'ticket-11');
    await tapKey(tester, 'changeStatus');
    await tapKey(tester, 'status-testing');
    await tapKey(tester, 'saveStatus');
    expect(find.textContaining('لا يمكن نقل التذكرة'), findsOneWidget);
  });

  testWidgets('reveals the lock code after confirmation and hides it again (never cached)', (tester) async {
    when(() => api.post('/tickets/11/reveal-lock')).thenAnswer((_) async => {'lock_type': 'pin', 'lock_code': '908172'});
    await pumpSiyanati(tester, auth: MockAuthRepository(), restoredUser: techUser, api: api);
    await tapKey(tester, 'ticket-11');
    await tapKey(tester, 'revealLock');
    expect(find.textContaining('سيُسجَّل'), findsOneWidget);
    await tapKey(tester, 'confirmReveal');
    expect(find.text('908172'), findsOneWidget);

    await tester.pump(const Duration(seconds: 31));
    await settle(tester);
    expect(find.text('908172'), findsNothing);
    verify(() => api.post('/tickets/11/reveal-lock')).called(1);
  });

  testWidgets('sends a quote in shekels as agorot and offers WhatsApp', (tester) async {
    when(() => api.get('/tickets/11', query: any(named: 'query')))
        .thenAnswer((_) async => {'data': ticketJson(status: 'diagnosing', statusLabel: 'قيد الفحص')});
    when(() => api.post('/tickets/11/quote', data: any(named: 'data')))
        .thenAnswer((_) async => {'data': ticketJson(status: 'waiting_approval'), 'whatsapp_url': 'https://wa.me/970590000000?text=x'});
    await pumpSiyanati(tester, auth: MockAuthRepository(), restoredUser: techUser, api: api);
    await tapKey(tester, 'ticket-11');
    await tapKey(tester, 'sendQuote');

    await tester.enterText(find.byKey(const Key('qDesc0')), 'شاشة أصلية');
    await tester.enterText(find.byKey(const Key('qPrice0')), '180.5');
    await tapKey(tester, 'addLine');
    await tester.enterText(find.byKey(const Key('qDesc1')), 'أجرة');
    await tester.enterText(find.byKey(const Key('qQty1')), '2');
    await tester.enterText(find.byKey(const Key('qPrice1')), '٢٠');
    await settle(tester, 3);
    expect(find.text('220.50 ₪'), findsOneWidget);
    await tapKey(tester, 'submitQuote');

    final sent = verify(() => api.post('/tickets/11/quote', data: captureAny(named: 'data'))).captured.single as Map;
    expect(sent['items'], [
      {'description': 'شاشة أصلية', 'qty': 1, 'unit_price': 18050},
      {'description': 'أجرة', 'qty': 2, 'unit_price': 2000},
    ]);
    expect(find.text('فتح واتساب'), findsOneWidget);
  });

  testWidgets('validates quote lines', (tester) async {
    when(() => api.get('/tickets/11', query: any(named: 'query')))
        .thenAnswer((_) async => {'data': ticketJson(status: 'diagnosing', statusLabel: 'قيد الفحص')});
    await pumpSiyanati(tester, auth: MockAuthRepository(), restoredUser: techUser, api: api);
    await tapKey(tester, 'ticket-11');
    await tapKey(tester, 'sendQuote');
    await tapKey(tester, 'submitQuote');
    expect(find.text('هذا الحقل مطلوب'), findsOneWidget);
    expect(find.text('مبلغ غير صالح'), findsOneWidget);
    verifyNever(() => api.post('/tickets/11/quote', data: any(named: 'data')));
  });

  testWidgets('adds a spare part with a client_uuid (compatible parts first)', (tester) async {
    when(() => api.get('/parts', query: any(named: 'query'))).thenAnswer(
      (_) async => {
        'data': [
          {
            'id': 5,
            'name': 'شاشة Galaxy A14',
            'sell_price': 18000,
            'quantity': 4,
            'compatible_models': ['Galaxy A14'],
            'is_low': false,
          },
        ],
      },
    );
    when(() => api.postIdempotent('/tickets/11/parts', data: any(named: 'data'))).thenAnswer((_) async => {'data': {}});
    await pumpSiyanati(tester, auth: MockAuthRepository(), restoredUser: techUser, api: api);
    await tapKey(tester, 'ticket-11');
    await tapKey(tester, 'addPart');
    await tapKey(tester, 'part-5');
    await tapKey(tester, 'confirmPart');

    final sent = verify(() => api.postIdempotent('/tickets/11/parts', data: captureAny(named: 'data'))).captured.single as Map;
    expect(sent['part_id'], 5);
    expect(sent['quantity'], 1);
    expect(sent['client_uuid'], matches(RegExp(r'^[0-9a-f-]{36}$')));
    final q = verify(() => api.get('/parts', query: captureAny(named: 'query'))).captured.first as Map;
    expect(q['model'], 'Galaxy A14');
  });

  testWidgets('keeps the customer message on the ticket while he must answer', (tester) async {
    await pumpSiyanati(tester, auth: MockAuthRepository(), restoredUser: techUser, api: api);
    await tapKey(tester, 'ticket-11');
    expect(find.byKey(const Key('tellCustomer')), findsNothing);

    when(() => api.get('/tickets/11', query: any(named: 'query'))).thenAnswer(
      (_) async => {'data': ticketJson(status: 'waiting_approval', whatsappUrl: 'https://wa.me/970590000000?text=x')},
    );
    await tester.fling(find.byType(ListView).last, const Offset(0, 500), 1000);
    await settle(tester);
    expect(find.byKey(const Key('tellCustomer')), findsOneWidget);
  });

  testWidgets('the open list refreshes by itself: a new ticket shows up without a pull', (tester) async {
    await pumpSiyanati(tester, auth: MockAuthRepository(), restoredUser: techUser, api: api);
    expect(find.text('S-2026-00099'), findsNothing);
    when(() => api.get('/tech/tickets', query: any(named: 'query')))
        .thenAnswer((_) async => listJson([ticketJson(id: 99, number: 'S-2026-00099')]));
    await tester.pump(const Duration(minutes: 1));
    await settle(tester);
    expect(find.text('S-2026-00099'), findsOneWidget);
  });

  testWidgets('renders at 1.3× text scale without overflow', (tester) async {
    tester.platformDispatcher.textScaleFactorTestValue = 1.3;
    addTearDown(tester.platformDispatcher.clearTextScaleFactorTestValue);
    await pumpSiyanati(tester, auth: MockAuthRepository(), restoredUser: techUser, api: api);
    await tapKey(tester, 'ticket-11');
    expect(tester.takeException(), isNull);
  });
}
