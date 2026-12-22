import 'dart:math' as math;

import 'package:material_ui/material_ui.dart';

import '../theme/app_theme.dart';
import '../theme/app_tokens.dart';

/// A small real-3D view on a plain canvas: lit faces, cast shadows, perspective. No engine and no plugin,
/// so it costs nothing on old phones. Drag sideways to look around.
class V3 {
  const V3(this.x, this.y, this.z);

  final double x, y, z; // y is up, z comes towards the viewer

  V3 operator +(V3 o) => V3(x + o.x, y + o.y, z + o.z);
  V3 operator -(V3 o) => V3(x - o.x, y - o.y, z - o.z);
  V3 operator *(double k) => V3(x * k, y * k, z * k);
  double dot(V3 o) => x * o.x + y * o.y + z * o.z;
  V3 cross(V3 o) => V3(y * o.z - z * o.y, z * o.x - x * o.z, x * o.y - y * o.x);
  V3 get unit {
    final l = math.sqrt(dot(this));
    return l == 0 ? this : this * (1 / l);
  }

  /// Turned around the vertical axis.
  V3 turn(double a) => V3(x * math.cos(a) + z * math.sin(a), y, -x * math.sin(a) + z * math.cos(a));
}

/// Points run counter-clockwise seen from outside. [back] paints the other side; without it the face is hidden from behind.
class Face {
  const Face(this.points, this.color, {this.back, this.lit = false});

  final List<V3> points;
  final Color color;
  final Color? back;
  final bool lit; // gives its own light: never shaded
}

class Mesh {
  const Mesh(this.faces, {this.shadow = true});

  final List<Face> faces;
  final bool shadow;

  Mesh at(V3 by, {double turn = 0}) => Mesh([
    for (final f in faces) Face([for (final p in f.points) p.turn(turn) + by], f.color, back: f.back, lit: f.lit),
  ], shadow: shadow);
}

/// A box standing on [y], centred on x and z.
Mesh boxMesh(double w, double h, double d, Color color, {double y = 0, Color? top, bool shadow = true}) {
  final x = w / 2, z = d / 2, t = y + h;
  return Mesh([
    Face([V3(-x, t, z), V3(x, t, z), V3(x, t, -z), V3(-x, t, -z)], top ?? color),
    Face([V3(-x, y, z), V3(x, y, z), V3(x, t, z), V3(-x, t, z)], color),
    Face([V3(x, y, z), V3(x, y, -z), V3(x, t, -z), V3(x, t, z)], color),
    Face([V3(x, y, -z), V3(-x, y, -z), V3(-x, t, -z), V3(x, t, -z)], color),
    Face([V3(-x, y, -z), V3(-x, y, z), V3(-x, t, z), V3(-x, t, -z)], color),
  ], shadow: shadow);
}

/// A cylinder or cone frustum standing on [y]. With [hollow] you see inside it.
Mesh tubeMesh(
  double r,
  double h,
  Color color, {
  double? rTop,
  double y = 0,
  int sides = 28,
  Color? top,
  Color? hollow,
  bool shadow = true,
}) {
  final rt = rTop ?? r;
  V3 p(int i, double rad, double yy) => V3(math.cos(i * 2 * math.pi / sides) * rad, yy, -math.sin(i * 2 * math.pi / sides) * rad);
  return Mesh([
    if (hollow == null && rt > 0) Face([for (var i = 0; i < sides; i++) p(i, rt, y + h)], top ?? color),
    for (var i = 0; i < sides; i++) Face([p(i, r, y), p(i + 1, r, y), p(i + 1, rt, y + h), p(i, rt, y + h)], color, back: hollow),
  ], shadow: shadow);
}

class SolidView extends StatefulWidget {
  const SolidView({
    super.key,
    required this.build,
    required this.width,
    required this.height,
    this.look = const V3(0, 0, 0),
    this.yaw = .5,
    this.pitch = .5,
    this.swing = .45,
    this.duration = const Duration(milliseconds: 1100),
    this.replay,
    this.curve = Curves.easeOutCubic,
    this.ordered = false,
    this.labels = const [],
  });

  /// The scene at moment [t], from 0 (start) to 1 (settled).
  final List<Mesh> Function(double t) build;

  /// World units that must fit across and down.
  final double width, height;
  final V3 look;
  final double yaw, pitch, swing;
  final Duration duration;
  final Curve curve;

  /// Paint the meshes in the order given (for things stacked on each other) instead of by distance.
  final bool ordered;

  /// Short texts painted flat over the scene: the point they are centred on, height in world units, text, colour.
  final List<(V3, double, String, Color)> labels;

  /// The motion runs once, and again when this value changes.
  final Object? replay;

  @override
  State<SolidView> createState() => _SolidViewState();
}

class _SolidViewState extends State<SolidView> with SingleTickerProviderStateMixin {
  late final AnimationController _c = AnimationController(vsync: this, duration: widget.duration);
  late double _yaw = widget.yaw;
  bool _started = false;

