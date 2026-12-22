import 'dart:math' as math;

import 'package:material_ui/material_ui.dart';

import '../theme/app_theme.dart';
import 'solid.dart';

/// What a device looks like at each point of its repair. The same pictures as the bench on the dashboard.
enum DeviceLook { dark, cracked, tagged, open, part, bars, lit, down }

const _metal = Color(0xFFA9B6C1), _glass = Color(0xFF141B22), _glare = Color(0xFF26323D), _coat = Color(0xFF55687A);
const _board = Color(0xFF1F6A55), _chip = Color(0xFFB4BDC3), _black = Color(0xFF20282F), _copper = Color(0xFFB87F3F);
const _bars = [Color(0xFFE9EDF0), Color(0xFFE3C44A), Color(0xFF4FA98B), Color(0xFFB0578F), Color(0xFFC8443B), Color(0xFF3F6DB3)];

/// One device on the mat.
class BenchDevice {
  const BenchDevice(this.look, [this.type = 'phone']);

  final DeviceLook look;
  final String type;

  double get w => switch (type) {
    'laptop' => 1.75,
    'tablet' => 1.45,
    _ => 1.0,
  };
  double get d => switch (type) {
    'laptop' => 1.2,
    'tablet' => 1.95,
    _ => 2.05,
  };

  @override
  bool operator ==(Object other) => other is BenchDevice && other.look == look && other.type == type;

  @override
  int get hashCode => Object.hash(look, type);
}

/// The technician's own mat with the devices they hold, the next one first.
class MatScene extends StatelessWidget {
  const MatScene(this.devices, {super.key});

  final List<BenchDevice> devices;

  static const most = 24;

  @override
  Widget build(BuildContext context) {
    final way = Directionality.of(context) == TextDirection.rtl ? -1.0 : 1.0;
    final n = math.min(devices.length, most);
    final cols = n <= 5 ? math.max(n, 4) : (n <= 12 ? 6 : 8);
    final rows = n == 0 ? 1 : (n / cols).ceil();
    const gx = 1.36, gz = 2.85;
    V3 place(int i) => V3(((i % cols) - (cols - 1) / 2) * gx * way, 0, ((i ~/ cols) - (rows - 1) / 2) * gz);
    return ClipRect(
      child: SolidView(
        width: cols * gx + 1.1,
        height: rows * 2.15 + .5,
        look: V3(0, .15, rows == 1 ? -.1 : 0),
        yaw: 0,
        pitch: .82,
        swing: .22,
        ordered: true,
        replay: Object.hashAll(devices.take(most)),
        build: (t) => [
          _mat(),
          for (var i = 0; i < n; i++)
            if (((t * (n + 3)) - i).clamp(0.0, 3.0) / 3 case final p when p > 0)
              ..._device(
                devices[i],
                open: p,
                scale: devices[i].type == 'phone' ? 1 : .72,
              ).map((m) => m.at(place(i) + V3(0, (1 - p) * .8, 0))),
        ],
      ),
    );
  }
}

/// One device, close: it opens when it is under repair and lights up when it works again.
class DeviceScene extends StatelessWidget {
  const DeviceScene(this.device, {super.key});

  final BenchDevice device;

  @override
  Widget build(BuildContext context) {
    final way = Directionality.of(context) == TextDirection.rtl ? -1.0 : 1.0;
    return ClipRect(
      child: SolidView(
        width: 3.6,
        height: 2.15,
        look: const V3(0, .28, 0),
        yaw: -.5 * way,
        pitch: .62,
        swing: .7,
        ordered: true,
        duration: const Duration(milliseconds: 1400),
        replay: device,
        build: (t) => [_mat(), ..._device(device, open: t)],
      ),
    );
  }
}

Mesh _mat() => Mesh([
  for (var i = -14; i <= 14; i++) ...[
    _flat(-14, 14, i * .8, i * .8 + .018, 0, const Color(0x24FFFFFF)),
    _flat(i * .8, i * .8 + .018, -12, 12, 0, const Color(0x24FFFFFF)),
  ],
], shadow: false);

