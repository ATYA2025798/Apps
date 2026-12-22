import 'dart:math' as math;

import 'package:material_ui/material_ui.dart';

import '../theme/app_theme.dart';
import 'solid.dart';

const _copper = Color(0xFFC46A3C);
const _copperIn = Color(0xFF6B3018);
const _stew = Color(0xFFD9861C);
const _tin = Color(0xFFD6D2CF);
const _wood = Color(0xFF7A4028);

/// The point's table: the pot behind, and a tin for every share of today's portions.
/// Tins with an amber lid still wait for their household; served ones leave only their mark on the table.
class KitchenScene extends StatelessWidget {
  const KitchenScene({super.key, required this.portions, required this.waiting});

  static const _cols = 8, _rows = 3;

  final int portions, waiting;

  @override
  Widget build(BuildContext context) {
    const slots = _cols * _rows;
    final full = portions <= 0 ? 0 : math.min(slots, (waiting / portions * slots).ceil());
    final level = portions <= 0 ? 0.0 : (waiting / portions).clamp(0.0, 1.0);
    return SolidView(
      width: 8.8,
      height: 4.9,
      look: const V3(0, .55, -.35),
      yaw: .32,
      pitch: .56,
      replay: waiting,
      ordered: true,
      build: (t) => [
        boxMesh(7, .16, 4.4, _wood, y: -.16, shadow: false),
        // The pot
        tubeMesh(.98, 1.25, _copper, rTop: 1.08, hollow: _copperIn).at(const V3(0, 0, -1.22)),
        if (level > 0) tubeMesh(1, .01, _stew, y: .2 + .85 * level * t, shadow: false).at(const V3(0, 0, -1.22)),
        for (final side in [-1.0, 1.0]) boxMesh(.34, .1, .36, _copper, y: .92, shadow: false).at(V3(side * 1.18, 0, -1.22)),
        // The tins, back row first so the near ones cover the far ones
        for (var r = 0; r < _rows; r++)
          for (var c = 0; c < _cols; c++) ..._slot(r, c, r * _cols + c >= slots - full, t),
      ],
    );
  }

  List<Mesh> _slot(int r, int c, bool waits, double t) {
    final at = V3((c - (_cols - 1) / 2) * .8, 0, .3 + r * .68);
    if (!waits) return [tubeMesh(.22, .006, const Color(0xFF5C2E1C), sides: 18, shadow: false).at(at)];
    final k = ((t * 1.7) - (r * _cols + c) * .03).clamp(0.0, 1.0);
    final drop = V3(at.x, (1 - k) * 1.1, at.z);
    return [
      tubeMesh(.23, .25, _tin, rTop: .27, sides: 18).at(drop),
      tubeMesh(.285, .05, UiColors.hot, y: .25, sides: 18, shadow: false).at(drop),
    ];
  }
}
