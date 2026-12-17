import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/util/money.dart';
import '../../../core/widgets/money_text.dart';
import '../../../core/widgets/state_views.dart';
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

final dailyReportProvider = FutureProvider.autoDispose<DailyReport>(
  (ref) => ref.read(reportRepositoryProvider).daily(ref.watch(reportDateProvider)),
);

/// Owner only: today's sales, profit, payment split, debts, best sellers and low stock.
class ReportScreen extends ConsumerWidget {
  const ReportScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final date = ref.watch(reportDateProvider);
    final r = ref.watch(dailyReportProvider);
    return Scaffold(
      appBar: AppBar(
        title: Text(t.todayReport),
        actions: [
          TextButton.icon(
            style: TextButton.styleFrom(foregroundColor: Colors.white),
            onPressed: () async {
              final d = await showDatePicker(
                context: context,
                firstDate: DateTime(2024),
                lastDate: DateTime.now(),
                initialDate: DateTime.parse(date),
              );
              if (d != null) {
                ref
                    .read(reportDateProvider.notifier)
                    .set('${d.year}-${d.month.toString().padLeft(2, '0')}-${d.day.toString().padLeft(2, '0')}');
              }
            },
            icon: const Icon(Icons.calendar_month_rounded),
            label: Text(date, textDirection: TextDirection.ltr),
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: () async => ref.invalidate(dailyReportProvider),
        child: r.when(
          loading: () => const LoadingList(),
          error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(dailyReportProvider)),
          data: (rep) => ListView(
            padding: const EdgeInsets.all(12),
            children: [
              if (rep.cached)
                Card(
                  child: ListTile(leading: const Icon(Icons.wifi_off_rounded), title: Text(t.cachedReport)),
                ),
              GridView.count(
                crossAxisCount: 2,
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                mainAxisSpacing: 8,
                crossAxisSpacing: 8,
                childAspectRatio: 1.7,
                children: [
                  _Stat(t.sales, rep.s('revenue_minor'), sub: t.receiptsCount(rep.s('sales_count')), key: const Key('statSales')),
                  _Stat(t.profit, rep.s('profit_minor'), key: const Key('statProfit')),
                  _Stat(t.payCash, rep.s('cash_minor')),
                  _Stat(t.payApp, rep.s('app_minor')),
                  _Stat(t.newDebt, rep.s('debt_minor')),
                  _Stat(t.collected, rep.s('debt_collected_minor')),
                ],
              ),
              const SizedBox(height: 8),
              Card(
                child: ListTile(
                  leading: const Icon(Icons.menu_book_rounded),
                  title: Text(t.outstandingDebts),
                  trailing: MoneyText(rep.outstandingMinor, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16)),
                ),
              ),
              const SizedBox(height: 16),
              Text(t.topProducts, style: Theme.of(context).textTheme.titleMedium),
              const SizedBox(height: 8),
              if (rep.topProducts.isEmpty) Text(t.noSalesYet),
              for (final (i, p) in rep.topProducts.indexed)
                ListTile(
                  dense: true,
                  leading: CircleAvatar(radius: 14, child: Text('${i + 1}')),
                  title: Text(p['name'] as String),
                  subtitle: Text('${t.quantity}: ${Qty.display(p['qty_milli'] as int)}'),
                  trailing: MoneyText(p['revenue_minor'] as int),
                ),
              const SizedBox(height: 16),
              Text(t.lowStock, style: Theme.of(context).textTheme.titleMedium),
              for (final p in rep.lowStock)
                ListTile(
                  dense: true,
                  leading: Icon(Icons.warning_amber_rounded, color: Theme.of(context).colorScheme.error),
                  title: Text(p['name'] as String),
                  trailing: Text('${p['stock']}', textDirection: TextDirection.ltr),
                ),
              if (rep.lowStock.isEmpty) Text(t.noLowStock),
            ],
          ),
        ),
      ),
    );
  }
}

class _Stat extends StatelessWidget {
  const _Stat(this.label, this.minor, {this.sub, super.key});

  final String label;
  final int minor;
  final String? sub;

  @override
  Widget build(BuildContext context) => Card(
    child: Padding(
      padding: const EdgeInsets.all(12),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Text(label, style: Theme.of(context).textTheme.bodySmall),
          FittedBox(
            child: MoneyText(minor, style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w800)),
          ),
          if (sub != null) Text(sub!, style: Theme.of(context).textTheme.bodySmall),
        ],
      ),
    ),
  );
}