  void _run() => MediaQuery.disableAnimationsOf(context) ? _c.value = 1 : _c.forward(from: 0);

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    if (!_started) {
      _started = true;
      _run();
    }
  }

  @override
  void didUpdateWidget(SolidView old) {
    super.didUpdateWidget(old);
    if (old.replay != widget.replay) _run();
  }

  @override
  void dispose() {
    _c.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => ExcludeSemantics(
    child: GestureDetector(
      behavior: HitTestBehavior.opaque,
      onHorizontalDragUpdate: widget.swing == 0
          ? null
          : (d) => setState(() => _yaw = (_yaw - d.delta.dx * .006).clamp(widget.yaw - widget.swing, widget.yaw + widget.swing)),
      child: RepaintBoundary(
        child: CustomPaint(size: Size.infinite, painter: _SolidPainter(widget, _c, _yaw)),
      ),
    ),
  );
}

class _SolidPainter extends CustomPainter {
  _SolidPainter(this.view, this.motion, this.yaw) : super(repaint: motion);

  final SolidView view;
  final Animation<double> motion;
  final double yaw;

  static final _light = const V3(-.45, 1, .55).unit;

  @override
  void paint(Canvas canvas, Size size) {
    canvas.clipRect(Offset.zero & size);
    final meshes = view.build(view.curve.transform(motion.value));
    final scale = math.min(size.width / view.width, size.height / view.height);
    final far = view.width * 2.6;
    final cy = math.cos(yaw), sy = math.sin(yaw), cp = math.cos(view.pitch), sp = math.sin(view.pitch);
    final eye = V3(-sy * cp, sp, cy * cp); // from the scene to the viewer

    double depth(V3 v) => (v - view.look).dot(eye);
    Offset project(V3 v) {
      final r = v - view.look;
      final k = far / (far - r.dot(eye)) * scale;
      final z = -r.x * sy + r.z * cy;
      return Offset(size.width / 2 + (r.x * cy + r.z * sy) * k, size.height / 2 - (r.y * cp - z * sp) * k);
    }

    final blur = Paint()
      ..color = Colors.black.withValues(alpha: .26)
      ..maskFilter = MaskFilter.blur(BlurStyle.normal, scale * .1);
    for (final m in meshes.where((m) => m.shadow)) {
      final ground = [
        for (final f in m.faces)
          for (final p in f.points) project(V3(p.x - _light.x / _light.y * p.y, 0, p.z - _light.z / _light.y * p.y)),
      ];
      canvas.drawPath(Path()..addPolygon(_hull(ground), true), blur);
    }

    double near(Mesh m) {
      var sum = 0.0, n = 0;
      for (final f in m.faces) {
        for (final p in f.points) {
          sum += depth(p);
          n++;
        }
      }
      return n == 0 ? 0 : sum / n;
    }

    final order = [for (final m in meshes) (view.ordered ? 0.0 : near(m), m)];
    if (!view.ordered) order.sort((a, b) => a.$1.compareTo(b.$1));
    final fill = Paint();
    final seam = Paint()
      ..style = PaintingStyle.stroke
      ..strokeWidth = .7
      ..strokeJoin = StrokeJoin.round;
    for (final (_, m) in order) {
      final faces = [for (final f in m.faces) (f.points.map(depth).reduce((a, b) => a + b) / f.points.length, f)]
        ..sort((a, b) => a.$1.compareTo(b.$1));
      for (final (_, f) in faces) {
        final n = (f.points[1] - f.points[0]).cross(f.points[2] - f.points[1]).unit;
        final front = n.dot(eye) >= 0;
        if (!front && f.back == null) continue;
        final base = front ? f.color : f.back!;
        final facing = (front ? n : n * -1).dot(_light);
        final color = f.lit ? base : Color.lerp(UiColors.night, base, (.5 + .54 * math.max(0, facing)).clamp(0, 1))!;
        final path = Path()..addPolygon([for (final p in f.points) project(p)], true);
        canvas.drawPath(path, fill..color = color);
        // A clear face drawn over its own edge would show every seam.
        if (base.a == 1) canvas.drawPath(path, seam..color = color);
      }
    }
    for (final (at, height, text, color) in view.labels) {
      final k = far / (far - depth(at)) * scale;
      final p = TextPainter(
        text: TextSpan(
          text: text,
          style: TextStyle(fontFamily: AppTokens.fontFamily, fontSize: height * k, height: 1, fontWeight: FontWeight.w700, color: color),
        ),
        textDirection: TextDirection.ltr,
      )..layout();
      p.paint(canvas, project(at) - Offset(p.width / 2, p.height * .43));
      p.dispose();
    }
  }

  List<Offset> _hull(List<Offset> pts) {
    final s = [...pts]..sort((a, b) => a.dx == b.dx ? a.dy.compareTo(b.dy) : a.dx.compareTo(b.dx));
    if (s.length < 3) return s;
    double cross(Offset o, Offset a, Offset b) => (a.dx - o.dx) * (b.dy - o.dy) - (a.dy - o.dy) * (b.dx - o.dx);
    List<Offset> half(Iterable<Offset> it) {
      final h = <Offset>[];
      for (final p in it) {
        while (h.length > 1 && cross(h[h.length - 2], h.last, p) <= 0) {
          h.removeLast();
        }
        h.add(p);
      }
      return h..removeLast();
    }

    return [...half(s), ...half(s.reversed)];
  }

  @override
  bool shouldRepaint(_SolidPainter old) => true;
}
