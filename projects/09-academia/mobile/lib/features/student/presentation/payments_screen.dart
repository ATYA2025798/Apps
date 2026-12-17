import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart' show DateFormat;
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/widgets/async_list.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/status_colors.dart';
import '../../academy/data/models.dart';

class PaymentsScreen extends ConsumerWidget {
  const PaymentsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(title: Text(t.payments)),
      body: StaleAsyncView<List<Installment>>(
        value: ref.watch(installmentsProvider),
        onRefresh: () async {
          ref.invalidate(installmentsProvider);
          await ref.read(installmentsProvider.future);
        },
        builder: (items) {
          if (items.isEmpty) return ListView(children: [EmptyView(icon: Icons.receipt_long_rounded, message: t.noInstallments)]);
          final due = unpaidTotals(items);
          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              if (due.isNotEmpty)
                Card(
                  color: AppTokens.warning.withValues(alpha: .08),
                  child: ListTile(
                    key: const Key('totalDue'),
                    leading: const Icon(Icons.account_balance_wallet_rounded, color: AppTokens.warning),
                    title: Text(t.totalDue),
                    subtitle: Text(due.entries.map((e) => formatMoney(e.value, e.key)).join(' + '), textDirection: TextDirection.ltr, textAlign: TextAlign.start),
                  ),
                ),
              const SizedBox(height: 12),
              for (final i in items)
                Padding(
                  padding: const EdgeInsets.only(bottom: 8),
                  child: Card(
                    child: ListTile(
                      title: Text('${i.courseTitle ?? ''} — ${t.installmentN(i.sequence)}'),
                      subtitle: Text(
                        i.isPaid
                            ? [t.paidOn(DateFormat('yyyy/MM/dd').format(i.paidAt!.toLocal())), if (i.receiptNo != null) t.receipt(i.receiptNo!)].join(' · ')
                            : t.dueOn(i.dueDate),
                        style: const TextStyle(color: AppTokens.muted),
                      ),
                      trailing: Column(
                        mainAxisAlignment: MainAxisAlignment.center,
                        crossAxisAlignment: CrossAxisAlignment.end,
                        children: [
                          Text(i.amountLabel, textDirection: TextDirection.ltr, style: const TextStyle(fontWeight: FontWeight.w700)),
                          const SizedBox(height: 4),
                          StatusChip(label: i.stateLabel, color: installmentColor(i.state)),
                        ],
                      ),
                    ),
                  ),
                ),
            ],
          );
        },
      ),
    );
  }
}
