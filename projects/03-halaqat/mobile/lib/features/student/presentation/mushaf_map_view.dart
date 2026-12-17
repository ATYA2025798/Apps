import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/theme/app_tokens.dart';

/// Page statuses from the compact 604-char string: m memorized · d review due · w weak · - none.
enum CellStatus { memorized, reviewDue, weak, none }

CellStatus cellFromChar(String c) => switch (c) {
  'm' => CellStatus.memorized,
  'd' => CellStatus.reviewDue,
  'w' => CellStatus.weak,
  _ => CellStatus.none,
};

Color cellColor(CellStatus s) => switch (s) {
  CellStatus.memorized => AppTokens.mushafMemorized,
  CellStatus.reviewDue => AppTokens.mushafReviewDue,
  CellStatus.weak => AppTokens.mushafWeak,
  CellStatus.none => AppTokens.mushafNone,
};

String cellLabel(AppLocalizations t, CellStatus s) => switch (s) {
  CellStatus.memorized => t.statusMemorized,
  CellStatus.reviewDue => t.statusReviewDue,
  CellStatus.weak => t.statusWeak,
  CellStatus.none => t.statusNone,
};

/// The mushaf map: a one-paint overview of all 604 pages (30 rows = 30 juz) and 30 expandable juz tiles
/// with tappable page cells. Built for smooth scrolling on low-end phones: the overview is a single
/// CustomPaint and the juz list is lazily built.
class MushafMapView extends StatefulWidget {
  const MushafMapView({super.key, required this.compact, required this.juzOfPage, this.onPageTap, this.header});

  /// 604 status chars (page 1 first).
  final String compact;

  /// juz number (1..30) for each page index (0-based) — from the bundled Quran metadata.
  final List<int> juzOfPage;
  final void Function(int page, CellStatus status)? onPageTap;
  final Widget? header;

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
    return ListView.builder(
      key: const PageStorageKey('mushaf-map'),
      padding: const EdgeInsets.fromLTRB(16, 8, 16, 96),
      itemCount: 32,
      itemBuilder: (context, i) {
        if (i == 0) {
          return Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              ?widget.header,
              _Legend(counts: counts),
              const SizedBox(height: 8),
              Semantics(
                label: t.mapOverviewLabel(counts[CellStatus.memorized]! + counts[CellStatus.reviewDue]! + counts[CellStatus.weak]!),
                child: _Overview(pagesByJuz: _pagesByJuz, status: _status, onJuzTap: (j) => setState(() => _expanded.add(j))),
              ),
              const SizedBox(height: 12),
            ],
          );
        }
        if (i == 31) return const SizedBox(height: 8);
        final juz = i;
        final pages = _pagesByJuz[juz] ?? const [];
        return _JuzTile(
          key: ValueKey('juz-$juz'),
          juz: juz,
          pages: pages,
          status: _status,
          expanded: _expanded.contains(juz),
          onToggle: () => setState(() => _expanded.contains(juz) ? _expanded.remove(juz) : _expanded.add(juz)),
          onPageTap: widget.onPageTap,
        );
      },
    );
  }
}

class _Legend extends StatelessWidget {
  const _Legend({required this.counts});

  final Map<CellStatus, int> counts;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    return Wrap(
      spacing: 12,
      runSpacing: 6,
      children: [
        for (final s in CellStatus.values)
          Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              _Cell(status: s, size: 14),
              const SizedBox(width: 6),
              Text('${cellLabel(t, s)}: ${counts[s]}', style: Theme.of(context).textTheme.labelLarge),
            ],
          ),
      ],
    );
  }
}

/// All 604 pages in one paint: one row per juz.
class _Overview extends StatelessWidget {
  const _Overview({required this.pagesByJuz, required this.status, required this.onJuzTap});

  final Map<int, List<int>> pagesByJuz;
  final CellStatus Function(int) status;
  final void Function(int juz) onJuzTap;

  @override
  Widget build(BuildContext context) {
    return LayoutBuilder(
      builder: (context, c) {
        const cols = 25, gap = 2.0;
        final cell = ((c.maxWidth - gap * (cols - 1)) / cols).clamp(4.0, 14.0);
        final height = 30 * (cell + gap);
        final rtl = Directionality.of(context) == TextDirection.rtl;
        return GestureDetector(
          onTapUp: (d) => onJuzTap((d.localPosition.dy ~/ (cell + gap)).clamp(0, 29) + 1),
          child: CustomPaint(
            size: Size(c.maxWidth, height),
            painter: _OverviewPainter(pagesByJuz: pagesByJuz, status: status, cell: cell, gap: gap, rtl: rtl),
          ),
        );
      },
    );
  }
}

