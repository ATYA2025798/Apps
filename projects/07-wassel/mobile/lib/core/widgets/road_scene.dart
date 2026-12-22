import 'dart:math' as math;

import 'package:material_ui/material_ui.dart';

import '../theme/app_theme.dart';
import 'solid.dart';

/// Where the driver is between the shop and the customer's door.
enum RoadStop { before, shop, road, door }

const _card = Color(0xFFC99A5B), _tape = Color(0xFFEBD3A6), _tyre = Color(0xFF1B1E20), _steel = Color(0xFFB4BBBF);
const _shirt = Color(0xFF2C5C8F), _trousers = Color(0xFF39424A), _skin = Color(0xFFC68F66), _helmet = Color(0xFF22384E);

/// The driver's street: the shop on one side, the customer's home on the other, the driver's own vehicle between them.
/// The vehicle stands where the order stands, carries as many parcels as were picked up, and is yellow only while it works.
class RoadScene extends StatelessWidget {
  const RoadScene({super.key, this.vehicle = 'motorcycle', this.stop = RoadStop.before, this.parcels = 0, this.working = true});

  final String vehicle;
  final RoadStop stop;
  final int parcels;
  final bool working;

  static const _where = {RoadStop.before: -1.84, RoadStop.shop: -.92, RoadStop.road: .3, RoadStop.door: 1.12};

  @override
  Widget build(BuildContext context) {
    final way = Directionality.of(context) == TextDirection.rtl ? -1.0 : 1.0;
    final dark = Theme.of(context).brightness == Brightness.dark;
    Color c(int hex) => dark ? Color.lerp(Color(hex), const Color(0xFF1E2A31), .52)! : Color(hex);
    final street = _street(way, c, dark);
    final to = _where[stop]!;
    return ClipRect(
      child: SolidView(
        width: 5.2,
        height: 2.2,
        look: const V3(0, .78, 0),
        yaw: 0,
        pitch: .16,
        swing: .16,
        ordered: true,
        duration: const Duration(milliseconds: 1500),
        replay: (stop, parcels, working),
        build: (t) {
          final x = (to - .8 * (1 - t)) * way;
          return [
            ...street,
            Mesh([_oval(x, .3, .62, .2, const Color(0x55000000))], shadow: false),
            for (final m in _ride()) m.at(V3(x, 0, .3), turn: way < 0 ? math.pi : 0),
          ];
        },
      ),
    );
  }

  // ---- street -------------------------------------------------------------------------------------------------

