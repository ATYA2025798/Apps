import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/util/money.dart';
import '../../../core/widgets/book.dart';
import '../../../core/widgets/money_text.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../data/report_repository.dart';

String _today() {
  final n = DateTime.now();
  return '${n.year}-${n.month.toString().padLeft(2, '0')}-${n.day.toString().padLeft(2, '0')}';
}

final reportDateProvider = NotifierProvider<_D, String>(_D.new);

class _D extends Notifier<String> {
  @override
  String build() => _today();

  void set(String d) => state = d;
}

final dailyReportProvider = FutureProvider.autoDispose<DailyReport>((ref) {
  reloadAfterSync(ref);
  return ref.read(reportRepositoryProvider).daily(ref.watch(reportDateProvider));
});

/// Owner only: today's sales, profit, payment split, debts, best sellers and low stock.
class ReportScreen extends ConsumerWidget {
  const ReportScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final date = ref.watch(reportDateProvider);
    final r = ref.watch(dailyReportProvider);
    final c = context.ui;
    Future<void> pickDay() async {
      final d = await showDatePicker(
        context: context,
        firstDate: DateTime(2024),
        lastDate: DateTime.now(),
        initialDate: DateTime.parse(date),
      );
      if (d != null) {
        ref.read(reportDateProvider.notifier).set('${d.year}-${d.month.toString().padLeft(2, '0')}-${d.day.toString().padLeft(2, '0')}');
      }
    }

    final day = TextButton.icon(
      style: TextButton.styleFrom(foregroundColor: Colors.white),
      onPressed: pickDay,
      icon: const Icon(Icons.calendar_month_rounded, size: 20),
      label: Text(date, textDirection: TextDirection.ltr),
    );

    return Scaffold(
      body: RefreshIndicator(
        onRefresh: () async => ref.invalidate(dailyReportProvider),
        child: r.when(
          loading: () => Column(
            children: [
              Stage(title: t.todayReport, actions: [day]),
              const Expanded(child: LoadingList()),
            ],
          ),
          error: (e, _) => Column(
            children: [
              Stage(title: t.todayReport, actions: [day]),
              Expanded(
                child: ErrorView(error: e, onRetry: () => ref.invalidate(dailyReportProvider)),
              ),
            ],
          ),
          data: (rep) => ListView(
            padding: EdgeInsets.zero,
            children: [
              Stage(
                title: t.todayReport,
                note: t.receiptsCount(rep.s('sales_count')),
                actions: [day],
                footer: StageFigures([
                  _Figure(t.sales, rep.s('revenue_minor'), key: const Key('statSales')),
                  _Figure(t.profit, rep.s('profit_minor'), key: const Key('statProfit')),
                ]),
              ),
              Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  spacing: 16,
                  children: [
                    if (rep.cached) Notice(t.cachedReport, icon: Icons.wifi_off_rounded, color: c.warn),
                    if (rep.byHour.any((n) => n > 0)) _Hours(rep.byHour),
                    _PaidHow(rep),
                    Sheet(
                      title: t.topProducts,
                      children: [
                        if (rep.topProducts.isEmpty)
                          Padding(
                            padding: const EdgeInsets.all(16),
                            child: Text(t.noSalesYet, style: TextStyle(color: c.mute)),
                          ),
                        for (final p in rep.topProducts)
                          SheetRow(
                            title: p['name'] as String,
                            facts: t.soldQty(Qty.display(p['qty_milli'] as int)),
                            trailing: MoneyText(p['revenue_minor'] as int, style: UiType.amount.copyWith(color: c.ink)),
                          ),
                      ],
                    ),
                    Sheet(
                      title: t.lowStock,
                      children: [
                        if (rep.lowStock.isEmpty)
                          Padding(
                            padding: const EdgeInsets.all(16),
                            child: Text(t.noLowStock, style: TextStyle(color: c.mute)),
                          ),
                        for (final p in rep.lowStock)
                          SheetRow(
                            title: p['name'] as String,
                            trailing: StockCount(stockMilli: Qty.parse('${p['stock']}') ?? 0, low: true),
                          ),
                      ],
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _Figure extends StatelessWidget {
  const _Figure(this.label, this.minor, {super.key});

  final String label;
  final int minor;

  @override
  Widget build(BuildContext context) => MergeSemantics(
    child: Padding(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 14),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(label, style: const TextStyle(fontSize: 14, color: UiColors.nightText)),
          FittedBox(
            fit: BoxFit.scaleDown,
            child: MoneyText(minor, style: UiType.figure.copyWith(fontSize: 27, color: Colors.white)),
          ),
        ],
      ),
    ),
  );
}

/// Receipts per hour, from the first busy hour to the last. The busiest one is the only orange bar.
class _Hours extends StatelessWidget {
  const _Hours(this.byHour);

  final List<int> byHour;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final c = context.ui;
    final first = byHour.indexWhere((n) => n > 0), last = byHour.lastIndexWhere((n) => n > 0);
    final top = byHour.reduce((a, b) => a > b ? a : b);
    final peak = byHour.indexOf(top);
    String clock(int h) => ltr('${h.toString().padLeft(2, '0')}:00');
    return Sheet(
      title: t.salesByHour,
      trailing: Text(t.busiestHour(clock(peak)), style: UiType.label.copyWith(color: c.mute)),
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(14, 16, 14, 10),
          child: SizedBox(
            height: 132,
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.end,
              children: [
                for (var h = first; h <= last; h++)
                  Expanded(
                    child: Semantics(
                      label: '${clock(h)}: ${t.receiptsCount(byHour[h])}',
                      excludeSemantics: true,
                      child: Column(
                        mainAxisAlignment: MainAxisAlignment.end,
                        children: [
                          if (h == peak)
                            Text(
                              '$top',
                              style: UiType.label.copyWith(color: c.ink, fontWeight: FontWeight.w700),
                            ),
                          Container(
                            height: (byHour[h] / top * 82).clamp(byHour[h] == 0 ? 1.0 : 4.0, 82),
                            margin: const EdgeInsets.symmetric(horizontal: 2),
                            decoration: BoxDecoration(
                              color: byHour[h] == 0 ? c.line : (h == peak ? c.action : const Color(0xFF8595AC)),
                              borderRadius: const BorderRadius.vertical(top: Radius.circular(2)),
                            ),
                          ),
                          const SizedBox(height: 4),
                          SizedBox(
                            height: 18,
                            child: (h - first) % 3 == 0
                                ? OverflowBox(
                                    maxWidth: 40,
                                    child: Text(
                                      '$h',
                                      textAlign: TextAlign.center,
                                      style: UiType.label.copyWith(fontSize: 12, height: 1.4, color: c.mute),
                                    ),
                                  )
                                : null,
                          ),
                        ],
                      ),
                    ),
                  ),
              ],
            ),
          ),
        ),
      ],
    );
  }
}

/// The day's money by how it came in, then what is still out in the debt book.
class _PaidHow extends StatelessWidget {
  const _PaidHow(this.rep);

