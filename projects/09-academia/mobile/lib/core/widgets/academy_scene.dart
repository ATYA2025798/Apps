import 'dart:convert';
import 'dart:math' as math;

import 'package:crypto/crypto.dart';
import 'package:material_ui/material_ui.dart';

import '../theme/app_theme.dart';
import 'solid.dart';

const _floor = Color(0xFFDCC9A6), _wall = Color(0xFF544DA6), _skirting = Color(0xFF423C93), _dark = Color(0xFF1D1A41);
const _chair = Color(0xFF6A62BE), _mine = Color(0xFFFFFFFF), _leg = Color(0xFF3A3580), _tile = Color(0xFFFBFAF6);

/// The hall cut open, seen from behind the seats. A person sits down (amber) only for registered attendance.
class HallScene extends StatelessWidget {
  const HallScene({super.key, required this.seats, this.here = const {}, this.mine, this.open = false});

  /// A student's own view: nobody else's attendance is known to them, so only their seat can fill.
  const HallScene.student({super.key, required bool present, this.open = false})
    : seats = 18,
      mine = 8,
      here = present ? const {8} : const {};

  final int seats;

  /// The seats with a present student in them.
  final Set<int> here;

  /// The white seat.
  final int? mine;

  /// The attendance code is on the screen.
  final bool open;

  static const _row = 1.3, _pitch = .98, _back = -2.0, _look = .52;

  @override
  Widget build(BuildContext context) {
    final way = Directionality.of(context) == TextDirection.rtl ? -1.0 : 1.0;
    final n = seats.clamp(1, 40);
    final cols = n <= 18 ? 6 : (n <= 32 ? 8 : 10);
    final rows = (n / cols).ceil();
    final up = 3.0 * math.cos(_look) - _back * math.sin(_look);
    final down = -((rows - 1) * _row + .75) * math.sin(_look);
    V3 seat(int i) {
      final inRow = math.min(cols, n - (i ~/ cols) * cols), c = i % cols;
      return V3(((c - (inRow - 1) / 2) * _pitch + (c < inRow / 2 ? -.18 : .18)) * way, 0, (i ~/ cols) * _row);
    }

    return ColoredBox(
      color: _floor,
      child: SolidView(
        width: cols * _pitch + 1.2,
        height: up - down,
        look: V3(0, (up + down) / 2 / math.cos(_look), 0),
        yaw: 0,
        pitch: _look,
        swing: .3,
        ordered: true,
        duration: const Duration(milliseconds: 1500),
        replay: Object.hash(n, open, Object.hashAllUnordered(here)),
        build: (t) => [
          ..._room(t),
          for (var i = 0; i < n; i++)
            ..._seat(seat(i), i == mine ? _mine : _chair, here.contains(i) ? ((t * 1.7 - .7 * i / n) / 1).clamp(0.0, 1.0) : 0),
        ],
      ),
    );
  }

  List<Mesh> _room(double t) {
    Face on(double x0, double x1, double y0, double y1, Color c, [double out = 0]) =>
        Face([V3(x0, y0, _back + out), V3(x1, y0, _back + out), V3(x1, y1, _back + out), V3(x0, y1, _back + out)], c, lit: true);
    const n = 13, size = 1.95, cell = size / n, x0 = -size / 2, y0 = .72;
    return [
      Mesh([on(-20, 20, 0, 12, _wall)], shadow: false),
      Mesh([on(-20, 20, 0, .14, _skirting, .02)], shadow: false),
      boxMesh(size + .9, size + .24, .1, _dark, y: y0 - .12, shadow: false).at(const V3(0, 0, _back + .06)),
      if (open)
        Mesh([
          for (var y = 0; y < n; y++)
            for (var x = 0; x < n; x++)
              if (_code(x, y, n) && (x + y) / (2 * n) <= t * 1.4)
                on(
                  x0 + x * cell + .008,
                  x0 + (x + 1) * cell - .008,
                  y0 + (n - 1 - y) * cell + .008,
                  y0 + (n - y) * cell - .008,
                  _tile,
                  .13,
                ),
        ], shadow: false),
    ];
  }

  static bool _code(int x, int y, int n) {
    for (final (cx, cy) in [(0, 0), (n - 5, 0), (0, n - 5)]) {
      final dx = x - cx, dy = y - cy;
      if (dx >= -1 && dx <= 5 && dy >= -1 && dy <= 5) {
        if (dx < 0 || dx > 4 || dy < 0 || dy > 4) return false;
        return dx == 0 || dx == 4 || dy == 0 || dy == 4 || (dx == 2 && dy == 2);
      }
    }
    return (x * 7 + y * 13 + x * y * 5) % 11 < 6;
  }

  List<Mesh> _seat(V3 at, Color color, double sat) {
    const x = .36;
    return [
      Mesh([
        for (final (lx, lz) in const [(-.31, -.25), (.31, -.25), (-.31, .27), (.31, .27)])
          ...boxMesh(.05, .42, .05, _leg).at(V3(lx, 0, lz)).faces,
      ]).at(at),
      boxMesh(x * 2, .07, .62, color, y: .42).at(at),
      if (sat > 0) ..._person(at + V3(0, .49 + (1 - sat) * (1 - sat) * 1.1, -.04), math.min(1, sat * 2)),
      // The back leans away from the person, towards the viewer.
      Mesh([
        Face(const [V3(-x, .62, .3), V3(x, .62, .3), V3(x, 1.12, .4), V3(-x, 1.12, .4)], color, lit: color == _mine),
        Face(const [V3(-x, 1.12, .4), V3(x, 1.12, .4), V3(x, 1.12, .33), V3(-x, 1.12, .33)], color),
      ], shadow: false).at(at),
    ];
  }

