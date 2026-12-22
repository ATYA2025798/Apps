import 'package:flutter_test/flutter_test.dart';
import 'package:halaqat/core/l10n/app_localizations.dart';
import 'package:halaqat/core/theme/app_theme.dart';
import 'package:halaqat/features/student/presentation/mushaf_map_view.dart';
import 'package:material_ui/material_ui.dart';

import '../support/test_app.dart';

Widget host(Widget child, {String locale = 'ar'}) => MaterialApp(
  theme: AppTheme.light(),
  locale: Locale(locale),
  supportedLocales: AppLocalizations.supportedLocales,
  localizationsDelegates: AppLocalizations.localizationsDelegates,
  home: Scaffold(body: child),
);

void main() {
  final meta = loadMeta();
  final juz = [for (final p in meta.pages) p.juz];
  final compact = compactMap(memorized: {for (var p = 582; p <= 600; p++) p}, due: {601, 602}, weak: {603, 604});

  testWidgets('acceptance: renders the 604-page map with legend counts and expandable juz', (tester) async {
    await tester.pumpWidget(host(MushafMapView(compact: compact, juzOfPage: juz)));
    await tester.pump();
    expect(find.text('محفوظ: 19'), findsOneWidget);
    expect(find.text('مستحق المراجعة: 2'), findsOneWidget);
    expect(find.text('ضعيف: 2'), findsOneWidget);
    expect(find.text('لم يُحفظ: 581'), findsOneWidget);

    await tester.scrollUntilVisible(find.text('الجزء 30'), 400);
    expect(find.text('23/23'), findsOneWidget);
    await tester.tap(find.text('الجزء 30'));
    await tester.pump();
    expect(find.text('604'), findsOneWidget);
    expect(find.text('582'), findsOneWidget);
  });

  testWidgets('acceptance: builds and scrolls all 30 juz (604 cells) within a frame budget', (tester) async {
    await tester.pumpWidget(host(MushafMapView(compact: compact, juzOfPage: juz)));
    await tester.pump();
    // expand every juz → all 604 cells become real widgets
    final state = tester.state(find.byType(MushafMapView));
    expect(state, isNotNull);
    final sw = Stopwatch()..start();
    for (var j = 1; j <= 30; j++) {
      final f = find.text('الجزء $j');
      await tester.scrollUntilVisible(f, 300);
      await tester.tap(f);
      await tester.pump();
    }
    await tester.fling(find.byType(ListView), const Offset(0, 3000), 3000);
    await tester.pumpAndSettle();
    sw.stop();
    // generous bound for a CI test host; the point is "no pathological rebuild", not a device benchmark
    expect(sw.elapsedMilliseconds, lessThan(15000));
    expect(tester.takeException(), isNull);
  });

  testWidgets('page tap reports the page and its status', (tester) async {
    int? tapped;
    CellStatus? st;
    await tester.pumpWidget(
      host(
        MushafMapView(
          compact: compact,
          juzOfPage: juz,
          onPageTap: (p, s) {
            tapped = p;
            st = s;
          },
        ),
      ),
    );
    await tester.pump();
    await tester.scrollUntilVisible(find.text('الجزء 30'), 400);
    await tester.tap(find.text('الجزء 30'));
    await tester.pump();
    await tester.scrollUntilVisible(find.text('603'), 200);
    await tester.ensureVisible(find.text('603'));
    await tester.pump();
    await tester.tap(find.text('603'));
    expect(tapped, 603);
    expect(st, CellStatus.weak);
  });

  testWidgets('works in English LTR', (tester) async {
    await tester.pumpWidget(
      host(
        MushafMapView(compact: compact, juzOfPage: juz),
        locale: 'en',
      ),
    );
    await tester.pump();
    expect(find.text('Memorized: 19'), findsOneWidget);
    expect(find.text('Juz 1'), findsOneWidget);
  });
}