  List<Mesh> _street(double way, Color Function(int) c, bool dark) {
    Mesh one(List<Face> f) => Mesh(f, shadow: false);
    final glass = dark ? const Color(0xFFE9DDBB) : const Color(0xFF6E8791);
    final far = c(0xFFB5CAD3);
    List<Face> window(double x, double y, double w, double h, double z) => [
      _plate(x - w / 2 - .025, x + w / 2 + .025, y - .025, y + h + .025, z, c(0xFFF7F4EC)),
      _plate(x - w / 2, x + w / 2, y, y + h, z + .004, glass),
    ];
    List<Mesh> tank(double x, double y) => [
      for (final d in [-.07, .07]) one([_plate(x + d - .012, x + d + .012, y, y + .08, -1.02, c(0xFF4A5054))]),
      tubeMesh(.12, .2, c(0xFF2A2E31), y: y + .08, sides: 14, top: c(0xFF3C4145), shadow: false).at(V3(x, 0, -1.05)),
    ];
    final s = -1.5 * way, h = 1.72 * way, m = .22 * way;
    return [
      // the city behind, only as shapes
      one([
        for (final (x, w, y) in const [
          (-3.1, 1.1, .95),
          (-2.0, .7, 1.45),
          (-.9, .9, 1.02),
          (.1, .6, 1.36),
          (1.0, .8, 1.0),
          (2.0, .7, 1.6),
          (3.0, 1.1, 1.2),
        ])
          _plate(x * way - w / 2, x * way + w / 2, 0, y, -2.4, far),
      ]),
      // pavement, kerb, road
      one([_floor(-6, 6, -2.4, -.2, .03, c(0xFFC9CBC8))]),
      one([_plate(-6, 6, -.02, .03, -.2, c(0xFF9DA19F))]),
      one([_floor(-6, 6, -.2, 5, 0, c(0xFF4A4F53))]),
      one([for (var i = -5; i < 6; i++) _floor(i * .95 - .25, i * .95 + .25, .78, .84, .002, c(0xFFE8EAE8))]),
      // a garden wall and trees between the two
      ..._block(m, 1.55, .42, -1.3, -.95, c(0xFFE6DFD0), c(0xFFC5BCA9), c(0xFFF2ECDF)),
      for (final (dx, r) in const [(-.42, .27), (.34, .32)]) ...[
        one([_plate(m + dx - .03, m + dx + .03, .3, .75, -1.4, c(0xFF7B5D43))]),
        one([_disc(m + dx, .92, r, -1.38, c(0xFF55804F)), _disc(m + dx - .06 * way, .98, r * .72, -1.37, c(0xFF6E9A62))]),
      ],
      // the shop
      ..._block(s, 1.5, 1.22, -1.35, -.62, c(0xFFF0E7D6), c(0xFFCDC2AE), c(0xFFFAF4E8)),
      one([
        _plate(s - .75, s + .75, 1.14, 1.22, -.615, c(0xFFD9CDB7)),
        _plate(s - .66, s + .18, .16, .72, -.61, c(0xFF35505C)),
        for (final (i, k) in const [0xFFD9534A, 0xFFE8B04B, 0xFF6E9A62, 0xFF4F86AE, 0xFFE07F3F].indexed)
          _plate(s - .6 + i * .155, s - .49 + i * .155, .2, .32 + (i.isEven ? .1 : .04), -.606, c(k)),
        _plate(s + .28, s + .62, .03, .72, -.61, c(0xFF2F6F5E)),
      ]),
      one([
        for (var i = 0; i < 8; i++)
          Face(
            [
              V3(s - .74 + i * .185, .76, -.28),
              V3(s - .74 + (i + 1) * .185, .76, -.28),
              V3(s - .74 + (i + 1) * .185, 1.02, -.61),
              V3(s - .74 + i * .185, 1.02, -.61),
            ],
            i.isEven ? c(0xFFC8432F) : c(0xFFF8F4EA),
            lit: true,
          ),
        for (var i = 0; i < 8; i++)
          _plate(s - .74 + i * .185, s - .74 + (i + 1) * .185, .69, .76, -.28, i.isEven ? c(0xFFA93524) : c(0xFFE3DDCF)),
      ]),
      ...tank(s - .42 * way, 1.22),
      // the customer's home
      ..._block(h, 1.24, 1.5, -1.35, -.62, c(0xFFE9C9B4), c(0xFFC39F89), c(0xFFF4DDCD)),
      one([
        _plate(h - .62, h + .62, .73, .77, -.612, c(0xFFD0AB95)),
        ...window(h - .33, .95, .24, .3, -.61),
        ...window(h + .33, .95, .24, .3, -.61),
        ...window(h + .33 * way, .26, .24, .28, -.61),
        _plate(h - .3 * way - .16, h - .3 * way + .16, .03, .6, -.61, c(0xFF2B6E8F)),
        _plate(h - .3 * way - .02, h - .3 * way + .02, .28, .33, -.606, c(0xFFE8EAE8)),
      ]),
      ...tank(h + .34 * way, 1.5),
      one([
        Face(
          [V3(h - .5, 1.52, -.8), V3(h - .02, 1.52, -.8), V3(h - .02, 1.68, -1.1), V3(h - .5, 1.68, -1.1)],
          c(0xFF2C4A6B),
          back: c(0xFF2C4A6B),
          lit: true,
        ),
      ]),
    ];
  }

  // ---- vehicle, driving towards +x -------------------------------------------------------------------------------

