import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart' show DateFormat;
import 'package:material_ui/material_ui.dart';

import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/widgets/async_list.dart';
import '../../../core/widgets/state_views.dart';
import '../../../core/widgets/status_colors.dart';
import '../../../core/widgets/surfaces.dart';
import '../../academy/data/models.dart';

class PaymentsScreen extends ConsumerWidget {
  const PaymentsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = AppLocalizations.of(context);
    final c = context.ui;
    return Scaffold(
      appBar: AppBar(title: Text(t.payments)),
      body: StaleAsyncView<List<Installment>>(
        value: ref.watch(installmentsProvider),
        onRefresh: () async {
          ref.invalidate(installmentsProvider);
          await ref.read(installmentsProvider.future);
        },
        builder: (items) {
          if (items.isEmpty) {
            return ListView(
              children: [EmptyView(icon: Icons.receipt_long_rounded, message: t.noInstallments)],
            );
          }
          final due = unpaidTotals(items);
          final courses = <String, List<Installment>>{};
          for (final i in items) {
            courses.putIfAbsent(i.courseTitle ?? '', () => []).add(i);
          }
          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              if (due.isNotEmpty)
                Padding(
                  key: const Key('totalDue'),
                  padding: const EdgeInsets.fromLTRB(4, 4, 4, 20),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(t.totalDue, style: TextStyle(fontSize: 14, color: c.mute)),
                      for (final e in due.entries)
                        Text(
                          formatMoney(e.value, e.key),
                          textDirection: TextDirection.ltr,
                          style: UiType.figure.copyWith(color: c.ink),
                        ),
                    ],
                  ),
                ),
              for (final e in courses.entries) ...[
                Sheet(
                  title: e.key,
                  children: [
                    for (final i in e.value)
                      SheetRow(
                        title: t.installmentN(i.sequence),
                        facts: i.isPaid
                            ? joinFacts('، ', [
                                t.paidOn(DateFormat('yyyy/MM/dd').format(i.paidAt!.toLocal())),
                                if (i.receiptNo != null) t.receipt(i.receiptNo!),
                              ])
                            : t.dueOn(i.dueDate.replaceAll('-', '/')),
                        trailing: Column(
                          crossAxisAlignment: CrossAxisAlignment.end,
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Text(
                              i.amountLabel,
                              textDirection: TextDirection.ltr,
                              style: UiType.amount.copyWith(color: c.ink),
                            ),
                            StateWord(i.stateLabel, installmentColor(context, i.state)),
                          ],
                        ),
                      ),
                  ],
                ),
                const SizedBox(height: 16),
              ],
            ],
          );
        },
      ),
    );
  }
}
