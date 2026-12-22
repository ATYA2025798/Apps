import 'dart:math' as math;

import 'package:material_ui/material_ui.dart';

import '../theme/app_theme.dart';
import 'solid.dart';

const _mat = Color(0xFF2F8F55),
    _steel = Color(0xFFC9D2CC),
    _frame = Color(0xFFEEF3EF),
    _rubber = Color(0xFF26302A),
    _refused = Color(0xFFD8392F);

/// What the plates say: days still to train, the last few of them, days held back by a freeze, or visits already made.
enum Load { go, few, cold, past }

/// The tone of a subscription with [days] left.
Load loadOf(int days, {bool frozen = false}) => frozen ? Load.cold : (days <= 3 ? Load.few : Load.go);

/// A number as plates of 30, 10, 5 and 1, heaviest first. The dashboard loads the same bar (App\Filament\Support\Plates).
List<int> platesOf(int n) {
  final out = <int>[];
  for (final w in const [30, 10, 5, 1]) {
    for (; n >= w; n -= w) {
      out.add(w);
    }
  }
  return out;
}

Color _tone(Load load) => switch (load) {
  Load.go => UiColors.go,
  Load.few => const Color(0xFFE8913A),
  Load.cold => const Color(0xFFA3C4DE),
  Load.past => _rubber,
};

/// A disc on the bar between [x0] and [x1], seen from its right side.
Mesh _disc(double x0, double x1, double r, Color color, {double y = _barY, bool dish = true, bool shadow = true}) {
  const n = 30;
  V3 p(int i, double x, double rad) => V3(x, y + rad * math.cos(i * 2 * math.pi / n), rad * math.sin(i * 2 * math.pi / n));
  final deep = Color.lerp(color, UiColors.night, .22)!;
  return Mesh([
    for (var i = 0; i < n; i++) Face([p(i, x0, r), p(i + 1, x0, r), p(i + 1, x1, r), p(i, x1, r)], color),
    Face([for (var i = 0; i < n; i++) p(i, x1, r)], color),
    if (dish) Face([for (var i = 0; i < n; i++) p(i, x1 + .004, r * .74)], deep),
    if (dish) Face([for (var i = 0; i < n; i++) p(i, x1 + .008, r * .36)], color),
  ], shadow: shadow);
}

const _barY = 1.42;

/// A barbell on two stands, loaded with [count].
class BarScene extends StatelessWidget {
  const BarScene(this.count, {super.key, this.load = Load.go});

  final int count;
  final Load load;

  static const _sizes = {30: (1.08, .3), 10: (.86, .21), 5: (.64, .16), 1: (.44, .11)};
  static const _inner = 1.55, _sleeve = 2.0, _post = 1.2;

  @override
  Widget build(BuildContext context) {
    final plates = platesOf(count);
    final wide = plates.fold(0.0, (s, w) => s + _sizes[w]!.$2 + .035);
    final fit = math.min(1.0, (_sleeve - .2) / math.max(.01, wide));
    final color = _tone(load);
    return ColoredBox(
      color: _mat,
      child: SolidView(
        width: 7.5,
        height: 3.3,
        look: const V3(0, 1.22, 0),
        yaw: -.62,
        pitch: .2,
        swing: .4,
        ordered: true,
        duration: const Duration(milliseconds: 1300),
        replay: Object.hash(count, load),
        build: (t) {
          final right = <Mesh>[], left = <Mesh>[];
          var at = _inner + .1;
          for (final (i, w) in plates.indexed) {
            final (r, d) = _sizes[w]!;
            final own = ((t * 1.6 - .6 * i / plates.length)).clamp(0.0, 1.0);
            final off = (1 - own) * (1 - own) * 3.2, thick = d * fit;
            if (own > 0) {
              right.add(_disc(at + off, at + off + thick, r, color));
              left.add(_disc(-at - off - thick, -at - off, r, color));
            }
            at += thick + .035 * fit;
          }
          return [
            Mesh([
              Face(const [V3(-40, 0, -2.4), V3(40, 0, -2.4), V3(40, 20, -2.4), V3(-40, 20, -2.4)], UiColors.stage, lit: true),
            ], shadow: false),
            _disc(-_inner - _sleeve, -_inner, .1, _steel, dish: false),
            ...left.reversed,
            _disc(-_inner, -_inner + .09, .19, _steel, dish: false),
            for (final x in const [-_post, _post]) ...[
              boxMesh(.16, .1, 1.7, _frame).at(V3(x, 0, 0)),
              boxMesh(.16, 1.75, .16, _frame, y: .1).at(V3(x, 0, -.2)),
            ],
            _disc(-_inner + .09, _inner - .09, .06, _steel, dish: false),
            for (final x in const [-_post, _post]) boxMesh(.18, .16, .3, _rubber, y: _barY - .2, shadow: false).at(V3(x, 0, 0)),
            _disc(_inner - .09, _inner, .19, _steel, dish: false),
            _disc(_inner, _inner + _sleeve, .1, _steel, dish: false),
            ...right,
            // The end of the sleeve comes out through the last plate.
            if (at < _inner + _sleeve) _disc(math.max(at, _inner), _inner + _sleeve, .1, _steel, dish: false, shadow: false),
          ];
        },
      ),
    );
  }
}

