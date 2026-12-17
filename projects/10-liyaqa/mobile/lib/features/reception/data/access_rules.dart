/// Door rule — the same as the backend's App\Domain\AccessRules (keep them in sync):
/// allowed only when a non-cancelled subscription covers the day and is not frozen, the scanning section is the
/// member's section (a mixed section accepts everyone) and that section is open now.
///
/// Dates are compared as "yyyy-MM-dd" strings in the device's local time — reception devices must be set to the
/// gym's timezone (Asia/Gaza), which is the default for phones in the gym.
library;

enum DenyReason { unknownCard, inactiveMember, noSubscription, notStarted, expired, frozen, cancelled, wrongSection, outsideHours }

extension DenyReasonApi on DenyReason {
  String get api => switch (this) {
    DenyReason.unknownCard => 'unknown_card',
    DenyReason.inactiveMember => 'inactive_member',
    DenyReason.noSubscription => 'no_subscription',
    DenyReason.notStarted => 'not_started',
    DenyReason.expired => 'expired',
    DenyReason.frozen => 'frozen',
    DenyReason.cancelled => 'cancelled',
    DenyReason.wrongSection => 'wrong_section',
    DenyReason.outsideHours => 'outside_hours',
  };

  static DenyReason? fromApi(String? v) => DenyReason.values.where((r) => r.api == v).firstOrNull;
}

class SubSnapshot {
  const SubSnapshot({
    required this.id,
    required this.status,
    required this.startDate,
    required this.endDate,
    this.freezes = const [],
    this.plan,
  });

  factory SubSnapshot.fromJson(Map<String, dynamic> j) => SubSnapshot(
    id: j['id'] as int,
    status: j['status'] as String,
    startDate: j['start_date'] as String,
    endDate: j['end_date'] as String,
    plan: j['plan'] as String?,
    freezes: [for (final f in (j['freezes'] as List? ?? const [])) (from: (f as List)[0] as String, to: f[1] as String)],
  );

  final int id;
  final String status;
  final String startDate;
  final String endDate;
  final String? plan;
  final List<({String from, String to})> freezes;

  Map<String, dynamic> toJson() => {
    'id': id,
    'status': status,
    'start_date': startDate,
    'end_date': endDate,
    'plan': plan,
    'freezes': [
      for (final f in freezes) [f.from, f.to],
    ],
  };

  bool frozenOn(String date) =>
      freezes.any((f) => f.from.compareTo(date) <= 0 && f.to.compareTo(date) >= 0) || (status == 'frozen' && freezes.isEmpty);
}

class SectionRule {
  const SectionRule({required this.id, required this.kind, required this.hours});

  /// hours: {"sat": [["06:00","23:00"]], ...} — missing or empty day = closed.
  factory SectionRule.fromJson(Map<String, dynamic> j) => SectionRule(
    id: j['id'] as int,
    kind: j['kind'] as String,
    hours: {
      for (final e in ((j['opening_hours'] as Map?) ?? const {}).entries)
        e.key as String: [for (final i in (e.value as List)) (from: (i as List)[0] as String, to: i[1] as String)],
    },
  );

  final int id;
  final String kind;
  final Map<String, List<({String from, String to})>> hours;

  static const _days = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun']; // DateTime.weekday 1..7

  bool isOpenAt(DateTime local) {
    final day = _days[local.weekday - 1];
    final m = local.hour * 60 + local.minute;
    return (hours[day] ?? const []).any((i) => m >= _min(i.from) && m < _min(i.to));
  }

  static int _min(String hhmm) {
    final p = hhmm.split(':');
    return int.parse(p[0]) * 60 + int.parse(p[1]);
  }
}

class AccessDecision {
  const AccessDecision.allowed({required this.subscriptionId, required this.endDate, required this.daysLeft}) : reason = null;

  const AccessDecision.denied(this.reason, {this.subscriptionId, this.endDate}) : daysLeft = null;

  final DenyReason? reason;
  final int? subscriptionId;
  final String? endDate;
  final int? daysLeft;

  bool get allowed => reason == null;
}

String ymd(DateTime d) => '${d.year.toString().padLeft(4, '0')}-${d.month.toString().padLeft(2, '0')}-${d.day.toString().padLeft(2, '0')}';

int daysBetween(String a, String b) => DateTime.utc(_y(b), _m(b), _d(b)).difference(DateTime.utc(_y(a), _m(a), _d(a))).inDays;

int _y(String s) => int.parse(s.substring(0, 4));
int _m(String s) => int.parse(s.substring(5, 7));
int _d(String s) => int.parse(s.substring(8, 10));

/// [member] null = unknown card. [at] is local time.
AccessDecision evaluateAccess({
  required ({bool isActive, int sectionId})? member,
  required List<SubSnapshot> subscriptions,
  required SectionRule section,
  required DateTime at,
}) {
  if (member == null) return const AccessDecision.denied(DenyReason.unknownCard);
  if (!member.isActive) return const AccessDecision.denied(DenyReason.inactiveMember);

  final date = ymd(at);
  final live = subscriptions.where((s) => s.status != 'cancelled').toList();
  final covering = live.where((s) => s.startDate.compareTo(date) <= 0 && s.endDate.compareTo(date) >= 0).toList();

  if (covering.isEmpty) {
    if (subscriptions.any((s) => s.status == 'cancelled' && s.startDate.compareTo(date) <= 0 && s.endDate.compareTo(date) >= 0)) {
      return const AccessDecision.denied(DenyReason.cancelled);
    }
    if (live.any((s) => s.startDate.compareTo(date) > 0)) return const AccessDecision.denied(DenyReason.notStarted);
    final past = live.where((s) => s.endDate.compareTo(date) < 0).map((s) => s.endDate).toList()..sort();
    if (past.isNotEmpty) return AccessDecision.denied(DenyReason.expired, endDate: past.last);
    return const AccessDecision.denied(DenyReason.noSubscription);
  }

  covering.sort((a, b) => b.endDate.compareTo(a.endDate));
  final sub = covering.first;
  if (sub.status == 'expired') return AccessDecision.denied(DenyReason.expired, subscriptionId: sub.id, endDate: sub.endDate);
  if (sub.frozenOn(date)) return AccessDecision.denied(DenyReason.frozen, subscriptionId: sub.id, endDate: sub.endDate);
  if (member.sectionId != section.id && section.kind != 'mixed') {
    return AccessDecision.denied(DenyReason.wrongSection, subscriptionId: sub.id, endDate: sub.endDate);
  }
  if (!section.isOpenAt(at)) return AccessDecision.denied(DenyReason.outsideHours, subscriptionId: sub.id, endDate: sub.endDate);
  return AccessDecision.allowed(subscriptionId: sub.id, endDate: sub.endDate, daysLeft: daysBetween(date, sub.endDate) + 1);
}
