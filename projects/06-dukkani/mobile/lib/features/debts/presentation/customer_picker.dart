import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/money_text.dart';
import '../../../core/widgets/surfaces.dart';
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
        SheetRow(
          key: const Key('newCustomer'),
          leading: Icon(Icons.add_rounded, color: context.ui.link),
          title: t.newCustomer,
          onTap: () async {
            final c = await showNewCustomerDialog(context, ref, initialName: ref.read(_pickerQuery));
            if (c != null && context.mounted) Navigator.pop(context, c);
          },
        ),
        Divider(color: context.ui.line),
        Expanded(
          child: ListView.separated(
            itemCount: list.length,
            separatorBuilder: (_, _) => const Divider(),
            itemBuilder: (_, i) {
              final (c, bal) = list[i];
              return SheetRow(
                key: Key('pick-${c.key}'),
                title: c.name,
                facts: c.phone == null ? null : ltr(c.phone!),
                trailing: MoneyText(bal, style: UiType.amount.copyWith(color: bal > 0 ? context.ui.ink : context.ui.mute)),
                onTap: () => Navigator.pop(context, c),
              );
            },
          ),
        ),
      ],
    );
  }
}
