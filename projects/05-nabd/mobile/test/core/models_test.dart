import 'package:flutter_test/flutter_test.dart';
import 'package:nabd/features/auth/data/app_user.dart';
import 'package:nabd/features/auth/data/auth_repository.dart';
import 'package:nabd/features/donor/data/models.dart';

import '../support/test_app.dart';

void main() {
  test('parses the donor profile with eligibility and stats', () {
    final p = DonorProfile.fromJson(profileJson(eligible: false, daysLeft: 46, total: 56, next: '2027-02-01'));
    expect(p.bloodType, 'O+');
    expect(p.eligibility.eligible, isFalse);
    expect(p.eligibility.daysLeft, 46);
    expect(p.eligibility.nextEligibleAt, DateTime(2027, 2, 1));
    expect(p.lives, 6);
  });

  test('parses a request with my response and the release flag', () {
    final r = BloodRequestItem.fromJson(requestJson(myResponse: 'accepted', released: true));
    expect(r.hospital.phone, '082800000');
    expect(r.unitsRemaining, 2);
    expect(r.myResponse, 'accepted');
    expect(r.released, isTrue);
    expect(r.distanceKm, 1.4);
    expect(r.isOpen, isTrue);
  });

  test('parses notifications and donations', () {
    final n = NotificationItem.fromJson({
      'id': 'abc',
      'read_at': null,
      'created_at': '2026-12-17T08:00:00+00:00',
      'data': {'kind': 'new_request', 'request_id': 11, 'title': 'مطلوب A+', 'body': '...'},
    });
    expect(n.requestId, 11);
    expect(n.read, isFalse);
    final d = DonationItem.fromJson({
      'id': 1,
      'donated_on': '2026-10-08',
      'component': 'whole',
      'hospital': {'name': 'مستشفى'},
    });
    expect(d.donatedOn, DateTime(2026, 10, 8));
  });

  test('maps roles: donors use the app, staff the dashboard', () {
    expect(donorUser.role, UserRole.donor);
    expect(staffUser.role, UserRole.staff);
    final u = AppUser.fromJson({
      'id': 1,
      'name': 'x',
      'phone': '0599',
      'roles': ['donor'],
      'has_donor_profile': false,
    });
    expect(u.hasDonorProfile, isFalse);
    expect(AppUser.fromJson(u.copyWith(hasDonorProfile: true).toJson()).hasDonorProfile, isTrue);
  });

  test('phone helpers normalise Arabic digits and validate like the server', () {
    expect(normalizeDigits('٠٥٩٩ ١٢٣ ٤٥٦'), '0599123456');
    expect(isValidPhone('0599123456'), isTrue);
    expect(isValidPhone('+970599123456'), isTrue);
    expect(isValidPhone('12345'), isFalse);
  });
}