/// Today at this door: a peg for every hour, a plate for everyone who came in. Lime is the hour that is running.
class RackScene extends StatelessWidget {
  const RackScene({super.key, required this.visits, this.refused = const {}, required this.now});

  /// Hour of the day → how many.
  final Map<int, int> visits, refused;
  final int now;

  static const _pitch = 1.5, _r = .62;

  @override
  Widget build(BuildContext context) {
    final way = Directionality.of(context) == TextDirection.rtl ? -1.0 : 1.0;
    final first = [math.max(0, now - 7), ...visits.keys, ...refused.keys].reduce(math.min);
    final hours = [for (var h = math.max(first, now - 15); h <= math.max(now, 7); h++) h];
    final n = hours.length;
    final top = visits.values.fold(5, math.max);
    final th = math.min(.4, 3.0 / top);
    double x(int i) => (i - (n - 1) / 2) * _pitch * way;
    return ColoredBox(
      color: _mat,
      child: SolidView(
        width: n * _pitch + .4,
        height: 5.4,
        look: const V3(0, 1.55, 0),
        yaw: 0,
        pitch: .3,
        swing: .25,
        ordered: true,
        replay: Object.hash(now, Object.hashAll(visits.values), Object.hashAll(refused.values)),
        labels: [for (final (i, h) in hours.indexed) (V3(x(i), .02, 1.95), .52, '$h', h == now ? UiColors.go : Colors.white)],
        build: (t) => [
          Mesh([
            Face(const [V3(-60, 0, -1.5), V3(60, 0, -1.5), V3(60, 20, -1.5), V3(-60, 20, -1.5)], UiColors.stage, lit: true),
          ], shadow: false),
          for (final (i, h) in hours.indexed) ...[
            tubeMesh(.4, .07, _steel).at(V3(x(i), 0, 0)),
            tubeMesh(.09, math.max(visits[h] ?? 0, 2) * th + .7, _steel, sides: 12).at(V3(x(i), 0, 0)),
            for (var k = 0; k < (visits[h] ?? 0); k++)
              if ((t * 1.8 - .5 * i / n - .3 * k / top).clamp(0.0, 1.0) case final own when own > 0)
                tubeMesh(
                  _r,
                  th * .88,
                  h == now ? UiColors.go : (k.isOdd ? const Color(0xFF3B4840) : _rubber),
                  y: .07 + k * th + (1 - own) * (1 - own) * 3,
                  sides: 22,
                  shadow: k == 0,
                ).at(V3(x(i), 0, 0)),
            if ((visits[h] ?? 0) > 0) tubeMesh(.09, .6, _steel, y: .07 + visits[h]! * th, sides: 12, shadow: false).at(V3(x(i), 0, 0)),
            if ((refused[h] ?? 0) > 0) tubeMesh(.26, .1, _refused, sides: 18).at(V3(x(i) + .42, 0, .72)),
          ],
        ],
      ),
    );
  }
}

/// The loaded bar in one line of text height, for lists.
class PlateStrip extends StatelessWidget {
  const PlateStrip(this.count, {super.key, this.load = Load.past, this.height = 26, this.color});

  final int count;
  final Load load;
  final double height;
  final Color? color;

  @override
  Widget build(BuildContext context) {
    final own = color ?? (load == Load.past || load == Load.go ? context.ui.ink : _tone(load));
    return ExcludeSemantics(
      child: FittedBox(
        fit: BoxFit.scaleDown,
        alignment: AlignmentDirectional.centerStart,
        child: SizedBox(
          height: height,
          child: Stack(
            alignment: Alignment.center,
            children: [
              Positioned(
                left: 0,
                right: 0,
                child: SizedBox(height: 3, child: ColoredBox(color: own.withValues(alpha: .35))),
              ),
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 6),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    for (final w in platesOf(count))
                      Container(
                        width: switch (w) {
                          30 => 9,
                          10 => 7,
                          5 => 6,
                          _ => 4,
                        },
                        height:
                            height *
                            switch (w) {
                              30 => 1,
                              10 => .8,
                              5 => .58,
                              _ => .38,
                            },
                        margin: const EdgeInsets.symmetric(horizontal: 1),
                        decoration: BoxDecoration(color: own, borderRadius: BorderRadius.circular(2)),
                      ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

/// Places taken in a class, as one bar.
class SeatBar extends StatelessWidget {
  const SeatBar(this.taken, this.all, {super.key});

  final int taken, all;

  @override
  Widget build(BuildContext context) => ExcludeSemantics(
    child: SizedBox(
      height: 5,
      child: ColoredBox(
        color: context.ui.line,
        child: FractionallySizedBox(
          alignment: AlignmentDirectional.centerStart,
          widthFactor: (taken / math.max(1, all)).clamp(0.0, 1.0),
          child: ColoredBox(color: context.ui.ink),
        ),
      ),
    ),
  );
}
