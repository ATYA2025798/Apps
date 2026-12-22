import 'dart:math' as math;

import 'package:material_ui/material_ui.dart';

import '../theme/app_theme.dart';
import 'solid.dart';

const _paper = Color(0xFFF6F2E8);
const _flap = Color(0xFFE6E0D1);
const _seal = Color(0xFF1B8A80);
const _wood = Color(0xFF1C6A62);

/// One sponsorship as an envelope. [open] runs from 0 (sealed) to 1 (the sponsor has seen the video: gold inside).
List<Mesh> _envelope(V3 at, {double open = 0, double turn = 0, bool sealed = true}) {
  const w = 3.3, h = .15, d = 2.2, reach = 1.3;
  final a = open * 2.05;
  const top = h + .012;
  return [
    boxMesh(w, h, d, _paper).at(at, turn: turn),
    if (open > 0)
      const Mesh([
        Face([V3(-w / 2 + .1, top, -d / 2 + .02), V3(0, top, .12), V3(w / 2 - .1, top, -d / 2 + .02)], UiColors.seen),
      ], shadow: false).at(at + const V3(0, .002, 0), turn: turn),
    Mesh([
      Face(
        [const V3(-w / 2, top, -d / 2), V3(0, top + .01 + reach * math.sin(a), -d / 2 + reach * math.cos(a)), const V3(w / 2, top, -d / 2)],
        _flap,
        back: UiColors.seen,
      ),
    ], shadow: open > 0).at(at + const V3(0, .004, 0), turn: turn),
    if (open == 0 && sealed) tubeMesh(.17, .03, _seal, sides: 18, shadow: false).at(at + const V3(0, top + .02, .12), turn: turn),
  ];
}

/// The latest delivery, seen up close: sealed while its video waits, opened in gold once watched.
class EnvelopeScene extends StatelessWidget {
  const EnvelopeScene({super.key, required this.watched});

  final bool watched;

  @override
  Widget build(BuildContext context) => SolidView(
    width: 5.6,
    height: 3.7,
    look: V3(0, watched ? .55 : .12, 0),
    yaw: .42,
    pitch: .62,
    duration: const Duration(milliseconds: 1200),
    replay: watched,
    ordered: true,
    build: (t) => _envelope(V3(0, watched ? 0 : (1 - t) * .8, 0), open: watched ? t : 0),
  );
}

/// The envelopes still in the agent's hands: one per sponsorship due this month, on the desk tray.
class PileScene extends StatelessWidget {
  const PileScene({super.key, required this.count});

  static const _shown = 14;

  final int count;

  @override
  Widget build(BuildContext context) {
    final n = math.min(count, _shown);
    return SolidView(
      width: 6.4,
      height: 2.6 + n * .16,
      look: V3(0, n * .075, 0),
      yaw: .5,
      pitch: .5,
      replay: count,
      ordered: true,
      build: (t) => [
        boxMesh(4.3, .12, 3.1, _wood, y: -.13, shadow: false),
        for (var i = 0; i < n; i++)
          ..._envelope(
            V3(math.sin(i * 5.1) * .1, i * .165 + (1 - (t * (1 + i * .06)).clamp(0, 1)) * (1.2 + i * .1), math.cos(i * 3.7) * .07),
            turn: math.sin(i * 2.3) * .09,
            sealed: i == n - 1,
          ),
      ],
    );
  }
}
