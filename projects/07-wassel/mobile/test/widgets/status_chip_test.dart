import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:wassel/core/l10n/app_localizations.dart';
import 'package:wassel/core/theme/app_theme.dart';
import 'package:wassel/core/widgets/status_chip.dart';
import 'package:wassel/features/orders/data/driver_order.dart';

/// UI review (2026-12-17): status badges clipped their Arabic text. The chip inherited the body text's 1.6 line
/// height, below Cairo's 1.874 glyph box, so the label's ink did not fit the pill.
Widget _host(Widget child, {double scale = 1}) => MaterialApp(
  theme: AppTheme.light(),
  locale: const Locale('ar'),
  supportedLocales: AppLocalizations.supportedLocales,
  localizationsDelegates: AppLocalizations.localizationsDelegates,
  home: MediaQuery(
    data: MediaQueryData(textScaler: TextScaler.linear(scale)),
    child: Scaffold(body: child),
  ),
);

void main() {
  testWidgets('the label line box covers Cairo glyphs and sits inside the pill, for every status', (tester) async {
    for (final s in OrderStatus.values) {
      await tester.pumpWidget(_host(Center(child: StatusChip(s))));
      await tester.pumpAndSettle();

      final rich = tester.widget<RichText>(
        find.descendant(of: find.byKey(const Key('statusChipLabel')), matching: find.byType(RichText)),
      );
      expect(rich.text.style!.height, greaterThanOrEqualTo(1.874), reason: '$s');
      expect(rich.text.style!.fontFamily, 'Cairo');

      final label = tester.getRect(find.byKey(const Key('statusChipLabel')));
      final pill = tester.getRect(find.descendant(of: find.byType(StatusChip), matching: find.byType(Container)).first);
      expect(pill.top, lessThanOrEqualTo(label.top), reason: '$s');
      expect(pill.bottom, greaterThanOrEqualTo(label.bottom), reason: '$s');
      expect(label.height, greaterThanOrEqualTo(12 * 1.874), reason: '$s');
    }
  });

  testWidgets('large text in a narrow slot neither overflows nor wraps (order list row, history tile)', (tester) async {
    await tester.pumpWidget(
      _host(
        scale: 1.6,
        Column(
          children: [
            SizedBox(
              width: 320,
              child: Row(
                children: [
                  const Text('W-000123'),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Align(
                      alignment: AlignmentDirectional.centerEnd,
                      child: StatusChip(OrderStatus.onTheWay, pending: true),
                    ),
                  ),
                ],
              ),
            ),
            Card(
              child: ListTile(
                title: const Text('W-000123 · الرمال'),
                subtitle: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text('بقالة البركة'),
                    Text(money(12000), textDirection: TextDirection.ltr),
                  ],
                ),
                trailing: const StatusChip(OrderStatus.delivered),
              ),
            ),
          ],
        ),
      ),
    );
    await tester.pumpAndSettle();
    expect(tester.takeException(), isNull);
  });
}