  List<Mesh> _ride() {
    final body = working ? UiColors.go : _steel;
    final n = math.min(parcels, 3);
    List<Mesh> wheel(double x, double r, [double z = .035]) => [
      _slab(_circle(x, r, r), -z, z, _tyre),
      _slab(_circle(x, r, r * .58), -z - .004, z + .004, _steel),
      _slab(_circle(x, r, r * .16), -z - .008, z + .008, _tyre),
    ];
    List<Mesh> load(double x, double y) => [for (var i = 0; i < n; i++) ..._parcel(x + (i == 2 ? .02 : (i.isOdd ? .03 : 0)), y + i * .235)];
    switch (vehicle) {
      case 'car':
        return [
          _slab(const [(-.62, .14), (.62, .14), (.64, .34), (.36, .4), (-.6, .42), (-.64, .3)], -.24, .24, body),
          _slab(const [(-.52, .42), (.36, .4), (.16, .66), (-.42, .66)], -.21, .21, body),
          _slab(const [(-.45, .44), (-.12, .43), (-.12, .62), (-.38, .62)], -.215, .215, const Color(0xFF33464F)),
          _slab(const [(-.07, .43), (.27, .42), (.13, .62), (-.07, .62)], -.215, .215, const Color(0xFF33464F)),
          _slab(const [(.58, .27), (.645, .27), (.645, .34), (.58, .345)], -.245, .245, Colors.white),
          ...wheel(-.37, .14, .25),
          ...wheel(.38, .14, .25),
          if (n > 0) _limb(-.42, .675, .14, .675, .02, -.2, .2, _tyre),
          for (var i = 0; i < n; i++) ..._parcel(-.3 + i * .25, .685),
        ];
      case 'tuktuk':
        return [
          ...wheel(-.42, .15, .22),
          ...wheel(.46, .15),
          _limb(.36, .6, .46, .16, .045, -.03, .03, _tyre),
          _slab(const [(-.1, .18), (.3, .18), (.38, .5), (.3, .52), (.2, .3), (-.1, .3)], -.09, .09, body),
          ...load(-.42, .34),
          _slab(const [(-.72, .24), (-.1, .24), (-.1, .48), (-.72, .48)], -.24, .24, body),
          _slab(const [(-.72, .44), (-.1, .44), (-.1, .48), (-.72, .48)], -.245, .245, const Color(0x33000000)),
          _slab(const [(-.08, .3), (.12, .3), (.12, .38), (-.08, .38)], -.1, .1, _tyre),
          ..._rider(.16, -.08),
        ];
      case 'bicycle':
        return [
          for (final x in [-.32, .34]) ...[
            _slab(_circle(x, .2, .2), -.014, .014, _tyre),
            _slab(_circle(x, .2, .165), -.016, .016, const Color(0xFFD9DEE0)),
            _slab(_circle(x, .2, .03), -.02, .02, _tyre),
          ],
          _limb(-.32, .2, -.02, .2, .03, -.02, .02, body),
          _limb(-.02, .2, -.12, .5, .03, -.02, .02, body),
          _limb(-.32, .2, -.12, .46, .03, -.02, .02, body),
          _limb(-.02, .2, .24, .5, .03, -.02, .02, body),
          _limb(-.12, .46, .24, .5, .03, -.02, .02, body),
          _limb(.34, .2, .22, .6, .03, -.025, .025, body),
          _limb(-.2, .52, -.04, .52, .04, -.05, .05, _tyre),
          _limb(-.52, .44, -.16, .44, .02, -.08, .08, _tyre),
          ...load(-.38, .45),
          ..._rider(.04, .06),
        ];
      default:
        return [
          ...wheel(-.33, .17),
          ...wheel(.34, .17),
          _limb(.2, .54, .34, .17, .045, -.045, .045, _tyre),
          _slab(
            const [(-.42, .22), (-.05, .15), (.13, .15), (.26, .52), (.17, .54), (.06, .28), (-.06, .28), (-.1, .42), (-.44, .44)],
            -.09,
            .09,
            body,
          ),
          _slab(const [(.23, .42), (.29, .42), (.29, .5), (.24, .5)], -.05, .05, Colors.white),
          _slab(const [(-.4, .43), (-.06, .41), (-.05, .47), (-.4, .49)], -.095, .095, _tyre),
          _limb(-.62, .47, -.32, .47, .03, -.1, .1, _tyre),
          ...load(-.48, .485),
          ..._rider(0, 0),
          _limb(.1, .6, .22, .53, .035, -.13, .13, _tyre),
        ];
    }
  }

  static List<Mesh> _parcel(double x, double y) => [
    _slab([(x - .125, y), (x + .125, y), (x + .125, y + .23), (x - .125, y + .23)], -.13, .13, _card),
    _slab([(x - .025, y - .001), (x + .025, y - .001), (x + .025, y + .232), (x - .025, y + .232)], -.133, .133, _tape),
  ];

