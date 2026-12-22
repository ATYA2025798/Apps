import 'dart:math' as math;

import 'package:material_ui/material_ui.dart';

import '../db/app_database.dart';
import '../theme/app_theme.dart';
import 'solid.dart';

/// One stretch of shelf: a category, how many products it holds and how many of them are about to run out.
typedef Bay = ({String name, String kind, int total, int low});

/// The shop's own shelves under its striped awning. Same picture as the dashboard:
/// a stretch of shelf is a category, and an empty place with a yellow card means products there are running out.
class ShelfScene extends StatelessWidget {
  const ShelfScene({super.key, required this.bays, this.replay});

  final List<Bay> bays;
  final Object? replay;

  /// For the sign-in screen, where nobody's stock is shown yet.
  static const sample = ShelfScene(
    bays: [
      (name: '', kind: 'carton', total: 4, low: 0),
      (name: '', kind: 'can', total: 4, low: 0),
      (name: '', kind: 'fruit', total: 4, low: 1),
      (name: '', kind: 'drink', total: 4, low: 0),
      (name: '', kind: 'jug', total: 4, low: 1),
      (name: '', kind: 'oil', total: 4, low: 0),
    ],
  );

  /// The six categories that need a look first: those running out, then the shop's own order.
  static List<Bay> baysOf(List<Category> categories, List<Product> products) {
    final all = <Bay>[
      for (final c in categories)
        if (products.where((p) => p.categoryId == c.id).toList() case final mine when mine.isNotEmpty)
          (name: c.name, kind: kindOf(c.name), total: mine.length, low: mine.where((p) => p.stockMilli <= p.lowStockMilli).length),
    ];
    final order = [for (var i = 0; i < all.length; i++) i]
      ..sort((a, b) => all[a].low == all[b].low ? a.compareTo(b) : all[b].low.compareTo(all[a].low));
    return [for (final i in order.take(6)) all[i]];
  }

  static const _words = <String, List<String>>{
    'carton': ['ألبان', 'أجبان', 'حليب', 'dairy', 'milk'],
    'bread': ['مخبوز', 'خبز', 'bak', 'bread'],
    'can': ['معلب', 'can', 'tin'],
    'sack': ['حبوب', 'بقول', 'أرز', 'طحين', 'grain', 'rice', 'flour'],
    'oil': ['زيوت', 'زيت', 'توابل', 'بهارات', 'oil', 'spice'],
    'drink': ['مشروب', 'عصير', 'مياه', 'drink', 'water', 'juice'],
    'jug': ['منظف', 'clean', 'soap'],
    'crisp': ['سناك', 'حلويات', 'شيبس', 'snack', 'sweet'],
    'fruit': ['خضار', 'فواكه', 'fruit', 'veg'],
  };

  /// The first matching word in a category's name picks what stands there (same list as the dashboard).
  static String kindOf(String name) {
    final n = name.toLowerCase();
    for (final MapEntry(:key, :value) in _words.entries) {
      if (value.any(n.contains)) return key;
    }
    return 'box';
  }

  static const _places = 4;
  static const _bay = 1.94, _pitch = 1.02, _lip = .25, _deep = .62;

  @override
  Widget build(BuildContext context) {
    final rtl = Directionality.of(context) == TextDirection.rtl;
    final rows = bays.length > 3 ? 2 : 1;
    final per = math.max(1, (bays.length / rows).ceil());
    final high = rows * _pitch + .74;
    final wide = per * _bay + .1;
    ({double x, double y}) spot(int i) => (x: (rtl ? -1 : 1) * (i % per - (per - 1) / 2) * _bay, y: (rows - 1 - i ~/ per) * _pitch + _lip);

    final fixed = <Mesh>[_wall(high), for (var r = 0; r < rows; r++) ..._board(r * _pitch + _lip)];
    final front = <Mesh>[for (var i = 0; i <= per; i++) _post((i - per / 2) * _bay, high), _awning(high)];
    return SolidView(
      build: (t) => [
        ...fixed,
        for (final (i, b) in bays.indexed) ..._stand(b, spot(i).x, spot(i).y, t, i / math.max(1, bays.length)),
        ...front,
      ],
      width: wide,
      height: high,
      look: V3(0, high / 2 + .02, 0),
      yaw: 0,
      pitch: .07,
      swing: .2,
      ordered: true,
      replay: replay,
      duration: const Duration(milliseconds: 1300),
      labels: [
        for (final (i, b) in bays.indexed)
          if (b.name.isNotEmpty) (V3(spot(i).x, spot(i).y - _lip / 2, .03), .155, _short(b.name), UiColors.night),
      ],
    );
  }

  static String _short(String s) => s.characters.length > 17 ? '${s.characters.take(16)}…' : s;

  // ---- the shop -----------------------------------------------------------------------------------------------

  static Mesh _wall(double high) => Mesh([
    Face(
      [const V3(-9, -1, -_deep), const V3(9, -1, -_deep), V3(9, high + 1, -_deep), V3(-9, high + 1, -_deep)],
      const Color(0xFF33435B),
      lit: true,
    ),
  ], shadow: false);

