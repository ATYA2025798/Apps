import 'dart:math' as math;

import 'package:material_ui/material_ui.dart';

import '../theme/app_theme.dart';

/// The subscriber's house on the generator's line, drawn in real 3D with a plain canvas (no engine, no plugin).
/// Windows, wire and doorstep light up only while electricity is on. Drag sideways to look around.
class HouseScene extends StatefulWidget {
  const HouseScene({super.key, required this.on});

  final bool on;

  @override
  State<HouseScene> createState() => _HouseSceneState();
}

class _HouseSceneState extends State<HouseScene> with SingleTickerProviderStateMixin {
  late final AnimationController _power = AnimationController(vsync: this, duration: const Duration(milliseconds: 900), value: 0);
  double _yaw = .62;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    _apply();
  }

  @override
  void didUpdateWidget(HouseScene old) {
    super.didUpdateWidget(old);
    if (old.on != widget.on) _apply();
  }

  void _apply() {
    if (MediaQuery.disableAnimationsOf(context)) {
      _power.value = widget.on ? 1 : 0;
    } else {
      widget.on ? _power.forward() : _power.reverse();
    }
  }

  @override
  void dispose() {
    _power.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => ExcludeSemantics(
    child: GestureDetector(
      behavior: HitTestBehavior.opaque,
      onHorizontalDragUpdate: (d) => setState(() => _yaw = (_yaw + d.delta.dx * .008).clamp(.2, 1.15)),
      child: RepaintBoundary(
        child: CustomPaint(size: Size.infinite, painter: _HousePainter(_power, _yaw)),
      ),
    ),
  );
}

class _V {
  const _V(this.x, this.y, this.z);

  final double x, y, z; // y is up
}

class _Box {
  const _Box(this.min, this.max, this.color, {this.windows = 0, this.floors = 0});

  final _V min, max;
  final Color color;
  final int windows, floors;
}

class _HousePainter extends CustomPainter {
  _HousePainter(this.power, this.yaw) : super(repaint: power);

  final Animation<double> power;
  final double yaw;

  static const _pitch = .5;
  static const _wall = Color(0xFFD5DDF3);
  static const _roof = Color(0xFFB9C5E6);

  // Painter's order is computed per frame from each box's centre.
  static const _boxes = [
    _Box(_V(-6.6, 0, -4.4), _V(-3.4, 2.5, -1.4), _wall, windows: 2, floors: 1),
    _Box(_V(-2.2, 0, -1.6), _V(2.2, 4.6, 2.2), _wall, windows: 2, floors: 2),
    _Box(_V(3.6, 0, -4.8), _V(6.8, 3.4, -1.8), _wall, windows: 2, floors: 1),
  ];

  @override
  void paint(Canvas canvas, Size size) {
    canvas.clipRect(Offset.zero & size);
    final lit = Curves.easeOut.transform(power.value);
    final scale = math.min(size.width / 18.5, size.height / 9.6);
    final origin = Offset(size.width / 2 - scale * 2.1, size.height * .74);
    final cy = math.cos(yaw), sy = math.sin(yaw);
    final cp = math.cos(_pitch), sp = math.sin(_pitch);

    (Offset, double) project(_V v) {
      final x = v.x * cy - v.z * sy;
      final z = v.x * sy + v.z * cy; // towards the viewer
      final persp = 26 / (26 - z);
      return (origin + Offset(x, -(v.y * cp) + z * sp * .86) * scale * persp, z);
    }

    Offset p(double x, double y, double z) => project(_V(x, y, z)).$1;

    // Light on the ground in front of the door.
    if (lit > 0) {
      final door = p(0, 0, 3.4);
      final r = scale * 5.2;
      canvas.save();
      canvas.translate(door.dx, door.dy);
      canvas.scale(1, .42);
      canvas.drawCircle(
        Offset.zero,
        r,
        Paint()
          ..shader = RadialGradient(
            colors: [
              MwColors.live.withValues(alpha: .34 * lit),
              MwColors.live.withValues(alpha: 0),
            ],
          ).createShader(Rect.fromCircle(center: Offset.zero, radius: r)),
      );
      canvas.restore();
    }

    final order = [..._boxes]..sort((a, b) => _depth(a, sy, cy).compareTo(_depth(b, sy, cy)));
    for (final b in order) {
      _box(canvas, b, p, sy, cy, lit, scale);
    }
    _pole(canvas, p, scale, lit);
  }

  double _depth(_Box b, double sy, double cy) => (b.min.x + b.max.x) / 2 * sy + (b.min.z + b.max.z) / 2 * cy;

  void _quad(Canvas canvas, List<Offset> pts, Color color) => canvas.drawPath(Path()..addPolygon(pts, true), Paint()..color = color);

  Color _shade(Color c, double light) => Color.lerp(MwColors.night, c, light)!;

