typedef Span = ({DateTime from, DateTime to});

/// Whether electricity should be on now: the published schedule minus the announced outages and faults
/// (same rule as the server's NetworkStatus). It is a timetable, not a sensor: screens say «حسب الجدول».
class PowerNow {
  const PowerNow({required this.on, this.changesAt, this.outage = false, this.outageUntil});

  final bool on;

  /// When on: the end of the running window. When off: the next start, if there is one within a week.
  final DateTime? changesAt;

  /// Off because of an announced outage, not because of the timetable. [outageUntil] is null when no end was given.
  final bool outage;
  final DateTime? outageUntil;

  /// [announcements] are the ones the server sent for this subscriber's line. Null when no schedule is published.
  static PowerNow? from(List<Map<String, dynamic>> schedules, DateTime now, {List<Map<String, dynamic>> announcements = const []}) {
    if (schedules.isEmpty) return null;
    final scheduled = _scheduled(schedules, now);
    final real = spans(schedules, now, announcements: announcements);
    for (final w in real) {
      if (_covers(w.from, w.to, now)) return PowerNow(on: true, changesAt: w.to);
    }
    final next = real.where((w) => w.from.isAfter(now)).firstOrNull?.from;
    final cuts = _outages(announcements).where((o) => _covers(o.from, o.to, now)).toList();
    final outage = cuts.isNotEmpty && scheduled.any((w) => _covers(w.from, w.to, now));
    return PowerNow(
      on: false,
      changesAt: next,
      outage: outage,
      outageUntil: !outage || cuts.any((o) => o.to == null) ? null : cuts.map((o) => o.to!).reduce((a, b) => a.isAfter(b) ? a : b),
    );
  }

  /// Running windows from yesterday to a week ahead, in order, with announced outages cut out.
  static List<Span> spans(List<Map<String, dynamic>> schedules, DateTime now, {List<Map<String, dynamic>> announcements = const []}) {
    var out = _scheduled(schedules, now);
    for (final o in _outages(announcements)) {
      out = [
        for (final w in out)
          if (!o.from.isBefore(w.to) || (o.to != null && !o.to!.isAfter(w.from)))
            w
          else ...[
            if (o.from.isAfter(w.from)) (from: w.from, to: o.from),
            if (o.to != null && o.to!.isBefore(w.to)) (from: o.to!, to: w.to),
          ],
      ];
    }
    return out;
  }

  static List<Span> _scheduled(List<Map<String, dynamic>> schedules, DateTime now) {
    final all = <Span>[];
    for (final s in schedules) {
      final days = (s['days'] as List).map((d) => int.parse('$d')).toSet();
      for (var offset = -1; offset <= 7; offset++) {
        final day = DateTime(now.year, now.month, now.day + offset);
        if (!days.contains(day.weekday % 7)) continue; // 0 = Sunday
        final start = _at(day, '${s['starts_at']}');
        var end = _at(day, '${s['ends_at']}');
        if (!end.isAfter(start)) end = DateTime(end.year, end.month, end.day + 1, end.hour, end.minute); // crosses midnight
        all.add((from: start, to: end));
      }
    }
    all.sort((a, b) => a.from.compareTo(b.from));
    final joined = <Span>[];
    for (final w in all) {
      if (joined.isNotEmpty && !w.from.isAfter(joined.last.to)) {
        final last = joined.removeLast();
        joined.add((from: last.from, to: w.to.isAfter(last.to) ? w.to : last.to));
      } else {
        joined.add(w);
      }
    }
    return joined;
  }

  static List<({DateTime from, DateTime? to})> _outages(List<Map<String, dynamic>> announcements) => [
    for (final a in announcements)
      if (a['type'] == 'planned_outage' || a['type'] == 'fault')
        (
          from: DateTime.parse(a['starts_at'] as String).toLocal(),
          to: a['ends_at'] == null ? null : DateTime.parse(a['ends_at'] as String).toLocal(),
        ),
  ];

  static bool _covers(DateTime from, DateTime? to, DateTime now) => !now.isBefore(from) && (to == null || now.isBefore(to));

  static DateTime _at(DateTime day, String hhmm) {
    final p = hhmm.split(':');
    return DateTime(day.year, day.month, day.day, int.parse(p[0]), int.parse(p[1]));
  }
}
