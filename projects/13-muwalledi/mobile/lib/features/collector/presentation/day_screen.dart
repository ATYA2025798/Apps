import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart' show DateFormat;
import 'package:material_ui/material_ui.dart';

import '../../../core/db/app_database.dart';
import '../../../core/l10n/app_localizations.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_tokens.dart';
import '../../../core/util/money.dart';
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

    return Scaffold(
      appBar: AppBar(title: Text(t.dayTitle), actions: const [SyncBadge()]),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          const OfflineBanner(),
          Card(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(t.cashToday),
                  Text(
                    Money.format(cashSum),
                    key: const Key('cashSum'),
                    textDirection: TextDirection.ltr,
                    style: const TextStyle(fontSize: 32, fontWeight: FontWeight.w800),
                  ),
                  Text(t.paymentsToday(cash.length)),
                  if (server != null && server != cashSum)
                    Text(t.serverCash(Money.format(server)), style: const TextStyle(color: AppTokens.warning)),
                ],
              ),
            ),
          ),
          const SizedBox(height: 16),
          TextField(
            key: const Key('handedOver'),
            controller: _handed,
            keyboardType: const TextInputType.numberWithOptions(decimal: true),
            textDirection: TextDirection.ltr,
            decoration: InputDecoration(labelText: t.handedOver, suffixText: '₪'),
            onChanged: (_) => setState(() {}),
          ),
          if (diff != null)
            Padding(
              padding: const EdgeInsets.only(top: 8),
              child: Text(
                t.difference(Money.format(diff)),
                key: const Key('difference'),
                style: TextStyle(
                  fontWeight: FontWeight.w800,
                  color: diff < 0 ? AppTokens.danger : (diff > 0 ? AppTokens.warning : AppTokens.success),
                ),
              ),
            ),
          const SizedBox(height: 16),
          FilledButton.icon(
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
            icon: const Icon(Icons.lock_clock_rounded),
            label: Text(t.closeDay),
          ),
          const SizedBox(height: 24),
          Text(t.todayPayments, style: Theme.of(context).textTheme.titleMedium),
          for (final p in payments)
            ListTile(
              contentPadding: EdgeInsets.zero,
              onTap: () => context.go('/c/route/receipt/${p.clientUuid}'),
              title: Text(p.subscriberName),
              subtitle: Text(
                '${t.methodName(p.method)} · ${DateFormat('HH:mm').format(p.paidAt.toLocal())}${p.receiptNo != null ? ' · ${p.receiptNo}' : ''}',
              ),
              trailing: Text(
                Money.format(p.amountMinor),
                textDirection: TextDirection.ltr,
                style: const TextStyle(fontWeight: FontWeight.w700),
              ),
            ),
        ],
      ),
    );
  }
}
