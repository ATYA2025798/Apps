import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/grade_marks.dart' show knownGreen, weakRed;
import '../../../core/widgets/shelf_scene.dart';
import '../../../core/widgets/surfaces.dart';

/// Page statuses from the compact 604-char string: m memorized, d review due, w weak, - none.
enum CellStatus { memorized, reviewDue, weak, none }

CellStatus cellFromChar(String c) => switch (c) {
  'm' => CellStatus.memorized,
  'd' => CellStatus.reviewDue,
  'w' => CellStatus.weak,
  _ => CellStatus.none,
};

Color cellColor(UiColors c, CellStatus s) => switch (s) {
  CellStatus.memorized => knownGreen,
  CellStatus.reviewDue => UiColors.due,
  CellStatus.weak => weakRed,
  CellStatus.none => c.line,
};

String cellLabel(AppLocalizations t, CellStatus s) => switch (s) {
  CellStatus.memorized => t.statusMemorized,
  CellStatus.reviewDue => t.statusReviewDue,
  CellStatus.weak => t.statusWeak,
  CellStatus.none => t.statusNone,
};

/// The thirty shares of the 3D case, from the map string and the juz of every page.
List<JuzShare> shelfOf(String compact, List<int> juzOfPage) {
  final all = List.filled(30, 0), known = List.filled(30, 0), due = List.filled(30, 0);
  for (var i = 0; i < juzOfPage.length; i++) {
    final j = juzOfPage[i] - 1;
    all[j]++;
    final s = i < compact.length ? cellFromChar(compact[i]) : CellStatus.none;
    if (s != CellStatus.none) known[j]++;
    if (s == CellStatus.reviewDue) due[j]++;
  }
  return [for (var j = 0; j < 30; j++) (known: all[j] == 0 ? 0.0 : known[j] / all[j], due: all[j] == 0 ? 0.0 : due[j] / all[j])];
}

/// The mushaf map: the shelf of thirty volumes, then one row per juz with all its pages. A row opens into numbered,
/// tappable pages. Built for smooth scrolling on low-end phones: a closed row is a single paint and the list is lazy.
class MushafMapView extends StatefulWidget {
  const MushafMapView({super.key, required this.compact, required this.juzOfPage, this.onPageTap});

  /// 604 status chars (page 1 first).
  final String compact;

  /// juz number (1..30) for each page index (0-based), from the bundled Quran metadata.
  final List<int> juzOfPage;
  final void Function(int page, CellStatus status)? onPageTap;

  @override
  State<MushafMapView> createState() => _MushafMapViewState();
}

class _MushafMapViewState extends State<MushafMapView> {
  final _expanded = <int>{};
  late Map<int, List<int>> _pagesByJuz;

  @override
  void initState() {
    super.initState();
    _index();
  }

  @override
  void didUpdateWidget(covariant MushafMapView old) {
    super.didUpdateWidget(old);
    if (old.juzOfPage != widget.juzOfPage) _index();
  }

  void _index() {
    _pagesByJuz = {};
    for (var i = 0; i < widget.juzOfPage.length; i++) {
      (_pagesByJuz[widget.juzOfPage[i]] ??= []).add(i + 1);
    }
  }

  CellStatus _status(int page) => page - 1 < widget.compact.length ? cellFromChar(widget.compact[page - 1]) : CellStatus.none;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final counts = {for (final s in CellStatus.values) s: 0};
    for (var p = 1; p <= widget.juzOfPage.length; p++) {
      counts[_status(p)] = counts[_status(p)]! + 1;
    }
    final known = widget.juzOfPage.length - counts[CellStatus.none]!;
    return ListView.builder(
      key: const PageStorageKey('mushaf-map'),
      padding: const EdgeInsets.only(bottom: 24),
      itemCount: 31,
      itemBuilder: (context, juz) {
        if (juz == 0) {
          return Padding(
            padding: const EdgeInsets.all(16),
            child: Semantics(
              label: t.mapOverviewLabel(known),
              child: ShelfCard(
                display: true,
                title: t.knowsPages(known),
                note: t.shelfHint,
                juz: shelfOf(widget.compact, widget.juzOfPage),
                footer: Padding(
                  padding: const EdgeInsets.fromLTRB(16, 12, 16, 14),
                  child: Wrap(
                    spacing: 20,
                    runSpacing: 6,
                    children: [
                      for (final s in CellStatus.values)
                        StateWord(
                          '${cellLabel(t, s)}: ${counts[s]}',
                          s == CellStatus.none ? UiColors.nightText : cellColor(context.ui, s),
                          onNight: true,
                        ),
                    ],
                  ),
                ),
              ),
            ),
          );
        }
        return _JuzRow(
          key: ValueKey('juz-$juz'),
          juz: juz,
          pages: _pagesByJuz[juz] ?? const [],
          status: _status,
          expanded: _expanded.contains(juz),
          onToggle: () => setState(() => _expanded.contains(juz) ? _expanded.remove(juz) : _expanded.add(juz)),
          onPageTap: widget.onPageTap,
        );
      },
    );
  }
}

