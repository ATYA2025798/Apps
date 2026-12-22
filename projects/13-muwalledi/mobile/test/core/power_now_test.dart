import 'package:flutter_test/flutter_test.dart';
import 'package:muwalledi/core/util/power_now.dart';

Map<String, dynamic> window(String from, String to, [List<int> days = const [0, 1, 2, 3, 4, 5, 6]]) => {
  'days': days,
  'starts_at': from,
  'ends_at': to,
};

void main() {
  test('no published schedule means unknown, not off', () => expect(PowerNow.from([], DateTime(2026, 12, 22)), isNull));

  test('on inside the window until its end, off outside it with the next start', () {
    final s = [window('16:00', '23:59')];
    final on = PowerNow.from(s, DateTime(2026, 12, 22, 17))!;
    expect((on.on, on.changesAt), (true, DateTime(2026, 12, 22, 23, 59)));
    final off = PowerNow.from(s, DateTime(2026, 12, 22, 9))!;
    expect((off.on, off.changesAt), (false, DateTime(2026, 12, 22, 16)));
  });

  test('a window that crosses midnight belongs to the day it started', () {
    final s = [
      window('18:00', '02:00', [2]),
    ]; // Tuesday 2026-12-22
    expect(PowerNow.from(s, DateTime(2026, 12, 23, 1))!.on, isTrue);
    expect(PowerNow.from(s, DateTime(2026, 12, 22, 1))!.on, isFalse);
    expect(PowerNow.from(s, DateTime(2026, 12, 23, 2))!.changesAt, DateTime(2026, 12, 29, 18));
  });

  Map<String, dynamic> notice(DateTime from, DateTime? to, [String type = 'planned_outage']) => {
    'type': type,
    'starts_at': from.toUtc().toIso8601String(),
    'ends_at': to?.toUtc().toIso8601String(),
  };

  test('an announced outage beats the schedule', () {
    final s = [window('16:00', '23:59')];
    final out = [notice(DateTime(2026, 12, 26, 16), DateTime(2026, 12, 26, 19))];
    final during = PowerNow.from(s, DateTime(2026, 12, 26, 17), announcements: out)!;
    expect(
      (during.on, during.outage, during.outageUntil, during.changesAt),
      (false, true, DateTime(2026, 12, 26, 19), DateTime(2026, 12, 26, 19)),
    );
    expect(PowerNow.from(s, DateTime(2026, 12, 26, 20), announcements: out)!.on, isTrue);
    expect(PowerNow.from(s, DateTime(2026, 12, 26, 10), announcements: out)!.outage, isFalse);
  });

  test('power stops at the next outage; an outage without an end stays off; plain notices change nothing', () {
    final s = [window('16:00', '23:59')];
    final now = DateTime(2026, 12, 26, 17);
    final later = PowerNow.from(s, now, announcements: [notice(DateTime(2026, 12, 26, 18), DateTime(2026, 12, 26, 19))])!;
    expect((later.on, later.changesAt), (true, DateTime(2026, 12, 26, 18)));
    final open = PowerNow.from(s, now, announcements: [notice(DateTime(2026, 12, 26, 16), null, 'fault')])!;
    expect((open.on, open.outage, open.outageUntil), (false, true, null));
    expect(PowerNow.from(s, now, announcements: [notice(DateTime(2026, 12, 26, 16), null, 'info')])!.on, isTrue);
  });
}
