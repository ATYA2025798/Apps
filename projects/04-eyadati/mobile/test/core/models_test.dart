import 'package:eyadati/core/router/app_router.dart';
import 'package:eyadati/core/providers.dart';
import 'package:eyadati/features/auth/data/app_user.dart';
import 'package:eyadati/features/auth/data/auth_repository.dart';
import 'package:eyadati/features/booking/data/models.dart';
import 'package:eyadati/features/ticket/data/ticket_repository.dart';
import 'package:flutter_test/flutter_test.dart';

import '../support/test_app.dart';

void main() {
  test('phone validation matches the backend (local 05XXXXXXXX or E.164)', () {
    expect(isValidPhone('0591234567'), isTrue);
    expect(isValidPhone('+970591234567'), isTrue);
    expect(isValidPhone('591234567'), isFalse);
    expect(normalizeDigits('٠٥٩ ١٢٣ ٤٥٦٧'), '0591234567');
  });

  test('roles map to the right part of the app', () {
    expect(patientUser.role, UserRole.patient);
    expect(doctorUser.role, UserRole.doctor);
    expect(staffUser.role, UserRole.staff);
    expect(AppUser.fromJson(doctorUser.toJson()).doctorId, 1);
  });

  test('router sends each role home', () {
    expect(redirectFor(const AuthUnknown(), '/patient'), '/splash');
    expect(redirectFor(const SignedOut(), '/patient'), '/login');
    expect(redirectFor(const SignedIn(patientUser), '/login'), '/patient');
    expect(redirectFor(const SignedIn(patientUser), '/patient/book'), isNull);
    expect(redirectFor(const SignedIn(doctorUser), '/patient'), '/doctor');
    expect(redirectFor(const SignedIn(staffUser), '/doctor'), '/unsupported');
  });

  test('fee is shown in major units', () {
    expect(Doctor.fromJson({'id': 1, 'name': 'د', 'fee': 5000, 'currency': 'ILS'}).feeLabel, '50 ₪');
    expect(Doctor.fromJson({'id': 1, 'name': 'د', 'fee': 4550, 'currency': 'USD'}).feeLabel, '45.50 USD');
  });

  test('"3 before you" rule', () {
    MyTicket tk(int? ahead, [String status = 'waiting']) =>
        MyTicket.fromJson({...myQueueJson()['tickets'][0] as Map<String, dynamic>, 'ahead': ahead, 'status': status});
    expect(tk(3).approaching, isTrue);
    expect(tk(4).approaching, isFalse);
    expect(tk(0).approaching, isTrue);
    expect(tk(null, 'called').approaching, isFalse);
    expect(tk(null, 'called').isCalled, isTrue);
    expect(tk(2, 'done').isOpen, isFalse);
  });
}
