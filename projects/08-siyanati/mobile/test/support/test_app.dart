import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart' show Key, Offset, Scrollable;
import 'package:mocktail/mocktail.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:siyanati/app.dart';
import 'package:siyanati/core/network/api_client.dart';
import 'package:siyanati/core/network/api_exception.dart';
import 'package:siyanati/core/providers.dart';
import 'package:siyanati/core/storage/prefs.dart';
import 'package:siyanati/features/auth/data/app_user.dart';
import 'package:siyanati/features/auth/data/auth_repository.dart';

class MockAuthRepository extends Mock implements AuthRepository {}

class MockApi extends Mock implements ApiClient {}

const techUser = AppUser(id: 3, name: 'الفني سامي', phone: '0590000003', role: 'technician');
const receptionUser = AppUser(id: 2, name: 'الاستقبال', phone: '0590000002', role: 'receptionist');

/// Scrolls a widget into view, then taps it.
Future<void> tapKey(WidgetTester tester, String key) async {
  final f = find.byKey(Key(key));
  if (f.evaluate().isEmpty) {
    // lazily built list item further down: scroll the main list until it exists
    await tester.dragUntilVisible(f, find.byType(Scrollable).last, const Offset(0, -250));
  }
  await tester.ensureVisible(f);
  await tester.pump();
  await tester.tap(find.byKey(Key(key)));
  await settle(tester);
}

/// Bounded pump (spinners animate forever).
Future<void> settle(WidgetTester tester, [int frames = 20]) async {
  for (var i = 0; i < frames; i++) {
    await tester.pump(const Duration(milliseconds: 100));
  }
}

Map<String, dynamic> ticketJson({
  int id = 11,
  String number = 'S-2026-00011',
  String status = 'repairing',
  String statusLabel = 'قيد الإصلاح',
  String priority = 'normal',
  bool lock = false,
  List<Map<String, dynamic>> allowedNext = const [
    {'value': 'testing', 'label': 'قيد الاختبار', 'color': '#1D4ED8'},
    {'value': 'waiting_parts', 'label': 'بانتظار قطع', 'color': '#A16207'},
  ],
  List<Map<String, dynamic>> parts = const [],
  Map<String, dynamic>? quote,
  String? whatsappUrl,
}) => {
  'id': id,
  'number': number,
  'status': {'value': status, 'label': statusLabel, 'color': '#334155'},
  'priority': {'value': priority, 'label': priority == 'urgent' ? 'مستعجلة' : 'عادية'},
  'problem': 'الشاشة مكسورة بعد سقوط الجهاز',
  'due_at': '2026-12-20T10:00:00+00:00',
  'is_overdue': false,
  'under_warranty': false,
  'lock_type': {'value': lock ? 'pin' : 'none', 'label': lock ? 'رمز أرقام' : 'بلا قفل'},
  'has_lock_code': lock,
  'device': {
    'id': 1,
    'type': 'phone',
    'type_label': 'جوال',
    'brand': 'Samsung',
    'model': 'Galaxy A14',
    'color': 'أسود',
    'imei': '356789012345678',
    'serial': null,
  },
  'customer': {'name': 'زبون تجريبي'},
  'technician': {'id': 3, 'name': 'الفني سامي'},
  'created_at': '2026-12-18T10:00:00+00:00',
  'updated_at': '2026-12-18T12:00:00+00:00',
  'intake_check': [
    {'item': 'screen', 'label': 'الشاشة', 'result': 'damaged', 'result_label': 'معطوب'},
    {'item': 'charging', 'label': 'الشحن', 'result': 'ok', 'result_label': 'سليم'},
  ],
  'accessories': ['شاحن'],
  'intake_notes': null,
  'estimate': 15000,
  'deposit': 0,
  'currency': 'ILS',
  'allowed_next': allowedNext,
  'photos': <Map<String, dynamic>>[],
  'parts': parts,
  'quote': quote,
  'events': [
    {
      'status': 'received',
      'status_label': 'تم الاستلام',
      'note': null,
      'is_public': true,
      'actor': 'staff',
      'by': 'الاستقبال',
      'at': '2026-12-18T10:00:00+00:00',
    },
  ],
  'invoice': null,
  'whatsapp_url': whatsappUrl,
  'tracking_url': 'http://localhost:8000/s/abcdefghijklmnopqrstuvwxyz012345',
};

Map<String, dynamic> listJson(List<Map<String, dynamic>> items) => {
  'data': items,
  'meta': {'total': items.length},
};

/// Pumps the real app with fakes for auth, network and storage.
Future<Prefs> pumpSiyanati(
  WidgetTester tester, {
  required MockAuthRepository auth,
  AppUser? restoredUser,
  MockApi? api,
  String locale = 'ar',
}) async {
  SharedPreferences.setMockInitialValues({'locale': locale});
  final prefs = await Prefs.load();
  when(() => auth.restore()).thenAnswer((_) async => restoredUser);
  when(() => auth.refresh()).thenThrow(ApiException(ApiErrorKind.network));

  await tester.pumpWidget(
    ProviderScope(
      overrides: [
        prefsProvider.overrideWithValue(prefs),
        authRepositoryProvider.overrideWithValue(auth),
        apiClientProvider.overrideWithValue(api ?? MockApi()),
        connectivityProvider.overrideWith((ref) => Stream.value(true)),
      ],
      child: const SiyanatiApp(),
    ),
  );
  await settle(tester);
  return prefs;
}