  /// Shoulders and a head, turned on a lathe.
  List<Mesh> _person(V3 at, double grow) => [
    for (final profile in const [
      [(.25, 0.0), (.27, .16), (.26, .38), (.19, .52), (.07, .58)],
      [(.09, .58), (.16, .62), (.205, .69), (.22, .77), (.205, .85), (.16, .92), (.09, .96), (.001, .97)],
    ])
      Mesh([
        for (var k = 0; k + 1 < profile.length; k++)
          for (var i = 0; i < 16; i++)
            Face([
              for (final (j, (r, y)) in [(i, profile[k]), (i + 1, profile[k]), (i + 1, profile[k + 1]), (i, profile[k + 1])])
                V3(r * grow * math.cos(j * math.pi / 8), y * grow, -r * grow * math.sin(j * math.pi / 8)),
            ], UiColors.here),
      ], shadow: false).at(at),
  ];
}

/// The tiles down the edge of a certificate, laid out from its own token: the same pattern as on the PDF.
List<bool> certificateTiles(String token) {
  final bits = <bool>[];
  for (var i = 0; bits.length < 120; i++) {
    for (final b in sha256.convert(utf8.encode('$token$i')).bytes) {
      for (var k = 7; k >= 0; k--) {
        bits.add(b >> k & 1 == 1);
      }
    }
  }
  return bits.sublist(0, 120);
}

/// A certificate standing on its edge; drag to turn it.
class CertificateScene extends StatelessWidget {
  const CertificateScene(this.token, {super.key, this.revoked = false});

  final String token;
  final bool revoked;

  static const _w = 2.97, _h = 2.1;

  @override
  Widget build(BuildContext context) {
    final way = Directionality.of(context) == TextDirection.rtl ? 1.0 : -1.0;
    final tiles = certificateTiles(token);
    const c = _h / 30;
    Face on(double x0, double x1, double y0, double y1, Color color) => Face(
      [
        V3(math.min(x0 * way, x1 * way), y0, .031),
        V3(math.max(x0 * way, x1 * way), y0, .031),
        V3(math.max(x0 * way, x1 * way), y1, .031),
        V3(math.min(x0 * way, x1 * way), y1, .031),
      ],
      color,
      lit: true,
    );
    const right = _w / 2, ink = Color(0xFF2B2856), soft = Color(0xFFBDBBD3), indigo = Color(0xFF3730A3);
    return SolidView(
      width: 3.9,
      height: 2.65,
      look: const V3(0, 1.02, 0),
      yaw: .42 * way,
      pitch: .2,
      swing: .8,
      ordered: true,
      replay: token,
      build: (t) {
        final turn = (1 - t) * 1.5 * way;
        return [
          boxMesh(_w, _h, .06, const Color(0xFFF4F4F8)).at(const V3(0, 0, 0), turn: turn),
          Mesh([on(-right, right, 0, _h, Colors.white)], shadow: false).at(const V3(0, 0, 0), turn: turn),
          Mesh([on(right - 4 * c, right, 0, _h, indigo)], shadow: false).at(const V3(0, 0, 0), turn: turn),
          Mesh([
            for (var i = 0; i < 120; i++)
              if (tiles[i])
                on(
                  right - (4 - i % 4) * c + .004,
                  right - (3 - i % 4) * c - .004,
                  _h - (i ~/ 4 + 1) * c + .004,
                  _h - (i ~/ 4) * c - .004,
                  Colors.white,
                ),
            on(right - 1.55, right - .5, 1.58, 1.74, indigo),
            on(right - 1.05, right - .5, 1.4, 1.45, soft),
            on(right - 1.8, right - .5, 1.12, 1.27, ink),
            on(right - 1.2, right - .5, .97, 1.02, soft),
            on(right - 2.0, right - .5, .76, .86, ink),
            on(-right + .22, right - .5, .5, .508, soft),
            for (final (a, b) in const [(.5, .9), (1.15, 1.5), (1.75, 2.1)]) on(right - b, right - a, .27, .33, soft),
            for (var y = 0; y < 7; y++)
              for (var x = 0; x < 7; x++)
                if (HallScene._code(x + 6, y + 5, 13))
                  on(-right + .22 + x * .045, -right + .22 + (x + 1) * .045, .13 + y * .045, .13 + (y + 1) * .045, ink),
            if (revoked) on(-right + .5, right - .8, .98, 1.1, const Color(0xFFB3261E)),
          ], shadow: false).at(const V3(0, 0, 0), turn: turn),
        ];
      },
    );
  }
}

/// Seats as small squares: amber for attendance, a gap for a missed session, pale for what is still ahead.
class SeatStrip extends StatelessWidget {
  const SeatStrip({super.key, required this.filled, required this.held, this.total, this.size = 12, this.onNight = false});

  final int filled, held;
  final int? total;
  final double size;
  final bool onNight;

  @override
  Widget build(BuildContext context) {
    final c = context.ui;
    final all = math.max(held, total ?? held);
    return ExcludeSemantics(
      child: Wrap(
        spacing: size / 4,
        runSpacing: size / 4,
        children: [
          for (var i = 0; i < math.min(all, 60); i++)
            Container(
              width: size,
              height: size,
              decoration: BoxDecoration(
                color: i < filled ? UiColors.here : (i < held && total != null ? null : (onNight ? const Color(0xFF4B4792) : c.line)),
                border: i >= filled && i < held && total != null ? Border.all(color: c.edge, width: 1.5) : null,
                borderRadius: BorderRadius.circular(size / 6),
              ),
            ),
        ],
      ),
    );
  }
}
