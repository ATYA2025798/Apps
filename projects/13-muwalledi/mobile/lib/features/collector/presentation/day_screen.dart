import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart' show DateFormat;
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/util/bidi.dart';
import '../../../core/util/money.dart';
import '../../../core/widgets/surfaces.dart';
import '../../../core/widgets/sync_widgets.dart';

DateTime _today() {
  final n = DateTime.now();
  return DateTime(n.year, n.month, n.day);
}

final todayPaymentsProvider = StreamProvider<List<LocalPayment>>((ref) => ref.watch(dbProvider).watchPayments(_today().toUtc()));

/// What the server counts for today (when online) — helps spot payments made on another device.
final serverSessionProvider = FutureProvider<int?>((ref) async {
  try {
    final res = await ref.read(apiClientProvider).get('/collector/session');
    return (res['data'] as Map)['collected_cash_minor'] as int?;
  } catch (_) {
    return null;
  }
});

/// «إغلاق اليوم (التسوية)»: cash collected today vs what is handed over; the difference goes to the accountant.
class DayScreen extends ConsumerStatefulWidget {
  const DayScreen({super.key});

  @override
  ConsumerState<DayScreen> createState() => _DayScreenState();
}

class _DayScreenState extends ConsumerState<DayScreen> {
  final _handed = TextEditingController();
  bool _busy = false;

  @override
  void dispose() {
    _handed.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final t = AppLocalizations.of(context);
    final payments = ref.watch(todayPaymentsProvider).value ?? const [];
    final cash = payments.where((p) => p.method == 'cash').toList();
    final cashSum = cash.fold<int>(0, (a, p) => a + p.amountMinor);
    final server = ref.watch(serverSessionProvider).value;
    final handed = Money.parse(_handed.text);
    final diff = handed == null ? null : handed - cashSum;

    final c = context.mw;

    return Scaffold(
      appBar: AppBar(title: Text(t.dayTitle), actions: const [SyncBadge()]),
      bottomNavigationBar: ActionDock(
        children: [
          FilledButton(
            key: const Key('closeDay'),
            onPressed: handed == null || _busy
                ? null
                : () async {
                    setState(() => _busy = true);
                    await ref.read(collectorRepositoryProvider).closeDay(_today(), handed);
                    if (!context.mounted) return;
                    setState(() => _busy = false);
                    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(t.dayClosed)));
                  },
            child: Text(t.closeDay),
          ),
        ],
      ),
      body: Column(
        children: [
          const OfflineBanner(),
          Expanded(
            child: ListView(
              padding: const EdgeInsets.all(16),
              children: [
                Sheet(
                  divided: false,
                  children: [
                    Padding(
                      padding: const EdgeInsets.all(16),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(t.cashToday, style: TextStyle(color: c.mute, fontSize: 14)),
                          Text(
                            Money.format(cashSum),
                            key: const Key('cashSum'),
                            textDirection: TextDirection.ltr,
                            style: MwType.figure.copyWith(color: c.ink),
                          ),
                          Text(t.paymentsToday(cash.length), style: TextStyle(color: c.mute, fontSize: 14)),
                          if (server != null && server != cashSum)
                            Text(t.serverCash(Money.format(server)), style: TextStyle(color: c.warn)),
                          const SizedBox(height: 20),
                          TextField(
                            key: const Key('handedOver'),
                            controller: _handed,
                            keyboardType: const TextInputType.numberWithOptions(decimal: true),
                            textDirection: TextDirection.ltr,
                            style: MwType.amount.copyWith(fontSize: 20, color: c.ink),
                            decoration: InputDecoration(labelText: t.handedOver, suffixText: '₪'),
                            onChanged: (_) => setState(() {}),
                          ),
                          if (diff != null)
                            Padding(
                              padding: const EdgeInsets.only(top: 12),
                              child: Text(
                                t.difference(Money.format(diff)),
                                key: const Key('difference'),
                                style: MwType.amount.copyWith(color: diff < 0 ? c.bad : (diff > 0 ? c.warn : c.good)),
                              ),
                            ),
                        ],
                      ),
                    ),
                  ],
                ),
                if (payments.isNotEmpty) ...[
                  const SizedBox(height: 16),
                  Sheet(
                    title: t.todayPayments,
                    children: [
                      for (final p in payments)
                        ListTile(
                          onTap: () => context.go('/c/route/receipt/${p.clientUuid}'),
                          title: Text(p.subscriberName),
                          subtitle: Text(
                            joinFacts(t.listSeparator, [
                              t.methodName(p.method),
                              DateFormat('HH:mm').format(p.paidAt.toLocal()),
                              p.receiptNo,
                            ]),
                          ),
                          trailing: Text(
                            Money.format(p.amountMinor),
                            textDirection: TextDirection.ltr,
                            style: MwType.amount.copyWith(color: c.ink),
                          ),
                        ),
                    ],
                  ),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }
}
