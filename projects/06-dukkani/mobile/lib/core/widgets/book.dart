import 'package:material_ui/material_ui.dart';

import '../l10n/app_localizations.dart';
import '../theme/app_theme.dart';
import '../util/money.dart';
import 'money_text.dart';
import 'surfaces.dart';

/// A page of the debt book: ruled lines and the red margin line every shop notebook has.
class BookPage extends StatelessWidget {
  const BookPage({super.key, this.title, this.trailing, required this.children});

  static const margin = 34.0;
  static const _rule = Color(0xFFDC8F86);

  final String? title;
  final Widget? trailing;
  final List<Widget> children;

  @override
  Widget build(BuildContext context) => Sheet(title: title, trailing: trailing, children: [for (final w in children) _Ruled(w)]);
}

class _Ruled extends StatelessWidget {
  const _Ruled(this.child);

  final Widget child;

  @override
  Widget build(BuildContext context) => Stack(
    children: [
      child,
      const PositionedDirectional(
        start: BookPage.margin,
        top: 0,
        bottom: 0,
        child: IgnorePointer(
          child: ColoredBox(color: BookPage._rule, child: SizedBox(width: 1)),
        ),
      ),
    ],
  );
}

/// A line in the book. [mark] stands in the margin; [value] is the amount at the far edge.
class BookLine extends StatelessWidget {
  const BookLine({super.key, required this.title, this.facts, this.mark, required this.value, this.below, this.onTap});

  final String title;
  final String? facts;
  final Widget? mark, below;
  final Widget value;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final c = context.ui;
    return InkWell(
      onTap: onTap,
      child: ConstrainedBox(
        constraints: const BoxConstraints(minHeight: 62),
        child: Row(
          children: [
            SizedBox(
              width: BookPage.margin,
              child: Center(child: mark),
            ),
            Expanded(
              child: Padding(
                padding: const EdgeInsetsDirectional.fromSTEB(14, 10, 12, 10),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(title, style: UiType.row.copyWith(color: c.ink)),
                    if (facts != null && facts!.isNotEmpty) Text(facts!, style: UiType.label.copyWith(color: c.mute)),
                    ?below,
                  ],
                ),
              ),
            ),
            Padding(padding: const EdgeInsetsDirectional.only(end: 16), child: value),
          ],
        ),
      ),
    );
  }
}

/// How much of the credit limit is used. [adding] is the debt of the sale being rung up.
class CreditBar extends StatelessWidget {
  const CreditBar({super.key, required this.balance, required this.limit, this.adding = 0, this.onNight = false});

  final int balance, limit, adding;
  final bool onNight;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final c = context.ui;
    final after = balance + adding;
    final over = after > limit;
    final full = [limit, after, 1].reduce((a, b) => a > b ? a : b);
    final used = (balance.clamp(0, full) * 1000 / full).round();
    final more = ((after.clamp(0, full) - balance.clamp(0, full)) * 1000 / full).round().clamp(0, 1000 - used);
    final bad = onNight ? const Color(0xFFFF8A7A) : c.bad;
    final text = onNight ? UiColors.nightText : c.mute;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        ClipRRect(
          borderRadius: BorderRadius.circular(2),
          child: SizedBox(
            height: 6,
            child: Row(
              children: [
                if (used > 0)
                  Expanded(
                    flex: used,
                    child: ColoredBox(color: over ? bad : (onNight ? const Color(0xFFF08A4F) : c.action), child: const SizedBox.expand()),
                  ),
                if (more > 0)
                  Expanded(
                    flex: more,
                    child: ColoredBox(color: (over ? bad : c.action).withValues(alpha: .5), child: const SizedBox.expand()),
                  ),
                if (used + more < 1000)
                  Expanded(
                    flex: 1000 - used - more,
                    child: ColoredBox(color: onNight ? UiColors.nightLine : c.line, child: const SizedBox.expand()),
                  ),
              ],
            ),
          ),
        ),
        const SizedBox(height: 6),
        Text(
          over ? t.overLimitBy(amountIn(after - limit)) : t.creditLeft(amountIn(limit - after), amountIn(limit)),
          style: TextStyle(fontSize: 13, height: 1.45, color: over ? bad : text, fontWeight: over ? FontWeight.w600 : null),
        ),
      ],
    );
  }
}

/// The yellow shelf card: how many are left of something that is about to run out. Plain text while there is enough.
class StockCount extends StatelessWidget {
  const StockCount({super.key, required this.stockMilli, required this.low, this.unit = ''});

  final int stockMilli;
  final bool low;
  final String unit;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final text = stockMilli <= 0 ? t.outOfStock : t.left(unit.isEmpty ? Qty.display(stockMilli) : '${Qty.display(stockMilli)} $unit');
    if (!low) {
      return Text(
        text,
        style: UiType.label.copyWith(color: context.ui.mute, fontFeatures: UiType.digits),
      );
    }
    return DecoratedBox(
      decoration: BoxDecoration(color: UiColors.runout, borderRadius: BorderRadius.circular(3)),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 1),
        child: Text(
          text,
          style: UiType.label.copyWith(color: const Color(0xFF2A2208), fontWeight: FontWeight.w700, fontFeatures: UiType.digits),
        ),
      ),
    );
  }
}