class _JuzRow extends StatelessWidget {
  const _JuzRow({
    super.key,
    required this.juz,
    required this.pages,
    required this.status,
    required this.expanded,
    required this.onToggle,
    this.onPageTap,
  });

  final int juz;
  final List<int> pages;
  final CellStatus Function(int) status;
  final bool expanded;
  final VoidCallback onToggle;
  final void Function(int page, CellStatus status)? onPageTap;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final c = context.ui;
    final known = pages.where((p) => status(p) != CellStatus.none).length;
    return Material(
      color: c.card,
      shape: Border(
        top: juz == 1 ? BorderSide(color: c.line) : BorderSide.none,
        bottom: BorderSide(color: juz == 30 ? c.line : c.lineSoft),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          InkWell(
            onTap: onToggle,
            child: Padding(
              padding: const EdgeInsetsDirectional.fromSTEB(16, 13, 8, 13),
              child: Row(
                children: [
                  SizedBox(
                    width: 68,
                    child: Text(t.juzN(juz), style: UiType.row.copyWith(fontSize: 15, color: c.ink)),
                  ),
                  Expanded(
                    child: SizedBox(
                      height: 12,
                      child: CustomPaint(
                        painter: _PagesPainter([for (final p in pages) status(p)], c, Directionality.of(context) == TextDirection.rtl),
                      ),
                    ),
                  ),
                  SizedBox(
                    width: 52,
                    child: Text(
                      '$known/${pages.length}',
                      textAlign: TextAlign.center,
                      textDirection: TextDirection.ltr,
                      style: UiType.label.copyWith(color: c.text),
                    ),
                  ),
                  Icon(expanded ? Icons.expand_less_rounded : Icons.expand_more_rounded, color: c.mute),
                ],
              ),
            ),
          ),
          if (expanded)
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
              child: Wrap(
                spacing: 6,
                runSpacing: 6,
                children: [
                  for (final p in pages)
                    Semantics(
                      button: onPageTap != null,
                      label: t.pageStatusLabel(p, cellLabel(t, status(p))),
                      child: InkWell(onTap: onPageTap == null ? null : () => onPageTap!(p, status(p)), child: PageCell(p, status(p))),
                    ),
                ],
              ),
            ),
        ],
      ),
    );
  }
}

/// The pages of one juz side by side. Weak pages are also cut short, so colour is not the only sign.
class _PagesPainter extends CustomPainter {
  _PagesPainter(this.pages, this.colors, this.rtl);

  final List<CellStatus> pages;
  final UiColors colors;
  final bool rtl;

  @override
  void paint(Canvas canvas, Size size) {
    const gap = 1.5, slots = 23;
    final w = (size.width - gap * (slots - 1)) / slots;
    for (final (i, s) in pages.indexed) {
      final x = rtl ? size.width - (i + 1) * w - i * gap : i * (w + gap);
      final top = s == CellStatus.weak ? size.height / 2 : 0.0;
      canvas.drawRect(Rect.fromLTRB(x, top, x + w, size.height), Paint()..color = cellColor(colors, s));
    }
  }

  @override
  bool shouldRepaint(covariant _PagesPainter old) => true;
}

/// One page by its number. A weak page carries a dark edge as well as its colour.
class PageCell extends StatelessWidget {
  const PageCell(this.page, this.status, {super.key});

  final int page;
  final CellStatus status;

  @override
  Widget build(BuildContext context) => Container(
    width: 42,
    height: 40,
    alignment: Alignment.center,
    decoration: BoxDecoration(
      color: cellColor(context.ui, status),
      borderRadius: BorderRadius.circular(4),
      border: status == CellStatus.weak ? Border.all(color: const Color(0xFF7F1D1D), width: 2) : null,
    ),
    child: Text(
      '$page',
      style: TextStyle(
        fontSize: 13,
        fontWeight: FontWeight.w600,
        color: switch (status) {
          CellStatus.none => context.ui.text,
          CellStatus.reviewDue => UiColors.night,
          _ => Colors.white,
        },
      ),
    ),
  );
}
