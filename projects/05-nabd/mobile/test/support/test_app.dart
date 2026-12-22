import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart' show Key, Scrollable;
import 'package:mocktail/mocktail.dart';
import 'package:nabd/app.dart';
import 'package:nabd/core/location.dart';
import 'package:nabd/core/network/api_client.dart';
import 'package:nabd/core/network/api_exception.dart';
import 'package:nabd/core/providers.dart';
import 'package:nabd/core/push/push_service.dart';
import 'package:nabd/core/storage/prefs.dart';
import 'package:nabd/features/auth/data/app_user.dart';
import 'package:nabd/features/auth/data/auth_repository.dart';
import 'package:nabd/features/donor/data/donor_repository.dart';
import 'package:nabd/features/donor/data/models.dart';
import 'package:nabd/features/donor/presentation/request_detail_screen.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'fake_push.dart';

class MockAuthRepository extends Mock implements AuthRepository {}

class MockApi extends Mock implements ApiClient {}

class MockDonorRepository extends Mock implements DonorRepository {}

class FakeLocation implements LocationService {
  FakeLocation([this.result]);

  final ({double lat, double lng})? result;

  @override
  Future<({double lat, double lng})?> approximate() async => result;
}

const donorUser = AppUser(id: 7, name: 'سامي التجريبي', phone: '0599000001', roles: ['donor'], hasDonorProfile: true);
const newDonorUser = AppUser(id: 8, name: 'متبرع', phone: '0599000002', roles: ['donor']);
const staffUser = AppUser(id: 2, name: 'موظف', phone: '0590000002', roles: ['hospital_staff']);

Map<String, dynamic> profileJson({
  bool eligible = true,
  int daysLeft = 0,
  int total = 0,
  String? next,
  bool available = true,
  int donations = 2,
}) => {
  'id': 1,
  'name': 'سامي التجريبي',
  'phone': '0599000001',
  'gender': 'male',
  'birth_year': 1990,
  'blood_type': 'O+',
  'city': 'غزة',
  'lat': 31.52,
  'lng': 34.45,
  'available': available,
  'notify_radius_km': 15,
  'last_donation_at': '2026-10-08',
  'last_donation_component': 'whole',
  'eligibility': {
    'eligible': eligible,
    'next_eligible_at': next,
    'days_left': daysLeft,
    'waiting_days_total': total,
    'last_donation_on': '2026-10-08',
  },
  'stats': {'donations': donations, 'lives': donations * 3},
};

Map<String, dynamic> requestJson({
  int id = 11,
  String urgency = 'critical',
  String? myResponse,
  bool canAccept = true,
  String status = 'open',
  bool released = false,
  int coming = 0,
}) => {
  'coming': coming,
  'id': id,
  'blood_type': 'A+',
  'component': 'whole',
  'urgency': urgency,
  'units_needed': 3,
  'units_received': 1,
  'units_remaining': 2,
  'patient_initials': 'م.ع',
  'department': 'الطوارئ',
  'status': status,
  'expires_at': '2026-12-18T08:00:00+00:00',
  'hospital': {
    'id': 1,
    'name': 'مستشفى الأمل التجريبي',
    'city': 'غزة',
    'address': 'شارع الوحدة',
    'blood_bank_phone': '082800000',
    'lat': 31.52,
    'lng': 34.45,
  },
  'distance_km': 1.4,
  'can_accept': canAccept,
  'my_response': myResponse == null ? null : {'status': myResponse, 'released_at': released ? '2026-12-17T09:00:00+00:00' : null},
};

DonorProfile profile({bool eligible = true, int daysLeft = 0, int total = 0, String? next, bool available = true, int donations = 2}) =>
    DonorProfile.fromJson(
      profileJson(eligible: eligible, daysLeft: daysLeft, total: total, next: next, available: available, donations: donations),
    );

BloodRequestItem request({
  int id = 11,
  String urgency = 'critical',
  String? myResponse,
  bool canAccept = true,
  String status = 'open',
  bool released = false,
  int coming = 0,
}) => BloodRequestItem.fromJson(
  requestJson(id: id, urgency: urgency, myResponse: myResponse, canAccept: canAccept, status: status, released: released, coming: coming),
);

/// Default donor repository answers (override per test with `when`).
MockDonorRepository donorRepo({DonorProfile? p, List<BloodRequestItem>? nearby}) {
  final repo = MockDonorRepository();
  when(() => repo.profile()).thenAnswer((_) async => (profile: p ?? profile(), stale: false));
  when(() => repo.nearby()).thenAnswer((_) async => (items: nearby ?? [request()], stale: false));
  when(() => repo.notifications()).thenAnswer((_) async => (items: <NotificationItem>[], unread: 0));
  when(() => repo.donations()).thenAnswer((_) async => (items: <DonationItem>[], count: 0, lives: 0, stale: false));
  when(() => repo.cities()).thenAnswer((_) async => ['غزة', 'خانيونس', 'رفح']);
  return repo;
}

/// Scrolls a widget into view, then taps it.
Future<void> tapKey(WidgetTester tester, String key) async {
  if (find.byKey(Key(key)).evaluate().isEmpty) {
    // lazily built list: scroll the main list until the widget exists
    await tester.scrollUntilVisible(find.byKey(Key(key)), 300, scrollable: find.byType(Scrollable).first);
  }
  await tester.ensureVisible(find.byKey(Key(key)));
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

/// Pumps the real app with fakes for auth, network, storage, location and launchers.
Future<Prefs> pumpNabd(
  WidgetTester tester, {
  required MockAuthRepository auth,
  AppUser? restoredUser,
  MockDonorRepository? repo,
  String locale = 'ar',
  String theme = 'system',
  List<Uri>? launched,
  Stream<void> ticks = const Stream<void>.empty(),
  FakePush? push,
  MockApi? api,
}) async {
  registerFallbackValue(donorUser);
  registerFallbackValue(<String, dynamic>{});
  SharedPreferences.setMockInitialValues({'locale': locale, 'theme': theme});
  final prefs = await Prefs.load();
  when(() => auth.restore()).thenAnswer((_) async => restoredUser);
  when(() => auth.refresh()).thenThrow(ApiException(ApiErrorKind.network));
  when(() => auth.remember(any())).thenAnswer((_) async {});

  await tester.pumpWidget(
    ProviderScope(
      overrides: [
        prefsProvider.overrideWithValue(prefs),
        authRepositoryProvider.overrideWithValue(auth),
        apiClientProvider.overrideWithValue(api ?? MockApi()),
        pushServiceProvider.overrideWithValue(push ?? FakePush()),
        donorRepositoryProvider.overrideWithValue(repo ?? donorRepo()),
        connectivityProvider.overrideWith((ref) => Stream.value(true)),
        pollTickProvider.overrideWithValue(ticks),
        locationServiceProvider.overrideWithValue(FakeLocation((lat: 31.52, lng: 34.45))),
        launcherProvider.overrideWithValue((uri) async {
          launched?.add(uri);
          return true;
        }),
      ],
      child: const NabdApp(),
    ),
  );
  await settle(tester);
  return prefs;
}