class _OverviewPainter extends CustomPainter {
  _OverviewPainter({required this.pagesByJuz, required this.status, required this.cell, required this.gap, required this.rtl});

  final Map<int, List<int>> pagesByJuz;
  final CellStatus Function(int) status;
  final double cell;
  final double gap;
  final bool rtl;

  @override
  void paint(Canvas canvas, Size size) {
    final paints = {for (final s in CellStatus.values) s: Paint()..color = cellColor(s)};
    final r = Radius.circular(cell / 5);
    for (var juz = 1; juz <= 30; juz++) {
      final pages = pagesByJuz[juz] ?? const [];
      final y = (juz - 1) * (cell + gap);
      for (var i = 0; i < pages.length; i++) {
        final x = rtl ? size.width - (i + 1) * cell - i * gap : i * (cell + gap);
        canvas.drawRRect(RRect.fromRectAndRadius(Rect.fromLTWH(x, y, cell, cell), r), paints[status(pages[i])]!);
      }
    }
  }

  @override
  bool shouldRepaint(covariant _OverviewPainter old) => old.pagesByJuz != pagesByJuz || old.cell != cell || old.rtl != rtl;
}

class _JuzTile extends StatelessWidget {
  const _JuzTile({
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
    final counts = {for (final s in CellStatus.values) s: 0};
    for (final p in pages) {
      counts[status(p)] = counts[status(p)]! + 1;
    }
    final known = pages.length - counts[CellStatus.none]!;
    return Card(
      margin: const EdgeInsets.only(bottom: 8),
      clipBehavior: Clip.antiAlias,
      child: Column(
        children: [
          InkWell(
            onTap: onToggle,
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
              child: Row(
                children: [
                  SizedBox(width: 72, child: Text(t.juzN(juz), style: Theme.of(context).textTheme.titleSmall)),
                  Expanded(
                    child: _StackedBar(counts: counts, total: pages.length),
                  ),
                  const SizedBox(width: 10),
                  Text('$known/${pages.length}', style: Theme.of(context).textTheme.labelLarge),
                  Icon(expanded ? Icons.expand_less_rounded : Icons.expand_more_rounded),
                ],
              ),
            ),
          ),
          if (expanded)
            Padding(
              padding: const EdgeInsets.fromLTRB(12, 0, 12, 12),
              child: Wrap(
                spacing: 4,
                runSpacing: 4,
                children: [
                  for (final p in pages)
                    Semantics(
                      button: onPageTap != null,
                      label: t.pageStatusLabel(p, cellLabel(t, status(p))),
                      child: InkWell(
                        onTap: onPageTap == null ? null : () => onPageTap!(p, status(p)),
                        borderRadius: BorderRadius.circular(6),
                        child: _Cell(status: status(p), size: 34, label: '$p'),
                      ),
                    ),
                ],
              ),
            ),
        ],
      ),
    );
  }
}

class _StackedBar extends StatelessWidget {
  const _StackedBar({required this.counts, required this.total});

  final Map<CellStatus, int> counts;
  final int total;

  @override
  Widget build(BuildContext context) {
    return ClipRRect(
      borderRadius: BorderRadius.circular(4),
      child: SizedBox(
        height: 8,
        child: Row(
          children: [
            for (final s in CellStatus.values)
              if (counts[s]! > 0)
                Expanded(
                  flex: counts[s]!,
                  child: ColoredBox(color: cellColor(s)),
                ),
          ],
        ),
      ),
    );
  }
}

class _Cell extends StatelessWidget {
  const _Cell({required this.status, required this.size, this.label});

  final CellStatus status;
  final double size;
  final String? label;

  @override
  Widget build(BuildContext context) {
    final weak = status == CellStatus.weak;
    return Container(
      width: size,
      height: size,
      alignment: Alignment.center,
      decoration: BoxDecoration(
        color: cellColor(status),
        borderRadius: BorderRadius.circular(size / 6),
        // weak pages are also marked by a dark inner border (not colour alone)
        border: weak ? Border.all(color: const Color(0xFF7F1D1D), width: 2) : null,
      ),
      child: label == null
          ? null
          : Text(
              label!,
              style: TextStyle(
                fontSize: 11,
                fontWeight: FontWeight.w600,
                color: status == CellStatus.none || status == CellStatus.reviewDue ? const Color(0xFF1C2A20) : Colors.white,
              ),
            ),
    );
  }
}
