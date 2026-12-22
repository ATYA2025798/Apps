import 'dart:math' as math;

import 'package:material_ui/material_ui.dart';

import '../theme/app_theme.dart';
import 'solid.dart';

const _blood = Color(0xFFB0121C);
const _film = Color(0xFF97A3AE);
const _steel = Color(0xFFD5DBE1);
const _paper = Color(0xFFF4F6F8);
const _print = Color(0xFF171B20);

/// One bag on the rail: the blood group on its label and how full it is (0 to 1).
typedef BloodBag = ({String label, double level});

/// Blood bags hanging on the steel rail of a blood bank. The red level always means "so much of what is needed".
class BagScene extends StatelessWidget {
  const BagScene(this.bags, {super.key, this.aside = false});

  /// One bag for every unit somebody needs: full when it has arrived. Large requests show the first [most] units.
  factory BagScene.units(String type, {required int received, required int needed}) {
    final shown = needed.clamp(1, most);
    // Keep at least one empty bag visible while units are still missing.
    final full = received >= needed ? shown : math.min(received, shown - 1);
    return BagScene([for (var i = 0; i < shown; i++) (label: type, level: i < full ? 1 : 0)]);
  }

  static const most = 5;

  /// For the screens that have no data yet.
  static const sample = BagScene([(label: 'O-', level: .3), (label: 'A+', level: 1), (label: 'B+', level: .65)]);

  final List<BloodBag> bags;

  /// Hangs a single bag at the end side, so the words can stand beside it.
  final bool aside;

  static const _pitch = 1.22, _rail = 2.02, _top = 1.66, _bottom = .34, _half = .45;

  @override
  Widget build(BuildContext context) {
    final way = Directionality.of(context) == TextDirection.rtl ? -1.0 : 1.0;
    final shown = bags.take(most).toList();
    double x(int i) => aside ? 1.22 * way : (i - (shown.length - 1) / 2) * _pitch * way;
    return ColoredBox(
      color: UiColors.stage,
      child: SolidView(
        width: aside ? 3.9 : math.max(3.9, shown.length * _pitch + .5),
        height: 2.3,
        look: const V3(0, 1.12, 0),
        yaw: 0,
        pitch: .04,
        swing: .22,
        ordered: true,
        replay: Object.hashAll(shown),
        labels: [for (final (i, b) in shown.indexed) (V3(x(i), 1.12, .3), b.label.length > 2 ? .25 : .31, b.label, _print)],
        build: (t) => [
          for (final s in [-2.6, 0.0, 2.6]) Mesh([_plate(s - .008, s + .008, -3, 6, -.5, UiColors.night)], shadow: false),
          for (var i = 0; i < shown.length; i++) Mesh([_silhouette(x(i) + .16, -.13)], shadow: false),
          Mesh([
            _plate(-9, 9, _rail - .055, _rail - .02, 0, const Color(0xFF7F8A95)),
            _plate(-9, 9, _rail - .02, _rail + .025, 0, _steel),
            _plate(-9, 9, _rail + .025, _rail + .05, 0, Colors.white),
          ], shadow: false),
          for (final (i, b) in shown.indexed) ..._bag(b.level * t).map((m) => m.at(V3(x(i), 0, 0))),
        ],
      ),
    );
  }

  static Face _plate(double x0, double x1, double y0, double y1, double z, Color c) =>
      Face([V3(x0, y0, z), V3(x1, y0, z), V3(x1, y1, z), V3(x0, y1, z)], c, back: c, lit: true);

  /// How far the rounded corner lifts the edge of the bag at [x].
  static double _corner(double x) {
    const r = .17;
    final d = x.abs() - (_half - r);
    return d <= 0 ? 0 : r - math.sqrt(math.max(0, r * r - d * d));
  }

  static double _bulge(double x) => .2 * math.cos(x / _half * math.pi / 2);

  static const _strips = 16;

  static double _at(int i) => -_half + 2 * _half * i / _strips;

  static Face _silhouette(double dx, double dy) => Face(
    [
      for (var i = 0; i <= _strips; i++) V3(_at(i) + dx, _bottom + _corner(_at(i)) + dy, -.45),
      for (var i = _strips; i >= 0; i--) V3(_at(i) + dx, _top - _corner(_at(i)) + dy, -.45),
    ],
    const Color(0x4D14181C),
    back: const Color(0x4D14181C),
    lit: true,
  );

  static List<Mesh> _bag(double level) {
    final surface = _bottom + (_top - .12 - _bottom) * level;
    List<Face> skin(double Function(double x) top, Color color) => [
      for (var i = 0; i < _strips; i++)
        if (top(_at(i)) > _bottom + _corner(_at(i)) || top(_at(i + 1)) > _bottom + _corner(_at(i + 1)))
          Face(
            [
              V3(_at(i), _bottom + _corner(_at(i)), _bulge(_at(i))),
              V3(_at(i + 1), _bottom + _corner(_at(i + 1)), _bulge(_at(i + 1))),
              V3(_at(i + 1), math.max(top(_at(i + 1)), _bottom + _corner(_at(i + 1))), _bulge(_at(i + 1))),
              V3(_at(i), math.max(top(_at(i)), _bottom + _corner(_at(i))), _bulge(_at(i))),
            ],
            color,
            back: color,
          ),
    ];
    return [
      // hook, then the tab it goes through
      boxMesh(.035, .3, .035, _steel, y: _rail - .3, shadow: false),
      boxMesh(.3, .16, .05, _film, y: _top - .04, shadow: false),
      Mesh([_plate(-.05, .05, _top + .03, _top + .08, .04, UiColors.night)], shadow: false),
      for (final p in [-.2, 0.0, .2]) boxMesh(.075, .24, .06, _steel, y: _bottom - .2, shadow: false).at(V3(p, 0, 0)),
      Mesh(skin((x) => _top - _corner(x), _film), shadow: false),
      if (level > 0) Mesh(skin((x) => math.min(surface, _top - _corner(x)), _blood), shadow: false),
      Mesh([_plate(-.27, .27, .74, 1.32, .215, _paper)], shadow: false),
      Mesh([
        for (final (i, w) in const [.02, .01, .03, .015, .01, .025, .01, .02].indexed)
          _plate(-.2 + i * .053, -.2 + i * .053 + w, .8, .9, .22, _print),
      ], shadow: false),
      // light caught by the plastic
      Mesh([_plate(-.36, -.325, .62, 1.42, .12, const Color(0x59FFFFFF))], shadow: false),
    ];
  }
}