  static List<Mesh> _board(double y) => [
    // the shade the goods stand in, then the board and its white front edge
    Mesh([
      Face(
        [V3(-9, y, -_deep + .01), V3(9, y, -_deep + .01), V3(9, y + .34, -_deep + .01), V3(-9, y + .34, -_deep + .01)],
        const Color(0x33101826),
        lit: true,
      ),
    ], shadow: false),
    boxMesh(18, .05, _deep, const Color(0xFFB9C2CC), y: y - .05, shadow: false).at(const V3(0, 0, -_deep / 2)),
    Mesh([
      Face([V3(-9, y - _lip, .02), V3(9, y - _lip, .02), V3(9, y, .02), V3(-9, y, .02)], const Color(0xFFEDF0F3), lit: true),
      Face(
        [V3(-9, y - _lip - .05, .02), V3(9, y - _lip - .05, .02), V3(9, y - _lip, .02), V3(-9, y - _lip, .02)],
        const Color(0xFF1F2B3D),
        lit: true,
      ),
    ], shadow: false),
  ];

  static Mesh _post(double x, double high) => boxMesh(.05, high, .05, const Color(0xFF55657E), shadow: false).at(V3(x, 0, .05));

  static Mesh _awning(double high) {
    const stripe = .38, edge = 7;
    final top = high + .12, low = high - .3;
    return Mesh([
      for (var s = -14; s < 14; s++) ...[
        Face([
          V3(s * stripe, low, .5),
          V3((s + 1) * stripe, low, .5),
          V3((s + 1) * stripe, top, -.2),
          V3(s * stripe, top, -.2),
        ], s.isEven ? const Color(0xFFEA580C) : const Color(0xFFF7F4EE)),
        Face(
          [
            V3(s * stripe, low, .5),
            for (var i = 0; i <= edge; i++)
              V3((s + i / edge) * stripe, low - .07 - .11 * math.sqrt(math.max(0, 1 - math.pow(i / edge * 2 - 1, 2))), .5),
            V3((s + 1) * stripe, low, .5),
          ],
          s.isEven ? const Color(0xFFC9480C) : const Color(0xFFE3DED5),
          lit: true,
        ),
      ],
    ], shadow: false);
  }

  // ---- what stands on it ----------------------------------------------------------------------------------------

  static Iterable<Mesh> _stand(Bay b, double x, double y, double t, double wait) sync* {
    final empty = b.low == 0 ? 0 : (b.low / b.total * _places).ceil().clamp(1, _places);
    // Empty places sit in the middle, where a hand reaches first.
    final gone = const [2, 1, 3, 0].take(empty).toSet();
    for (var i = 0; i < _places; i++) {
      final k = Curves.easeOutBack.transform(((t * 1.7) - wait * .45 - i * .06).clamp(0.0, 1.0));
      if (k <= .01) continue;
      final at = V3(x + (i - (_places - 1) / 2) * .455, y, -.26);
      if (gone.contains(i)) {
        yield* _card(at + const V3(0, 0, .18), k);
      } else {
        yield _scaled(_thing(b.kind, (i * 2 + b.name.length) % 3), k * 1.18).at(at);
      }
    }
  }

  static Iterable<Mesh> _card(V3 at, double k) sync* {
    Face plate(double x0, double x1, double y0, double y1, double z, Color c) =>
        Face([V3(x0 * k, y0 * k, z), V3(x1 * k, y0 * k, z), V3(x1 * k, y1 * k, z - .04), V3(x0 * k, y1 * k, z - .04)], c, lit: true);
    yield Mesh([plate(-.17, .17, 0, .27, 0, UiColors.runout)], shadow: false).at(at);
    yield Mesh([
      plate(-.11, .11, .165, .2, .01, const Color(0xFF2A2208)),
      plate(-.065, .065, .085, .11, .01, const Color(0xFF2A2208)),
    ], shadow: false).at(at);
  }

  static Mesh _scaled(Mesh m, double k) => Mesh([
    for (final f in m.faces) Face([for (final p in f.points) p * k], f.color, back: f.back, lit: f.lit),
  ], shadow: false);

  static final _made = <String, Mesh>{};

  static Mesh _thing(String kind, int v) => _made.putIfAbsent('$kind$v', () => _merge(_parts(kind, v)));

  static Mesh _merge(List<Mesh> parts) => Mesh([for (final m in parts) ...m.faces], shadow: false);

  static const _cream = Color(0xFFF1EDE4), _navy = Color(0xFF2F5187), _tomato = Color(0xFFD5482F), _mustard = Color(0xFFE6A836);
  static const _olive = Color(0xFF84993F), _teal = Color(0xFF348E96), _wine = Color(0xFF8C3340), _wood = Color(0xFFB98A56);
  static const _sky = Color(0xFF7AB0D2), _rose = Color(0xFFDB8A93), _tin = Color(0xFFC6CDD4);

