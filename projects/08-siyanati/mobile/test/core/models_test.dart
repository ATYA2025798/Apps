import 'package:flutter_test/flutter_test.dart';
import 'package:siyanati/features/auth/data/app_user.dart';
import 'package:siyanati/features/auth/data/auth_repository.dart';
import 'package:siyanati/features/tickets/data/models.dart';

import '../support/test_app.dart';

void main() {
  test('formats and parses money in agorot', () {
    expect(formatMoney(12000), '120 ₪');
    expect(formatMoney(12050), '120.50 ₪');
    expect(formatMoney(null), '—');
    expect(parseMoney('12.5'), 1250);
    expect(parseMoney('١٢٫٥'), 1250);
    expect(parseMoney('12,25'), 1225);
    expect(parseMoney('-1'), isNull);
    expect(parseMoney('abc'), isNull);
  });

  test('extracts the tracking token from the receipt QR', () {
    const token = 'abcdefghijklmnopqrstuvwxyz012345';
    expect(extractTrackingToken('https://shop.example/s/$token'), token);
    expect(extractTrackingToken('http://10.0.2.2:8000/s/$token?x=1'), token);
    expect(extractTrackingToken(token), token);
    expect(extractTrackingToken('https://example.com/other'), isNull);
    expect(extractTrackingToken('https://shop.example/s/short'), isNull);
  });

  test('parses a ticket detail and keeps the lock code out of the model', () {
    final d = TicketDetail.fromJson(
      ticketJson(
        lock: true,
        parts: [
          {
            'id': 1,
            'part': {'id': 5, 'name': 'شاشة'},
            'quantity': 2,
            'unit_price': 18000,
            'total': 36000,
          },
        ],
        quote: {
          'id': 3,
          'status': 'sent',
          'status_label': 'مرسل',
          'items': [
            {'description': 'شاشة', 'qty': 1, 'unit_price': 18000},
          ],
          'total': 18000,
        },
      ),
    );
    expect(d.summary.number, 'S-2026-00011');
    expect(d.summary.hasLockCode, isTrue);
    expect(d.summary.status.label, 'قيد الإصلاح');
    expect(d.allowedNext.map((e) => e.value), ['testing', 'waiting_parts']);
    expect(d.partsTotal, 36000);
    expect(d.quote!.items.single.unitPrice, 18000);
    expect(d.intakeCheck.first.result, 'damaged');
    expect(d.canQuote, isFalse);
    expect(TicketDetail.fromJson(ticketJson(status: 'diagnosing')).canQuote, isTrue);
  });

  test('priority rank and status colours', () {
    final urgent = TicketSummary.fromJson(ticketJson(priority: 'urgent'));
    expect(urgent.priorityRank, 0);
    expect(urgent.status.color.toARGB32(), 0xFF334155);
  });

  test('roles: only technicians use the app', () {
    expect(techUser.userRole, UserRole.technician);
    expect(receptionUser.userRole, UserRole.frontDesk);
    expect(const AppUser(id: 1, name: 'x', phone: '0590000000', role: 'owner').userRole, UserRole.frontDesk);
  });

  test('phone rules and digit normalisation match the backend', () {
    expect(isValidPhone('0599123456'), isTrue);
    expect(isValidPhone('+970599123456'), isTrue);
    expect(isValidPhone('599123456'), isFalse);
    expect(normalizeDigits('٠٥٩٩ ١٢٣ ٤٥٦'), '0599123456');
  });
}