/// Glass, frame and insides, painted from the mat upwards.
List<Mesh> _device(BenchDevice it, {double open = 1, double scale = 1}) {
  final w = it.w * scale, d = it.d * scale, r = it.type == 'laptop' ? .06 : .15 * scale;
  final apart = it.look == DeviceLook.open || it.look == DeviceLook.part;
  if (it.type == 'laptop') return _laptop(it.look, w, d, open);
  const h = .1;
  final x = w / 2, z = d / 2;
  Mesh top(List<Face> f) => Mesh(f, shadow: false);
  List<Mesh> screen(double y, V3 Function(V3) move) => [
    _plate(w, d, r, y, y + .035, _metal, _glass, move),
    top([
      ...switch (it.look) {
        DeviceLook.lit => [
          _round(w - .1, d - .1, r * .8, y + .036, Color.lerp(_glass, UiColors.lit, ((open - .45) / .4).clamp(0, 1))!, move),
          if (open > .85) ...[
            _flat(-w * .2, w * .2, -z * .5, -z * .5 + .13, y + .037, Colors.white, move),
            _flat(-w * .11, w * .11, -z * .5 + .19, -z * .5 + .24, y + .037, Colors.white, move),
          ],
        ],
        DeviceLook.bars => [
          for (final (i, c) in _bars.indexed)
            _flat(-x + .07, x - .07, -z + .12 + i * (d - .24) / 6, -z + .12 + (i + 1) * (d - .24) / 6, y + .036, c, move),
        ],
        _ => [
          Face(
            [
              for (final p in [V3(-x + .09, y + .036, z - .3), V3(-x + .09, y + .036, -z + .14), V3(x * .35, y + .036, -z + .09)]) move(p),
            ],
            _glare,
            back: _glare,
            lit: true,
          ),
        ],
      },
      if (it.look == DeviceLook.cracked)
        for (final (a, b) in const [
          ((.12, -.3), (-.5, -.12)),
          ((.12, -.3), (.5, -.44)),
          ((.12, -.3), (.34, .34)),
          ((.12, -.3), (-.2, .5)),
          ((.12, -.3), (-.08, -.5)),
          ((-.14, -.23), (-.3, .1)),
          ((.24, .05), (.5, .02)),
          ((.02, .05), (-.36, .3)),
        ])
          _line(
            V3(a.$1 * (w - .1), y + .037, a.$2 * (d - .1)),
            V3(b.$1 * (w - .1), y + .037, b.$2 * (d - .1)),
            .012,
            const Color(0xFFD5DEE5),
            move,
          ),
    ]),
  ];
  V3 same(V3 p) => p;

  if (it.look == DeviceLook.down) {
    return [
      _plate(w, d, r, 0, h + .035, _metal, _coat, same),
      top([_round(w * .44, w * .62, .1, h + .037, const Color(0xFF3E4E5D), (p) => p + V3(-x + w * .3, 0, -z + w * .4))]),
      for (final k in [.26, .54]) ...[
        top([_disc(-x + w * .3, -z + w * k, w * .12, h + .04, _black)]),
        top([_disc(-x + w * .3, -z + w * k, w * .06, h + .042, const Color(0xFF52677A))]),
      ],
    ];
  }
  if (!apart) {
    return [
      if (it.look == DeviceLook.lit && open > .6)
        Mesh([_round(w + .5, d + .5, .35, .001, UiColors.lit.withValues(alpha: .16), same)], shadow: false),
      _plate(w, d, r, 0, h, _metal, _metal, same, shadow: true),
      ...screen(h, same),
      if (it.look == DeviceLook.tagged) ...[
        top([
          Face(
            [
              for (final p in const [V3(-.3, 0, .16), V3(.3, 0, .16), V3(.3, 0, -.26), V3(.18, 0, -.36), V3(-.3, 0, -.36)])
                p.turn(-.22) * scale + V3(0, h + .05, .12),
            ],
            const Color(0xFFF5F1E6),
            back: const Color(0xFFF5F1E6),
            lit: true,
          ),
          for (final (i, l) in const [.34, .44, .24].indexed)
            _line(
              V3(-.2, 0, -.2 + i * .12).turn(-.22) * scale + V3(0, h + .052, .12),
              V3(-.2 + l, 0, -.2 + i * .12).turn(-.22) * scale + V3(0, h + .052, .12),
              .03,
              const Color(0xFF6E7B86),
              same,
            ),
        ]),
      ],
    ];
  }

  // Under repair: the frame with what is inside it, and the screen held open above.
  final up = open * open * (3 - 2 * open);
  V3 lift(V3 p) {
    final a = .5 * up, zz = p.z + z;
    return V3(p.x, p.y + .04 + up * .16 + zz * math.sin(a), -z + zz * math.cos(a) - up * d * .34);
  }

  return [
    _plate(w, d, r, 0, h, _metal, const Color(0xFF323C45), same, shadow: true),
    top([
      _flat(-x + .08, -x + w * .4, -z + .1, z - .5, h + .001, _board),
      _flat(-x + .08, x * .3, -z + .1, -z + .46, h + .001, _board),
      _flat(-x + .1, x - .1, z - .32, z - .12, h + .001, _board),
      for (final (a, b, s) in [(.13, .2, .17), (.13, .56, .14), (.16, .86, .11), (.14, 1.12, .15)])
        if (b + s < d - .55) _flat(-x + a, -x + a + s, -z + b, -z + b + s, h + .002, _chip),
      _flat(-.12, .12, z - .29, z - .14, h + .002, _chip),
      _disc(x - w * .24, -z + w * .26, w * .14, h + .002, _black),
      _disc(x - w * .24, -z + w * .26, w * .07, h + .003, const Color(0xFF52677A)),
    ]),
    if (it.look == DeviceLook.open)
      boxMesh(w * .42, .05, d * .5, _black, y: h, top: const Color(0xFF2B353D), shadow: false).at(V3(x - w * .28, 0, d * .06))
    else
      top([
        // The bay is empty: the part has not arrived.
        for (final (a, b) in [
          (V3(x - w * .49, h + .002, -d * .19), V3(x - .07, h + .002, -d * .19)),
          (V3(x - w * .49, h + .002, d * .31), V3(x - .07, h + .002, d * .31)),
          (V3(x - w * .49, h + .002, -d * .19), V3(x - w * .49, h + .002, d * .31)),
          (V3(x - .07, h + .002, -d * .19), V3(x - .07, h + .002, d * .31)),
        ])
          _line(a, b, .022, _copper, same),
      ]),
    ...screen(.0, lift),
  ];
}

