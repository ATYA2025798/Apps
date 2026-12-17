import 'package:academia/core/config.dart';
import 'package:academia/features/academy/data/models.dart';
import 'package:academia/features/auth/data/app_user.dart';
import 'package:academia/features/auth/data/auth_repository.dart';
import 'package:academia/features/student/presentation/home_screen.dart';
import 'package:academia/features/trainer/data/trainer_models.dart';
import 'package:flutter_test/flutter_test.dart';

import '../support/test_app.dart';

void main() {
  group('attendance QR payload check', () {
    test('accepts the backend format only', () {
      expect(looksLikeAttendanceQr('ACA1.11.1766156145.abcDEF12.c2ln'), isTrue);
      expect(looksLikeAttendanceQr(' ACA1.11.1766156145.n.s '), isTrue);
      expect(looksLikeAttendanceQr('ACA2.11.1766156145.n.s'), isFalse);
      expect(looksLikeAttendanceQr('ACA1.x.1766156145.n.s'), isFalse);
      expect(looksLikeAttendanceQr('https://example.com'), isFalse);
      expect(looksLikeAttendanceQr(''), isFalse);
    });
  });

  group('QR rotation', () {
    final t0 = DateTime(2026, 12, 19, 16);

    test('refreshes every rotate_seconds', () {
      final r = QrRotation(fetchedAt: t0, rotateSeconds: 30, expiresAt: t0.add(const Duration(seconds: 45)));
      expect(r.secondsLeft(t0), 30);
      expect(r.secondsLeft(t0.add(const Duration(seconds: 29, milliseconds: 100))), 1);
      expect(r.due(t0.add(const Duration(seconds: 29))), isFalse);
      expect(r.due(t0.add(const Duration(seconds: 30))), isTrue);
      expect(r.progress(t0), 1.0);
      expect(r.progress(t0.add(const Duration(seconds: 15))), closeTo(.5, .01));
    });

    test('never waits past 5 s before the payload expires (slow clock / short TTL)', () {
      final r = QrRotation(fetchedAt: t0, rotateSeconds: 30, expiresAt: t0.add(const Duration(seconds: 20)));
      expect(r.nextAt, t0.add(const Duration(seconds: 15)));
      expect(r.due(t0.add(const Duration(seconds: 15))), isTrue);
    });
  });

  group('parsing', () {
    test('user roles route students and trainers', () {
      expect(AppUser.fromJson({'id': 1, 'name': 'x', 'phone': '0590000004', 'roles': ['student'], 'student_id': 3}).role, UserRole.student);
      expect(AppUser.fromJson({'id': 1, 'name': 'x', 'phone': '0590000003', 'roles': ['trainer'], 'trainer_id': 2}).role, UserRole.trainer);
      expect(AppUser.fromJson({'id': 1, 'name': 'x', 'phone': '0590000001', 'roles': ['registrar']}).role, UserRole.staff);
      expect(AppUser.fromJson(studentUser.toJson()).studentId, 1);
    });

    test('enrollment, installment, certificate and session JSON', () {
      final e = Enrollment.fromJson(enrollmentJson(attendance: 75, grade: null, blockers: const []));
      expect(e.attendanceOk, isFalse); // course minimum is 80
      expect(e.gradeOk, isTrue);
      expect(e.eligible, isTrue);
      expect(e.group.nextSession?.number, 3);

      final i = Installment.fromJson(installmentJson(state: 'paid', receipt: 'RC-1'));
      expect(i.isPaid, isTrue);
      expect(i.paidAt, isNotNull);

      final c = Certificate.fromJson(certificateJson(revoked: true));
      expect(c.revoked, isTrue);
      expect(c.serial, 'ACA-2026-000001');

      final s = Session.fromJson(sessionJson(myStatus: 'present'));
      expect(s.myStatusLabel, 'حاضر');
      expect(s.courseTitle, 'تطوير تطبيقات الجوال باستخدام Flutter');
      expect(s.startsAt.isUtc, isTrue);
    });

    test('money formatting and unpaid totals per currency', () {
      expect(formatMoney(31700, 'ILS'), '317.00 ₪');
      expect(formatMoney(12000, 'USD'), r'120.00 $');
      final items = [
        Installment.fromJson(installmentJson(id: 1, state: 'paid')),
        Installment.fromJson(installmentJson(id: 2)),
        Installment.fromJson({...installmentJson(id: 3, state: 'overdue'), 'currency': 'USD', 'amount_minor': 5000}),
      ];
      expect(unpaidTotals(items), {'ILS': 31700, 'USD': 5000});
    });
  });

  group('next session', () {
    test('prefers an open session, else the first one not yet over', () {
      final now = DateTime.utc(2026, 12, 19, 13);
      final closed = Session.fromJson(sessionJson(id: 1, status: 'closed', date: '2026-12-16'));
      final later = Session.fromJson(sessionJson(id: 2, date: '2026-12-21'));
      final open = Session.fromJson(sessionJson(id: 3, status: 'open'));
      expect(nextSessionFor([closed, later, open], now)?.id, 3);
      expect(nextSessionFor([closed, later], now)?.id, 2);
      expect(nextSessionFor([closed], now), isNull);
    });
  });

  group('input helpers', () {
    test('phone validation and digit normalisation', () {
      expect(isValidPhone('0590000004'), isTrue);
      expect(isValidPhone('+970590000004'), isTrue);
      expect(isValidPhone('12345'), isFalse);
      expect(normalizeDigits('٠٥٩ ٠٠٠ ٠٠٠٤'), '0590000004');
      expect(normalizeDigits('۰۵۹۰۰۰۰۰۰۴'), '0590000004');
    });

    test('web base URL is derived from the API URL', () {
      expect(AppConfig.webBaseUrl, 'http://10.0.2.2:8000');
    });
  });
}