  final DailyReport rep;

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final c = context.ui;
    final parts = [
      (t.payCash, rep.s('cash_minor'), const Color(0xFF2F9E6B)),
      (t.payApp, rep.s('app_minor'), const Color(0xFF8595AC)),
      (t.newDebt, rep.s('debt_minor'), const Color(0xFFDC8F86)),
    ];
    final sum = parts.fold<int>(0, (s, p) => s + p.$2);
    Widget line(String label, int minor, {Color? dot}) => Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 9),
      child: Row(
        children: [
          if (dot != null) ...[
            Container(
              width: 10,
              height: 10,
              decoration: BoxDecoration(color: dot, borderRadius: BorderRadius.circular(2)),
            ),
            const SizedBox(width: 10),
          ],
          Expanded(
            child: Text(label, style: TextStyle(fontSize: 15, color: c.text)),
          ),
          MoneyText(minor, style: UiType.amount.copyWith(color: c.ink)),
        ],
      ),
    );
    return Sheet(
      title: t.paidHow,
      divided: false,
      children: [
        if (sum > 0)
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 8),
            child: ClipRRect(
              borderRadius: BorderRadius.circular(3),
              child: SizedBox(
                height: 12,
                child: Row(
                  spacing: 2,
                  children: [
                    for (final (_, minor, color) in parts)
                      if (minor > 0)
                        Expanded(
                          flex: minor,
                          child: ColoredBox(color: color, child: const SizedBox.expand()),
                        ),
                  ],
                ),
              ),
            ),
          ),
        for (final (label, minor, color) in parts) line(label, minor, dot: color),
        const SizedBox(height: 4),
        const Divider(),
        line(t.collected, rep.s('debt_collected_minor')),
        const Divider(),
        line(t.outstandingDebts, rep.outstandingMinor),
      ],
    );
  }
}
