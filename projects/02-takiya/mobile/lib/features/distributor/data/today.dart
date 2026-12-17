/// Portion = f(members), same tiers as the server setting (sent with /distributor/today).
class PortionRules {
  const PortionRules(this.tiers);

  factory PortionRules.fromJson(List<dynamic>? json) => PortionRules([
    for (final t in (json ?? const []).cast<Map<String, dynamic>>()) (max: t['max'] as int?, portions: t['portions'] as int),
  ]);

  /// Spec default: 1–3 → 1, 4–6 → 2, 7+ → 3.
  static const fallback = PortionRules([(max: 3, portions: 1), (max: 6, portions: 2), (max: null, portions: 3)]);

  final List<({int? max, int portions})> tiers;

  int portionsFor(int members) {
    final list = tiers.isEmpty ? fallback.tiers : tiers;
    final m = members < 1 ? 1 : members;
    for (final t in list) {
      if (t.max == null || m <= t.max!) return t.portions;
    }
    return list.last.portions;
  }

  List<Map<String, dynamic>> toJson() => [
    for (final t in tiers) {'max': t.max, 'portions': t.portions},
  ];
}

class TodayBatch {
  const TodayBatch({required this.id, required this.date, required this.dish, required this.status, required this.portionsCooked});

  factory TodayBatch.fromJson(Map<String, dynamic> j) => TodayBatch(
    id: j['id'] as int,
    date: j['date'] as String,
    dish: j['dish'] as String,
    status: j['status'] as String,
    portionsCooked: j['portions_cooked'] as int,
  );

  final int id;
  final String date;
  final String dish;
  final String status;
  final int portionsCooked;

  Map<String, dynamic> toJson() => {'id': id, 'date': date, 'dish': dish, 'status': status, 'portions_cooked': portionsCooked};
}

/// GET /distributor/today for the chosen point (cached in prefs so the scanner works offline).
class Today {
  const Today({
    required this.pointId,
    required this.pointName,
    required this.batch,
    required this.allocation,
    required this.distributed,
    required this.rules,
  });

  factory Today.fromJson(Map<String, dynamic> j) => Today(
    pointId: (j['point'] as Map)['id'] as int,
    pointName: (j['point'] as Map)['name'] as String,
    batch: j['batch'] == null ? null : TodayBatch.fromJson((j['batch'] as Map).cast<String, dynamic>()),
    allocation: j['allocation'] as int?,
    distributed: j['distributed'] as int? ?? 0,
    rules: PortionRules.fromJson(j['portion_rules'] as List?),
  );

  final int pointId;
  final String pointName;
  final TodayBatch? batch;
  final int? allocation;

  /// Portions the server already counted at this point (other devices included).
  final int distributed;
  final PortionRules rules;

  Map<String, dynamic> toJson() => {
    'point': {'id': pointId, 'name': pointName},
    'batch': batch?.toJson(),
    'allocation': allocation,
    'distributed': distributed,
    'portion_rules': rules.toJson(),
  };
}
