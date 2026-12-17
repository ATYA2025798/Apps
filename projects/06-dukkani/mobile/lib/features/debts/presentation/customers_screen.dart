import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/widgets/money_text.dart';
import '../../../core/widgets/state_views.dart';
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

/// The credit book: customers with their balance (server balance + what this phone has not synced yet).
class CustomersScreen extends ConsumerWidget {
  const CustomersScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final f = ref.watch(_filter);
    final list = ref.watch(customersListProvider);
    return Scaffold(
      appBar: AppBar(title: Text(t.debts), actions: const [SyncBadge()]),
      floatingActionButton: FloatingActionButton.extended(
        key: const Key('addCustomer'),
        onPressed: () async {
          final c = await showNewCustomerDialog(context, ref);
          if (c != null && context.mounted) context.push('/debts/${Uri.encodeComponent(c.key)}');
        },
        icon: const Icon(Icons.person_add_alt_1_rounded),
        label: Text(t.newCustomer),
      ),
      body: Column(
        children: [
          const OfflineBanner(),
          Padding(
            padding: const EdgeInsets.fromLTRB(12, 12, 12, 0),
            child: TextField(
              decoration: InputDecoration(hintText: t.searchCustomers, prefixIcon: const Icon(Icons.search_rounded), isDense: true),
              onChanged: (v) => ref.read(_filter.notifier).set(q: v),
            ),
          ),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
            child: Row(
              children: [
                FilterChip(
                  key: const Key('debtOnlyChip'),
                  label: Text(t.inDebtOnly),
                  selected: f.debtOnly,
                  onSelected: (v) => ref.read(_filter.notifier).set(debtOnly: v),
                ),
                const SizedBox(width: 8),
                if (list.value != null)
                  Expanded(
                    child: Align(
                      alignment: AlignmentDirectional.centerEnd,
                      child: FittedBox(
                        child: Row(
                          children: [
                            Text('${t.total}: ', style: Theme.of(context).textTheme.bodySmall),
                            MoneyText(
                              list.value!.fold<int>(0, (s, e) => s + (e.$2 > 0 ? e.$2 : 0)),
                              style: const TextStyle(fontWeight: FontWeight.w800),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
              ],
            ),
          ),
          Expanded(
            child: list.when(
              loading: () => const LoadingList(),
              error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(customersListProvider)),
              data: (rows) => rows.isEmpty
                  ? EmptyView(icon: Icons.menu_book_rounded, message: f.debtOnly ? t.noDebts : t.noCustomers)
                  : ListView.separated(
                      padding: const EdgeInsets.only(bottom: 96),
                      itemCount: rows.length,
                      separatorBuilder: (_, _) => const Divider(),
                      itemBuilder: (_, i) {
                        final (c, bal) = rows[i];
                        final over = c.creditLimitMinor != null && bal > c.creditLimitMinor!;
                        return ListTile(
                          key: Key('customer-${c.key}'),
                          leading: CircleAvatar(child: Text(c.name.characters.first)),
                          title: Text(c.name),
                          subtitle: Text(
                            [if (c.phone != null) c.phone!, if (c.serverId == null) t.notSyncedYet, if (over) t.overLimit].join(' · '),
                          ),
                          trailing: MoneyText(bal, colored: true, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                          onTap: () => context.push('/debts/${Uri.encodeComponent(c.key)}'),
                        );
                      },
                    ),
            ),
          ),
        ],
      ),
    );
  }
}