  static List<Mesh> _parts(String kind, int v) {
    Color pick(Color a, Color b, Color c) => [a, b, c][v];
    Mesh tube(double r, double h, double y, Color c, {double? top}) => tubeMesh(r, h, c, y: y, rTop: top, sides: 14);
    switch (kind) {
      case 'carton':
        final c = pick(_navy, _tomato, _olive);
        return [
          boxMesh(.24, .3, .2, _cream),
          boxMesh(.246, .14, .206, c, y: .05),
          Mesh([
            const Face([V3(-.12, .3, .1), V3(.12, .3, .1), V3(.12, .4, 0), V3(-.12, .4, 0)], _cream),
            const Face([V3(.12, .3, .1), V3(.12, .3, -.1), V3(.12, .4, 0)], _cream),
            const Face([V3(-.12, .3, -.1), V3(-.12, .3, .1), V3(-.12, .4, 0)], _cream),
          ]),
          boxMesh(.24, .05, .02, c, y: .4),
        ];
      case 'bread':
        final c = pick(const Color(0xFFD49C58), const Color(0xFFDDAF70), const Color(0xFFC08048));
        return [
          boxMesh(.32, .16, .2, c),
          boxMesh(.13, .16, .206, _cream, y: .001),
          boxMesh(.29, .15, .19, c, y: .165),
          boxMesh(.13, .15, .196, _cream, y: .166),
        ];
      case 'can':
        final c = pick(_tomato, _mustard, _teal);
        return [
          for (final y in const [0.0, .24]) ...[tube(.13, .03, y, _tin), tube(.133, .17, y + .03, c), tube(.13, .03, y + .2, _tin)],
        ];
      case 'sack':
        final c = pick(_cream, const Color(0xFFDFCAA2), const Color(0xFFEBE1CB));
        return [boxMesh(.31, .38, .19, c), boxMesh(.18, .17, .196, pick(_tomato, _olive, _navy), y: .1), boxMesh(.23, .06, .08, c, y: .38)];
      case 'oil':
      case 'drink':
        final oil = kind == 'oil';
        final c = oil ? pick(const Color(0xFFD5A622), _olive, const Color(0xFFE0BB45)) : pick(_tomato, const Color(0xFF7A4F2D), _teal);
        return [
          tube(.11, .1, 0, c),
          tube(.112, .12, .1, _cream),
          tube(.11, .07, .22, c),
          tube(.11, .11, .29, c, top: .045),
          tube(.045, .05, .4, c),
          tube(.05, .05, .45, oil ? _wine : _cream),
        ];
      case 'jug':
        final c = pick(_sky, _olive, _rose);
        return [
          boxMesh(.27, .3, .16, c),
          boxMesh(.18, .15, .166, _cream, y: .06),
          boxMesh(.09, .1, .09, c, y: .3).at(const V3(-.06, 0, 0)),
          boxMesh(.12, .07, .1, _navy, y: .39).at(const V3(-.06, 0, 0)),
        ];
      case 'crisp':
        final c = pick(_mustard, _tomato, _navy);
        return [
          boxMesh(.27, .04, .03, c),
          boxMesh(.28, .3, .12, c, y: .04),
          boxMesh(.17, .12, .126, _cream, y: .13),
          boxMesh(.27, .04, .03, c, y: .34),
        ];
      case 'fruit':
        final c = pick(const Color(0xFFD13F29), const Color(0xFF98B240), const Color(0xFFEDBB37));
        return [
          boxMesh(.34, .15, .24, _wood),
          for (final x in const [-.105, 0.0, .105])
            ...[tube(.05, .04, .15, c, top: .062), tube(.062, .045, .19, c, top: .026)].map((m) => m.at(V3(x, 0, 0))),
          for (final x in const [-.052, .052])
            ...[tube(.05, .04, .235, c, top: .062), tube(.062, .045, .275, c, top: .026)].map((m) => m.at(V3(x, 0, 0))),
        ];
      default:
        final c = pick(_rose, _sky, _mustard);
        return [boxMesh(.29, .36, .18, c), boxMesh(.2, .15, .186, _cream, y: .13)];
    }
  }
}

/// The awning's hanging edge, drawn flat: it closes the header of the till.
class AwningEdge extends StatelessWidget {
  const AwningEdge({super.key});

  @override
  Widget build(BuildContext context) => const ExcludeSemantics(
    child: SizedBox(
      height: 16,
      width: double.infinity,
      child: CustomPaint(painter: _AwningEdgePainter()),
    ),
  );
}

class _AwningEdgePainter extends CustomPainter {
  const _AwningEdgePainter();

  @override
  void paint(Canvas canvas, Size size) {
    final n = (size.width / 26).round() | 1; // odd, so both ends wear the same colour
    final w = size.width / n;
    for (var i = 0; i < n; i++) {
      canvas.drawRRect(
        RRect.fromRectAndCorners(
          Rect.fromLTWH(i * w, 0, w, size.height),
          bottomLeft: Radius.elliptical(w / 2, 10),
          bottomRight: Radius.elliptical(w / 2, 10),
        ),
        Paint()..color = i.isEven ? const Color(0xFFEA580C) : const Color(0xFFF7F4EE),
      );
    }
  }

  @override
  bool shouldRepaint(_AwningEdgePainter old) => false;
}
