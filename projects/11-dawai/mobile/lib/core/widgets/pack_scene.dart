import 'dart:math' as math;

import 'package:material_ui/material_ui.dart';

import '../theme/app_theme.dart';
import 'solid.dart';

const _foil = Color(0xFFD3DCDE),
    _edge = Color(0xFFAAB7BA),
    _well = Color(0xFF9AAAAD),
    _white = Color(0xFFFBFAF5),
    _later = Color(0xFF07564F);

/// A capsule in the pack. [soon]: it expires within 30 days, so its cap is amber. [size] from 0 to 1.
class Pill {
  const Pill({required this.soon, this.size = .6});

  final bool soon;
  final double size;

  @override
  bool operator ==(Object other) => other is Pill && other.soon == soon && other.size == size;

  @override
  int get hashCode => Object.hash(soon, size);
}

/// A capsule lying down, turned [turn] around the vertical axis, its white half and its coloured cap.
Mesh _capsule(V3 at, double k, Color cap, {double turn = math.pi / 4, double tip = 0, bool shadow = true}) {
  const sides = 12, half = .15, r = .17;
  // Along its length: position, radius, and whether the ring starts the cap.
  final rings = <(double, double)>[
    (-half - r, 0.001),
    (-half - r * .8, r * .6),
    (-half - r * .35, r * .94),
    (-half, r),
    (0, r),
    (0.001, r * 1.06),
    (half, r * 1.06),
    (half + r * .35, r),
    (half + r * .8, r * .64),
    (half + r * 1.04, 0.001),
  ];
  V3 p(int ring, int i) {
    final (x, rad) = rings[ring];
    final a = i * 2 * math.pi / sides;
    final y = math.cos(a) * rad, z = math.sin(a) * rad;
    final v = V3(x * math.cos(tip) - y * math.sin(tip), x * math.sin(tip) + y * math.cos(tip), z) * k;
    return v.turn(turn) + at;
  }

  return Mesh([
    for (var s = 0; s < rings.length - 1; s++)
      for (var i = 0; i < sides; i++) Face([p(s, i), p(s, i + 1), p(s + 1, i + 1), p(s + 1, i)], s < 4 ? _white : cap),
  ], shadow: shadow);
}

Mesh _disc(V3 at, double r, Color color) => Mesh([
  Face([for (var i = 0; i < 20; i++) V3(at.x + r * math.cos(i * math.pi / 10), at.y, at.z - r * math.sin(i * math.pi / 10))], color),
], shadow: false);

/// The clear bubble over a pocket: one pale dome and the light on its shoulder, so what is inside stays readable.
Mesh _bubble(V3 at, double r, double pitch) {
  // The outline of a dome seen from [pitch]: the far half of the rim rises to its top, the near half stays on the foil.
  final right = const V3(1, 0, 0), up = V3(0, math.cos(pitch), -math.sin(pitch));
  V3 p(double a, double k, [double lift = 0]) {
    final y = math.sin(a);
    return at + V3(0, .2, 0) + right * (r * k * math.cos(a)) + up * (r * k * (y > 0 ? y * .98 : y * .92) + lift);
  }

  const n = 28;
  return Mesh([
    Face([for (var i = 0; i < n; i++) p(i * 2 * math.pi / n, 1)], const Color(0x26FFFFFF), lit: true),
    // The highlight, a thin crescent on the upper left.
    Face(
      [
        for (var i = 0; i <= 8; i++) p(math.pi * (.56 + .034 * i * 1.2), .86),
        for (var i = 8; i >= 0; i--) p(math.pi * (.56 + .034 * i * 1.2), .86 - .09 * math.sin(i * math.pi / 8)),
      ],
      const Color(0xB8FFFFFF),
      lit: true,
    ),
  ], shadow: false);
}

/// A blister pack on the counter: one capsule per pocket, null for an empty pocket. The dashboard draws the same pack
/// (backend/resources/js/scene.js). New capsules drop into place; with [leaving] they all come out.
class PackScene extends StatefulWidget {
  const PackScene(this.pockets, {super.key, this.columns = 7, this.labels = const [], this.leaving = false, this.tilted = false});

