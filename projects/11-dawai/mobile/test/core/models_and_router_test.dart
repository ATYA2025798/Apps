import 'package:dawai/core/providers.dart';
import 'package:dawai/core/router/app_router.dart';
import 'package:dawai/features/exchange/data/exchange_models.dart';
import 'package:dawai/features/patient/data/patient_models.dart';
import 'package:flutter_test/flutter_test.dart';

import '../support/test_app.dart';

void main() {
  test('role-based redirects', () {
    expect(redirectFor(const AuthUnknown(), '/s/dispense'), '/splash');
    expect(redirectFor(const SignedOut(), '/p/search'), '/login');
    expect(redirectFor(const SignedOut(), '/register'), isNull);
    expect(redirectFor(const Guest(), '/login'), '/p/search');
    expect(redirectFor(const Guest(), '/s/dispense'), '/p/search');
    expect(redirectFor(const SignedIn(pharmacistUser), '/login'), '/s/dispense');
    expect(redirectFor(const SignedIn(pharmacistUser), '/p/search'), '/s/dispense');
    expect(redirectFor(const SignedIn(ownerUser), '/s/exchange'), isNull);
    expect(redirectFor(const SignedIn(patientUser), '/s/dispense'), '/p/search');
    expect(redirectFor(const SignedIn(adminUser), '/s/dispense'), '/unsupported');
  });

  test('public pharmacy rows parse the indicator and never carry quantities', () {
    final p = PharmacyHit.fromJson({'id': 1, 'name': 'صيدلية', 'availability': 'limited', 'distance_km': 1.2, 'lat': 31.5, 'lng': 34.4});
    expect(p.availability, Availability.limited);
    expect(p.distanceKm, 1.2);
    expect(PharmacyHit.fromJson({'id': 2, 'name': 'x', 'availability': '???'}).availability, Availability.none);
  });

  test('transfer actions depend on my side and the status', () {
    Transfer tr(String dir, String status) => Transfer.fromJson({
      'id': 1, 'direction': dir, 'from_pharmacy': {'name': 'أ'}, 'to_pharmacy': {'name': 'ب'}, 'quantity': 2, 'status': status,
    });
    expect(tr('outgoing', 'requested').actions, ['accept', 'reject']);
    expect(tr('outgoing', 'accepted').actions, ['ship']);
    expect(tr('incoming', 'accepted').actions, ['cancel']);
    expect(tr('incoming', 'shipped').actions, ['receive']);
    expect(tr('incoming', 'received').actions, isEmpty);
    expect(tr('outgoing', 'shipped').actions, isEmpty);
  });
}