List<Mesh> _laptop(DeviceLook look, double w, double d, double open) {
  V3 same(V3 p) => p;
  final x = w / 2, z = d / 2, apart = look == DeviceLook.open || look == DeviceLook.part;
  // p.z runs from the hinge (+z) to the upper edge (-z); the screen leans back a little.
  V3 hinge(V3 p) => V3(p.x, .09 + (z - p.z) * .94 * open, -z - (z - p.z) * .3);
  final panel = switch (look) {
    DeviceLook.lit => Color.lerp(_glass, UiColors.lit, ((open - .5) / .4).clamp(0, 1))!,
    _ => _glass,
  };
  Face on(double x0, double x1, double z0, double z1, Color c) => Face(
    [
      for (final p in [V3(x0, 0, z0), V3(x1, 0, z0), V3(x1, 0, z1), V3(x0, 0, z1)]) hinge(p),
    ],
    c,
    back: c,
    lit: true,
  );
  return [
    if (look != DeviceLook.down) ...[
      Mesh([on(-x, x, z, -z, _metal)]),
      Mesh([on(-x + .05, x - .05, z - .05, -z + .05, panel)], shadow: false),
      if (look == DeviceLook.bars)
        Mesh([
          for (final (i, c) in _bars.indexed) on(-x + .05 + i * (w - .1) / 6, -x + .05 + (i + 1) * (w - .1) / 6, z - .05, -z + .05, c),
        ], shadow: false),
      if (look == DeviceLook.lit && open > .9) Mesh([on(-w * .16, w * .16, .02, -.1, Colors.white)], shadow: false),
      if (look == DeviceLook.cracked)
        Mesh([
          for (final (a, b) in const [((.1, .1), (-.45, .4)), ((.1, .1), (.45, .3)), ((.1, .1), (.2, -.42)), ((.1, .1), (-.35, -.3))])
            _line(V3(a.$1 * w, 0, a.$2 * d), V3(b.$1 * w, 0, b.$2 * d), .014, const Color(0xFFD5DEE5), hinge),
        ], shadow: false),
    ],
    _plate(w, d, .06, 0, look == DeviceLook.down ? .16 : .09, _metal, look == DeviceLook.down ? _coat : _metal, same, shadow: true),
    if (look != DeviceLook.down)
      Mesh([
        if (apart) ...[
          _flat(-x + .07, x - .07, -z + .08, z - .08, .091, const Color(0xFF323C45)),
          _flat(-x + .12, x * .1, -z + .12, 0, .092, _board),
          _flat(-x + .2, -x + .42, -z + .18, -z + .38, .093, _chip),
          _disc(x * .5, -z * .45, d * .14, .093, _black),
          if (look == DeviceLook.open) _flat(-x + .15, x - .15, z * .28, z - .14, .093, _black),
        ] else ...[
          _flat(-x + .1, x - .1, -z + .1, z * .3, .091, _black),
          _flat(-w * .16, w * .16, z * .42, z - .07, .091, const Color(0xFF8796A3)),
        ],
      ], shadow: false),
    if (look == DeviceLook.tagged) Mesh([_flat(-x * .55, -x * .55 + .42, z * .1, z * .75, .1, const Color(0xFFF5F1E6))], shadow: false),
  ];
}

