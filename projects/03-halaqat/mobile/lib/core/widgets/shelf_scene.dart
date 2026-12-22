import 'package:material_ui/material_ui.dart';

import '../theme/app_theme.dart';
import '../theme/app_tokens.dart';
import 'solid.dart';

const _leather = Color(0xFF1D6A40);
const _leatherAlt = Color(0xFF195E38);
const _paper = Color(0xFFF1E9D6);
const _wood = Color(0xFF6A3E26);
const _woodIn = Color(0xFF2B180E);
const _inlay = Color(0xFFD8C39C);

/// One juz: the share of its pages that is memorised, and the part of the juz that is due for review.
typedef JuzShare = ({double known, double due});

/// The rab'a: a case holding the mushaf in thirty volumes, in two tiers. A volume stands out of the case by its
/// memorised share; the gold at its head is what is due for review.
class ShelfScene extends StatelessWidget {
  const ShelfScene(this.juz, {super.key});

  /// Thirty shares, juz 1 first. Empty while loading: every volume is down.
  final List<JuzShare> juz;

  /// A half-memorised mushaf for the screens that have no student.
  static final sample = [
    for (var i = 0; i < 30; i++)
      (known: i < 12 ? .06 + (i * 7 % 5) * .02 : (i - 11) / 19, due: i > 12 && i % 3 != 0 ? .06 + (i % 4) * .05 : 0.0),
  ];

  static const _per = 15, _step = .5, _deep = 1.2, _case = .56, _rise = 1.5, _long = _per * _step + .12;
  static const _tier = V3(0, 1.36, -1.75);

  V3 _at(int i, bool rtl) => V3((i % _per - (_per - 1) / 2) * _step * (rtl ? -1 : 1), 0, 0) + (i < _per ? const V3(0, 0, 0) : _tier);

  @override
  Widget build(BuildContext context) {
    final rtl = Directionality.of(context) == TextDirection.rtl;
    const front = _deep / 2 + .2;
    return SolidView(
      width: 8.7,
      height: 5.25,
      look: const V3(0, 1.56, -.6),
      yaw: .1,
      pitch: .38,
      swing: .1,
      ordered: true,
      replay: Object.hashAll(juz),
      labels: [
        for (var i = 0; i < 30; i++)
          // A tall volume in the front tier stands before the number behind it.
          if (i < _per || juz.length < 30 || juz[i - _per].known < .5) (_at(i, rtl) + const V3(0, _case / 2, front + .06), '${i + 1}'),
      ],
      labelStyle: const TextStyle(fontFamily: AppTokens.displayFont, fontSize: 11, height: 1, fontWeight: FontWeight.w700, color: _inlay),
      build: (t) => [
        for (final row in [1, 0]) ...[
          if (row == 1) boxMesh(_long + .5, _tier.y, _deep + .7, _woodIn).at(V3(0, 0, _tier.z)),
          ..._back(row == 1 ? _tier : const V3(0, 0, 0)),
          // The camera stands a little to the left, so the volumes are painted from the right.
          for (final i in [for (var k = 0; k < _per; k++) row * _per + (rtl ? k : _per - 1 - k)]) ..._volume(i, _at(i, rtl), t),
          boxMesh(_long + .24, _case, .1, _wood, shadow: false).at((row == 1 ? _tier : const V3(0, 0, 0)) + const V3(0, 0, front)),
          for (final y in [.045, _case - .065])
            boxMesh(
              _long + .24,
              .02,
              .01,
              _inlay,
              y: y,
              shadow: false,
            ).at((row == 1 ? _tier : const V3(0, 0, 0)) + const V3(0, 0, front + .056)),
        ],
      ],
    );
  }

  List<Mesh> _back(V3 at) => [
    boxMesh(_long, .06, _deep + .4, _woodIn, shadow: at.y == 0).at(at),
    boxMesh(_long + .24, _case, .1, _wood, shadow: false).at(at + const V3(0, 0, -_deep / 2 - .2)),
    for (final side in [1.0, -1.0]) boxMesh(.12, _case + .12, _deep + .5, _wood, shadow: false).at(at + V3(side * (_long / 2 + .06), 0, 0)),
  ];

  List<Mesh> _volume(int i, V3 at, double t) {
    final share = i < juz.length ? juz[i] : (known: 0.0, due: 0.0);
    final k = (t * 1.6 - (i % _per) * .04).clamp(0.0, 1.0);
    final top = _case + .06 + share.known * _rise * k;
    final gold = share.due.clamp(0.0, share.known) * _rise * k;
    const w = _step - .05, x = w / 2 - .05, z = _deep / 2 - .02;
    final color = i.isEven ? _leather : _leatherAlt;
    return [
      boxMesh(w, top, _deep, color, shadow: false).at(at),
      if (gold > .01) boxMesh(w + .012, gold, _deep + .012, UiColors.due, y: top - gold + .002, top: color, shadow: false).at(at),
      Mesh([
        Face([V3(-x, top + .004, z), V3(x, top + .004, z), V3(x, top + .004, -z), V3(-x, top + .004, -z)], _paper),
      ], shadow: false).at(at),
    ];
  }
}

/// The dark card of one student: who, the shelf, and its numbers.
class ShelfCard extends StatelessWidget {
  const ShelfCard({super.key, required this.title, this.note, required this.juz, required this.footer, this.display = false, this.onTap});

  final String title;
  final String? note;
  final List<JuzShare> juz;
  final Widget footer;

  /// Set the title in the display face (for a statement, not for a name).
  final bool display;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) => Material(
    color: UiColors.stage,
    borderRadius: BorderRadius.circular(AppTheme.card),
    clipBehavior: Clip.antiAlias,
    child: InkWell(
      onTap: onTap,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 14, 16, 0),
            child: Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        title,
                        style: TextStyle(
                          fontFamily: display ? AppTokens.displayFont : null,
                          fontSize: display ? 23 : 18,
                          height: 1.4,
                          fontWeight: FontWeight.w700,
                          color: Colors.white,
                        ),
                      ),
                      if (note != null) Text(note!, style: const TextStyle(fontSize: 14, height: 1.5, color: UiColors.nightText)),
                    ],
                  ),
                ),
                if (onTap != null) const Icon(Icons.chevron_right_rounded, color: UiColors.nightText),
              ],
            ),
          ),
          SizedBox(height: 212, child: ShelfScene(juz)),
          ColoredBox(color: UiColors.night, child: footer),
        ],
      ),
    ),
  );
}
