import 'package:material_ui/material_ui.dart';

import 'solid.dart';

/// The cash in the driver's pocket, already split: the pile that goes to the company and the pile that stays.
/// One bundle is about 100 ₪, so the picture grows with the day.
class CashScene extends StatelessWidget {
  const CashScene({super.key, required this.company, required this.driver, required this.companyLabel, required this.driverLabel});

  final int company, driver;
  final String companyLabel, driverLabel;

  static int _bundles(int agorot) => agorot <= 0 ? 0 : (agorot / 10000).ceil().clamp(1, 7);

  @override
  Widget build(BuildContext context) {
    final way = Directionality.of(context) == TextDirection.rtl ? -1.0 : 1.0;
    final dark = Theme.of(context).brightness == Brightness.dark;
    final ink = dark ? Colors.white : const Color(0xFF1D2022);
    final a = _bundles(company), b = _bundles(driver);
    const desk = Color(0xFF4A4F53);
    List<Mesh> pile(double x, int n, Color note, double t) => [
      for (var i = 0; i < n; i++)
        if (((t * (n + 1)) - i).clamp(0.0, 1.0) case final p when p > 0) ...[
          boxMesh(
            1.05,
            .115,
            .5,
            note,
            y: .01 + i * .12 + (1 - p) * .5,
            top: Color.lerp(note, Colors.white, .25),
            shadow: false,
          ).at(V3(x + (i.isOdd ? .035 : -.02), 0, 0)),
          boxMesh(
            .17,
            .119,
            .506,
            const Color(0xFFF3EFE4),
            y: .01 + i * .12 + (1 - p) * .5,
            shadow: false,
          ).at(V3(x + (i.isOdd ? .035 : -.02), 0, 0)),
        ],
    ];
    final xa = -.95 * way, xb = .95 * way;
    return ClipRect(
      child: SolidView(
        width: 4.2,
        height: 1.75,
        look: const V3(0, .5, 0),
        yaw: 0,
        pitch: .3,
        swing: .3,
        ordered: true,
        replay: (a, b),
        labels: [(V3(xa, .24 + a * .12, 0), .19, companyLabel, ink), (V3(xb, .24 + b * .12, 0), .19, driverLabel, ink)],
        build: (t) => [
          Mesh([
            Face([const V3(-8, 0, 8), const V3(8, 0, 8), const V3(8, 0, -.75), const V3(-8, 0, -.75)], desk, back: desk, lit: true),
          ], shadow: false),
          for (final (x, n) in [(xa, a), (xb, b)])
            if (n > 0)
              Mesh([
                Face(
                  [V3(x - .5, .004, .38), V3(x + .66, .004, .38), V3(x + .66, .004, -.2), V3(x - .5, .004, -.2)],
                  const Color(0x40000000),
                  lit: true,
                ),
              ], shadow: false),
          ...pile(xa, a, const Color(0xFF4F86AE), t),
          ...pile(xb, b, const Color(0xFF5E9A6B), t),
        ],
      ),
    );
  }
}
