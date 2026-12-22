import 'dart:math' as math;

import 'package:material_ui/material_ui.dart';

import '../theme/app_theme.dart';
import 'solid.dart';

const _frame = Color(0xFFB9CBD4);
const _leaf = Color(0xFF4F8AA5);
const _steel = Color(0xFF8DA0AA);
const _room = Color(0xFFF3DFBD);
const _signOff = Color(0xFF06202E);
const _free = Color(0xFF2A6580);
const _someone = Color(0xFF9DBFCE);
const _numbered = Color(0xFFF1F6F8);

/// Somebody waiting. A patient sees only their own number, so the people before them have none.
typedef HallSeat = ({int? number});

/// The waiting hall: the doctor's door with the number box above it, and the chairs in serving order from the front.
/// The box is coral only while its number is being called; the door stands open while somebody is inside.
class HallScene extends StatelessWidget {
  const HallScene({super.key, this.number, this.called = false, this.seats = const []});

  /// What the patient sees: the people before them, then their own numbered chair.
  factory HallScene.before(int? ahead, int mine, {int? number, bool called = false}) => HallScene(
    number: number,
    called: called,
    seats: called || ahead == null
        ? const []
        : [for (var i = 0; i < math.min(ahead, _perRow * _maxRows - 1); i++) (number: null), (number: mine)],
  );

  /// For the screens that have no queue.
  static const sample = HallScene(number: 7, seats: [(number: null), (number: null), (number: null), (number: 11)]);

  final int? number;
  final bool called;
  final List<HallSeat> seats;

  static const _perRow = 5, _maxRows = 3, _pitch = .92, _row = 1.45, _wall = -1.8, _w = 1.3, _h = 2.3;

  V3 _seatAt(int i, bool rtl) => V3((i % _perRow - (_perRow - 1) / 2) * _pitch * (rtl ? -1 : 1), 0, (i ~/ _perRow) * _row);

  @override
  Widget build(BuildContext context) {
    final rtl = Directionality.of(context) == TextDirection.rtl;
    final rows = (seats.length / _perRow).ceil().clamp(2, _maxRows);
    final shown = seats.take(rows * _perRow).toList();
    return ColoredBox(
      color: UiColors.night,
      child: SolidView(
        width: 5.4,
        height: 4.7,
        look: const V3(0, 1.6, 0),
        yaw: 0,
        pitch: .38,
        swing: .3,
        ordered: true,
        replay: Object.hash(number, called),
        labels: [
          if (number != null) (const V3(0, 3, _wall + .22), .74, '$number', called ? const Color(0xFF2A0D02) : Colors.white),
          for (final (i, s) in shown.indexed)
            if (s.number != null) (_seatAt(i, rtl) + const V3(0, .86, .4), .42, '${s.number}', UiColors.night),
        ],
        build: (t) => [
          ..._doorway(number == null ? 0 : 1.15 * t),
          for (var r = 0; r < rows; r++) ...[
            boxMesh(_pitch * _perRow - .1, .06, .08, _steel, y: .3).at(V3(0, 0, r * _row)),
            for (final x in [-1.6, 1.6]) boxMesh(.07, .3, .5, _steel, shadow: false).at(V3(x, 0, r * _row)),
            for (var c = 0; c < _perRow; c++) _chair(r * _perRow + c, shown, rtl),
          ],
        ],
      ),
    );
  }

  List<Mesh> _doorway(double open) {
    const x = _w / 2, far = 14.0, z = _wall;
    Face wall(double x0, double x1, double y0, double y1, Color c, [double out = 0]) =>
        Face([V3(x0, y0, z + out), V3(x1, y0, z + out), V3(x1, y1, z + out), V3(x0, y1, z + out)], c, lit: true);
    final dx = math.cos(open) * _w, dz = -math.sin(open) * _w;
    return [
      Mesh([wall(-x, x, 0, _h, open > 0 ? _room : _leaf)], shadow: false),
      Mesh([
        Face([const V3(-x, 0, z), V3(-x + dx, 0, z + dz), V3(-x + dx, _h, z + dz), const V3(-x, _h, z)], _leaf, back: _leaf),
      ], shadow: false),
      Mesh([
        for (final s in [-1.0, 1.0]) ...[
          wall(math.min(s * x, s * far), math.max(s * x, s * far), 0, 9, UiColors.stage),
          wall(math.min(s * x, s * far), math.max(s * x, s * far), .94, 1, UiColors.nightLine, .01),
        ],
        wall(-x, x, _h, 9, UiColors.stage),
      ], shadow: false),
      for (final s in [-1.0, 1.0]) boxMesh(.09, _h, .14, _frame, shadow: false).at(V3(s * (x + .045), 0, z)),
      boxMesh(_w + .18, .09, .14, _frame, y: _h, shadow: false).at(const V3(0, 0, z)),
      boxMesh(1.72, .96, .2, _signOff, y: 2.52, shadow: false).at(const V3(0, 0, z + .1)),
      Mesh([wall(-.79, .79, 2.59, 3.41, called ? UiColors.called : _signOff, .205)], shadow: false),
    ];
  }

  Mesh _chair(int i, List<HallSeat> shown, bool rtl) {
    final color = i >= shown.length ? _free : (shown[i].number == null ? _someone : _numbered);
    const x = .39, y0 = .4, y1 = 1.16, z0 = .22, z1 = .36, d = .08;
    return Mesh([
      ...boxMesh(.76, .07, .6, color, y: .37).faces,
      Face([const V3(-x, y1, z1), const V3(x, y1, z1), const V3(x, y1, z1 - d), const V3(-x, y1, z1 - d)], color),
      Face([const V3(-x, y0, z0), const V3(x, y0, z0), const V3(x, y1, z1), const V3(-x, y1, z1)], color, lit: i < shown.length),
      Face([const V3(x, y0, z0), const V3(x, y0, z0 - d), const V3(x, y1, z1 - d), const V3(x, y1, z1)], color),
      Face([const V3(-x, y0, z0 - d), const V3(-x, y0, z0), const V3(-x, y1, z1), const V3(-x, y1, z1 - d)], color),
    ]).at(_seatAt(i, rtl));
  }
}

/// A ticket number on its chair back, for lists.
class SeatNumber extends StatelessWidget {
  const SeatNumber(this.number, {super.key});

  final int number;

  @override
  Widget build(BuildContext context) => Container(
    constraints: const BoxConstraints(minWidth: 44),
    height: 40,
    padding: const EdgeInsets.symmetric(horizontal: 8),
    alignment: Alignment.center,
    decoration: BoxDecoration(
      color: context.ui.select,
      borderRadius: const BorderRadius.vertical(top: Radius.circular(8), bottom: Radius.circular(3)),
    ),
    child: Text('$number', style: UiType.amount.copyWith(fontSize: 18, color: context.ui.ink)),
  );
}
