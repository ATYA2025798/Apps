import 'package:flutter_test/flutter_test.dart';
import 'package:takiya/features/distributor/data/today.dart';

void main() {
  test('default tiers match the spec: 1–3 → 1, 4–6 → 2, 7+ → 3', () {
    const r = PortionRules.fallback;
    expect([1, 3, 4, 6, 7, 15, 0].map(r.portionsFor).toList(), [1, 1, 2, 2, 3, 3, 1]);
  });

  test('uses the tiers sent by the server', () {
    final r = PortionRules.fromJson([
      {'max': 2, 'portions': 1},
      {'max': null, 'portions': 4},
    ]);
    expect(r.portionsFor(2), 1);
    expect(r.portionsFor(3), 4);
  });

  test('falls back to the default tiers when the server sent none', () {
    expect(PortionRules.fromJson(null).portionsFor(8), 3);
  });

  test('Today survives a JSON round trip (cached for offline use)', () {
    final t = Today.fromJson({
      'point': {'id': 1, 'name': 'نقطة'},
      'batch': {'id': 7, 'date': '2026-12-17', 'dish': 'مجدرة', 'status': 'distributing', 'portions_cooked': 500},
      'allocation': 200,
      'distributed': 12,
      'portion_rules': [
        {'max': 3, 'portions': 1},
        {'max': null, 'portions': 2},
      ],
    });
    final back = Today.fromJson(t.toJson());
    expect(back.batch!.dish, 'مجدرة');
    expect(back.allocation, 200);
    expect(back.rules.portionsFor(9), 2);
  });

  test('no batch is represented as null', () {
    final t = Today.fromJson({
      'point': {'id': 1, 'name': 'نقطة'},
      'batch': null,
      'allocation': null,
      'distributed': 0,
      'portion_rules': [],
    });
    expect(t.batch, isNull);
  });
}
