import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/widgets/money_text.dart';
import 'new_customer_dialog.dart';

/// Quick customer search (local DB) with "add new" — works offline.
Future<Customer?> pickCustomer(BuildContext context) => showModalBottomSheet<Customer>(
  context: context,
  isScrollControlled: true,
  showDragHandle: true,
  builder: (_) => const FractionallySizedBox(heightFactor: .85, child: _Picker()),
);

final _pickerQuery = NotifierProvider.autoDispose<_Q, String>(_Q.new);

class _Q extends Notifier<String> {
  @override
  String build() => '';

  void set(String v) => state = v;
}

final _pickerList = StreamProvider.autoDispose<List<(Customer, int)>>(
  (ref) => ref.watch(dbProvider).watchCustomers(query: ref.watch(_pickerQuery)),
);

class _Picker extends ConsumerWidget {
  const _Picker();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final list = ref.watch(_pickerList).value ?? const [];
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
          child: TextField(
            key: const Key('customerSearch'),
            autofocus: true,
            decoration: InputDecoration(hintText: t.searchCustomers, prefixIcon: const Icon(Icons.search_rounded), isDense: true),
            onChanged: ref.read(_pickerQuery.notifier).set,
          ),
        ),
        ListTile(
          key: const Key('newCustomer'),
          leading: const Icon(Icons.person_add_alt_1_rounded),
          title: Text(t.newCustomer),
          onTap: () async {
            final c = await showNewCustomerDialog(context, ref, initialName: ref.read(_pickerQuery));
            if (c != null && context.mounted) Navigator.pop(context, c);
          },
        ),
        const Divider(),
        Expanded(
          child: ListView.builder(
            itemCount: list.length,
            itemBuilder: (_, i) {
              final (c, bal) = list[i];
              return ListTile(
                key: Key('pick-${c.key}'),
                title: Text(c.name),
                subtitle: c.phone == null ? null : Text(c.phone!, textDirection: TextDirection.ltr, textAlign: TextAlign.end),
                trailing: MoneyText(bal, colored: true, style: const TextStyle(fontWeight: FontWeight.w700)),
                onTap: () => Navigator.pop(context, c),
              );
            },
          ),
        ),
      ],
    );
  }
}