  static List<Mesh> _rider(double dx, double dy) => [
    _limb(-.17 + dx, .52 + dy, .07 + dx, .47 + dy, .1, -.1, .1, _trousers),
    _limb(.05 + dx, .5 + dy, .06 + dx, .2 + dy, .08, -.1, .1, _trousers),
    _limb(.02 + dx, .19 + dy, .13 + dx, .19 + dy, .05, -.11, .11, _tyre),
    _limb(-.17 + dx, .48 + dy, -.08 + dx, .84 + dy, .19, -.12, .12, _shirt),
    _limb(-.09 + dx, .79 + dy, .06 + dx, .65 + dy, .075, -.16, .16, const Color(0xFF244E7B)),
    _limb(.04 + dx, .66 + dy, .16 + dx, .59 + dy, .06, -.15, .15, _skin),
    _slab(_circle(-.03 + dx, .97 + dy, .085), -.08, .08, _skin),
    _slab(
      [
        for (var i = 0; i <= 12; i++)
          (-.04 + dx + .115 * math.cos(math.pi * (.02 + i / 12)), .97 + dy + .115 * math.sin(math.pi * (.02 + i / 12))),
      ],
      -.1,
      .1,
      _helmet,
    ),
    _slab([(-.155 + dx, .9 + dy), (-.075 + dx, .9 + dy), (-.075 + dx, .99 + dy), (-.155 + dx, .99 + dy)], -.1, .1, _helmet),
  ];

  // ---- shapes ----------------------------------------------------------------------------------------------------

  static Face _plate(double x0, double x1, double y0, double y1, double z, Color c) =>
      Face([V3(x0, y0, z), V3(x1, y0, z), V3(x1, y1, z), V3(x0, y1, z)], c, back: c, lit: true);

  static Face _floor(double x0, double x1, double z0, double z1, double y, Color c) =>
      Face([V3(x0, y, z1), V3(x1, y, z1), V3(x1, y, z0), V3(x0, y, z0)], c, back: c, lit: true);

  static Face _disc(double x, double y, double r, double z, Color c) =>
      Face([for (final p in _circle(x, y, r, 22)) V3(p.$1, p.$2, z)], c, back: c, lit: true);

  static Face _oval(double x, double z, double rx, double rz, Color c) => Face(
    [for (var i = 0; i < 24; i++) V3(x + rx * math.cos(i * math.pi / 12), .003, z - rz * math.sin(i * math.pi / 12))],
    c,
    back: c,
    lit: true,
  );

  static List<(double, double)> _circle(double x, double y, double r, [int n = 18]) => [
    for (var i = 0; i < n; i++) (x + r * math.cos(i * 2 * math.pi / n), y + r * math.sin(i * 2 * math.pi / n)),
  ];

  /// A building: its own light, so the colours stay clean at phone size.
  static List<Mesh> _block(double x, double w, double h, double z0, double z1, Color front, Color side, Color top) {
    final a = x - w / 2, b = x + w / 2;
    return [
      Mesh([
        Face([V3(b, .03, z1), V3(b, .03, z0), V3(b, h, z0), V3(b, h, z1)], side, lit: true),
        Face([V3(a, .03, z0), V3(a, .03, z1), V3(a, h, z1), V3(a, h, z0)], side, lit: true),
        _floor(a, b, z0, z1, h, top),
        _plate(a, b, .03, h, z1, front),
      ], shadow: false),
    ];
  }

  /// A flat outline (anticlockwise, seen from the side) given thickness.
  static Mesh _slab(List<(double, double)> p, double z0, double z1, Color c) => Mesh([
    Face([for (final q in p.reversed) V3(q.$1, q.$2, z0)], c, lit: true),
    for (var i = 0; i < p.length; i++)
      if (p[(i + 1) % p.length] case final n)
        Face([V3(p[i].$1, p[i].$2, z1), V3(p[i].$1, p[i].$2, z0), V3(n.$1, n.$2, z0), V3(n.$1, n.$2, z1)], c),
    Face([for (final q in p) V3(q.$1, q.$2, z1)], c, lit: true),
  ], shadow: false);

  static Mesh _limb(double x0, double y0, double x1, double y1, double w, double z0, double z1, Color c) {
    final dx = x1 - x0, dy = y1 - y0, l = math.sqrt(dx * dx + dy * dy);
    final nx = -dy / l * w / 2, ny = dx / l * w / 2;
    return _slab([(x0 - nx, y0 - ny), (x1 - nx, y1 - ny), (x1 + nx, y1 + ny), (x0 + nx, y0 + ny)], z0, z1, c);
  }
}