// ---- shapes ------------------------------------------------------------------------------------------------------

V3 _same(V3 p) => p;

Face _flat(double x0, double x1, double z0, double z1, double y, Color c, [V3 Function(V3) move = _same]) => Face(
  [
    for (final p in [V3(x0, y, z1), V3(x1, y, z1), V3(x1, y, z0), V3(x0, y, z0)]) move(p),
  ],
  c,
  back: c,
  lit: true,
);

Face _disc(double x, double z, double r, double y, Color c) =>
    Face([for (var i = 0; i < 18; i++) V3(x + r * math.cos(i * math.pi / 9), y, z - r * math.sin(i * math.pi / 9))], c, back: c, lit: true);

Face _line(V3 a, V3 b, double t, Color c, V3 Function(V3) move) {
  final v = (b - a).unit, n = V3(-v.z, 0, v.x) * (t / 2);
  return Face(
    [
      for (final p in [a - n, b - n, b + n, a + n]) move(p),
    ],
    c,
    back: c,
    lit: true,
  );
}

/// The outline of a device, anticlockwise from above, with round corners.
List<V3> _outline(double w, double d, double r, double y) => [
  for (final (cx, cz, from) in [
    (w / 2 - r, -d / 2 + r, 0),
    (-w / 2 + r, -d / 2 + r, 1),
    (-w / 2 + r, d / 2 - r, 2),
    (w / 2 - r, d / 2 - r, 3),
  ])
    for (var i = 0; i <= 4; i++)
      if ((from + i / 4) * math.pi / 2 case final a) V3(cx + r * math.cos(a), y, cz - r * math.sin(a)),
];

Face _round(double w, double d, double r, double y, Color c, V3 Function(V3) move) =>
    Face([for (final p in _outline(w, d, r, y)) move(p)], c, back: c, lit: true);

Mesh _plate(double w, double d, double r, double y0, double y1, Color side, Color top, V3 Function(V3) move, {bool shadow = false}) {
  final a = _outline(w, d, r, y0).map(move).toList(), b = _outline(w, d, r, y1).map(move).toList();
  return Mesh([
    for (var i = 0; i < a.length; i++) Face([a[i], a[(i + 1) % a.length], b[(i + 1) % a.length], b[i]], side),
    Face(b, top, back: side, lit: true),
  ], shadow: shadow);
}

/// The same device, small and flat, for a line in a list.
class DeviceGlyph extends StatelessWidget {
  const DeviceGlyph(this.device, {super.key, this.height = 44});

  final BenchDevice device;
  final double height;

