import 'package:flutter_test/flutter_test.dart';
import 'package:liyaqa/features/reception/data/access_rules.dart';

import '../support/test_app.dart';

/// Same cases as the backend's tests/Unit/AccessRulesTest.php — the offline door must agree with the server.
void main() {
  final men = SectionRule.fromJson(sectionJson());
  const member = (isActive: true, sectionId: 1);
  SubSnapshot sub({
    String status = 'active',
    String start = '2026-12-01',
    String end = '2026-12-30',
    List<List<String>> freezes = const [],
  }) => SubSnapshot.fromJson({'id': 7, 'status': status, 'start_date': start, 'end_date': end, 'freezes': freezes});

  AccessDecision eval(List<SubSnapshot> subs, {SectionRule? section, ({bool isActive, int sectionId})? m = member, DateTime? at}) =>
      evaluateAccess(member: m, subscriptions: subs, section: section ?? men, at: at ?? saturday10);

  test('allows a valid subscription and counts days left including today', () {
    final d = eval([sub()]);
    expect(d.allowed, isTrue);
    expect(d.daysLeft, 12);
    expect(eval([sub(end: '2026-12-19')]).daysLeft, 1);
  });

  test('denies with the right reason', () {
    expect(eval(const [], m: null).reason, DenyReason.unknownCard);
    expect(eval([sub()], m: (isActive: false, sectionId: 1)).reason, DenyReason.inactiveMember);
    expect(eval(const []).reason, DenyReason.noSubscription);
    expect(eval([sub(start: '2026-11-01', end: '2026-12-18')]).reason, DenyReason.expired);
    expect(eval([sub(status: 'expired', start: '2026-11-01', end: '2026-11-30')]).reason, DenyReason.expired);
    expect(eval([sub(start: '2026-12-20', end: '2027-01-18')]).reason, DenyReason.notStarted);
    expect(
      eval([
        sub(
          end: '2027-01-05',
          freezes: [
            ['2026-12-18', '2026-12-22'],
          ],
        ),
      ]).reason,
      DenyReason.frozen,
    );
    expect(eval([sub(status: 'frozen')]).reason, DenyReason.frozen);
    expect(eval([sub(status: 'cancelled')]).reason, DenyReason.cancelled);
    expect(eval([sub()], section: SectionRule.fromJson(sectionJson(id: 2, kind: 'women'))).reason, DenyReason.wrongSection);
    expect(
      eval(
        [sub()],
        section: SectionRule.fromJson(
          sectionJson(
            hours: {
              'sat': [
                ['16:00', '23:00'],
              ],
            },
          ),
        ),
      ).reason,
      DenyReason.outsideHours,
    );
  });

  test('a mixed section accepts everyone; a renewal starting today wins over an expired one', () {
    expect(eval([sub()], section: SectionRule.fromJson(sectionJson(id: 3, kind: 'mixed'))).allowed, isTrue);
    final d = eval([
      sub(status: 'expired', start: '2026-11-19', end: '2026-12-18'),
      SubSnapshot.fromJson({'id': 8, 'status': 'active', 'start_date': '2026-12-19', 'end_date': '2027-01-17'}),
    ]);
    expect(d.allowed, isTrue);
    expect(d.subscriptionId, 8);
    expect(d.daysLeft, 30);
  });

  test('opening hours: end is exclusive, missing day is closed, two intervals work', () {
    final h = SectionRule.fromJson(
      sectionJson(
        hours: {
          'sat': [
            ['06:00', '14:00'],
            ['16:00', '23:00'],
          ],
          'fri': [],
        },
      ),
    );
    expect(h.isOpenAt(DateTime(2026, 12, 19, 13, 59)), isTrue);
    expect(h.isOpenAt(DateTime(2026, 12, 19, 14)), isFalse);
    expect(h.isOpenAt(DateTime(2026, 12, 19, 16, 30)), isTrue);
    expect(h.isOpenAt(DateTime(2026, 12, 18, 12)), isFalse); // Friday
    expect(h.isOpenAt(DateTime(2026, 12, 20, 12)), isFalse); // Sunday missing
  });

  test('date helpers', () {
    expect(ymd(DateTime(2026, 1, 5)), '2026-01-05');
    expect(daysBetween('2026-12-30', '2027-01-02'), 3);
    expect(DenyReasonApi.fromApi('outside_hours'), DenyReason.outsideHours);
    expect(DenyReason.wrongSection.api, 'wrong_section');
  });
}
