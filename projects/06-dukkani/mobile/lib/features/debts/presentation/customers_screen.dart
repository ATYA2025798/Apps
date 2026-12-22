import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/book.dart';
import '../../../core/widgets/money_text.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/surfaces.dart';
import '../../../core/widgets/sync_widgets.dart';
import 'new_customer_dialog.dart';

final _filter = NotifierProvider<_F, ({String q, bool debtOnly})>(_F.new);

class _F extends Notifier<({String q, bool debtOnly})> {
  @override
  ({String q, bool debtOnly}) build() => (q: '', debtOnly: true);

  void set({String? q, bool? debtOnly}) => state = (q: q ?? state.q, debtOnly: debtOnly ?? state.debtOnly);
}

final customersListProvider = StreamProvider.autoDispose<List<(Customer, int)>>((ref) {
  final f = ref.watch(_filter);
  return ref.watch(dbProvider).watchCustomers(query: f.q, inDebtOnly: f.debtOnly);
});

final _everyone = StreamProvider.autoDispose<List<(Customer, int)>>((ref) => ref.watch(dbProvider).watchCustomers());

/// The credit book: customers with their balance (server balance + what this phone has not synced yet).
class CustomersScreen extends ConsumerWidget {
  const CustomersScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final f = ref.watch(_filter);
    final list = ref.watch(customersListProvider);
    final c = context.ui;
    final all = ref.watch(_everyone).value ?? const [];
    final debtors = all.where((e) => e.$2 > 0);
    final over = all.where((e) => e.$1.creditLimitMinor != null && e.$2 > e.$1.creditLimitMinor!).length;

    return Scaffold(
      body: Column(
        children: [
          Stage(
            title: t.debtBook,
            actions: const [SyncBadge()],
            footer: ColoredBox(
              color: UiColors.stage,
              child: Padding(
                padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.end,
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(t.owedByAll, style: const TextStyle(fontSize: 14, color: UiColors.nightText)),
                          FittedBox(
                            child: MoneyText(debtors.fold<int>(0, (s, e) => s + e.$2), style: UiType.figure.copyWith(color: Colors.white)),
                          ),
                          Text(
                            joinFacts('، ', [t.debtorsCount(debtors.length), if (over > 0) t.overLimitCount(over)]),
                            style: const TextStyle(fontSize: 13, height: 1.5, color: UiColors.nightText),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(width: 12),
                    FilledButton(
                      key: const Key('addCustomer'),
                      style: FilledButton.styleFrom(minimumSize: const Size(64, 48)),
                      onPressed: () async {
                        final c = await showNewCustomerDialog(context, ref);
                        if (c != null && context.mounted) context.push('/debts/${Uri.encodeComponent(c.key)}');
                      },
                      child: Text(t.newCustomer),
                    ),
                  ],
                ),
              ),
            ),
          ),
          const OfflineBanner(),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 14, 16, 4),
            child: TextField(
              decoration: InputDecoration(hintText: t.searchCustomers, prefixIcon: const Icon(Icons.search_rounded), isDense: true),
              onChanged: (v) => ref.read(_filter.notifier).set(q: v),
            ),
          ),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16),
            child: Align(
              alignment: AlignmentDirectional.centerStart,
              child: FilterChip(
                key: const Key('debtOnlyChip'),
                label: Text(t.inDebtOnly),
                selected: f.debtOnly,
                onSelected: (v) => ref.read(_filter.notifier).set(debtOnly: v),
              ),
            ),
          ),
          Expanded(
            child: list.when(
              loading: () => const LoadingList(),
              error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(customersListProvider)),
              data: (rows) => rows.isEmpty
                  ? EmptyView(icon: Icons.menu_book_rounded, message: f.q.trim().isNotEmpty ? t.noResults : (f.debtOnly ? t.noDebts : t.noCustomers))
                  : ListView(
                      padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
                      children: [
                        BookPage(
                          children: [
                            for (final (cu, bal) in rows)
                              BookLine(
                                key: Key('customer-${cu.key}'),
                                mark: cu.creditLimitMinor != null && bal > cu.creditLimitMinor!
                                    ? Icon(Icons.priority_high_rounded, size: 18, color: c.bad, semanticLabel: t.overLimit)
                                    : null,
                                title: cu.name,
                                facts: joinFacts('، ', [
                                  if (cu.serverId == null) t.notSyncedYet,
                                  if (cu.creditLimitMinor != null && bal > cu.creditLimitMinor!)
                                    t.overLimitBy(amountIn(bal - cu.creditLimitMinor!))
                                  else if (cu.phone != null)
                                    ltr(cu.phone!),
                                ]),
                                value: MoneyText(
                                  bal,
                                  style: UiType.amount.copyWith(fontSize: 17, color: bal < 0 ? c.good : (bal == 0 ? c.mute : c.ink)),
                                ),
                                onTap: () => context.push('/debts/${Uri.encodeComponent(cu.key)}'),
                              ),
                          ],
                        ),
                      ],
                    ),
            ),
          ),
        ],
      ),
    );
  }
}