  @override
  Widget build(BuildContext context) => ExcludeSemantics(
    child: SizedBox(
      width: height * .82,
      height: height,
      child: CustomPaint(painter: _GlyphPainter(device, context.ui.edge)),
    ),
  );
}

class _GlyphPainter extends CustomPainter {
  const _GlyphPainter(this.it, this.edge);

  final BenchDevice it;
  final Color edge;

  @override
  void paint(Canvas canvas, Size s) {
    final laptop = it.type == 'laptop';
    final h = laptop ? s.height * .56 : s.height * (it.type == 'tablet' ? .86 : .96);
    final w = laptop ? s.width * .92 : h * (it.type == 'tablet' ? .74 : .52);
    final box = Rect.fromCenter(center: s.center(Offset(0, laptop ? -2 : 0)), width: w, height: h);
    final p = Paint()..isAntiAlias = true;
    void rr(Rect r, double k, Color c) => canvas.drawRRect(RRect.fromRectAndRadius(r, Radius.circular(k)), p..color = c);
    Rect at(double x, double y, double ww, double hh) =>
        Rect.fromLTWH(box.left + box.width * x, box.top + box.height * y, box.width * ww, box.height * hh);
    if (laptop) rr(Rect.fromLTWH(box.left - 1.5, box.bottom + 1, box.width + 3, 4), 1.5, edge);
    rr(box, laptop ? 2.5 : 4, edge);
    final inner = box.deflate(1.5);
    rr(inner, laptop ? 1.5 : 3, it.look == DeviceLook.down ? _coat : _glass);
    canvas.save();
    canvas.clipRRect(RRect.fromRectAndRadius(inner, Radius.circular(laptop ? 1.5 : 3)));
    switch (it.look) {
      case DeviceLook.lit:
        canvas.drawRect(inner, p..color = UiColors.lit);
        canvas.drawRect(at(.28, .24, .44, .08), p..color = Colors.white);
      case DeviceLook.bars:
        for (final (i, c) in _bars.indexed) {
          canvas.drawRect(at(0, i / 6, 1, 1 / 6 + .01), p..color = c);
        }
      case DeviceLook.open || DeviceLook.part:
        canvas.drawRect(inner, p..color = const Color(0xFF323C45));
        canvas.drawRect(at(.12, .08, .26, .68), p..color = _board);
        canvas.drawRect(at(.12, .82, .76, .1), p..color = _board);
        canvas.drawCircle(at(.7, .17, 0, 0).topLeft, w * .13, p..color = const Color(0xFF52677A));
        if (it.look == DeviceLook.open) {
          canvas.drawRect(at(.48, .32, .4, .42), p..color = _black);
        } else {
          canvas.drawRect(
            at(.48, .32, .38, .42),
            Paint()
              ..color = _copper
              ..style = PaintingStyle.stroke
              ..strokeWidth = 1.2,
          );
        }
      case DeviceLook.down:
        canvas.drawCircle(at(.3, .14, 0, 0).topLeft, w * .11, p..color = _black);
        canvas.drawCircle(at(.3, .29, 0, 0).topLeft, w * .11, p..color = _black);
      default:
        canvas.drawPath(
          Path()..addPolygon([at(0, .9, 0, 0).topLeft, at(0, 0, 0, 0).topLeft, at(.7, 0, 0, 0).topLeft], true),
          p..color = _glare,
        );
        if (it.look == DeviceLook.cracked) {
          final l = Paint()
            ..color = const Color(0xFFD5DEE5)
            ..strokeWidth = .9;
          for (final (x, y) in const [(0.0, .4), (1.0, .08), (.85, .8), (.25, 1.0), (.4, 0.0)]) {
            canvas.drawLine(at(.6, .3, 0, 0).topLeft, at(x, y, 0, 0).topLeft, l);
          }
        }
        if (it.look == DeviceLook.tagged) canvas.drawRect(at(.24, .34, .52, .26), p..color = const Color(0xFFF5F1E6));
    }
    canvas.restore();
  }

  @override
  bool shouldRepaint(_GlyphPainter old) => old.it != it || old.edge != edge;
}