  /// The sign-in strip: one capsule on its way out.
  const PackScene.strip({super.key})
    : pockets = const [
        Pill(soon: false),
        Pill(soon: false),
        Pill(soon: false),
        Pill(soon: false),
        Pill(soon: true),
        Pill(soon: false),
        Pill(soon: false),
        Pill(soon: false),
        Pill(soon: false),
        Pill(soon: true),
      ],
      columns = 5,
      labels = const [],
      leaving = false,
      tilted = true;

  final List<Pill?> pockets;
  final int columns;

  /// One short text in front of each pocket.
  final List<String> labels;
  final bool leaving, tilted;

  @override
  State<PackScene> createState() => _PackSceneState();
}

class _PackSceneState extends State<PackScene> {
  List<Pill?> _before = const [];
  int _run = 0;

  @override
  void didUpdateWidget(PackScene old) {
    super.didUpdateWidget(old);
    final same =
        old.pockets.length == widget.pockets.length && [for (final (i, p) in widget.pockets.indexed) p == old.pockets[i]].every((x) => x);
    if (same) return;
    _before = old.columns == widget.columns ? old.pockets : const [];
    _run++;
  }

  @override
  Widget build(BuildContext context) {
    final way = Directionality.of(context) == TextDirection.rtl ? -1.0 : 1.0;
    final n = widget.pockets.length, cols = widget.columns, rows = (n / cols).ceil();
    final deep = widget.labels.isEmpty ? 1.0 : 1.5;
    V3 at(int i) => V3((i % cols - (cols - 1) / 2) * way, .06, (i ~/ cols - (rows - 1) / 2) * deep - (deep - 1) / 2);
    final fresh = [
      for (var i = 0; i < n; i++)
        if (widget.pockets[i] != null && (i >= _before.length || _before[i] != widget.pockets[i])) i,
    ];
    final pitch = widget.tilted ? .72 : .95;
    return ColoredBox(
      color: UiColors.stage,
      child: SolidView(
        width: cols + (widget.tilted ? 1.3 : .7),
        height: rows * deep * math.sin(pitch) + (widget.tilted ? 1.9 : .8),
        look: V3(0, widget.tilted ? .45 : .1, 0),
        yaw: widget.tilted ? .42 * way : 0,
        pitch: pitch,
        swing: .3,
        ordered: true,
        curve: Curves.linear,
        duration: Duration(milliseconds: 420 + 45 * math.min(fresh.length, 24)),
        replay: Object.hash(_run, widget.leaving),
        labels: [for (final (i, text) in widget.labels.indexed) (at(i) + const V3(0, .02, .74), .25, text, const Color(0xFF35494D))],
        build: (t) {
          final wide = cols + .3, long = rows * deep + .3;
          return [
            boxMesh(wide, .06, long, _edge, top: _foil),
            for (var c = 1; c < cols; c++) boxMesh(.025, .004, long - .2, _edge, y: .06, shadow: false).at(V3(c - cols / 2, 0, 0)),
            for (var i = 0; i < n; i++) _disc(at(i) + const V3(0, .004, 0), .41, _well),
            for (var i = 0; i < n; i++) ...[
              if (widget.pockets[i] case final pill?) ?_pill(i, pill, at(i), fresh.indexOf(i), fresh.length, t),
              _bubble(at(i) + const V3(0, .006, 0), .41, pitch),
            ],
          ];
        },
      ),
    );
  }

  Mesh? _pill(int i, Pill pill, V3 at, int turn, int count, double t) {
    final k = .72 + .62 * pill.size;
    final rest = at + V3(0, .18 * k, 0);
    final cap = pill.soon ? UiColors.soon : _later;
    // Each capsule takes its own part of the motion, one after the other.
    final own = turn < 0 ? 1.0 : ((t * (1 + .06 * count) - .06 * turn) / 1).clamp(0.0, 1.0);
    if (widget.leaving) {
      final out = own * own;
      return own >= 1 ? null : _capsule(rest + V3(0, out * 3.4, 0), k, cap, turn: math.pi / 4 + out * 3, tip: out * .8, shadow: own < .5);
    }
    if (widget.tilted && i == 2) {
      final up = Curves.easeInOutCubic.transform(own);
      return _capsule(rest + V3(0, up * 1.15, 0), k, cap, turn: math.pi / 4 + up * math.pi * 2, tip: up * .5);
    }
    if (own <= 0) return null;
    final fall = 1 - own * own;
    return _capsule(rest + V3(0, fall * 2.4, 0), k, cap, turn: math.pi / 4 + fall * 2, shadow: own > .4);
  }
}