  void _box(Canvas canvas, _Box b, Offset Function(double, double, double) p, double sy, double cy, double lit, double scale) {
    final a = b.min, z = b.max;
    final night = .62 + .38 * lit; // a street without power is darker, not only its windows
    // Soft contact shadow.
    _quad(canvas, [
      p(a.x - .1, 0, a.z),
      p(z.x + 1.1, 0, a.z),
      p(z.x + 1.1, 0, z.z + .5),
      p(a.x - .1, 0, z.z + .5),
    ], Colors.black.withValues(alpha: .2));
    // Yaw stays between .2 and 1.15 rad, so the front (+z) and the right side (+x) are the visible walls.
    _quad(canvas, [p(z.x, 0, a.z), p(z.x, z.y, a.z), p(z.x, z.y, z.z), p(z.x, 0, z.z)], _shade(b.color, (.38 + .12 * sy) * night));
    _quad(canvas, [p(a.x, 0, z.z), p(a.x, z.y, z.z), p(z.x, z.y, z.z), p(z.x, 0, z.z)], _shade(b.color, (.52 + .16 * cy) * night));

    final glass = Color.lerp(const Color(0xFF1A2856), MwColors.live, lit)!;
    void windows(int n, double from, double to, Offset Function(double t, double y) at) {
      final step = (to - from) / n;
      for (var f = 0; f < b.floors; f++) {
        final h = z.y / b.floors;
        for (var i = 0; i < n; i++) {
          final u = from + step * (i + .5);
          final pts = [
            at(u - step * .22, h * f + h * .36),
            at(u - step * .22, h * f + h * .74),
            at(u + step * .22, h * f + h * .74),
            at(u + step * .22, h * f + h * .36),
          ];
          if (lit > 0) {
            canvas.drawPath(
              Path()..addPolygon(pts, true),
              Paint()
                ..color = MwColors.live.withValues(alpha: .45 * lit)
                ..maskFilter = MaskFilter.blur(BlurStyle.normal, scale * .3),
            );
          }
          _quad(canvas, pts, glass);
        }
      }
    }

    windows(b.windows, a.x, z.x, (u, y) => p(u, y, z.z));
    windows(b.windows, a.z, z.z, (u, y) => p(z.x, y, u));

    // Flat roof with its parapet, then the water tanks every roof here carries.
    const o = .16, h = .36;
    _quad(canvas, [
      p(z.x + o, z.y, a.z - o),
      p(z.x + o, z.y + h, a.z - o),
      p(z.x + o, z.y + h, z.z + o),
      p(z.x + o, z.y, z.z + o),
    ], _shade(_roof, .5 * night));
    _quad(canvas, [
      p(a.x - o, z.y, z.z + o),
      p(a.x - o, z.y + h, z.z + o),
      p(z.x + o, z.y + h, z.z + o),
      p(z.x + o, z.y, z.z + o),
    ], _shade(_roof, .74 * night));
    _quad(canvas, [
      p(a.x - o, z.y + h, a.z - o),
      p(z.x + o, z.y + h, a.z - o),
      p(z.x + o, z.y + h, z.z + o),
      p(a.x - o, z.y + h, z.z + o),
    ], _shade(_wall, .92 * night));
    _tank(canvas, p, a.x + (z.x - a.x) * .3, z.y + h, a.z + (z.z - a.z) * .4, scale, night);
  }

  void _tank(Canvas canvas, Offset Function(double, double, double) p, double x, double y, double z, double scale, double night) {
    final base = p(x, y, z), top = p(x, y + .95, z);
    final rx = scale * .46, ry = rx * .46;
    canvas.drawPath(
      Path()
        ..moveTo(top.dx - rx, top.dy)
        ..lineTo(base.dx - rx, base.dy)
        ..arcToPoint(Offset(base.dx + rx, base.dy), radius: Radius.elliptical(rx, ry), clockwise: false)
        ..lineTo(top.dx + rx, top.dy)
        ..close(),
      Paint()
        ..shader = LinearGradient(colors: [_shade(_wall, .72 * night), _shade(_wall, .3 * night)])
            .createShader(Rect.fromLTRB(top.dx - rx, top.dy, top.dx + rx, base.dy)),
    );
    canvas.drawOval(Rect.fromCenter(center: top, width: rx * 2, height: ry * 2), Paint()..color = _shade(_wall, .84 * night));
  }

  void _pole(Canvas canvas, Offset Function(double, double, double) p, double scale, double lit) {
    final wood = Paint()
      ..color = const Color(0xFF7083B8)
      ..strokeCap = StrokeCap.round
      ..strokeWidth = scale * .16;
    canvas.drawLine(p(5.2, 0, 1.4), p(5.2, 6, 1.4), wood);
    canvas.drawLine(p(4.5, 5.6, 1.4), p(5.9, 5.6, 1.4), wood..strokeWidth = scale * .12);

    // One wire to the subscriber's roof, one on to the neighbour.
    _wire(canvas, p(4.6, 5.7, 1.4), p(2.36, 4.96, 2.36), scale, lit);
    _wire(canvas, p(5.8, 5.7, 1.4), p(3.44, 3.76, -1.64), scale, lit);
  }

  void _wire(Canvas canvas, Offset from, Offset to, double scale, double lit) {
    final wire = Path()
      ..moveTo(from.dx, from.dy)
      ..quadraticBezierTo((from.dx + to.dx) / 2, math.max(from.dy, to.dy) + scale * .45, to.dx, to.dy);
    if (lit > 0) {
      canvas.drawPath(
        wire,
        Paint()
          ..style = PaintingStyle.stroke
          ..strokeWidth = scale * .2
          ..color = MwColors.live.withValues(alpha: .5 * lit)
          ..maskFilter = MaskFilter.blur(BlurStyle.normal, scale * .16),
      );
    }
    canvas.drawPath(
      wire,
      Paint()
        ..style = PaintingStyle.stroke
        ..strokeWidth = math.max(1.4, scale * .07)
        ..color = Color.lerp(const Color(0xFF5468A3), MwColors.live, lit)!,
    );
  }

  @override
  bool shouldRepaint(_HousePainter old) => old.yaw != yaw;
}
